<?php
/**
 * @var string                     $controller_name
 * @var string                     $mode
 * @var array<string, string>      $modes
 * @var array<int, array>          $cart
 * @var array<string, array>       $payments
 * @var array<string, string>      $payment_options
 * @var string                     $selected_payment_type
 * @var array<int, string>         $stock_locations
 * @var int|string                 $stock_location
 * @var float                      $subtotal
 * @var float                      $total
 * @var float                      $payments_total
 * @var float                      $amount_due
 * @var bool                       $payments_cover_total
 * @var array<string, float>       $taxes
 * @var string                     $comment
 * @var bool                       $print_after_sale
 * @var bool                       $email_receipt
 * @var string|null                $customer
 * @var string|null                $customer_email
 * @var float|null                 $customer_account_balance
 * @var bool                       $changePrice
 * @var string|null                $error
 * @var string|null                $warning
 * @var array<string, mixed>       $config
 */

use App\Libraries\AzaIcons;

$cartCount     = count($cart);
$paymentCount  = count($payments);
$returnStage   = $cartCount === 0 ? 'draft' : ($payments_cover_total ? 'ready' : 'items');
$returnStages  = [
    'draft' => 'Draft Return',
    'items' => 'Items Added',
    'ready' => 'Ready to Refund',
];
$stageLabel    = $returnStages[$returnStage];
$hasCustomer   = ! empty($customer);
$totalRefund   = (float) $total;
$amountDueVal  = (float) $amount_due;
$defaultTender = number_format($amountDueVal, totals_decimals(), '.', '');
?>

<?= view('partial/header') ?>

