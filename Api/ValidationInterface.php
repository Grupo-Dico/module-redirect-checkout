<?php
/**
 * @author GDMexico Team
 * @package GDMexico_RedirectCheckout
 * @copyright Copyright (c) 2026 GDMexico.
 */
declare(strict_types=1);

namespace GDMexico\RedirectCheckout\Api;

interface ValidationInterface
{
    public const CONTEXT_HOME = 'home';
    public const CONTEXT_CHECKOUT = 'checkout';
    public const CONTEXT_CART = 'cart';
    public const CONTEXT_SAVED_ADDRESS = 'saved_address';

    /**
     * Clasifica un código postal respecto al portal actual (casos 1, 2a, 2b, 3 y 4).
     *
     * Devuelve un objeto JSON serializado como texto. Magento REST convierte los arreglos
     * asociativos en listas y perdería los nombres de los campos.
     *
     * @param string $zip
     * @param string $context home|checkout|cart|saved_address
     * @return string
     * @throws \Magento\Framework\Webapi\Exception
     */
    public function validate(string $zip, string $context = self::CONTEXT_CHECKOUT): string;
}
