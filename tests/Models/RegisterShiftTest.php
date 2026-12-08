<?php

namespace Tests\Models;

use App\Libraries\TenantContext;
use App\Models\RegisterShift;
use CodeIgniter\Database\BaseConnection;
use CodeIgniter\Test\CIUnitTestCase;
use Config\Database;

/**
 * @internal
 */
final class RegisterShiftTest extends CIUnitTestCase
{
    private BaseConnection $fixtureDb;
    private RegisterShift $shifts;

    protected function setUp(): void
    {
        parent::setUp();

        $this->fixtureDb = Database::connect(['DBDriver' => 'SQLite3', 'database' => ':memory:', 'DBPrefix' => 'pos_'], false);
        $schemas         = [
            'register_shifts' => "
                register_shift_id INTEGER PRIMARY KEY, employee_id INTEGER, location_id INTEGER,
                opened_at TEXT, opening_cash REAL, opening_note TEXT, opening_witness_id INTEGER,
                closed_at TEXT, closed_by INTEGER, closing_cash REAL, closing_note TEXT, closing_witness_id INTEGER,
                cash_variance REAL, expected_cash REAL, variance_approval_status TEXT DEFAULT 'pending',
                variance_approved_by INTEGER, variance_approved_at TEXT, active_key TEXT UNIQUE",
            'register_shift_movements' => 'register_shift_id INTEGER, employee_id INTEGER, movement_type TEXT,
                movement_category TEXT, reference_no TEXT, amount REAL, reason TEXT, created_at TEXT',
            'sales'          => 'sale_id INTEGER PRIMARY KEY, register_shift_id INTEGER, sale_status INTEGER',
            'sales_payments' => 'sale_id INTEGER, payment_type TEXT, payment_amount REAL, cash_refund REAL',
        ];

        foreach ($schemas as $table => $columns) {
            $this->fixtureDb->query("CREATE TABLE pos_{$table} ({$columns})");
        }
        $this->shifts = new RegisterShift($this->fixtureDb);
    }

    protected function tearDown(): void
    {
        $this->fixtureDb->close();

        parent::tearDown();
    }

    public function testAddMovementRejectsOtherCashiersOverdrawAndClosedShifts(): void
    {
        $shiftId = $this->shifts->openShift(7, 2, 100.0, null);
        $this->assertIsInt($shiftId);
        $this->assertFalse($this->shifts->addMovement($shiftId, 8, 'out', 1.0, 'Change'));
        $this->assertFalse($this->shifts->addMovement($shiftId, 7, 'out', 101.0, 'Deposit'));
        $this->assertTrue($this->shifts->addMovement($shiftId, 7, 'out', 20.0, 'Deposit'));
        $this->assertSame(80.0, $this->shifts->getExpectedCash($shiftId));
        $this->assertTrue($this->shifts->closeShift($shiftId, 7, 80.0, null));
        $this->assertFalse($this->shifts->addMovement($shiftId, 7, 'in', 1.0, 'Late cash'));
    }

    public function testCloseShiftRequiresOwnerAndVarianceReason(): void
    {
        $shiftId = $this->shifts->openShift(7, 2, 100.0, null);
        $this->assertIsInt($shiftId);
        $this->assertFalse($this->shifts->closeShift($shiftId, 8, 100.0, null));
        $this->assertFalse($this->shifts->closeShift($shiftId, 7, 95.0, null));
        $this->assertTrue($this->shifts->closeShift($shiftId, 7, 95.0, 'Cash counted twice'));
        $shift = $this->shifts->asArray()->find($shiftId);
        $this->assertSame(-5.0, (float) $shift['cash_variance']);
        $this->assertSame('pending', $shift['variance_approval_status']);
    }

    public function testApproveVarianceRequiresIndependentReviewerAtAllowedLocation(): void
    {
        $shiftId = $this->shifts->openShift(7, 2, 100.0, null);
        $this->assertIsInt($shiftId);
        $this->assertTrue($this->shifts->closeShift($shiftId, 7, 95.0, 'Cash counted twice'));
        $this->assertFalse($this->shifts->approveVariance($shiftId, 7, [2]));
        $this->assertFalse($this->shifts->approveVariance($shiftId, 8, [9]));
        $this->assertTrue($this->shifts->approveVariance($shiftId, 8, [2]));
        $this->assertFalse($this->shifts->approveVariance($shiftId, 9, [2]));
        $this->assertSame(8, (int) $this->shifts->asArray()->find($shiftId)['variance_approved_by']);
    }

    public function testGetActiveRejectsCrossOrganizationAccess(): void
    {
        $tenantDb = Database::connect(['DBDriver' => 'SQLite3', 'database' => ':memory:', 'DBPrefix' => 'pos_'], false);
        $tenantDb->query("CREATE TABLE pos_register_shifts (
            register_shift_id INTEGER PRIMARY KEY, organization_id INTEGER NOT NULL DEFAULT 1,
            employee_id INTEGER, location_id INTEGER, opened_at TEXT, opening_cash REAL,
            opening_note TEXT, opening_witness_id INTEGER, closed_at TEXT, closed_by INTEGER,
            closing_cash REAL, closing_note TEXT, closing_witness_id INTEGER, cash_variance REAL,
            expected_cash REAL, variance_approval_status TEXT DEFAULT 'pending',
            variance_approved_by INTEGER, variance_approved_at TEXT, active_key TEXT
        )");

        try {
            $scopedShifts = new RegisterShift($tenantDb);
            TenantContext::setOrganizationId(1);
            $shiftId = $scopedShifts->openShift(7, 2, 100.0, null);
            $this->assertIsInt($shiftId);
            $this->assertNotNull($scopedShifts->getActive(7, 2));

            TenantContext::setOrganizationId(2);
            $this->assertNull($scopedShifts->getActive(7, 2));
        } finally {
            TenantContext::setOrganizationId(null);
            $tenantDb->close();
        }
    }
}
