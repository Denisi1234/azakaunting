<?php
/**
 * @var object $deliveryNote
 * @var array  $actions
 */
?>

<?= view('partial/header') ?>

<style>
    @media print {
        .ospos-doc-panel { border: none !important; box-shadow: none !important; }
        .fixed-table-toolbar, .fixed-table-pagination, .fixed-table-loading { display: none !important; }
        .fixed-table-container { border: none !important; }
    }
</style>

<div id="title_bar" class="btn-toolbar print_hide" style="margin-bottom: 15px;">
    <div class="pull-right">
        <a class="btn btn-default btn-sm" href="<?= site_url('delivery_notes/pdf/' . $deliveryNote->delivery_note_id) ?>" target="_blank"><span class="glyphicon glyphicon-download-alt"></span> PDF</a>
        <a class="btn btn-info btn-sm" href="<?= site_url('delivery_notes/sendPdf/' . $deliveryNote->delivery_note_id) ?>"><span class="glyphicon glyphicon-envelope"></span> <?= lang('DeliveryNotes.email_delivery_note') ?></a>
        <a class="btn btn-default btn-sm" href="<?= site_url('delivery_notes') ?>"><span class="glyphicon glyphicon-arrow-left"></span> <?= lang('Common.back') ?></a>
        <button type="button" class="btn btn-info btn-sm" onclick="window.print()">
            <span class="glyphicon glyphicon-print"></span> <?= lang('Common.print') ?>
        </button>
    </div>
</div>

<div class="panel panel-default ospos-doc-panel">
    <div class="panel-heading">
        <h3 class="panel-title"><strong><?= lang('DeliveryNotes.delivery_note_details') ?></strong> &mdash; <code><?= esc($deliveryNote->delivery_note_number) ?></code></h3>
    </div>
    <div class="panel-body">
        <div class="row">
            <div class="col-sm-6">
                <table class="table table-striped table-bordered table-condensed">
                    <tr><th><?= lang('DeliveryNotes.delivery_note_number') ?></th><td><?= esc($deliveryNote->delivery_note_number) ?></td></tr>
                    <tr><th><?= lang('Customers.customer') ?></th><td><?= esc($deliveryNote->customer_name ?? '') ?></td></tr>
                    <tr><th><?= lang('Suppliers.supplier') ?></th><td><?= esc($deliveryNote->supplier_name ?? '') ?></td></tr>
                    <tr><th><?= lang('DeliveryNotes.original_reference') ?></th><td><?= esc($deliveryNote->original_sales_order_number ?? $deliveryNote->original_invoice_number ?? $deliveryNote->original_quotation_number ?? '') ?></td></tr>
                    <tr><th><?= lang('DeliveryNotes.delivery_date') ?></th><td><?= esc(to_date($deliveryNote->delivery_date)) ?></td></tr>
                    <tr><th><?= lang('DeliveryNotes.warehouse') ?></th><td><?= esc($deliveryNote->warehouse_name ?? '') ?></td></tr>
                    <tr><th><?= lang('DeliveryNotes.delivery_person') ?></th><td><?= esc($deliveryNote->delivery_person_name ?? '') ?></td></tr>
                    <tr><th><?= lang('DeliveryNotes.status') ?></th><td><?= esc(lang("DeliveryNotes.status_{$deliveryNote->status}")) ?></td></tr>
                </table>
            </div>
            <div class="col-sm-6">
                <table class="table table-striped table-bordered table-condensed">
                    <tr><th><?= lang('DeliveryNotes.batch_number') ?></th><td><?= esc($deliveryNote->batch_number ?? '') ?></td></tr>
                    <tr><th><?= lang('DeliveryNotes.ordered_quantity') ?></th><td><?= esc(to_quantity_decimals($deliveryNote->ordered_quantity ?? 0)) ?></td></tr>
                    <tr><th><?= lang('DeliveryNotes.delivered_quantity') ?></th><td><?= esc(to_quantity_decimals($deliveryNote->delivered_quantity ?? 0)) ?></td></tr>
                    <tr><th><?= lang('DeliveryNotes.remaining_quantity') ?></th><td><?= esc(to_quantity_decimals($deliveryNote->remaining_quantity ?? 0)) ?></td></tr>
                    <tr><th><?= lang('DeliveryNotes.expected_delivery_date') ?></th><td><?= esc($deliveryNote->expected_delivery_date ?? '') ?></td></tr>
                    <tr><th><?= lang('DeliveryNotes.actual_delivery_date') ?></th><td><?= esc($deliveryNote->actual_delivery_date ?? '') ?></td></tr>
                    <tr><th><?= lang('DeliveryNotes.delivery_person_signature') ?></th><td><?= esc($deliveryNote->delivery_person_signature ?? '') ?></td></tr>
                    <tr><th><?= lang('DeliveryNotes.receiver_name') ?></th><td><?= esc($deliveryNote->receiver_name ?? '') ?></td></tr>
                </table>
            </div>
        </div>

        <?php if (! empty($deliveryNote->items) && is_array($deliveryNote->items)) : ?>
            <div class="table-responsive" style="margin-top: 10px;">
                <table id="delivery_note_items_table" class="table table-bordered table-striped table-condensed">
                    <thead>
                        <tr>
                            <th data-field="line_no" data-align="center" class="text-center">#</th>
                            <th data-field="item"><?= lang('Sales.item_name') ?></th>
                            <th data-field="ordered" data-align="center" class="text-center"><?= lang('DeliveryNotes.ordered_quantity') ?></th>
                            <th data-field="delivered" data-align="center" class="text-center"><?= lang('DeliveryNotes.delivered_quantity') ?></th>
                            <th data-field="remaining" data-align="center" class="text-center"><?= lang('DeliveryNotes.remaining_quantity') ?></th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($deliveryNote->items as $idx => $item) : ?>
                            <?php
                            $it  = is_array($item) ? $item : (array) $item;
                            $ord = (float) ($it['ordered_quantity'] ?? ($it['quantity'] ?? 0));
                            $del = (float) ($it['delivered_quantity'] ?? ($it['quantity'] ?? $ord));
                            $rem = max(0.0, (float) ($it['remaining_quantity'] ?? ($ord - $del)));
                            ?>
                            <tr>
                                <td class="text-center"><?= $idx + 1 ?></td>
                                <td><?= esc((string) ($it['item_name'] ?? ($it['name'] ?? ($it['description'] ?? '')))) ?></td>
                                <td class="text-center"><?= esc(to_quantity_decimals($ord)) ?></td>
                                <td class="text-center"><strong><?= esc(to_quantity_decimals($del)) ?></strong></td>
                                <td class="text-center"><?= esc(to_quantity_decimals($rem)) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
