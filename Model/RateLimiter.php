<?php
/**
 * @author GDMexico Team
 * @package GDMexico_RedirectCheckout
 * @copyright Copyright (c) 2026 GDMexico.
 */
declare(strict_types=1);

namespace GDMexico\RedirectCheckout\Model;

use Magento\Framework\App\CacheInterface;
use Magento\Framework\HTTP\PhpEnvironment\RemoteAddress;
use Magento\Framework\Webapi\Exception as WebapiException;

class RateLimiter
{
    /** @var CacheInterface */
    private $cache;

    /** @var RemoteAddress */
    private $remoteAddress;

    /** @var Config */
    private $config;

    public function __construct(CacheInterface $cache, RemoteAddress $remoteAddress, Config $config)
    {
        $this->cache = $cache;
        $this->remoteAddress = $remoteAddress;
        $this->config = $config;
    }

    /**
     * @throws WebapiException
     */
    public function consume(): void
    {
        $limit = $this->config->int('general/rate_limit_per_minute');
        if ($limit === 0) {
            return;
        }
        $key = 'gdm_rc_rl_' . md5((string)$this->remoteAddress->getRemoteAddress()) . '_' . intdiv(time(), 60);
        $count = (int)$this->cache->load($key);
        if ($count >= $limit) {
            throw new WebapiException(
                __('Demasiadas consultas. Intenta de nuevo en un minuto.'),
                0,
                429
            );
        }
        $this->cache->save((string)($count + 1), $key, [], 90);
    }
}
