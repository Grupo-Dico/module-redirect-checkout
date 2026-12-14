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

/**
 * Datos de contacto (teléfono, WhatsApp, Tawk) del portal actual o de la región destino.
 */
class ContactProvider
{
    /** @var Config */
    private $config;

    /** @var ScopeConfigInterface */
    private $scopeConfig;

    public function __construct(Config $config, ScopeConfigInterface $scopeConfig)
    {
        $this->config = $config;
        $this->scopeConfig = $scopeConfig;
    }

    /**
     * @param string $zip
     * @param string|null $regionHost Si viene y tiene datos en el mapa de regiones, se usan esos datos (caso 2b).
     * @return array{phone:string,tel_url:string,whatsapp_url:string,tawk:bool}
     */
    public function get(string $zip, ?string $regionHost = null): array
    {
        $phone = $this->config->value('contact/phone');
        if ($phone === '') {
            $phone = trim((string)$this->scopeConfig->getValue('general/store_information/phone', ScopeInterface::SCOPE_STORE));
        }
        $whatsapp = $this->config->value('contact/whatsapp_number');

        if ($regionHost !== null) {
            $map = $this->config->regionsMap();
            $host = PortalKey::normalizeHost($regionHost);
            if (isset($map[$host])) {
                $phone = $map[$host]['phone'] !== '' ? $map[$host]['phone'] : $phone;
                $whatsapp = $map[$host]['whatsapp'] !== '' ? $map[$host]['whatsapp'] : $whatsapp;
            }
        }

        $phoneDigits = preg_replace('/\D+/', '', $phone) ?? '';
        $waDigits = preg_replace('/\D+/', '', $whatsapp) ?? '';
        $message = str_replace('{cp}', $zip, $this->config->value('contact/whatsapp_message'));

        return [
            'phone' => $phone,
            'tel_url' => $phoneDigits !== '' ? 'tel:' . $phoneDigits : '',
            'whatsapp_url' => $waDigits !== ''
                ? 'https://wa.me/' . $waDigits . ($message !== '' ? '?text=' . rawurlencode($message) : '')
                : '',
            'tawk' => $this->config->flag('contact/tawk_enabled'),
        ];
    }
}
