<?php
/**
 * @var array       $filters
 * @var array       $debitNotes
 * @var array       $customers
 * @var array       $suppliers
 * @var array       $statuses
 * @var string|null $success
 * @var string|null $error
 */
?>

<?= view('partial/header') ?>

<div class="container-fluid">
    <div class="page-header"><h3><?= lang('DebitNotes.debit_notes') ?></h3></div>

    <?php if ($success !== null) : ?><div class="alert alert-success"><?= esc($success) ?></div><?php endif; ?>
    <?php if ($error !== null) : ?><div class="alert alert-danger"><?= esc($error) ?></div><?php endif; ?>

    <?= form_open('debit_notes', ['method' => 'get', 'class' => 'form-inline panel panel-default']) ?>
        <div class="panel-body">
            <div class="form-group">
                <?= form_label(lang('Common.start_date'), 'start_date', ['class' => 'control-label']) ?>
                <?= form_input(['name' => 'start_date', 'id' => 'start_date', 'class' => 'form-control', 'type' => 'date', 'value' => $filters['start_date']]) ?>
            </div>
            <div class="form-group">
                <?= form_label(lang('Common.end_date'), 'end_date', ['class' => 'control-label']) ?>
                <?= form_input(['name' => 'end_date', 'id' => 'end_date', 'class' => 'form-control', 'type' => 'date', 'value' => $filters['end_date']]) ?>
            </div>
            <div class="form-group">
                <?= form_label(lang('Customers.customer'), 'customer_id', ['class' => 'control-label']) ?>
                <?= form_dropdown('customer_id', ['' => lang('Common.all')] + array_column($customers->getResultArray(), 'value', 'value'), $filters['customer_id'], ['class' => 'form-control']) ?>
            </div>
            <div class="form-group">
                <?= form_label(lang('Suppliers.supplier'), 'supplier_id', ['class' => 'control-label']) ?>
                <?= form_dropdown('supplier_id', ['' => lang('Common.all')] + array_column($suppliers->getResultArray(), 'value', 'value'), $filters['supplier_id'], ['class' => 'form-control']) ?>
            </div>
            <div class="form-group">
                <?= form_label(lang('DebitNotes.status'), 'status', ['class' => 'control-label']) ?>
                <?= form_dropdown('status', ['' => lang('Common.all')] + array_combine($statuses, $statuses), $filters['status'], ['class' => 'form-control']) ?>
            </div>
            <button class="btn btn-primary" type="submit"><?= lang('Common.submit') ?></button>
        </div>
    <?= form_close() ?>

    <div class="margin-top">
        <a class="btn btn-primary" href="<?= site_url('debit_notes/edit') ?>"><?= lang('DebitNotes.new_debit_note') ?></a>
    </div>

    <?php if (empty($debitNotes)) : ?>
        <div class="alert alert-info"><?= lang('DebitNotes.no_debit_notes_found') ?></div>
    <?php else : ?>
        <div class="table-responsive">
            <table class="table table-striped table-bordered">
                <thead><tr>
                    <th><?= lang('DebitNotes.debit_note_number') ?></th>
                    <th><?= lang('Customers.customer') ?></th>
                    <th><?= lang('Suppliers.supplier') ?></th>
                    <th><?= lang('DebitNotes.original_invoice') ?></th>
                    <th><?= lang('DebitNotes.debit_note_date') ?></th>
                    <th><?= lang('DebitNotes.adjustment') ?></th>
                    <th><?= lang('DebitNotes.tax_amount') ?></th>
                    <th><?= lang('DebitNotes.status') ?></th>
                    <th><?= lang('DebitNotes.reason_code') ?></th>
                    <th></th>
                </tr></thead>
                <tbody>
                    <?php foreach ($debitNotes as $debitNote) : ?>
                        <tr>
                            <td><?= esc($debitNote['debit_note_number']) ?></td>
                            <td><?= esc($debitNote['customer_name'] ?? '') ?></td>
                            <td><?= esc($debitNote['supplier_name'] ?? '') ?></td>
                            <td><?= esc($debitNote['original_invoice_number'] ?? '') ?></td>
                            <td><?= esc(to_date($debitNote['debit_note_date'])) ?></td>
                            <td><?= esc(to_currency($debitNote['additional_charge'] ?? 0)) ?></td>
                            <td><?= esc(to_currency($debitNote['tax_amount'] ?? 0)) ?></td>
                            <td><?= esc($debitNote['status']) ?></td>
                            <td><?= esc($debitNote['reason_code'] ?? '') ?></td>
                            <td>
                                <div class="btn-group">
                                    <a class="btn btn-default btn-xs" href="<?= site_url('debit_notes/row/' . $debitNote['debit_note_id']) ?>" title="<?= lang('Common.view') ?>">
                                        <span class="glyphicon glyphicon-eye-open"></span>
                                    </a>
                                    <a class="btn btn-default btn-xs" href="<?= site_url('debit_notes/' . $debitNote['debit_note_id']) ?>" title="<?= lang('DebitNotes.print_debit_note') ?>">
                                        <span class="glyphicon glyphicon-print"></span>
                                    </a>
                                    <a class="btn btn-default btn-xs" href="<?= site_url('debit_notes/sendPdf/' . $debitNote['debit_note_id']) ?>" title="<?= lang('DebitNotes.email_debit_note') ?>">
                                        <span class="glyphicon glyphicon-envelope"></span>
                                    </a>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>

    <a class="btn btn-default" href="<?= site_url('reports') ?>"><?= lang('Reports.reports') ?></a>
</div>

<?= view('partial/footer') ?>
