<?php
/**
 * @author GDMexico Team
 * @package GDMexico_RedirectCheckout
 * @copyright Copyright (c) 2026 GDMexico.
 */
declare(strict_types=1);

namespace GDMexico\RedirectCheckout\Observer;

use GDMexico\RedirectCheckout\Model\Config;
use Magento\Framework\Event\Observer;
use Magento\Framework\Event\ObserverInterface;
use Magento\Framework\View\Page\Config as PageConfig;

/**
 * Retira el script anterior de LeanCommerce_Sepomex (modal con contador de 15 s) cuando el módulo está activo.
 */
class RemoveLegacyZipScript implements ObserverInterface
{
    private const LEGACY_ASSET = 'LeanCommerce_Sepomex::js/shipping_zipcodes.js';

    /** @var Config */
    private $config;

    /** @var PageConfig */
    private $pageConfig;

    public function __construct(Config $config, PageConfig $pageConfig)
    {
        $this->config = $config;
        $this->pageConfig = $pageConfig;
    }

    public function execute(Observer $observer): void
    {
        if ($observer->getData('full_action_name') !== 'checkout_index_index' || !$this->config->isEnabled()) {
            return;
        }
        $this->pageConfig->getAssetCollection()->remove(self::LEGACY_ASSET);
    }
}
