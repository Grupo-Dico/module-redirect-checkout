<?php
/**
 * @author GDMexico Team
 * @package GDMexico_RedirectCheckout
 * @copyright Copyright (c) 2026 GDMexico.
 */
declare(strict_types=1);

namespace GDMexico\RedirectCheckout\Model;

/**
 * Normaliza URLs de portal a una clave host/store_code comparable.
 */
final class PortalKey
{
    /**
     * Minúsculas, sin puerto y sin prefijo "www.".
     */
    public static function normalizeHost(string $host): string
    {
        $host = strtolower(trim($host));
        $host = preg_replace('/:\d+$/', '', $host) ?? $host;
        if (strpos($host, 'www.') === 0) {
            $host = substr($host, 4);
        }
        return $host;
    }

    /**
     * @param string $url
     * @return array{scheme:string,raw_host:string,host:string,code:string,key:string,url:string}|null
     */
    public static function parse(string $url): ?array
    {
        $url = trim($url);
        if ($url === '') {
            return null;
        }
        if (!preg_match('#^https?://#i', $url)) {
            $url = 'https://' . ltrim($url, '/');
        }
        $parts = parse_url($url);
        if ($parts === false || empty($parts['host'])) {
            return null;
        }
        $segments = array_values(array_filter(
            explode('/', (string)($parts['path'] ?? '')),
            static function (string $segment): bool {
                return $segment !== '' && strtolower($segment) !== 'index.php';
            }
        ));
        $code = isset($segments[0]) ? strtolower($segments[0]) : '';
        $host = self::normalizeHost($parts['host']);

        return [
            'scheme' => strtolower((string)($parts['scheme'] ?? 'https')),
            'raw_host' => strtolower($parts['host']),
            'host' => $host,
            'code' => $code,
            'key' => $host . '/' . $code,
            'url' => rtrim($url, '/') . '/',
        ];
    }

    /**
     * Convierte una lista separada por comas en portales parseados, sin vacíos ni inválidos.
     *
     * @return array<int,array{scheme:string,raw_host:string,host:string,code:string,key:string,url:string}>
     */
    public static function parseList(?string $list): array
    {
        $result = [];
        foreach (explode(',', (string)$list) as $item) {
            $parsed = self::parse($item);
            if ($parsed !== null) {
                $result[] = $parsed;
            }
        }
        return $result;
    }
}
