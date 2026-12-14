<?php
/**
 * @author GDMexico Team
 * @package GDMexico_RedirectCheckout
 * @copyright Copyright (c) 2026 GDMexico.
 */
declare(strict_types=1);

namespace GDMexico\RedirectCheckout\Model;

use Magento\Catalog\Api\ProductRepositoryInterface;
use Magento\Catalog\Model\Product\Attribute\Source\Status;
use Magento\Checkout\Model\Session as CheckoutSession;
use Magento\Customer\Model\Session as CustomerSession;
use Magento\Framework\Exception\LocalizedException;
use Magento\Framework\Exception\NoSuchEntityException;
use Magento\Quote\Api\CartRepositoryInterface;
use Magento\Store\Model\StoreManagerInterface;
use Psr\Log\LoggerInterface;

/**
 * Copia el carrito del portal de origen al portal actual (misma sesión, distinto website).
 *
 * Magento guarda el carrito por website (quote_id_{websiteId}); cambiar de store code no lo traslada.
 * El carrito de origen no se modifica. El contenido del carrito destino se reemplaza por el de origen
 * para que repetir el traslado no duplique cantidades.
 */
class CartTransfer
{
    /** @var CheckoutSession */
    private $checkoutSession;

    /** @var CustomerSession */
    private $customerSession;

    /** @var CartRepositoryInterface */
    private $quoteRepository;

    /** @var ProductRepositoryInterface */
    private $productRepository;

    /** @var StoreManagerInterface */
    private $storeManager;

    /** @var LoggerInterface */
    private $logger;

    public function __construct(
        CheckoutSession $checkoutSession,
        CustomerSession $customerSession,
        CartRepositoryInterface $quoteRepository,
        ProductRepositoryInterface $productRepository,
        StoreManagerInterface $storeManager,
        LoggerInterface $logger
    ) {
        $this->checkoutSession = $checkoutSession;
        $this->customerSession = $customerSession;
        $this->quoteRepository = $quoteRepository;
        $this->productRepository = $productRepository;
        $this->storeManager = $storeManager;
        $this->logger = $logger;
    }

    /**
     * @param string $originStoreCode Store code del portal del que viene el usuario
     * @return array{copied:int,issues:string[],skipped:string}
     * @throws NoSuchEntityException
     */
    public function transfer(string $originStoreCode): array
    {
        $origin = $this->storeManager->getStore($originStoreCode);
        $destination = $this->storeManager->getStore();
        $result = ['copied' => 0, 'issues' => [], 'skipped' => ''];

        if ((int)$origin->getWebsiteId() === (int)$destination->getWebsiteId()) {
            $result['skipped'] = 'same_website';
            return $result;
        }

        $source = $this->loadSourceQuote((int)$origin->getWebsiteId());
        if ($source === null || !$source->getItemsCount()) {
            $result['skipped'] = 'empty';
            return $result;
        }

        $target = $this->checkoutSession->getQuote();
        if (!$target->getId()) {
            $this->quoteRepository->save($target);
            $this->checkoutSession->setQuoteId($target->getId());
        }
        $target->removeAllItems();

        $pairs = [];
        $websiteId = (int)$destination->getWebsiteId();
        foreach ($source->getAllVisibleItems() as $item) {
            $added = $this->addItem($target, $item, (int)$destination->getId(), $websiteId, $result['issues']);
            if ($added !== null) {
                $pairs[] = [$item, $added];
            }
        }

        $target->setStoreId((int)$destination->getId());
        $target->collectTotals();
        $this->quoteRepository->save($target);

        foreach ($pairs as [$item, $added]) {
            $this->compare($item, $added, $result['issues']);
        }
        if ((string)$source->getCouponCode() !== '') {
            $result['issues'][] = (string)__(
                'El cupón %1 no se transfirió. Vuelve a aplicarlo si corresponde en esta zona.',
                $source->getCouponCode()
            );
        }
        $result['copied'] = count($pairs);

        return $result;
    }

    private function loadSourceQuote(int $originWebsiteId): ?\Magento\Quote\Model\Quote
    {
        $quoteId = (int)$this->checkoutSession->getData('quote_id_' . $originWebsiteId);
        if ($quoteId === 0) {
            return null;
        }
        try {
            $quote = $this->quoteRepository->get($quoteId);
        } catch (NoSuchEntityException $e) {
            return null;
        }
        if (!$quote->getIsActive()) {
            return null;
        }
        $owner = (int)$quote->getCustomerId();
        if ($owner !== 0 && $owner !== (int)$this->customerSession->getCustomerId()) {
            return null;
        }
        return $quote;
    }

    /**
     * @param string[] $issues
     */
    private function addItem(
        \Magento\Quote\Model\Quote $target,
        \Magento\Quote\Model\Quote\Item $item,
        int $storeId,
        int $websiteId,
        array &$issues
    ): ?\Magento\Quote\Model\Quote\Item {
        $name = (string)$item->getName();
        try {
            $product = $this->productRepository->getById((int)$item->getProductId(), false, $storeId, true);
        } catch (NoSuchEntityException $e) {
            $issues[] = (string)__('"%1" no está disponible en esta zona y se quitó del carrito.', $name);
            return null;
        }

        $inWebsite = in_array($websiteId, array_map('intval', (array)$product->getWebsiteIds()), true);
        if (!$inWebsite || (int)$product->getStatus() !== Status::STATUS_ENABLED) {
            $issues[] = (string)__('"%1" no está disponible en esta zona y se quitó del carrito.', $name);
            return null;
        }

        try {
            $added = $target->addProduct($product, $item->getBuyRequest());
        } catch (LocalizedException $e) {
            $added = $e->getMessage();
        }
        if (is_string($added)) {
            $issues[] = (string)__('"%1" no se pudo agregar: %2', $name, $added);
            return null;
        }
        return $added;
    }

    /**
     * @param string[] $issues
     */
    private function compare(
        \Magento\Quote\Model\Quote\Item $original,
        \Magento\Quote\Model\Quote\Item $added,
        array &$issues
    ): void {
        $name = (string)$original->getName();
        if ((float)$added->getQty() !== (float)$original->getQty()) {
            $issues[] = (string)__(
                'La cantidad de "%1" cambió de %2 a %3 por disponibilidad en esta zona.',
                $name,
                (float)$original->getQty(),
                (float)$added->getQty()
            );
        }
        if (abs((float)$added->getPrice() - (float)$original->getPrice()) > 0.009) {
            $issues[] = (string)__(
                'El precio de "%1" cambió de $%2 a $%3 en esta zona.',
                $name,
                number_format((float)$original->getPrice(), 2),
                number_format((float)$added->getPrice(), 2)
            );
        }
    }
}
