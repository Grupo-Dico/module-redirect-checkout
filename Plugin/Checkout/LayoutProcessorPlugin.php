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
        $shipping = &$jsLayout['components']['checkout']['children']['steps']['children']['shipping-step']
            ['children']['shippingAddress'];
        if (!is_array($shipping)) {
            return $jsLayout;
        }

        // Plantilla con las secciones del diseño. Se asigna aquí y no con un "map" de RequireJS para no depender
        // del orden de los módulos en app/etc/config.php (LeanCommerce_SmartCheckout también reemplaza esta plantilla).
        $shipping['config']['template'] = 'GDMexico_RedirectCheckout/shipping';

        $fields = &$shipping['children']['shipping-address-fieldset']['children'];
        if (isset($fields['requiere_factura']) && is_array($fields['requiere_factura'])) {
            $fields['requiere_factura']['label'] = __('¿Requieres factura?');
        }
        return $jsLayout;
    }
}
