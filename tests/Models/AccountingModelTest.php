<?php

namespace Tests\Models;

use App\Models\AccountingModel;
use App\Models\Project;
use App\Models\PurchaseOrder;
use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\DatabaseTestTrait;
use Config\Database;
use Tests\Support\DatabaseBootstrapTrait;
use Tests\Support\EmployeeFixtureTrait;
use Tests\Support\ItemFixtureTrait;
use Tests\Support\OsposConfigFixtureTrait;

/**
 * @internal
 */
final class AccountingModelTest extends CIUnitTestCase
{
    use DatabaseTestTrait;
    use DatabaseBootstrapTrait;
    use EmployeeFixtureTrait;
    use ItemFixtureTrait;
    use OsposConfigFixtureTrait;

    private const LOCATION_ID = 1;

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

    protected function createCustomer(): int
    {
        $db = Database::connect();
        $db->table('people')->insert([
            'first_name'   => 'Portal',
            'last_name'    => 'Customer',
            'phone_number' => '555-0900',
            'email'        => 'customer-' . uniqid() . '@test.com',
            'address_1'    => '',
            'address_2'    => '',
            'city'         => '',
            'state'        => '',
            'zip'          => '',
            'country'      => '',
            'comments'     => '',
        ]);
        $personId = (int) $db->insertID();

        $db->table('customers')->insert([
            'person_id'   => $personId,
            'employee_id' => 1,
            'deleted'     => 0,
        ]);

        return $personId;
    }

    protected function createSupplier(): int
    {
        $db = Database::connect();
        $db->table('people')->insert([
            'first_name'   => 'Tax',
            'last_name'    => 'Vendor',
            'phone_number' => '555-0911',
            'email'        => 'vendor-' . uniqid() . '@test.com',
            'address_1'    => '',
            'address_2'    => '',
            'city'         => '',
            'state'        => '',
            'zip'          => '',
            'country'      => '',
            'comments'     => '',
        ]);
        $personId = (int) $db->insertID();

        $db->table('suppliers')->insert([
            'person_id'    => $personId,
            'company_name' => 'Vendor Co ' . uniqid(),
            'deleted'      => 0,
        ]);

        return $personId;
    }

    public function testCreateJournalEntryAcceptsBalancedDoubleEntryAndUpdatesTrialBalance(): void
    {
        $employeeId = $this->createEmployee();
        $accounting = model(AccountingModel::class);
        $accounts   = $accounting->getAccounts();
        $this->assertNotEmpty($accounts);

        $cashAccount   = $accounts[0];
        $equityAccount = null;

        foreach ($accounts as $acc) {
            if ($acc['account_type'] === 'equity') {
                $equityAccount = $acc;
                break;
            }
        }
        $this->assertNotNull($equityAccount);

        $entryId = $accounting->createJournalEntry(
            '2026-10-15',
            'Owner capital contribution',
            [
                ['account_id' => $cashAccount['account_id'], 'debit' => 1500, 'credit' => 0, 'memo' => 'Cash deposit'],
                ['account_id' => $equityAccount['account_id'], 'debit' => 0, 'credit' => 1500, 'memo' => 'Owner capital'],
            ],
            $employeeId,
            'CAP-01',
        );

        $this->assertGreaterThan(0, $entryId);

        $trialBalance = $accounting->getTrialBalance('2026-10-31');
        $this->assertTrue($trialBalance['is_balanced']);
        $this->assertEqualsWithDelta($trialBalance['total_debit'], $trialBalance['total_credit'], 0.001);
    }

    public function testCreateJournalEntryRejectsUnbalancedLinesAndLockedPeriod(): void
    {
        $employeeId = $this->createEmployee();
        $accounting = model(AccountingModel::class);
        $accounts   = $accounting->getAccounts();

        $unbalancedId = $accounting->createJournalEntry(
            '2026-10-15',
            'Unbalanced entry',
            [
                ['account_id' => $accounts[0]['account_id'], 'debit' => 500, 'credit' => 0],
                ['account_id' => $accounts[1]['account_id'], 'debit' => 0, 'credit' => 400],
            ],
            $employeeId,
        );
        $this->assertSame(-1, $unbalancedId);

        $this->assertTrue($accounting->setLockDate('2026-10-20'));
        $this->assertTrue($accounting->isDateLocked('2026-10-15'));

        $lockedId = $accounting->createJournalEntry(
            '2026-10-15',
            'Entry in locked period',
            [
                ['account_id' => $accounts[0]['account_id'], 'debit' => 500, 'credit' => 0],
                ['account_id' => $accounts[1]['account_id'], 'debit' => 0, 'credit' => 500],
            ],
            $employeeId,
        );
        $this->assertSame(-1, $lockedId);

        $this->assertTrue($accounting->setLockDate(''));
    }

