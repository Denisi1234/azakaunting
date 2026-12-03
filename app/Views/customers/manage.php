<?php
/**
 * @var list<array<string, mixed>> $customers
 * @var int                        $totalCustomers
 * @var array<string, mixed>       $counts
 * @var float                      $sumTotalSpent
 * @var float                      $sumReceivable
 * @var int                        $totalPoints
 * @var list<array<string, mixed>> $byCity
 * @var list<array<string, mixed>> $topSpenders
 * @var list<array<string, mixed>> $packages
 * @var string                     $activeStatus
 * @var int                        $activePackage
 * @var string                     $activeSort
 * @var string                     $searchQuery
 * @var int                        $page
 * @var int                        $perPage
 * @var string                     $currencySymbol
 * @var string|null                $success
 * @var string|null                $error
 */

use App\Libraries\AzaIcons;

$startIdx = $totalCustomers > 0 ? (($page - 1) * $perPage) + 1 : 0;
$endIdx   = min($totalCustomers, $page * $perPage);
$hasPrev  = $page > 1;
$hasNext  = $endIdx < $totalCustomers;

$buildUrl = static function (array $overrides = []) use ($activeStatus, $activePackage, $activeSort, $searchQuery, $page): string {
    $params = [
        'status'     => array_key_exists('status', $overrides) ? $overrides['status'] : $activeStatus,
        'package_id' => array_key_exists('package_id', $overrides) ? $overrides['package_id'] : $activePackage,
        'sort'       => array_key_exists('sort', $overrides) ? $overrides['sort'] : $activeSort,
        'q'          => array_key_exists('q', $overrides) ? $overrides['q'] : $searchQuery,
        'page'       => $overrides['page'] ?? $page,
    ];

    if ($params['status'] === '' || $params['status'] === 'all') {
        unset($params['status']);
    }
    if ((int) $params['package_id'] <= 0) {
        unset($params['package_id']);
    }
    if ($params['sort'] === '' || $params['sort'] === 'name') {
        unset($params['sort']);
    }
    if ($params['q'] === '' || $params['q'] === null) {
        unset($params['q']);
    }
    if ((int) $params['page'] <= 1) {
        unset($params['page']);
    }

    $qs = http_build_query($params);

    return site_url('customers') . ($qs !== '' ? '?' . $qs : '');
};

$chips = [
    'all'          => ['label' => 'All Contacts', 'count' => (int) ($counts['all'] ?? 0)],
    'companies'    => ['label' => 'Companies', 'count' => (int) ($counts['companies'] ?? 0)],
    'individuals'  => ['label' => 'Individuals', 'count' => (int) ($counts['individuals'] ?? 0)],
    'with_balance' => ['label' => 'Receivable Due', 'count' => (int) ($counts['with_balance'] ?? 0)],
    'over_limit'   => ['label' => 'Over Limit', 'count' => (int) ($counts['over_limit'] ?? 0)],
    'archived'     => ['label' => 'Archived', 'count' => (int) ($counts['archived'] ?? 0)],
];

$fmtMoney = static fn (float $v): string => ($currencySymbol !== '' ? $currencySymbol . ' ' : '') . number_format($v, 2);

$maxSpend = 1.0;

foreach ($topSpenders as $sp) {
    $maxSpend = max($maxSpend, (float) $sp['total_spent']);
}
$maxCity = 1.0;

foreach ($byCity as $ct) {
    $maxCity = max($maxCity, (float) $ct['total']);
}
?>

<?= view('partial/header') ?>

<div
    class="aza-cust-shell aza-fullbleed"
    id="aza-cust-shell"
    data-view-key="aza_customers_view"
    data-view-mode="list"
