<?php
/**
 * @var array $stock_locations
 * @var array $item_count
 */
?>

<?= view('partial/header') ?>
<?= view('reports/_odoo_report_shell') ?>

<div class="o-inv-shell aza-fullbleed">
    <?= view('inventory/_control_panel', [
        'cpTitle'       => lang('Reports.report_input'),
        'cpParentLabel' => 'Reporting',
        'cpParentUrl'   => site_url('reports'),
        'cpCount'       => -1,
        'cpShowSearch'  => false,
    ]) ?>

    <div class="o-canvas">
        <div class="o-rep-sheet">
            <script type="text/javascript">
                if (window.dialog_support) { dialog_support.init("a.modal-dlg"); }
            </script>

            <?php
            if (isset($error)) {
                echo '<div class="alert alert-dismissible alert-danger">' . esc($error) . '</div>';
            }
?>

            <?= form_open('#', ['id' => 'item_form', 'enctype' => 'multipart/form-data', 'class' => 'form-horizontal']) ?>

    <div class="form-group form-group-sm">
        <?= form_label(lang('Reports.stock_location'), 'reports_stock_location_label', ['class' => 'control-label col-xs-2 text-danger required']) ?>
        <div id="report_stock_location" class="col-xs-3">
            <?= form_dropdown('stock_location', $stock_locations, 'all', 'id="location_id" class="form-control"') ?>
        </div>
    </div>

    <div class="form-group form-group-sm">
        <?= form_label(lang('Reports.item_count'), 'reports_item_count_label', ['class' => 'control-label col-xs-2 text-danger required']) ?>
        <div id="report_item_count" class="col-xs-3">
            <?= form_dropdown('item_count', $item_count, 'all', 'id="item_count" class="form-control"') ?>
        </div>
    </div>

    <?= form_button([
        'name'    => 'generate_report',
        'id'      => 'generate_report',
        'content' => lang('Common.submit'),
        'class'   => 'btn btn-primary btn-sm',
    ]) ?>

<?= form_close() ?>
        </div>
    </div>
</div>

<?= view('partial/footer') ?>

<script type="text/javascript">
    $(document).ready(function() {
        $("#generate_report").click(function() {
            window.location = [window.location, $("#location_id").val(), $("#item_count").val()].join("/");
        });
    });
</script>
