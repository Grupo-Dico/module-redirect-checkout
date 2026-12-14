/**
 * Indicador "Entrega en {ciudad} · Cambiar código postal".
 */
define([
    'uiComponent',
    'jquery',
    'GDMexico_RedirectCheckout/js/model/zip-state',
    'GDMexico_RedirectCheckout/js/model/coverage'
], function (Component, $, zipState, coverage) {
    'use strict';

    return Component.extend({
        defaults: {
            template: 'GDMexico_RedirectCheckout/indicator',
            redirectConfig: null
        },

        /**
         * @inheritdoc
         */
        initialize: function () {
            var saved;

            this._super();
            this.rcConfig = this.redirectConfig || {};
            if (!this.rcConfig.enabled) {
                return this;
            }

            saved = zipState.init(this.rcConfig.portalKey);
            // El CP viene de otro portal: se revalida una vez para conocer la ciudad y el caso.
            if (saved && saved.zip && !saved.case) {
                coverage.consult(this.rcConfig, saved.zip, 'home');
            }

            return this;
        },

        city: function () {
            var state = zipState.current();

            return state && state.case === '1' ? state.city : '';
        },

        isVisible: function () {
            return !!this.rcConfig.enabled && this.city() !== '';
        },

        canChange: function () {
            return !!this.rcConfig.homeEntry;
        },

        change: function () {
            var onHome = window.location.href.split('#')[0].replace(/\/?(\?.*)?$/, '/') ===
                String(this.rcConfig.homeUrl || '').replace(/\/?$/, '/');

            if (onHome) {
                window.location.hash = '';
                window.location.hash = '#cambiar-cp';
                $('input[id^="redirect-checkout-zip-home"]').trigger('focus');

                return;
            }
            window.location.assign(String(this.rcConfig.homeUrl || '/') + '#cambiar-cp');
        }
    });
});
