<?php
/**
 * @var array       $filters
 * @var array       $receipts
 * @var array       $customers
 * @var array       $statuses
 * @var string|null $success
 * @var string|null $error
 */
?>
<?= view('partial/header') ?>

<?php
$totalReceiptsAmount = 0.0;

foreach ($receipts as $r) {
    $totalReceiptsAmount += (float) ($r['payment_amount'] ?? 0);
}
?>

<div id="title_bar" class="print_hide btn-toolbar">
    <a class="btn btn-info btn-sm pull-right" href="<?= site_url('payment_receipts/edit') ?>">
        <span class="glyphicon glyphicon-plus">&nbsp;</span><?= lang('Payments.new_receipt') ?>
    </a>
    <a class="btn btn-default btn-sm pull-right" href="<?= site_url('sales/orders') ?>">
        <span class="glyphicon glyphicon-shopping-cart">&nbsp;</span>Sales
    </a>
    <a class="btn btn-default btn-sm pull-right" href="<?= site_url('accounting/accountsReceivable') ?>">
        <span class="glyphicon glyphicon-book">&nbsp;</span>AR &amp; Credit
    </a>
</div>

<?php if (! empty($success)) : ?>
    <div class="alert alert-success alert-dismissible">
        <button type="button" class="close" data-dismiss="alert">&times;</button>
        <?= esc($success) ?>
    </div>
<?php endif; ?>
<?php if (! empty($error)) : ?>
    <div class="alert alert-danger alert-dismissible">
        <button type="button" class="close" data-dismiss="alert">&times;</button>
        <?= esc($error) ?>
    </div>
<?php endif; ?>

<div id="toolbar">
    <?= form_open('payment_receipts', ['method' => 'get', 'class' => 'pull-left form-inline', 'role' => 'toolbar']) ?>
        <?= form_input(['name' => 'start_date', 'id' => 'start_date', 'class' => 'form-control input-sm', 'type' => 'date', 'value' => $filters['start_date'], 'title' => lang('Common.start_date')]) ?>
        <?= form_input(['name' => 'end_date', 'id' => 'end_date', 'class' => 'form-control input-sm', 'type' => 'date', 'value' => $filters['end_date'], 'title' => lang('Common.end_date')]) ?>
        <?= form_dropdown('customer_id', $customerOptions ?? ['' => lang('Common.all') . ' ' . lang('Customers.customer')], $filters['customer_id'], ['class' => 'form-control input-sm']) ?>
        <?= form_dropdown('status', ['' => lang('Common.all') . ' ' . lang('Payments.status')] + array_combine($statuses, $statuses), $filters['status'], ['class' => 'form-control input-sm']) ?>
        <button class="btn btn-primary btn-sm" type="submit"><?= lang('Common.submit') ?></button>
        <span class="text-muted small" style="margin-left: 8px;">
            Receipts: <strong><?= esc((string) count($receipts)) ?></strong>
            &nbsp;|&nbsp; Total: <strong><?= esc(to_currency($totalReceiptsAmount)) ?></strong>
        </span>
    <?= form_close() ?>
</div>

<div id="table_holder">
    <table id="payment_receipts_table"
           class="table table-striped table-hover"
           data-toggle="table"
           data-toolbar="#toolbar"
           data-search="true"
           data-show-columns="true"
           data-show-export="true"
           data-export-types="['json', 'xml', 'csv', 'txt', 'sql', 'excel', 'pdf']"
           data-pagination="true"
           data-page-size="25">
        <thead>
            <tr>
                <th data-sortable="true"><?= lang('Payments.receipt_number') ?></th>
                <th data-sortable="true"><?= lang('Customers.customer') ?></th>
                <th data-sortable="true"><?= lang('Payments.payment_date') ?></th>
                <th data-sortable="true" data-align="right"><?= lang('Payments.payment_amount') ?></th>
                <th data-sortable="true"><?= lang('Payments.payment_method') ?></th>
                <th data-sortable="true"><?= lang('Payments.status') ?></th>
                <th data-sortable="true"><?= lang('Payments.invoice_reference') ?></th>
                <th data-sortable="true"><?= lang('Payments.transaction_reference') ?></th>
                <th><?= lang('Payments.actions') ?></th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($receipts as $receipt) : ?>
                <?php
                $st      = (string) ($receipt['status'] ?? '');
                $stClass = in_array($st, ['confirmed', 'completed', 'paid'], true)
                    ? 'label-success'
                    : (in_array($st, ['reversed', 'refunded', 'void', 'cancelled'], true) ? 'label-danger' : 'label-warning');
                ?>
                <tr>
                    <td><code><?= esc($receipt['receipt_number']) ?></code></td>
                    <td><strong><?= esc($receipt['customer_name'] ?? '-') ?></strong></td>
                    <td><?= esc(! empty($receipt['payment_date']) ? to_date(strtotime((string) $receipt['payment_date'])) : '-') ?></td>
                    <td><?= esc(to_currency($receipt['payment_amount'])) ?></td>
                    <td><?= esc($receipt['payment_method']) ?></td>
                    <td><span class="label <?= esc($stClass) ?>"><?= esc(ucfirst($st)) ?></span></td>
                    <td><?= esc($receipt['invoice_reference'] ?: '-') ?></td>
                    <td><?= esc($receipt['transaction_reference'] ?: '-') ?></td>
                    <td style="white-space:nowrap;">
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

<?= view('partial/footer') ?>
