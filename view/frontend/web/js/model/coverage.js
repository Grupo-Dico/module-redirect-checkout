/**
 * Consulta de cobertura compartida por home, checkout, carrito y dirección guardada.
 */
define([
    'jquery',
    'GDMexico_RedirectCheckout/js/action/validate-zip',
    'GDMexico_RedirectCheckout/js/model/zip-state'
], function ($, validateZip, zipState) {
    'use strict';

    return {
        /**
         * @param {Object} config redirectConfig
         * @param {String} zip
         * @param {String} context
         * @return {Promise}
         */
        consult: function (config, zip, context) {
            var deferred = $.Deferred();

            validateZip(config.validateUrl, zip, context).done(function (result) {
                if (result && result.case && result.case !== 'disabled') {
                    zipState.save(result, config.portalKey);
                    deferred.resolve(result);
                } else {
                    deferred.reject();
                }
            }).fail(function () {
                deferred.reject();
            });

            return deferred.promise();
        }
    };
});
