<?php
/**
 * @author GDMexico Team
 * @package GDMexico_RedirectCheckout
 * @copyright Copyright (c) 2026 GDMexico.
 */
declare(strict_types=1);

namespace GDMexico\RedirectCheckout\Model;

use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\Store\Model\ScopeInterface;

class Config
{
    private const ROOT = 'redirect_checkout/';

    /** @var ScopeConfigInterface */
    private $scopeConfig;

    public function __construct(ScopeConfigInterface $scopeConfig)
    {
        $this->scopeConfig = $scopeConfig;
    }

    public function isEnabled($store = null): bool
    {
        return $this->flag('general/enabled', $store);
    }

    public function isEnforced($store = null): bool
    {
        return $this->isEnabled($store) && $this->flag('general/enforce', $store);
    }

    public function exclusionRequiresTablerate($store = null): bool
    {
        return $this->flag('general/exclusion_requires_tablerate', $store);
    }

    public function isCartTransferEnabled($store = null): bool
    {
        return $this->flag('transfer/cart_transfer_enabled', $store);
    }

    public function flag(string $path, $store = null): bool
    {
        return $this->scopeConfig->isSetFlag(self::ROOT . $path, ScopeInterface::SCOPE_STORE, $store);
    }

    public function int(string $path, $store = null): int
    {
        return max(0, (int)$this->value($path, $store));
    }

    public function value(string $path, $store = null): string
    {
        return trim((string)$this->scopeConfig->getValue(self::ROOT . $path, ScopeInterface::SCOPE_STORE, $store));
    }

    /**
     * @return string[]
     */
    public function allowedHosts(): array
    {
        $hosts = array_map('trim', explode(',', strtolower($this->value('general/allowed_hosts'))));
        return array_values(array_filter($hosts, 'strlen'));
    }

    public function isHostAllowed(string $host): bool
    {
        $allowed = $this->allowedHosts();
        if (!$allowed) {
            return true;
        }
        $host = PortalKey::normalizeHost($host);
        foreach ($allowed as $pattern) {
            if (fnmatch(PortalKey::normalizeHost($pattern), $host)) {
                return true;
            }
        }
        return false;
    }

    /**
     * Host de un ambiente (pruebas, local) => host con el que aparece en la tabla sepomex.
     *
     * @return array<string,string>
     */
    public function hostAliases(): array
    {
        $map = [];
        foreach ($this->lines($this->value('general/host_aliases')) as $line) {
            $cols = array_map('trim', explode('|', $line));
            if (count($cols) < 2 || $cols[0] === '' || $cols[1] === '') {
                continue;
            }
            $map[PortalKey::normalizeHost($cols[0])] = PortalKey::normalizeHost($cols[1]);
        }
        return $map;
    }

    /**
     * Portal actual con el host traducido según host_aliases. Conserva raw_host (el host real del ambiente)
     * para armar URLs de navegación dentro del mismo sitio.
     *
     * @param array|null $portal Resultado de PortalKey::parse()
     * @return array|null
     */
    public function applyHostAlias(?array $portal): ?array
    {
        if ($portal === null) {
            return null;
        }
        $aliases = $this->hostAliases();
        if (isset($aliases[$portal['host']])) {
            $portal['host'] = $aliases[$portal['host']];
            $portal['key'] = $portal['host'] . '/' . $portal['code'];
        }
        return $portal;
    }

    /**
     * host normalizado => [label, phone, whatsapp]
     *
     * @return array<string,array{label:string,phone:string,whatsapp:string}>
     */
    public function regionsMap(): array
    {
        $map = [];
        foreach ($this->lines($this->value('maps/regions_map')) as $line) {
            $cols = array_map('trim', explode('|', $line));
            if ($cols[0] === '' || !isset($cols[1]) || $cols[1] === '') {
                continue;
            }
            $map[PortalKey::normalizeHost($cols[0])] = [
                'label' => $cols[1],
                'phone' => $cols[2] ?? '',
                'whatsapp' => $cols[3] ?? '',
            ];
        }
        return $map;
    }

    /**
     * "host/store_code" normalizado => etiqueta
     *
     * @return array<string,string>
     */
    public function zonesMap(): array
    {
        $map = [];
        foreach ($this->lines($this->value('maps/zones_map')) as $line) {
            $cols = array_map('trim', explode('|', $line));
            $parsed = PortalKey::parse($cols[0]);
            if ($parsed === null || !isset($cols[1]) || $cols[1] === '') {
                continue;
            }
            $map[$parsed['key']] = $cols[1];
        }
        return $map;
    }

    /**
     * @return string[]
     */
    private function lines(string $text): array
    {
        $lines = preg_split('/\R/', $text) ?: [];
        $lines = array_map('trim', $lines);
        return array_values(array_filter($lines, static function (string $line): bool {
            return $line !== '' && $line[0] !== '#';
        }));
    }
}
