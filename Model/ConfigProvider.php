<?php
/**
 * @author GDMexico Team
 * @package GDMexico_RedirectCheckout
 * @copyright Copyright (c) 2026 GDMexico.
 */
declare(strict_types=1);

namespace GDMexico\RedirectCheckout\Model;

use Magento\Checkout\Model\ConfigProviderInterface;

class ConfigProvider implements ConfigProviderInterface
{
    /** @var JsConfig */
    private $jsConfig;

    public function __construct(JsConfig $jsConfig)
    {
        $this->jsConfig = $jsConfig;
    }

    /**
     * @inheritdoc
     */
    public function getConfig(): array
    {
        return ['redirectCheckout' => $this->jsConfig->get()];
    }
}
