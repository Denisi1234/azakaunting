<?php

namespace Tests\Libraries;

use App\Libraries\EnterpriseDocumentBuilder;
use CodeIgniter\Test\CIUnitTestCase;

/**
 * @internal
 */
final class EnterpriseDocumentBuilderTest extends CIUnitTestCase
{
    private array $sampleSettings = [
        'company'                    => 'Apex Enterprise Holdings Ltd',
        'address'                    => '500 Corporate Plaza, Tower B',
        'city'                       => 'Nairobi',
        'state'                      => 'NBO',
        'zip'                        => '00100',
        'phone'                      => '+254-700-123456',
        'email'                      => 'finance@apex.example',
        'website'                    => 'https://apex.example',
        'tax_id'                     => 'TIN-P051223984X',
        'account_number'             => 'ACCT-8800123',
        'currency_code'              => 'USD',
        'currency_symbol'            => '$',
        'quote_payment_details'      => 'Standard Chartered Bank · A/C 01002991882',
        'quote_terms_and_conditions' => 'Valid for 14 business days. 50% mobilization deposit.',
        'return_policy'              => 'Net 30 Days from Tax Invoice date.',
    ];

    public function testAmountToWordsFormatsCurrenciesWithCentsAndZero(): void
    {
        $this->assertSame(
            'Two Thousand Three Hundred Forty-Five Dollars and Sixty-Seven Cents Only',
            EnterpriseDocumentBuilder::amountToWords(2345.67, 'USD'),
        );
        $this->assertSame(
            'One Hundred Fifty Thousand Tanzanian Shillings Only',
            EnterpriseDocumentBuilder::amountToWords(150000.00, 'TZS'),
        );
        $this->assertSame(
            'One Pound and One Penny Only',
            EnterpriseDocumentBuilder::amountToWords(1.01, 'GBP'),
        );
        $this->assertSame(
            'Zero Dollars Only',
            EnterpriseDocumentBuilder::amountToWords(0.0, 'USD'),
        );
    }

    public function testFromSaleBuildsEnterpriseQuotationAndTaxInvoiceWithTaxesAndPayments(): void
    {
        $quote = EnterpriseDocumentBuilder::fromSale('quote', [
            'sale_id_num'       => 42,
            'quote_number'      => 'QTN-2026-0042',
            'transaction_date'  => '2026-11-26',
            'quote_expiry_date' => '2026-12-10',
            'quote_reference'   => 'RFQ-881',
            'salesperson'       => 'Nadia Karim',
            'customer_info'     => 'Horizon Retail Group<br>Attn: Operations<br>info@horizon.example',
            'company_info'      => '500 Corporate Plaza<br>Nairobi',
            'cart'              => [
                [
                    'item_number'      => 'SKU-101',
                    'name'             => 'Enterprise POS Terminal',
                    'description'      => 'Dual touch screen with thermal printer',
                    'quantity'         => 2,
                    'price'            => 500.00,
                    'discount'         => 0,
                    'discounted_total' => 1000.00,
                    'print_option'     => 0,
                ],
            ],
            'subtotal' => 1000.00,
            'taxes'    => [
                ['tax_rate' => 18.0, 'tax_group' => 'VAT', 'sale_tax_amount' => 180.00],
            ],
            'total' => 1180.00,
        ], $this->sampleSettings);

        $this->assertSame('QUOTATION', $quote['title']);
        $this->assertSame('QTN-2026-0042', $quote['number']);
        $this->assertSame('2026-12-10', $quote['valid_until']);
        $this->assertTrue($quote['show_prices']);
        $this->assertStringContainsString('One Thousand One Hundred Eighty Dollars Only', $quote['amount_in_words']);
        $this->assertCount(2, $quote['signatures']);

        $taxInv = EnterpriseDocumentBuilder::fromSale('tax_invoice', [
            'sale_id_num'      => 77,
            'invoice_number'   => 'INV-2026-0077',
            'transaction_date' => '2026-11-26',
            'include_hsn'      => true,
            'customer_info'    => 'Meridian Group',
            'cart'             => [
                [
                    'item_number'      => 'SKU-202',
                    'hsn_code'         => '847130',
                    'is_serialized'    => true,
                    'serialnumber'     => 'SN-99812',
                    'name'             => 'Industrial Scanner',
                    'quantity'         => 3,
                    'price'            => 400.00,
                    'discount'         => 10,
                    'discount_type'    => 0,
                    'discounted_total' => 1080.00,
                ],
            ],
            'subtotal'      => 1080.00,
            'taxes'         => [['tax_rate' => 15.0, 'tax_group' => 'VAT', 'sale_tax_amount' => 162.00]],
            'total'         => 1242.00,
            'payments'      => [['payment_type' => 'Bank Transfer', 'payment_amount' => 500.00]],
            'amount_change' => -742.00,
        ], $this->sampleSettings);

        $this->assertSame('TAX INVOICE', $taxInv['title']);
        $this->assertSame('PARTIALLY PAID', $taxInv['status']);
        $this->assertSame('warning', $taxInv['status_tone']);
        $this->assertStringContainsString('HSN: 847130', $taxInv['items'][0]['meta']);
        $this->assertStringContainsString('S/N: SN-99812', $taxInv['items'][0]['meta']);
    }

