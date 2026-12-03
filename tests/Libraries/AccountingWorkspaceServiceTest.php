<?php

namespace Tests\Libraries;

use App\Libraries\AccountingWorkspaceService;
use App\Libraries\NavigationRegistry;
use CodeIgniter\Test\CIUnitTestCase;

/**
 * @internal
 */
final class AccountingWorkspaceServiceTest extends CIUnitTestCase
{
    public function testNormalizeInvoiceRowClassifiesDraftUnpaidPartialAndPaidStates(): void
    {
        $draft = AccountingWorkspaceService::normalizeInvoiceRow([
            'sale_id'       => 15,
            'sale_status'   => AccountingWorkspaceService::STATUS_SUSPENDED,
            'untaxed_total' => 50000.0,
            'tax_total'     => 9000.0,
            'paid_total'    => 0.0,
            'customer_name' => 'Kilimanjaro Ltd',
            'sale_time'     => '2026-12-01 09:00:00',
        ]);

        $this->assertSame('DRAFT/00015', $draft['reference']);
        $this->assertSame('draft', $draft['payment_state']);
        $this->assertSame('Draft', $draft['state_label']);
        $this->assertSame(59000.0, $draft['total']);
        $this->assertSame(59000.0, $draft['amount_due']);

        $partial = AccountingWorkspaceService::normalizeInvoiceRow([
            'sale_id'        => 16,
            'sale_status'    => AccountingWorkspaceService::STATUS_COMPLETED,
            'invoice_number' => 'INV/2026/00016',
            'untaxed_total'  => 100000.0,
            'tax_total'      => 18000.0,
            'paid_total'     => 50000.0,
            'sale_time'      => '2026-12-02 10:00:00',
        ]);

        $this->assertSame('INV/2026/00016', $partial['reference']);
        $this->assertSame('partial', $partial['payment_state']);
        $this->assertSame('Partially Paid', $partial['state_label']);
        $this->assertSame(68000.0, $partial['amount_due']);

        $paid = AccountingWorkspaceService::normalizeInvoiceRow([
            'sale_id'       => 17,
            'sale_status'   => AccountingWorkspaceService::STATUS_COMPLETED,
            'untaxed_total' => 200000.0,
            'tax_total'     => 0.0,
            'paid_total'    => 200000.0,
            'customer_name' => '',
            'sale_time'     => '2026-12-02 11:00:00',
        ]);

        $this->assertSame('paid', $paid['payment_state']);
        $this->assertSame('Paid', $paid['state_label']);
        $this->assertSame(0.0, $paid['amount_due']);
        $this->assertSame('Walk-in Customer', $paid['customer_name']);
    }

    public function testNormalizeBillRowBuildsReferenceAndPaymentState(): void
    {
        $paidBill = AccountingWorkspaceService::normalizeBillRow([
            'receiving_id'   => 9,
            'receiving_time' => '2026-12-01 14:30:00',
            'reference'      => '',
            'payment_type'   => 'Bank Transfer',
            'supplier_name'  => 'Dar Hardware Ltd',
            'bill_total'     => 450000.0,
        ]);

        $this->assertSame('BILL/2026/00009', $paidBill['reference']);
        $this->assertSame('Paid', $paidBill['state_label']);
        $this->assertSame('success', $paidBill['state_tone']);

        $creditBill = AccountingWorkspaceService::normalizeBillRow([
            'receiving_id'   => 10,
            'receiving_time' => '2026-12-02 08:15:00',
            'reference'      => 'SUP-889',
            'payment_type'   => 'Credit 30 Days',
            'supplier_name'  => '',
            'bill_total'     => 125000.0,
        ]);

        $this->assertSame('SUP-889', $creditBill['reference']);
        $this->assertSame('Direct Vendor', $creditBill['supplier_name']);
        $this->assertSame('Posted', $creditBill['state_label']);
        $this->assertSame('warning', $creditBill['state_tone']);
    }

    public function testBuildExposesUnifiedAccountingAndLeanInvoicingFallback(): void
    {
        $fullAccounting = NavigationRegistry::build(
            ['reports' => true, 'sales' => true],
            ['reports', 'sales'],
            false,
            false,
            true,
            false,
            'accounting/invoices',
            '',
        );

        $this->assertSame('accounting', $fullAccounting['activeApp']['id']);
        $this->assertSame('Accounting', $fullAccounting['activeApp']['label']);
        $this->assertSame('Invoices', $fullAccounting['activeTitle']);

        $invoicingOnly = NavigationRegistry::build(
            ['reports' => true, 'sales' => true],
            ['reports', 'sales'],
            false,
            false,
            false,
            false,
            'accounting/invoices',
            '',
        );

        $this->assertSame('accounting', $invoicingOnly['activeApp']['id']);
        $this->assertSame('Invoicing', $invoicingOnly['activeApp']['label']);
    }
}
