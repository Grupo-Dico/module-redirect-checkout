<?php
/**
 * @author GDMexico Team
 * @package GDMexico_RedirectCheckout
 * @copyright Copyright (c) 2026 GDMexico.
 */
declare(strict_types=1);

namespace GDMexico\RedirectCheckout\Block;

use GDMexico\RedirectCheckout\Model\JsConfig;
use Magento\Framework\View\Element\Template;
use Magento\Framework\View\Element\Template\Context;

/**
 * Consulta de cobertura en "Estimación de envío" del carrito (diseño DW-416, página 4).
 * Solo se muestra con el módulo activo. Magento únicamente pinta el resumen del carrito (cart.summary)
 * cuando hay productos, por lo que con el carrito vacío no aparece.
 */
class CartCoverage extends Template
{
    /** @var string */
    protected $_template = 'GDMexico_RedirectCheckout::cart/coverage.phtml';

    /** @var JsConfig */
    private $jsConfig;

    public function __construct(Context $context, JsConfig $jsConfig, array $data = [])
    {
        parent::__construct($context, $data);
        $this->jsConfig = $jsConfig;
    }

    /**
     * @return string
     */
    public function getJsLayout()
    {
        return (string)json_encode([
            'components' => [
                'redirect-checkout-cart' => [
                    'component' => 'GDMexico_RedirectCheckout/js/view/coverage-form',
                    'config' => [
                        'context' => 'cart',
                        'redirectConfig' => $this->jsConfig->get(),
                    ],
                ],
            ],
        ]);
    }

    /**
     * @inheritdoc
     */
    protected function _toHtml()
    {
        $config = $this->jsConfig->get();
        if (empty($config['enabled'])) {
            return '';
        }
        return parent::_toHtml();
    }
}
