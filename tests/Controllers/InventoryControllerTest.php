<?php

namespace Tests\Controllers;

use App\Controllers\Inventory;
use App\Controllers\Items;
use App\Controllers\Secure_Controller;
use CodeIgniter\Test\CIUnitTestCase;
use ReflectionClass;
use ReflectionMethod;

/**
 * @internal
 */
final class InventoryControllerTest extends CIUnitTestCase
{
    public function testGetConfiguration_DoesNotCollideWithSecureControllerGetConfig(): void
    {
        $secureMethod = new ReflectionMethod(Secure_Controller::class, 'getConfig');
        $invMethod    = new ReflectionMethod(Inventory::class, 'getConfiguration');

        $this->assertSame('Secure_Controller', (new ReflectionClass($secureMethod->getDeclaringClass()->getName()))->getShortName());
        $this->assertSame('Inventory', (new ReflectionClass($invMethod->getDeclaringClass()->getName()))->getShortName());
        $this->assertTrue(method_exists(Inventory::class, 'getIndex'));
        $this->assertTrue(method_exists(Inventory::class, 'getOperations'));
        $this->assertTrue(method_exists(Inventory::class, 'getTransfer'));
        $this->assertTrue(method_exists(Inventory::class, 'postTransferSave'));
        $this->assertTrue(method_exists(Inventory::class, 'getPhysicalInventory'));
        $this->assertTrue(method_exists(Inventory::class, 'postPhysicalInventoryApply'));
        $this->assertTrue(method_exists(Inventory::class, 'postPhysicalInventoryApplyAll'));
        $this->assertTrue(method_exists(Inventory::class, 'getScrap'));
        $this->assertTrue(method_exists(Inventory::class, 'postScrapSave'));
        $this->assertTrue(method_exists(Inventory::class, 'getReplenishment'));
        $this->assertTrue(method_exists(Inventory::class, 'postReplenishmentOrder'));
        $this->assertTrue(method_exists(Inventory::class, 'getProducts'));
        $this->assertTrue(method_exists(Inventory::class, 'getReporting'));
    }

    public function testItemsGetOverviewAndGetIndex_ReturnRedirectResponse(): void
    {
        $overviewReturn = (new ReflectionMethod(Items::class, 'getOverview'))->getReturnType();
        $indexReturn    = (new ReflectionMethod(Items::class, 'getIndex'))->getReturnType();

        $this->assertNotNull($overviewReturn);
        $this->assertNotNull($indexReturn);
        $this->assertSame('CodeIgniter\HTTP\RedirectResponse', $overviewReturn->getName());
        $this->assertSame('CodeIgniter\HTTP\RedirectResponse', $indexReturn->getName());
    }
}
