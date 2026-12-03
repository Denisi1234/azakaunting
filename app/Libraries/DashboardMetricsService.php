<?php

declare(strict_types=1);

namespace App\Libraries;

use CodeIgniter\Database\BaseConnection;
use Config\Database;
use DateTimeImmutable;

final class DashboardMetricsService
{
    /**
     * @return list<array{
     *     section: string,
     *     items: list<array{slug: string, label: string, defaultPeriod: string, supportsPeriod: bool, permission: string}>
     * }>
     */
    public static function catalog(): array
    {
        return [
            [
                'section' => 'SALES',
                'items'   => [
                    ['slug' => 'sales', 'label' => 'Sales', 'defaultPeriod' => 'last_90', 'supportsPeriod' => true, 'permission' => 'reports'],
                    ['slug' => 'products', 'label' => 'Product', 'defaultPeriod' => 'last_90', 'supportsPeriod' => true, 'permission' => 'reports'],
                    ['slug' => 'pos', 'label' => 'Point of Sale', 'defaultPeriod' => 'last_90', 'supportsPeriod' => true, 'permission' => 'reports'],
                ],
            ],
            [
                'section' => 'FINANCE',
                'items'   => [
                    ['slug' => 'accounting', 'label' => 'Accounting', 'defaultPeriod' => 'this_year', 'supportsPeriod' => true, 'permission' => 'reports'],
                    ['slug' => 'invoicing', 'label' => 'Invoicing', 'defaultPeriod' => 'last_90', 'supportsPeriod' => true, 'permission' => 'reports'],
                    ['slug' => 'expenses', 'label' => 'Expenses', 'defaultPeriod' => 'last_90', 'supportsPeriod' => true, 'permission' => 'reports'],
                ],
            ],
            [
                'section' => 'LOGISTICS',
                'items'   => [
                    ['slug' => 'warehouse', 'label' => 'Warehouse & Stock', 'defaultPeriod' => 'all_time', 'supportsPeriod' => false, 'permission' => 'reports'],
                    ['slug' => 'operations', 'label' => 'Operations & Progress', 'defaultPeriod' => 'all_time', 'supportsPeriod' => false, 'permission' => 'reports'],
                ],
            ],
            [
                'section' => 'PROJECTS & HR',
                'items'   => [
                    ['slug' => 'projects', 'label' => 'Projects', 'defaultPeriod' => 'all_time', 'supportsPeriod' => false, 'permission' => 'reports'],
                    ['slug' => 'payroll', 'label' => 'Payroll & HR', 'defaultPeriod' => 'this_year', 'supportsPeriod' => true, 'permission' => 'reports'],
                ],
            ],
        ];
    }

    /**
     * @return array<string, array{slug: string, label: string, section: string, defaultPeriod: string, supportsPeriod: bool, permission: string}>
     */
    public static function catalogBySlug(): array
    {
        $map = [];

        foreach (self::catalog() as $group) {
            foreach ($group['items'] as $item) {
                $item['section']    = $group['section'];
                $map[$item['slug']] = $item;
            }
        }

        return $map;
    }

    /**
     * @return list<array{group: int, key: string, label: string}>
     */
    public static function periodPresets(): array
    {
        $year     = (int) date('Y');
        $prevYear = $year - 1;

        return [
            ['group' => 1, 'key' => 'today', 'label' => 'Today'],
            ['group' => 1, 'key' => 'yesterday', 'label' => 'Yesterday'],
            ['group' => 2, 'key' => 'last_7', 'label' => 'Last 7 Days'],
            ['group' => 2, 'key' => 'last_30', 'label' => 'Last 30 Days'],
            ['group' => 2, 'key' => 'last_90', 'label' => 'Last 90 Days'],
            ['group' => 3, 'key' => 'month_to_date', 'label' => 'Month to Date'],
            ['group' => 3, 'key' => 'last_month', 'label' => 'Last Month'],
            ['group' => 3, 'key' => 'quarter_to_date', 'label' => 'Quarter to Date'],
            ['group' => 4, 'key' => 'year_to_date', 'label' => 'Year to Date'],
            ['group' => 4, 'key' => 'last_12_months', 'label' => 'Last 12 Months'],
            ['group' => 4, 'key' => 'this_year', 'label' => (string) $year],
            ['group' => 4, 'key' => 'last_year', 'label' => (string) $prevYear],
            ['group' => 5, 'key' => 'all_time', 'label' => 'All Time'],
            ['group' => 5, 'key' => 'custom', 'label' => 'Custom Range'],
        ];
    }

    /**
     * @return array{
     *     preset: string,
     *     label: string,
     *     start: string|null,
     *     end: string|null,
     *     prevStart: string|null,
     *     prevEnd: string|null,
     *     offset: int,
     *     canStep: bool,
     *     currentLabel: string,
     *     previousLabel: string
     * }
     */
    public static function resolvePeriod(
        string $preset,
        ?string $customStart = null,
        ?string $customEnd = null,
        int $offset = 0,
        ?DateTimeImmutable $now = null,
    ): array {
        $today = ($now ?? new DateTimeImmutable('today'))->setTime(0, 0, 0);

        if ($preset === 'all_time') {
            return [
                'preset'        => 'all_time',
                'label'         => 'All Time',
                'start'         => null,
                'end'           => null,
                'prevStart'     => null,
                'prevEnd'       => null,
                'offset'        => 0,
                'canStep'       => false,
                'currentLabel'  => 'All Time',
                'previousLabel' => 'Prior',
            ];
        }

        if ($preset === 'custom' && self::isIsoDate($customStart) && self::isIsoDate($customEnd)) {
            $startDate = new DateTimeImmutable((string) $customStart);
            $endDate   = new DateTimeImmutable((string) $customEnd);

            if ($endDate < $startDate) {
                [$startDate, $endDate] = [$endDate, $startDate];
            }
            $days      = max(1, (int) $startDate->diff($endDate)->days + 1);
            $prevEnd   = $startDate->modify('-1 day');
            $prevStart = $prevEnd->modify('-' . ($days - 1) . ' days');

            return [
                'preset'        => 'custom',
                'label'         => $startDate->format('M j, Y') . ' – ' . $endDate->format('M j, Y'),
                'start'         => $startDate->format('Y-m-d 00:00:00'),
                'end'           => $endDate->format('Y-m-d 23:59:59'),
                'prevStart'     => $prevStart->format('Y-m-d 00:00:00'),
                'prevEnd'       => $prevEnd->format('Y-m-d 23:59:59'),
                'offset'        => 0,
                'canStep'       => false,
                'currentLabel'  => $startDate->format('M j') . '–' . $endDate->format('M j'),
                'previousLabel' => 'Prior',
            ];
        }

        $startDate     = $today;
        $endDate       = $today;
        $prevStart     = $today;
        $prevEnd       = $today;
        $label         = 'Last 90 Days';
        $currentLabel  = 'Current';
        $previousLabel = 'Prior';

        switch ($preset) {
            case 'today':
                $target        = $today->modify(($offset >= 0 ? '+' : '') . $offset . ' days');
                $startDate     = $target;
                $endDate       = $target;
                $prevStart     = $target->modify('-1 day');
                $prevEnd       = $prevStart;
                $label         = $offset === 0 ? 'Today' : $target->format('M j, Y');
                $currentLabel  = $target->format('M j');
                $previousLabel = $prevStart->format('M j');
                break;

            case 'yesterday':
                $target        = $today->modify((-1 + $offset) . ' days');
                $startDate     = $target;
                $endDate       = $target;
                $prevStart     = $target->modify('-1 day');
                $prevEnd       = $prevStart;
                $label         = $offset === 0 ? 'Yesterday' : $target->format('M j, Y');
                $currentLabel  = $target->format('M j');
                $previousLabel = $prevStart->format('M j');
                break;

            case 'last_7':
                $endDate       = $today->modify(($offset * 7) . ' days');
                $startDate     = $endDate->modify('-6 days');
                $prevEnd       = $startDate->modify('-1 day');
                $prevStart     = $prevEnd->modify('-6 days');
                $label         = $offset === 0 ? 'Last 7 Days' : $startDate->format('M j') . ' – ' . $endDate->format('M j');
                $currentLabel  = '7 Days';
                $previousLabel = 'Prior 7d';
                break;

            case 'last_30':
                $endDate       = $today->modify(($offset * 30) . ' days');
                $startDate     = $endDate->modify('-29 days');
                $prevEnd       = $startDate->modify('-1 day');
                $prevStart     = $prevEnd->modify('-29 days');
                $label         = $offset === 0 ? 'Last 30 Days' : $startDate->format('M j') . ' – ' . $endDate->format('M j');
                $currentLabel  = '30 Days';
                $previousLabel = 'Prior 30d';
                break;

            case 'month_to_date':
                $anchor        = $today->modify('first day of this month')->modify(($offset >= 0 ? '+' : '') . $offset . ' months');
                $startDate     = $anchor;
                $endDate       = $offset === 0 ? $today : $anchor->modify('last day of this month');
                $prevStart     = $anchor->modify('-1 month');
                $prevEnd       = $prevStart->modify('last day of this month');
                $label         = $offset === 0 ? 'Month to Date' : $anchor->format('F Y');
                $currentLabel  = $anchor->format('M Y');
                $previousLabel = $prevStart->format('M Y');
                break;

            case 'last_month':
                $anchor        = $today->modify('first day of last month')->modify(($offset >= 0 ? '+' : '') . $offset . ' months');
                $startDate     = $anchor;
                $endDate       = $anchor->modify('last day of this month');
                $prevStart     = $anchor->modify('-1 month');
                $prevEnd       = $prevStart->modify('last day of this month');
                $label         = $offset === 0 ? 'Last Month' : $anchor->format('F Y');
                $currentLabel  = $anchor->format('M Y');
                $previousLabel = $prevStart->format('M Y');
                break;

            case 'quarter_to_date':
                $qMonth = (int) (floor(((int) $today->format('n') - 1) / 3) * 3) + 1;
                $anchor = (new DateTimeImmutable($today->format('Y') . '-' . sprintf('%02d', $qMonth) . '-01'))
                    ->modify(($offset * 3) . ' months');
                $startDate     = $anchor;
                $endDate       = $offset === 0 ? $today : $anchor->modify('+3 months -1 day');
                $prevStart     = $anchor->modify('-3 months');
                $prevEnd       = $anchor->modify('-1 day');
                $qNum          = (int) ceil((int) $anchor->format('n') / 3);
                $label         = $offset === 0 ? 'Quarter to Date' : sprintf('Q%d %s', $qNum, $anchor->format('Y'));
                $currentLabel  = sprintf('Q%d %s', $qNum, $anchor->format('Y'));
                $prevQNum      = (int) ceil((int) $prevStart->format('n') / 3);
                $previousLabel = sprintf('Q%d %s', $prevQNum, $prevStart->format('Y'));
                break;

            case 'year_to_date':
                $year          = (int) $today->format('Y') + $offset;
                $startDate     = new DateTimeImmutable(sprintf('%04d-01-01', $year));
                $endDate       = $offset === 0 ? $today : new DateTimeImmutable(sprintf('%04d-12-31', $year));
                $prevStart     = new DateTimeImmutable(sprintf('%04d-01-01', $year - 1));
                $prevEnd       = new DateTimeImmutable(sprintf('%04d-12-31', $year - 1));
                $label         = $offset === 0 ? 'Year to Date' : (string) $year;
                $currentLabel  = (string) $year;
                $previousLabel = (string) ($year - 1);
                break;

            case 'last_12_months':
                $endDate       = $today->modify(($offset * 12) . ' months');
                $startDate     = $endDate->modify('-12 months +1 day');
                $prevEnd       = $startDate->modify('-1 day');
                $prevStart     = $prevEnd->modify('-12 months +1 day');
                $label         = $offset === 0 ? 'Last 12 Months' : $startDate->format('M Y') . ' – ' . $endDate->format('M Y');
                $currentLabel  = '12 Mo';
                $previousLabel = 'Prior 12m';
                break;

            case 'this_year':
                $year          = (int) $today->format('Y') + $offset;
                $startDate     = new DateTimeImmutable(sprintf('%04d-01-01', $year));
                $endDate       = new DateTimeImmutable(sprintf('%04d-12-31', $year));
                $prevStart     = new DateTimeImmutable(sprintf('%04d-01-01', $year - 1));
                $prevEnd       = new DateTimeImmutable(sprintf('%04d-12-31', $year - 1));
                $label         = (string) $year;
                $currentLabel  = (string) $year;
                $previousLabel = (string) ($year - 1);
                break;

            case 'last_year':
                $year          = (int) $today->format('Y') - 1 + $offset;
                $startDate     = new DateTimeImmutable(sprintf('%04d-01-01', $year));
                $endDate       = new DateTimeImmutable(sprintf('%04d-12-31', $year));
                $prevStart     = new DateTimeImmutable(sprintf('%04d-01-01', $year - 1));
                $prevEnd       = new DateTimeImmutable(sprintf('%04d-12-31', $year - 1));
                $label         = (string) $year;
                $currentLabel  = (string) $year;
                $previousLabel = (string) ($year - 1);
                break;

            case 'last_90':
            default:
                $preset        = 'last_90';
                $endDate       = $today->modify(($offset * 90) . ' days');
                $startDate     = $endDate->modify('-89 days');
                $prevEnd       = $startDate->modify('-1 day');
                $prevStart     = $prevEnd->modify('-89 days');
                $label         = $offset === 0 ? 'Last 90 Days' : $startDate->format('M j') . ' – ' . $endDate->format('M j');
                $currentLabel  = '90 Days';
                $previousLabel = 'Prior 90d';
                break;
        }

        return [
            'preset'        => $preset,
            'label'         => $label,
            'start'         => $startDate->format('Y-m-d 00:00:00'),
            'end'           => $endDate->format('Y-m-d 23:59:59'),
            'prevStart'     => $prevStart->format('Y-m-d 00:00:00'),
            'prevEnd'       => $prevEnd->format('Y-m-d 23:59:59'),
            'offset'        => $offset,
            'canStep'       => true,
            'currentLabel'  => $currentLabel,
            'previousLabel' => $previousLabel,
        ];
    }

