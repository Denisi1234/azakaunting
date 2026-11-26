<?php

namespace Tests\Models;

use App\Libraries\EnterpriseDocumentBuilder;
use App\Libraries\TenantProvisioningService;
use App\Models\CommercialSales;
use App\Models\ServiceBusiness;
use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\DatabaseTestTrait;
use Config\Database;
use Tests\Support\DatabaseBootstrapTrait;

class ServiceBusinessTest extends CIUnitTestCase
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
            'name'           => 'ServiceBiz Org ' . $slug,
            'tenant_code'    => 'svcbiz-' . $slug . '-' . bin2hex(random_bytes(3)),
            'admin_username' => 'svcbiz_admin_' . $slug . '_' . bin2hex(random_bytes(2)),
            'admin_password' => 'pass123',
        ]);
    }

    public function testServiceLifecycle_FlowsRequestToQuotationOrderDeliveryCertificateBillingPaymentAndLedger(): void
    {
        $tenant = $this->provisionOrg('lifecycle');
        $orgId  = $tenant['organization_id'];
        $repId  = $tenant['admin_person_id'];
        $db     = Database::connect();
        $sales  = new CommercialSales($db);
        $svc    = new ServiceBusiness($db);

        $leadId = $sales->createLead([
            'organization_id' => $orgId,
            'company_name'    => 'Skyline Hospitality Group',
            'contact_name'    => 'Amina Yusuf',
            'email'           => 'amina@skyline.example',
            'estimated_value' => 2300.00,
            'created_by'      => $repId,
        ]);
        $this->assertIsInt($leadId);

        $reqId = $svc->createServiceRequest([
            'organization_id'        => $orgId,
            'lead_id'                => $leadId,
            'title'                  => 'Hotel POS & Network Commissioning',
            'service_category'       => 'Deployment',
            'scope_description'      => 'Install 4 reception terminals, cabling, and training.',
            'site_location'          => 'Skyline Tower, Wing A',
            'priority'               => 'high',
            'requested_date'         => '2026-11-10',
            'target_completion_date' => '2026-11-25',
            'estimated_budget'       => 2300.00,
            'assigned_to'            => $repId,
            'created_by'             => $repId,
        ]);
        $this->assertIsInt($reqId);

        $reqDetails = $svc->getServiceRequestDetails($orgId, $reqId);
        $this->assertStringStartsWith('SRQ-' . date('Y') . '-', $reqDetails['request_number']);
        $this->assertGreaterThan(0, (int) $reqDetails['customer_id']);

        $quoteRes = $svc->createServiceQuotation($orgId, $reqId, $repId, [
            ['description' => 'On-site POS Commissioning & Network Setup', 'quantity' => 10, 'unit_price' => 200.00, 'discount_percent' => 0, 'tax_rate' => 15.0],
        ], ['issue_date' => '2026-11-11']);
        $this->assertTrue($quoteRes['success']);
        $this->assertStringStartsWith('QTN-' . date('Y') . '-', $quoteRes['doc_number']);
        $this->assertEquals(2300.00, $quoteRes['total_amount']);

        $orderRes = $svc->convertQuotationToServiceOrder($orgId, $reqId, $repId, [
            'billing_model' => 'fixed_fee',
        ]);
        $this->assertTrue($orderRes['success']);
        $this->assertStringStartsWith('SVC-' . date('Y') . '-', $orderRes['order_number']);
        $this->assertNotNull($orderRes['sales_order_doc_id']);
        $orderId = (int) $orderRes['service_order_id'];

        $del1 = $svc->logServiceDelivery([
            'organization_id'  => $orgId,
            'service_order_id' => $orderId,
            'performed_by'     => $repId,
            'service_date'     => '2026-11-15',
            'hours_worked'     => 4.0,
            'progress_percent' => 50,
            'work_summary'     => 'Completed cabling and terminal mounting.',
            'deliverables'     => ['Cabling completed', 'Terminals mounted'],
            'created_by'       => $repId,
        ]);
        $this->assertIsInt($del1);
        $this->assertSame('in_progress', $svc->getServiceOrderDetails($orgId, $orderId)['status']);

        $del2 = $svc->logServiceDelivery([
            'organization_id'  => $orgId,
            'service_order_id' => $orderId,
            'performed_by'     => $repId,
            'service_date'     => '2026-11-18',
            'hours_worked'     => 6.0,
            'progress_percent' => 100,
            'work_summary'     => 'Completed commissioning and staff handover training.',
            'created_by'       => $repId,
        ]);
        $this->assertIsInt($del2);
        $this->assertTrue($svc->acceptServiceDelivery($orgId, $del2, 'Amina Yusuf'));
        $this->assertSame('delivered', $svc->getServiceOrderDetails($orgId, $orderId)['status']);

        $certRes = $svc->issueCompletionCertificate([
            'organization_id'         => $orgId,
            'service_order_id'        => $orderId,
            'completion_date'         => '2026-11-19',
            'scope_delivered_summary' => 'All 4 reception terminals live and staff certified.',
            'deliverables_verified'   => 'UAT checklist signed',
            'warranty_period_days'    => 90,
            'certified_by'            => $repId,
            'created_by'              => $repId,
        ]);
        $this->assertTrue($certRes['success']);
        $this->assertStringStartsWith('SCC-' . date('Y') . '-', $certRes['certificate_number']);
        $this->assertSame('2027-02-17', $certRes['warranty_expiry_date']);
        $certId = (int) $certRes['certificate_id'];

        $this->assertTrue($svc->acceptCompletionCertificate($orgId, $certId, 'Amina Yusuf', 'IT Director', 5));
        $certDetails = $svc->getCertificateDetails($orgId, $certId);
        $this->assertSame('customer_accepted', $certDetails['status']);
        $this->assertSame(5, (int) $certDetails['quality_rating']);

        $certDoc = EnterpriseDocumentBuilder::fromCompletionCertificate($certDetails);
        $pdfHtml = view('partial/doc_templates/pdf_enterprise', ['doc' => $certDoc]);
        $this->assertStringContainsString('SERVICE COMPLETION CERTIFICATE', $pdfHtml);
        $this->assertStringContainsString($certRes['certificate_number'], $pdfHtml);

        $billRes = $svc->billServiceOrder($orgId, $orderId, $repId, [
            'issue_date' => '2026-11-20',
            'due_date'   => '2026-12-20',
        ]);
        $this->assertTrue($billRes['success']);
        $this->assertStringStartsWith('INV-' . date('Y') . '-', $billRes['invoice_number']);
        $this->assertEquals(2300.00, $billRes['total_amount']);
        $this->assertGreaterThan(0, (int) $billRes['journal_entry_id']);
        $invoiceId = (int) $billRes['invoice_doc_id'];

        $dupBill = $svc->billServiceOrder($orgId, $orderId, $repId);
        $this->assertFalse($dupBill['success']);

        $idempotentPost = $svc->postDocumentToFinancialLedger($orgId, $invoiceId, $repId);
        $this->assertTrue($idempotentPost['success']);
        $this->assertTrue($idempotentPost['already_posted']);

        $payRes = $svc->recordCustomerPaymentAndPost($orgId, $invoiceId, 2300.00, 'bank_transfer', $repId, [
            'payment_date' => '2026-11-22',
            'reference_no' => 'EFT-99021',
        ]);
        $this->assertTrue($payRes['success']);
        $this->assertSame('paid', $payRes['invoice_status']);
        $this->assertGreaterThan(0, (int) $payRes['journal_entry_id']);
        $this->assertSame('closed', $svc->getServiceOrderDetails($orgId, $orderId)['status']);

        $report = $svc->getCommercialFinancialReport($orgId, '2026-11-01', '2026-11-30');
        $this->assertSame(1, $report['funnel']['leads_converted']);
        $this->assertSame(1, $report['funnel']['service_requests']);
        $this->assertSame(1, $report['funnel']['service_orders']);
        $this->assertSame(1, $report['funnel']['certificates_issued']);
        $this->assertSame(1, $report['funnel']['tax_invoices_issued']);
        $this->assertSame(1, $report['funnel']['receipts_posted']);
        $this->assertEquals(2000.00, $report['financial']['net_revenue']);
        $this->assertEquals(300.00, $report['financial']['tax_payable']);
        $this->assertEquals(2300.00, $report['financial']['gross_invoiced']);
        $this->assertEquals(2300.00, $report['financial']['cash_collected']);
        $this->assertEquals(0.00, $report['financial']['accounts_receivable_due']);
        $this->assertEquals(100.0, $report['financial']['collection_rate_percent']);
        $this->assertSame(2, $report['financial']['gl_postings_count']);
    }

    public function testEndToEndCommercialWorkflow_FlowsLeadCustomerQuoteOrderDeliveryInvoicePaymentToFinancialReport(): void
    {
        $tenant = $this->provisionOrg('e2e');
        $orgId  = $tenant['organization_id'];
        $repId  = $tenant['admin_person_id'];
        $db     = Database::connect();
        $sales  = new CommercialSales($db);
        $svc    = new ServiceBusiness($db);

        $leadId     = (int) $sales->createLead([
            'organization_id' => $orgId,
            'company_name'    => 'Summit Retail Partners',
            'contact_name'    => 'Kofi Mensah',
            'estimated_value' => 5500.00,
            'created_by'      => $repId,
        ]);
        $conv       = $sales->convertLead($orgId, $leadId, $repId);
        $customerId = (int) $conv['customer_id'];
        $oppId      = (int) $conv['opportunity_id'];

        $quoteId = (int) $sales->createDocument([
            'organization_id' => $orgId,
            'doc_type'        => 'quotation',
            'customer_id'     => $customerId,
            'opportunity_id'  => $oppId,
            'issue_date'      => '2026-11-05',
            'created_by'      => $repId,
        ], [
            ['description' => 'Retail POS Bundle', 'quantity' => 5, 'unit_price' => 1000.00, 'tax_rate' => 10.0],
        ]);

        $soId  = (int) $sales->convertDocument($orgId, $quoteId, 'sales_order', $repId, ['issue_date' => '2026-11-06'])['commercial_doc_id'];
        $dnId  = (int) $sales->convertDocument($orgId, $soId, 'delivery_note', $repId, ['issue_date' => '2026-11-08'])['commercial_doc_id'];
        $this->assertTrue($sales->confirmDelivery($orgId, $dnId, $repId, 'Kofi Mensah'));

        $invId = (int) $sales->convertDocument($orgId, $soId, 'tax_invoice', $repId, ['issue_date' => '2026-11-09', 'due_date' => '2026-12-09'])['commercial_doc_id'];
        $invGl = $svc->postDocumentToFinancialLedger($orgId, $invId, $repId);
        $this->assertTrue($invGl['success']);

        $payRes = $svc->recordCustomerPaymentAndPost($orgId, $invId, 3300.00, 'bank_transfer', $repId, ['payment_date' => '2026-11-12']);
        $this->assertTrue($payRes['success']);
        $this->assertSame('partially_paid', $payRes['invoice_status']);

        $report = $svc->getCommercialFinancialReport($orgId, '2026-11-01', '2026-11-30');
        $this->assertSame(1, $report['funnel']['leads_converted']);
        $this->assertSame(1, $report['funnel']['quotations_issued']);
        $this->assertSame(1, $report['funnel']['sales_orders']);
        $this->assertSame(1, $report['funnel']['deliveries_completed']);
        $this->assertSame(1, $report['funnel']['tax_invoices_issued']);
        $this->assertSame(1, $report['funnel']['receipts_posted']);
        $this->assertEquals(5000.00, $report['financial']['net_revenue']);
        $this->assertEquals(500.00, $report['financial']['tax_payable']);
        $this->assertEquals(5500.00, $report['financial']['gross_invoiced']);
        $this->assertEquals(3300.00, $report['financial']['cash_collected']);
        $this->assertEquals(2200.00, $report['financial']['accounts_receivable_due']);
        $this->assertEquals(60.0, $report['financial']['collection_rate_percent']);
    }
}
