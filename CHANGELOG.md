# Changelog

## [Sin publicar] - DW-416

### Agregado
- Endpoint `POST /V1/redirect-checkout/validate` que clasifica el CP en los casos 1, 2a, 2b, 3 y 4.
- Registro en `sepomex_missing` y `sepomex_redirects` con la semántica vigente, con deduplicación y límite por IP.
- Bloque de cobertura en checkout, carrito y home; indicador "Entrega en {ciudad}".
- Alerta en Métodos de envío para direcciones guardadas sin cobertura.
- Copia de carrito entre zonas del mismo dominio (caso 2a) con resumen de revisión.
- Guard de servidor sobre `saveAddressInformation` (modo solo registrar o bloquear).
- Configuración en *Ventas > Validación de código postal*.
