<?php

namespace Tests\Libraries;

use App\Libraries\EnterpriseDocumentBuilder;
use CodeIgniter\Test\CIUnitTestCase;

/**
 * @internal
 */
final class EnterpriseDocumentBuilderTest extends CIUnitTestCase
{
    public function testFromPayslipBuildsStandardDocumentPayload(): void
    {
        $item = (object) [
            'payroll_item_id' => 14,
            'payroll_run_id'  => 3,
            'employee_id'     => 9,
            'pay_type'        => 'monthly',
            'total_hours'     => 160.0,
            'basic_salary'    => 1200000.0,
            'allowances'      => 200000.0,
            'deductions'      => 150000.0,
            'net_pay'         => 1250000.0,
            'status'          => 'paid',
            'paid_date'       => '2026-12-31',
            'notes'           => 'December salary settled',
        ];
        $slip = [
            'payroll_item_id' => 14,
            'payroll_run_id'  => 3,
            'run_reference'   => 'PR/2026/0003',
            'employee_name'   => 'Amina Hassan',
            'username'        => 'ahassan',
            'period_start'    => '2026-12-01',
            'period_label'    => 'Dec 1 → Dec 31',
            'status'          => 'paid',
        ];

        $doc = EnterpriseDocumentBuilder::fromPayslip($item, $slip, [
            'company'         => 'Aza Demo Co',
            'currency_code'   => 'TZS',
            'currency_symbol' => 'TZS',
        ]);

        $this->assertSame('payslip', $doc['doc_kind']);
        $this->assertSame('Employee Payslip', $doc['title']);
        $this->assertSame('PS/2026/0014', $doc['number']);
        $this->assertSame('PAID', $doc['status']);
        $this->assertSame('success', $doc['status_tone']);
        $this->assertSame('EMPLOYEE', $doc['party_label']);
        $this->assertStringContainsString('Amina Hassan', $doc['party_info']);
        $this->assertCount(3, $doc['items']);
        $this->assertSame('NET SALARY', $doc['hero_label']);
        $this->assertTrue($doc['show_ribbon']);
        $this->assertCount(2, $doc['signatures']);
    }

    public function testFromPayRunAndFromPayrollReportBuildStandardDocumentPayloads(): void
    {
        $runData = [
            'payroll_run_id'   => 3,
            'reference'        => 'PR/2026/0003',
            'period_label'     => 'Dec 1 → Dec 31',
            'status'           => 'approved',
            'status_label'     => 'Approved',
            'notes'            => 'Monthly Batch',
            'employees_count'  => 1,
            'total_gross'      => 1400000.0,
            'total_deductions' => 150000.0,
            'total_net'        => 1250000.0,
        ];
        $items = [
            [
                'employee_name' => 'Amina Hassan',
                'username'      => 'ahassan',
                'pay_type'      => 'monthly',
                'total_hours'   => 160.0,
                'basic_salary'  => 1200000.0,
                'allowances'    => 200000.0,
                'deductions'    => 150000.0,
                'net_pay'       => 1250000.0,
                'status_label'  => 'Validated',
            ],
        ];

        $cfg = [
            'company'         => 'Aza Demo Co',
            'currency_code'   => 'TZS',
            'currency_symbol' => 'TZS',
        ];

        $runDoc = EnterpriseDocumentBuilder::fromPayRun($runData, $items, 1200000.0, 200000.0, 150000.0, 1250000.0, $cfg);
        $this->assertSame('pay_run', $runDoc['doc_kind']);
        $this->assertSame('Pay Run Register', $runDoc['title']);
        $this->assertSame('PR/2026/0003', $runDoc['number']);
        $this->assertSame('APPROVED', $runDoc['status']);
        $this->assertCount(1, $runDoc['items']);

        $repDoc = EnterpriseDocumentBuilder::fromPayrollReport([$runData], ['all' => 1], 0.0, 1250000.0, 1400000.0, 1250000.0, $cfg);
        $this->assertSame('payroll_summary', $repDoc['doc_kind']);
        $this->assertSame('Payroll Summary', $repDoc['title']);
        $this->assertFalse($repDoc['show_ribbon']);
        $this->assertCount(1, $repDoc['items']);
    }

    public function testDocumentTemplatePlacesRemittanceBelowTotalsAcrossAllDocuments(): void
    {
        $templatePath = dirname(__DIR__, 2) . '/app/Views/partial/doc_templates/document.php';
        $source       = (string) file_get_contents($templatePath);

        $totalsPos     = strpos($source, 'class="report-totals"');
        $remittancePos = strpos($source, 'class="report-remittance-section"');
        $bankPos       = strpos($source, 'Payment Terms / Remittance:');
        $commPos       = strpos($source, 'Payment Communication:');

        $this->assertNotFalse($totalsPos);
        $this->assertNotFalse($remittancePos);
        $this->assertNotFalse($bankPos);
        $this->assertNotFalse($commPos);
        $this->assertGreaterThan($totalsPos, $remittancePos);
        $this->assertGreaterThan($remittancePos, $bankPos);
        $this->assertGreaterThan($remittancePos, $commPos);
    }