    /**
     * @return array{percent: float|null, label: string, direction: string}
     */
    public static function calculateDelta(float $current, float $previous): array
    {
        if (abs($previous) < 0.0001) {
            if (abs($current) < 0.0001) {
                return ['percent' => 0.0, 'label' => '0%', 'direction' => 'flat'];
            }

            return ['percent' => null, 'label' => $current > 0 ? 'New' : '-100%', 'direction' => $current > 0 ? 'up' : 'down'];
        }

        $pct = round((($current - $previous) / abs($previous)) * 100, 1);

        if (abs($pct) < 0.05) {
            return ['percent' => 0.0, 'label' => '0%', 'direction' => 'flat'];
        }

        return [
            'percent'   => $pct,
            'label'     => number_format(abs($pct), 1) . '%',
            'direction' => $pct > 0 ? 'up' : 'down',
        ];
    }

    public static function formatCompact(float $value, string $currencySymbol = '', bool $isCurrency = true): string
    {
        $sign   = $value < 0 ? '-' : '';
        $abs    = abs($value);
        $prefix = $isCurrency && $currencySymbol !== '' ? $currencySymbol . ' ' : '';

        if ($abs >= 1_000_000_000) {
            return $sign . $prefix . rtrim(rtrim(number_format($abs / 1_000_000_000, 2, '.', ''), '0'), '.') . 'B';
        }

        if ($abs >= 1_000_000) {
            return $sign . $prefix . rtrim(rtrim(number_format($abs / 1_000_000, 2, '.', ''), '0'), '.') . 'M';
        }

        if ($abs >= 10_000) {
            return $sign . $prefix . rtrim(rtrim(number_format($abs / 1_000, 1, '.', ''), '0'), '.') . 'K';
        }

        $decimals = $isCurrency ? ($abs >= 1000 ? 0 : 2) : (fmod($abs, 1.0) > 0.001 ? 1 : 0);

        return $sign . $prefix . number_format($abs, $decimals);
    }

    /**
     * @param array<string, mixed> $period
     *
     * @return array<string, mixed>
     */
    public function loadDashboard(
        string $slug,
        array $period,
        int $locationId,
        int $orgId,
        string $currencySymbol = '',
    ): array {
        $db     = Database::connect();
        $prefix = $db->getPrefix();

        return match ($slug) {
            'products'   => $this->buildProductsDashboard($db, $prefix, $period, $locationId, $orgId, $currencySymbol),
            'pos'        => $this->buildPosDashboard($db, $prefix, $period, $locationId, $orgId, $currencySymbol),
            'accounting' => $this->buildAccountingDashboard($db, $prefix, $period, $locationId, $orgId, $currencySymbol),
            'invoicing'  => $this->buildInvoicingDashboard($db, $prefix, $period, $locationId, $orgId, $currencySymbol),
            'expenses'   => $this->buildExpensesDashboard($db, $prefix, $period, $orgId, $currencySymbol),
            'warehouse'  => $this->buildWarehouseDashboard($db, $prefix, $locationId, $orgId, $currencySymbol),
            'operations' => $this->buildOperationsDashboard($db, $prefix, $orgId, $currencySymbol),
            'projects'   => $this->buildProjectsDashboard($db, $prefix, $orgId, $currencySymbol),
            'payroll'    => $this->buildPayrollDashboard($db, $prefix, $orgId, $currencySymbol),
            default      => $this->buildSalesDashboard($db, $prefix, $period, $locationId, $orgId, $currencySymbol),
        };
    }

    /**
     * @param array<string, mixed> $period
     *
     * @return array<string, mixed>
     */
    private function buildSalesDashboard(
        BaseConnection $db,
        string $prefix,
        array $period,
        int $locationId,
        int $orgId,
        string $sym,
    ): array {
        $curr  = $this->querySalesAggregate($db, $prefix, $period['start'], $period['end'], $locationId, $orgId);
        $prev  = $this->querySalesAggregate($db, $prefix, $period['prevStart'], $period['prevEnd'], $locationId, $orgId);
        $trend = $this->querySalesTrend($db, $prefix, $period['start'], $period['end'], $locationId, $orgId);

        $topProducts  = $this->queryTopProducts($db, $prefix, $period['start'], $period['end'], $locationId, $orgId, 8);
        $topCustomers = $this->queryTopCustomers($db, $prefix, $period['start'], $period['end'], $locationId, $orgId, 8);
        $topStaff     = $this->queryTopStaff($db, $prefix, $period['start'], $period['end'], $locationId, $orgId, 8);
        $payments     = $this->queryPaymentMethods($db, $prefix, $period['start'], $period['end'], $orgId, 6);

        return [
            'kpis' => [
                $this->kpi('Quotations', $curr['quotes'], $prev['quotes'], $sym, false),
                $this->kpi('Orders', $curr['orders'], $prev['orders'], $sym, false),
                $this->kpi('Revenue', $curr['revenue'], $prev['revenue'], $sym, true, 'success'),
                $this->kpi('Average Order', $curr['avg_order'], $prev['avg_order'], $sym, true),
            ],
            'mainChart' => [
                'title'    => 'Revenue Trend',
                'type'     => 'area',
                'labels'   => array_column($trend, 'label'),
                'series'   => [['name' => 'Revenue', 'data' => array_column($trend, 'revenue')]],
                'currency' => true,
            ],
            'cards' => [
                $this->rankedBarsCard('Top Products', ['Product', 'Units', 'Revenue'], $topProducts, 'items', $sym, true),
                $this->rankedBarsCard('Top Customers', ['Customer', 'Orders', 'Revenue'], $topCustomers, 'customers', $sym, true),
                $this->rankedBarsCard('Top Salespersons', ['Staff', 'Orders', 'Revenue'], $topStaff, 'employees', $sym, true),
                $this->rankedBarsCard('Payment Methods', ['Method', 'Count', 'Amount'], $payments, 'sales/manage', $sym, true),
            ],
        ];
    }

    /**
     * @param array<string, mixed> $period
     *
     * @return array<string, mixed>
     */
    private function buildProductsDashboard(
        BaseConnection $db,
        string $prefix,
        array $period,
        int $locationId,
        int $orgId,
        string $sym,
    ): array {
        $curr        = $this->querySalesAggregate($db, $prefix, $period['start'], $period['end'], $locationId, $orgId);
        $prev        = $this->querySalesAggregate($db, $prefix, $period['prevStart'], $period['prevEnd'], $locationId, $orgId);
        $topProducts = $this->queryTopProducts($db, $prefix, $period['start'], $period['end'], $locationId, $orgId, 10);
        $topCats     = $this->queryTopCategories($db, $prefix, $period['start'], $period['end'], $locationId, $orgId, 8);

        $bestSeller = $topProducts[0] ?? null;
        $bestCat    = $topCats[0] ?? null;
        $marginPct  = $curr['revenue'] > 0 ? round((($curr['revenue'] - $curr['cogs']) / $curr['revenue']) * 100, 1) : 0.0;
        $prevMargin = $prev['revenue'] > 0 ? round((($prev['revenue'] - $prev['cogs']) / $prev['revenue']) * 100, 1) : 0.0;

        return [
            'kpis' => [
                [
                    'label'     => 'Best Seller',
                    'formatted' => $bestSeller ? mb_strimwidth((string) $bestSeller['label'], 0, 18, '…') : '—',
                    'full'      => $bestSeller ? (string) $bestSeller['label'] : 'No sales yet',
                    'sub'       => $bestSeller ? number_format((float) $bestSeller['qty'], 0) . ' sold' : '0 sold',
                    'delta'     => null,
                    'tone'      => 'default',
                ],
                [
                    'label'     => 'Best Category',
                    'formatted' => $bestCat ? mb_strimwidth((string) $bestCat['label'], 0, 18, '…') : '—',
                    'full'      => $bestCat ? (string) $bestCat['label'] : 'No sales yet',
                    'sub'       => $bestCat ? number_format((float) $bestCat['qty'], 0) . ' sold' : '0 sold',
                    'delta'     => null,
                    'tone'      => 'default',
                ],
                $this->kpi('Units Sold', $curr['units'], $prev['units'], $sym, false),
                [
                    'label'     => 'Gross Margin',
                    'formatted' => number_format($marginPct, 1) . '%',
                    'full'      => number_format($marginPct, 2) . '%',
                    'sub'       => null,
                    'delta'     => self::calculateDelta($marginPct, $prevMargin),
                    'tone'      => 'success',
                ],
            ],
            'mainChart' => [
                'title'    => 'Revenue by Product',
                'type'     => 'bar',
                'labels'   => array_map(static fn (array $r): string => mb_strimwidth((string) $r['label'], 0, 14, '…'), array_slice($topProducts, 0, 8)),
                'series'   => [['name' => 'Revenue', 'data' => array_map(static fn (array $r): float => round((float) $r['total'], 2), array_slice($topProducts, 0, 8))]],
                'currency' => true,
            ],
            'cards' => [
                $this->rankedBarsCard('Top Products by Revenue', ['Product', 'Units', 'Revenue'], $topProducts, 'items', $sym, true),
                $this->rankedBarsCard('Top Categories', ['Category', 'Units', 'Revenue'], $topCats, 'items', $sym, true),
            ],
        ];
    }

