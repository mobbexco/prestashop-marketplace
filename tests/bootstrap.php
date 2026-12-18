<?php

/**
 * Minimal PrestaShop stand-in for unit tests.
 *
 * The scenario simulated by default is the one that broke in production:
 * PrestaShop 8 with the Mobbex main module 6.0.0 installed, where
 * \Mobbex\PS\Checkout\Models\AbstractModel no longer exists.
 *
 * MOBBEX_TEST_PS_VERSION overrides the PrestaShop version (e.g. 1.6.1.24).
 */

require_once __DIR__ . '/../vendor/autoload.php';

define('_PS_VERSION_', getenv('MOBBEX_TEST_PS_VERSION') ?: '8.1.7');

// Points to an empty fixture folder: no "mobbex" main module files on disk.
define('_PS_MODULE_DIR_', __DIR__ . '/fixtures/modules/');

if (!class_exists('ObjectModel', false)) {
    abstract class ObjectModel
    {
        const TYPE_INT     = 1;
        const TYPE_BOOL    = 2;
        const TYPE_STRING  = 3;
        const TYPE_FLOAT   = 4;
        const TYPE_DATE    = 5;
        const TYPE_HTML    = 6;
        const TYPE_NOTHING = 7;
        const TYPE_SQL     = 8;
    }
}

define('MOBBEX_MARKETPLACE_DIR', __DIR__ . '/../mobbex_marketplace/');
