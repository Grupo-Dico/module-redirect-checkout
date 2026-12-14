/**
 * Prellenado de estado, municipio/ciudad y colonias de Sepomex en el formulario de dirección.
 * Conserva el contrato con los campos de CustomCheckout/SmartCheckout:
 * input oculto custom_attributes[colonia] y select auxiliar custom_attributes[colonias].
 */
define(['jquery'], function ($) {
    'use strict';

    function waitFor(selector, callback, tries) {
        if ($(selector).length) {
            callback();
        } else if (tries > 0) {
            setTimeout(function () {
                waitFor(selector, callback, tries - 1);
            }, 100);
        }
    }

    function apply(result) {
        var $zip = $('input[name="postcode"]'),
            $city = $('input[name="city"]'),
            $regionId = $('[name="region_id"]'),
            $colony = $($('.form-shipping-address input[name="custom_attributes[colonia]"]')[0]),
            $colonySelect = $('select[name="custom_attributes[colonias]"]'),
            region = result.state === 'México' ? 'Estado de México' : result.state;

        if ($colony.length) {
            $colony.hide();
            if (!$colonySelect.length) {
                $colony.before('<select name="custom_attributes[colonias]" class="select"></select>');
                $colonySelect = $('select[name="custom_attributes[colonias]"]');
            }
            $colonySelect.off('change.redirectCheckout').on('change.redirectCheckout', function () {
                $colony.val($(this).val());
                $colony.trigger('change');
                $colony.trigger('focusout');
            });
            $colonySelect.empty().append($('<option/>').val('').text(''));
            $.each(result.colonies || [], function (index, name) {
                var $option = $('<option/>').val(name).text(name);

                if (index === 0) {
                    $option.prop('selected', true);
                    $colony.val(name);
                }
                $colonySelect.append($option);
            });
        }

        if ($zip.val() !== result.zip) {
            $zip.val(result.zip).trigger('change');
        }
        $city.val(result.municipality).trigger('change');
        $regionId.find('option').filter(function () {
            return $(this).text() === region;
        }).prop('selected', true);

        if ($colony.length) {
            $colony.trigger('change');
            $colony.trigger('focusout');
        }
        $regionId.trigger('change');
    }

    return function (result) {
        waitFor('input[name="postcode"]', function () {
            apply(result);
        }, 50);
    };
});
