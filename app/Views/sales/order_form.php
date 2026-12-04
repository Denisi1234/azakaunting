<?php
/**
 * @var bool                       $isNew
 * @var string                     $defaultMode
 * @var array<string, mixed>|null  $detail
 * @var list<array<string, mixed>> $customers
 * @var list<array<string, mixed>> $catalogItems
 * @var string                     $currencySymbol
 * @var string|null                $success
 * @var string|null                $error
 */

use App\Libraries\AzaIcons;

$order      = $detail['order'] ?? null;
$stage      = (string) ($detail['stage'] ?? 'quotation');
$lines      = $detail['lines'] ?? [];
$payments   = $detail['payments'] ?? [];
$totals     = $detail['totals'] ?? ['untaxed' => 0.0, 'tax' => 0.0, 'total' => 0.0, 'paid' => 0.0, 'amount_due' => 0.0];
$smartStats = $detail['smart_stats'] ?? ['lines' => 0, 'payments' => 0, 'deliveries' => 0];

$saleId       = (int) ($order['sale_id'] ?? 0);
$docTitle     = $isNew ? 'New' : (string) ($order['reference'] ?? ('S' . $saleId));
$docOverline  = $stage === 'quotation' ? 'Quotation' : ($stage === 'invoiced' || $stage === 'paid' ? 'Sales Invoice' : 'Sales Order');
$selectedCust = (int) ($order['customer_id'] ?? 0);
$orderDate    = ! empty($order['sale_time']) ? substr((string) $order['sale_time'], 0, 10) : date('Y-m-d');
$invoiceNo    = (string) ($order['invoice_number'] ?? '');
$comment      = (string) ($order['comment'] ?? '');

$stages = [
    'quotation' => 'Quotation',
    'order'     => 'Sales Order',
    'invoiced'  => 'Invoiced',
    'paid'      => 'Paid',
];
$stageLabel  = $stages[$stage] ?? ucfirst($stage);
$isQuotation = $stage === 'quotation';
$fmtMoney    = static fn (float $v): string => ($currencySymbol !== '' ? $currencySymbol . ' ' : '') . number_format($v, 2);
?>

<?= view('partial/header') ?>

<div
    class="aza-sales-shell aza-fullbleed"
    id="aza-sales-form-shell"
    data-currency-symbol="<?= esc($currencySymbol, 'attr') ?>"
    data-paid="<?= esc((string) ((float) $totals['paid']), 'attr') ?>"
    data-tax-rate="<?= esc((string) ($totals['untaxed'] > 0 ? round(((float) $totals['tax'] / (float) $totals['untaxed']) * 100, 4) : 0), 'attr') ?>"
    data-catalog="<?= esc(json_encode($catalogItems, JSON_UNESCAPED_SLASHES), 'attr') ?>"
