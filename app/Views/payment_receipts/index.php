<?php
/**
 * @var array $filters
 * @var array $receipts
 * @var array $customers
 * @var array $statuses
 * @var string|null $success
 * @var string|null $error
 */
?>

<?= view('partial/header') ?>

<?= form_open('payment_receipts', ['method' => 'get', 'class' => 'form-inline panel panel-default']) ?>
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
                <?= form_label(lang('Payments.status'), 'status', ['class' => 'control-label']) ?>
                <?= form_dropdown('status', ['' => lang('Common.all')] + array_combine($statuses, $statuses), $filters['status'], ['class' => 'form-control']) ?>
            </div>
            <button class="btn btn-primary" type="submit"><?= lang('Common.submit') ?></button>
        </div>
    <?= form_close() ?>

    <div class="margin-top">
        <a class="btn btn-primary" href="<?= site_url('payment_receipts/edit') ?>"><?= lang('Payments.new_receipt') ?></a>
    </div>

    <?php if (empty($receipts)) : ?>
        <div class="alert alert-info"><?= lang('Payments.no_receipts_found') ?></div>
    <?php else : ?>
        <div class="table-responsive">
            <table class="table table-striped table-bordered">
                <thead><tr>
                    <th><?= lang('Payments.receipt_number') ?></th>
                    <th><?= lang('Customers.customer') ?></th>
                    <th><?= lang('Payments.payment_date') ?></th>
                    <th><?= lang('Payments.payment_amount') ?></th>
                    <th><?= lang('Payments.payment_method') ?></th>
                    <th><?= lang('Payments.status') ?></th>
                    <th><?= lang('Payments.invoice_reference') ?></th>
                    <th><?= lang('Payments.transaction_reference') ?></th>
                    <th></th>
                </tr></thead>
                <tbody>
                    <?php foreach ($receipts as $receipt) : ?>
                        <tr>
                            <td><?= esc($receipt['receipt_number']) ?></td>
                            <td><?= esc($receipt['customer_name'] ?? '') ?></td>
                            <td><?= esc(to_date($receipt['payment_date'])) ?></td>
                            <td><?= esc(to_currency($receipt['payment_amount'])) ?></td>
                            <td><?= esc($receipt['payment_method']) ?></td>
                            <td><?= esc($receipt['status']) ?></td>
                            <td><?= esc($receipt['invoice_reference'] ?? '') ?></td>
                            <td><?= esc($receipt['transaction_reference'] ?? '') ?></td>
                            <td>
                                <div class="btn-group">
                                    <a class="btn btn-default btn-xs" href="<?= site_url('payment_receipts/row/' . $receipt['receipt_id']) ?>" title="<?= lang('Common.view') ?>">
                                        <span class="glyphicon glyphicon-eye-open"></span>
                                    </a>
                                    <a class="btn btn-default btn-xs" href="<?= site_url('payment_receipts/' . $receipt['receipt_id']) ?>" title="<?= lang('Payments.print_receipt') ?>">
                                        <span class="glyphicon glyphicon-print"></span>
                                    </a>
                                    <a class="btn btn-default btn-xs" href="<?= site_url('payment_receipts/sendPdf/' . $receipt['receipt_id']) ?>" title="<?= lang('Payments.email_receipt') ?>">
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
