<?php

namespace Tests\Models;

use App\Libraries\TenantContext;
use App\Models\Appconfig;
use CodeIgniter\Config\Factories;
use CodeIgniter\Database\BaseConnection;
use CodeIgniter\Test\CIUnitTestCase;
use Config\Database;
use Config\OSPOS;

/**
 * @internal
 */
final class AppconfigTest extends CIUnitTestCase
{
    private BaseConnection $fixtureDb;
    private Appconfig $appconfig;

    protected function setUp(): void
    {
        parent::setUp();

        $this->fixtureDb = Database::connect(['DBDriver' => 'SQLite3', 'database' => ':memory:', 'DBPrefix' => 'ospos_'], false);
        $this->fixtureDb->query('CREATE TABLE ospos_app_config (key TEXT PRIMARY KEY, value TEXT)');
        $this->fixtureDb->query('CREATE TABLE ospos_organization_settings (organization_id INTEGER, setting_key TEXT, setting_value TEXT, updated_at TEXT)');
        $this->fixtureDb->query("INSERT INTO ospos_app_config VALUES ('company_logo', 'platform.png'), ('company', 'Platform')");

        $ospos = $this->createMock(OSPOS::class);
        Factories::injectMock('config', OSPOS::class, $ospos);

        $this->appconfig = new Appconfig($this->fixtureDb);
    }

    protected function tearDown(): void
    {
        TenantContext::setOrganizationId(null);
        Factories::reset('config');
        $this->fixtureDb->close();

        parent::tearDown();
    }

    public function testBatchSaveRejectsOverwritingAnotherOrganizationsSettings(): void
    {
        TenantContext::setOrganizationId(2);
        $this->assertTrue($this->appconfig->batch_save(['company_logo' => 'org2.png', 'company' => 'Org Two']));

        TenantContext::setOrganizationId(3);
        $this->assertTrue($this->appconfig->batch_save(['company_logo' => 'org3.png', 'company' => 'Org Three']));

        TenantContext::setOrganizationId(2);
        $this->assertSame('org2.png', $this->appconfig->get_value('company_logo'));
        $this->assertSame('Org Two', $this->appconfig->get_value('company'));

        TenantContext::setOrganizationId(3);
        $this->assertSame('org3.png', $this->appconfig->get_value('company_logo'));

        $defaults = $this->fixtureDb->table('app_config')->where('key', 'company_logo')->get()->getRow();
        $this->assertSame('platform.png', $defaults->value);
    }

    public function testBatchSaveAcceptsRepeatedSaveAsUpdate(): void
    {
        TenantContext::setOrganizationId(2);
        $this->appconfig->batch_save(['company' => 'First']);
        $this->appconfig->batch_save(['company' => 'Second']);

        $rows = $this->fixtureDb->table('organization_settings')
            ->where('organization_id', 2)
            ->where('setting_key', 'company')
            ->get()
            ->getResultArray();

        $this->assertCount(1, $rows);
        $this->assertSame('Second', $rows[0]['setting_value']);
    }

    public function testSaveRequiresCurrentOrganizationScope(): void
    {
        TenantContext::setOrganizationId(4);
        $this->assertTrue($this->appconfig->save(['company_logo' => '']));

        $this->assertSame('', $this->appconfig->get_value('company_logo', 'fallback'));
        $this->assertSame(0, $this->fixtureDb->table('organization_settings')->where('organization_id', 2)->countAllResults());
    }

    public function testGetValueRejectsOtherTenantSecretsAndUsesNeutralDefaults(): void
    {
        $this->fixtureDb->query("INSERT INTO ospos_app_config VALUES ('smtp_pass', 'org1-secret'), ('default_tax_1_rate', '18'), ('theme', 'cerulean')");
        TenantContext::setOrganizationId(5);

        $this->assertSame('', $this->appconfig->get_value('company'));
        $this->assertSame('', $this->appconfig->get_value('smtp_pass'));
        $this->assertSame('', $this->appconfig->get_value('default_tax_1_rate'));
        $this->assertSame('cerulean', $this->appconfig->get_value('theme'));
    }

    public function testBatchSaveAcceptsPlatformDefaultsOutsideOrganizationScope(): void
    {
        $this->assertTrue($this->appconfig->batch_save(['company' => 'New Platform']));

        $this->assertSame('New Platform', $this->fixtureDb->table('app_config')->where('key', 'company')->get()->getRow()->value);
        $this->assertSame(0, $this->fixtureDb->table('organization_settings')->countAllResults());
    }

    public function testDeleteRequiresCurrentOrganizationScope(): void
    {
        TenantContext::setOrganizationId(2);
        $this->appconfig->batch_save(['company' => 'Org Two']);
        TenantContext::setOrganizationId(3);
        $this->appconfig->batch_save(['company' => 'Org Three']);

        $this->appconfig->delete('company');

        TenantContext::setOrganizationId(2);
        $this->assertSame('Org Two', $this->appconfig->get_value('company'));
        TenantContext::setOrganizationId(3);
        $this->assertSame('', $this->appconfig->get_value('company'));
    }
}
