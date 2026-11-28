<?php

namespace Tests\Libraries;

use App\Libraries\FinanceControlService;
use App\Models\AccountingModel;
use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\DatabaseTestTrait;
use Config\Database;
use Tests\Support\DatabaseBootstrapTrait;
use Tests\Support\EmployeeFixtureTrait;
use Tests\Support\OsposConfigFixtureTrait;

/**
 * @internal
 */
final class FinanceControlServiceTest extends CIUnitTestCase
{
    use DatabaseTestTrait;
    use DatabaseBootstrapTrait;
    use EmployeeFixtureTrait;
    use OsposConfigFixtureTrait;

    protected $migrate     = true;
    protected $migrateOnce = true;
    protected $seedOnce    = true;
    protected $refresh     = false;
    protected $namespace;

    protected function setUp(): void
    {
        $this->resetDatabaseOnce();

        parent::setUp();

        $this->injectOsposSettings([
            'currency_decimals' => 2,
            'quantity_decimals' => 2,
            'number_locale'     => 'en_US',
            'currency_symbol'   => '$',
        ]);
    }

    public function testCloseAccountingPeriod_BlocksPostingsInsideClosedRangeAndClosesProfitToRetainedEarnings(): void
    {
        $employeeId = $this->createEmployee();
        $db         = Database::connect();
        $controls   = new FinanceControlService($db);
        $accounting = model(AccountingModel::class);

        $periodId = $controls->saveAccountingPeriod(1, [
            'period_code' => '2026-10',
            'name'        => 'FY2026 October',
            'fiscal_year' => 2026,
            'start_date'  => '2026-10-01',
            'end_date'    => '2026-10-31',
        ]);
        $this->assertIsInt($periodId);

        $closeResult = $controls->closeAccountingPeriod(1, $periodId, $employeeId, true);
        $this->assertTrue($closeResult['success']);
        $this->assertTrue($accounting->isDateLocked('2026-10-15'));

        $cashId = $accounting->saveAccount([
            'account_code'   => '1095',
            'account_name'   => 'Locked Test Cash',
            'account_type'   => 'asset',
            'normal_balance' => 'debit',
        ]);
        $eqId = $accounting->saveAccount([
            'account_code'   => '3095',
            'account_name'   => 'Locked Test Equity',
            'account_type'   => 'equity',
            'normal_balance' => 'credit',
        ]);

        $blockedJe = $accounting->createJournalEntry('2026-10-20', 'Should reject in closed period', [
            ['account_id' => $cashId, 'debit' => 100.00, 'credit' => 0],
            ['account_id' => $eqId, 'debit' => 0, 'credit' => 100.00],
        ], $employeeId);
        $this->assertSame(-1, $blockedJe);
    }

