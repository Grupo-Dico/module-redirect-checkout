<?php
/**
 * @author GDMexico Team
 * @package GDMexico_RedirectCheckout
 * @copyright Copyright (c) 2026 GDMexico.
 */
declare(strict_types=1);

namespace GDMexico\RedirectCheckout\Model;

use Magento\Framework\App\CacheInterface;
use Magento\Framework\App\ResourceConnection;
use Magento\Framework\HTTP\PhpEnvironment\RemoteAddress;
use Psr\Log\LoggerInterface;

/**
 * Escribe en `sepomex_missing` y `sepomex_redirects` con la misma semántica de LeanCommerce_Sepomex:
 * missing(cp, type = sepomex|table_rates, store) y redirects(cp, type = redirect, store, redirected_to).
 */
class EventLogger
{
    public const TYPE_SEPOMEX = 'sepomex';
    public const TYPE_TABLE_RATES = 'table_rates';
    public const TYPE_REDIRECT = 'redirect';

    /** @var ResourceConnection */
    private $resource;

    /** @var CacheInterface */
    private $cache;

    /** @var RemoteAddress */
    private $remoteAddress;

    /** @var Config */
    private $config;

    /** @var LoggerInterface */
    private $logger;

    public function __construct(
        ResourceConnection $resource,
        CacheInterface $cache,
        RemoteAddress $remoteAddress,
        Config $config,
        LoggerInterface $logger
    ) {
        $this->resource = $resource;
        $this->cache = $cache;
        $this->remoteAddress = $remoteAddress;
        $this->config = $config;
        $this->logger = $logger;
    }

    public function logMissing(string $zip, string $type, string $storeCode): void
    {
        if (!in_array($type, [self::TYPE_SEPOMEX, self::TYPE_TABLE_RATES], true)) {
            return;
        }
        $this->write('sepomex_missing', ['cp' => $zip, 'type' => $type, 'store' => $storeCode]);
    }

    public function logRedirect(string $zip, string $storeCode, string $target): void
    {
        $this->write('sepomex_redirects', [
            'cp' => $zip,
            'type' => self::TYPE_REDIRECT,
            'store' => $storeCode,
            'redirected_to' => mb_substr($target, 0, 512),
        ]);
    }

    private function write(string $table, array $row): void
    {
        if (!preg_match('/^\d{5}$/', (string)$row['cp'])) {
            return;
        }
        try {
            if (!$this->shouldWrite($table, $row)) {
                return;
            }
            $this->resource->getConnection()->insert($this->resource->getTableName($table), $row);
        } catch (\Throwable $e) {
            // El registro no debe romper la consulta de cobertura.
            $this->logger->error('GDMexico_RedirectCheckout: no se pudo escribir en ' . $table, [
                'exception' => $e->getMessage(),
            ]);
        }
    }

    private function shouldWrite(string $table, array $row): bool
    {
        $minutes = $this->config->int('general/log_dedupe_minutes');
        if ($minutes === 0) {
            return true;
        }
        $key = 'gdm_rc_log_' . md5(implode('|', [
            $table,
            $this->remoteAddress->getRemoteAddress(),
            $row['cp'],
            $row['type'],
            $row['store'],
        ]));
        if ($this->cache->load($key)) {
            return false;
        }
        $this->cache->save('1', $key, [], $minutes * 60);
        return true;
    }
}
