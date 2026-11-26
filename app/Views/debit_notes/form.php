<?php
/**
 * @var object|null $debitNote
 * @var array $customers
 * @var array $suppliers
 * @var array $statuses
 * @var array $taxTypes
 * @var string|null $error
 * @var string|null $success
 */
?>

<?= view('partial/header') ?>

<div class="container-fluid">
    <div class="page-header"><h3><?= isset($debitNote->debit_note_id) ? lang('DebitNotes.edit_debit_note') : lang('DebitNotes.new_debit_note') ?></h3></div>

    <?php if ($error !== null) : ?><div class="alert alert-danger"><?= esc($error) ?></div><?php endif; ?>
    <?php if ($success !== null) : ?><div class="alert alert-success"><?= esc($success) ?></div><?php endif; ?>

    <?= form_open('debit_notes/save', ['method' => 'post', 'class' => 'form-horizontal panel panel-default']) ?>
        <div class="panel-body">
            <?php if (isset($debitNote->debit_note_id)) : ?>
                <?= form_hidden('debit_note_id', $debitNote->debit_note_id) ?>
            <?php endif; ?>

            <div class="form-group">
                <?= form_label(lang('DebitNotes.document_type'), 'document_type', ['class' => 'col-sm-3 control-label']) ?>
                <div class="col-sm-9">
                    <div class="radio">
                        <label><?= form_radio('document_type', 'customer', isset($debitNote->customer_id) ? 'customer' : 'supplier', ['id' => 'customer_radio']) ?> <?= lang('DebitNotes.customer') ?></label>
                    </div>
                    <div class="radio">
                        <label><?= form_radio('document_type', 'customer', !isset($debitNote->customer_id) ? 'customer' : 'supplier', ['id' => 'supplier_radio']) ?> <?= lang('DebitNotes.supplier') ?></label>
                    </div>
                </div>
            </div>

            <div class="form-group customer-section" id="customer_section">
                <?= form_label(lang('Customers.customer'), 'customer_id', ['class' => 'col-sm-3 control-label']) ?>
                <div class="col-sm-9">
                    <?= form_dropdown('customer_id', ['' => '-- ' . lang('Common.select') . ' --'] + array_column($customers->getResultArray(), 'label', 'value'), isset($debitNote->customer_id) ? $debitNote->customer_id : '', ['class' => 'form-control', 'id' => 'customer_id', 'required' => true]) ?>
                </div>
            </div>

            <div class="form-group supplier-section" id="supplier_section" style="display: none;">
                <?= form_label(lang('Suppliers.supplier'), 'supplier_id', ['class' => 'col-sm-3 control-label']) ?>
                <div class="col-sm-9">
                    <?= form_dropdown('supplier_id', ['' => '-- ' . lang('Common.select') . ' --'] + array_column($suppliers->getResultArray(), 'label', 'value'), isset($debitNote->supplier_id) ? $debitNote->supplier_id : '', ['class' => 'form-control', 'id' => 'supplier_id', 'required' => true]) ?>
                </div>
            </div>

            <div class="form-group">
                <?= form_label(lang('DebitNotes.original_invoice'), 'original_invoice', ['class' => 'col-sm-3 control-label']) ?>
                <div class="col-sm-9">
                    <?= form_input(['name' => 'original_invoice', 'id' => 'original_invoice', 'class' => 'form-control', 'placeholder' => lang('DebitNotes.original_invoice_placeholder'), 'value' => isset($debitNote->original_invoice_number) ? $debitNote->original_invoice_number : '']) ?>
                </div>
            </div>

            <div class="form-group">
                <?= form_label(lang('DebitNotes.debit_note_date'), 'debit_note_date', ['class' => 'col-sm-3 control-label']) ?>
                <div class="col-sm-9">
                    <?= form_input(['name' => 'debit_note_date', 'id' => 'debit_note_date', 'class' => 'form-control', 'type' => 'date', 'value' => isset($debitNote->debit_note_date) ? $debitNote->debit_note_date : date('Y-m-d'), 'required' => true]) ?>
                </div>
            </div>

            <div class="form-group">
                <?= form_label(lang('DebitNotes.reason_code'), 'reason_code', ['class' => 'col-sm-3 control-label']) ?>
                <div class="col-sm-9">
                    <?= form_input(['name' => 'reason_code', 'id' => 'reason_code', 'class' => 'form-control', 'placeholder' => lang('DebitNotes.reason_code_placeholder'), 'value' => isset($debitNote->reason_code) ? $debitNote->reason_code : '']) ?>
                </div>
            </div>

            <div class="form-group">
                <?= form_label(lang('DebitNotes.adjustment_reason'), 'adjustment_reason', ['class' => 'col-sm-3 control-label']) ?>
                <div class="col-sm-9">
                    <?= form_textarea(['name' => 'adjustment_reason', 'id' => 'adjustment_reason', 'class' => 'form-control', 'rows' => 3, 'placeholder' => lang('DebitNotes.adjustment_reason_placeholder'), 'value' => isset($debitNote->adjustment_reason) ? $debitNote->adjustment_reason : '']) ?>
                </div>
            </div>

            <div class="form-group">
                <?= form_label(lang('DebitNotes.quantity'), 'quantity', ['class' => 'col-sm-3 control-label']) ?>
                <div class="col-sm-9">
                    <?= form_input(['name' => 'quantity', 'id' => 'quantity', 'class' => 'form-control', 'type' => 'number', 'step' => '0.001', 'min' => '0.001', 'value' => isset($debitNote->quantity) ? $debitNote->quantity : 1, 'required' => true]) ?>
                </div>
            </div>

            <div class="form-group">
                <?= form_label(lang('DebitNotes.unit_price'), 'unit_price', ['class' => 'col-sm-3 control-label']) ?>
                <div class="col-sm-9">
                    <?= form_input(['name' => 'unit_price', 'id' => 'unit_price', 'class' => 'form-control', 'type' => 'number', 'step' => '0.01', 'min' => '0.01', 'value' => isset($debitNote->unit_price) ? $debitNote->unit_price : '', 'required' => true]) ?>
                </div>
            </div>

            <div class="form-group">
                <?= form_label(lang('DebitNotes.tax_amount'), 'tax_amount', ['class' => 'col-sm-3 control-label']) ?>
                <div class="col-sm-9">
                    <?= form_input(['name' => 'tax_amount', 'id' => 'tax_amount', 'class' => 'form-control', 'type' => 'number', 'step' => '0.01', 'min' => '0', 'value' => isset($debitNote->tax_amount) ? $debitNote->tax_amount : '0', 'required' => true]) ?>
                </div>
            </div>

            <div class="form-group">
                <?= form_label(lang('DebitNotes.tax_type'), 'tax_type', ['class' => 'col-sm-3 control-label']) ?>
                <div class="col-sm-9">
                    <?= form_dropdown('tax_type', ['taxable' => lang('DebitNotes.taxable'), 'tax_exempt' => lang('DebitNotes.tax_exempt')], isset($debitNote->tax_type) ? $debitNote->tax_type : 'taxable', ['class' => 'form-control', 'id' => 'tax_type', 'required' => true]) ?>
                </div>
            </div>

            <div class="form-group">
                <?= form_label(lang('DebitNotes.supporting_documents'), 'supporting_documents', ['class' => 'col-sm-3 control-label']) ?>
                <div class="col-sm-9">
                    <?= form_input(['name' => 'supporting_documents', 'id' => 'supporting_documents', 'class' => 'form-control', 'placeholder' => lang('DebitNotes.supporting_documents_placeholder'), 'value' => isset($debitNote->supporting_documents) ? $debitNote->supporting_documents : '']) ?>
                </div>
            </div>

            <div class="form-group">
                <?= form_label(lang('DebitNotes.approval_details'), 'approval_details', ['class' => 'col-sm-3 control-label']) ?>
                <div class="col-sm-9">
                    <?= form_textarea(['name' => 'approval_details', 'id' => 'approval_details', 'class' => 'form-control', 'rows' => 3, 'placeholder' => lang('DebitNotes.approval_details_placeholder'), 'value' => isset($debitNote->approval_details) ? $debitNote->approval_details : '']) ?>
                </div>
            </div>

            <div class="form-group">
                <?= form_label(lang('DebitNotes.status'), 'status', ['class' => 'col-sm-3 control-label']) ?>
                <div class="col-sm-9">
                    <?= form_dropdown('status', ['draft' => lang('DebitNotes.draft'), 'pending_approval' => lang('DebitNotes.pending_approval'), 'approved' => lang('DebitNotes.approved'), 'issued' => lang('DebitNotes.issued'), 'settled' => lang('DebitNotes.settled'), 'cancelled' => lang('DebitNotes.cancelled')], isset($debitNote->status) ? $debitNote->status : 'draft', ['class' => 'form-control', 'id' => 'status', 'required' => true]) ?>
                </div>
            </div>

            <div class="form-group">
                <div class="col-sm-offset-3 col-sm-9">
                    <button type="submit" class="btn btn-primary"><?= lang('Common.save') ?></button>
                    <?php if (isset($debitNote->debit_note_id)) : ?>
                        <a class="btn btn-default" href="<?= site_url('debit_notes/' . $debitNote->debit_note_id) ?>"><?= lang('Common.cancel') ?></a>
                    <?php else : ?>
                        <a class="btn btn-default" href="<?= site_url('debit_notes') ?>"><?= lang('Common.cancel') ?></a>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    <?= form_close() ?>

    <a class="btn btn-default" href="<?= site_url('reports') ?>"><?= lang('Reports.reports') ?></a>
</div>

<?= view('partial/footer') ?>
