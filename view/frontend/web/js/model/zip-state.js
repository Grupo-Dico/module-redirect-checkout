/**
 * CP consultado en el checkout. Se guarda en localStorage con la clave del portal para no mezclar
 * datos entre store codes del mismo host y revalidarlo al volver al checkout.
 */
define(['ko'], function (ko) {
    'use strict';

    var STORAGE_KEY = 'gdm-redirect-checkout',
        TTL = 24 * 60 * 60 * 1000,
        results = {},
        current = ko.observable(null);

    function read() {
        try {
            return JSON.parse(window.localStorage.getItem(STORAGE_KEY));
        } catch (e) {
            return null;
        }
    }

    function write(value) {
        try {
            if (value) {
                window.localStorage.setItem(STORAGE_KEY, JSON.stringify(value));
            } else {
                window.localStorage.removeItem(STORAGE_KEY);
            }
        } catch (e) {
            // localStorage no disponible (modo privado): el estado vive solo en memoria.
        }
    }

    return {
        current: current,

        /**
         * Carga el estado guardado. Si pertenece a otro portal conserva solo el CP.
         */
        init: function (portalKey) {
            var saved = read();

            if (!saved || !saved.zip || Date.now() - saved.ts > TTL) {
                current(null);

                return null;
            }
            if (saved.portalKey !== portalKey) {
                saved = {zip: saved.zip, ts: saved.ts};
            }
            current(saved);

            return saved;
        },

        save: function (result, portalKey) {
            var state = {
                zip: result.zip,
                city: result.city || '',
                case: result.case,
                portalKey: portalKey,
                ts: Date.now()
            };

            results[result.zip] = result;
            write(state);
            current(state);
        },

        recall: function (zip) {
            return results[zip] || null;
        },

        clear: function () {
            results = {};
            write(null);
            current(null);
        }
    };
});
