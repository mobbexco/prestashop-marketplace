---
ref: DEV-2043
etapa: plan
estado: borrador   # borrador | en-revision | aprobado | descartado (solo una persona cambia a aprobado/descartado)
fuentes:
  - https://sugawaycom.atlassian.net/browse/DEV-2043
  - https://sugawaycom.atlassian.net/browse/SUGASUP-1837
  - Logs del comercio del 23/11 al 01/12 (registros de Mobbex en PrestaShop y excepciones PHP), adjuntos en DEV-2043 y compartidos por el dev el 2026-12-17
  - mobbexco/prestashop-marketplace@728aa12 (mobbex_marketplace/mobbex_marketplace.php, mobbex_marketplace/Models/{Helper,Vendor,Transaction}.php, mobbex_marketplace/controllers/admin/AdminMobbexController.php, commit 5c4ac17)
  - mobbexco/prestashop, tags 4.5.0 y 6.0.0 (commit 031738e; mobbex/Models/{PriceCalculator,OrderHelper,Registrar,Updater,Config}.php; mobbex/mobbex.php; vendor/mobbexco/php-plugins-sdk/src/{Api,Platform,Modules/Checkout}.php)
  - payments (apps/mobbex/src/helpers/api.ts, apps/mobbex/src/helpers/split.ts, apps/mobbex/src/plugins/value/checkout/plugin.ts, apps/mobbex/src/plugins/handlers/split/plugin.ts, libs/core/src/errors/errors.ts)
  - tests.md § Evidencia (caracterización de la suma del split, 2026-12-17 15:25 -0300)
  - https://github.com/PrestaShop/PrestaShop (classes/Cart.php en los tags 8.1.7, 1.7.8.11 y 1.6.1.24; src/Core/Cart/Calculator.php en 8.1.7)
generado: 2026-12-17
generado_por: sdlcia
aprobado_por: ""   # lo completa quien aprueba; nunca la skill
---

# Plan de implementación · DEV-2043 · PrestaShop Marketplace: el checkout no abre y el módulo no instala con Mobbex 6.0.0

## Referencias

