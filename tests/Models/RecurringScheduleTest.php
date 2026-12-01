<?php

namespace Tests\Models;

use App\Models\RecurringSchedule;
use CodeIgniter\Test\CIUnitTestCase;

class RecurringScheduleTest extends CIUnitTestCase
{
    public function testCalculateNextRunDate_AcceptsMonthlyAndQuarterly(): void
    {
        $this->assertSame('2026-02-01', RecurringSchedule::calculateNextRunDate('2026-01-01', 'monthly'));
        $this->assertSame('2026-04-01', RecurringSchedule::calculateNextRunDate('2026-01-01', 'quarterly'));
    }

    public function testIsDue_RejectsFutureAndPausedSchedules(): void
    {
        $this->assertFalse(RecurringSchedule::isDue([
            'status'        => 'paused',
            'next_run_date' => '2026-01-01',
        ], '2026-01-05'));

        $this->assertFalse(RecurringSchedule::isDue([
            'status'        => 'active',
            'next_run_date' => '2026-01-10',
        ], '2026-01-05'));

        $this->assertTrue(RecurringSchedule::isDue([
            'status'        => 'active',
            'next_run_date' => '2026-01-05',
        ], '2026-01-05'));
    }
}