<div class="aza-sales-shell aza-fullbleed" id="aza-return-shell">
    <!-- Form Control Panel (Odoo-style top bar) -->
    <div class="aza-sales-cp print_hide">
        <div class="aza-sales-cp-left">
            <a href="<?= site_url('sales/order/new') ?>" class="btn btn-sm aza-sales-btn-outline-primary">New Quotation</a>
            <div class="aza-sales-breadcrumb aza-sales-d-only">
                <a href="<?= site_url('sales/orders') ?>" class="aza-sales-breadcrumb-parent">Orders</a>
                <span class="aza-sales-breadcrumb-curr">Sales Return</span>
            </div>
        </div>

        <div class="aza-smart-strip">
            <a href="#tab-return-lines" data-toggle="tab" class="aza-smart-btn">
                <?= AzaIcons::ui('list', 17) ?>
                <div><strong><?= $cartCount ?></strong><span>Return Lines</span></div>
            </a>
            <a href="#tab-return-payments" data-toggle="tab" class="aza-smart-btn">
                <?= AzaIcons::ui('credit-card', 17) ?>
                <div><strong><?= $paymentCount ?></strong><span>Refunds</span></div>
            </a>
            <a href="<?= site_url('sales/orders') ?>" class="aza-smart-btn">
                <?= AzaIcons::ui('file-text', 17) ?>
                <div><strong>Orders</strong><span>Sales List</span></div>
            </a>
        </div>

        <div class="aza-sales-cp-right">
            <a href="<?= site_url('sales_terminal') ?>" class="btn btn-default btn-sm aza-sales-d-only">
                <?= AzaIcons::ui('store', 14) ?> Sales Terminal
            </a>
            <a href="<?= site_url('sales/orders') ?>" class="btn btn-default btn-sm aza-sales-d-only">Back to List</a>
        </div>
    </div>

    <?php if (! empty($error)): ?>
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

    <!-- Main Paper Sheet Canvas -->
    <div class="aza-doc-canvas">
        <div class="aza-doc-container">
            <!-- Status Bar (Workflow Actions | Stage Pipeline) -->
            <div class="aza-doc-statusbar print_hide">
                <div class="aza-doc-actions">
                    <?php if ($cartCount > 0): ?>
                        <?php if ($payments_cover_total): ?>
                            <button type="button" class="btn btn-primary btn-sm" id="return_complete_btn">
                                <?= AzaIcons::ui('check', 14) ?> Complete Return
                            </button>
                        <?php else: ?>
                            <button type="button" class="btn btn-primary btn-sm" id="return_refund_complete_btn">
                                <?= AzaIcons::ui('check', 14) ?> Refund &amp; Complete
                            </button>
                        <?php endif; ?>
                        <button type="button" class="btn btn-default btn-sm" id="return_suspend_btn">
                            <?= AzaIcons::ui('list', 14) ?> Suspend
                        </button>
                        <button type="button" class="btn btn-default btn-sm text-danger" id="return_cancel_btn">
                            <?= AzaIcons::ui('x', 14) ?> Cancel Return
                        </button>
                    <?php else: ?>
                        <span class="text-muted" style="font-size:12px;">Add an item below to start a customer return.</span>
                    <?php endif; ?>
                </div>

                <div class="aza-stage-pipeline" aria-label="Return stage">
                    <?php foreach ($returnStages as $sKey => $sLabel): ?>
                        <span class="aza-stage-step<?= $returnStage === $sKey ? ' is-active' : '' ?>"><?= esc($sLabel) ?></span>
                    <?php endforeach; ?>
                </div>

                <div class="aza-stage-mobile-chip">
                    <?= AzaIcons::ui('chevron-right', 14) ?>
                    <span><?= esc($stageLabel) ?></span>
                </div>
            </div>

            <!-- Pure White Paper Sheet -->
            <div class="aza-doc-sheet">
                <div class="aza-doc-overline">Sales Return / Credit Note</div>
                <h1 class="aza-doc-h1">
                    <?= $cartCount > 0 ? 'Customer Return (' . $cartCount . ' ' . ($cartCount === 1 ? 'line' : 'lines') . ')' : 'New Customer Return' ?>
                </h1>

                <!-- Two-column Odoo Header Fields -->
                <div class="aza-doc-fields">
                    <!-- Customer Field -->
                    <div class="aza-doc-field">
                        <label for="customer">Customer</label>
                        <?php if ($hasCustomer): ?>
                            <div style="display:flex; align-items:center; justify-content:space-between; gap:8px; padding:6px 10px; border:1px solid #d1d5db; border-radius:4px; background:#f9fafb;">
                                <div>
                                    <strong><?= esc($customer) ?></strong>
                                    <?php if (! empty($customer_email)): ?>
                                        <div class="text-muted" style="font-size:11px;"><?= esc($customer_email) ?></div>
                                    <?php endif; ?>
                                </div>
                                <button type="button" class="btn btn-xs btn-default text-danger" id="remove_customer_btn" title="Remove Customer">
                                    <?= AzaIcons::ui('x', 12) ?> Remove
                                </button>
                            </div>
                        <?php else: ?>
                            <?= form_open("{$controller_name}/selectCustomer", ['id' => 'select_customer_form']) ?>
                                <input type="text" name="customer" id="customer" class="form-control input-sm" placeholder="Search customer name, phone, or email (optional)...">
                            <?= form_close() ?>
                        <?php endif; ?>
                    </div>

                    <!-- Stock Location Field -->
                    <div class="aza-doc-field">
                        <label for="stock_location">Return to Location</label>
                        <?php if (count($stock_locations) > 1): ?>
                            <?= form_open("{$controller_name}/changeMode", ['id' => 'location_mode_form']) ?>
                                <input type="hidden" name="mode" value="return">
                                <?= form_dropdown('stock_location', $stock_locations, $stock_location, ['id' => 'stock_location', 'class' => 'form-control input-sm', 'onchange' => 'this.form.submit()']) ?>
                            <?= form_close() ?>
                        <?php else: ?>
                            <input type="text" class="form-control input-sm" value="<?= esc((string) reset($stock_locations)) ?>" readonly>
                        <?php endif; ?>
                    </div>

                    <!-- Scan / Search Item Field -->
                    <div class="aza-doc-field">
                        <label for="item">Add Returned Product (Name / Barcode / SKU)</label>
                        <?= form_open("{$controller_name}/add", ['id' => 'add_item_form']) ?>
                            <div class="input-group input-group-sm">
                                <input type="text" name="item" id="item" class="form-control input-sm" placeholder="Type product name or scan barcode..." autofocus>
                                <span class="input-group-btn">
                                    <button type="submit" class="btn btn-primary btn-sm">Add</button>
                                </span>
                            </div>
                        <?= form_close() ?>
                    </div>

                    <!-- Return Date -->
                    <div class="aza-doc-field">
                        <label for="return_date_display">Return Date</label>
                        <input type="text" id="return_date_display" class="form-control input-sm" value="<?= esc(date('Y-m-d')) ?>" readonly>
                    </div>
                </div>

                <!-- Folder-Style Top-Accented Notebook Tabs -->
                <ul class="nav nav-tabs" role="tablist">
                    <li role="presentation" class="active">
                        <a href="#tab-return-lines" aria-controls="tab-return-lines" role="tab" data-toggle="tab">
                            Return Lines (<?= $cartCount ?>)
                        </a>
                    </li>
                    <li role="presentation">
                        <a href="#tab-return-payments" aria-controls="tab-return-payments" role="tab" data-toggle="tab">
                            Refund Payments (<?= $paymentCount ?>)
                        </a>
                    </li>
                    <li role="presentation">
                        <a href="#tab-return-other" aria-controls="tab-return-other" role="tab" data-toggle="tab">
                            Other Info
                        </a>
                    </li>
                </ul>

                <div class="tab-content">
                    <!-- Tab 1: Return Lines -->
                    <div role="tabpanel" class="tab-pane active" id="tab-return-lines">
                        <div class="aza-lines-desktop-wrap">
                            <table class="aza-lines-table" id="return_lines_table">
                                <thead>
                                    <tr>
                                        <th style="width:36%;">Product</th>
                                        <th style="width:12%;" class="text-right">Quantity</th>
                                        <th style="width:18%;" class="text-right">Unit Price</th>
                                        <th style="width:12%;" class="text-right">Disc %</th>
                                        <th style="width:18%;" class="text-right">Subtotal</th>
                                        <th style="width:4%;"></th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if ($cartCount === 0): ?>
                                        <tr>
                                            <td colspan="6" class="text-center text-muted" style="padding:28px 12px;">
                                                No items added to this return yet. Search or scan a product above to begin.
                                            </td>
                                        </tr>
                                    <?php else: ?>
                                        <?php foreach (array_reverse($cart, true) as $line => $item): ?>
                                            <tr>
                                                <td>
                                                    <?= form_open("{$controller_name}/editItem/{$line}", ['id' => "cart_{$line}", 'class' => 'return-line-form']) ?>
                                                        <input type="hidden" name="location" value="<?= esc((string) ($item['item_location'] ?? $stock_location)) ?>">
                                                        <input type="hidden" name="description" value="<?= esc((string) ($item['description'] ?? '')) ?>">
                                                        <input type="hidden" name="serialnumber" value="<?= esc((string) ($item['serialnumber'] ?? '')) ?>">
                                                        <div style="font-weight:600; color:#111827;"><?= esc((string) ($item['name'] ?? '')) ?></div>
                                                        <?php if (! empty($item['item_number'])): ?>
                                                            <div class="text-muted" style="font-size:11px;">SKU: <?= esc((string) $item['item_number']) ?></div>
                                                        <?php endif; ?>
                                                    <?= form_close() ?>
                                                </td>
                                                <td>
                                                    <input type="text" form="cart_<?= esc((string) $line) ?>" name="quantity" class="form-control input-sm text-right return-line-input" value="<?= esc(to_quantity_decimals($item['quantity'])) ?>">
                                                </td>
                                                <td>
                                                    <?php if ($changePrice): ?>
                                                        <input type="text" form="cart_<?= esc((string) $line) ?>" name="price" class="form-control input-sm text-right return-line-input" value="<?= esc(to_currency_no_money($item['price'])) ?>">
                                                    <?php else: ?>
                                                        <input type="hidden" form="cart_<?= esc((string) $line) ?>" name="price" value="<?= esc(to_currency_no_money($item['price'])) ?>">
                                                        <div class="text-right"><?= esc(to_currency($item['price'])) ?></div>
                                                    <?php endif; ?>
                                                </td>
                                                <td>
                                                    <input type="text" form="cart_<?= esc((string) $line) ?>" name="discount" class="form-control input-sm text-right return-line-input" value="<?= esc((string) ($item['discount'] ?? 0)) ?>">
                                                    <input type="hidden" form="cart_<?= esc((string) $line) ?>" name="discount_type" value="<?= esc((string) ($item['discount_type'] ?? 0)) ?>">
                                                </td>
                                                <td class="text-right">
                                                    <strong><?= esc(to_currency($item['discounted_total'])) ?></strong>
                                                </td>
                                                <td class="text-right">
                                                    <button type="button" class="aza-bi-filter-chevron return-delete-item" data-line="<?= esc((string) $line) ?>" aria-label="Remove line">
                                                        <?= AzaIcons::ui('x', 15) ?>
                                                    </button>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>

                        <!-- Totals & Notes Footer (matching order_form.php) -->
                        <div class="aza-doc-footer-grid">
                            <div class="aza-doc-notes">
                                <?php if ($cartCount > 0 && ! $payments_cover_total): ?>
                                    <div style="background:#f9fafb; border:1px solid #e5e7eb; border-radius:6px; padding:12px; margin-bottom:12px;">
                                        <div style="font-size:11px; font-weight:700; text-transform:uppercase; letter-spacing:0.04em; color:#6b7280; margin-bottom:8px;">
                                            Quick Refund Payment
                                        </div>
                                        <?= form_open("{$controller_name}/addPayment", ['id' => 'add_payment_form']) ?>
                                            <div class="row">
                                                <div class="col-xs-6">
                                                    <label for="payment_types" style="font-size:11px; color:#6b7280;">Method</label>
                                                    <?= form_dropdown('payment_type', $payment_options, $selected_payment_type, ['id' => 'payment_types', 'class' => 'form-control input-sm']) ?>
                                                </div>
                                                <div class="col-xs-6">
                                                    <label for="amount_tendered" style="font-size:11px; color:#6b7280;">Refund Amount</label>
                                                    <input type="text" name="amount_tendered" id="amount_tendered" class="form-control input-sm text-right" value="<?= esc($defaultTender) ?>">
                                                </div>
                                            </div>
                                            <div style="margin-top:10px; display:flex; gap:8px;">
                                                <button type="submit" class="btn btn-default btn-sm" id="add_payment_btn">
                                                    <?= AzaIcons::ui('credit-card', 13) ?> Add Refund Payment
                                                </button>
                                            </div>
                                        <?= form_close() ?>
                                    </div>
                                <?php endif; ?>

                                <label for="comment" class="small text-muted" style="font-weight:600;">Return Reason / Notes</label>
                                <textarea name="comment" id="comment" rows="3" class="form-control" placeholder="Damaged item, wrong size, customer request..."><?= esc($comment) ?></textarea>
                            </div>

                            <div class="aza-doc-totals">
                                <div class="aza-doc-total-row">
                                    <span>Untaxed Amount</span>
                                    <span><?= esc(to_currency($subtotal)) ?></span>
                                </div>
                                <?php foreach ($taxes as $taxName => $taxValue): ?>
                                    <div class="aza-doc-total-row">
                                        <span><?= esc($taxName) ?></span>
                                        <span><?= esc(to_currency($taxValue)) ?></span>
                                    </div>
                                <?php endforeach; ?>
                                <div class="aza-doc-total-row is-grand">
                                    <span>Total Refund</span>
                                    <span><?= esc(to_currency($totalRefund)) ?></span>
                                </div>
                                <?php if ($paymentCount > 0): ?>
                                    <div class="aza-doc-total-row">
                                        <span>Refunded</span>
                                        <span><?= esc(to_currency($payments_total)) ?></span>
                                    </div>
                                    <div class="aza-doc-total-row is-due">
                                        <span>Remaining</span>
                                        <span><?= esc(to_currency($amountDueVal)) ?></span>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>

                    <!-- Tab 2: Refund Payments -->
                    <div role="tabpanel" class="tab-pane" id="tab-return-payments">
                        <?php if ($paymentCount === 0): ?>
                            <p class="text-muted" style="padding:16px 0;">No refund payments recorded yet. Use Quick Refund Payment or click <strong>Refund &amp; Complete</strong>.</p>
                        <?php else: ?>
                            <table class="table">
                                <thead>
                                    <tr>
                                        <th>Payment Method</th>
                                        <th class="text-right">Amount</th>
                                        <th class="text-center" style="width:10%;">Remove</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($payments as $paymentId => $payment): ?>
                                        <tr>
                                            <td><?= esc((string) $payment['payment_type']) ?></td>
                                            <td class="text-right"><strong><?= esc(to_currency($payment['payment_amount'])) ?></strong></td>
                                            <td class="text-center">
                                                <button type="button" class="btn btn-xs btn-default text-danger return-delete-payment" data-payment="<?= esc(base64url_encode((string) $paymentId)) ?>">
                                                    <?= AzaIcons::ui('x', 12) ?>
                                                </button>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        <?php endif; ?>
                    </div>

                    <!-- Tab 3: Other Info -->
                    <div role="tabpanel" class="tab-pane" id="tab-return-other">
                        <div class="row" style="padding:10px 0;">
                            <div class="col-sm-6">
                                <div class="checkbox">
                                    <label>
                                        <input type="checkbox" id="print_after_sale" <?= ! empty($print_after_sale) ? 'checked' : '' ?>>
                                        Print receipt automatically after completing return
                                    </label>
                                </div>
                                <div class="checkbox">
                                    <label>
                                        <input type="checkbox" id="email_receipt" <?= ! empty($email_receipt) ? 'checked' : '' ?>>
                                        Email receipt to customer
                                    </label>
                                </div>
                            </div>
                            <div class="col-sm-6">
                                <label for="switch_mode_select" style="font-size:12px; color:#6b7280;">Switch Register Mode</label>
                                <?= form_open("{$controller_name}/changeMode", ['id' => 'switch_mode_form']) ?>
                                    <?= form_dropdown('mode', $modes, $mode, ['id' => 'switch_mode_select', 'class' => 'form-control input-sm', 'onchange' => 'this.form.submit()']) ?>
                                <?= form_close() ?>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <?= form_open("{$controller_name}/cancel", ['id' => 'return_action_form']) ?>
            <?= form_close() ?>
        </div>
    </div>
