<?php

use App\Libraries\DocumentTemplateHelper;

$families       = DocumentTemplateHelper::families();
$selectedFamily = $selected_document_template ?? DocumentTemplateHelper::getSelectedFamily();
$previewTypes = [
    'invoice'       => ['Invoice', 'INV-001', 'Office supplies', 'Amount due'],
    'quotation'     => ['Quotation', 'QT-001', 'Office supplies', 'Quoted total'],
    'delivery_note' => ['Delivery Note', 'DN-001', 'Office supplies', 'Quantity delivered'],
    'payslip'       => ['Payslip', 'PS-001', 'Basic salary', 'Net pay'],
];
$session = session();
?>
<?= form_open('config/saveDocumentTemplate', ['id' => 'document_template_form', 'class' => 'form-horizontal']) ?>
<div>
    <?php if ($message = $session->getFlashdata('document_template_success')): ?>
        <div class="alert alert-success" role="status"><?= esc($message) ?></div>
    <?php elseif ($message = $session->getFlashdata('document_template_error')): ?>
        <div class="alert alert-danger" role="alert"><?= esc($message) ?></div>
    <?php endif; ?>
    <fieldset>
        <div class="row" style="margin-bottom: 15px;">
            <div class="col-sm-6">
                <h4 style="margin-top: 0;">Company Document Template</h4>
                <p class="text-muted small">Choose one design family for all Invoices, Quotations, Delivery Notes, and Payslips.</p>
            </div>
            <div class="col-sm-6 text-right">
                <label class="small text-muted" for="doc_preview_type">Preview As:&nbsp;</label>
                <select id="doc_preview_type" class="form-control input-sm" style="display:inline-block; width:auto;">
                    <?php foreach ($previewTypes as $type => [$title]): ?>
                        <option value="<?= esc($type) ?>"><?= esc($title) ?></option>
                    <?php endforeach; ?>
                </select>
                <button type="submit" class="btn btn-primary btn-sm" style="margin-left: 8px;">Save Template</button>
            </div>
        </div>

        <div class="row">
            <?php foreach ($families as $id => $family): ?>
                <?php $isSelected = ($selectedFamily === $id); ?>
                <div class="col-md-6 col-lg-4" style="margin-bottom: 16px;">
                    <div class="panel <?= $isSelected ? 'panel-primary' : 'panel-default' ?> doc-family-card" data-family="<?= esc($id) ?>">
                        <div class="panel-heading" style="display:flex; justify-content:space-between; align-items:center;">
                            <label style="margin:0; cursor:pointer; font-weight:600;">
                                <input type="radio" name="document_template_family" value="<?= esc($id) ?>" <?= $isSelected ? 'checked' : '' ?>>
                                <?= esc($family['name']) ?>
                            </label>
                            <?php if ($isSelected): ?>
                                <span class="label label-success">Saved</span>
                            <?php endif; ?>
                        </div>
                        <div class="panel-body">
                            <p class="small text-muted" style="margin-bottom: 0;"><?= esc($family['subtitle']) ?></p>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </fieldset>
</div>
<?= form_close() ?>

<div class="panel panel-default">
    <div class="panel-heading">Sample document preview</div>
    <div class="panel-body" id="document_template_preview" style="overflow-x:auto; max-width:760px; margin:auto;">
        <?= view('partial/doc_templates/config_preview', ['family' => $selectedFamily, 'sample' => $previewTypes['invoice']]) ?>
    </div>
</div>
<?php foreach ($families as $id => $family): ?>
    <?php foreach ($previewTypes as $type => $sample): ?>
        <template id="document-preview-<?= esc($id . '-' . $type, 'attr') ?>">
            <?= view('partial/doc_templates/config_preview', ['family' => $id, 'sample' => $sample]) ?>
        </template>
    <?php endforeach; ?>
<?php endforeach; ?>

<script>
(function () {
    const form = document.getElementById('document_template_form');
    const selector = document.getElementById('doc_preview_type');
    const preview = document.getElementById('document_template_preview');

    form.addEventListener('change', function () {
        const family = form.elements.document_template_family.value;
        const sample = document.getElementById('document-preview-' + family + '-' + selector.value);
        if (sample) {
            preview.replaceChildren(sample.content.cloneNode(true));
        }
    });
})();
</script>
