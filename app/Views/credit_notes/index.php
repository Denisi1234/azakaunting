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
            resource: "<?= site_url('credit_notes') ?>",
            headers: [
                {"field": "credit_note_number", "title": "Credit Note #", "sortable": true},
                {"field": "customer_name", "title": "Customer", "sortable": true},
                {"field": "invoice_number", "title": "Invoice #", "sortable": true},
                {"field": "credit_date", "title": "Date", "sortable": true},
                {"field": "total_amount", "title": "Total", "sortable": true},
                {"field": "remaining_amount", "title": "Remaining", "sortable": true},
                {"field": "status", "title": "Status", "sortable": true},
                {"field": "view", "title": "View"}
            ],
            pageSize: <?= $config['lines_per_page'] ?? 25 ?>,
            uniqueId: 'credit_note_id',
            onLoadSuccess: function() {
                if (typeof dialog_support !== 'undefined') {
                    dialog_support.init("a.modal-dlg");
                }
            }
        });
    });
</script>

<div id="title_bar" class="btn-toolbar print_hide">
    <a class="btn btn-info btn-sm pull-right" href="<?= site_url('credit_notes/new') ?>">
        <span class="glyphicon glyphicon-plus">&nbsp;</span><?= lang('CreditNotes.new_credit_note') ?>
    </a>
</div>

<?php if (! empty($success)): ?>
    <div class="alert alert-success"><?= esc($success) ?></div>
<?php endif; ?>

<?php if (! empty($error)): ?>
    <div class="alert alert-danger"><?= esc($error) ?></div>
<?php endif; ?>

<div id="toolbar">
    <div class="pull-left form-inline" role="toolbar">
        <?= form_input(['name' => 'daterangepicker', 'class' => 'form-control input-sm', 'id' => 'daterangepicker']) ?>
        <select id="status_filter" class="form-control input-sm">
            <option value=""><?= lang('Common.all') ?></option>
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
