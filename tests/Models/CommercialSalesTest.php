<?php

namespace Tests\Models;

use App\Libraries\TenantProvisioningService;
use App\Models\CommercialSales;
use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\DatabaseTestTrait;
use Config\Database;
use Tests\Support\DatabaseBootstrapTrait;

class CommercialSalesTest extends CIUnitTestCase
{
    use DatabaseTestTrait;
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

    private function provisionOrg(string $slug): array
    {
        return (new TenantProvisioningService())->registerOrganization([
            'name'           => 'Commercial Org ' . $slug,
            'tenant_code'    => 'comm-' . $slug . '-' . bin2hex(random_bytes(3)),
            'admin_username' => 'comm_admin_' . $slug . '_' . bin2hex(random_bytes(2)),
            'admin_password' => 'pass123',
        ]);
    }

    public function testConvertLead_CreatesCustomerAndWeightedOpportunity(): void
    {
        $tenant = $this->provisionOrg('lead');
        $orgId = $tenant['organization_id'];
        $salesRepId = $tenant['admin_person_id'];

        $commercial = new CommercialSales(Database::connect());
        $leadId = $commercial->createLead([
            'organization_id' => $orgId,
            'company_name'    => 'Horizon Retail Group',
            'contact_name'    => 'Nadia Karim',
            'email'           => 'nadia@horizon.example',
            'phone'           => '+1-555-0101',
            'source'          => 'referral',
            'estimated_value' => 15000.00,
            'owner_id'        => $salesRepId,
            'created_by'      => $salesRepId,
        ]);

        $this->assertIsInt($leadId);
        $converted = $commercial->convertLead($orgId, $leadId, $salesRepId, [
            'stage' => 'negotiation',
        ]);

        $this->assertTrue($converted['success']);
        $this->assertGreaterThan(0, $converted['customer_id']);
        $this->assertGreaterThan(0, $converted['opportunity_id']);

        $opps = $commercial->getOpportunities($orgId);
        $this->assertCount(1, $opps);
        $this->assertSame(80, (int) $opps[0]['probability']);
        $this->assertEquals(12000.00, (float) $opps[0]['weighted_value']);

        $duplicate = $commercial->convertLead($orgId, $leadId, $salesRepId);
        $this->assertFalse($duplicate['success']);
    }