- Clave: [DEV-2043](https://sugawaycom.atlassian.net/browse/DEV-2043) (Error, prioridad Alta, componente Los Magios). Origen: [SUGASUP-1837](https://sugawaycom.atlassian.net/browse/SUGASUP-1837). El ticket es visible para el comercio: no se copian sus datos acá, y los IDs de producto de los logs no son datos personales.
- Sin `intent.md` ni `spec.md`: es un Error y sigue el flujo de bug (el proceso permite arrancar en el plan). Los criterios de aceptación salen del ticket y se numeran como `CA-1` a `CA-7`, en el mismo orden.
- Pruebas: [tests.md](tests.md).

### Análisis del bug

**Problema.** El comercio no llega al checkout de Mobbex. Lo reportó para compras con cupón. Soporte no puede instalar el addon marketplace en su PrestaShop de test (DEV-2043, descripción).

**Versiones del comercio** (comentario del 11/12 en DEV-2043, confirmado por el integrador de la tienda): PrestaShop 8.1.7, marketplace **1.2.2**, módulo principal Mobbex **4.5.0**, PHP 8.1.31 con Apache 2.4.62 sobre Debian, MariaDB 10.5.6 (PrestaShop la informa como MySQL), tema hijo de Warehouse 4.6.4. La descripción dice que actualizaron el módulo principal a 6.0.0. Los logs muestran las dos etapas: primero 6.0.0 (hasta el 25/11) y después 4.5.0, que es la versión actual.

**Tema visual: descartado como causa (CA-3).** Todas las fallas registradas ocurren en el servidor, antes de que exista un checkout para mostrar: carga de clases (A), autenticación contra la API (B), el hook del split (C) y la validación del split en la API (D). El tema solo interviene al renderizar la página de pago. Lo único que el tema podría romper es el botón o el embed del checkout, y para eso tendría que haber un checkout creado, cosa que según los logs nunca pasó. Si después de resolver B y C el checkout se crea pero no se muestra, se revisa el tema (consola del navegador en la página de pago).

**Entorno de base de datos y PHP.** MariaDB 10.5 y PHP 8.1 están dentro de lo que soporta PrestaShop 8.1. El addon solo usa SQL estándar (`CREATE TABLE IF NOT EXISTS`, `SHOW COLUMNS`, `ALTER TABLE` en `mobbex_marketplace/mobbex_marketplace.php:241-310`), y ninguno de los errores del log viene de la base. No se considera causa.

**Lo que muestran los logs del comercio, en orden cronológico.**

| Fecha | Error | Qué significa |
| --- | --- | --- |
| 23/11 al 25/11 | `ClassNotFoundError: "AbstractModel" from namespace "Mobbex\PS\Checkout\Models"` en `mobbex_marketplace/Models/Vendor.php` línea 5, y `Failed opening required '.../mobbex/Models/AbstractModel.php'` en `controllers/admin/AdminMobbexController.php` línea 2 | El addon 1.2.2 no funciona con el módulo principal 6.0.0 (causa A) |
| 25/11 | `Protect vendor folder in module mobbex` | Actividad de instalación o actualización del módulo principal |
| 27/11 y 01/12 | `Checkout > getCheckout \| Fail getting checkout "Mobbex request error #UCAKR: Llamada incorrecta, el API Key es obligatorio"`, en **todos** los intentos | La API rechaza las credenciales de la tienda. Ningún checkout puede abrir, con o sin cupón (causa B) |
| 01/12 | `Trying to split payment on products without vendor 1008` (y `1074`), seguido de `Hook: actionMobbexCheckoutRequest Error: One or more products doesn't have a vendor.` | Carritos donde ningún producto tiene vendedor (causa C) |
| — | No aparece ningún `SPLIT:INVALID_SPLIT` | El bug del cupón (causa D) no se llegó a ejecutar en el comercio, porque B corta antes |

**Causa A: el addon 1.2.2 es incompatible con Mobbex 6.0.0. CONFIRMADA (logs y código).**
- `Vendor` y `Transaction` del addon extienden `\Mobbex\PS\Checkout\Models\AbstractModel` (`mobbex_marketplace/Models/Vendor.php:5`, `mobbex_marketplace/Models/Transaction.php:5`). El controlador de vendedores hace `require_once` de `mobbex/Models/AbstractModel.php` (`mobbex_marketplace/controllers/admin/AdminMobbexController.php:2`).
- `AbstractModel.php` existe en el tag 4.5.0 del módulo principal (`git ls-tree 4.5.0 mobbex/Models/`) y se borró en el commit `031738e` (2026-03-06, "remove obsolete model"), que solo está en el tag 6.0.0 (`git tag --contains 031738e`). Ese commit pasó `Task` y `Transaction` del módulo principal a extender `\ObjectModel`.
- `AbstractModel` era un parche de `add`/`update`/`delete` para PrestaShop 1.6 (comentario en la línea 6 del archivo en 4.5.0). Mobbex 6.0.0 exige PrestaShop 8.0.0 o superior (`mobbex/Models/Config.php:11`).
- Esto explica el error de instalación de soporte, si su entorno tiene la última versión del módulo principal: la instalación carga `Helper`, `Vendor` y `Transaction` desde el constructor (`mobbex_marketplace/mobbex_marketplace.php:37-39`). Falta la captura de soporte para confirmarlo (CA-2).
- `ClassNotFoundError` es un `\Error`, no una `\Exception`: el `catch (\Exception)` de `Registrar::executeHook` no lo atrapa (`mobbex/Models/Registrar.php:151`) y la página falla entera.

**Causa B: credenciales rechazadas por la API. CONFIRMADA como bloqueo (logs). El origen es INDETERMINADO.**
- `UCAKR` lo devuelve el middleware de autenticación de la API antes de procesar el body (`payments` `apps/mobbex/src/helpers/api.ts:589-614`, mensaje en `libs/core/src/errors/errors.ts:253`). El header `x-api-key` sí llega, pero no coincide con ninguna app, o el access token no está autorizado o fue revocado.
- El SDK no envía nada si la API key o el access token están vacíos (`vendor/mobbexco/php-plugins-sdk/src/Api.php:28, 42-43`, en 6.0.0). Por eso, que haya `UCAKR` indica credenciales **cargadas pero inválidas**. En 4.5.0 no se pudo verificar, porque el `vendor/` no está versionado en ese tag.
- Las claves de configuración no cambiaron entre 4.5.0 y 6.0.0 (`MOBBEX_API_KEY`, `MOBBEX_ACCESS_TOKEN` en `mobbex/utils/config-form.php`). El uninstall solo borra la configuración si se elige la opción (cookie `mbbx_remove_config`, `mobbex/mobbex.php:180-182`).
- No es código del addon. Es configuración de la tienda o estado de la app en Mobbex: lo revisa soporte.

**Causa C: productos sin vendedor. CONFIRMADA (logs y código).**
- Si **ningún** producto del carrito tiene vendedor (ni propio ni por categoría), el hook lanza `One or more products doesn't have a vendor.` (`mobbex_marketplace/mobbex_marketplace.php:375-376`). Si solo algunos no tienen vendedor, se omiten del split en silencio (`mobbex_marketplace/Models/Helper.php:50-53`).
- `Registrar::executeHook` atrapa la excepción, la registra y **devuelve `null`** (`mobbex/Models/Registrar.php:151-153`, igual en 4.5.0: "Null on exceptions"). El SDK usa ese `null` como body del `POST /checkout` (`vendor/mobbexco/php-plugins-sdk/src/Modules/Checkout.php:121`, `Api.php:60`): la request sale sin datos. Es un defecto del módulo principal y queda fuera de este plan (ticket aparte).
- Del lado del comercio: asignar vendedor a los productos 1008 y 1074, o a sus categorías. Falta saber si son productos regalo de un cupón (ver Preguntas abiertas). Eso conectaría el reporte "con cupón" con esta causa.

**Causa D (latente): con cupón, el split de 1.2.2 suma más que el total y la API lo rechaza. CONFIRMADA en código y aritmética. No observada en el comercio.**
- El total del checkout es el del carrito con descuentos y envío (`mobbex/Models/OrderHelper.php:318`). El addon suma `total_wt` por vendedor (`mobbex_marketplace/mobbex_marketplace.php:383-390`). Con cupón, los productos vienen de `PriceCalculator::getCartRules()` (`Helper.php:27-32`), que solo descuenta `price_wt` y deja `total_wt` intacto (`mobbex/Models/PriceCalculator.php:109-115`).
- La API rechaza con `SPLIT:INVALID_SPLIT` si la suma de los splits supera el total en más de 0,2 (`payments` `apps/mobbex/src/helpers/split.ts:404-406, 521, 528-530`, llamado desde `apps/mobbex/src/plugins/value/checkout/plugin.ts:1197`). El módulo principal registra `Fail getting checkout` y no abre el checkout (`OrderHelper.php:331-334`).
- Origen: el commit `5c4ac17` (en 1.2.2) cambió `price_wt` por `total_wt`. Arregló las cantidades mayores a 1, pero perdió el descuento.
- La caracterización de [tests.md](tests.md) usa el `PriceCalculator` real del tag 6.0.0. Con un cupón del 10 %: split 20000 contra un checkout de 19000 (la API rechaza). Con un cupón fijo de $3000: 20000 contra 18000. El bug aparece cuando el descuento supera el envío.
- Hallazgo relacionado: con un cupón fijo de pedido, `PriceCalculator` resta el monto completo **a cada producto** (`PriceCalculator.php:34-35, 95-98`). El fix no puede usar `price_wt × cantidad`, porque pagaría de menos a los vendedores sin dar ningún error.

**Líneas clave para monitorear en debug.** `mobbex_marketplace/Models/Vendor.php:5` (carga de la clase base), `mobbex_marketplace/mobbex_marketplace.php:376` y `:385`, `mobbex/Models/Registrar.php:152` (hook que falla), `mobbex/Models/OrderHelper.php:332` (rechazo de la API).

## Archivos y repositorios que cambian

Solo cambia **mobbexco/prestashop-marketplace**. El módulo principal no se toca (ver Riesgos).

| Archivo | Cambio | Causa |
| --- | --- | --- |
| `mobbex_marketplace/Models/BaseModel.php` (nuevo) | Clase base compatible, resuelta con `class_alias` al cargar el archivo. **Implementado:** solo en PrestaShop < 1.7, y si `AbstractModel` está disponible (autoload, o el archivo del módulo principal ≤ 4.x), es alias de `AbstractModel`. En cualquier otro caso es alias de `\ObjectModel`. *Desvío respecto del borrador* ("si existe `AbstractModel`, la extiende"): en PrestaShop ≥ 1.7 `AbstractModel` solo delegaba en `parent::`, así que no aporta nada. Además, depender de que exista dejaba al addon atado al orden de carga de los módulos (tests.md, Evidencia 10) y a archivos viejos que pueden quedar de una actualización sucia | A |
| `mobbex_marketplace/Models/Vendor.php`, `Models/Transaction.php` | `extends BaseModel` en lugar de `AbstractModel`. Cada modelo hace `require_once __DIR__ . '/BaseModel.php'`, así que carga bien sin importar quién lo incluya | A |
| `mobbex_marketplace/controllers/admin/AdminMobbexController.php` | Quitar el `require_once` de `mobbex/Models/AbstractModel.php` (línea 2). `BaseModel` llega a través de `Vendor.php` | A |
| `mobbex_marketplace/mobbex_marketplace.php` | Constructor: cargar `BaseModel.php` antes de `Vendor` y `Transaction`. `install()`: validar que el módulo principal esté instalado **y** habilitado (hoy usa `&&` en la línea 74), con un mensaje claro si no. *Desvío:* no se valida una versión mínima. La revisión de 4.5.0 contra 6.0.0 muestra que lo único que se rompe para el addon es `AbstractModel` (tests.md, Evidencia 8), y un número mínimo no tendría fuente. `hookActionMobbexCheckoutRequest`: totales con `Helper::getSplitTotals`. `@version 1.2.3` | A, D |
| `mobbex_marketplace/Models/Helper.php` | Nuevo método puro `getSplitTotals(array $vendors, float $productsTotal, float $productsTotalWithDiscounts)`. `getCartProducts` deja de usar `PriceCalculator` para el split (un solo llamador, `mobbex_marketplace.php:373`). `PLUGIN_VERSION = '1.2.3'` | D |
| `build.sh` | `VER="1.2.3"` | — |
| `README.md` | Requisitos verificados: PrestaShop, PHP, MySQL/MariaDB y versiones compatibles del módulo principal (4.x y 6.0.0, que exige PrestaShop ≥ 8.0.0). Sección "Soluciones a posibles problemas" con `UCAKR` y "productos sin vendedor" | CA-6 |
| `composer.json`, `phpunit.xml.dist`, `tests/bootstrap.php`, `tests/Unit/SplitTotalsTest.php`, `tests/Unit/BaseModelTest.php` (nuevos, solo dev) | Harness mínimo con PHPUnit y stubs de las clases de PrestaShop y del módulo principal. Queda fuera del zip, porque `build.sh` empaqueta solo `mobbex_marketplace/` | A, D |
| `.gitignore` | Agregar `/vendor`, `composer.lock` y las cachés de PHPUnit | — |

## Orden de trabajo

1. **Acciones del comercio, en paralelo al código (no bloquean el plan).** Por SUGASUP-1837, soporte: (a) verifica en la consola que la API key y el access token configurados en la tienda correspondan a la app activa del comercio, y que el acceso esté autorizado; los vuelve a cargar si hace falta (causa B). (b) Pide asignar vendedor a los productos 1008 y 1074, o a sus categorías, y pregunta si son regalos de un cupón (causa C). (c) Indica **no** actualizar el módulo principal a 6.0.0 hasta tener el addon 1.2.3 (causa A). *Verificación:* después de (a) y (b), un pago sin cupón abre el checkout en la tienda del comercio, con módulo principal 4.5.0 y addon 1.2.2.
2. **Tests que reproducen los bugs, y verlos fallar.** Crear la rama desde `main`. **Implementado:** A va en su propio PR, como recomienda Riesgos, en `bugfix/DEV-2043-compat-mobbex-6`. D irá en otra rama cuando el PO responda. Agregar el harness. Escribir:
   - `BaseModelTest`: carga `Vendor.php` sin `AbstractModel` definido y verifica que la clase exista y sea un `\ObjectModel`. Hoy falla con `ClassNotFoundError`, el mismo error del log del comercio (causa A).
   - `SplitTotalsTest`: con el código actual extraído **sin cambios** a `Helper::getSplitTotals` (suma de `total_wt`), usa el carrito de la caracterización (vendedor A 1×10000, vendedor B 2×5000, total de productos 20000, con descuentos 18000) y verifica que la suma de los splits sea ≤ 18000. Hoy da 20000 (causa D).
   *Verificación:* `vendor/bin/phpunit` falla en los dos tests. Pegar la salida en `tests.md` como "antes".
3. **Fix de compatibilidad (A).** Crear `BaseModel.php`, cambiar `Vendor`, `Transaction` y `AdminMobbexController`, y endurecer `install()`. *Verificación:* `BaseModelTest` pasa sin editarlo, y `php -l` de los archivos tocados.
4. **Fix del split con cupón (D).** Prorratear en `getSplitTotals`: `total_vendedor = Σ total_wt × (productsTotalWithDiscounts / productsTotal)`, redondeado a 2 decimales, con el residuo de redondeo aplicado al último vendedor para que la suma nunca supere el total. En el hook:
   - `productsTotalWithDiscounts = $cart->getOrderTotal(true, Cart::BOTH_WITHOUT_SHIPPING)`. Verificado en el código de PrestaShop (`classes/Cart.php`, tags 8.1.7, 1.7.8.11 y 1.6.1.24): la constante vale 4 en las tres versiones, aplica solo las reglas de reducción y de regalo (no las de envío gratis), y no suma envío ni papel de regalo (8.1.7: `Cart.php:2193-2197, 2339-2358` y `src/Core/Cart/Calculator.php:171-189`; 1.7.8.11: `getOrderTotal` y `getTotalCalculationCartRules` idénticos a 8.1.7; 1.6.1.24: `Cart.php:1456, 1615-1631, 1671-1677`). En 1.6 el descuento tiene como tope el total de productos (`Cart.php:1671`).
   - `productsTotal` = suma de `total_wt` de `$cart->getProducts(true)`, **sin** las filas con `is_gift`. No usar `Cart::ONLY_PRODUCTS`: en 8.x y 1.7 excluye los productos regalo (`Cart.php:2155-2161` en 8.1.7) y en 1.6 los incluye (`Cart.php:1487-1495` en 1.6.1.24), así que el resultado cambiaría según la versión.
   - Invariante: `BOTH = BOTH_WITHOUT_SHIPPING + envío − descuento de envío + papel de regalo`, así que la suma del split nunca supera el total que manda el módulo principal (`OrderHelper.php:318`).

   *Verificación:* `SplitTotalsTest` pasa sin editarlo.
5. **Casos borde de D, cada uno con su test.** Cupón porcentual, cupón fijo de pedido, cupón de producto específico, envío gratis (no cambia el split), cupón con producto regalo (la fila del regalo no suma al vendedor; en PrestaShop 1.6 hay que confirmar en el E2E si `getProducts` marca `is_gift`), cantidades mayores a 1, vendedor único, descuento del 100 %, redondeos de centavos, y fee porcentual y fijo sobre el total prorrateado. Si el fee queda mayor o igual que el total, la API rechaza con `SPLIT:INVALID_SPLIT_FEE` (`split.ts:464-466`): definir el comportamiento (ver Preguntas abiertas). *Verificación:* `vendor/bin/phpunit` en verde.
6. **Reproducir y validar en una tienda de test** con PrestaShop 8.1.7 y PHP 8.1:
   - Módulo principal 6.0.0 + addon 1.2.2: falla la instalación o la carga con `AbstractModel` (A). Con 1.2.3: instala y lista vendedores.
   - Módulo principal 4.5.0 y 6.0.0 + addon 1.2.2, con un cupón cuyo descuento supere el envío: `Fail getting checkout` con `SPLIT:INVALID_SPLIT` (D). Con 1.2.3: abre, y la suma del split coincide con el total menos el envío.
   - Matriz con y sin cupón, con 1.2.1, 1.2.2 y 1.2.3 (CA-4).
   - Credenciales inválidas: se reproduce `UCAKR` (B), para documentarlo en el README.
   *Verificación:* capturas y extractos del log en `tests.md`, con los datos personales enmascarados.
7. **Error de instalación de soporte (CA-2).** Pedir la captura y las versiones de su entorno. Confirmar que es la causa A. Si es otra, actualizar este plan antes de implementar, en el mismo commit que el código. *Verificación:* instalación limpia en ese entorno con 1.2.3.
8. **Versión y documentación.** Subir a 1.2.3 en `Helper::PLUGIN_VERSION`, en la cabecera de `mobbex_marketplace.php` y en `build.sh`. Actualizar el README (CA-6). *Verificación:* `./build.sh` genera `mobbex_marketplace.1.2.3.ps-1.6-8.2.zip`.
9. **Alcance en otros comercios (CA-7).** En los logs de producción de la API, buscar: checkouts de la plataforma PrestaShop rechazados con `SPLIT:INVALID_SPLIT` (D), y tiendas con el addon marketplace que actualizaron el módulo principal a 6.0.0 (A; el header `x-ecommerce-agent` lleva la plataforma y la versión, según `Api.php:121`). *Verificación:* query y cantidad de comercios en `tests.md`.
10. **Release y comunicación (CA-5).** Con el PR aprobado, publicar el release 1.2.3 en GitHub. El `Updater` toma `releases/latest` (`mobbex/Models/Updater.php:103`) y se lo ofrece a todas las tiendas. Soporte informa al comercio por SUGASUP-1837 y confirma que actualizó.

## Riesgos

**Nivel: alto.** Nivel de cambio **Crítico** según la tabla de `process.md`: la causa D cambia el monto que se liquida a cada vendedor. Requiere 2 Tech Leads, el dueño del dominio e-commerce y evidencia de QA en el ambiente disponible (hoy no hay staging confiable: aclarar en cuál se tomó). Si se separa A en su propio PR, A sola es **Estándar** (compatibilidad de código, no toca montos) y puede salir antes con 1 Tech Lead. Es la recomendación: ver Preguntas abiertas.

- **Plata mal repartida (D).** Un prorrateo mal hecho no rompe el checkout pero paga de más o de menos a un vendedor, sin ningún error visible. Mitigación: tests de casos borde y comparación del split en la consola con un cálculo manual.
- **Cambio de criterio del fee (D).** El fee porcentual pasa a calcularse sobre el monto con descuento. Es una decisión de negocio y no se implementa sin respuesta.
- **Compatibilidad PrestaShop 1.6 (A).** Sin `AbstractModel`, `ObjectModel` en PrestaShop 1.6 tiene el bug que ese parche arreglaba. En 1.6, `BaseModel` sigue usando `AbstractModel` cuando existe (módulo principal ≤ 4.x), así que las tiendas 1.6 no cambian. Las tiendas con 6.0.0 son PrestaShop ≥ 8 y no necesitan el parche. Esa rama de 1.6 no tiene test unitario ni E2E (tests.md, Pendientes).
- **Compatibilidad de `Cart::getOrderTotal` entre versiones (D).** Verificado en el código de 1.6.1.24, 1.7.8.11 y 8.1.7 (paso 4). Queda un riesgo con los productos regalo en 1.6: se cubre en el E2E.
- **El release llega a todas las tiendas.** Un error en 1.2.3 se propaga por el `Updater`.
- **Alternativa descartada: corregir `PriceCalculator` en el módulo principal.** Obliga a actualizar el módulo principal y arrastra el bug del cupón fijo aplicado por producto, que afecta a todas las tiendas. Va en un ticket aparte.
- **Fuera de alcance, para tickets aparte:** (1) `Registrar::executeHook` devuelve `null` ante una excepción y el checkout sale sin body (módulo principal). (2) `PriceCalculator` resta el cupón fijo de pedido a cada producto (módulo principal). (3) `Helper::getMarketplaceItems` arma `$dif` concatenando strings (`Helper.php:157-158`) y muestra datos incorrectos en el widget de la orden.
- **Sin spec aprobada:** flujo de bug. Los CA salen del ticket y no los firmó el Product Owner. **CA-1 asume que el problema es el cupón: los logs muestran que hoy el bloqueo es B (y C).** Conviene que el PO ajuste CA-1 (ver Preguntas abiertas).

## Pruebas que lo demuestran

| CA | Prueba | Nivel |
| --- | --- | --- |
| CA-1 (llega al checkout, con cupón) | Tras resolver B y C: pago con y sin cupón en la tienda del comercio. `SplitTotalsTest` (falla antes del fix y pasa después) y pago con cupón en la tienda de test | manual + unitaria + E2E manual |
| CA-1 (reparto correcto) | Casos borde del paso 5 y comparación del split en la consola | unitaria + E2E manual |
| CA-2 (instalación) | `BaseModelTest` (falla antes y pasa después). Instalación limpia con módulo principal 6.0.0 y 4.5.0 en la tienda de test y en el entorno de soporte | unitaria + E2E manual |
| CA-3 (causa identificada) | Este análisis, con logs del comercio y reproducción de A y D en la tienda de test | análisis + E2E manual |
| CA-4 (con y sin cupón, versión anterior) | Matriz: addon 1.2.1, 1.2.2 y 1.2.3 × módulo principal 4.5.0 y 6.0.0 × con y sin cupón | E2E manual |
| CA-5 (versión corregida publicada) | Release 1.2.3 y confirmación del comercio en SUGASUP-1837 | manual |
| CA-6 (requisitos documentados) | Diff del README | revisión |
| CA-7 (otros comercios) | Queries de logs de producción del paso 9 | consulta |
| Cobertura obligatoria (checkout por plataforma) | Contrato del checkout de PrestaShop marketplace: crear pago con split, webhook (`hookActionMobbexWebhook` guarda la transacción) y reembolso | contrato / E2E |

## Rollback

Obligatorio: toca plata y el riesgo es alto.

- **Cómo volver:** reinstalar el zip de 1.2.2 desde los releases de GitHub (subir el módulo desde el Module Manager). No hay migraciones de base de datos, así que el rollback es solo de código.
- **Cortar la propagación:** si 1.2.3 tiene un problema, marcarlo como pre-release o borrarlo en GitHub, para que `releases/latest` vuelva a 1.2.2 y el `Updater` deje de ofrecerlo (`mobbex/Models/Updater.php:72, 103`).
- **Efecto del rollback:** vuelven A (sin compatibilidad con 6.0.0) y D (el cupón rompe el checkout). No genera cobros incorrectos.
- **Ensayo:** probar el rollback 1.2.3 → 1.2.2 en la tienda de test antes del release, como pide la estrategia de pruebas para riesgo alto.

## Aprobación

Ingeniero si el riesgo es bajo; Tech Lead si es mayor. Sin plan aprobado no se implementa.

## Preguntas abiertas

1. **Credenciales (B):** ¿qué app y qué access token tiene configurados la tienda, y están autorizados en la consola? *Cómo obtenerlo:* soporte, con acceso a la entidad del comercio.
2. **Productos 1008 y 1074 (C):** ¿son productos regalo de una regla de carrito (cupón) o productos comunes sin vendedor? Si son regalos, el "con cupón" del reporte se explica por C. *Cómo obtenerlo:* el comercio, desde Catálogo > Productos y Descuentos.
3. **Ajuste de CA-1:** los logs no muestran fallas por cupón, y el bloqueo actual es B. ¿El PO reformula CA-1 como "con credenciales válidas y productos con vendedor, el comprador llega al checkout con y sin cupón"?
4. **Separar A en su propio PR y release (1.2.3, nivel Estándar)** y dejar D para 1.2.4 (Crítico): permite destrabar a quien actualizó a 6.0.0 sin esperar las decisiones de negocio de D. Decide el Tech Lead.
5. **Quién absorbe el cupón (D):** ¿prorrateo entre vendedores según su parte del carrito, o un cupón de producto específico descuenta solo al vendedor de ese producto? Decide el PO de e-commerce.
6. **Base del fee porcentual (D):** ¿sobre el monto con o sin descuento? ¿Qué pasa si el fee queda mayor o igual que el total del vendedor? Decide el PO.
7. ~~Constante de `Cart::getOrderTotal`~~ **Resuelta el 2026-12-17:** `Cart::BOTH_WITHOUT_SHIPPING` para el numerador, y la suma de `total_wt` sin productos regalo para el denominador (ver paso 4).
8. **Captura y versiones del entorno de soporte** donde falla la instalación (embebidas en SUGASUP-1837).
9. **Comportamiento cuando ningún producto tiene vendedor (C):** hoy el hook lanza una excepción y el checkout sale vacío. ¿Debe bloquear el pago con un mensaje claro, o cobrar todo a la entidad principal sin split? Decide el PO.
10. **Acceso a los logs de producción de la API** para las queries de CA-7.
11. **Dueño del dominio e-commerce** para la aprobación de nivel Crítico ("Catálogo de servicios y dueños" en Notion).
