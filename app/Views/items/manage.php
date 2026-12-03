<?php
/**
 * @var string      $controller_name
 * @var string      $table_headers
 * @var array       $filters
 * @var array       $stock_locations
 * @var int         $stock_location
 * @var array       $config
 * @var string|null $start_date
 * @var string|null $end_date
 * @var array       $selected_filters
 */

use App\Libraries\AzaIcons;
use App\Models\Employee;

?>

<?= view('partial/header') ?>

<style>
body.aza-body .aza-product-list #title_bar {
    position: relative;
    top: auto;
    justify-content: flex-start;
    gap: 8px 16px;
}
body.aza-body .aza-product-list #title_bar .aza-title-heading {
    display: block;
    margin: 0;
    font-size: 20px;
}
.aza-product-list .aza-inv-cp-right { margin-inline-start: auto; }
.aza-product-list .aza-inv-sheet { min-width: 0; padding: 0; }
.aza-product-list #daterangepicker { width: 22ch; max-width: 100%; }
body.aza-body .aza-product-list .fixed-table-toolbar .bs-bars {
    order: 1;
    flex: 0 0 100%;
}
.aza-product-list .fixed-table-body { overflow-x: auto; }
.aza-product-list #table th .th-inner { white-space: normal; }
@media (max-width: 767px) {
    .aza-product-list .aza-inv-cp-right { margin-inline-start: 0; }
}
</style>


<script type="text/javascript">
    $(document).ready(function() {
        $('#generate_barcodes').click(function() {
            window.open(
                'index.php/items/generateBarcodes/' + table_support.selected_ids().join(':'),
                '_blank'
            );
        });

        $('#filters').on('hidden.bs.select', function(e) {
            table_support.refresh();
        });

        if ($('#stock_location').length) {
            $('#stock_location').on('change', function() {
                table_support.refresh();
            });
        }

        // Load the preset daterange picker
        <?= view('partial/daterangepicker') ?>

        $("#daterangepicker").on('apply.daterangepicker', function(ev, picker) {
            table_support.refresh();
        });

        // Set the beginning of time as starting date
        $('#daterangepicker').data('daterangepicker').setStartDate("<?= date($config['dateformat'], mktime(0, 0, 0, 01, 01, 2010)) ?>");
        // Update the hidden inputs with the selected dates before submitting the search data
        start_date = "<?= date('Y-m-d', mktime(0, 0, 0, 01, 01, 2010)) ?>";

        // Override dates from server if provided
        <?php if (isset($start_date) && $start_date): ?>
        start_date = "<?= esc($start_date) ?>";
        <?php endif; ?>
        <?php if (isset($end_date) && $end_date): ?>
        end_date = "<?= esc($end_date) ?>";
        <?php endif; ?>

        <?= view('partial/bootstrap_tables_locale');
$employee = model(Employee::class);
?>

        table_support.init({
            employee_id: <?= $employee->get_logged_in_employee_info()->person_id ?>,
            resource: '<?= esc($controller_name) ?>',
            headers: <?= $table_headers ?>,
            pageSize: <?= $config['lines_per_page'] ?>,
            uniqueId: 'items.item_id',
            queryParams: function() {
                return $.extend(arguments[0], {
                    "start_date": start_date,
                    "end_date": end_date,
                    "stock_location": $("#stock_location").val(),
                    "filters": $("#filters").val(),
                    "stock_type": new URLSearchParams(window.location.search).get('stock_type') || '',
                    "item_type": new URLSearchParams(window.location.search).get('item_type') || ''
                });
            },
            onLoadSuccess: function(response) {
                $('a.rollover').imgPreview({
                    imgCSS: {
                        width: 200
                    },
                    distanceFromCursor: {
                        top: 10,
                        left: -210
                    }
                })
            }
        });
    });
</script>

<?= view('partial/table_filter_persistence', ['additional_params' => ['stock_location']]) ?>

