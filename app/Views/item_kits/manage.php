<?php
/**
 * @var string $controller_name
 * @var string $table_headers
 * @var array  $config
 */
use App\Libraries\AzaIcons;

?>

<?= view('partial/header') ?>

<script type="text/javascript">
    $(document).ready(function() {
        <?= view('partial/bootstrap_tables_locale') ?>

        table_support.init({
            resource: '<?= esc($controller_name) ?>',
            headers: <?= $table_headers ?>,
            pageSize: <?= $config['lines_per_page'] ?>,
            uniqueId: 'item_kit_id'
        });

        $('#generate_barcodes').click(function() {
            window.open(
                'index.php/item_kits/generateBarcodes/' + table_support.selected_ids().join(':'),
                '_blank' // <- This is what makes it open in a new window.
            );
        });
    });
</script>

<div class="aza-inv-shell aza-fullbleed">
    <div id="title_bar" class="aza-inv-cp print_hide">
        <div class="aza-inv-cp-left">
            <button type="button" class="btn btn-primary btn-sm modal-dlg" data-btn-submit="<?= lang('Common.submit') ?>" data-href="<?= esc("{$controller_name}/view") ?>" title="<?= lang(ucfirst($controller_name) . '.new') ?>">
                <?= AzaIcons::ui('plus', 14) ?> <?= esc(lang(ucfirst($controller_name) . '.new')) ?>
            </button>
            <div class="aza-inv-breadcrumb aza-inv-d-only">
                <a href="<?= site_url('items/overview') ?>" class="aza-inv-breadcrumb-parent">Inventory</a>
                <span class="aza-inv-breadcrumb-curr">Bundles</span>
            </div>
        </div>
        <div class="aza-inv-cp-right">
            <a href="<?= site_url('items') ?>" class="btn btn-default btn-sm">Products</a>
        </div>
    </div>

    <div class="aza-inv-canvas" style="padding: 16px;">
        <div class="aza-inv-sheet" style="max-width: 1280px; margin: 0 auto; padding: 16px 18px;">
            <div id="toolbar" style="margin-bottom: 10px;">
                <div class="pull-left btn-toolbar" style="display: flex; gap: 8px; flex-wrap: wrap;">
                    <button id="delete" class="btn btn-default btn-sm">
                        <?= AzaIcons::ui('trash', 14) ?> <?= esc(lang('Common.delete')) ?>
                    </button>

                    <button id="generate_barcodes" class="btn btn-default btn-sm" data-href="<?= esc("{$controller_name}/generateBarcodes") ?>">
                        <?= AzaIcons::ui('barcode', 14) ?> <?= esc(lang('Items.generate_barcodes')) ?>
                    </button>
                </div>
            </div>

            <div id="table_holder" class="table-responsive">
                <table id="table"></table>
            </div>
        </div>
    </div>
</div>

<?= view('partial/footer') ?>
