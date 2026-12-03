<?php

use App\Libraries\AzaIcons;
use App\Libraries\EnterpriseDocumentBuilder;

/**
 * @var object $receipt
 * @var array  $actions
 */
$doc = EnterpriseDocumentBuilder::fromPaymentReceipt($receipt, $config ?? null);

ob_start();
?>
<a class="btn btn-default btn-sm" href="<?= site_url('payment_receipts/pdf/' . $receipt->receipt_id) ?>" target="_blank">
    <?= AzaIcons::ui('download', 14) ?> PDF
</a>
<a class="btn btn-default btn-sm" href="<?= site_url('payment_receipts/sendPdf/' . $receipt->receipt_id) ?>">
    <?= AzaIcons::ui('mail', 14) ?> <?= lang('Payments.email_receipt') ?>
</a>
<?php
$actionsHtml = ob_get_clean();

ob_start();
?>
<a class="btn btn-default btn-sm" href="<?= site_url('payment_receipts/sendPdf/' . $receipt->receipt_id) ?>">
    <?= AzaIcons::ui('mail', 14) ?> <?= lang('Payments.email_receipt') ?>
</a>
<?php if (in_array('allocate_payment', $actions ?? [], true)) : ?>
    <a class="btn btn-primary btn-sm" href="<?= site_url('payment_receipts/allocate/' . $receipt->receipt_id) ?>">
        <?= AzaIcons::ui('refresh', 14) ?> <?= lang('Payments.allocate_payment') ?>
    </a>
<?php endif; ?>
<?php if (in_array('refund', $actions ?? [], true)) : ?>
    <a class="btn btn-default btn-sm" href="<?= site_url('payment_receipts/refund/' . $receipt->receipt_id) ?>">
        <?= AzaIcons::ui('upload', 14) ?> <?= lang('Payments.refund') ?>
    </a>
<?php endif; ?>
<?php if (in_array('reverse', $actions ?? [], true)) : ?>
    <a class="btn btn-default btn-sm text-danger" href="<?= site_url('payment_receipts/reverse/' . $receipt->receipt_id) ?>">
        <?= AzaIcons::ui('x', 14) ?> <?= lang('Payments.reverse') ?>
    </a>
<?php endif; ?>
<?php if (in_array('edit', $actions ?? [], true)) : ?>
    <a class="btn btn-default btn-sm" href="<?= site_url('payment_receipts/edit/' . $receipt->receipt_id) ?>">
        <?= AzaIcons::ui('edit', 14) ?> <?= lang('Common.edit') ?>
    </a>
<?php endif; ?>
<?php if (in_array('delete', $actions ?? [], true)) : ?>
    <a class="btn btn-default btn-sm text-danger" href="<?= site_url('payment_receipts/delete/' . $receipt->receipt_id) ?>" onclick="return confirm('<?= esc(lang('Common.confirm_delete'), 'js') ?>')">
        <?= AzaIcons::ui('trash', 14) ?> <?= lang('Common.delete') ?>
    </a>
<?php endif; ?>
<?php if (! empty($receipt->attachment)) : ?>
    <a href="<?= base_url('uploads/payment_receipts/' . esc($receipt->attachment, 'url')) ?>" target="_blank" class="btn btn-default btn-sm">
        <?= AzaIcons::ui('file-text', 14) ?> <?= lang('Payments.attachment') ?>
    </a>
<?php endif; ?>
<?php
$sidebarActionsHtml = ob_get_clean();
?>

<?= view('partial/header') ?>
<?= view('partial/doc_templates/bootstrap_document', [
    'doc'                => $doc,
    'actionsHtml'        => $actionsHtml,
    'sidebarActionsHtml' => $sidebarActionsHtml,
    'pdfUrl'             => site_url('payment_receipts/pdf/' . $receipt->receipt_id),
    'backUrl'            => site_url('payment_receipts'),
    'backLabel'          => 'Receipts',
    'tableId'            => 'payment_receipt_items_table',
    'exportFileName'     => $receipt->receipt_number ?: 'payment_receipt',
]) ?>

<?= view('partial/footer') ?>
