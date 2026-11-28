<?php
/** @var object $note */
/** @var array $items */
/** @var array $allocations */
/** @var array $refunds */
/** @var array $events */
/** @var array $attachments */
/** @var array $outstanding_invoices */
/** @var array $refund_methods */
/** @var bool $can_edit */
/** @var bool $can_approve */
/** @var bool $can_issue */
/** @var bool $can_apply */
/** @var bool $can_refund */
/** @var bool $can_cancel */
/** @var bool $can_email */
/** @var string|null $success */
/** @var string|null $error */
$firstInvoice = $outstanding_invoices[0] ?? null;
$applyAmount  = $firstInvoice === null ? 0 : min((float) $note->remaining_amount, (float) $firstInvoice['balance']);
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
        <?= anchor('credit_notes/pdf/' . $note->credit_note_id, '<span class="glyphicon glyphicon-download-alt"></span> ' . lang('CreditNotes.download_pdf'), ['class' => 'btn btn-default btn-sm', 'target' => '_blank']) ?>
        <?php if ($can_edit): ?>
            <?= anchor('credit_notes/edit/' . $note->credit_note_id, '<span class="glyphicon glyphicon-edit"></span> ' . lang('Common.edit'), ['class' => 'btn btn-default btn-sm']) ?>
        <?php endif; ?>
        <?php if ($can_email): ?>
            <?= form_open('credit_notes/email/' . $note->credit_note_id, ['style' => 'display:inline']) ?>
                <button type="submit" class="btn btn-info btn-sm"><span class="glyphicon glyphicon-envelope"></span> <?= lang('CreditNotes.send_email') ?></button>
            <?= form_close() ?>
        <?php endif; ?>
        <a href="<?= site_url('credit_notes') ?>" class="btn btn-default btn-sm"><span class="glyphicon glyphicon-arrow-left"></span> <?= lang('CreditNotes.back') ?></a>
        <button type="button" class="btn btn-info btn-sm" onclick="window.print();">
            <span class="glyphicon glyphicon-print"></span> <?= lang('Common.print') ?>
        </button>
    </div>
</div>

<?php if (! empty($success)): ?>
    <div class="alert alert-success print_hide"><?= esc($success) ?></div>
<?php endif; ?>
<?php if (! empty($error)): ?>
    <div class="alert alert-danger print_hide"><?= esc($error) ?></div>
<?php endif; ?>

