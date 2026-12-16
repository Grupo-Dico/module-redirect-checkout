<?php
/**
 * @author GDMexico Team
 * @package GDMexico_RedirectCheckout
 * @copyright Copyright (c) 2026 GDMexico.
 */
declare(strict_types=1);

namespace GDMexico\RedirectCheckout\Model;

use Magento\Framework\UrlInterface;
use Magento\Store\Model\StoreManagerInterface;

/**
 * Configuración que consume el JavaScript (checkout, carrito y home).
 */
class JsConfig
{
    /** @var Config */
    private $config;

    /** @var StoreManagerInterface */
    private $storeManager;

    public function __construct(Config $config, StoreManagerInterface $storeManager)
    {
        $this->config = $config;
        $this->storeManager = $storeManager;
    }

    public function get(): array
    {
        if (!$this->config->isEnabled()) {
            return ['enabled' => false];
        }
        $store = $this->storeManager->getStore();
        $current = $this->config->applyHostAlias(PortalKey::parse((string)$store->getBaseUrl(UrlInterface::URL_TYPE_LINK)));

        return [
            'enabled' => true,
            'enforce' => $this->config->isEnforced(),
            'validateUrl' => '/rest/' . $store->getCode() . '/V1/redirect-checkout/validate',
            'portalKey' => $current['key'] ?? '',
            'storeCode' => (string)$store->getCode(),
            'transferPath' => 'redirectcheckout/cart/transfer',
            'homeUrl' => (string)$store->getBaseUrl(UrlInterface::URL_TYPE_LINK),
            'homeEntry' => $this->config->flag('ui/home_entry_enabled'),
            'indicator' => $this->config->flag('ui/indicator_enabled'),
            'replaceCartEstimation' => $this->config->flag('ui/replace_cart_estimation'),
        ];
    }
}
