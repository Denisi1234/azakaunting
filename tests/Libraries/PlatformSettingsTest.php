<?php

namespace Tests\Libraries;

use App\Libraries\BrandLogo;
use App\Libraries\PlatformSettings;
use CodeIgniter\Database\BaseConnection;
use CodeIgniter\Test\CIUnitTestCase;
use Config\Database;

/**
 * @internal
 */
final class PlatformSettingsTest extends CIUnitTestCase
{
    private BaseConnection $fixtureDb;

    protected function setUp(): void
    {
        parent::setUp();

        PlatformSettings::clearCache();
        $this->fixtureDb = Database::connect(['DBDriver' => 'SQLite3', 'database' => ':memory:', 'DBPrefix' => 'ospos_'], false);
        $this->fixtureDb->query('CREATE TABLE ospos_platform_settings (setting_key TEXT PRIMARY KEY, setting_value TEXT, updated_at TEXT)');
        $this->fixtureDb->query('CREATE TABLE ospos_app_config (key TEXT PRIMARY KEY, value TEXT)');
        $this->fixtureDb->query("INSERT INTO ospos_app_config VALUES ('company', 'Tenant Org One'), ('company_logo', 'tenant1_logo.png')");
    }

    protected function tearDown(): void
    {
        PlatformSettings::clearCache();
        $this->fixtureDb->close();

        parent::tearDown();
    }

    public function testAllRequiresOwnTableAndIgnoresTenantAppConfig(): void
    {
        PlatformSettings::save([
            'platform_name'    => 'Aza Platform',
            'default_currency' => 'USD',
            'support_email'    => 'ops@aza.example',
        ], $this->fixtureDb);

        $all = PlatformSettings::all($this->fixtureDb);

        $this->assertSame('Aza Platform', $all['platform_name']);
        $this->assertSame('USD', $all['default_currency']);
        $this->assertSame('ops@aza.example', $all['support_email']);
        $this->assertArrayNotHasKey('company', $all);
        $this->assertArrayNotHasKey('company_logo', $all);
    }

    public function testLogoUrlRejectsFallingBackToTenantLogo(): void
    {
        $this->assertSame(BrandLogo::defaultUrl(), PlatformSettings::logoUrl($this->fixtureDb));
    }
}
