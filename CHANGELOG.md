# Changelog

## [Sin publicar] - DW-416

### Agregado
- Endpoint `POST /V1/redirect-checkout/validate` que clasifica el CP en los casos 1, 2a, 2b, 3 y 4.
- Registro en `sepomex_missing` y `sepomex_redirects` con la semántica vigente, con deduplicación y límite por IP.
- Checkout con secciones 1 Datos de contacto, 2 Dirección de entrega ("¿Dónde recibirás tus muebles?") y 3 Método de envío; dirección y métodos ocultos hasta tener cobertura.
- Host equivalente por ambiente (`host_aliases`) para pruebas.
- Alerta en Métodos de envío para direcciones guardadas sin cobertura.
- Copia de carrito entre zonas del mismo dominio (caso 2a) con resumen de revisión.
- Guard de servidor sobre `saveAddressInformation` (modo solo registrar o bloquear).
- Configuración en *Ventas > Validación de código postal*.

### Cambiado
- El alcance se limita al checkout: se retiraron la captura en home, el indicador "Entrega en {ciudad}" y el bloque del carrito.
- Se reincorpora la consulta de cobertura en "Estimación de envío" del carrito según el diseño (página 4).
