<?php

namespace Tests\Libraries;

use App\Libraries\NavigationRegistry;
use App\Libraries\SalesWorkspaceService;
use CodeIgniter\Test\CIUnitTestCase;

/**
 * @internal
 */
final class SalesWorkspaceServiceTest extends CIUnitTestCase
{
    public function testNormalizeOrderRow_FormatsQuotationAndSalesOrderStages(): void
    {
        $quote = SalesWorkspaceService::normalizeOrderRow([
            'sale_id'          => 12,
            'sale_status'      => SalesWorkspaceService::STATUS_SUSPENDED,
            'invoice_number'   => '',
            'sale_total'       => 150000.0,
            'paid_total'       => 0.0,
            'customer_name'    => 'Acme Ltd',
            'salesperson_name' => 'Denisi',
            'sale_time'        => '2026-12-01 10:00:00',
            'line_count'       => 3,
        ]);

        $this->assertSame('Q00012', $quote['reference']);
        $this->assertSame('Quotation', $quote['status_label']);
        $this->assertSame('info', $quote['status_tone']);
        $this->assertSame(150000.0, $quote['amount_due']);

        $paidOrder = SalesWorkspaceService::normalizeOrderRow([
            'sale_id'        => 42,
            'sale_status'    => SalesWorkspaceService::STATUS_COMPLETED,
            'invoice_number' => 'INV/2026/00042',
            'sale_total'     => 250000.0,
            'paid_total'     => 250000.0,
            'customer_name'  => '',
            'sale_time'      => '2026-12-02 09:30:00',
            'line_count'     => 2,
        ]);

        $this->assertSame('INV/2026/00042', $paidOrder['reference']);
        $this->assertSame('Walk-in Customer', $paidOrder['customer_name']);
        $this->assertSame('Sales Order', $paidOrder['status_label']);
        $this->assertSame('Fully Paid', $paidOrder['invoice_status']);
        $this->assertSame(0.0, $paidOrder['amount_due']);
    }

    public function testNormalizeOrderRow_MarksPartialAndOpenInvoices(): void
    {
        $partial = SalesWorkspaceService::normalizeOrderRow([
            'sale_id'     => 7,
            'sale_status' => SalesWorkspaceService::STATUS_COMPLETED,
            'sale_total'  => 1000.0,
            'paid_total'  => 400.0,
        ]);

        $this->assertSame('Partially Paid', $partial['invoice_status']);
        $this->assertSame('warning', $partial['invoice_tone']);
        $this->assertSame(600.0, $partial['amount_due']);

        $open = SalesWorkspaceService::normalizeOrderRow([
            'sale_id'     => 8,
            'sale_status' => SalesWorkspaceService::STATUS_COMPLETED,
            'sale_total'  => 1000.0,
            'paid_total'  => 0.0,
        ]);

        $this->assertSame('To Invoice', $open['invoice_status']);
        $this->assertSame('info', $open['invoice_tone']);
    }

    public function testBuild_ResolvesSalesAppAndMobileBackUrl(): void
    {
        $navList = NavigationRegistry::build(
            ['sales' => true],
            ['sales'],
            false,
            false,
            false,
            false,
            'sales/orders',
            '',
        );

        $this->assertSame('sales', $navList['activeApp']['id']);
        $this->assertSame('Quotations', $navList['activeTitle']);
        $this->assertNull($navList['backUrl']);

        $navForm = NavigationRegistry::build(
            ['sales' => true],
            ['sales'],
            false,
            false,
            false,
            false,
            'sales/order/42',
            '',
        );

        $this->assertSame('sales', $navForm['activeApp']['id']);
        $this->assertSame('sales/orders', $navForm['backUrl']);
    }
}
