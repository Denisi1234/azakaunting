<?php

use App\Libraries\AzaIcons;
/**
 * @var string    $controller_name
 * @var array     $modes
 * @var array     $mode
 * @var array     $empty_tables
 * @var array     $selected_table
 * @var array     $stock_locations
 * @var array     $stock_location
 * @var array     $cart
 * @var bool      $itemsModuleAllowed
 * @var bool      $changePrice
 * @var int       $customer_id
 * @var int       $customer_discount_type
 * @var float     $customer_discount
 * @var float     $customer_total
 * @var string    $customer_required
 * @var float|int $item_count
 * @var float|int $total_units
 * @var float     $subtotal
 * @var array     $taxes
 * @var float     $total
 * @var float     $payments_total
 * @var float     $amount_due
 * @var bool      $payments_cover_total
 * @var array     $payment_options
 * @var array     $selected_payment_type
 * @var bool      $pos_mode
 * @var array     $payments
 * @var string    $mode_label
 * @var string    $comment
 * @var bool      $print_after_sale
 * @var bool      $email_receipt
 * @var bool      $price_work_orders
 * @var string    $invoice_number
 * @var int       $cash_mode
 * @var float     $non_cash_total
 * @var float     $cash_amount_due
 * @var array     $config
 */

use App\Models\Employee;

$isRefund = $mode === 'return';

?>

<?= view('partial/header') ?>

