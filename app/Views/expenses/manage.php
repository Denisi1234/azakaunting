<?php
/**
 * @var list<array<string, mixed>> $expenses
 * @var int                        $totalExpenses
 * @var array<string, mixed>       $counts
 * @var float                      $sumNet
 * @var float                      $sumTax
 * @var float                      $sumTotal
 * @var list<array<string, mixed>> $byCategory
 * @var list<array<string, mixed>> $byPayment
 * @var list<array<string, mixed>> $categories
 * @var string                     $activeStatus
 * @var string                     $activePayment
 * @var int                        $activeCategoryId
 * @var string                     $periodKey
 * @var string                     $searchQuery
 * @var int                        $page
 * @var int                        $perPage
 * @var string                     $currencySymbol
 * @var bool                       $canApprove
 * @var string|null                $success
 * @var string|null                $error
 */

use App\Libraries\AzaIcons;

$startIdx = $totalExpenses > 0 ? (($page - 1) * $perPage) + 1 : 0;
$endIdx   = min($totalExpenses, $page * $perPage);
$hasPrev  = $page > 1;
$hasNext  = $endIdx < $totalExpenses;

$buildUrl = static function (array $overrides = []) use ($activeStatus, $activePayment, $activeCategoryId, $periodKey, $searchQuery, $page): string {
    $params = [
        'status'      => array_key_exists('status', $overrides) ? $overrides['status'] : $activeStatus,
        'payment'     => array_key_exists('payment', $overrides) ? $overrides['payment'] : $activePayment,
        'category_id' => array_key_exists('category_id', $overrides) ? $overrides['category_id'] : $activeCategoryId,
        'period'      => array_key_exists('period', $overrides) ? $overrides['period'] : $periodKey,
        'q'           => array_key_exists('q', $overrides) ? $overrides['q'] : $searchQuery,
        'page'        => $overrides['page'] ?? $page,
    ];

    if ($params['status'] === '' || $params['status'] === 'all') {
        unset($params['status']);
    }
    if ($params['payment'] === '') {
        unset($params['payment']);
    }
    if ((int) $params['category_id'] <= 0) {
        unset($params['category_id']);
    }
    if ($params['period'] === '' || $params['period'] === 'all') {
        unset($params['period']);
    }
    if ($params['q'] === '' || $params['q'] === null) {
        unset($params['q']);
    }
    if ((int) $params['page'] <= 1) {
        unset($params['page']);
    }

    $qs = http_build_query($params);

    return site_url('expenses') . ($qs !== '' ? '?' . $qs : '');
};

$reportQs = http_build_query(array_filter([
    'status'      => ($activeStatus !== '' && $activeStatus !== 'all') ? $activeStatus : null,
    'payment'     => $activePayment !== '' ? $activePayment : null,
    'category_id' => $activeCategoryId > 0 ? $activeCategoryId : null,
    'period'      => ($periodKey !== '' && $periodKey !== 'all') ? $periodKey : null,
    'q'           => $searchQuery !== '' ? $searchQuery : null,
]));
$printRegUrl = site_url('expenses/reportPrint') . ($reportQs !== '' ? '?' . $reportQs : '');

$chips = [
    'all'              => ['label' => 'All Expenses', 'count' => (int) ($counts['all'] ?? 0)],
    'approved'         => ['label' => 'Approved', 'count' => (int) ($counts['approved'] ?? 0)],
    'pending_approval' => ['label' => 'Pending Approval', 'count' => (int) ($counts['pending_approval'] ?? 0)],
    'deleted'          => ['label' => 'Deleted', 'count' => (int) ($counts['deleted'] ?? 0)],
];

$fmtMoney = static fn (float $v): string => ($currencySymbol !== '' ? $currencySymbol . ' ' : '') . number_format($v, 2);
$maxCat   = 1.0;

foreach ($byCategory as $cRow) {
    $maxCat = max($maxCat, (float) $cRow['total']);
}
$maxPay = 1.0;

foreach ($byPayment as $pRow) {
    $maxPay = max($maxPay, (float) $pRow['total']);
}
?>

<?= view('partial/header') ?>

<div
    class="aza-exp-shell aza-fullbleed"
    id="aza-exp-shell"
    data-view-key="aza_expenses_view"
    data-view-mode="list"