    public function testFromPurchaseOrderBuildsEnterpriseLpoWithApprovalAndLandedCosts(): void
    {
        $order = (object) [
            'purchase_order_id'      => 15,
            'order_number'           => 'LPO-2026-0015',
            'order_date'             => '2026-11-20',
            'expected_date'          => '2026-12-05',
            'status'                 => 'approved',
            'company_name'           => 'Global Hardware Distributors',
            'location_name'          => 'Central Depot',
            'delivery_location_name' => 'Warehouse Gate 2',
            'payment_terms'          => 'Net 45 Days',
            'supplier_reference'     => 'SUP-Q-991',
            'project_name'           => 'Q4 Store Expansion',
            'revision'               => 2,
            'creator_first_name'     => 'Omar',
            'creator_last_name'      => 'Hassan',
            'approver_first_name'    => 'Sara',
            'approver_last_name'     => 'Ali',
            'shipping_cost'          => 150.00,
            'customs_duty'           => 50.00,
            'insurance_cost'         => 0.00,
            'handling_cost'          => 0.00,
            'discount'               => 0.00,
            'discount_type'          => 0,
            'tax'                    => 360.00,
            'total'                  => 2560.00,
            'comment'                => 'Deliver on pallets before 16:00.',
        ];
        $items = [
            [
                'name'              => 'Thermal Receipt Paper Case',
                'item_number'       => 'PAP-80MM',
                'ordered_quantity'  => 20,
                'received_quantity' => 5,
                'unit_cost'         => 100.00,
                'discount'          => 0,
                'discount_type'     => 0,
                'tax'               => 360.00,
                'line_total'        => 2360.00,
            ],
        ];

        $lpo = EnterpriseDocumentBuilder::fromPurchaseOrder($order, $items, $this->sampleSettings);
        $this->assertSame('LOCAL PURCHASE ORDER (LPO)', $lpo['title']);
        $this->assertSame('LPO-2026-0015', $lpo['number']);
        $this->assertSame('lpo', $lpo['qty_columns']);
        $this->assertSame('APPROVED', $lpo['status']);
        $this->assertCount(3, $lpo['signatures']);
        $this->assertStringContainsString('Two Thousand Five Hundred Sixty Dollars Only', $lpo['amount_in_words']);
    }

    public function testFromDeliveryNoteBuildsEnterpriseDeliveryNoteWithFallbackConsignmentAndPodSignatures(): void
    {
        $dn = (object) [
            'delivery_note_id'            => 9,
            'delivery_note_number'        => 'DN-2026-0009',
            'delivery_date'               => '2026-11-26',
            'expected_delivery_date'      => '2026-11-26',
            'customer_name'               => 'BlueWave Trading',
            'warehouse_name'              => 'East Logistics Hub',
            'delivery_person_name'        => 'David Otieno',
            'transport_details'           => 'KDA 450T Box Truck',
            'original_sales_order_number' => 'SO-2026-0044',
            'batch_number'                => 'BATCH-NOV-09',
            'ordered_quantity'            => 50,
            'delivered_quantity'          => 45,
            'remaining_quantity'          => 5,
            'receiver_name'               => 'Store Keeper',
            'status'                      => 'partially_delivered',
        ];

        $doc = EnterpriseDocumentBuilder::fromDeliveryNote($dn, $this->sampleSettings);
        $this->assertSame('DELIVERY NOTE', $doc['title']);
        $this->assertFalse($doc['show_prices']);
        $this->assertSame('delivery', $doc['qty_columns']);
        $this->assertCount(1, $doc['items']);
        $this->assertSame('45', $doc['items'][0]['delivered_qty']);
        $this->assertCount(3, $doc['signatures']);
        $this->assertSame('Store Keeper', $doc['signatures'][2]['name']);
    }