    public function testRunDepreciationCalculatesStraightLineDepreciationAndPostsJournal(): void
    {
        $employeeId = $this->createEmployee();
        $accounting = model(AccountingModel::class);
        $accounting->setLockDate('');

        $assetId = $accounting->saveFixedAsset([
            'asset_name'          => 'Delivery Van',
            'category'            => 'Vehicles',
            'purchase_date'       => '2026-01-01',
            'purchase_cost'       => 13000,
            'salvage_value'       => 1000,
            'useful_life_months'  => 24,
            'depreciation_method' => 'straight_line',
        ], $employeeId);

        $this->assertGreaterThan(0, $assetId);

        $depreciated = $accounting->runDepreciation($assetId, '2026-07-01', $employeeId);
        $this->assertEqualsWithDelta(3000.0, $depreciated, 0.01);

        $assets = $accounting->getFixedAssets();
        $found  = null;

        foreach ($assets as $asset) {
            if ((int) $asset['asset_id'] === $assetId) {
                $found = $asset;
                break;
            }
        }

        $this->assertNotNull($found);
        $this->assertEqualsWithDelta(3000.0, (float) $found['accumulated_depreciation'], 0.01);
        $this->assertEqualsWithDelta(10000.0, (float) $found['book_value'], 0.01);
    }

    public function testAllocateLandedCostDistributesFreightAndCustomsAndUpdatesItemCost(): void
    {
        $employeeId      = $this->createEmployee();
        $supplierId      = $this->createSupplier();
        $itemId          = $this->createTestItem();
        $purchaseOrder   = model(PurchaseOrder::class);
        $purchaseOrderId = $purchaseOrder->createDraft(
            [
                [
                    'item_id'            => $itemId,
                    'quantity'           => 10,
                    'receiving_quantity' => 1,
                    'total'              => 200,
                    'discount'           => 0,
                    'discount_type'      => 0,
                    'item_location'      => self::LOCATION_ID,
                ],
            ],
            $supplierId,
            self::LOCATION_ID,
            $employeeId,
            'Landed cost PO',
            null,
        );

        $this->assertGreaterThan(0, $purchaseOrderId);
        $this->assertTrue($purchaseOrder->allocateLandedCost($purchaseOrderId, 20.0, 15.0, 5.0, 10.0, 'value', $employeeId, true));

        $items = $purchaseOrder->getItems($purchaseOrderId);
        $this->assertEqualsWithDelta(50.0, (float) $items[0]['allocated_landed_cost'], 0.001);
        $this->assertEqualsWithDelta(25.0, (float) $items[0]['landed_unit_cost'], 0.001);

        $itemRow = Database::connect()->table('items')->where('item_id', $itemId)->get()->getRow();
        $this->assertEqualsWithDelta(25.0, (float) $itemRow->cost_price, 0.001);
    }

    public function testGenerateInvoiceFromTimesheetsBillsUnbilledProjectHoursIntoSaleInvoice(): void
    {
        $employeeId = $this->createEmployee();
        $customerId = $this->createCustomer();
        $project    = model(Project::class);

        $projectData = [
            'project_number' => 'PRJ-' . uniqid(),
            'project_name'   => 'ERP Implementation',
            'customer_id'    => $customerId,
            'employee_id'    => $employeeId,
            'status'         => 'active',
            'start_date'     => '2026-10-01',
            'budget_amount'  => 5000,
            'deleted'        => 0,
        ];
        $this->assertTrue($project->save_value($projectData));
        $projectId = (int) $projectData['project_id'];

        $taskId = $project->addTask($projectId, 'Backend Integration', 80.0, 20.0, true);
        $this->assertGreaterThan(0, $taskId);

        $timesheetId = $project->logTimesheet($projectId, $employeeId, '2026-10-10', 5.5, 0.0, $taskId, true, 'API work');
        $this->assertGreaterThan(0, $timesheetId);

        $saleId = $project->generateInvoiceFromTimesheets($projectId, $employeeId);
        $this->assertGreaterThan(0, $saleId);

        $timesheets = $project->getTimesheets($projectId);
        $this->assertSame(1, (int) $timesheets[0]['billed']);
        $this->assertSame($saleId, (int) $timesheets[0]['sale_id']);
    }

