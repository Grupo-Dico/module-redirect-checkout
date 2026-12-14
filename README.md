# GDMexico_RedirectCheckout

Módulo Magento 2 para validar el código postal (CP) antes de capturar la dirección completa y para gestionar el traslado entre zonas y regiones sin contador ni redirección automática. Ticket **DW-416**, funcional *RF CODIGOS POSTALES 001 v1.0*.

Paquete Composer: `gdmexico/module-redirect-checkout`.

## Qué hace

| Caso | Condición | Resultado |
|---|---|---|
| 1 | CP en Sepomex y con tablerate en el portal actual, o portal actual en `exclusion_url` | "¡Tenemos cobertura en tu zona!" y prellenado de estado, municipio y colonias |
| 2a | `store_url` de otro store code del mismo host | Confirmación, copia del carrito a la zona destino y revisión de precios y disponibilidad |
| 2b | `store_url` de otro host | Confirmación con aviso de compra nueva (el carrito no se transfiere) |
| 3 | CP en Sepomex sin cobertura | Aviso y contacto con asesor. Registra `sepomex_missing` con `table_rates` |
| 4 | CP inexistente en Sepomex | Aviso y contacto con asesor. Registra `sepomex_missing` con `sepomex` |

Los casos 2a y 2b registran en `sepomex_redirects` (tipo `redirect`) cuando se muestra la oferta de traslado, igual que el flujo anterior.

Puntos de entrada: bloque "¿Dónde recibirás tus muebles?" en el checkout (región `before-form` de la dirección), alerta en "Métodos de envío" para direcciones guardadas, "Estimación de envío" del carrito, captura en home e indicador "Entrega en {ciudad}".

## Requisitos

- Magento 2.4.x. PHP según la versión de Magento.
- Tablas `sepomex`, `sepomex_missing` y `sepomex_redirects` (las crea `LeanCommerce_Sepomex`). El módulo solo las lee y escribe por SQL; no depende de sus clases.
- Tablerate activo por website (`carriers/tablerate/active`).
- Opcional: `Tawk_Widget` para ofrecer chat; `GDMexico_RestrictedShipping`.

## Instalación

En el `composer.json` del proyecto:

```json
{
    "repositories": [
        {
            "name": "redirect-checkout",
            "type": "vcs",
            "url": "git@github.com:Grupo-Dico/module-redirect-checkout.git"
        }
    ]
}
```

```bash
composer require gdmexico/module-redirect-checkout:dev-Feature/DW-416-redirect-dico   # rama de desarrollo
bin/magento module:enable GDMexico_RedirectCheckout
bin/magento setup:upgrade
bin/magento setup:di:compile
bin/magento setup:static-content:deploy es_MX -f
bin/magento cache:flush
```

El módulo no crea tablas ni cambia el esquema.

## Configuración

*Tiendas > Configuración > Ventas > Validación de código postal.*

| Ruta | Ámbito | Descripción |
|---|---|---|
| `redirect_checkout/general/enabled` | website | Activa el flujo nuevo. Valor inicial `0`: con `0` todo sigue como antes |
| `redirect_checkout/general/enforce` | website | `0` solo avisa y escribe en log. `1` bloquea el avance en navegador y servidor si el CP no es caso 1 |
| `redirect_checkout/general/exclusion_requires_tablerate` | website | `1` conserva el comportamiento anterior en portales excluidos |
| `redirect_checkout/general/log_dedupe_minutes` | default | Ventana de deduplicación por IP + CP + tipo + store. `0` la desactiva |
| `redirect_checkout/general/rate_limit_per_minute` | default | Límite de consultas por IP. `0` lo desactiva |
| `redirect_checkout/general/allowed_hosts` | default | Hosts permitidos como destino, por ejemplo `*.dico.com.mx,dico.com.mx` |
| `redirect_checkout/transfer/cart_transfer_enabled` | website | `0` presenta el caso 2a como compra nueva |
| `redirect_checkout/ui/*` | store | Captura en home, indicador y reemplazo de la estimación del carrito |
| `redirect_checkout/contact/*` | store | Teléfono, WhatsApp, mensaje de WhatsApp y Tawk del portal actual |
| `redirect_checkout/maps/regions_map` | default | `host\|Nombre\|teléfono\|whatsapp`, una línea por región |
| `redirect_checkout/maps/zones_map` | default | `host/store_code\|Nombre`, una línea por zona |

