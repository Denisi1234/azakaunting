<?php

namespace Tests\Controllers;

use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\DatabaseTestTrait;
use CodeIgniter\Test\FeatureTestTrait;
use Tests\Support\DatabaseBootstrapTrait;

class CompanyRegistrationControllerTest extends CIUnitTestCase
{
    use DatabaseTestTrait;
    use FeatureTestTrait;
    use DatabaseBootstrapTrait;

    protected $migrate     = true;
    protected $migrateOnce = true;
    protected $seedOnce    = true;
    protected $refresh     = false;
    protected $namespace   = null;

    protected function setUp(): void
    {
        $this->resetDatabaseOnce();

        parent::setUp();
    }

    public function testGetIndex_RendersRegistrationForm(): void
    {
        $response = $this->get('/register');
        $response->assertOK();
        $response->assertSee('Company Registration');
    }

    public function testPostRegister_CreatesIsolatedOrganization(): void
    {
        $response = $this->post('/register', [
            'name'                    => 'Apex Construction',
            'tenant_code'             => 'apex-build',
            'industry'                => 'construction',
            'base_currency_code'      => 'USD',
            'currency_symbol'         => '$',
            'fiscal_year_start_month' => 1,
            'timezone'                => 'UTC',
            'branch_name'             => 'Main Yard',
            'admin_first_name'        => 'Alex',
            'admin_last_name'         => 'Builder',
            'admin_username'          => 'alex',
            'admin_password'          => 'builder123',
        ]);

        $response->assertRedirectTo('register');
        $this->seeInDatabase('organizations', ['tenant_code' => 'apex-build', 'name' => 'Apex Construction']);
        $this->seeInDatabase('branches', ['code' => 'HQ', 'name' => 'Main Yard']);
    }
}