    public function testFromExpenseAndFromExpensesReportBuildStandardDocumentPayloads(): void
    {
        $expenseInfo = (object) [
            'expense_id'        => 18,
            'date'              => '2026-11-12 09:00:00',
            'amount'            => 100000.0,
            'tax_amount'        => 18000.0,
            'description'       => 'Internet Fiber Renewal',
            'category_name'     => 'Utilities',
            'supplier_name'     => 'FiberNet TZ',
            'supplier_tax_code' => 'INV-882',
            'payment_type'      => 'Credit Card',
        ];
        $normalized = [
            'expense_id'        => 18,
            'reference'         => 'EXP/2026/0018',
            'date'              => '2026-11-12 09:00:00',
            'amount'            => 100000.0,
            'tax_amount'        => 18000.0,
            'total_amount'      => 118000.0,
            'category_name'     => 'Utilities',
            'payment_type'      => 'Credit Card',
            'employee_name'     => 'Neema Lucas',
            'supplier_name'     => 'FiberNet TZ',
            'supplier_tax_code' => 'INV-882',
            'description'       => 'Internet Fiber Renewal',
            'approval_status'   => 'approved',
            'department_name'   => 'Operations',
            'cost_centre_name'  => 'HQ',
            'journal_entry_id'  => 44,
        ];

        $voucher = EnterpriseDocumentBuilder::fromExpense($expenseInfo, $normalized, [
            'company'         => 'Aza Demo Co',
            'currency_code'   => 'TZS',
            'currency_symbol' => 'TZS',
        ]);

        $this->assertSame('expense_voucher', $voucher['doc_kind']);
        $this->assertSame('Expense Voucher', $voucher['title']);
        $this->assertSame('EXP/2026/0018', $voucher['number']);
        $this->assertSame('APPROVED', $voucher['status']);
        $this->assertCount(1, $voucher['items']);
        $this->assertSame('Internet Fiber Renewal', $voucher['items'][0]['name']);
        $this->assertStringContainsString('Journal Entry: #44', (string) $voucher['bank_details']);
        $this->assertTrue($voucher['show_tax']);

        $register = EnterpriseDocumentBuilder::fromExpensesReport(
            [
                [
                    'reference'     => 'EXP/2026/0018',
                    'title'         => 'Internet Fiber Renewal',
                    'category_name' => 'Utilities',
                    'date_label'    => 'Nov 12, 2026',
                    'supplier_name' => 'FiberNet TZ',
                    'payment_type'  => 'Credit Card',
                    'amount'        => 100000.0,
                    'tax_amount'    => 18000.0,
                    'total_amount'  => 118000.0,
                ],
            ],
            ['approved' => 1, 'pending_spend' => 0.0, 'pending_approval' => 0],
            100000.0,
            18000.0,
            118000.0,
            ['company' => 'Aza Demo Co', 'currency_code' => 'TZS', 'currency_symbol' => 'TZS'],
        );

        $this->assertSame('expense_register', $register['doc_kind']);
        $this->assertSame('Expense Register', $register['title']);
        $this->assertCount(1, $register['items']);
        $this->assertStringContainsString('Total Expenditure', (string) $register['totals'][2]['label']);
    }

    public function testFromCustomerProfileBuildsStandardDocumentPayload(): void
    {
        $personInfo = (object) [
            'person_id'      => 15,
            'company_name'   => 'Kibo Foods Ltd',
            'account_number' => 'ACC-015',
            'tax_id'         => 'TIN-900-15',
            'phone_number'   => '+255712000111',
            'email'          => 'neema@kibo.co.tz',
        ];
        $normalized = [
            'person_id'           => 15,
            'reference'           => 'CUS/0015',
            'display_name'        => 'Neema Lucas',
            'company_name'        => 'Kibo Foods Ltd',
            'phone_number'        => '+255712000111',
            'email'               => 'neema@kibo.co.tz',
            'address_summary'     => 'Arusha, Tanzania',
            'account_number'      => 'ACC-015',
            'tax_id'              => 'TIN-900-15',
            'credit_limit'        => 500000.0,
            'credit_terms_days'   => 30,
            'points'              => 420,
            'sales_count'         => 3,
            'total_spent'         => 620000.0,
            'outstanding_balance' => 120000.0,
            'over_limit'          => false,
            'status_label'        => 'Balance Due',
        ];
        $outstanding = [
            [
                'sale_id'        => 88,
                'invoice_number' => 'INV-2026-0088',
                'due_date'       => '2026-12-01',
                'days_overdue'   => 5,
                'balance'        => 120000.0,
            ],
        ];

        $doc = EnterpriseDocumentBuilder::fromCustomerProfile($personInfo, $normalized, $outstanding, null, [
            'company'         => 'Aza Demo Co',
            'currency_code'   => 'TZS',
            'currency_symbol' => 'TZS',
        ]);

        $this->assertSame('customer_profile', $doc['doc_kind']);
        $this->assertSame('Customer Account Summary', $doc['title']);
        $this->assertSame('CUS/0015', $doc['number']);
        $this->assertSame('BALANCE DUE', $doc['status']);
        $this->assertCount(1, $doc['items']);
        $this->assertSame('Open Credit Invoice INV-2026-0088', $doc['items'][0]['name']);
        $this->assertStringContainsString('5 days overdue', $doc['items'][0]['meta']);
        $this->assertStringContainsString('Outstanding Balance Due', $doc['totals'][2]['label']);
    }

