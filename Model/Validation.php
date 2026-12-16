<?php
/**
 * @author GDMexico Team
 * @package GDMexico_RedirectCheckout
 * @copyright Copyright (c) 2026 GDMexico.
 */
declare(strict_types=1);

namespace GDMexico\RedirectCheckout\Model;

use GDMexico\RedirectCheckout\Api\ValidationInterface;
use Magento\Framework\UrlInterface;
use Magento\Store\Model\StoreManagerInterface;
use Psr\Log\LoggerInterface;

/**
 * Clasifica un CP respecto al portal actual.
 *
 * Casos: 1 entrega disponible, 2a otra zona de la misma región, 2b otra región,
 * 3 sin cobertura, 4 CP no reconocido.
 */
class Validation implements ValidationInterface
{
    public const CASE_AVAILABLE = '1';
    public const CASE_OTHER_ZONE = '2a';
    public const CASE_OTHER_REGION = '2b';
    public const CASE_NO_COVERAGE = '3';
    public const CASE_UNKNOWN = '4';

    private const CONTEXTS = [
        self::CONTEXT_HOME,
        self::CONTEXT_CHECKOUT,
        self::CONTEXT_CART,
        self::CONTEXT_SAVED_ADDRESS,
    ];

    /** @var Config */
    private $config;

    /** @var SepomexLookup */
    private $lookup;

    /** @var TablerateCoverage */
    private $coverage;

    /** @var EventLogger */
    private $eventLogger;

    /** @var RateLimiter */
    private $rateLimiter;

    /** @var Labels */
    private $labels;

    /** @var ContactProvider */
    private $contactProvider;

    /** @var StoreManagerInterface */
    private $storeManager;

    /** @var LoggerInterface */
    private $logger;

    public function __construct(
        Config $config,
        SepomexLookup $lookup,
        TablerateCoverage $coverage,
        EventLogger $eventLogger,
        RateLimiter $rateLimiter,
        Labels $labels,
        ContactProvider $contactProvider,
        StoreManagerInterface $storeManager,
        LoggerInterface $logger
    ) {
        $this->config = $config;
        $this->lookup = $lookup;
        $this->coverage = $coverage;
        $this->eventLogger = $eventLogger;
        $this->rateLimiter = $rateLimiter;
        $this->labels = $labels;
        $this->contactProvider = $contactProvider;
        $this->storeManager = $storeManager;
        $this->logger = $logger;
    }

