<?php
/**
 * @var list<array<string, mixed>> $contacts
 * @var int                        $totalContacts
 * @var array<string, mixed>       $counts
 * @var list<array<string, mixed>> $byCity
 * @var string                     $activeStatus
 * @var string                     $activeSort
 * @var string                     $searchQuery
 * @var int                        $page
 * @var int                        $perPage
 * @var bool                       $canCustomers
 * @var bool                       $canSuppliers
 * @var bool                       $canMessages
 * @var string                     $currencySymbol
 * @var string|null                $success
 * @var string|null                $error
 */

use App\Libraries\AzaIcons;

$startIdx = $totalContacts > 0 ? (($page - 1) * $perPage) + 1 : 0;
$endIdx   = min($totalContacts, $page * $perPage);
$hasPrev  = $page > 1;
$hasNext  = $endIdx < $totalContacts;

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

    return site_url('contacts') . ($qs !== '' ? '?' . $qs : '');
};

$chips = [
    'all' => ['label' => 'All Contacts', 'count' => (int) ($counts['all'] ?? 0)],
];
if ($canCustomers) {
    $chips['customers'] = ['label' => 'Customers', 'count' => (int) ($counts['customers'] ?? 0)];
}
if ($canSuppliers) {
    $chips['suppliers'] = ['label' => 'Suppliers', 'count' => (int) ($counts['suppliers'] ?? 0)];
}
$chips['companies']    = ['label' => 'Companies', 'count' => (int) ($counts['companies'] ?? 0)];
$chips['individuals']  = ['label' => 'Individuals', 'count' => (int) ($counts['individuals'] ?? 0)];
$chips['with_balance'] = ['label' => 'Open Balances', 'count' => (int) ($counts['with_balance'] ?? 0)];
$chips['archived']     = ['label' => 'Archived', 'count' => (int) ($counts['archived'] ?? 0)];

$fmtMoney = static fn (float $v): string => ($currencySymbol !== '' ? $currencySymbol . ' ' : '') . number_format($v, 2);

$maxVolume = 1.0;

foreach ($contacts as $ct) {
    $maxVolume = max($maxVolume, (float) $ct['volume_amount']);
}
$maxCity = 1;

foreach ($byCity as $cityRow) {
    $maxCity = max($maxCity, (int) $cityRow['count']);
}
?>

<?= view('partial/header') ?>

<div
    class="aza-cust-shell aza-fullbleed"
    id="aza-cust-shell"
    data-view-key="aza_contacts_directory_view"
    data-default-desktop-view="kanban"
    data-view-mode="kanban"
