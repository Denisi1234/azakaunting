<?php
/**
 * @var string $controller_name
 * @var int    $employee_id
 * @var int    $stock_location
 * @var string $location_name
 * @var array  $categories
 * @var array  $payment_options
 * @var string $default_payment
 * @var bool   $has_open_shift
 * @var int    $active_shift_id
 * @var bool   $can_change_price
 * @var string $currency_symbol
 * @var bool   $currency_side
 * @var int    $decimals
 * @var bool   $tax_included
 * @var int    $tax_decimals
 * @var float  $default_tax_rate
 */
?>

<?= view('partial/header') ?>

<style>
#st_workspace {
    padding-bottom: 16px;
}
#st_cat_bar {
    display: flex;
    flex-wrap: nowrap;
    overflow-x: auto;
    gap: 5px;
    padding-bottom: 6px;
    margin-bottom: 8px;
}
#st_cat_bar .btn {
    flex: 0 0 auto;
    white-space: nowrap;
}
#st_product_grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(136px, 1fr));
    gap: 8px;
    max-height: calc(100vh - 265px);
    min-height: 360px;
    overflow-y: auto;
    padding: 2px;
}
.st-tile {
    margin-bottom: 0;
    cursor: pointer;
    user-select: none;
    transition: border-color 0.12s ease, box-shadow 0.12s ease, transform 0.06s ease;
}
.st-tile:hover {
    border-color: #2c3e50;
    box-shadow: 0 2px 8px rgba(0, 0, 0, 0.12);
}
.st-tile:active {
    transform: scale(0.97);
}
.st-tile .panel-body {
    padding: 8px;
}
.st-tile-img {
    height: 68px;
    background: #f5f5f5;
    border: 1px solid #e5e5e5;
    border-radius: 3px;
    display: flex;
    align-items: center;
    justify-content: center;
    overflow: hidden;
    font-size: 18px;
    font-weight: 700;
    color: #777;
    margin-bottom: 6px;
}
.st-tile-img img {
    width: 100%;
    height: 100%;
    object-fit: cover;
}
.st-tile-name {
    font-size: 12px;
    font-weight: 700;
    line-height: 1.25;
    min-height: 30px;
    overflow: hidden;
    display: -webkit-box;
    -webkit-line-clamp: 2;
    -webkit-box-orient: vertical;
    margin-bottom: 5px;
}
.st-tile-foot {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 4px;
}
.st-tile-price {
    font-size: 13px;
    font-weight: 700;
}
#st_basket_scroll {
    max-height: calc(100vh - 460px);
    min-height: 180px;
    overflow-y: auto;
}
#st_basket_table th,
#st_basket_table td {
    vertical-align: middle;
}
.st-qty-box {
    display: inline-flex;
    align-items: center;
    gap: 3px;
}
.st-qty-input {
    width: 44px !important;
    text-align: center;
    padding: 2px;
    height: 24px;
}
.st-price-input {
    width: 68px !important;
    text-align: right;
    padding: 2px 4px;
    height: 24px;
}
.st-summary-row {
    display: flex;
    justify-content: space-between;
    align-items: baseline;
    padding: 3px 0;
    font-size: 13px;
}
.st-summary-row.st-due {
    font-size: 19px;
    font-weight: 700;
    border-bottom: 1px solid #e5e5e5;
    padding-bottom: 6px;
    margin-bottom: 8px;
}
.st-cash-presets {
    display: flex;
    gap: 4px;
    flex-wrap: wrap;
    margin-top: 5px;
}
.st-cash-presets .btn {
    flex: 1 1 0;
}
.st-spinner {
    display: none;
    font-size: 12px;
    margin-left: 6px;
}
.st-spinner.active {
    display: inline-block;
}
#st_mobile_bar {
    display: none;
}
@media (min-width: 992px) {
    #st_workspace > .row {
        display: flex;
        align-items: stretch;
        height: calc(100vh - 115px);
        overflow: hidden;
    }
    #st_workspace > .row > .col-md-7,
    #st_workspace > .row > .col-md-5 {
        float: none;
        display: flex;
        flex-direction: column;
        height: 100%;
        min-height: 0;
    }
    #st_workspace > .row > .col-md-7 > .panel {
        flex: 1 1 auto;
        display: flex;
        flex-direction: column;
        min-height: 0;
        margin-bottom: 0 !important;
    }
    #st_workspace > .row > .col-md-7 > .panel > .panel-body {
        flex: 1 1 auto;
        display: flex;
        flex-direction: column;
        min-height: 0;
    }
    #st_product_grid {
        flex: 1 1 auto;
        max-height: none;
        min-height: 0;
        overflow-y: auto;
    }
    .st-right-sticky {
        flex: 1 1 auto;
        display: flex;
        flex-direction: column;
        min-height: 0;
        margin-bottom: 0 !important;
        overflow: hidden;
    }
    .st-right-sticky > .panel-heading,
    .st-right-sticky > .panel-footer {
        flex-shrink: 0;
    }
    .st-right-sticky #st_basket_scroll {
        flex: 1 1 auto;
        max-height: none;
        min-height: 120px;
        overflow-y: auto;
    }
}
@media (max-width: 767px) {
    #st_workspace {
        padding-bottom: 92px;
    }
    .st-mobile-nav {
        display: flex;
        gap: 6px;
        margin-bottom: 10px;
        background: #e2e8f0;
        padding: 4px;
        border-radius: 8px;
    }
    .st-mobile-tab-btn {
        flex: 1 1 0;
        font-weight: 600;
        padding: 8px 10px;
        border: none;
        background: transparent;
        border-radius: 6px;
        color: #475569;
        display: flex;
        align-items: center;
        justify-content: center;
        gap: 6px;
        font-size: 13px;
    }
    .st-mobile-tab-btn.active {
        background: #ffffff;
        color: #1d4ed8;
        box-shadow: 0 1px 3px rgba(0, 0, 0, 0.1);
    }
    .st-mobile-tab-btn .badge {
        background: #1d4ed8;
        color: #ffffff;
        font-size: 11px;
        padding: 2px 6px;
    }
    #st_workspace.mobile-view-catalog .col-md-5 {
        display: none !important;
    }
    #st_workspace.mobile-view-catalog .col-md-7 {
        display: block !important;
    }
    #st_workspace.mobile-view-ticket .col-md-7 {
        display: none !important;
    }
    #st_workspace.mobile-view-ticket .col-md-5 {
        display: block !important;
    }
    #st_workspace.mobile-view-ticket #st_mobile_bar {
        display: none !important;
    }
    #st_product_grid {
        grid-template-columns: repeat(auto-fill, minmax(100px, 1fr)) !important;
        gap: 6px !important;
        max-height: calc(100vh - 240px) !important;
        min-height: 280px !important;
    }
    .st-tile-img {
        height: 54px !important;
    }
    .st-tile-name {
        font-size: 11px !important;
        min-height: 26px !important;
        line-height: 1.2 !important;
    }
    .st-tile-price {
        font-size: 12px !important;
    }
    .st-qty-input {
        width: 38px !important;
        height: 32px !important;
        font-size: 15px !important;
    }
    .st-qty-box button {
        min-width: 32px !important;
        min-height: 32px !important;
        font-size: 16px !important;
        padding: 0 !important;
    }
    .st-cash-presets {
        display: flex;
        gap: 4px;
        flex-wrap: wrap;
    }
    .st-cash-presets .btn {
        min-height: 38px !important;
        font-size: 13px !important;
        font-weight: 600 !important;
        flex: 1 0 54px !important;
    }
    #st_mobile_bar {
        display: flex;
        position: fixed;
        left: 0;
        right: 0;
        bottom: 0;
        z-index: 1040;
        background: #ffffff;
        border-top: 2px solid #e2e8f0;
        padding: 10px 14px;
        align-items: center;
        justify-content: space-between;
        gap: 10px;
        box-shadow: 0 -3px 12px rgba(15, 23, 42, 0.1);
    }
}
@media (min-width: 768px) {
    .st-mobile-nav,
    #st_mobile_back_btn {
        display: none !important;
    }
}
</style>