    public function testFromCreditDebitReceiptAndCommercialDocsBuildsStructuredEnterprisePayloads(): void
    {
        $cn = EnterpriseDocumentBuilder::fromCreditNote((object) [
            'credit_note_number' => 'CN-2026-0003',
            'credit_date'        => '2026-11-25',
            'company_name'       => 'Atlas Retail',
            'invoice_number'     => 'INV-2026-0010',
            'status'             => 'issued',
            'reason'             => 'Damaged on transit',
            'subtotal'           => 200.00,
            'tax_total'          => 30.00,
            'total'              => 230.00,
            'applied_amount'     => 100.00,
            'refunded_amount'    => 0.00,
            'remaining_amount'   => 130.00,
        ], [
            ['name' => 'POS Printer', 'item_number' => 'PRT-01', 'quantity' => 1, 'unit_price' => 200.00, 'discount' => 0, 'discount_type' => 0, 'tax_amount' => 30.00, 'line_total' => 230.00],
        ], $this->sampleSettings);
        $this->assertSame('CREDIT NOTE', $cn['title']);
        $this->assertSame('ISSUED', $cn['status']);

        $dn = EnterpriseDocumentBuilder::fromDebitNote((object) [
            'debit_note_number'       => 'DBN-2026-0002',
            'debit_note_date'         => '2026-11-26',
            'customer_name'           => 'Atlas Retail',
            'original_invoice_number' => 'INV-2026-0010',
            'reason_code'             => 'FREIGHT-ADJ',
            'adjustment_reason'       => 'Expedited Air Freight Surcharge',
            'additional_charge'       => 350.00,
            'tax_amount'              => 52.50,
            'tax_type'                => 'VAT 15%',
            'status'                  => 'approved',
            'approver_name'           => 'Finance Director',
        ], $this->sampleSettings);
        $this->assertSame('DEBIT NOTE', $dn['title']);
        $this->assertStringContainsString('Four Hundred Two Dollars and Fifty Cents Only', $dn['amount_in_words']);

        $rcp = EnterpriseDocumentBuilder::fromPaymentReceipt((object) [
            'receipt_number'        => 'RCP-2026-0091',
            'payment_date'          => '2026-11-26',
            'customer_name'         => 'Atlas Retail',
            'payment_amount'        => 1500.00,
            'payment_method'        => 'Bank Transfer',
            'transaction_reference' => 'FT26330911',
            'deposit_account'       => 'Operating USD #001',
            'invoice_reference'     => 'INV-2026-0010',
            'received_by_name'      => 'Accounts Receivable',
            'status'                => 'confirmed',
        ], $this->sampleSettings);
        $this->assertSame('OFFICIAL PAYMENT RECEIPT', $rcp['title']);
        $this->assertSame('CONFIRMED', $rcp['status']);

        $proforma = EnterpriseDocumentBuilder::fromCommercialDocument([
            'doc_type'         => 'proforma_invoice',
            'doc_number'       => 'PF-2026-0012',
            'issue_date'       => '2026-11-26',
            'valid_until'      => '2026-12-10',
            'currency_code'    => 'USD',
            'customer_company' => 'NorthStar Logistics',
            'customer_email'   => 'ap@northstar.example',
            'subtotal'         => 5000.00,
            'discount_total'   => 250.00,
            'tax_total'        => 750.00,
            'total_amount'     => 5750.00,
            'status'           => 'issued',
            'items'            => [
                ['line_no' => 1, 'description' => 'Warehouse Software License', 'quantity' => 5, 'unit_price' => 1050.00, 'discount_percent' => 4.76, 'tax_rate' => 15.0, 'line_tax' => 750.00, 'line_total' => 5750.00],
            ],
        ], $this->sampleSettings);
        $this->assertSame('PROFORMA INVOICE', $proforma['title']);
        $this->assertTrue($proforma['show_discount']);
        $this->assertTrue($proforma['show_tax']);
    }

    public function testRenderTemplatesRendersBootstrapTableAndPdfWithoutAiThemeMarkup(): void
    {
        $doc = EnterpriseDocumentBuilder::fromPurchaseOrder((object) [
            'order_number'  => 'LPO-2026-9999',
            'order_date'    => '2026-11-26',
            'status'        => 'approved',
            'company_name'  => 'Prime Industrial Suppliers',
            'total'         => 1250.00,
            'tax'           => 150.00,
            'shipping_cost' => 100.00,
        ], [
            ['name' => 'Steel Shelving Rack', 'item_number' => 'RCK-01', 'ordered_quantity' => 10, 'received_quantity' => 0, 'unit_cost' => 100.00, 'discount' => 0, 'discount_type' => 0, 'tax' => 150.00, 'line_total' => 1150.00],
        ], $this->sampleSettings);

        $browserHtml = view('partial/doc_templates/bootstrap_document', [
            'doc'     => $doc,
            'tableId' => 'test_po_items_table',
        ]);
        $this->assertStringContainsString('table-bordered table-striped', $browserHtml);
        $this->assertStringContainsString('bootstrapTable', $browserHtml);
        $this->assertStringContainsString('panel panel-default', $browserHtml);
        $this->assertStringContainsString('LPO-2026-9999', $browserHtml);
        $this->assertStringContainsString('Prime Industrial Suppliers', $browserHtml);
        $this->assertStringNotContainsString('Modern Executive', $browserHtml);
        $this->assertStringNotContainsString('doc-tpl-modern', $browserHtml);

        $pdfHtml = view('partial/doc_templates/pdf_enterprise', ['doc' => $doc]);
        $this->assertStringContainsString('<!DOCTYPE html>', $pdfHtml);
        $this->assertStringContainsString('LOCAL PURCHASE ORDER (LPO)', $pdfHtml);
        $this->assertStringContainsString('LPO-2026-9999', $pdfHtml);
        $this->assertStringContainsString('bs-table', $pdfHtml);
        $this->assertStringNotContainsString('AMOUNT IN WORDS:', $pdfHtml);
        $this->assertStringNotContainsString('#1b365d', $pdfHtml);
    }
}
