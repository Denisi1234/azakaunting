<?php
/**
 * @var string                     $activeView
 * @var string                     $viewTitle
 * @var string                     $activeStatus
 * @var string                     $searchQuery
 * @var string                     $periodKey
 * @var array<string, mixed>       $kpi
 * @var list<array<string, mixed>> $orders
 * @var int                        $totalOrders
 * @var float                      $sumTotal
 * @var float                      $sumDue
 * @var int                        $page
 * @var int                        $perPage
 * @var string                     $currencySymbol
 * @var string|null                $success
 * @var string|null                $error
 */

use App\Libraries\AzaIcons;

$startIdx = $totalOrders > 0 ? (($page - 1) * $perPage) + 1 : 0;
$endIdx   = min($totalOrders, $page * $perPage);
$hasPrev  = $page > 1;
$hasNext  = $endIdx < $totalOrders;

$buildUrl = static function (array $overrides = []) use ($activeView, $activeStatus, $searchQuery, $periodKey, $page): string {
    $params = [
        'view'   => $overrides['view'] ?? $activeView,
        'status' => array_key_exists('status', $overrides) ? $overrides['status'] : $activeStatus,
        'q'      => array_key_exists('q', $overrides) ? $overrides['q'] : $searchQuery,
        'period' => $overrides['period'] ?? $periodKey,
        'page'   => $overrides['page'] ?? $page,
    ];

    foreach (['status', 'q'] as $k) {
        if ($params[$k] === '' || $params[$k] === null) {
            unset($params[$k]);
        }
    }

    if ((int) $params['page'] <= 1) {
        unset($params['page']);
    }

    return site_url('sales/orders') . '?' . http_build_query($params);
};

$statusLabels = [
    'to_confirm' => 'To Confirm',
    'confirmed'  => 'Sales Orders',
    'to_invoice' => 'To Invoice',
    'paid'       => 'Fully Paid',
    'canceled'   => 'Cancelled',
];

$fmtMoney = static fn (float $v): string => ($currencySymbol !== '' ? $currencySymbol . ' ' : '') . number_format($v, 2);
?>

<?= view('partial/header') ?>

