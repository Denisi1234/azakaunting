<?= view('partial/header') ?>

<style>
    @media print {
        @page { size: landscape; margin: 12mm; }
        body { background: #fff !important; -webkit-print-color-adjust: exact !important; print-color-adjust: exact !important; }
        .topbar, .ospos-sidebar, .ospos-drawer-backdrop, .print_hide,
        .fixed-table-toolbar, .fixed-table-pagination, .no-records-found { display: none !important; }
        .ospos-layout { display: block !important; }
        .ospos-main, .ospos-main .container { width: 100% !important; max-width: 100% !important; margin: 0 !important; padding: 0 !important; }
        .panel { page-break-inside: avoid; break-inside: avoid; border: 1px solid #cbd5e1 !important; box-shadow: none !important; margin-bottom: 12px !important; }
        .ct-chart { height: 220px !important; }
        a[href]:after { content: "" !important; }
    }
</style>

<?php
$reportTitle = match ($active_view) {
    'projects' => 'Project Dashboard Analytics',
    'hr'       => 'HR & Payroll Analytics',
    'progress' => 'Business On-Progress Report',
    default    => 'Business Analytics (' . ($year ?? date('Y')) . ')',
};
?>

<div class="visible-print-block" style="margin-bottom: 14px; border-bottom: 2px solid #0f172a; padding-bottom: 8px;">
    <div style="display: flex; justify-content: space-between; align-items: baseline;">
        <h3 style="margin: 0;"><?= esc($reportTitle) ?></h3>
        <span class="small text-muted">Printed: <?= esc(date('Y-m-d H:i')) ?></span>
    </div>
</div>

<div id="title_bar" class="print_hide btn-toolbar">
    <button type="button" onclick="window.print();" class="btn btn-info btn-sm pull-right">
        <span class="glyphicon glyphicon-print">&nbsp;</span><?= lang('Common.print') ?>
    </button>
    <a href="<?= current_url() ?>" class="btn btn-success btn-sm pull-right">
        <span class="glyphicon glyphicon-refresh">&nbsp;</span>Refresh Data
    </a>
</div>

<?php if ($active_view === 'business') : ?>
    <div id="toolbar" class="print_hide" style="margin-bottom: 14px;">
        <?= form_open('analytics/business', ['method' => 'get', 'class' => 'form-inline']) ?>
            <div class="form-group">
                <label class="small text-muted">Financial Year:&nbsp;</label>
                <select name="year" class="form-control input-sm">
                    <?php for ($y = (int) date('Y'); $y >= (int) date('Y') - 4; $y--) : ?>
                        <option value="<?= $y ?>" <?= $year === $y ? 'selected' : '' ?>><?= $y ?></option>
                    <?php endfor; ?>
                </select>
            </div>
            <div class="form-group" style="margin-left: 8px;">
                <label class="small text-muted">Station / Location:&nbsp;</label>
                <select name="location_id" class="form-control input-sm">
                    <option value="0">All</option>
                    <?php foreach ($locations as $locId => $locName) : ?>
                        <option value="<?= esc((string) $locId) ?>" <?= $location_id === (int) $locId ? 'selected' : '' ?>><?= esc($locName) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group" style="margin-left: 8px;">
                <label class="small text-muted">Compare Previous Period:&nbsp;</label>
                <select name="compare" class="form-control input-sm">
                    <option value="no" <?= ! $compare ? 'selected' : '' ?>>No</option>
                    <option value="yes" <?= $compare ? 'selected' : '' ?>>Yes (<?= $year - 1 ?>)</option>
                </select>
            </div>
            <button type="submit" class="btn btn-primary btn-sm" style="margin-left: 6px;">Submit</button>
        <?= form_close() ?>
    </div>

    <!-- 4 Core KPI Panels -->
    <div class="row">
        <div class="col-md-3 col-sm-6">
            <div class="panel panel-success">
                <div class="panel-heading">Revenue (<?= esc((string) $year) ?>)</div>
                <div class="panel-body">
                    <h3 style="margin:0 0 6px 0;"><?= esc(to_currency($current['revenue'])) ?></h3>
                    <?php if ($previous !== null) : ?>
                        <div class="small text-muted">Prev (<?= $year - 1 ?>): <?= esc(to_currency($previous['revenue'])) ?></div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
        <div class="col-md-3 col-sm-6">
            <div class="panel panel-info">
                <div class="panel-heading">Invoices</div>
                <div class="panel-body">
                    <h3 style="margin:0 0 6px 0;"><?= esc(to_currency($current['revenue'])) ?></h3>
                    <div class="small">
                        <span class="text-success">Paid: <?= esc(to_currency($current['invoices_paid'])) ?></span> |
                        <span class="text-danger">Unpaid: <?= esc(to_currency($current['invoices_due'])) ?> (<?= esc((string) $current['unpaid_pct']) ?>%)</span>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-3 col-sm-6">
            <div class="panel panel-danger">
                <div class="panel-heading">Expenditures</div>
                <div class="panel-body">
                    <h3 style="margin:0 0 6px 0;"><?= esc(to_currency($current['expenditures'])) ?></h3>
                    <?php if ($previous !== null) : ?>
                        <div class="small text-muted">Prev (<?= $year - 1 ?>): <?= esc(to_currency($previous['expenditures'])) ?></div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
        <div class="col-md-3 col-sm-6">
            <div class="panel panel-primary">
                <div class="panel-heading">Bills / Purchases</div>
                <div class="panel-body">
                    <h3 style="margin:0 0 6px 0;"><?= esc(to_currency($current['bills'])) ?></h3>
                    <?php if ($previous !== null) : ?>
                        <div class="small text-muted">Prev (<?= $year - 1 ?>): <?= esc(to_currency($previous['bills'])) ?></div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <!-- Cash Flow & P&L Visual Charts Row -->
    <style>
        .ct-chart { height: 270px; }
        .ct-series-a .ct-bar, .ct-series-a .ct-slice-donut { stroke: #16a34a; }
        .ct-series-b .ct-bar, .ct-series-b .ct-slice-donut { stroke: #dc2626; }
        .ct-series-c .ct-bar, .ct-series-c .ct-slice-donut { stroke: #2563eb; }
        .ct-series-d .ct-bar, .ct-series-d .ct-slice-donut { stroke: #d97706; }
        .analytics-legend { font-size: 12px; margin-bottom: 8px; }
        .analytics-legend span { display: inline-block; margin-right: 14px; }
        .analytics-dot { display: inline-block; width: 10px; height: 10px; margin-right: 4px; vertical-align: middle; }
    </style>

    <div class="row">
        <div class="col-md-6">
            <div class="panel panel-default">
                <div class="panel-heading">
                    Cash Flow Chart —
                    <span class="text-success">In: <?= esc(to_currency($current['cash_in'])) ?></span> |
                    <span class="text-danger">Out: <?= esc(to_currency($current['cash_out'])) ?></span> |
                    <strong>Net: <?= esc(to_currency($current['net_flow'])) ?></strong>
                </div>
                <div class="panel-body">
                    <div class="analytics-legend">
                        <span><i class="analytics-dot" style="background:#16a34a;"></i>Cash In</span>
                        <span><i class="analytics-dot" style="background:#dc2626;"></i>Cash Out</span>
                    </div>
                    <div id="cashflow-chart" class="ct-chart"></div>
                </div>
            </div>
        </div>

        <div class="col-md-3">
            <div class="panel panel-default">
                <div class="panel-heading">P&amp;L Breakdown</div>
                <div class="panel-body">
                    <div id="pnl-donut-chart" class="ct-chart" style="height: 200px;"></div>
                    <div class="analytics-legend" style="margin-top: 8px; margin-bottom: 0;">
                        <span><i class="analytics-dot" style="background:#16a34a;"></i>Net Profit</span>
                        <span><i class="analytics-dot" style="background:#dc2626;"></i>COGS</span>
                        <span><i class="analytics-dot" style="background:#2563eb;"></i>Expenses</span>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-md-3">
            <div class="panel panel-default">
                <div class="panel-heading">Profit &amp; Loss Summary</div>
                <table class="table table-striped" style="margin-bottom:0;">
                    <tbody>
                        <tr><td>Income</td><td class="text-right"><strong><?= esc(to_currency($current['revenue'])) ?></strong></td></tr>
                        <tr><td>Cost of Goods Sold</td><td class="text-right text-danger"><?= esc(to_currency($current['cogs'])) ?></td></tr>
                        <tr><td>Gross Profit</td><td class="text-right"><strong><?= esc(to_currency($current['gross_profit'])) ?></strong></td></tr>
                        <tr><td>Operating Expenses</td><td class="text-right text-danger"><?= esc(to_currency($current['expenditures'])) ?></td></tr>
                        <tr><td><strong>Net Profit</strong></td><td class="text-right <?= $current['net_profit'] >= 0 ? 'text-success' : 'text-danger' ?>"><strong><?= esc(to_currency($current['net_profit'])) ?></strong></td></tr>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- BI Row 2: Revenue Trend + Payment Methods -->
    <div class="row">
        <div class="col-md-8">
            <div class="panel panel-default">
                <div class="panel-heading">Monthly Revenue Trend (<?= esc((string) $year) ?><?= $previous !== null ? ' vs ' . ($year - 1) : '' ?>)</div>
                <div class="panel-body">
                    <div class="analytics-legend">
                        <span><i class="analytics-dot" style="background:#16a34a;"></i><?= esc((string) $year) ?> Revenue</span>
                        <?php if ($previous !== null) : ?>
                            <span><i class="analytics-dot" style="background:#dc2626;"></i><?= esc((string) ($year - 1)) ?> Revenue</span>
                        <?php endif; ?>
                    </div>
                    <div id="revenue-trend-chart" class="ct-chart"></div>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="panel panel-default">
                <div class="panel-heading">Payment Methods Mix</div>
                <div class="panel-body">
                    <div id="payment-methods-chart" class="ct-chart" style="height: 220px;"></div>
                    <div class="small text-muted" style="margin-top: 8px;">
                        <?php foreach ($current['payment_methods'] as $pm) : ?>
                            <span style="margin-right:10px;"><strong><?= esc($pm['label']) ?>:</strong> <?= esc(to_currency($pm['total'])) ?></span>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- BI Row 3: Top Products + Top Expense Categories -->
    <div class="row">
        <div class="col-md-6">
            <div class="panel panel-default">
                <div class="panel-heading">Top Selling Products (by Revenue)</div>
                <div class="panel-body">
                    <div id="top-products-chart" class="ct-chart"></div>
                </div>
            </div>
        </div>
        <div class="col-md-6">
            <div class="panel panel-default">
                <div class="panel-heading">Top Expense Categories</div>
                <div class="panel-body">
                    <div id="expense-categories-chart" class="ct-chart"></div>
                </div>
            </div>
        </div>
    </div>

    <script>
    $(document).ready(function () {
        if (typeof Chartist === 'undefined') {
            return;
        }
        const tooltipPlugin = typeof Chartist.plugins !== 'undefined' && Chartist.plugins.tooltip ? [Chartist.plugins.tooltip()] : [];
        const monthlyLabels = <?= json_encode(array_column($current['monthly'], 'month')) ?>;
        const monthlyIn = <?= json_encode(array_map(static fn (array $m): float => round((float) $m['in'], 2), $current['monthly'])) ?>;
        const monthlyOut = <?= json_encode(array_map(static fn (array $m): float => round((float) $m['out'], 2), $current['monthly'])) ?>;

        new Chartist.Bar('#cashflow-chart', {
            labels: monthlyLabels,
            series: [
                { name: 'Cash In', data: monthlyIn },
                { name: 'Cash Out', data: monthlyOut }
            ]
        }, {
            seriesBarDistance: 12,
            axisY: { offset: 60 },
            plugins: tooltipPlugin
        });

        const netProfit = Math.max(0, <?= json_encode(round((float) $current['net_profit'], 2)) ?>);
        const cogs = Math.max(0, <?= json_encode(round((float) $current['cogs'], 2)) ?>);
        const expenses = Math.max(0, <?= json_encode(round((float) $current['expenditures'], 2)) ?>);
        const total = netProfit + cogs + expenses;

        new Chartist.Pie('#pnl-donut-chart', {
            labels: ['Net Profit', 'COGS', 'Expenses'],
            series: total > 0 ? [netProfit, cogs, expenses] : [1, 0, 0]
        }, {
            donut: true,
            donutWidth: 36,
            showLabel: false,
            plugins: tooltipPlugin
        });

        // Monthly Revenue Trend Line Chart
        const revSeries = [
            { name: '<?= esc((string) $year) ?>', data: <?= json_encode(array_map(static fn ($v): float => round((float) $v, 2), $current['monthly_revenue'])) ?> }
        ];
        <?php if ($previous !== null) : ?>
        revSeries.push({ name: '<?= esc((string) ($year - 1)) ?>', data: <?= json_encode(array_map(static fn ($v): float => round((float) $v, 2), $previous['monthly_revenue'])) ?> });
        <?php endif; ?>
        new Chartist.Line('#revenue-trend-chart', {
            labels: monthlyLabels,
            series: revSeries
        }, {
            fullWidth: true,
            showArea: true,
            axisY: { offset: 60 },
            plugins: tooltipPlugin
        });

        // Payment Methods Donut
        const pmLabels = <?= json_encode(array_column($current['payment_methods'], 'label')) ?>;
        const pmTotals = <?= json_encode(array_map(static fn (array $r): float => max(0.0, round((float) $r['total'], 2)), $current['payment_methods'])) ?>;
        new Chartist.Pie('#payment-methods-chart', {
            labels: pmLabels.length ? pmLabels : ['No Data'],
            series: pmTotals.length ? pmTotals : [1]
        }, {
            donut: true,
            donutWidth: 36,
            showLabel: false,
            plugins: tooltipPlugin
        });

        // Top Products Horizontal Bar
        const prodLabels = <?= json_encode(array_map(static fn (array $r): string => mb_strimwidth((string) ($r['label'] ?? ''), 0, 22, '...'), $current['top_products'])) ?>;
        const prodTotals = <?= json_encode(array_map(static fn (array $r): float => round((float) ($r['total'] ?? 0), 2), $current['top_products'])) ?>;
        new Chartist.Bar('#top-products-chart', {
            labels: prodLabels.length ? prodLabels : ['No Sales'],
            series: [prodTotals.length ? prodTotals : [0]]
        }, {
            horizontalBars: true,
            reverseData: true,
            axisY: { offset: 120 },
            plugins: tooltipPlugin
        });

        // Top Expense Categories Horizontal Bar
        const expLabels = <?= json_encode(array_map(static fn (array $r): string => mb_strimwidth((string) ($r['label'] ?? 'Uncategorized'), 0, 22, '...'), $current['expense_categories'])) ?>;
        const expTotals = <?= json_encode(array_map(static fn (array $r): float => round((float) ($r['total'] ?? 0), 2), $current['expense_categories'])) ?>;
        new Chartist.Bar('#expense-categories-chart', {
            labels: expLabels.length ? expLabels : ['No Expenses'],
            series: [expTotals.length ? expTotals : [0]]
        }, {
            horizontalBars: true,
            reverseData: true,
            axisY: { offset: 120 },
            plugins: tooltipPlugin
        });
    });
    </script>

<?php elseif ($active_view === 'projects') : ?>
    <?php
    $projStatusCounts = [];

    foreach ($projects as $p) {
        $st                    = ucwords(str_replace('_', ' ', (string) ($p['status'] ?? 'active')));
        $projStatusCounts[$st] = ($projStatusCounts[$st] ?? 0) + 1;
    }
    $topProjects = array_slice($projects, 0, 8);
    ?>
    <style>
        .ct-chart { height: 260px; }
        .ct-series-a .ct-bar, .ct-series-a .ct-slice-donut { stroke: #16a34a; }
        .ct-series-b .ct-bar, .ct-series-b .ct-slice-donut { stroke: #dc2626; }
        .ct-series-c .ct-bar, .ct-series-c .ct-slice-donut { stroke: #2563eb; }
        .ct-series-d .ct-bar, .ct-series-d .ct-slice-donut { stroke: #d97706; }
        .analytics-legend { font-size: 12px; margin-bottom: 8px; }
        .analytics-legend span { display: inline-block; margin-right: 14px; }
        .analytics-dot { display: inline-block; width: 10px; height: 10px; margin-right: 4px; vertical-align: middle; }
    </style>

    <div class="row">
        <div class="col-md-4">
            <div class="panel panel-default">
                <div class="panel-heading">Projects by Status</div>
                <div class="panel-body">
                    <div id="proj-status-donut" class="ct-chart" style="height: 210px;"></div>
                    <div class="small text-muted" style="margin-top: 8px;">
                        <?php foreach ($projStatusCounts as $stLbl => $stCnt) : ?>
                            <span style="margin-right:10px;"><strong><?= esc($stLbl) ?>:</strong> <?= esc((string) $stCnt) ?></span>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-8">
            <div class="panel panel-default">
                <div class="panel-heading">Project Budget vs. Actual Spend</div>
                <div class="panel-body">
                    <div class="analytics-legend">
                        <span><i class="analytics-dot" style="background:#16a34a;"></i>Planned Budget</span>
                        <span><i class="analytics-dot" style="background:#dc2626;"></i>Actual Spend</span>
                    </div>
                    <div id="proj-budget-bar" class="ct-chart"></div>
                </div>
            </div>
        </div>
    </div>

    <script>
    $(document).ready(function () {
        if (typeof Chartist === 'undefined') {
            return;
        }
        const tooltipPlugin = typeof Chartist.plugins !== 'undefined' && Chartist.plugins.tooltip ? [Chartist.plugins.tooltip()] : [];

        const stLabels = <?= json_encode(array_keys($projStatusCounts)) ?>;
        const stValues = <?= json_encode(array_values($projStatusCounts)) ?>;
        new Chartist.Pie('#proj-status-donut', {
            labels: stLabels.length ? stLabels : ['No Projects'],
            series: stValues.length ? stValues : [1]
        }, {
            donut: true,
            donutWidth: 36,
            showLabel: false,
            plugins: tooltipPlugin
        });

        const pLabels = <?= json_encode(array_map(static fn (array $r): string => mb_strimwidth((string) ($r['project_name'] ?? ''), 0, 18, '...'), $topProjects)) ?>;
        const pBudgets = <?= json_encode(array_map(static fn (array $r): float => round((float) ($r['budget_amount'] ?? 0), 2), $topProjects)) ?>;
        const pSpends = <?= json_encode(array_map(static fn (array $r): float => round((float) ($r['actual_spend'] ?? 0), 2), $topProjects)) ?>;
        new Chartist.Bar('#proj-budget-bar', {
            labels: pLabels.length ? pLabels : ['No Projects'],
            series: [
                { name: 'Budget', data: pBudgets.length ? pBudgets : [0] },
                { name: 'Spend', data: pSpends.length ? pSpends : [0] }
            ]
        }, {
            seriesBarDistance: 12,
            axisY: { offset: 60 },
            plugins: tooltipPlugin
        });
    });
    </script>

    <div id="toolbar">
        <span class="text-muted small">
            Projects: <strong><?= esc((string) $totals['active']) ?> active / <?= esc((string) $totals['count']) ?> total</strong>
            &nbsp;|&nbsp; Total Budget: <strong><?= esc(to_currency($totals['budget'])) ?></strong>
            &nbsp;|&nbsp; Actual Spend: <strong><?= esc(to_currency($totals['spend'])) ?></strong>
        </span>
    </div>
    <table class="table table-striped table-hover"
           data-toggle="table"
           data-toolbar="#toolbar"
           data-search="true"
           data-show-export="true"
           data-export-types="['json', 'xml', 'csv', 'txt', 'sql', 'excel', 'pdf']"
           data-pagination="true">
        <thead>
            <tr>
                <th data-sortable="true">Code</th>
                <th data-sortable="true">Project</th>
                <th data-sortable="true">Manager</th>
                <th data-sortable="true" data-align="right">Hours</th>
                <th data-sortable="true" data-align="right">Budget</th>
                <th data-sortable="true" data-align="right">Actual Spend</th>
                <th data-sortable="true" data-align="right">Margin</th>
                <th data-sortable="true" data-align="right">Burn %</th>
                <th data-sortable="true">Status</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($projects as $p) : ?>
                <tr>
                    <td><a href="<?= site_url('projects/view/' . $p['project_id']) ?>"><?= esc($p['project_number']) ?></a></td>
                    <td><?= esc($p['project_name']) ?></td>
                    <td><?= esc(trim((string) ($p['manager_name'] ?? '')) ?: '-') ?></td>
                    <td><?= esc(number_format((float) $p['hours_logged'], 1)) ?></td>
                    <td><?= esc(to_currency($p['budget_amount'])) ?></td>
                    <td><?= esc(to_currency($p['actual_spend'])) ?></td>
                    <td class="<?= $p['margin'] < 0 ? 'text-danger' : 'text-success' ?>"><?= esc(to_currency($p['margin'])) ?></td>
                    <td><?= esc((string) $p['burn_rate']) ?>%</td>
                    <td><span class="label label-info"><?= esc(ucfirst((string) $p['status'])) ?></span></td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>

<?php elseif ($active_view === 'hr') : ?>
    <?php
    $totalDeductions = max(0.0, (float) $totalGross - (float) $totalNet);
    $recentRuns      = array_reverse(array_slice($payrollRuns, 0, 10));
    ?>
    <style>
        .ct-chart { height: 260px; }
        .ct-series-a .ct-bar, .ct-series-a .ct-slice-donut { stroke: #16a34a; }
        .ct-series-b .ct-bar, .ct-series-b .ct-slice-donut { stroke: #dc2626; }
        .analytics-legend { font-size: 12px; margin-bottom: 8px; }
        .analytics-legend span { display: inline-block; margin-right: 14px; }
        .analytics-dot { display: inline-block; width: 10px; height: 10px; margin-right: 4px; vertical-align: middle; }
    </style>

    <div class="row">
        <div class="col-md-4">
            <div class="panel panel-default">
                <div class="panel-heading">Payroll Breakdown (Net vs. Deductions)</div>
                <div class="panel-body">
                    <div id="hr-payroll-donut" class="ct-chart" style="height: 210px;"></div>
                    <div class="analytics-legend" style="margin-top: 8px; margin-bottom: 0;">
                        <span><i class="analytics-dot" style="background:#16a34a;"></i>Net Pay: <?= esc(to_currency($totalNet)) ?></span>
                        <span><i class="analytics-dot" style="background:#dc2626;"></i>Deductions: <?= esc(to_currency($totalDeductions)) ?></span>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-8">
            <div class="panel panel-default">
                <div class="panel-heading">Recent Payroll Runs: Gross vs. Net Pay</div>
                <div class="panel-body">
                    <div class="analytics-legend">
                        <span><i class="analytics-dot" style="background:#16a34a;"></i>Gross Pay</span>
                        <span><i class="analytics-dot" style="background:#dc2626;"></i>Net Pay</span>
                    </div>
                    <div id="hr-runs-chart" class="ct-chart"></div>
                </div>
            </div>
        </div>
    </div>

    <script>
    $(document).ready(function () {
        if (typeof Chartist === 'undefined') {
            return;
        }
        const tooltipPlugin = typeof Chartist.plugins !== 'undefined' && Chartist.plugins.tooltip ? [Chartist.plugins.tooltip()] : [];

        const netPay = <?= json_encode(round((float) $totalNet, 2)) ?>;
        const deductions = <?= json_encode(round((float) $totalDeductions, 2)) ?>;
        const totalPay = netPay + deductions;

        new Chartist.Pie('#hr-payroll-donut', {
            labels: ['Net Pay', 'Deductions'],
            series: totalPay > 0 ? [netPay, deductions] : [1, 0]
        }, {
            donut: true,
            donutWidth: 36,
            showLabel: false,
            plugins: tooltipPlugin
        });

        const runLabels = <?= json_encode(array_map(static fn (array $r): string => (string) ($r['pay_period'] ?? $r['period_label'] ?? ('Run #' . ($r['payroll_run_id'] ?? ''))), $recentRuns)) ?>;
        const runGross = <?= json_encode(array_map(static fn (array $r): float => round((float) ($r['total_gross'] ?? 0), 2), $recentRuns)) ?>;
        const runNet = <?= json_encode(array_map(static fn (array $r): float => round((float) ($r['total_net'] ?? 0), 2), $recentRuns)) ?>;

        new Chartist.Bar('#hr-runs-chart', {
            labels: runLabels.length ? runLabels : ['No Runs'],
            series: [
                { name: 'Gross Pay', data: runGross.length ? runGross : [0] },
                { name: 'Net Pay', data: runNet.length ? runNet : [0] }
            ]
        }, {
            seriesBarDistance: 12,
            axisY: { offset: 60 },
            plugins: tooltipPlugin
        });
    });
    </script>

    <div id="toolbar">
        <span class="text-muted small">
            Active Employees: <strong><?= esc((string) count($employees)) ?></strong>
            &nbsp;|&nbsp; Payroll Runs: <strong><?= esc((string) count($payrollRuns)) ?></strong>
            &nbsp;|&nbsp; Total Gross: <strong><?= esc(to_currency($totalGross)) ?></strong>
            &nbsp;|&nbsp; Total Net: <strong><?= esc(to_currency($totalNet)) ?></strong>
        </span>
    </div>
    <table class="table table-striped table-hover"
           data-toggle="table"
           data-toolbar="#toolbar"
           data-search="true"
           data-show-export="true"
           data-export-types="['json', 'xml', 'csv', 'txt', 'sql', 'excel', 'pdf']"
           data-pagination="true">
        <thead>
            <tr>
                <th data-sortable="true">Employee</th>
                <th data-sortable="true">Username</th>
                <th data-sortable="true">Email</th>
                <th data-sortable="true">Phone</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($employees as $emp) : ?>
                <tr>
                    <td><strong><?= esc(trim($emp['first_name'] . ' ' . $emp['last_name'])) ?></strong></td>
                    <td><?= esc($emp['username']) ?></td>
                    <td><?= esc($emp['email'] ?: '-') ?></td>
                    <td><?= esc($emp['phone_number'] ?: '-') ?></td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>

<?php else : ?>
    <?php
    $poByStatus = [];

    foreach ($openPOs as $po) {
        $st              = ucwords(str_replace('_', ' ', (string) ($po['status'] ?? 'open')));
        $poByStatus[$st] = ($poByStatus[$st] ?? 0) + 1;
    }
    $topLowStock = array_slice($lowStock, 0, 10);
    ?>
    <style>
        .ct-chart { height: 260px; }
        .ct-series-a .ct-bar, .ct-series-a .ct-slice-donut { stroke: #dc2626; }
        .ct-series-b .ct-bar, .ct-series-b .ct-slice-donut { stroke: #2563eb; }
        .ct-series-c .ct-bar, .ct-series-c .ct-slice-donut { stroke: #16a34a; }
        .analytics-legend { font-size: 12px; margin-bottom: 8px; }
        .analytics-legend span { display: inline-block; margin-right: 14px; }
        .analytics-dot { display: inline-block; width: 10px; height: 10px; margin-right: 4px; vertical-align: middle; }
    </style>

    <div class="row">
        <div class="col-md-4">
            <div class="panel panel-default">
                <div class="panel-heading">Operational Workload Mix</div>
                <div class="panel-body">
                    <div id="progress-overview-chart" class="ct-chart" style="height: 210px;"></div>
                    <div class="analytics-legend" style="margin-top: 8px; margin-bottom: 0;">
                        <span><i class="analytics-dot" style="background:#dc2626;"></i>Low Stock (<?= esc((string) count($lowStock)) ?>)</span>
                        <span><i class="analytics-dot" style="background:#2563eb;"></i>Open POs (<?= esc((string) count($openPOs)) ?>)</span>
                        <span><i class="analytics-dot" style="background:#16a34a;"></i>Active Projects (<?= esc((string) count($activeProjects)) ?>)</span>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-8">
            <div class="panel panel-default">
                <div class="panel-heading">Low Stock Items: Current Qty vs. Reorder Level</div>
                <div class="panel-body">
                    <div class="analytics-legend">
                        <span><i class="analytics-dot" style="background:#dc2626;"></i>Current Qty</span>
                        <span><i class="analytics-dot" style="background:#2563eb;"></i>Reorder Level</span>
                    </div>
                    <div id="lowstock-bar-chart" class="ct-chart"></div>
                </div>
            </div>
        </div>
    </div>

    <div class="row">
        <div class="col-md-6">
            <div class="panel panel-default">
                <div class="panel-heading">Open Purchase Orders by Status</div>
                <div class="panel-body">
                    <div id="po-status-chart" class="ct-chart"></div>
                </div>
            </div>
        </div>
        <div class="col-md-6">
            <div class="panel panel-default">
                <div class="panel-heading">Active Projects (<?= esc((string) count($activeProjects)) ?>)</div>
                <table class="table table-striped table-hover"
                       data-toggle="table"
                       data-search="true"
                       data-show-export="true"
                       data-export-types="['json', 'xml', 'csv', 'txt', 'sql', 'excel', 'pdf']"
                       data-pagination="true"
                       data-page-size="5">
                    <thead><tr><th data-sortable="true">Code</th><th data-sortable="true">Project</th><th data-sortable="true">Due Date</th><th data-sortable="true" data-align="right">Budget</th></tr></thead>
                    <tbody>
                        <?php foreach ($activeProjects as $ap) : ?>
                            <tr>
                                <td><a href="<?= site_url('projects/view/' . $ap['project_id']) ?>"><?= esc($ap['project_number']) ?></a></td>
                                <td><?= esc($ap['project_name']) ?></td>
                                <td><?= esc($ap['end_date'] ?: '-') ?></td>
                                <td><?= esc(to_currency($ap['budget_amount'] ?? 0)) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <script>
    $(document).ready(function () {
        if (typeof Chartist === 'undefined') {
            return;
        }
        const tooltipPlugin = typeof Chartist.plugins !== 'undefined' && Chartist.plugins.tooltip ? [Chartist.plugins.tooltip()] : [];

        const lowCount = <?= (int) count($lowStock) ?>;
        const poCount = <?= (int) count($openPOs) ?>;
        const projCount = <?= (int) count($activeProjects) ?>;
        const totalWork = lowCount + poCount + projCount;

        new Chartist.Pie('#progress-overview-chart', {
            labels: ['Low Stock', 'Open POs', 'Active Projects'],
            series: totalWork > 0 ? [lowCount, poCount, projCount] : [1, 0, 0]
        }, {
            donut: true,
            donutWidth: 36,
            showLabel: false,
            plugins: tooltipPlugin
        });

        const lsLabels = <?= json_encode(array_map(static fn (array $r): string => mb_strimwidth((string) ($r['name'] ?? ''), 0, 20, '...'), $topLowStock)) ?>;
        const lsCurrent = <?= json_encode(array_map(static fn (array $r): float => round((float) ($r['current_qty'] ?? 0), 2), $topLowStock)) ?>;
        const lsReorder = <?= json_encode(array_map(static fn (array $r): float => round((float) ($r['reorder_level'] ?? 0), 2), $topLowStock)) ?>;
        new Chartist.Bar('#lowstock-bar-chart', {
            labels: lsLabels.length ? lsLabels : ['All Stocked'],
            series: [
                { name: 'Current Qty', data: lsCurrent.length ? lsCurrent : [0] },
                { name: 'Reorder Level', data: lsReorder.length ? lsReorder : [0] }
            ]
        }, {
            horizontalBars: true,
            reverseData: true,
            seriesBarDistance: 10,
            axisY: { offset: 120 },
            plugins: tooltipPlugin
        });

        const poLabels = <?= json_encode(array_keys($poByStatus)) ?>;
        const poValues = <?= json_encode(array_values($poByStatus)) ?>;
        new Chartist.Bar('#po-status-chart', {
            labels: poLabels.length ? poLabels : ['None'],
            series: [poValues.length ? poValues : [0]]
        }, {
            axisY: { onlyInteger: true },
            plugins: tooltipPlugin
        });
    });
    </script>

    <h4>Open Purchase Orders (<?= esc((string) count($openPOs)) ?>)</h4>
    <table class="table table-striped table-hover"
           data-toggle="table"
           data-search="true"
           data-show-export="true"
           data-export-types="['json', 'xml', 'csv', 'txt', 'sql', 'excel', 'pdf']"
           data-pagination="true">
        <thead>
            <tr>
                <th data-sortable="true">PO #</th>
                <th data-sortable="true">Supplier</th>
                <th data-sortable="true">Date</th>
                <th data-sortable="true" data-align="right">Total</th>
                <th data-sortable="true">Status</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($openPOs as $po) : ?>
                <tr>
                    <td><a href="<?= site_url('purchase_orders/view/' . $po['purchase_order_id']) ?>"><?= esc($po['order_number'] ?? ('PO-' . $po['purchase_order_id'])) ?></a></td>
                    <td><?= esc($po['supplier_name'] ?: '-') ?></td>
                    <td><?= esc($po['order_date'] ?? '') ?></td>
                    <td><?= esc(to_currency($po['total_amount'] ?? 0)) ?></td>
                    <td><span class="label label-warning"><?= esc(ucfirst(str_replace('_', ' ', (string) $po['status']))) ?></span></td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>

    <h4 style="margin-top: 20px;">Low Stock Items (<?= esc((string) count($lowStock)) ?>)</h4>
    <table class="table table-striped table-hover"
           data-toggle="table"
           data-search="true"
           data-show-export="true"
           data-export-types="['json', 'xml', 'csv', 'txt', 'sql', 'excel', 'pdf']"
           data-pagination="true">
        <thead>
            <tr>
                <th data-sortable="true">Item #</th>
                <th data-sortable="true">Item Name</th>
                <th data-sortable="true" data-align="right">Current Qty</th>
                <th data-sortable="true" data-align="right">Reorder Level</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($lowStock as $item) : ?>
                <tr>
                    <td><?= esc($item['item_number'] ?: ('#' . $item['item_id'])) ?></td>
                    <td><?= esc($item['name']) ?></td>
                    <td class="text-danger"><strong><?= esc(number_format((float) ($item['current_qty'] ?? 0), 2)) ?></strong></td>
                    <td><?= esc(number_format((float) ($item['reorder_level'] ?? 0), 2)) ?></td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
<?php endif; ?>

<?= view('partial/footer') ?>
