<?php

namespace Tests\Models;

use App\Models\PurchaseOrder;
use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\DatabaseTestTrait;
use Config\Database;
use Tests\Support\EmployeeFixtureTrait;
use Tests\Support\ItemFixtureTrait;

/**
 * @internal
 */
final class PurchaseOrderTest extends CIUnitTestCase
{
    use DatabaseTestTrait;
    use EmployeeFixtureTrait;
    use ItemFixtureTrait;

    private const LOCATION_ID = 1;

    protected $migrate     = true;
    protected $migrateOnce = true;
    protected $refresh     = true;
    protected $namespace;

    protected function createSupplier(): int
    {
        $db = Database::connect();

        $db->table('people')->insert([
            'first_name'   => 'Purchase',
            'last_name'    => 'Supplier',
            'phone_number' => '555-0500',
            'email'        => 'po-supplier-' . uniqid() . '@test.com',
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
            'person_id' => $personId,
            'deleted'   => 0,
        ]);

        return $personId;
    }

    protected function cartLine(int $itemId, float $quantity, float $unitCost): array
    {
        return [
            [
                'item_id'            => $itemId,
                'quantity'           => $quantity,
                'receiving_quantity' => 1,
                'total'              => $quantity * $unitCost,
                'discount'           => 0,
                'discount_type'      => 0,
                'item_location'      => self::LOCATION_ID,
            ],
        ];
    }

    protected function approvedOrder(int $employeeId, int $approverId, int $itemId, int $supplierId, float $quantity, float $unitCost): int
    {
        $purchaseOrder   = model(PurchaseOrder::class);
        $purchaseOrderId = $purchaseOrder->createDraft(
            $this->cartLine($itemId, $quantity, $unitCost),
            $supplierId,
            self::LOCATION_ID,
            $employeeId,
            'Test order',
            null,
        );

        $this->assertGreaterThan(0, $purchaseOrderId);
        $this->assertTrue($purchaseOrder->submitForApproval($purchaseOrderId, $employeeId));
        $this->assertTrue($purchaseOrder->approve($purchaseOrderId, $approverId, 'Approved for testing'));

        return $purchaseOrderId;
    }

    public function testCreateDraftCalculatesTotalsAndItems(): void
    {
        $employeeId = $this->createEmployee();
        $supplierId = $this->createSupplier();
        $itemId     = $this->createTestItem();

        $purchaseOrder   = model(PurchaseOrder::class);
        $purchaseOrderId = $purchaseOrder->createDraft(
            $this->cartLine($itemId, 2, 10),
            $supplierId,
            self::LOCATION_ID,
            $employeeId,
            'Draft order',
            '2026-12-01',
            [
                'shipping_cost'      => 5,
                'tax'                => 2,
                'discount'           => 10,
                'discount_type'      => PERCENT,
                'supplier_reference' => 'SUP-REF',
                'payment_terms'      => 'Net 30',
            ],
        );

        $this->assertGreaterThan(0, $purchaseOrderId);

        $order = $purchaseOrder->getOrder($purchaseOrderId);
        $this->assertSame('draft', $order->status);
        $this->assertEqualsWithDelta(25.0, (float) $order->total, 0.001);
        $this->assertSame('Net 30', $order->payment_terms);
        $this->assertSame('SUP-REF', $order->supplier_reference);

        $items = $purchaseOrder->getItems($purchaseOrderId);
        $this->assertCount(1, $items);
        $this->assertEqualsWithDelta(2.0, (float) $items[0]['ordered_quantity'], 0.001);
        $this->assertEqualsWithDelta(10.0, (float) $items[0]['unit_cost'], 0.001);
    }

    public function testApproveRejectsCreatorAndAcceptsDifferentApprover(): void
    {
        $employeeId = $this->createEmployee();
        $approverId = $this->createEmployee();
        $supplierId = $this->createSupplier();
        $itemId     = $this->createTestItem();

        $purchaseOrder   = model(PurchaseOrder::class);
        $purchaseOrderId = $purchaseOrder->createDraft(
            $this->cartLine($itemId, 1, 50),
            $supplierId,
            self::LOCATION_ID,
            $employeeId,
            null,
            null,
        );

        $this->assertTrue($purchaseOrder->submitForApproval($purchaseOrderId, $employeeId));
        $this->assertFalse($purchaseOrder->approve($purchaseOrderId, $employeeId, 'Self approval attempt'));
        $this->assertSame('pending_approval', $purchaseOrder->getOrder($purchaseOrderId)->status);

        $this->assertTrue($purchaseOrder->approve($purchaseOrderId, $approverId, 'Approved by manager'));
        $order = $purchaseOrder->getOrder($purchaseOrderId);
        $this->assertSame('approved', $order->status);
        $this->assertSame($approverId, (int) $order->approved_by);
    }