    /**
     * @param array<string, mixed> $period
     *
     * @return array<string, mixed>
     */
    private function buildPosDashboard(
        BaseConnection $db,
        string $prefix,
        array $period,
        int $locationId,
        int $orgId,
        string $sym,
    ): array {
        $curr        = $this->querySalesAggregate($db, $prefix, $period['start'], $period['end'], $locationId, $orgId);
        $prev        = $this->querySalesAggregate($db, $prefix, $period['prevStart'], $period['prevEnd'], $locationId, $orgId);
        $trend       = $this->querySalesTrend($db, $prefix, $period['start'], $period['end'], $locationId, $orgId);
        $topOrders   = $this->queryRecentOrders($db, $prefix, $period['start'], $period['end'], $orgId, 10, true);
        $topStaff    = $this->queryTopStaff($db, $prefix, $period['start'], $period['end'], $locationId, $orgId, 8);
        $topProducts = $this->queryTopProducts($db, $prefix, $period['start'], $period['end'], $locationId, $orgId, 8);
        $payments    = $this->queryPaymentMethods($db, $prefix, $period['start'], $period['end'], $orgId, 6);

        $orderRows = [];

        foreach ($topOrders as $order) {
            $orderRows[] = [
                'label' => '#' . $order['sale_id'],
                'href'  => 'sales/receipt/' . $order['sale_id'],
                'cols'  => [
                    substr((string) ($order['sale_time'] ?? ''), 0, 10),
                    trim((string) ($order['staff_name'] ?? '')) ?: '—',
                    trim((string) ($order['customer_name'] ?? '')) ?: 'Walk-in',
                    self::formatMoney((float) ($order['total'] ?? 0), $sym),
                ],
            ];
        }

        return [
            'kpis' => [
                $this->kpi('Orders', $curr['orders'], $prev['orders'], $sym, false),
                $this->kpi('Revenue', $curr['revenue'], $prev['revenue'], $sym, true, 'success'),
                $this->kpi('Average Order', $curr['avg_order'], $prev['avg_order'], $sym, true),
                $this->kpi('Units Sold', $curr['units'], $prev['units'], $sym, false),
            ],
            'mainChart' => [
                'title'    => 'Orders by Period',
                'type'     => 'area',
                'labels'   => array_column($trend, 'label'),
                'series'   => [['name' => 'Orders', 'data' => array_column($trend, 'orders')]],
                'currency' => false,
            ],
            'cards' => [
                [
                    'title'   => 'Top Orders',
                    'type'    => 'table',
                    'wide'    => true,
                    'columns' => ['Order', 'Date', 'Cashier', 'Customer', 'Total'],
                    'rows'    => $orderRows,
                    'empty'   => 'No POS orders in this period.',
                ],
                $this->rankedBarsCard('Top Responsibles', ['Cashier', 'Orders', 'Revenue'], $topStaff, 'employees', $sym, true),
                $this->rankedBarsCard('Top Products', ['Product', 'Units', 'Revenue'], $topProducts, 'items', $sym, true),
                $this->rankedBarsCard('Payment Methods', ['Method', 'Count', 'Amount'], $payments, 'cashups', $sym, true),
            ],
        ];
    }

    /**
     * @param array<string, mixed> $period
     *
     * @return array<string, mixed>
     */
    private function buildAccountingDashboard(
        BaseConnection $db,
        string $prefix,
        array $period,
        int $locationId,
        int $orgId,
        string $sym,
    ): array {
        $currSales = $this->querySalesAggregate($db, $prefix, $period['start'], $period['end'], $locationId, $orgId);
        $prevSales = $this->querySalesAggregate($db, $prefix, $period['prevStart'], $period['prevEnd'], $locationId, $orgId);

        $currPaid = $this->queryPaymentsTotal($db, $prefix, $period['start'], $period['end'], $orgId);
        $prevPaid = $this->queryPaymentsTotal($db, $prefix, $period['prevStart'], $period['prevEnd'], $orgId);

        $currExp = $this->queryExpensesTotal($db, $prefix, $period['start'], $period['end'], $orgId);
        $prevExp = $this->queryExpensesTotal($db, $prefix, $period['prevStart'], $period['prevEnd'], $orgId);

        $currBills = $this->queryReceivingsTotal($db, $prefix, $period['start'], $period['end'], $orgId);
        $prevBills = $this->queryReceivingsTotal($db, $prefix, $period['prevStart'], $period['prevEnd'], $orgId);

        $receivables = max(0.0, $currSales['revenue'] - $currPaid);
        $prevRec     = max(0.0, $prevSales['revenue'] - $prevPaid);
        $payables    = $currBills;

        $currGross   = $currSales['revenue'] - $currSales['cogs'];
        $prevGross   = $prevSales['revenue'] - $prevSales['cogs'];
        $currNet     = $currGross - $currExp;
        $prevNet     = $prevGross - $prevExp;
        $currCashOut = $currExp + $currBills;
        $prevCashOut = $prevExp + $prevBills;
        $currSurplus = $currPaid - $currCashOut;
        $prevSurplus = $prevPaid - $prevCashOut;

        $currGrossMargin = $currSales['revenue'] > 0 ? round(($currGross / $currSales['revenue']) * 100, 1) : 0.0;
        $prevGrossMargin = $prevSales['revenue'] > 0 ? round(($prevGross / $prevSales['revenue']) * 100, 1) : 0.0;
        $currNetMargin   = $currSales['revenue'] > 0 ? round(($currNet / $currSales['revenue']) * 100, 1) : 0.0;
        $prevNetMargin   = $prevSales['revenue'] > 0 ? round(($prevNet / $prevSales['revenue']) * 100, 1) : 0.0;
        $currCollectPct  = $currSales['revenue'] > 0 ? round(min(100.0, ($currPaid / $currSales['revenue']) * 100), 1) : 0.0;
        $prevCollectPct  = $prevSales['revenue'] > 0 ? round(min(100.0, ($prevPaid / $prevSales['revenue']) * 100), 1) : 0.0;

        $cashFlowTrend = $this->queryCashFlowTrend($db, $prefix, $period['start'], $period['end'], $orgId);
        $invValuation  = $this->queryInventoryValuation($db, $prefix, $locationId, $orgId);

        $currCol = (string) ($period['currentLabel'] ?? 'Current');
        $prevCol = (string) ($period['previousLabel'] ?? 'Prior');

        return [
            'kpis' => [
                [
                    'label'     => 'Current Income',
                    'formatted' => self::formatCompact($currSales['revenue'], $sym, true),
                    'full'      => self::formatMoney($currSales['revenue'], $sym),
                    'sub'       => self::formatCompact($prevSales['revenue'], $sym, true) . ' last period',
                    'delta'     => null,
                    'tone'      => 'success',
                ],
                [
                    'label'     => 'Receivables',
                    'formatted' => self::formatCompact($receivables, $sym, true),
                    'full'      => self::formatMoney($receivables, $sym),
                    'sub'       => null,
                    'delta'     => self::calculateDelta($receivables, $prevRec),
                    'tone'      => $receivables > 0 ? 'warning' : 'default',
                ],
                [
                    'label'     => 'Current Expense',
                    'formatted' => self::formatCompact($currExp, $sym, true),
                    'full'      => self::formatMoney($currExp, $sym),
                    'sub'       => self::formatCompact($prevExp, $sym, true) . ' last period',
                    'delta'     => null,
                    'tone'      => 'default',
                ],
                [
                    'label'     => 'Purchases / Bills',
                    'formatted' => self::formatCompact($payables, $sym, true),
                    'full'      => self::formatMoney($payables, $sym),
                    'sub'       => null,
                    'delta'     => self::calculateDelta($payables, $prevBills),
                    'tone'      => 'default',
                ],
            ],
            'mainChart' => [
                'title'  => 'Cash In vs Cash Out',
                'type'   => 'grouped_bar',
                'labels' => array_column($cashFlowTrend, 'label'),
                'series' => [
                    ['name' => 'Cash In', 'data' => array_column($cashFlowTrend, 'in')],
                    ['name' => 'Cash Out', 'data' => array_column($cashFlowTrend, 'out')],
                ],
                'currency' => true,
            ],
            'cards' => [
                $this->comparativeCard('Cash', $currCol, $prevCol, [
                    ['Cash received', $currPaid, $prevPaid, true],
                    ['Cash spent', $currCashOut, $prevCashOut, true],
                    ['Cash surplus', $currSurplus, $prevSurplus, true],
                ], $sym),
                $this->comparativeCard('Profitability', $currCol, $prevCol, [
                    ['Income', $currSales['revenue'], $prevSales['revenue'], true],
                    ['Cost of revenue', $currSales['cogs'], $prevSales['cogs'], true],
                    ['Gross profit', $currGross, $prevGross, true],
                    ['Expenses', $currExp, $prevExp, true],
                    ['Net profit', $currNet, $prevNet, true],
                ], $sym),
                $this->comparativeCard('Performance', $currCol, $prevCol, [
                    ['Gross profit margin', $currGrossMargin, $prevGrossMargin, false],
                    ['Net profit margin', $currNetMargin, $prevNetMargin, false],
                    ['Collection rate', $currCollectPct, $prevCollectPct, false],
                ], $sym),
                $this->comparativeCard('Balance Summary', $currCol, $prevCol, [
                    ['Receivables', $receivables, $prevRec, true],
                    ['Inventory valuation', $invValuation, $invValuation, true],
                    ['Purchases / Bills', $payables, $prevBills, true],
                ], $sym),
            ],
        ];
    }

