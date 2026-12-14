define([
    'jquery',
    'mage/translate',
    'mage/cookies',
    'Magento_Ui/js/modal/modal'
], function ($, $t) {
    'use strict';

    function formKey() {
        return $.mage.cookies.get('form_key') || $('input[name="form_key"]').first().val() || '';
    }

    /**
     * Copia de carrito entre zonas del mismo dominio: POST al store destino.
     */
    function postTransfer(config, result) {
        var $form = $('<form method="post"/>').attr('action', result.target.url + config.transferPath),
            fields = {form_key: formKey(), from_store: config.storeCode, zip: result.zip};

        $.each(fields, function (name, value) {
            $form.append($('<input type="hidden"/>').attr('name', name).val(value));
        });
        $('body').append($form);
        $form.trigger('submit');
    }

    function goToPortal(result) {
        var url = result.target.url + (result.target.url.indexOf('?') === -1 ? '?' : '&') + 'cp=' + encodeURIComponent(result.zip);

        window.location.assign(url);
    }

    /**
     * Confirmación explícita del traslado (sin contador ni redirección automática).
     *
     * 2a con carrito transferible: se conserva el carrito y se revisan productos y precios.
     * 2b, o 2a sin store destino en esta instalación: se avisa que comienza una compra nueva.
     *
     * @param {Object} result
     * @param {Object} config redirectConfig
     * @param {Function} [onChange] Se invoca al elegir "Cambiar código postal"
     */
    return function (result, config, onChange) {
        var transferable = result.case === '2a' && result.target.cart_transferable,
            label = result.target.same_region ? result.target.zone_label : result.target.region_label,
            $content = $('<div class="redirect-checkout-confirm"/>'),
            buttons = [],
            text;

        if (transferable) {
            text = $t('Sí entregamos en tu código postal. Corresponde a nuestra zona de %1. ' +
                'Revisaremos tus productos con los precios y la disponibilidad de esa zona antes de continuar.');
            buttons.push({
                text: $t('Revisar mi carrito para esta zona'),
                class: 'action primary',
                click: function () {
                    this.closeModal();
                    postTransfer(config, result);
                }
            });
        } else {
            text = $t('Tu código postal corresponde a nuestra región de %1. ' +
                'Si continúas, iniciarás una compra nueva en ese portal (tu carrito actual no se transfiere).');
            buttons.push({
                text: $t('Ir al portal de %1').replace('%1', label),
                class: 'action primary',
                click: function () {
                    this.closeModal();
                    goToPortal(result);
                }
            });
        }
        buttons.push({
            text: $t('Cambiar código postal'),
            class: 'action secondary',
            click: function () {
                this.closeModal();
                if (typeof onChange === 'function') {
                    onChange();
                }
            }
        });

        $content.append($('<p/>').text(text.replace('%1', label)));
        $content.modal({
            type: 'popup',
            modalClass: 'redirect-checkout-modal',
            title: $t('Confirma tu zona de entrega'),
            buttons: buttons,
            closed: function () {
                $content.remove();
            }
        });
        $content.modal('openModal');
    };
});
