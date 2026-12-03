<?php
/**
 * @var string                     $activeStatus
 * @var string                     $searchQuery
 * @var int                        $filterRunId
 * @var list<array<string, mixed>> $payslips
 * @var int                        $totalPayslips
 * @var array<string, int>         $counts
 * @var float                      $sumBasic
 * @var float                      $sumAllowances
 * @var float                      $sumDeductions
 * @var float                      $sumTotalCost
 * @var float                      $sumNet
 * @var int                        $page
 * @var int                        $perPage
 * @var string                     $currencySymbol
 * @var string|null                $success
 * @var string|null                $error
 */

use App\Libraries\AzaIcons;

$startIdx = $totalPayslips > 0 ? (($page - 1) * $perPage) + 1 : 0;
$endIdx   = min($totalPayslips, $page * $perPage);
$hasPrev  = $page > 1;
$hasNext  = $endIdx < $totalPayslips;

$buildUrl = static function (array $overrides = []) use ($activeStatus, $searchQuery, $filterRunId, $page): string {
    $params = [
        'status' => array_key_exists('status', $overrides) ? $overrides['status'] : $activeStatus,
        'q'      => array_key_exists('q', $overrides) ? $overrides['q'] : $searchQuery,
        'run_id' => array_key_exists('run_id', $overrides) ? $overrides['run_id'] : $filterRunId,
        'page'   => $overrides['page'] ?? $page,
    ];

    if ($params['status'] === '' || $params['status'] === 'all') {
        unset($params['status']);
    }
    if ($params['q'] === '' || $params['q'] === null) {
        unset($params['q']);
    }
    if ((int) $params['run_id'] <= 0) {
        unset($params['run_id']);
    }
    if ((int) $params['page'] <= 1) {
        unset($params['page']);
    }

    $qs = http_build_query($params);

    return site_url('payroll/payslips') . ($qs !== '' ? '?' . $qs : '');
};

$chips = [
    'all'      => 'All',
    'draft'    => 'Draft',
    'approved' => 'Validated',
    'paid'     => 'Paid',
];

$fmtMoney = static fn (float $v): string => ($currencySymbol !== '' ? $currencySymbol . ' ' : '') . number_format($v, 2);
?>

<?= view('partial/header') ?>

<div
    class="aza-pay-shell aza-fullbleed"
    id="aza-pay-shell"
    data-view-key="aza_pay_slips_view"
    data-view-mode="list"
