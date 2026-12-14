define(['jquery'], function ($) {
    'use strict';

    /**
     * @param {String} url
     * @param {String} zip
     * @param {String} context home|checkout|cart|saved_address
     * @return {jqXHR}
     */
    return function (url, zip, context) {
        return $.ajax({
            url: url,
            type: 'POST',
            global: false,
            dataType: 'json',
            contentType: 'application/json',
            data: JSON.stringify({zip: zip, context: context})
        });
    };
});