    /**
     * @inheritdoc
     */
    public function validate(string $zip, string $context = self::CONTEXT_CHECKOUT): string
    {
        return (string)json_encode($this->validateArray($zip, $context), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }

    /**
     * Misma consulta que validate(), con el resultado como arreglo.
     *
     * @param string $zip
     * @param string $context
     * @return array
     * @throws \Magento\Framework\Webapi\Exception
     */
    public function validateArray(string $zip, string $context = self::CONTEXT_CHECKOUT): array
    {
        if (!$this->config->isEnabled()) {
            return ['case' => 'disabled'];
        }
        $this->rateLimiter->consume();

        if (!in_array($context, self::CONTEXTS, true)) {
            $context = self::CONTEXT_CHECKOUT;
        }

        return $this->classify($zip, true);
    }

    /**
     * Clasificación reutilizable por el guard de servidor (sin registro).
     *
     * @param string $zip
     * @param bool $log Escribe en sepomex_missing / sepomex_redirects
     * @return array
     */
    public function classify(string $zip, bool $log): array
    {
        $zip = trim($zip);
        $store = $this->storeManager->getStore();
        $storeCode = (string)$store->getCode();
        $current = $this->config->applyHostAlias(PortalKey::parse((string)$store->getBaseUrl(UrlInterface::URL_TYPE_LINK)));
        $result = ['case' => self::CASE_UNKNOWN, 'zip' => $zip, 'portal_key' => $current['key'] ?? ''];

        if (!preg_match('/^\d{5}$/', $zip) || $current === null) {
            return $result + ['contact' => $this->contactProvider->get($zip)];
        }

        $row = $this->lookup->find($zip);
        if ($row === null) {
            if ($log) {
                $this->eventLogger->logMissing($zip, EventLogger::TYPE_SEPOMEX, $storeCode);
            }
            return $result + ['contact' => $this->contactProvider->get($zip)];
        }

        $result += [
            'city' => $row['ciudad'] !== '' ? $row['ciudad'] : $row['municipio'],
            'municipality' => $row['municipio'],
            'state' => $row['estado'],
            'state_id' => $row['id_estado'],
            'colonies' => $row['colonies'],
        ];

        $destinations = PortalKey::parseList($row['store_url']);
        $exclusions = PortalKey::parseList($row['exclusion_url']);
        $inExclusion = $this->containsKey($exclusions, $current['key']);
        $isOwnPortal = $this->containsKey($destinations, $current['key']);

        if ($inExclusion || $isOwnPortal) {
            $needsTablerate = !$inExclusion || $this->config->exclusionRequiresTablerate();
            $websiteId = (int)$store->getWebsiteId();
            if (!$needsTablerate || $this->coverage->isCovered($zip, $websiteId)) {
                $result['case'] = self::CASE_AVAILABLE;
                return $result;
            }
            return $this->noCoverage($result, $zip, $storeCode, $log);
        }

        $target = $this->firstAllowed($destinations);
        if ($target === null) {
            return $this->noCoverage($result, $zip, $storeCode, $log);
        }

        return $this->transfer($result, $zip, $storeCode, $current, $target, $log);
    }

    /**
     * @param array $result
     * @param array $current
     * @param array $target
     */
    private function transfer(array $result, string $zip, string $storeCode, array $current, array $target, bool $log): array
    {
        $sameHost = $current['host'] === $target['host'];
        $stores = $this->storeManager->getStores(false, true);
        $destExists = $target['code'] !== ''
            && isset($stores[$target['code']])
            && $stores[$target['code']]->isActive();
        $transferable = $sameHost && $destExists && $this->config->isCartTransferEnabled();

        // Mismo dominio: se navega con el host literal actual para no perder la cookie de sesión (www vs sin www).
        $url = $transferable
            ? sprintf('%s://%s/%s/', $current['scheme'], $current['raw_host'], $target['code'])
            : $target['url'];

        $result['case'] = $sameHost ? self::CASE_OTHER_ZONE : self::CASE_OTHER_REGION;
        $result['target'] = [
            'url' => $url,
            'store_code' => $target['code'],
            'zone_label' => $this->labels->zone($target['key'], $target['code']),
            'region_label' => $this->labels->region($target['host']),
            'same_region' => $sameHost,
            'cart_transferable' => $transferable,
        ];
        $result['contact'] = $this->contactProvider->get($zip, $sameHost ? null : $target['host']);

        if ($log) {
            $this->eventLogger->logRedirect($zip, $storeCode, $url);
        }
        return $result;
    }

    private function noCoverage(array $result, string $zip, string $storeCode, bool $log): array
    {
        $result['case'] = self::CASE_NO_COVERAGE;
        $result['contact'] = $this->contactProvider->get($zip);
        if ($log) {
            $this->eventLogger->logMissing($zip, EventLogger::TYPE_TABLE_RATES, $storeCode);
        }
        return $result;
    }

    /**
     * @param array<int,array{key:string}> $portals
     */
    private function containsKey(array $portals, string $key): bool
    {
        foreach ($portals as $portal) {
            if ($portal['key'] === $key) {
                return true;
            }
        }
        return false;
    }

    /**
     * @param array<int,array> $portals
     */
    private function firstAllowed(array $portals): ?array
    {
        foreach ($portals as $portal) {
            if ($this->config->isHostAllowed($portal['host'])) {
                return $portal;
            }
            $this->logger->warning('GDMexico_RedirectCheckout: host destino no permitido', ['host' => $portal['host']]);
        }
        return null;
    }
}
