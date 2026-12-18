---
ref: DEV-2043
etapa: tests
estado: borrador   # borrador | en-revision | aprobado | descartado (solo una persona cambia a aprobado/descartado)
fuentes:
  - plan.md § Pruebas que lo demuestran
  - https://sugawaycom.atlassian.net/browse/DEV-2043
  - Logs del comercio del 23/11 al 01/12 (adjuntos en DEV-2043)
  - mobbexco/prestashop-marketplace@728aa12
  - mobbexco/prestashop@9877f4d (tag 6.0.0)
  - mobbexco/prestashop@2675cb8 (tag 4.5.0, asset del release mobbex.4.5.0.ps-1.6-8.2.zip)
generado: 2026-12-17
generado_por: sdlcia
aprobado_por: ""   # lo completa quien aprueba; nunca la skill
---

# Plan de pruebas y evidencia · DEV-2043 · PrestaShop Marketplace: compatibilidad con Mobbex 6.0.0 y split con cupón

## Alcance

- **Clave:** DEV-2043. Las causas A a D están definidas en [plan.md](plan.md) § Análisis del bug.
- **Repositorios:** mobbexco/prestashop-marketplace (cambia). Se usan como referencia, sin cambios: mobbexco/prestashop (módulo principal, tags 4.5.0 y 6.0.0) y payments (validación de la API).
- **Rama y commit:** fix A en la rama `bugfix/DEV-2043-compat-mobbex-6`, creada desde `main` @ `728aa12`. **Todavía sin commit:** la evidencia 4 a 10 corre sobre los cambios sin commitear de esa rama. Quien commitee tiene que volver a correr `vendor/bin/phpunit` y anotar el SHA. La caracterización (evidencia 1 a 3) es sobre `main` @ `728aa12` y el módulo principal `6.0.0` @ `9877f4d`.
- **Entorno:** local (PHP 8.5.11 CLI, sin PrestaShop) para la caracterización y los tests unitarios. E2E en una tienda de test Docker armada con la plantilla `ps8` del entorno de plugins: PrestaShop **8.1.7**, PHP 8.1.34, MariaDB 10.3, módulo principal 6.0.0 (instalado desde `releases/latest`) y después 4.5.0. Se levantó como proyecto aparte, sin puertos publicados y sin ngrok, así que no hay checkout real (no hay dominio público). No hay staging confiable: se aclara el ambiente de cada evidencia.
- **Sin spec:** los escenarios salen de plan.md y de los CA del ticket.

## Escenarios

