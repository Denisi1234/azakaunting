<?php

namespace Tests\Libraries;

use App\Libraries\PosRefund;
use App\Libraries\TenantContext;
use CodeIgniter\Database\BaseConnection;
use CodeIgniter\Test\CIUnitTestCase;
use Config\Database;

final class PosRefundTest extends CIUnitTestCase
{
    private BaseConnection $fixtureDb;
    private PosRefund $refunds;

    protected function setUp(): void
    {
        parent::setUp();
        TenantContext::setOrganizationId(1);
        $this->fixtureDb = Database::connect(['DBDriver' => 'SQLite3', 'database' => ':memory:', 'DBPrefix' => 'pos_'], false);
        $schema = [
            'sales' => 'sale_id INTEGER PRIMARY KEY, customer_id INTEGER, organization_id INTEGER, deleted INTEGER, sale_status INTEGER, sale_type INTEGER, return_of_sale_id INTEGER, comment TEXT',
            'items' => 'item_id INTEGER PRIMARY KEY, name TEXT, stock_type INTEGER, organization_id INTEGER',
            'sales_items' => 'sale_id INTEGER, item_id INTEGER, line INTEGER, return_of_line INTEGER, item_location INTEGER, quantity_purchased REAL, item_unit_price REAL, item_cost_price REAL, discount REAL, discount_type INTEGER, description TEXT, serialnumber TEXT, print_option INTEGER',
            'sales_payments' => 'sale_id INTEGER, payment_type TEXT, payment_amount REAL, cash_refund REAL, cash_adjustment INTEGER',
            'sales_items_taxes' => 'sale_id INTEGER, line INTEGER, item_id INTEGER, name TEXT, tax_type TEXT, percent REAL, cascade_sequence INTEGER, item_tax_amount REAL, sales_tax_code_id INTEGER, jurisdiction_id INTEGER, tax_category_id INTEGER, rounding_code INTEGER',
            'credit_notes' => 'sale_id INTEGER, deleted INTEGER, status TEXT',
        ];
        foreach ($schema as $table => $columns) {
            $this->fixtureDb->query("CREATE TABLE pos_{$table} ({$columns})");
        }
        $this->fixtureDb->query('INSERT INTO pos_sales VALUES (10, 7, 1, 0, ?, ?, NULL, ?)', [COMPLETED, SALE_TYPE_POS, 'Cash purchase']);
        $this->fixtureDb->query("INSERT INTO pos_items VALUES (1, 'Item', 0, 1)");
        $this->fixtureDb->query("INSERT INTO pos_sales_items VALUES (10, 1, 1, NULL, 5, 2, 100, 30, 10, 0, '', '', 1), (10, 1, 2, NULL, 5, 1, 90, 30, 0, 0, '', 'SN25', 1)");
        $this->fixtureDb->query("INSERT INTO pos_sales_items_taxes VALUES (10, 1, 1, 'VAT', '1', 18, 1, 32.4, NULL, NULL, NULL, 1)");
        $this->fixtureDb->query('INSERT INTO pos_sales_payments VALUES (10, ?, 310, 7.6, 0)', [lang('Sales.cash')]);
        $this->refunds = new PosRefund($this->fixtureDb);
    }

    protected function tearDown(): void
    {
        TenantContext::setOrganizationId(null);
        $this->fixtureDb->close();
        parent::tearDown();
    }

    public function testPrepare_UsesHistoricalPriceDiscountAndTaxForSelectedReceiptLine(): void
    {
        $refund = $this->refunds->prepare(10, 5, [1 => 1], 2);
        $this->assertSame(106.2, $refund['amount']);
        $this->assertSame(-1.0, $refund['items'][1]['quantity']);
        $this->assertSame(100.0, $refund['items'][1]['price']);
        $this->assertSame(10.0, $refund['items'][1]['discount']);
        $this->assertSame(-16.2, $refund['taxes'][1][0]['item_tax_amount']);
        $this->assertSame(90.0, $this->refunds->prepare(10, 5, [2 => 1], 2)['amount']);
        $this->assertNull($this->refunds->prepare(10, 5, [2 => 0.5], 2));
    }

    public function testPrepare_RejectsPreviouslyRefundedQuantitiesAndOtherLocations(): void
    {
        $this->recordPreviousReturn();
        $this->assertNull($this->refunds->prepare(10, 5, [1 => 2], 2));
        $this->assertSame(106.2, $this->refunds->prepare(10, 5, [1 => 1], 2)['amount']);
        $this->assertNull($this->refunds->prepare(10, 6, [1 => 1], 2));
        TenantContext::setOrganizationId(2);
        $this->assertNull($this->refunds->prepare(10, 5, [1 => 1], 2));
    }

    public function testGetAvailable_RejectsCreditNotesAndElectronicReceipts(): void
    {
        $this->fixtureDb->query("INSERT INTO pos_credit_notes VALUES (10, 0, 'draft')");
        $this->assertNull($this->refunds->getAvailable(10, 5));
        $this->fixtureDb->query("UPDATE pos_credit_notes SET status = 'cancelled'");
        $this->assertNotNull($this->refunds->getAvailable(10, 5));
        $this->fixtureDb->query("UPDATE pos_sales_payments SET payment_type = 'Mobile Money'");
        $this->assertNull($this->refunds->getAvailable(10, 5));
    }

    private function recordPreviousReturn(): void
    {
        $this->fixtureDb->query('INSERT INTO pos_sales VALUES (11, 7, 1, 0, ?, ?, 10, ?)', [COMPLETED, SALE_TYPE_RETURN, 'Refund']);
        $this->fixtureDb->query("INSERT INTO pos_sales_items VALUES (11, 1, 1, 1, 5, -1, 100, 30, 10, 0, '', '', 1)");
        $this->fixtureDb->query('INSERT INTO pos_sales_payments VALUES (11, ?, -106.2, 0, 0)', [lang('Sales.cash')]);
    }
}
