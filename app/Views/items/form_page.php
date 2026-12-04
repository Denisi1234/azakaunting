<?= view('partial/header') ?>
<?= view('inventory/_odoo_shell') ?>

<?php
$isNew = empty($item_info->item_id) || (int) $item_info->item_id <= 0;
$canDelete = ! $isNew && ! $item_info->deleted;
$pageTitle = $isNew ? 'New' : (string) ($item_info->name ?: 'Product');
$actions = '<button type="button" id="oProductSaveBtn" class="btn btn-odoo-primary btn-sm">Save</button>'
    . '<a href="' . esc(site_url('inventory/products'), 'attr') . '" class="btn btn-odoo-secondary btn-sm">Discard</a>';

if ($canDelete) {
    $actions .= '<button type="submit" form="oProductDeleteForm" class="btn btn-danger btn-sm">'
        . esc(lang('Common.delete')) . '</button>';
}
?>

<div class="o-inv-shell aza-fullbleed">
    <?= view('inventory/_control_panel', [
        'cpTitle'        => $pageTitle,
        'cpParentLabel'  => 'Products',
        'cpParentUrl'    => site_url('inventory/products'),
        'cpNewUrl'       => $isNew ? null : site_url('items/view/-1'),
        'cpExtraActions' => $actions,
        'cpCount'        => -1,
        'cpShowSearch'   => false,
    ]) ?>

    <?php if ($canDelete): ?>
        <?= form_open('items/delete', [
            'id'                  => 'oProductDeleteForm',
            'onsubmit'            => 'return window.confirm(this.dataset.confirmDelete);',
            'data-confirm-delete' => lang('Items.confirm_delete') . ' Stock quantities will be reset to zero.',
        ], [
            'ids[]'              => (string) $item_info->item_id,
            'return_to_products' => '1',
        ]) ?>
        <?= form_close() ?>
    <?php endif; ?>

    <div class="o-canvas">
        <div class="o-item-form-sheet">
            <?= view('items/form') ?>
            <div style="margin-top:16px; padding-top:14px; border-top:1px solid #dee2e6; display:flex; gap:8px; flex-wrap:wrap;">
                <button type="button" class="btn btn-odoo-primary btn-sm o-product-save-trigger">Save</button>
                <a href="<?= site_url('inventory/products') ?>" class="btn btn-odoo-secondary btn-sm">Discard</a>
            </div>
        </div>
    </div>
</div>

<style>
.o-item-form-sheet {
    max-width: 1140px;
    margin: 0 auto;
    background: #ffffff;
    border: 1px solid #dee2e6;
    border-radius: 6px;
    padding: 20px 24px;
}
.o-item-form-sheet #required_fields_message {
    font-size: 12px;
    color: #6c757d;
    margin-bottom: 12px;
}
.o-item-form-sheet .form-group {
    margin-bottom: 12px;
}
@media (max-width: 767px) {
    .o-item-form-sheet {
        padding: 14px 12px;
        border-radius: 0;
        border-left: 0;
        border-right: 0;
    }
    .o-item-form-sheet .form-horizontal [class*="col-xs-"] {
        width: 100%;
        float: none;
        text-align: left;
    }
    .o-item-form-sheet .form-horizontal .control-label {
        margin-bottom: 4px;
    }
}
</style>

<script>
window.dialog_support = $.extend(window.dialog_support || {}, {
    clicked_id: function () { return 'submit'; },
    hide: function () {}
});
window.table_support = $.extend(window.table_support || {}, {
    handle_submit: function (resource, response) {
        if (response && response.message) {
            $.notify({ message: response.message }, { type: response.success ? 'success' : 'danger' });
        }
        if (response && response.success) {
            window.location.href = "<?= site_url('inventory/products') ?>";
        }
    }
});
$(document).ready(function () {
    $('#oProductSaveBtn, .o-product-save-trigger').on('click', function () {
        $('#item_form').submit();
    });
});
</script>

<?= view('partial/footer') ?>