| Escenario | Nivel | Resultado esperado | Resultado obtenido |
| --- | --- | --- | --- |
| **A · reproduce el bug:** `BaseModelTest` carga `Vendor.php` sin `AbstractModel` (como con Mobbex 6.0.0). Falla antes del fix y pasa después | unitaria | Antes: `Class "...AbstractModel" not found`. Después: `Vendor` carga y es un `\ObjectModel` | Antes: ✅ falla con el mismo error que el log del comercio (Evidencia 4). Después: ✅ 4/4 en verde sin editar el test; también con `MOBBEX_TEST_PS_VERSION=1.6.1.24` (Evidencia 4) |
| **D · reproduce el bug:** `SplitTotalsTest`, carrito A 1×10000 + B 2×5000 con cupón del 10 %. La suma del split debe ser ≤ total con descuentos. Falla antes del fix y pasa después | unitaria | Antes: split 20000 > 18000. Después: split ≤ 18000 | Antes: ✅ reproducido por caracterización (Evidencia 2). Después: PENDIENTE: correr `vendor/bin/phpunit` en la rama del fix |
| D · cupón fijo de pedido ($3000) | unitaria | La suma del split es igual al total de productos menos $3000, prorrateado | PENDIENTE: test del paso 5 del plan |
| D · cupón de producto específico | unitaria | El descuento sigue el criterio que decida el PO (plan.md, pregunta 5) | PENDIENTE: depende de la decisión del PO |
| D · cupón de envío gratis | unitaria | El split no cambia respecto a "sin cupón" | PENDIENTE |
| D · cantidades > 1, vendedor único, descuento del 100 %, redondeo de centavos | unitaria | La suma del split nunca supera el total, y el residuo de redondeo va al último vendedor | PENDIENTE |
| D · fee porcentual y fijo sobre el total prorrateado; fee ≥ total | unitaria | Según la decisión del PO (plan.md, pregunta 6). Nunca enviar un fee ≥ total, porque la API responde `SPLIT:INVALID_SPLIT_FEE` | PENDIENTE: depende de la decisión del PO |
| CA-1 · tienda del comercio, tras corregir credenciales (B) y vendedores (C), pago sin cupón y con cupón | E2E manual | Abre el checkout de Mobbex | PENDIENTE: soporte, en la tienda del comercio, por SUGASUP-1837 |
| CA-2 · instalar el addon con el módulo principal 6.0.0 (tienda de test y entorno de soporte) | E2E manual | 1.2.2: falla por `AbstractModel`. 1.2.3: instala, y la pestaña "Vendedores • Mobbex" lista los vendedores | Tienda de test: ✅ 1.2.2 falla con `AbstractModel not found (Vendor.php:5)`; 1.2.3 instala, crea tablas y pestaña, y el CRUD de `Vendor` funciona contra la base (Evidencia 5). La pestaña se probó cargando el controlador por CLI, **no en el navegador**. Entorno de soporte: PENDIENTE (captura de CA-2) |
| CA-2 · instalar el addon con el módulo principal 4.5.0 | E2E manual | 1.2.2 y 1.2.3 instalan sin errores | 1.2.3: ✅ (Evidencia 6). 1.2.2: ✅ instala por consola, y carga si el módulo principal se carga antes (Evidencia 10) |
| CA-2 · instalar el addon con el módulo principal deshabilitado o ausente | E2E manual | `install()` rechaza con un mensaje claro, sin error fatal | Deshabilitado: ✅ rechaza con "Requires Mobbex Webpay module…" (Evidencia 7). Ausente: PENDIENTE (el constructor hace `require_once` de archivos del módulo principal antes de llegar a `install()`, ver Pendientes) |
| CA-3 · log con `SPLIT:INVALID_SPLIT` en la tienda de test, addon 1.2.2 y cupón mayor que el envío | E2E manual | `Fail getting checkout` con `SPLIT:INVALID_SPLIT` | PENDIENTE |
| CA-4 · matriz: addon 1.2.1 / 1.2.2 / 1.2.3 × módulo principal 4.5.0 / 6.0.0 × con y sin cupón | E2E manual | Solo 1.2.3 abre el checkout en todas las combinaciones (1.2.x con 6.0.0 falla por A, y 1.2.2 con cupón falla por D) | PENDIENTE |
| CA-1 · reparto: con cupón, el split que muestra la consola coincide con el cálculo manual | E2E manual | Total de cada vendedor = su parte de los productos × (total con descuento / total sin descuento) | PENDIENTE |
| B · credenciales inválidas en la tienda de test | E2E manual | `Fail getting checkout` con `UCAKR`. Queda documentado en "Soluciones a posibles problemas" del README | PENDIENTE |
| Cobertura obligatoria · contrato del checkout de PrestaShop marketplace: crear pago con split, webhook (`hookActionMobbexWebhook` guarda la transacción) y reembolso | contrato / E2E | Pago aprobado con split, transacción guardada en `mobbex_marketplace_transaction` y reembolso procesado | PENDIENTE: tienda de test con credenciales de prueba |
| Rollback · 1.2.3 → 1.2.2 en la tienda de test | E2E manual | Reinstala sin errores, y los vendedores y transacciones siguen en la base | ✅ con Mobbex 4.5.0: vuelve a 1.2.2 y otra vez a 1.2.3 sin perder vendedores (Evidencia 10). Transacciones: no había ninguna, porque no hubo checkout real |
| CA-7 · queries de logs de producción (`SPLIT:INVALID_SPLIT` en PrestaShop; addon marketplace con módulo principal 6.0.0) | consulta | Cantidad de comercios afectados | PENDIENTE: falta saber quién tiene acceso (plan.md, pregunta 10) |
| CA-6 · README con requisitos y soluciones | revisión | Versiones de PrestaShop, PHP, MySQL/MariaDB y del módulo principal, más `UCAKR` y "productos sin vendedor" | Parcial: el README suma "Mobbex 6.0.0 requiere Marketplace >= 1.2.3" y las tres soluciones (`AbstractModel`, `UCAKR`, producto sin vendedor). PENDIENTE: requisitos verificados de PHP y MySQL/MariaDB |
| A · compatibilidad de API entre 4.5.0 y 6.0.0 para todo lo que usa el addon | revisión de código | Solo `AbstractModel` desaparece | ✅ (Evidencia 8) |
| A · zip del release | build | `./build.sh` genera `mobbex_marketplace.1.2.3.ps-1.6-8.2.zip` con `BaseModel.php` y sin `tests/`, `vendor/` ni `composer.json` | ✅ (Evidencia 9) |

