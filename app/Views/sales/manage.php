<?php

use App\Libraries\AzaIcons;

/**
 * @var string      $controller_name
 * @var string      $table_headers
 * @var array       $filters
 * @var array       $selected_filters
 * @var array       $config
 * @var string|null $start_date
 * @var string|null $end_date
 */
?>

<?= view('partial/header') ?>

<script type="text/javascript">
    $(document).ready(function() {
        // When any filter is clicked and the dropdown window is closed
        $('#filters').on('hidden.bs.select', function(e) {
            table_support.refresh();
        });

        // Load the preset datarange picker
        <?= view('partial/daterangepicker') ?>

        $("#daterangepicker").on('apply.daterangepicker', function(ev, picker) {
            table_support.refresh();
        });

        <?= view('partial/bootstrap_tables_locale') ?>

        // Override dates from server if provided
        <?php if (isset($start_date) && $start_date): ?>
        start_date = "<?= esc($start_date) ?>";
        <?php endif; ?>
        <?php if (isset($end_date) && $end_date): ?>
        end_date = "<?= esc($end_date) ?>";
        <?php endif; ?>
        <?php if (! empty($start_date) && ! empty($end_date)): ?>
        if ($('#daterangepicker').data('daterangepicker')) {
            $('#daterangepicker').data('daterangepicker').setStartDate(moment(start_date, 'YYYY-MM-DD'));
            $('#daterangepicker').data('daterangepicker').setEndDate(moment(end_date, 'YYYY-MM-DD'));
        }
        <?php endif; ?>

        table_support.query_params = function() {
            return {
                "start_date": start_date,
                "end_date": end_date,
                "filters": $("#filters").val()
            }
        };

        table_support.init({
            resource: '<?= esc($controller_name) ?>',
            headers: <?= $table_headers ?>,
            pageSize: <?= $config['lines_per_page'] ?>,
            uniqueId: 'sale_id',
            onLoadSuccess: function(response) {
                $("#table a[href*='sales/edit']").removeClass('modal-dlg');
                if ($("#table tbody tr").length > 1) {
                    $("#payment_summary").html(response.payment_summary);
                    $("#table tbody tr:last td:first").html("");
                    $("#table tbody tr:last").css('font-weight', 'bold');
                }
            },
            queryParams: function() {
                return $.extend(arguments[0], table_support.query_params());
            },
            columns: {
                'invoice': {
                    align: 'center'
                }
            }
        });
     });
</script>

<?= view('partial/table_filter_persistence') ?>

<?= view('partial/print_receipt', ['print_after_sale' => false, 'selected_printer' => 'takings_printer']) ?>

<div class="aza-sales-shell aza-fullbleed">
    <div id="title_bar" class="aza-sales-cp print_hide">
        <div class="aza-sales-cp-left">
            <a href="<?= site_url('sales_terminal') ?>" class="btn btn-primary btn-sm">Sales Terminal</a>
            <div class="aza-sales-breadcrumb aza-sales-d-only">
                <a href="<?= site_url('sales/orders?view=orders') ?>" class="aza-sales-breadcrumb-parent">Orders</a>
                <span class="aza-sales-breadcrumb-curr"><?= esc(lang('Sales.takings')) ?></span>
            </div>
        </div>
        <div class="aza-sales-cp-right">
            <a href="<?= site_url('sales/orders?view=quotations') ?>" class="btn btn-default btn-sm aza-sales-d-only">Quotations</a>
            <a href="<?= site_url('sales_terminal/dashboard') ?>" class="btn btn-default btn-sm aza-sales-d-only">POS Dashboard</a>
            <button type="button" onclick="printdoc()" class="btn btn-default btn-sm">
                <?= AzaIcons::ui('printer', 14) ?>
                <span><?= esc(lang('Common.print')) ?></span>
            </button>
        </div>
    </div>

    <div class="aza-doc-canvas" style="padding: 16px;">
        <div class="aza-doc-sheet" style="max-width: 1280px; margin: 0 auto; padding: 16px 18px;">
            <div id="toolbar" style="margin-bottom: 10px;">
                <div class="pull-left form-inline" role="toolbar" style="display: flex; flex-wrap: wrap; gap: 8px; align-items: center;">
                    <button id="delete" class="btn btn-default btn-sm print_hide">
                        <?= AzaIcons::ui('trash', 14) ?> <?= esc(lang('Common.delete')) ?>
                    </button>

                    <?= form_input(['name' => 'daterangepicker', 'class' => 'form-control input-sm', 'id' => 'daterangepicker']) ?>
                    <?= form_multiselect('filters[]', $filters, $selected_filters, [
                        'id'                        => 'filters',
                        'data-none-selected-text'   => lang('Common.none_selected_text'),
                        'class'                     => 'selectpicker show-menu-arrow',
                        'data-selected-text-format' => 'count > 1',
                        'data-style'                => 'btn-default btn-sm',
                        'data-width'                => 'fit',
                    ]) ?>
                </div>
            </div>

            <div id="table_holder" class="table-responsive">
                <table id="table"></table>
            </div>

            <div id="payment_summary" style="margin-top: 12px; padding-top: 10px; border-top: 1px solid var(--aza-border);"></div>
        </div>
    </div>
</div>

<?= view('partial/footer') ?>
