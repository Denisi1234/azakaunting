<?php

use App\Libraries\AzaIcons;

/**
 * @var string $controller_name
 * @var bool   $dark_terminal
 * @var int    $employee_id
 * @var string $employee_name
 * @var string $employee_initials
 * @var int    $stock_location
 * @var string $location_name
 * @var array  $categories
 * @var array  $initial_products
 * @var array  $payment_options
 * @var string $default_payment
 * @var bool   $has_open_shift
 * @var int    $active_shift_id
 * @var float  $active_shift_opening
 * @var float  $active_shift_expected
 * @var string $active_shift_opened
 * @var bool   $can_change_price
 * @var array  $customers
 * @var array  $recent_orders
 * @var string $company_name
 * @var string $company_address
 * @var string $company_phone
 * @var string $tax_id
 * @var string $currency_symbol
 * @var bool   $currency_side
 * @var int    $decimals
 * @var bool   $tax_included
 * @var int    $tax_decimals
 * @var float  $default_tax_rate
 */
$catPastels  = ['#B5E5B8', '#81DFDB', '#FAD4C0', '#FDE68A', '#DDD6FE', '#BAE6FD'];
$catColorMap = [];

foreach ($categories as $idx => $catName) {
    $catColorMap[$catName] = $catPastels[$idx % count($catPastels)];
}
?>

<?= view('partial/header') ?>

<div id="st_workspace" class="aza-pos-shell<?= $dark_terminal ? ' aza-pos-shell--dark' : '' ?>" data-screen="register" data-mobile-pane="catalog" data-mobile-numpad="closed">
    <!-- Single Clean Odoo POS Header Bar -->
    <div class="aza-pos-subbar">
        <div class="aza-pos-sub-left">
            <a href="<?= site_url('sales_terminal/dashboard') ?>" class="aza-pos-icon-btn" title="Exit to POS Dashboard" aria-label="Exit to POS Dashboard">
                <?= AzaIcons::ui('arrow-left', 16) ?>
            </a>

            <div class="aza-pos-mode-group" role="tablist" aria-label="POS View Mode">
                <button type="button" class="aza-pos-mode-tab is-active" id="st_nav_register" data-nav="register" title="Register">
                    <?= AzaIcons::ui('edit', 15) ?>
                    <span class="aza-pos-mode-label">Register</span>
                </button>
                <button type="button" class="aza-pos-mode-tab" id="st_nav_orders" data-nav="orders" title="Orders">
                    <?= AzaIcons::ui('list', 15) ?>
                    <span class="aza-pos-mode-label">Orders</span>
                </button>
            </div>

            <button type="button" class="aza-pos-icon-btn" id="st_new_order_tab" title="New Order Tab" aria-label="New Order">
                <?= AzaIcons::ui('plus', 16) ?>
            </button>

            <div class="aza-pos-order-tabs" id="st_order_tabs" aria-label="Active Orders"></div>
        </div>

        <div class="aza-pos-sub-right">
            <div class="aza-pos-search-box" id="st_search_box">
                <span class="aza-pos-search-icon"><?= AzaIcons::ui('search', 15) ?></span>
                <input type="text" id="st_scan_input" class="aza-pos-search-input" placeholder="Search products or barcode..." autocomplete="off" autofocus>
                <button type="button" class="aza-pos-search-clear" id="st_search_clear" aria-label="Clear search">
                    <?= AzaIcons::ui('x', 14) ?>
                </button>
            </div>

            <button type="button" class="aza-pos-icon-btn aza-pos-mobile-only" id="st_mobile_search_btn" title="Search products" aria-label="Search products">
                <?= AzaIcons::ui('search', 16) ?>
            </button>

            <button type="button" class="aza-pos-icon-btn" id="st_barcode_btn" title="Scan barcode or open camera" aria-label="Barcode scanner">
                <?= AzaIcons::ui('barcode', 16) ?>
            </button>

            <button type="button" class="aza-pos-shift-pill aza-pos-desktop-only<?= $has_open_shift ? '' : ' is-warning' ?>" id="st_shift_pill_btn" title="<?= esc($location_name) ?>">
                <span class="aza-pos-shop-dot<?= $has_open_shift ? ' is-open' : '' ?>"></span>
                <span><?= $has_open_shift ? esc($location_name ?: 'Shift Open') : 'Open Shift' ?></span>
            </button>

            <span class="aza-pos-cashier-avatar aza-pos-desktop-only" title="<?= esc($employee_name) ?>"><?= esc($employee_initials ?: 'C') ?></span>

            <div class="dropdown" style="position: relative;">
                <button type="button" class="aza-pos-icon-btn" id="st_pos_menu_btn" data-toggle="dropdown" aria-haspopup="true" aria-expanded="false" title="POS Options">
                    <?= AzaIcons::ui('menu', 16) ?>
                </button>
                <ul class="dropdown-menu dropdown-menu-right" style="min-width: 220px; font-size: 13px;">
                    <li class="dropdown-header"><?= esc($location_name ?: 'Main Store') ?> &middot; <?= esc($employee_name) ?></li>
                    <li><a href="#" id="st_menu_cash">Cash In / Cash Out</a></li>
                    <li><a href="<?= site_url('register_shifts') ?>"><?= $has_open_shift ? 'Manage / Close Shift' : 'Open Register Shift' ?></a></li>
                    <li><a href="<?= site_url('sales/manage') ?>">Orders &amp; Takings History</a></li>
                    <li class="divider"></li>
                    <li><a href="#" id="st_menu_held">Held Orders (<span id="st_menu_held_cnt">0</span>)</a></li>
                    <li><a href="#" id="st_menu_camera">Camera Barcode Scanner</a></li>
                    <li><a href="#" id="st_menu_fullscreen">Toggle Fullscreen</a></li>
                    <li><a href="#" id="st_menu_clear" class="text-danger">Clear Current Order</a></li>
                    <li class="divider"></li>
                    <li><a href="<?= site_url('sales_terminal/dashboard') ?>">Exit Session (Dashboard)</a></li>
                    <li><a href="<?= site_url('home') ?>">All Apps</a></li>
                </ul>
            </div>
        </div>
    </div>

    <!-- Alert / Offline Sync Banner -->
    <div id="st_shift_banner" class="aza-pos-status-strip is-warn"<?= $has_open_shift ? ' style="display: none;"' : '' ?>>
        <span><?= esc(lang('Sales.shift_required')) ?></span>
        <a href="<?= site_url('register_shifts') ?>" class="btn btn-warning btn-xs" style="font-weight: 600;">Open Shift</a>
    </div>

    <div id="st_offline_bar" class="aza-pos-status-strip is-info" style="display: none;">
        <span id="st_offline_text"></span>
        <button type="button" id="st_sync_btn" class="btn btn-default btn-xs">Sync now</button>
    </div>

    <div id="st_feedback" class="aza-pos-status-strip is-success" style="display: none;">
        <span id="st_feedback_text"></span>
        <button type="button" id="st_feedback_close" class="btn btn-link btn-xs" style="color: inherit; padding: 0;">&times;</button>
    </div>

    <!-- Main Content Body -->
    <div class="aza-pos-body">
        <!-- 1. REGISTER SCREEN (Left Ticket + Right Catalog) -->
        <div class="aza-pos-register-view">
            <!-- Left Ticket / Cart + Numpad -->
            <div class="aza-pos-ticket-pane">
                <div class="aza-pos-ticket-note-bar" id="st_note_banner">
                    <span id="st_note_banner_text" style="overflow: hidden; text-overflow: ellipsis; white-space: nowrap;"></span>
                    <button type="button" id="st_note_clear_btn" class="btn btn-link btn-xs" style="padding: 0; color: inherit;" title="Remove note">&times;</button>
                </div>

                <div class="aza-pos-lines" id="st_basket_body"></div>

                <div class="aza-pos-totals">
                    <div class="aza-pos-total-row">
                        <span id="st_tax_label">Taxes</span>
                        <span id="st_tax_total">0.00</span>
                    </div>
                    <div class="aza-pos-total-row" id="st_subtotal_row">
                        <span>Subtotal</span>
                        <span id="st_subtotal">0.00</span>
                    </div>
                    <div class="aza-pos-total-row is-grand">
                        <span id="st_grand_label">Total</span>
                        <span id="st_amount_due">0.00</span>
                    </div>
                </div>

                <div class="aza-pos-controls">
                    <div class="aza-pos-action-row">
                        <button type="button" class="aza-pos-pill-btn" id="st_customer_btn" title="Select Customer">
                            <?= AzaIcons::ui('user', 14) ?>
                            <span id="st_customer_btn_label">Customer</span>
                        </button>
                        <button type="button" class="aza-pos-pill-btn" id="st_note_btn" title="Add Order Note">
                            <?= AzaIcons::ui('file-text', 14) ?>
                            <span>Note</span>
                        </button>
                        <div class="aza-pos-pill-spacer"></div>
                        <button type="button" class="aza-pos-pill-btn" id="st_hold_btn" title="Hold current order" disabled>
                            <?= AzaIcons::ui('pause', 14) ?>
                        </button>
                        <button type="button" class="aza-pos-pill-btn aza-pos-mobile-only" id="st_mobile_keypad_toggle" title="Toggle keypad">
                            <?= AzaIcons::ui('sliders', 14) ?>
                        </button>
                        <button type="button" class="aza-pos-pill-btn" id="st_more_btn" title="Order actions, Global Discount & Held Orders" data-toggle="modal" data-target="#st_held_modal">
                            <?= AzaIcons::ui('more-vertical', 14) ?>
                        </button>
                    </div>

                    <div class="aza-pos-numpad" id="st_register_numpad">
                        <button type="button" class="aza-pos-key" data-k="1">1</button>
                        <button type="button" class="aza-pos-key" data-k="2">2</button>
                        <button type="button" class="aza-pos-key" data-k="3">3</button>
                        <button type="button" class="aza-pos-key is-mode is-active" data-mode="qty">Qty</button>

                        <button type="button" class="aza-pos-key" data-k="4">4</button>
                        <button type="button" class="aza-pos-key" data-k="5">5</button>
                        <button type="button" class="aza-pos-key" data-k="6">6</button>
            <button type="button" class="aza-pos-key is-mode" data-mode="disc"<?= $can_change_price ? '' : ' disabled' ?>>%</button>

                        <button type="button" class="aza-pos-key" data-k="7">7</button>
                        <button type="button" class="aza-pos-key" data-k="8">8</button>
                        <button type="button" class="aza-pos-key" data-k="9">9</button>
                        <button type="button" class="aza-pos-key is-mode<?= $can_change_price ? '' : ' is-disabled' ?>" data-mode="price"<?= $can_change_price ? '' : ' disabled' ?>>Price</button>

                        <button type="button" class="aza-pos-key is-sign" data-action="sign" title="Toggle positive/return sign">+/-</button>
                        <button type="button" class="aza-pos-key" data-k="0">0</button>
                        <button type="button" class="aza-pos-key is-dot" data-k=".">.</button>
                        <button type="button" class="aza-pos-key is-back" data-action="back" aria-label="Backspace">
                            <?= AzaIcons::ui('backspace', 18) ?>
                        </button>
                    </div>

                    <div class="aza-pos-cart-submit-row">
                        <button type="button" class="aza-pos-cart-back-mobile" id="st_cart_back_btn" aria-label="Back to Products">
                            <?= AzaIcons::ui('chevron-left', 18) ?>
                        </button>
                        <button type="button" class="aza-pos-pay-cta" id="st_goto_pay_btn" disabled>
                            <span>Payment</span>
                        </button>
                    </div>
                </div>
            </div>

            <!-- Right Product Catalog -->
            <div class="aza-pos-catalog-pane">
                <div class="aza-pos-cat-strip" id="st_cat_bar">
                    <button type="button" class="aza-pos-cat-pill is-active" data-category="all" style="--aza-cat-bg: #F3F4F6;">
                        <span class="aza-pos-cat-badge"><?= AzaIcons::ui('layout-grid', 13) ?></span>
                        <span>All</span>
                    </button>
                    <?php foreach ($categories as $category) : ?>
                        <?php
                        $bg    = $catColorMap[$category] ?? '#E5E7EB';
                        $cInit = strtoupper(mb_substr($category, 0, 1)) ?: '#';
                        ?>
                        <button type="button" class="aza-pos-cat-pill" data-category="<?= esc($category) ?>" style="--aza-cat-bg: <?= esc($bg, 'attr') ?>;">
                            <span class="aza-pos-cat-badge"><?= esc($cInit) ?></span>
                            <span><?= esc($category) ?></span>
                        </button>
                    <?php endforeach; ?>
                </div>

                <div class="aza-pos-grid" id="st_product_grid">
                    <div class="text-muted text-center" style="grid-column: 1 / -1; padding: 36px;">Loading products...</div>
                </div>
            </div>
        </div>

        <!-- 2. SPLIT ODOO PAYMENT SCREEN (Supports Multi-Payment Lines) -->
        <div class="aza-pos-pay-view" id="st_pay_view">
            <div class="aza-pos-pay-left">
                <div class="aza-pos-pay-scroll">
                    <?php if (! $electronic_payments_ready): ?>
                    <p class="small text-muted">Electronic checkout is available after this store connects Pesapal.</p>
                <?php endif; ?>
                <div class="aza-pos-pay-methods" id="st_payment_methods">
                        <?php foreach ($payment_options as $payKey => $payLabel) : ?>
                            <?php
                            $lower = strtolower((string) $payLabel);
                            $icon  = 'banknote';
                            if (str_contains($lower, 'card') || str_contains($lower, 'credit') || str_contains($lower, 'debit')) {
                                $icon = 'credit-card';
                            } elseif (str_contains($lower, 'mobile') || str_contains($lower, 'mpesa') || str_contains($lower, 'tigo') || str_contains($lower, 'airtel') || str_contains($lower, 'phone')) {
                                $icon = 'smartphone';
                            } elseif (str_contains($lower, 'check') || str_contains($lower, 'account') || str_contains($lower, 'due')) {
                                $icon = 'file-text';
                            }
                            ?>
                            <button type="button" class="aza-pos-method-btn<?= $payKey === $default_payment ? ' is-active' : '' ?>" data-pay-method="<?= esc($payKey) ?>">
                                <span class="aza-pos-method-left">
                                    <?= AzaIcons::ui($icon, 18) ?>
                                    <span><?= esc($payLabel) ?></span>
                                </span>
                                <span class="aza-pos-method-amt" data-method-amt="<?= esc($payKey) ?>"></span>
                            </button>
                        <?php endforeach; ?>
                    </div>

                    <div class="aza-pos-pay-toggles" style="margin-top: 12px;">
                        <button type="button" class="aza-pos-toggle-pill" id="st_pay_customer_btn">
                            <?= AzaIcons::ui('user', 15) ?>
                            <span id="st_pay_customer_label">Customer</span>
                        </button>
                        <button type="button" class="aza-pos-toggle-pill" id="st_pay_invoice_btn" aria-pressed="false">
                            <?= AzaIcons::ui('file-text', 15) ?>
                            <span>Invoice</span>
                        </button>
                    </div>
                </div>

                <div class="aza-pos-pay-bottom">
                    <div style="display: flex; align-items: center; gap: 8px;">
                        <input type="number" step="0.01" id="st_amount_received" class="form-control" placeholder="Amount tendered" style="height: 40px; font-weight: 700; font-size: 16px; text-align: right;">
                        <button type="button" id="st_exact_tender_btn" class="aza-pos-cta-secondary" style="height: 40px; white-space: nowrap;">Exact</button>
                    </div>

                    <div class="aza-pos-numpad" id="st_pay_numpad">
                        <button type="button" class="aza-pos-key" data-pk="1">1</button>
                        <button type="button" class="aza-pos-key" data-pk="2">2</button>
                        <button type="button" class="aza-pos-key" data-pk="3">3</button>
                        <button type="button" class="aza-pos-key is-tender" data-tadd="small1">+10</button>

                        <button type="button" class="aza-pos-key" data-pk="4">4</button>
                        <button type="button" class="aza-pos-key" data-pk="5">5</button>
                        <button type="button" class="aza-pos-key" data-pk="6">6</button>
                        <button type="button" class="aza-pos-key is-tender" data-tadd="small2">+20</button>

                        <button type="button" class="aza-pos-key" data-pk="7">7</button>
                        <button type="button" class="aza-pos-key" data-pk="8">8</button>
                        <button type="button" class="aza-pos-key" data-pk="9">9</button>
                        <button type="button" class="aza-pos-key is-tender" data-tadd="small3">+50</button>

                        <button type="button" class="aza-pos-key is-sign" data-paction="clear">C</button>
                        <button type="button" class="aza-pos-key" data-pk="0">0</button>
                        <button type="button" class="aza-pos-key is-dot" data-pk=".">.</button>
                        <button type="button" class="aza-pos-key is-back" data-paction="back" aria-label="Backspace">
                            <?= AzaIcons::ui('backspace', 18) ?>
                        </button>
                    </div>

                    <div class="aza-pos-pay-actions">
                        <button type="button" class="aza-pos-back-btn" id="st_pay_back_btn">
                            <?= AzaIcons::ui('chevron-left', 16) ?>
                            <span>Back</span>
                        </button>
                        <button type="button" class="aza-pos-pay-cta" id="st_validate_pay_btn">
                            <span>Validate</span>
                        </button>
                    </div>
                </div>
            </div>

            <div class="aza-pos-pay-right">
                <div class="text-muted small" id="st_pay_hero_caption" style="text-transform: uppercase; letter-spacing: 0.06em; margin-bottom: 6px; font-weight: 600;">Remaining Due</div>
                <div class="aza-pos-due-hero" id="st_pay_hero_total">0.00</div>

                <!-- Interactive Split Payment Lines -->
                <div class="aza-pos-payment-lines" id="st_payment_lines_list"></div>

                <div class="aza-pos-pay-summary-box">
                    <div class="aza-pos-pay-line">
                        <span>Order Total</span>
                        <strong id="st_pay_order_total_label">0.00</strong>
                    </div>
                    <div class="aza-pos-pay-line">
                        <span>Tendered Total</span>
                        <strong id="st_pay_tendered_label">0.00</strong>
                    </div>
                    <div class="aza-pos-pay-line is-remaining" id="st_pay_remaining_row" style="display: none;">
                        <span>Remaining</span>
                        <strong id="st_remaining">0.00</strong>
                    </div>
                    <div class="aza-pos-pay-line is-change" id="st_pay_change_row">
                        <span>Change</span>
                        <strong id="st_change">0.00</strong>
                    </div>
                </div>
            </div>
        </div>

        <!-- 3. TWO-COLUMN ODOO RECEIPT & LIVE THERMAL PREVIEW -->
        <div class="aza-pos-receipt-view" id="st_receipt_view">
            <div class="aza-pos-receipt-layout">
                <div class="aza-pos-receipt-card">
                    <div class="aza-pos-receipt-badge" id="st_rcpt_badge">
                        <?= AzaIcons::ui('check', 26) ?>
                    </div>
                    <h2 id="st_rcpt_title" style="margin: 0 0 6px; font-size: 21px; font-weight: 700; color: var(--aza-ink);">Payment Successful</h2>
                    <p id="st_rcpt_sub" class="text-muted small" style="margin-bottom: 18px;"></p>

                    <div class="aza-pos-pay-summary-box" style="margin: 0 auto 20px; text-align: left;" id="st_receipt_body"></div>

                    <div style="display: flex; flex-wrap: wrap; gap: 8px; justify-content: center;">
                        <a id="st_receipt_print_link" href="#" target="_blank" class="aza-pos-cta-secondary">
                            <?= AzaIcons::ui('printer', 15) ?>
                            <span>Print Receipt</span>
                        </a>
                        <a id="st_receipt_invoice_link" href="#" target="_blank" class="aza-pos-cta-secondary" style="display: none;">
                            <?= AzaIcons::ui('file-text', 15) ?>
                            <span>Open Invoice</span>
                        </a>
                        <button type="button" id="st_new_sale_btn" class="aza-pos-cta-primary">
                            <?= AzaIcons::ui('plus', 15) ?>
                            <span>New Order</span>
                        </button>
                    </div>
                </div>

                <!-- Live Thermal Receipt Paper Preview -->
                <div class="aza-pos-thermal-receipt" id="st_thermal_preview"></div>
            </div>
        </div>

        <!-- 4. ORDERS & HELD TICKETS SCREEN -->
        <div class="aza-pos-orders-view" id="st_orders_view">
            <div class="aza-pos-orders-card" style="margin-bottom: 16px;">
                <div style="padding: 12px 16px; border-bottom: 1px solid var(--aza-border); display: flex; justify-content: space-between; align-items: center; gap: 10px;">
                    <strong style="font-size: 14px;">Held Orders (<span id="st_held_count">0</span>)</strong>
                    <span class="small text-muted">Tap Resume to continue in Register</span>
                </div>
                <div id="st_held_list" style="padding: 12px 16px;"></div>
            </div>

            <div class="aza-pos-orders-card">
                <div style="padding: 12px 16px; border-bottom: 1px solid var(--aza-border); display: flex; justify-content: space-between; align-items: center; gap: 10px; flex-wrap: wrap;">
                    <strong style="font-size: 14px;">Recent Orders</strong>
                    <?php if ($can_refund): ?>
                        <form id="st_refund_lookup" class="form-inline">
                            <label for="st_refund_receipt" class="sr-only">Original receipt number</label>
                            <input id="st_refund_receipt" type="text" class="form-control input-sm" placeholder="Scan or enter receipt" required>
                            <button type="submit" class="btn btn-default btn-sm">Find receipt</button>
                        </form>
                    <?php endif; ?>
                    <a href="<?= site_url('sales/manage') ?>" class="small" style="color: var(--aza-accent); font-weight: 600;">Full Sales History &rarr;</a>
                </div>
                <div class="table-responsive">
                    <table class="table table-hover" style="margin-bottom: 0; font-size: 13px;">
                        <thead>
                            <tr>
                                <th>Order</th>
                                <th>Date &amp; Time</th>
                                <th>Customer</th>
                                <th>Payment</th>
                                <th class="text-right">Total</th>
                                <th class="text-right">Action</th>
                            </tr>
                        </thead>
                        <tbody id="st_recent_orders_body"></tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <!-- Sticky Bottom 50/50 Phone Action Bar (<768px Catalog Screen) -->
    <div class="aza-pos-mobile-footer" id="st_mobile_bar">
        <button type="button" class="aza-pos-mobile-pay-btn" id="st_mobile_pay_btn" disabled>
            <strong style="font-size: 14px;">Pay</strong>
            <span id="st_mobile_total" style="font-size: 12px; opacity: 0.92;">0.00</span>
        </button>
        <button type="button" class="aza-pos-mobile-cart-btn" id="st_mobile_view_btn">
            <strong style="font-size: 14px;">Cart</strong>
            <span style="font-size: 12px; color: var(--aza-ink-muted);"><span id="st_mobile_bar_count">0</span> items</span>
        </button>
    </div>
