<?php
/**
 * @var list<array<string, mixed>> $suppliers
 * @var int                        $totalSuppliers
 * @var array<string, mixed>       $counts
 * @var float                      $sumPurchases
 * @var float                      $sumPayable
 * @var list<array<string, mixed>> $byCity
 * @var list<array<string, mixed>> $topSuppliers
 * @var string                     $activeStatus
 * @var string                     $activeSort
 * @var string                     $searchQuery
 * @var int                        $page
 * @var int                        $perPage
 * @var string                     $currencySymbol
 * @var string|null                $success
 * @var string|null                $error
 */

use App\Libraries\AzaIcons;

$startIdx = $totalSuppliers > 0 ? (($page - 1) * $perPage) + 1 : 0;
$endIdx   = min($totalSuppliers, $page * $perPage);
$hasPrev  = $page > 1;
$hasNext  = $endIdx < $totalSuppliers;

$buildUrl = static function (array $overrides = []) use ($activeStatus, $activeSort, $searchQuery, $page): string {
    $params = [
        'status' => array_key_exists('status', $overrides) ? $overrides['status'] : $activeStatus,
        'sort'   => array_key_exists('sort', $overrides) ? $overrides['sort'] : $activeSort,
        'q'      => array_key_exists('q', $overrides) ? $overrides['q'] : $searchQuery,
        'page'   => $overrides['page'] ?? $page,
    ];

    if ($params['status'] === '' || $params['status'] === 'all') {
        unset($params['status']);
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

    return site_url('suppliers') . ($qs !== '' ? '?' . $qs : '');
};

$chips = [
    'all'          => ['label' => 'All Suppliers', 'count' => (int) ($counts['all'] ?? 0)],
    'goods'        => ['label' => 'Goods Suppliers', 'count' => (int) ($counts['goods'] ?? 0)],
    'cost'         => ['label' => 'Cost Suppliers', 'count' => (int) ($counts['cost'] ?? 0)],
    'with_balance' => ['label' => 'Payable Due', 'count' => (int) ($counts['with_balance'] ?? 0)],
    'archived'     => ['label' => 'Archived', 'count' => (int) ($counts['archived'] ?? 0)],
];

$fmtMoney = static fn (float $v): string => ($currencySymbol !== '' ? $currencySymbol . ' ' : '') . number_format($v, 2);

$maxSpend = 1.0;

foreach ($topSuppliers as $sp) {
    $maxSpend = max($maxSpend, (float) $sp['total_purchases']);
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
    data-view-key="aza_suppliers_view"
    data-view-mode="list"
>
    <!-- Odoo 19 3-Slot Control Panel -->
    <div class="aza-cust-cp print_hide">
        <div class="aza-cust-cp-left">
            <a href="<?= site_url('suppliers/view/-1') ?>" class="btn btn-primary btn-sm">New</a>
            <h1 class="aza-cust-cp-title">Suppliers</h1>
            <div class="dropdown">
                <button type="button" class="aza-cust-actions-dot dropdown-toggle" data-toggle="dropdown" aria-label="Supplier actions">
                    <?= AzaIcons::ui('more-vertical', 16) ?>
                </button>
                <ul class="dropdown-menu">
                    <li><a href="<?= site_url('contacts') ?>">All Contacts</a></li>
                    <li><a href="<?= site_url('accounting/accountsPayable') ?>">Accounts Payable</a></li>
                    <li><a href="#" id="aza-cust-email-selected">Email Selected</a></li>
                    <li class="divider"></li>
                    <?php if ($activeStatus === 'archived'): ?>
                        <li>
                            <a href="#" id="aza-cust-restore-selected" data-url="<?= site_url('suppliers/restore') ?>" data-confirm="<?= esc(lang('Suppliers.confirm_restore'), 'attr') ?>">
                                Restore Selected
                            </a>
                        </li>
                    <?php else: ?>
                        <li>
                            <a href="#" id="aza-cust-delete-selected" data-url="<?= site_url('suppliers/delete') ?>" data-confirm="<?= esc(lang('Suppliers.confirm_delete'), 'attr') ?>" style="color:#b91c1c;">
                                Archive / Delete Selected
                            </a>
                        </li>
                    <?php endif; ?>
                </ul>
            </div>
        </div>

        <div class="aza-cust-cp-center" id="aza-cust-search-slot">
            <form method="get" action="<?= site_url('suppliers') ?>" class="aza-sales-search-form">
                <?php if ($activeStatus !== '' && $activeStatus !== 'all'): ?>
                    <input type="hidden" name="status" value="<?= esc($activeStatus, 'attr') ?>">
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
                        placeholder="Search supplier company, agency, contact, email..."
                        autocomplete="off"
                    >
                </div>
            </form>
        </div>

        <div class="aza-cust-cp-right">
            <div class="aza-sales-pager aza-cust-d-only">
                <span id="aza-cust-pager-count"><?= $startIdx ?>&ndash;<?= $endIdx ?> / <?= $totalSuppliers ?></span>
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

            <a href="<?= site_url('contacts') ?>" class="btn btn-default btn-sm aza-cust-d-only">Contacts</a>

            <button type="button" class="aza-cp-icon-btn aza-cust-m-only" id="aza-cust-m-search-btn" aria-label="Search">
                <?= AzaIcons::ui('search', 17) ?>
            </button>
        </div>
    </div>

    <!-- Segment Chips & Sort Controls -->
    <div class="aza-cust-filter-bar print_hide" role="navigation" aria-label="Supplier segments">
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

        <form method="get" action="<?= site_url('suppliers') ?>" class="aza-cust-filter-right">
            <?php if ($activeStatus !== '' && $activeStatus !== 'all'): ?>
                <input type="hidden" name="status" value="<?= esc($activeStatus, 'attr') ?>">
            <?php endif; ?>
            <?php if ($searchQuery !== ''): ?>
                <input type="hidden" name="q" value="<?= esc($searchQuery, 'attr') ?>">
            <?php endif; ?>

            <select name="sort" onchange="this.form.submit();" aria-label="Sort suppliers">
                <option value="name" <?= $activeSort === 'name' ? 'selected' : '' ?>>Sort: Name (A&ndash;Z)</option>
                <option value="spend" <?= $activeSort === 'spend' ? 'selected' : '' ?>>Sort: Highest Purchases</option>
                <option value="balance" <?= $activeSort === 'balance' ? 'selected' : '' ?>>Sort: Payable Due</option>
            </select>
        </form>
    </div>

    <!-- Odoo Horizontal Pipeline Summary Strip -->
    <div class="aza-cust-pipeline-bar print_hide">
        <a href="<?= esc($buildUrl(['status' => 'all', 'page' => 1]), 'attr') ?>" class="aza-cust-pipe-stage<?= ($activeStatus === '' || $activeStatus === 'all') ? ' is-active' : '' ?>">
            <span class="aza-cust-pipe-val"><?= $totalSuppliers ?></span>
            <span class="aza-cust-pipe-lbl">Active Vendors</span>
            <span class="aza-cust-pipe-sub"><?= (int) ($counts['goods'] ?? 0) ?> goods &middot; <?= (int) ($counts['cost'] ?? 0) ?> cost suppliers</span>
        </a>

        <span class="aza-cust-pipe-chevron" aria-hidden="true"><?= AzaIcons::ui('chevron-right', 18) ?></span>

        <a href="<?= esc($buildUrl(['status' => 'all', 'sort' => 'spend', 'page' => 1]), 'attr') ?>" class="aza-cust-pipe-stage is-teal<?= $activeSort === 'spend' ? ' is-active' : '' ?>">
            <span class="aza-cust-pipe-val"><?= esc($fmtMoney($sumPurchases)) ?></span>
            <span class="aza-cust-pipe-lbl">Purchasing &amp; Expenses</span>
            <span class="aza-cust-pipe-sub">Total vendor volume</span>
        </a>

        <span class="aza-cust-pipe-chevron" aria-hidden="true"><?= AzaIcons::ui('chevron-right', 18) ?></span>

        <a href="<?= esc($buildUrl(['status' => 'with_balance', 'page' => 1]), 'attr') ?>" class="aza-cust-pipe-stage is-warn<?= $activeStatus === 'with_balance' ? ' is-active' : '' ?>">
            <span class="aza-cust-pipe-val"><?= esc($fmtMoney($sumPayable)) ?></span>
            <span class="aza-cust-pipe-lbl">Payables Due</span>
            <span class="aza-cust-pipe-sub"><?= (int) ($counts['with_balance'] ?? 0) ?> vendors with unpaid bills</span>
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

    <?php if ($suppliers === []): ?>
        <div class="aza-cust-empty">
            <div class="aza-cust-empty-ico"><?= AzaIcons::ui('truck', 28) ?></div>
            <h2>No Suppliers Found.</h2>
            <p>Add goods and cost suppliers to track receivings, operating expenses, and accounts payable.</p>
            <a href="<?= site_url('suppliers/view/-1') ?>" class="btn btn-primary btn-sm">Create a Supplier</a>
        </div>
    <?php else: ?>
        <!-- High-Density List View -->
        <div class="aza-cust-table-wrap">
            <table class="aza-cust-table">
                <thead>
                    <tr>
                        <th style="width:36px;"><input type="checkbox" id="aza-cust-select-all" aria-label="Select all"></th>
                        <th>Vendor / Company</th>
                        <th>Category</th>
                        <th>Phone</th>
                        <th>Email</th>
                        <th class="is-num">Purchases</th>
                        <th class="is-num">Payable</th>
                        <th>Status</th>
                        <th class="is-num print_hide" style="width:1%;">Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($suppliers as $sup): ?>
                        <?php
                        $sid       = (int) $sup['person_id'];
                        $editUrl   = site_url('suppliers/view/' . $sid);
                        $printUrl  = site_url('suppliers/print/' . $sid);
                        $searchStr = strtolower(implode(' ', [
                            $sup['reference'],
                            $sup['display_name'],
                            $sup['agency_name'],
                            $sup['contact_name'],
                            $sup['category_label'],
                            $sup['email'],
                            $sup['phone_number'],
                        ]));
                        $subParts = [$sup['reference']];
                        if ($sup['contact_name'] !== '' && $sup['contact_name'] !== $sup['display_name']) {
                            $subParts[] = $sup['contact_name'];
                        }
                        if ($sup['agency_name'] !== '') {
                            $subParts[] = $sup['agency_name'];
                        }
                        ?>
                        <tr class="js-cust-clickable-row" data-href="<?= esc($editUrl, 'attr') ?>" data-cust-search="<?= esc($searchStr, 'attr') ?>">
                            <td onclick="event.stopPropagation();">
                                <input
                                    type="checkbox"
                                    class="js-cust-row-check"
                                    value="<?= $sid ?>"
                                    data-email="<?= esc($sup['email'], 'attr') ?>"
                                    aria-label="Select supplier"
                                >
                            </td>
                            <td>
                                <div class="aza-cust-name-cell">
                                    <span class="aza-cust-avatar is-<?= esc($sup['avatar_tone'], 'attr') ?>"><?= esc($sup['initials']) ?></span>
                                    <div style="min-width:0;">
                                        <a href="<?= esc($editUrl, 'attr') ?>" class="aza-cust-name-link"><?= esc($sup['display_name']) ?></a>
                                        <div class="text-muted small"><?= esc(implode(' · ', $subParts)) ?></div>
                                    </div>
                                </div>
                            </td>
                            <td><span class="aza-cust-tag"><?= esc($sup['category_label']) ?></span></td>
                            <td style="white-space:nowrap;"><?= esc($sup['phone_number'] !== '' ? $sup['phone_number'] : '—') ?></td>
                            <td>
                                <?php if ($sup['email'] !== ''): ?>
                                    <a href="mailto:<?= esc($sup['email'], 'attr') ?>" onclick="event.stopPropagation();"><?= esc($sup['email']) ?></a>
                                <?php else: ?>
                                    <span class="text-muted">—</span>
                                <?php endif; ?>
                            </td>
                            <td class="is-num">
                                <strong><?= esc($fmtMoney((float) $sup['total_purchases'])) ?></strong>
                                <?php if ((int) $sup['purchases_count'] > 0): ?>
                                    <div class="text-muted small"><?= (int) $sup['purchases_count'] ?> txn<?= (int) $sup['purchases_count'] === 1 ? '' : 's' ?></div>
                                <?php endif; ?>
                            </td>
                            <td class="is-num">
                                <?php if ((float) $sup['payable_balance'] > 0.01): ?>
                                    <strong style="color:#b45309;"><?= esc($fmtMoney((float) $sup['payable_balance'])) ?></strong>
                                <?php else: ?>
                                    <span class="text-muted"><?= esc($fmtMoney(0.0)) ?></span>
                                <?php endif; ?>
                            </td>
                            <td><span class="aza-cust-pill is-<?= esc($sup['status_tone'], 'attr') ?>"><?= esc($sup['status_label']) ?></span></td>
                            <td class="is-num print_hide" style="white-space:nowrap;" onclick="event.stopPropagation();">
                                <a href="<?= esc($printUrl, 'attr') ?>" class="btn btn-default btn-xs">Summary</a>
                                <a href="<?= esc($editUrl, 'attr') ?>" class="btn btn-default btn-xs">Open</a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
                <tfoot>
                    <tr>
                        <td colspan="5">Total (<?= count($suppliers) ?> shown)</td>
                        <td class="is-num"><?= esc($fmtMoney($sumPurchases)) ?></td>
                        <td class="is-num"><?= esc($fmtMoney($sumPayable)) ?></td>
                        <td colspan="2"></td>
                    </tr>
                </tfoot>
            </table>
        </div>

        <!-- Odoo Suppliers Kanban Cards -->
        <div class="aza-cust-kanban">
            <?php foreach ($suppliers as $sup): ?>
                <?php
                $sid       = (int) $sup['person_id'];
                $editUrl   = site_url('suppliers/view/' . $sid);
                $searchStr = strtolower(implode(' ', [
                    $sup['reference'],
                    $sup['display_name'],
                    $sup['category_label'],
                    $sup['email'],
                    $sup['phone_number'],
                ]));
                ?>
                <a href="<?= esc($editUrl, 'attr') ?>" class="aza-cust-card" data-cust-search="<?= esc($searchStr, 'attr') ?>">
                    <div class="aza-cust-card-top">
                        <span class="aza-cust-avatar is-<?= esc($sup['avatar_tone'], 'attr') ?>"><?= esc($sup['initials']) ?></span>
                        <div class="aza-cust-card-main">
                            <div class="aza-cust-card-title"><?= esc($sup['display_name']) ?></div>
                            <div class="aza-cust-card-sub"><?= esc($sup['contact_name'] !== '' ? $sup['contact_name'] : $sup['category_label']) ?></div>
                        </div>
                        <span class="aza-cust-pill is-<?= esc($sup['status_tone'], 'attr') ?>"><?= esc($sup['status_label']) ?></span>
                    </div>

                    <div class="aza-cust-card-meta-list">
                        <?php if ($sup['phone_number'] !== ''): ?>
                            <div class="aza-cust-card-meta-item"><?= AzaIcons::ui('phone', 12) ?> <span><?= esc($sup['phone_number']) ?></span></div>
                        <?php endif; ?>
                        <?php if ($sup['email'] !== ''): ?>
                            <div class="aza-cust-card-meta-item"><?= AzaIcons::ui('mail', 12) ?> <span><?= esc($sup['email']) ?></span></div>
                        <?php endif; ?>
                        <?php if ($sup['address_summary'] !== ''): ?>
                            <div class="aza-cust-card-meta-item"><?= AzaIcons::ui('map-pin', 12) ?> <span><?= esc($sup['address_summary']) ?></span></div>
                        <?php endif; ?>
                    </div>

                    <div class="aza-cust-card-foot">
                        <span class="text-muted"><?= esc($sup['category_label']) ?> &middot; <span class="aza-cust-card-spent"><?= esc($fmtMoney((float) $sup['total_purchases'])) ?></span></span>
                        <?php if ((float) $sup['payable_balance'] > 0.01): ?>
                            <span class="aza-cust-tag" style="color:#b45309;">Due <?= esc($fmtMoney((float) $sup['payable_balance'])) ?></span>
                        <?php endif; ?>
                    </div>
                </a>
            <?php endforeach; ?>
        </div>

        <!-- Graph View -->
        <div class="aza-cust-graph-wrap">
            <div class="aza-cust-graph-grid">
                <div class="aza-cust-graph-card">
                    <h3>Top Suppliers by Purchases &amp; Expenses</h3>
                    <?php foreach ($topSuppliers as $sp): ?>
                        <?php $pct = max(4, (int) round(((float) $sp['total_purchases'] / $maxSpend) * 100)); ?>
                        <div class="aza-cust-bar-row">
                            <span class="aza-cust-bar-lbl"><?= esc($sp['display_name']) ?></span>
                            <div class="aza-cust-bar-track">
                                <div class="aza-cust-bar-fill" style="width:<?= $pct ?>%;"></div>
                            </div>
                            <span class="aza-cust-bar-val"><?= esc($fmtMoney((float) $sp['total_purchases'])) ?></span>
                        </div>
                    <?php endforeach; ?>
                </div>

                <div class="aza-cust-graph-card">
                    <h3>Spend by Vendor Location</h3>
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

<?= view('partial/footer') ?>