    public function testFromCustomerStatementBuildsStandardDocumentPayload(): void
    {
        $statement = [
            'customer' => [
                'person_id'         => 4,
                'first_name'        => 'Kassim',
                'last_name'         => 'Mwinyi',
                'company_name'      => 'Pwani Distributors',
                'email'             => 'kassim@pwani.co.tz',
                'phone_number'      => '+255713111222',
                'address_1'         => 'Samora Ave 42',
                'tax_id'            => 'TIN-440-11',
                'credit_terms_days' => 30,
                'credit_limit'      => 1000000.0,
            ],
            'opening_balance' => 50000.0,
            'closing_balance' => 170000.0,
            'transactions'    => [
                [
                    'date'        => '2026-11-10',
                    'reference'   => 'INV-2026-0041',
                    'type'        => 'Sales Invoice',
                    'debit'       => 200000.0,
                    'credit'      => 0.0,
                    'balance'     => 250000.0,
                    'description' => 'Credit/Partial Invoice INV-2026-0041',
                ],
                [
                    'date'        => '2026-11-22',
                    'reference'   => 'RCPT-0092',
                    'type'        => 'Payment Receipt',
                    'debit'       => 0.0,
                    'credit'      => 80000.0,
                    'balance'     => 170000.0,
                    'description' => 'Bank Transfer Ref #8891',
                ],
            ],
        ];

        $doc = EnterpriseDocumentBuilder::fromCustomerStatement(
            $statement,
            '2026-01-01',
            '2026-12-03',
            ['company' => 'Aza Demo Co', 'currency_code' => 'TZS', 'currency_symbol' => 'TZS'],
        );

        $this->assertSame('customer_statement', $doc['doc_kind']);
        $this->assertSame('Customer Statement', $doc['title']);
        $this->assertSame('STMT/2026/0004', $doc['number']);
        $this->assertSame('statement', $doc['qty_columns']);
        $this->assertSame('BALANCE DUE', $doc['status']);
        $this->assertCount(2, $doc['items']);
        $this->assertSame('INV-2026-0041 — Sales Invoice', $doc['items'][0]['name']);
        $this->assertStringContainsString('170,000.00', (string) $doc['hero_value']);
        $this->assertStringContainsString('Closing Balance Due', (string) $doc['totals'][3]['label']);
    }

    public function testFromSupplierProfileBuildsStandardDocumentPayload(): void
    {
        $personInfo = (object) [
            'person_id'    => 9,
            'company_name' => 'Serengeti Wholesale Ltd',
            'first_name'   => 'Said',
            'last_name'    => 'Juma',
        ];

        $normalized = [
            'person_id'       => 9,
            'reference'       => 'SUP/0009',
            'display_name'    => 'Serengeti Wholesale Ltd',
            'contact_name'    => 'Said Juma',
            'category_label'  => 'Goods Supplier',
            'agency_name'     => 'Northern Hub',
            'phone_number'    => '+255754100200',
            'email'           => 'ap@serengeti.co.tz',
            'tax_id'          => 'TIN-889-20',
            'account_number'  => 'VND-009',
            'address_summary' => 'Mwanza, Tanzania',
            'purchases_count' => 1,
            'total_purchases' => 250000.0,
            'payable_balance' => 75000.0,
            'status_label'    => 'Payable Due',
        ];

        $recentActivity = [
            [
                'kind'       => 'Receiving',
                'reference'  => 'RCV-2026-0011',
                'date_label' => 'Dec 1, 2026',
                'amount'     => 250000.0,
            ],
        ];

        $doc = EnterpriseDocumentBuilder::fromSupplierProfile(
            $personInfo,
            $normalized,
            $recentActivity,
            ['company' => 'Aza Demo Co', 'currency_code' => 'TZS', 'currency_symbol' => 'TZS'],
        );

        $this->assertSame('supplier_profile', $doc['doc_kind']);
        $this->assertSame('Supplier Account Summary', $doc['title']);
        $this->assertSame('SUP/0009', $doc['number']);
        $this->assertSame('PAYABLE DUE', $doc['status']);
        $this->assertSame('VENDOR / SUPPLIER', $doc['party_label']);
        $this->assertCount(1, $doc['items']);
        $this->assertSame('Receiving: RCV-2026-0011', $doc['items'][0]['name']);
        $this->assertStringContainsString('75,000.00', (string) $doc['hero_value']);
        $this->assertStringContainsString('Accounts Payable Due', (string) $doc['totals'][1]['label']);
    }