<div id="st_workspace" class="mobile-view-catalog">
    <!-- Mobile Segmented Navigation (<768px) -->
    <div class="st-mobile-nav" id="st_mobile_nav">
        <button type="button" class="btn btn-default st-mobile-tab-btn active" id="st_tab_catalog">
            <span class="glyphicon glyphicon-th"></span> Catalog
        </button>
        <button type="button" class="btn btn-default st-mobile-tab-btn" id="st_tab_ticket">
            <span class="glyphicon glyphicon-shopping-cart"></span> Ticket (<span id="st_mobile_badge">0</span>)
        </button>
    </div>
    <?php if (! $has_open_shift) : ?>
        <div class="alert alert-dismissible alert-warning" style="margin-bottom: 10px;">
            <?= esc(lang('Sales.shift_required')) ?>
            <?= anchor('register_shifts', 'Open Shift', ['class' => 'btn btn-warning btn-xs', 'style' => 'margin-left: 8px;']) ?>
        </div>
    <?php endif; ?>

    <div id="st_feedback" class="alert alert-dismissible" style="display: none; margin-bottom: 10px;">
        <span id="st_feedback_text"></span>
    </div>

    <div id="st_offline_bar" class="alert" style="display: none; margin-bottom: 10px; padding: 8px 12px;">
        <span class="glyphicon glyphicon-cloud" aria-hidden="true"></span>
        <span id="st_offline_text" style="margin-left: 4px;"></span>
        <button type="button" id="st_sync_btn" class="btn btn-primary btn-xs" style="margin-left: 8px;">Sync now</button>
    </div>

    <div class="row">
        <!-- LEFT SIDE (SambaPOS style): All Store Products + Scan/Search + Categories -->
        <div class="col-md-7">
            <div class="panel panel-default" style="margin-bottom: 10px;">
                <div class="panel-body" style="padding: 10px 12px;">
                    <div class="input-group" style="margin-bottom: 8px;">
                        <span class="input-group-addon"><span class="glyphicon glyphicon-barcode"></span></span>
                        <input type="text" id="st_scan_input" class="form-control" placeholder="Scan barcode or search product" autocomplete="off" autofocus>
                    </div>

                    <div id="st_cat_bar">
                        <button type="button" class="btn btn-primary btn-xs" data-category="all">All Products</button>
                        <?php foreach ($categories as $category) : ?>
                            <button type="button" class="btn btn-default btn-xs" data-category="<?= esc($category) ?>"><?= esc($category) ?></button>
                        <?php endforeach; ?>
                        <span id="st_scan_spinner" class="st-spinner text-info"><span class="glyphicon glyphicon-refresh"></span></span>
                    </div>

                    <div id="st_product_grid">
                        <div class="text-muted text-center" style="grid-column: 1 / -1; padding: 36px;">Loading store products...</div>
                    </div>
                </div>
            </div>
        </div>

        <!-- RIGHT SIDE: Live Ticket / Basket + Checkout & Pay -->
        <div class="col-md-5">
            <div class="panel panel-default st-right-sticky" style="margin-bottom: 10px;">
                <div class="panel-heading" style="display: flex; justify-content: space-between; align-items: center; padding: 8px 12px;">
                    <div style="display: flex; align-items: center; gap: 8px;">
                        <button type="button" class="btn btn-default btn-xs visible-xs visible-sm" id="st_mobile_back_btn" title="Back to product catalog">
                            <span class="glyphicon glyphicon-arrow-left"></span> Catalog
                        </button>
                        <strong>Ticket (<span id="st_basket_count">0</span>)</strong>
                    </div>
                    <div>
                        <button type="button" id="st_hold_btn" class="btn btn-default btn-xs" disabled>
                            <span class="glyphicon glyphicon-pause"></span> Hold
                        </button>
                        <button type="button" id="st_resume_btn" class="btn btn-default btn-xs" data-toggle="modal" data-target="#st_held_modal">
                            <span class="glyphicon glyphicon-play"></span> Resume (<span id="st_held_count">0</span>)
                        </button>
                        <button type="button" id="st_clear_btn" class="btn btn-danger btn-xs" disabled>
                            <span class="glyphicon glyphicon-trash"></span>
                        </button>
                        <span id="st_basket_spinner" class="st-spinner text-muted"><span class="glyphicon glyphicon-refresh"></span></span>
                    </div>
                </div>

                <div id="st_basket_scroll">
                    <table class="table table-striped table-hover table-condensed" id="st_basket_table" style="margin-bottom: 0;">
                        <thead>
                            <tr>
                                <th>Item</th>
                                <th class="text-center" style="width: 104px;">Qty</th>
                                <th class="text-right" style="width: 78px;">Price</th>
                                <th class="text-right" style="width: 80px;">Total</th>
                                <th style="width: 26px;"></th>
                            </tr>
                        </thead>
                        <tbody id="st_basket_body">
                            <tr>
                                <td colspan="5" class="text-center text-muted" style="padding: 32px 10px;">
                                    Tap any product on the left or scan a barcode.
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <div class="panel-footer">
                    <div class="st-summary-row">
                        <span class="text-muted">Subtotal</span>
                        <strong id="st_subtotal">0.00</strong>
                    </div>
                    <div class="st-summary-row" id="st_tax_row">
                        <span class="text-muted" id="st_tax_label">Tax</span>
                        <strong id="st_tax_total">0.00</strong>
                    </div>
                    <div class="st-summary-row st-due">
                        <span>Amount Due</span>
                        <span id="st_amount_due" class="text-primary">0.00</span>
                    </div>

                    <div class="row" style="margin-bottom: 8px;">
                        <div class="col-xs-6">
                            <label for="st_payment_type" class="small" style="margin-bottom: 2px;">Payment</label>
                            <select id="st_payment_type" class="form-control input-sm">
                                <?php foreach ($payment_options as $payKey => $payLabel) : ?>
                                    <option value="<?= esc($payKey) ?>"<?= $payKey === $default_payment ? ' selected' : '' ?>><?= esc($payLabel) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-xs-6">
                            <label for="st_amount_received" class="small" style="margin-bottom: 2px;">Received</label>
                            <input type="number" step="0.01" min="0" id="st_amount_received" class="form-control input-sm" placeholder="Exact">
                        </div>
                    </div>

                    <div class="st-cash-presets" id="st_cash_presets" style="margin-bottom: 8px;">
                        <button type="button" class="btn btn-default btn-xs" data-exact="1">Exact</button>
                        <button type="button" class="btn btn-default btn-xs" data-add="10">+10</button>
                        <button type="button" class="btn btn-default btn-xs" data-add="20">+20</button>
                        <button type="button" class="btn btn-default btn-xs" data-add="50">+50</button>
                        <button type="button" class="btn btn-default btn-xs" data-add="100">+100</button>
                    </div>

                    <div class="st-summary-row">
                        <span class="text-muted">Remaining</span>
                        <strong id="st_remaining">0.00</strong>
                    </div>
                    <div class="st-summary-row" style="margin-bottom: 10px;">
                        <span class="text-muted">Change</span>
                        <strong id="st_change" class="text-success">0.00</strong>
                    </div>

                    <button type="button" id="st_pay_btn" class="btn btn-success btn-lg btn-block" disabled>
                        <span class="glyphicon glyphicon-ok"></span> Pay
                        <span id="st_pay_spinner" class="st-spinner"><span class="glyphicon glyphicon-refresh"></span></span>
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Sticky Phone Bar -->
<div id="st_mobile_bar">
    <div id="st_mobile_bar_info" role="button" tabindex="0" title="View Ticket details" style="cursor: pointer; min-width: 0;">
        <small class="text-muted" style="display: block; line-height: 1.1;"><span id="st_mobile_bar_count">0</span> items &middot; Tap to View</small>
        <strong id="st_mobile_total" style="font-size: 18px; color: #1d4ed8;">0.00</strong>
    </div>
    <div style="display: flex; gap: 6px; align-items: center; flex-shrink: 0;">
        <button type="button" id="st_mobile_view_btn" class="btn btn-default btn-sm">
            <span class="glyphicon glyphicon-list-alt"></span> Ticket
        </button>
        <button type="button" id="st_mobile_pay_btn" class="btn btn-success btn-sm" disabled>
            <span class="glyphicon glyphicon-ok"></span> Pay
        </button>
    </div>
