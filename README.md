# Mobbex Marketplace for PrestaShop

## Requisitos
- PrestaShop 1.6 - 8.2
- PHP >= 7.0
- Mobbex >= 2.7.0, instalado y habilitado. Mobbex 6.0.0 requiere Marketplace >= 1.2.3.

## Instalación
1. Descargar la última versión del módulo desde https://github.com/mobbexco/prestashop-marketplace/releases.
2. Ir a la sección "Module Manager" del panel de administración.
3. Clickear el botón "Subir un módulo" y arrastrar el archivo comprimido.

## Soluciones a Posibles Problemas

### `Class "Mobbex\PS\Checkout\Models\AbstractModel" not found`
Aparece con Marketplace <= 1.2.2 y Mobbex 6.0.0, que eliminó esa clase. Actualizar Marketplace a 1.2.3 o superior.

### `UCAKR` / "API Key es obligatorio" al iniciar el checkout
La API rechaza las credenciales. Revisar la API Key y el Access Token en la configuración del módulo Mobbex.

### "Producto sin vendedor" en los logs
Ni el producto ni su categoría tienen un vendedor asignado. Asignarlo desde la pestaña Mobbex del producto o de la categoría.