<div class="panel panel-default ospos-doc-panel">
    <div class="panel-heading">
        <h3 class="panel-title"><?= esc($note->credit_note_number) ?></h3>
    </div>
    <div class="panel-body">
        <div class="row">
            <div class="col-sm-6">
                <p>
                    <strong><?= lang('CreditNotes.customer') ?>:</strong>
                    <?= esc($note->company_name ?: $note->customer_name) ?><br>
                    <strong><?= lang('CreditNotes.invoice') ?>:</strong>
                    <?= esc($note->invoice_number ?: '#' . $note->sale_id) ?><br>
                    <strong><?= lang('CreditNotes.sale_date') ?>:</strong>
                    <?= esc($note->sale_time ?? '') ?><br>
                    <strong><?= lang('CreditNotes.credit_date') ?>:</strong>
                    <?= esc($note->credit_date) ?>
                </p>
            </div>
            <div class="col-sm-6">
                <p>
                    <strong><?= lang('CreditNotes.status') ?>:</strong>
                    <span class="label label-info"><?= esc(lang('CreditNotes.status_' . $note->status)) ?></span><br>
                    <strong><?= lang('CreditNotes.reason') ?>:</strong>
                    <?= esc($note->reason) ?><br>
                    <?php if (! empty($note->notes)): ?>
                        <strong><?= lang('CreditNotes.notes') ?>:</strong>
                        <?= nl2br(esc($note->notes)) ?>
                    <?php endif; ?>
                    <?php if (! empty($note->cancel_reason)): ?>
                        <br><strong><?= lang('CreditNotes.cancel_reason') ?>:</strong>
                        <?= esc($note->cancel_reason) ?>
                    <?php endif; ?>
                </p>
            </div>
        </div>

        <div class="table-responsive" style="margin-bottom: 15px;">
            <table id="credit_note_items_table" class="table table-bordered table-striped table-condensed">
                <thead>
                    <tr>
                        <th data-field="item"><?= lang('CreditNotes.item') ?></th>
                        <th data-field="quantity" data-align="center" class="text-center"><?= lang('CreditNotes.quantity') ?></th>
                        <th data-field="unit_price" data-align="right" class="text-right"><?= lang('CreditNotes.unit_price') ?></th>
                        <th data-field="discount" data-align="right" class="text-right"><?= lang('CreditNotes.discount') ?></th>
                        <th data-field="tax_amount" data-align="right" class="text-right"><?= lang('CreditNotes.tax_amount') ?></th>
                        <th data-field="line_total" data-align="right" class="text-right"><?= lang('CreditNotes.line_total') ?></th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($items as $item): ?>
                        <tr>
                            <td><?= esc($item['name']) ?> (<?= esc($item['item_number']) ?>)</td>
                            <td class="text-center"><?= esc(to_quantity_decimals($item['quantity'])) ?></td>
                            <td class="text-right"><?= esc(to_currency($item['unit_price'])) ?></td>
                            <td class="text-right"><?= esc($item['discount']) ?><?= (int) $item['discount_type'] === PERCENT ? '%' : '' ?></td>
                            <td class="text-right"><?= esc(to_currency($item['tax_amount'])) ?></td>
                            <td class="text-right"><?= esc(to_currency($item['line_total'])) ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <div class="row">
            <div class="col-sm-6 col-sm-offset-6">
                <table class="table table-bordered table-condensed">
                    <tbody>
                        <tr>
                            <th><?= lang('CreditNotes.subtotal') ?></th>
                            <td class="text-right"><?= esc(to_currency($note->subtotal)) ?></td>
                        </tr>
                        <tr>
                            <th><?= lang('CreditNotes.tax') ?></th>
                            <td class="text-right"><?= esc(to_currency($note->tax_total)) ?></td>
                        </tr>
                        <tr class="active">
                            <th><?= lang('CreditNotes.total') ?></th>
                            <td class="text-right"><strong><?= esc(to_currency($note->total)) ?></strong></td>
                        </tr>
                        <tr>
                            <th><?= lang('CreditNotes.applied') ?></th>
                            <td class="text-right"><?= esc(to_currency($note->applied_amount)) ?></td>
                        </tr>
                        <tr>
                            <th><?= lang('CreditNotes.refunded') ?></th>
                            <td class="text-right"><?= esc(to_currency($note->refunded_amount)) ?></td>
                        </tr>
                        <tr class="active">
                            <th><?= lang('CreditNotes.remaining') ?></th>
                            <td class="text-right"><strong><?= esc(to_currency($note->remaining_amount)) ?></strong></td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<script type="text/javascript">
    $(document).ready(function() {
        const $table = $('#credit_note_items_table');
        if ($table.length && typeof $table.bootstrapTable === 'function') {
            $table.bootstrapTable({
                classes: 'table table-bordered table-striped table-condensed',
                pagination: false,
                search: false,
                sortable: false,
                showColumns: false,
                showExport: true,
                exportDataType: 'all',
                exportTypes: ['csv', 'excel', 'pdf'],
                exportOptions: {
                    fileName: '<?= esc($note->credit_note_number ?: 'credit_note', 'js') ?>'
                },
                iconsPrefix: 'glyphicon',
                iconSize: 'sm',
                escape: false
            });
        }
    });
</script>

<div class="print_hide">

<?php if ($note->status === 'draft' && $can_edit): ?>
    <div class="panel panel-default">
        <div class="panel-heading"><h3 class="panel-title"><?= lang('CreditNotes.submit_for_approval') ?></h3></div>
        <div class="panel-body">
            <?= form_open('credit_notes/submit/' . $note->credit_note_id) ?>
                <button type="submit" class="btn btn-primary"><?= lang('CreditNotes.submit_for_approval') ?></button>
            <?= form_close() ?>
        </div>
    </div>
<?php endif; ?>

<?php if ($can_approve): ?>
    <div class="panel panel-default">
        <div class="panel-heading"><h3 class="panel-title"><?= lang('CreditNotes.approve') ?></h3></div>
        <div class="panel-body">
            <?= form_open('credit_notes/approve/' . $note->credit_note_id, ['class' => 'form-inline']) ?>
                <div class="form-group">
                    <label for="approval_comment" class="sr-only"><?= lang('CreditNotes.approval_comment') ?></label>
                    <input type="text" name="approval_comment" id="approval_comment" class="form-control" maxlength="255" placeholder="<?= lang('CreditNotes.approval_comment') ?>">
                </div>
                <button type="submit" class="btn btn-success"><?= lang('CreditNotes.approve') ?></button>
            <?= form_close() ?>
        </div>
    </div>
<?php endif; ?>

<?php if ($can_issue): ?>
    <div class="panel panel-default">
        <div class="panel-heading"><h3 class="panel-title"><?= lang('CreditNotes.issue') ?></h3></div>
        <div class="panel-body">
            <?php if ((int) $note->restock === 1): ?>
                <p>
                    <strong><?= lang('CreditNotes.restock_location') ?>:</strong>
                    <?= esc($note->location_name ?? '') ?>
                </p>
            <?php endif; ?>
            <?= form_open('credit_notes/issue/' . $note->credit_note_id) ?>
                <button type="submit" class="btn btn-primary"><?= lang('CreditNotes.issue') ?></button>
            <?= form_close() ?>
        </div>
    </div>
