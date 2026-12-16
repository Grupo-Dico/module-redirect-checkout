<?php
/**
 * @author GDMexico Team
 * @package GDMexico_RedirectCheckout
 * @copyright Copyright (c) 2026 GDMexico.
 */
declare(strict_types=1);

namespace GDMexico\RedirectCheckout\Plugin\Checkout;

use GDMexico\RedirectCheckout\Model\Config;
use Magento\Checkout\Block\Checkout\LayoutProcessor;

/**
 * Ajustes del formulario de envío del diseño DW-416. Corre después de LeanCommerce_CustomCheckout (sortOrder 10).
 */
class LayoutProcessorPlugin
{
    /** @var Config */
    private $config;

    public function __construct(Config $config)
    {
        $this->config = $config;
    }

    /**
     * @param LayoutProcessor $subject
     * @param array $jsLayout
     * @return array
     */
    public function afterProcess(LayoutProcessor $subject, $jsLayout)
    {
        if (!$this->config->isEnabled()) {
            return $jsLayout;
        }
        $fields = &$jsLayout['components']['checkout']['children']['steps']['children']['shipping-step']
            ['children']['shippingAddress']['children']['shipping-address-fieldset']['children'];
        if (isset($fields['requiere_factura']) && is_array($fields['requiere_factura'])) {
            $fields['requiere_factura']['label'] = __('¿Requieres factura?');
        }
        return $jsLayout;
    }
}
