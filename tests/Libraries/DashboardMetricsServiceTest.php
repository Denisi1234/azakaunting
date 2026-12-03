<?php

namespace Tests\Libraries;

use App\Libraries\DashboardMetricsService;
use CodeIgniter\Test\CIUnitTestCase;
use DateTimeImmutable;

/**
 * @internal
 */
final class DashboardMetricsServiceTest extends CIUnitTestCase
{
    public function testCatalogContainsAllFourBusinessSectionsAndTenDashboards(): void
    {
        $catalog = DashboardMetricsService::catalog();
        $bySlug  = DashboardMetricsService::catalogBySlug();

        $this->assertCount(4, $catalog);
        $this->assertCount(10, $bySlug);
        $this->assertArrayHasKey('sales', $bySlug);
        $this->assertArrayHasKey('products', $bySlug);
        $this->assertArrayHasKey('pos', $bySlug);
        $this->assertArrayHasKey('accounting', $bySlug);
        $this->assertArrayHasKey('invoicing', $bySlug);
        $this->assertArrayHasKey('expenses', $bySlug);
        $this->assertArrayHasKey('warehouse', $bySlug);
        $this->assertArrayHasKey('operations', $bySlug);
        $this->assertArrayHasKey('projects', $bySlug);
        $this->assertArrayHasKey('payroll', $bySlug);
    }

    public function testResolvePeriodComputesLast90DaysWithComparisonAndStepping(): void
    {
        $anchor = new DateTimeImmutable('2026-12-02');
        $curr   = DashboardMetricsService::resolvePeriod('last_90', null, null, 0, $anchor);
        $prev   = DashboardMetricsService::resolvePeriod('last_90', null, null, -1, $anchor);

        $this->assertSame('Last 90 Days', $curr['label']);
        $this->assertSame('2026-09-04 00:00:00', $curr['start']);
        $this->assertSame('2026-12-02 23:59:59', $curr['end']);
        $this->assertSame('2026-06-06 00:00:00', $curr['prevStart']);
        $this->assertSame('2026-09-03 23:59:59', $curr['prevEnd']);
        $this->assertTrue($curr['canStep']);
        $this->assertSame('2026-09-03 23:59:59', $prev['end']);
    }

    public function testResolvePeriodHandlesAllTimeAndCustomRangesSafely(): void
    {
        $allTime = DashboardMetricsService::resolvePeriod('all_time');
        $this->assertNull($allTime['start']);
        $this->assertNull($allTime['end']);
        $this->assertFalse($allTime['canStep']);

        // Reversed custom dates are normalized automatically
        $custom = DashboardMetricsService::resolvePeriod('custom', '2026-11-30', '2026-11-01');
        $this->assertSame('2026-11-01 00:00:00', $custom['start']);
        $this->assertSame('2026-11-30 23:59:59', $custom['end']);
        $this->assertSame('2026-10-02 00:00:00', $custom['prevStart']);
        $this->assertSame('2026-10-31 23:59:59', $custom['prevEnd']);
    }

    public function testCalculateDeltaAvoidsInfinityAndReportsDirectionsAccurately(): void
    {
        $growth = DashboardMetricsService::calculateDelta(150.0, 100.0);
        $drop   = DashboardMetricsService::calculateDelta(75.0, 100.0);
        $fresh  = DashboardMetricsService::calculateDelta(250.0, 0.0);
        $flat   = DashboardMetricsService::calculateDelta(0.0, 0.0);

        $this->assertSame('up', $growth['direction']);
        $this->assertSame('50.0%', $growth['label']);
        $this->assertSame('down', $drop['direction']);
        $this->assertSame('25.0%', $drop['label']);
        $this->assertSame('up', $fresh['direction']);
        $this->assertSame('New', $fresh['label']);
        $this->assertSame('flat', $flat['direction']);
    }

    public function testFormatCompactFormatsLargeAndSmallMetricsCleanly(): void
    {
        $this->assertSame('TZS 9.7M', DashboardMetricsService::formatCompact(9_695_424.0, 'TZS', true));
        $this->assertSame('TZS 45.2K', DashboardMetricsService::formatCompact(45_200.0, 'TZS', true));
        $this->assertSame('TZS 1,133', DashboardMetricsService::formatCompact(1_133.0, 'TZS', true));
        $this->assertSame('119', DashboardMetricsService::formatCompact(119.0, 'TZS', false));
    }
}
