<?php
/**
 * @author GDMexico Team
 * @package GDMexico_RedirectCheckout
 * @copyright Copyright (c) 2026 GDMexico.
 */
declare(strict_types=1);

namespace GDMexico\RedirectCheckout\Model;

class Labels
{
    /** @var Config */
    private $config;

    public function __construct(Config $config)
    {
        $this->config = $config;
    }

    /**
     * Nombre de zona para "host/store_code". Si no está configurado usa el store code.
     */
    public function zone(string $key, string $code): string
    {
        $map = $this->config->zonesMap();
        if (isset($map[$key])) {
            return $map[$key];
        }
        return $this->humanize($code !== '' ? $code : (string)strstr($key, '/', true));
    }

    /**
     * Nombre de región para un host normalizado. Si no está configurado usa el primer segmento del host.
     */
    public function region(string $host): string
    {
        $map = $this->config->regionsMap();
        $host = PortalKey::normalizeHost($host);
        if (isset($map[$host])) {
            return $map[$host]['label'];
        }
        return $this->humanize((string)strtok($host, '.'));
    }

    private function humanize(string $value): string
    {
        return mb_convert_case(str_replace(['-', '_'], ' ', $value), MB_CASE_TITLE, 'UTF-8');
    }
}
