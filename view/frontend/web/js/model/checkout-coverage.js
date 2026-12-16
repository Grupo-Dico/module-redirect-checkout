/**
 * Resultado de la consulta de cobertura en el checkout, compartido entre el bloque de CP y la plantilla de envío.
 * Valores: null (sin consultar), '1', '2a', '2b', '3', '4' o 'error'.
 */
define(['ko'], function (ko) {
    'use strict';

    return {
        result: ko.observable(null)
    };
});