## Evidencia

Una afirmación no es evidencia. Las evidencias 1 a 3 **caracterizan el comportamiento de `main`** (el "antes"), fuera de PrestaShop y con stubs mínimos. Las evidencias 4 a 10 prueban el fix A en la rama.

### Evidencia 1 · Causa A: `Vendor.php` sin `AbstractModel`

- **Commit:** prestashop-marketplace `728aa12`. **Fecha:** 2026-12-17 15:37 -0300. **Entorno:** local, PHP 8.5.11 CLI (`php -n`).
- **Script:** define un `ObjectModel` vacío, no define `AbstractModel` (igual que con Mobbex 6.0.0, que la borró en `031738e`) y hace `require` de `mobbex_marketplace/Models/Vendor.php`.

```php
<?php
class ObjectModel { const TYPE_STRING = 3; const TYPE_DATE = 5; }
echo "AbstractModel definida: " . (class_exists('\Mobbex\PS\Checkout\Models\AbstractModel', false) ? 'si' : 'no') . PHP_EOL;
try {
    require $argv[1]; // mobbex_marketplace/Models/Vendor.php
    echo "Vendor cargada OK" . PHP_EOL;
} catch (\Error $e) {
    echo get_class($e) . ': ' . $e->getMessage() . ' (Vendor.php:' . $e->getLine() . ')' . PHP_EOL;
}
```

```text
$ php -n dev2043_abstractmodel_repro.php mobbex_marketplace/Models/Vendor.php
AbstractModel definida: no
Error: Class "Mobbex\PS\Checkout\Models\AbstractModel" not found (Vendor.php:5)
```

Coincide con el log del comercio del 23/11 al 25/11 (`ClassNotFoundError ... AbstractModel ... Vendor.php line 5`; Symfony envuelve el mismo `Error` en `ClassNotFoundError`).

### Evidencia 2 · Causa D: suma del split con cupón

- **Commits:** prestashop-marketplace `728aa12` (lógica del hook replicada) y prestashop `9877f4d`, tag 6.0.0 (`mobbex/Models/PriceCalculator.php` real, cargado con `require`; la corrida original citaba `93fe6ea`, un commit local sobre el tag que solo agrega `.codegraph/.gitignore`, así que el archivo es idéntico). **Fecha:** 2026-12-17 15:25 -0300. **Entorno:** local, PHP 8.5.11 CLI (`php -n`).
- **Script:** un carrito simulado (`FakeCart` con `getProducts` y `getCartRules`) pasa por el `PriceCalculator` real. Después suma `total_wt` (lógica de 1.2.2) y `price_wt` (lógica de 1.2.1), y compara contra el total que daría `getOrderTotal(true, BOTH)` con un envío de 1000. El residuo replica la validación de `payments` `apps/mobbex/src/helpers/split.ts:521-530` (`< -0,2` ⇒ `SPLIT:INVALID_SPLIT`).

```php
<?php
require $argv[1]; // mobbex/Models/PriceCalculator.php (mobbexco/prestashop, tag 6.0.0)

class FakeCart {
    public function __construct($products, $rules) { $this->p = $products; $this->r = $rules; }
    public function getProducts($refresh = false) { return $this->p; }
    public function getCartRules() { return $this->r; }
}

$products = [
    ['id_product' => 1, 'vendor' => 'A', 'price_wt' => 10000.0, 'cart_quantity' => 1, 'total_wt' => 10000.0],
    ['id_product' => 2, 'vendor' => 'B', 'price_wt' => 5000.0,  'cart_quantity' => 2, 'total_wt' => 10000.0],
];
$shipping = 1000.0;

$cases = [
    'sin cupon'         => [],
    'cupon 10% pedido'  => [['reduction_product' => '0', 'reduction_percent' => '10', 'reduction_amount' => '0']],
    'cupon $3000 fijo'  => [['reduction_product' => '0', 'reduction_percent' => '0', 'reduction_amount' => '3000']],
];

foreach ($cases as $name => $rules) {
    $calc  = new \Mobbex\PS\Checkout\Models\PriceCalculator(new FakeCart($products, $rules));
    $items = $rules ? $calc->getCartRules() : $products; // Helper::getCartProducts
    $splitSum122 = array_sum(array_column($items, 'total_wt'));
    $splitSum121 = array_sum(array_column($items, 'price_wt'));
    $discount = 0;
    foreach ($rules as $r) $discount += $r['reduction_percent'] != '0' ? 20000 * $r['reduction_percent'] / 100 : $r['reduction_amount'];
    $orderTotal = 20000 - $discount + $shipping;
    $residual = $orderTotal - $splitSum122;
    printf("%-18s total checkout=%8.2f | split 1.2.2 (total_wt)=%8.2f residual=%9.2f %s | split 1.2.1 (price_wt)=%8.2f\n",
        $name, $orderTotal, $splitSum122, $residual, $residual < -0.2 ? 'RECHAZA' : 'ok     ', $splitSum121);
}
```