</div>

<!-- Customer Selection + Quick Add Modal -->
<div class="modal fade" id="st_customer_modal" tabindex="-1" role="dialog">
    <div class="modal-dialog modal-sm" role="document" style="width: 440px; max-width: 94vw;">
        <div class="modal-content">
            <div class="modal-header" style="display: flex; align-items: center; justify-content: space-between;">
                <h4 class="modal-title" style="font-weight: 700;">Select Customer</h4>
                <div style="display: flex; align-items: center; gap: 8px;">
                    <button type="button" id="st_toggle_new_cust_btn" class="btn btn-default btn-xs">+ New Customer</button>
                    <button type="button" class="close" data-dismiss="modal" style="margin-top: 0;"><span>&times;</span></button>
                </div>
            </div>
            <div class="modal-body">
                <div id="st_quick_cust_box" style="display: none; background: var(--aza-canvas); border: 1px solid var(--aza-border); border-radius: 6px; padding: 12px; margin-bottom: 12px;">
                    <div class="form-group" style="margin-bottom: 8px;">
                        <input type="text" id="st_new_cust_name" class="form-control input-sm" placeholder="Customer full name *">
                    </div>
                    <div class="row" style="margin-bottom: 8px;">
                        <div class="col-xs-6">
                            <input type="text" id="st_new_cust_phone" class="form-control input-sm" placeholder="Phone number">
                        </div>
                        <div class="col-xs-6">
                            <input type="email" id="st_new_cust_email" class="form-control input-sm" placeholder="Email">
                        </div>
                    </div>
                    <div style="display: flex; justify-content: flex-end; gap: 6px;">
                        <button type="button" id="st_new_cust_cancel" class="btn btn-default btn-xs">Cancel</button>
                        <button type="button" id="st_new_cust_save" class="aza-pos-cta-primary" style="height: 28px; padding: 0 12px; font-size: 12px;">Create &amp; Select</button>
                    </div>
                </div>
                <input type="text" id="st_customer_search" class="form-control" placeholder="Search name, phone, or email..." autocomplete="off">
                <div class="aza-pos-customer-list" id="st_customer_list"></div>
            </div>
        </div>
    </div>
</div>

<!-- Order Note Modal -->
<div class="modal fade" id="st_note_modal" tabindex="-1" role="dialog">
    <div class="modal-dialog modal-sm" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <button type="button" class="close" data-dismiss="modal"><span>&times;</span></button>
                <h4 class="modal-title" style="font-weight: 700;">Order Note</h4>
            </div>
            <div class="modal-body">
                <textarea id="st_note_input" class="form-control" rows="3" maxlength="500" placeholder="Add receipt note or delivery instruction..."></textarea>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-default btn-sm" data-dismiss="modal">Cancel</button>
                <button type="button" id="st_note_save_btn" class="aza-pos-cta-primary" style="height: 32px; padding: 0 14px;">Save Note</button>
            </div>
        </div>
    </div>
</div>

<!-- Cash In / Out Drawer Modal -->
<div class="modal fade" id="st_cash_modal" tabindex="-1" role="dialog">
    <div class="modal-dialog modal-sm" role="document" style="width: 400px; max-width: 94vw;">
        <div class="modal-content">
            <div class="modal-header">
                <button type="button" class="close" data-dismiss="modal"><span>&times;</span></button>
                <h4 class="modal-title" style="font-weight: 700;">Cash In / Out</h4>
            </div>
            <div class="modal-body">
                <?php if ($has_open_shift) : ?>
                    <div class="aza-pos-pay-summary-box" style="margin: 0 0 12px;">
                        <div class="aza-pos-pay-line"><span>Opening Cash</span><strong><?= esc(number_format($active_shift_opening, $decimals)) ?> <?= esc($currency_symbol) ?></strong></div>
                        <div class="aza-pos-pay-line"><span>Expected Cash</span><strong id="st_cash_expected_val"><?= esc(number_format($active_shift_expected, $decimals)) ?> <?= esc($currency_symbol) ?></strong></div>
                    </div>
                    <div class="aza-pos-pay-toggles" style="margin-bottom: 10px;">
                        <button type="button" class="aza-pos-toggle-pill is-active" data-cash-dir="in">Cash In</button>
                        <button type="button" class="aza-pos-toggle-pill" data-cash-dir="out">Cash Out</button>
                    </div>
                    <div class="form-group">
                        <label class="small text-muted">Amount</label>
                        <input type="number" step="0.01" min="0.01" id="st_cash_amt" class="form-control" placeholder="0.00">
                    </div>
                    <div class="form-group" style="margin-bottom: 0;">
                        <label class="small text-muted">Reason</label>
                        <input type="text" id="st_cash_reason" class="form-control" maxlength="255" placeholder="e.g. Change float or petty expense">
                    </div>
                <?php else : ?>
                    <p class="text-muted">No active register shift open for this store. Open a shift first to record cash movements.</p>
                    <a href="<?= site_url('register_shifts') ?>" class="aza-pos-cta-primary" style="width: 100%;">Open Shift</a>
                <?php endif; ?>
            </div>
            <?php if ($has_open_shift) : ?>
                <div class="modal-footer">
                    <a href="<?= site_url('register_shifts') ?>" class="btn btn-default btn-sm pull-left">Shift History &amp; Close</a>
                    <button type="button" id="st_cash_submit_btn" class="aza-pos-cta-primary" style="height: 32px; padding: 0 14px;">Record</button>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- Order Actions & Held Orders Modal -->
<div class="modal fade" id="st_held_modal" tabindex="-1" role="dialog">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <button type="button" class="close" data-dismiss="modal"><span>&times;</span></button>
                <h4 class="modal-title" style="font-weight: 700;">Order Actions &amp; Held Orders</h4>
            </div>
            <div class="modal-body">
                <div style="display: flex; gap: 8px; margin-bottom: 14px; flex-wrap: wrap; align-items: center;">
                    <button type="button" id="st_modal_hold_btn" class="aza-pos-cta-secondary">Hold Order</button>
                    <div style="display: inline-flex; align-items: center; gap: 4px;">
                        <input type="number" min="0" max="100" step="1" id="st_global_disc_input" class="form-control input-sm" style="width: 80px;" placeholder="Disc %"<?= $can_change_price ? '' : ' disabled' ?>>
                        <button type="button" id="st_global_disc_btn" class="aza-pos-cta-secondary" style="height: 30px; padding: 0 10px; font-size: 12px;"<?= $can_change_price ? '' : ' disabled' ?>>Apply % to All</button>
                    </div>
                    <button type="button" id="st_clear_btn" class="btn btn-danger btn-sm">Clear Order</button>
                </div>
                <div id="st_selected_item_box" style="display: none; background: var(--aza-canvas); border: 1px solid var(--aza-border); border-radius: 6px; padding: 10px 12px; margin-bottom: 14px; font-size: 12.5px;"></div>
                <div id="st_modal_held_list"></div>
            </div>
        </div>
    </div>
