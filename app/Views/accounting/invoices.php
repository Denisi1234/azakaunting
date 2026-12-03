<?php
/**
 * @var string                     $activeStatus
 * @var string                     $searchQuery
 * @var list<array<string, mixed>> $invoices
 * @var int                        $totalInvoices
 * @var float                      $sumUntaxed
 * @var float                      $sumTotal
 * @var float                      $sumDue
 * @var array<string, int>         $counts
 * @var int                        $page
 * @var int                        $perPage
 * @var string                     $currencySymbol
 * @var string|null                $success
 * @var string|null                $error
 */

use App\Libraries\AzaIcons;

$startIdx = $totalInvoices > 0 ? (($page - 1) * $perPage) + 1 : 0;
$endIdx   = min($totalInvoices, $page * $perPage);
$hasPrev  = $page > 1;
$hasNext  = $endIdx < $totalInvoices;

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

    return site_url('accounting/invoices') . ($qs !== '' ? '?' . $qs : '');
};

$chips = [
    'all'      => 'All Invoices',
    'not_paid' => 'Not Paid',
    'partial'  => 'Partially Paid',
    'paid'     => 'Paid',
    'draft'    => 'Draft',
];

$fmtMoney = static fn (float $v): string => ($currencySymbol !== '' ? $currencySymbol . ' ' : '') . number_format($v, 2);
$csrfName = function_exists('csrf_token') ? csrf_token() : '';
$csrfHash = function_exists('csrf_hash') ? csrf_hash() : '';
?>

<?= view('partial/header') ?>

<div
    class="aza-acc-shell aza-fullbleed"
    id="aza-acc-list-shell"
    data-view-key="aza_acc_invoices_view"
    data-view-mode="list"
    data-currency-symbol="<?= esc($currencySymbol, 'attr') ?>"
    data-csrf-name="<?= esc($csrfName, 'attr') ?>"
    data-csrf-hash="<?= esc($csrfHash, 'attr') ?>"
