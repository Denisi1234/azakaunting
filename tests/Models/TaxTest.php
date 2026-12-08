<?php

namespace Tests\Models;

use App\Libraries\TenantContext;
use App\Models\Tax;
use CodeIgniter\Database\BaseConnection;
use CodeIgniter\Test\CIUnitTestCase;
use Config\Database;

/**
 * @internal
 */
final class TaxTest extends CIUnitTestCase
{
    private BaseConnection $fixtureDb;
    private Tax $tax;

    protected function setUp(): void
    {
        parent::setUp();

        $this->fixtureDb = Database::connect(['DBDriver' => 'SQLite3', 'database' => ':memory:', 'DBPrefix' => 'ospos_'], false);
        $this->fixtureDb->query('CREATE TABLE ospos_tax_rates (tax_rate_id INTEGER PRIMARY KEY AUTOINCREMENT, organization_id INTEGER NOT NULL DEFAULT 1, rate_tax_code_id INTEGER, rate_tax_category_id INTEGER, rate_jurisdiction_id INTEGER, tax_rate REAL, tax_rounding_code INTEGER)');
        $this->fixtureDb->query('CREATE TABLE ospos_tax_codes (tax_code_id INTEGER PRIMARY KEY AUTOINCREMENT, organization_id INTEGER NOT NULL DEFAULT 1, tax_code TEXT, tax_code_name TEXT, city TEXT, state TEXT, deleted INTEGER DEFAULT 0)');
        $this->fixtureDb->query('CREATE TABLE ospos_tax_categories (tax_category_id INTEGER PRIMARY KEY AUTOINCREMENT, organization_id INTEGER NOT NULL DEFAULT 1, tax_category TEXT, tax_group_sequence INTEGER, deleted INTEGER DEFAULT 0)');
        $this->fixtureDb->query('CREATE TABLE ospos_tax_jurisdictions (jurisdiction_id INTEGER PRIMARY KEY AUTOINCREMENT, organization_id INTEGER NOT NULL DEFAULT 1, jurisdiction_name TEXT, tax_group TEXT, tax_type INTEGER, reporting_authority TEXT, tax_group_sequence INTEGER, cascade_sequence INTEGER, deleted INTEGER DEFAULT 0)');
        $this->tax = new Tax($this->fixtureDb);
    }

    protected function tearDown(): void
    {
        TenantContext::setOrganizationId(null);
        $this->fixtureDb->close();

        parent::tearDown();
    }

    public function testGetTotalRowsRejectsCountingOtherOrganizationsTaxRates(): void
    {
        TenantContext::setOrganizationId(1);
        $rate1 = ['rate_tax_code_id' => 1, 'rate_tax_category_id' => 1, 'rate_jurisdiction_id' => 1, 'tax_rate' => 18.0, 'tax_rounding_code' => 0];
        $this->assertTrue($this->tax->save_value($rate1, NEW_ENTRY));

        TenantContext::setOrganizationId(2);
        $this->assertSame(0, $this->tax->get_total_rows());
        $this->assertFalse($this->tax->exists((int) $rate1['tax_rate_id']));

        $rate2 = ['rate_tax_code_id' => 1, 'rate_tax_category_id' => 1, 'rate_jurisdiction_id' => 1, 'tax_rate' => 10.0, 'tax_rounding_code' => 0];
        $this->assertTrue($this->tax->save_value($rate2, NEW_ENTRY));
        $this->assertSame(1, $this->tax->get_total_rows());
    }
}