>
    <!-- Odoo 19 3-Slot Control Panel -->
    <div class="aza-cust-cp print_hide">
        <div class="aza-cust-cp-left">
            <a href="<?= site_url('customers/view/-1') ?>" class="btn btn-primary btn-sm">New</a>
            <h1 class="aza-cust-cp-title">Customers</h1>
            <div class="dropdown">
                <button type="button" class="aza-cust-actions-dot dropdown-toggle" data-toggle="dropdown" aria-label="Customer actions">
                    <?= AzaIcons::ui('more-vertical', 16) ?>
                </button>
                <ul class="dropdown-menu">
                    <li><a href="#" data-toggle="modal" data-target="#azaCustCsvImportModal"><?= esc(lang('Common.import_csv')) ?></a></li>
                    <li><a href="<?= site_url('customers/csv') ?>"><?= esc(lang('Common.download_import_template')) ?></a></li>
                    <li><a href="#" id="aza-cust-email-selected">Email Selected</a></li>
                    <li><a href="<?= site_url('accounting/accountsReceivable') ?>">Receivables &amp; Aging</a></li>
                    <li class="divider"></li>
                    <?php if ($activeStatus === 'archived'): ?>
                        <li>
                            <a href="#" id="aza-cust-restore-selected" data-url="<?= site_url('customers/restore') ?>" data-confirm="<?= esc(lang('Customers.confirm_restore'), 'attr') ?>">
                                Restore Selected
                            </a>
                        </li>
                    <?php else: ?>
                        <li>
                            <a href="#" id="aza-cust-delete-selected" data-url="<?= site_url('customers/delete') ?>" data-confirm="<?= esc(lang('Customers.confirm_delete'), 'attr') ?>" style="color:#b91c1c;">
                                Archive / Delete Selected
                            </a>
                        </li>
                    <?php endif; ?>
                </ul>
            </div>
        </div>

        <div class="aza-cust-cp-center" id="aza-cust-search-slot">
            <form method="get" action="<?= site_url('customers') ?>" class="aza-sales-search-form">
                <?php if ($activeStatus !== '' && $activeStatus !== 'all'): ?>
                    <input type="hidden" name="status" value="<?= esc($activeStatus, 'attr') ?>">
                <?php endif; ?>
                <?php if ($activePackage > 0): ?>
                    <input type="hidden" name="package_id" value="<?= $activePackage ?>">
                <?php endif; ?>
                <?php if ($activeSort !== '' && $activeSort !== 'name'): ?>
                    <input type="hidden" name="sort" value="<?= esc($activeSort, 'attr') ?>">
                <?php endif; ?>

                <div class="aza-sales-search-pill">
                    <span class="aza-bi-search-icon"><?= AzaIcons::ui('search', 15) ?></span>
                    <?php if ($activeStatus !== '' && $activeStatus !== 'all' && isset($chips[$activeStatus])): ?>
                        <span class="aza-sales-facet">
                            <span><?= esc($chips[$activeStatus]['label']) ?></span>
                            <a href="<?= esc($buildUrl(['status' => 'all', 'page' => 1]), 'attr') ?>" aria-label="Clear segment">
                                <?= AzaIcons::ui('x', 12) ?>
                            </a>
                        </span>
                    <?php endif; ?>
                    <input
                        type="search"
                        id="aza-cust-live-search"
                        name="q"
                        class="aza-sales-search-input"
                        value="<?= esc($searchQuery, 'attr') ?>"
                        placeholder="Search name, company, phone, email, city..."
                        autocomplete="off"
                    >
                </div>
            </form>
        </div>

        <div class="aza-cust-cp-right">
            <div class="aza-sales-pager aza-cust-d-only">
                <span id="aza-cust-pager-count"><?= $startIdx ?>&ndash;<?= $endIdx ?> / <?= $totalCustomers ?></span>
                <div class="aza-bi-steppers">
                    <a href="<?= $hasPrev ? esc($buildUrl(['page' => $page - 1]), 'attr') : '#' ?>" class="aza-bi-step-btn<?= ! $hasPrev ? ' is-disabled' : '' ?>" aria-label="Previous">
                        <?= AzaIcons::ui('chevron-left', 15) ?>
                    </a>
                    <a href="<?= $hasNext ? esc($buildUrl(['page' => $page + 1]), 'attr') : '#' ?>" class="aza-bi-step-btn<?= ! $hasNext ? ' is-disabled' : '' ?>" aria-label="Next">
                        <?= AzaIcons::ui('chevron-right', 15) ?>
                    </a>
                </div>
            </div>

            <div class="aza-view-switcher aza-cust-d-only" role="group" aria-label="View switcher">
                <button type="button" class="is-active" data-cust-view="list" title="List view" aria-label="List view">
                    <?= AzaIcons::ui('list', 15) ?>
                </button>
                <button type="button" data-cust-view="kanban" title="Kanban cards" aria-label="Kanban cards">
                    <?= AzaIcons::ui('kanban', 15) ?>
                </button>
                <button type="button" data-cust-view="graph" title="Analytics view" aria-label="Analytics view">
                    <?= AzaIcons::ui('bar-chart', 15) ?>
                </button>
            </div>

            <button type="button" class="btn btn-default btn-sm aza-cust-d-only" data-toggle="modal" data-target="#azaCustCsvImportModal">
                <?= AzaIcons::ui('download', 14) ?>
                <span>Import</span>
            </button>

            <button type="button" class="aza-cp-icon-btn aza-cust-m-only" id="aza-cust-m-search-btn" aria-label="Search">
                <?= AzaIcons::ui('search', 17) ?>
            </button>
        </div>
    </div>

    <!-- Segment Chips & Sort Controls -->
    <div class="aza-cust-filter-bar print_hide" role="navigation" aria-label="Customer segments">
        <div class="aza-cust-filter-chips">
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

        <form method="get" action="<?= site_url('customers') ?>" class="aza-cust-filter-right">
            <?php if ($activeStatus !== '' && $activeStatus !== 'all'): ?>
                <input type="hidden" name="status" value="<?= esc($activeStatus, 'attr') ?>">
            <?php endif; ?>
            <?php if ($searchQuery !== ''): ?>
                <input type="hidden" name="q" value="<?= esc($searchQuery, 'attr') ?>">
            <?php endif; ?>

            <?php if ($packages !== []): ?>
                <select name="package_id" onchange="this.form.submit();" aria-label="Filter by rewards package">
                    <option value="0">All Loyalty Tiers</option>
                    <?php foreach ($packages as $pkg): ?>
                        <option value="<?= (int) $pkg['package_id'] ?>" <?= $activePackage === (int) $pkg['package_id'] ? 'selected' : '' ?>>
                            <?= esc((string) $pkg['package_name']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            <?php endif; ?>

            <select name="sort" onchange="this.form.submit();" aria-label="Sort customers">
                <option value="name" <?= $activeSort === 'name' ? 'selected' : '' ?>>Sort: Name (A&ndash;Z)</option>
                <option value="spent" <?= $activeSort === 'spent' ? 'selected' : '' ?>>Sort: Highest Spend</option>
                <option value="balance" <?= $activeSort === 'balance' ? 'selected' : '' ?>>Sort: Receivable Due</option>
                <option value="recent" <?= $activeSort === 'recent' ? 'selected' : '' ?>>Sort: Latest Order</option>
            </select>
        </form>
    </div>

    <!-- Odoo Horizontal Pipeline Summary Strip -->
    <div class="aza-cust-pipeline-bar print_hide">
        <a href="<?= esc($buildUrl(['status' => 'all', 'page' => 1]), 'attr') ?>" class="aza-cust-pipe-stage<?= ($activeStatus === '' || $activeStatus === 'all') ? ' is-active' : '' ?>">
            <span class="aza-cust-pipe-val"><?= $totalCustomers ?></span>
            <span class="aza-cust-pipe-lbl">Filtered Contacts</span>
            <span class="aza-cust-pipe-sub"><?= (int) ($counts['companies'] ?? 0) ?> companies &middot; <?= (int) ($counts['individuals'] ?? 0) ?> individuals</span>
        </a>

        <span class="aza-cust-pipe-chevron" aria-hidden="true"><?= AzaIcons::ui('chevron-right', 18) ?></span>

        <a href="<?= esc($buildUrl(['status' => 'all', 'sort' => 'spent', 'page' => 1]), 'attr') ?>" class="aza-cust-pipe-stage is-teal<?= $activeSort === 'spent' ? ' is-active' : '' ?>">
            <span class="aza-cust-pipe-val"><?= esc($fmtMoney($sumTotalSpent)) ?></span>
            <span class="aza-cust-pipe-lbl">Lifetime Sales</span>
            <span class="aza-cust-pipe-sub"><?= $totalPoints > 0 ? ($totalPoints . ' reward pts') : 'Completed orders volume' ?></span>
        </a>

        <span class="aza-cust-pipe-chevron" aria-hidden="true"><?= AzaIcons::ui('chevron-right', 18) ?></span>

        <a href="<?= esc($buildUrl(['status' => 'with_balance', 'page' => 1]), 'attr') ?>" class="aza-cust-pipe-stage is-warn<?= $activeStatus === 'with_balance' ? ' is-active' : '' ?>">
            <span class="aza-cust-pipe-val"><?= esc($fmtMoney($sumReceivable)) ?></span>
            <span class="aza-cust-pipe-lbl">Receivable Due</span>
            <span class="aza-cust-pipe-sub"><?= (int) ($counts['with_balance'] ?? 0) ?> open accounts &middot; <?= (int) ($counts['over_limit'] ?? 0) ?> over limit</span>
        </a>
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

    <?php if ($customers === []): ?>
        <div class="aza-cust-empty">
            <div class="aza-cust-empty-ico"><?= AzaIcons::ui('users', 28) ?></div>
            <h2>No Customers Found.</h2>
            <p>Create customer profiles, configure credit limits &amp; payment terms, track open invoices, and view statements.</p>
            <a href="<?= site_url('customers/view/-1') ?>" class="btn btn-primary btn-sm">Create a Customer</a>
        </div>
    <?php else: ?>
        <!-- High-Density List View -->
        <div class="aza-cust-table-wrap">
            <table class="aza-cust-table">
                <thead>
                    <tr>
                        <th style="width:36px;"><input type="checkbox" id="aza-cust-select-all" aria-label="Select all"></th>
                        <th>Customer</th>
                        <th>Phone</th>
                        <th>Email</th>
                        <th>Location</th>
                        <th class="is-num">Sales</th>
                        <th class="is-num">Receivable</th>
                        <th>Status</th>
                        <th class="is-num print_hide" style="width:1%;">Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($customers as $cust): ?>
                        <?php
                        $cid       = (int) $cust['person_id'];
                        $editUrl   = site_url('customers/view/' . $cid);
                        $stmtUrl   = site_url('accounting/customerStatement/' . $cid);
                        $searchStr = strtolower(implode(' ', [
                            $cust['reference'],
                            $cust['display_name'],
                            $cust['company_name'],
                            $cust['email'],
                            $cust['phone_number'],
                            $cust['city'],
                            $cust['country'],
                            $cust['account_number'],
                        ]));
                        $subParts = [$cust['reference']];
                        if ($cust['company_name'] !== '' && $cust['company_name'] !== $cust['display_name']) {
                            $subParts[] = $cust['company_name'];
                        }
                        if ($cust['account_number'] !== '') {
                            $subParts[] = 'Acc #' . $cust['account_number'];
                        }
                        ?>
                        <tr class="js-cust-clickable-row" data-href="<?= esc($editUrl, 'attr') ?>" data-cust-search="<?= esc($searchStr, 'attr') ?>">
                            <td onclick="event.stopPropagation();">
                                <input
                                    type="checkbox"
                                    class="js-cust-row-check"
                                    value="<?= $cid ?>"
                                    data-email="<?= esc($cust['email'], 'attr') ?>"
                                    aria-label="Select customer"
                                >
                            </td>
                            <td>
                                <div class="aza-cust-name-cell">
                                    <span class="aza-cust-avatar is-<?= esc($cust['avatar_tone'], 'attr') ?>"><?= esc($cust['initials']) ?></span>
                                    <div style="min-width:0;">
                                        <a href="<?= esc($editUrl, 'attr') ?>" class="aza-cust-name-link"><?= esc($cust['display_name']) ?></a>
                                        <div class="text-muted small"><?= esc(implode(' · ', $subParts)) ?></div>
                                    </div>
                                </div>
                            </td>
                            <td style="white-space:nowrap;"><?= esc($cust['phone_number'] !== '' ? $cust['phone_number'] : '—') ?></td>
                            <td>
                                <?php if ($cust['email'] !== ''): ?>
                                    <a href="mailto:<?= esc($cust['email'], 'attr') ?>" onclick="event.stopPropagation();"><?= esc($cust['email']) ?></a>
                                <?php else: ?>
                                    <span class="text-muted">—</span>
                                <?php endif; ?>
                            </td>
                            <td class="text-muted"><?= esc($cust['address_summary'] !== '' ? $cust['address_summary'] : '—') ?></td>
                            <td class="is-num">
                                <strong><?= esc($fmtMoney((float) $cust['total_spent'])) ?></strong>
                                <?php if ((int) $cust['sales_count'] > 0): ?>
                                    <div class="text-muted small"><?= (int) $cust['sales_count'] ?> order<?= (int) $cust['sales_count'] === 1 ? '' : 's' ?></div>
                                <?php endif; ?>
                            </td>
                            <td class="is-num">
                                <?php if ((float) $cust['outstanding_balance'] > 0.01): ?>
                                    <strong style="color:#b45309;"><?= esc($fmtMoney((float) $cust['outstanding_balance'])) ?></strong>
                                <?php else: ?>
                                    <span class="text-muted"><?= esc($fmtMoney(0.0)) ?></span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <span class="aza-cust-pill is-<?= esc($cust['status_tone'], 'attr') ?>"><?= esc($cust['status_label']) ?></span>
                            </td>
                            <td class="is-num print_hide" style="white-space:nowrap;" onclick="event.stopPropagation();">
                                <a href="<?= esc($stmtUrl, 'attr') ?>" class="btn btn-default btn-xs">Statement</a>
                                <a href="<?= esc($editUrl, 'attr') ?>" class="btn btn-default btn-xs">Open</a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
                <tfoot>
                    <tr>
                        <td colspan="5">Total (<?= count($customers) ?> shown)</td>
                        <td class="is-num"><?= esc($fmtMoney($sumTotalSpent)) ?></td>
                        <td class="is-num"><?= esc($fmtMoney($sumReceivable)) ?></td>
                        <td colspan="2"></td>
                    </tr>
                </tfoot>
            </table>
        </div>

        <!-- Odoo Contacts Kanban Business Cards -->
        <div class="aza-cust-kanban">
            <?php foreach ($customers as $cust): ?>
                <?php
                $cid       = (int) $cust['person_id'];
                $editUrl   = site_url('customers/view/' . $cid);
                $searchStr = strtolower(implode(' ', [
                    $cust['reference'],
                    $cust['display_name'],
                    $cust['company_name'],
                    $cust['email'],
                    $cust['phone_number'],
                    $cust['city'],
                ]));
                ?>
                <a href="<?= esc($editUrl, 'attr') ?>" class="aza-cust-card" data-cust-search="<?= esc($searchStr, 'attr') ?>">
                    <div class="aza-cust-card-top">
                        <span class="aza-cust-avatar is-<?= esc($cust['avatar_tone'], 'attr') ?>"><?= esc($cust['initials']) ?></span>
                        <div class="aza-cust-card-main">
                            <div class="aza-cust-card-title"><?= esc($cust['display_name']) ?></div>
                            <div class="aza-cust-card-sub">
                                <?= esc($cust['company_name'] !== '' ? $cust['company_name'] : $cust['reference']) ?>
                            </div>
                        </div>
                        <span class="aza-cust-pill is-<?= esc($cust['status_tone'], 'attr') ?>"><?= esc($cust['status_label']) ?></span>
                    </div>

                    <div class="aza-cust-card-meta-list">
                        <?php if ($cust['phone_number'] !== ''): ?>
                            <div class="aza-cust-card-meta-item"><?= AzaIcons::ui('phone', 12) ?> <span><?= esc($cust['phone_number']) ?></span></div>
                        <?php endif; ?>
                        <?php if ($cust['email'] !== ''): ?>
                            <div class="aza-cust-card-meta-item"><?= AzaIcons::ui('mail', 12) ?> <span><?= esc($cust['email']) ?></span></div>
                        <?php endif; ?>
                        <?php if ($cust['address_summary'] !== ''): ?>
                            <div class="aza-cust-card-meta-item"><?= AzaIcons::ui('map-pin', 12) ?> <span><?= esc($cust['address_summary']) ?></span></div>
                        <?php endif; ?>
                    </div>

                    <div class="aza-cust-card-foot">
                        <span class="text-muted"><?= (int) $cust['sales_count'] ?> order<?= (int) $cust['sales_count'] === 1 ? '' : 's' ?> &middot; <span class="aza-cust-card-spent"><?= esc($fmtMoney((float) $cust['total_spent'])) ?></span></span>
                        <?php if ((float) $cust['outstanding_balance'] > 0.01): ?>
                            <span class="aza-cust-tag" style="color:#b45309;">Due <?= esc($fmtMoney((float) $cust['outstanding_balance'])) ?></span>
                        <?php endif; ?>
                    </div>
                </a>
            <?php endforeach; ?>
        </div>

        <!-- Customer Insights Graph View -->
        <div class="aza-cust-graph-wrap">
            <div class="aza-cust-graph-grid">
                <div class="aza-cust-graph-card">
                    <h3>Top Customers by Lifetime Sales</h3>
                    <?php foreach ($topSpenders as $sp): ?>
                        <?php $pct = max(4, (int) round(((float) $sp['total_spent'] / $maxSpend) * 100)); ?>
                        <div class="aza-cust-bar-row">
                            <span class="aza-cust-bar-lbl"><?= esc($sp['display_name']) ?></span>
                            <div class="aza-cust-bar-track">
                                <div class="aza-cust-bar-fill" style="width:<?= $pct ?>%;"></div>
                            </div>
                            <span class="aza-cust-bar-val"><?= esc($fmtMoney((float) $sp['total_spent'])) ?></span>
                        </div>
                    <?php endforeach; ?>
                </div>

                <div class="aza-cust-graph-card">
                    <h3>Customer Sales by City / Region</h3>
                    <?php foreach (array_slice($byCity, 0, 8) as $ct): ?>
                        <?php $pct = max(4, (int) round(((float) $ct['total'] / $maxCity) * 100)); ?>
                        <div class="aza-cust-bar-row">
                            <span class="aza-cust-bar-lbl"><?= esc($ct['label']) ?> (<?= (int) $ct['count'] ?>)</span>
                            <div class="aza-cust-bar-track">
                                <div class="aza-cust-bar-fill is-teal" style="width:<?= $pct ?>%;"></div>
                            </div>
                            <span class="aza-cust-bar-val"><?= esc($fmtMoney((float) $ct['total'])) ?></span>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
    <?php endif; ?>
</div>

<!-- CSV Import Modal -->
<div class="modal fade print_hide" id="azaCustCsvImportModal" tabindex="-1" role="dialog" aria-labelledby="azaCustCsvTitle">
    <div class="modal-dialog" role="document" style="max-width:480px;">
        <div class="modal-content">
            <?= form_open_multipart('customers/importCsvFile', ['id' => 'aza-cust-csv-form']) ?>
                <div class="modal-header">
                    <button type="button" class="close" data-dismiss="modal" aria-label="Close">&times;</button>
                    <h4 class="modal-title" id="azaCustCsvTitle"><?= esc(lang('Customers.import_items_csv')) ?></h4>
                </div>
                <div class="modal-body" style="padding:18px 20px;">
                    <p class="text-muted" style="font-size:13px; margin-bottom:12px;">
                        <a href="<?= site_url('customers/csv') ?>"><?= esc(lang('Common.download_import_template')) ?></a>
                    </p>
                    <div class="form-group" style="margin-bottom:0;">
                        <label for="aza-cust-csv-file"><?= esc(lang('Common.import_select_file')) ?></label>
                        <input type="file" name="file_path" id="aza-cust-csv-file" class="form-control input-sm" accept=".csv" required>
                    </div>
                </div>
                <div class="modal-footer" style="display:flex; justify-content:flex-start; gap:8px;">
                    <button type="submit" class="btn btn-primary btn-sm"><?= esc(lang('Common.submit')) ?></button>
                    <button type="button" class="btn btn-default btn-sm" data-dismiss="modal">Discard</button>
                </div>
            <?= form_close() ?>
        </div>
    </div>
</div>

<?= view('partial/footer') ?>
