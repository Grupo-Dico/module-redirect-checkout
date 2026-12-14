/**
 * Alerta en "Métodos de envío" cuando la dirección guardada elegida no tiene cobertura (caso 2a, 2b, 3 o 4).
 */
define([
    'uiComponent',
    'ko',
    'jquery',
    'Magento_Checkout/js/model/quote',
    'GDMexico_RedirectCheckout/js/model/coverage',
    'GDMexico_RedirectCheckout/js/model/zip-state',
    'GDMexico_RedirectCheckout/js/action/show-confirm',
    'GDMexico_RedirectCheckout/js/action/show-contact'
], function (Component, ko, $, quote, coverage, zipState, showConfirm, showContact) {
    'use strict';

    return Component.extend({
        defaults: {
            template: 'GDMexico_RedirectCheckout/saved-address-alert',
            result: null
        },

        /**
         * @inheritdoc
         */
        initialize: function () {
            this._super();
            this.rcConfig = (window.checkoutConfig || {}).redirectCheckout || {};
            if (this.rcConfig.enabled) {
                quote.shippingAddress.subscribe(this.onAddressChange, this);
                this.onAddressChange(quote.shippingAddress());
            }

            return this;
        },

        /**
         * @inheritdoc
         */
        initObservable: function () {
            this._super().observe(['result']);

            return this;
        },

        onAddressChange: function (address) {
            var zip = address && address.customerAddressId && address.postcode ?
                String(address.postcode).replace(/\D/g, '') : '';

            this.result(null);
            if (!/^\d{5}$/.test(zip)) {
                return;
            }
            coverage.consult(this.rcConfig, zip, 'saved_address').done(function (result) {
                this.result(result.case === '1' ? null : result);
            }.bind(this));
        },

        isVisible: function () {
            return !!this.result();
        },

        canRedirect: function () {
            return !!this.result() && (this.result().case === '2a' || this.result().case === '2b');
        },

        editAddress: function () {
            var $target = $('#checkout-step-shipping');

            if ($target.length) {
                $target.get(0).scrollIntoView({behavior: 'smooth', block: 'start'});
            }
        },

        redirect: function () {
            showConfirm(this.result(), this.rcConfig, this.editAddress);
        },

        contactAdvisor: function () {
            showContact(this.result().contact || {}, this.result().zip);
        }
    });
});