</div>

<!-- Camera Barcode Scanner Modal -->
<div class="modal fade" id="st_camera_modal" tabindex="-1" role="dialog">
    <div class="modal-dialog modal-sm" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <button type="button" class="close" data-dismiss="modal"><span>&times;</span></button>
                <h4 class="modal-title" style="font-weight: 700;">Camera Barcode Scanner</h4>
            </div>
            <div class="modal-body">
                <div id="st_camera_reader" style="width: 100%; min-height: 220px; background: #111827; border-radius: 6px; overflow: hidden;"></div>
                <p id="st_camera_status" class="small text-muted text-center" style="margin: 8px 0 0;">Point camera at barcode or QR code.</p>
            </div>
        </div>
    </div>
</div>

<?php if ($can_refund): ?>
    <div class="modal fade" id="st_refund_modal" tabindex="-1" role="dialog" aria-labelledby="st_refund_title">
        <div class="modal-dialog" role="document">
            <div class="modal-content">
                <div class="modal-header">
                    <button type="button" class="close" data-dismiss="modal" aria-label="Close">&times;</button>
                    <h4 class="modal-title" id="st_refund_title">Cash refund</h4>
                </div>
                <form id="st_refund_form">
                    <div class="modal-body">
                        <div id="st_refund_status" role="status" aria-live="polite"></div>
                        <div id="st_refund_lines"></div>
                        <div id="st_refund_reason_group" class="form-group">
                            <label for="st_refund_reason">Reason for refund</label>
                            <input id="st_refund_reason" type="text" class="form-control" maxlength="200" required>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-default" data-dismiss="modal">Close</button>
                        <button id="st_refund_submit" type="submit" class="btn btn-primary">Review refund</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
<?php endif; ?>

