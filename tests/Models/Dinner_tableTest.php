<?php

namespace Tests\Models;

use App\Libraries\TenantContext;
use App\Models\Dinner_table;
use CodeIgniter\Database\BaseConnection;
use CodeIgniter\Test\CIUnitTestCase;
use Config\Database;

/**
 * @internal
 */
final class Dinner_tableTest extends CIUnitTestCase
{
    private BaseConnection $fixtureDb;
    private Dinner_table $tables;

    protected function setUp(): void
    {
        parent::setUp();

        $this->fixtureDb = Database::connect(['DBDriver' => 'SQLite3', 'database' => ':memory:', 'DBPrefix' => 'ospos_'], false);
        $this->fixtureDb->query('CREATE TABLE ospos_dinner_tables (dinner_table_id INTEGER PRIMARY KEY AUTOINCREMENT, organization_id INTEGER NOT NULL DEFAULT 1, name TEXT, status INTEGER DEFAULT 0, deleted INTEGER DEFAULT 0)');
        $this->tables = new Dinner_table($this->fixtureDb);
    }

    protected function tearDown(): void
    {
        TenantContext::setOrganizationId(null);
        $this->fixtureDb->close();

        parent::tearDown();
    }

    public function testGetAllRejectsShowingOtherOrganizationsTables(): void
    {
        TenantContext::setOrganizationId(1);
        $this->tables->save_value(['name' => 'Org 1 Table A'], NEW_ENTRY);

        TenantContext::setOrganizationId(2);
        $this->tables->save_value(['name' => 'Org 2 Table B'], NEW_ENTRY);

        TenantContext::setOrganizationId(1);
        $org1Rows = $this->tables->get_all()->getResultArray();
        $this->assertCount(1, $org1Rows);
        $this->assertSame('Org 1 Table A', $org1Rows[0]['name']);

        TenantContext::setOrganizationId(2);
        $org2Rows = $this->tables->get_all()->getResultArray();
        $this->assertCount(1, $org2Rows);
        $this->assertSame('Org 2 Table B', $org2Rows[0]['name']);
    }
}