>
    <div class="aza-acc-cp print_hide">
        <div class="aza-acc-cp-left">
            <a href="<?= site_url('sales/order/new') ?>" class="btn btn-primary btn-sm">New</a>
            <h1 class="aza-acc-title aza-acc-d-only">Customer Invoices</h1>
        </div>

        <div class="aza-acc-cp-center" id="aza-acc-search-slot">
            <form method="get" action="<?= site_url('accounting/invoices') ?>" class="aza-sales-search-form">
                <?php if ($activeStatus !== '' && $activeStatus !== 'all'): ?>
                    <input type="hidden" name="status" value="<?= esc($activeStatus, 'attr') ?>">
                <?php endif; ?>
                <div class="aza-sales-search-pill">
                    <span class="aza-bi-search-icon"><?= AzaIcons::ui('search', 15) ?></span>
                    <?php if ($activeStatus !== '' && $activeStatus !== 'all' && isset($chips[$activeStatus])): ?>
                        <span class="aza-sales-chip">
                            <?= esc($chips[$activeStatus]) ?>
                            <a href="<?= esc($buildUrl(['status' => 'all', 'page' => 1]), 'attr') ?>" aria-label="Clear filter">&times;</a>
                        </span>
                    <?php endif; ?>
                    <input
                        type="search"
                        id="aza-acc-inv-search"
                        name="q"
                        class="aza-sales-search-input"
                        value="<?= esc($searchQuery, 'attr') ?>"
                        placeholder="Search invoices or customers..."
                        aria-label="Search invoices"
                    >
                </div>
            </form>
        </div>

        <div class="aza-acc-cp-right">
            <div class="aza-sales-pager aza-acc-d-only">
                <span><?= $startIdx ?>&ndash;<?= $endIdx ?> / <?= $totalInvoices ?></span>
                <div class="aza-bi-segmented">
                    <a href="<?= $hasPrev ? esc($buildUrl(['page' => $page - 1]), 'attr') : '#' ?>" class="aza-bi-seg-btn<?= ! $hasPrev ? ' is-disabled' : '' ?>" aria-label="Previous">
                        <?= AzaIcons::ui('chevron-left', 15) ?>
                    </a>
                    <a href="<?= $hasNext ? esc($buildUrl(['page' => $page + 1]), 'attr') : '#' ?>" class="aza-bi-seg-btn<?= ! $hasNext ? ' is-disabled' : '' ?>" aria-label="Next">
                        <?= AzaIcons::ui('chevron-right', 15) ?>
                    </a>
                </div>
            </div>

            <div class="aza-bi-segmented" role="group" aria-label="View mode">
                <button type="button" class="aza-bi-seg-btn" data-acc-view="list" aria-label="List view" title="List view">
                    <?= AzaIcons::ui('list', 15) ?>
                </button>
                <button type="button" class="aza-bi-seg-btn" data-acc-view="kanban" aria-label="Kanban view" title="Kanban view">
                    <?= AzaIcons::ui('layout-grid', 15) ?>
                </button>
            </div>

            <button type="button" class="aza-cp-icon-btn aza-acc-m-only" id="aza-acc-m-search-btn" aria-label="Search">
                <?= AzaIcons::ui('search', 17) ?>
            </button>
        </div>
    </div>

    <!-- Status Filter Chips -->
    <div class="aza-acc-filter-bar print_hide" role="navigation" aria-label="Invoice status filters">
        <?php foreach ($chips as $key => $label): ?>
            <?php $isCurrent = ($activeStatus === '' && $key === 'all') || $activeStatus === $key; ?>
            <a href="<?= esc($buildUrl(['status' => $key, 'page' => 1]), 'attr') ?>" class="aza-acc-chip<?= $isCurrent ? ' is-active' : '' ?>">
                <span><?= esc($label) ?></span>
                <span class="aza-acc-chip-count"><?= (int) ($counts[$key] ?? 0) ?></span>
            </a>
        <?php endforeach; ?>
    </div>

    <?php if (! empty($success)): ?>
        <div class="alert alert-success alert-dismissible print_hide" style="margin:12px 16px 0;">
            <button type="button" class="close" data-dismiss="alert">&times;</button>
            <?= esc($success) ?>
        </div>
    <?php endif; ?>
    <?php if (! empty($error)): ?>
        <div class="alert alert-danger alert-dismissible print_hide" style="margin:12px 16px 0;">
            <button type="button" class="close" data-dismiss="alert">&times;</button>
            <?= esc($error) ?>
        </div>
    <?php endif; ?>

    <!-- Desktop List View -->
    <div class="aza-acc-table-wrap">
        <table class="aza-acc-table">
            <thead>
                <tr>
                    <th>Number</th>
                    <th>Customer</th>
                    <th>Invoice Date</th>
                    <th>Due Date</th>
                    <th class="is-num">Tax Excluded</th>
                    <th class="is-num">Total</th>
                    <th class="is-num">Amount Due</th>
                    <th>Status</th>
                    <th class="is-num">Action</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($invoices === []): ?>
                    <tr>
                        <td colspan="9" class="text-center text-muted" style="padding:36px 16px;">
                            No customer invoices match the current filter.
                        </td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($invoices as $inv): ?>
                        <tr>
                            <td>
                                <a href="<?= site_url('sales/order/' . (int) $inv['sale_id']) ?>" class="aza-acc-ref-link">
                                    <?= esc((string) $inv['reference']) ?>
                                </a>
                            </td>
                            <td><?= esc((string) $inv['customer_name']) ?></td>
                            <td><?= esc((string) $inv['invoice_date']) ?></td>
                            <td><?= esc((string) $inv['due_date']) ?></td>
                            <td class="is-num"><?= esc($fmtMoney((float) $inv['untaxed'])) ?></td>
                            <td class="is-num"><strong><?= esc($fmtMoney((float) $inv['total'])) ?></strong></td>
                            <td class="is-num"><?= esc($fmtMoney((float) $inv['amount_due'])) ?></td>
                            <td>
                                <span class="label label-<?= esc($inv['state_tone'] === 'muted' ? 'default' : (string) $inv['state_tone'], 'attr') ?>">
                                    <?= esc((string) $inv['state_label']) ?>
                                </span>
                            </td>
                            <td class="is-num">
                                <?php if ((float) $inv['amount_due'] > 0.01 && $inv['payment_state'] !== 'draft' && $inv['payment_state'] !== 'canceled'): ?>
                                    <button
                                        type="button"
                                        class="btn btn-default btn-xs js-register-payment"
                                        data-pay-url="<?= site_url('accounting/invoices/pay/' . (int) $inv['sale_id']) ?>"
                                        data-invoice-ref="<?= esc((string) $inv['reference'], 'attr') ?>"
                                        data-invoice-customer="<?= esc((string) $inv['customer_name'], 'attr') ?>"
                                        data-invoice-due="<?= esc((string) $inv['amount_due'], 'attr') ?>"
                                    >Register Payment</button>
                                <?php else: ?>
                                    <a href="<?= site_url('sales/invoice/' . (int) $inv['sale_id']) ?>" target="_blank" class="btn btn-default btn-xs">PDF</a>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
            <?php if ($invoices !== []): ?>
                <tfoot>
                    <tr>
                        <td colspan="4">Total (<?= $totalInvoices ?>)</td>
                        <td class="is-num"><?= esc($fmtMoney($sumUntaxed)) ?></td>
                        <td class="is-num"><?= esc($fmtMoney($sumTotal)) ?></td>
                        <td class="is-num"><?= esc($fmtMoney($sumDue)) ?></td>
                        <td colspan="2"></td>
                    </tr>
                </tfoot>
            <?php endif; ?>
        </table>
    </div>

    <!-- Mobile Auto-Kanban & Desktop Card View -->
    <div class="aza-acc-kanban">
        <?php if ($invoices === []): ?>
            <div class="aza-acc-card text-center text-muted" style="padding:32px 16px;">
                No customer invoices found.
            </div>
        <?php else: ?>
            <?php foreach ($invoices as $inv): ?>
                <article class="aza-acc-card">
                    <div class="aza-acc-card-row">
                        <a href="<?= site_url('sales/order/' . (int) $inv['sale_id']) ?>" class="aza-acc-card-customer" style="text-decoration:none;">
                            <?= esc((string) $inv['customer_name']) ?>
                        </a>
                        <span class="aza-acc-card-amount"><?= esc($fmtMoney((float) $inv['total'])) ?></span>
                    </div>
                    <div class="aza-acc-card-row">
                        <div class="aza-acc-card-meta">
                            <strong><?= esc((string) $inv['reference']) ?></strong>
                            <span>&middot;</span>
                            <span><?= esc((string) $inv['invoice_date']) ?></span>
                        </div>
                        <span class="label label-<?= esc($inv['state_tone'] === 'muted' ? 'default' : (string) $inv['state_tone'], 'attr') ?>">
                            <?= esc((string) $inv['state_label']) ?>
                        </span>
                    </div>
                    <?php if ((float) $inv['amount_due'] > 0.01 && $inv['payment_state'] !== 'draft' && $inv['payment_state'] !== 'canceled'): ?>
                        <div class="aza-acc-card-actions">
                            <span class="small text-muted">Due: <strong><?= esc($fmtMoney((float) $inv['amount_due'])) ?></strong></span>
                            <button
                                type="button"
                                class="btn btn-default btn-xs js-register-payment"
                                data-pay-url="<?= site_url('accounting/invoices/pay/' . (int) $inv['sale_id']) ?>"
                                data-invoice-ref="<?= esc((string) $inv['reference'], 'attr') ?>"
                                data-invoice-customer="<?= esc((string) $inv['customer_name'], 'attr') ?>"
                                data-invoice-due="<?= esc((string) $inv['amount_due'], 'attr') ?>"
                            >Register Payment</button>
                        </div>
                    <?php endif; ?>
                </article>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>
</div>

<?= view('partial/footer') ?>
