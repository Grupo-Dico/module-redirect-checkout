define([
    'jquery',
    'mage/translate',
    'Magento_Ui/js/modal/modal'
], function ($, $t) {
    'use strict';

    function safeHref(url, prefixes) {
        var i;

        for (i = 0; i < prefixes.length; i++) {
            if (typeof url === 'string' && url.indexOf(prefixes[i]) === 0) {
                return url;
            }
        }

        return '';
    }

    /**
     * Selector de canal de asesoría: Tawk, llamada y WhatsApp.
     *
     * @param {Object} contact
     * @param {String} zip
     */
    return function (contact, zip) {
        var $content = $('<div class="redirect-checkout-contact"/>'),
            $list = $('<ul class="redirect-checkout-contact__list"/>'),
            tel = safeHref(contact.tel_url, ['tel:']),
            wa = safeHref(contact.whatsapp_url, ['https://wa.me/']),
            $tawk;

        $content.append($('<p/>').text($t('Elige cómo quieres que te ayudemos con el código postal %1.').replace('%1', zip)));

        if (contact.tawk && window.Tawk_API && typeof window.Tawk_API.maximize === 'function') {
            $tawk = $('<button type="button" class="action secondary"/>').text($t('Chat en línea'));
            $tawk.on('click', function () {
                $content.modal('closeModal');
                window.Tawk_API.maximize();
            });
            $list.append($('<li/>').append($tawk));
        }
        if (tel) {
            $list.append($('<li/>').append(
                $('<a class="action secondary"/>').attr('href', tel).text($t('Llamar') + (contact.phone ? ' ' + contact.phone : ''))
            ));
        }
        if (wa) {
            $list.append($('<li/>').append(
                $('<a class="action secondary" target="_blank" rel="noopener"/>').attr('href', wa).text($t('WhatsApp'))
            ));
        }
        if (!$list.children().length) {
            $content.append($('<p/>').text($t('Por el momento no hay canales de contacto configurados para este portal.')));
        } else {
            $content.append($list);
        }

        $content.modal({
            type: 'popup',
            modalClass: 'redirect-checkout-modal',
            title: $t('Contactar a un asesor'),
            buttons: [],
            closed: function () {
                $content.remove();
            }
        });
        $content.modal('openModal');
    };
});
