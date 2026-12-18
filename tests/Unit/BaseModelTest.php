<?php

use PHPUnit\Framework\TestCase;

/**
 * DEV-2043: the addon models must load when the Mobbex main module no longer
 * ships \Mobbex\PS\Checkout\Models\AbstractModel (main module 6.0.0).
 */
final class BaseModelTest extends TestCase
{
    public function testAbstractModelIsNotAvailableInThisScenario(): void
    {
        $this->assertFalse(class_exists('Mobbex\PS\Checkout\Models\AbstractModel'));
    }

    public function testVendorLoadsWithoutAbstractModel(): void
    {
        require_once MOBBEX_MARKETPLACE_DIR . 'Models/Vendor.php';

        $this->assertTrue(class_exists('Mobbex\PS\Marketplace\Models\Vendor', false));
        $this->assertTrue(is_subclass_of('Mobbex\PS\Marketplace\Models\Vendor', 'ObjectModel'));
    }

    public function testTransactionLoadsWithoutAbstractModel(): void
    {
        require_once MOBBEX_MARKETPLACE_DIR . 'Models/Transaction.php';

        $this->assertTrue(class_exists('Mobbex\PS\Marketplace\Models\Transaction', false));
        $this->assertTrue(is_subclass_of('Mobbex\PS\Marketplace\Models\Transaction', 'ObjectModel'));
    }

    public function testAdminControllerDoesNotRequireAbstractModel(): void
    {
        $source = file_get_contents(MOBBEX_MARKETPLACE_DIR . 'controllers/admin/AdminMobbexController.php');

        $this->assertFalse(
            str_contains($source, 'mobbex/Models/AbstractModel.php'),
            'AdminMobbexController.php still requires mobbex/Models/AbstractModel.php'
        );
    }
}