<style>
#register input[name="price"] {
    min-width: 96px;
}
#register input[name="quantity"] {
    min-width: 58px;
}
#register .input-group input.form-control {
    min-width: 62px;
}
.quick-cash-row {
    margin-top: 4px;
    display: flex;
    flex-wrap: nowrap;
    gap: 3px;
    width: 100%;
}
.quick-cash-row .quick-cash-btn {
    flex: 1 1 0;
    padding: 3px 4px;
    font-size: 11px;
    text-align: center;
}
.payment-action-row {
    display: flex;
    gap: 6px;
    width: 100%;
    margin-top: 8px;
}
.payment-action-row .btn {
    flex: 1 1 0;
    padding-left: 8px;
    padding-right: 8px;
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
}
@media (max-width: 767px) {
    #register_wrapper,
    #overall_sale {
        float: none !important;
        width: 100% !important;
        margin-left: 0 !important;
    }
    #overall_sale {
        margin-top: 12px;
    }

    #focus_scan_button,
    #show_keyboard_help {
        display: none;
    }

    #mode_form .panel-body > ul {
        gap: 6px;
    }

    #add_item_form .panel-body > ul > .first_li,
    #add_item_form .item-search-li {
        flex: 0 0 100%;
        min-width: 0;
    }

    #add_item_form #item {
        width: 100%;
        min-height: 44px;
        font-size: 16px;
    }

    #register:has(.register-empty) {
        min-width: 0;
    }

    #register:has(.register-empty) thead {
        display: none;
    }

    .register-empty .alert {
        margin: 0;
        text-align: center;
    }

    .quick-cash-row {
        flex-wrap: wrap;
        gap: 6px;
    }

    .quick-cash-row .quick-cash-btn {
        flex: 1 0 48px;
    }

    .payment-action-row {
        flex-wrap: wrap;
    }

    .payment-action-row .btn {
        flex: 1 1 100%;
        min-width: 0;
        margin-top: 0;
        min-height: 44px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 4px;
        white-space: normal;
        overflow-wrap: anywhere;
    }

    .mobile-cart-action-total {
        white-space: normal;
        overflow-wrap: anywhere;
    }

    .sales-register-table-wrapper {
        border: none !important;
        background: transparent !important;
        overflow-x: visible !important;
    }
    #register {
        display: block !important;
        width: 100% !important;
    }
    #register thead {
        display: none !important;
    }
    #register tbody {
        display: flex !important;
        flex-direction: column !important;
        gap: 10px !important;
        width: 100% !important;
    }
    #register tbody tr:not(.register-empty):not(.mobile-cart-detail-row) {
        display: grid !important;
        grid-template-columns: minmax(0, 1fr) minmax(0, 1fr) !important;
        gap: 8px 12px !important;
        background: #ffffff !important;
        border: 1px solid #e2e8f0 !important;
        border-radius: 12px !important;
        padding: 12px 14px !important;
        box-shadow: 0 2px 8px rgba(15, 23, 42, 0.05) !important;
        margin-bottom: 8px !important;
        width: 100% !important;
        box-sizing: border-box !important;
    }
    #register tbody tr:not(.register-empty):not(.mobile-cart-detail-row) td:first-child {
        grid-column: 2 !important;
        justify-self: end !important;
        border: none !important;
        padding: 0 !important;
    }
    #register tbody tr:not(.register-empty):not(.mobile-cart-detail-row) td:first-child a {
        display: inline-flex !important;
        align-items: center !important;
        justify-content: center !important;
        width: 38px !important;
        height: 38px !important;
        border-radius: 8px !important;
        background: #fee2e2 !important;
        color: #dc2626 !important;
    }
    #register tbody tr:not(.register-empty):not(.mobile-cart-detail-row) td:nth-child(3) {
        grid-column: 1 / -1 !important;
        grid-row: 1 !important;
        font-size: 15px !important;
        font-weight: 700 !important;
        color: #0f172a !important;
        text-align: left !important;
        border: none !important;
        padding: 0 0 6px !important;
        border-bottom: 1px solid #f1f5f9 !important;
    }
    #register tbody tr:not(.register-empty):not(.mobile-cart-detail-row) td:nth-child(2) {
        grid-column: 1 !important;
        text-align: left !important;
        font-size: 12px !important;
        color: #64748b !important;
        border: none !important;
        padding: 0 !important;
    }
    #register tbody tr:not(.register-empty):not(.mobile-cart-detail-row) td:not(:first-child):not(:nth-child(2)):not(:nth-child(3)) {
        display: flex !important;
        flex-direction: column !important;
        align-items: flex-start !important;
        border: none !important;
        padding: 2px 0 !important;
    }
    #register tbody tr:not(.register-empty):not(.mobile-cart-detail-row) td[data-mobile-label]:before {
        content: attr(data-mobile-label) !important;
        font-size: 10px !important;
        font-weight: 700 !important;
        text-transform: uppercase !important;
        letter-spacing: 0.05em !important;
        color: #94a3b8 !important;
        margin-bottom: 2px !important;
    }
    #register tbody tr:not(.register-empty):not(.mobile-cart-detail-row) td input.form-control {
        width: 100% !important;
        min-height: 38px !important;
        font-size: 16px !important;
    }
}
@media (max-width: 1024px) {
    .quick-cash-row .quick-cash-btn {
        min-height: 40px;
        padding: 6px 8px !important;
        font-size: 13px !important;
    }
}
<?php if ($isRefund): ?>
.aza-refund-workspace {
    padding: clamp(12px, 2vw, 24px);
}
.aza-refund-grid {
    display: grid;
    grid-template-columns: minmax(0, 1fr) minmax(290px, 360px);
    gap: 16px;
    align-items: start;
}
.aza-refund-grid #register_wrapper,
.aza-refund-grid #overall_sale {
    float: none;
    width: auto;
    min-width: 0;
    margin: 0;
}
.aza-refund-grid #overall_sale,
.aza-refund-grid #mode_form,
.aza-refund-grid #add_item_form {
    background: var(--aza-surface, #fff);
    border: 1px solid var(--aza-border, #dedde0);
    border-radius: 8px;
    box-shadow: none;
}
.aza-refund-grid #overall_sale {
    padding: 0;
    text-align: start;
}
.aza-refund-grid #overall_sale > .panel-body {
    padding: 16px;
}
.aza-refund-section-title {
    margin: 0;
    padding: 14px 16px;
    border-bottom: 1px solid var(--aza-border, #dedde0);
    color: var(--aza-ink, #242126);
    font-size: 15px;
    font-weight: 600;
}
.aza-refund-grid #add_item_form .panel-body {
    padding: 14px 16px;
}
.aza-refund-grid .item-search-li {
    flex: 1 1 200px;
    min-width: 0;
}
.aza-refund-grid #item {
    width: 100%;
    min-height: 38px;
}
.aza-refund-list-title {
    background: var(--aza-surface, #fff);
    border: 1px solid var(--aza-border, #dedde0);
    border-radius: 8px 8px 0 0;
}
.aza-refund-list {
    border: 1px solid var(--aza-border, #dedde0);
    border-top: 0;
    border-radius: 0 0 8px 8px;
}
.aza-refund-grid #register.aza-refund-lines :is(th, td) {
    padding: 9px 12px;
    text-align: start;
    border-bottom: 1px solid var(--aza-border, #dedde0);
}
.aza-refund-grid #register.aza-refund-lines thead th {
    background: var(--aza-canvas, #f7f7f8);
    color: var(--aza-ink-secondary, #655e68);
    font-size: 12px;
}
.aza-refund-grid #register.aza-refund-lines tbody tr,
.aza-refund-payments tbody tr {
    cursor: default;
}
.aza-refund-grid #register.aza-refund-lines tbody tr:last-child td {
    border-bottom: 0;
}
.aza-refund-grid #register.aza-refund-lines:has(.register-empty) thead {
    display: none;
}
.aza-refund-grid #register.aza-refund-lines .register-empty td {
    text-align: center;
}
.aza-refund-values {
    width: 100%;
    border-collapse: collapse;
    color: var(--aza-ink, #242126);
    font-variant-numeric: tabular-nums;
}
.aza-refund-values :is(th, td) {
    padding: 8px 0;
    text-align: start;
}
.aza-refund-values th:first-child {
    font-weight: 500;
    color: var(--aza-ink-secondary, #655e68);
}
.aza-refund-values#sale_totals tr:last-child th {
    border-top: 1px solid var(--aza-border, #dedde0);
    font-weight: 600;
}
.aza-refund-payments {
    margin-top: 12px;
}
.aza-refund-payments td {
    white-space: normal;
    overflow-wrap: anywhere;
}
.aza-refund-grid .register-empty .alert {
    margin: 0;
    padding: 24px 12px;
    border: 0;
    background: transparent;
    color: var(--aza-ink-secondary, #655e68);
}
.aza-refund-grid #finish_sale_button,
.aza-refund-grid #cash_complete_button {
    background: var(--aza-primary, #714b67);
    border-color: var(--aza-primary, #714b67);
}
@media (max-width: 991px) {
    .aza-refund-grid {
        grid-template-columns: minmax(0, 1fr);
    }
}
<?php endif; ?>
</style>

<div class="aza-sales-shell aza-fullbleed">
    <div class="aza-sales-cp print_hide">
        <div class="aza-sales-cp-left">
            <?php if (! $isRefund): ?>
                <a href="<?= site_url('sales/order/new') ?>" class="btn btn-primary btn-sm">New Quotation</a>
            <?php endif; ?>
            <div class="aza-sales-breadcrumb<?= $isRefund ? '' : ' aza-sales-d-only' ?>">
                <a href="<?= site_url('sales/orders') ?>" class="aza-sales-breadcrumb-parent">Orders</a>
                <span class="aza-sales-breadcrumb-curr"><?= esc($mode === 'return' ? 'Sales Refunds' : ($mode_label ?? 'Sales Workbench')) ?></span>
            </div>
        </div>
        <div class="aza-sales-cp-right">
            <a href="<?= site_url('sales/orders') ?>" class="btn btn-default btn-sm aza-sales-d-only">
                <?= AzaIcons::ui('list', 14) ?> Orders
            </a>
            <a href="<?= site_url('sales_terminal') ?>" class="btn btn-default btn-sm">
                <?= AzaIcons::ui('store', 14) ?> Sales Terminal
            </a>
        </div>
    </div>

    <div<?= $isRefund ? ' class="aza-refund-workspace"' : ' style="padding: 12px 14px; overflow: hidden;"' ?>>
        <?php
        if (isset($error)) {
            echo '<div class="alert alert-dismissible alert-danger">' . esc($error) . '</div>';
        }

if (! empty($warning)) {
    echo '<div class="alert alert-dismissible alert-warning">' . esc($warning) . '</div>';
}

if (isset($success)) {
    echo '<div class="alert alert-dismissible alert-success">' . esc($success) . '</div>';
}

helper('url');
?>

<?php if ($isRefund): ?>
    <div class="aza-refund-grid">
<?php endif; ?>
<div id="register_wrapper">

    <!-- Top register controls -->
    <?= form_open("{$controller_name}/changeMode", ['id' => 'mode_form', 'class' => 'form-horizontal panel panel-default']) ?>
        <div class="panel-body form-group">
            <ul>
                <li class="pull-left first_li">
                    <label class="control-label"><?= lang(ucfirst($controller_name) . '.mode') ?></label>
                </li>
                <li class="pull-left">
                    <?= form_dropdown('mode', $modes, $mode, ['onchange' => "$('#mode_form').submit();", 'class' => 'selectpicker show-menu-arrow', 'data-style' => 'btn-default btn-sm', 'data-width' => 'fit']) ?>
                </li>
                <?= form_hidden('stock_location', (string) ($stock_location ?? 1)) ?>
                <?= form_hidden('dinner_table', (string) ($selected_table ?? 0)) ?>

                <li class="pull-right" style="margin-right: 5px;">
                    <a href="<?= site_url('register_shifts') ?>" class="btn btn-default btn-sm" id="sales_shift_button">
                        <?= AzaIcons::ui('clock', 14) ?> <?= esc(lang('Sales.shift_title')) ?>
                    </a>
                </li>

                <li class="pull-right">
                    <button type="button" id="new_item_button" class="btn btn-default btn-sm modal-dlg" data-btn-new="<?= lang('Common.new') ?>" data-btn-submit="<?= lang('Common.submit') ?>" data-href="<?= site_url('items/view') ?>" title="<?= lang(ucfirst($controller_name) . '.new_item') ?>">
                        <?= AzaIcons::ui('plus', 14) ?> <?= esc(lang(ucfirst($controller_name) . '.new_item')) ?>
                    </button>
                </li>
                <?php $employee = model(Employee::class); ?>
                <?php if ($employee->has_grant('sales_change_price', session('person_id'))) { ?>
                    <li class="pull-right" style="margin-right: 5px;">
                        <a href="<?= site_url('sales/priceApprovals') ?>" class="btn btn-default btn-sm" id="sales_price_approvals_button">
                            <?= AzaIcons::ui('check', 14) ?> <?= esc(lang('Sales.price_approvals')) ?>
                        </a>
                    </li>
                <?php } ?>
            </ul>
        </div>
    <?= form_close() ?>

    <?php $tabindex = 0; ?>

    <?= form_open("{$controller_name}/add", ['id' => 'add_item_form', 'class' => 'form-horizontal panel panel-default', 'data-local-feedback' => 'true']) ?>
        <div class="panel-body form-group">
            <ul>
                <li class="pull-left first_li">
                    <label for="item" class="control-label"><?= lang(ucfirst($controller_name) . '.find_or_scan_item_or_receipt') ?></label>
                </li>
                <li class="pull-left item-search-li">
                    <?= form_input(['name' => 'item', 'id' => 'item', 'class' => 'form-control input-sm', 'size' => '50', 'tabindex' => ++$tabindex, 'autocomplete' => 'off']) ?>
                    <span class="ui-helper-hidden-accessible" role="status"></span>
                </li>
                <li class="pull-left" style="margin-left: 6px; display: flex; align-items: center; gap: 6px; flex-wrap: wrap;">
                    <button type="button" id="focus_scan_button" class="btn btn-default btn-sm" title="Return focus to barcode scanner (F2)">
                        <?= AzaIcons::ui('barcode', 14) ?> Focus Scan (F2)
                    </button>
                    <span id="scan_pending_badge" class="label label-info" style="display: none; padding: 5px 8px;">Scanning...</span>
                </li>
            </ul>
        </div>
    <?= form_close() ?>

    <div id="camera_inline_strip" class="panel panel-info" style="display: none; margin-bottom: 10px;">
        <div class="panel-body" style="padding: 8px 12px; display: flex; align-items: center; gap: 12px; flex-wrap: wrap;">
            <div style="position: relative; width: 240px; min-height: 130px; background: #0f172a; border-radius: 4px; overflow: hidden; flex: 0 0 auto;">
                <div id="camera_inline_reader" style="width: 100%;"></div>
            </div>
            <div style="flex: 1 1 180px;">
                <div style="font-weight: 600; font-size: 13px; margin-bottom: 4px;">
                    <span class="label label-success">LIVE</span> Always-On QR &amp; Barcode Scanner
                </div>
                <div id="camera_inline_status" class="small text-muted" style="margin-bottom: 6px;">Ready — hold any barcode or QR code in front of the camera.</div>
                <div style="display: flex; gap: 6px; flex-wrap: wrap;">
                    <button type="button" id="camera_inline_scan_again" class="btn btn-primary btn-xs" style="display: none;">
                        <span class="glyphicon glyphicon-refresh">&nbsp;</span>Scan Again
                    </button>
                    <button type="button" id="camera_inline_stop" class="btn btn-default btn-xs">
                        <span class="glyphicon glyphicon-stop">&nbsp;</span>Turn Off Camera
                    </button>
                </div>
            </div>
        </div>
    </div>

    <div class="modal fade" id="camera_scanner_modal" tabindex="-1" role="dialog" aria-labelledby="camera_scanner_title">
        <div class="modal-dialog modal-sm" role="document">
            <div class="modal-content">
                <div class="modal-header">
                    <button type="button" class="close" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button>
                    <h4 class="modal-title" id="camera_scanner_title">
                        <span class="glyphicon glyphicon-camera">&nbsp;</span>Camera Barcode Scanner
                    </h4>
                </div>
                <div class="modal-body text-center">
                    <div style="position: relative; background: #0f172a; border-radius: 4px; overflow: hidden; min-height: 220px;">
                        <div id="camera_modal_reader" style="width: 100%;"></div>
                    </div>
                    <p id="camera_scanner_status" class="small text-muted" style="margin-top: 8px; margin-bottom: 0;">Point the camera at a barcode or QR code.</p>
                </div>
                <div class="modal-footer">
                    <button type="button" id="camera_scan_again_button" class="btn btn-primary btn-sm" style="display: none;">
                        <span class="glyphicon glyphicon-refresh">&nbsp;</span>Scan Again
                    </button>
                    <button type="button" class="btn btn-default btn-sm" data-dismiss="modal">Close</button>
                </div>
            </div>
        </div>
    </div>


    <!-- Sale Items List -->

    <?php if ($isRefund): ?>
        <h2 class="aza-refund-section-title aza-refund-list-title" id="refund-items-heading">Items to Return</h2>
    <?php endif; ?>
    <div<?= $isRefund ? ' class="aza-sales-list-wrap aza-refund-list" role="region" aria-labelledby="refund-items-heading" tabindex="0"' : ' class="sales-register-table-wrapper"' ?>>
    <table class="<?= $isRefund ? 'aza-sales-table aza-refund-lines' : 'sales_table_100' ?>" id="register">
        <thead>
            <tr>
                <th style="width: 5%;"><?= lang('Common.delete') ?></th>
                <th style="width: 15%;"><?= lang(ucfirst($controller_name) . '.item_number') ?></th>
                <th style="width: 30%;"><?= lang(ucfirst($controller_name) . '.item_name') ?></th>
                <th style="width: 10%;"><?= lang(ucfirst($controller_name) . '.price') ?></th>
                <th style="width: 10%;"><?= lang(ucfirst($controller_name) . '.quantity') ?></th>
                <th style="width: 15%;"><?= lang(ucfirst($controller_name) . '.tax_percent') ?></th>
                <th style="width: 10%;"><?= lang(ucfirst($controller_name) . '.total') ?></th>
                <th style="width: 5%;"><?= lang(ucfirst($controller_name) . '.update') ?></th>
            </tr>
        </thead>
        <tbody id="cart_contents">

            <?php if (count($cart) === 0) { ?>
                <tr class="register-empty">
                    <td colspan="8">
                        <div class="alert alert-dismissible alert-info"><?= lang(ucfirst($controller_name) . '.no_items_in_cart') ?></div>
                    </td>
                </tr>
            <?php
            } else {
                foreach (array_reverse($cart, true) as $line => $item) {
                    ?>
                    <?= form_open("{$controller_name}/editItem/{$line}", ['class' => 'form-horizontal', 'id' => "cart_{$line}"]) ?>
                        <tr>
                            <td>
                                <?= anchor("{$controller_name}/deleteItem/{$line}", '<span class="glyphicon glyphicon-trash"></span>');
                    echo form_hidden('location', (string) $item['item_location']);
                    echo form_input(['type' => 'hidden', 'name' => 'item_id', 'value' => $item['item_id']]);
                    ?>
                            </td>
                            <?php if ($item['item_type'] === ITEM_TEMP) { ?>
                                <td><?= form_input(['name' => 'item_number', 'id' => 'item_number', 'class' => 'form-control input-sm', 'value' => $item['item_number'], 'tabindex' => ++$tabindex]) ?></td>
                                <td style="text-align: center;">
                                    <?= form_input(['name' => 'name', 'id' => 'name', 'class' => 'form-control input-sm', 'value' => $item['name'], 'tabindex' => ++$tabindex]) ?>
                                </td>
                            <?php } else { ?>
                                <td><?= esc($item['item_number']) ?></td>
                                <td style="text-align: center;">
                                    <?= esc($item['name']) . ' ' . esc(implode(' ', [$item['attribute_values'], $item['attribute_dtvalues']])) ?>
                                    <br>
                                    <?php if ($item['stock_type'] === '0'): echo '[' . to_quantity_decimals($item['in_stock']) . ' in ' . esc($item['stock_name']) . ']';
                                    endif; ?>
                                </td>
                            <?php } ?>

                            <td>
                                <?php
                                if ($itemsModuleAllowed) {
                                    echo form_input(['name' => 'price', 'class' => 'form-control input-sm', 'value' => to_currency_no_money($item['price']), 'tabindex' => ++$tabindex, 'onClick' => 'this.select();']);
                                    if (! $changePrice) {
                                        echo form_input(['name' => 'change_reason', 'class' => 'form-control input-sm', 'maxlength' => 255, 'placeholder' => lang('Sales.price_change_reason')]);
                                    }
                                } else {
                                    echo to_currency($item['price']);
                                    echo form_hidden('price', to_currency_no_money($item['price']));
                                }
                    ?>
                            </td>

                            <td>
                                <?php
                    if ($item['is_serialized']) {
                        echo to_quantity_decimals($item['quantity']);
                        echo form_hidden('quantity', $item['quantity']);
                    } else {
                        echo form_input(['name' => 'quantity', 'class' => 'form-control input-sm', 'value' => to_quantity_decimals($item['quantity']), 'tabindex' => ++$tabindex, 'onClick' => 'this.select();']);
                    }
                    ?>
                            </td>

                            <td>
                                <div class="input-group">
                                    <?= form_input([
                                        'name'     => 'tax_rate',
                                        'class'    => 'form-control input-sm text-right',
                                        'value'    => to_decimals($item['tax_rate'] ?? 18.0),
                                        'tabindex' => ++$tabindex,
                                        'onClick'  => 'this.select();',
                                    ]) ?>
                                    <span class="input-group-addon"><b>%</b></span>
                                </div>
                                <?= form_hidden('discount', '0') ?>
                                <?= form_hidden('discount_type', (string) PERCENT) ?>
                            </td>

                            <td>
                                <?php
                    if ($item['item_type'] === ITEM_AMOUNT_ENTRY) {    // TODO: === ?
                        echo form_input(['name' => 'discounted_total', 'class' => 'form-control input-sm', 'value' => to_currency_no_money($item['discounted_total']), 'tabindex' => ++$tabindex, 'onClick' => 'this.select();']);
                    } else {
                        echo to_currency($item['discounted_total']);
                    }
                    ?>
                            </td>

                            <td>
                                <a href="javascript:document.getElementById('<?= "cart_{$line}" ?>').submit();" title="<?= lang(ucfirst($controller_name) . '.update') ?>">
                                    <span class="glyphicon glyphicon-refresh"></span>
                                </a>
                            </td>
                        </tr>
                        <tr>
                            <?php if ($item['item_type'] === ITEM_TEMP) { ?>
                                <td><?= form_input(['type' => 'hidden', 'name' => 'item_id', 'value' => $item['item_id']]) ?></td>
                                <td style="text-align: center;" colspan="6">
                                    <?= form_input(['name' => 'item_description', 'id' => 'item_description', 'class' => 'form-control input-sm', 'value' => $item['description'], 'tabindex' => ++$tabindex]) ?>
                                </td>
                                <td> </td>
                            <?php } else { ?>
                                <td>&nbsp;</td>
                                <?php if ($item['allow_alt_description']) { ?>
                                    <td style="color: #2F4F4F;"><?= lang(ucfirst($controller_name) . '.description_abbrv') ?></td>
                                <?php } ?>

                                <td colspan="2" style="text-align: left;">
                                    <?php
                        if ($item['allow_alt_description']) {
                            echo form_input(['name' => 'description', 'class' => 'form-control input-sm', 'value' => $item['description'], 'onClick' => 'this.select();']);
                        } else {
                            if ($item['description'] !== '') {
                                echo esc($item['description']);
                                echo form_hidden('description', $item['description']);
                            } else {
                                echo lang(ucfirst($controller_name) . '.no_description');
                                echo form_hidden('description', '');
                            }
                        }
                                ?>
                                </td>
                                <td>&nbsp;</td>
                                <td style="color: #2F4F4F;">
                                    <?php
                                if ($item['is_serialized']) {
                                    echo lang(ucfirst($controller_name) . '.serial');
                                }
                                ?>
                                </td>
                                <td colspan="4" style="text-align: left;">
                                    <?php
                                if ($item['is_serialized']) {
                                    echo form_input(['name' => 'serialnumber', 'class' => 'form-control input-sm', 'value' => $item['serialnumber'], 'onClick' => 'this.select();']);
                                } else {
                                    echo form_hidden('serialnumber', '');
                                }
                                ?>
                                </td>
                            <?php } ?>
                        </tr>
                    <?= form_close() ?>
            <?php
                }
            }
?>
        </tbody>
    </table>
    </div>
</div>

<!-- Overall Sale -->

<div id="overall_sale" class="panel panel-default">
    <?php if ($isRefund): ?>
        <h2 class="aza-refund-section-title">Refund Summary</h2>
    <?php endif; ?>
    <div class="panel-body">
        <?= form_open("{$controller_name}/selectCustomer", ['id' => 'select_customer_form', 'class' => 'form-horizontal']) ?>
            <?php if (isset($customer)) { ?>
                <table class="<?= $isRefund ? 'aza-refund-values' : 'sales_table_100' ?>">
                    <tr>
                        <th style="width: 55%;"><?= lang(ucfirst($controller_name) . '.customer') ?></th>
                        <th style="width: 45%; text-align: right;"><?= anchor("customers/view/{$customer_id}", esc($customer), ['class' => 'modal-dlg', 'data-btn-submit' => lang('Common.submit'), 'title' => lang('Customers.update')]) ?></th>
                    </tr>
                    <?php if (! empty($customer_email)) { ?>
                        <tr>
                            <th style="width: 55%;"><?= lang(ucfirst($controller_name) . '.customer_email') ?></th>
                            <th style="width: 45%; text-align: right;"><?= esc($customer_email) ?></th>
                        </tr>
                    <?php } ?>
                    <?php if (! empty($customer_address)) { ?>
                        <tr>
                            <th style="width: 55%;"><?= lang(ucfirst($controller_name) . '.customer_address') ?></th>
                            <th style="width: 45%; text-align: right;"><?= esc($customer_address) ?></th>
                        </tr>
                    <?php } ?>
                    <?php if (! empty($customer_location)) { ?>
                        <tr>
                            <th style="width: 55%;"><?= lang(ucfirst($controller_name) . '.customer_location') ?></th>
                            <th style="width: 45%; text-align: right;"><?= esc($customer_location) ?></th>
                        </tr>
                    <?php } ?>
                    <tr>
                        <th style="width: 55%;"><?= lang(ucfirst($controller_name) . '.customer_discount') ?></th>
                        <th style="width: 45%; text-align: right;"><?= ($customer_discount_type === FIXED) ? to_currency($customer_discount) : $customer_discount . '%' ?></th>
                    </tr>
                    <?php if ($config['customer_reward_enable']): ?>
                        <?php if (! empty($customer_rewards)) { ?>
                            <tr>
                                <th style="width: 55%;"><?= lang(ucfirst($controller_name) . '.rewards_package') ?></th>
                                <th style="width: 45%; text-align: right;"><?= esc($customer_rewards['package_name']) ?></th>
                            </tr>
                            <tr>
                                <th style="width: 55%;"><?= lang('Customers.available_points') ?></th>
                                <th style="width: 45%; text-align: right;"><?= esc($customer_rewards['points']) ?></th>
                            </tr>
                        <?php } ?>
                    <?php endif; ?>
                    <tr>
                        <th style="width: 55%;"><?= lang(ucfirst($controller_name) . '.customer_total') ?></th>
                        <th style="width: 45%; text-align: right;"><?= to_currency($customer_total) ?></th>
                    </tr>
                    <?php if (! empty($mailchimp_info)) { ?>
                        <tr>
                            <th style="width: 55%;"><?= lang(ucfirst($controller_name) . '.customer_mailchimp_status') ?></th>
                            <th style="width: 45%; text-align: right;"><?= esc($mailchimp_info['status']) ?></th>
                        </tr>
                    <?php } ?>
                </table>

                <?= anchor(
                    "{$controller_name}/removeCustomer",
                    '<span class="glyphicon glyphicon-remove">&nbsp;</span>' . lang('Common.remove') . ' ' . lang('Customers.customer'),
                    ['class' => 'btn btn-danger btn-sm', 'id' => 'remove_customer_button', 'title' => lang('Common.remove') . ' ' . lang('Customers.customer')],
                )
                ?>
            <?php } else { ?>
                <div class="form-group" id="select_customer">
                    <label id="customer_label" for="customer" class="control-label" style="margin-bottom: 1em; margin-top: -1em;">
                        <?= lang(ucfirst($controller_name) . '.select_customer') . esc(" {$customer_required}") ?>
                    </label>
                    <?= form_input(['name' => 'customer', 'id' => 'customer', 'class' => 'form-control input-sm', 'value' => lang(ucfirst($controller_name) . '.start_typing_customer_name')]) ?>

                    <button class="btn btn-default btn-sm modal-dlg" data-btn-submit="<?= lang('Common.submit') ?>" data-href="<?= 'customers/view' ?>" title="<?= lang(ucfirst($controller_name) . '.new_customer') ?>">
                        <?= AzaIcons::ui('user', 14) ?> <?= esc(lang(ucfirst($controller_name) . '.new_customer')) ?>
                    </button>
                    <button class="btn btn-default btn-sm modal-dlg" id="show_keyboard_help" data-href="<?= esc("{$controller_name}/salesKeyboardHelp") ?>" title="<?= lang(ucfirst($controller_name) . '.key_title') ?>">
                        <?= AzaIcons::ui('file-text', 14) ?> <?= esc(lang(ucfirst($controller_name) . '.key_help')) ?>
                    </button>
                </div>
            <?php } ?>
        <?= form_close() ?>

        <?php if ($mode === 'sale_quote') { ?>
            <?php
            $salesperson_options = [];

            foreach ($employees ?? [] as $employeeOption) {
                $salesperson_options[$employeeOption['person_id']] = trim($employeeOption['first_name'] . ' ' . $employeeOption['last_name']);
            }

            $currency_options = [];

            foreach ($currencies ?? [] as $currencyOption) {
                $currency_options[$currencyOption['currency_id']] = $currencyOption['currency_code'] . ' (' . $currencyOption['currency_symbol'] . ')';
            }
            ?>
            <div class="panel panel-default" id="quote_details_panel">
                <div class="panel-heading"><?= lang('Sales.quote_details') ?></div>
                <div class="panel-body">
                    <?= form_open("{$controller_name}/setQuoteDetails", ['id' => 'quote_details_form', 'class' => 'form-horizontal']) ?>
                        <div class="form-group form-group-sm">
                            <?= form_label(lang('Sales.quote_expiry_date'), 'quote_expiry_date', ['class' => 'control-label col-xs-4']) ?>
                            <div class="col-xs-8">
                                <?= form_input(['type' => 'date', 'name' => 'quote_expiry_date', 'id' => 'quote_expiry_date', 'class' => 'form-control input-sm', 'value' => $quote_expiry_date ?? '']) ?>
                            </div>
                        </div>
                        <div class="form-group form-group-sm">
                            <?= form_label(lang('Sales.quote_reference'), 'quote_reference', ['class' => 'control-label col-xs-4']) ?>
                            <div class="col-xs-8">
                                <?= form_input(['name' => 'quote_reference', 'id' => 'quote_reference', 'class' => 'form-control input-sm', 'value' => $quote_reference ?? '', 'maxlength' => 64]) ?>
                            </div>
                        </div>
                        <div class="form-group form-group-sm">
                            <?= form_label(lang('Sales.salesperson'), 'salesperson_id', ['class' => 'control-label col-xs-4']) ?>
                            <div class="col-xs-8">
                                <?= form_dropdown('salesperson_id', $salesperson_options, $salesperson_id, ['class' => 'form-control input-sm', 'id' => 'salesperson_id']) ?>
                            </div>
                        </div>
                        <div class="form-group form-group-sm">
                            <?= form_label(lang('Sales.currency'), 'currency_id', ['class' => 'control-label col-xs-4']) ?>
                            <div class="col-xs-8">
                                <?= form_dropdown('currency_id', $currency_options, $currency_id, ['class' => 'form-control input-sm', 'id' => 'currency_id']) ?>
                            </div>
                        </div>
                        <div class="form-group form-group-sm">
                            <?= form_label(lang('Sales.quote_payment_details'), 'quote_payment_details', ['class' => 'control-label col-xs-4']) ?>
                            <div class="col-xs-8">
                                <?= form_textarea(['name' => 'quote_payment_details', 'id' => 'quote_payment_details', 'class' => 'form-control input-sm', 'rows' => '2', 'value' => $quote_payment_details ?? '']) ?>
                            </div>
                        </div>
                        <div class="form-group form-group-sm">
                            <?= form_label(lang('Sales.quote_terms_and_conditions'), 'quote_terms_and_conditions', ['class' => 'control-label col-xs-4']) ?>
                            <div class="col-xs-8">
                                <?= form_textarea(['name' => 'quote_terms_and_conditions', 'id' => 'quote_terms_and_conditions', 'class' => 'form-control input-sm', 'rows' => '3', 'value' => $quote_terms_and_conditions ?? '']) ?>
                            </div>
                        </div>
                    <?= form_close() ?>
                </div>
            </div>
        <?php } ?>

        <table class="<?= $isRefund ? 'aza-refund-values' : 'sales_table_100' ?>" id="sale_totals">
            <tr>
                <th style="width: 55%;"><?= lang(ucfirst($controller_name) . '.quantity_of_items', [$item_count]) ?></th>
                <th style="width: 45%; text-align: right;"><?= $total_units ?></th>
            </tr>
            <tr>
                <th style="width: 55%;"><?= lang(ucfirst($controller_name) . '.sub_total') ?></th>
                <th style="width: 45%; text-align: right;"><?= to_currency($subtotal) ?></th>
            </tr>
            <?php foreach ($taxes as $tax_group_index => $tax) { ?>
                <tr>
                    <th style="width: 55%;"><?= (float) $tax['tax_rate'] . '% ' . esc($tax['tax_group']) ?></th>
                    <th style="width: 45%; text-align: right;"><?= to_currency_tax($tax['sale_tax_amount']) ?></th>
                </tr>
            <?php } ?>
            <tr>
                <th style="width: 55%; font-size: 150%"><?= lang(ucfirst($controller_name) . '.total') ?></th>
                <th style="width: 45%; font-size: 150%; text-align: right;"><span id="sale_total"><?= to_currency($total) ?></span></th>
            </tr>
        </table>

        <?php if (count($cart) > 0) { // Only show this part if there are Items already in the register?>
            <table class="<?= $isRefund ? 'aza-refund-values' : 'sales_table_100' ?>" id="payment_totals">
                <tr>
                    <th style="width: 55%;"><?= lang(ucfirst($controller_name) . '.payments_total') ?></th>
                    <th style="width: 45%; text-align: right;"><?= to_currency($payments_total) ?></th>
                </tr>
                <tr>
                    <th style="width: 55%; font-size: 120%"><?= lang(ucfirst($controller_name) . '.amount_due') ?></th>
                    <th style="width: 45%; font-size: 120%; text-align: right;"><span id="sale_amount_due"><?= to_currency($amount_due) ?></span></th>
                </tr>
                <?php if ($amount_due < -0.005): ?>
                <tr class="success">
                    <th style="width: 55%; font-size: 130%; color: #15803d;"><?= lang('Sales.change_due') ?: 'Change Due' ?></th>
                    <th style="width: 45%; font-size: 130%; text-align: right; color: #15803d;"><span id="sale_change_due"><?= to_currency(abs($amount_due)) ?></span></th>
                </tr>
                <?php endif; ?>
            </table>

            <div id="payment_details">
                <?php if ($payments_cover_total) { // Show Complete sale button instead of Add Payment if there is no amount due left?>
                    <?= form_open("{$controller_name}/addPayment", ['id' => 'add_payment_form', 'class' => 'form-horizontal', 'data-local-feedback' => 'true']) ?>
                        <input type="hidden" name="complete_after_payment" value="0">
                        <table class="<?= $isRefund ? 'aza-refund-values' : 'sales_table_100' ?>">
                            <tr>
                                <td><?= lang(ucfirst($controller_name) . '.payment') ?></td>
                                <td>
                                    <?= form_dropdown('payment_type', $payment_options, $selected_payment_type, ['id' => 'payment_types', 'class' => 'selectpicker show-menu-arrow', 'data-style' => 'btn-default btn-sm', 'data-width' => '100%', 'disabled' => 'disabled']) ?>
                                </td>
                            </tr>
                            <tr>
                                <td><span id="amount_tendered_label"><?= lang(ucfirst($controller_name) . '.amount_tendered') ?></span></td>
                                <td>
                                    <?= form_input([
                                        'name'     => 'amount_tendered',
                                        'id'       => 'amount_tendered',
                                        'class'    => 'form-control input-sm disabled',
                                        'disabled' => 'disabled',
                                        'value'    => '0',
                                        'size'     => '5',
                                        'tabindex' => ++$tabindex,
                                        'onClick'  => 'this.select();',
                                    ]) ?>
                                </td>
                            </tr>
                            <tr class="reference-code-input reference-code-input-hidden">
                                <td style="padding-top: 8px;"><span id='reference_code_label'><?= lang('Sales.reference_code') ?></span></td>
                                <td style="padding-top: 8px;">
                                    <?= form_input([
                                        'name'     => 'reference_code',
                                        'id'       => 'reference_code',
                                        'class'    => 'form-control input-sm non-giftcard-input',
                                        'disabled' => true,
                                        'value'    => '',
                                        'size'     => 5,
                                        'tabindex' => ++$tabindex,
                                        'onClick'  => 'this.select();']);
                    ?>
                                </td>
                            </tr>
                        </table>
                    <?= form_close() ?>

                    <?php
                    // Only show this part if in sale or return mode
                    if ($pos_mode) {
                        $due_payment = false;

                        if (count($payments) > 0) {
                            foreach ($payments as $payment_id => $payment) {
                                if ($payment['payment_type'] === lang(ucfirst($controller_name) . '.due')) {
                                    $due_payment = true;
                                }
                            }
                        }

                        if (! $due_payment || ($due_payment && isset($customer))) {    // TODO: $due_payment is not needed because the first clause insures that it will always be true if it gets to this point.  Can be shortened to if (!$due_payment || isset($customer))
                            ?>
                            <style>
                                #finish_sale_button {
                                    position: sticky;
                                    bottom: 12px;
                                    z-index: 20;
                                    width: 100%;
                                    margin-top: 8px;
                                    padding: 10px 14px;
                                    font-size: 14px;
                                    font-weight: 600;
                                    box-shadow: 0 4px 14px rgba(0, 0, 0, 0.18);
                                }
                            </style>
                            <div class="btn btn-sm btn-success pull-right" id="finish_sale_button" tabindex="<?= ++$tabindex ?>">
                                <span class="glyphicon glyphicon-ok">&nbsp;</span><?= $isRefund ? 'Complete Refund' : esc(lang(ucfirst($controller_name) . '.complete_sale')) ?>
                            </div>
                    <?php
                        }
                    }
                    ?>
                <?php } else { ?>
                    <?= form_open("{$controller_name}/addPayment", ['id' => 'add_payment_form', 'class' => 'form-horizontal', 'data-local-feedback' => 'true']) ?>
                        <input type="hidden" name="complete_after_payment" value="0">
                        <table class="<?= $isRefund ? 'aza-refund-values' : 'sales_table_100' ?>">
                            <tr>
                                <td><?= lang(ucfirst($controller_name) . '.payment') ?></td>
                                <td>
                                    <?= form_dropdown('payment_type', $payment_options, $selected_payment_type, ['id' => 'payment_types', 'class' => 'selectpicker show-menu-arrow', 'data-style' => 'btn-default btn-sm', 'data-width' => '100%']) ?>
                                </td>
                            </tr>
                            <tr>
                                <td><span id="amount_tendered_label"><?= lang(ucfirst($controller_name) . '.amount_tendered') ?></span></td>
                                <td>
                                    <?= form_input(['name' => 'amount_tendered', 'id' => 'amount_tendered', 'class' => 'form-control input-sm non-giftcard-input', 'value' => to_currency_no_money($amount_due), 'size' => '5', 'tabindex' => ++$tabindex, 'onClick' => 'this.select();']) ?>
                                    <?= form_input(['name' => 'amount_tendered', 'id' => 'amount_tendered', 'class' => 'form-control input-sm giftcard-input', 'disabled' => true, 'value' => to_currency_no_money($amount_due), 'size' => '5', 'tabindex' => ++$tabindex]) ?>
                                    <?php if ($amount_due > 0): ?>
                                        <div class="quick-cash-row">
                                            <button type="button" class="btn btn-default btn-xs quick-cash-btn" data-amount="<?= esc(to_currency_no_money($amount_due)) ?>">Exact</button>
                                            <button type="button" class="btn btn-default btn-xs quick-cash-btn" data-amount="10000">10k</button>
                                            <button type="button" class="btn btn-default btn-xs quick-cash-btn" data-amount="20000">20k</button>
                                            <button type="button" class="btn btn-default btn-xs quick-cash-btn" data-amount="50000">50k</button>
                                            <button type="button" class="btn btn-default btn-xs quick-cash-btn" data-amount="100000">100k</button>
                                        </div>
                                    <?php endif; ?>
                                </td>
                            </tr>
                            <tr class="reference-code-input reference-code-input-hidden">
                                <td style="padding-top: 8px;"><span id='reference_code_label'><?= lang('Sales.reference_code') ?></span></td>
                                <td style="padding-top: 8px;">
                                    <?= form_input([
                                        'name'     => 'reference_code',
                                        'id'       => 'reference_code',
                                        'class'    => 'form-control input-sm non-giftcard-input',
                                        'disabled' => true,
                                        'value'    => '',
                                        'size'     => 5,
                                        'tabindex' => ++$tabindex,
                                        'onClick'  => 'this.select();']);
                    ?>
                                </td>
                            </tr>
                        </table>
                    <?= form_close() ?>

                    <div class="payment-action-row">
                        <div class="btn btn-sm btn-primary" id="cash_complete_button" tabindex="<?= ++$tabindex ?>" title="<?= $isRefund ? 'Record payment and complete the refund' : 'Add payment and complete sale in 1 click' ?>">
                            <?= AzaIcons::ui('check', 14) ?> <?= $isRefund ? 'Refund &amp; Complete' : 'Pay &amp; Complete' ?>
                        </div>
                        <div class="btn btn-sm btn-default" id="add_payment_button" tabindex="<?= ++$tabindex ?>">
                            <?= AzaIcons::ui('credit-card', 14) ?> <?= esc(lang(ucfirst($controller_name) . '.add_payment')) ?>
                        </div>
                    </div>
                <?php } ?>

                <?php if (count($payments) > 0) { // Only show this part if there is at least one payment entered.?>
                    <table class="<?= $isRefund ? 'aza-sales-table aza-refund-payments' : 'sales_table_100' ?>" id="payment_table">
                        <thead>
                            <tr>
                                <th style="width: 10%;"><?= lang('Common.delete') ?></th>
                                <th style="width: 60%;"><?= lang(ucfirst($controller_name) . '.payment_type') ?></th>
                                <th style="width: 20%;"><?= lang(ucfirst($controller_name) . '.payment_amount') ?></th>
                            </tr>
                        </thead>

                        <tbody id="payment_contents">
                            <?php foreach ($payments as $payment_id => $payment) { ?>
                                <tr>
                                    <td><?= anchor("{$controller_name}/deletePayment/" . esc(base64url_encode($payment_id), 'url'), '<span class="glyphicon glyphicon-trash"></span>') ?></td>
                                    <td><?= $payment['payment_type'] ?></td>
                                    <td style="text-align: right;"><?= to_currency($payment['payment_amount']) ?></td>
                                </tr>
                            <?php } ?>
                        </tbody>
                    </table>
                <?php } ?>
            </div>

            <?= form_open("{$controller_name}/cancel", ['id' => 'buttons_form']) ?>
            <div class="form-group" id="buttons_sale">
                <div class="btn btn-sm btn-default pull-left" id="suspend_sale_button"><?= AzaIcons::ui('list', 14) ?> <?= esc(lang(ucfirst($controller_name) . '.suspend_sale')) ?></div>
                <?php if (! $pos_mode) { // Show the finish button for quote/work_order/return/receipt modes?>
                    <div class="btn btn-sm btn-primary" id="finish_invoice_quote_button"><?= AzaIcons::ui('check', 14) ?> <?= esc($mode_label) ?></div>
                <?php } ?>

                <div class="btn btn-sm btn-default text-danger pull-right" id="cancel_sale_button"><?= AzaIcons::ui('x', 14) ?> <?= esc(lang(ucfirst($controller_name) . '.cancel_sale')) ?></div>
            </div>
            <?= form_close() ?>

            <?php if ($payments_cover_total || ! $pos_mode) { // Only show this part if the payment cover the total?>
                <div class="container-fluid">
                    <div class="no-gutter row">
                        <div class="form-group form-group-sm">
                            <div class="col-xs-12">
                                <?= form_label(lang('Common.comments'), 'comments', ['class' => 'control-label', 'id' => 'comment_label', 'for' => 'comment']) ?>
                                <?= form_textarea(['name' => 'comment', 'id' => 'comment', 'class' => 'form-control input-sm', 'value' => $comment, 'rows' => '2']) ?>
                            </div>
                        </div>
                    </div>
                    <div class="row">
                        <div class="form-group form-group-sm">
                            <div class="col-xs-6">
                                <label for="sales_print_after_sale" class="control-label checkbox">
                                    <?= form_checkbox(['name' => 'sales_print_after_sale', 'id' => 'sales_print_after_sale', 'value' => 1, 'checked' => $print_after_sale]) ?>
                                    <?= lang(ucfirst($controller_name) . '.print_after_sale') ?>
                                </label>
                            </div>

                            <?php if (! empty($customer_email)) { ?>
                                <div class="col-xs-6">
                                    <label for="email_receipt" class="control-label checkbox">
                                        <?= form_checkbox(['name' => 'email_receipt', 'id' => 'email_receipt', 'value' => 1, 'checked' => $email_receipt]) ?>
                                        <?= lang(ucfirst($controller_name) . '.email_receipt') ?>
                                    </label>
                                </div>
                            <?php } ?>
                            <?php if ($mode === 'sale_work_order') { ?>
                                <div class="col-xs-6">
                                    <label for="price_work_orders" class="control-label checkbox">
                                        <?= form_checkbox(['name' => 'price_work_orders', 'id' => 'price_work_orders', 'value' => 1, 'checked' => $price_work_orders]) ?>
                                        <?= lang(ucfirst($controller_name) . '.include_prices') ?>
                                    </label>
                                </div>
                            <?php } ?>
                        </div>
                    </div>
                    <?php if (($mode === 'sale_invoice') && $config['invoice_enable']) { ?>
                        <div class="row">
                            <div class="form-group form-group-sm">
                                <div class="col-xs-6">
                                    <label for="sales_invoice_number" class="control-label checkbox">
                                        <?= lang(ucfirst($controller_name) . '.invoice_enable') ?>
                                    </label>
                                </div>

                                <div class="col-xs-6">
                                    <div class="input-group input-group-sm">
                                        <span class="input-group-addon input-sm">#</span>
                                        <?= form_input(['name' => 'sales_invoice_number', 'id' => 'sales_invoice_number', 'class' => 'form-control input-sm', 'value' => $invoice_number]) ?>
                                    </div>
                                </div>
                            </div>
                        </div>
                    <?php } ?>
                </div>
        <?php
            }
        }
?>
    </div>
</div>
<?php if ($isRefund): ?>
    </div>
<?php endif; ?>

<script type="text/javascript">
    const keyboardShortcuts = <?= json_encode($keyboardShortcuts ?? []) ?>;
    const paymentsCoverTotal = <?= json_encode((bool) $payments_cover_total) ?>;
    const referenceCodePaymentTypes = <?= json_encode($reference_code_payment_types) ?>;
    const shortcutCodes = {
        items: keyboardShortcuts?.items?.code ?? null,
        customers: keyboardShortcuts?.customers?.code ?? null,
        suspend: keyboardShortcuts?.suspend?.code ?? null,
        suspended: keyboardShortcuts?.suspended?.code ?? null,
        amount: keyboardShortcuts?.amount?.code ?? null,
        payment: keyboardShortcuts?.payment?.code ?? null,
        complete: keyboardShortcuts?.complete?.code ?? null,
        finish: keyboardShortcuts?.finish?.code ?? null,
        help: keyboardShortcuts?.help?.code ?? null,
        cancel: keyboardShortcuts?.cancel?.code ?? null
    };

    $(document).ready(function() {
        const redirect = function() {
            window.location.href = <?= json_encode(site_url('sales/mode/' . $mode)) ?>;
        };

        $("#remove_customer_button").click(function() {
            $.post("<?= site_url('sales/removeCustomer'); ?>", redirect);
        });

        $(".delete_item_button").click(function() {
            const item_id = $(this).data('item-id');
            $.post("<?= site_url('sales/deleteItem/'); ?>" + item_id, redirect);
        });

        $(".delete_payment_button").click(function() {
            const item_id = $(this).data('payment-id');
            $.post("<?= site_url('sales/deletePayment/'); ?>" + item_id, redirect);
        });

        $("input[name='item_number']").change(function() {
            const item_id = $(this).parents('tr').find("input[name='item_id']").val();
            const item_number = $(this).val();
            $.ajax({
                url: "<?= site_url('sales/changeItemNumber') ?>",
                method: 'post',
                data: {
                    'item_id': item_id,
                    'item_number': item_number,
                },
                dataType: 'json'
            });
        });

        $("input[name='name']").change(function() {
            const item_id = $(this).parents('tr').find("input[name='item_id']").val();
            const item_name = $(this).val();
            $.ajax({
                url: "<?= site_url('sales/changeItemName') ?>",
                method: 'post',
                data: {
                    'item_id': item_id,
                    'item_name': item_name,
                },
                dataType: 'json'
            });
        });

        $("input[name='item_description']").change(function() {
            const item_id = $(this).parents('tr').find("input[name='item_id']").val();
            const item_description = $(this).val();
            $.ajax({
                url: "<?= site_url('sales/changeItemDescription') ?>",
                method: 'post',
                data: {
                    'item_id': item_id,
                    'item_description': item_description,
                },
                dataType: 'json'
            });
        });

        $('#item').focus();

        $('#item').blur(function() {
            $(this).val("<?= lang(ucfirst($controller_name) . '.start_typing_item_name') ?>");
        });

        $('#item').autocomplete({
            source: "<?= esc("{$controller_name}/itemSearch") ?>",
            minChars: 0,
            autoFocus: false,
            delay: 500,
            select: function(a, ui) {
                $(this).val(ui.item.value);
                $('#add_item_form').submit();
                return false;
            }
        });

        $('#item').keypress(function(e) {
            if (e.which == 13) {
                $('#add_item_form').submit();
                return false;
            }
        });

        const clear_fields = function() {
            if ($(this).val().match("<?= lang(ucfirst($controller_name) . '.start_typing_item_name') . '|' . lang(ucfirst($controller_name) . '.start_typing_customer_name') ?>")) {
                $(this).val('');
            }
        };

        $('#item, #customer').click(clear_fields).dblclick(function(event) {
            $(this).autocomplete('search');
        });

        $('#customer').blur(function() {
            $(this).val("<?= lang(ucfirst($controller_name) . '.start_typing_customer_name') ?>");
        });

        $('#customer').autocomplete({
            source: "<?= site_url('customers/suggest') ?>",
            minChars: 0,
            delay: 10,
            select: function(a, ui) {
                $(this).val(ui.item.value);
                $('#select_customer_form').submit();
                return false;
            }
        });

        $('#customer').keypress(function(e) {
            if (e.which == 13) {
                $('#select_customer_form').submit();
                return false;
            }
        });

        $('.giftcard-input').autocomplete({
            source: "<?= site_url('giftcards/suggest') ?>",
            minChars: 0,
            delay: 10,
            select: function(a, ui) {
                $(this).val(ui.item.value);
                $('#add_payment_form').submit();
                return false;
            }
        });

        $('#comment').keyup(function() {
            $.post("<?= esc(site_url("{$controller_name}/setComment")) ?>", {
                comment: $('#comment').val()
            });
        });

        const postQuoteDetails = function() {
            $.post("<?= esc(site_url("{$controller_name}/setQuoteDetails")) ?>", $('#quote_details_form').serialize());
        };

        $('#quote_details_form').submit(function(event) {
            event.preventDefault();
            postQuoteDetails();
        });

        $('#quote_details_form').on('change', 'input, select', postQuoteDetails);
        $('#quote_details_form').on('blur', 'textarea', postQuoteDetails);

        <?php if ($config['invoice_enable']) { ?>
            $('#sales_invoice_number').keyup(function() {
                $.post("<?= esc(site_url("{$controller_name}/setInvoiceNumber")) ?>", {
                    sales_invoice_number: $('#sales_invoice_number').val()
                });
            });

        <?php } ?>

        $('#sales_print_after_sale').change(function() {
            $.post("<?= esc(site_url("{$controller_name}/setPrintAfterSale")) ?>", {
                sales_print_after_sale: $(this).is(':checked')
            });
        });

        $('#price_work_orders').change(function() {
            $.post("<?= esc(site_url("{$controller_name}/setPriceWorkOrders")) ?>", {
                price_work_orders: $(this).is(':checked')
            });
        });

        $('#email_receipt').change(function() {
            $.post("<?= esc(site_url("{$controller_name}/setEmailReceipt")) ?>", {
                email_receipt: $(this).is(':checked')
            });
        });

        let saleSubmitting = false;
        const saleRequestToken = 'sale_' + Date.now() + '_' + Math.random().toString(36).slice(2, 10);
        const submitSaleOnce = (btnSelector) => {
            if (saleSubmitting) {
                return;
            }
            saleSubmitting = true;
            $(btnSelector).addClass('disabled').css('pointer-events', 'none');
            const $form = $('#buttons_form');
            if ($form.find('input[name="sale_request_token"]').length === 0) {
                $form.append($('<input>', { type: 'hidden', name: 'sale_request_token', value: saleRequestToken }));
            }
            $form.attr('action', "<?= "{$controller_name}/complete" ?>");
            $form.submit();
        };

        $('#finish_sale_button').click(function() {
            submitSaleOnce('#finish_sale_button');
        });

        $('#finish_invoice_quote_button').click(function() {
            submitSaleOnce('#finish_invoice_quote_button');
        });

        $(document).on('keydown', function(e) {
            if (e.key === 'F2') {
                e.preventDefault();
                $('#item').focus().select();
            } else if (e.key === 'F8') {
                e.preventDefault();
                $('input[name="amount_tendered"]:enabled').first().focus().select();
            } else if (e.key === 'F9') {
                e.preventDefault();
                if ($('#finish_sale_button').length) {
                    $('#finish_sale_button').click();
                } else if ($('#add_payment_button').length) {
                    $('#add_payment_button').click();
                }
            }
        });

        $(document).on('click', '.quick-cash-btn', function() {
            const amt = $(this).data('amount');
            $('input[name="amount_tendered"]:enabled').first().val(amt).focus().select();
        });

        let paymentSubmitting = false;
        $(document).on('click', '#cash_complete_button', function() {
            if (paymentSubmitting) {
                return;
            }
            paymentSubmitting = true;
            $(this).addClass('disabled').html('<span class="glyphicon glyphicon-refresh">&nbsp;</span>Completing...');
            $('#add_payment_button').addClass('disabled');
            $('#add_payment_form input[name="complete_after_payment"]').val('1');
            $('#add_payment_form').submit();
        });

        $(document).on('click', '#add_payment_button', function() {
            if (paymentSubmitting) {
                return;
            }
            paymentSubmitting = true;
            $(this).addClass('disabled').html('<span class="glyphicon glyphicon-refresh">&nbsp;</span>Processing...');
            $('#cash_complete_button').addClass('disabled');
        });

        // Shared Bluetooth HID + Camera barcode scanning pipeline
        const scanQueueKey = 'ospos_pos_scan_queue';
        let scanSubmitting = false;

        const playTone = function(freq, duration) {
            try {
                const AudioCtx = window.AudioContext || window.webkitAudioContext;
                if (!AudioCtx) {
                    return;
                }
                const ctx = new AudioCtx();
                const osc = ctx.createOscillator();
                osc.type = 'sine';
                osc.frequency.setValueAtTime(freq, ctx.currentTime);
                osc.connect(ctx.destination);
                osc.start();
                osc.stop(ctx.currentTime + duration);
            } catch (err) {}
        };

        const readScanQueue = function() {
            try {
                const raw = sessionStorage.getItem(scanQueueKey);
                return raw ? JSON.parse(raw) : [];
            } catch (err) {
                return [];
            }
        };

        const writeScanQueue = function(queue) {
            try {
                if (queue.length === 0) {
                    sessionStorage.removeItem(scanQueueKey);
                } else {
                    sessionStorage.setItem(scanQueueKey, JSON.stringify(queue));
                }
            } catch (err) {}
        };

        const submitScanCode = function(rawCode) {
            const code = String(rawCode || '').trim();
            if (code === '') {
                return;
            }
            if (scanSubmitting) {
                const q = readScanQueue();
                q.push(code);
                writeScanQueue(q);
                $('#scan_pending_badge').text('Queued (' + q.length + ')...').show();
                return;
            }
            scanSubmitting = true;
            playTone(880, 0.05);
            $('#scan_pending_badge').text('Adding...').show();
            $('#item').val(code);

            const formEl = document.getElementById('add_item_form');
            const formData = new FormData(formEl);
            formData.set('item', code);

            fetch(formEl.action, {
                method: 'POST',
                body: formData,
                credentials: 'same-origin',
                headers: { 'X-Requested-With': 'XMLHttpRequest' },
            }).then(function(resp) {
                return resp.text();
            }).then(function(html) {
                const doc = new DOMParser().parseFromString(html, 'text/html');
                const newRegister = doc.getElementById('register');
                const newOverall = doc.getElementById('overall_sale');
                const curRegister = document.getElementById('register');
                const curOverall = document.getElementById('overall_sale');

                if (newRegister && curRegister && newOverall && curOverall) {
                    curRegister.innerHTML = newRegister.innerHTML;
                    curOverall.innerHTML = newOverall.innerHTML;

                    // Refresh CSRF token if rotated
                    const newCsrf = doc.querySelector('#add_item_form input[name="<?= csrf_token() ?>"]');
                    const curCsrf = document.querySelector('#add_item_form input[name="<?= csrf_token() ?>"]');
                    if (newCsrf && curCsrf) {
                        curCsrf.value = newCsrf.value;
                    }

                    // Show any error/warning alert from server
                    $('#register_wrapper > .alert').remove();
                    const newAlert = doc.querySelector('.alert-danger, .alert-warning');
                    if (newAlert) {
                        $('#register_wrapper').prepend(newAlert.outerHTML);
                        playTone(320, 0.14);
                    }

                    // Re-init Bootstrap selectpicker on refreshed payment dropdown
                    if ($.fn.selectpicker) {
                        $('#overall_sale .selectpicker').selectpicker('refresh');
                    }

                    $('#item').val('').focus();
                    $('#scan_pending_badge').hide();
                    scanSubmitting = false;

                    // Drain next queued scan immediately
                    const nextQ = readScanQueue();
                    if (nextQ.length > 0) {
                        const nextItem = nextQ.shift();
                        writeScanQueue(nextQ);
                        submitScanCode(nextItem);
                    }
                } else {
                    window.location.reload();
                }
            }).catch(function() {
                scanSubmitting = false;
                $('#scan_pending_badge').hide();
                formEl.submit();
            });
        };

        // Drain any rapid consecutive scans queued during POST reload
        const pendingQueue = readScanQueue();
        if (pendingQueue.length > 0) {
            const nextCode = pendingQueue.shift();
            writeScanQueue(pendingQueue);
            submitScanCode(nextCode);
        }

        $('#focus_scan_button').on('click', function() {
            $('#item').focus().select();
        });

        $('#add_item_form').on('submit', function(e) {
            const val = String($('#item').val() || '').trim();
            if (val === '') {
                e.preventDefault();
                return;
            }
            e.preventDefault();
            submitScanCode(val);
        });

        // Global Bluetooth HID capture when focus is outside editable inputs
        let hidBuffer = '';
        let hidLastTime = 0;
        document.addEventListener('keydown', function(e) {
            const tag = (e.target && e.target.tagName) ? e.target.tagName.toUpperCase() : '';
            const isEditable = tag === 'INPUT' || tag === 'TEXTAREA' || tag === 'SELECT' || (e.target && e.target.isContentEditable);
            if (isEditable || e.ctrlKey || e.altKey || e.metaKey) {
                return;
            }
            const now = Date.now();
            if (now - hidLastTime > 120) {
                hidBuffer = '';
            }
            hidLastTime = now;
            if (e.key === 'Enter' && hidBuffer.length >= 3) {
                e.preventDefault();
                const scanned = hidBuffer;
                hidBuffer = '';
                submitScanCode(scanned);
            } else if (e.key.length === 1) {
                hidBuffer += e.key;
            }
        });

        // Camera Barcode & QR Scanner (lazy-loaded Html5Qrcode, 640x480 @ 4fps to keep UI smooth)
        let modalScanner = null;
        let lockedBarcode = null;
        let lastModalDecodeAt = 0;
        const statusEl = document.getElementById('camera_scanner_status');
        const scanAgainBtn = document.getElementById('camera_scan_again_button');

        const ensureSalesScannerLib = function(cb, errCb) {
            if (typeof window.Html5Qrcode !== 'undefined') {
                cb();
                return;
            }
            const existing = document.getElementById('ospos_html5_qrcode_script');
            if (existing) {
                existing.addEventListener('load', cb, { once: true });
                return;
            }
            const s = document.createElement('script');
            s.id = 'ospos_html5_qrcode_script';
            s.src = "<?= base_url('js/html5-qrcode.min.js') ?>";
            s.async = true;
            s.onload = cb;
            s.onerror = errCb || function() {};
            document.head.appendChild(s);
        };

        const lowCpuConfig = {
            fps: 8,
            qrbox: function(viewfinderWidth, viewfinderHeight) {
                return {
                    width: Math.max(200, Math.floor(viewfinderWidth * 0.85)),
                    height: Math.max(120, Math.floor(viewfinderHeight * 0.6)),
                };
            },
            disableFlip: false,
            experimentalFeatures: { useBarCodeDetectorIfSupported: true },
            videoConstraints: {
                facingMode: 'environment',
                width: { ideal: 1280 },
                height: { ideal: 720 },
            },
        };

        const getRetailFormats = function() {
            if (typeof window.Html5QrcodeSupportedFormats === 'undefined') {
                return undefined;
            }
            const F = window.Html5QrcodeSupportedFormats;
            return [F.QR_CODE, F.EAN_13, F.EAN_8, F.UPC_A, F.UPC_E, F.CODE_128, F.CODE_39];
        };

        const stopCamera = function() {
            if (modalScanner) {
                const inst = modalScanner;
                modalScanner = null;
                inst.stop().then(function() {
                    try { inst.clear(); } catch (err) {}
                }).catch(function() {
                    try { inst.clear(); } catch (err) {}
                });
            }
        };

        const startCamera = function() {
            stopCamera();
            stopInlineCamera();
            lockedBarcode = null;
            if (scanAgainBtn) {
                scanAgainBtn.style.display = 'none';
            }
            statusEl.textContent = 'Loading camera scanner...';
            ensureSalesScannerLib(function() {
                statusEl.textContent = 'Opening camera...';
                modalScanner = new window.Html5Qrcode('camera_modal_reader', {
                    formatsToSupport: getRetailFormats(),
                    verbose: false,
                });
                modalScanner.start(
                    { facingMode: 'environment' },
                    lowCpuConfig,
                    function(decodedText) {
                        const code = String(decodedText || '').trim();
                        const now = Date.now();
                        if (code === '' || (code === lockedBarcode && (now - lastModalDecodeAt) < 1500)) {
                            return;
                        }
                        lockedBarcode = code;
                        lastModalDecodeAt = now;
                        statusEl.textContent = 'Scanned: ' + code;
                        if (scanAgainBtn) {
                            scanAgainBtn.style.display = 'inline-block';
                        }
                        stopCamera();
                        $('#camera_scanner_modal').modal('hide');
                        submitScanCode(code);
                    },
                    function() {}
                ).then(function() {
                    statusEl.textContent = 'Camera ready. Hold barcode or QR code in view.';
                }).catch(function() {
                    statusEl.textContent = 'Camera permission denied or unavailable. Bluetooth scanning and manual search remain active.';
                });
            }, function() {
                statusEl.textContent = 'Camera scanner library failed to load. Bluetooth and manual search remain ready.';
            });
        };

        $('#camera_scan_button').on('click', function() {
            $('#camera_scanner_modal').modal('show');
        });
        $('#camera_scanner_modal').on('shown.bs.modal', function() {
            startCamera();
        });
        $('#camera_scanner_modal').on('hidden.bs.modal', function() {
            stopCamera();
            $('#item').focus();
        });
        $('#camera_scan_again_button').on('click', function() {
            lockedBarcode = null;
            scanAgainBtn.style.display = 'none';
            statusEl.textContent = 'Ready to scan again...';
        });

        // Always-On inline camera mode (persists across scan POST reloads)
        const alwaysOnKey = 'ospos_pos_camera_always_on';
        const lastInlineCodeKey = 'ospos_pos_last_inline_code';
        const lastInlineTimeKey = 'ospos_pos_last_inline_time';
        let inlineScanner = null;
        let inlineLockedCode = sessionStorage.getItem(lastInlineCodeKey) || null;
        let inlineLockedAt = parseInt(sessionStorage.getItem(lastInlineTimeKey) || '0', 10) || 0;
        const inlineStatusEl = document.getElementById('camera_inline_status');
        const inlineScanAgainBtn = document.getElementById('camera_inline_scan_again');

        const stopInlineCamera = function() {
            if (inlineScanner) {
                const inst = inlineScanner;
                inlineScanner = null;
                inst.stop().then(function() {
                    try { inst.clear(); } catch (err) {}
                }).catch(function() {
                    try { inst.clear(); } catch (err) {}
                });
            }
        };

        const updateAlwaysOnUi = function(enabled) {
            const $toggle = $('#camera_always_on_toggle');
            if (enabled) {
                $toggle.removeClass('btn-default').addClass('btn-success').html('<span class="glyphicon glyphicon-facetime-video">&nbsp;</span>Always-On Camera: On');
                $('#camera_inline_strip').show();
            } else {
                $toggle.removeClass('btn-success').addClass('btn-default').html('<span class="glyphicon glyphicon-facetime-video">&nbsp;</span>Always-On Camera: Off');
                $('#camera_inline_strip').hide();
            }
        };

        const startInlineCamera = function() {
            stopInlineCamera();
            stopCamera();
            inlineStatusEl.textContent = 'Loading always-on camera...';
            ensureSalesScannerLib(function() {
                inlineStatusEl.textContent = 'Starting always-on camera...';
                inlineScanner = new window.Html5Qrcode('camera_inline_reader', {
                    formatsToSupport: getRetailFormats(),
                    verbose: false,
                });
                inlineScanner.start(
                    { facingMode: 'environment' },
                    lowCpuConfig,
                    function(decodedText) {
                        const code = String(decodedText || '').trim();
                        const now = Date.now();
                        if (code === '') {
                            return;
                        }
                        if (code === inlineLockedCode && (now - inlineLockedAt) < 1200) {
                            return;
                        }
                        inlineLockedCode = code;
                        inlineLockedAt = now;
                        sessionStorage.setItem(lastInlineCodeKey, code);
                        sessionStorage.setItem(lastInlineTimeKey, String(now));
                        inlineStatusEl.textContent = 'Added: ' + code;
                        if (inlineScanAgainBtn) {
                            inlineScanAgainBtn.style.display = 'inline-block';
                        }
                        // Keep camera running live — AJAX adds item in ~150ms without restarting camera!
                        submitScanCode(code);
                    },
                    function() {}
                ).then(function() {
                    inlineStatusEl.textContent = inlineLockedCode
                        ? 'Last scanned: ' + inlineLockedCode + ' — hold next item or tap Scan Again.'
                        : 'Live — hold any QR code or barcode in front of the camera.';
                    if (inlineLockedCode && inlineScanAgainBtn) {
                        inlineScanAgainBtn.style.display = 'inline-block';
                    }
                }).catch(function() {
                    sessionStorage.removeItem(alwaysOnKey);
                    updateAlwaysOnUi(false);
                    inlineStatusEl.textContent = 'Camera permission denied or unavailable. Bluetooth scanning and manual search remain active.';
                });
            }, function() {
                inlineStatusEl.textContent = 'Camera scanner library failed to load. Bluetooth and manual search remain ready.';
            });
        };

        $('#camera_always_on_toggle').on('click', function() {
            const nextState = sessionStorage.getItem(alwaysOnKey) !== '1';
            if (nextState) {
                sessionStorage.setItem(alwaysOnKey, '1');
                updateAlwaysOnUi(true);
                startInlineCamera();
            } else {
                sessionStorage.removeItem(alwaysOnKey);
                sessionStorage.removeItem(lastInlineCodeKey);
                sessionStorage.removeItem(lastInlineTimeKey);
                stopInlineCamera();
                updateAlwaysOnUi(false);
            }
        });

        $('#camera_inline_stop').on('click', function() {
            sessionStorage.removeItem(alwaysOnKey);
            sessionStorage.removeItem(lastInlineCodeKey);
            sessionStorage.removeItem(lastInlineTimeKey);
            stopInlineCamera();
            updateAlwaysOnUi(false);
        });

        $('#camera_inline_scan_again').on('click', function() {
            inlineLockedCode = null;
            inlineLockedAt = 0;
            sessionStorage.removeItem(lastInlineCodeKey);
            sessionStorage.removeItem(lastInlineTimeKey);
            if (inlineScanAgainBtn) {
                inlineScanAgainBtn.style.display = 'none';
            }
            inlineStatusEl.textContent = 'Live — ready to scan same item again.';
        });

        if (sessionStorage.getItem(alwaysOnKey) === '1') {
            updateAlwaysOnUi(true);
            startInlineCamera();
        }

        window.addEventListener('pagehide', function() {
            stopCamera();
            stopInlineCamera();
        });

        <?php if (! empty($error)): ?>
        try {
            const AudioCtx = window.AudioContext || window.webkitAudioContext;
            if (AudioCtx) {
                const ctx = new AudioCtx();
                const osc = ctx.createOscillator();
                osc.type = 'square';
                osc.frequency.setValueAtTime(320, ctx.currentTime);
                osc.connect(ctx.destination);
                osc.start();
                osc.stop(ctx.currentTime + 0.14);
            }
        } catch (err) {}
        <?php endif; ?>

        $('#suspend_sale_button').click(function() {
            $(this).addClass('disabled').html('<span class="glyphicon glyphicon-refresh">&nbsp;</span>Suspending...');
            $('#buttons_form').attr('action', "<?= site_url("{$controller_name}/suspend") ?>");
            $('#buttons_form').submit();
        });

        $(document).on('submit', '#cart_contents form', function() {
            $(this).closest('tr').css('opacity', '0.55');
        });
        $(document).on('click', '#cart_contents a[href*="deleteItem"]', function() {
            $(this).closest('tr').css('opacity', '0.55');
        });

        $('#cancel_sale_button').click(function() {
            if (confirm("<?= lang(ucfirst($controller_name) . '.confirm_cancel_sale') ?>")) {
                $('#buttons_form').attr('action', "<?= site_url("{$controller_name}/cancel") ?>");
                $('#buttons_form').submit();
            }
        });

        $('#add_payment_button').click(function() {
            $('#add_payment_form').find('input[name="complete_after_payment"]').val('0');
            $('#add_payment_form').submit();
        });

        $('#payment_types').change(check_payment_type).ready(check_payment_type);

        $('#cart_contents input').keypress(function(event) {
            if (event.which == 13) {
                $(this).parents('tr').prevAll('form:first').submit();
            }
        });

        $('#amount_tendered').keypress(function(event) {
            if (event.which == 13) {
                $('#add_payment_form').submit();
            }
        });

        $('#finish_sale_button').keypress(function(event) {
            if (event.which == 13) {
                $('#finish_sale_form').submit();
            }
        });

        dialog_support.init('a.modal-dlg, button.modal-dlg');

        table_support.handle_submit = function(resource, response, stay_open) {
            $.notify({
                message: response.message
            }, {
                type: response.success ? 'success' : 'danger'
            })

            if (response.success) {
                if (resource.match(/customers$/)) {
                    $('#customer').val(response.id);
                    $('#select_customer_form').submit();
                } else {
                    const $stock_location = $("select[name='stock_location']").val();
                    $('#item_location').val($stock_location);
                    $('#item').val(response.id);
                    if (stay_open) {
                        $('#add_item_form').ajaxSubmit();
                    } else {
                        $('#add_item_form').submit();
                    }
                }
            }
        }

        $('[name="price"],[name="quantity"],[name="discount"],[name="tax_rate"],[name="description"],[name="serialnumber"],[name="discounted_total"]').change(function() {
            $(this).parents('tr').prevAll('form:first').submit()
        });

        $('[name="discount_toggle"]').change(function() {
            const line = $(this).attr('data-line');
            $('#' + 'cart_' + line).find('input[name="discount_type"]').val($(this).prop('checked') ? <?= FIXED ?> : <?= PERCENT ?>);
            $('#cart_' + line).submit();
        });
    });

    function check_payment_type() {
        const cash_mode = <?= json_encode($cash_mode) ?>;
        const paymentType = $("#payment_types").val();
        const isGiftCard = paymentType == "<?= lang(ucfirst($controller_name) . '.giftcard') ?>";
        const isCash = paymentType == "<?= lang(ucfirst($controller_name) . '.cash') ?>";
        const needsReferenceCode = referenceCodePaymentTypes.indexOf(paymentType) !== -1;

        if (isGiftCard) {
            $("#sale_total").html("<?= to_currency($total) ?>");
            $("#sale_amount_due").html("<?= to_currency($amount_due) ?>");
            $("#amount_tendered_label").html("<?= lang(ucfirst($controller_name) . '.giftcard_number') ?>");
            $("#amount_tendered:enabled").val('').focus();
            $(".giftcard-input").attr('disabled', false);
            $(".non-giftcard-input").attr('disabled', true);
            $(".giftcard-input:enabled").val('').focus();
            $(".reference-code-input").hide();
        } else if (isCash && cash_mode == '1') {
            $("#sale_total").html("<?= to_currency($non_cash_total) ?>");
            $("#sale_amount_due").html("<?= to_currency($cash_amount_due) ?>");
            $("#amount_tendered_label").html("<?= lang(ucfirst($controller_name) . '.amount_tendered') ?>");
            $("#amount_tendered:enabled").val("<?= to_currency_no_money($cash_amount_due) ?>");
            $(".giftcard-input").attr('disabled', true);
            $(".non-giftcard-input").attr('disabled', false);
            $(".reference-code-input").hide();
        } else {
            $("#sale_total").html("<?= to_currency($non_cash_total) ?>");
            $("#sale_amount_due").html("<?= to_currency($amount_due) ?>");
            $("#amount_tendered_label").html("<?= lang(ucfirst($controller_name) . '.amount_tendered') ?>");
            $("#amount_tendered:enabled").val("<?= to_currency_no_money($amount_due) ?>");
            $(".giftcard-input").attr('disabled', true);
            $(".non-giftcard-input").attr('disabled', false);
            if (needsReferenceCode) {
                $("#reference_code_label").html("<?= lang(ucfirst($controller_name) . '.reference_code') ?>");
                $(".reference-code-input").show();
                $(".reference-code-input input").attr('disabled', false);
            } else {
                $(".reference-code-input").hide();
                $(".reference-code-input input").attr('disabled', true);
            }
        }
    }

    // Add Keyboard Shortcuts/Hotkeys to Sale Register
    document.body.onkeyup = function(event) {
        if ($(event.target).closest('.modal').length || $('.modal.in').length) {
            return;
        }
        if (event.altKey) {
            switch (event.keyCode) {
                case shortcutCodes.items:
                    $("#item").focus();
                    $("#item").select();
                    break;
                case shortcutCodes.customers:
                    $("#customer").focus();
                    $("#customer").select();
                    break;
                case shortcutCodes.suspend:
                    $("#suspend_sale_button").click();
                    break;
                case shortcutCodes.suspended:
                    $("#show_suspended_sales_button").click();
                    break;
                case shortcutCodes.amount:
                    $("#amount_tendered").focus();
                    $("#amount_tendered").select();
                    break;
                case shortcutCodes.payment:
                    $("#add_payment_button").click();
                    break;
                case shortcutCodes.complete:
                    if (paymentsCoverTotal && $("#finish_sale_button").length) {
                        $("#finish_sale_button").click();
                    } else {
                        $("#add_payment_button").click();
                    }
                    break;
                case shortcutCodes.finish:
                    $("#finish_invoice_quote_button").click();
                    break;
                case shortcutCodes.help:
                    $("#show_keyboard_help").click();
                    break;
            }
        }

        switch (event.keyCode) {
            case shortcutCodes.cancel:
                $("#cancel_sale_button").click();
                break;
        }
    }
</script>

<?php if (count($cart) > 0): ?>
    <div class="mobile-cart-action-bar" role="region" aria-label="<?= esc(lang('Sales.payment')) ?>">
        <div class="mobile-cart-action-summary">
            <span class="mobile-cart-action-label"><?= lang('Sales.total') ?></span>
            <strong class="mobile-cart-action-total"><?= to_currency($total) ?></strong>
        </div>
        <a class="btn" href="#overall_sale"><?= lang('Sales.payment') ?></a>
    </div>
<?php endif; ?>

    </div>
</div>

<?= view('partial/footer') ?>
