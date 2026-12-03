<?php

namespace Tests\Libraries;

use App\Libraries\ExpenseWorkspaceService;
use CodeIgniter\Test\CIUnitTestCase;

/**
 * @internal
 */
final class ExpenseWorkspaceServiceTest extends CIUnitTestCase
{
    public function testFormatExpenseReferenceFormatsZeroPaddedReference(): void
    {
        $this->assertSame('EXP/2026/0014', ExpenseWorkspaceService::formatExpenseReference(14, '2026-08-19 10:15:00'));
        $this->assertSame('EXP/' . date('Y') . '/0000', ExpenseWorkspaceService::formatExpenseReference(-3, ''));
    }

    public function testNormalizeExpenseRowComputesTotalAndMapsStatuses(): void
    {
        $pending = ExpenseWorkspaceService::normalizeExpenseRow([
            'expense_id'        => 22,
            'date'              => '2026-10-05 14:30:00',
            'amount'            => 150000.0,
            'tax_amount'        => 27000.0,
            'description'       => 'Generator Diesel Refill',
            'category_name'     => 'Utilities',
            'supplier_name'     => 'Lake Oil Ltd',
            'supplier_tax_code' => 'TIN-109-22',
            'first_name'        => 'Juma',
            'last_name'         => 'Khalfan',
            'payment_type'      => 'Cash',
            'approval_status'   => 'pending_approval',
            'deleted'           => 0,
            'department_id'     => 4,
            'department_name'   => 'Operations',
            'cost_centre_id'    => 2,
            'cost_centre_name'  => 'Main Branch',
            'cash_account_id'   => 11,
            'journal_entry_id'  => 95,
        ]);

        $this->assertSame('EXP/2026/0022', $pending['reference']);
        $this->assertSame(150000.0, $pending['amount']);
        $this->assertSame(27000.0, $pending['tax_amount']);
        $this->assertSame(177000.0, $pending['total_amount']);
        $this->assertSame('Pending Approval', $pending['status_label']);
        $this->assertSame('warning', $pending['status_tone']);
        $this->assertSame('Juma Khalfan', $pending['employee_name']);
        $this->assertSame('Generator Diesel Refill', $pending['title']);
        $this->assertSame(95, $pending['journal_entry_id']);

        $approved = ExpenseWorkspaceService::normalizeExpenseRow(['expense_id' => 23, 'approval_status' => 'approved']);
        $rejected = ExpenseWorkspaceService::normalizeExpenseRow(['expense_id' => 24, 'approval_status' => 'rejected']);
        $deleted  = ExpenseWorkspaceService::normalizeExpenseRow(['expense_id' => 25, 'deleted' => 1, 'approval_status' => 'approved']);

        $this->assertSame('Approved', $approved['status_label']);
        $this->assertSame('done', $approved['status_tone']);
        $this->assertSame('General', $approved['title']);
        $this->assertSame('Staff', $approved['employee_name']);

        $this->assertSame('Rejected', $rejected['status_label']);
        $this->assertSame('danger', $rejected['status_tone']);

        $this->assertSame('Deleted', $deleted['status_label']);
        $this->assertSame('cancelled', $deleted['status_tone']);
        $this->assertTrue($deleted['deleted']);
    }

    public function testNormalizeCategoryRowDefaultsMissingFields(): void
    {
        $row = ExpenseWorkspaceService::normalizeCategoryRow([
            'expense_category_id'  => '8',
            'category_name'        => '  Transport & Delivery ',
            'category_description' => ' Fuel and fleet courier ',
            'expenses_count'       => '12',
            'total_spent'          => '45210.556',
        ]);

        $this->assertSame(8, $row['expense_category_id']);
        $this->assertSame('Transport & Delivery', $row['category_name']);
        $this->assertSame('Fuel and fleet courier', $row['category_description']);
        $this->assertSame(12, $row['expenses_count']);
        $this->assertSame(45210.56, $row['total_spent']);

        $fallback = ExpenseWorkspaceService::normalizeCategoryRow([]);
        $this->assertSame(0, $fallback['expense_category_id']);
        $this->assertSame('Uncategorized', $fallback['category_name']);
        $this->assertSame('', $fallback['category_description']);
        $this->assertSame(0, $fallback['expenses_count']);
        $this->assertSame(0.0, $fallback['total_spent']);
    }
}
