<?php
/**
 * @var string                     $activeStatus
 * @var string                     $searchQuery
 * @var list<array<string, mixed>> $runs
 * @var list<array<string, mixed>> $allRuns
 * @var int                        $totalRuns
 * @var array<string, int>         $counts
 * @var float                      $sumGross
 * @var float                      $sumNet
 * @var int                        $page
 * @var int                        $perPage
 * @var string                     $currencySymbol
 * @var string|null                $success
 * @var string|null                $error
 */

use App\Libraries\AzaIcons;

$startIdx = $totalRuns > 0 ? (($page - 1) * $perPage) + 1 : 0;
$endIdx   = min($totalRuns, $page * $perPage);
$hasPrev  = $page > 1;
$hasNext  = $endIdx < $totalRuns;

$buildUrl = static function (array $overrides = []) use ($activeStatus, $searchQuery, $page): string {
    $params = [
        'status' => array_key_exists('status', $overrides) ? $overrides['status'] : $activeStatus,
        'q'      => array_key_exists('q', $overrides) ? $overrides['q'] : $searchQuery,
        'page'   => $overrides['page'] ?? $page,
    ];

    if ($params['status'] === '' || $params['status'] === 'all') {
        unset($params['status']);
    }
    if ($params['q'] === '' || $params['q'] === null) {
        unset($params['q']);
    }
    if ((int) $params['page'] <= 1) {
        unset($params['page']);
    }

    $qs = http_build_query($params);

    return site_url('payroll/runs') . ($qs !== '' ? '?' . $qs : '');
};

$chips = [
    'all'      => 'All',
    'draft'    => 'Draft',
    'approved' => 'Approved',
    'paid'     => 'Paid',
];

$fmtMoney = static fn (float $v): string => ($currencySymbol !== '' ? $currencySymbol . ' ' : '') . number_format($v, 2);
$maxGraph = 1.0;

foreach ($runs as $r) {
    $maxGraph = max($maxGraph, (float) $r['total_gross'], (float) $r['total_net']);
}
?>

<?= view('partial/header') ?>

<div
    class="aza-pay-shell aza-fullbleed"
    id="aza-pay-shell"
    data-view-key="aza_pay_runs_view"
    data-view-mode="list"