<?php endif; ?>

<?php if ($can_cancel): ?>
    <div class="panel panel-danger">
        <div class="panel-heading"><h3 class="panel-title"><?= lang('CreditNotes.cancel_credit_note') ?></h3></div>
        <div class="panel-body">
            <?= form_open('credit_notes/cancel/' . $note->credit_note_id, ['class' => 'form-inline']) ?>
                <div class="form-group">
                    <label for="cancel_reason" class="sr-only"><?= lang('CreditNotes.cancel_reason') ?></label>
                    <input type="text" name="cancel_reason" id="cancel_reason" class="form-control" maxlength="255" placeholder="<?= lang('CreditNotes.cancel_reason') ?>">
                </div>
                <button type="submit" class="btn btn-danger"><?= lang('CreditNotes.cancel_credit_note') ?></button>
            <?= form_close() ?>
        </div>
    </div>
<?php endif; ?>

<?php if ($can_apply): ?>
    <div class="panel panel-default">
        <div class="panel-heading"><h3 class="panel-title"><?= lang('CreditNotes.invoice_application') ?></h3></div>
        <div class="panel-body">
            <p><strong><?= lang('CreditNotes.available_credit') ?>:</strong> <?= esc(to_currency($note->remaining_amount)) ?></p>
            <?php if ($outstanding_invoices === []): ?>
                <p class="text-muted"><?= lang('CreditNotes.no_invoices') ?></p>
            <?php else: ?>
                <?= form_open('credit_notes/apply/' . $note->credit_note_id, ['class' => 'form-horizontal']) ?>
                    <div class="form-group">
                        <label for="apply_sale_id" class="control-label col-sm-2"><?= lang('CreditNotes.invoice') ?></label>
                        <div class="col-sm-6">
                            <select name="sale_id" id="apply_sale_id" class="form-control" required>
                                <?php foreach ($outstanding_invoices as $invoice): ?>
                                    <option value="<?= (int) $invoice['sale_id'] ?>">
                                        <?= esc(($invoice['invoice_number'] ?: '#' . $invoice['sale_id']) . ' - ' . to_currency($invoice['balance'])) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>
                    <div class="form-group">
                        <label for="apply_amount" class="control-label col-sm-2"><?= lang('CreditNotes.amount') ?></label>
                        <div class="col-sm-4">
                            <input type="number" step="0.0001" min="0.0001" max="<?= esc($note->remaining_amount) ?>" name="amount" id="apply_amount" class="form-control" value="<?= esc($applyAmount) ?>" required>
                        </div>
                    </div>
                    <div class="form-group">
                        <label for="application_notes" class="control-label col-sm-2"><?= lang('CreditNotes.application_notes') ?></label>
                        <div class="col-sm-6">
                            <input type="text" name="notes" id="application_notes" class="form-control" maxlength="255">
                        </div>
                    </div>
                    <div class="form-group">
                        <div class="col-sm-offset-2 col-sm-6">
                            <button type="submit" class="btn btn-primary"><?= lang('CreditNotes.apply_to_invoice') ?></button>
                        </div>
                    </div>
                <?= form_close() ?>
            <?php endif; ?>
        </div>
    </div>
<?php endif; ?>

<?php if ($can_refund): ?>
    <div class="panel panel-default">
        <div class="panel-heading"><h3 class="panel-title"><?= lang('CreditNotes.refund') ?></h3></div>
        <div class="panel-body">
            <?= form_open('credit_notes/refund/' . $note->credit_note_id, ['class' => 'form-horizontal']) ?>
                <div class="form-group">
                    <label for="refund_amount" class="control-label col-sm-2"><?= lang('CreditNotes.refund_amount') ?></label>
                    <div class="col-sm-4">
                        <input type="number" step="0.0001" min="0.0001" max="<?= esc($note->remaining_amount) ?>" name="amount" id="refund_amount" class="form-control" value="<?= esc($note->remaining_amount) ?>" required>
                    </div>
                    <label for="refund_method" class="control-label col-sm-2"><?= lang('CreditNotes.refund_method') ?></label>
                    <div class="col-sm-4">
                        <select name="refund_method" id="refund_method" class="form-control">
                            <?php foreach ($refund_methods as $value => $label): ?>
                                <option value="<?= esc($value) ?>"><?= esc($label) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
                <div class="form-group">
                    <label for="reference" class="control-label col-sm-2"><?= lang('CreditNotes.reference') ?></label>
                    <div class="col-sm-4">
                        <input type="text" name="reference" id="reference" class="form-control" maxlength="64">
                    </div>
                    <label for="refund_notes" class="control-label col-sm-2"><?= lang('CreditNotes.notes') ?></label>
                    <div class="col-sm-4">
                        <input type="text" name="notes" id="refund_notes" class="form-control" maxlength="255">
                    </div>
                </div>
                <div class="form-group">
                    <div class="col-sm-offset-2 col-sm-6">
                        <button type="submit" class="btn btn-primary"><?= lang('CreditNotes.refund') ?></button>
                    </div>
                </div>
            <?= form_close() ?>
        </div>
    </div>
