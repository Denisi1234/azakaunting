<?php
/**
 * @var int   $person_id
 * @var array $permission_ids
 * @var array $grants
 */
$detailed_reports = [
    'reports_sales'      => 'detailed',
    'reports_receivings' => 'detailed',
    'reports_customers'  => 'specific',
    'reports_discounts'  => 'specific',
    'reports_employees'  => 'specific',
    'reports_suppliers'  => 'specific',
];

$graphicalItems = [];

foreach ($permission_ids as $permission_id) {
    if (can_show_report($permission_id, ['inventory', 'receiving'])) {
        $graphicalItems[] = get_report_link($permission_id, 'graphical_summary');
    }
}

$summaryItems = [
    ['path' => site_url('accounting/profitLoss'), 'label' => 'Financial Statement (P&L)', 'badge' => 'Finance'],
    ['path' => site_url('accounting/balanceSheet'), 'label' => 'Balance Sheet (Financial Position)', 'badge' => 'Finance'],
    ['path' => site_url('accounting/bankReconciliation'), 'label' => 'Bank & Digital Reconciliation', 'badge' => 'Finance'],
];
if (in_array('reports_payments', $permission_ids, true)) {
    $summaryItems[] = ['path' => site_url('payment_reconciliation'), 'label' => lang('Reports.payment_reconciliation'), 'badge' => 'Payments'];
}
if (in_array('reports_sales', $permission_ids, true)) {
    $locLink        = get_report_link('reports_locations', 'summary');
    $summaryItems[] = ['path' => $locLink['path'], 'label' => lang('Reports.stock_location') . ' ' . lang('Reports.profit'), 'badge' => 'Location'];
}

foreach ($permission_ids as $permission_id) {
    if (can_show_report($permission_id, ['inventory', 'receiving'])) {
        $summaryItems[] = get_report_link($permission_id, 'summary');
    }
}

$detailedItems = [];

foreach ($detailed_reports as $report_name => $prefix) {
    if (in_array($report_name, $permission_ids, true)) {
        $detailedItems[] = get_report_link($report_name, $prefix);
        if ($report_name === 'reports_sales') {
            $detailedItems[] = get_report_link('reports_item_sales', 'detailed', 'Reports.detailed_item_sales_report');
        }
    }
}

$inventoryItems = [];
if (in_array('reports_inventory', $permission_ids, true)) {
    $inventoryItems[] = get_report_link('reports_inventory_low');
    $inventoryItems[] = get_report_link('reports_inventory_summary');
    $inventoryItems[] = ['path' => site_url('inventory/reporting/stock'), 'label' => 'Warehouse Stock Levels', 'badge' => 'Odoo'];
    $inventoryItems[] = ['path' => site_url('inventory/reporting/moves'), 'label' => 'Stock Moves History', 'badge' => 'Odoo'];
}

$groups = array_values(array_filter([
    ['title' => lang('Reports.graphical_reports'), 'icon' => 'glyphicon-stats', 'items' => $graphicalItems],
    ['title' => lang('Reports.summary_reports'), 'icon' => 'glyphicon-list', 'items' => $summaryItems],
    ['title' => lang('Reports.detailed_reports'), 'icon' => 'glyphicon-list-alt', 'items' => $detailedItems],
    ['title' => lang('Reports.inventory_reports'), 'icon' => 'glyphicon-inbox', 'items' => $inventoryItems],
], static fn (array $g): bool => $g['items'] !== []));

$totalReports = 0;

foreach ($groups as $g) {
    $totalReports += count($g['items']);
}
?>

<?= view('partial/header') ?>
<?= view('reports/_odoo_report_shell') ?>

<div class="o-inv-shell aza-fullbleed">
    <?= view('inventory/_control_panel', [
        'cpTitle'        => 'Reporting',
        'cpExtraActions' => '<a href="' . esc(site_url('analytics/business'), 'attr') . '" class="btn btn-odoo-primary btn-sm">Analytics</a>',
        'cpCount'        => $totalReports,
    ]) ?>

    <div class="o-canvas">
        <?php if (isset($error)): ?>
            <div class="alert alert-dismissible alert-danger"><?= esc($error) ?></div>
        <?php endif; ?>

        <div class="o-rep-grid" id="oReportsGrid">
            <?php foreach ($groups as $group): ?>
                <section class="o-rep-card" data-rep-group>
                    <header class="o-rep-card-head">
                        <h2 class="o-rep-card-title">
                            <span class="glyphicon <?= esc($group['icon'], 'attr') ?>"></span>
                            <span><?= esc($group['title']) ?></span>
                        </h2>
                        <span class="o-pill o-pill-ready"><?= count($group['items']) ?></span>
                    </header>
                    <div class="o-rep-list">
                        <?php foreach ($group['items'] as $item): ?>
                            <a class="o-rep-item"
                               href="<?= esc($item['path'], 'attr') ?>"
                               data-o-search="<?= esc(strtolower($group['title'] . ' ' . $item['label']), 'attr') ?>">
                                <span><?= esc($item['label']) ?></span>
                                <?php if (! empty($item['badge'])): ?>
                                    <span class="o-rep-item-badge"><?= esc($item['badge']) ?></span>
                                <?php else: ?>
                                    <span class="glyphicon glyphicon-chevron-right" style="font-size:11px; color:#adb5bd;"></span>
                                <?php endif; ?>
                            </a>
                        <?php endforeach; ?>
                    </div>
                </section>
            <?php endforeach; ?>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    if (window.dialog_support && typeof window.dialog_support.init === 'function') {
        window.dialog_support.init('a.modal-dlg');
    }

    function syncEmptyGroups() {
        document.querySelectorAll('[data-rep-group]').forEach(function (card) {
            const visibleItems = Array.from(card.querySelectorAll('.o-rep-item')).some(function (el) {
                return el.style.display !== 'none';
            });
            card.style.display = visibleItems ? '' : 'none';
        });
    }

    ['oDesktopSearchInput', 'oMobileSearchInput'].forEach(function (id) {
        const inp = document.getElementById(id);
        if (inp) {
            inp.addEventListener('input', syncEmptyGroups);
        }
    });
});
</script>

<?= view('partial/footer') ?>
