/**
 * Bloque "¿Dónde recibirás tus muebles?": captura el CP, consulta la cobertura y muestra el caso 1, 2a, 2b, 3 o 4.
 * Contextos: checkout (sección Dirección de entrega) y cart (Estimación de envío del carrito).
 */
define([
    'uiComponent',
    'jquery',
    'mage/translate',
    'GDMexico_RedirectCheckout/js/model/zip-state',
    'GDMexico_RedirectCheckout/js/model/coverage',
    'GDMexico_RedirectCheckout/js/model/address-prefill',
    'GDMexico_RedirectCheckout/js/model/checkout-coverage',
    'GDMexico_RedirectCheckout/js/action/show-confirm',
    'GDMexico_RedirectCheckout/js/action/show-contact'
], function (Component, $, $t, zipState, coverage, prefill, checkoutCoverage, showConfirm, showContact) {
    'use strict';

    var ZIP_PATTERN = /^\d{5}$/;

    return Component.extend({
        defaults: {
            template: 'GDMexico_RedirectCheckout/coverage-form',
            context: 'checkout',
            redirectConfig: null,
            zip: '',
            result: null,
            loading: false,
            error: '',
            validatedZip: '',
            inputId: ''
        },

        /**
         * @inheritdoc
         */
        initialize: function () {
            var saved;

            this._super();

            this.rcConfig = this.redirectConfig || (window.checkoutConfig || {}).redirectCheckout || {};
            this.inputId = 'redirect-checkout-zip-' + this.context;
            if (!this.rcConfig.enabled) {
                return this;
            }

            this.zip.subscribe(function (value) {
                var digits = String(value || '').replace(/\D/g, '').slice(0, 5);

                if (digits !== value) {
                    this.zip(digits);
                }
            }, this);

            saved = zipState.init(this.rcConfig.portalKey);
            if (saved && saved.zip) {
                this.zip(saved.zip);
            }
            if (this.isCart()) {
                this.mountInCartEstimation();
            } else {
                this.bindFormPostcode();
            }
            // CP consultado antes en este portal: se revalida al entrar (CA02).
            if (this.zip()) {
                this.consult();
            }

            return this;
        },

        /**
         * @inheritdoc
         */
        initObservable: function () {
            this._super().observe(['zip', 'result', 'loading', 'error']);

            return this;
        },

        isVisible: function () {
            var quoteData = (window.checkoutConfig || {}).quoteData || {};

            return !!this.rcConfig.enabled && parseInt(quoteData.is_virtual, 10) !== 1;
        },

        isCart: function () {
            return this.context === 'cart';
        },

        /**
         * Carrito: cualquier resultado distinto del caso 1 se presenta como "sin cobertura" (diseño, página 4).
         */
        cartNoCoverage: function () {
            return !!this.result() && this.result().case !== '1';
        },

        /**
         * Coloca el bloque dentro de "Estimación de envío" y oculta el formulario nativo.
         * El bloque nativo no se elimina: cart/shipping.phtml define window.checkoutConfig, necesario para los totales.
         */
        mountInCartEstimation: function () {
            var tries = 0;

            (function attempt() {
                var $own = $('.redirect-checkout-widget--cart'),
                    $target = $('#block-shipping #block-summary');

                if ($own.length && $target.length) {
                    $target.prepend($own);
                    $('body').addClass('redirect-checkout-cart-active');
                } else if (tries++ < 50) {
                    setTimeout(attempt, 100);
                }
            })();
        },

        caseIs: function (id) {
            return !!this.result() && this.result().case === id;
        },

        isTransfer: function () {
            return this.caseIs('2a') || this.caseIs('2b');
        },

        cardClass: function () {
            var id = this.result() ? this.result().case : '';

            return 'redirect-checkout-card redirect-checkout-card--' + (id === '1' ? 'ok' : 'warning');
        },

        locationLabel: function () {
            var result = this.result(),
                parts = [];

            if (!result) {
                return '';
            }
            if (result.city) {
                parts.push(result.city);
            }
            if (result.state && result.state !== result.city) {
                parts.push(result.state);
            }

            return parts.join(', ');
        },

        /**
         * Consulta de cobertura (botón o Enter).
         */
        consult: function () {
            var zip = String(this.zip() || '').replace(/\D/g, '');

            if (!zip) {
                this.error($t('Ingresa tu código postal.'));

                return;
            }
            this.error('');
            this.loading(true);

            coverage.consult(this.rcConfig, zip, this.context).done(function (result) {
                this.result(result);
                this.validatedZip = zip;
                if (!this.isCart()) {
                    checkoutCoverage.result(result.case);
                    if (result.case === '1') {
                        prefill(result);
                    }
                }
            }.bind(this)).fail(function () {
                this.result(null);
                this.error($t('No pudimos consultar tu código postal. Intenta de nuevo.'));
                if (!this.isCart()) {
                    // Si el servicio falla no se bloquea la captura de la dirección.
                    checkoutCoverage.result('error');
                }
            }.bind(this)).always(function () {
                this.loading(false);
            }.bind(this));
        },

        goToZone: function () {
            showConfirm(this.result(), this.rcConfig, this.focusInput.bind(this));
        },

        contactAdvisor: function () {
            var result = this.result();

            showContact(result.contact || {}, result.zip);
        },

        focusInput: function () {
            var self = this,
                tries = 0;

            (function attempt() {
                var $input = $('#' + self.inputId);

                if ($input.length) {
                    $input.trigger('focus').get(0).scrollIntoView({block: 'center'});
                } else if (tries++ < 30) {
                    setTimeout(attempt, 100);
                }
            })();
        },


        /**
         * Si el usuario cambia el CP del formulario de dirección, se vuelve a consultar.
         */
        bindFormPostcode: function () {
            var self = this;

            $(document).off('focusout.redirectCheckout').on('focusout.redirectCheckout', 'input[name="postcode"]', function () {
                var value = String($(this).val() || '').replace(/\D/g, '');

                if (ZIP_PATTERN.test(value) && value !== self.validatedZip && !self.loading()) {
                    self.zip(value);
                    self.consult();
                }
            });
        }
    });
});
