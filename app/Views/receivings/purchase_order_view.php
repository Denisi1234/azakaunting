<?php
/** @var object $order */
/** @var array $items */
/** @var array $revisions */
/** @var array $quotations */
/** @var array $invoices */
/** @var array $receivings */
/** @var array $events */
/** @var array $suppliers */
/** @var array $projects */
/** @var array $budget */
/** @var bool $canManage */
/** @var bool $canApprove */
/** @var bool $canEdit */
/** @var bool $canReceive */
/** @var string|null $success */
/** @var string|null $error */
?>

<?= view('partial/header') ?>

<style>
    .ospos-doc-panel { border: 1px solid #d1d5db; background: #fff; }
    .ospos-doc-panel > .panel-heading { background: #3b4f81 !important; color: #ffffff !important; border-color: #3b4f81 !important; }
    .ospos-doc-panel > .panel-heading code { background: rgba(255,255,255,0.18); color: #ffffff; }
    .ospos-doc-panel .table > thead > tr > th { background: #3b4f81 !important; color: #ffffff !important; text-transform: uppercase; font-size: 12px; }
    .ospos-doc-panel .table-striped > tbody > tr:nth-of-type(even) { background-color: #f2f2f2; }
    @media print {
        * { -webkit-print-color-adjust: exact !important; print-color-adjust: exact !important; }
        body { background: #fff !important; }
        .topbar, .ospos-sidebar, .ospos-drawer-backdrop, .print_hide, #debug-icon, #toolbarContainer,
        .fixed-table-toolbar, .fixed-table-pagination, .fixed-table-loading { display: none !important; }
        .ospos-layout { display: block !important; }
        .ospos-main, .ospos-main .container { width: 100% !important; max-width: 100% !important; margin: 0 !important; padding: 0 !important; }
        .ospos-doc-panel { border: none !important; box-shadow: none !important; }
        .ospos-doc-panel > .panel-heading, .ospos-doc-panel .table > thead > tr > th { background: #3b4f81 !important; color: #ffffff !important; }
        .ospos-doc-panel .table-striped > tbody > tr:nth-of-type(even) td { background: #f2f2f2 !important; }
        .fixed-table-container { border: none !important; }
    }
</style>

<div id="title_bar" class="btn-toolbar print_hide" style="margin-bottom: 15px;">
    <div class="pull-right">
        <?= anchor('purchase_orders/pdf/' . $order->purchase_order_id, '<span class="glyphicon glyphicon-download-alt"></span> ' . lang('Receivings.purchase_order_pdf'), ['class' => 'btn btn-default btn-sm', 'target' => '_blank']) ?>
        <?= anchor('purchase_orders', '<span class="glyphicon glyphicon-arrow-left"></span> ' . lang('Common.back'), ['class' => 'btn btn-default btn-sm']) ?>
        <button type="button" class="btn btn-info btn-sm" onclick="window.print();">
            <span class="glyphicon glyphicon-print"></span> <?= lang('Common.print') ?>
        </button>
    </div>
</div>

<?php if ($success !== null): ?>
    <div class="alert alert-success print_hide"><?= esc($success) ?></div>
<?php endif; ?>
<?php if ($error !== null): ?>
    <div class="alert alert-danger print_hide"><?= esc($error) ?></div>
<?php endif; ?>

<div class="panel panel-default ospos-doc-panel">
    <div class="panel-heading">
        <strong><?= esc($order->order_number) ?></strong>
        <span class="label label-info pull-right"><?= esc(lang('Receivings.purchase_order_status_' . $order->status)) ?></span>
    </div>
    <div class="panel-body">
        <div class="row">
            <div class="col-sm-6">
                <p><strong><?= lang('Receivings.supplier') ?>:</strong> <?= esc(trim(($order->company_name ?: $order->first_name) . ' ' . $order->last_name)) ?></p>
                <p><strong><?= lang('Receivings.order_date') ?>:</strong> <?= esc($order->order_date) ?></p>
                <p><strong><?= lang('Receivings.expected_date') ?>:</strong> <?= esc($order->expected_date ?? '') ?></p>
                <p><strong><?= lang('Receivings.stock_location') ?>:</strong> <?= esc($order->location_name) ?></p>
                <p><strong><?= lang('Receivings.purchase_order_delivery_location') ?>:</strong> <?= esc($order->delivery_location_name ?? $order->location_name) ?></p>
                <p><strong><?= lang('Receivings.purchase_order_supplier_reference') ?>:</strong> <?= esc($order->supplier_reference ?? '') ?></p>
                <p><strong><?= lang('Receivings.purchase_order_payment_terms') ?>:</strong> <?= esc($order->payment_terms ?? '') ?></p>
            </div>
            <div class="col-sm-6">
                <p><strong><?= lang('Receivings.purchase_order_project') ?>:</strong> <?= esc($order->project_name ?? lang('Receivings.purchase_order_no_project')) ?></p>
                <?php if ((int) $order->project_id > 0): ?>
                    <p><strong><?= lang('Receivings.purchase_order_budget') ?>:</strong> <?= esc(to_currency($budget['budget'])) ?></p>
                    <p><strong><?= lang('Receivings.purchase_order_budget_available') ?>:</strong> <?= esc(to_currency($budget['available'])) ?></p>
                <?php endif; ?>
                <p><strong><?= lang('Receivings.purchase_order_revision') ?>:</strong> <?= esc($order->revision) ?></p>
                <p><strong><?= lang('Receivings.total') ?>:</strong> <?= esc(to_currency($order->total)) ?></p>
                <p><strong><?= lang('Receivings.purchase_order_created_by') ?>:</strong> <?= esc(trim($order->creator_first_name . ' ' . $order->creator_last_name)) ?></p>
                <?php if (! empty($order->approved_by)): ?>
                    <p><strong><?= lang('Receivings.approve') ?>:</strong> <?= esc(trim($order->approver_first_name . ' ' . $order->approver_last_name) . ' — ' . $order->approval_reason) ?></p>
                <?php endif; ?>
                <?php if (! empty($order->rejected_by)): ?>
                    <p><strong><?= lang('Receivings.purchase_order_reject') ?>:</strong> <?= esc(trim($order->rejecter_first_name . ' ' . $order->rejecter_last_name) . ' — ' . $order->rejection_reason) ?></p>
                <?php endif; ?>
                <?php if (! empty($order->sent_by)): ?>
                    <p><strong><?= lang('Receivings.purchase_order_send') ?>:</strong> <?= esc(trim($order->sender_first_name . ' ' . $order->sender_last_name) . ' · ' . $order->sent_at) ?></p>
                <?php endif; ?>
                <?php if (! empty($order->closed_by)): ?>
                    <p><strong><?= lang('Receivings.purchase_order_close') ?>:</strong> <?= esc(trim($order->closer_first_name . ' ' . $order->closer_last_name) . ' · ' . $order->closed_at) ?></p>
                <?php endif; ?>
                <?php if (! empty($order->cancelled_by)): ?>
                    <p><strong><?= lang('Receivings.purchase_order_status_cancelled') ?>:</strong> <?= esc($order->cancellation_reason) ?></p>
                <?php endif; ?>
                <?php if (! empty($order->comment)): ?>
                    <p><strong><?= lang('Common.comments') ?>:</strong> <?= nl2br(esc($order->comment)) ?></p>
                <?php endif; ?>
                <?php if (! empty($order->attachment)): ?>
                    <p class="print_hide"><?= anchor('purchase_orders/attachment/' . $order->purchase_order_id, lang('Receivings.purchase_order_attachment_download'), ['class' => 'btn btn-default btn-xs']) ?></p>
                <?php endif; ?>
            </div>
        </div>

        <div class="table-responsive" style="margin-bottom: 15px;">
            <table id="po_items_table" class="table table-bordered table-striped table-condensed">
                <thead>
                    <tr>
                        <th data-field="item"><?= lang('Receivings.item_name') ?></th>
                        <th data-field="ordered" data-align="center" class="text-center"><?= lang('Receivings.quantity') ?></th>
                        <th data-field="received" data-align="center" class="text-center"><?= lang('Receivings.purchase_order_received_quantity') ?></th>
                        <th data-field="remaining" data-align="center" class="text-center"><?= lang('Receivings.purchase_order_remaining_quantity') ?></th>
                        <th data-field="cost" data-align="right" class="text-right"><?= lang('Receivings.cost') ?></th>
                        <th data-field="discount" data-align="right" class="text-right"><?= lang('Receivings.discount') ?></th>
                        <th data-field="tax" data-align="right" class="text-right"><?= lang('Receivings.tax') ?></th>
                        <th data-field="total" data-align="right" class="text-right"><?= lang('Receivings.total') ?></th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($items as $item): ?>
                        <tr>
                            <td><?= esc($item['name']) ?> <small class="text-muted"><?= esc($item['item_number']) ?></small></td>
                            <td class="text-center"><?= esc(to_quantity_decimals($item['ordered_quantity'])) ?></td>
                            <td class="text-center"><?= esc(to_quantity_decimals($item['received_quantity'])) ?></td>
                            <td class="text-center"><?= esc(to_quantity_decimals((float) $item['ordered_quantity'] - (float) $item['received_quantity'])) ?></td>
                            <td class="text-right"><?= esc(to_currency($item['unit_cost'])) ?></td>
                            <td class="text-right"><?= esc($item['discount']) ?><?= (int) $item['discount_type'] === PERCENT ? '%' : '' ?></td>
                            <td class="text-right"><?= esc(to_currency($item['tax'])) ?></td>
                            <td class="text-right"><strong><?= esc(to_currency($item['line_total'])) ?></strong></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <div class="row print_hide">
            <?php if ($canEdit): ?>
                <div class="col-sm-3"><?= anchor('purchase_orders/edit/' . $order->purchase_order_id, lang('Receivings.purchase_order_edit'), ['class' => 'btn btn-default btn-sm']) ?></div>
                <div class="col-sm-3">
                    <?= form_open('purchase_orders/submit/' . $order->purchase_order_id) ?>
                        <?= csrf_field() ?>
                        <button class="btn btn-primary btn-sm" type="submit"><?= lang('Receivings.purchase_order_submit') ?></button>
                    <?= form_close() ?>
                </div>
            <?php endif; ?>
            <?php if ($order->status === 'pending_approval' && $canApprove): ?>
                <div class="col-sm-6">
                    <?= form_open('purchase_orders/approve/' . $order->purchase_order_id) ?>
                        <?= csrf_field() ?>
                        <div class="form-group">
                            <input class="form-control input-sm" name="reason" minlength="5" maxlength="255" required placeholder="<?= lang('Receivings.purchase_order_decision_reason') ?>">
                        </div>
                        <?php if ((int) $order->project_id > 0 && ! $budget['within']): ?>
                            <div class="checkbox"><label><input type="checkbox" name="override_budget" value="1"> <?= lang('Receivings.purchase_order_approval_override') ?></label></div>
                        <?php endif; ?>
                        <button class="btn btn-success btn-sm" type="submit"><?= lang('Receivings.approve') ?></button>
                    <?= form_close() ?>
                    <?= form_open('purchase_orders/reject/' . $order->purchase_order_id, ['class' => 'form-inline', 'style' => 'margin-top:5px']) ?>
                        <?= csrf_field() ?>
                        <input class="form-control input-sm" name="reason" minlength="5" maxlength="255" required placeholder="<?= lang('Receivings.purchase_order_reject_reason') ?>">
                        <button class="btn btn-warning btn-sm" type="submit"><?= lang('Receivings.purchase_order_reject') ?></button>
                    <?= form_close() ?>
                </div>
            <?php endif; ?>
            <?php if ($order->status === 'approved' && $canManage): ?>
                <div class="col-sm-3">
                    <?= form_open('purchase_orders/send/' . $order->purchase_order_id) ?>
                        <?= csrf_field() ?>
                        <button class="btn btn-primary btn-sm" type="submit" onclick="return confirm('<?= esc(lang('Receivings.purchase_order_send_confirm'), 'js') ?>')"><?= lang('Receivings.purchase_order_send') ?></button>
                    <?= form_close() ?>
                </div>
            <?php endif; ?>
            <?php if ($canReceive): ?>
                <div class="col-sm-3">
                    <?= form_open('purchase_orders/receive/' . $order->purchase_order_id) ?>
                        <?= csrf_field() ?>
                        <button class="btn btn-primary btn-sm" type="submit"><?= lang('Receivings.receive_purchase_order') ?></button>
                    <?= form_close() ?>
                </div>
            <?php endif; ?>
            <?php if (in_array($order->status, ['approved', 'sent_to_supplier', 'partially_received', 'fully_received'], true) && $canManage): ?>
                <div class="col-sm-3">
                    <?= form_open('purchase_orders/close/' . $order->purchase_order_id) ?>
                        <?= csrf_field() ?>
                        <button class="btn btn-default btn-sm" type="submit" onclick="return confirm('<?= esc(lang('Receivings.purchase_order_close_confirm'), 'js') ?>')"><?= lang('Receivings.purchase_order_close') ?></button>
                    <?= form_close() ?>
                </div>
            <?php endif; ?>
            <?php if (in_array($order->status, ['draft', 'pending_approval', 'approved', 'sent_to_supplier'], true)): ?>
                <div class="col-sm-4">
                    <?= form_open('purchase_orders/cancel/' . $order->purchase_order_id) ?>
                        <?= csrf_field() ?>
                        <input class="form-control input-sm" name="reason" minlength="5" maxlength="255" required placeholder="<?= lang('Receivings.purchase_order_cancel_reason') ?>">
                        <button class="btn btn-danger btn-sm" type="submit" onclick="return confirm('<?= esc(lang('Receivings.purchase_order_cancel_confirm'), 'js') ?>')"><?= lang('Receivings.cancel_receiving') ?></button>
                    <?= form_close() ?>
                </div>
            <?php endif; ?>
            <div class="col-sm-3">
                <?= anchor('purchase_orders/pdf/' . $order->purchase_order_id, lang('Receivings.purchase_order_pdf'), ['class' => 'btn btn-default btn-sm', 'target' => '_blank']) ?>
            </div>
        </div>
    </div>
</div>

<div class="print_hide">
<div class="panel panel-default">
    <div class="panel-heading"><h3 class="panel-title">Landed Costs Allocation (Shipping, Customs, Insurance, Handling)</h3></div>
    <div class="panel-body">
        <?= form_open('purchase_orders/allocateLandedCost/' . $order->purchase_order_id, ['class' => 'form-inline']) ?>
            <?= csrf_field() ?>
            <input type="number" step="0.01" min="0" class="form-control input-sm" name="shipping_cost" value="<?= esc($order->shipping_cost ?? 0) ?>" placeholder="Shipping">
            <input type="number" step="0.01" min="0" class="form-control input-sm" name="customs_duty" value="<?= esc($order->customs_duty ?? 0) ?>" placeholder="Customs Duty">
            <input type="number" step="0.01" min="0" class="form-control input-sm" name="insurance_cost" value="<?= esc($order->insurance_cost ?? 0) ?>" placeholder="Insurance">
            <input type="number" step="0.01" min="0" class="form-control input-sm" name="handling_cost" value="<?= esc($order->handling_cost ?? 0) ?>" placeholder="Handling">
            <select name="allocation_method" class="form-control input-sm">
                <option value="value" <?= ($order->landed_cost_method ?? 'value') === 'value' ? 'selected' : '' ?>>Allocate by Value</option>
                <option value="quantity" <?= ($order->landed_cost_method ?? '') === 'quantity' ? 'selected' : '' ?>>Allocate by Quantity</option>
            </select>
            <label class="checkbox-inline"><input type="checkbox" name="update_item_cost" value="1" checked> Update Item Valuation</label>
            <button class="btn btn-primary btn-sm" type="submit">Allocate Landed Costs</button>
        <?= form_close() ?>
    </div>
</div>

<?php $receivedQuotes = array_values(array_filter($quotations, static fn ($quote) => $quote['amount'] !== null && in_array($quote['status'], ['received', 'selected'], true))); ?>
<?php $lowestQuote    = $receivedQuotes === [] ? null : min(array_map(static fn ($quote) => (float) $quote['amount'], $receivedQuotes)); ?>
<div class="panel panel-default">
    <div class="panel-heading"><h3 class="panel-title"><?= lang('Receivings.purchase_order_quotations') ?></h3></div>
    <div class="panel-body">
        <?php if (in_array($order->status, ['draft', 'pending_approval'], true)): ?>
            <?= form_open('purchase_orders/requestQuote/' . $order->purchase_order_id, ['class' => 'form-inline']) ?>
                <?= csrf_field() ?>
                <select name="supplier_id" class="form-control input-sm" required>
                    <option value=""><?= lang('Receivings.select_supplier') ?></option>
                    <?php foreach ($suppliers as $supplier): ?>
                        <option value="<?= (int) $supplier->person_id ?>"><?= esc(trim(($supplier->company_name ?: $supplier->first_name) . ' ' . $supplier->last_name)) ?></option>
                    <?php endforeach; ?>
                </select>
                <input class="form-control input-sm" name="notes" maxlength="65535" placeholder="<?= lang('Common.comments') ?>">
                <button class="btn btn-default btn-sm" type="submit"><?= lang('Receivings.purchase_order_request_quotation') ?></button>
            <?= form_close() ?>
        <?php endif; ?>
        <?php if ($quotations === []): ?>
            <p class="text-muted"><?= lang('Receivings.purchase_order_no_quotations') ?></p>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table table-condensed table-striped">
                    <thead>
                        <tr>
                            <th><?= lang('Receivings.supplier') ?></th>
                            <th><?= lang('Receivings.purchase_order_status') ?></th>
                            <th><?= lang('Receivings.purchase_order_quote_amount') ?></th>
                            <th><?= lang('Receivings.purchase_order_quote_lead_time') ?></th>
                            <th><?= lang('Receivings.purchase_order_quote_valid_until') ?></th>
                            <th><?= lang('Common.comments') ?></th>
                            <th><?= lang('Receivings.actions') ?></th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($quotations as $quote): ?>
                            <tr<?= $lowestQuote !== null && $quote['amount'] !== null && (float) $quote['amount'] === $lowestQuote ? ' class="success"' : '' ?>>
                                <td><?= esc(trim(($quote['company_name'] ?: $quote['first_name']) . ' ' . $quote['last_name'])) ?></td>
                                <td><?= esc(lang('Receivings.purchase_order_quote_status_' . $quote['status'])) ?></td>
                                <td><?= $quote['amount'] === null ? '' : esc(to_currency($quote['amount'])) ?></td>
                                <td><?= esc($quote['lead_time_days'] ?? '') ?></td>
                                <td><?= esc($quote['valid_until'] ?? '') ?></td>
                                <td><?= esc($quote['notes'] ?? '') ?></td>
                                <td>
                                    <?php if (in_array($quote['status'], ['requested', 'received'], true)): ?>
                                        <?= form_open('purchase_orders/saveQuote/' . $quote['quotation_id'], ['class' => 'form-inline']) ?>
                                            <?= csrf_field() ?>
                                            <input type="number" step="0.0001" min="0" class="form-control input-sm" name="amount" value="<?= esc($quote['amount'] ?? '') ?>" required placeholder="<?= lang('Receivings.purchase_order_quote_amount') ?>">
                                            <input type="number" min="0" class="form-control input-sm" name="lead_time_days" value="<?= esc($quote['lead_time_days'] ?? '') ?>" placeholder="<?= lang('Receivings.purchase_order_quote_lead_time') ?>">
                                            <input type="date" class="form-control input-sm" name="valid_until" value="<?= esc($quote['valid_until'] ?? '') ?>">
                                            <input class="form-control input-sm" name="supplier_reference" maxlength="64" value="<?= esc($quote['supplier_reference'] ?? '') ?>" placeholder="<?= lang('Receivings.purchase_order_supplier_reference') ?>">
                                            <button class="btn btn-default btn-xs" type="submit"><?= lang('Common.submit') ?></button>
                                        <?= form_close() ?>
                                        <?php if ($quote['status'] === 'received'): ?>
                                            <?= form_open('purchase_orders/selectQuote/' . $quote['quotation_id'], ['style' => 'display:inline']) ?>
                                                <?= csrf_field() ?>
                                                <button class="btn btn-success btn-xs" type="submit"><?= lang('Receivings.purchase_order_quote_select') ?></button>
                                            <?= form_close() ?>
                                        <?php endif; ?>
                                        <?= form_open('purchase_orders/rejectQuote/' . $quote['quotation_id'], ['style' => 'display:inline']) ?>
                                            <?= csrf_field() ?>
                                            <button class="btn btn-warning btn-xs" type="submit"><?= lang('Receivings.purchase_order_quote_reject') ?></button>
                                        <?= form_close() ?>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
</div>

<div class="panel panel-default">
    <div class="panel-heading"><h3 class="panel-title"><?= lang('Receivings.purchase_order_goods_received') ?></h3></div>
    <div class="panel-body">
        <?php if ($receivings === []): ?>
            <p class="text-muted"><?= lang('Receivings.purchase_order_goods_received_none') ?></p>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table table-condensed table-striped">
                    <thead>
                        <tr>
                            <th><?= lang('Receivings.receipt_number') ?></th>
                            <th><?= lang('Receivings.date') ?></th>
                            <th><?= lang('Receivings.reference') ?></th>
                            <th><?= lang('Receivings.purchase_order_discrepancy') ?></th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($receivings as $receiving): ?>
                            <tr>
                                <td>RECV <?= esc($receiving['receiving_id']) ?></td>
                                <td><?= esc($receiving['receiving_time']) ?></td>
                                <td><?= esc($receiving['reference'] ?? '') ?></td>
                                <td><?= esc($receiving['purchase_order_discrepancy'] ?? '') ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
</div>

<div class="panel panel-default">
    <div class="panel-heading"><h3 class="panel-title"><?= lang('Receivings.purchase_order_invoices') ?></h3></div>
    <div class="panel-body">
        <?= form_open('purchase_orders/addInvoice/' . $order->purchase_order_id, ['class' => 'form-inline']) ?>
            <?= csrf_field() ?>
            <input class="form-control input-sm" name="invoice_number" maxlength="64" required placeholder="<?= lang('Receivings.purchase_order_invoice_number') ?>">
            <input type="date" class="form-control input-sm" name="invoice_date" required value="<?= esc(date('Y-m-d')) ?>">
            <input type="number" step="0.0001" min="0" class="form-control input-sm" name="invoice_amount" required placeholder="<?= lang('Receivings.purchase_order_invoice_amount') ?>">
            <input class="form-control input-sm" name="notes" maxlength="65535" placeholder="<?= lang('Common.comments') ?>">
            <button class="btn btn-default btn-sm" type="submit"><?= lang('Receivings.purchase_order_add_invoice') ?></button>
        <?= form_close() ?>
        <?php if ($invoices === []): ?>
            <p class="text-muted" style="margin-top:10px"><?= lang('Receivings.purchase_order_no_invoices') ?></p>
        <?php else: ?>
            <?php foreach ($invoices as $invoice): ?>
                <section class="panel panel-default" style="margin-top:10px">
                    <div class="panel-heading">
                        <strong><?= esc($invoice['invoice_number']) ?></strong>
                        <span class="label label-info"><?= esc(lang('Receivings.purchase_order_invoice_match_' . $invoice['match_status'])) ?></span>
                        <span class="label label-<?= $invoice['payment_status'] === 'paid' ? 'success' : 'warning' ?>"><?= esc(lang('Receivings.purchase_order_payment_status_' . $invoice['payment_status'])) ?></span>
                    </div>
                    <div class="panel-body">
                        <p>
                            <?= lang('Receivings.purchase_order_invoice_date') ?>: <?= esc($invoice['invoice_date']) ?> ·
                            <?= lang('Receivings.purchase_order_invoice_amount') ?>: <?= esc(to_currency($invoice['invoice_amount'])) ?> ·
                            <?= lang('Receivings.purchase_order_invoice_received_value') ?>: <?= esc(to_currency($invoice['received_value'])) ?> ·
                            <?= lang('Receivings.purchase_order_invoice_variance') ?>: <?= esc(to_currency($invoice['variance'])) ?> ·
                            <?= lang('Receivings.purchase_order_invoice_paid_amount') ?>: <?= esc(to_currency($invoice['paid_amount'])) ?>
                        </p>
                        <?= form_open('purchase_orders/matchInvoice/' . $invoice['invoice_id'], ['style' => 'display:inline']) ?>
                            <?= csrf_field() ?>
                            <button class="btn btn-default btn-xs" type="submit"><?= lang('Receivings.purchase_order_invoice_match') ?></button>
                        <?= form_close() ?>
                        <?= form_open('purchase_orders/addPayment/' . $invoice['invoice_id'], ['class' => 'form-inline', 'style' => 'display:inline']) ?>
                            <?= csrf_field() ?>
                            <input type="number" step="0.0001" min="0.0001" class="form-control input-sm" name="amount" required placeholder="<?= lang('Receivings.purchase_order_payment_amount') ?>">
                            <input type="date" class="form-control input-sm" name="payment_date" required value="<?= esc(date('Y-m-d')) ?>">
                            <input class="form-control input-sm" name="payment_method" maxlength="32" placeholder="<?= lang('Receivings.purchase_order_payment_method') ?>">
                            <input class="form-control input-sm" name="reference" maxlength="64" placeholder="<?= lang('Receivings.purchase_order_payment_reference') ?>">
                            <button class="btn btn-success btn-xs" type="submit"><?= lang('Receivings.purchase_order_add_payment') ?></button>
                        <?= form_close() ?>
                        <?php if ($invoice['payments'] !== []): ?>
                            <table class="table table-condensed" style="margin-top:8px">
                                <thead><tr><th><?= lang('Receivings.date') ?></th><th><?= lang('Receivings.purchase_order_payment_amount') ?></th><th><?= lang('Receivings.purchase_order_payment_method') ?></th><th><?= lang('Receivings.reference') ?></th><th><?= lang('Receivings.employee') ?></th></tr></thead>
                                <tbody>
                                <?php foreach ($invoice['payments'] as $payment): ?>
                                    <tr>
                                        <td><?= esc($payment['payment_date']) ?></td>
                                        <td><?= esc(to_currency($payment['amount'])) ?></td>
                                        <td><?= esc($payment['payment_method'] ?? '') ?></td>
                                        <td><?= esc($payment['reference'] ?? '') ?></td>
                                        <td><?= esc(trim($payment['first_name'] . ' ' . $payment['last_name'])) ?></td>
                                    </tr>
                                <?php endforeach; ?>
                                </tbody>
                            </table>
                        <?php endif; ?>
                    </div>
                </section>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>
</div>

<div class="row">
    <div class="col-md-6">
        <div class="panel panel-default">
            <div class="panel-heading"><h3 class="panel-title"><?= lang('Receivings.purchase_order_revisions') ?></h3></div>
            <div class="panel-body">
                <?php if ($revisions === []): ?>
                    <p class="text-muted"><?= lang('Receivings.purchase_order_no_revisions') ?></p>
                <?php else: ?>
                    <?php foreach ($revisions as $revision): ?>
                        <p><strong>#<?= esc($revision['revision']) ?></strong> · <?= esc($revision['created_at']) ?> · <?= esc(trim($revision['first_name'] . ' ' . $revision['last_name'])) ?><?= ! empty($revision['reason']) ? ' — ' . esc($revision['reason']) : '' ?></p>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>
    </div>
    <div class="col-md-6">
        <div class="panel panel-default">
            <div class="panel-heading"><h3 class="panel-title"><?= lang('Receivings.purchase_order_timeline') ?></h3></div>
            <div class="panel-body">
                <?php if ($events === []): ?>
                    <p class="text-muted"><?= lang('Receivings.purchase_order_events_none') ?></p>
                <?php else: ?>
                    <?php foreach ($events as $event): ?>
                        <p><strong><?= esc(lang('Receivings.purchase_order_event_' . $event['event_type'])) ?></strong> · <?= esc($event['created_at']) ?> · <?= esc(trim($event['first_name'] . ' ' . $event['last_name'])) ?><?= ! empty($event['description']) ? ' — ' . esc($event['description']) : '' ?></p>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<a class="btn btn-default" href="<?= site_url('purchase_orders') ?>"><?= lang('Common.back') ?></a>

</div>

<script type="text/javascript">
    $(document).ready(function() {
        const $poTable = $('#po_items_table');
        if ($poTable.length && typeof $poTable.bootstrapTable === 'function') {
            $poTable.bootstrapTable({
                classes: 'table table-bordered table-striped table-condensed',
                pagination: false,
                search: false,
                sortable: false,
                showColumns: false,
                showExport: true,
                exportDataType: 'all',
                exportTypes: ['csv', 'excel', 'pdf'],
                exportOptions: {
                    fileName: '<?= esc($order->order_number ?: 'purchase_order', 'js') ?>'
                },
                iconsPrefix: 'glyphicon',
                iconSize: 'sm',
                escape: false
            });
        }
    });
</script>

<?php if ($canReceive): ?>
    <section class="panel panel-default">
        <div class="panel-heading">Receive by barcode</div>
        <div class="panel-body">
            <?= form_open('purchase_orders/receive/' . $order->purchase_order_id) ?>
            <?= view('receivings/barcode_input') ?>
            <?php foreach ($items as $item): ?>
                <?php $remaining = (float) $item['ordered_quantity'] - (float) $item['received_quantity']; ?>
                <?php if ($remaining <= 0) {
                    continue;
                } ?>
                <div class="form-group">
                    <label><?= esc($item['name']) ?> · <?= esc($remaining) ?> outstanding
                        <input type="number" class="form-control" name="scanned_quantity[<?= (int) $item['item_id'] ?>]" min="0" max="<?= esc($remaining) ?>" step="0.0001" value="0"
                            aria-label="<?= esc($item['name'], 'attr') ?>" data-item-barcode="<?= esc($item['item_number'] ?? '', 'attr') ?>">
                    </label>
                </div>
            <?php endforeach; ?>
            <button type="submit" class="btn btn-primary">Review scanned receipt</button>
            <?= form_close() ?>
        </div>
    </section>
    <?= view('receivings/barcode_script') ?>
<?php endif; ?>
<?= view('partial/footer') ?>
