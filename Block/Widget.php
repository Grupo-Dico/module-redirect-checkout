<?php
/**
 * @author GDMexico Team
 * @package GDMexico_RedirectCheckout
 * @copyright Copyright (c) 2026 GDMexico.
 */
declare(strict_types=1);

namespace GDMexico\RedirectCheckout\Block;

use GDMexico\RedirectCheckout\Model\JsConfig;
use Magento\Checkout\Model\Session as CheckoutSession;
use Magento\Framework\View\Element\Template;
use Magento\Framework\View\Element\Template\Context;

/**
 * Monta un componente UI (home, indicador, carrito) con la configuración del módulo.
 *
 * Argumentos de layout: jsLayout (componentes), scope (nombre del componente raíz) y
 * feature (clave de ui/* que lo habilita: home_entry_enabled, indicator_enabled o cart).
 */
class Widget extends Template
{
    /** @var string */
    protected $_template = 'GDMexico_RedirectCheckout::widget.phtml';

    /** @var JsConfig */
    private $jsConfig;

    /** @var CheckoutSession */
    private $checkoutSession;

    public function __construct(
        Context $context,
        JsConfig $jsConfig,
        CheckoutSession $checkoutSession,
        array $data = []
    ) {
        parent::__construct($context, $data);
        $this->jsConfig = $jsConfig;
        $this->checkoutSession = $checkoutSession;
    }

    /**
     * JSON del árbol de componentes con la configuración del módulo inyectada en cada uno.
     *
     * @return string
     */
    public function getJsLayout()
    {
        $layout = $this->getData('jsLayout');
        $layout = is_array($layout) ? $layout : [];
        $config = $this->jsConfig->get();
        foreach (array_keys($layout['components'] ?? []) as $name) {
            $layout['components'][$name]['config']['redirectConfig'] = $config;
        }
        return json_encode($layout);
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
        $feature = (string)$this->getData('feature');
        $enabled = [
            'home_entry' => !empty($config['homeEntry']),
            'indicator' => !empty($config['indicator']),
            'cart' => $feature === 'cart' && (int)$this->checkoutSession->getQuote()->getItemsCount() > 0,
        ];
        if (isset($enabled[$feature]) && !$enabled[$feature]) {
            return '';
        }
        return parent::_toHtml();
    }
}