    public function testGet1099ReportFlagsEligibleVendorsOverThreshold(): void
    {
        $employeeId = $this->createEmployee();
        $supplierId = $this->createSupplier();
        $accounting = model(AccountingModel::class);

        $this->assertTrue($accounting->updateSupplierTaxProfile($supplierId, true, 'verified', '12-3456789', 'LLC', '1099-NEC'));

        $db = Database::connect();
        $db->table('expense_categories')->insert([
            'category_name'        => 'Consulting',
            'category_description' => '1099 Consulting',
            'deleted'              => 0,
        ]);
        $categoryId = (int) $db->insertID();

        $db->table('expenses')->insert([
            'date'                => '2026-06-15 10:00:00',
            'amount'              => 750.00,
            'tax_amount'          => 0,
            'description'         => 'Consulting services',
            'expense_category_id' => $categoryId,
            'supplier_id'         => $supplierId,
            'employee_id'         => $employeeId,
            'deleted'             => 0,
        ]);

        $report = $accounting->get1099Report(2026);
        $found  = null;

        foreach ($report as $vendor) {
            if ((int) $vendor['person_id'] === $supplierId) {
                $found = $vendor;
                break;
            }
        }

        $this->assertNotNull($found);
        $this->assertEqualsWithDelta(750.0, (float) $found['total_paid'], 0.01);
        $this->assertTrue($found['requires_1099']);
        $this->assertTrue($found['filing_ready']);
        $this->assertNotEmpty($found['portal_token']);
    }

    public function testGetLedgerProfitLoss_ComputesRevenueCogsAndNetProfitFromPostedJournals(): void
    {
        $employeeId = $this->createEmployee();
        $accounting = model(AccountingModel::class);

        $cashId = $accounting->saveAccount([
            'account_code'   => '1091',
            'account_name'   => 'Test Operating Cash',
            'account_type'   => 'asset',
            'normal_balance' => 'debit',
        ]);
        $revId = $accounting->saveAccount([
            'account_code'   => '4091',
            'account_name'   => 'Test Merchandise Sales',
            'account_type'   => 'revenue',
            'normal_balance' => 'credit',
        ]);
        $cogsId = $accounting->saveAccount([
            'account_code'   => '5091',
            'account_name'   => 'Test COGS',
            'account_type'   => 'expense',
            'normal_balance' => 'debit',
        ]);
        $rentId = $accounting->saveAccount([
            'account_code'   => '6091',
            'account_name'   => 'Test Rent Expense',
            'account_type'   => 'expense',
            'normal_balance' => 'debit',
        ]);

        $this->assertGreaterThan(0, $cashId);
        $this->assertGreaterThan(0, $revId);

        $accounting->createJournalEntry('2026-11-10', 'Revenue recognition', [
            ['account_id' => $cashId, 'debit' => 1000.00, 'credit' => 0],
            ['account_id' => $revId, 'debit' => 0, 'credit' => 1000.00],
        ], $employeeId);

        $accounting->createJournalEntry('2026-11-10', 'COGS and overhead', [
            ['account_id' => $cogsId, 'debit' => 400.00, 'credit' => 0],
            ['account_id' => $rentId, 'debit' => 150.00, 'credit' => 0],
            ['account_id' => $cashId, 'debit' => 0, 'credit' => 550.00],
        ], $employeeId);

        $pl = $accounting->getLedgerProfitLoss(1, '2026-11-01', '2026-11-30');
        $this->assertGreaterThanOrEqual(1000.0, (float) $pl['total_revenue']);
        $this->assertGreaterThanOrEqual(400.0, (float) $pl['total_cogs']);
        $this->assertGreaterThanOrEqual(150.0, (float) $pl['total_expenses']);
        $this->assertEqualsWithDelta(
            round((float) $pl['total_revenue'] - (float) $pl['total_cogs'] - (float) $pl['total_expenses'], 4),
            (float) $pl['net_profit'],
            0.01,
        );
    }