<div class="aza-sales-shell aza-fullbleed" id="aza-sales-orders-shell" data-default-mobile-view="kanban">
    <!-- Unified 3-Slot Control Panel -->
    <div class="aza-sales-cp print_hide">
        <div class="aza-sales-cp-left">
            <a href="<?= site_url('sales/order/new') ?>" class="btn btn-primary btn-sm">New</a>
            <div class="aza-sales-breadcrumb aza-sales-d-only">
                <span class="aza-sales-breadcrumb-curr"><?= esc($viewTitle) ?></span>
            </div>
        </div>

        <div class="aza-sales-cp-center" id="aza-sales-search-slot">
            <form method="get" action="<?= site_url('sales/orders') ?>" class="aza-sales-search-form">
                <input type="hidden" name="view" value="<?= esc($activeView, 'attr') ?>">
                <input type="hidden" name="period" value="<?= esc($periodKey, 'attr') ?>">
                <?php if ($activeStatus !== ''): ?>
                    <input type="hidden" name="status" value="<?= esc($activeStatus, 'attr') ?>">
                <?php endif; ?>
                <div class="aza-sales-search-pill">
                    <span class="aza-bi-search-icon"><?= AzaIcons::ui('search', 15) ?></span>
                    <?php if ($activeStatus !== '' && isset($statusLabels[$activeStatus])): ?>
                        <span class="aza-sales-facet">
                            <span><?= esc($statusLabels[$activeStatus]) ?></span>
                            <a href="<?= esc($buildUrl(['status' => '', 'page' => 1]), 'attr') ?>" aria-label="Remove status filter">
                                <?= AzaIcons::ui('x', 12) ?>
                            </a>
                        </span>
                    <?php endif; ?>
                    <input
                        type="search"
                        id="aza-sales-search-input"
                        name="q"
                        class="aza-sales-search-input"
                        value="<?= esc($searchQuery, 'attr') ?>"
                        placeholder="Search order #, customer, salesperson..."
                        autocomplete="off"
                    >
                </div>
            </form>
        </div>

        <div class="aza-sales-cp-right">
            <div class="aza-sales-pager">
                <span class="aza-sales-d-only"><?= $startIdx ?>–<?= $endIdx ?> / <?= $totalOrders ?></span>
                <div class="aza-bi-steppers">
                    <a href="<?= esc($buildUrl(['page' => max(1, $page - 1)]), 'attr') ?>" class="aza-bi-step-btn<?= $hasPrev ? '' : ' is-disabled' ?>" aria-label="Previous page">
                        <?= AzaIcons::ui('chevron-left', 15) ?>
                    </a>
                    <a href="<?= esc($buildUrl(['page' => $page + 1]), 'attr') ?>" class="aza-bi-step-btn<?= $hasNext ? '' : ' is-disabled' ?>" aria-label="Next page">
                        <?= AzaIcons::ui('chevron-right', 15) ?>
                    </a>
                </div>
            </div>

            <!-- Desktop View Switcher (List | Kanban) -->
            <div class="aza-view-switcher aza-sales-d-only" role="group" aria-label="Switch view">
                <button type="button" class="js-sales-view-btn is-active" data-view-mode="list" title="List view" aria-label="List view">
                    <?= AzaIcons::ui('list', 16) ?>
                </button>
                <button type="button" class="js-sales-view-btn" data-view-mode="kanban" title="Kanban cards" aria-label="Kanban cards">
                    <?= AzaIcons::ui('kanban', 16) ?>
                </button>
            </div>

            <!-- Mobile View Switcher & Search Toggle -->
            <button type="button" class="aza-cp-icon-btn aza-sales-m-only" id="aza-sales-m-view-btn" aria-label="Switch view">
                <?= AzaIcons::ui('kanban', 17) ?>
            </button>
            <button type="button" class="aza-cp-icon-btn aza-sales-m-only" id="aza-sales-m-search-btn" aria-label="Toggle search" aria-expanded="false">
                <?= AzaIcons::ui('search', 17) ?>
            </button>
        </div>
    </div>

    <?php if (! empty($success)): ?>
        <div class="alert alert-success alert-dismissible print_hide" style="margin:10px 14px 0;">
            <button type="button" class="close" data-dismiss="alert">&times;</button>
            <?= esc($success) ?>
        </div>
    <?php endif; ?>
    <?php if (! empty($error)): ?>
        <div class="alert alert-danger alert-dismissible print_hide" style="margin:10px 14px 0;">
            <button type="button" class="close" data-dismiss="alert">&times;</button>
            <?= esc($error) ?>
        </div>
    <?php endif; ?>

    <!-- Odoo 19 KPI Quick-Filter Ribbon -->
    <div class="aza-sales-ribbon print_hide">
        <div class="aza-sales-ribbon-tiles">
            <a href="<?= esc($buildUrl(['status' => $activeStatus === 'to_confirm' ? '' : 'to_confirm', 'page' => 1]), 'attr') ?>" class="aza-sales-stat-tile is-peach<?= $activeStatus === 'to_confirm' ? ' is-active' : '' ?>">
                <span class="aza-sales-stat-num"><?= (int) $kpi['to_confirm'] ?></span>
                <span class="aza-sales-stat-lbl">To Confirm</span>
            </a>
            <a href="<?= esc(site_url('delivery_notes'), 'attr') ?>" class="aza-sales-stat-tile is-lavender">
                <span class="aza-sales-stat-num"><?= (int) $kpi['to_deliver'] ?></span>
                <span class="aza-sales-stat-lbl">To Deliver</span>
            </a>
            <a href="<?= esc($buildUrl(['status' => $activeStatus === 'to_invoice' ? '' : 'to_invoice', 'page' => 1]), 'attr') ?>" class="aza-sales-stat-tile is-cyan<?= $activeStatus === 'to_invoice' ? ' is-active' : '' ?>">
                <span class="aza-sales-stat-num"><?= (int) $kpi['to_invoice'] ?></span>
                <span class="aza-sales-stat-lbl">To Invoice</span>
            </a>
        </div>

        <div class="aza-sales-summary-box">
            <form method="get" action="<?= site_url('sales/orders') ?>" style="margin:0;">
                <input type="hidden" name="view" value="<?= esc($activeView, 'attr') ?>">
                <?php if ($activeStatus !== ''): ?>
                    <input type="hidden" name="status" value="<?= esc($activeStatus, 'attr') ?>">
                <?php endif; ?>
                <?php if ($searchQuery !== ''): ?>
                    <input type="hidden" name="q" value="<?= esc($searchQuery, 'attr') ?>">
                <?php endif; ?>
                <select name="period" class="form-control input-sm" onchange="this.form.submit();" aria-label="KPI summary period" style="height:30px;font-size:12.5px;">
                    <option value="last_7" <?= $periodKey === 'last_7' ? 'selected' : '' ?>>Last 7 Days</option>
                    <option value="last_30" <?= $periodKey === 'last_30' ? 'selected' : '' ?>>Last 30 Days</option>
                    <option value="month_to_date" <?= $periodKey === 'month_to_date' ? 'selected' : '' ?>>This Month</option>
                </select>
            </form>
            <div class="aza-sales-summary-metric">
                <span class="aza-sales-summary-lbl">Sales Orders</span>
                <span class="aza-sales-summary-val"><?= (int) $kpi['period_orders'] ?></span>
            </div>
            <div class="aza-sales-summary-metric">
                <span class="aza-sales-summary-lbl">Sales Revenue</span>
                <span class="aza-sales-summary-val"><?= esc($fmtMoney((float) $kpi['period_revenue'])) ?></span>
            </div>
        </div>
    </div>

    <?php if ($orders === []): ?>
        <div class="aza-sales-empty">
            <h3>No <?= esc(strtolower($viewTitle)) ?> found</h3>
            <p>Create a new quotation or sales order, or adjust your active filters.</p>
            <a href="<?= site_url('sales/order/new') ?>" class="btn btn-primary btn-sm">Create Quotation</a>
        </div>
    <?php else: ?>
        <!-- High-Density Enterprise List View -->
        <div class="aza-sales-list-wrap">
            <table class="aza-sales-table">
                <thead>
                    <tr>
                        <th style="width:36px;"><input type="checkbox" id="aza-sales-select-all" aria-label="Select all"></th>
                        <th>Number</th>
                        <th>Order Date</th>
                        <th>Customer</th>
                        <th>Salesperson</th>
                        <th class="text-right">Total</th>
                        <th>Status</th>
                        <th>Invoice Status</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($orders as $order): ?>
                        <?php $orderUrl = site_url('sales/order/' . $order['sale_id']); ?>
                        <tr data-href="<?= esc($orderUrl, 'attr') ?>">
                            <td onclick="event.stopPropagation();"><input type="checkbox" class="js-sales-row-check" value="<?= (int) $order['sale_id'] ?>" aria-label="Select order"></td>
                            <td>
                                <a href="<?= esc($orderUrl, 'attr') ?>" class="aza-sales-ref-link"><?= esc($order['reference']) ?></a>
                            </td>
                            <td class="text-muted"><?= esc(substr((string) $order['sale_time'], 0, 16)) ?></td>
                            <td><strong><?= esc($order['customer_name']) ?></strong></td>
                            <td class="text-muted"><?= esc($order['salesperson_name']) ?></td>
                            <td class="text-right"><strong><?= esc($fmtMoney((float) $order['total'])) ?></strong></td>
                            <td><span class="label label-<?= esc($order['status_tone'], 'attr') ?>"><?= esc($order['status_label']) ?></span></td>
                            <td><span class="label label-<?= esc($order['invoice_tone'], 'attr') ?>"><?= esc($order['invoice_status']) ?></span></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
                <tfoot>
                    <tr>
                        <td colspan="5" class="text-right text-muted">Total (<?= $totalOrders ?>)</td>
                        <td class="text-right"><?= esc($fmtMoney($sumTotal)) ?></td>
                        <td colspan="2" class="text-muted" style="font-weight:500;">Due: <?= esc($fmtMoney($sumDue)) ?></td>
                    </tr>
                </tfoot>
            </table>
        </div>

        <!-- Mobile Auto-Kanban / Desktop Card View -->
        <div class="aza-sales-kanban">
            <?php foreach ($orders as $order): ?>
                <?php
                $shortDate = $order['sale_time'] !== '' ? date('M j', strtotime((string) $order['sale_time'])) : '';
                ?>
                <a href="<?= site_url('sales/order/' . $order['sale_id']) ?>" class="aza-sales-card">
                    <div class="aza-sales-card-row">
                        <span class="aza-sales-card-customer"><?= esc($order['customer_name']) ?></span>
                        <span class="aza-sales-card-amount"><?= esc($fmtMoney((float) $order['total'])) ?></span>
                    </div>
                    <div class="aza-sales-card-row">
                        <span class="aza-sales-card-meta"><?= esc($order['reference']) ?> &middot; <?= esc($shortDate) ?></span>
                        <span class="label label-<?= esc($order['status_tone'], 'attr') ?>"><?= esc($order['status_label']) ?></span>
                    </div>
                </a>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>

<?= view('partial/footer') ?>