</div>

<div class="panel panel-default print_hide">
    <div class="panel-heading">
        <h4 class="panel-title"><strong><?= lang('DeliveryNotes.actions') ?></strong></h4>
    </div>
    <div class="panel-body">
        <div class="btn-group">
            <button type="button" class="btn btn-default" onclick="window.print()">
                <span class="glyphicon glyphicon-print"></span> <?= lang('DeliveryNotes.print_delivery_note') ?>
            </button>
            <a class="btn btn-default" href="<?= site_url('delivery_notes/sendPdf/' . $deliveryNote->delivery_note_id) ?>">
                <span class="glyphicon glyphicon-envelope"></span> <?= lang('DeliveryNotes.email_delivery_note') ?>
            </a>
            <?php if (in_array('prepare', $actions, true)) : ?>
                <a class="btn btn-default" href="<?= site_url('delivery_notes/prepare/' . $deliveryNote->delivery_note_id) ?>">
                    <span class="glyphicon glyphicon-hourglass"></span> <?= lang('DeliveryNotes.prepare') ?>
                </a>
            <?php endif; ?>
            <?php if (in_array('prepare_for_dispatch', $actions, true)) : ?>
                <a class="btn btn-default" href="<?= site_url('delivery_notes/prepareForDispatch/' . $deliveryNote->delivery_note_id) ?>">
                    <span class="glyphicon glyphicon-play"></span> <?= lang('DeliveryNotes.prepare_for_dispatch') ?>
                </a>
            <?php endif; ?>
            <?php if (in_array('dispatch', $actions, true)) : ?>
                <a class="btn btn-default" href="<?= site_url('delivery_notes/dispatch/' . $deliveryNote->delivery_note_id) ?>">
                    <span class="glyphicon glyphicon-send"></span> <?= lang('DeliveryNotes.dispatch') ?>
                </a>
            <?php endif; ?>
            <?php if (in_array('confirm_delivery', $actions, true)) : ?>
                <a class="btn btn-default" href="<?= site_url('delivery_notes/confirmDelivery/' . $deliveryNote->delivery_note_id) ?>">
                    <span class="glyphicon glyphicon-check"></span> <?= lang('DeliveryNotes.confirm_delivery') ?>
                </a>
            <?php endif; ?>
            <?php if (in_array('settle', $actions, true)) : ?>
                <a class="btn btn-default" href="<?= site_url('delivery_notes/settle/' . $deliveryNote->delivery_note_id) ?>">
                    <span class="glyphicon glyphicon-ok"></span> <?= lang('DeliveryNotes.settle') ?>
                </a>
            <?php endif; ?>
            <?php if (in_array('record_return', $actions, true)) : ?>
                <a class="btn btn-danger" href="<?= site_url('delivery_notes/recordReturn/' . $deliveryNote->delivery_note_id) ?>" onclick="return confirm('<?= lang('Common.confirm_action') ?>')">
                    <span class="glyphicon glyphicon-repeat"></span> <?= lang('DeliveryNotes.record_return') ?>
                </a>
            <?php endif; ?>
            <?php if (in_array('edit', $actions, true)) : ?>
                <a class="btn btn-default" href="<?= site_url('delivery_notes/edit/' . $deliveryNote->delivery_note_id) ?>">
                    <span class="glyphicon glyphicon-edit"></span> <?= lang('Common.edit') ?>
                </a>
            <?php endif; ?>
        </div>
    </div>
</div>

<a class="btn btn-default print_hide" href="<?= site_url('reports') ?>"><?= lang('Reports.reports') ?></a>

<script type="text/javascript">
    $(document).ready(function() {
        const $dnTable = $('#delivery_note_items_table');
        if ($dnTable.length && typeof $dnTable.bootstrapTable === 'function') {
            $dnTable.bootstrapTable({
                classes: 'table table-bordered table-striped table-condensed',
                pagination: false,
                search: false,
                sortable: false,
                showColumns: false,
                showExport: true,
                exportDataType: 'all',
                exportTypes: ['csv', 'excel', 'pdf'],
                exportOptions: {
                    fileName: '<?= esc($deliveryNote->delivery_note_number ?: 'delivery_note', 'js') ?>'
                },
                iconsPrefix: 'glyphicon',
                iconSize: 'sm',
                escape: false
            });
        }
    });
</script>

<?= view('partial/footer') ?>