<?php endif; ?>

<div class="panel panel-default">
    <div class="panel-heading"><h3 class="panel-title"><?= lang('CreditNotes.applications') ?></h3></div>
    <div class="panel-body table-responsive">
        <table class="table table-striped">
            <thead>
                <tr>
                    <th><?= lang('CreditNotes.invoice') ?></th>
                    <th><?= lang('CreditNotes.amount') ?></th>
                    <th><?= lang('CreditNotes.notes') ?></th>
                    <th><?= lang('Common.date') ?></th>
                </tr>
            </thead>
            <tbody>
                <?php if ($allocations === []): ?>
                    <tr><td colspan="4" class="text-center">-</td></tr>
                <?php endif; ?>
                <?php foreach ($allocations as $allocation): ?>
                    <tr>
                        <td><?= esc($allocation['invoice_number'] ?: '#' . $allocation['sale_id']) ?></td>
                        <td><?= esc(to_currency($allocation['amount'])) ?></td>
                        <td><?= esc($allocation['notes'] ?? '') ?></td>
                        <td><?= esc($allocation['allocated_at']) ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<div class="panel panel-default">
    <div class="panel-heading"><h3 class="panel-title"><?= lang('CreditNotes.refunds') ?></h3></div>
    <div class="panel-body table-responsive">
        <table class="table table-striped">
            <thead>
                <tr>
                    <th><?= lang('CreditNotes.amount') ?></th>
                    <th><?= lang('CreditNotes.refund_method') ?></th>
                    <th><?= lang('CreditNotes.reference') ?></th>
                    <th><?= lang('Common.date') ?></th>
                </tr>
            </thead>
            <tbody>
                <?php if ($refunds === []): ?>
                    <tr><td colspan="4" class="text-center">-</td></tr>
                <?php endif; ?>
                <?php foreach ($refunds as $refund): ?>
                    <tr>
                        <td><?= esc(to_currency($refund['amount'])) ?></td>
                        <td><?= esc($refund['refund_method'] ?? '') ?></td>
                        <td><?= esc($refund['reference'] ?? '') ?></td>
                        <td><?= esc($refund['refunded_at']) ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<div class="panel panel-default">
    <div class="panel-heading"><h3 class="panel-title"><?= lang('CreditNotes.attachments') ?></h3></div>
    <div class="panel-body table-responsive">
        <table class="table table-striped">
            <thead>
                <tr>
                    <th><?= lang('CreditNotes.description') ?></th>
                    <th><?= lang('CreditNotes.actions') ?></th>
                </tr>
            </thead>
            <tbody>
                <?php if ($attachments === []): ?>
                    <tr><td colspan="2" class="text-center">-</td></tr>
                <?php endif; ?>
                <?php foreach ($attachments as $attachment): ?>
                    <tr>
                        <td><?= esc($attachment['file_name']) ?></td>
                        <td>
                            <?= anchor('credit_notes/attachment/' . $note->credit_note_id . '/' . $attachment['attachment_id'], lang('CreditNotes.download'), ['class' => 'btn btn-default btn-xs']) ?>
                            <?php if ($can_edit): ?>
                                <?= form_open('credit_notes/deleteAttachment/' . $note->credit_note_id . '/' . $attachment['attachment_id'], ['style' => 'display:inline']) ?>
                                    <button type="submit" class="btn btn-danger btn-xs"><?= lang('Common.delete') ?></button>
                                <?= form_close() ?>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<div class="panel panel-default">
    <div class="panel-heading"><h3 class="panel-title"><?= lang('CreditNotes.history') ?></h3></div>
    <div class="panel-body table-responsive">
        <table class="table table-striped">
            <thead>
                <tr>
                    <th><?= lang('Common.date') ?></th>
                    <th><?= lang('CreditNotes.status') ?></th>
                    <th><?= lang('CreditNotes.description') ?></th>
                </tr>
            </thead>
            <tbody>
                <?php if ($events === []): ?>
                    <tr><td colspan="3" class="text-center">-</td></tr>
                <?php endif; ?>
                <?php foreach ($events as $event): ?>
                    <tr>
                        <td><?= esc($event['created_at']) ?></td>
                        <td><?= esc($event['status'] === null ? '' : lang('CreditNotes.status_' . $event['status'])) ?></td>
                        <td><?= esc($event['description'] ?? '') ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

</div>
<?= view('partial/footer') ?>

