<?php
/**
 * @var list<array<string, mixed>> $expenses
 * @var array<string, mixed>       $counts
 * @var float                      $sumNet
 * @var float                      $sumTax
 * @var float                      $sumTotal
 * @var list<array<string, mixed>> $byCategory
 * @var list<array<string, mixed>> $byPayment
 * @var list<array<string, mixed>> $categories
 * @var int                        $activeCategoryId
 * @var string                     $periodKey
 * @var string                     $currencySymbol
 */

use App\Libraries\AzaIcons;

$fmtMoney = static fn (float $v): string => ($currencySymbol !== '' ? $currencySymbol . ' ' : '') . number_format($v, 2);
$maxCat   = 1.0;

foreach ($byCategory as $cRow) {
    $maxCat = max($maxCat, (float) $cRow['total']);
}
$maxPay = 1.0;

foreach ($byPayment as $pRow) {
    $maxPay = max($maxPay, (float) $pRow['total']);
}
$qs = http_build_query(array_filter([
    'category_id' => $activeCategoryId > 0 ? $activeCategoryId : null,
    'period'      => ($periodKey !== '' && $periodKey !== 'all') ? $periodKey : null,
]));
$printUrl = site_url('expenses/reportPrint') . ($qs !== '' ? '?' . $qs : '');
?>

<?= view('partial/header') ?>

