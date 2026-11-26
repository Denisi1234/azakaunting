<?php

use App\Libraries\EnterpriseDocumentBuilder;

/**
 * @var object $receipt
 * @var array  $actions
 */
$doc = EnterpriseDocumentBuilder::fromPaymentReceipt($receipt, $config ?? null);
ob_start();
?>
<a class="btn btn-default btn-sm" href="<?= site_url('payment_receipts/pdf/' . $receipt->receipt_id) ?>" target="_blank"><span class="glyphicon glyphicon-download-alt"></span> PDF</a>
<a class="btn btn-info btn-sm" href="<?= site_url('payment_receipts/sendPdf/' . $receipt->receipt_id) ?>"><span class="glyphicon glyphicon-envelope"></span> <?= lang('Payments.email_receipt') ?></a>
<a class="btn btn-default btn-sm" href="<?= site_url('payment_receipts') ?>"><span class="glyphicon glyphicon-arrow-left"></span> <?= lang('Common.back') ?></a>
<?php $actionsHtml = ob_get_clean(); ?>

<?= view('partial/header') ?>
<?= view('partial/doc_templates/bootstrap_document', [
    'doc'            => $doc,
    'actionsHtml'    => $actionsHtml,
    'tableId'        => 'payment_receipt_items_table',
    'exportFileName' => $receipt->receipt_number ?: 'payment_receipt',
]) ?>

<div class="print_hide" style="margin-top: 15px;">
    <div class="panel panel-default">
        <div class="panel-heading">
            <h4 class="panel-title"><strong><?= lang('Payments.actions') ?></strong></h4>
        </div>
        <div class="panel-body">
            <div class="btn-group">
                <button type="button" class="btn btn-default" onclick="window.print()">
                    <span class="glyphicon glyphicon-print"></span> <?= lang('Payments.print_receipt') ?>
                </button>
                <a class="btn btn-default" href="<?= site_url('payment_receipts/sendPdf/' . $receipt->receipt_id) ?>">
                    <span class="glyphicon glyphicon-envelope"></span> <?= lang('Payments.email_receipt') ?>
                </a>
                <?php if (in_array('allocate_payment', $actions ?? [], true)) : ?>
                    <a class="btn btn-primary" href="<?= site_url('payment_receipts/allocate/' . $receipt->receipt_id) ?>">
                        <span class="glyphicon glyphicon-transfer"></span> <?= lang('Payments.allocate_payment') ?>
                    </a>
                <?php endif; ?>
                <?php if (in_array('refund', $actions ?? [], true)) : ?>
                    <a class="btn btn-warning" href="<?= site_url('payment_receipts/refund/' . $receipt->receipt_id) ?>">
                        <span class="glyphicon glyphicon-upload"></span> <?= lang('Payments.refund') ?>
                    </a>
                <?php endif; ?>
                <?php if (in_array('reverse', $actions ?? [], true)) : ?>
                    <a class="btn btn-danger" href="<?= site_url('payment_receipts/reverse/' . $receipt->receipt_id) ?>">
                        <span class="glyphicon glyphicon-repeat"></span> <?= lang('Payments.reverse') ?>
                    </a>
                <?php endif; ?>
                <?php if (in_array('edit', $actions ?? [], true)) : ?>
                    <a class="btn btn-default" href="<?= site_url('payment_receipts/edit/' . $receipt->receipt_id) ?>">
                        <span class="glyphicon glyphicon-edit"></span> <?= lang('Common.edit') ?>
                    </a>
                <?php endif; ?>
                <?php if (in_array('delete', $actions ?? [], true)) : ?>
                    <a class="btn btn-danger" href="<?= site_url('payment_receipts/delete/' . $receipt->receipt_id) ?>" onclick="return confirm('<?= esc(lang('Common.confirm_delete'), 'js') ?>')">
                        <span class="glyphicon glyphicon-trash"></span> <?= lang('Common.delete') ?>
                    </a>
                <?php endif; ?>
            </div>
            <?php if (! empty($receipt->attachment)) : ?>
                <div style="margin-top:10px;">
                    <strong><?= lang('Payments.attachment') ?>:</strong>
                    <a href="<?= base_url('uploads/payment_receipts/' . esc($receipt->attachment, 'url')) ?>" target="_blank" class="btn btn-xs btn-default"><?= lang('Common.view') ?></a>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<?= view('partial/footer') ?>
