<?php

use App\Libraries\EnterpriseDocumentBuilder;

/**
 * @var object $debitNote
 * @var array  $actions
 */
$doc = EnterpriseDocumentBuilder::fromDebitNote($debitNote, $config ?? null);
ob_start();
?>
<a class="btn btn-default btn-sm" href="<?= site_url('debit_notes/pdf/' . $debitNote->debit_note_id) ?>" target="_blank"><span class="glyphicon glyphicon-download-alt"></span> PDF</a>
<a class="btn btn-info btn-sm" href="<?= site_url('debit_notes/sendPdf/' . $debitNote->debit_note_id) ?>"><span class="glyphicon glyphicon-envelope"></span> <?= lang('DebitNotes.email_debit_note') ?></a>
<a class="btn btn-default btn-sm" href="<?= site_url('debit_notes') ?>"><span class="glyphicon glyphicon-arrow-left"></span> <?= lang('Common.back') ?></a>
<?php $actionsHtml = ob_get_clean(); ?>

<?= view('partial/header') ?>
<?= view('partial/doc_templates/bootstrap_document', [
    'doc'            => $doc,
    'actionsHtml'    => $actionsHtml,
    'tableId'        => 'debit_note_items_table',
    'exportFileName' => $debitNote->debit_note_number ?: 'debit_note',
]) ?>

<div class="print_hide" style="margin-top: 15px;">
    <div class="panel panel-default">
        <div class="panel-heading">
            <h4 class="panel-title"><strong><?= lang('DebitNotes.actions') ?></strong></h4>
        </div>
        <div class="panel-body">
            <div class="btn-group">
                <button type="button" class="btn btn-default" onclick="window.print()">
                    <span class="glyphicon glyphicon-print"></span> <?= lang('DebitNotes.print_debit_note') ?>
                </button>
                <a class="btn btn-default" href="<?= site_url('debit_notes/sendPdf/' . $debitNote->debit_note_id) ?>">
                    <span class="glyphicon glyphicon-envelope"></span> <?= lang('DebitNotes.email_debit_note') ?>
                </a>
                <?php if (in_array('approve', $actions ?? [], true)) : ?>
                    <a class="btn btn-success" href="<?= site_url('debit_notes/approve/' . $debitNote->debit_note_id) ?>">
                        <span class="glyphicon glyphicon-ok"></span> <?= lang('DebitNotes.approve') ?>
                    </a>
                <?php endif; ?>
                <?php if (in_array('reject', $actions ?? [], true)) : ?>
                    <a class="btn btn-warning" href="<?= site_url('debit_notes/reject/' . $debitNote->debit_note_id) ?>">
                        <span class="glyphicon glyphicon-remove"></span> <?= lang('DebitNotes.reject') ?>
                    </a>
                <?php endif; ?>
                <?php if (in_array('issue', $actions ?? [], true)) : ?>
                    <a class="btn btn-primary" href="<?= site_url('debit_notes/issue/' . $debitNote->debit_note_id) ?>">
                        <span class="glyphicon glyphicon-send"></span> <?= lang('DebitNotes.issue') ?>
                    </a>
                <?php endif; ?>
                <?php if (in_array('settle', $actions ?? [], true)) : ?>
                    <a class="btn btn-info" href="<?= site_url('debit_notes/settle/' . $debitNote->debit_note_id) ?>">
                        <span class="glyphicon glyphicon-check"></span> <?= lang('DebitNotes.settle') ?>
                    </a>
                <?php endif; ?>
                <?php if (in_array('cancel', $actions ?? [], true)) : ?>
                    <a class="btn btn-danger" href="<?= site_url('debit_notes/cancel/' . $debitNote->debit_note_id) ?>" onclick="return confirm('<?= esc(lang('Common.confirm_delete'), 'js') ?>')">
                        <span class="glyphicon glyphicon-trash"></span> <?= lang('Common.cancel') ?>
                    </a>
                <?php endif; ?>
                <?php if (in_array('edit', $actions ?? [], true)) : ?>
                    <a class="btn btn-default" href="<?= site_url('debit_notes/edit/' . $debitNote->debit_note_id) ?>">
                        <span class="glyphicon glyphicon-edit"></span> <?= lang('Common.edit') ?>
                    </a>
                <?php endif; ?>
            </div>
            <?php if (! empty($debitNote->supporting_documents)) : ?>
                <div style="margin-top:10px;">
                    <strong><?= lang('DebitNotes.supporting_documents') ?>:</strong>
                    <a href="<?= base_url('uploads/debit_notes/' . esc($debitNote->supporting_documents, 'url')) ?>" target="_blank" class="btn btn-xs btn-default"><?= lang('Common.view') ?></a>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<?= view('partial/footer') ?>