>
    <!-- Odoo 19 3-Slot Control Panel -->
    <div class="aza-cust-cp print_hide">
        <div class="aza-cust-cp-left">
            <?php if ($canCustomers && $canSuppliers): ?>
                <div class="dropdown">
                    <button type="button" class="btn btn-primary btn-sm dropdown-toggle" data-toggle="dropdown" aria-expanded="false">
                        New <span class="caret" style="margin-left:3px;"></span>
                    </button>
                    <ul class="dropdown-menu">
                        <li><a href="<?= site_url('customers/view/-1') ?>">New Customer Contact</a></li>
                        <li><a href="<?= site_url('suppliers/view/-1') ?>">New Supplier / Vendor</a></li>
                    </ul>
                </div>
            <?php elseif ($canCustomers): ?>
                <a href="<?= site_url('customers/view/-1') ?>" class="btn btn-primary btn-sm">New</a>
            <?php elseif ($canSuppliers): ?>
                <a href="<?= site_url('suppliers/view/-1') ?>" class="btn btn-primary btn-sm">New</a>
            <?php endif; ?>

            <h1 class="aza-cust-cp-title">Contacts</h1>

            <div class="dropdown">
                <button type="button" class="aza-cust-actions-dot dropdown-toggle" data-toggle="dropdown" aria-label="Contacts actions">
                    <?= AzaIcons::ui('more-vertical', 16) ?>
                </button>
                <ul class="dropdown-menu">
                    <?php if ($canCustomers): ?>
                        <li><a href="<?= site_url('customers') ?>">Customers Directory</a></li>
                    <?php endif; ?>
                    <?php if ($canSuppliers): ?>
                        <li><a href="<?= site_url('suppliers') ?>">Suppliers Directory</a></li>
                    <?php endif; ?>
                    <?php if ($canMessages): ?>
                        <li><a href="<?= site_url('messages') ?>">Send SMS / Message</a></li>
                    <?php endif; ?>
                    <li class="divider"></li>
                    <li><a href="<?= site_url('accounting/accountsReceivable') ?>">Accounts Receivable</a></li>
                    <li><a href="<?= site_url('accounting/accountsPayable') ?>">Accounts Payable</a></li>
                </ul>
            </div>
        </div>

        <div class="aza-cust-cp-center" id="aza-cust-search-slot">
            <form method="get" action="<?= site_url('contacts') ?>" class="aza-sales-search-form">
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
                        placeholder="Search contacts, companies, phone, email, city..."
                        autocomplete="off"
                    >
                </div>
            </form>
        </div>

        <div class="aza-cust-cp-right">
            <div class="aza-sales-pager aza-cust-d-only">
                <span id="aza-cust-pager-count"><?= $startIdx ?>&ndash;<?= $endIdx ?> / <?= $totalContacts ?></span>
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
                <button type="button" class="is-active" data-cust-view="kanban" title="Kanban cards" aria-label="Kanban cards">
                    <?= AzaIcons::ui('kanban', 15) ?>
                </button>
                <button type="button" data-cust-view="list" title="List view" aria-label="List view">
                    <?= AzaIcons::ui('list', 15) ?>
                </button>
                <button type="button" data-cust-view="graph" title="Analytics view" aria-label="Analytics view">
                    <?= AzaIcons::ui('bar-chart', 15) ?>
                </button>
            </div>

            <?php if ($canMessages): ?>
                <a href="<?= site_url('messages') ?>" class="btn btn-default btn-sm aza-cust-d-only">
                    <?= AzaIcons::ui('mail', 14) ?>
                    <span>Message</span>
                </a>
            <?php endif; ?>

            <button type="button" class="aza-cp-icon-btn aza-cust-m-only" id="aza-cust-m-search-btn" aria-label="Search">
                <?= AzaIcons::ui('search', 17) ?>
            </button>
        </div>
    </div>

    <!-- Segment Chips & Sort Controls -->
    <div class="aza-cust-filter-bar print_hide" role="navigation" aria-label="Contact filters">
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

        <form method="get" action="<?= site_url('contacts') ?>" class="aza-cust-filter-right">
            <?php if ($activeStatus !== '' && $activeStatus !== 'all'): ?>
                <input type="hidden" name="status" value="<?= esc($activeStatus, 'attr') ?>">
            <?php endif; ?>
            <?php if ($searchQuery !== ''): ?>
                <input type="hidden" name="q" value="<?= esc($searchQuery, 'attr') ?>">
            <?php endif; ?>

            <select name="sort" onchange="this.form.submit();" aria-label="Sort contacts">
                <option value="name" <?= $activeSort === 'name' ? 'selected' : '' ?>>Sort: Name (A&ndash;Z)</option>
                <option value="volume" <?= $activeSort === 'volume' ? 'selected' : '' ?>>Sort: Highest Activity</option>
                <option value="balance" <?= $activeSort === 'balance' ? 'selected' : '' ?>>Sort: Open Balance</option>
            </select>
        </form>
    </div>

    <!-- Odoo Horizontal Pipeline Summary Strip -->
    <div class="aza-cust-pipeline-bar print_hide">
        <a href="<?= esc($buildUrl(['status' => 'all', 'page' => 1]), 'attr') ?>" class="aza-cust-pipe-stage<?= ($activeStatus === '' || $activeStatus === 'all') ? ' is-active' : '' ?>">
            <span class="aza-cust-pipe-val"><?= (int) ($counts['all'] ?? 0) ?></span>
            <span class="aza-cust-pipe-lbl">Unified Contacts</span>
            <span class="aza-cust-pipe-sub"><?= (int) ($counts['customers'] ?? 0) ?> customers &middot; <?= (int) ($counts['suppliers'] ?? 0) ?> suppliers</span>
        </a>

        <span class="aza-cust-pipe-chevron" aria-hidden="true"><?= AzaIcons::ui('chevron-right', 18) ?></span>

        <a href="<?= esc($buildUrl(['status' => 'customers', 'page' => 1]), 'attr') ?>" class="aza-cust-pipe-stage is-teal<?= $activeStatus === 'customers' ? ' is-active' : '' ?>">
            <span class="aza-cust-pipe-val"><?= esc($fmtMoney((float) ($counts['receivable'] ?? 0.0))) ?></span>
            <span class="aza-cust-pipe-lbl">Customer Receivables</span>
            <span class="aza-cust-pipe-sub">Open customer accounts</span>
        </a>

        <span class="aza-cust-pipe-chevron" aria-hidden="true"><?= AzaIcons::ui('chevron-right', 18) ?></span>

        <a href="<?= esc($buildUrl(['status' => 'suppliers', 'page' => 1]), 'attr') ?>" class="aza-cust-pipe-stage is-warn<?= $activeStatus === 'suppliers' ? ' is-active' : '' ?>">
            <span class="aza-cust-pipe-val"><?= esc($fmtMoney((float) ($counts['payable'] ?? 0.0))) ?></span>
            <span class="aza-cust-pipe-lbl">Vendor Payables</span>
            <span class="aza-cust-pipe-sub">Open supplier bills</span>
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

    <?php if ($contacts === []): ?>
        <div class="aza-cust-empty">
            <div class="aza-cust-empty-ico"><?= AzaIcons::ui('users', 28) ?></div>
            <h2>No Contacts Found.</h2>
            <p>Manage all customers, vendors, and partner directory profiles from one Odoo Contacts workspace.</p>
            <?php if ($canCustomers): ?>
                <a href="<?= site_url('customers/view/-1') ?>" class="btn btn-primary btn-sm">Add Customer</a>
            <?php endif; ?>
            <?php if ($canSuppliers): ?>
                <a href="<?= site_url('suppliers/view/-1') ?>" class="btn btn-default btn-sm">Add Supplier</a>
            <?php endif; ?>
        </div>
    <?php else: ?>
        <!-- Odoo Kanban Contact Business Cards -->
        <div class="aza-cust-kanban">
            <?php foreach ($contacts as $ct): ?>
                <?php
                $editUrl   = site_url($ct['view_url']);
                $searchStr = strtolower(implode(' ', [
                    $ct['reference'],
                    $ct['display_name'],
                    $ct['subtitle'],
                    $ct['type_label'],
                    $ct['email'],
                    $ct['phone_number'],
                    $ct['city'],
                ]));
                ?>
                <a href="<?= esc($editUrl, 'attr') ?>" class="aza-cust-card" data-cust-search="<?= esc($searchStr, 'attr') ?>">
                    <div class="aza-cust-card-top">
                        <span class="aza-cust-avatar is-<?= esc($ct['avatar_tone'], 'attr') ?>"><?= esc($ct['initials']) ?></span>
                        <div class="aza-cust-card-main">
                            <div class="aza-cust-card-title"><?= esc($ct['display_name']) ?></div>
                            <div class="aza-cust-card-sub">
                                <?= esc($ct['subtitle'] !== '' ? $ct['subtitle'] : $ct['reference']) ?>
                            </div>
                        </div>
                        <span class="aza-cust-tag" style="color:<?= $ct['partner_type'] === 'supplier' ? '#b45309' : '#017e84' ?>;"><?= esc($ct['type_label']) ?></span>
                    </div>

                    <div class="aza-cust-card-meta-list">
                        <?php if ($ct['phone_number'] !== ''): ?>
                            <div class="aza-cust-card-meta-item"><?= AzaIcons::ui('phone', 12) ?> <span><?= esc($ct['phone_number']) ?></span></div>
                        <?php endif; ?>
                        <?php if ($ct['email'] !== ''): ?>
                            <div class="aza-cust-card-meta-item"><?= AzaIcons::ui('mail', 12) ?> <span><?= esc($ct['email']) ?></span></div>
                        <?php endif; ?>
                        <?php if ($ct['address_summary'] !== ''): ?>
                            <div class="aza-cust-card-meta-item"><?= AzaIcons::ui('map-pin', 12) ?> <span><?= esc($ct['address_summary']) ?></span></div>
                        <?php endif; ?>
                    </div>

                    <div class="aza-cust-card-foot">
                        <span class="text-muted"><?= esc($ct['volume_label']) ?>: <span class="aza-cust-card-spent"><?= esc($fmtMoney((float) $ct['volume_amount'])) ?></span></span>
                        <span class="aza-cust-pill is-<?= esc($ct['status_tone'], 'attr') ?>"><?= esc($ct['status_label']) ?></span>
                    </div>
                </a>
            <?php endforeach; ?>
        </div>

        <!-- High-Density List View -->
        <div class="aza-cust-table-wrap">
            <table class="aza-cust-table">
                <thead>
                    <tr>
                        <th>Contact</th>
                        <th>Role</th>
                        <th>Phone</th>
                        <th>Email</th>
                        <th>Location</th>
                        <th class="is-num">Activity Volume</th>
                        <th class="is-num">Open Balance</th>
                        <th>Status</th>
                        <th class="is-num print_hide" style="width:1%;">Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($contacts as $ct): ?>
                        <?php
                        $editUrl   = site_url($ct['view_url']);
                        $printUrl  = site_url($ct['print_url']);
                        $searchStr = strtolower(implode(' ', [
                            $ct['reference'],
                            $ct['display_name'],
                            $ct['subtitle'],
                            $ct['type_label'],
                            $ct['email'],
                            $ct['phone_number'],
                            $ct['city'],
                        ]));
                        ?>
                        <tr class="js-cust-clickable-row" data-href="<?= esc($editUrl, 'attr') ?>" data-cust-search="<?= esc($searchStr, 'attr') ?>">
                            <td>
                                <div class="aza-cust-name-cell">
                                    <span class="aza-cust-avatar is-<?= esc($ct['avatar_tone'], 'attr') ?>"><?= esc($ct['initials']) ?></span>
                                    <div style="min-width:0;">
                                        <a href="<?= esc($editUrl, 'attr') ?>" class="aza-cust-name-link"><?= esc($ct['display_name']) ?></a>
                                        <div class="text-muted small"><?= esc($ct['reference'] . ($ct['subtitle'] !== '' ? ' · ' . $ct['subtitle'] : '')) ?></div>
                                    </div>
                                </div>
                            </td>
                            <td>
                                <span class="aza-cust-tag" style="color:<?= $ct['partner_type'] === 'supplier' ? '#b45309' : '#017e84' ?>;">
                                    <?= esc($ct['type_label']) ?>
                                </span>
                            </td>
                            <td style="white-space:nowrap;"><?= esc($ct['phone_number'] !== '' ? $ct['phone_number'] : '—') ?></td>
                            <td>
                                <?php if ($ct['email'] !== ''): ?>
                                    <a href="mailto:<?= esc($ct['email'], 'attr') ?>" onclick="event.stopPropagation();"><?= esc($ct['email']) ?></a>
                                <?php else: ?>
                                    <span class="text-muted">—</span>
                                <?php endif; ?>
                            </td>
                            <td class="text-muted"><?= esc($ct['address_summary'] !== '' ? $ct['address_summary'] : '—') ?></td>
                            <td class="is-num"><strong><?= esc($fmtMoney((float) $ct['volume_amount'])) ?></strong></td>
                            <td class="is-num">
                                <?php if ((float) $ct['balance_amount'] > 0.01): ?>
                                    <strong style="color:#b45309;"><?= esc($fmtMoney((float) $ct['balance_amount'])) ?></strong>
                                <?php else: ?>
                                    <span class="text-muted"><?= esc($fmtMoney(0.0)) ?></span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <span class="aza-cust-pill is-<?= esc($ct['status_tone'], 'attr') ?>"><?= esc($ct['status_label']) ?></span>
                            </td>
                            <td class="is-num print_hide" style="white-space:nowrap;" onclick="event.stopPropagation();">
                                <a href="<?= esc($printUrl, 'attr') ?>" class="btn btn-default btn-xs">Summary</a>
                                <a href="<?= esc($editUrl, 'attr') ?>" class="btn btn-default btn-xs">Open</a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <!-- Analytics Graph View -->
        <div class="aza-cust-graph-wrap">
            <div class="aza-cust-graph-grid">
                <div class="aza-cust-graph-card">
                    <h3>Contacts by City / Region</h3>
                    <?php foreach (array_slice($byCity, 0, 8) as $cityRow): ?>
                        <?php $pct = max(6, (int) round(((int) $cityRow['count'] / $maxCity) * 100)); ?>
                        <div class="aza-cust-bar-row">
                            <span class="aza-cust-bar-lbl"><?= esc($cityRow['label']) ?></span>
                            <div class="aza-cust-bar-track">
                                <div class="aza-cust-bar-fill is-teal" style="width:<?= $pct ?>%;"></div>
                            </div>
                            <span class="aza-cust-bar-val"><?= (int) $cityRow['count'] ?> contact<?= (int) $cityRow['count'] === 1 ? '' : 's' ?></span>
                        </div>
                    <?php endforeach; ?>
                </div>

                <div class="aza-cust-graph-card">
                    <h3>Top Activity Partners</h3>
                    <?php
                    $topContacts = $contacts;
usort($topContacts, static fn (array $a, array $b): int => ($b['volume_amount'] <=> $a['volume_amount']));

foreach (array_slice($topContacts, 0, 8) as $tp):
    $pct = max(4, (int) round(((float) $tp['volume_amount'] / $maxVolume) * 100));
    ?>
                        <div class="aza-cust-bar-row">
                            <span class="aza-cust-bar-lbl"><?= esc($tp['display_name']) ?></span>
                            <div class="aza-cust-bar-track">
                                <div class="aza-cust-bar-fill" style="width:<?= $pct ?>%;"></div>
                            </div>
                            <span class="aza-cust-bar-val"><?= esc($fmtMoney((float) $tp['volume_amount'])) ?></span>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
    <?php endif; ?>
</div>

<?= view('partial/footer') ?>
