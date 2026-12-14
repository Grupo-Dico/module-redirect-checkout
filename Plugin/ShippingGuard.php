<?php
/**
 * @author GDMexico Team
 * @package GDMexico_RedirectCheckout
 * @copyright Copyright (c) 2026 GDMexico.
 */
declare(strict_types=1);

namespace GDMexico\RedirectCheckout\Plugin;

use GDMexico\RedirectCheckout\Model\Config;
use GDMexico\RedirectCheckout\Model\Validation;
use Magento\Checkout\Api\Data\ShippingInformationInterface;
use Magento\Framework\Exception\LocalizedException;
use Psr\Log\LoggerInterface;

/**
 * Validación de servidor: evita saltarse el bloque de cobertura editando el JavaScript.
 *
 * Con enforce = 0 solo escribe en el log del sistema.
 */
class ShippingGuard
{
    /** @var Config */
    private $config;

    /** @var Validation */
    private $validation;

    /** @var LoggerInterface */
    private $logger;

    public function __construct(Config $config, Validation $validation, LoggerInterface $logger)
    {
        $this->config = $config;
        $this->validation = $validation;
        $this->logger = $logger;
    }

    /**
     * @param object $subject
     * @param mixed $cartId
     * @param ShippingInformationInterface $addressInformation
     * @return null
     * @throws LocalizedException
     */
    public function beforeSaveAddressInformation($subject, $cartId, ShippingInformationInterface $addressInformation)
    {
        if (!$this->config->isEnabled()) {
            return null;
        }
        $address = $addressInformation->getShippingAddress();
        $zip = $address ? trim((string)$address->getPostcode()) : '';
        if ($zip === '') {
            return null;
        }

        $result = $this->validation->classify($zip, false);
        if ($result['case'] === Validation::CASE_AVAILABLE) {
            return null;
        }

        if ($this->config->isEnforced()) {
            throw new LocalizedException(
                __('No contamos con entrega disponible para el código postal %1 en este portal.', $zip)
            );
        }
        $this->logger->info('GDMexico_RedirectCheckout: envío con CP sin caso 1 (modo solo registrar)', [
            'zip' => $zip,
            'case' => $result['case'],
        ]);
        return null;
    }
}
