/**
 * Bloque "¿Dónde recibirás tus muebles?": captura el CP, consulta la cobertura y muestra el caso 1, 2a, 2b, 3 o 4.
 * Contextos: home, checkout y cart.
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
            var saved, fromUrl;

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
            fromUrl = this.zipFromUrl();
            if (fromUrl) {
                this.zip(fromUrl);
            } else if (saved && saved.zip) {
                this.zip(saved.zip);
            }

            if (this.context === 'cart') {
                $('body').toggleClass('redirect-checkout-replace-estimation', !!this.rcConfig.replaceCartEstimation);
            }
            if (this.context === 'checkout') {
                this.bindFormPostcode();
            }
            if (this.zip() && (this.context !== 'home' || fromUrl)) {
                this.consult();
            }
            if (this.context === 'home' && window.location.hash === '#cambiar-cp') {
                this.focusInput();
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

            if (!this.rcConfig.enabled) {
                return false;
            }

            return !(this.context === 'checkout' && parseInt(quoteData.is_virtual, 10) === 1);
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
                if (this.context === 'checkout') {
                    checkoutCoverage.result(result.case);
                    if (result.case === '1') {
                        prefill(result);
                    }
                }
            }.bind(this)).fail(function () {
                this.result(null);
                this.error($t('No pudimos consultar tu código postal. Intenta de nuevo.'));
                if (this.context === 'checkout') {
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
         * CP en la URL (?cp=12345), usado al llegar desde otro portal.
         */
        zipFromUrl: function () {
            var match = /[?&]cp=(\d{5})(?:&|#|$)/.exec(window.location.search);

            return match ? match[1] : '';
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