    public function testConvertDocument_FlowsQuotationToOrderToProformaToTaxInvoiceAndDelivery(): void
    {
        $tenant = $this->provisionOrg('flow');
        $orgId = $tenant['organization_id'];
        $repId = $tenant['admin_person_id'];
        $commercial = new CommercialSales(Database::connect());

        $leadId = $commercial->createLead([
            'organization_id' => $orgId,
            'company_name'    => 'Apex Distributors',
            'contact_name'    => 'Omar Hassan',
            'estimated_value' => 2300.00,
            'created_by'      => $repId,
        ]);
        $conv = $commercial->convertLead($orgId, $leadId, $repId);
        $customerId = (int) $conv['customer_id'];
        $oppId = (int) $conv['opportunity_id'];

        $quoteId = $commercial->createDocument([
            'organization_id' => $orgId,
            'doc_type'        => 'quotation',
            'customer_id'     => $customerId,
            'opportunity_id'  => $oppId,
            'issue_date'      => '2026-11-10',
            'created_by'      => $repId,
        ], [
            ['description' => 'Barcode Scanner Pro', 'quantity' => 4, 'unit_price' => 500.00, 'discount_percent' => 0, 'tax_rate' => 15.0],
        ]);
        $this->assertIsInt($quoteId);

        $quote = $commercial->getDocumentDetails($orgId, $quoteId);
        $this->assertStringStartsWith('QTN-' . date('Y') . '-', $quote['doc_number']);
        $this->assertEquals(2000.00, (float) $quote['subtotal']);
        $this->assertEquals(300.00, (float) $quote['tax_total']);
        $this->assertEquals(2300.00, (float) $quote['total_amount']);

        $soRes = $commercial->convertDocument($orgId, $quoteId, 'sales_order', $repId);
        $this->assertTrue($soRes['success']);
        $this->assertStringStartsWith('SO-' . date('Y') . '-', $soRes['doc_number']);
        $soId = (int) $soRes['commercial_doc_id'];

        $pfRes = $commercial->convertDocument($orgId, $soId, 'proforma_invoice', $repId);
        $this->assertTrue($pfRes['success']);
        $this->assertStringStartsWith('PF-' . date('Y') . '-', $pfRes['doc_number']);
        $pfId = (int) $pfRes['commercial_doc_id'];

        $invRes = $commercial->convertDocument($orgId, $pfId, 'tax_invoice', $repId, [
            'issue_date'          => '2026-11-12',
            'due_date'            => '2026-12-12',
            'tax_registration_no' => 'VAT-992001',
        ]);
        $this->assertTrue($invRes['success']);
        $this->assertStringStartsWith('INV-' . date('Y') . '-', $invRes['doc_number']);
        $invId = (int) $invRes['commercial_doc_id'];

        $dnRes = $commercial->convertDocument($orgId, $soId, 'delivery_note', $repId, [
            'delivery_address'  => 'Warehouse Gate 4',
            'transport_details' => 'Fleet Van #3',
        ]);
        $this->assertTrue($dnRes['success']);
        $this->assertStringStartsWith('DN-' . date('Y') . '-', $dnRes['doc_number']);
        $dnId = (int) $dnRes['commercial_doc_id'];

        $this->assertTrue($commercial->confirmDelivery($orgId, $dnId, $repId, 'Warehouse Manager'));
        $dnAfter = $commercial->getDocumentDetails($orgId, $dnId);
        $this->assertSame('delivered', $dnAfter['status']);
        $this->assertSame('Warehouse Manager', $dnAfter['received_by_name']);

        $soAfter = $commercial->getDocumentDetails($orgId, $soId);
        $this->assertSame('delivered', $soAfter['status']);
        $this->assertEquals(4.0, (float) $soAfter['items'][0]['delivered_quantity']);

        $invDetails = $commercial->getDocumentDetails($orgId, $invId);
        $this->assertEquals(2300.00, (float) $invDetails['balance_due']);
    }

    public function testRecordReceiptAndSalesReturn_UpdatesInvoiceBalanceAndAppliesCreditNote(): void
    {
        $tenant = $this->provisionOrg('settle');
        $orgId = $tenant['organization_id'];
        $repId = $tenant['admin_person_id'];
        $commercial = new CommercialSales(Database::connect());

        $leadId = $commercial->createLead([
            'organization_id' => $orgId,
            'company_name'    => 'BlueWave Trading',
            'contact_name'    => 'Sara Lee',
            'created_by'      => $repId,
        ]);
        $customerId = (int) $commercial->convertLead($orgId, $leadId, $repId)['customer_id'];

        $invId = $commercial->createDocument([
            'organization_id' => $orgId,
            'doc_type'        => 'tax_invoice',
            'customer_id'     => $customerId,
            'issue_date'      => '2026-11-01',
            'due_date'        => '2026-11-30',
            'created_by'      => $repId,
        ], [
            ['description' => 'POS Thermal Printer', 'quantity' => 5, 'unit_price' => 200.00, 'tax_rate' => 10.0],
        ]);
        $this->assertIsInt($invId);

        $rcp = $commercial->recordReceipt([
            'organization_id' => $orgId,
            'customer_id'     => $customerId,
            'invoice_doc_id'  => $invId,
            'payment_date'    => '2026-11-05',
            'amount'          => 880.00,
            'payment_method'  => 'bank_transfer',
            'reference_no'    => 'WIRE-7781',
            'received_by'     => $repId,
        ]);
        $this->assertTrue($rcp['success']);
        $this->assertSame('partially_paid', $rcp['invoice_status']);
        $this->assertEquals(220.00, (float) $rcp['balance_due']);

        $ret = $commercial->createSalesReturn($orgId, $invId, $repId, [
            ['description' => 'POS Thermal Printer (Defective Unit)', 'quantity' => 1, 'unit_price' => 200.00, 'tax_rate' => 10.0],
        ], '1 unit damaged on arrival', true, true);

        $this->assertTrue($ret['success']);
        $this->assertNotNull($ret['credit_note_id']);
        $this->assertTrue($ret['credit_applied']);

        $settledInv = $commercial->getDocumentDetails($orgId, $invId);
        $this->assertSame('paid', $settledInv['status']);
        $this->assertEquals(880.00, (float) $settledInv['amount_paid']);
        $this->assertEquals(220.00, (float) $settledInv['credit_applied']);
        $this->assertEquals(0.00, (float) $settledInv['balance_due']);
    }

