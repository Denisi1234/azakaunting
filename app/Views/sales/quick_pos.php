<?php

use App\Libraries\AzaIcons;

/**
 * @var string $controller_name
 * @var int    $stock_location
 * @var string $location_name
 * @var array  $categories
 * @var array  $payment_options
 * @var string $default_payment
 * @var bool   $has_open_shift
 * @var string $currency_symbol
 * @var bool   $currency_side
 * @var int    $decimals
 */
?>

<?= view('partial/header') ?>

<style>
#quick_product_grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(150px, 1fr));
    gap: 10px;
    max-height: calc(100vh - 260px);
    min-height: 300px;
    overflow-y: auto;
    padding: 4px;
}
.quick-product-card {
    margin-bottom: 0;
    cursor: pointer;
    user-select: none;
    border-radius: 8px;
    border: 1px solid #dee2e6;
    background: #fff;
    transition: transform 0.1s ease, box-shadow 0.15s ease, border-color 0.15s ease;
}
.quick-product-card:hover {
    border-color: #714B67;
    box-shadow: 0 4px 12px rgba(113, 75, 103, 0.14);
}
.quick-product-card:active {
    transform: scale(0.97);
}
.quick-product-card .panel-body {
    padding: 8px;
}
.quick-product-thumb {
    height: 76px;
    background: #f8f9fa;
    border: 1px solid #e9ecef;
    border-radius: 6px;
    display: flex;
    align-items: center;
    justify-content: center;
    overflow: hidden;
    font-size: 18px;
    font-weight: 700;
    color: #6c757d;
    margin-bottom: 6px;
}
.quick-product-thumb img {
    width: 100%;
    height: 100%;
    object-fit: cover;
}
.quick-product-name {
    font-size: 12.5px;
    font-weight: 600;
    line-height: 1.3;
    min-height: 32px;
    color: #212529;
    overflow: hidden;
    display: -webkit-box;
    -webkit-line-clamp: 2;
    -webkit-box-orient: vertical;
    margin-bottom: 6px;
}
.quick-product-meta {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 4px;
}
.quick-product-price {
    font-size: 13px;
    font-weight: 700;
    color: #714B67;
}
#overall_sale.panel {
    border-radius: 8px;
    border: 1px solid #dee2e6;
    box-shadow: 0 2px 8px rgba(0, 0, 0, 0.05);
}
#quick_cart_wrapper {
    max-height: calc(100vh - 380px);
    min-height: 180px;
    overflow-y: auto;
}
#quick_cart_table td,
#quick_cart_table th {
    padding: 8px 6px;
    vertical-align: middle;
}
#sale_totals {
    border-top: 2px solid #dee2e6;
    padding-top: 6px;
    font-size: 15px;
}
#st_total_display {
    font-size: 18px;
    font-weight: 700;
    color: #714B67;
}
#st_complete_btn {
    background: #714B67;
    border-color: #714B67;
    color: #ffffff;
    font-weight: 600;
}
#st_complete_btn:hover:not(:disabled) {
    background: #5d3c54;
    border-color: #5d3c54;
}
@media (max-width: 1199px) {
    #register_wrapper,
    #overall_sale {
        float: none !important;
        width: 100% !important;
        margin-left: 0 !important;
    }
    #quick_product_grid {
        max-height: none;
        min-height: 220px;
    }
    #quick_cart_wrapper {
        max-height: 320px;
        min-height: 120px;
    }
    #overall_sale {
        margin-top: 12px;
    }
}
@media (max-width: 767px) {
    #quick_product_grid {
        grid-template-columns: repeat(auto-fill, minmax(125px, 1fr));
        gap: 8px;
    }
    #st_search,
    #st_category_select,
    #st_search_clear {
        min-height: 38px;
        font-size: 14px;
    }
    #quick_cart_table .btn,
    #payment_details .btn,
    #payment_details .form-control {
        min-height: 38px;
    }
}
</style>