Salida (se quitaron 6 avisos `Deprecated: Creation of dynamic property FakeCart::$p/$r` que genera el stub en PHP 8.2 o superior; no afectan el resultado):

```text
$ php -n dev2043_split_repro.php mobbex/Models/PriceCalculator.php
sin cupon          total checkout=21000.00 | split 1.2.2 (total_wt)=20000.00 residual=  1000.00 ok      | split 1.2.1 (price_wt)=15000.00
cupon 10% pedido   total checkout=19000.00 | split 1.2.2 (total_wt)=20000.00 residual= -1000.00 RECHAZA | split 1.2.1 (price_wt)=13500.00
cupon $3000 fijo   total checkout=18000.00 | split 1.2.2 (total_wt)=20000.00 residual= -2000.00 RECHAZA | split 1.2.1 (price_wt)= 9000.00
```

Lectura:
- 1.2.2 ignora el descuento: con cupón, la suma del split supera el total y la API lo rechazaría.
- 1.2.1 ignora la cantidad (15000 en lugar de 20000 sin cupón). Con el cupón fijo, `PriceCalculator` restó $3000 **a cada producto** (9000 = 7000 + 2000). Por eso el fix no puede volver a `price_wt`.
- Límite de esta evidencia: el total del checkout se calculó a mano, no con `Cart::getOrderTotal`. El rechazo de la API sale de leer `split.ts`, no de una llamada real. Las dos cosas se confirman en el E2E (escenario CA-3).

### Evidencia 3 · Sintaxis de los archivos actuales

```text
$ php -n -l mobbex_marketplace/mobbex_marketplace.php
No syntax errors detected in mobbex_marketplace/mobbex_marketplace.php
$ php -n -l mobbex_marketplace/Models/Helper.php
No syntax errors detected in mobbex_marketplace/Models/Helper.php
```

Commit `728aa12`, 2026-12-17 15:37 -0300, PHP 8.5.11. Es la base para comparar después del fix.

### Evidencia 4 · `BaseModelTest`: rojo antes del fix, verde después

- **Rama:** `bugfix/DEV-2043-compat-mobbex-6` sobre `728aa12`, sin commit. **Entorno:** local, PHP 8.5.11, PHPUnit 10.5.67. El bootstrap simula PrestaShop 8 con Mobbex 6.0.0: hay un `ObjectModel` mínimo y no hay `AbstractModel` ni archivos del módulo principal.
- El test se escribió y se corrió **antes** de tocar el código. Lo único que se cambió antes de la corrida roja fue el mensaje de la aserción del controlador, para que no imprimiera el archivo entero. Después del fix no se editó.

Antes del fix (2026-12-17 16:24 -0300):

```text
$ vendor/bin/phpunit
.EEF                                                                4 / 4 (100%)

1) BaseModelTest::testVendorLoadsWithoutAbstractModel
Error: Class "Mobbex\PS\Checkout\Models\AbstractModel" not found
mobbex_marketplace/Models/Vendor.php:5

2) BaseModelTest::testTransactionLoadsWithoutAbstractModel
Error: Class "Mobbex\PS\Checkout\Models\AbstractModel" not found
mobbex_marketplace/Models/Transaction.php:5

1) BaseModelTest::testAdminControllerDoesNotRequireAbstractModel
AdminMobbexController.php still requires mobbex/Models/AbstractModel.php
Failed asserting that true is false.

ERRORS!
Tests: 4, Assertions: 2, Errors: 2, Failures: 1.
```