Si falta un nombre en los mapas, la zona usa el store code y la región usa el primer segmento del host.

### Puesta en marcha recomendada

1. Cargar mapas de zonas y regiones y datos de contacto.
2. Activar `enabled` en un solo website con `enforce = 0`.
3. Revisar `var/log` y las tablas `sepomex_missing` y `sepomex_redirects` durante unos días.
4. Activar `enforce = 1`.
5. Repetir por portal. Para volver al flujo anterior basta `enabled = 0`.

## Cómo funciona

- **Clasificación en servidor.** `POST /rest/{store}/V1/redirect-checkout/validate` con `{"zip":"20000","context":"checkout"}` (anónimo). Devuelve `case`, ciudad, estado, colonias, destino y contacto. Es un POST para que Varnish no lo cachee.
- **Portal actual y destino.** Se comparan `host normalizado + store code`. El host se normaliza sin `www.` ni puerto. Mismo host y distinto store code es la misma región; host distinto es otra región.
- **Cobertura.** Se consulta `shipping_tablerate` del website actual (CP exacto, o fila comodín `''` / `*` con región 0). No usa el carrito, por lo que funciona desde el home.
- **Carrito en 2a.** Magento guarda el carrito por website (`quote_id_{websiteId}`), por lo que cambiar de store code no lo traslada. El navegador envía un POST con `form_key` a `{store destino}/redirectcheckout/cart/transfer`. El controlador copia los productos desde el carrito de origen, reemplaza el contenido del carrito destino y lo deja listo en `checkout/cart` con avisos de precios, cantidades y productos no disponibles. El carrito de origen no se modifica. Los cupones no se copian.
- **Mismo website.** Si origen y destino comparten website no hay copia; el carrito ya es el mismo.
- **Navegación.** En mismo dominio la URL se arma con el host literal actual y el store code destino, para no cambiar entre `www` y sin `www` y perder la cookie de sesión.
- **Estado del CP.** Se guarda en `localStorage` (`gdm-redirect-checkout`) con la clave del portal; no hay sección de customer-data en servidor.
- **Script anterior.** Con el módulo activo, un observer retira `LeanCommerce_Sepomex::js/shipping_zipcodes.js` del checkout (el modal con contador de 15 s). No se edita ese módulo.
- **Guard de servidor.** Plugin sobre `ShippingInformationManagement` y `GuestShippingInformationManagement`. Con `enforce = 1` rechaza direcciones cuyo CP no sea caso 1.

## Estructura

```
Api/ValidationInterface.php       contrato REST
Model/Validation.php              clasificación de casos
Model/PortalKey.php               normalización host/store code
Model/SepomexLookup.php           lectura de sepomex
Model/TablerateCoverage.php       cobertura por website
Model/EventLogger.php             sepomex_missing / sepomex_redirects con deduplicación
Model/RateLimiter.php             límite por IP
Model/Labels.php, ContactProvider.php, Config.php, JsConfig.php, ConfigProvider.php
Model/CartTransfer.php            copia de carrito (2a)
Controller/Cart/Transfer.php      POST redirectcheckout/cart/transfer
Plugin/ShippingGuard.php          validación de servidor
Observer/RemoveLegacyZipScript.php
Block/Widget.php                  monta componentes en home, carrito e indicador
view/frontend/...                 layouts, componentes KnockoutJS, plantillas y LESS
```

## Pendiente de decisión (ver alcance técnico, sección 12)

- Textos finales de los avisos de 2a y 2b y del caso 4 (el funcional los deja con "…").
- Cambio de títulos del checkout a "1 Datos de contacto, 2 Dirección de entrega, 3 Método de envío". Es de plantilla del proyecto (`shipping.html` de SmartCheckout) y no se incluye en este módulo.
- Qué hacer con el formulario de dirección visible en los casos 2, 3 y 4 (hoy se deja visible y solo se bloquea el avance con `enforce = 1`).
- Si la alerta de direcciones guardadas y el bloque del carrito quedan dentro del alcance.
- Mockup de la captura en home y del indicador (ubicación en `columns.top` provisional).

## Pruebas manuales mínimas

Por cada portal: casos 1, 2a, 2b, 3 y 4; excepción por `exclusion_url`; checkout completo hasta pedido con cada método de pago activo; invitado y cliente con dirección guardada; `enabled = 0` deja el flujo anterior intacto.