<div class="aza-sales-shell aza-fullbleed">
    <div class="aza-sales-cp print_hide">
        <div class="aza-sales-cp-left">
            <a href="<?= site_url('sales_terminal') ?>" class="btn btn-primary btn-sm">Sales Terminal</a>
            <div class="aza-sales-breadcrumb aza-sales-d-only">
                <a href="<?= site_url('sales/orders') ?>" class="aza-sales-breadcrumb-parent">Orders</a>
                <span class="aza-sales-breadcrumb-curr">Quick Grid Checkout</span>
            </div>
        </div>
        <div class="aza-sales-cp-right">
            <a href="<?= site_url('sales/orders') ?>" class="btn btn-default btn-sm">Orders</a>
        </div>
    </div>

    <div style="padding: 12px 14px; overflow: hidden;">
        <?php if (! $has_open_shift) : ?>
    <div class="alert alert-dismissible alert-warning">
        <?= esc(lang('Sales.shift_required')) ?>
        <?= anchor('register_shifts', 'Open Shift', ['class' => 'btn btn-warning btn-xs', 'style' => 'margin-left: 8px;']) ?>
    </div>
<?php endif; ?>

<div id="st_alert" class="alert alert-dismissible" style="display: none;">
    <span id="st_alert_msg"></span>
    <span id="st_alert_actions" class="pull-right"></span>
</div>

<div id="register_wrapper">
    <div class="form-horizontal panel panel-default" style="margin-bottom: 10px;">
        <div class="panel-body form-group" style="margin-bottom: 0; padding: 8px 12px;">
            <div class="row">
                <div class="col-sm-7" style="margin-bottom: 4px;">
                    <div class="input-group input-group-sm">
                        <span class="input-group-addon"><span class="glyphicon glyphicon-barcode"></span></span>
                        <input type="text" id="st_search" class="form-control input-sm" placeholder="<?= esc(lang('Sales.find_or_scan_item_or_receipt')) ?>" autocomplete="off" autofocus>
                        <span class="input-group-btn">
                            <button type="button" id="st_search_clear" class="btn btn-default btn-sm" title="Clear">
                                <span class="glyphicon glyphicon-remove"></span>
                            </button>
                        </span>
                    </div>
                </div>
                <div class="col-sm-5">
                    <select id="st_category_select" class="form-control input-sm">
                        <option value="all">All Categories</option>
                        <?php foreach ($categories as $category) : ?>
                            <option value="<?= esc($category) ?>"><?= esc($category) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>
        </div>
    </div>

    <div id="quick_product_grid">
        <div class="text-muted text-center" style="grid-column: 1 / -1; padding: 30px;">Loading products...</div>
    </div>
</div>

<div id="overall_sale" class="panel panel-default">
    <div class="panel-body">
        <div id="quick_cart_wrapper">
            <table class="sales_table_100" id="quick_cart_table">
                <thead>
                    <tr>
                        <th style="width: 44%;"><?= lang('Sales.item_name') ?></th>
                        <th style="width: 26%; text-align: center;"><?= lang('Sales.quantity') ?></th>
                        <th style="width: 22%; text-align: right;"><?= lang('Sales.total') ?></th>
                        <th style="width: 8%;"></th>
                    </tr>
                </thead>
                <tbody id="st_cart_body">
                    <tr>
                        <td colspan="4">
                            <div class="alert alert-info" style="margin: 6px 0;"><?= lang('Sales.no_items_in_cart') ?></div>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>

        <table class="sales_table_100" id="sale_totals" style="margin-top: 10px;">
            <tr>
                <th style="width: 55%;"><?= lang('Sales.quantity_of_items', ['<span id="st_item_count">0</span>']) ?></th>
                <th style="width: 45%; text-align: right;" id="st_total_display">0.00</th>
            </tr>
        </table>

        <div id="payment_details" style="margin-top: 10px;">
            <table class="sales_table_100">
                <tr>
                    <td style="width: 45%;"><?= lang('Sales.payment') ?></td>
                    <td style="width: 55%;">
                        <select id="st_payment_select" class="form-control input-sm">
                            <?php foreach ($payment_options as $payKey => $payLabel) : ?>
                                <option value="<?= esc($payKey) ?>"<?= $payKey === $default_payment ? ' selected' : '' ?>><?= esc($payLabel) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </td>
                </tr>
            </table>

            <div class="checkbox" style="margin: 8px 0;">
                <label>
                    <input type="checkbox" id="st_auto_print"> Auto-open receipt
                </label>
            </div>

            <div style="display: flex; gap: 6px; margin-top: 8px;">
                <button type="button" id="st_clear_btn" class="btn btn-default btn-sm" style="flex: 0 0 auto;">
                    <?= AzaIcons::ui('x', 13) ?> <?= esc(lang('Sales.cancel_sale')) ?>
                </button>
                <button type="button" id="st_complete_btn" class="btn btn-primary btn-sm" style="flex: 1 1 auto;" disabled>
                    <?= AzaIcons::ui('check', 14) ?> <?= esc(lang('Sales.complete_sale')) ?>
                </button>
            </div>
        </div>
    </div>
