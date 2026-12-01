<?php

namespace Tests\Models;

use App\Models\Sale;
use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\DatabaseTestTrait;
use Config\Database;

class SaleTest extends CIUnitTestCase
{
    use DatabaseTestTrait;

    protected $DBGroup   = 'tests';
    protected $migrate   = false;
    protected $refresh   = false;
    protected $namespace = null;

    private int $saleId = 0;

    protected function setUp(): void
    {
        parent::setUp();

        $db = Database::connect($this->DBGroup);
        if (! $db->tableExists('sales') || ! $db->fieldExists('client_uuid', 'sales')) {
            $this->markTestSkipped('Test database does not have the sales.client_uuid column migrated.');
        }

        $employee = $db->table('employees')->select('person_id')->limit(1)->get()->getRow();
        if ($employee === null) {
            $this->markTestSkipped('Test database does not have an employee to satisfy the sales foreign key.');
        }

        $db->table('sales')->insert([
            'employee_id' => (int) $employee->person_id,
            'comment'     => '',
            'sale_time'   => date('Y-m-d H:i:s'),
        ]);
        $this->saleId = (int) $db->insertID();
    }

    protected function tearDown(): void
    {
        $db = Database::connect($this->DBGroup);
        if ($this->saleId > 0) {
            $db->table('sales')->where('sale_id', $this->saleId)->delete();
        }

        parent::tearDown();
    }

    public function testGetByClientUuid_ReturnsNullForUnknownUuid(): void
    {
        $this->assertNull(model(Sale::class)->get_by_client_uuid('unknown-' . uniqid()));
    }

    public function testGetByClientUuid_ReturnsNullForEmptyUuid(): void
    {
        $this->assertNull(model(Sale::class)->get_by_client_uuid(''));
    }

    public function testSetClientUuid_PersistsValue(): void
    {
        $uuid = 'test-' . uniqid();
        $sale = model(Sale::class);

        $this->assertTrue($sale->set_client_uuid($this->saleId, $uuid));
        $this->assertSame($this->saleId, $sale->get_by_client_uuid($uuid));
    }
}
