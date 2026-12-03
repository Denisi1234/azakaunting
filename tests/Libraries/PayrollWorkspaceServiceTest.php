<?php

namespace Tests\Libraries;

use App\Libraries\PayrollWorkspaceService;
use CodeIgniter\Test\CIUnitTestCase;

/**
 * @internal
 */
final class PayrollWorkspaceServiceTest extends CIUnitTestCase
{
    public function testFormatPeriodLabelFormatsSameAndCrossYearRanges(): void
    {
        $this->assertSame('—', PayrollWorkspaceService::formatPeriodLabel('', ''));
        $this->assertSame('Dec 1 → Dec 31', PayrollWorkspaceService::formatPeriodLabel('2026-12-01', '2026-12-31'));
        $this->assertSame('Dec 15, 2026 → Jan 15, 2027', PayrollWorkspaceService::formatPeriodLabel('2026-12-15', '2027-01-15'));
    }

    public function testFormatRunReferenceFormatsZeroPaddedReferenceWithYear(): void
    {
        $this->assertSame('PR/2026/0007', PayrollWorkspaceService::formatRunReference(7, '2026-12-01'));
        $this->assertSame('PR/' . date('Y') . '/0000', PayrollWorkspaceService::formatRunReference(-4, ''));
    }

    public function testNormalizeRunRowMapsStatusesAndComputesTotalGross(): void
    {
        $draft = PayrollWorkspaceService::normalizeRunRow([
            'payroll_run_id'   => 12,
            'period_start'     => '2026-12-01',
            'period_end'       => '2026-12-31',
            'employees_count'  => 4,
            'total_basic'      => 2000000.0,
            'total_allowances' => 250000.0,
            'total_deductions' => 150000.0,
            'total_net'        => 2100000.0,
            'status'           => 'draft',
        ]);

        $this->assertSame('PR/2026/0012', $draft['reference']);
        $this->assertSame('Dec 1 → Dec 31', $draft['period_label']);
        $this->assertSame(2250000.0, $draft['total_gross']);
        $this->assertSame('Draft', $draft['status_label']);
        $this->assertSame('draft', $draft['status_tone']);

        $approved = PayrollWorkspaceService::normalizeRunRow(['payroll_run_id' => 13, 'status' => 'approved']);
        $paid     = PayrollWorkspaceService::normalizeRunRow(['payroll_run_id' => 14, 'status' => 'paid']);
        $canceled = PayrollWorkspaceService::normalizeRunRow(['payroll_run_id' => 15, 'status' => 'cancelled']);

        $this->assertSame('Approved', $approved['status_label']);
        $this->assertSame('ready', $approved['status_tone']);
        $this->assertSame('Paid', $paid['status_label']);
        $this->assertSame('done', $paid['status_tone']);
        $this->assertSame('Cancelled', $canceled['status_label']);
        $this->assertSame('cancelled', $canceled['status_tone']);
    }

    public function testNormalizePayslipRowComputesTotalCostAndFallbackName(): void
    {
        $named = PayrollWorkspaceService::normalizePayslipRow([
            'payroll_item_id' => 5,
            'payroll_run_id'  => 2,
            'employee_id'     => 10,
            'first_name'      => 'Amina',
            'last_name'       => 'Hassan',
            'period_start'    => '2026-12-01',
            'period_end'      => '2026-12-31',
            'basic_salary'    => 1200000.0,
            'allowances'      => 150000.0,
            'deductions'      => 100000.0,
            'status'          => 'approved',
        ]);

        $this->assertSame('Amina Hassan', $named['employee_name']);
        $this->assertSame('PR/2026/0002', $named['run_reference']);
        $this->assertSame(1350000.0, $named['total_cost']);
        $this->assertSame(1250000.0, $named['net_pay']);
        $this->assertSame('Validated', $named['status_label']);
        $this->assertSame('ready', $named['status_tone']);

        $fallback = PayrollWorkspaceService::normalizePayslipRow([
            'payroll_item_id' => 6,
            'payroll_run_id'  => 2,
            'employee_id'     => 99,
            'status'          => 'paid',
        ]);

        $this->assertSame('Employee #99', $fallback['employee_name']);
        $this->assertSame('Paid', $fallback['status_label']);
        $this->assertSame('done', $fallback['status_tone']);
    }
}