    public function testGetLedgerBalanceSheet_BalancesAssetsLiabilitiesAndEquityIncludingUnclosedEarnings(): void
    {
        $employeeId = $this->createEmployee();
        $accounting = model(AccountingModel::class);

        $cashId = $accounting->saveAccount([
            'account_code'   => '1092',
            'account_name'   => 'Test Reserve Bank',
            'account_type'   => 'asset',
            'normal_balance' => 'debit',
        ]);
        $equityId = $accounting->saveAccount([
            'account_code'   => '3092',
            'account_name'   => 'Share Capital Test',
            'account_type'   => 'equity',
            'normal_balance' => 'credit',
        ]);

        $accounting->createJournalEntry('2026-11-11', 'Capital injection', [
            ['account_id' => $cashId, 'debit' => 5000.00, 'credit' => 0],
            ['account_id' => $equityId, 'debit' => 0, 'credit' => 5000.00],
        ], $employeeId);

        $bs = $accounting->getLedgerBalanceSheet(1, '2026-11-30');
        $this->assertTrue($bs['is_balanced']);
        $this->assertEqualsWithDelta((float) $bs['total_assets'], (float) $bs['total_liabilities_equity'], 0.05);
    }

    public function testGetGeneralLedger_TracksRunningBalanceAndFiltersByAccount(): void
    {
        $employeeId = $this->createEmployee();
        $accounting = model(AccountingModel::class);

        $bankId = $accounting->saveAccount([
            'account_code'    => '1093',
            'account_name'    => 'GL Drilldown Bank',
            'account_type'    => 'asset',
            'normal_balance'  => 'debit',
            'opening_balance' => 250.00,
        ]);
        $revId = $accounting->saveAccount([
            'account_code'   => '4093',
            'account_name'   => 'GL Drilldown Revenue',
            'account_type'   => 'revenue',
            'normal_balance' => 'credit',
        ]);

        $accounting->createJournalEntry('2026-11-15', 'Deposit 1', [
            ['account_id' => $bankId, 'debit' => 300.00, 'credit' => 0],
            ['account_id' => $revId, 'debit' => 0, 'credit' => 300.00],
        ], $employeeId);

        $gl = $accounting->getGeneralLedger(1, $bankId, '2026-11-01', '2026-11-30');
        $this->assertEqualsWithDelta(250.0, (float) $gl['opening_balance'], 0.01);
        $this->assertEqualsWithDelta(300.0, (float) $gl['period_debit'], 0.01);
        $this->assertEqualsWithDelta(550.0, (float) $gl['closing_balance'], 0.01);
        $this->assertCount(1, $gl['entries']);
    }

    public function testRunFxRevaluation_PostsUnrealizedExchangeGainJournal(): void
    {
        $employeeId = $this->createEmployee();
        $accounting = model(AccountingModel::class);
        $db         = Database::connect();

        $db->table('currencies')->where('code', 'EUR')->update(['exchange_rate' => 1.000000]);

        $eurGlId = $accounting->saveAccount([
            'account_code'   => '1094',
            'account_name'   => 'EUR Foreign Bank',
            'account_type'   => 'asset',
            'normal_balance' => 'debit',
            'currency_code'  => 'EUR',
        ]);
        $eqId = $accounting->saveAccount([
            'account_code'   => '3094',
            'account_name'   => 'EUR Funding',
            'account_type'   => 'equity',
            'normal_balance' => 'credit',
        ]);

        $accounting->createJournalEntry('2026-11-05', 'Initial EUR funding', [
            ['account_id' => $eurGlId, 'debit' => 1000.00, 'credit' => 0],
            ['account_id' => $eqId, 'debit' => 0, 'credit' => 1000.00],
        ], $employeeId, 'FX-INIT', 'EUR', 1.0);

        $db->table('cash_bank_accounts')->insert([
            'organization_id' => 1,
            'account_code'    => 'EUR-TEST',
            'account_name'    => 'EUR Bank',
            'account_type'    => 'bank',
            'gl_account_id'   => $eurGlId,
            'currency_code'   => 'EUR',
            'opening_balance' => 1000.00,
            'current_balance' => 1000.00,
            'is_active'       => 1,
            'created_at'      => date('Y-m-d H:i:s'),
        ]);

        $db->table('currencies')->where('code', 'EUR')->update(['exchange_rate' => 1.150000]);

        $result = $accounting->runFxRevaluation(1, '2026-11-20', $employeeId);
        $this->assertSame(1, $result['revalued']);
        $this->assertEqualsWithDelta(150.0, (float) $result['net_gain_loss'], 0.01);
        $this->assertGreaterThan(0, (int) $result['journal_entry_id']);
    }
}