</div>

<script>
(function() {
    const productsUrl  = <?= json_encode(site_url('sales/quickProducts')) ?>;
    const checkoutUrl  = <?= json_encode(site_url('sales/quickCheckout')) ?>;
    const csrfName     = <?= json_encode(csrf_token()) ?>;
    let csrfHash       = <?= json_encode(csrf_hash()) ?>;
    const currencySym  = <?= json_encode($currency_symbol) ?>;
    const currencySide = <?= json_encode($currency_side) ?>;
    const decimals     = <?= (int) $decimals ?>;
    const emptyMsg     = <?= json_encode(lang('Sales.no_items_in_cart')) ?>;
    const completeLbl  = <?= json_encode(lang('Sales.complete_sale')) ?>;

    let allProducts = [];
    let selectedCategory = 'all';
    let cart = [];
    let isSubmitting = false;

    const gridEl        = document.getElementById('quick_product_grid');
    const searchEl      = document.getElementById('st_search');
    const searchClearEl = document.getElementById('st_search_clear');
    const catSelectEl   = document.getElementById('st_category_select');
    const paySelectEl   = document.getElementById('st_payment_select');
    const cartBodyEl    = document.getElementById('st_cart_body');
    const countEl       = document.getElementById('st_item_count');
    const totalEl       = document.getElementById('st_total_display');
    const completeBtn   = document.getElementById('st_complete_btn');
    const clearBtn      = document.getElementById('st_clear_btn');
    const alertEl       = document.getElementById('st_alert');
    const alertMsgEl    = document.getElementById('st_alert_msg');
    const alertActEl    = document.getElementById('st_alert_actions');
    const autoPrintEl   = document.getElementById('st_auto_print');

    function formatMoney(amount) {
        const formatted = Number(amount || 0).toFixed(decimals);
        const sym = String(currencySym || 'TZS').trim();
        if (currencySide) {
            return formatted + ' ' + sym;
        }
        return /[A-Za-z]$/.test(sym) ? sym + ' ' + formatted : sym + formatted;
    }

    function escapeHtml(str) {
        const div = document.createElement('div');
        div.textContent = str == null ? '' : String(str);
        return div.innerHTML;
    }

    function showAlert(type, message, receiptUrl) {
        alertEl.className = 'alert alert-dismissible alert-' + type;
        alertEl.style.display = 'block';
        alertMsgEl.textContent = message;
        if (receiptUrl) {
            alertActEl.innerHTML = '<a href="' + escapeHtml(receiptUrl) + '" target="_blank" class="btn btn-success btn-xs"><span class="glyphicon glyphicon-print">&nbsp;</span>Print Receipt</a>';
        } else {
            alertActEl.innerHTML = '';
        }
    }

    function fetchProducts() {
        const params = new URLSearchParams();
        if (selectedCategory && selectedCategory !== 'all') {
            params.set('category', selectedCategory);
        }
        if (searchEl.value.trim() !== '') {
            params.set('q', searchEl.value.trim());
        }

        fetch(productsUrl + '?' + params.toString(), { headers: { 'X-Requested-With': 'XMLHttpRequest' } })
            .then(r => r.json())
            .then(data => {
                allProducts = Array.isArray(data.products) ? data.products : [];
                renderProducts();
            })
            .catch(() => {
                gridEl.innerHTML = '<div class="text-danger text-center" style="grid-column: 1 / -1; padding: 30px;">Failed to load products.</div>';
            });
    }

    function renderProducts() {
        if (allProducts.length === 0) {
            gridEl.innerHTML = '<div class="text-muted text-center" style="grid-column: 1 / -1; padding: 30px;">No products found.</div>';
            return;
        }

        gridEl.innerHTML = allProducts.map(p => {
            const initials = (p.name || '?').trim().slice(0, 2).toUpperCase();
            const thumbHtml = p.image_url
                ? '<img src="' + escapeHtml(p.image_url) + '" alt="' + escapeHtml(p.name) + '">'
                : '<span>' + escapeHtml(initials) + '</span>';
            const stockLabel = p.stock_quantity <= 5 ? 'label-danger' : 'label-default';

            return '<div class="panel panel-default quick-product-card" data-id="' + p.item_id + '">' +
                '<div class="panel-body">' +
                    '<div class="quick-product-thumb">' + thumbHtml + '</div>' +
                    '<div class="quick-product-name" title="' + escapeHtml(p.name) + '">' + escapeHtml(p.name) + '</div>' +
                    '<div class="quick-product-meta">' +
                        '<span class="quick-product-price text-success">' + escapeHtml(formatMoney(p.unit_price)) + '</span>' +
                        '<span class="label ' + stockLabel + '">' + Number(p.stock_quantity).toFixed(0) + '</span>' +
                    '</div>' +
                '</div>' +
            '</div>';
        }).join('');
    }

    function addToCart(product) {
        const existing = cart.find(c => c.item_id === product.item_id);
        if (existing) {
            existing.quantity += 1;
        } else {
            cart.push({
                item_id: product.item_id,
                name: product.name,
                unit_price: product.unit_price,
                quantity: 1
            });
        }
        renderCart();
    }

    function updateQty(itemId, delta) {
        const item = cart.find(c => c.item_id === itemId);
        if (!item) return;
        item.quantity += delta;
        if (item.quantity <= 0) {
            cart = cart.filter(c => c.item_id !== itemId);
        }
        renderCart();
    }

    function renderCart() {
        const totalUnits = cart.reduce((sum, c) => sum + c.quantity, 0);
        const grandTotal = cart.reduce((sum, c) => sum + (c.unit_price * c.quantity), 0);

        countEl.textContent = totalUnits;
        totalEl.textContent = formatMoney(grandTotal);
        completeBtn.disabled = cart.length === 0 || isSubmitting;

        if (cart.length === 0) {
            cartBodyEl.innerHTML = '<tr><td colspan="4"><div class="alert alert-info" style="margin: 6px 0;">' + escapeHtml(emptyMsg) + '</div></td></tr>';
            return;
        }

        cartBodyEl.innerHTML = cart.map(item => {
            const lineTotal = item.unit_price * item.quantity;
            return '<tr>' +
                '<td><strong>' + escapeHtml(item.name) + '</strong><br><small class="text-muted">' + escapeHtml(formatMoney(item.unit_price)) + '</small></td>' +
                '<td style="text-align: center; white-space: nowrap;">' +
                    '<button type="button" class="btn btn-default btn-xs" data-action="dec" data-id="' + item.item_id + '">&minus;</button> ' +
                    '<strong>' + item.quantity + '</strong> ' +
                    '<button type="button" class="btn btn-default btn-xs" data-action="inc" data-id="' + item.item_id + '">+</button>' +
                '</td>' +
                '<td style="text-align: right;"><strong>' + escapeHtml(formatMoney(lineTotal)) + '</strong></td>' +
                '<td style="text-align: right;">' +
                    '<a href="#" data-action="rem" data-id="' + item.item_id + '" title="Remove"><span class="glyphicon glyphicon-trash text-danger"></span></a>' +
                '</td>' +
            '</tr>';
        }).join('');
    }

    function completeSale() {
        if (cart.length === 0 || isSubmitting) return;
        isSubmitting = true;
        completeBtn.disabled = true;
        completeBtn.innerHTML = '<span class="glyphicon glyphicon-refresh">&nbsp;</span>Completing...';

        const payload = {
            items: cart.map(c => ({ item_id: c.item_id, quantity: c.quantity })),
            payment_type: paySelectEl.value
        };
        payload[csrfName] = csrfHash;

        fetch(checkoutUrl, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-Requested-With': 'XMLHttpRequest',
                'X-CSRF-TOKEN': csrfHash
            },
            body: JSON.stringify(payload)
        })
        .then(async r => {
            const data = await r.json();
            if (!r.ok || !data.success) {
                throw new Error(data.message || 'Could not complete sale.');
            }
            cart = [];
            renderCart();
            showAlert('success', 'Sale ' + data.sale_code + ' completed (' + formatMoney(data.total) + ').', data.receipt_url);
            if (autoPrintEl.checked && data.receipt_url) {
                window.open(data.receipt_url, '_blank');
            }
            fetchProducts();
            searchEl.focus();
        })
        .catch(err => {
            showAlert('danger', err.message || 'Sale failed. Please try again.');
        })
        .finally(() => {
            isSubmitting = false;
            completeBtn.innerHTML = '<span class="glyphicon glyphicon-ok">&nbsp;</span>' + escapeHtml(completeLbl);
            completeBtn.disabled = cart.length === 0;
        });
    }

    gridEl.addEventListener('click', function(e) {
        const card = e.target.closest('.quick-product-card');
        if (!card) return;
        const id = Number(card.getAttribute('data-id'));
        const product = allProducts.find(p => p.item_id === id);
        if (product) {
            addToCart(product);
        }
    });

    cartBodyEl.addEventListener('click', function(e) {
        const el = e.target.closest('[data-action]');
        if (!el) return;
        e.preventDefault();
        const id = Number(el.getAttribute('data-id'));
        const action = el.getAttribute('data-action');
        if (action === 'inc') updateQty(id, 1);
        if (action === 'dec') updateQty(id, -1);
        if (action === 'rem') {
            cart = cart.filter(c => c.item_id !== id);
            renderCart();
        }
    });

    catSelectEl.addEventListener('change', function() {
        selectedCategory = catSelectEl.value || 'all';
        fetchProducts();
    });

    clearBtn.addEventListener('click', function() {
        cart = [];
        renderCart();
        searchEl.focus();
    });

    searchClearEl.addEventListener('click', function() {
        searchEl.value = '';
        fetchProducts();
        searchEl.focus();
    });

    completeBtn.addEventListener('click', completeSale);

    let searchTimer = null;
    searchEl.addEventListener('input', function() {
        clearTimeout(searchTimer);
        searchTimer = setTimeout(fetchProducts, 180);
    });

    searchEl.addEventListener('keydown', function(e) {
        if (e.key === 'Enter') {
            e.preventDefault();
            const q = searchEl.value.trim().toLowerCase();
            if (q === '') return;
            const exact = allProducts.find(p => (p.item_number || '').toLowerCase() === q) || (allProducts.length === 1 ? allProducts[0] : null);
            if (exact) {
                addToCart(exact);
                searchEl.value = '';
                fetchProducts();
            }
        }
    });

    document.addEventListener('keydown', function(e) {
        if (e.key === 'F9' || (e.ctrlKey && e.key === 'Enter')) {
            e.preventDefault();
            completeSale();
        }
    });

    renderCart();
    fetchProducts();
})();
</script>
    </div>
</div>

<?= view('partial/footer') ?>