<script>
(function() {
    document.body.classList.add('aza-pos-mode');

    const urls = {
        products:      <?= json_encode(site_url('sales_terminal/quickItems')) ?>,
        checkout:      <?= json_encode(site_url('sales_terminal/checkout')) ?>,
        quickCustomer: <?= json_encode(site_url('sales_terminal/quickCustomer')) ?>,
        cashMovement:  <?= json_encode(site_url('sales_terminal/cashMovement')) ?>,
        orderItems:    <?= json_encode(site_url('sales_terminal/orderItems')) ?>,
        refund:        <?= json_encode(site_url('sales_terminal/refund')) ?>,
        csrf:          <?= json_encode(site_url('sales_terminal/csrf')) ?>,
        qrLib:         <?= json_encode(base_url('js/html5-qrcode.min.js')) ?>
    };

    const csrfName        = <?= json_encode(csrf_token()) ?>;
    let csrfHash          = <?= json_encode(csrf_hash()) ?>;
    const canChangePrice  = <?= json_encode($can_change_price) ?>;
    const canRefund       = <?= json_encode($can_refund) ?>;
    const requestedRefundReceipt = <?= (int) $refund_receipt ?>;
    const openOrders = <?= json_encode($open_orders) ?>;
    const referencePaymentTypes = <?= json_encode($reference_payment_types) ?>;
    const currencySym     = <?= json_encode($currency_symbol) ?>;
    const currencySide    = <?= json_encode($currency_side) ?>;
    const decimals        = <?= (int) $decimals ?>;
    const stockLocationId = <?= (int) $stock_location ?>;
    const activeShiftId   = <?= (int) ($active_shift_id ?? 0) ?>;
    const taxIncluded     = <?= json_encode((bool) ($tax_included ?? false)) ?>;
    const taxDecimals     = <?= (int) ($tax_decimals ?? 2) ?>;
    const defaultTaxRate  = <?= json_encode((float) ($default_tax_rate ?? 18.0)) ?>;
    const cashPaymentLabel = <?= json_encode(lang('Sales.cash')) ?>;
    const defaultPayment  = <?= json_encode($default_payment) ?>;
    const employeeId      = <?= (int) ($employee_id ?? 0) ?>;
    const employeeName    = <?= json_encode($employee_name ?? 'Cashier') ?>;
    const locationName    = <?= json_encode($location_name ?? 'Main Store') ?>;
    const companyInfo     = {
        name:    <?= json_encode($company_name ?? 'Aza Store') ?>,
        address: <?= json_encode($company_address ?? '') ?>,
        phone:   <?= json_encode($company_phone ?? '') ?>,
        taxId:   <?= json_encode($tax_id ?? '') ?>
    };
    const catColors       = <?= json_encode($catColorMap) ?>;
    let customersList     = <?= json_encode($customers ?? []) ?>;
    let recentOrders      = <?= json_encode($recent_orders ?? []) ?>;

    const LS_TABS_KEY     = 'azakaunting_st_tabs_v3_' + employeeId;
    const LS_BASKET_KEY   = 'azakaunting_st_basket_v2_' + employeeId;
    const LS_HELD_KEY     = 'azakaunting_st_held_v2_' + employeeId;
    const LS_CATALOG_KEY  = 'azakaunting_st_catalog_v2_' + employeeId + '_' + stockLocationId;
    const QUEUE_DB_NAME   = 'azakaunting_pos';
    const QUEUE_STORE     = 'pending_sales';

    let catalogProducts     = <?= json_encode($initial_products ?? []) ?>;
    let syncing             = false;
    let pendingForMe        = 0;
    let selectedCategory    = 'all';
    let isPaying            = false;
    let cameraScanner       = null;
    let cameraLocked        = false;
    let toastTimer          = null;

    let keypadMode          = 'qty';
    let keypadBuffer        = '';
    let selectedItemId      = null;
    let payBuffer           = '';
    let cashDirection       = 'in';

    let state = {
        tabs: [],
        activeTabId: '',
        held_sales: [],
        subtotal: 0,
        tax_total: 0,
        tax_groups: [],
        total: 0,
        item_count: 0
    };

    function createBlankTab(num) {
        return {
            id: 'ord_' + Date.now() + '_' + Math.random().toString(36).slice(2, 6),
            number: String(num),
            basket: [],
            customer_id: 0,
            customer_name: '',
            comment: '',
            generate_invoice: false,
            payments: [],
            activePaymentId: ''
        };
    }

    function nextTabNumber() {
        let maxNum = 1000;
        state.tabs.forEach(t => {
            const n = parseInt(t.number, 10);
            if (!Number.isNaN(n) && n > maxNum) maxNum = n;
        });
        return String(maxNum + 1);
    }

    function activeTab() {
        let tab = state.tabs.find(t => t.id === state.activeTabId);
        if (!tab) {
            tab = state.tabs[0] || createBlankTab(1001);
            if (state.tabs.length === 0) state.tabs.push(tab);
            state.activeTabId = tab.id;
        }
        if (!Array.isArray(tab.payments)) tab.payments = [];
        return tab;
    }

    try {
        const savedTabs = JSON.parse(localStorage.getItem(LS_TABS_KEY) || 'null');
        const legacyBasket = JSON.parse(localStorage.getItem(LS_BASKET_KEY) || '[]');
        const savedHeld = JSON.parse(localStorage.getItem(LS_HELD_KEY) || '[]');
        const savedCatalog = JSON.parse(localStorage.getItem(LS_CATALOG_KEY) || '[]');

        if (savedTabs && Array.isArray(savedTabs.tabs) && savedTabs.tabs.length > 0) {
            state.tabs = savedTabs.tabs;
            state.activeTabId = savedTabs.activeTabId || savedTabs.tabs[0].id;
        } else {
            const firstTab = createBlankTab(1001);
            if (Array.isArray(legacyBasket) && legacyBasket.length > 0) {
                firstTab.basket = legacyBasket;
            }
            state.tabs = [firstTab];
            state.activeTabId = firstTab.id;
        }
        if (Array.isArray(savedHeld)) state.held_sales = savedHeld;
        if ((!Array.isArray(catalogProducts) || catalogProducts.length === 0) && Array.isArray(savedCatalog)) {
            catalogProducts = savedCatalog;
        }
    } catch (e) {
        const fallbackTab = createBlankTab(1001);
        state.tabs = [fallbackTab];
        state.activeTabId = fallbackTab.id;
    }

    const shell            = document.getElementById('st_workspace');
    const scanInput        = document.getElementById('st_scan_input');
    const searchClearBtn   = document.getElementById('st_search_clear');
    const productGrid      = document.getElementById('st_product_grid');
    const basketBody       = document.getElementById('st_basket_body');
    const orderTabsEl      = document.getElementById('st_order_tabs');
    const subtotalEl       = document.getElementById('st_subtotal');
    const taxLabelEl       = document.getElementById('st_tax_label');
    const taxTotalEl       = document.getElementById('st_tax_total');
    const grandLabelEl     = document.getElementById('st_grand_label');
    const amountDueEl      = document.getElementById('st_amount_due');
    const mobileTotalEl    = document.getElementById('st_mobile_total');
    const mobileBarCountEl = document.getElementById('st_mobile_bar_count');
    const gotoPayBtn       = document.getElementById('st_goto_pay_btn');
    const mobilePayBtn     = document.getElementById('st_mobile_pay_btn');
    const holdBtn          = document.getElementById('st_hold_btn');
    const clearBtn         = document.getElementById('st_clear_btn');
    const feedbackEl       = document.getElementById('st_feedback');
    const feedbackTextEl   = document.getElementById('st_feedback_text');
    const heldCountEl      = document.getElementById('st_held_count');
    const menuHeldCntEl    = document.getElementById('st_menu_held_cnt');
    const heldListEl       = document.getElementById('st_held_list');
    const modalHeldListEl  = document.getElementById('st_modal_held_list');
    const recentOrdersBody = document.getElementById('st_recent_orders_body');
    const receivedInput    = document.getElementById('st_amount_received');
    const payHeroCaptionEl = document.getElementById('st_pay_hero_caption');
    const payHeroEl        = document.getElementById('st_pay_hero_total');
    const payLinesListEl   = document.getElementById('st_payment_lines_list');
    const payOrderTotalEl  = document.getElementById('st_pay_order_total_label');
    const payTenderedEl    = document.getElementById('st_pay_tendered_label');
    const remainingRowEl   = document.getElementById('st_pay_remaining_row');
    const remainingEl      = document.getElementById('st_remaining');
    const changeRowEl      = document.getElementById('st_pay_change_row');
    const changeEl         = document.getElementById('st_change');
    const validatePayBtn   = document.getElementById('st_validate_pay_btn');
    const customerBtn      = document.getElementById('st_customer_btn');
    const customerBtnLabel = document.getElementById('st_customer_btn_label');
    const payCustomerBtn   = document.getElementById('st_pay_customer_btn');
    const payCustomerLabel = document.getElementById('st_pay_customer_label');
    const payInvoiceBtn    = document.getElementById('st_pay_invoice_btn');
    const noteBtn          = document.getElementById('st_note_btn');
    const noteBannerEl     = document.getElementById('st_note_banner');
    const noteBannerTextEl = document.getElementById('st_note_banner_text');

    function formatMoney(v) {
        const num = Number(v || 0);
        const sign = num < 0 ? '-' : '';
        const n = Math.abs(num).toFixed(decimals);
        const sym = String(currencySym || 'TZS').trim();
        if (currencySide) return sign + n + ' ' + sym;
        return sign + (/[A-Za-z]$/.test(sym) ? sym + ' ' + n : sym + n);
    }

    function esc(s) {
        const d = document.createElement('div');
        d.textContent = s == null ? '' : String(s);
        return d.innerHTML;
    }

    function showFeedback(type, msg, autoHideMs) {
        clearTimeout(toastTimer);
        const clsMap = { success: 'is-success', info: 'is-info', warning: 'is-warn', danger: 'is-danger' };
        feedbackEl.className = 'aza-pos-status-strip ' + (clsMap[type] || 'is-info');
        feedbackEl.style.display = 'flex';
        feedbackTextEl.textContent = msg;
        if (autoHideMs) {
            toastTimer = setTimeout(() => { feedbackEl.style.display = 'none'; }, autoHideMs);
        }
    }

    function clearFeedback() {
        feedbackEl.style.display = 'none';
    }

    function setScreen(screen) {
        shell.setAttribute('data-screen', screen);
        document.querySelectorAll('.aza-pos-mode-tab').forEach(btn => {
            btn.classList.toggle('is-active', btn.getAttribute('data-nav') === screen || (screen === 'payment' && btn.getAttribute('data-nav') === 'register'));
        });
        if (screen === 'payment') {
            const tab = activeTab();
            if (tab.payments.length === 0 && tab.basket.length > 0) {
                const pid = 'pm_' + Date.now();
                tab.payments.push({ id: pid, payment_type: defaultPayment, payment_amount: Number(state.total || 0), auto: true });
                tab.activePaymentId = pid;
            }
            payBuffer = '';
            updatePaymentScreenUI();
        } else if (screen === 'orders') {
            renderOrdersScreen();
        }
    }

    function setMobilePane(pane) {
        shell.setAttribute('data-mobile-pane', pane);
        if (pane === 'cart' && selectedItemId !== null) {
            shell.setAttribute('data-mobile-numpad', 'open');
        }
    }

    function persistLocal() {
        const tab = activeTab();
        try {
            localStorage.setItem(LS_TABS_KEY, JSON.stringify({ tabs: state.tabs, activeTabId: state.activeTabId }));
            localStorage.setItem(LS_BASKET_KEY, JSON.stringify(tab.basket));
            localStorage.setItem(LS_HELD_KEY, JSON.stringify(state.held_sales));
        } catch (e) {}
    }

    function persistCatalog() {
        try { localStorage.setItem(LS_CATALOG_KEY, JSON.stringify(catalogProducts)); } catch (e) {}
    }

    function roundHalfUp(value, prec) {
        const p = Math.max(0, Number(prec || 0));
        const factor = Math.pow(10, p);
        const v = Number(value || 0);
        return v >= 0
            ? Math.round((v + Number.EPSILON) * factor) / factor
            : -Math.round((Math.abs(v) + Number.EPSILON) * factor) / factor;
    }

    function getDefaultTaxes() {
        return defaultTaxRate > 0
            ? [{ name: 'VAT', percent: defaultTaxRate, tax_type: taxIncluded ? '0' : '1', cascade_sequence: 0 }]
            : [];
    }

    function hydrateBasketTaxes() {
        const tab = activeTab();
        tab.basket.forEach(line => {
            const catalogItem = catalogProducts.find(p => Number(p.item_id) === Number(line.item_id));
            if (catalogItem && Array.isArray(catalogItem.taxes)) {
                line.taxes = catalogItem.taxes;
            } else if (!Array.isArray(line.taxes)) {
                line.taxes = getDefaultTaxes();
            }
        });
    }

    function computeBasketSummary(basket) {
        let count = 0;
        let grossTotal = 0;
        const taxGroupMap = new Map();

        basket.forEach(line => {
            const qty = Number(line.quantity || 0);
            const unitPrice = Number(line.unit_price || 0);
            const disc = Math.max(0, Math.min(100, Number(line.discount || 0)));
            const lineRaw = roundHalfUp(qty * unitPrice, decimals);
            const lineTotal = disc > 0 ? roundHalfUp(lineRaw * (1 - disc / 100), decimals) : lineRaw;
            count += qty;
            grossTotal += lineTotal;

            const lineTaxes = Array.isArray(line.taxes) ? line.taxes : getDefaultTaxes();
            let lastCascade = 0;
            let cascadeTax = 0;
            let taxBasis = lineTotal;

            lineTaxes.forEach(t => {
                const cascadeSeq = Number(t.cascade_sequence || 0);
                if (cascadeSeq !== lastCascade) {
                    lastCascade = cascadeSeq;
                    taxBasis += cascadeTax;
                }
                const percent = Number(t.percent || 0);
                const taxType = String(t.tax_type ?? (taxIncluded ? '0' : '1'));
                const name = String(t.name || 'Tax');
                let taxAmt = 0;
                if (taxType === '0') {
                    taxAmt = lineTotal - (lineTotal / ((100 + percent) / 100));
                } else {
                    taxAmt = roundHalfUp(taxBasis * (percent / 100), taxDecimals);
                    cascadeTax += taxAmt;
                }
                const key = taxType + '|' + percent + '|' + name;
                const ex = taxGroupMap.get(key) || { name, percent, tax_type: taxType, amount: 0 };
                ex.amount += taxAmt;
                taxGroupMap.set(key, ex);
            });
        });

        const groupPrecision = taxIncluded ? taxDecimals : decimals;
        const groups = [];
        let excludedTax = 0;
        let includedTax = 0;

        taxGroupMap.forEach(group => {
            const rounded = roundHalfUp(group.amount, groupPrecision);
            if (group.tax_type === '0') includedTax += rounded;
            else excludedTax += rounded;
            if (rounded !== 0 || group.percent > 0) {
                groups.push({ name: group.name, percent: group.percent, tax_type: group.tax_type, amount: rounded });
            }
        });

        return {
            item_count: Math.round(count * 1000) / 1000,
            subtotal: roundHalfUp(grossTotal - includedTax, decimals),
            tax_total: roundHalfUp(excludedTax + includedTax, decimals),
            tax_groups: groups,
            total: roundHalfUp(grossTotal + excludedTax, decimals)
        };
    }

    function syncAutoPaymentAmount() {
        const tab = activeTab();
        if (tab.payments.length === 1 && tab.payments[0].auto) {
            tab.payments[0].payment_amount = Number(state.total || 0);
        }
    }

    function recomputeAndRender() {
        const tab = activeTab();
        const summary = computeBasketSummary(tab.basket);
        state.item_count = summary.item_count;
        state.subtotal = summary.subtotal;
        state.tax_total = summary.tax_total;
        state.tax_groups = summary.tax_groups;
        state.total = summary.total;

        if (selectedItemId !== null && !tab.basket.some(l => Number(l.item_id) === Number(selectedItemId))) {
            selectedItemId = tab.basket.length > 0 ? Number(tab.basket[tab.basket.length - 1].item_id) : null;
        }
        if (selectedItemId === null && tab.basket.length > 0) {
            selectedItemId = Number(tab.basket[tab.basket.length - 1].item_id);
        }

        syncAutoPaymentAmount();
        persistLocal();
        renderOrderTabs();
        renderTicket();
        filterProductsLocal();
        updateTotalsUI();
        renderOrdersScreen();
    }

    function renderOrderTabs() {
        orderTabsEl.innerHTML = state.tabs.map(t => {
            const cnt = t.basket.reduce((acc, l) => acc + Math.abs(Number(l.quantity || 0)), 0);
            const active = t.id === state.activeTabId;
            return '<button type="button" class="aza-pos-order-tab' + (active ? ' is-active' : '') + '" data-order-tab="' + esc(t.id) + '">' +
                '<span>' + esc(t.number) + '</span>' +
                (cnt > 0 ? '<span class="aza-tab-dot">' + Math.round(cnt * 100) / 100 + '</span>' : '') +
            '</button>';
        }).join('');
    }

    function renderTicket() {
        const tab = activeTab();
        holdBtn.disabled = tab.basket.length === 0;
        if (clearBtn) clearBtn.disabled = tab.basket.length === 0;

        const custLabel = tab.customer_name ? tab.customer_name : 'Customer';
        customerBtnLabel.textContent = custLabel;
        customerBtn.classList.toggle('is-active', Boolean(tab.customer_id));
        payCustomerLabel.textContent = custLabel;
        payCustomerBtn.classList.toggle('is-active', Boolean(tab.customer_id));
        payInvoiceBtn.classList.toggle('is-active', Boolean(tab.generate_invoice));
        payInvoiceBtn.setAttribute('aria-pressed', tab.generate_invoice ? 'true' : 'false');

        if (tab.comment) {
            noteBannerEl.classList.add('is-visible');
            noteBannerTextEl.textContent = 'Note: ' + tab.comment;
            noteBtn.classList.add('is-active');
        } else {
            noteBannerEl.classList.remove('is-visible');
            noteBtn.classList.remove('is-active');
        }

        const itemInfoBox = document.getElementById('st_selected_item_box');
        if (itemInfoBox) {
            const selLine = tab.basket.find(l => Number(l.item_id) === Number(selectedItemId));
            const catMatch = selLine ? catalogProducts.find(p => Number(p.item_id) === Number(selLine.item_id)) : null;
            if (selLine) {
                itemInfoBox.style.display = 'block';
                itemInfoBox.innerHTML = '<strong>Selected: ' + esc(selLine.name) + '</strong>' +
                    '<div class="text-muted" style="margin-top: 2px;">SKU: ' + esc(selLine.item_number || '-') +
                    ' &middot; Price: ' + esc(formatMoney(selLine.unit_price)) +
                    (catMatch ? ' &middot; Stock: ' + esc(catMatch.stock_quantity) : '') + '</div>';
            } else {
                itemInfoBox.style.display = 'none';
            }
        }

        if (tab.basket.length === 0) {
            basketBody.innerHTML =
                '<div class="aza-pos-empty-ticket">' +
                    '<div class="aza-pos-empty-ticket-icon"><?= AzaIcons::ui('barcode', 18) ?></div>' +
                    '<div style="font-weight: 600; color: var(--aza-ink-secondary);">Start adding products</div>' +
                    '<div style="font-size: 12px;">Tap any item card or scan a barcode</div>' +
                '</div>';
            return;
        }

        basketBody.innerHTML = tab.basket.map(line => {
            const qty = Number(line.quantity || 0);
            const price = Number(line.unit_price || 0);
            const disc = Number(line.discount || 0);
            const rawLine = qty * price;
            const lineTotal = disc > 0 ? rawLine * (1 - disc / 100) : rawLine;
            const selected = Number(line.item_id) === Number(selectedItemId);
            const isRefund = qty < 0;

            return '<div class="aza-pos-line' + (selected ? ' is-selected' : '') + (isRefund ? ' is-refund' : '') + '" data-line-id="' + line.item_id + '">' +
                '<div class="aza-pos-line-top">' +
                    '<div class="aza-pos-line-left">' +
                        '<span class="aza-pos-line-qty">' + esc(qty) + '</span>' +
                        '<span class="aza-pos-line-name" title="' + esc(line.name) + '">' + esc(line.name) + (isRefund ? ' (Return)' : '') + '</span>' +
                    '</div>' +
                    '<span class="aza-pos-line-total">' + esc(formatMoney(lineTotal)) + '</span>' +
                '</div>' +
                '<div class="aza-pos-line-meta">' +
                    '<span>' + esc(formatMoney(price)) + ' / unit' +
                        (disc > 0 ? ' &middot; <span class="aza-pos-line-disc">-' + esc(disc) + '%</span>' : '') +
                    '</span>' +
                    '<button type="button" class="btn btn-link btn-xs" data-rem="' + line.item_id + '" title="Remove item" style="padding: 0; color: var(--aza-ink-muted);">' +
                        '<?= AzaIcons::ui('x', 13) ?>' +
                    '</button>' +
                '</div>' +
            '</div>';
        }).join('');
    }

    function renderProductList(items) {
        const tab = activeTab();
        const qtyMap = new Map();
        tab.basket.forEach(l => qtyMap.set(Number(l.item_id), Number(l.quantity || 0)));

        if (!Array.isArray(items) || items.length === 0) {
            productGrid.innerHTML = '<div class="text-muted text-center" style="grid-column: 1 / -1; padding: 36px;">No products match your search.</div>';
            return;
        }

        productGrid.innerHTML = items.map(p => {
            const isOut = String(p.stock_type ?? '0') === '0' && Number(p.stock_quantity) <= 0;
            const inCartQty = qtyMap.get(Number(p.item_id)) || 0;
            const catAccent = catColors[p.category || ''] || '#CBD5E1';
            const mediaHtml = p.image_url
                ? '<img src="' + esc(p.image_url) + '" alt="' + esc(p.name) + '" loading="lazy">'
                : '<div class="aza-pos-product-monogram">' + esc(p.name) + '</div>';

            return '<div class="aza-pos-product' + (isOut ? ' is-out' : '') + '" data-tile-id="' + p.item_id + '" style="--aza-card-accent: ' + esc(catAccent) + ';">' +
                (isOut ? '<span class="aza-pos-out-tag">Out</span>' : '') +
                '<div class="aza-pos-product-media">' + mediaHtml + '</div>' +
                '<div class="aza-pos-product-foot">' +
                    '<div class="aza-pos-product-info">' +
                        '<div class="aza-pos-product-title" title="' + esc(p.name) + '">' + esc(p.name) + '</div>' +
                        '<div class="aza-pos-product-price">' + esc(formatMoney(p.unit_price)) + '</div>' +
                    '</div>' +
                    (inCartQty !== 0 ? '<span class="aza-pos-product-qty-badge">' + esc(Math.round(inCartQty * 100) / 100) + '</span>' : '') +
                '</div>' +
            '</div>';
        }).join('');
    }

    function filterProductsLocal() {
        const q = scanInput.value.trim().toLowerCase();
        searchClearBtn.classList.toggle('is-visible', q.length > 0);
        const filtered = catalogProducts.filter(p => {
            if (selectedCategory !== 'all' && (p.category || '') !== selectedCategory) return false;
            if (q !== '') {
                return (p.name || '').toLowerCase().includes(q)
                    || (p.item_number || '').toLowerCase().includes(q)
                    || (p.category || '').toLowerCase().includes(q);
            }
            return true;
        });
        renderProductList(filtered);
    }

    function loadProducts() {
        return fetch(urls.products, { headers: { 'X-Requested-With': 'XMLHttpRequest' } })
            .then(r => r.json())
            .then(data => {
                if (Array.isArray(data.items) && data.items.length > 0) {
                    catalogProducts = data.items;
                    persistCatalog();
                    hydrateBasketTaxes();
                    recomputeAndRender();
                }
            })
            .catch(() => {});
    }

    function updateTotalsUI() {
        const tab = activeTab();
        const due = Number(state.total || 0);
        const subtotal = Number(state.subtotal || 0);
        const taxTotal = Number(state.tax_total || 0);
        const taxGroups = Array.isArray(state.tax_groups) ? state.tax_groups : [];

        let taxLabel = taxIncluded ? 'Taxes (incl.)' : 'Taxes';
        if (taxGroups.length === 1) {
            taxLabel = taxGroups[0].name + (taxGroups[0].tax_type === '0' ? ' (incl.)' : '');
        }

        subtotalEl.textContent = formatMoney(subtotal);
        taxLabelEl.textContent = taxLabel;
        taxTotalEl.textContent = formatMoney(taxTotal);
        grandLabelEl.textContent = due < 0 ? 'Refund Total' : 'Total';
        amountDueEl.textContent = formatMoney(due);
        mobileTotalEl.textContent = formatMoney(due);
        mobileBarCountEl.textContent = Math.abs(state.item_count);

        const hasItems = tab.basket.length > 0;
        gotoPayBtn.disabled = !hasItems || isPaying;
        mobilePayBtn.disabled = !hasItems || isPaying;

        updatePaymentScreenUI();
    }

    function getActivePaymentLine() {
        const tab = activeTab();
        if (!Array.isArray(tab.payments) || tab.payments.length === 0) return null;
        return tab.payments.find(p => p.id === tab.activePaymentId) || tab.payments[tab.payments.length - 1];
    }

    function updatePaymentScreenUI() {
        const tab = activeTab();
        const due = Number(state.total || 0);
        const totalTendered = tab.payments.reduce((acc, p) => acc + Number(p.payment_amount || 0), 0);
        const isRefund = due < 0;
        const remaining = isRefund ? Math.min(0, due - totalTendered) : Math.max(0, due - totalTendered);
        const change = isRefund ? 0 : Math.max(0, totalTendered - due);
        const activeLine = getActivePaymentLine();

        receivedInput.value = activeLine ? Number(activeLine.payment_amount || 0).toFixed(decimals) : '';
        payOrderTotalEl.textContent = formatMoney(due);
        payTenderedEl.textContent = formatMoney(totalTendered);

        if (isRefund) {
            payHeroCaptionEl.textContent = 'Refund Due';
            payHeroEl.textContent = formatMoney(Math.abs(due));
            payHeroEl.style.color = '#b91c1c';
        } else if (remaining > 0.001) {
            payHeroCaptionEl.textContent = 'Remaining Due';
            payHeroEl.textContent = formatMoney(remaining);
            payHeroEl.style.color = 'var(--aza-ink)';
        } else if (change > 0.001) {
            payHeroCaptionEl.textContent = 'Change Due';
            payHeroEl.textContent = formatMoney(change);
            payHeroEl.style.color = '#15803d';
        } else {
            payHeroCaptionEl.textContent = 'Total Paid';
            payHeroEl.textContent = formatMoney(due);
            payHeroEl.style.color = 'var(--aza-ink)';
        }

        if (!isRefund && remaining > 0.001) {
            remainingRowEl.style.display = 'flex';
            remainingEl.textContent = formatMoney(remaining);
            changeRowEl.style.display = 'none';
        } else {
            remainingRowEl.style.display = 'none';
            changeRowEl.style.display = 'flex';
            changeEl.textContent = formatMoney(change);
        }

        // Render interactive split payment lines list
        if (tab.payments.length === 0) {
            payLinesListEl.innerHTML = '<div class="text-muted small">Select a payment method on the left</div>';
        } else {
            payLinesListEl.innerHTML = tab.payments.map(p => {
                const isActive = activeLine && p.id === activeLine.id;
                return '<div class="aza-pos-payment-row' + (isActive ? ' is-active' : '') + '" data-pay-line-id="' + esc(p.id) + '">' +
                    '<strong>' + esc(p.payment_type) + '</strong>' +
                    (referencePaymentTypes.includes(p.payment_type)
                        ? '<input type="text" class="form-control input-sm" data-payment-reference="' + esc(p.id) + '" maxlength="40" aria-label="Pesapal confirmation code" placeholder="Pesapal confirmation code" value="' + esc(p.reference_code || '') + '">'
                        : '') +
                    '<div style="display: flex; align-items: center; gap: 10px;">' +
                        '<strong>' + esc(formatMoney(p.payment_amount)) + '</strong>' +
                        '<button type="button" class="aza-pos-payment-row-del" data-pay-line-del="' + esc(p.id) + '" aria-label="Remove payment">&times;</button>' +
                    '</div>' +
                '</div>';
            }).join('');
        }

        const methodSums = {};
        tab.payments.forEach(p => {
            methodSums[p.payment_type] = (methodSums[p.payment_type] || 0) + Number(p.payment_amount || 0);
        });

        document.querySelectorAll('[data-pay-method]').forEach(btn => {
            const key = btn.getAttribute('data-pay-method');
            const sum = methodSums[key] || 0;
            btn.classList.toggle('is-active', Boolean(activeLine && activeLine.payment_type === key));
            const amtSpan = btn.querySelector('.aza-pos-method-amt');
            if (amtSpan) amtSpan.textContent = Math.abs(sum) > 0.001 ? formatMoney(sum) : '';
        });

        const isCovered = isRefund
            ? (Math.abs(totalTendered) + 0.001 >= Math.abs(due) && totalTendered <= 0)
            : (totalTendered + 0.001 >= due);
        validatePayBtn.disabled = !(tab.basket.length > 0 && !isPaying && (tab.payments.length === 0 || isCovered));

        const highScale = Math.abs(due) >= 500 || currencySym.toUpperCase() === 'TZS' || currencySym.toUpperCase() === 'KES';
        const steps = highScale ? [10000, 20000, 50000] : [10, 20, 50];
        ['small1', 'small2', 'small3'].forEach((slot, idx) => {
            const btn = document.querySelector('[data-tadd="' + slot + '"]');
            if (btn) {
                btn.dataset.val = String(steps[idx]);
                btn.textContent = '+' + steps[idx].toLocaleString();
            }
        });
    }

    function addProductLocal(product, qtyToAdd) {
        const tab = activeTab();
        const isStocked = String(product.stock_type ?? '0') === '0';
        const available = Number(product.stock_quantity || 0);
        if (isStocked && available <= 0 && Number(qtyToAdd || 1) > 0) {
            showFeedback('danger', 'Out of stock: ' + product.name, 2500);
            return;
        }
        const existing = tab.basket.find(l => Number(l.item_id) === Number(product.item_id));
        const newQty = (existing ? Number(existing.quantity) : 0) + Number(qtyToAdd || 1);
        if (isStocked && newQty > available && newQty > 0) {
            showFeedback('danger', 'Only ' + available + ' in stock for ' + product.name, 2500);
            return;
        }
        if (existing) {
            existing.quantity = newQty;
            existing.stock_quantity = available;
            existing.taxes = Array.isArray(product.taxes) ? product.taxes : getDefaultTaxes();
        } else {
            tab.basket.push({
                item_id: Number(product.item_id),
                item_number: String(product.item_number || ''),
                name: String(product.name || ''),
                unit_price: Number(product.unit_price || 0),
                discount: 0,
                quantity: newQty,
                stock_quantity: available,
                stock_type: String(product.stock_type ?? '0'),
                taxes: Array.isArray(product.taxes) ? product.taxes : getDefaultTaxes()
            });
        }
        selectedItemId = Number(product.item_id);
        keypadBuffer = '';
        recomputeAndRender();
    }

    function addProduct(payload) {
        if (payload.item_id) {
            const local = catalogProducts.find(p => Number(p.item_id) === Number(payload.item_id));
            if (local) {
                addProductLocal(local, payload.quantity || 1);
                return Promise.resolve();
            }
        }
        if (payload.code) {
            const code = String(payload.code).trim();
            const exact = catalogProducts.find(p => (p.item_number || '') === code)
                || (catalogProducts.filter(p => (p.name || '').toLowerCase() === code.toLowerCase()).length === 1
                    ? catalogProducts.find(p => (p.name || '').toLowerCase() === code.toLowerCase())
                    : null);
            if (exact) {
                addProductLocal(exact, payload.quantity || 1);
                scanInput.value = '';
                filterProductsLocal();
                scanInput.focus();
                return Promise.resolve();
            }
            showFeedback('danger', 'Unknown barcode or product: ' + code, 2800);
            scanInput.select();
            scanInput.focus();
        }
        return Promise.resolve();
    }

    function updateLine(itemId, patch) {
        const tab = activeTab();
        const line = tab.basket.find(l => Number(l.item_id) === Number(itemId));
        if (!line) return;
        if (patch.quantity !== undefined) {
            const qty = Number(patch.quantity);
            if (qty === 0) {
                tab.basket = tab.basket.filter(l => Number(l.item_id) !== Number(itemId));
                if (Number(selectedItemId) === Number(itemId)) selectedItemId = null;
                recomputeAndRender();
                return;
            }
            const isStocked = String(line.stock_type ?? '0') === '0';
            const available = Number(line.stock_quantity || 0);
            if (qty > 0 && isStocked && qty > available) {
                showFeedback('danger', 'Only ' + available + ' in stock for ' + line.name, 2500);
                keypadBuffer = '';
                recomputeAndRender();
                return;
            }
            line.quantity = Math.round(qty * 1000) / 1000;
        }
        if (patch.discount !== undefined && canChangePrice) {
            line.discount = Math.max(0, Math.min(100, Number(patch.discount)));
        }
        if (patch.unit_price !== undefined && canChangePrice && Number(patch.unit_price) >= 0) {
            line.unit_price = Number(patch.unit_price);
        }
        recomputeAndRender();
    }

    function handleRegisterKeypad(key, action, modeSwitch) {
        if (modeSwitch) {
        if ((modeSwitch === 'price' || modeSwitch === 'disc') && !canChangePrice) return;
            keypadMode = modeSwitch;
            keypadBuffer = '';
            document.querySelectorAll('#st_register_numpad [data-mode]').forEach(b => {
                b.classList.toggle('is-active', b.getAttribute('data-mode') === modeSwitch);
            });
            return;
        }

        const tab = activeTab();
        if (tab.basket.length === 0) return;
        const targetId = selectedItemId || tab.basket[tab.basket.length - 1].item_id;
        const line = tab.basket.find(l => Number(l.item_id) === Number(targetId));
        if (!line) return;

        if (action === 'sign') {
            if (keypadMode === 'qty') {
                updateLine(targetId, { quantity: -Number(line.quantity) });
            } else if (keypadMode === 'disc') {
                updateLine(targetId, { discount: 0 });
            }
            keypadBuffer = '';
            return;
        }

        if (action === 'back') {
            if (keypadBuffer.length > 0) {
                keypadBuffer = keypadBuffer.slice(0, -1);
                if (keypadBuffer === '') {
                    if (keypadMode === 'qty') updateLine(targetId, { quantity: 0 });
                    else if (keypadMode === 'disc') updateLine(targetId, { discount: 0 });
                    return;
                }
            } else {
                if (keypadMode === 'qty') updateLine(targetId, { quantity: 0 });
                else if (keypadMode === 'disc') updateLine(targetId, { discount: 0 });
                return;
            }
        } else if (key !== null) {
            if (key === '.' && keypadBuffer.includes('.')) return;
            keypadBuffer = (keypadBuffer === '0' && key !== '.') ? key : (keypadBuffer + key);
        }

        const val = parseFloat(keypadBuffer);
        if (Number.isNaN(val)) return;
        const sign = Number(line.quantity) < 0 && keypadMode === 'qty' ? -1 : 1;
        if (keypadMode === 'qty') updateLine(targetId, { quantity: val * sign });
        else if (keypadMode === 'disc') updateLine(targetId, { discount: val });
        else if (keypadMode === 'price' && canChangePrice) updateLine(targetId, { unit_price: val });
    }

    function ensureActivePaymentLine() {
        const tab = activeTab();
        let line = getActivePaymentLine();
        if (!line) {
            const pid = 'pm_' + Date.now();
            line = { id: pid, payment_type: defaultPayment, payment_amount: 0, auto: false };
            tab.payments.push(line);
            tab.activePaymentId = pid;
        }
        return line;
    }

    function handlePaymentKeypad(key, action, quickAddVal) {
        const line = ensureActivePaymentLine();
        line.auto = false;
        const isRefund = Number(state.total || 0) < 0;

        if (quickAddVal) {
            const delta = Number(quickAddVal) * (isRefund ? -1 : 1);
            line.payment_amount = roundHalfUp(Number(line.payment_amount || 0) + delta, decimals);
            payBuffer = String(line.payment_amount);
            persistLocal();
            updatePaymentScreenUI();
            return;
        }
        if (action === 'clear') {
            payBuffer = '';
            line.payment_amount = 0;
        } else if (action === 'back') {
            payBuffer = payBuffer.slice(0, -1);
            line.payment_amount = payBuffer === '' ? 0 : Number(payBuffer);
        } else if (key !== null) {
            if (key === '.' && payBuffer.includes('.')) return;
            payBuffer = (payBuffer === '0' && key !== '.') ? key : (payBuffer + key);
            line.payment_amount = (Number(payBuffer) || 0) * (isRefund ? -1 : 1);
        }
        persistLocal();
        updatePaymentScreenUI();
    }

    function renderCustomersModal(filterQ) {
        const tab = activeTab();
        const q = String(filterQ || '').trim().toLowerCase();
        const filtered = customersList.filter(c => {
            if (!q) return true;
            return (c.name || '').toLowerCase().includes(q)
                || (c.phone || '').toLowerCase().includes(q)
                || (c.email || '').toLowerCase().includes(q);
        });

        let html = '<button type="button" class="aza-pos-customer-row' + (tab.customer_id === 0 ? ' is-selected' : '') + '" data-cust-id="0" data-cust-name="">' +
            '<span><strong>Walk-in Customer</strong><br><small class="text-muted">Default POS receipt</small></span>' +
            (tab.customer_id === 0 ? '<span class="aza-badge aza-badge-info">Selected</span>' : '') +
        '</button>';

        if (filtered.length === 0) {
            html += '<div class="text-muted text-center small" style="padding: 16px;">No matching customers found.</div>';
        } else {
            html += filtered.map(c =>
                '<button type="button" class="aza-pos-customer-row' + (Number(tab.customer_id) === Number(c.id) ? ' is-selected' : '') + '" data-cust-id="' + c.id + '" data-cust-name="' + esc(c.name) + '">' +
                    '<span><strong>' + esc(c.name) + '</strong>' +
                        (c.phone || c.email ? '<br><small class="text-muted">' + esc([c.phone, c.email].filter(Boolean).join(' · ')) + '</small>' : '') +
                    '</span>' +
                    (Number(tab.customer_id) === Number(c.id) ? '<span class="aza-badge aza-badge-info">Selected</span>' : '') +
                '</button>'
            ).join('');
        }
        document.getElementById('st_customer_list').innerHTML = html;
    }

    function renderOrdersScreen() {
        const heldHtml = state.held_sales.length === 0
            ? '<p class="text-muted small" style="margin: 0;">No held orders right now.</p>'
            : '<div class="table-responsive"><table class="table table-condensed" style="margin-bottom: 0;"><tbody>' +
                state.held_sales.map(h =>
                    '<tr>' +
                        '<td><strong>' + esc(h.label) + '</strong><br><small class="text-muted">' + h.item_count + ' items · ' + esc(formatMoney(h.total)) + '</small></td>' +
                        '<td class="text-right"><button type="button" class="aza-pos-cta-primary" style="height: 30px; padding: 0 12px; font-size: 12px;" data-resume="' + esc(h.id) + '">Resume</button></td>' +
                    '</tr>'
                ).join('') + '</tbody></table></div>';

        heldCountEl.textContent = state.held_sales.length;
        menuHeldCntEl.textContent = state.held_sales.length;
        heldListEl.innerHTML = heldHtml;
        modalHeldListEl.innerHTML = heldHtml;

        if (!Array.isArray(recentOrders) || recentOrders.length === 0) {
            recentOrdersBody.innerHTML = '<tr><td colspan="6" class="text-center text-muted" style="padding: 24px;">No completed orders yet in this location.</td></tr>';
            return;
        }
        recentOrdersBody.innerHTML = recentOrders.map(o =>
            '<tr>' +
                '<td><strong>' + esc(o.sale_code) + '</strong></td>' +
                '<td class="text-muted">' + esc(o.sale_time) + '</td>' +
                '<td>' + esc(o.customer_name || 'Walk-in Customer') + '</td>' +
                '<td><span class="aza-badge aza-badge-neutral">' + esc(o.payment_type || 'Cash') + '</span></td>' +
                '<td class="text-right"><strong>' + esc(formatMoney(o.total)) + '</strong></td>' +
                '<td class="text-right" style="white-space: nowrap;">' +
                    '<a href="' + esc(o.receipt_url) + '" target="_blank" class="btn btn-default btn-xs">Receipt</a> ' +
                (canRefund && o.refundable && Number(o.total) > 0 ? '<button type="button" class="btn btn-default btn-xs" data-refund-sale="' + o.sale_id + '">Refund</button>' : '') +
                    (o.invoice_url ? ' <a href="' + esc(o.invoice_url) + '" target="_blank" class="btn btn-default btn-xs">Invoice</a>' : '') +
                '</td>' +
            '</tr>'
        ).join('');
    }

    function showSaleReceipt(data, offline) {
        const badgeEl = document.getElementById('st_rcpt_badge');
        const titleEl = document.getElementById('st_rcpt_title');
        const subEl = document.getElementById('st_rcpt_sub');
        const printLink = document.getElementById('st_receipt_print_link');
        const invLink = document.getElementById('st_receipt_invoice_link');

        badgeEl.className = 'aza-pos-receipt-badge' + (offline ? ' is-offline' : '');
        titleEl.textContent = offline ? 'Sale Saved Offline' : (data.is_return ? 'Refund Recorded' : 'Payment Successful');
        subEl.textContent = data.sale_code + (offline ? ' · Stored on device until online' : ' · Completed & recorded');

        document.getElementById('st_receipt_body').innerHTML =
            '<div class="aza-pos-pay-line"><span>Order Ref</span><strong>' + esc(data.sale_code) + '</strong></div>' +
            (typeof data.subtotal === 'number' ? '<div class="aza-pos-pay-line"><span>Subtotal</span><strong>' + esc(formatMoney(data.subtotal)) + '</strong></div>' : '') +
            (typeof data.tax_total === 'number' ? '<div class="aza-pos-pay-line"><span>Tax</span><strong>' + esc(formatMoney(data.tax_total)) + '</strong></div>' : '') +
            '<div class="aza-pos-pay-line"><span>Total</span><strong>' + esc(formatMoney(data.total)) + '</strong></div>' +
            '<div class="aza-pos-pay-line"><span>Tendered</span><strong>' + esc(formatMoney(data.amount_received)) + '</strong></div>' +
            '<div class="aza-pos-pay-line is-change"><span>Change Due</span><strong>' + esc(formatMoney(data.change)) + '</strong></div>';

        const lineItems = Array.isArray(data.items) ? data.items : [];
        const payLines = Array.isArray(data.payments) && data.payments.length > 0
            ? data.payments
            : [{ payment_type: data.payment_type || defaultPayment, payment_amount: data.amount_received }];

        document.getElementById('st_thermal_preview').innerHTML =
            '<div class="aza-pos-thermal-head">' +
                '<strong style="font-size: 14px;">' + esc(companyInfo.name || 'Aza Store') + '</strong><br>' +
                '<span>' + esc(locationName) + '</span>' +
                (companyInfo.address ? '<br><span class="text-muted">' + esc(companyInfo.address) + '</span>' : '') +
                (companyInfo.phone ? '<br><span class="text-muted">' + esc(companyInfo.phone) + '</span>' : '') +
                (companyInfo.taxId ? '<br><span class="text-muted">TIN: ' + esc(companyInfo.taxId) + '</span>' : '') +
            '</div>' +
            '<div style="font-size: 11px; margin-bottom: 8px;">' +
                '<div class="aza-pos-thermal-row"><span>Ref: ' + esc(data.sale_code) + '</span><span>' + esc(new Date().toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' })) + '</span></div>' +
                '<div class="aza-pos-thermal-row"><span>Cashier: ' + esc(employeeName) + '</span><span>' + esc(data.customer_name || 'Walk-in') + '</span></div>' +
            '</div>' +
            '<div class="aza-pos-thermal-lines">' +
                lineItems.map(l => {
                    const lineNet = Number(l.quantity || 0) * Number(l.unit_price || 0) * (1 - Number(l.discount || 0) / 100);
                    return '<div class="aza-pos-thermal-row">' +
                        '<span><strong>' + esc(l.quantity) + '</strong> ' + esc(l.name) + (l.discount > 0 ? ' (-' + esc(l.discount) + '%)' : '') + '</span>' +
                        '<span>' + esc(formatMoney(lineNet)) + '</span>' +
                    '</div>';
                }).join('') +
            '</div>' +
            '<div class="aza-pos-thermal-lines">' +
                '<div class="aza-pos-thermal-row"><span>Subtotal</span><span>' + esc(formatMoney(data.subtotal || 0)) + '</span></div>' +
                '<div class="aza-pos-thermal-row"><span>Taxes</span><span>' + esc(formatMoney(data.tax_total || 0)) + '</span></div>' +
                '<div class="aza-pos-thermal-row" style="font-size: 14px; font-weight: 700;"><span>TOTAL</span><span>' + esc(formatMoney(data.total)) + '</span></div>' +
            '</div>' +
            '<div>' +
                payLines.map(p => '<div class="aza-pos-thermal-row"><span>' + esc(p.payment_type) + '</span><span>' + esc(formatMoney(p.payment_amount)) + '</span></div>').join('') +
                '<div class="aza-pos-thermal-row"><span>Change</span><span>' + esc(formatMoney(data.change || 0)) + '</span></div>' +
                (data.comment ? '<div style="margin-top: 8px; padding-top: 6px; border-top: 1px dashed #d1d5db; color: var(--aza-ink-muted);">Note: ' + esc(data.comment) + '</div>' : '') +
            '</div>';

        printLink.style.display = offline ? 'none' : 'inline-flex';
        printLink.href = data.receipt_url || '#';
        if (!offline && data.invoice_url) {
            invLink.style.display = 'inline-flex';
            invLink.href = data.invoice_url;
        } else {
            invLink.style.display = 'none';
        }
        setScreen('receipt');
    }

    function clearOrderTab(tab) {
        state.tabs = state.tabs.filter(order => order.id !== tab.id);
        if (state.tabs.length === 0) {
            state.tabs = [createBlankTab(Number(tab.number) + 1)];
        }
        if (state.activeTabId === tab.id) {
            state.activeTabId = state.tabs[0].id;
            selectedItemId = null;
            keypadBuffer = '';
            payBuffer = '';
        }
        persistLocal();
    }

    function newUuid() {
        if (window.crypto && typeof window.crypto.randomUUID === 'function') {
            return window.crypto.randomUUID();
        }
        return 'sale-' + Date.now() + '-' + Math.random().toString(36).slice(2, 12);
    }

    async function postJson(url, body) {
        const payload = Object.assign({}, body);
        payload[csrfName] = csrfHash;
        let response;
        try {
            response = await fetch(url, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                    'X-CSRF-TOKEN': csrfHash
                },
                body: JSON.stringify(payload)
            });
        } catch (e) {
            const err = new Error('Network unavailable.');
            err.network = true;
            throw err;
        }
        let data = null;
        try {
            const text = await response.text();
            data = text ? JSON.parse(text) : null;
        } catch (e) { data = null; }

        if (data && data.csrf_hash) csrfHash = data.csrf_hash;
        if (!data) {
            const err = new Error('Session expired. Please sign in again.');
            err.auth = true;
            throw err;
        }
        if (!response.ok || !data.success) {
            const err = new Error(data.message || 'Action failed.');
            err.status = response.status;
            throw err;
        }
        return data;
    }

    async function refreshCsrf() {
        let response;
        try {
            response = await fetch(urls.csrf, {
                headers: { 'X-Requested-With': 'XMLHttpRequest' },
                cache: 'no-store',
                credentials: 'same-origin'
            });
        } catch (e) {
            const err = new Error('Network unavailable.');
            err.network = true;
            throw err;
        }
        const data = await response.json().catch(() => null);
        if (!response.ok || !data || !data.csrf_hash) {
            const err = new Error('Session expired. Please sign in again.');
            err.auth = true;
            throw err;
        }
        csrfHash = data.csrf_hash;
        return csrfHash;
    }

    function openQueueDb() {
        return new Promise((resolve, reject) => {
            if (!('indexedDB' in window)) { reject(new Error('Offline storage unavailable.')); return; }
            const request = indexedDB.open(QUEUE_DB_NAME, 1);
            request.onupgradeneeded = () => {
                const db = request.result;
                if (!db.objectStoreNames.contains(QUEUE_STORE)) {
                    db.createObjectStore(QUEUE_STORE, { keyPath: 'id' });
                }
            };
            request.onsuccess = () => resolve(request.result);
            request.onerror = () => reject(request.error || new Error('Offline storage error.'));
        });
    }

    async function queueAdd(entry) {
        const db = await openQueueDb();
        return new Promise((resolve, reject) => {
            const tx = db.transaction(QUEUE_STORE, 'readwrite');
            tx.objectStore(QUEUE_STORE).put(entry);
            tx.oncomplete = () => resolve(true);
            tx.onerror = () => reject(tx.error || new Error('Offline storage failed.'));
        });
    }

    async function queueUpdate(entry) { return queueAdd(entry); }

    async function queueDelete(id) {
        const db = await openQueueDb();
        return new Promise((resolve, reject) => {
            const tx = db.transaction(QUEUE_STORE, 'readwrite');
            tx.objectStore(QUEUE_STORE).delete(id);
            tx.oncomplete = () => resolve(true);
            tx.onerror = () => reject(tx.error || new Error('Offline storage failed.'));
        });
    }

    async function queueAll() {
        const db = await openQueueDb();
        return new Promise((resolve, reject) => {
            const tx = db.transaction(QUEUE_STORE, 'readonly');
            const req = tx.objectStore(QUEUE_STORE).getAll();
            req.onsuccess = () => resolve(Array.isArray(req.result) ? req.result : []);
            req.onerror = () => reject(req.error || new Error('Offline storage failed.'));
        });
    }

    function belongsToCurrentUser(entry) {
        return Number(entry.employee_id ?? entry.payload?.employee_id) === employeeId;
    }

    function setOfflineBar(kind, text, showSync) {
        const bar = document.getElementById('st_offline_bar');
        const textEl = document.getElementById('st_offline_text');
        const syncBtn = document.getElementById('st_sync_btn');
        if (!text) { bar.style.display = 'none'; return; }
        const clsMap = { warning: 'is-warn', info: 'is-info', danger: 'is-danger' };
        bar.className = 'aza-pos-status-strip ' + (clsMap[kind] || 'is-info');
        bar.style.display = 'flex';
        textEl.textContent = text;
        syncBtn.style.display = showSync === false ? 'none' : 'inline-block';
        syncBtn.disabled = syncing || !navigator.onLine;
    }

    async function updatePendingCount() {
        let entries;
        try { entries = await queueAll(); } catch (e) { return; }
        const mine = entries.filter(belongsToCurrentUser);
        pendingForMe = mine.filter(e => e.status !== 'failed').length;
        const failed = mine.filter(e => e.status === 'failed').length;
        const failedEntry = mine.find(entry => entry.status === 'failed');
        const failedText = failedEntry ? ', ' + failed + ' need attention. ' + (failedEntry.local_code || failedEntry.id) + ': ' + (failedEntry.error || 'Sync failed.') : '';

        if (!navigator.onLine) {
            setOfflineBar('warning', 'Offline — ' + (pendingForMe > 0 ? pendingForMe + ' sale(s) pending sync' : 'sales will be saved locally') + failedText);
            return;
        }
        if (pendingForMe > 0) { setOfflineBar('info', pendingForMe + ' offline sale(s) pending sync' + failedText); return; }
        if (failed > 0) { setOfflineBar('danger', (failedEntry.local_code || failedEntry.id) + ': ' + (failedEntry.error || 'Sync failed.') + ' (' + failed + ' need attention). Tap Sync now to retry.'); return; }
        setOfflineBar('info', '');
    }

    async function enqueueOfflineSale(tab, payload, totals, received, change) {
        const entry = {
            id: payload.client_uuid,
            employee_id: employeeId,
            created_at: new Date().toISOString(),
            status: 'pending',
            payload: payload,
            subtotal: totals.subtotal,
            tax_total: totals.tax_total,
            total: totals.total,
            local_code: 'OFFLINE ' + payload.client_uuid.slice(-6).toUpperCase()
        };
        try { await queueAdd(entry); } catch (e) {
            showFeedback('danger', 'Could not save this sale offline.', 0);
            return false;
        }
        const itemsCopy = tab.basket.slice();
        clearOrderTab(tab);
        recomputeAndRender();
        await updatePendingCount();
        showSaleReceipt({
            sale_code: entry.local_code,
            subtotal: totals.subtotal,
            tax_total: totals.tax_total,
            total: totals.total,
            amount_received: received,
            change: change,
            payments: payload.payments,
            items: itemsCopy,
            customer_name: payload.customer_name,
            comment: payload.comment
        }, true);
        return true;
    }

    async function syncPendingSales() {
        if (syncing || !navigator.onLine) return;
        let entries;
        try { entries = await queueAll(); } catch (e) { return; }
        entries = entries.filter(e => belongsToCurrentUser(e) && e.status !== 'failed');
        if (entries.length === 0) { await updatePendingCount(); return; }

        syncing = true;
        await updatePendingCount();
        try { await refreshCsrf(); } catch (e) {
            syncing = false;
            await updatePendingCount();
            return;
        }

        let synced = 0;
        for (const entry of entries.sort((a, b) => String(a.created_at).localeCompare(String(b.created_at)))) {
            try {
                if (!isOfflineCashSale(entry.payload.payments, entry.total)) {
                    throw new Error('Supervisor review required before recording this payment.');
                }
                await postJson(urls.checkout, { ...entry.payload, offline_total: entry.total });
                await queueDelete(entry.id);
                synced++;
            } catch (err) {
                if (err.network || err.auth) break;
                entry.status = 'failed';
                entry.error = err.message || 'Sync failed.';
                try { await queueUpdate(entry); } catch (e) {}
            }
        }
        syncing = false;
        await updatePendingCount();
        if (synced > 0) {
            showFeedback('success', synced + ' offline sale(s) synced.', 4000);
            loadProducts();
        }
    }

    function isOfflineCashSale(payments, total) {
        return Number(total) > 0 && Array.isArray(payments) && payments.length > 0
            && payments.every(payment => payment.payment_type === cashPaymentLabel && Number(payment.payment_amount) > 0);
    }

    async function doCheckout() {
        const tab = activeTab();
        if (isPaying || tab.basket.length === 0) return;

        const total = Number(state.total || 0);
        const paymentLines = tab.payments.length > 0
            ? tab.payments.map(p => ({
                payment_type: p.payment_type,
                payment_amount: Number(p.payment_amount || 0),
                reference_code: String(p.reference_code || '').trim()
            }))
            : [{ payment_type: defaultPayment, payment_amount: total }];

        const received = paymentLines.reduce((acc, p) => acc + Number(p.payment_amount || 0), 0);
        if (paymentLines.some(p => p.payment_amount !== 0 && referencePaymentTypes.includes(p.payment_type) && !p.reference_code)) {
            showFeedback('danger', 'Enter the payment reference before completing this transaction.', 5000);
            return;
        }
        const change = total >= 0 ? Math.max(0, roundHalfUp(received - total, decimals)) : 0;

        tab.checkoutReference ||= newUuid();
        persistLocal();
        const payload = {
            request_token: tab.checkoutReference,
            client_uuid: tab.checkoutReference,
            employee_id: employeeId,
            location_id: stockLocationId,
            register_shift_id: activeShiftId,
            payment_type: paymentLines[0].payment_type,
            amount_received: String(received),
            payments: paymentLines,
            customer_id: tab.customer_id || 0,
            customer_name: tab.customer_name || '',
            comment: tab.comment || '',
            generate_invoice: Boolean(tab.generate_invoice),
            items: tab.basket.map(l => ({
                item_id: l.item_id,
                quantity: l.quantity,
                unit_price: l.unit_price,
                discount: l.discount || 0
            }))
        };

        if (tab.unconfirmedCheckout && (!navigator.onLine || tab.unconfirmedCheckout !== JSON.stringify(payload))) {
            showFeedback('danger', 'Checkout status unknown. Reconcile the original payment and restore the original basket before retrying.', 0);
            return;
        }
        if (tab.unconfirmedCheckout && !window.confirm('Verify the original payment with the provider or supervisor before retrying this checkout. Continue with the original payment record?')) return;

        isPaying = true;
        validatePayBtn.textContent = 'Validating...';
        updateTotalsUI();
        clearFeedback();

        try {
            if (!navigator.onLine) {
                const offline = new Error('Offline');
                offline.network = true;
                offline.beforeCheckout = true;
                throw offline;
            }
            try { await refreshCsrf(); } catch (e) { if (e.auth) throw e; }

            const data = await postJson(urls.checkout, payload);
            if (data.recent_order) {
                recentOrders = [data.recent_order].concat(recentOrders.slice(0, 29));
            }
            delete tab.unconfirmedCheckout;
            clearOrderTab(tab);
            recomputeAndRender();
            if (data.duplicate && data.receipt_url) {
                window.location.assign(data.receipt_url);
                return;
            }

            showSaleReceipt(data, false);
            loadProducts();
        } catch (err) {
            if (err.network || !navigator.onLine) {
                if (!isOfflineCashSale(payload.payments, total) || tab.basket.some(line => Number(line.quantity) < 0)) {
                    if (!err.beforeCheckout) {
                        tab.unconfirmedCheckout = JSON.stringify(payload);
                        persistLocal();
                    }
                    showFeedback('danger', err.beforeCheckout
                        ? 'Only cash sales without returns can be completed offline. Reconnect to continue.'
                        : 'Checkout status unknown. Verify the original payment before retrying.', 0);
                    return;
                }
                try {
                    await enqueueOfflineSale(tab, payload, {
                        subtotal: Number(state.subtotal || 0),
                        tax_total: Number(state.tax_total || 0),
                        total
                    }, received, change);
                } catch (queueError) {
                    showFeedback('danger', 'Could not save the offline sale. Reconnect and retry this checkout.', 7000);
                }
            } else {
                showFeedback('danger', err.message || 'Checkout failed.', 5000);
            }
        } finally {
            isPaying = false;
            validatePayBtn.innerHTML = '<span>Validate</span>';
            updateTotalsUI();
        }
    }

    // ---- Camera Barcode Scanner ----
    function stopCameraScanner() {
        if (cameraScanner) {
            cameraScanner.stop().then(() => cameraScanner.clear()).catch(() => {});
            cameraScanner = null;
        }
    }

    function openCameraModal() {
        $('#st_camera_modal').modal('show');
        const statusEl = document.getElementById('st_camera_status');
        statusEl.textContent = 'Starting camera...';

        const startLib = function() {
            if (typeof Html5Qrcode === 'undefined') {
                statusEl.textContent = 'Camera scanner library unavailable.';
                return;
            }
            cameraScanner = new Html5Qrcode('st_camera_reader');
            cameraScanner.start(
                { facingMode: 'environment' },
                { fps: 10, qrbox: { width: 220, height: 140 } },
                (decodedText) => {
                    if (cameraLocked) return;
                    cameraLocked = true;
                    addProduct({ code: decodedText, quantity: 1 });
                    $('#st_camera_modal').modal('hide');
                    setTimeout(() => { cameraLocked = false; }, 900);
                },
                () => {}
            ).catch(() => {
                statusEl.textContent = 'Camera access denied or unavailable.';
            });
        };

        if (typeof Html5Qrcode !== 'undefined') {
            startLib();
        } else {
            const s = document.createElement('script');
            s.src = urls.qrLib;
            s.onload = startLib;
            s.onerror = () => { statusEl.textContent = 'Could not load barcode library.'; };
            document.head.appendChild(s);
        }
    }

    // ---- Event Wiring ----
    document.querySelectorAll('[data-nav]').forEach(btn => {
        btn.addEventListener('click', () => {
            const nav = btn.getAttribute('data-nav');
            if (nav === 'register' && window.innerWidth < 768) {
                setMobilePane(shell.getAttribute('data-mobile-pane') === 'cart' ? 'catalog' : 'cart');
            }
            setScreen(nav);
        });
    });

    document.getElementById('st_new_order_tab').addEventListener('click', () => {
        const blank = createBlankTab(nextTabNumber());
        state.tabs.push(blank);
        state.activeTabId = blank.id;
        selectedItemId = null;
        keypadBuffer = '';
        setScreen('register');
        recomputeAndRender();
    });

    orderTabsEl.addEventListener('click', (e) => {
        const btn = e.target.closest('[data-order-tab]');
        if (!btn) return;
        state.activeTabId = btn.getAttribute('data-order-tab');
        selectedItemId = null;
        keypadBuffer = '';
        setScreen('register');
        recomputeAndRender();
    });

    productGrid.addEventListener('click', (e) => {
        const tile = e.target.closest('[data-tile-id]');
        if (!tile) return;
        addProduct({ item_id: Number(tile.getAttribute('data-tile-id')), quantity: 1 });
    });

    document.getElementById('st_cat_bar').addEventListener('click', (e) => {
        const btn = e.target.closest('[data-category]');
        if (!btn) return;
        document.querySelectorAll('#st_cat_bar [data-category]').forEach(b => b.classList.remove('is-active'));
        btn.classList.add('is-active');
        selectedCategory = btn.getAttribute('data-category') || 'all';
        filterProductsLocal();
    });

    scanInput.addEventListener('input', filterProductsLocal);
    scanInput.addEventListener('keydown', (e) => {
        if (e.key === 'Enter') {
            e.preventDefault();
            const code = scanInput.value.trim();
            if (code !== '') addProduct({ code: code, quantity: 1 });
        }
    });
    searchClearBtn.addEventListener('click', () => {
        scanInput.value = '';
        filterProductsLocal();
        scanInput.focus();
    });

    basketBody.addEventListener('click', (e) => {
        const rem = e.target.closest('[data-rem]');
        if (rem) {
            e.stopPropagation();
            const id = Number(rem.getAttribute('data-rem'));
            const tab = activeTab();
            tab.basket = tab.basket.filter(l => Number(l.item_id) !== id);
            recomputeAndRender();
            return;
        }
        const row = e.target.closest('[data-line-id]');
        if (row) {
            selectedItemId = Number(row.getAttribute('data-line-id'));
            keypadBuffer = '';
            if (window.innerWidth < 768) shell.setAttribute('data-mobile-numpad', 'open');
            renderTicket();
        }
    });

    document.getElementById('st_register_numpad').addEventListener('click', (e) => {
        const btn = e.target.closest('button');
        if (!btn) return;
        handleRegisterKeypad(btn.getAttribute('data-k'), btn.getAttribute('data-action'), btn.getAttribute('data-mode'));
    });

    document.getElementById('st_pay_numpad').addEventListener('click', (e) => {
        const btn = e.target.closest('button');
        if (!btn) return;
        handlePaymentKeypad(btn.getAttribute('data-pk'), btn.getAttribute('data-paction'), btn.dataset.val);
    });

    // Multi-Payment Split Lines Interaction
    document.getElementById('st_payment_methods').addEventListener('click', (e) => {
        const btn = e.target.closest('[data-pay-method]');
        if (!btn) return;
        const method = btn.getAttribute('data-pay-method');
        const tab = activeTab();
        const due = Number(state.total || 0);
        const totalTendered = tab.payments.reduce((acc, p) => acc + Number(p.payment_amount || 0), 0);
        const remaining = roundHalfUp(due - totalTendered, decimals);

        if (tab.payments.length === 1 && tab.payments[0].auto) {
            tab.payments[0].payment_type = method;
            tab.activePaymentId = tab.payments[0].id;
        } else {
            const amtToAdd = due < 0 ? (due - totalTendered) : Math.max(0, remaining);
            const pid = 'pm_' + Date.now() + '_' + Math.random().toString(36).slice(2, 5);
            tab.payments.push({ id: pid, payment_type: method, payment_amount: amtToAdd, auto: false });
            tab.activePaymentId = pid;
        }
        payBuffer = '';
        persistLocal();
        updatePaymentScreenUI();
    });

    payLinesListEl.addEventListener('input', (e) => {
        const id = e.target.getAttribute('data-payment-reference');
        if (!id) return;
        const payment = activeTab().payments.find(p => p.id === id);
        if (payment) {
            payment.reference_code = e.target.value;
            persistLocal();
        }
    });

    payLinesListEl.addEventListener('click', (e) => {
        if (e.target.hasAttribute('data-payment-reference')) return;
        const delBtn = e.target.closest('[data-pay-line-del]');
        if (delBtn) {
            const id = delBtn.getAttribute('data-pay-line-del');
            const tab = activeTab();
            tab.payments = tab.payments.filter(p => p.id !== id);
            if (tab.activePaymentId === id) {
                tab.activePaymentId = tab.payments.length > 0 ? tab.payments[tab.payments.length - 1].id : '';
            }
            payBuffer = '';
            persistLocal();
            updatePaymentScreenUI();
            return;
        }
        const row = e.target.closest('[data-pay-line-id]');
        if (row) {
            activeTab().activePaymentId = row.getAttribute('data-pay-line-id');
            payBuffer = '';
            persistLocal();
            updatePaymentScreenUI();
        }
    });

    receivedInput.addEventListener('input', () => {
        const line = ensureActivePaymentLine();
        line.auto = false;
        line.payment_amount = Number(receivedInput.value || 0);
        payBuffer = receivedInput.value;
        persistLocal();
        updatePaymentScreenUI();
    });

    document.getElementById('st_exact_tender_btn').addEventListener('click', () => {
        const tab = activeTab();
        const due = Number(state.total || 0);
        const line = ensureActivePaymentLine();
        const others = tab.payments.filter(p => p.id !== line.id).reduce((acc, p) => acc + Number(p.payment_amount || 0), 0);
        line.auto = false;
        line.payment_amount = roundHalfUp(due - others, decimals);
        payBuffer = String(line.payment_amount);
        persistLocal();
        updatePaymentScreenUI();
    });

    gotoPayBtn.addEventListener('click', () => setScreen('payment'));
    mobilePayBtn.addEventListener('click', () => setScreen('payment'));
    document.getElementById('st_pay_back_btn').addEventListener('click', () => setScreen('register'));
    validatePayBtn.addEventListener('click', doCheckout);

    document.getElementById('st_mobile_view_btn').addEventListener('click', () => setMobilePane('cart'));
    document.getElementById('st_cart_back_btn').addEventListener('click', () => setMobilePane('catalog'));
    document.getElementById('st_mobile_keypad_toggle').addEventListener('click', () => {
        const isOpen = shell.getAttribute('data-mobile-numpad') === 'open';
        shell.setAttribute('data-mobile-numpad', isOpen ? 'closed' : 'open');
    });
    document.getElementById('st_mobile_search_btn').addEventListener('click', () => {
        shell.classList.toggle('is-mobile-search-open');
        if (shell.classList.contains('is-mobile-search-open')) scanInput.focus();
    });

    // Customer selection + Inline Quick Create
    function openCustomerModal() {
        const searchEl = document.getElementById('st_customer_search');
        searchEl.value = '';
        document.getElementById('st_quick_cust_box').style.display = 'none';
        renderCustomersModal('');
        $('#st_customer_modal').modal('show');
        setTimeout(() => searchEl.focus(), 180);
    }
    customerBtn.addEventListener('click', openCustomerModal);
    payCustomerBtn.addEventListener('click', openCustomerModal);
    document.getElementById('st_customer_search').addEventListener('input', (e) => renderCustomersModal(e.target.value));
    document.getElementById('st_customer_list').addEventListener('click', (e) => {
        const row = e.target.closest('[data-cust-id]');
        if (!row) return;
        const tab = activeTab();
        tab.customer_id = Number(row.getAttribute('data-cust-id') || 0);
        tab.customer_name = row.getAttribute('data-cust-name') || '';
        $('#st_customer_modal').modal('hide');
        persistLocal();
        renderTicket();
    });

    document.getElementById('st_toggle_new_cust_btn').addEventListener('click', () => {
        const box = document.getElementById('st_quick_cust_box');
        const show = box.style.display === 'none';
        box.style.display = show ? 'block' : 'none';
        if (show) document.getElementById('st_new_cust_name').focus();
    });
    document.getElementById('st_new_cust_cancel').addEventListener('click', () => {
        document.getElementById('st_quick_cust_box').style.display = 'none';
    });
    document.getElementById('st_new_cust_save').addEventListener('click', async () => {
        const name = document.getElementById('st_new_cust_name').value.trim();
        const phone = document.getElementById('st_new_cust_phone').value.trim();
        const email = document.getElementById('st_new_cust_email').value.trim();
        if (!name) {
            showFeedback('danger', 'Enter a customer name.', 2500);
            return;
        }
        try {
            const res = await postJson(urls.quickCustomer, { name, phone, email });
            if (res.customer) {
                customersList = [res.customer].concat(customersList);
                const tab = activeTab();
                tab.customer_id = res.customer.id;
                tab.customer_name = res.customer.name;
                document.getElementById('st_new_cust_name').value = '';
                document.getElementById('st_new_cust_phone').value = '';
                document.getElementById('st_new_cust_email').value = '';
                $('#st_customer_modal').modal('hide');
                persistLocal();
                renderTicket();
                showFeedback('success', 'Customer added: ' + res.customer.name, 2500);
            }
        } catch (err) {
            showFeedback('danger', err.message || 'Could not add customer.', 3500);
        }
    });

    // Cash In / Out Modal
    function openCashModal() {
        $('#st_cash_modal').modal('show');
    }
    document.getElementById('st_menu_cash').addEventListener('click', (e) => { e.preventDefault(); openCashModal(); });
    const shiftPillBtn = document.getElementById('st_shift_pill_btn');
    if (shiftPillBtn) shiftPillBtn.addEventListener('click', openCashModal);

    document.querySelectorAll('[data-cash-dir]').forEach(btn => {
        btn.addEventListener('click', () => {
            cashDirection = btn.getAttribute('data-cash-dir') || 'in';
            document.querySelectorAll('[data-cash-dir]').forEach(b => b.classList.toggle('is-active', b === btn));
        });
    });

    const cashSubmitBtn = document.getElementById('st_cash_submit_btn');
    if (cashSubmitBtn) {
        cashSubmitBtn.addEventListener('click', async () => {
            const amt = Number(document.getElementById('st_cash_amt').value || 0);
            const reason = document.getElementById('st_cash_reason').value.trim();
            if (amt <= 0 || !reason) {
                showFeedback('danger', 'Enter amount and reason.', 2500);
                return;
            }
            try {
                const res = await postJson(urls.cashMovement, { movement_type: cashDirection, amount: amt, reason: reason });
                const expEl = document.getElementById('st_cash_expected_val');
                if (expEl && typeof res.expected_cash === 'number') {
                    expEl.textContent = formatMoney(res.expected_cash);
                }
                document.getElementById('st_cash_amt').value = '';
                document.getElementById('st_cash_reason').value = '';
                $('#st_cash_modal').modal('hide');
                showFeedback('success', res.message || 'Cash movement saved.', 3000);
            } catch (err) {
                showFeedback('danger', err.message || 'Could not record cash movement.', 3500);
            }
        });
    }

    // Invoice toggle & Order Notes
    payInvoiceBtn.addEventListener('click', () => {
        const tab = activeTab();
        tab.generate_invoice = !tab.generate_invoice;
        persistLocal();
        renderTicket();
    });
    noteBtn.addEventListener('click', () => {
        document.getElementById('st_note_input').value = activeTab().comment || '';
        $('#st_note_modal').modal('show');
    });
    document.getElementById('st_note_save_btn').addEventListener('click', () => {
        activeTab().comment = document.getElementById('st_note_input').value.trim();
        $('#st_note_modal').modal('hide');
        persistLocal();
        renderTicket();
    });
    document.getElementById('st_note_clear_btn').addEventListener('click', () => {
        activeTab().comment = '';
        persistLocal();
        renderTicket();
    });

    // Global Discount
    document.getElementById('st_global_disc_btn').addEventListener('click', () => {
        if (!canChangePrice) return;
        const disc = Math.max(0, Math.min(100, Number(document.getElementById('st_global_disc_input').value || 0)));
        const tab = activeTab();
        tab.basket.forEach(l => { l.discount = disc; });
        $('#st_held_modal').modal('hide');
        recomputeAndRender();
    });

    if (canRefund) {
        const refundForm = document.getElementById('st_refund_form');
        const refundLines = document.getElementById('st_refund_lines');
        const refundReason = document.getElementById('st_refund_reason');
        const refundReasonGroup = document.getElementById('st_refund_reason_group');
        const refundStatus = document.getElementById('st_refund_status');
        const refundButton = document.getElementById('st_refund_submit');
        const pendingRefundKey = 'aza.pos.pendingRefund.' + employeeId + '.' + stockLocationId;
        let refund = null;
        let pendingRefund = null;
        let sendingRefund = false;

        try {
            pendingRefund = JSON.parse(sessionStorage.getItem(pendingRefundKey) || 'null');
        } catch (e) {
            pendingRefund = null;
        }

        function savePendingRefund(value) {
            pendingRefund = value;
            try {
                if (value) sessionStorage.setItem(pendingRefundKey, JSON.stringify(value));
                else sessionStorage.removeItem(pendingRefundKey);
            } catch (e) {
                // The current page still retains the request when browser storage is unavailable.
            }
        }

        function showPendingRefund() {
            document.getElementById('st_refund_title').textContent = 'Cash refund · POS ' + pendingRefund.receiptId;
            refundStatus.textContent = 'Refund status is unknown. Check this same refund before handing out cash.';
            refundLines.replaceChildren();
            refundReasonGroup.hidden = true;
            refundReason.disabled = true;
            refundButton.hidden = false;
            refundButton.textContent = 'Check refund';
            $('#st_refund_modal').modal('show');
        }

        async function openRefund(saleId) {
            if (pendingRefund) {
                showPendingRefund();
                return;
            }
            try {
                const response = await fetch(urls.orderItems + '/' + saleId, {
                    headers: {'X-Requested-With': 'XMLHttpRequest'},
                    cache: 'no-store'
                });
                const data = await response.json();
                if (!response.ok || !data.success) throw new Error(data.message || 'Could not load the receipt.');
                refund = { receiptId: saleId, uuid: 'refund-' + newUuid(), preview: null };
                refundLines.replaceChildren();
                for (const line of data.items) {
                    const group = document.createElement('div');
                    group.className = 'form-group';
                    const label = document.createElement('label');
                    const input = document.createElement('input');
                    input.id = 'st_refund_qty_' + line.line;
                    input.className = 'form-control';
                    input.type = 'number';
                    input.min = '0';
                    input.max = String(line.quantity);
                    input.step = line.serialnumber ? '1' : '0.0001';
                    input.value = '0';
                    input.dataset.receiptLine = String(line.line);
                    label.htmlFor = input.id;
                    label.textContent = line.name + (line.serialnumber ? ' (' + line.serialnumber + ')' : '') + ' · ' + line.quantity + ' available';
                    group.append(label, input);
                    refundLines.append(group);
                }
                refundReasonGroup.hidden = false;
                refundReason.disabled = false;
                refundReason.value = '';
                refundStatus.textContent = '';
                refundButton.hidden = false;
                refundButton.textContent = 'Review refund';
                document.getElementById('st_refund_title').textContent = 'Cash refund · POS ' + saleId;
                $('#st_refund_modal').modal('show');
            } catch (error) {
                showFeedback('danger', error.message || 'Could not load the receipt.', 5000);
            }
        }

        refundForm.addEventListener('input', () => {
            if (refund && !pendingRefund) {
                refund.preview = null;
                refundButton.textContent = 'Review refund';
                refundStatus.textContent = '';
            }
        });

        refundForm.addEventListener('submit', async (event) => {
            event.preventDefault();
            if (sendingRefund || (!refund && !pendingRefund)) return;
            sendingRefund = true;
            refundButton.disabled = true;
            try {
                if (!pendingRefund) {
                    const lines = Array.from(refundLines.querySelectorAll('[data-receipt-line]'))
                        .map(input => ({line: Number(input.dataset.receiptLine), quantity: Number(input.value)}))
                        .filter(line => line.quantity > 0);
                    if (!lines.length) {
                        refundStatus.textContent = 'Enter the quantity for at least one receipt item.';
                        return;
                    }
                    const request = {client_uuid: refund.uuid, lines, reason: refundReason.value.trim()};
                    if (!refund.preview) {
                        const data = await postJson(urls.refund + '/' + refund.receiptId, {...request, preview: true});
                        refund.preview = { ...request, amount: Number(data.amount) };
                        refundStatus.textContent = 'Refund amount: ' + formatMoney(data.amount);
                        refundButton.textContent = 'Confirm cash refund';
                        return;
                    }
                    savePendingRefund({receiptId: refund.receiptId, request: refund.preview});
                }

                const data = await postJson(urls.refund + '/' + pendingRefund.receiptId, pendingRefund.request);
                savePendingRefund(null);
                refund = null;
                refundButton.hidden = true;
                refundLines.replaceChildren();
                refundReasonGroup.hidden = true;
                refundReason.disabled = true;
                refundStatus.textContent = data.duplicate
                    ? 'This refund was already recorded. Check the refund receipt and cash drawer before handing out cash.'
                    : 'Refund recorded. Pay ' + formatMoney(data.amount) + ' from the cash drawer.';
                const receipt = document.createElement('a');
                receipt.href = data.receipt_url;
                receipt.target = '_blank';
                receipt.rel = 'noopener';
                receipt.textContent = 'Open refund receipt';
                refundStatus.append(' ', receipt);
            } catch (error) {
                if (pendingRefund && (!error.status || error.status >= 500)) {
                    showPendingRefund();
                } else {
                    if (pendingRefund) {
                        savePendingRefund(null);
                        if (refund) refund.preview = null;
                        refundButton.hidden = refund === null;
                        refundButton.textContent = 'Review refund';
                    }
                    refundStatus.textContent = error.message || 'Could not process the refund.';
                }
            } finally {
                sendingRefund = false;
                refundButton.disabled = false;
            }
        });

        document.getElementById('st_refund_lookup').addEventListener('submit', event => {
            event.preventDefault();
            const input = document.getElementById('st_refund_receipt');
            const number = input.value.trim().match(/^(?:POS[\s-]+)?(\d+)$/i);
            if (!number || Number(number[1]) < 1) {
                showFeedback('danger', 'Enter an original receipt number such as POS 125.', 4000);
                return;
            }
            openRefund(Number(number[1]));
        });

        recentOrdersBody.addEventListener('click', event => {
            const button = event.target.closest('[data-refund-sale]');
            if (button) openRefund(Number(button.dataset.refundSale));
        });

        if (openOrders) setScreen('orders');
        if (pendingRefund) showPendingRefund();
        else if (requestedRefundReceipt > 0) {
            setScreen('orders');
            openRefund(requestedRefundReceipt);
        }
    }

    // Hold / Resume / Clear / Menu actions
    function holdActiveOrder() {
        const tab = activeTab();
        if (tab.basket.length === 0) return;
        const label = 'Order #' + tab.number + ' · ' + new Date().toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' });
        state.held_sales.push({
            id: 'hold_' + Date.now(),
            label: label,
            item_count: state.item_count,
            total: state.total,
            customer_id: tab.customer_id || 0,
            customer_name: tab.customer_name || '',
            comment: tab.comment || '',
            basket: tab.basket.slice()
        });
        clearOrderTab(tab);
        recomputeAndRender();
        showFeedback('info', 'Held ' + label, 2000);
    }

    holdBtn.addEventListener('click', holdActiveOrder);
    document.getElementById('st_modal_hold_btn').addEventListener('click', () => {
        holdActiveOrder();
        $('#st_held_modal').modal('hide');
    });

    function handleResumeClick(e) {
        const btn = e.target.closest('[data-resume]');
        if (!btn) return;
        const id = btn.getAttribute('data-resume');
        const target = state.held_sales.find(h => h.id === id);
        if (!target) return;
        state.held_sales = state.held_sales.filter(h => h.id !== id);
        const tab = activeTab();
        tab.basket = Array.isArray(target.basket) ? target.basket : [];
        tab.customer_id = target.customer_id || 0;
        tab.customer_name = target.customer_name || '';
        tab.comment = target.comment || '';
        tab.payments = [];
        $('#st_held_modal').modal('hide');
        setScreen('register');
        recomputeAndRender();
    }
    heldListEl.addEventListener('click', handleResumeClick);
    modalHeldListEl.addEventListener('click', handleResumeClick);

    function clearCurrentOrder() {
        const tab = activeTab();
        tab.basket = [];
        tab.customer_id = 0;
        tab.customer_name = '';
        tab.comment = '';
        tab.payments = [];
        tab.activePaymentId = '';
        selectedItemId = null;
        keypadBuffer = '';
        $('#st_held_modal').modal('hide');
        recomputeAndRender();
    }
    clearBtn.addEventListener('click', clearCurrentOrder);
    document.getElementById('st_menu_clear').addEventListener('click', (e) => { e.preventDefault(); clearCurrentOrder(); });
    document.getElementById('st_menu_held').addEventListener('click', (e) => { e.preventDefault(); $('#st_held_modal').modal('show'); });
    document.getElementById('st_menu_camera').addEventListener('click', (e) => { e.preventDefault(); openCameraModal(); });
    document.getElementById('st_menu_fullscreen').addEventListener('click', (e) => {
        e.preventDefault();
        if (!document.fullscreenElement) {
            document.documentElement.requestFullscreen().catch(() => {});
        } else {
            document.exitFullscreen().catch(() => {});
        }
    });
    document.getElementById('st_barcode_btn').addEventListener('click', () => {
        if (window.innerWidth < 768) {
            openCameraModal();
        } else {
            scanInput.focus();
            scanInput.select();
        }
    });
    $('#st_camera_modal').on('hidden.bs.modal', stopCameraScanner);

    document.getElementById('st_new_sale_btn').addEventListener('click', () => {
        setScreen('register');
        setMobilePane('catalog');
        clearFeedback();
        scanInput.focus();
    });

    async function retryFailedSales() {
        let entries;
        try { entries = await queueAll(); } catch (e) { return; }
        for (const entry of entries.filter(e => e.status === 'failed' && belongsToCurrentUser(e))) {
            entry.status = 'pending';
            entry.error = '';
            try { await queueUpdate(entry); } catch (e) {}
        }
        await syncPendingSales();
    }

    function clearEmployeeDeviceState() {
        try {
            localStorage.removeItem(LS_TABS_KEY);
            localStorage.removeItem(LS_BASKET_KEY);
            localStorage.removeItem(LS_HELD_KEY);
            localStorage.removeItem(LS_CATALOG_KEY);
        } catch (e) {}
    }

    document.addEventListener('click', (event) => {
        const link = event.target && event.target.closest ? event.target.closest('a[href*="home/logout"], #logout') : null;
        if (!link) return;
        if (pendingForMe > 0) {
            const ok = window.confirm('You have ' + pendingForMe + ' offline sale(s) not yet synced. They will stay on this device and sync next time this employee signs in. Log out now?');
            if (!ok) {
                event.preventDefault();
                event.stopPropagation();
                return;
            }
        }
        clearEmployeeDeviceState();
    }, true);

    document.getElementById('st_feedback_close').addEventListener('click', clearFeedback);
    document.getElementById('st_sync_btn').addEventListener('click', () => retryFailedSales());

    window.addEventListener('online', () => { updatePendingCount(); syncPendingSales(); });
    window.addEventListener('offline', () => {
        updatePendingCount();
        showFeedback('warning', 'You are offline. Sales will be saved locally.', 4000);
    });

    if ('serviceWorker' in navigator) {
        window.addEventListener('load', () => {
            navigator.serviceWorker.register(<?= json_encode(base_url('sw.js')) ?>, { scope: <?= json_encode(base_url()) ?> }).catch(() => {});
        });
    }

    // Initial render
    hydrateBasketTaxes();
    recomputeAndRender();
    persistCatalog();
    updatePendingCount();
    if (navigator.onLine) syncPendingSales();
})();
</script>

<?= view('partial/footer') ?>
