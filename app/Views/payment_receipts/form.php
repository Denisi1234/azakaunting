<?php
/**
 * @var object|null $receipt
 * @var array $paymentMethods
 * @var array $customers
 * @var string|null $error
 * @var string|null $success
 */
?>

<?= view('partial/header') ?>

<div class="container-fluid">
    <div class="page-header"><h3><?= isset($receipt->receipt_id) ? lang('Payments.edit_receipt') : lang('Payments.new_receipt') ?></h3></div>

    <?php if ($error !== null) : ?><div class="alert alert-danger"><?= esc($error) ?></div><?php endif; ?>
    <?php if ($success !== null) : ?><div class="alert alert-success"><?= esc($success) ?></div><?php endif; ?>

    <?= form_open('payment_receipts/save', ['method' => 'post', 'class' => 'form-horizontal panel panel-default']) ?>
        <div class="panel-body">
            <?php if (isset($receipt->receipt_id)) : ?>
                <?= form_hidden('receipt_id', $receipt->receipt_id) ?>
            <?php endif; ?>

            <div class="form-group">
                <?= form_label(lang('Customers.customer'), 'customer_id', ['class' => 'col-sm-3 control-label']) ?>
                <div class="col-sm-9">
                    <?= form_dropdown('customer_id', array_column($customers->getResultArray(), 'label', 'value'), isset($receipt->customer_id) ? $receipt->customer_id : '', ['class' => 'form-control', 'id' => 'customer_id', 'required' => true]) ?>
                </div>
            </div>

            <div class="form-group">
                <?= form_label(lang('Payments.payment_date'), 'payment_date', ['class' => 'col-sm-3 control-label']) ?>
                <div class="col-sm-9">
                    <?= form_input(['name' => 'payment_date', 'id' => 'payment_date', 'class' => 'form-control', 'type' => 'date', 'value' => isset($receipt->payment_date) ? $receipt->payment_date : date('Y-m-d'), 'required' => true]) ?>
                </div>
            </div>

            <div class="form-group">
                <?= form_label(lang('Payments.invoice_reference'), 'invoice_reference', ['class' => 'col-sm-3 control-label']) ?>
                <div class="col-sm-9">
                    <?= form_input(['name' => 'invoice_reference', 'id' => 'invoice_reference', 'class' => 'form-control', 'placeholder' => lang('Payments.invoice_reference_placeholder'), 'value' => isset($receipt->invoice_reference) ? $receipt->invoice_reference : '']) ?>
                </div>
            </div>

            <div class="form-group">
                <?= form_label(lang('Payments.payment_amount'), 'payment_amount', ['class' => 'col-sm-3 control-label']) ?>
                <div class="col-sm-9">
                    <?= form_input(['name' => 'payment_amount', 'id' => 'payment_amount', 'class' => 'form-control', 'type' => 'number', 'step' => '0.01', 'min' => '0.01', 'value' => isset($receipt->payment_amount) ? $receipt->payment_amount : '', 'required' => true]) ?>
                </div>
            </div>

            <div class="form-group">
                <?= form_label(lang('Payments.payment_method'), 'payment_method', ['class' => 'col-sm-3 control-label']) ?>
                <div class="col-sm-9">
                    <?= form_dropdown('payment_method', $paymentMethods, isset($receipt->payment_method) ? $receipt->payment_method : '', ['class' => 'form-control', 'id' => 'payment_method', 'required' => true]) ?>
                </div>
            </div>

            <div class="form-group">
                <?= form_label(lang('Payments.transaction_reference'), 'transaction_reference', ['class' => 'col-sm-3 control-label']) ?>
                <div class="col-sm-9">
                    <?= form_input(['name' => 'transaction_reference', 'id' => 'transaction_reference', 'class' => 'form-control', 'placeholder' => lang('Payments.transaction_reference_placeholder'), 'value' => isset($receipt->transaction_reference) ? $receipt->transaction_reference : '']) ?>
                </div>
            </div>

            <div class="form-group">
                <?= form_label(lang('Payments.deposit_account'), 'deposit_account', ['class' => 'col-sm-3 control-label']) ?>
                <div class="col-sm-9">
                    <?= form_input(['name' => 'deposit_account', 'id' => 'deposit_account', 'class' => 'form-control', 'placeholder' => lang('Payments.deposit_account_placeholder'), 'value' => isset($receipt->deposit_account) ? $receipt->deposit_account : '']) ?>
                </div>
            </div>

            <div class="form-group">
                <?= form_label(lang('Payments.description'), 'description', ['class' => 'col-sm-3 control-label']) ?>
                <div class="col-sm-9">
                    <?= form_textarea(['name' => 'description', 'id' => 'description', 'class' => 'form-control', 'rows' => 3, 'placeholder' => lang('Payments.description_placeholder'), 'value' => isset($receipt->description) ? $receipt->description : '']) ?>
                </div>
            </div>

            <div class="form-group">
                <?= form_label(lang('Payments.attachment'), 'attachment', ['class' => 'col-sm-3 control-label']) ?>
                <div class="col-sm-9">
                    <?= form_input(['name' => 'attachment', 'id' => 'attachment', 'class' => 'form-control', 'type' => 'file', 'accept' => '.pdf,.jpg,.jpeg,.png,.doc,.docx']) ?>
                </div>
            </div>

            <div class="form-group">
                <?= form_label(lang('Payments.status'), 'status', ['class' => 'col-sm-3 control-label']) ?>
                <div class="col-sm-9">
                    <?= form_dropdown('status', ['draft' => lang('Payments.draft'), 'confirmed' => lang('Payments.confirmed'), 'reversed' => lang('Payments.reversed'), 'refunded' => lang('Payments.refunded')], isset($receipt->status) ? $receipt->status : 'draft', ['class' => 'form-control', 'id' => 'status', 'required' => true]) ?>
                </div>
            </div>

            <div class="form-group">
                <div class="col-sm-offset-3 col-sm-9">
                    <button type="submit" class="btn btn-primary"><?= lang('Common.save') ?></button>
                    <?php if (isset($receipt->receipt_id)) : ?>
                        <a class="btn btn-default" href="<?= site_url('payment_receipts/' . $receipt->receipt_id) ?>"><?= lang('Common.cancel') ?></a>
                    <?php else : ?>
                        <a class="btn btn-default" href="<?= site_url('payment_receipts') ?>"><?= lang('Common.cancel') ?></a>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    <?= form_close() ?>

    <a class="btn btn-default" href="<?= site_url('reports') ?>"><?= lang('Reports.reports') ?></a>
</div>

<?= view('partial/footer') ?>
