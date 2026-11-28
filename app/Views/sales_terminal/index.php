<?php
/**
 * @var string $controller_name
 * @var int    $stock_location
 * @var string $location_name
 * @var array  $categories
 * @var array  $payment_options
 * @var string $default_payment
 * @var bool   $has_open_shift
 * @var bool   $can_change_price
 * @var string $currency_symbol
 * @var bool   $currency_side
 * @var int    $decimals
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
@media (max-width: 767px) {
    #st_workspace {
        padding-bottom: 84px;
    }
    #st_product_grid {
        max-height: 360px;
    }
    #st_mobile_bar {
        display: flex;
        position: fixed;
        left: 0;
        right: 0;
        bottom: 0;
        z-index: 1040;
        background: #fff;
        border-top: 2px solid #dce4ec;
        padding: 10px 14px;
        align-items: center;
        justify-content: space-between;
        gap: 10px;
        box-shadow: 0 -2px 10px rgba(0, 0, 0, 0.08);
    }
}
</style>

<div id="st_workspace">
    <?php if (! $has_open_shift) : ?>
        <div class="alert alert-dismissible alert-warning" style="margin-bottom: 10px;">
            <?= esc(lang('Sales.shift_required')) ?>
            <?= anchor('register_shifts', 'Open Shift', ['class' => 'btn btn-warning btn-xs', 'style' => 'margin-left: 8px;']) ?>
        </div>
    <?php endif; ?>

    <div id="st_feedback" class="alert alert-dismissible" style="display: none; margin-bottom: 10px;">
        <span id="st_feedback_text"></span>
    </div>

    <div class="row">
        <!-- LEFT SIDE (SambaPOS style): All Store Products + Scan/Search + Categories -->
        <div class="col-md-7">
            <div class="panel panel-default" style="margin-bottom: 10px;">
                <div class="panel-body" style="padding: 10px 12px;">
                    <div class="input-group" style="margin-bottom: 8px;">
                        <span class="input-group-addon"><span class="glyphicon glyphicon-barcode"></span></span>
                        <input type="text" id="st_scan_input" class="form-control" placeholder="Scan barcode or search product" autocomplete="off" autofocus>
                        <span class="input-group-btn">
                            <button type="button" id="st_camera_btn" class="btn btn-info" title="Scan with Camera">
                                <span class="glyphicon glyphicon-camera"></span>
                                <span class="hidden-xs"> Scan with Camera</span>
                            </button>
                        </span>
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
            <div class="panel panel-default" style="margin-bottom: 10px;">
                <div class="panel-heading" style="display: flex; justify-content: space-between; align-items: center; padding: 8px 12px;">
                    <strong>Ticket (<span id="st_basket_count">0</span>)</strong>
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
    <div>
        <small class="text-muted" style="display: block; line-height: 1;">Total Due</small>
        <strong id="st_mobile_total" style="font-size: 18px;">0.00</strong>
    </div>
    <button type="button" id="st_mobile_pay_btn" class="btn btn-success" disabled>
        <span class="glyphicon glyphicon-ok"></span> Pay
    </button>
</div>

<!-- Camera Scanner Modal -->
<div class="modal fade" id="st_camera_modal" tabindex="-1" role="dialog">
    <div class="modal-dialog modal-sm" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <button type="button" class="close" data-dismiss="modal"><span>&times;</span></button>
                <h4 class="modal-title"><span class="glyphicon glyphicon-camera"></span> Scan Barcode</h4>
            </div>
            <div class="modal-body text-center">
                <div id="st_camera_reader" style="width: 100%; min-height: 220px; background: #111; border-radius: 4px;"></div>
                <p id="st_camera_status" class="small text-muted" style="margin-top: 8px; margin-bottom: 0;">Hold barcode steady in front of camera.</p>
            </div>
            <div class="modal-footer">
                <button type="button" id="st_camera_next_btn" class="btn btn-primary btn-sm" style="display: none;">Scan Next</button>
                <button type="button" class="btn btn-default btn-sm" data-dismiss="modal">Close</button>
            </div>
        </div>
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
        qrLib:      <?= json_encode(base_url('js/html5-qrcode.min.js')) ?>
    };

    const csrfName       = <?= json_encode(csrf_token()) ?>;
    let csrfHash         = <?= json_encode(csrf_hash()) ?>;
    const canChangePrice = <?= json_encode($can_change_price) ?>;
    const currencySym    = <?= json_encode($currency_symbol) ?>;
    const currencySide   = <?= json_encode($currency_side) ?>;
    const decimals       = <?= (int) $decimals ?>;

    const LS_BASKET_KEY  = 'azakaunting_st_basket_v1';
    const LS_HELD_KEY    = 'azakaunting_st_held_v1';

    let catalogProducts  = <?= json_encode($initial_products ?? []) ?>;
    let state            = { basket: [], held_sales: [], total: 0, item_count: 0 };
    let selectedCategory = 'all';
    let isPaying         = false;
    let currentRequestToken = '';
    let cameraScanner    = null;
    let cameraLocked     = false;
    let toastTimer       = null;

    try {
        const savedBasket = JSON.parse(localStorage.getItem(LS_BASKET_KEY) || '[]');
        const savedHeld   = JSON.parse(localStorage.getItem(LS_HELD_KEY) || '[]');
        if (Array.isArray(savedBasket)) state.basket = savedBasket;
        if (Array.isArray(savedHeld)) state.held_sales = savedHeld;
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

    function formatMoney(v) {
        const n = Number(v || 0).toFixed(decimals);
        return currencySide ? n + ' ' + currencySym : currencySym + n;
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

    function postJson(url, body) {
        const payload = Object.assign({}, body);
        payload[csrfName] = csrfHash;
        return fetch(url, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-Requested-With': 'XMLHttpRequest',
                'X-CSRF-TOKEN': csrfHash
            },
            body: JSON.stringify(payload)
        }).then(async r => {
            const data = await r.json();
            if (!r.ok || !data.success) {
                throw new Error(data.message || 'Action failed.');
            }
            return data;
        });
    }

    function persistLocal() {
        try {
            localStorage.setItem(LS_BASKET_KEY, JSON.stringify(state.basket));
            localStorage.setItem(LS_HELD_KEY, JSON.stringify(state.held_sales));
        } catch (e) {}
    }

    function recomputeAndRender() {
        let count = 0;
        let total = 0;
        state.basket.forEach(line => {
            count += Number(line.quantity || 0);
            total += Number(line.quantity || 0) * Number(line.unit_price || 0);
        });
        state.item_count = Math.round(count * 1000) / 1000;
        state.total = Math.round(total * 100) / 100;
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
        fetch(urls.products, { headers: { 'X-Requested-With': 'XMLHttpRequest' } })
            .then(r => r.json())
            .then(data => {
                if (Array.isArray(data.items)) {
                    catalogProducts = data.items;
                    filterProductsLocal();
                }
            })
            .catch(() => {});
    }

    function updateTotalsUI() {
        const due = Number(state.total || 0);
        const rawRec = receivedInput.value.trim();
        const rec = rawRec === '' ? due : Number(rawRec || 0);
        const remaining = Math.max(0, due - rec);
        const change = Math.max(0, rec - due);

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
        state.total = Number(data.total || 0);
        state.item_count = Number(data.item_count || 0);

        basketCountEl.textContent = state.item_count;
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
        } else {
            state.basket.push({
                item_id: Number(product.item_id),
                item_number: String(product.item_number || ''),
                name: String(product.name || ''),
                unit_price: Number(product.unit_price || 0),
                quantity: newQty,
                stock_quantity: available,
                stock_type: String(product.stock_type ?? '0')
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

    function doCheckout() {
        if (isPaying || state.basket.length === 0) return;
        isPaying = true;
        if (!currentRequestToken) currentRequestToken = newToken();
        paySpinner.classList.add('active');
        updateTotalsUI();
        clearFeedback();

        postJson(urls.checkout, {
            request_token: currentRequestToken,
            payment_type: paymentTypeEl.value,
            amount_received: receivedInput.value.trim(),
            items: state.basket.map(l => ({
                item_id: l.item_id,
                quantity: l.quantity,
                unit_price: l.unit_price
            }))
        })
        .then(data => {
            currentRequestToken = '';
            document.getElementById('st_receipt_body').innerHTML =
                '<p><strong>Sale:</strong> ' + esc(data.sale_code) + '</p>' +
                '<p><strong>Total:</strong> ' + esc(formatMoney(data.total)) + '</p>' +
                '<p><strong>Received:</strong> ' + esc(formatMoney(data.amount_received)) + '</p>' +
                '<p><strong>Change:</strong> <span class="text-success">' + esc(formatMoney(data.change)) + '</span></p>';
            document.getElementById('st_receipt_print_link').href = data.receipt_url;
            state.basket = [];
            recomputeAndRender();
            loadProducts();
            $('#st_receipt_modal').modal('show');
        })
        .catch(err => {
            showFeedback('danger', err.message || 'Checkout failed.');
        })
        .finally(() => {
            isPaying = false;
            paySpinner.classList.remove('active');
            updateTotalsUI();
        });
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

    // Camera scanner (single scan per intent)
    function loadQrLib() {
        return new Promise((resolve, reject) => {
            if (typeof window.Html5Qrcode !== 'undefined') return resolve();
            const s = document.createElement('script');
            s.src = urls.qrLib;
            s.onload = resolve;
            s.onerror = () => reject(new Error('Camera scanner library unavailable.'));
            document.head.appendChild(s);
        });
    }

    function stopCamera() {
        if (cameraScanner) {
            cameraScanner.stop().catch(() => {}).finally(() => {
                try { cameraScanner.clear(); } catch (e) {}
                cameraScanner = null;
            });
        }
    }

    document.getElementById('st_camera_btn').addEventListener('click', function() {
        cameraLocked = false;
        document.getElementById('st_camera_next_btn').style.display = 'none';
        document.getElementById('st_camera_status').textContent = 'Starting camera...';
        $('#st_camera_modal').modal('show');

        loadQrLib().then(() => {
            cameraScanner = new window.Html5Qrcode('st_camera_reader');
            return cameraScanner.start(
                { facingMode: 'environment' },
                { fps: 6, qrbox: { width: 220, height: 120 } },
                (decodedText) => {
                    if (cameraLocked) return;
                    cameraLocked = true;
                    document.getElementById('st_camera_status').textContent = 'Scanned: ' + decodedText;
                    document.getElementById('st_camera_next_btn').style.display = 'inline-block';
                    addProduct({ code: decodedText, quantity: 1 });
                },
                () => {}
            );
        }).then(() => {
            document.getElementById('st_camera_status').textContent = 'Hold barcode steady in front of camera.';
        }).catch(err => {
            document.getElementById('st_camera_status').textContent = err.message || 'Camera not supported on this device.';
        });
    });

    document.getElementById('st_camera_next_btn').addEventListener('click', function() {
        cameraLocked = false;
        this.style.display = 'none';
        document.getElementById('st_camera_status').textContent = 'Ready for next scan.';
    });

    $('#st_camera_modal').on('hidden.bs.modal', function() {
        stopCamera();
        scanInput.focus();
    });

    // Initial load — render server-side products & local basket immediately (0ms)
    renderProductList(catalogProducts);
    recomputeAndRender();
})();
</script>

<?= view('partial/footer') ?>
