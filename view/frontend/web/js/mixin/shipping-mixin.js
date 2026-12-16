/**
 * Expone rcLayout para la plantilla de envío y, con "Bloquear envío sin cobertura" activo,
 * no deja avanzar a Método de envío si el CP no es caso 1.
 */
define([
    'Magento_Checkout/js/model/quote',
    'mage/translate',
    'GDMexico_RedirectCheckout/js/model/zip-state',
    'GDMexico_RedirectCheckout/js/model/coverage',
    'GDMexico_RedirectCheckout/js/model/checkout-coverage'
], function (quote, $t, zipState, coverage, checkoutCoverage) {
    'use strict';

    return function (target) {
        return target.extend({
            /** Secciones del diseño DW-416 en la plantilla de envío. */
            rcLayout: !!((window.checkoutConfig || {}).redirectCheckout || {}).enabled,

            /**
             * Formulario de dirección visible solo con cobertura (caso 1) o si la consulta falló.
             * Con el módulo apagado siempre se muestra. Se usa como rcShowForm() en la plantilla:
             * al leer el observable dentro del binding, KO lo vuelve a evaluar cuando cambia.
             *
             * @return {Boolean}
             */
            rcShowForm: function () {
                var value = checkoutCoverage.result();

                if (!((window.checkoutConfig || {}).redirectCheckout || {}).enabled) {
                    return true;
                }

                return value === '1' || value === 'error';
            },

            /**
             * Métodos de envío: con dirección nueva se muestran solo con cobertura. Con direcciones guardadas
             * siempre se muestran (la alerta de dirección guardada valida el CP elegido).
             *
             * @return {Boolean}
             */
            rcShowMethods: function () {
                return !this.isFormInline || this.rcShowForm();
            },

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
