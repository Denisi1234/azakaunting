<?php

namespace Tests\Models;

use App\Models\CreditNote;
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
final class CreditNoteTest extends CIUnitTestCase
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

        $this->injectSettings();
    }

    private function injectSettings(array $overrides = []): void
    {
        $this->injectOsposSettings(array_merge([
            'currency_decimals'              => 2,
            'quantity_decimals'              => 2,
            'tax_included'                   => false,
            'number_locale'                  => 'en_US',
            'credit_note_approval_threshold' => 0,
            'credit_note_notification_email' => '',
        ], $overrides));
    }

    protected function createCustomer(): int
    {
        $db = Database::connect();

        $db->table('people')->insert([
            'first_name'   => 'Credit',
            'last_name'    => 'Customer',
            'phone_number' => '555-0600',
            'email'        => 'credit-customer-' . uniqid() . '@test.com',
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

    protected function createInvoice(int $customerId, int $employeeId, int $itemId, float $quantity, float $unitPrice, float $taxAmount = 0): int
    {
        $db = Database::connect();

        $db->table('sales')->insert([
            'sale_time'      => date('Y-m-d H:i:s'),
            'customer_id'    => $customerId,
            'employee_id'    => $employeeId,
            'comment'        => '',
            'invoice_number' => 'INV-' . uniqid(),
            'sale_status'    => COMPLETED,
            'sale_type'      => SALE_TYPE_INVOICE,
        ]);
        $saleId = (int) $db->insertID();

        $db->table('sales_items')->insert([
            'sale_id'            => $saleId,
            'item_id'            => $itemId,
            'description'        => 'Invoice item',
            'serialnumber'       => '',
            'line'               => 1,
            'quantity_purchased' => $quantity,
            'item_cost_price'    => 5,
            'item_unit_price'    => $unitPrice,
            'discount'           => 0,
            'discount_type'      => PERCENT,
            'item_location'      => self::LOCATION_ID,
        ]);

        if ($taxAmount > 0) {
            $db->table('sales_items_taxes')->insert([
                'sale_id'          => $saleId,
                'item_id'          => $itemId,
                'line'             => 1,
                'name'             => 'Tax',
                'percent'          => 8,
                'tax_type'         => 0,
                'rounding_code'    => 0,
                'cascade_sequence' => 0,
                'item_tax_amount'  => $taxAmount,
            ]);
        }

        return $saleId;
    }

    protected function draftPayload(int $saleId, float $quantity, bool $restock = false, float $unitPrice = 25): array
    {
        return [
            'sale_id'             => $saleId,
            'credit_date'         => date('Y-m-d'),
            'reason'              => 'Customer return',
            'notes'               => 'Test credit note',
            'restock'             => $restock ? 1 : 0,
            'restock_location_id' => $restock ? self::LOCATION_ID : null,
            'items'               => [
                1 => [
                    'sale_line'  => 1,
                    'quantity'   => $quantity,
                    'unit_price' => $unitPrice,
                    'discount'   => 0,
                ],
            ],
        ];
    }

    public function testSaveDraftCalculatesProportionalTaxAndNumber(): void
    {
        $employeeId = $this->createEmployee();
        $customerId = $this->createCustomer();
        $itemId     = $this->createTestItem();
        $saleId     = $this->createInvoice($customerId, $employeeId, $itemId, 4, 25, 8);

        $creditNote   = model(CreditNote::class);
        $creditNoteId = $creditNote->saveDraft($this->draftPayload($saleId, 2), $employeeId);

        $this->assertGreaterThan(0, $creditNoteId);

        $note = $creditNote->getInfo($creditNoteId);
        $this->assertSame(CreditNote::STATUS_DRAFT, $note->status);
        $this->assertSame('CN-' . date('Y') . '-' . str_pad((string) $creditNoteId, 6, '0', STR_PAD_LEFT), $note->credit_note_number);
        $this->assertEqualsWithDelta(50.0, (float) $note->subtotal, 0.001);
        $this->assertEqualsWithDelta(4.0, (float) $note->tax_total, 0.001);
        $this->assertEqualsWithDelta(54.0, (float) $note->total, 0.001);

        $items = $creditNote->getItems($creditNoteId);
        $this->assertCount(1, $items);
        $this->assertEqualsWithDelta(2.0, (float) $items[0]['quantity'], 0.001);
        $this->assertEqualsWithDelta(4.0, (float) $items[0]['tax_amount'], 0.001);
    }

    public function testSaveDraftRejectsQuantityAboveUncreditedInvoiceQuantity(): void
    {
        $employeeId = $this->createEmployee();
        $customerId = $this->createCustomer();
        $itemId     = $this->createTestItem();
        $saleId     = $this->createInvoice($customerId, $employeeId, $itemId, 4, 25);
        $creditNote = model(CreditNote::class);

        $firstId = $creditNote->saveDraft($this->draftPayload($saleId, 3), $employeeId);
        $this->assertGreaterThan(0, $firstId);

        $secondId = $creditNote->saveDraft($this->draftPayload($saleId, 2), $employeeId);
        $this->assertSame(-1, $secondId);
        $this->assertContains('quantity_exceeded', $creditNote->getErrors());

        $saleLines = $creditNote->getSaleLines($saleId);
        $this->assertEqualsWithDelta(1.0, (float) $saleLines[0]['available_quantity'], 0.001);
    }

    public function testApproveRejectsSelfApprovalAndIssueRestocksOnce(): void
    {
        $employeeId = $this->createEmployee();
        $approverId = $this->createEmployee();
        $customerId = $this->createCustomer();
        $itemId     = $this->createTestItem();
        $saleId     = $this->createInvoice($customerId, $employeeId, $itemId, 4, 25);
        $creditNote = model(CreditNote::class);
        $noteId     = $creditNote->saveDraft($this->draftPayload($saleId, 2, true), $employeeId);

        $this->assertTrue($creditNote->submitForApproval($noteId, $employeeId));
        $this->assertFalse($creditNote->approve($noteId, $employeeId, 'Self approval'));
        $this->assertSame(CreditNote::STATUS_PENDING_APPROVAL, $creditNote->getInfo($noteId)->status);

        $this->assertTrue($creditNote->approve($noteId, $approverId, 'Approved'));
        $this->assertTrue($creditNote->issue($noteId, $employeeId));
        $this->assertSame(CreditNote::STATUS_ISSUED, $creditNote->getInfo($noteId)->status);
        $this->assertEqualsWithDelta(2.0, $this->getItemQuantity($itemId, self::LOCATION_ID), 0.001);

        $this->assertFalse($creditNote->issue($noteId, $employeeId));
        $this->assertEqualsWithDelta(2.0, $this->getItemQuantity($itemId, self::LOCATION_ID), 0.001);
    }

    public function testApplyToInvoiceReducesOutstandingAndRejectsOverAllocation(): void
    {
        $employeeId = $this->createEmployee();
        $approverId = $this->createEmployee();
        $customerId = $this->createCustomer();
        $itemId     = $this->createTestItem();
        $saleId     = $this->createInvoice($customerId, $employeeId, $itemId, 4, 25);
        $creditNote = model(CreditNote::class);
        $noteId     = $creditNote->saveDraft($this->draftPayload($saleId, 2), $employeeId);

        $this->assertTrue($creditNote->submitForApproval($noteId, $employeeId));
        $this->assertTrue($creditNote->approve($noteId, $approverId));
        $this->assertTrue($creditNote->issue($noteId, $employeeId));

        $this->assertTrue($creditNote->applyToInvoice($noteId, $saleId, 30, $employeeId));
        $this->assertEqualsWithDelta(70.0, $creditNote->getOutstandingAmount($saleId, $customerId), 0.001);
        $this->assertEqualsWithDelta(20.0, $creditNote->getRemainingAmount($noteId), 0.001);

        $this->assertFalse($creditNote->applyToInvoice($noteId, $saleId, 30, $employeeId));
        $this->assertTrue($creditNote->applyToInvoice($noteId, $saleId, 20, $employeeId));
        $this->assertEqualsWithDelta(50.0, $creditNote->getOutstandingAmount($saleId, $customerId), 0.001);
        $this->assertSame(CreditNote::STATUS_APPLIED, $creditNote->getInfo($noteId)->status);
        $this->assertCount(2, $creditNote->getAllocations($noteId));
    }

    public function testRefundConsumesRemainingCreditAndMarksRefunded(): void
    {
        $employeeId = $this->createEmployee();
        $approverId = $this->createEmployee();
        $customerId = $this->createCustomer();
        $itemId     = $this->createTestItem();
        $saleId     = $this->createInvoice($customerId, $employeeId, $itemId, 4, 25);
        $creditNote = model(CreditNote::class);
        $noteId     = $creditNote->saveDraft($this->draftPayload($saleId, 2), $employeeId);

        $this->assertTrue($creditNote->submitForApproval($noteId, $employeeId));
        $this->assertTrue($creditNote->approve($noteId, $approverId));
        $this->assertTrue($creditNote->issue($noteId, $employeeId));

        $this->assertTrue($creditNote->refund($noteId, 20, 'cash', 'REF-1', $employeeId));
        $this->assertEqualsWithDelta(30.0, $creditNote->getRemainingAmount($noteId), 0.001);
        $this->assertSame(CreditNote::STATUS_ISSUED, $creditNote->getInfo($noteId)->status);

        $this->assertTrue($creditNote->refund($noteId, 30, 'cash', 'REF-2', $employeeId));
        $this->assertSame(CreditNote::STATUS_REFUNDED, $creditNote->getInfo($noteId)->status);
        $this->assertEqualsWithDelta(0.0, $creditNote->getRemainingAmount($noteId), 0.001);
        $this->assertFalse($creditNote->refund($noteId, 1, 'cash', 'REF-3', $employeeId));
        $this->assertCount(2, $creditNote->getRefunds($noteId));
    }

    public function testApplyToInvoiceRejectsAnotherCustomersInvoice(): void
    {
        $employeeId  = $this->createEmployee();
        $approverId  = $this->createEmployee();
        $customerId  = $this->createCustomer();
        $otherId     = $this->createCustomer();
        $itemId      = $this->createTestItem();
        $saleId      = $this->createInvoice($customerId, $employeeId, $itemId, 4, 25);
        $otherSaleId = $this->createInvoice($otherId, $employeeId, $itemId, 2, 25);
        $creditNote  = model(CreditNote::class);
        $noteId      = $creditNote->saveDraft($this->draftPayload($saleId, 2), $employeeId);

        $this->assertTrue($creditNote->submitForApproval($noteId, $employeeId));
        $this->assertTrue($creditNote->approve($noteId, $approverId));
        $this->assertTrue($creditNote->issue($noteId, $employeeId));

        $this->assertFalse($creditNote->applyToInvoice($noteId, $otherSaleId, 10, $employeeId));
        $this->assertEqualsWithDelta(50.0, $creditNote->getRemainingAmount($noteId), 0.001);
    }

    public function testSubmitForApprovalAutoApprovesAtConfiguredThreshold(): void
    {
        $this->injectSettings(['credit_note_approval_threshold' => 50]);

        $employeeId = $this->createEmployee();
        $customerId = $this->createCustomer();
        $itemId     = $this->createTestItem();
        $saleId     = $this->createInvoice($customerId, $employeeId, $itemId, 4, 25);
        $creditNote = model(CreditNote::class);
        $noteId     = $creditNote->saveDraft($this->draftPayload($saleId, 2), $employeeId);

        $this->assertTrue($creditNote->submitForApproval($noteId, $employeeId));
        $this->assertSame(CreditNote::STATUS_APPROVED, $creditNote->getInfo($noteId)->status);
        $this->assertSame($employeeId, (int) $creditNote->getInfo($noteId)->approved_by);
        $this->assertSame(lang('CreditNotes.auto_approved'), $creditNote->getInfo($noteId)->approval_comment);
    }

    public function testCancelRejectsCancellationAfterIssue(): void
    {
        $employeeId = $this->createEmployee();
        $approverId = $this->createEmployee();
        $customerId = $this->createCustomer();
        $itemId     = $this->createTestItem();
        $saleId     = $this->createInvoice($customerId, $employeeId, $itemId, 4, 25);
        $creditNote = model(CreditNote::class);
        $draftId    = $creditNote->saveDraft($this->draftPayload($saleId, 4), $employeeId);

        $this->assertTrue($creditNote->cancel($draftId, $employeeId, 'Duplicate request'));
        $this->assertSame(CreditNote::STATUS_CANCELLED, $creditNote->getInfo($draftId)->status);
        $this->assertSame('Duplicate request', $creditNote->getInfo($draftId)->cancel_reason);
        $replacementId = $creditNote->saveDraft($this->draftPayload($saleId, 4), $employeeId);
        $this->assertGreaterThan(0, $replacementId);
        $this->assertTrue($creditNote->cancel($replacementId, $employeeId));

        $pendingId = $creditNote->saveDraft($this->draftPayload($saleId, 1), $employeeId);
        $this->assertTrue($creditNote->submitForApproval($pendingId, $employeeId));
        $this->assertTrue($creditNote->cancel($pendingId, $employeeId, 'No longer needed'));
        $this->assertSame(CreditNote::STATUS_CANCELLED, $creditNote->getInfo($pendingId)->status);

        $approvedId = $creditNote->saveDraft($this->draftPayload($saleId, 1), $employeeId);
        $this->assertTrue($creditNote->submitForApproval($approvedId, $employeeId));
        $this->assertTrue($creditNote->approve($approvedId, $approverId));
        $this->assertTrue($creditNote->cancel($approvedId, $employeeId, 'Customer changed mind'));
        $this->assertSame(CreditNote::STATUS_CANCELLED, $creditNote->getInfo($approvedId)->status);

        $issuedId = $creditNote->saveDraft($this->draftPayload($saleId, 4), $employeeId);
        $this->assertTrue($creditNote->submitForApproval($issuedId, $employeeId));
        $this->assertTrue($creditNote->approve($issuedId, $approverId));
        $this->assertTrue($creditNote->issue($issuedId, $employeeId));

        $this->assertFalse($creditNote->cancel($issuedId, $employeeId, 'Too late'));
        $this->assertSame(CreditNote::STATUS_ISSUED, $creditNote->getInfo($issuedId)->status);
    }

    public function testRefundSettlesNoteWhenMixedWithApplication(): void
    {
        $employeeId = $this->createEmployee();
        $approverId = $this->createEmployee();
        $customerId = $this->createCustomer();
        $itemId     = $this->createTestItem();
        $saleId     = $this->createInvoice($customerId, $employeeId, $itemId, 4, 25);
        $creditNote = model(CreditNote::class);
        $noteId     = $creditNote->saveDraft($this->draftPayload($saleId, 2), $employeeId);

        $this->assertTrue($creditNote->submitForApproval($noteId, $employeeId));
        $this->assertTrue($creditNote->approve($noteId, $approverId));
        $this->assertTrue($creditNote->issue($noteId, $employeeId));
        $this->assertTrue($creditNote->applyToInvoice($noteId, $saleId, 20, $employeeId));
        $this->assertTrue($creditNote->refund($noteId, 30, 'cash', 'REF-MIX', $employeeId));

        $note = $creditNote->getInfo($noteId);
        $this->assertSame(CreditNote::STATUS_SETTLED, $note->status);
        $this->assertNotNull($note->settled_at);
        $this->assertEqualsWithDelta(0.0, (float) $note->remaining_amount, 0.001);
    }

    public function testGetDashboardMetricsCountsWorkflowStatuses(): void
    {
        Database::connect()->table('credit_notes')->emptyTable();

        $employeeId = $this->createEmployee();
        $approverId = $this->createEmployee();
        $customerId = $this->createCustomer();
        $itemId     = $this->createTestItem();
        $saleId     = $this->createInvoice($customerId, $employeeId, $itemId, 4, 25);
        $creditNote = model(CreditNote::class);

        $pendingId = $creditNote->saveDraft($this->draftPayload($saleId, 1), $employeeId);
        $this->assertTrue($creditNote->submitForApproval($pendingId, $employeeId));

        $approvedId = $creditNote->saveDraft($this->draftPayload($saleId, 1), $employeeId);
        $this->assertTrue($creditNote->submitForApproval($approvedId, $employeeId));
        $this->assertTrue($creditNote->approve($approvedId, $approverId));

        $issuedId = $creditNote->saveDraft($this->draftPayload($saleId, 1), $employeeId);
        $this->assertTrue($creditNote->submitForApproval($issuedId, $employeeId));
        $this->assertTrue($creditNote->approve($issuedId, $approverId));
        $this->assertTrue($creditNote->issue($issuedId, $employeeId));

        $metrics = $creditNote->getDashboardMetrics();
        $this->assertSame(1, $metrics['pending_count']);
        $this->assertSame(1, $metrics['ready_to_issue_count']);
        $this->assertSame(0, $metrics['consumed_count']);
        $this->assertEqualsWithDelta(25.0, $metrics['outstanding_credit'], 0.001);
    }
}