Después del fix (2026-12-17 16:28 -0300; se repitió el 2026-12-18 09:08 -0300 con el mismo resultado):

```text
$ vendor/bin/phpunit
....                                                                4 / 4 (100%)
OK (4 tests, 6 assertions)

$ MOBBEX_TEST_PS_VERSION=1.6.1.24 vendor/bin/phpunit
OK (4 tests, 6 assertions)
```

La corrida con 1.6.1.24 cubre la rama "PrestaShop 1.6 **sin** `AbstractModel`" (alias a `ObjectModel`). La rama "1.6 **con** `AbstractModel`" no tiene test unitario: queda para el E2E en 1.6 (ver Pendientes).

`php -l` sin errores en `BaseModel.php`, `Vendor.php`, `Transaction.php`, `AdminMobbexController.php` y `mobbex_marketplace.php` (2026-12-17 16:28 -0300, PHP 8.5.11).

### Evidencia 5 · E2E: addon 1.2.2 y 1.2.3 con Mobbex 6.0.0 en PrestaShop 8.1.7

- **Entorno:** tienda de test Docker (ver Alcance). Se verificó: `src/Core/Version.php` → `VERSION = '8.1.7'`; tabla `ps_module` → `mobbex 6.0.0 1`; `Config::MODULE_VERSION = '6.0.0'`.
- **1.2.2:** copia de `main` @ `728aa12` (`git archive`). **1.2.3:** la rama del fix.
- `load_module.php` arranca PrestaShop (`config/config.inc.php`) y llama a `Module::getInstanceByName('mobbex_marketplace')`, como hace el gestor de módulos. `vendor_crud.php` hace `add`, `getVendors`, `update` y `delete` de un `Vendor` contra la base y carga `AdminMobbexController.php`.

Antes, 1.2.2 (2026-12-17 16:40 -0300):

```text
$ php bin/console prestashop:module install mobbex_marketplace
  Cannot install module mobbex_marketplace. The module is invalid and cannot be loaded.
$ php load_module.php
Error: Class "Mobbex\PS\Checkout\Models\AbstractModel" not found (Vendor.php:5)
```

PrestaShop esconde la causa detrás de "module is invalid". Al cargar el módulo a mano aparece el mismo error que el log del comercio. Esto también explicaría el error de instalación que vio soporte (CA-2), si su entorno tenía 6.0.0.

Después, 1.2.3 (2026-12-17 16:47 -0300):

```text
$ php bin/console prestashop:module install mobbex_marketplace
  Install action on module mobbex_marketplace succeeded.
$ php load_module.php
loaded: Mobbex_Marketplace 1.2.3
Vendor parent: ObjectModel
Transaction parent: ObjectModel
ps_module:  mobbex 6.0.0 1 | mobbex_marketplace 1.2.3 1
tablas:     ps_mobbex_vendor, ps_mobbex_marketplace_transaction (más las del módulo principal)
ps_tab:     AdminMobbex mobbex_marketplace 1 | Updater mobbex_marketplace 0
$ php vendor_crud.php
add: true id=1
list: 1 vendor(s)
update: true -> Vendedor editado
delete: 1 list=false
AdminMobbexController: loaded
```

Límite: la pestaña "Vendedores • Mobbex" no se abrió en el navegador, porque el entorno no tiene dominio público. Se probó cargando el controlador y el modelo que usa.

### Evidencia 6 · E2E: addon 1.2.3 con Mobbex 4.5.0 (regresión)

- **Entorno:** la misma tienda. Se desinstaló el addon y se reemplazaron los archivos del módulo principal por los del asset oficial `mobbex.4.5.0.ps-1.6-8.2.zip` (tag 4.5.0 @ `2675cb8`). **Atajo:** la base quedó con el registro y las tablas de 6.0.0 (`ps_module.version` sigue en 6.0.0). Para el addon no importa, porque solo consulta si el módulo está instalado y habilitado y usa sus clases. Una instalación limpia con 4.5.0 entra en la matriz de CA-4.
- En 4.5.0, `mobbex/Models/AbstractModel.php` **existe**. En PrestaShop 8, `BaseModel` igual resuelve a `ObjectModel`, que es lo esperado.