    public function testRecordReceiptUpdatesPartialThenFullStatus(): void
    {
        $employeeId      = $this->createEmployee();
        $approverId      = $this->createEmployee();
        $supplierId      = $this->createSupplier();
        $itemId          = $this->createTestItem();
        $purchaseOrder   = model(PurchaseOrder::class);
        $purchaseOrderId = $this->approvedOrder($employeeId, $approverId, $itemId, $supplierId, 4, 25);

        $firstCart = [
            [
                'item_id'            => $itemId,
                'quantity'           => 2,
                'receiving_quantity' => 1,
                'item_location'      => self::LOCATION_ID,
            ],
        ];

        $this->assertTrue($purchaseOrder->validateReceipt($purchaseOrderId, $supplierId, self::LOCATION_ID, $firstCart, 'token-one'));
        $this->assertTrue($purchaseOrder->recordReceipt($purchaseOrderId, $firstCart));
        $this->assertSame('partially_received', $purchaseOrder->getOrder($purchaseOrderId)->status);

        $secondCart = [
            [
                'item_id'            => $itemId,
                'quantity'           => 2,
                'receiving_quantity' => 1,
                'item_location'      => self::LOCATION_ID,
            ],
        ];

        $this->assertTrue($purchaseOrder->recordReceipt($purchaseOrderId, $secondCart));
        $order = $purchaseOrder->getOrder($purchaseOrderId);
        $this->assertSame('fully_received', $order->status);
        $this->assertEqualsWithDelta(4.0, (float) $purchaseOrder->getItems($purchaseOrderId)[0]['received_quantity'], 0.001);
    }

    public function testInvoiceAndPaymentsMatchReceivedValueAndTrackPayments(): void
    {
        $employeeId      = $this->createEmployee();
        $approverId      = $this->createEmployee();
        $supplierId      = $this->createSupplier();
        $itemId          = $this->createTestItem();
        $purchaseOrder   = model(PurchaseOrder::class);
        $purchaseOrderId = $this->approvedOrder($employeeId, $approverId, $itemId, $supplierId, 4, 25);

        $cart = [
            [
                'item_id'            => $itemId,
                'quantity'           => 4,
                'receiving_quantity' => 1,
                'item_location'      => self::LOCATION_ID,
            ],
        ];
        $this->assertTrue($purchaseOrder->recordReceipt($purchaseOrderId, $cart));

        $invoiceId = $purchaseOrder->addInvoice(
            $purchaseOrderId,
            $supplierId,
            'INV-' . uniqid(),
            date('Y-m-d'),
            100.0,
            $employeeId,
        );

        $this->assertGreaterThan(0, $invoiceId);
        $invoice = $purchaseOrder->getInvoice($invoiceId);
        $this->assertSame('matched', $invoice->match_status);
        $this->assertSame('unpaid', $invoice->payment_status);

        $this->assertTrue($purchaseOrder->addPayment($invoiceId, 40.0, date('Y-m-d'), 'Cash', null, $employeeId));
        $this->assertSame('partial', $purchaseOrder->getInvoice($invoiceId)->payment_status);

        $this->assertTrue($purchaseOrder->addPayment($invoiceId, 60.0, date('Y-m-d'), 'Cash', null, $employeeId));
        $invoice = $purchaseOrder->getInvoice($invoiceId);
        $this->assertSame('paid', $invoice->payment_status);
        $this->assertEqualsWithDelta(100.0, (float) $invoice->paid_amount, 0.001);

        $this->assertFalse($purchaseOrder->addPayment($invoiceId, 1.0, date('Y-m-d'), 'Cash', null, $employeeId));
    }

    public function testQuotationsSelectingOneRejectsOthersAndUpdatesSupplier(): void
    {
        $employeeId      = $this->createEmployee();
        $supplierId      = $this->createSupplier();
        $otherSupplierId = $this->createSupplier();
        $itemId          = $this->createTestItem();
        $purchaseOrder   = model(PurchaseOrder::class);
        $purchaseOrderId = $purchaseOrder->createDraft(
            $this->cartLine($itemId, 1, 50),
            $supplierId,
            self::LOCATION_ID,
            $employeeId,
            null,
            null,
        );

        $firstQuotationId  = $purchaseOrder->requestQuotation($purchaseOrderId, $supplierId, $employeeId);
        $secondQuotationId = $purchaseOrder->requestQuotation($purchaseOrderId, $otherSupplierId, $employeeId);
        $this->assertGreaterThan(0, $firstQuotationId);
        $this->assertGreaterThan(0, $secondQuotationId);

        $this->assertTrue($purchaseOrder->saveQuotation($firstQuotationId, 60.0, null, null, 3, null, $employeeId));
        $this->assertTrue($purchaseOrder->saveQuotation($secondQuotationId, 55.0, null, null, 5, null, $employeeId));
        $this->assertTrue($purchaseOrder->selectQuotation($secondQuotationId, $employeeId));

        $this->assertSame('selected', $purchaseOrder->getQuotation($secondQuotationId)->status);
        $this->assertSame('rejected', $purchaseOrder->getQuotation($firstQuotationId)->status);
        $this->assertSame($otherSupplierId, (int) $purchaseOrder->getOrder($purchaseOrderId)->supplier_id);
    }
}