</div>

<script type="text/javascript">
    $(document).ready(() => {
        const reloadReturn = () => {
            window.location.href = <?= json_encode(site_url('sales/mode/return')) ?>;
        };

        $('#item').autocomplete({
            source: <?= json_encode(site_url("{$controller_name}/itemSearch")) ?>,
            minChars: 0,
            autoFocus: false,
            delay: 300,
            select: (event, ui) => {
                $('#item').val(ui.item.value);
                $('#add_item_form').submit();
                return false;
            }
        });

        $('#customer').autocomplete({
            source: <?= json_encode(site_url('customers/suggest')) ?>,
            minChars: 0,
            delay: 200,
            select: (event, ui) => {
                $('#customer').val(ui.item.value);
                $('#select_customer_form').submit();
                return false;
            }
        });

        $('#remove_customer_btn').on('click', () => {
            $.post(<?= json_encode(site_url("{$controller_name}/removeCustomer")) ?>, reloadReturn);
        });

        $('.return-line-input').on('change', function () {
            const formId = $(this).attr('form');
            if (formId) {
                $('#' + formId).submit();
            }
        });

        $('.return-delete-item').on('click', function () {
            const line = $(this).data('line');
            $.post(<?= json_encode(site_url("{$controller_name}/deleteItem/")) ?> + line, reloadReturn);
        });

        $('.return-delete-payment').on('click', function () {
            const paymentId = $(this).data('payment');
            $.post(<?= json_encode(site_url("{$controller_name}/deletePayment/")) ?> + paymentId, reloadReturn);
        });

        $('#comment').on('change', function () {
            $.post(<?= json_encode(site_url("{$controller_name}/setComment")) ?>, {
                comment: $(this).val()
            });
        });

        $('#print_after_sale').on('change', function () {
            $.post(<?= json_encode(site_url("{$controller_name}/setPrintAfterSale")) ?>, {
                sales_print_after_sale: $(this).is(':checked') ? 'true' : 'false'
            });
        });

        $('#email_receipt').on('change', function () {
            $.post(<?= json_encode(site_url("{$controller_name}/setEmailReceipt")) ?>, {
                email_receipt: $(this).is(':checked') ? 'true' : 'false'
            });
        });

        $('#return_complete_btn').on('click', () => {
            $('#return_action_form').attr('action', <?= json_encode(site_url("{$controller_name}/complete")) ?>).submit();
        });

        $('#return_refund_complete_btn').on('click', () => {
            const paymentForm = $('#add_payment_form');
            if (!paymentForm.length) {
                $('#return_action_form').attr('action', <?= json_encode(site_url("{$controller_name}/complete")) ?>).submit();
                return;
            }
            $.post(paymentForm.attr('action'), paymentForm.serialize(), () => {
                $('#return_action_form').attr('action', <?= json_encode(site_url("{$controller_name}/complete")) ?>).submit();
            });
        });

        $('#return_suspend_btn').on('click', () => {
            $('#return_action_form').attr('action', <?= json_encode(site_url("{$controller_name}/suspend")) ?>).submit();
        });

        $('#return_cancel_btn').on('click', () => {
            if (confirm('Cancel this return and clear all items?')) {
                $('#return_action_form').attr('action', <?= json_encode(site_url("{$controller_name}/cancel")) ?>).submit();
            }
        });
    });
</script>

<?= view('partial/footer') ?>