```text
2026-12-17 17:49 -0300
  Uninstall action on module mobbex_marketplace succeeded.
    const MODULE_VERSION = '4.5.0';
modules/mobbex/Models/AbstractModel.php
  Install action on module mobbex_marketplace succeeded.
loaded: Mobbex_Marketplace 1.2.3
Vendor parent: ObjectModel
Transaction parent: ObjectModel
add: true id=2
list: 1 vendor(s)
update: true -> Vendedor editado
delete: 1 list=false
AdminMobbexController: loaded
```

### Evidencia 7 · E2E: `install()` con el módulo principal deshabilitado

En 1.2.2 la condición era `!isInstalled && !isEnabled`, así que un módulo instalado pero deshabilitado pasaba el control. En 1.2.3 es `||`. Misma tienda, con 4.5.0 (2026-12-17, después de la evidencia 6):

```text
  Uninstall action on module mobbex_marketplace succeeded.
  Disable action on module mobbex succeeded.
  Cannot install module mobbex_marketplace. Requires Mobbex Webpay module on your server to install this module.
  Enable action on module mobbex succeeded.
  Install action on module mobbex_marketplace succeeded.
```

### Evidencia 8 · Qué usa el addon del módulo principal, en 4.5.0 y 6.0.0

Revisión sobre el repo `mobbexco/prestashop` (tags 4.5.0 @ `2675cb8` y 6.0.0 @ `9877f4d`):

- **Archivos** que el constructor del addon carga con `require_once` (`mobbex_marketplace.php:34-36`): `mobbex/Models/Updater.php`, `Config.php` y `Logger.php` están en los dos tags. `AbstractModel.php` está solo en 4.5.0.
- **Clases y miembros que usa el addon**, todos presentes en 6.0.0 con el namespace `Mobbex\PS\Checkout\Models`: `Logger::log`, `Updater::__construct($repo)`, `updateVersion`, `hasUpdates`, `getUpgradeURL`, `$latestRelease`, `Config::MODULE_VERSION`, `CustomFields::getCustomField` y `saveCustomField`, y `PriceCalculator` (constructor y `getCartRules`).
- **Hooks** que registra el addon (`displayMobbexConfiguration`, `actionMobbexCheckoutRequest`, `displayMobbexProductSettings`, `displayMobbexCategorySettings`, `displayMobbexOrderWidget`, `actionMobbexWebhook`): aparecen la misma cantidad de veces en los dos tags (`git grep -c`). `actionMobbexCheckoutRequest` se dispara en `OrderHelper.php:327` y se registra en `Registrar.php:79` (6.0.0).

Conclusión: la única ruptura de API para el addon es `AbstractModel`. Por eso `install()` no exige una versión mínima del módulo principal: alcanza con que esté instalado y habilitado.

### Evidencia 9 · Zip del release

```text
$ sh build.sh
mobbex_marketplace.1.2.3.ps-1.6-8.2.zip  (16357 bytes, 2026-12-17 17:53 -0300)
$ unzip -l mobbex_marketplace.1.2.3.ps-1.6-8.2.zip | grep -E "BaseModel|tests/|vendor/|composer"
     1148  12-17-2026 16:27   mobbex_marketplace/Models/BaseModel.php
```

El zip lleva `BaseModel.php` y no lleva el arnés de desarrollo. El zip está en `.gitignore` (`*.zip`).

### Evidencia 10 · Rollback 1.2.3 → 1.2.2 y vuelta, con Mobbex 4.5.0

Misma tienda, con 4.5.0 (2026-12-18 09:11 -0300). `rollback.php` carga el addon, lista los vendedores y carga el controlador. Con `seed` crea antes un vendedor. Con `LOAD_MAIN_FIRST=1` instancia primero el módulo `mobbex`, como pasa en un request real de PrestaShop.

```text
--- con 1.2.3
loaded: Mobbex_Marketplace files=1.2.3 db=1.2.3
Vendor parent: ObjectModel
seed add: true
vendors: Vendedor rollback
--- archivos reemplazados por 1.2.2 (sin cargar antes el módulo principal)
Error: Class "Mobbex\PS\Checkout\Models\AbstractModel" not found (Vendor.php:5)
--- 1.2.2, con el módulo principal cargado antes
main: Mobbex
loaded: Mobbex_Marketplace files=1.2.2 db=1.2.3
Vendor parent: Mobbex\PS\Checkout\Models\AbstractModel
vendors: Vendedor rollback
AdminMobbexController: loaded
--- uninstall/install 1.2.2 por consola
  Uninstall action on module mobbex_marketplace succeeded.
  Install action on module mobbex_marketplace succeeded.
loaded: Mobbex_Marketplace files=1.2.2 db=1.2.2 | vendors: Vendedor rollback
--- de vuelta a 1.2.3 (solo archivos)
loaded: Mobbex_Marketplace files=1.2.3 db=1.2.2 | vendors: Vendedor rollback
```