>
    <!-- Form Control Panel (Outlined New + Breadcrumb | Smart Buttons | Mobile Sheet Triggers) -->
    <div class="aza-sales-cp print_hide">
        <div class="aza-sales-cp-left">
            <a href="<?= site_url('sales/order/new') ?>" class="btn btn-sm aza-sales-btn-outline-primary">New</a>
            <div class="aza-sales-breadcrumb aza-sales-d-only">
                <a href="<?= site_url('sales/orders') ?>" class="aza-sales-breadcrumb-parent">Quotations</a>
                <span class="aza-sales-breadcrumb-curr"><?= esc($docTitle) ?></span>
            </div>
        </div>

        <?php if (! $isNew): ?>
            <div class="aza-smart-strip">
                <a href="#tab-lines" data-toggle="tab" class="aza-smart-btn">
                    <?= AzaIcons::ui('list', 17) ?>
                    <div><strong><?= (int) $smartStats['lines'] ?></strong><span>Order Lines</span></div>
                </a>
                <a href="#tab-payments" data-toggle="tab" class="aza-smart-btn">
                    <?= AzaIcons::ui('file-text', 17) ?>
                    <div><strong><?= (int) $smartStats['payments'] ?></strong><span>Payments</span></div>
                </a>
                <?php if ($isQuotation): ?>
                    <a href="<?= site_url('sales/quote/' . $saleId) ?>" target="_blank" class="aza-smart-btn">
                        <?= AzaIcons::ui('printer', 17) ?>
                        <div><strong>PDF</strong><span>Quotation</span></div>
                    </a>
                <?php else: ?>
                    <a href="<?= site_url('sales/invoice/' . $saleId) ?>" target="_blank" class="aza-smart-btn">
                        <?= AzaIcons::ui('printer', 17) ?>
                        <div><strong>PDF</strong><span>Invoice</span></div>
                    </a>
                <?php endif; ?>
                <a href="<?= site_url('sales/delivery_note/' . $saleId) ?>" target="_blank" class="aza-smart-btn">
                    <?= AzaIcons::ui('store', 17) ?>
                    <div><strong><?= (int) $smartStats['deliveries'] ?></strong><span>Delivery</span></div>
                </a>
            </div>
        <?php endif; ?>

        <div class="aza-sales-cp-right">
            <?php if (! $isNew): ?>
                <button type="button" class="aza-cp-icon-btn aza-sales-m-only" id="aza-sales-m-smart-btn" aria-label="Document links">
                    <?= AzaIcons::ui('layout-grid', 17) ?>
                </button>
            <?php endif; ?>
            <a href="<?= site_url('sales/orders') ?>" class="btn btn-default btn-sm aza-sales-d-only">Back to List</a>
        </div>
    </div>

    <?php if (! empty($success)): ?>
        <div class="alert alert-success alert-dismissible print_hide" style="margin:10px 16px 0;">
            <button type="button" class="close" data-dismiss="alert">&times;</button>
            <?= esc($success) ?>
        </div>
    <?php endif; ?>
    <?php if (! empty($error)): ?>
        <div class="alert alert-danger alert-dismissible print_hide" style="margin:10px 16px 0;">
            <button type="button" class="close" data-dismiss="alert">&times;</button>
            <?= esc($error) ?>
        </div>
    <?php endif; ?>

    <!-- Main Form + Paper Sheet -->
    <div class="aza-doc-canvas">
        <div class="aza-doc-container">
            <?= form_open('sales/order/save', ['id' => 'aza-order-form']) ?>
                <?= csrf_field() ?>
                <input type="hidden" name="sale_id" value="<?= $saleId ?>">
                <input type="hidden" name="intent" id="aza-order-intent" value="<?= $isNew ? 'draft' : 'update' ?>">

                <!-- Status Bar (Workflow CTA + Split Actions | Stage Pipeline) -->
                <div class="aza-doc-statusbar print_hide">
                    <div class="aza-doc-actions">
                        <?php if ($isNew): ?>
                            <button type="submit" class="btn btn-primary btn-sm" onclick="document.getElementById('aza-order-intent').value='confirm';">Confirm</button>
                            <button type="submit" class="btn btn-default btn-sm" onclick="document.getElementById('aza-order-intent').value='draft';">Save Quotation</button>
                        <?php else: ?>
                            <?php if ($stage === 'quotation'): ?>
                                <button type="submit" formaction="<?= site_url('sales/order/confirm/' . $saleId) ?>" class="btn btn-primary btn-sm">Confirm</button>
                            <?php endif; ?>
                            <button type="submit" class="btn <?= $stage === 'quotation' ? 'btn-default' : 'btn-primary' ?> btn-sm">Save</button>
                            <?php if ($isQuotation): ?>
                                <a href="<?= site_url('sales/quote/' . $saleId) ?>" target="_blank" class="btn btn-default btn-sm aza-sales-d-only">Print Quotation</a>
                                <a href="<?= site_url('sales/pdf/' . $saleId . '/quote') ?>" target="_blank" class="btn btn-default btn-sm aza-sales-d-only">Download Quotation PDF</a>
                            <?php else: ?>
                                <a href="<?= site_url('sales/invoice/' . $saleId) ?>" target="_blank" class="btn btn-default btn-sm aza-sales-d-only">Print Invoice</a>
                                <a href="<?= site_url('sales/pdf/' . $saleId . '/invoice') ?>" target="_blank" class="btn btn-default btn-sm aza-sales-d-only">Download Invoice PDF</a>
                            <?php endif; ?>
                            <?php if ($stage !== 'canceled'): ?>
                                <button type="submit" formaction="<?= site_url('sales/order/cancel/' . $saleId) ?>" class="btn btn-default btn-sm aza-sales-d-only" onclick="return confirm('Cancel this order?');">Cancel</button>
                            <?php endif; ?>
                            <button type="button" class="aza-cp-icon-btn aza-sales-m-only" id="aza-sales-m-actions-btn" aria-label="More order actions">
                                <?= AzaIcons::ui('chevron-down', 17) ?>
                            </button>
                        <?php endif; ?>
                    </div>

                    <div class="aza-stage-pipeline" aria-label="Document stage">
                        <?php foreach ($stages as $sKey => $sLabel): ?>
                            <span class="aza-stage-step<?= $stage === $sKey ? ' is-active' : '' ?>"><?= esc($sLabel) ?></span>
                        <?php endforeach; ?>
                    </div>

                    <div class="aza-stage-mobile-chip">
                        <?= AzaIcons::ui('chevron-right', 14) ?>
                        <span><?= esc($stageLabel) ?></span>
                    </div>
                </div>

                <!-- Pure White Paper Sheet -->
                <div class="aza-doc-sheet">
                    <div class="aza-doc-overline"><?= esc($docOverline) ?></div>
                    <h1 class="aza-doc-h1"><?= esc($docTitle) ?></h1>

                    <div class="aza-doc-fields">
                        <div class="aza-doc-field">
                            <label for="aza-order-customer">Customer</label>
                            <select name="customer_id" id="aza-order-customer" class="form-control input-sm">
                                <option value="0">Walk-in Customer</option>
                                <?php foreach ($customers as $cust): ?>
                                    <option value="<?= (int) $cust['id'] ?>" <?= $selectedCust === (int) $cust['id'] ? 'selected' : '' ?>>
                                        <?= esc($cust['name']) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="aza-doc-field">
                            <label for="aza-order-date">Order Date</label>
                            <input type="date" name="order_date" id="aza-order-date" class="form-control input-sm" value="<?= esc($orderDate, 'attr') ?>">
                        </div>

                        <div class="aza-doc-field">
                            <label for="aza-order-invoice-no">Invoice Ref</label>
                            <input type="text" name="invoice_number" id="aza-order-invoice-no" class="form-control input-sm" value="<?= esc($invoiceNo, 'attr') ?>" placeholder="Auto or custom reference...">
                        </div>

                        <div class="aza-doc-field">
                            <label for="aza-order-salesperson">Salesperson</label>
                            <input type="text" id="aza-order-salesperson" class="form-control input-sm" value="<?= esc((string) ($order['salesperson_name'] ?? 'Current User'), 'attr') ?>" readonly>
                        </div>
                    </div>

                    <!-- Folder-Style Top-Accented Notebook Tabs -->
                    <ul class="nav nav-tabs" role="tablist">
                        <li role="presentation" class="active"><a href="#tab-lines" role="tab" data-toggle="tab">Order Lines</a></li>
                        <li role="presentation"><a href="#tab-payments" role="tab" data-toggle="tab">Payments (<?= count($payments) ?>)</a></li>
                        <li role="presentation"><a href="#tab-other" role="tab" data-toggle="tab">Other Info</a></li>
                    </ul>

                    <div class="tab-content">
                        <div role="tabpanel" class="tab-pane active" id="tab-lines">
                            <!-- Desktop Inline Lines Table -->
                            <div class="aza-lines-desktop-wrap">
                                <table class="aza-lines-table" id="aza-order-lines-table">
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
                                    <tbody id="aza-order-lines-tbody">
                                        <?php foreach ($lines as $line): ?>
                                            <tr class="js-order-line-row">
                                                <td>
                                                    <select name="line_item_id[]" class="form-control input-sm js-line-item">
                                                        <option value="<?= (int) $line['item_id'] ?>" selected><?= esc($line['item_name']) ?></option>
                                                        <?php foreach ($catalogItems as $ci): ?>
                                                            <?php if ((int) $ci['id'] !== (int) $line['item_id']): ?>
                                                                <option value="<?= (int) $ci['id'] ?>" data-price="<?= esc((string) $ci['price'], 'attr') ?>"><?= esc($ci['name']) ?></option>
                                                            <?php endif; ?>
                                                        <?php endforeach; ?>
                                                    </select>
                                                    <input type="hidden" name="line_description[]" value="<?= esc($line['description'], 'attr') ?>">
                                                </td>
                                                <td><input type="number" step="0.01" min="0.01" name="line_qty[]" class="form-control input-sm text-right js-line-qty" value="<?= esc((string) $line['quantity'], 'attr') ?>"></td>
                                                <td><input type="number" step="0.01" min="0" name="line_price[]" class="form-control input-sm text-right js-line-price" value="<?= esc((string) $line['unit_price'], 'attr') ?>"></td>
                                                <td><input type="number" step="0.1" min="0" max="100" name="line_discount[]" class="form-control input-sm text-right js-line-disc" value="<?= esc((string) $line['discount'], 'attr') ?>"></td>
                                                <td class="text-right"><strong class="js-line-sub"><?= esc($fmtMoney((float) $line['subtotal'])) ?></strong></td>
                                                <td class="text-right"><button type="button" class="aza-bi-filter-chevron js-line-remove" aria-label="Remove line"><?= AzaIcons::ui('x', 15) ?></button></td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                                <button type="button" class="aza-add-line-link" id="aza-add-line-desktop">
                                    <?= AzaIcons::ui('plus', 15) ?>
                                    <span>Add a product</span>
                                </button>
                            </div>

                            <!-- Mobile Stacked Line Cards + Full-Width + Add CTA -->
                            <div class="aza-mobile-lines-list" id="aza-mobile-lines-list"></div>
                            <button type="button" class="aza-mobile-add-line-cta" id="aza-add-line-mobile">
                                <?= AzaIcons::ui('plus', 18) ?>
                                <span>Add a product</span>
                            </button>

                            <!-- Totals & Terms Footer -->
                            <div class="aza-doc-footer-grid">
                                <div class="aza-doc-notes">
                                    <label for="aza-order-comment" class="small text-muted" style="font-weight:600;">Terms and Conditions / Notes</label>
                                    <textarea name="comment" id="aza-order-comment" rows="3" class="form-control" placeholder="Add payment terms, delivery instructions, or internal notes..."><?= esc($comment) ?></textarea>
                                </div>

                                <div class="aza-doc-totals">
                                    <div class="aza-doc-total-row">
                                        <span>Untaxed Amount</span>
                                        <strong id="aza-tot-untaxed"><?= esc($fmtMoney((float) $totals['untaxed'])) ?></strong>
                                    </div>
                                    <div class="aza-doc-total-row">
                                        <span>Taxes</span>
                                        <strong id="aza-tot-tax"><?= esc($fmtMoney((float) $totals['tax'])) ?></strong>
                                    </div>
                                    <div class="aza-doc-total-row is-grand">
                                        <span>Total</span>
                                        <span id="aza-tot-grand"><?= esc($fmtMoney((float) $totals['total'])) ?></span>
                                    </div>
                                    <?php if (! $isNew): ?>
                                        <div class="aza-doc-total-row">
                                            <span>Paid</span>
                                            <span><?= esc($fmtMoney((float) $totals['paid'])) ?></span>
                                        </div>
                                        <div class="aza-doc-total-row is-due">
                                            <span>Amount Due</span>
                                            <span id="aza-tot-due"><?= esc($fmtMoney((float) $totals['amount_due'])) ?></span>
                                        </div>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>

                        <div role="tabpanel" class="tab-pane" id="tab-payments">
                            <?php if ($payments === []): ?>
                                <p class="text-muted" style="padding:16px 0;">No payments recorded for this order yet.</p>
                            <?php else: ?>
                                <table class="table">
                                    <thead>
                                        <tr>
                                            <th>Date</th>
                                            <th>Method</th>
                                            <th>Reference</th>
                                            <th class="text-right">Amount</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($payments as $pay): ?>
                                            <tr>
                                                <td><?= esc(substr((string) ($pay['payment_time'] ?? ''), 0, 16)) ?></td>
                                                <td><?= esc((string) ($pay['payment_type'] ?? '')) ?></td>
                                                <td class="text-muted"><?= esc((string) ($pay['reference_code'] ?? '—')) ?></td>
                                                <td class="text-right"><strong><?= esc($fmtMoney((float) ($pay['payment_amount'] ?? 0) - (float) ($pay['cash_refund'] ?? 0))) ?></strong></td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            <?php endif; ?>
                        </div>

                        <div role="tabpanel" class="tab-pane" id="tab-other">
                            <p class="text-muted" style="padding:12px 0;">
                                Order ID: <strong>#<?= $saleId ?></strong> &middot;
                                Stage: <strong><?= esc($stageLabel) ?></strong>
                                <?php if (! $isNew): ?>
                                    &middot; <a href="<?= site_url('sales/receipt/' . $saleId) ?>" target="_blank">Open POS Receipt</a>
                                <?php endif; ?>
                            </p>
                        </div>
                    </div>
                </div>
            <?= form_close() ?>
        </div>
    </div>

    <?php if (! $isNew): ?>
        <template id="aza-sales-smart-tpl">
            <div class="aza-sheet-action-list">
                <?php if ($isQuotation): ?>
                    <a href="<?= site_url('sales/quote/' . $saleId) ?>" target="_blank" class="aza-sheet-action-item">Preview / Print Quotation</a>
                    <a href="<?= site_url('sales/pdf/' . $saleId . '/quote') ?>" target="_blank" class="aza-sheet-action-item">Download Quotation PDF</a>
                <?php else: ?>
                    <a href="<?= site_url('sales/invoice/' . $saleId) ?>" target="_blank" class="aza-sheet-action-item">Preview / Print Invoice</a>
                    <a href="<?= site_url('sales/pdf/' . $saleId . '/invoice') ?>" target="_blank" class="aza-sheet-action-item">Download Invoice PDF</a>
                    <a href="<?= site_url('sales/quote/' . $saleId) ?>" target="_blank" class="aza-sheet-action-item">Preview / Print Quotation</a>
                <?php endif; ?>
                <a href="<?= site_url('sales/delivery_note/' . $saleId) ?>" target="_blank" class="aza-sheet-action-item">Delivery Note (<?= (int) $smartStats['deliveries'] ?>)</a>
                <a href="<?= site_url('sales/receipt/' . $saleId) ?>" target="_blank" class="aza-sheet-action-item">POS Receipt</a>
            </div>
        </template>
    <?php endif; ?>
</div>

<?= view('partial/footer') ?>
