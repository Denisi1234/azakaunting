<?php

use App\Libraries\AzaIcons;

/**
 * @var string $controller_name
 * @var string $employee_name
 * @var array  $shop_cards
 * @var array  $recent_orders
 * @var string $currency_symbol
 * @var bool   $currency_side
 * @var int    $decimals
 */
$formatAmount = static function (float $amount) use ($currency_symbol, $currency_side, $decimals): string {
    $formatted = number_format($amount, $decimals);

    return $currency_side ? ($formatted . ' ' . $currency_symbol) : ($currency_symbol . ' ' . $formatted);
};
?>

<?= view('partial/header') ?>

<div class="aza-pos-dash">
    <div class="aza-acc-cp">
        <div class="aza-acc-cp-left">
            <h1 class="aza-acc-cp-title">Point of Sale</h1>
        </div>
        <div class="aza-acc-cp-right">
            <a href="<?= site_url('register_shifts') ?>" class="aza-pos-cta-secondary">
                <?= AzaIcons::ui('clock', 15) ?>
                <span>Shifts</span>
            </a>
            <a href="<?= site_url('sales/manage') ?>" class="aza-pos-cta-secondary">
                <?= AzaIcons::ui('list', 15) ?>
                <span>Orders</span>
            </a>
            <a href="<?= site_url('sales_terminal') ?>" class="aza-pos-cta-primary">
                <span>Open Terminal</span>
            </a>
        </div>
    </div>

    <div class="aza-pos-dash-body">
        <div class="aza-pos-shop-grid">
            <?php foreach ($shop_cards as $shop) : ?>
                <?php
                $series   = $shop['spark_series'] ?? [0, 0, 0, 0, 0, 0, 0];
                $maxVal   = max(array_merge([1.0], array_map('floatval', $series)));
                $points   = [];
                $countPts = count($series);

                foreach ($series as $idx => $val) {
                    $x        = $countPts > 1 ? round(($idx / ($countPts - 1)) * 360, 1) : 180.0;
                    $y        = round(48 - ((float) $val / $maxVal) * 34, 1);
                    $points[] = [$x, $y];
                }
                $linePath = '';

                foreach ($points as $i => [$px, $py]) {
                    if ($i === 0) {
                        $linePath .= "M {$px} {$py}";
                    } else {
                        [$prevX, $prevY] = $points[$i - 1];
                        $midX            = round(($prevX + $px) / 2, 1);
                        $linePath .= " C {$midX} {$prevY}, {$midX} {$py}, {$px} {$py}";
                    }
                }
                $areaPath     = $linePath . ' L 360 54 L 0 54 Z';
                $cashierLabel = trim((string) ($shop['cashier_name'] ?? '')) ?: $employee_name;
                $cashierInit  = strtoupper(mb_substr($cashierLabel, 0, 1)) ?: 'C';
                $openedDate   = $shop['opened_at'] !== '' ? date('M d', strtotime((string) $shop['opened_at'])) : date('M d');
                ?>
                <div class="aza-pos-shop-card<?= ! empty($shop['is_active']) ? ' is-active' : '' ?>">
                    <div>
                        <div class="aza-pos-shop-head">
                            <div>
                                <h2 class="aza-pos-shop-title"><?= esc($shop['location_name']) ?></h2>
                                <div class="aza-pos-shop-sub">
                                    <span class="aza-pos-shop-dot<?= ! empty($shop['has_shift']) ? ' is-open' : '' ?>"></span>
                                    <span><?= ! empty($shop['has_shift']) ? 'Session in Progress' : 'Register Closed' ?></span>
                                </div>
                            </div>
                            <a href="<?= site_url('register_shifts') ?>" class="aza-pos-icon-btn" title="Shift & Cash Settings" aria-label="Shift & Cash Settings">
                                <?= AzaIcons::ui('more-vertical', 16) ?>
                            </a>
                        </div>

                        <div class="aza-pos-shop-cols">
                            <div class="aza-pos-shop-actions">
                                <?php if (! empty($shop['has_shift'])) : ?>
                                    <a href="<?= site_url('sales_terminal') ?>" class="aza-pos-cta-primary">Continue Selling</a>
                                <?php else : ?>
                                    <a href="<?= site_url('sales_terminal') ?>" class="aza-pos-cta-primary">Open Register</a>
                                <?php endif; ?>
                                <div class="aza-pos-cashier-chip">
                                    <span class="aza-pos-cashier-avatar"><?= esc($cashierInit) ?></span>
                                    <span><?= esc($cashierLabel) ?></span>
                                </div>
                            </div>

                            <div class="aza-pos-shop-metrics">
                                <span>Date</span>
                                <strong><?= esc($openedDate) ?></strong>
                                <span>Opening</span>
                                <strong><?= esc($formatAmount((float) ($shop['opening_cash'] ?? 0))) ?></strong>
                                <span>Sold</span>
                                <strong><?= esc($formatAmount((float) ($shop['today_total'] ?? 0))) ?> (<?= (int) ($shop['today_orders'] ?? 0) ?>)</strong>
                            </div>
                        </div>
                    </div>

                    <div class="aza-pos-sparkline" aria-hidden="true">
                        <svg viewBox="0 0 360 54" preserveAspectRatio="none">
                            <path d="<?= esc($areaPath, 'attr') ?>" fill="rgba(113, 75, 103, 0.14)"/>
                            <path d="<?= esc($linePath, 'attr') ?>" fill="none" stroke="#714B67" stroke-width="1.8"/>
                        </svg>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>

        <?php if ($recent_orders !== []) : ?>
            <div class="aza-pos-orders-card">
                <div style="padding: 12px 16px; border-bottom: 1px solid var(--aza-border); display: flex; justify-content: space-between; align-items: center;">
                    <strong style="font-size: 14px; color: var(--aza-ink);">Recent POS Orders</strong>
                    <a href="<?= site_url('sales/manage') ?>" class="small" style="color: var(--aza-accent); font-weight: 600;">View All &rarr;</a>
                </div>
                <div class="table-responsive">
                    <table class="table table-hover" style="margin-bottom: 0; font-size: 13px;">
                        <thead>
                            <tr>
                                <th>Order Ref</th>
                                <th>Time</th>
                                <th>Customer</th>
                                <th>Payment</th>
                                <th class="text-right">Total</th>
                                <th class="text-right">Receipt</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($recent_orders as $order) : ?>
                                <tr>
                                    <td><strong><?= esc($order['sale_code']) ?></strong></td>
                                    <td class="text-muted"><?= esc(date('M d, H:i', strtotime((string) $order['sale_time']))) ?></td>
                                    <td><?= esc($order['customer_name']) ?></td>
                                    <td><span class="aza-badge aza-badge-neutral"><?= esc($order['payment_type'] ?: lang('Sales.cash')) ?></span></td>
                                    <td class="text-right"><strong><?= esc($formatAmount((float) $order['total'])) ?></strong></td>
                                    <td class="text-right">
                                        <a href="<?= esc($order['receipt_url']) ?>" target="_blank" class="btn btn-default btn-xs">Receipt</a>
                                        <?php if (! empty($order['invoice_url'])) : ?>
                                            <a href="<?= esc($order['invoice_url']) ?>" target="_blank" class="btn btn-default btn-xs">Invoice</a>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        <?php endif; ?>
    </div>
</div>

<?= view('partial/footer') ?>