    /**
     * @param array<string, mixed> $period
     *
     * @return array<string, mixed>
     */
    private function buildInvoicingDashboard(
        BaseConnection $db,
        string $prefix,
        array $period,
        int $locationId,
        int $orgId,
        string $sym,
    ): array {
        $curr    = $this->querySalesAggregate($db, $prefix, $period['start'], $period['end'], $locationId, $orgId);
        $prev    = $this->querySalesAggregate($db, $prefix, $period['prevStart'], $period['prevEnd'], $locationId, $orgId);
        $paid    = $this->queryPaymentsTotal($db, $prefix, $period['start'], $period['end'], $orgId);
        $unpaid  = max(0.0, $curr['revenue'] - $paid);
        $collect = $curr['revenue'] > 0 ? round(min(100.0, ($paid / $curr['revenue']) * 100), 1) : 100.0;
        $dso     = $curr['revenue'] > 0 ? (int) round(($unpaid / $curr['revenue']) * 90) : 0;

        $trend        = $this->querySalesTrend($db, $prefix, $period['start'], $period['end'], $locationId, $orgId);
        $topInvoices  = $this->queryRecentOrders($db, $prefix, $period['start'], $period['end'], $orgId, 10, false);
        $topCustomers = $this->queryTopCustomers($db, $prefix, $period['start'], $period['end'], $locationId, $orgId, 8);
        $topCats      = $this->queryTopCategories($db, $prefix, $period['start'], $period['end'], $locationId, $orgId, 8);

        $invRows = [];

        foreach ($topInvoices as $inv) {
            $total   = (float) ($inv['total'] ?? 0);
            $invPaid = (float) ($inv['paid'] ?? 0);
            $status  = $invPaid >= $total && $total > 0 ? 'Paid' : ($invPaid > 0 ? 'Partial' : 'Open');
            $badge   = $status === 'Paid' ? 'success' : ($status === 'Partial' ? 'warning' : 'info');

            $invRows[] = [
                'label' => (string) ($inv['invoice_number'] ?: ('INV-' . $inv['sale_id'])),
                'href'  => 'sales/invoice/' . $inv['sale_id'],
                'badge' => ['text' => $status, 'tone' => $badge],
                'cols'  => [
                    trim((string) ($inv['customer_name'] ?? '')) ?: 'Walk-in',
                    substr((string) ($inv['sale_time'] ?? ''), 0, 10),
                    self::formatMoney($total, $sym),
                ],
            ];
        }

        return [
            'kpis' => [
                [
                    'label'     => 'Invoiced',
                    'formatted' => self::formatCompact($curr['revenue'], $sym, true),
                    'full'      => self::formatMoney($curr['revenue'], $sym),
                    'sub'       => self::formatCompact($unpaid, $sym, true) . ' unpaid',
                    'delta'     => null,
                    'tone'      => 'success',
                ],
                [
                    'label'     => 'Average Invoice',
                    'formatted' => self::formatCompact($curr['avg_order'], $sym, true),
                    'full'      => self::formatMoney($curr['avg_order'], $sym),
                    'sub'       => number_format((float) $curr['orders'], 0) . ' invoices',
                    'delta'     => null,
                    'tone'      => 'default',
                ],
                [
                    'label'     => 'Collected',
                    'formatted' => number_format($collect, 1) . '%',
                    'full'      => self::formatMoney($paid, $sym),
                    'sub'       => 'of billed total',
                    'delta'     => null,
                    'tone'      => 'default',
                ],
                [
                    'label'     => 'Est. DSO',
                    'formatted' => $dso . ' days',
                    'full'      => $dso . ' days sales outstanding',
                    'sub'       => 'receivable cycle',
                    'delta'     => null,
                    'tone'      => $dso > 45 ? 'warning' : 'default',
                ],
            ],
            'mainChart' => [
                'title'    => 'Invoiced by Period',
                'type'     => 'area',
                'labels'   => array_column($trend, 'label'),
                'series'   => [['name' => 'Invoiced', 'data' => array_column($trend, 'revenue')]],
                'currency' => true,
            ],
            'cards' => [
                [
                    'title'   => 'Top Invoices',
                    'type'    => 'table',
                    'wide'    => true,
                    'columns' => ['Reference', 'Customer', 'Date', 'Amount'],
                    'rows'    => $invRows,
                    'empty'   => 'No invoices in this period.',
                ],
                $this->rankedBarsCard('Top Customers', ['Customer', 'Invoices', 'Invoiced'], $topCustomers, 'customers', $sym, true),
                $this->rankedBarsCard('Top Categories', ['Category', 'Units', 'Invoiced'], $topCats, 'items', $sym, true),
            ],
        ];
    }

