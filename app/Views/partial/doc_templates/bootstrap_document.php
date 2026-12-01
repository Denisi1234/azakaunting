<?php

use App\Libraries\DocumentTemplateHelper;
?>
<?php if (empty($isTemplatePreview) && empty($hideDocumentToolbar)): ?>
    <div id="title_bar" class="btn-toolbar print_hide">
        <div class="pull-right">
            <?= $actionsHtml ?? '' ?>
            <button type="button" class="btn btn-info btn-sm" id="show_print_button" onclick="<?= ! empty($usePrintDoc) ? 'printdoc();' : 'window.print();' ?>">
                <span class="glyphicon glyphicon-print">&nbsp;</span><?= lang('Common.print') ?>
            </button>
        </div>
    </div>
<?php endif; ?>
<?= DocumentTemplateHelper::renderStyleTag() ?>
<?= view('partial/doc_templates/document', [
    'doc' => $doc,
    'documentFamily' => $documentFamily ?? null,
    'isTemplatePreview' => $isTemplatePreview ?? false,
    'isPdf' => false,
], ['saveData' => false]) ?>
