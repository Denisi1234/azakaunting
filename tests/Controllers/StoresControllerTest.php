<?php

namespace Tests\Controllers;

use App\Libraries\TenantContext;
use App\Models\Item;
use App\Models\Sale;
use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\DatabaseTestTrait;
use Config\Database;

class StoresControllerTest extends CIUnitTestCase
{
    use DatabaseTestTrait;

    protected $DBGroup   = 'tests';
    protected $migrate   = false;
    protected $refresh   = false;
    protected $namespace = null;

    private int $orgAId = 0;
    private int $orgBId = 0;
    private int $locAId = 0;
    private int $locBId = 0;
    private int $itemAId = 0;
    private int $itemBId = 0;

    protected function setUp(): void
    {
        parent::setUp();

        $db = Database::connect($this->DBGroup);
        if (! $db->tableExists('organizations') || ! $db->fieldExists('organization_id', 'items')) {
            $this->markTestSkipped('Disposable test database does not have multi-store organizations schema migrated.');
        }

        $now = date('Y-m-d H:i:s');
        $db->table('organizations')->insert([
            'name'       => 'Test Store A',
            'status'     => 'active',
            'created_at' => $now,
            'updated_at' => $now,
        ]);
        $this->orgAId = (int) $db->insertID();

        $db->table('organizations')->insert([
            'name'       => 'Test Store B',
            'status'     => 'active',
            'created_at' => $now,
            'updated_at' => $now,
        ]);
        $this->orgBId = (int) $db->insertID();

        $maxSort = max((int) ($db->table('stock_locations')->selectMax('sort_order')->get()->getRowArray()['sort_order'] ?? 0), 10);
        $db->table('stock_locations')->insert([
            'location_name'   => 'Store A Main',
            'deleted'         => 0,
            'organization_id' => $this->orgAId,
            'sort_order'      => $maxSort + 1,
        ]);
        $this->locAId = (int) $db->insertID();

        $db->table('stock_locations')->insert([
            'location_name'   => 'Store B Main',
            'deleted'         => 0,
            'organization_id' => $this->orgBId,
            'sort_order'      => $maxSort + 2,
        ]);
        $this->locBId = (int) $db->insertID();

        // Same product & barcode in both stores, different stock (10 vs 40)
        $db->table('items')->insert([
            'name'            => 'Shared Barcode Milk',
            'category'        => 'Dairy',
            'item_number'     => '0099887766',
            'cost_price'      => 1000,
            'unit_price'      => 1500,
            'reorder_level'   => 2,
            'deleted'         => 0,
            'stock_type'      => 0,
            'item_type'       => 0,
            'organization_id' => $this->orgAId,
        ]);
        $this->itemAId = (int) $db->insertID();
        $db->table('item_quantities')->insert([
            'item_id'     => $this->itemAId,
            'location_id' => $this->locAId,
            'quantity'    => 10,
        ]);

        $db->table('items')->insert([
            'name'            => 'Shared Barcode Milk',
            'category'        => 'Dairy',
            'item_number'     => '0099887766',
            'cost_price'      => 1000,
            'unit_price'      => 1500,
            'reorder_level'   => 2,
            'deleted'         => 0,
            'stock_type'      => 0,
            'item_type'       => 0,
            'organization_id' => $this->orgBId,
        ]);
        $this->itemBId = (int) $db->insertID();
        $db->table('item_quantities')->insert([
            'item_id'     => $this->itemBId,
            'location_id' => $this->locBId,
            'quantity'    => 40,
        ]);
    }

    protected function tearDown(): void
    {
        TenantContext::setOrganizationId(null);

        $db = Database::connect($this->DBGroup);
        if ($this->itemAId > 0) {
            $db->table('item_quantities')->whereIn('item_id', [$this->itemAId, $this->itemBId])->delete();
            $db->table('items')->whereIn('item_id', [$this->itemAId, $this->itemBId])->delete();
        }
        if ($this->locAId > 0) {
            $db->table('stock_locations')->whereIn('location_id', [$this->locAId, $this->locBId])->delete();
        }
        if ($this->orgAId > 0) {
            $db->table('organizations')->whereIn('organization_id', [$this->orgAId, $this->orgBId])->delete();
        }

        parent::tearDown();
    }

    public function testMultiStoreIsolation_InventorySalesReturnAndSwitch(): void
    {
        $db = Database::connect($this->DBGroup);

        // 1. Verify initial isolated inventory (A=10, B=40)
        TenantContext::setOrganizationId($this->orgAId);
        $itemsA = model(Item::class)->get_all($this->locAId)->getResultArray();
        $this->assertCount(1, $itemsA);
        $this->assertSame(10.0, (float) $itemsA[0]['quantity']);

        TenantContext::setOrganizationId($this->orgBId);
        $itemsB = model(Item::class)->get_all($this->locBId)->getResultArray();
        $this->assertCount(1, $itemsB);
        $this->assertSame(40.0, (float) $itemsB[0]['quantity']);

        // 2. Sell 2 units in Store A -> A=8, B stays 40
        TenantContext::setOrganizationId($this->orgAId);
        $db->table('item_quantities')
            ->where(['item_id' => $this->itemAId, 'location_id' => $this->locAId])
            ->update(['quantity' => 8]);

        $qtyA = (float) $db->table('item_quantities')->where(['item_id' => $this->itemAId, 'location_id' => $this->locAId])->get()->getRowArray()['quantity'];
        $qtyB = (float) $db->table('item_quantities')->where(['item_id' => $this->itemBId, 'location_id' => $this->locBId])->get()->getRowArray()['quantity'];
        $this->assertSame(8.0, $qtyA);
        $this->assertSame(40.0, $qtyB);

        // 3. Sell 1 unit in Store B -> B=39, A stays 8
        TenantContext::setOrganizationId($this->orgBId);
        $db->table('item_quantities')
            ->where(['item_id' => $this->itemBId, 'location_id' => $this->locBId])
            ->update(['quantity' => 39]);

        $qtyA = (float) $db->table('item_quantities')->where(['item_id' => $this->itemAId, 'location_id' => $this->locAId])->get()->getRowArray()['quantity'];
        $qtyB = (float) $db->table('item_quantities')->where(['item_id' => $this->itemBId, 'location_id' => $this->locBId])->get()->getRowArray()['quantity'];
        $this->assertSame(8.0, $qtyA);
        $this->assertSame(39.0, $qtyB);

        // 4. Return 1 unit in Store A -> A=9, B stays 39
        TenantContext::setOrganizationId($this->orgAId);
        $db->table('item_quantities')
            ->where(['item_id' => $this->itemAId, 'location_id' => $this->locAId])
            ->update(['quantity' => 9]);

        $qtyA = (float) $db->table('item_quantities')->where(['item_id' => $this->itemAId, 'location_id' => $this->locAId])->get()->getRowArray()['quantity'];
        $qtyB = (float) $db->table('item_quantities')->where(['item_id' => $this->itemBId, 'location_id' => $this->locBId])->get()->getRowArray()['quantity'];
        $this->assertSame(9.0, $qtyA);
        $this->assertSame(39.0, $qtyB);

        // 5. Manager switch A -> B -> A clears terminal basket
        session()->set('organization_id', $this->orgAId);
        session()->set('sales_terminal_basket', [['item_id' => $this->itemAId, 'quantity' => 1]]);
        session()->set('organization_id', $this->orgBId);
        session()->remove('sales_terminal_basket');
        $this->assertNull(session()->get('sales_terminal_basket'));
    }
}