<?php
$stockTypeParam = service('request')->getGet('stock_type');
$itemTypeParam  = service('request')->getGet('item_type');
$invTitle       = $itemTypeParam === '1' ? 'Services' : ($stockTypeParam === '1' ? 'Non-Inventory' : 'Products');
?>
<div class="aza-inv-shell aza-fullbleed aza-product-list">
    <div id="title_bar" class="aza-inv-cp print_hide">
        <h1 class="aza-title-heading"><?= esc($invTitle) ?></h1>
        <div class="aza-inv-cp-left">
            <button type="button" class="btn btn-primary btn-sm modal-dlg" data-btn-new="<?= lang('Common.new') ?>" data-btn-submit="<?= lang('Common.submit') ?>" data-href="<?= "{$controller_name}/view" ?>" title="<?= lang(ucfirst($controller_name) . '.new') ?>">
                <?= AzaIcons::ui('plus', 14) ?> <?= esc(lang(ucfirst($controller_name) . '.new')) ?>
            </button>
        </div>
        <div class="aza-inv-cp-right">
            <a href="<?= site_url('inventory') ?>" class="btn btn-default btn-sm aza-inv-d-only">Overview</a>
            <a href="<?= site_url('item_kits') ?>" class="btn btn-default btn-sm aza-inv-d-only">Bundles</a>
            <a href="<?= site_url('reports/inventory_low') ?>" class="btn btn-default btn-sm aza-inv-d-only">
                <?= AzaIcons::ui('bar-chart', 14) ?> <?= esc(lang('Reports.inventory_low')) ?>
            </a>
            <a href="<?= site_url('receivings') ?>" class="btn btn-default btn-sm aza-inv-d-only">
                <?= AzaIcons::ui('truck', 14) ?> <?= esc(lang('Module.receivings')) ?>
            </a>
            <button type="button" class="btn btn-default btn-sm modal-dlg" data-btn-submit="<?= lang('Common.submit') ?>" data-href="<?= "{$controller_name}/csvImport" ?>" title="<?= lang('Items.import_items_csv') ?>">
                <?= AzaIcons::ui('upload', 14) ?> <?= esc(lang('Common.import_csv')) ?>
            </button>
        </div>
    </div>

    <div class="aza-inv-canvas" style="padding: 16px;">
        <div class="aza-inv-sheet">
            <div id="toolbar">
                <div class="pull-left form-inline" role="toolbar" style="display: flex; flex-wrap: wrap; gap: 8px; align-items: center;">
                    <button id="delete" class="btn btn-default btn-sm print_hide">
                        <?= AzaIcons::ui('trash', 14) ?> <?= esc(lang('Common.delete')) ?>
                    </button>
                    <button id="bulk_edit" class="btn btn-default btn-sm modal-dlg print_hide" data-btn-submit="<?= lang('Common.submit') ?>" data-href="<?= 'items/bulkEdit' ?>" title="<?= lang('Items.edit_multiple_items') ?>">
                        <?= AzaIcons::ui('edit', 14) ?> <?= esc(lang('Items.bulk_edit')) ?>
                    </button>
                    <button id="generate_barcodes" class="btn btn-default btn-sm print_hide" data-href="<?= "{$controller_name}/generateBarcodes" ?>" title="<?= lang('Items.generate_barcodes') ?>">
                        <?= AzaIcons::ui('barcode', 14) ?> <?= esc(lang('Items.generate_barcodes')) ?>
                    </button>
                    <?= form_input(['name' => 'daterangepicker', 'class' => 'form-control input-sm', 'id' => 'daterangepicker']) ?>
                    <?= form_multiselect('filters[]', $filters, $selected_filters ?? [], [
                        'id'                        => 'filters',
                        'class'                     => 'selectpicker show-menu-arrow',
                        'data-none-selected-text'   => lang('Common.none_selected_text'),
                        'data-selected-text-format' => 'count > 1',
                        'data-style'                => 'btn-default btn-sm',
                        'data-width'                => 'fit',
                    ]) ?>
                    <?php
                    if (count($stock_locations) > 1) {
                        echo form_dropdown(
                            'stock_location',
                            $stock_locations,
                            $stock_location,
                            [
                                'id'         => 'stock_location',
                                'class'      => 'selectpicker show-menu-arrow',
                                'data-style' => 'btn-default btn-sm',
                                'data-width' => 'fit',
                            ],
                        );
                    }
?>
                </div>
            </div>

            <div id="table_holder">
                <table id="table"></table>
            </div>
        </div>
    </div>
</div>

<?= view('partial/footer') ?>