    public function testFromEmployeeProfileBuildsStandardDocumentPayload(): void
    {
        $personInfo = (object) [
            'person_id'  => 12,
            'first_name' => 'Zuhura',
            'last_name'  => 'Salim',
        ];

        $normalized = [
            'person_id'             => 12,
            'reference'             => 'EMP-0012',
            'full_name'             => 'Zuhura Salim',
            'job_title'             => 'Senior Cashier',
            'department_label'      => 'Sales',
            'employment_type_label' => 'Full Time',
            'hire_date'             => '2026-03-01',
            'username'              => 'zuhura.salim',
            'has_login_account'     => true,
            'email'                 => 'zuhura@company.com',
            'phone_number'          => '+255712333444',
            'address_summary'       => 'Dar es Salaam, Tanzania',
            'hourly_rate'           => 8500.0,
            'basic_salary'          => 650000.0,
            'status_key'            => 'active',
            'status_label'          => 'Active',
        ];

        $activity = [
            'salary_structure' => ['basic_salary' => 650000.0],
            'total_net_paid'   => 600000.0,
            'payslips'         => [
                [
                    'payslip_id'       => 5,
                    'period_label'     => 'November 2026',
                    'gross_pay'        => 650000.0,
                    'total_deductions' => 50000.0,
                    'net_pay'          => 600000.0,
                    'status'           => 'paid',
                ],
            ],
        ];

        $doc = EnterpriseDocumentBuilder::fromEmployeeProfile(
            $personInfo,
            $normalized,
            $activity,
            ['company' => 'Aza Demo Co', 'currency_code' => 'TZS', 'currency_symbol' => 'TZS'],
        );

        $this->assertSame('employee_profile', $doc['doc_kind']);
        $this->assertSame('Employee HR Profile', $doc['title']);
        $this->assertSame('EMP-0012', $doc['number']);
        $this->assertSame('ACTIVE', $doc['status']);
        $this->assertSame('EMPLOYEE', $doc['party_label']);
        $this->assertCount(1, $doc['items']);
        $this->assertSame('Payslip Period: November 2026', $doc['items'][0]['name']);
        $this->assertStringContainsString('650,000.00', (string) $doc['hero_value']);
        $this->assertStringContainsString('Recorded Net Payslips Total', (string) $doc['totals'][1]['label']);
    }

    public function testFromSaleNormalizesAndMergesDuplicateVatTaxLabels(): void
    {
        $doc = EnterpriseDocumentBuilder::fromSale('invoice', [
            'invoice_number'   => 'INV-2026-00014',
            'transaction_date' => '2026-12-03',
            'subtotal'         => 685555.00,
            'total'            => 808954.90,
            'cart'             => [
                ['name' => 'Dell laptop', 'quantity' => 1, 'price' => 680000.00, 'total' => 680000.00],
                ['name' => 'Dell precision', 'quantity' => 1, 'price' => 5555.00, 'total' => 5555.00],
            ],
            'taxes' => [
                'X18% VAT'     => ['tax_group' => 'VAT', 'tax_rate' => 18, 'sale_tax_amount' => 122400.00],
                'X18% VAT:18%' => ['tax_group' => 'VAT:18%', 'tax_rate' => 18, 'sale_tax_amount' => 999.90],
            ],
            'payments' => [],
        ], ['company' => 'AZA GROUP', 'currency_code' => 'TZS', 'currency_symbol' => 'TZS']);

        $taxRows = array_values(array_filter(
            $doc['totals'],
            static fn (array $row): bool => str_contains($row['label'], 'VAT'),
        ));

        $this->assertCount(1, $taxRows);
        $this->assertSame('18% VAT', $taxRows[0]['label']);
        $this->assertStringContainsString('123,399.90', $taxRows[0]['value']);
        $this->assertSame('18% VAT', $doc['items'][0]['tax']);
    }
}