    public function testGetCustomerStatement_ComputesOpeningRunningBalanceClosingAndAgingBuckets(): void
    {
        $tenant = $this->provisionOrg('stmt');
        $orgId = $tenant['organization_id'];
        $repId = $tenant['admin_person_id'];
        $commercial = new CommercialSales(Database::connect());

        $leadId = $commercial->createLead([
            'organization_id' => $orgId,
            'company_name'    => 'Meridian Logistics',
            'contact_name'    => 'Tariq Mansour',
            'created_by'      => $repId,
        ]);
        $customerId = (int) $commercial->convertLead($orgId, $leadId, $repId)['customer_id'];

        $priorInvId = $commercial->createDocument([
            'organization_id' => $orgId,
            'doc_type'        => 'tax_invoice',
            'customer_id'     => $customerId,
            'issue_date'      => '2026-09-15',
            'due_date'        => '2026-10-15',
            'created_by'      => $repId,
        ], [
            ['description' => 'Prior Period Consulting', 'quantity' => 1, 'unit_price' => 1000.00, 'tax_rate' => 0.0],
        ]);
        $this->assertIsInt($priorInvId);

        $currentInvId = $commercial->createDocument([
            'organization_id' => $orgId,
            'doc_type'        => 'tax_invoice',
            'customer_id'     => $customerId,
            'issue_date'      => '2026-11-10',
            'due_date'        => '2026-12-10',
            'created_by'      => $repId,
        ], [
            ['description' => 'November Supply Batch', 'quantity' => 1, 'unit_price' => 600.00, 'tax_rate' => 0.0],
        ]);
        $this->assertIsInt($currentInvId);

        $commercial->recordReceipt([
            'organization_id' => $orgId,
            'customer_id'     => $customerId,
            'invoice_doc_id'  => $priorInvId,
            'payment_date'    => '2026-11-15',
            'amount'          => 400.00,
            'payment_method'  => 'bank_transfer',
            'received_by'     => $repId,
        ]);

        $cnId = $commercial->createDocument([
            'organization_id' => $orgId,
            'doc_type'        => 'credit_note',
            'customer_id'     => $customerId,
            'issue_date'      => '2026-11-20',
            'return_reason'   => 'Volume rebate',
            'created_by'      => $repId,
        ], [
            ['description' => 'Volume Rebate Adjustment', 'quantity' => 1, 'unit_price' => 100.00, 'tax_rate' => 0.0],
        ]);
        $commercial->applyCreditNote($orgId, (int) $cnId, $currentInvId, $repId);

        $statement = $commercial->getCustomerStatement($orgId, $customerId, '2026-11-01', '2026-11-26');
        $this->assertEquals(1000.00, $statement['opening_balance']);
        $this->assertEquals(600.00, $statement['total_invoiced']);
        $this->assertEquals(400.00, $statement['total_receipts']);
        $this->assertEquals(100.00, $statement['total_credits']);
        $this->assertEquals(1100.00, $statement['closing_balance']);
        $this->assertCount(3, $statement['entries']);
        $this->assertEquals(500.00, $statement['aging']['current']);
        $this->assertEquals(600.00, $statement['aging']['days_31_60']);
    }
}