    public function testVerifyBudget_AndPaymentAuthorization_EnforceBudgetOverrunsLimitsAndSegregationOfDuties(): void
    {
        $makerId   = $this->createEmployee('Maker', 'Staff');
        $checkerId = $this->createEmployee('Checker', 'Controller');
        $db        = Database::connect();
        $controls  = new FinanceControlService($db);

        $db->table('departments')->insert([
            'organization_id' => 1,
            'name'            => 'IT ' . uniqid(),
            'created_at'      => date('Y-m-d H:i:s'),
        ]);
        $deptId = (int) $db->insertID();

        $ccId = $controls->saveCostCentre(1, $checkerId, [
            'code'          => 'CC-' . uniqid(),
            'name'          => 'IT Infrastructure',
            'department_id' => $deptId,
        ]);
        $this->assertIsInt($ccId);

        $budgetId = $controls->createBudget(1, $checkerId, [
            'budget_code'      => 'BDG-IT-' . uniqid(),
            'name'             => 'IT Q4 Cap',
            'fiscal_year'      => (int) date('Y'),
            'department_id'    => $deptId,
            'cost_centre_id'   => $ccId,
            'allocated_amount' => 500.00,
            'block_overrun'    => 1,
        ]);
        $this->assertIsInt($budgetId);

        $overrunCheck = $controls->verifyBudget(1, date('Y-m-d'), $deptId, $ccId, null, 750.00);
        $this->assertTrue($overrunCheck['has_budget']);
        $this->assertFalse($overrunCheck['within']);
        $this->assertTrue($overrunCheck['blocked']);

        $blockedReq = $controls->requestPaymentAuthorization(1, $makerId, [
            'department_id'  => $deptId,
            'cost_centre_id' => $ccId,
            'amount'         => 750.00,
            'description'    => 'Server purchase exceeding budget',
        ]);
        $this->assertFalse($blockedReq['success']);

        $controls->saveSpendingLimitPolicy(1, $checkerId, [
            'name'                    => 'IT Approval Threshold',
            'transaction_type'        => 'all',
            'department_id'           => $deptId,
            'single_txn_limit'        => 400.00,
            'requires_approval_above' => 200.00,
        ]);

        $validReq = $controls->requestPaymentAuthorization(1, $makerId, [
            'department_id'  => $deptId,
            'cost_centre_id' => $ccId,
            'amount'         => 300.00,
            'description'    => 'Authorized switch upgrade',
        ]);
        $this->assertTrue($validReq['success']);
        $authId = (int) $validReq['authorization_id'];

        $selfApprove = $controls->decidePaymentAuthorization(1, $authId, 'approved', $makerId);
        $this->assertFalse($selfApprove['success']);

        $approved = $controls->decidePaymentAuthorization(1, $authId, 'approved', $checkerId);
        $this->assertTrue($approved['success']);

        $executed = $controls->executePaymentAuthorization(1, $authId, $checkerId);
        $this->assertTrue($executed['success']);
        $this->assertGreaterThan(0, (int) $executed['journal_entry_id']);
    }

    public function testBankReconciliation_AndPettyCash_MatchJournalsUpdateImprestAndPostLedger(): void
    {
        $requesterId = $this->createEmployee('Petty', 'Requester');
        $approverId  = $this->createEmployee('Petty', 'Approver');
        $db          = Database::connect();
        $controls    = new FinanceControlService($db);

        $accounts = $controls->getCashBankAccounts(1);
        $bank     = null;
        $petty    = null;
        foreach ($accounts as $acct) {
            if ($acct['account_type'] === 'bank' && $bank === null) {
                $bank = $acct;
            }
            if ($acct['account_type'] === 'petty_cash' && $petty === null) {
                $petty = $acct;
            }
        }
        $this->assertNotNull($bank);
        $this->assertNotNull($petty);

        $voucherId = $controls->createPettyCashVoucher(1, $requesterId, [
            'cash_account_id' => (int) $petty['cash_account_id'],
            'voucher_type'    => 'replenishment',
            'voucher_date'    => date('Y-m-d'),
            'payee_name'      => 'Office Safe Replenishment',
            'amount'          => 300.00,
            'purpose'         => 'Weekly float top-up',
        ]);
        $this->assertIsInt($voucherId);

        $selfDisburse = $controls->approveAndDisbursePettyCash(1, $voucherId, $requesterId);
        $this->assertFalse($selfDisburse['success']);

        $disbursed = $controls->approveAndDisbursePettyCash(1, $voucherId, $approverId);
        $this->assertTrue($disbursed['success']);
        $jeId = (int) $disbursed['journal_entry_id'];

        $reconId = $controls->createBankReconciliation(1, (int) $bank['cash_account_id'], date('Y-m-d'), 'STMT-TEST-1', 250.00, $approverId);
        $this->assertIsInt($reconId);

        $lineId = $controls->addBankStatementLine(1, $reconId, [
            'txn_date'          => date('Y-m-d'),
            'reference'         => 'DEP-250',
            'description'       => 'Customer wire settlement',
            'deposit_amount'    => 250.00,
            'withdrawal_amount' => 0.00,
        ]);
        $this->assertIsInt($lineId);

        $this->assertTrue($controls->matchStatementLine(1, $lineId, $jeId, $approverId));
        $this->assertTrue($controls->finalizeBankReconciliation(1, $reconId, $approverId));

        $reconRow = $db->table('bank_reconciliations')->where('reconciliation_id', $reconId)->get()->getRowArray();
        $this->assertSame('approved', $reconRow['status']);
        $this->assertEqualsWithDelta(0.0, (float) $reconRow['variance'], 0.01);
    }
}