>
    <!-- Odoo 19 3-Slot Control Panel -->
    <div class="aza-exp-cp print_hide">
        <div class="aza-exp-cp-left">
            <a href="<?= site_url('expenses/view/-1') ?>" class="btn btn-primary btn-sm">New</a>
            <h1 class="aza-exp-cp-title">Expenses</h1>
            <div class="dropdown">
                <button type="button" class="aza-exp-actions-dot dropdown-toggle" data-toggle="dropdown" aria-label="Expense actions">
                    <?= AzaIcons::ui('more-vertical', 16) ?>
                </button>
                <ul class="dropdown-menu">
                    <li><a href="#" data-toggle="modal" data-target="#azaNewExpCategoryModal">New Category</a></li>
                    <li><a href="<?= site_url('expenses_categories') ?>">Expense Categories</a></li>
                    <li><a href="<?= site_url('expenses/report') ?>">Expense Analysis</a></li>
                    <li><a href="<?= esc($printRegUrl, 'attr') ?>">Print Register</a></li>
                    <li class="divider"></li>
                    <?php if ($activeStatus === 'deleted'): ?>
                        <li>
                            <a href="#" id="aza-exp-restore-selected" data-url="<?= site_url('expenses/restore') ?>" data-confirm="<?= esc(lang('Expenses.confirm_restore'), 'attr') ?>">
                                Restore Selected
                            </a>
                        </li>
                    <?php else: ?>
                        <li>
                            <a href="#" id="aza-exp-delete-selected" data-url="<?= site_url('expenses/delete') ?>" data-confirm="<?= esc(lang('Expenses.confirm_delete'), 'attr') ?>" style="color:#b91c1c;">
                                Delete Selected
                            </a>
                        </li>
                    <?php endif; ?>
                </ul>
            </div>
        </div>

        <div class="aza-exp-cp-center" id="aza-exp-search-slot">
            <form method="get" action="<?= site_url('expenses') ?>" class="aza-sales-search-form">
                <?php if ($activeStatus !== '' && $activeStatus !== 'all'): ?>
                    <input type="hidden" name="status" value="<?= esc($activeStatus, 'attr') ?>">
                <?php endif; ?>
                <?php if ($activePayment !== ''): ?>
                    <input type="hidden" name="payment" value="<?= esc($activePayment, 'attr') ?>">
                <?php endif; ?>
                <?php if ($activeCategoryId > 0): ?>
                    <input type="hidden" name="category_id" value="<?= $activeCategoryId ?>">
                <?php endif; ?>
                <?php if ($periodKey !== '' && $periodKey !== 'all'): ?>
                    <input type="hidden" name="period" value="<?= esc($periodKey, 'attr') ?>">
                <?php endif; ?>

                <div class="aza-sales-search-pill">
                    <span class="aza-bi-search-icon"><?= AzaIcons::ui('search', 15) ?></span>
                    <?php if ($activeStatus !== '' && $activeStatus !== 'all' && isset($chips[$activeStatus])): ?>
                        <span class="aza-sales-facet">
                            <span><?= esc($chips[$activeStatus]['label']) ?></span>
                            <a href="<?= esc($buildUrl(['status' => 'all', 'page' => 1]), 'attr') ?>" aria-label="Clear status">
                                <?= AzaIcons::ui('x', 12) ?>
                            </a>
                        </span>
                    <?php endif; ?>
                    <?php if ($activePayment !== ''): ?>
                        <span class="aza-sales-facet">
                            <span><?= esc(ucfirst($activePayment)) ?></span>
                            <a href="<?= esc($buildUrl(['payment' => '', 'page' => 1]), 'attr') ?>" aria-label="Clear payment">
                                <?= AzaIcons::ui('x', 12) ?>
                            </a>
                        </span>
                    <?php endif; ?>
                    <input
                        type="search"
                        id="aza-exp-live-search"
                        name="q"
                        class="aza-sales-search-input"
                        value="<?= esc($searchQuery, 'attr') ?>"
                        placeholder="Search ref, description, supplier, category..."
                        autocomplete="off"
                    >
                </div>
            </form>
        </div>

        <div class="aza-exp-cp-right">
            <div class="aza-sales-pager aza-exp-d-only">
                <span id="aza-exp-pager-count"><?= $startIdx ?>&ndash;<?= $endIdx ?> / <?= $totalExpenses ?></span>
                <div class="aza-bi-steppers">
                    <a href="<?= $hasPrev ? esc($buildUrl(['page' => $page - 1]), 'attr') : '#' ?>" class="aza-bi-step-btn<?= ! $hasPrev ? ' is-disabled' : '' ?>" aria-label="Previous">
                        <?= AzaIcons::ui('chevron-left', 15) ?>
                    </a>
                    <a href="<?= $hasNext ? esc($buildUrl(['page' => $page + 1]), 'attr') : '#' ?>" class="aza-bi-step-btn<?= ! $hasNext ? ' is-disabled' : '' ?>" aria-label="Next">
                        <?= AzaIcons::ui('chevron-right', 15) ?>
                    </a>
                </div>
            </div>

            <div class="aza-view-switcher aza-exp-d-only" role="group" aria-label="View switcher">
                <button type="button" class="is-active" data-exp-view="list" title="List view" aria-label="List view">
                    <?= AzaIcons::ui('list', 15) ?>
                </button>
                <button type="button" data-exp-view="kanban" title="Kanban view" aria-label="Kanban view">
                    <?= AzaIcons::ui('kanban', 15) ?>
                </button>
                <button type="button" data-exp-view="graph" title="Graph view" aria-label="Graph view">
                    <?= AzaIcons::ui('bar-chart', 15) ?>
                </button>
            </div>

            <a href="<?= esc($printRegUrl, 'attr') ?>" class="btn btn-default btn-sm aza-exp-d-only">
                <?= AzaIcons::ui('printer', 14) ?>
                <span>Print</span>
            </a>

            <button type="button" class="aza-cp-icon-btn aza-exp-m-only" id="aza-exp-m-search-btn" aria-label="Search">
                <?= AzaIcons::ui('search', 17) ?>
            </button>
        </div>
    </div>

    <!-- Filter Chips & Period/Category Controls -->
    <div class="aza-exp-filter-bar print_hide" role="navigation" aria-label="Expense filters">
        <div class="aza-exp-filter-chips">
            <?php foreach ($chips as $key => $meta): ?>
                <?php $isCurrent = ($activeStatus === '' && $key === 'all') || $activeStatus === $key; ?>
                <a href="<?= esc($buildUrl(['status' => $key, 'page' => 1]), 'attr') ?>" class="aza-acc-chip<?= $isCurrent ? ' is-active' : '' ?>">
                    <span><?= esc($meta['label']) ?></span>
                    <?php if ($meta['count'] > 0): ?>
                        <span class="text-muted" style="font-size:11px;">(<?= $meta['count'] ?>)</span>
                    <?php endif; ?>
                </a>
            <?php endforeach; ?>
        </div>

        <form method="get" action="<?= site_url('expenses') ?>" class="aza-exp-filter-right">
            <?php if ($activeStatus !== '' && $activeStatus !== 'all'): ?>
                <input type="hidden" name="status" value="<?= esc($activeStatus, 'attr') ?>">
            <?php endif; ?>
            <?php if ($searchQuery !== ''): ?>
                <input type="hidden" name="q" value="<?= esc($searchQuery, 'attr') ?>">
            <?php endif; ?>

            <select name="payment" onchange="this.form.submit();" aria-label="Filter by payment method">
                <option value="">All Payment Methods</option>
                <?php foreach (['Cash', 'Check', 'Credit Card', 'Debit Card', 'Due'] as $pm): ?>
                    <option value="<?= esc(strtolower($pm), 'attr') ?>" <?= strtolower($activePayment) === strtolower($pm) ? 'selected' : '' ?>><?= esc($pm) ?></option>
                <?php endforeach; ?>
            </select>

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
        </form>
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

    <!-- Odoo 19 Pipeline Chevron Summary Bar -->
    <div class="aza-exp-pipeline-bar print_hide">
        <a href="<?= esc($buildUrl(['status' => 'all', 'page' => 1]), 'attr') ?>" class="aza-exp-pipe-stage<?= ($activeStatus === '' || $activeStatus === 'all') ? ' is-active' : '' ?>">
            <span class="aza-exp-pipe-val"><?= esc($fmtMoney($sumTotal)) ?></span>
            <span class="aza-exp-pipe-lbl">Filtered Spend</span>
            <span class="aza-exp-pipe-sub"><?= $totalExpenses ?> record<?= $totalExpenses === 1 ? '' : 's' ?> &middot; <?= esc($fmtMoney($sumNet)) ?> net</span>
        </a>

        <span class="aza-exp-pipe-chevron" aria-hidden="true"><?= AzaIcons::ui('chevron-right', 18) ?></span>

        <a href="<?= esc($buildUrl(['status' => 'pending_approval', 'page' => 1]), 'attr') ?>" class="aza-exp-pipe-stage is-warn<?= $activeStatus === 'pending_approval' ? ' is-active' : '' ?>">
            <span class="aza-exp-pipe-val"><?= esc($fmtMoney((float) ($counts['pending_spend'] ?? 0.0))) ?></span>
            <span class="aza-exp-pipe-lbl">Waiting Approval</span>
            <span class="aza-exp-pipe-sub"><?= (int) ($counts['pending_approval'] ?? 0) ?> to validate</span>
        </a>

        <span class="aza-exp-pipe-chevron" aria-hidden="true"><?= AzaIcons::ui('chevron-right', 18) ?></span>

        <a href="<?= esc($buildUrl(['status' => 'approved', 'page' => 1]), 'attr') ?>" class="aza-exp-pipe-stage is-teal<?= $activeStatus === 'approved' ? ' is-active' : '' ?>">
            <span class="aza-exp-pipe-val"><?= esc($fmtMoney($sumTax)) ?></span>
            <span class="aza-exp-pipe-lbl">Included Tax / VAT</span>
            <span class="aza-exp-pipe-sub"><?= (int) ($counts['approved'] ?? 0) ?> approved &middot; <?= esc($fmtMoney((float) ($counts['total_spend'] ?? $sumTotal))) ?></span>
        </a>
    </div>

    <?php if ($expenses === []): ?>
        <div class="aza-exp-empty">
            <div class="aza-exp-empty-ico"><?= AzaIcons::ui('file-text', 28) ?></div>
            <h2>No Expenses Found.</h2>
            <p>Submit a business expense, attach categories and tax, and track approvals &amp; accounting postings.</p>
            <a href="<?= site_url('expenses/view/-1') ?>" class="btn btn-primary btn-sm">Create an Expense</a>
        </div>
    <?php else: ?>
        <!-- High-Density List View -->
        <div class="aza-exp-table-wrap">
            <table class="aza-exp-table">
                <thead>
                    <tr>
                        <th style="width:36px;"><input type="checkbox" id="aza-exp-select-all" aria-label="Select all"></th>
                        <th>Date</th>
                        <th>Description</th>
                        <th>Employee</th>
                        <th>Category</th>
                        <th>Paid By</th>
                        <th class="is-num">Total</th>
                        <th>Status</th>
                        <th class="is-num print_hide" style="width:1%;">Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($expenses as $exp): ?>
                        <?php
                        $expId     = (int) $exp['expense_id'];
                        $editUrl   = site_url('expenses/view/' . $expId);
                        $printUrl  = site_url('expenses/print/' . $expId);
                        $searchStr = strtolower(implode(' ', [
                            $exp['reference'],
                            $exp['title'],
                            $exp['category_name'],
                            $exp['supplier_name'],
                            $exp['employee_name'],
                            $exp['payment_type'],
                            $exp['status_label'],
                        ]));
                        $metaParts = [$exp['reference']];
                        if ($exp['supplier_name'] !== '') {
                            $metaParts[] = $exp['supplier_name'];
                        }
                        ?>
                        <tr class="js-exp-clickable-row" data-href="<?= esc($editUrl, 'attr') ?>" data-exp-search="<?= esc($searchStr, 'attr') ?>">
                            <td onclick="event.stopPropagation();">
                                <input type="checkbox" class="js-exp-row-check" value="<?= $expId ?>" aria-label="Select expense">
                            </td>
                            <td class="text-muted" style="white-space:nowrap;"><?= esc($exp['date_label']) ?></td>
                            <td>
                                <a href="<?= esc($editUrl, 'attr') ?>" class="aza-exp-ref-link"><?= esc($exp['title']) ?></a>
                                <div class="text-muted small"><?= esc(implode(' · ', $metaParts)) ?></div>
                            </td>
                            <td style="white-space:nowrap;"><?= esc($exp['employee_name']) ?></td>
                            <td><span class="aza-exp-cat-tag"><?= esc($exp['category_name']) ?></span></td>
                            <td style="white-space:nowrap;"><?= esc($exp['payment_type']) ?></td>
                            <td class="is-num">
                                <strong><?= esc($fmtMoney((float) $exp['total_amount'])) ?></strong>
                                <?php if ((float) $exp['tax_amount'] > 0.0): ?>
                                    <div class="text-muted small"><?= esc($fmtMoney((float) $exp['amount'])) ?> + <?= esc($fmtMoney((float) $exp['tax_amount'])) ?> tax</div>
                                <?php endif; ?>
                            </td>
                            <td>
                                <span class="aza-exp-pill is-<?= esc($exp['status_tone'], 'attr') ?>"><?= esc($exp['status_label']) ?></span>
                            </td>
                            <td class="is-num print_hide" style="white-space:nowrap;" onclick="event.stopPropagation();">
                                <?php if ($canApprove && $exp['approval_status'] === 'pending_approval'): ?>
                                    <button
                                        type="button"
                                        class="btn btn-primary btn-xs js-exp-post-action"
                                        data-url="<?= site_url('expenses/approve/' . $expId) ?>"
                                        data-confirm="Approve this expense and post to General Ledger?"
                                    >Approve</button>
                                <?php endif; ?>
                                <a href="<?= esc($printUrl, 'attr') ?>" class="btn btn-default btn-xs">Voucher</a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
                <tfoot>
                    <tr>
                        <td colspan="6">Total (<?= count($expenses) ?>)</td>
                        <td class="is-num"><?= esc($fmtMoney($sumTotal)) ?></td>
                        <td colspan="2" class="text-muted" style="font-weight:400; font-size:12px;">
                            <?= $sumTax > 0.0 ? esc($fmtMoney($sumNet) . ' net + ' . $fmtMoney($sumTax) . ' tax') : '' ?>
                        </td>
                    </tr>
                </tfoot>
            </table>
        </div>

        <!-- Mobile & Desktop Kanban View -->
        <div class="aza-exp-kanban">
            <?php foreach ($expenses as $exp): ?>
                <?php
                $expId     = (int) $exp['expense_id'];
                $editUrl   = site_url('expenses/view/' . $expId);
                $searchStr = strtolower($exp['reference'] . ' ' . $exp['title'] . ' ' . $exp['category_name'] . ' ' . $exp['supplier_name']);
                ?>
                <a href="<?= esc($editUrl, 'attr') ?>" class="aza-exp-card" data-exp-search="<?= esc($searchStr, 'attr') ?>">
                    <div class="aza-exp-card-row">
                        <span class="aza-exp-card-title"><?= esc($exp['title']) ?></span>
                        <span class="aza-exp-card-amount"><?= esc($fmtMoney((float) $exp['total_amount'])) ?></span>
                    </div>
                    <div class="aza-exp-card-row">
                        <span class="aza-exp-card-meta"><?= esc($exp['category_name']) ?> &middot; <?= esc($exp['date_label']) ?></span>
                        <span class="aza-exp-card-meta"><?= esc($exp['payment_type']) ?></span>
                    </div>
                    <div class="aza-exp-card-foot">
                        <span class="aza-exp-card-meta"><?= esc($exp['supplier_name'] !== '' ? $exp['supplier_name'] : $exp['employee_name']) ?></span>
                        <span class="aza-exp-pill is-<?= esc($exp['status_tone'], 'attr') ?>"><?= esc($exp['status_label']) ?></span>
                    </div>
                </a>
            <?php endforeach; ?>
        </div>

        <!-- Graph Analytics View -->
        <div class="aza-exp-graph-wrap">
            <div class="aza-exp-graph-grid">
                <div class="aza-exp-graph-card">
                    <h3>Spend by Expense Category</h3>
                    <?php foreach (array_slice($byCategory, 0, 8) as $cRow): ?>
                        <?php $pct = max(4, (int) round(((float) $cRow['total'] / $maxCat) * 100)); ?>
                        <div class="aza-exp-bar-row">
                            <span class="aza-exp-bar-lbl"><?= esc($cRow['label']) ?></span>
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
    <?php endif; ?>
