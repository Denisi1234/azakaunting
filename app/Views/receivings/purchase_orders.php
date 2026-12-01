<?php
/**
 * @var array       $orderCounts
 * @var string|null $success
 * @var string|null $error
 */
?>

<?= view('partial/header') ?>
<p><?= anchor('purchase_orders/replenishment', 'Replenishment', ['class' => 'btn btn-primary']) ?></p>

<script type="text/javascript">
    $(document).ready(function() {
        $("#purchase-order-filters").on('change', 'input, select', function() {
            table_support.refresh();
        });

        $("#purchase-order-filters").on('reset', function() {
            window.setTimeout(function() {
                table_support.refresh();
            }, 0);
        });

        <?= view('partial/bootstrap_tables_locale') ?>

        table_support.query_params = function() {
            return {
                "status": $("#purchase-order-status").val(),
                "start_date": $("#purchase-order-start").val(),
                "end_date": $("#purchase-order-end").val()
            };
        };

        table_support.init({
            resource: "<?= site_url('purchase_orders') ?>",
            headers: [
                {"field": "po_number", "title": "LPO / PO #", "sortable": true},
                {"field": "supplier_name", "title": "Supplier", "sortable": true},
                {"field": "location_name", "title": "Stock Location", "sortable": true},
                {"field": "order_date", "title": "Order Date", "sortable": true},
                {"field": "total_amount", "title": "Total", "sortable": true, "align": "right"},
                {
                    field: "status",
                    title: "Status",
                    sortable: true,
                    formatter: function(value, row) {
                        return $("<span>", {
                            class: "label label-" + row.status_style
                        }).html(value).prop("outerHTML");
                    }
                },
                {
                    field: "view",
                    title: "Actions",
                    align: "center",
                    switchable: false,
                    formatter: function(value, row) {
                        return $("<a>", {
                            class: "btn btn-default btn-xs",
                            href: "<?= esc(site_url('purchase_orders/view'), 'js') ?>/" + Number(row.purchase_order_id),
                            text: <?= json_encode(lang('Common.view'), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) ?>
                        }).prop("outerHTML");
                    }
                }
            ],
            pageSize: <?= $config['lines_per_page'] ?? 25 ?>,
            uniqueId: 'purchase_order_id'
        });
    });
</script>

<div id="title_bar" class="print_hide btn-toolbar">
    <a class="btn btn-info btn-sm pull-right" href="<?= site_url('receivings') ?>">
        <span class="glyphicon glyphicon-plus">&nbsp;</span>New Purchase Order
    </a>
</div>

<?php if (! empty($success)): ?>
    <div class="alert alert-success alert-dismissible">
        <button type="button" class="close" data-dismiss="alert">&times;</button>
        <?= esc($success) ?>
    </div>
<?php endif; ?>

<?php if (! empty($error)): ?>
    <div class="alert alert-danger alert-dismissible">
        <button type="button" class="close" data-dismiss="alert">&times;</button>
        <?= esc($error) ?>
    </div>
<?php endif; ?>

<?php
$workQueues = [
    'draft'            => lang('Receivings.purchase_order_status_draft'),
    'pending_approval' => lang('Receivings.purchase_order_status_pending_approval'),
    'receivable'       => 'Ready to receive',
];
?>

<div id="toolbar">
    <form id="purchase-order-filters" class="pull-left form-inline" role="toolbar">
        <select id="purchase-order-status" class="form-control input-sm">
            <option value="">All Statuses</option>
            <?php foreach ($workQueues as $status => $label): ?>
                <option value="<?= esc($status, 'attr') ?>">
                    <?= esc($label) ?> (<?= (int) ($orderCounts[$status] ?? 0) ?>)
                </option>
            <?php endforeach; ?>
        </select>
        <input type="date" id="purchase-order-start" class="form-control input-sm" title="From Date">
        <input type="date" id="purchase-order-end" class="form-control input-sm" title="To Date">
        <button type="reset" class="btn btn-default btn-sm">Clear</button>
    </form>
</div>

<div id="table_holder">
    <table id="table"></table>
</div>

<?= view('partial/footer') ?>
