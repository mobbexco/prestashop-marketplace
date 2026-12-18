<?php

namespace Mobbex\PS\Marketplace\Models;

/**
 * Base class for the addon models.
 *
 * Mobbex main module <= 5.x shipped \Mobbex\PS\Checkout\Models\AbstractModel, a
 * fix for ObjectModel that only changes behaviour on PrestaShop 1.6 (on 1.7+
 * it just calls the parent methods). Mobbex 6.0.0 removed it, so extending it
 * directly breaks the addon with a fatal "class not found".
 *
 * BaseModel is an alias resolved once at load time:
 * - PrestaShop 1.6 with AbstractModel available: AbstractModel.
 * - Any other case: \ObjectModel.
 */
if (!class_exists(__NAMESPACE__ . '\BaseModel', false)) {
    $mbbxAbstractModel = 'Mobbex\PS\Checkout\Models\AbstractModel';
    $mbbxIsPs16        = version_compare(_PS_VERSION_, '1.7', '<');

    if ($mbbxIsPs16 && !class_exists($mbbxAbstractModel) && file_exists(_PS_MODULE_DIR_ . 'mobbex/Models/AbstractModel.php'))
        require_once _PS_MODULE_DIR_ . 'mobbex/Models/AbstractModel.php';

    class_alias(
        $mbbxIsPs16 && class_exists($mbbxAbstractModel) ? $mbbxAbstractModel : 'ObjectModel',
        __NAMESPACE__ . '\BaseModel'
    );

    unset($mbbxAbstractModel, $mbbxIsPs16);
}