</div>

<!-- Quick New Category Modal -->
<div class="modal fade print_hide" id="azaNewExpCategoryModal" tabindex="-1" role="dialog" aria-labelledby="azaNewExpCategoryTitle">
    <div class="modal-dialog" role="document" style="max-width:460px;">
        <div class="modal-content">
            <?= form_open('expenses_categories/save/-1') ?>
                <div class="modal-header">
                    <button type="button" class="close" data-dismiss="modal" aria-label="Close">&times;</button>
                    <h4 class="modal-title" id="azaNewExpCategoryTitle">New Expense Category</h4>
                </div>
                <div class="modal-body" style="padding:18px 20px;">
                    <div class="form-group">
                        <label for="aza-modal-cat-name">Category Name</label>
                        <input type="text" name="category_name" id="aza-modal-cat-name" class="form-control input-sm" required placeholder="e.g. Travel &amp; Transport">
                    </div>
                    <div class="form-group" style="margin-bottom:0;">
                        <label for="aza-modal-cat-desc">Description</label>
                        <textarea name="category_description" id="aza-modal-cat-desc" class="form-control input-sm" rows="3" placeholder="Optional category accounting notes..."></textarea>
                    </div>
                </div>
                <div class="modal-footer" style="display:flex; justify-content:flex-start; gap:8px;">
                    <button type="submit" class="btn btn-primary btn-sm">Create Category</button>
                    <button type="button" class="btn btn-default btn-sm" data-dismiss="modal">Discard</button>
                </div>
            <?= form_close() ?>
        </div>
    </div>
</div>

<?= view('partial/footer') ?>
