<?php
/**
 * @var string      $controller_name
 * @var array       $modes
 * @var string      $mode
 * @var bool        $show_stock_locations
 * @var array       $stock_locations
 * @var int         $stock_source
 * @var string      $stock_destination
 * @var array       $cart
 * @var bool        $items_module_allowed
 * @var float       $total
 * @var string      $comment
 * @var bool        $print_after_sale
 * @var string      $reference
 * @var int|null    $purchase_order_id
 * @var int         $supplier_id
 * @var string|null $supplier
 * @var string|null $supplier_email
 * @var array       $payment_options
 * @var array       $config
 */

use App\Libraries\AzaIcons;

$cartCount    = count($cart);
$isRequisition = $mode === 'requisition';
$isReturn      = $mode === 'return';
$modeTitle     = $isRequisition ? 'Stock Requisition' : ($isReturn ? 'Supplier Return' : 'Purchase Receiving');
$stageKey      = $cartCount === 0 ? 'draft' : ($supplier_id > 0 || $isRequisition ? 'ready' : 'items');
$stages        = [
    'draft' => 'Draft',
    'items' => 'Items Added',
    'ready' => 'Ready to Validate',
];
$stageLabel = $stages[$stageKey];
?>

<?= view('partial/header') ?>

<div class="aza-sales-shell aza-fullbleed" id="aza-receiving-shell">
    <!-- Odoo-Style Control Panel -->
    <div class="aza-sales-cp print_hide">
        <div class="aza-sales-cp-left">
            <button type="button" id="new_item_button" class="btn btn-sm aza-sales-btn-outline-primary modal-dlg" data-btn-submit="<?= esc(lang('Common.submit'), 'attr') ?>" data-btn-new="<?= esc(lang('Common.new'), 'attr') ?>" data-href="<?= site_url('items/view') ?>" title="<?= esc(lang('Sales.new_item'), 'attr') ?>">
                <?= AzaIcons::ui('plus', 14) ?> New Item
            </button>
            <div class="aza-sales-breadcrumb aza-sales-d-only">
                <a href="<?= site_url('purchase_orders') ?>" class="aza-sales-breadcrumb-parent">Purchases</a>
                <span class="aza-sales-breadcrumb-curr"><?= esc($modeTitle) ?></span>
            </div>
        </div>

        <div class="aza-smart-strip">
            <a href="#tab-recv-lines" data-toggle="tab" class="aza-smart-btn">
                <?= AzaIcons::ui('list', 17) ?>
                <div><strong><?= $cartCount ?></strong><span>Lines</span></div>
            </a>
            <a href="<?= site_url('purchase_orders') ?>" class="aza-smart-btn">
                <?= AzaIcons::ui('file-text', 17) ?>
                <div><strong>POs</strong><span>Purchase Orders</span></div>
            </a>
            <a href="<?= site_url('stock_transfers') ?>" class="aza-smart-btn">
                <?= AzaIcons::ui('truck', 17) ?>
                <div><strong>Transfers</strong><span>Stock Moves</span></div>
            </a>
        </div>

        <div class="aza-sales-cp-right">
            <a href="<?= site_url('suppliers') ?>" class="btn btn-default btn-sm aza-sales-d-only">Suppliers</a>
        </div>
    </div>

    <?php if (isset($error)): ?>
        <div class="alert alert-danger alert-dismissible print_hide" style="margin:10px 16px 0;">
            <button type="button" class="close" data-dismiss="alert">&times;</button>
            <?= esc($error) ?>
        </div>
    <?php endif; ?>

    <?php if (! empty($warning)): ?>
        <div class="alert alert-warning alert-dismissible print_hide" style="margin:10px 16px 0;">
            <button type="button" class="close" data-dismiss="alert">&times;</button>
            <?= esc($warning) ?>
        </div>
    <?php endif; ?>

    <?php if (isset($success)): ?>
        <div class="alert alert-success alert-dismissible print_hide" style="margin:10px 16px 0;">
            <button type="button" class="close" data-dismiss="alert">&times;</button>
            <?= esc($success) ?>
        </div>
    <?php endif; ?>

    <!-- Main Paper Sheet Canvas -->
    <div class="aza-doc-canvas">
        <div class="aza-doc-container">
            <!-- Status Bar (Workflow Actions | Stage Pipeline) -->
            <div class="aza-doc-statusbar print_hide">
                <div class="aza-doc-actions">
                    <?php if ($cartCount > 0): ?>
                        <button type="button" class="btn btn-primary btn-sm" id="finish_receiving_button">
                            <?= AzaIcons::ui('check', 14) ?> <?= $isRequisition ? 'Complete Transfer' : ($isReturn ? 'Complete Return' : 'Validate Receiving') ?>
                        </button>
                        <button type="button" class="btn btn-default btn-sm text-danger" id="cancel_receiving_button">
                            <?= AzaIcons::ui('x', 14) ?> <?= esc(lang('Receivings.cancel_receiving')) ?>
                        </button>
                    <?php else: ?>
                        <span class="text-muted" style="font-size:12px;">Search or scan a product below to start receiving stock.</span>
                    <?php endif; ?>
                </div>

                <div class="aza-stage-pipeline" aria-label="Receiving stage">
                    <?php foreach ($stages as $sKey => $sLabel): ?>
                        <span class="aza-stage-step<?= $stageKey === $sKey ? ' is-active' : '' ?>"><?= esc($sLabel) ?></span>
                    <?php endforeach; ?>
                </div>

                <div class="aza-stage-mobile-chip">
                    <?= AzaIcons::ui('chevron-right', 14) ?>
                    <span><?= esc($stageLabel) ?></span>
                </div>
            </div>

            <!-- Pure White Paper Sheet -->
            <div class="aza-doc-sheet">
                <div class="aza-doc-overline"><?= esc($modeTitle) ?></div>
                <h1 class="aza-doc-h1">
                    <?= $reference !== '' ? esc($reference) : ($cartCount > 0 ? $modeTitle . ' (' . $cartCount . ' ' . ($cartCount === 1 ? 'line' : 'lines') . ')' : 'New ' . $modeTitle) ?>
                </h1>

                <!-- Two-Column Odoo Header Fields -->
                <div class="aza-doc-fields">
                    <!-- Mode & Stock Locations -->
                    <div class="aza-doc-field">
                        <label for="recv_mode_select">Operation Mode</label>
                        <?= form_open("{$controller_name}/changeMode", ['id' => 'mode_form']) ?>
                            <div style="display:flex;gap:6px;flex-wrap:wrap;">
                                <?= form_dropdown('mode', $modes, $mode, ['id' => 'recv_mode_select', 'class' => 'form-control input-sm', 'style' => 'flex:1;min-width:140px;', 'onchange' => "$('#mode_form').submit();"]) ?>
                                <?php if ($show_stock_locations): ?>
                                    <?= form_dropdown('stock_source', $stock_locations, $stock_source, ['class' => 'form-control input-sm', 'style' => 'flex:1;min-width:130px;', 'title' => lang('Receivings.stock_source'), 'onchange' => "$('#mode_form').submit();"]) ?>
                                    <?php if ($isRequisition): ?>
                                        <?= form_dropdown('stock_destination', $stock_locations, $stock_destination, ['class' => 'form-control input-sm', 'style' => 'flex:1;min-width:130px;', 'title' => lang('Receivings.stock_destination'), 'onchange' => "$('#mode_form').submit();"]) ?>
                                    <?php endif; ?>
                                <?php endif; ?>
                            </div>
                        <?= form_close() ?>
                    </div>

                    <!-- Supplier Field -->
                    <div class="aza-doc-field">
                        <label for="supplier">Supplier</label>
                        <?php if (! empty($supplier)): ?>
                            <div style="display:flex;align-items:center;justify-content:space-between;gap:8px;padding:6px 10px;border:1px solid #d1d5db;border-radius:4px;background:#f9fafb;">
                                <div>
                                    <strong><?= esc($supplier) ?></strong>
                                    <?php if (! empty($supplier_email)): ?>
                                        <div class="text-muted" style="font-size:11px;"><?= esc($supplier_email) ?></div>
                                    <?php endif; ?>
                                </div>
                                <a href="<?= site_url("{$controller_name}/removeSupplier") ?>" class="btn btn-xs btn-default text-danger">
                                    <?= AzaIcons::ui('x', 12) ?> Remove
                                </a>
                            </div>
                        <?php else: ?>
                            <?= form_open("{$controller_name}/selectSupplier", ['id' => 'select_supplier_form']) ?>
                                <div class="input-group input-group-sm">
                                    <input type="text" name="supplier" id="supplier" class="form-control input-sm" placeholder="Search supplier name...">
                                    <span class="input-group-btn">
                                        <button type="button" class="btn btn-default btn-sm modal-dlg" data-btn-submit="<?= esc(lang('Common.submit'), 'attr') ?>" data-href="<?= site_url('suppliers/view') ?>" title="<?= esc(lang('Receivings.new_supplier'), 'attr') ?>">
                                            <?= AzaIcons::ui('plus', 13) ?>
                                        </button>
                                    </span>
                                </div>
                            <?= form_close() ?>
                        <?php endif; ?>
                    </div>

                    <!-- Scan / Add Product -->
                    <div class="aza-doc-field">
                        <label for="item">Add Product (Name / Barcode / SKU)</label>
                        <?= form_open("{$controller_name}/add", ['id' => 'add_item_form']) ?>
                            <div class="input-group input-group-sm">
                                <input type="text" name="item" id="item" class="form-control input-sm" placeholder="Type product name or scan barcode..." autofocus>
                                <span class="input-group-btn">
                                    <button type="submit" class="btn btn-primary btn-sm">Add</button>
                                </span>
                            </div>
                        <?= form_close() ?>
                    </div>

                    <!-- Reference Field -->
                    <div class="aza-doc-field">
                        <label for="recv_reference"><?= esc(lang('Receivings.reference')) ?></label>
                        <input type="text" name="recv_reference" id="recv_reference" class="form-control input-sm" value="<?= esc($reference) ?>" placeholder="Supplier bill / delivery ref...">
                    </div>
                </div>

                <!-- Folder-Style Notebook Tabs -->
                <ul class="nav nav-tabs" role="tablist">
                    <li role="presentation" class="active">
                        <a href="#tab-recv-lines" aria-controls="tab-recv-lines" role="tab" data-toggle="tab">
                            Receiving Lines (<?= $cartCount ?>)
                        </a>
                    </li>
                    <?php if ($mode === 'receive' && $supplier_id > 0 && $purchase_order_id === null && $cartCount > 0): ?>
                        <li role="presentation">
                            <a href="#tab-recv-po" aria-controls="tab-recv-po" role="tab" data-toggle="tab">
                                Save as Purchase Order
                            </a>
                        </li>
                    <?php endif; ?>
                    <li role="presentation">
                        <a href="#tab-recv-other" aria-controls="tab-recv-other" role="tab" data-toggle="tab">
                            Other Info
                        </a>
                    </li>
                </ul>

                <div class="tab-content">
                    <!-- Tab 1: Receiving Lines -->
                    <div role="tabpanel" class="tab-pane active" id="tab-recv-lines">
                        <div class="aza-lines-desktop-wrap">
                            <table class="aza-lines-table" id="register">
                                <thead>
                                    <tr>
                                        <th style="width:34%;">Product</th>
                                        <th style="width:12%;" class="text-right">Quantity</th>
                                        <th style="width:12%;" class="text-right">Pack</th>
                                        <th style="width:16%;" class="text-right">Unit Cost</th>
                                        <th style="width:10%;" class="text-right">Disc</th>
                                        <th style="width:12%;" class="text-right">Subtotal</th>
                                        <th style="width:4%;"></th>
                                    </tr>
                                </thead>
                                <tbody id="cart_contents">
                                    <?php if ($cartCount === 0): ?>
                                        <tr>
                                            <td colspan="7" class="text-center text-muted" style="padding:28px 12px;">
                                                No items added yet. Search or scan a product above to begin.
                                            </td>
                                        </tr>
                                    <?php else: ?>
                                        <?php foreach (array_reverse($cart, true) as $line => $item): ?>
                                            <tr>
                                                <td>
                                                    <?= form_open("{$controller_name}/editItem/{$line}", ['id' => "cart_{$line}", 'class' => 'recv-line-form']) ?>
                                                        <input type="hidden" name="description" value="<?= esc((string) ($item['description'] ?? '')) ?>">
                                                        <input type="hidden" name="serialnumber" value="<?= esc((string) ($item['serialnumber'] ?? '')) ?>">
                                                        <input type="hidden" name="discount_type" value="<?= esc((string) ($item['discount_type'] ?? 0)) ?>">
                                                        <div style="font-weight:600;color:#111827;"><?= esc((string) ($item['name'] ?? '')) ?></div>
                                                        <?php if (! empty($item['item_number'])): ?>
                                                            <div class="text-muted" style="font-size:11px;">SKU: <?= esc((string) $item['item_number']) ?></div>
                                                        <?php endif; ?>
                                                    <?= form_close() ?>
                                                </td>
                                                <td>
                                                    <input type="text" form="cart_<?= esc((string) $line) ?>" name="quantity" class="form-control input-sm text-right recv-line-input" value="<?= esc(to_quantity_decimals($item['quantity'])) ?>">
                                                </td>
                                                <td>
                                                    <input type="text" form="cart_<?= esc((string) $line) ?>" name="receiving_quantity" class="form-control input-sm text-right recv-line-input" value="<?= esc(to_quantity_decimals($item['receiving_quantity'] ?? 1)) ?>">
                                                </td>
                                                <td>
                                                    <?php if ($items_module_allowed && ! $isRequisition): ?>
                                                        <input type="text" form="cart_<?= esc((string) $line) ?>" name="price" class="form-control input-sm text-right recv-line-input" value="<?= esc(to_currency_no_money($item['price'])) ?>">
                                                    <?php else: ?>
                                                        <input type="hidden" form="cart_<?= esc((string) $line) ?>" name="price" value="<?= esc(to_currency_no_money($item['price'])) ?>">
                                                        <div class="text-right"><?= esc(to_currency($item['price'])) ?></div>
                                                    <?php endif; ?>
                                                </td>
                                                <td>
                                                    <input type="text" form="cart_<?= esc((string) $line) ?>" name="discount" class="form-control input-sm text-right recv-line-input" value="<?= esc((string) ($item['discount'] ?? 0)) ?>">
                                                </td>
                                                <td class="text-right">
                                                    <strong><?= esc(to_currency($item['price'] * $item['quantity'] * ($item['receiving_quantity'] ?? 1))) ?></strong>
                                                </td>
                                                <td class="text-right">
                                                    <a href="<?= site_url("{$controller_name}/deleteItem/{$line}") ?>" class="aza-bi-filter-chevron" aria-label="Remove line">
                                                        <?= AzaIcons::ui('x', 15) ?>
                                                    </a>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>

                        <!-- Totals & Payment Footer Grid (matching order_form.php) -->
                        <div class="aza-doc-footer-grid">
                            <div class="aza-doc-notes">
                                <?php if ($cartCount > 0): ?>
                                    <?php $completeAction = $isRequisition ? "{$controller_name}/requisitionComplete" : "{$controller_name}/complete"; ?>
                                    <?= form_open($completeAction, ['id' => 'finish_receiving_form']) ?>
                                        <input type="hidden" name="recv_reference" id="recv_reference_hidden" value="<?= esc($reference) ?>">
                                        <input type="hidden" name="comment" id="comment_hidden" value="<?= esc($comment) ?>">
                                        <?php if (! $isRequisition): ?>
                                            <div style="background:#f9fafb;border:1px solid #e5e7eb;border-radius:6px;padding:12px;margin-bottom:12px;">
                                                <div style="font-size:11px;font-weight:700;text-transform:uppercase;letter-spacing:0.04em;color:#6b7280;margin-bottom:8px;">
                                                    Payment Details
                                                </div>
                                                <div class="row">
                                                    <div class="col-xs-6">
                                                        <label for="payment_types" style="font-size:11px;color:#6b7280;">Payment Method</label>
                                                        <?= form_dropdown('payment_type', $payment_options, '', ['id' => 'payment_types', 'class' => 'form-control input-sm']) ?>
                                                    </div>
                                                    <div class="col-xs-6">
                                                        <label for="amount_tendered" style="font-size:11px;color:#6b7280;">Amount Paid</label>
                                                        <input type="text" name="amount_tendered" id="amount_tendered" class="form-control input-sm text-right" value="<?= esc(to_currency_no_money($total)) ?>">
                                                    </div>
                                                </div>
                                            </div>
                                        <?php endif; ?>
                                    <?= form_close() ?>
                                <?php endif; ?>

                                <label for="comment" class="small text-muted" style="font-weight:600;">Receiving Notes</label>
                                <textarea name="comment" id="comment" rows="3" class="form-control" placeholder="Add delivery notes, batch info, or supplier remarks..."><?= esc($comment) ?></textarea>
                            </div>

                            <div class="aza-doc-totals">
                                <div class="aza-doc-total-row is-grand">
                                    <span>Total</span>
                                    <span><?= esc(to_currency($total)) ?></span>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Tab 2: Save as Purchase Order -->
                    <?php if ($mode === 'receive' && $supplier_id > 0 && $purchase_order_id === null && $cartCount > 0): ?>
                        <div role="tabpanel" class="tab-pane" id="tab-recv-po">
                            <?= form_open('receivings/savePurchaseOrder', ['style' => 'padding:12px 0;']) ?>
                                <div class="aza-doc-fields">
                                    <div class="aza-doc-field">
                                        <label for="purchase_order_expected_date"><?= esc(lang('Receivings.expected_date')) ?></label>
                                        <input type="date" id="purchase_order_expected_date" name="expected_date" class="form-control input-sm">
                                    </div>
                                    <div class="aza-doc-field">
                                        <label for="po_supplier_ref"><?= esc(lang('Receivings.purchase_order_supplier_reference')) ?></label>
                                        <input type="text" id="po_supplier_ref" name="supplier_reference" class="form-control input-sm" maxlength="64">
                                    </div>
                                    <div class="aza-doc-field">
                                        <label for="po_payment_terms"><?= esc(lang('Receivings.purchase_order_payment_terms')) ?></label>
                                        <input type="text" id="po_payment_terms" name="payment_terms" class="form-control input-sm" maxlength="64">
                                    </div>
                                    <div class="aza-doc-field">
                                        <label for="po_shipping_cost"><?= esc(lang('Receivings.purchase_order_shipping_cost')) ?></label>
                                        <input type="number" step="0.0001" min="0" id="po_shipping_cost" name="shipping_cost" class="form-control input-sm">
                                    </div>
                                    <div class="aza-doc-field">
                                        <label for="po_tax"><?= esc(lang('Receivings.tax')) ?></label>
                                        <input type="number" step="0.0001" min="0" id="po_tax" name="tax" class="form-control input-sm">
                                    </div>
                                    <div class="aza-doc-field">
                                        <label for="po_discount"><?= esc(lang('Receivings.discount')) ?></label>
                                        <div style="display:flex;gap:6px;">
                                            <input type="number" step="0.0001" min="0" id="po_discount" name="discount" class="form-control input-sm">
                                            <select name="discount_type" class="form-control input-sm" style="width:130px;">
                                                <option value="0"><?= esc(lang('Sales.fixed_discount')) ?></option>
                                                <option value="<?= PERCENT ?>"><?= esc(lang('Sales.discount_included')) ?></option>
                                            </select>
                                        </div>
                                    </div>
                                </div>
                                <div style="margin-top:14px;">
                                    <button type="submit" class="btn btn-primary btn-sm">
                                        <?= AzaIcons::ui('file-text', 14) ?> <?= esc(lang('Receivings.save_purchase_order')) ?>
                                    </button>
                                </div>
                            <?= form_close() ?>
                        </div>
                    <?php endif; ?>

                    <!-- Tab 3: Other Info -->
                    <div role="tabpanel" class="tab-pane" id="tab-recv-other">
                        <div style="padding:12px 0;">
                            <div class="checkbox">
                                <label>
                                    <input type="checkbox" id="recv_print_after_sale" <?= ! empty($print_after_sale) ? 'checked' : '' ?>>
                                    <?= esc(lang('Receivings.print_after_sale')) ?>
                                </label>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script type="text/javascript">
    $(document).ready(() => {
        $('#item').autocomplete({
            source: <?= json_encode(site_url("{$controller_name}/stockItemSearch")) ?>,
            minChars: 0,
            delay: 150,
            autoFocus: false,
            select: (event, ui) => {
                $('#item').val(ui.item.value);
                $('#add_item_form').submit();
                return false;
            }
        });

        $('#supplier').autocomplete({
            source: <?= json_encode(site_url('suppliers/suggest')) ?>,
            minChars: 0,
            delay: 150,
            select: (event, ui) => {
                $('#supplier').val(ui.item.value);
                $('#select_supplier_form').submit();
                return false;
            }
        });

        if (typeof dialog_support !== 'undefined') {
            dialog_support.init('a.modal-dlg, button.modal-dlg');
        }

        $('.recv-line-input').on('change', function () {
            const formId = $(this).attr('form');
            if (formId) {
                $('#' + formId).submit();
            }
        });

        $('#comment').on('change', function () {
            const val = $(this).val();
            $('#comment_hidden').val(val);
            $.post(<?= json_encode(site_url("{$controller_name}/setComment")) ?>, { comment: val });
        });

        $('#recv_reference').on('change', function () {
            const val = $(this).val();
            $('#recv_reference_hidden').val(val);
            $.post(<?= json_encode(site_url("{$controller_name}/setReference")) ?>, { recv_reference: val });
        });

        $('#recv_print_after_sale').on('change', function () {
            $.post(<?= json_encode(site_url("{$controller_name}/setPrintAfterSale")) ?>, {
                recv_print_after_sale: $(this).is(':checked')
            });
        });

        $('#finish_receiving_button').on('click', () => {
            $('#comment_hidden').val($('#comment').val());
            $('#recv_reference_hidden').val($('#recv_reference').val());
            $('#finish_receiving_form').submit();
        });

        $('#cancel_receiving_button').on('click', () => {
            if (confirm(<?= json_encode(lang('Receivings.confirm_cancel_receiving')) ?>)) {
                $('#finish_receiving_form').attr('action', <?= json_encode(site_url("{$controller_name}/cancelReceiving")) ?>).submit();
            }
        });

        if (typeof table_support !== 'undefined') {
            table_support.handle_submit = (resource, response, stayOpen) => {
                if (response.success) {
                    if (resource.match(/suppliers$/)) {
                        $('#supplier').val(response.id);
                        $('#select_supplier_form').submit();
                    } else {
                        $('#item').val(response.id);
                        if (stayOpen) {
                            $('#add_item_form').ajaxSubmit();
                        } else {
                            $('#add_item_form').submit();
                        }
                    }
                }
            };
        }
    });
</script>

<?= view('partial/footer') ?>
