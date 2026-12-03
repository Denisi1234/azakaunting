<?php

use App\Libraries\AzaIcons;
use App\Libraries\EnterpriseDocumentBuilder;

/**
 * @var object $debitNote
 * @var array  $actions
 */
$doc = EnterpriseDocumentBuilder::fromDebitNote($debitNote, $config ?? null);

ob_start();
?>
<a class="btn btn-default btn-sm" href="<?= site_url('debit_notes/pdf/' . $debitNote->debit_note_id) ?>" target="_blank">
    <?= AzaIcons::ui('download', 14) ?> PDF
</a>
<a class="btn btn-default btn-sm" href="<?= site_url('debit_notes/sendPdf/' . $debitNote->debit_note_id) ?>">
    <?= AzaIcons::ui('mail', 14) ?> <?= lang('DebitNotes.email_debit_note') ?>
</a>
<?php
$actionsHtml = ob_get_clean();

ob_start();
?>
<a class="btn btn-default btn-sm" href="<?= site_url('debit_notes/sendPdf/' . $debitNote->debit_note_id) ?>">
    <?= AzaIcons::ui('mail', 14) ?> <?= lang('DebitNotes.email_debit_note') ?>
</a>
<?php if (in_array('approve', $actions ?? [], true)) : ?>
    <a class="btn btn-primary btn-sm" href="<?= site_url('debit_notes/approve/' . $debitNote->debit_note_id) ?>">
        <?= AzaIcons::ui('check', 14) ?> <?= lang('DebitNotes.approve') ?>
    </a>
<?php endif; ?>
<?php if (in_array('issue', $actions ?? [], true)) : ?>
    <a class="btn btn-primary btn-sm" href="<?= site_url('debit_notes/issue/' . $debitNote->debit_note_id) ?>">
        <?= AzaIcons::ui('mail', 14) ?> <?= lang('DebitNotes.issue') ?>
    </a>
<?php endif; ?>
<?php if (in_array('settle', $actions ?? [], true)) : ?>
    <a class="btn btn-default btn-sm" href="<?= site_url('debit_notes/settle/' . $debitNote->debit_note_id) ?>">
        <?= AzaIcons::ui('check', 14) ?> <?= lang('DebitNotes.settle') ?>
    </a>
<?php endif; ?>
<?php if (in_array('reject', $actions ?? [], true)) : ?>
    <a class="btn btn-default btn-sm text-danger" href="<?= site_url('debit_notes/reject/' . $debitNote->debit_note_id) ?>">
        <?= AzaIcons::ui('x', 14) ?> <?= lang('DebitNotes.reject') ?>
    </a>
<?php endif; ?>
<?php if (in_array('edit', $actions ?? [], true)) : ?>
    <a class="btn btn-default btn-sm" href="<?= site_url('debit_notes/edit/' . $debitNote->debit_note_id) ?>">
        <?= AzaIcons::ui('edit', 14) ?> <?= lang('Common.edit') ?>
    </a>
<?php endif; ?>
<?php if (in_array('cancel', $actions ?? [], true)) : ?>
    <a class="btn btn-default btn-sm text-danger" href="<?= site_url('debit_notes/cancel/' . $debitNote->debit_note_id) ?>" onclick="return confirm('<?= esc(lang('Common.confirm_delete'), 'js') ?>')">
        <?= AzaIcons::ui('trash', 14) ?> <?= lang('Common.cancel') ?>
    </a>
<?php endif; ?>
<?php if (! empty($debitNote->supporting_documents)) : ?>
    <a href="<?= base_url('uploads/debit_notes/' . esc($debitNote->supporting_documents, 'url')) ?>" target="_blank" class="btn btn-default btn-sm">
        <?= AzaIcons::ui('file-text', 14) ?> <?= lang('DebitNotes.supporting_documents') ?>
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
    'pdfUrl'             => site_url('debit_notes/pdf/' . $debitNote->debit_note_id),
    'backUrl'            => site_url('debit_notes'),
    'backLabel'          => 'Debit Notes',
    'tableId'            => 'debit_note_items_table',
    'exportFileName'     => $debitNote->debit_note_number ?: 'debit_note',
]) ?>

<?= view('partial/footer') ?>
