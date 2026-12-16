/**
 * Expone rcLayout para la plantilla de envío y, con "Bloquear envío sin cobertura" activo,
 * no deja avanzar a Método de envío si el CP no es caso 1.
 */
define([
    'Magento_Checkout/js/model/quote',
    'mage/translate',
    'GDMexico_RedirectCheckout/js/model/zip-state',
    'GDMexico_RedirectCheckout/js/model/coverage'
], function (quote, $t, zipState, coverage) {
    'use strict';

    return function (target) {
        return target.extend({
            /** Secciones del diseño DW-416 en la plantilla de envío. */
            rcLayout: !!((window.checkoutConfig || {}).redirectCheckout || {}).enabled,

            /**
             * @return {Boolean}
             */
            validateShippingInformation: function () {
                var config = (window.checkoutConfig || {}).redirectCheckout || {},
                    valid = this._super(),
                    address,
                    zip,
                    result;

                if (!valid || !config.enabled || !config.enforce) {
                    return valid;
                }

                address = quote.shippingAddress();
                zip = address && address.postcode ? String(address.postcode).replace(/\D/g, '') : '';
                result = zip ? zipState.recall(zip) : null;

                if (result && result.case === '1') {
                    return true;
                }
                if (zip && !result) {
                    coverage.consult(config, zip, 'checkout');
                    this.errorValidationMessage($t('Estamos verificando tu código postal. Intenta de nuevo en unos segundos.'));

                    return false;
                }
                this.errorValidationMessage($t('Necesitamos confirmar la cobertura de tu código postal antes de continuar.'));

                return false;
            }
        });
    };
});
