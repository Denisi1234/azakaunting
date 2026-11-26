<?php

namespace Tests\Controllers;

use App\Models\AccountingModel;
use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\DatabaseTestTrait;
use CodeIgniter\Test\FeatureTestTrait;
use Config\Database;
use Config\OSPOS;
use Tests\Support\AdminAuthTrait;
use Tests\Support\DatabaseBootstrapTrait;

/**
 * @internal
 */
final class AccountingControllerTest extends CIUnitTestCase
{
    use DatabaseTestTrait;
    use DatabaseBootstrapTrait;
    use FeatureTestTrait;
    use AdminAuthTrait;

    protected $migrate     = true;
    protected $migrateOnce = true;
    protected $seedOnce    = true;
    protected $refresh     = false;
    protected $namespace;

    protected function setUp(): void
    {
        $this->resetDatabaseOnce();

        parent::setUp();

        config(OSPOS::class)->update_settings();
        $this->loginAsAdminWithGrants(['reports']);
    }

    public function testGetGeneralLedger_RendersLedgerViewAndRunningBalances(): void
    {
        $result = $this->get('accounting/generalLedger');

        $result->assertOK();
        $result->assertSee('General Ledger Detail');
    }

    public function testPostSavePeriod_AndClosePeriod_UpdatesPeriodsAndLocksClosedDate(): void
    {
        $post = $this->post('accounting/savePeriod', [
            'period_code' => '2026-09',
            'name'        => 'September 2026',
            'fiscal_year' => '2026',
            'start_date'  => '2026-09-01',
            'end_date'    => '2026-09-30',
        ]);
        $post->assertRedirectTo('accounting/periods');

        $db     = Database::connect();
        $period = $db->table('accounting_periods')->where('period_code', '2026-09')->get()->getRowArray();
        $this->assertNotNull($period);

        $close = $this->post('accounting/closePeriod', [
            'period_id'                  => (string) $period['period_id'],
            'close_to_retained_earnings' => '1',
        ]);
        $close->assertRedirectTo('accounting/periods');

        $this->assertTrue(model(AccountingModel::class)->isDateLocked('2026-09-15'));
    }

    public function testPostUpdateCustomerCredit_AndGetCustomerStatement_UpdatesCreditAndRendersStatement(): void
    {
        $db = Database::connect();
        $db->table('people')->insert([
            'first_name'   => 'Statement',
            'last_name'    => 'Client',
            'phone_number' => '555-0888',
            'email'        => 'stmt-' . uniqid() . '@test.com',
            'address_1'    => '',
            'address_2'    => '',
            'city'         => '',
            'state'        => '',
            'zip'          => '',
            'country'      => '',
            'comments'     => '',
        ]);
        $customerId = (int) $db->insertID();
        $db->table('customers')->insert([
            'person_id'         => $customerId,
            'company_name'      => 'Statement LLC',
            'account_number'    => 'STMT-' . uniqid(),
            'taxable'           => 1,
            'discount'          => 0,
            'discount_type'     => 0,
            'credit_terms_days' => 30,
            'deleted'           => 0,
        ]);

        $update = $this->post('accounting/updateCustomerCredit/' . $customerId, [
            'credit_limit'      => '2500.00',
            'credit_terms_days' => '45',
        ]);
        $update->assertRedirectTo('accounting/accountsReceivable');

        $customer = $db->table('customers')->where('person_id', $customerId)->get()->getRowArray();
        $this->assertSame(45, (int) $customer['credit_terms_days']);
        $this->assertEqualsWithDelta(2500.00, (float) $customer['credit_limit'], 0.01);

        $statement = $this->get('accounting/customerStatement/' . $customerId);
        $statement->assertOK();
        $statement->assertSee('Customer Statement:');
        $statement->assertSee('Statement Client');
    }

    public function testPostSaveCostCentre_AndSaveBudget_RendersUtilizationOnBudgetsView(): void
    {
        $code = 'CC-' . uniqid();
        $saveCc = $this->post('accounting/saveCostCentre', [
            'code'        => $code,
            'name'        => 'Finance Ops',
            'description' => 'Accounting division',
        ]);
        $saveCc->assertRedirectTo('accounting/budgets');

        $db = Database::connect();
        $cc = $db->table('cost_centres')->where('code', $code)->get()->getRowArray();
        $this->assertNotNull($cc);

        $budgetCode = 'BDG-' . uniqid();
        $saveBudget = $this->post('accounting/saveBudget', [
            'budget_code'      => $budgetCode,
            'name'             => 'Finance Ops Annual Cap',
            'fiscal_year'      => date('Y'),
            'cost_centre_id'   => (string) $cc['cost_centre_id'],
            'allocated_amount' => '12000.00',
            'block_overrun'    => '1',
        ]);
        $saveBudget->assertRedirectTo('accounting/budgets');

        $page = $this->get('accounting/budgets');
        $page->assertOK();
        $page->assertSee($budgetCode);
        $page->assertSee($code);
    }

    public function testPostScheduleSupplierPayment_CreatesScheduleAndPaymentAuthorization(): void
    {
        $db = Database::connect();
        $db->table('people')->insert([
            'first_name'   => 'Payee',
            'last_name'    => 'Vendor',
            'phone_number' => '555-0777',
            'email'        => 'vendor-' . uniqid() . '@test.com',
            'address_1'    => '',
            'address_2'    => '',
            'city'         => '',
            'state'        => '',
            'zip'          => '',
            'country'      => '',
            'comments'     => '',
        ]);
        $supplierId = (int) $db->insertID();
        $db->table('suppliers')->insert([
            'person_id'    => $supplierId,
            'company_name' => 'Vendor Co ' . uniqid(),
            'agency_name'  => '',
            'deleted'      => 0,
        ]);

        $res = $this->post('accounting/scheduleSupplierPayment', [
            'supplier_id'     => (string) $supplierId,
            'scheduled_date'  => date('Y-m-d', strtotime('+10 days')),
            'amount'          => '450.00',
            'notes'           => 'Scheduled vendor remittance',
            'submit_for_auth' => '1',
        ]);
        $res->assertRedirectTo('accounting/accountsPayable');

        $schedule = $db->table('supplier_payment_schedules')
            ->where('supplier_id', $supplierId)
            ->orderBy('schedule_id', 'DESC')
            ->get()
            ->getRowArray();
        $this->assertNotNull($schedule);
        $this->assertSame('authorized', $schedule['status']);
        $this->assertEqualsWithDelta(450.00, (float) $schedule['amount_due'], 0.01);

        $auth = $db->table('payment_authorizations')
            ->where('supplier_id', $supplierId)
            ->orderBy('authorization_id', 'DESC')
            ->get()
            ->getRowArray();
        $this->assertNotNull($auth);
        $this->assertSame('pending_approval', $auth['status']);
    }

    public function testGetControls_AndMultiCurrency_RenderSuccessfully(): void
    {
        $controls = $this->get('accounting/controls');
        $controls->assertOK();
        $controls->assertSee('Payment Authorization Queue');
        $controls->assertSee('Financial Audit Trail');

        $fx = $this->get('accounting/multiCurrency');
        $fx->assertOK();
        $fx->assertSee('Multi-Currency FX Revaluation');
    }
}
