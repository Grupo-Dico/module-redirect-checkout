<?php
/**
 * @author GDMexico Team
 * @package GDMexico_RedirectCheckout
 * @copyright Copyright (c) 2026 GDMexico.
 */
declare(strict_types=1);

namespace GDMexico\RedirectCheckout\Controller\Cart;

use GDMexico\RedirectCheckout\Model\CartTransfer;
use GDMexico\RedirectCheckout\Model\Config;
use GDMexico\RedirectCheckout\Model\Labels;
use GDMexico\RedirectCheckout\Model\PortalKey;
use Magento\Framework\App\Action\HttpPostActionInterface;
use Magento\Framework\App\RequestInterface;
use Magento\Framework\Controller\Result\Redirect;
use Magento\Framework\Controller\Result\RedirectFactory;
use Magento\Framework\Exception\NoSuchEntityException;
use Magento\Framework\Message\ManagerInterface;
use Magento\Framework\UrlInterface;
use Magento\Store\Model\StoreManagerInterface;
use Psr\Log\LoggerInterface;

/**
 * POST {portal destino}/redirectcheckout/cart/transfer (form_key obligatorio).
 * Se ejecuta ya en el store destino. Siempre termina en el carrito, con avisos de revisión.
 */
class Transfer implements HttpPostActionInterface
{
    /** @var RequestInterface */
    private $request;

    /** @var RedirectFactory */
    private $redirectFactory;

    /** @var ManagerInterface */
    private $messageManager;

    /** @var CartTransfer */
    private $cartTransfer;

    /** @var Config */
    private $config;

    /** @var Labels */
    private $labels;

    /** @var StoreManagerInterface */
    private $storeManager;

    /** @var LoggerInterface */
    private $logger;

    public function __construct(
        RequestInterface $request,
        RedirectFactory $redirectFactory,
        ManagerInterface $messageManager,
        CartTransfer $cartTransfer,
        Config $config,
        Labels $labels,
        StoreManagerInterface $storeManager,
        LoggerInterface $logger
    ) {
        $this->request = $request;
        $this->redirectFactory = $redirectFactory;
        $this->messageManager = $messageManager;
        $this->cartTransfer = $cartTransfer;
        $this->config = $config;
        $this->labels = $labels;
        $this->storeManager = $storeManager;
        $this->logger = $logger;
    }

    public function execute(): Redirect
    {
        $redirect = $this->redirectFactory->create()->setPath('checkout/cart');
        if (!$this->config->isEnabled() || !$this->config->isCartTransferEnabled()) {
            return $redirect;
        }

        try {
            $result = $this->cartTransfer->transfer(trim((string)$this->request->getParam('from_store')));
        } catch (NoSuchEntityException $e) {
            return $redirect;
        } catch (\Throwable $e) {
            $this->logger->error('GDMexico_RedirectCheckout: falló el traslado de carrito', [
                'exception' => $e->getMessage(),
            ]);
            $this->messageManager->addErrorMessage(
                __('No pudimos revisar tu carrito para esta zona. Verifica tus productos antes de continuar.')
            );
            return $redirect;
        }

        if ($result['skipped'] !== '') {
            return $redirect;
        }

        $current = $this->config->applyHostAlias(PortalKey::parse(
            (string)$this->storeManager->getStore()->getBaseUrl(UrlInterface::URL_TYPE_LINK)
        ));
        $zone = $current !== null ? $this->labels->zone($current['key'], $current['code']) : '';
        $this->messageManager->addSuccessMessage(
            __('Revisamos tu carrito con los precios y la disponibilidad de la zona %1.', $zone)
        );
        foreach ($result['issues'] as $issue) {
            $this->messageManager->addWarningMessage($issue);
        }
        return $redirect;
    }
}
