<?php
/**
 * @var array $config
 * @var array $dashboard
 */
$totalSales            = (float) ($dashboard['total_sales'] ?? 0.0);
$salesGrowth           = (float) ($dashboard['sales_growth'] ?? 0.0);
$totalExpenses         = (float) ($dashboard['total_expenses'] ?? 0.0);
$expensesGrowth        = (float) ($dashboard['expenses_growth'] ?? 0.0);
$paymentSent           = (float) ($dashboard['payment_sent'] ?? 0.0);
$paymentSentGrowth     = (float) ($dashboard['payment_sent_growth'] ?? 0.0);
$paymentReceived       = (float) ($dashboard['payment_received'] ?? 0.0);
$paymentReceivedGrowth = (float) ($dashboard['payment_received_growth'] ?? 0.0);

$dailySeries   = $dashboard['daily_series'] ?? [];
$monthlySeries = $dashboard['monthly_series'] ?? [];

$kpiCards = [
    ['label' => 'Total Sales', 'value' => $totalSales, 'growth' => $salesGrowth, 'tone' => 'primary'],
    ['label' => 'Total Expense', 'value' => $totalExpenses, 'growth' => $expensesGrowth, 'tone' => 'amber'],
    ['label' => 'Payment Sent', 'value' => $paymentSent, 'growth' => $paymentSentGrowth, 'tone' => 'accent'],
    ['label' => 'Payment Received', 'value' => $paymentReceived, 'growth' => $paymentReceivedGrowth, 'tone' => 'emerald'],
];
?>

<?= view('partial/header') ?>

<script type="text/javascript">
    dialog_support.init("a.modal-dlg");
</script>

<div class="aza-control-panel print_hide">
    <div class="aza-cp-left">
        <a href="<?= site_url('sales_terminal') ?>" class="btn btn-primary btn-sm">New Sale</a>
        <h1 class="aza-cp-title">Dashboard Overview</h1>
    </div>
    <div class="aza-cp-right">
        <select class="form-control input-sm" id="dash-chart-range" aria-label="Sales chart date range" style="width:auto;">
            <option value="monthly" selected>Last 6 Months</option>
            <option value="daily">Last 7 Days</option>
        </select>
    </div>
</div>

<div class="aza-dash-wrap">
    <div class="aza-dash-kpis">
        <?php foreach ($kpiCards as $card): ?>
            <?php
            $growth     = (float) $card['growth'];
            $isUp       = $growth >= 0;
            $trendClass = $isUp ? 'is-up' : 'is-down';
            $arrow      = $isUp ? '&#9650;' : '&#9660;';
            ?>
            <div class="aza-dash-kpi" data-tone="<?= esc($card['tone'], 'attr') ?>">
                <span class="aza-dash-kpi-label"><?= esc($card['label']) ?></span>
                <span class="aza-dash-kpi-value"><?= esc(to_currency($card['value'])) ?></span>
                <span class="aza-dash-kpi-trend <?= $trendClass ?>">
                    <?= $arrow ?> <?= esc(number_format(abs($growth), 1)) ?>%
                    <span>vs last month</span>
                </span>
            </div>
        <?php endforeach; ?>
    </div>

    <div class="aza-dash-panel">
        <div class="aza-dash-panel-head">
            <h2 class="aza-dash-panel-title">Sales &amp; Purchases</h2>
            <div class="aza-dash-legend">
                <span><i style="background:#e2e8f0"></i>Target</span>
                <span><i style="background:var(--aza-primary)"></i>Sales</span>
                <span><i style="background:var(--aza-accent)"></i>Purchases</span>
            </div>
        </div>
        <div id="dash-sales-chart" class="aza-dash-chart" role="img" aria-label="Sales target, sales, and purchases by period"></div>
    </div>
</div>

<script type="text/javascript">
    document.addEventListener('DOMContentLoaded', function () {
        const monthlyData = <?= json_encode($monthlySeries) ?>;
        const dailyData = <?= json_encode($dailySeries) ?>;

        let salesChart = null;
        const mobileChartOptions = [
            ['(max-width: 767px)', {
                seriesBarDistance: 8,
                axisX: {
                    labelInterpolationFnc: function (label) {
                        return label.split(' ').pop();
                    }
                },
                axisY: { offset: 34, scaleMinSpace: 30 },
                chartPadding: { right: 6 }
            }]
        ];

        const renderSalesChart = function (seriesList) {
            const labels = seriesList.map((item) => item.label);
            const targetSeries = seriesList.map((item) => Number(item.target) || 0);
            const salesSeries = seriesList.map((item) => Number(item.sales) || 0);
            const purchasesSeries = seriesList.map((item) => Number(item.purchases) || 0);

            if (typeof Chartist === 'undefined') {
                return;
            }

            const chartData = { labels: labels, series: [targetSeries, salesSeries, purchasesSeries] };
            if (salesChart !== null) {
                salesChart.update(chartData);
                return;
            }

            salesChart = new Chartist.Bar('#dash-sales-chart', chartData, {
                seriesBarDistance: 16,
                low: 0,
                axisY: {
                    offset: 46,
                    scaleMinSpace: 28,
                    labelInterpolationFnc: function (value) {
                        if (value >= 1000000) {
                            return Number((value / 1000000).toFixed(1)) + 'm';
                        }
                        if (value >= 1000) {
                            const shortValue = value / 1000;
                            return (shortValue % 1 === 0 ? shortValue.toFixed(0) : shortValue.toFixed(1)) + 'k';
                        }
                        return value;
                    }
                },
                chartPadding: { top: 10, right: 12, bottom: 0, left: 0 }
            }, mobileChartOptions);
        };

        renderSalesChart(monthlyData);

        const rangeSelect = document.getElementById('dash-chart-range');
        if (rangeSelect) {
            rangeSelect.addEventListener('change', function () {
                renderSalesChart(this.value === 'daily' ? dailyData : monthlyData);
            });
        }
    });
</script>

<?= view('partial/footer') ?>