<div class="aza-exp-shell aza-fullbleed" id="aza-exp-shell">
    <div class="aza-exp-cp print_hide">
        <div class="aza-exp-cp-left">
            <a href="<?= site_url('expenses/view/-1') ?>" class="btn btn-primary btn-sm">New Expense</a>
            <div class="aza-sales-breadcrumb">
                <a href="<?= site_url('expenses') ?>" class="aza-sales-breadcrumb-parent">Expenses</a>
                <span class="aza-sales-breadcrumb-curr">Expense Analysis</span>
            </div>
        </div>

        <form method="get" action="<?= site_url('expenses/report') ?>" class="aza-exp-filter-right">
            <select name="category_id" onchange="this.form.submit();" aria-label="Filter by category">
                <option value="0">All Categories</option>
                <?php foreach ($categories as $cat): ?>
                    <option value="<?= (int) $cat['expense_category_id'] ?>" <?= $activeCategoryId === (int) $cat['expense_category_id'] ? 'selected' : '' ?>>
                        <?= esc($cat['category_name']) ?>
                    </option>
                <?php endforeach; ?>
            </select>

            <select name="period" onchange="this.form.submit();" aria-label="Filter by period">
                <option value="all" <?= $periodKey === 'all' ? 'selected' : '' ?>>All Dates</option>
                <option value="last_7" <?= $periodKey === 'last_7' ? 'selected' : '' ?>>Last 7 Days</option>
                <option value="last_30" <?= $periodKey === 'last_30' ? 'selected' : '' ?>>Last 30 Days</option>
                <option value="month_to_date" <?= $periodKey === 'month_to_date' ? 'selected' : '' ?>>This Month</option>
            </select>

            <a href="<?= esc($printUrl, 'attr') ?>" class="btn btn-default btn-sm">
                <?= AzaIcons::ui('printer', 14) ?>
                <span>Print Register</span>
            </a>
        </form>
    </div>

    <div class="aza-exp-kpi-strip">
        <div class="aza-exp-kpi-card">
            <span class="aza-exp-kpi-lbl">Total Expenditure</span>
            <span class="aza-exp-kpi-val"><?= esc($fmtMoney($sumTotal)) ?></span>
            <span class="aza-exp-kpi-sub"><?= count($expenses) ?> entries</span>
        </div>
        <div class="aza-exp-kpi-card">
            <span class="aza-exp-kpi-lbl">Net Expense (Base)</span>
            <span class="aza-exp-kpi-val"><?= esc($fmtMoney($sumNet)) ?></span>
            <span class="aza-exp-kpi-sub">Before tax / VAT</span>
        </div>
        <div class="aza-exp-kpi-card">
            <span class="aza-exp-kpi-lbl">Total Included Tax</span>
            <span class="aza-exp-kpi-val" style="color:#017E84;"><?= esc($fmtMoney($sumTax)) ?></span>
            <span class="aza-exp-kpi-sub">Input VAT</span>
        </div>
        <div class="aza-exp-kpi-card">
            <span class="aza-exp-kpi-lbl">Pending Approval</span>
            <span class="aza-exp-kpi-val" style="color:#b45309;"><?= (int) ($counts['pending_approval'] ?? 0) ?></span>
            <span class="aza-exp-kpi-sub"><?= esc($fmtMoney((float) ($counts['pending_spend'] ?? 0.0))) ?></span>
        </div>
    </div>

    <?php if ($expenses === []): ?>
        <div class="aza-exp-empty">
            <h2>No Expense Data in Selected Scope.</h2>
            <p>Adjust your category or date filters, or record a new expense to see live spending analytics.</p>
            <a href="<?= site_url('expenses/view/-1') ?>" class="btn btn-primary btn-sm">Record Expense</a>
        </div>
    <?php else: ?>
        <div style="padding:14px 16px 0;">
            <div class="aza-exp-graph-grid">
                <div class="aza-exp-graph-card">
                    <h3>Spend by Category</h3>
                    <?php foreach (array_slice($byCategory, 0, 10) as $cRow): ?>
                        <?php $pct = max(4, (int) round(((float) $cRow['total'] / $maxCat) * 100)); ?>
                        <div class="aza-exp-bar-row">
                            <span class="aza-exp-bar-lbl"><?= esc($cRow['label']) ?> (<?= (int) $cRow['count'] ?>)</span>
                            <div class="aza-exp-bar-track">
                                <div class="aza-exp-bar-fill" style="width:<?= $pct ?>%;"></div>
                            </div>
                            <span class="aza-exp-bar-val"><?= esc($fmtMoney((float) $cRow['total'])) ?></span>
                        </div>
                    <?php endforeach; ?>
                </div>

                <div class="aza-exp-graph-card">
                    <h3>Spend by Payment Method</h3>
                    <?php foreach ($byPayment as $pRow): ?>
                        <?php $pct = max(4, (int) round(((float) $pRow['total'] / $maxPay) * 100)); ?>
                        <div class="aza-exp-bar-row">
                            <span class="aza-exp-bar-lbl"><?= esc($pRow['label']) ?> (<?= (int) $pRow['count'] ?>)</span>
                            <div class="aza-exp-bar-track">
                                <div class="aza-exp-bar-fill is-teal" style="width:<?= $pct ?>%;"></div>
                            </div>
                            <span class="aza-exp-bar-val"><?= esc($fmtMoney((float) $pRow['total'])) ?></span>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>

        <div class="aza-exp-table-wrap">
            <table class="aza-exp-table">
                <thead>
                    <tr>
                        <th>Ref</th>
                        <th>Date</th>
                        <th>Description</th>
                        <th>Category</th>
                        <th>Vendor / Employee</th>
                        <th>Paid By</th>
                        <th class="is-num">Net</th>
                        <th class="is-num">Tax</th>
                        <th class="is-num">Total</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($expenses as $exp): ?>
                        <?php $editUrl = site_url('expenses/view/' . (int) $exp['expense_id']); ?>
                        <tr class="js-exp-clickable-row" data-href="<?= esc($editUrl, 'attr') ?>">
                            <td style="white-space:nowrap;"><a href="<?= esc($editUrl, 'attr') ?>" class="aza-exp-ref-link"><?= esc($exp['reference']) ?></a></td>
                            <td class="text-muted" style="white-space:nowrap;"><?= esc($exp['date_label']) ?></td>
                            <td><?= esc($exp['title']) ?></td>
                            <td><span class="aza-exp-cat-tag"><?= esc($exp['category_name']) ?></span></td>
                            <td style="white-space:nowrap;"><?= esc($exp['supplier_name'] !== '' ? $exp['supplier_name'] : $exp['employee_name']) ?></td>
                            <td style="white-space:nowrap;"><?= esc($exp['payment_type']) ?></td>
                            <td class="is-num"><?= esc($fmtMoney((float) $exp['amount'])) ?></td>
                            <td class="is-num text-muted"><?= esc($fmtMoney((float) $exp['tax_amount'])) ?></td>
                            <td class="is-num"><strong><?= esc($fmtMoney((float) $exp['total_amount'])) ?></strong></td>
                            <td><span class="aza-exp-pill is-<?= esc($exp['status_tone'], 'attr') ?>"><?= esc($exp['status_label']) ?></span></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
                <tfoot>
                    <tr>
                        <td colspan="6">Total (<?= count($expenses) ?>)</td>
                        <td class="is-num"><?= esc($fmtMoney($sumNet)) ?></td>
                        <td class="is-num"><?= esc($fmtMoney($sumTax)) ?></td>
                        <td class="is-num"><?= esc($fmtMoney($sumTotal)) ?></td>
                        <td></td>
                    </tr>
                </tfoot>
            </table>
        </div>
    <?php endif; ?>
</div>

<?= view('partial/footer') ?>
