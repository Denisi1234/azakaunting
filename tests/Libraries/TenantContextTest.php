<?php

namespace Tests\Libraries;

use App\Libraries\TenantContext;
use CodeIgniter\Database\BaseConnection;
use CodeIgniter\Test\CIUnitTestCase;
use Config\Database;

/**
 * @internal
 */
final class TenantContextTest extends CIUnitTestCase
{
    private BaseConnection $fixtureDb;

    protected function setUp(): void
    {
        parent::setUp();

        $this->fixtureDb = Database::connect(['DBDriver' => 'SQLite3', 'database' => ':memory:', 'DBPrefix' => 'ospos_'], false);
        $this->fixtureDb->query('CREATE TABLE ospos_organization_settings (organization_id INTEGER, setting_key TEXT, setting_value TEXT, updated_at TEXT)');
        $this->fixtureDb->query("INSERT INTO ospos_organization_settings VALUES (2, 'company', 'Org Two', NULL), (2, 'barcode_type', 'Code128', NULL)");
    }

    protected function tearDown(): void
    {
        TenantContext::setOrganizationId(null);
        $this->fixtureDb->close();

        parent::tearDown();
    }

    public function testGetEffectiveSettingsRejectsInheritingAnotherBusinessIdentity(): void
    {
        $base = ['company' => 'Leaked Co', 'company_logo' => 'leaked.png', 'address' => 'Leaked St', 'barcode_type' => 'Code39', 'theme' => 'flatly'];

        $effective = TenantContext::getEffectiveSettings($base, 3, $this->fixtureDb);

        $this->assertSame('', $effective['company']);
        $this->assertSame('', $effective['company_logo']);
        $this->assertSame('', $effective['address']);
        $this->assertSame('Code39', $effective['barcode_type']);
        $this->assertSame('flatly', $effective['theme']);
    }

    public function testGetEffectiveSettingsAcceptsOrganizationOverrides(): void
    {
        $base = ['company' => 'Platform', 'company_logo' => 'platform.png', 'barcode_type' => 'Code39'];

        $effective = TenantContext::getEffectiveSettings($base, 2, $this->fixtureDb);

        $this->assertSame('Org Two', $effective['company']);
        $this->assertSame('', $effective['company_logo']);
        $this->assertSame('Code128', $effective['barcode_type']);
    }

    public function testGetEffectiveSettingsAcceptsDefaultsForDefaultOrganization(): void
    {
        $effective = TenantContext::getEffectiveSettings(['company' => 'Main Store', 'company_logo' => 'main.png'], 1, $this->fixtureDb);

        $this->assertSame('Main Store', $effective['company']);
        $this->assertSame('main.png', $effective['company_logo']);
    }

    public function testIsOrganizationScopedRequiresExplicitOrganizationInCli(): void
    {
        $this->assertFalse(TenantContext::isOrganizationScoped());

        TenantContext::setOrganizationId(2);
        $this->assertTrue(TenantContext::isOrganizationScoped());
    }

    public function testGetEffectiveSettingsRejectsLeakingCredentialsTaxesAndCustomFields(): void
    {
        $base = [
            'company'               => 'Org One Co',
            'default_tax_1_name'    => 'VAT',
            'default_tax_1_rate'    => '18',
            'smtp_pass'             => 'org1-smtp-secret',
            'msg_pwd'               => 'org1-sms-secret',
            'invoice_email_message' => 'Pay Org One',
            'custom1_name'          => 'Org1Custom',
            'barcode_type'          => 'Code128',
            'theme'                 => 'cerulean',
        ];

        $effective = TenantContext::getEffectiveSettings($base, 3, $this->fixtureDb);

        $this->assertSame('', $effective['company']);
        $this->assertSame('', $effective['default_tax_1_name']);
        $this->assertSame('', $effective['default_tax_1_rate']);
        $this->assertSame('', $effective['smtp_pass']);
        $this->assertSame('', $effective['msg_pwd']);
        $this->assertSame('', $effective['invoice_email_message']);
        $this->assertArrayNotHasKey('custom1_name', $effective);
        $this->assertSame('Code128', $effective['barcode_type']);
        $this->assertSame('cerulean', $effective['theme']);
    }

    public function testGetEffectiveSettingsIncludesRequiredPosAndUiDefaults(): void
    {
        $effective = TenantContext::getEffectiveSettings([], 3, $this->fixtureDb);

        $this->assertSame('cashdebitcredit', $effective['payment_options_order']);
        $this->assertSame('[]', $effective['custom_payment_methods']);
        $this->assertSame('0', $effective['cash_decimals']);
        $this->assertSame('0', $effective['cash_rounding_code']);
        $this->assertSame('1', $effective['financial_year']);
        $this->assertSame('sale', $effective['default_register_mode']);
        $this->assertSame('[]', $effective['barcode_formats']);
    }
}
