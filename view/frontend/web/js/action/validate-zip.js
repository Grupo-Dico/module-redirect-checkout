define(['jquery'], function ($) {
    'use strict';

    /**
     * @param {String} url
     * @param {String} zip
     * @param {String} context home|checkout|cart|saved_address
     * @return {jqXHR}
     */
    return function (url, zip, context) {
        var deferred = $.Deferred();

        $.ajax({
            url: url,
            type: 'POST',
            global: false,
            dataType: 'json',
            contentType: 'application/json',
            data: JSON.stringify({zip: zip, context: context})
        }).done(function (response) {
            var result = response;

            // El servicio REST devuelve el objeto serializado como texto.
            if (typeof response === 'string') {
                try {
                    result = JSON.parse(response);
                } catch (e) {
                    deferred.reject();

                    return;
                }
            }
            deferred.resolve(result);
        }).fail(function () {
            deferred.reject();
        });

        return deferred.promise();
    };
});