>
    <div class="aza-pay-cp print_hide">
        <div class="aza-pay-cp-left">
            <a href="<?= site_url('payroll/payslip/new') ?>" class="btn btn-primary btn-sm">New Off-Cycle</a>
            <button type="button" class="btn btn-primary btn-sm aza-pay-d-only" data-toggle="modal" data-target="#azaNewPayRunModal">
                Pay Run
            </button>
            <h1 class="aza-pay-cp-title">Employee Payslips</h1>
            <div class="dropdown">
                <button type="button" class="aza-pay-actions-dot dropdown-toggle" data-toggle="dropdown" aria-label="Payslip actions">
                    <?= AzaIcons::ui('more-vertical', 16) ?>
                </button>
                <ul class="dropdown-menu">
                    <li><a href="<?= site_url('payroll/runs') ?>">All Pay Runs</a></li>
                    <li><a href="<?= site_url('payroll/salaryStructures') ?>">Salary Structures</a></li>
                    <li><a href="<?= site_url('payroll/report') ?>">Payroll Summary Report</a></li>
                </ul>
            </div>
        </div>

        <div class="aza-pay-cp-center" id="aza-pay-search-slot">
            <form method="get" action="<?= site_url('payroll/payslips') ?>" class="aza-sales-search-form">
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
                <span id="aza-pay-pager-count"><?= $startIdx ?>&ndash;<?= $endIdx ?> / <?= $totalPayslips ?></span>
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
                <button type="button" class="aza-bi-seg-btn is-active" data-pay-view="list" title="List view" aria-label="List view">
                    <?= AzaIcons::ui('list', 15) ?>
                </button>
                <button type="button" class="aza-bi-seg-btn" data-pay-view="kanban" title="Kanban view" aria-label="Kanban view">
                    <?= AzaIcons::ui('layout-grid', 15) ?>
                </button>
            </div>

            <button type="button" class="aza-cp-icon-btn aza-pay-m-only" id="aza-pay-m-search-btn" aria-label="Search">
                <?= AzaIcons::ui('search', 17) ?>
            </button>
        </div>
    </div>

    <div class="aza-acc-filter-bar print_hide" role="navigation" aria-label="Payslip status filters">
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

    <?php if ($payslips === []): ?>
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
            <h2>No Payslips.</h2>
            <p>The Payslip is the computation of the pay based on a period of time for an employee. It computes the Net salary according to the salary rules and structures.</p>
            <a href="<?= site_url('payroll/payslip/new') ?>" class="btn btn-default btn-sm">Create a Payslip</a>
        </div>
    <?php else: ?>
        <div class="aza-pay-table-wrap">
            <table class="aza-pay-table">
                <thead>
                    <tr>
                        <th>Employee</th>
                        <th>Period</th>
                        <th>Pay Run</th>
                        <th class="is-num">Worked Hours</th>
                        <th class="is-num">Total Cost</th>
                        <th class="is-num">Basic Wage</th>
                        <th class="is-num">Net Wage</th>
                        <th>Status</th>
                        <th class="is-num print_hide">Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($payslips as $slip): ?>
                        <?php
                        $slipUrl   = site_url('payroll/payslip/' . (int) $slip['payroll_item_id']);
                        $runUrl    = site_url('payroll/items/' . (int) $slip['payroll_run_id']);
                        $searchStr = strtolower($slip['employee_name'] . ' ' . $slip['run_reference'] . ' ' . $slip['period_label'] . ' ' . $slip['status_label']);
                        ?>
                        <tr class="js-pay-clickable-row" data-href="<?= esc($slipUrl, 'attr') ?>" data-pay-search="<?= esc($searchStr, 'attr') ?>">
                            <td><a href="<?= esc($slipUrl, 'attr') ?>" class="aza-pay-ref-link"><?= esc($slip['employee_name']) ?></a></td>
                            <td><?= esc($slip['period_label']) ?></td>
                            <td><a href="<?= esc($runUrl, 'attr') ?>" class="aza-pay-ref-link"><?= esc($slip['run_reference']) ?></a></td>
                            <td class="is-num"><?= number_format((float) $slip['total_hours'], 2) ?>h</td>
                            <td class="is-num"><?= esc($fmtMoney((float) $slip['total_cost'])) ?></td>
                            <td class="is-num"><?= esc($fmtMoney((float) $slip['basic_salary'])) ?></td>
                            <td class="is-num"><strong><?= esc($fmtMoney((float) $slip['net_pay'])) ?></strong></td>
                            <td><span class="aza-pay-pill is-<?= esc($slip['status_tone'], 'attr') ?>"><?= esc($slip['status_label']) ?></span></td>
                            <td class="is-num print_hide">
                                <a href="<?= esc($slipUrl, 'attr') ?>" class="btn btn-default btn-xs">Open</a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
                <tfoot>
                    <tr>
                        <td colspan="4">Total (<?= $totalPayslips ?>)</td>
                        <td class="is-num"><?= esc($fmtMoney($sumTotalCost)) ?></td>
                        <td class="is-num"><?= esc($fmtMoney($sumBasic)) ?></td>
                        <td class="is-num"><?= esc($fmtMoney($sumNet)) ?></td>
                        <td colspan="2"></td>
                    </tr>
                </tfoot>
            </table>
        </div>

        <div class="aza-pay-kanban">
            <?php foreach ($payslips as $slip): ?>
                <?php
                $slipUrl   = site_url('payroll/payslip/' . (int) $slip['payroll_item_id']);
                $searchStr = strtolower($slip['employee_name'] . ' ' . $slip['run_reference'] . ' ' . $slip['period_label'] . ' ' . $slip['status_label']);
                ?>
                <a href="<?= esc($slipUrl, 'attr') ?>" class="aza-pay-card" data-pay-search="<?= esc($searchStr, 'attr') ?>">
                    <div class="aza-pay-card-row">
                        <span class="aza-pay-card-title"><?= esc($slip['employee_name']) ?></span>
                        <span class="aza-pay-card-amount"><?= esc($fmtMoney((float) $slip['net_pay'])) ?></span>
                    </div>
                    <div class="aza-pay-card-row">
                        <span class="aza-pay-card-meta"><?= esc($slip['run_reference']) ?> &middot; <?= esc($slip['period_label']) ?></span>
                        <span class="aza-pay-pill is-<?= esc($slip['status_tone'], 'attr') ?>"><?= esc($slip['status_label']) ?></span>
                    </div>
                </a>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>

<?= view('payroll/_new_pay_run_modal') ?>
<?= view('partial/footer') ?>