</div>

<!-- Held Sales Modal -->
<div class="modal fade" id="st_held_modal" tabindex="-1" role="dialog">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <button type="button" class="close" data-dismiss="modal"><span>&times;</span></button>
                <h4 class="modal-title">Held Sales</h4>
            </div>
            <div class="modal-body" id="st_held_list">
                <p class="text-muted">No held sales.</p>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-default btn-sm" data-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>

<!-- Receipt Completion Modal -->
<div class="modal fade" id="st_receipt_modal" tabindex="-1" role="dialog" data-backdrop="static">
    <div class="modal-dialog modal-sm" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h4 class="modal-title text-success"><span class="glyphicon glyphicon-ok-circle"></span> Sale Complete</h4>
            </div>
            <div class="modal-body" id="st_receipt_body"></div>
            <div class="modal-footer">
                <a id="st_receipt_print_link" href="#" target="_blank" class="btn btn-default btn-sm">
                    <span class="glyphicon glyphicon-print"></span> Print Receipt
                </a>
                <button type="button" id="st_new_sale_btn" class="btn btn-primary btn-sm">New Sale</button>
            </div>
        </div>
    </div>
</div>

<script>
(function() {
    const urls = {
        products:   <?= json_encode(site_url('sales_terminal/quickItems')) ?>,
        basket:     <?= json_encode(site_url('sales_terminal/basket')) ?>,
        add:        <?= json_encode(site_url('sales_terminal/add')) ?>,
        updateItem: <?= json_encode(site_url('sales_terminal/updateItem')) ?>,
        removeItem: <?= json_encode(site_url('sales_terminal/removeItem')) ?>,
        clear:      <?= json_encode(site_url('sales_terminal/clear')) ?>,
        hold:       <?= json_encode(site_url('sales_terminal/hold')) ?>,
        resume:     <?= json_encode(site_url('sales_terminal/resume')) ?>,
        checkout:   <?= json_encode(site_url('sales_terminal/checkout')) ?>,
        csrf:       <?= json_encode(site_url('sales_terminal/csrf')) ?>,
        qrLib:      <?= json_encode(base_url('js/html5-qrcode.min.js')) ?>
    };

    const csrfName       = <?= json_encode(csrf_token()) ?>;
    let csrfHash         = <?= json_encode(csrf_hash()) ?>;
    const canChangePrice = <?= json_encode($can_change_price) ?>;
    const currencySym    = <?= json_encode($currency_symbol) ?>;
    const currencySide   = <?= json_encode($currency_side) ?>;
    const decimals       = <?= (int) $decimals ?>;
    const stockLocationId = <?= (int) $stock_location ?>;
    const activeShiftId   = <?= (int) ($active_shift_id ?? 0) ?>;
    const taxIncluded     = <?= json_encode((bool) ($tax_included ?? false)) ?>;
    const taxDecimals     = <?= (int) ($tax_decimals ?? 2) ?>;
    const defaultTaxRate  = <?= json_encode((float) ($default_tax_rate ?? 18.0)) ?>;

    const employeeId     = <?= (int) ($employee_id ?? 0) ?>;
    const LS_BASKET_KEY  = 'azakaunting_st_basket_v2_' + employeeId;
    const LS_HELD_KEY    = 'azakaunting_st_held_v2_' + employeeId;
    const LS_CATALOG_KEY = 'azakaunting_st_catalog_v1';
    const QUEUE_DB_NAME  = 'azakaunting_pos';
    const QUEUE_STORE    = 'pending_sales';
    const PAGE_CACHE_NAME = 'azakaunting-pos-v1-pages';

    let catalogProducts  = <?= json_encode($initial_products ?? []) ?>;
    let syncing          = false;
    let pendingForMe     = 0;
    let state            = { basket: [], held_sales: [], subtotal: 0, tax_total: 0, tax_groups: [], total: 0, item_count: 0 };
    let selectedCategory = 'all';
    let isPaying         = false;
    let currentRequestToken = '';
    let cameraScanner    = null;
    let cameraLocked     = false;
    let toastTimer       = null;

    try {
        const savedBasket  = JSON.parse(localStorage.getItem(LS_BASKET_KEY) || '[]');
        const savedHeld    = JSON.parse(localStorage.getItem(LS_HELD_KEY) || '[]');
        const savedCatalog = JSON.parse(localStorage.getItem(LS_CATALOG_KEY) || '[]');
        if (Array.isArray(savedBasket)) state.basket = savedBasket;
        if (Array.isArray(savedHeld)) state.held_sales = savedHeld;
        if ((!Array.isArray(catalogProducts) || catalogProducts.length === 0) && Array.isArray(savedCatalog)) {
            catalogProducts = savedCatalog;
        }
    } catch (e) {}

    const scanInput      = document.getElementById('st_scan_input');
    const productGrid    = document.getElementById('st_product_grid');
    const scanSpinner    = document.getElementById('st_scan_spinner');
    const basketSpinner  = document.getElementById('st_basket_spinner');
    const paySpinner     = document.getElementById('st_pay_spinner');
    const basketBody     = document.getElementById('st_basket_body');
    const basketCountEl  = document.getElementById('st_basket_count');
    const heldCountEl    = document.getElementById('st_held_count');
    const heldListEl     = document.getElementById('st_held_list');
    const subtotalEl     = document.getElementById('st_subtotal');
    const taxLabelEl     = document.getElementById('st_tax_label');
    const taxTotalEl     = document.getElementById('st_tax_total');
    const amountDueEl    = document.getElementById('st_amount_due');
    const mobileTotalEl  = document.getElementById('st_mobile_total');
    const paymentTypeEl  = document.getElementById('st_payment_type');
    const receivedInput  = document.getElementById('st_amount_received');
    const remainingEl    = document.getElementById('st_remaining');
    const changeEl       = document.getElementById('st_change');
    const payBtn         = document.getElementById('st_pay_btn');
    const mobilePayBtn   = document.getElementById('st_mobile_pay_btn');
    const holdBtn        = document.getElementById('st_hold_btn');
    const clearBtn       = document.getElementById('st_clear_btn');
    const feedbackEl     = document.getElementById('st_feedback');
    const feedbackTextEl = document.getElementById('st_feedback_text');
    const stWorkspace    = document.getElementById('st_workspace');
    const mobileBadgeEl  = document.getElementById('st_mobile_badge');
    const mobileBarCountEl = document.getElementById('st_mobile_bar_count');
    const tabCatalogBtn  = document.getElementById('st_tab_catalog');
    const tabTicketBtn   = document.getElementById('st_tab_ticket');
    const mobileBackBtn  = document.getElementById('st_mobile_back_btn');
    const mobileViewBtn  = document.getElementById('st_mobile_view_btn');
    const mobileBarInfo  = document.getElementById('st_mobile_bar_info');

    function setMobileView(view) {
        if (!stWorkspace) return;
        if (view === 'ticket') {
            stWorkspace.classList.remove('mobile-view-catalog');
            stWorkspace.classList.add('mobile-view-ticket');
            if (tabTicketBtn) tabTicketBtn.classList.add('active');
            if (tabCatalogBtn) tabCatalogBtn.classList.remove('active');
            window.scrollTo({ top: 0, behavior: 'smooth' });
        } else {
            stWorkspace.classList.remove('mobile-view-ticket');
            stWorkspace.classList.add('mobile-view-catalog');
            if (tabCatalogBtn) tabCatalogBtn.classList.add('active');
            if (tabTicketBtn) tabTicketBtn.classList.remove('active');
        }
    }

    if (tabCatalogBtn) tabCatalogBtn.addEventListener('click', () => setMobileView('catalog'));
    if (tabTicketBtn) tabTicketBtn.addEventListener('click', () => setMobileView('ticket'));
    if (mobileBackBtn) mobileBackBtn.addEventListener('click', () => setMobileView('catalog'));
    if (mobileViewBtn) mobileViewBtn.addEventListener('click', () => setMobileView('ticket'));
    if (mobileBarInfo) mobileBarInfo.addEventListener('click', () => setMobileView('ticket'));

    function formatMoney(v) {
        const n = Number(v || 0).toFixed(decimals);
        const sym = String(currencySym || 'TZS').trim();
        if (currencySide) {
            return n + ' ' + sym;
        }
        return /[A-Za-z]$/.test(sym) ? sym + ' ' + n : sym + n;
    }

    function esc(s) {
        const d = document.createElement('div');
        d.textContent = s == null ? '' : String(s);
        return d.innerHTML;
    }

    function showFeedback(type, msg, autoHideMs) {
        clearTimeout(toastTimer);
        feedbackEl.className = 'alert alert-dismissible alert-' + type;
        feedbackEl.style.display = 'block';
        feedbackTextEl.textContent = msg;
        if (autoHideMs) {
            toastTimer = setTimeout(() => { feedbackEl.style.display = 'none'; }, autoHideMs);
        }
    }

    function clearFeedback() {
        feedbackEl.style.display = 'none';
    }

    function newToken() {
        return 'st_' + Date.now() + '_' + Math.random().toString(36).slice(2, 10);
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
        } catch (e) {
            data = null;
        }

        if (!data) {
            const err = new Error('Session expired. Please sign in again.');
            err.auth = true;
            throw err;
        }

        if (!response.ok || !data.success) {
            const err = new Error(data.message || 'Action failed.');
            err.status = response.status;
            err.subtotal = data.subtotal;
            err.taxTotal = data.tax_total;
            err.amountDue = data.amount_due;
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

        let data = null;
        try {
            data = await response.json();
        } catch (e) {
            data = null;
        }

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
            if (!('indexedDB' in window)) {
                reject(new Error('Offline storage is unavailable.'));
                return;
            }

            const request = indexedDB.open(QUEUE_DB_NAME, 1);

            request.onupgradeneeded = () => {
                const db = request.result;
                if (!db.objectStoreNames.contains(QUEUE_STORE)) {
                    db.createObjectStore(QUEUE_STORE, { keyPath: 'id' });
                }
            };
            request.onsuccess = () => resolve(request.result);
            request.onerror = () => reject(request.error || new Error('Offline storage is unavailable.'));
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

    async function queueUpdate(entry) {
        const db = await openQueueDb();
        return new Promise((resolve, reject) => {
            const tx = db.transaction(QUEUE_STORE, 'readwrite');
            tx.objectStore(QUEUE_STORE).put(entry);
            tx.oncomplete = () => resolve(true);
            tx.onerror = () => reject(tx.error || new Error('Offline storage failed.'));
        });
    }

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
            const request = tx.objectStore(QUEUE_STORE).getAll();
            request.onsuccess = () => resolve(Array.isArray(request.result) ? request.result : []);
            request.onerror = () => reject(request.error || new Error('Offline storage failed.'));
        });
    }

    function belongsToCurrentUser(entry) {
        return typeof entry.employee_id === 'undefined' || Number(entry.employee_id) === employeeId;
    }

    function setOfflineBar(kind, text, showSync) {
        const bar = document.getElementById('st_offline_bar');
        const textEl = document.getElementById('st_offline_text');
        const syncBtn = document.getElementById('st_sync_btn');

        if (!text) {
            bar.style.display = 'none';
            return;
        }

        bar.className = 'alert alert-' + kind;
        bar.style.display = 'block';
        textEl.textContent = text;
        syncBtn.style.display = showSync === false ? 'none' : 'inline-block';
        syncBtn.disabled = syncing || !navigator.onLine;
    }

    async function updatePendingCount() {
        let entries;
        try {
            entries = await queueAll();
        } catch (e) {
            return;
        }

        const mine = entries.filter(belongsToCurrentUser);
        pendingForMe = mine.filter(e => e.status !== 'failed').length;
        const failed = mine.filter(e => e.status === 'failed').length;
        const others = entries.filter(e => !belongsToCurrentUser(e)).length;

        const failedText = failed > 0 ? ', ' + failed + ' need attention' : '';
        const othersText = others > 0 ? ' · ' + others + ' sale(s) for another employee' : '';

        if (!navigator.onLine) {
            const pendingText = pendingForMe > 0 ? pendingForMe + ' sale(s) pending sync' : 'sales will be saved locally';
            setOfflineBar('warning', 'Offline — ' + pendingText + failedText + othersText);
            return;
        }

        if (pendingForMe > 0) {
            setOfflineBar('info', pendingForMe + ' offline sale(s) pending sync' + failedText + othersText);
            return;
        }

        if (failed > 0) {
            setOfflineBar('danger', failed + ' offline sale(s) need attention. Tap Sync now to retry.' + othersText);
            return;
        }

        if (others > 0) {
            setOfflineBar('info', others + ' offline sale(s) belong to another employee and will sync when they sign in.', false);
            return;
        }

        setOfflineBar('info', '');
    }

    function newUuid() {
        if (window.crypto && typeof window.crypto.randomUUID === 'function') {
            return window.crypto.randomUUID();
        }

        return 'sale-' + Date.now() + '-' + Math.random().toString(36).slice(2, 12);
    }

    function persistCatalog() {
        try {
            localStorage.setItem(LS_CATALOG_KEY, JSON.stringify(catalogProducts));
        } catch (e) {}
    }

    function persistLocal() {
        try {
            localStorage.setItem(LS_BASKET_KEY, JSON.stringify(state.basket));
            localStorage.setItem(LS_HELD_KEY, JSON.stringify(state.held_sales));
        } catch (e) {}
    }

    function roundHalfUp(value, prec) {
        const p = Math.max(0, Number(prec || 0));
        const factor = Math.pow(10, p);
        const num = Number(value || 0);
        return Math.round((num + Number.EPSILON) * factor) / factor;
    }

    function getDefaultTaxes() {
        return defaultTaxRate > 0
            ? [{
                name: 'VAT:' + defaultTaxRate + '%',
                percent: defaultTaxRate,
                tax_type: taxIncluded ? '0' : '1',
                cascade_sequence: 0
            }]
            : [];
    }

    function hydrateBasketTaxes() {
        state.basket.forEach(line => {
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
            const lineTotal = roundHalfUp(qty * unitPrice, decimals);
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

                const groupKey = taxType + '|' + percent + '|' + name;
                const existing = taxGroupMap.get(groupKey) || {
                    name: name,
                    percent: percent,
                    tax_type: taxType,
                    amount: 0
                };
                existing.amount += taxAmt;
                taxGroupMap.set(groupKey, existing);
            });
        });

        const groupPrecision = taxIncluded ? taxDecimals : decimals;
        const groups = [];
        let excludedTax = 0;
        let includedTax = 0;

        taxGroupMap.forEach(group => {
            const rounded = roundHalfUp(group.amount, groupPrecision);
            if (group.tax_type === '0') {
                includedTax += rounded;
            } else {
                excludedTax += rounded;
            }
            if (rounded !== 0 || group.percent > 0) {
                groups.push({
                    name: group.name,
                    percent: group.percent,
                    tax_type: group.tax_type,
                    amount: rounded
                });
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

    function recomputeAndRender() {
        const summary = computeBasketSummary(state.basket);
        state.item_count = summary.item_count;
        state.subtotal = summary.subtotal;
        state.tax_total = summary.tax_total;
        state.tax_groups = summary.tax_groups;
        state.total = summary.total;
        persistLocal();
        renderState(state);
    }

    function renderProductList(items) {
        if (!Array.isArray(items) || items.length === 0) {
            productGrid.innerHTML = '<div class="text-muted text-center" style="grid-column: 1 / -1; padding: 36px;">No products found.</div>';
            return;
        }
        productGrid.innerHTML = items.map(p => {
            const initials = (p.name || '?').trim().slice(0, 2).toUpperCase();
            const imgHtml = p.image_url
                ? '<img src="' + esc(p.image_url) + '" alt="' + esc(p.name) + '">'
                : '<span>' + esc(initials) + '</span>';
            const isOut = String(p.stock_type ?? '0') === '0' && Number(p.stock_quantity) <= 0;
            const stockCls = isOut || p.stock_quantity <= 5 ? 'label-danger' : 'label-default';
            const stockText = isOut ? 'Out of Stock' : Number(p.stock_quantity).toFixed(0);
            return '<div class="panel panel-default st-tile' + (isOut ? ' st-tile-out' : '') + '" data-tile-id="' + p.item_id + '"' + (isOut ? ' style="opacity:0.55;cursor:not-allowed;"' : '') + '>' +
                '<div class="panel-body">' +
                    '<div class="st-tile-img">' + imgHtml + '</div>' +
                    '<div class="st-tile-name" title="' + esc(p.name) + '">' + esc(p.name) + '</div>' +
                    '<div class="st-tile-foot">' +
                        '<span class="st-tile-price text-success">' + esc(formatMoney(p.unit_price)) + '</span>' +
                        '<span class="label ' + stockCls + '">' + stockText + '</span>' +
                    '</div>' +
                '</div>' +
            '</div>';
        }).join('');
    }

    function filterProductsLocal() {
        const q = scanInput.value.trim().toLowerCase();
        const filtered = catalogProducts.filter(p => {
            if (selectedCategory !== 'all' && (p.category || '') !== selectedCategory) return false;
            if (q !== '') {
                const name = (p.name || '').toLowerCase();
                const num  = (p.item_number || '').toLowerCase();
                const cat  = (p.category || '').toLowerCase();
                return name.includes(q) || num.includes(q) || cat.includes(q);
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
                    filterProductsLocal();
                    hydrateBasketTaxes();
                    recomputeAndRender();
                }
            })
            .catch(() => {});
    }

    function updateTotalsUI() {
        const due = Number(state.total || 0);
        const subtotal = Number(state.subtotal || 0);
        const taxTotal = Number(state.tax_total || 0);
        const taxGroups = Array.isArray(state.tax_groups) ? state.tax_groups : [];
        const rawRec = receivedInput.value.trim();
        const rec = rawRec === '' ? due : Number(rawRec || 0);
        const remaining = Math.max(0, due - rec);
        const change = Math.max(0, rec - due);

        let taxLabel = taxIncluded ? 'Tax (incl.)' : 'Tax';
        if (taxGroups.length === 1) {
            const g = taxGroups[0];
            taxLabel = g.name + (g.tax_type === '0' ? ' (incl.)' : '');
        } else if (taxGroups.length > 1) {
            taxLabel = taxGroups.every(g => g.tax_type === '0') ? 'Tax (incl.)' : 'Tax';
        }

        subtotalEl.textContent = formatMoney(subtotal);
        taxLabelEl.textContent = taxLabel;
        taxTotalEl.textContent = formatMoney(taxTotal);
        amountDueEl.textContent = formatMoney(due);
        mobileTotalEl.textContent = formatMoney(due);
        remainingEl.textContent = formatMoney(remaining);
        changeEl.textContent = formatMoney(change);

        const canPay = state.basket.length > 0 && !isPaying && (rawRec === '' || rec + 0.001 >= due);
        payBtn.disabled = !canPay;
        mobilePayBtn.disabled = !canPay;
    }

    function renderState(data) {
        state.basket = Array.isArray(data.basket) ? data.basket : [];
        state.held_sales = Array.isArray(data.held_sales) ? data.held_sales : [];
        state.subtotal = Number(data.subtotal || 0);
        state.tax_total = Number(data.tax_total || 0);
        state.tax_groups = Array.isArray(data.tax_groups) ? data.tax_groups : state.tax_groups;
        state.total = Number(data.total || 0);
        state.item_count = Number(data.item_count || 0);

        basketCountEl.textContent = state.item_count;
        if (mobileBadgeEl) mobileBadgeEl.textContent = state.item_count;
        if (mobileBarCountEl) mobileBarCountEl.textContent = state.item_count;
        heldCountEl.textContent = state.held_sales.length;
        holdBtn.disabled = state.basket.length === 0;
        clearBtn.disabled = state.basket.length === 0;

        if (state.basket.length === 0) {
            basketBody.innerHTML = '<tr><td colspan="5" class="text-center text-muted" style="padding: 32px 10px;">Tap any product on the left or scan a barcode.</td></tr>';
            receivedInput.value = '';
        } else {
            basketBody.innerHTML = state.basket.map(line => {
                const lineTotal = Number(line.unit_price) * Number(line.quantity);
                const priceCell = canChangePrice
                    ? '<input type="number" step="0.01" min="0" class="form-control input-sm st-price-input" data-price-id="' + line.item_id + '" value="' + Number(line.unit_price).toFixed(decimals) + '">'
                    : esc(formatMoney(line.unit_price));

                return '<tr>' +
                    '<td><strong>' + esc(line.name) + '</strong>' +
                        (line.item_number ? '<br><small class="text-muted">' + esc(line.item_number) + '</small>' : '') +
                    '</td>' +
                    '<td class="text-center">' +
                        '<div class="st-qty-box">' +
                            '<button type="button" class="btn btn-default btn-xs" data-dec="' + line.item_id + '">&minus;</button>' +
                            '<input type="number" step="1" min="1" class="form-control input-sm st-qty-input" data-qty-id="' + line.item_id + '" value="' + line.quantity + '">' +
                            '<button type="button" class="btn btn-default btn-xs" data-inc="' + line.item_id + '">+</button>' +
                        '</div>' +
                    '</td>' +
                    '<td class="text-right">' + priceCell + '</td>' +
                    '<td class="text-right"><strong>' + esc(formatMoney(lineTotal)) + '</strong></td>' +
                    '<td class="text-right">' +
                        '<button type="button" class="btn btn-link btn-xs text-danger" data-rem="' + line.item_id + '" title="Remove" style="padding: 0;"><span class="glyphicon glyphicon-trash"></span></button>' +
                    '</td>' +
                '</tr>';
            }).join('');
        }

        if (state.held_sales.length === 0) {
            heldListEl.innerHTML = '<p class="text-muted">No held sales.</p>';
        } else {
            heldListEl.innerHTML = '<table class="table table-condensed table-striped"><tbody>' +
                state.held_sales.map(h =>
                    '<tr>' +
                        '<td><strong>' + esc(h.label) + '</strong><br><small class="text-muted">' + h.item_count + ' items · ' + esc(formatMoney(h.total)) + '</small></td>' +
                        '<td class="text-right"><button type="button" class="btn btn-primary btn-xs" data-resume="' + esc(h.id) + '">Resume</button></td>' +
                    '</tr>'
                ).join('') + '</tbody></table>';
        }

        updateTotalsUI();
    }

    function addProductLocal(product, qtyToAdd) {
        const isStocked = String(product.stock_type ?? '0') === '0';
        const available = Number(product.stock_quantity || 0);
        if (isStocked && available <= 0) {
            showFeedback('danger', 'Out of stock: ' + product.name, 2500);
            return;
        }
        const existing = state.basket.find(l => Number(l.item_id) === Number(product.item_id));
        const newQty = (existing ? Number(existing.quantity) : 0) + Number(qtyToAdd || 1);
        if (isStocked && newQty > available) {
            showFeedback('danger', 'Only ' + available + ' in stock for ' + product.name, 2500);
            return;
        }
        if (existing) {
            existing.quantity = newQty;
            existing.stock_quantity = available;
            existing.taxes = Array.isArray(product.taxes) ? product.taxes : getDefaultTaxes();
        } else {
            state.basket.push({
                item_id: Number(product.item_id),
                item_number: String(product.item_number || ''),
                name: String(product.name || ''),
                unit_price: Number(product.unit_price || 0),
                quantity: newQty,
                stock_quantity: available,
                stock_type: String(product.stock_type ?? '0'),
                taxes: Array.isArray(product.taxes) ? product.taxes : getDefaultTaxes()
            });
        }
        recomputeAndRender();
        showFeedback('success', 'Added: ' + product.name + ' (x' + newQty + ')', 1400);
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
            showFeedback('danger', 'Unknown barcode or product: ' + code, 3000);
            scanInput.select();
            scanInput.focus();
            return Promise.resolve();
        }
        return Promise.resolve();
    }

    function updateLine(itemId, patch) {
        const line = state.basket.find(l => Number(l.item_id) === Number(itemId));
        if (!line) return;
        if (patch.quantity !== undefined) {
            const qty = Number(patch.quantity);
            if (qty <= 0) {
                state.basket = state.basket.filter(l => Number(l.item_id) !== Number(itemId));
                recomputeAndRender();
                return;
            }
            const isStocked = String(line.stock_type ?? '0') === '0';
            const available = Number(line.stock_quantity || 0);
            if (isStocked && qty > available) {
                showFeedback('danger', 'Only ' + available + ' in stock for ' + line.name, 2500);
                recomputeAndRender();
                return;
            }
            line.quantity = qty;
        }
        if (patch.unit_price !== undefined && canChangePrice && Number(patch.unit_price) >= 0) {
            line.unit_price = Number(patch.unit_price);
        }
        recomputeAndRender();
    }

    function showSaleReceipt(data, offline) {
        const titleEl = document.querySelector('#st_receipt_modal .modal-title');
        const printLink = document.getElementById('st_receipt_print_link');

        titleEl.className = 'modal-title ' + (offline ? 'text-warning' : 'text-success');
        titleEl.innerHTML = offline
            ? '<span class="glyphicon glyphicon-warning-sign"></span> Sale Saved Offline'
            : '<span class="glyphicon glyphicon-ok-circle"></span> Sale Complete';

        document.getElementById('st_receipt_body').innerHTML =
            '<p><strong>Sale:</strong> ' + esc(data.sale_code) + '</p>' +
            (typeof data.subtotal === 'number' ? '<p><strong>Subtotal:</strong> ' + esc(formatMoney(data.subtotal)) + '</p>' : '') +
            (typeof data.tax_total === 'number' ? '<p><strong>Tax:</strong> ' + esc(formatMoney(data.tax_total)) + '</p>' : '') +
            '<p><strong>Total:</strong> ' + esc(formatMoney(data.total)) + '</p>' +
            '<p><strong>Received:</strong> ' + esc(formatMoney(data.amount_received)) + '</p>' +
            '<p><strong>Change:</strong> <span class="text-success">' + esc(formatMoney(data.change)) + '</span></p>' +
            (offline ? '<p class="text-warning"><small>This sale is stored on this device and will sync automatically once the connection returns.</small></p>' : '');

        if (offline) {
            printLink.style.display = 'none';
            printLink.href = '#';
        } else {
            printLink.style.display = '';
            printLink.href = data.receipt_url || '#';
        }

        $('#st_receipt_modal').modal('show');
    }

    async function enqueueOfflineSale(payload, totals, received, change) {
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

        try {
            await queueAdd(entry);
        } catch (e) {
            showFeedback('danger', 'Could not save this sale offline. Keep this tab open and reconnect.', 0);
            return false;
        }

        currentRequestToken = '';
        state.basket = [];
        recomputeAndRender();
        await updatePendingCount();

        showSaleReceipt({
            sale_code: entry.local_code,
            subtotal: totals.subtotal,
            tax_total: totals.tax_total,
            total: totals.total,
            amount_received: received,
            change: change
        }, true);

        return true;
    }

    async function syncPendingSales() {
        if (syncing || !navigator.onLine) return;

        let entries;
        try {
            entries = await queueAll();
        } catch (e) {
            return;
        }

        entries = entries.filter(e => belongsToCurrentUser(e) && e.status !== 'failed');
        for (const entry of entries) {
            if (typeof entry.employee_id === 'undefined') {
                entry.employee_id = employeeId;
                entry.payload = Object.assign({}, entry.payload, { employee_id: employeeId });
                try {
                    await queueUpdate(entry);
                } catch (e) {}
            }
        }
        if (entries.length === 0) {
            await updatePendingCount();
            return;
        }

        syncing = true;
        await updatePendingCount();

        try {
            await refreshCsrf();
        } catch (e) {
            syncing = false;
            await updatePendingCount();
            if (e.auth) {
                showFeedback('danger', 'Sign in again to sync offline sales.', 6000);
            }
            return;
        }

        let synced = 0;
        for (const entry of entries.sort((a, b) => String(a.created_at).localeCompare(String(b.created_at)))) {
            try {
                await postJson(urls.checkout, entry.payload);
                await queueDelete(entry.id);
                synced++;
            } catch (err) {
                if (err.network) {
                    break;
                }
                if (err.auth) {
                    showFeedback('danger', 'Sign in again to sync offline sales.', 6000);
                    break;
                }

                entry.status = 'failed';
                entry.error = err.message || 'Sync failed.';
                try {
                    await queueUpdate(entry);
                } catch (e) {}
            }
        }

        syncing = false;
        await updatePendingCount();

        if (synced > 0) {
            showFeedback('success', synced + ' offline sale(s) synced.', 4000);
            loadProducts();
        }
    }

    async function retryFailedSales() {
        let entries;
        try {
            entries = await queueAll();
        } catch (e) {
            return;
        }

        for (const entry of entries.filter(e => e.status === 'failed' && belongsToCurrentUser(e))) {
            entry.status = 'pending';
            entry.error = '';
            try {
                await queueUpdate(entry);
            } catch (e) {}
        }

        await syncPendingSales();
    }

    async function doCheckout() {
        if (isPaying || state.basket.length === 0) return;

        const total = Number(state.total || 0);
        const rawReceived = receivedInput.value.trim();
        const received = rawReceived === '' ? total : Number(rawReceived || 0);
        const change = Math.max(0, Math.round((received - total) * 100) / 100);

        const payload = {
            request_token: currentRequestToken || (currentRequestToken = newToken()),
            client_uuid: newUuid(),
            employee_id: employeeId,
            location_id: stockLocationId,
            register_shift_id: activeShiftId,
            payment_type: paymentTypeEl.value,
            amount_received: rawReceived,
            items: state.basket.map(l => ({
                item_id: l.item_id,
                quantity: l.quantity,
                unit_price: l.unit_price
            }))
        };

        isPaying = true;
        paySpinner.classList.add('active');
        updateTotalsUI();
        clearFeedback();

        try {
            if (!navigator.onLine) {
                const offline = new Error('Offline');
                offline.network = true;
                throw offline;
            }

            try {
                await refreshCsrf();
            } catch (e) {
                if (e.auth) throw e;
            }

            const data = await postJson(urls.checkout, payload);
            currentRequestToken = '';
            state.basket = [];
            setMobileView('catalog');
            recomputeAndRender();
            showSaleReceipt(data, false);
            loadProducts();
        } catch (err) {
            if (err.network || !navigator.onLine) {
                const saved = await enqueueOfflineSale(payload, {
                    subtotal: Number(state.subtotal || 0),
                    tax_total: Number(state.tax_total || 0),
                    total: total
                }, received, change);
                if (saved) {
                    showFeedback('warning', 'Offline: sale saved on this device and will sync automatically.', 5000);
                }
            } else {
                if (typeof err.amountDue === 'number' && Number.isFinite(err.amountDue)) {
                    if (typeof err.subtotal === 'number' && Number.isFinite(err.subtotal)) {
                        state.subtotal = err.subtotal;
                    }
                    if (typeof err.taxTotal === 'number' && Number.isFinite(err.taxTotal)) {
                        state.tax_total = err.taxTotal;
                    }
                    state.total = err.amountDue;
                    showFeedback('danger', 'Amount due is ' + formatMoney(err.amountDue) + '. Enter the full amount received.');
                } else {
                    showFeedback('danger', err.message || 'Checkout failed.');
                }
            }
        } finally {
            isPaying = false;
            paySpinner.classList.remove('active');
            updateTotalsUI();
        }
    }

    // Product tile click
    productGrid.addEventListener('click', function(e) {
        const tile = e.target.closest('[data-tile-id]');
        if (!tile) return;
        addProduct({ item_id: Number(tile.getAttribute('data-tile-id')), quantity: 1 });
    });

    // Category filter buttons (0ms local filter)
    document.getElementById('st_cat_bar').addEventListener('click', function(e) {
        const btn = e.target.closest('button[data-category]');
        if (!btn) return;
        document.querySelectorAll('#st_cat_bar button[data-category]').forEach(b => {
            b.classList.remove('btn-primary');
            b.classList.add('btn-default');
        });
        btn.classList.remove('btn-default');
        btn.classList.add('btn-primary');
        selectedCategory = btn.getAttribute('data-category') || 'all';
        filterProductsLocal();
    });

    // Search filter (0ms local) & Enter scan
    scanInput.addEventListener('input', filterProductsLocal);

    scanInput.addEventListener('keydown', function(e) {
        if (e.key === 'Enter') {
            e.preventDefault();
            const code = scanInput.value.trim();
            if (code !== '') {
                addProduct({ code: code, quantity: 1 });
            }
        }
    });

    // Basket quantity, price, remove (0ms instant)
    basketBody.addEventListener('click', function(e) {
        const inc = e.target.closest('[data-inc]');
        if (inc) {
            const id = Number(inc.getAttribute('data-inc'));
            const line = state.basket.find(l => Number(l.item_id) === id);
            if (line) updateLine(id, { quantity: Number(line.quantity) + 1 });
            return;
        }
        const dec = e.target.closest('[data-dec]');
        if (dec) {
            const id = Number(dec.getAttribute('data-dec'));
            const line = state.basket.find(l => Number(l.item_id) === id);
            if (line) updateLine(id, { quantity: Number(line.quantity) - 1 });
            return;
        }
        const rem = e.target.closest('[data-rem]');
        if (rem) {
            const id = Number(rem.getAttribute('data-rem'));
            state.basket = state.basket.filter(l => Number(l.item_id) !== id);
            recomputeAndRender();
        }
    });

    basketBody.addEventListener('change', function(e) {
        if (e.target.matches('[data-qty-id]')) {
            updateLine(Number(e.target.getAttribute('data-qty-id')), { quantity: Number(e.target.value) });
        } else if (e.target.matches('[data-price-id]')) {
            updateLine(Number(e.target.getAttribute('data-price-id')), { unit_price: Number(e.target.value) });
        }
    });

    // Cash presets & received input
    receivedInput.addEventListener('input', updateTotalsUI);
    document.getElementById('st_cash_presets').addEventListener('click', function(e) {
        const btn = e.target.closest('button');
        if (!btn) return;
        if (btn.getAttribute('data-exact')) {
            receivedInput.value = Number(state.total || 0).toFixed(decimals);
        } else if (btn.getAttribute('data-add')) {
            const cur = Number(receivedInput.value || 0);
            receivedInput.value = (cur + Number(btn.getAttribute('data-add'))).toFixed(decimals);
        }
        updateTotalsUI();
    });

    // Hold, Resume, Clear, Pay, New Sale (0ms instant)
    holdBtn.addEventListener('click', function() {
        if (state.basket.length === 0) return;
        const label = 'Held ' + new Date().toLocaleTimeString();
        state.held_sales.push({
            id: 'hold_' + Date.now(),
            label: label,
            item_count: state.item_count,
            total: state.total,
            basket: state.basket.slice()
        });
        state.basket = [];
        recomputeAndRender();
        showFeedback('info', 'Sale held (' + label + ').', 2000);
        scanInput.focus();
    });

    heldListEl.addEventListener('click', function(e) {
        const btn = e.target.closest('[data-resume]');
        if (!btn) return;
        const id = btn.getAttribute('data-resume');
        const target = state.held_sales.find(h => h.id === id);
        if (!target) return;
        state.held_sales = state.held_sales.filter(h => h.id !== id);
        state.basket = Array.isArray(target.basket) ? target.basket : [];
        $('#st_held_modal').modal('hide');
        recomputeAndRender();
        showFeedback('info', 'Resumed ' + target.label + '.', 2000);
        scanInput.focus();
    });

    clearBtn.addEventListener('click', function() {
        state.basket = [];
        recomputeAndRender();
        clearFeedback();
        scanInput.focus();
    });

    payBtn.addEventListener('click', doCheckout);
    mobilePayBtn.addEventListener('click', doCheckout);

    document.getElementById('st_new_sale_btn').addEventListener('click', function() {
        $('#st_receipt_modal').modal('hide');
        receivedInput.value = '';
        clearFeedback();
        scanInput.focus();
    });

    document.getElementById('st_sync_btn').addEventListener('click', function() {
        retryFailedSales();
    });

    window.addEventListener('online', function() {
        updatePendingCount();
        syncPendingSales();
    });

    window.addEventListener('offline', function() {
        updatePendingCount();
        showFeedback('warning', 'You are offline. Sales will be saved on this device.', 4000);
    });

    function clearEmployeeDeviceState() {
        try {
            localStorage.removeItem(LS_BASKET_KEY);
            localStorage.removeItem(LS_HELD_KEY);
        } catch (e) {}

        if ('caches' in window) {
            caches.delete(PAGE_CACHE_NAME).catch(function() {});
        }
    }

    document.addEventListener('click', function(event) {
        const link = event.target && event.target.closest
            ? event.target.closest('a[href*="home/logout"], #logout')
            : null;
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

    if ('serviceWorker' in navigator) {
        window.addEventListener('load', function() {
            navigator.serviceWorker.register(<?= json_encode(base_url('sw.js')) ?>, { scope: <?= json_encode(base_url()) ?> }).catch(function() {});
        });
    }

    // Initial load — render server-side products & local basket immediately (0ms)
    renderProductList(catalogProducts);
    hydrateBasketTaxes();
    recomputeAndRender();
    persistCatalog();
    updatePendingCount();
    if (navigator.onLine) syncPendingSales();
})();
</script>

<?= view('partial/footer') ?>
