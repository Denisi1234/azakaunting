<?php

namespace Tests\Libraries;

use App\Libraries\AccountingPostingService;
use App\Libraries\FinanceControlService;
use App\Models\AccountingModel;
use App\Models\CreditNote;
use App\Models\Expense;
use App\Models\PaymentReceipt;
use App\Models\PurchaseOrder;
use App\Models\Sale;
use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\DatabaseTestTrait;
use Config\Database;
use Tests\Support\DatabaseBootstrapTrait;
use Tests\Support\EmployeeFixtureTrait;
use Tests\Support\OsposConfigFixtureTrait;

/**
 * @internal
 */
final class AccountingPostingServiceTest extends CIUnitTestCase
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

    private function createSupplierAndItem(): array
    {
        $db = Database::connect();
        $db->table('people')->insert([
            'first_name'   => 'Supply',
            'last_name'    => 'Partner',
            'phone_number' => '555-0300',
            'email'        => 'sup-' . uniqid() . '@test.com',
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
            'company_name' => 'Test Vendor ' . uniqid(),
            'agency_name'  => '',
            'deleted'      => 0,
        ]);

        $db->table('items')->insert([
            'name'        => 'Ledger Item ' . uniqid(),
            'category'    => 'Hardware',
            'description' => 'Accounting test item',
            'cost_price'  => 40.00,
            'unit_price'  => 100.00,
            'item_number' => 'LED-' . uniqid(),
            'stock_type'  => HAS_STOCK,
            'deleted'     => 0,
        ]);
        $itemId = (int) $db->insertID();

        return [$supplierId, $itemId];
    }

    private function createCustomer(): int
    {
        $db = Database::connect();
        $db->table('people')->insert([
            'first_name'   => 'Credit',
            'last_name'    => 'Buyer',
            'phone_number' => '555-0311',
            'email'        => 'cust-' . uniqid() . '@test.com',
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
            'company_name'      => 'Buyer Corp',
            'account_number'    => 'CUST-' . uniqid(),
            'taxable'           => 1,
            'discount'          => 0,
            'discount_type'     => 0,
            'credit_terms_days' => 30,
            'deleted'           => 0,
        ]);

        return $customerId;
    }

    public function testPostCompletedSale_AndReverseSalePosting_PostsBalancedCashArCogsInventoryAndReversesOnDelete(): void
    {
        $employeeId = $this->createEmployee();
        $customerId = $this->createCustomer();
        [, $itemId] = $this->createSupplierAndItem();
        $db         = Database::connect();

        $db->table('sales')->insert([
            'sale_time'       => date('Y-m-d H:i:s'),
            'customer_id'     => $customerId,
            'employee_id'     => $employeeId,
            'organization_id' => 1,
            'sale_status'     => COMPLETED,
            'invoice_number'  => 'INV-GL-' . uniqid(),
        ]);
        $saleId = (int) $db->insertID();

        $db->table('sales_items')->insert([
            'sale_id'            => $saleId,
            'item_id'            => $itemId,
            'line'               => 1,
            'quantity_purchased' => 2,
            'item_cost_price'    => 40.00,
            'item_unit_price'    => 100.00,
            'discount'           => 0,
            'discount_type'      => 0,
            'item_location'      => 1,
        ]);

        $db->table('sales_payments')->insertBatch([
            ['sale_id' => $saleId, 'payment_type' => 'Cash', 'payment_amount' => 120.00, 'cash_refund' => 0, 'employee_id' => $employeeId],
            ['sale_id' => $saleId, 'payment_type' => 'Due', 'payment_amount' => 80.00, 'cash_refund' => 0, 'employee_id' => $employeeId],
        ]);

        $service = new AccountingPostingService($db);
        $jeId    = $service->postCompletedSale($saleId, $employeeId);
        $this->assertGreaterThan(0, $jeId);
        $this->assertSame($jeId, $service->postCompletedSale($saleId, $employeeId));

        $lines = $db->table('journal_entry_lines')->where('journal_entry_id', $jeId)->get()->getResultArray();
        $totalDr = array_sum(array_map(static fn(array $l): float => (float) $l['debit'], $lines));
        $totalCr = array_sum(array_map(static fn(array $l): float => (float) $l['credit'], $lines));
        $this->assertEqualsWithDelta($totalDr, $totalCr, 0.001);
        $this->assertEqualsWithDelta(280.00, $totalDr, 0.01);

        $reversalId = $service->reverseSalePosting($saleId, $employeeId, 'Customer voided sale');
        $this->assertGreaterThan(0, $reversalId);

        $original = $db->table('journal_entries')->where('journal_entry_id', $jeId)->get()->getRowArray();
        $this->assertSame($reversalId, (int) $original['reversed_by_entry_id']);
    }

    public function testPurchaseOrderInvoice_AndPayment_AutomaticallyPostApLiabilityAndCashSettlement(): void
    {
        $employeeId = $this->createEmployee();
        [$supplierId, $itemId] = $this->createSupplierAndItem();
        $db         = Database::connect();
        $poModel    = model(PurchaseOrder::class);

        $poId = $poModel->createDraft([
            1 => ['item_id' => $itemId, 'quantity' => 5, 'cost_price' => 40.00, 'name' => 'Ledger Item'],
        ], $supplierId, 1, $employeeId, 'AP GL integration', date('Y-m-d', strtotime('+7 days')));
        $this->assertGreaterThan(0, $poId);
        $this->assertTrue($poModel->submitForApproval($poId, $employeeId));
        $this->assertTrue($poModel->approve($poId, $employeeId));

        $invoiceId = $poModel->addInvoice($poId, 'SUP-INV-' . uniqid(), date('Y-m-d'), 200.00, $employeeId, 'Matched bill');
        $this->assertGreaterThan(0, $invoiceId);

        $invJe = $db->table('journal_entries')
            ->where('source_type', 'po_invoice')
            ->where('source_id', $invoiceId)
            ->get()
            ->getRowArray();
        $this->assertNotNull($invJe);

        $this->assertTrue($poModel->addPayment($invoiceId, 200.00, date('Y-m-d'), 'Bank Transfer', 'WIRE-200', $employeeId));

        $payJe = $db->table('journal_entries')
            ->where('source_type', 'po_payment')
            ->orderBy('journal_entry_id', 'DESC')
            ->get()
            ->getRowArray();
        $this->assertNotNull($payJe);

        $tb = model(AccountingModel::class)->getTrialBalance(date('Y-m-d'));
        $this->assertTrue($tb['is_balanced']);
    }

    public function testExpenseSave_AndDelete_PostDoubleEntryRecordBudgetSpendAndReverseOnDelete(): void
    {
        $employeeId = $this->createEmployee();
        $db         = Database::connect();
        $controls   = new FinanceControlService($db);

        $db->table('departments')->insert([
            'organization_id' => 1,
            'name'            => 'Ops ' . uniqid(),
            'created_at'      => date('Y-m-d H:i:s'),
        ]);
        $deptId = (int) $db->insertID();

        $budgetId = $controls->createBudget(1, $employeeId, [
            'budget_code'      => 'BDG-EXP-' . uniqid(),
            'name'             => 'Ops Expense Budget',
            'fiscal_year'      => (int) date('Y'),
            'department_id'    => $deptId,
            'allocated_amount' => 1000.00,
        ]);
        $this->assertIsInt($budgetId);

        $db->table('expense_categories')->insert([
            'category_name'        => 'Utilities ' . uniqid(),
            'category_description' => 'Utility bills',
            'deleted'              => 0,
        ]);
        $catId = (int) $db->insertID();

        $expenseModel = model(Expense::class);
        $expenseData  = [
            'date'                => date('Y-m-d H:i:s'),
            'amount'              => 225.00,
            'tax_amount'          => 25.00,
            'payment_type'        => 'Bank Transfer',
            'expense_category_id' => $catId,
            'description'         => 'Monthly cloud hosting',
            'employee_id'         => $employeeId,
            'department_id'       => $deptId,
            'approval_status'     => 'approved',
            'deleted'             => 0,
        ];
        $this->assertTrue($expenseModel->save_value($expenseData));
        $expenseId = (int) $expenseData['expense_id'];

        $expJe = $db->table('journal_entries')
            ->where('source_type', 'expense')
            ->where('source_id', $expenseId)
            ->get()
            ->getRowArray();
        $this->assertNotNull($expJe);

        $budgetLine = $db->table('budget_lines')->where('budget_id', $budgetId)->get()->getRowArray();
        $this->assertEqualsWithDelta(250.00, (float) $budgetLine['spent_amount'], 0.01);

        $this->assertTrue($expenseModel->delete_list([$expenseId]));
        $updatedJe = $db->table('journal_entries')->where('journal_entry_id', (int) $expJe['journal_entry_id'])->get()->getRowArray();
        $this->assertNotNull($updatedJe['reversed_by_entry_id']);
    }

    public function testPaymentReceipt_AndCreditNoteRefund_PostBalancedSubledgerJournals(): void
    {
        $employeeId = $this->createEmployee();
        $customerId = $this->createCustomer();
        $db         = Database::connect();

        $receiptModel = model(PaymentReceipt::class);
        $receiptData  = [
            'customer_id'           => $customerId,
            'payment_date'          => date('Y-m-d'),
            'payment_amount'        => 150.00,
            'payment_method'        => 'Bank Transfer',
            'transaction_reference' => 'RCPT-BANK-150',
            'received_by'           => $employeeId,
            'status'                => 'confirmed',
        ];
        $receiptId = $receiptModel->save_value($receiptData);
        $this->assertGreaterThan(0, $receiptId);

        $rcptJe = $db->table('journal_entries')
            ->where('source_type', 'payment_receipt')
            ->where('source_id', $receiptId)
            ->get()
            ->getRowArray();
        $this->assertNotNull($rcptJe);

        $db->table('credit_notes')->insert([
            'credit_note_number' => 'CN-GL-' . uniqid(),
            'customer_id'        => $customerId,
            'credit_date'        => date('Y-m-d'),
            'reason'             => 'Damaged delivery',
            'subtotal'           => 50.00,
            'tax_amount'         => 0.00,
            'total'              => 50.00,
            'applied_amount'     => 0.00,
            'refunded_amount'    => 0.00,
            'status'             => CreditNote::STATUS_APPROVED,
            'created_by'         => $employeeId,
            'created_at'         => date('Y-m-d H:i:s'),
            'deleted'            => 0,
        ]);
        $cnId = (int) $db->insertID();

        $cnModel = model(CreditNote::class);
        $this->assertTrue($cnModel->issue($cnId, $employeeId));
        $cnJe = $db->table('journal_entries')
            ->where('source_type', 'credit_note')
            ->where('source_id', $cnId)
            ->get()
            ->getRowArray();
        $this->assertNotNull($cnJe);

        $this->assertTrue($cnModel->refund($cnId, 50.00, 'Cash', 'CASH-REF-1', $employeeId));
        $refundJe = $db->table('journal_entries')
            ->where('source_type', 'credit_note_refund')
            ->where('source_id', $cnId)
            ->get()
            ->getRowArray();
        $this->assertNotNull($refundJe);
    }

    public function testPostInventoryAdjustment_AndPayrollRun_PostStockAndSalaryJournalsOnce(): void
    {
        $employeeId = $this->createEmployee();
        [, $itemId] = $this->createSupplierAndItem();
        $db         = Database::connect();
        $service    = new AccountingPostingService($db);

        $invJeId = $service->postInventoryAdjustment($itemId, -3.0, $employeeId, 'Cycle count shrinkage');
        $this->assertGreaterThan(0, $invJeId);

        $payJeId = $service->postPayrollRun(9901, 1250.00, $employeeId, '2026-11-01 to 2026-11-30');
        $this->assertGreaterThan(0, $payJeId);
        $this->assertSame($payJeId, $service->postPayrollRun(9901, 1250.00, $employeeId, '2026-11-01 to 2026-11-30'));

        $tb = model(AccountingModel::class)->getTrialBalance(date('Y-m-d'));
        $this->assertTrue($tb['is_balanced']);
    }
}