    /**
     * @param array<string, mixed> $period
     *
     * @return array<string, mixed>
     */
    private function buildExpensesDashboard(
        BaseConnection $db,
        string $prefix,
        array $period,
        int $orgId,
        string $sym,
    ): array {
        $curr       = $this->queryExpensesAggregate($db, $prefix, $period['start'], $period['end'], $orgId);
        $prev       = $this->queryExpensesAggregate($db, $prefix, $period['prevStart'], $period['prevEnd'], $orgId);
        $trend      = $this->queryExpensesTrend($db, $prefix, $period['start'], $period['end'], $orgId);
        $topCats    = $this->queryTopExpenseCategories($db, $prefix, $period['start'], $period['end'], $orgId, 10);
        $topEntries = $this->queryTopExpenses($db, $prefix, $period['start'], $period['end'], $orgId, 10);

        return [
            'kpis' => [
                $this->kpi('Total Expenses', $curr['total'], $prev['total'], $sym, true, 'warning'),
                $this->kpi('Entries', $curr['count'], $prev['count'], $sym, false),
                $this->kpi('Average Expense', $curr['avg'], $prev['avg'], $sym, true),
                $this->kpi('Tax Included', $curr['tax'], $prev['tax'], $sym, true),
            ],
            'mainChart' => [
                'title'    => 'Expenses by Period',
                'type'     => 'bar',
                'labels'   => array_column($trend, 'label'),
                'series'   => [['name' => 'Expenses', 'data' => array_column($trend, 'total')]],
                'currency' => true,
            ],
            'cards' => [
                $this->rankedBarsCard('Top Expense Categories', ['Category', 'Count', 'Total'], $topCats, 'expenses_categories', $sym, true),
                $this->rankedBarsCard('Top Expenses', ['Supplier / Description', 'Category', 'Amount'], $topEntries, 'expenses', $sym, true),
            ],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function buildWarehouseDashboard(
        BaseConnection $db,
        string $prefix,
        int $locationId,
        int $orgId,
        string $sym,
    ): array {
        $hasOrg = $db->fieldExists('organization_id', 'items');
        $orgSql = $hasOrg ? ' AND i.organization_id = ?' : '';
        $binds  = $hasOrg ? [$orgId] : [];
        $locSql = '';

        if ($locationId > 0) {
            $locSql  = ' AND iq.location_id = ?';
            $binds[] = $locationId;
        }

        $summaryRow = $db->query(
            "SELECT
                COUNT(DISTINCT i.item_id) AS sku_count,
                COALESCE(SUM(iq.quantity), 0) AS total_qty,
                COALESCE(SUM(iq.quantity * i.cost_price), 0) AS stock_value
             FROM {$prefix}items i
             LEFT JOIN {$prefix}item_quantities iq ON iq.item_id = i.item_id{$locSql}
             WHERE i.deleted = 0 AND i.stock_type = 0{$orgSql}",
            $binds,
        )->getRowArray();

        $lowStockRows = $db->query(
            "SELECT i.item_id, i.name, i.item_number, i.reorder_level, COALESCE(SUM(iq.quantity), 0) AS current_qty
             FROM {$prefix}items i
             LEFT JOIN {$prefix}item_quantities iq ON iq.item_id = i.item_id{$locSql}
             WHERE i.deleted = 0 AND i.stock_type = 0{$orgSql}
             GROUP BY i.item_id, i.name, i.item_number, i.reorder_level
             HAVING current_qty <= i.reorder_level
             ORDER BY current_qty ASC
             LIMIT 12",
            $binds,
        )->getResultArray();

        $byCategory = $db->query(
            "SELECT COALESCE(NULLIF(TRIM(i.category), ''), 'Uncategorized') AS label,
                    COALESCE(SUM(iq.quantity), 0) AS qty,
                    COALESCE(SUM(iq.quantity * i.cost_price), 0) AS total
             FROM {$prefix}items i
             LEFT JOIN {$prefix}item_quantities iq ON iq.item_id = i.item_id{$locSql}
             WHERE i.deleted = 0 AND i.stock_type = 0{$orgSql}
             GROUP BY label
             ORDER BY total DESC
             LIMIT 8",
            $binds,
        )->getResultArray();

        $topStocked = $db->query(
            "SELECT i.name AS label,
                    COALESCE(SUM(iq.quantity), 0) AS qty,
                    COALESCE(SUM(iq.quantity * i.cost_price), 0) AS total
             FROM {$prefix}items i
             LEFT JOIN {$prefix}item_quantities iq ON iq.item_id = i.item_id{$locSql}
             WHERE i.deleted = 0 AND i.stock_type = 0{$orgSql}
             GROUP BY i.item_id, i.name
             ORDER BY total DESC
             LIMIT 8",
            $binds,
        )->getResultArray();

        $lowRows = [];

        foreach ($lowStockRows as $row) {
            $qty       = (float) ($row['current_qty'] ?? 0);
            $lowRows[] = [
                'label' => (string) $row['name'],
                'href'  => 'items',
                'badge' => ['text' => $qty <= 0 ? 'Out' : 'Low', 'tone' => $qty <= 0 ? 'danger' : 'warning'],
                'cols'  => [
                    number_format($qty, 1),
                    number_format((float) ($row['reorder_level'] ?? 0), 1),
                ],
            ];
        }

        $skuCount   = (float) ($summaryRow['sku_count'] ?? 0);
        $totalQty   = (float) ($summaryRow['total_qty'] ?? 0);
        $stockValue = (float) ($summaryRow['stock_value'] ?? 0);
        $lowCount   = (float) count($lowStockRows);

        return [
            'kpis' => [
                [
                    'label'     => 'Stock Value',
                    'formatted' => self::formatCompact($stockValue, $sym, true),
                    'full'      => self::formatMoney($stockValue, $sym),
                    'sub'       => number_format($skuCount, 0) . ' tracked SKUs',
                    'delta'     => null,
                    'tone'      => 'success',
                ],
                [
                    'label'     => 'Units On Hand',
                    'formatted' => self::formatCompact($totalQty, $sym, false),
                    'full'      => number_format($totalQty, 2),
                    'sub'       => 'available stock',
                    'delta'     => null,
                    'tone'      => 'default',
                ],
                [
                    'label'     => 'Low / Out of Stock',
                    'formatted' => number_format($lowCount, 0),
                    'full'      => $lowCount . ' items at or below reorder level',
                    'sub'       => 'needs replenishment',
                    'delta'     => null,
                    'tone'      => $lowCount > 0 ? 'danger' : 'success',
                ],
                [
                    'label'     => 'Active Categories',
                    'formatted' => number_format((float) count($byCategory), 0),
                    'full'      => count($byCategory) . ' stock categories',
                    'sub'       => 'stocked groups',
                    'delta'     => null,
                    'tone'      => 'default',
                ],
            ],
            'mainChart' => [
                'title'    => 'Inventory Value by Category',
                'type'     => 'bar',
                'labels'   => array_map(static fn (array $r): string => mb_strimwidth((string) $r['label'], 0, 14, '…'), $byCategory),
                'series'   => [['name' => 'Stock Value', 'data' => array_map(static fn (array $r): float => round((float) $r['total'], 2), $byCategory)]],
                'currency' => true,
            ],
            'cards' => [
                [
                    'title'   => 'Low Stock Alerts',
                    'type'    => 'table',
                    'columns' => ['Item', 'On Hand', 'Reorder'],
                    'rows'    => $lowRows,
                    'empty'   => 'All inventory items are above reorder levels.',
                ],
                $this->rankedBarsCard('Top Stocked Products', ['Product', 'On Hand', 'Value'], $topStocked, 'items', $sym, true),
            ],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function buildOperationsDashboard(
        BaseConnection $db,
        string $prefix,
        int $orgId,
        string $sym,
    ): array {
        $openPOs = [];

        if ($db->tableExists('purchase_orders')) {
            $hasTotal = $db->fieldExists('total_amount', 'purchase_orders');
            $hasOrg   = $db->fieldExists('organization_id', 'purchase_orders');
            $builder  = $db->table('purchase_orders AS po')
                ->select('po.purchase_order_id, po.order_number, po.order_date, po.status, s.company_name AS supplier_name' . ($hasTotal ? ', po.total_amount' : ''))
                ->join('suppliers AS s', 's.person_id = po.supplier_id', 'left')
                ->whereNotIn('po.status', ['received', 'fully_received', 'cancelled', 'rejected']);

            if ($hasOrg) {
                $builder->where('po.organization_id', $orgId);
            }
            $openPOs = $builder->orderBy('po.purchase_order_id', 'DESC')->limit(12)->get()->getResultArray();
        }

        $activeProjects = [];

        if ($db->tableExists('projects')) {
            $builder = $db->table('projects')->where('deleted', 0)->where('status', 'active');

            if ($db->fieldExists('organization_id', 'projects')) {
                $builder->where('organization_id', $orgId);
            }
            $activeProjects = $builder->orderBy('end_date', 'ASC')->limit(12)->get()->getResultArray();
        }

        $hasItemOrg = $db->fieldExists('organization_id', 'items');
        $lowCount   = (int) ($db->query(
            "SELECT COUNT(*) AS cnt FROM (
                SELECT i.item_id
                FROM {$prefix}items i
                LEFT JOIN {$prefix}item_quantities iq ON iq.item_id = i.item_id
                WHERE i.deleted = 0 AND i.stock_type = 0" . ($hasItemOrg ? ' AND i.organization_id = ?' : '') . '
                GROUP BY i.item_id, i.reorder_level
                HAVING COALESCE(SUM(iq.quantity), 0) <= i.reorder_level
            ) t',
            $hasItemOrg ? [$orgId] : [],
        )->getRowArray()['cnt'] ?? 0);

        $poRows = [];

        foreach ($openPOs as $po) {
            $poRows[] = [
                'label' => (string) ($po['order_number'] ?? ('PO-' . $po['purchase_order_id'])),
                'href'  => 'purchase_orders',
                'badge' => ['text' => ucfirst(str_replace('_', ' ', (string) ($po['status'] ?? 'open'))), 'tone' => 'warning'],
                'cols'  => [
                    (string) ($po['supplier_name'] ?: '—'),
                    (string) ($po['order_date'] ?? ''),
                    self::formatMoney((float) ($po['total_amount'] ?? 0), $sym),
                ],
            ];
        }

        $projRows = [];

        foreach ($activeProjects as $proj) {
            $projRows[] = [
                'label' => (string) ($proj['project_name'] ?? ('Project #' . $proj['project_id'])),
                'href'  => 'projects/view/' . $proj['project_id'],
                'cols'  => [
                    (string) ($proj['end_date'] ?: 'No due date'),
                    self::formatMoney((float) ($proj['budget_amount'] ?? 0), $sym),
                ],
            ];
        }

        return [
            'kpis' => [
                [
                    'label'     => 'Open Purchase Orders',
                    'formatted' => (string) count($openPOs),
                    'full'      => count($openPOs) . ' pending purchase orders',
                    'sub'       => 'awaiting receipt',
                    'delta'     => null,
                    'tone'      => count($openPOs) > 0 ? 'warning' : 'default',
                ],
                [
                    'label'     => 'Low Stock Alerts',
                    'formatted' => (string) $lowCount,
                    'full'      => $lowCount . ' items below reorder point',
                    'sub'       => 'reorder required',
                    'delta'     => null,
                    'tone'      => $lowCount > 0 ? 'danger' : 'success',
                ],
                [
                    'label'     => 'Active Projects',
                    'formatted' => (string) count($activeProjects),
                    'full'      => count($activeProjects) . ' active projects',
                    'sub'       => 'in progress',
                    'delta'     => null,
                    'tone'      => 'default',
                ],
                [
                    'label'     => 'Total Workload Items',
                    'formatted' => (string) (count($openPOs) + $lowCount + count($activeProjects)),
                    'full'      => 'Combined open operational items',
                    'sub'       => 'attention queue',
                    'delta'     => null,
                    'tone'      => 'default',
                ],
            ],
            'mainChart' => [
                'title'    => 'Operational Workload Distribution',
                'type'     => 'bar',
                'labels'   => ['Open POs', 'Low Stock', 'Active Projects'],
                'series'   => [['name' => 'Count', 'data' => [count($openPOs), $lowCount, count($activeProjects)]]],
                'currency' => false,
            ],
            'cards' => [
                [
                    'title'   => 'Open Purchase Orders',
                    'type'    => 'table',
                    'columns' => ['PO #', 'Supplier', 'Date', 'Total'],
                    'rows'    => $poRows,
                    'empty'   => 'No open purchase orders.',
                ],
                [
                    'title'   => 'Active Projects',
                    'type'    => 'table',
                    'columns' => ['Project', 'Due Date', 'Budget'],
                    'rows'    => $projRows,
                    'empty'   => 'No active projects.',
                ],
            ],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function buildProjectsDashboard(
        BaseConnection $db,
        string $prefix,
        int $orgId,
        string $sym,
    ): array {
        $projects    = [];
        $totalBudget = 0.0;
        $totalSpend  = 0.0;
        $activeCount = 0;

        if ($db->tableExists('projects')) {
            $builder = $db->table('projects AS p')
                ->select('p.*, CONCAT(e.first_name, " ", e.last_name) AS manager_name')
                ->join('people AS e', 'e.person_id = p.employee_id', 'left')
                ->where('p.deleted', 0);

            if ($db->fieldExists('organization_id', 'projects')) {
                $builder->where('p.organization_id', $orgId);
            }
            $projects = $builder->orderBy('p.project_id', 'DESC')->limit(20)->get()->getResultArray();

            $laborByProj = [];

            if ($db->tableExists('project_timesheets')) {
                foreach ($db->table('project_timesheets')->select('project_id, SUM(hours * hourly_rate) AS cost', false)->groupBy('project_id')->get()->getResultArray() as $r) {
                    $laborByProj[(int) $r['project_id']] = (float) ($r['cost'] ?? 0);
                }
            }

            $expByProj = [];

            if ($db->tableExists('expenses') && $db->fieldExists('project_id', 'expenses')) {
                foreach ($db->table('expenses')->select('project_id, SUM(amount) AS total', false)->where('deleted', 0)->where('project_id !=', null)->groupBy('project_id')->get()->getResultArray() as $r) {
                    $expByProj[(int) $r['project_id']] = (float) ($r['total'] ?? 0);
                }
            }

            foreach ($projects as &$proj) {
                $pid           = (int) $proj['project_id'];
                $budget        = (float) ($proj['budget_amount'] ?? 0);
                $spend         = ($laborByProj[$pid] ?? 0.0) + ($expByProj[$pid] ?? 0.0);
                $proj['spend'] = $spend;
                $proj['burn']  = $budget > 0 ? round(($spend / $budget) * 100, 1) : 0.0;
                $totalBudget += $budget;
                $totalSpend += $spend;

                if (($proj['status'] ?? '') === 'active') {
                    $activeCount++;
                }
            }
            unset($proj);
        }

        $burnPct = $totalBudget > 0 ? round(($totalSpend / $totalBudget) * 100, 1) : 0.0;
        $topProj = array_slice($projects, 0, 8);

        $rows = [];

        foreach ($projects as $p) {
            $status = (string) ($p['status'] ?? 'active');
            $tone   = $status === 'active' ? 'info' : ($status === 'completed' ? 'success' : 'warning');
            $rows[] = [
                'label'  => (string) ($p['project_name'] ?? ('Project #' . $p['project_id'])),
                'href'   => 'projects/view/' . $p['project_id'],
                'barPct' => (int) min(100, max(0, round((float) $p['burn']))),
                'badge'  => ['text' => ucfirst(str_replace('_', ' ', $status)), 'tone' => $tone],
                'cols'   => [
                    self::formatMoney((float) ($p['budget_amount'] ?? 0), $sym),
                    self::formatMoney((float) ($p['spend'] ?? 0), $sym),
                    number_format((float) $p['burn'], 1) . '%',
                ],
            ];
        }

        return [
            'kpis' => [
                [
                    'label'     => 'Active Projects',
                    'formatted' => $activeCount . ' / ' . count($projects),
                    'full'      => $activeCount . ' active out of ' . count($projects),
                    'sub'       => 'portfolio count',
                    'delta'     => null,
                    'tone'      => 'default',
                ],
                [
                    'label'     => 'Total Budget',
                    'formatted' => self::formatCompact($totalBudget, $sym, true),
                    'full'      => self::formatMoney($totalBudget, $sym),
                    'sub'       => 'allocated',
                    'delta'     => null,
                    'tone'      => 'default',
                ],
                [
                    'label'     => 'Actual Spend',
                    'formatted' => self::formatCompact($totalSpend, $sym, true),
                    'full'      => self::formatMoney($totalSpend, $sym),
                    'sub'       => 'labor + expenses',
                    'delta'     => null,
                    'tone'      => 'default',
                ],
                [
                    'label'     => 'Portfolio Burn',
                    'formatted' => number_format($burnPct, 1) . '%',
                    'full'      => number_format($burnPct, 2) . '% budget utilized',
                    'sub'       => 'budget utilization',
                    'delta'     => null,
                    'tone'      => $burnPct > 90 ? 'danger' : 'success',
                ],
            ],
            'mainChart' => [
                'title'  => 'Project Budget vs Actual Spend',
                'type'   => 'grouped_bar',
                'labels' => array_map(static fn (array $r): string => mb_strimwidth((string) ($r['project_name'] ?? ''), 0, 14, '…'), $topProj),
                'series' => [
                    ['name' => 'Budget', 'data' => array_map(static fn (array $r): float => round((float) ($r['budget_amount'] ?? 0), 2), $topProj)],
                    ['name' => 'Spend', 'data' => array_map(static fn (array $r): float => round((float) ($r['spend'] ?? 0), 2), $topProj)],
                ],
                'currency' => true,
            ],
            'cards' => [
                [
                    'title'   => 'Projects Portfolio',
                    'type'    => 'ranked_bars',
                    'wide'    => true,
                    'columns' => ['Project', 'Budget', 'Spend', 'Burn'],
                    'rows'    => $rows,
                    'empty'   => 'No projects recorded yet.',
                ],
            ],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function buildPayrollDashboard(
        BaseConnection $db,
        string $prefix,
        int $orgId,
        string $sym,
    ): array {
        $empBuilder = $db->table('employees AS e')
            ->select('e.person_id, e.username, p.first_name, p.last_name, p.email, p.phone_number')
            ->join('people AS p', 'p.person_id = e.person_id', 'inner')
            ->where('e.deleted', 0);

        if ($db->fieldExists('organization_id', 'employees')) {
            $empBuilder->where('e.organization_id', $orgId);
        }
        $employees = $empBuilder->orderBy('p.first_name', 'ASC')->limit(25)->get()->getResultArray();

        $runs       = [];
        $totalGross = 0.0;
        $totalNet   = 0.0;

        if ($db->tableExists('payroll_runs')) {
            $runBuilder = $db->table('payroll_runs');

            if ($db->fieldExists('organization_id', 'payroll_runs')) {
                $runBuilder->where('organization_id', $orgId);
            }
            $runs = $runBuilder->orderBy('payroll_run_id', 'DESC')->limit(12)->get()->getResultArray();

            foreach ($runs as $run) {
                $totalGross += (float) ($run['total_gross'] ?? 0);
                $totalNet += (float) ($run['total_net'] ?? 0);
            }
        }

        $empCount   = count($employees);
        $avgNet     = count($runs) > 0 && $empCount > 0 ? $totalNet / max(1, count($runs)) / $empCount : 0.0;
        $recentRuns = array_reverse(array_slice($runs, 0, 8));

        $empRows = [];

        foreach ($employees as $emp) {
            $empRows[] = [
                'label' => trim((string) ($emp['first_name'] . ' ' . $emp['last_name'])),
                'href'  => 'employees',
                'cols'  => [
                    (string) ($emp['username'] ?? '—'),
                    (string) ($emp['email'] ?: '—'),
                    (string) ($emp['phone_number'] ?: '—'),
                ],
            ];
        }

        return [
            'kpis' => [
                [
                    'label'     => 'Active Employees',
                    'formatted' => (string) $empCount,
                    'full'      => $empCount . ' active staff',
                    'sub'       => 'headcount',
                    'delta'     => null,
                    'tone'      => 'default',
                ],
                [
                    'label'     => 'Total Net Wage',
                    'formatted' => self::formatCompact($totalNet, $sym, true),
                    'full'      => self::formatMoney($totalNet, $sym),
                    'sub'       => count($runs) . ' payroll runs',
                    'delta'     => null,
                    'tone'      => 'success',
                ],
                [
                    'label'     => 'Total Gross Wage',
                    'formatted' => self::formatCompact($totalGross, $sym, true),
                    'full'      => self::formatMoney($totalGross, $sym),
                    'sub'       => 'before deductions',
                    'delta'     => null,
                    'tone'      => 'default',
                ],
                [
                    'label'     => 'Avg Net / Staff',
                    'formatted' => self::formatCompact($avgNet, $sym, true),
                    'full'      => self::formatMoney($avgNet, $sym),
                    'sub'       => 'per payroll run',
                    'delta'     => null,
                    'tone'      => 'default',
                ],
            ],
            'mainChart' => [
                'title'  => 'Payroll Runs: Gross vs Net Wage',
                'type'   => 'grouped_bar',
                'labels' => array_map(static fn (array $r): string => (string) ($r['pay_period'] ?? $r['period_label'] ?? ('Run #' . ($r['payroll_run_id'] ?? ''))), $recentRuns),
                'series' => [
                    ['name' => 'Gross', 'data' => array_map(static fn (array $r): float => round((float) ($r['total_gross'] ?? 0), 2), $recentRuns)],
                    ['name' => 'Net', 'data' => array_map(static fn (array $r): float => round((float) ($r['total_net'] ?? 0), 2), $recentRuns)],
                ],
                'currency' => true,
            ],
            'cards' => [
                [
                    'title'   => 'Staff Directory',
                    'type'    => 'table',
                    'wide'    => true,
                    'columns' => ['Employee', 'Username', 'Email', 'Phone'],
                    'rows'    => $empRows,
                    'empty'   => 'No active employees found.',
                ],
            ],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function kpi(
        string $label,
        float $current,
        float $previous,
        string $sym,
        bool $isCurrency,
        string $tone = 'default',
    ): array {
        return [
            'label'     => $label,
            'formatted' => self::formatCompact($current, $sym, $isCurrency),
            'full'      => $isCurrency ? self::formatMoney($current, $sym) : number_format($current, 0),
            'sub'       => null,
            'delta'     => self::calculateDelta($current, $previous),
            'tone'      => $tone,
        ];
    }

    /**
     * @param list<string>               $columns
     * @param list<array<string, mixed>> $rawRows
     *
     * @return array<string, mixed>
     */
    private function rankedBarsCard(
        string $title,
        array $columns,
        array $rawRows,
        string $linkPath,
        string $sym,
        bool $formatSecondAsMoney,
    ): array {
        $maxVal = 0.0;

        foreach ($rawRows as $r) {
            $maxVal = max($maxVal, (float) ($r['total'] ?? 0));
        }

        $rows = [];

        foreach ($rawRows as $r) {
            $val    = (float) ($r['total'] ?? 0);
            $barPct = $maxVal > 0 ? (int) max(6, round(($val / $maxVal) * 100)) : 0;
            $midCol = isset($r['sub'])
                ? (string) $r['sub']
                : number_format((float) ($r['qty'] ?? 0), 0);

            $rows[] = [
                'label'  => (string) ($r['label'] ?: '—'),
                'href'   => $linkPath,
                'barPct' => $barPct,
                'cols'   => [
                    $midCol,
                    $formatSecondAsMoney ? self::formatMoney($val, $sym) : number_format($val, 0),
                ],
            ];
        }

        return [
            'title'   => $title,
            'type'    => 'ranked_bars',
            'columns' => $columns,
            'rows'    => $rows,
            'empty'   => 'No records found in this period.',
        ];
    }

    /**
     * @param list<array{0: string, 1: float, 2: float, 3: bool}> $items
     *
     * @return array<string, mixed>
     */
    private function comparativeCard(string $title, string $currCol, string $prevCol, array $items, string $sym): array
    {
        $rows = [];

        foreach ($items as [$label, $curr, $prev, $isCurrency]) {
            $delta  = self::calculateDelta($curr, $prev);
            $rows[] = [
                'label'     => $label,
                'curr'      => $isCurrency ? self::formatMoney($curr, $sym) : number_format($curr, 1) . '%',
                'prev'      => $isCurrency ? self::formatMoney($prev, $sym) : number_format($prev, 1) . '%',
                'delta'     => $delta['label'],
                'direction' => $delta['direction'],
            ];
        }

        return [
            'title'   => $title,
            'type'    => 'comparative',
            'columns' => ['', $currCol, $prevCol, 'Δ'],
            'rows'    => $rows,
        ];
    }

    /**
     * @return array{orders: float, quotes: float, revenue: float, cogs: float, units: float, avg_order: float}
     */
    private function querySalesAggregate(
        BaseConnection $db,
        string $prefix,
        ?string $start,
        ?string $end,
        int $locationId,
        int $orgId,
    ): array {
        $hasOrg = $db->fieldExists('organization_id', 'sales');
        $where  = 'WHERE s.sale_status = 0';
        $binds  = [];

        if ($hasOrg) {
            $where .= ' AND s.organization_id = ?';
            $binds[] = $orgId;
        }

        if ($start !== null && $end !== null) {
            $where .= ' AND s.sale_time BETWEEN ? AND ?';
            $binds[] = $start;
            $binds[] = $end;
        }

        if ($locationId > 0) {
            $where .= ' AND si.item_location = ?';
            $binds[] = $locationId;
        }

        $row = $db->query(
            "SELECT
                COUNT(DISTINCT s.sale_id) AS orders,
                COALESCE(SUM(si.quantity_purchased), 0) AS units,
                COALESCE(SUM(
                    CASE
                        WHEN si.discount_type = 0 THEN si.quantity_purchased * si.item_unit_price * (1 - si.discount / 100)
                        ELSE si.quantity_purchased * si.item_unit_price - si.discount
                    END
                ), 0) AS revenue,
                COALESCE(SUM(si.quantity_purchased * si.item_cost_price), 0) AS cogs
             FROM {$prefix}sales s
             INNER JOIN {$prefix}sales_items si ON si.sale_id = s.sale_id
             {$where}",
            $binds,
        )->getRowArray();

        $quoteWhere = 'WHERE s.sale_status = 1';
        $quoteBinds = [];

        if ($hasOrg) {
            $quoteWhere .= ' AND s.organization_id = ?';
            $quoteBinds[] = $orgId;
        }

        if ($start !== null && $end !== null) {
            $quoteWhere .= ' AND s.sale_time BETWEEN ? AND ?';
            $quoteBinds[] = $start;
            $quoteBinds[] = $end;
        }
        $quoteRow = $db->query("SELECT COUNT(*) AS cnt FROM {$prefix}sales s {$quoteWhere}", $quoteBinds)->getRowArray();

        $orders  = (float) ($row['orders'] ?? 0);
        $revenue = (float) ($row['revenue'] ?? 0);

        return [
            'orders'    => $orders,
            'quotes'    => (float) ($quoteRow['cnt'] ?? 0),
            'revenue'   => $revenue,
            'cogs'      => (float) ($row['cogs'] ?? 0),
            'units'     => (float) ($row['units'] ?? 0),
            'avg_order' => $orders > 0 ? $revenue / $orders : 0.0,
        ];
    }

    /**
     * @return list<array{label: string, revenue: float, orders: int}>
     */
    private function querySalesTrend(
        BaseConnection $db,
        string $prefix,
        ?string $start,
        ?string $end,
        int $locationId,
        int $orgId,
    ): array {
        $useDaily = false;

        if ($start !== null && $end !== null) {
            $days     = (new DateTimeImmutable($start))->diff(new DateTimeImmutable($end))->days;
            $useDaily = $days <= 35;
        }

        $groupExpr = $useDaily ? "DATE_FORMAT(s.sale_time, '%Y-%m-%d')" : "DATE_FORMAT(s.sale_time, '%Y-%m')";
        $hasOrg    = $db->fieldExists('organization_id', 'sales');
        $where     = 'WHERE s.sale_status = 0';
        $binds     = [];

        if ($hasOrg) {
            $where .= ' AND s.organization_id = ?';
            $binds[] = $orgId;
        }

        if ($start !== null && $end !== null) {
            $where .= ' AND s.sale_time BETWEEN ? AND ?';
            $binds[] = $start;
            $binds[] = $end;
        }

        if ($locationId > 0) {
            $where .= ' AND si.item_location = ?';
            $binds[] = $locationId;
        }

        $rows = $db->query(
            "SELECT {$groupExpr} AS bucket,
                    COUNT(DISTINCT s.sale_id) AS orders,
                    COALESCE(SUM(
                        CASE
                            WHEN si.discount_type = 0 THEN si.quantity_purchased * si.item_unit_price * (1 - si.discount / 100)
                            ELSE si.quantity_purchased * si.item_unit_price - si.discount
                        END
                    ), 0) AS revenue
             FROM {$prefix}sales s
             INNER JOIN {$prefix}sales_items si ON si.sale_id = s.sale_id
             {$where}
             GROUP BY bucket
             ORDER BY bucket ASC
             LIMIT 18",
            $binds,
        )->getResultArray();

        $result = [];

        foreach ($rows as $r) {
            $bucket   = (string) ($r['bucket'] ?? '');
            $ts       = strtotime($useDaily ? $bucket : ($bucket . '-01'));
            $result[] = [
                'label'   => $ts ? date($useDaily ? 'M j' : 'M Y', $ts) : $bucket,
                'revenue' => round((float) ($r['revenue'] ?? 0), 2),
                'orders'  => (int) ($r['orders'] ?? 0),
            ];
        }

        return $result;
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function queryTopProducts(
        BaseConnection $db,
        string $prefix,
        ?string $start,
        ?string $end,
        int $locationId,
        int $orgId,
        int $limit,
    ): array {
        $hasOrg = $db->fieldExists('organization_id', 'sales');
        $where  = 'WHERE s.sale_status = 0';
        $binds  = [];

        if ($hasOrg) {
            $where .= ' AND s.organization_id = ?';
            $binds[] = $orgId;
        }

        if ($start !== null && $end !== null) {
            $where .= ' AND s.sale_time BETWEEN ? AND ?';
            $binds[] = $start;
            $binds[] = $end;
        }

        if ($locationId > 0) {
            $where .= ' AND si.item_location = ?';
            $binds[] = $locationId;
        }

        return $db->query(
            "SELECT i.name AS label,
                    COALESCE(SUM(si.quantity_purchased), 0) AS qty,
                    COALESCE(SUM(
                        CASE
                            WHEN si.discount_type = 0 THEN si.quantity_purchased * si.item_unit_price * (1 - si.discount / 100)
                            ELSE si.quantity_purchased * si.item_unit_price - si.discount
                        END
                    ), 0) AS total
             FROM {$prefix}sales_items si
             INNER JOIN {$prefix}sales s ON s.sale_id = si.sale_id
             INNER JOIN {$prefix}items i ON i.item_id = si.item_id
             {$where}
             GROUP BY i.item_id, i.name
             ORDER BY total DESC
             LIMIT {$limit}",
            $binds,
        )->getResultArray();
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function queryTopCategories(
        BaseConnection $db,
        string $prefix,
        ?string $start,
        ?string $end,
        int $locationId,
        int $orgId,
        int $limit,
    ): array {
        $hasOrg = $db->fieldExists('organization_id', 'sales');
        $where  = 'WHERE s.sale_status = 0';
        $binds  = [];

        if ($hasOrg) {
            $where .= ' AND s.organization_id = ?';
            $binds[] = $orgId;
        }

        if ($start !== null && $end !== null) {
            $where .= ' AND s.sale_time BETWEEN ? AND ?';
            $binds[] = $start;
            $binds[] = $end;
        }

        if ($locationId > 0) {
            $where .= ' AND si.item_location = ?';
            $binds[] = $locationId;
        }

        return $db->query(
            "SELECT COALESCE(NULLIF(TRIM(i.category), ''), 'General') AS label,
                    COALESCE(SUM(si.quantity_purchased), 0) AS qty,
                    COALESCE(SUM(
                        CASE
                            WHEN si.discount_type = 0 THEN si.quantity_purchased * si.item_unit_price * (1 - si.discount / 100)
                            ELSE si.quantity_purchased * si.item_unit_price - si.discount
                        END
                    ), 0) AS total
             FROM {$prefix}sales_items si
             INNER JOIN {$prefix}sales s ON s.sale_id = si.sale_id
             INNER JOIN {$prefix}items i ON i.item_id = si.item_id
             {$where}
             GROUP BY label
             ORDER BY total DESC
             LIMIT {$limit}",
            $binds,
        )->getResultArray();
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function queryTopCustomers(
        BaseConnection $db,
        string $prefix,
        ?string $start,
        ?string $end,
        int $locationId,
        int $orgId,
        int $limit,
    ): array {
        $hasOrg = $db->fieldExists('organization_id', 'sales');
        $where  = 'WHERE s.sale_status = 0';
        $binds  = [];

        if ($hasOrg) {
            $where .= ' AND s.organization_id = ?';
            $binds[] = $orgId;
        }

        if ($start !== null && $end !== null) {
            $where .= ' AND s.sale_time BETWEEN ? AND ?';
            $binds[] = $start;
            $binds[] = $end;
        }

        if ($locationId > 0) {
            $where .= ' AND si.item_location = ?';
            $binds[] = $locationId;
        }

        return $db->query(
            "SELECT COALESCE(NULLIF(TRIM(CONCAT(COALESCE(p.first_name, ''), ' ', COALESCE(p.last_name, ''))), ''), 'Walk-in Customer') AS label,
                    COUNT(DISTINCT s.sale_id) AS qty,
                    COALESCE(SUM(
                        CASE
                            WHEN si.discount_type = 0 THEN si.quantity_purchased * si.item_unit_price * (1 - si.discount / 100)
                            ELSE si.quantity_purchased * si.item_unit_price - si.discount
                        END
                    ), 0) AS total
             FROM {$prefix}sales s
             INNER JOIN {$prefix}sales_items si ON si.sale_id = s.sale_id
             LEFT JOIN {$prefix}people p ON p.person_id = s.customer_id
             {$where}
             GROUP BY s.customer_id, label
             ORDER BY total DESC
             LIMIT {$limit}",
            $binds,
        )->getResultArray();
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function queryTopStaff(
        BaseConnection $db,
        string $prefix,
        ?string $start,
        ?string $end,
        int $locationId,
        int $orgId,
        int $limit,
    ): array {
        $hasOrg = $db->fieldExists('organization_id', 'sales');
        $where  = 'WHERE s.sale_status = 0';
        $binds  = [];

        if ($hasOrg) {
            $where .= ' AND s.organization_id = ?';
            $binds[] = $orgId;
        }

        if ($start !== null && $end !== null) {
            $where .= ' AND s.sale_time BETWEEN ? AND ?';
            $binds[] = $start;
            $binds[] = $end;
        }

        if ($locationId > 0) {
            $where .= ' AND si.item_location = ?';
            $binds[] = $locationId;
        }

        return $db->query(
            "SELECT COALESCE(NULLIF(TRIM(CONCAT(COALESCE(p.first_name, ''), ' ', COALESCE(p.last_name, ''))), ''), 'Staff') AS label,
                    COUNT(DISTINCT s.sale_id) AS qty,
                    COALESCE(SUM(
                        CASE
                            WHEN si.discount_type = 0 THEN si.quantity_purchased * si.item_unit_price * (1 - si.discount / 100)
                            ELSE si.quantity_purchased * si.item_unit_price - si.discount
                        END
                    ), 0) AS total
             FROM {$prefix}sales s
             INNER JOIN {$prefix}sales_items si ON si.sale_id = s.sale_id
             LEFT JOIN {$prefix}people p ON p.person_id = s.employee_id
             {$where}
             GROUP BY s.employee_id, label
             ORDER BY total DESC
             LIMIT {$limit}",
            $binds,
        )->getResultArray();
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function queryPaymentMethods(
        BaseConnection $db,
        string $prefix,
        ?string $start,
        ?string $end,
        int $orgId,
        int $limit,
    ): array {
        $hasOrg = $db->fieldExists('organization_id', 'sales');
        $where  = 'WHERE s.sale_status = 0';
        $binds  = [];

        if ($hasOrg) {
            $where .= ' AND s.organization_id = ?';
            $binds[] = $orgId;
        }

        if ($start !== null && $end !== null) {
            $where .= ' AND s.sale_time BETWEEN ? AND ?';
            $binds[] = $start;
            $binds[] = $end;
        }

        return $db->query(
            "SELECT sp.payment_type AS label,
                    COUNT(*) AS qty,
                    COALESCE(SUM(sp.payment_amount - sp.cash_refund), 0) AS total
             FROM {$prefix}sales_payments sp
             INNER JOIN {$prefix}sales s ON s.sale_id = sp.sale_id
             {$where}
             GROUP BY sp.payment_type
             HAVING total > 0
             ORDER BY total DESC
             LIMIT {$limit}",
            $binds,
        )->getResultArray();
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function queryRecentOrders(
        BaseConnection $db,
        string $prefix,
        ?string $start,
        ?string $end,
        int $orgId,
        int $limit,
        bool $sortByTotal,
    ): array {
        $hasOrg = $db->fieldExists('organization_id', 'sales');
        $where  = 'WHERE s.sale_status = 0';
        $binds  = [];

        if ($hasOrg) {
            $where .= ' AND s.organization_id = ?';
            $binds[] = $orgId;
        }

        if ($start !== null && $end !== null) {
            $where .= ' AND s.sale_time BETWEEN ? AND ?';
            $binds[] = $start;
            $binds[] = $end;
        }

        $orderBy = $sortByTotal ? 'total DESC' : 's.sale_time DESC';

        return $db->query(
            "SELECT s.sale_id,
                    s.invoice_number,
                    s.sale_time,
                    TRIM(CONCAT(COALESCE(cp.first_name, ''), ' ', COALESCE(cp.last_name, ''))) AS customer_name,
                    TRIM(CONCAT(COALESCE(ep.first_name, ''), ' ', COALESCE(ep.last_name, ''))) AS staff_name,
                    COALESCE((
                        SELECT SUM(
                            CASE
                                WHEN si.discount_type = 0 THEN si.quantity_purchased * si.item_unit_price * (1 - si.discount / 100)
                                ELSE si.quantity_purchased * si.item_unit_price - si.discount
                            END
                        ) FROM {$prefix}sales_items si WHERE si.sale_id = s.sale_id
                    ), 0) AS total,
                    COALESCE((
                        SELECT SUM(sp.payment_amount - sp.cash_refund)
                        FROM {$prefix}sales_payments sp WHERE sp.sale_id = s.sale_id
                    ), 0) AS paid
             FROM {$prefix}sales s
             LEFT JOIN {$prefix}people cp ON cp.person_id = s.customer_id
             LEFT JOIN {$prefix}people ep ON ep.person_id = s.employee_id
             {$where}
             ORDER BY {$orderBy}
             LIMIT {$limit}",
            $binds,
        )->getResultArray();
    }

    private function queryPaymentsTotal(
        BaseConnection $db,
        string $prefix,
        ?string $start,
        ?string $end,
        int $orgId,
    ): float {
        $hasOrg = $db->fieldExists('organization_id', 'sales');
        $where  = 'WHERE s.sale_status = 0';
        $binds  = [];

        if ($hasOrg) {
            $where .= ' AND s.organization_id = ?';
            $binds[] = $orgId;
        }

        if ($start !== null && $end !== null) {
            $where .= ' AND s.sale_time BETWEEN ? AND ?';
            $binds[] = $start;
            $binds[] = $end;
        }

        $row = $db->query(
            "SELECT COALESCE(SUM(sp.payment_amount - sp.cash_refund), 0) AS total
             FROM {$prefix}sales_payments sp
             INNER JOIN {$prefix}sales s ON s.sale_id = sp.sale_id
             {$where}",
            $binds,
        )->getRowArray();

        return max(0.0, (float) ($row['total'] ?? 0));
    }

    private function queryExpensesTotal(
        BaseConnection $db,
        string $prefix,
        ?string $start,
        ?string $end,
        int $orgId,
    ): float {
        return $this->queryExpensesAggregate($db, $prefix, $start, $end, $orgId)['total'];
    }

    /**
     * @return array{count: float, total: float, tax: float, avg: float}
     */
    private function queryExpensesAggregate(
        BaseConnection $db,
        string $prefix,
        ?string $start,
        ?string $end,
        int $orgId,
    ): array {
        $hasOrg = $db->fieldExists('organization_id', 'expenses');
        $where  = 'WHERE deleted = 0';
        $binds  = [];

        if ($hasOrg) {
            $where .= ' AND organization_id = ?';
            $binds[] = $orgId;
        }

        if ($start !== null && $end !== null) {
            $where .= ' AND date BETWEEN ? AND ?';
            $binds[] = $start;
            $binds[] = $end;
        }

        $row = $db->query(
            "SELECT COUNT(*) AS cnt,
                    COALESCE(SUM(amount + COALESCE(tax_amount, 0)), 0) AS total,
                    COALESCE(SUM(COALESCE(tax_amount, 0)), 0) AS tax
             FROM {$prefix}expenses
             {$where}",
            $binds,
        )->getRowArray();

        $cnt   = (float) ($row['cnt'] ?? 0);
        $total = (float) ($row['total'] ?? 0);

        return [
            'count' => $cnt,
            'total' => $total,
            'tax'   => (float) ($row['tax'] ?? 0),
            'avg'   => $cnt > 0 ? $total / $cnt : 0.0,
        ];
    }

    /**
     * @return list<array{label: string, total: float}>
     */
    private function queryExpensesTrend(
        BaseConnection $db,
        string $prefix,
        ?string $start,
        ?string $end,
        int $orgId,
    ): array {
        $hasOrg = $db->fieldExists('organization_id', 'expenses');
        $where  = 'WHERE deleted = 0';
        $binds  = [];

        if ($hasOrg) {
            $where .= ' AND organization_id = ?';
            $binds[] = $orgId;
        }

        if ($start !== null && $end !== null) {
            $where .= ' AND date BETWEEN ? AND ?';
            $binds[] = $start;
            $binds[] = $end;
        }

        $rows = $db->query(
            "SELECT DATE_FORMAT(date, '%Y-%m') AS bucket,
                    COALESCE(SUM(amount + COALESCE(tax_amount, 0)), 0) AS total
             FROM {$prefix}expenses
             {$where}
             GROUP BY bucket
             ORDER BY bucket ASC
             LIMIT 12",
            $binds,
        )->getResultArray();

        $out = [];

        foreach ($rows as $r) {
            $bucket = (string) ($r['bucket'] ?? '');
            $ts     = strtotime($bucket . '-01');
            $out[]  = [
                'label' => $ts ? date('M Y', $ts) : $bucket,
                'total' => round((float) ($r['total'] ?? 0), 2),
            ];
        }

        return $out;
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function queryTopExpenseCategories(
        BaseConnection $db,
        string $prefix,
        ?string $start,
        ?string $end,
        int $orgId,
        int $limit,
    ): array {
        $hasOrg = $db->fieldExists('organization_id', 'expenses');
        $where  = 'WHERE e.deleted = 0';
        $binds  = [];

        if ($hasOrg) {
            $where .= ' AND e.organization_id = ?';
            $binds[] = $orgId;
        }

        if ($start !== null && $end !== null) {
            $where .= ' AND e.date BETWEEN ? AND ?';
            $binds[] = $start;
            $binds[] = $end;
        }

        return $db->query(
            "SELECT COALESCE(NULLIF(TRIM(ec.category_name), ''), 'Uncategorized') AS label,
                    COUNT(*) AS qty,
                    COALESCE(SUM(e.amount + COALESCE(e.tax_amount, 0)), 0) AS total
             FROM {$prefix}expenses e
             LEFT JOIN {$prefix}expense_categories ec ON ec.expense_category_id = e.expense_category_id
             {$where}
             GROUP BY e.expense_category_id, label
             ORDER BY total DESC
             LIMIT {$limit}",
            $binds,
        )->getResultArray();
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function queryTopExpenses(
        BaseConnection $db,
        string $prefix,
        ?string $start,
        ?string $end,
        int $orgId,
        int $limit,
    ): array {
        $hasOrg = $db->fieldExists('organization_id', 'expenses');
        $where  = 'WHERE e.deleted = 0';
        $binds  = [];

        if ($hasOrg) {
            $where .= ' AND e.organization_id = ?';
            $binds[] = $orgId;
        }

        if ($start !== null && $end !== null) {
            $where .= ' AND e.date BETWEEN ? AND ?';
            $binds[] = $start;
            $binds[] = $end;
        }

        return $db->query(
            "SELECT COALESCE(NULLIF(TRIM(s.company_name), ''), NULLIF(TRIM(e.description), ''), CONCAT('Expense #', e.expense_id)) AS label,
                    COALESCE(NULLIF(TRIM(ec.category_name), ''), 'General') AS sub,
                    (e.amount + COALESCE(e.tax_amount, 0)) AS total
             FROM {$prefix}expenses e
             LEFT JOIN {$prefix}suppliers s ON s.person_id = e.supplier_id
             LEFT JOIN {$prefix}expense_categories ec ON ec.expense_category_id = e.expense_category_id
             {$where}
             ORDER BY total DESC
             LIMIT {$limit}",
            $binds,
        )->getResultArray();
    }

    private function queryReceivingsTotal(
        BaseConnection $db,
        string $prefix,
        ?string $start,
        ?string $end,
        int $orgId,
    ): float {
        $hasOrg = $db->fieldExists('organization_id', 'receivings');
        $where  = 'WHERE ri.quantity_purchased > 0';
        $binds  = [];

        if ($hasOrg) {
            $where .= ' AND r.organization_id = ?';
            $binds[] = $orgId;
        }

        if ($start !== null && $end !== null) {
            $where .= ' AND r.receiving_time BETWEEN ? AND ?';
            $binds[] = $start;
            $binds[] = $end;
        }

        $row = $db->query(
            "SELECT COALESCE(SUM(
                CASE
                    WHEN ri.discount_type = 0 THEN ri.quantity_purchased * ri.receiving_quantity * ri.item_unit_price * (1 - ri.discount / 100)
                    ELSE ri.quantity_purchased * ri.receiving_quantity * ri.item_unit_price - ri.discount
                END
            ), 0) AS total
             FROM {$prefix}receivings_items ri
             INNER JOIN {$prefix}receivings r ON r.receiving_id = ri.receiving_id
             {$where}",
            $binds,
        )->getRowArray();

        return max(0.0, (float) ($row['total'] ?? 0));
    }

    /**
     * @return list<array{label: string, in: float, out: float}>
     */
    private function queryCashFlowTrend(
        BaseConnection $db,
        string $prefix,
        ?string $start,
        ?string $end,
        int $orgId,
    ): array {
        $buckets = [];

        $hasSalesOrg = $db->fieldExists('organization_id', 'sales');
        $inWhere     = 'WHERE s.sale_status = 0';
        $inBinds     = [];

        if ($hasSalesOrg) {
            $inWhere .= ' AND s.organization_id = ?';
            $inBinds[] = $orgId;
        }

        if ($start !== null && $end !== null) {
            $inWhere .= ' AND s.sale_time BETWEEN ? AND ?';
            $inBinds[] = $start;
            $inBinds[] = $end;
        }

        foreach ($db->query(
            "SELECT DATE_FORMAT(s.sale_time, '%Y-%m') AS bucket,
                    COALESCE(SUM(sp.payment_amount - sp.cash_refund), 0) AS total
             FROM {$prefix}sales_payments sp
             INNER JOIN {$prefix}sales s ON s.sale_id = sp.sale_id
             {$inWhere}
             GROUP BY bucket
             ORDER BY bucket ASC
             LIMIT 12",
            $inBinds,
        )->getResultArray() as $r) {
            $b = (string) ($r['bucket'] ?? '');

            if ($b !== '') {
                $buckets[$b] = ['in' => max(0.0, round((float) $r['total'], 2)), 'out' => 0.0];
            }
        }

        foreach ($this->queryExpensesTrend($db, $prefix, $start, $end, $orgId) as $expRow) {
            // Re-bucket via expenses query by YYYY-MM
            $ts = strtotime('1 ' . $expRow['label']);
            $b  = $ts ? date('Y-m', $ts) : '';

            if ($b !== '') {
                $buckets[$b] ??= ['in' => 0.0, 'out' => 0.0];
                $buckets[$b]['out'] = round($buckets[$b]['out'] + $expRow['total'], 2);
            }
        }

        ksort($buckets);
        $result = [];

        foreach ($buckets as $b => $vals) {
            $ts       = strtotime($b . '-01');
            $result[] = [
                'label' => $ts ? date('M Y', $ts) : $b,
                'in'    => $vals['in'],
                'out'   => $vals['out'],
            ];
        }

        return $result;
    }

    private function queryInventoryValuation(
        BaseConnection $db,
        string $prefix,
        int $locationId,
        int $orgId,
    ): float {
        $hasOrg = $db->fieldExists('organization_id', 'items');
        $where  = 'WHERE i.deleted = 0 AND i.stock_type = 0';
        $binds  = [];

        if ($hasOrg) {
            $where .= ' AND i.organization_id = ?';
            $binds[] = $orgId;
        }

        if ($locationId > 0) {
            $where .= ' AND iq.location_id = ?';
            $binds[] = $locationId;
        }

        $row = $db->query(
            "SELECT COALESCE(SUM(iq.quantity * i.cost_price), 0) AS total
             FROM {$prefix}items i
             INNER JOIN {$prefix}item_quantities iq ON iq.item_id = i.item_id
             {$where}",
            $binds,
        )->getRowArray();

        return max(0.0, (float) ($row['total'] ?? 0));
    }

    private static function formatMoney(float $value, string $sym): string
    {
        $sign   = $value < 0 ? '-' : '';
        $prefix = $sym !== '' ? $sym . ' ' : '';

        return $sign . $prefix . number_format(abs($value), 2);
    }

    private static function isIsoDate(?string $date): bool
    {
        if ($date === null || ! preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
            return false;
        }

        [$y, $m, $d] = array_map('intval', explode('-', $date));

        return checkdate($m, $d, $y);
    }
}