Lectura:
- **El rollback funciona y no pierde datos.** 1.2.3 no cambia el esquema, y los vendedores siguen en la base en los dos sentidos.
- **Hallazgo: 1.2.2 depende del orden de carga incluso con 4.5.0.** `AbstractModel` llega por el autoload de composer del módulo principal (`mobbex.php:15` en 4.5.0). Si el addon se carga antes que `mobbex`, 1.2.2 rompe igual que con 6.0.0. En la tienda del comercio no pasa porque PrestaShop carga antes el módulo principal. 1.2.3 no depende de ese orden, porque en PrestaShop ≥ 1.7 extiende `ObjectModel` directamente.
- Al reemplazar solo los archivos, `ps_module.version` queda desfasado (`files=1.2.3 db=1.2.2`). PrestaShop lo resuelve con su flujo de "actualizar" módulo. No se probó en el back office.

### CI

El repositorio no tiene CI (no hay `.github/workflows/`). La rama suma el arnés PHPUnit (`composer.json` solo con `require-dev`, `phpunit.xml.dist`, `tests/`), que se corre a mano con `composer install && vendor/bin/phpunit`. `composer.json` fija `platform.php = 8.1` para que el mismo lock sirva en el PHP 8.1 de la tienda de test.

## Pendientes y riesgos aceptados

- **SHA del fix A:** la rama todavía no tiene commit. Al commitear, volver a correr `vendor/bin/phpunit` y anotar el SHA junto a la evidencia 4.
- **Tienda de test sin dominio público:** se levantó con la plantilla `ps8` del entorno de plugins, como proyecto aparte, sin modificar la plantilla. Se usó un override de compose con `PS_VERSION=8.1.7`, sin puertos publicados ni ngrok. Por eso faltan el checkout real, el webhook y el reembolso (contrato obligatorio, CA-3, CA-4 y split con cupón). Para cubrirlos hace falta levantar ngrok y cargar credenciales de prueba.
- **Módulo principal ausente:** el constructor del addon hace `require_once` de `mobbex/Models/Updater.php`, `Config.php` y `Logger.php` antes de que corra `install()`. Si el módulo principal no está en disco, el addon falla al cargar, igual que en 1.2.2. El fix no cambia ese comportamiento, que queda fuera del alcance de A.
- **Rama "PrestaShop 1.6 con `AbstractModel`" de `BaseModel`:** sin test unitario ni E2E. Se cubre con una tienda 1.6 + módulo principal 4.x, o quien apruebe acepta el riesgo. El cambio es acotado: en 1.6 se sigue usando la misma `AbstractModel` que en 1.2.2.
- **Rollback con transacciones reales:** el rollback se probó solo con vendedores (Evidencia 10). Con transacciones hace falta un checkout real (ver "Tienda de test sin dominio público").
- **Credenciales del comercio (B) y vendedores (C):** se validan en la tienda del comercio, con soporte. No se pueden reproducir con los datos del comercio desde acá.
- **Escenarios que dependen de decisiones del PO** (cupón de producto, base del fee, carrito sin vendedor): quedan abiertos hasta que el PO responda (plan.md, preguntas 5, 6 y 9).
- **Compatibilidad con PrestaShop 1.6 y 1.7:** el plan solo prevé E2E en 8.1.7. Si no se prueba 1.6/1.7, quien apruebe el plan tiene que aceptar ese riesgo.
- **Veredicto: ¿cumple "Listo para release"? Para el fix A (release 1.2.3), todavía no.** Están en verde los tests unitarios y el E2E de instalación con 6.0.0 y 4.5.0 en PrestaShop 8.1.7. También el rollback a 1.2.2, sin pérdida de vendedores. Faltan el commit con su SHA y un checkout real con split en la tienda de test, porque el addon toca el flujo de dinero. **La causa D (split con cupón) sigue sin fix**: depende de las respuestas del PO.
