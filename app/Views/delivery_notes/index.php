<?php
/**
 * @var array       $statuses
 * @var string|null $success
 * @var string|null $error
 */
?>

<?= view('partial/header') ?>

<script type="text/javascript">
    $(document).ready(function() {
        <?= view('partial/daterangepicker') ?>

        $("#daterangepicker").on('apply.daterangepicker', function() {
            table_support.refresh();
        });

        $("#status_filter").on('change', function() {
            table_support.refresh();
        });

        <?= view('partial/bootstrap_tables_locale') ?>

        table_support.query_params = function() {
            return {
                "start_date": start_date,
                "end_date": end_date,
                "status": $("#status_filter").val()
            };
        };

        table_support.init({
            resource: "<?= site_url('delivery_notes') ?>",
            headers: [
                {"field": "delivery_note_number", "title": "Delivery Note #", "sortable": true},
                {"field": "customer_name", "title": "Customer", "sortable": true},
                {"field": "supplier_name", "title": "Supplier", "sortable": true},
                {"field": "delivery_date", "title": "Delivery Date", "sortable": true},
                {"field": "status", "title": "Status", "sortable": true},
                {"field": "view", "title": "View"}
            ],
            pageSize: <?= $config['lines_per_page'] ?? 25 ?>,
            uniqueId: 'delivery_note_id'
        });
    });
</script>

<div id="title_bar" class="btn-toolbar print_hide">
    <a class="btn btn-info btn-sm pull-right" href="<?= site_url('delivery_notes/edit') ?>">
        <span class="glyphicon glyphicon-plus">&nbsp;</span>New Delivery Note
    </a>
</div>

<?php if ($success !== null): ?>
    <div class="alert alert-success"><?= esc($success) ?></div>
<?php endif; ?>

<?php if ($error !== null): ?>
    <div class="alert alert-danger"><?= esc($error) ?></div>
<?php endif; ?>

<div id="toolbar">
    <div class="pull-left form-inline" role="toolbar">
        <?= form_input(['name' => 'daterangepicker', 'class' => 'form-control input-sm', 'id' => 'daterangepicker']) ?>
        <select id="status_filter" class="form-control input-sm">
            <option value="">All</option>
            <?php foreach ($statuses as $status): ?>
                <option value="<?= esc($status) ?>"><?= esc($status) ?></option>
            <?php endforeach; ?>
        </select>
    </div>
</div>

<div id="table_holder">
    <table id="table"></table>
</div>

<?= view('partial/footer') ?>