>
    <!-- Odoo 19 3-Slot Control Panel -->
    <div class="aza-pay-cp print_hide">
        <div class="aza-pay-cp-left">
            <button type="button" class="btn btn-primary btn-sm" data-toggle="modal" data-target="#azaNewPayRunModal">
                New
            </button>
            <h1 class="aza-pay-cp-title">Pay Runs</h1>
            <div class="dropdown">
                <button type="button" class="aza-pay-actions-dot dropdown-toggle" data-toggle="dropdown" aria-label="Pay run actions">
                    <?= AzaIcons::ui('more-vertical', 16) ?>
                </button>
                <ul class="dropdown-menu">
                    <li><a href="<?= site_url('payroll/payslip/new') ?>">New Off-Cycle Payslip</a></li>
                    <li><a href="<?= site_url('payroll/salaryStructures') ?>">Salary Structures</a></li>
                    <li><a href="<?= site_url('payroll/report') ?>">Payroll Summary Report</a></li>
                    <li class="divider"></li>
                    <li>
                        <a href="#" id="aza-pay-delete-selected" data-delete-url="<?= site_url('payroll/delete') ?>" data-confirm="<?= esc(lang('Payroll.confirm_delete'), 'attr') ?>" style="color:#b91c1c;">
                            Delete Selected
                        </a>
                    </li>
                </ul>
            </div>
        </div>

        <div class="aza-pay-cp-center" id="aza-pay-search-slot">
            <form method="get" action="<?= site_url('payroll/runs') ?>" class="aza-sales-search-form">
                <?php if ($activeStatus !== '' && $activeStatus !== 'all'): ?>
                    <input type="hidden" name="status" value="<?= esc($activeStatus, 'attr') ?>">
                <?php endif; ?>
                <div class="aza-sales-search-pill">
                    <span class="aza-bi-search-icon"><?= AzaIcons::ui('search', 15) ?></span>
                    <?php if ($activeStatus !== '' && $activeStatus !== 'all' && isset($chips[$activeStatus])): ?>
                        <span class="aza-sales-facet">
                            <span><?= esc($chips[$activeStatus]) ?></span>
                            <a href="<?= esc($buildUrl(['status' => 'all', 'page' => 1]), 'attr') ?>" aria-label="Clear filter">
                                <?= AzaIcons::ui('x', 12) ?>
                            </a>
                        </span>
                    <?php endif; ?>
                    <input
                        type="search"
                        id="aza-pay-live-search"
                        name="q"
                        class="aza-sales-search-input"
                        value="<?= esc($searchQuery, 'attr') ?>"
                        placeholder="Search..."
                        autocomplete="off"
                    >
                </div>
            </form>
        </div>

        <div class="aza-pay-cp-right">
            <div class="aza-sales-pager aza-pay-d-only">
                <span id="aza-pay-pager-count"><?= $startIdx ?>&ndash;<?= $endIdx ?> / <?= $totalRuns ?></span>
                <div class="aza-bi-steppers">
                    <a href="<?= $hasPrev ? esc($buildUrl(['page' => $page - 1]), 'attr') : '#' ?>" class="aza-bi-step-btn<?= ! $hasPrev ? ' is-disabled' : '' ?>" aria-label="Previous">
                        <?= AzaIcons::ui('chevron-left', 15) ?>
                    </a>
                    <a href="<?= $hasNext ? esc($buildUrl(['page' => $page + 1]), 'attr') : '#' ?>" class="aza-bi-step-btn<?= ! $hasNext ? ' is-disabled' : '' ?>" aria-label="Next">
                        <?= AzaIcons::ui('chevron-right', 15) ?>
                    </a>
                </div>
            </div>

            <div class="aza-bi-segmented aza-pay-d-only" role="group" aria-label="View switcher">
                <button type="button" class="aza-bi-seg-btn" data-pay-view="kanban" title="Kanban" aria-label="Kanban view">
                    <?= AzaIcons::ui('layout-grid', 15) ?>
                </button>
                <button type="button" class="aza-bi-seg-btn" data-pay-view="graph" title="Graph" aria-label="Graph view">
                    <?= AzaIcons::ui('bar-chart', 15) ?>
                </button>
                <button type="button" class="aza-bi-seg-btn is-active" data-pay-view="list" title="List" aria-label="List view">
                    <?= AzaIcons::ui('list', 15) ?>
                </button>
            </div>

            <button type="button" class="aza-cp-icon-btn aza-pay-m-only" id="aza-pay-m-search-btn" aria-label="Search">
                <?= AzaIcons::ui('search', 17) ?>
            </button>
        </div>
    </div>

    <!-- Filter Chips Strip -->
    <div class="aza-acc-filter-bar print_hide" role="navigation" aria-label="Pay run status filters">
        <?php foreach ($chips as $key => $label): ?>
            <?php $isCurrent = ($activeStatus === '' && $key === 'all') || $activeStatus === $key; ?>
            <a href="<?= esc($buildUrl(['status' => $key, 'page' => 1]), 'attr') ?>" class="aza-acc-chip<?= $isCurrent ? ' is-active' : '' ?>">
                <span><?= esc($label) ?></span>
                <span class="aza-acc-chip-count"><?= (int) ($counts[$key] ?? 0) ?></span>
            </a>
        <?php endforeach; ?>
    </div>

    <?php if (! empty($success)): ?>
        <div class="alert alert-success alert-dismissible print_hide" style="margin:10px 16px 0;">
            <button type="button" class="close" data-dismiss="alert">&times;</button>
            <?= esc($success) ?>
        </div>
    <?php endif; ?>
    <?php if (! empty($error)): ?>
        <div class="alert alert-danger alert-dismissible print_hide" style="margin:10px 16px 0;">
            <button type="button" class="close" data-dismiss="alert">&times;</button>
            <?= esc($error) ?>
        </div>
    <?php endif; ?>

    <?php if ($runs === []): ?>
        <div class="aza-pay-empty">
            <div class="aza-pay-empty-icon" aria-hidden="true">
                <svg width="96" height="96" viewBox="0 0 96 96" fill="none">
                    <circle cx="48" cy="52" r="32" fill="#714B67"/>
                    <path d="M29 14h26l14 14v50a4 4 0 0 1-4 4H29a4 4 0 0 1-4-4V18a4 4 0 0 1 4-4z" fill="#ffffff" stroke="#9ca3af" stroke-width="2"/>
                    <path d="M55 14v14h14" stroke="#9ca3af" stroke-width="2"/>
                    <circle cx="40" cy="40" r="2.2" fill="#6b7280"/>
                    <circle cx="56" cy="40" r="2.2" fill="#6b7280"/>
                    <path d="M38 48c4 5 16 5 20 0" stroke="#6b7280" stroke-width="2" stroke-linecap="round"/>
                    <rect x="33" y="59" width="30" height="5" rx="2" fill="#e5e7eb"/>
                    <rect x="33" y="68" width="22" height="5" rx="2" fill="#e5e7eb"/>
                </svg>
            </div>
            <h2>No Pay Runs.</h2>
            <p>A Pay Run is a batch of individual payslips processed together for a specific pay period, including wages, taxes, and deductions.</p>
            <button type="button" class="btn btn-default btn-sm" data-toggle="modal" data-target="#azaNewPayRunModal">
                Create a Pay Run
            </button>
        </div>
    <?php else: ?>
        <!-- High-Density List View -->
        <div class="aza-pay-table-wrap">
            <table class="aza-pay-table">
                <thead>
                    <tr>
                        <th style="width:34px;"><input type="checkbox" id="aza-pay-select-all" aria-label="Select all"></th>
                        <th>Name</th>
                        <th>Period</th>
                        <th class="is-num">Payslips</th>
                        <th class="is-num">Total Cost</th>
                        <th class="is-num">Net</th>
                        <th>Status</th>
                        <th>Notes</th>
                        <th class="is-num print_hide">Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($runs as $run): ?>
                        <?php
                        $runUrl    = site_url('payroll/items/' . (int) $run['payroll_run_id']);
                        $searchStr = strtolower($run['reference'] . ' ' . $run['period_label'] . ' ' . $run['status_label'] . ' ' . $run['notes']);
                        ?>
                        <tr class="js-pay-clickable-row" data-href="<?= esc($runUrl, 'attr') ?>" data-pay-search="<?= esc($searchStr, 'attr') ?>">
                            <td><input type="checkbox" class="js-pay-row-check" value="<?= (int) $run['payroll_run_id'] ?>" aria-label="Select pay run"></td>
                            <td><a href="<?= esc($runUrl, 'attr') ?>" class="aza-pay-ref-link"><?= esc($run['reference']) ?></a></td>
                            <td><?= esc($run['period_label']) ?></td>
                            <td class="is-num"><?= (int) $run['employees_count'] ?></td>
                            <td class="is-num"><?= esc($fmtMoney((float) $run['total_gross'])) ?></td>
                            <td class="is-num"><strong><?= esc($fmtMoney((float) $run['total_net'])) ?></strong></td>
                            <td><span class="aza-pay-pill is-<?= esc($run['status_tone'], 'attr') ?>"><?= esc($run['status_label']) ?></span></td>
                            <td class="text-muted"><?= esc($run['notes'] ?: '—') ?></td>
                            <td class="is-num print_hide">
                                <div style="display:inline-flex; gap:6px;">
                                    <?php if ($run['status'] === 'draft'): ?>
                                        <button
                                            type="button"
                                            class="btn btn-primary btn-xs js-pay-post-action"
                                            data-url="<?= site_url('payroll/approve/' . (int) $run['payroll_run_id']) ?>"
                                            data-confirm="<?= esc(lang('Payroll.confirm_approve'), 'attr') ?>"
                                        >Approve</button>
                                    <?php elseif ($run['status'] === 'approved'): ?>
                                        <button
                                            type="button"
                                            class="btn btn-success btn-xs js-pay-post-action"
                                            data-url="<?= site_url('payroll/pay/' . (int) $run['payroll_run_id']) ?>"
                                            data-confirm="<?= esc(lang('Payroll.confirm_pay'), 'attr') ?>"
                                        >Mark Paid</button>
                                    <?php endif; ?>
                                    <a href="<?= esc($runUrl, 'attr') ?>" class="btn btn-default btn-xs">Journal</a>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
                <tfoot>
                    <tr>
                        <td colspan="4">Total (<?= $totalRuns ?>)</td>
                        <td class="is-num"><?= esc($fmtMoney($sumGross)) ?></td>
                        <td class="is-num"><?= esc($fmtMoney($sumNet)) ?></td>
                        <td colspan="3"></td>
                    </tr>
                </tfoot>
            </table>
        </div>

        <!-- Kanban Cards View (Mobile Default + Desktop Toggle) -->
        <div class="aza-pay-kanban">
            <?php foreach ($runs as $run): ?>
                <?php
                $runUrl    = site_url('payroll/items/' . (int) $run['payroll_run_id']);
                $searchStr = strtolower($run['reference'] . ' ' . $run['period_label'] . ' ' . $run['status_label'] . ' ' . $run['notes']);
                ?>
                <a href="<?= esc($runUrl, 'attr') ?>" class="aza-pay-card" data-pay-search="<?= esc($searchStr, 'attr') ?>">
                    <div class="aza-pay-card-row">
                        <span class="aza-pay-card-title"><?= esc($run['reference']) ?></span>
                        <span class="aza-pay-card-amount"><?= esc($fmtMoney((float) $run['total_net'])) ?></span>
                    </div>
                    <div class="aza-pay-card-row">
                        <span class="aza-pay-card-meta"><?= esc($run['period_label']) ?></span>
                        <span class="aza-pay-pill is-<?= esc($run['status_tone'], 'attr') ?>"><?= esc($run['status_label']) ?></span>
                    </div>
                    <div class="aza-pay-card-footer">
                        <span class="aza-pay-card-meta"><?= (int) $run['employees_count'] ?> employee<?= (int) $run['employees_count'] === 1 ? '' : 's' ?></span>
                        <span class="aza-pay-ref-link" style="font-size:12px;">Open Payslips &rsaquo;</span>
                    </div>
                </a>
            <?php endforeach; ?>
        </div>

        <!-- Graph View -->
        <div class="aza-pay-graph-wrap">
            <div class="aza-pay-graph-card">
                <div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:10px; margin-bottom:8px;">
                    <h3 style="margin:0; font-size:15px; font-weight:600;">Pay Runs: Gross Cost vs Net Pay</h3>
                    <div style="display:flex; gap:14px; font-size:12px; color:#6b7280;">
                        <span><i style="display:inline-block;width:10px;height:10px;background:#cbb4c5;border-radius:2px;margin-right:4px;"></i>Total Cost</span>
                        <span><i style="display:inline-block;width:10px;height:10px;background:#714B67;border-radius:2px;margin-right:4px;"></i>Net Pay</span>
                    </div>
                </div>
                <div class="aza-pay-graph-bars">
                    <?php foreach (array_slice(array_reverse($runs), -10) as $run): ?>
                        <?php
                        $grossPct = max(4, (int) round(((float) $run['total_gross'] / $maxGraph) * 100));
                        $netPct   = max(4, (int) round(((float) $run['total_net'] / $maxGraph) * 100));
                        ?>
                        <div class="aza-pay-graph-col">
                            <div class="aza-pay-graph-pair" title="<?= esc($run['reference'] . ': Net ' . $fmtMoney((float) $run['total_net']), 'attr') ?>">
                                <div class="aza-pay-graph-bar is-gross" style="height:<?= $grossPct ?>%;"></div>
                                <div class="aza-pay-graph-bar is-net" style="height:<?= $netPct ?>%;"></div>
                            </div>
                            <span class="aza-pay-graph-lbl"><?= esc($run['reference']) ?></span>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
    <?php endif; ?>
</div>

<?= view('payroll/_new_pay_run_modal') ?>
<?= view('partial/footer') ?>
