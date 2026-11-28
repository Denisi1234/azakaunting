<?php
/**
 * @var object|null $deliveryNote
 * @var array $customers
 * @var array $suppliers
 * @var array $employees
 * @var array $statuses
 * @var array $warehouses
 * @var string|null $error
 * @var string|null $success
 */
?>

<?= view('partial/header') ?>

<div class="container-fluid">
    <div class="page-header"><h3><?= isset($deliveryNote->delivery_note_id) ? lang('DeliveryNotes.edit_delivery_note') : lang('DeliveryNotes.new_delivery_note') ?></h3></div>

    <?php if ($error !== null) : ?><div class="alert alert-danger"><?= esc($error) ?></div><?php endif; ?>
    <?php if ($success !== null) : ?><div class="alert alert-success"><?= esc($success) ?></div><?php endif; ?>

    <?= form_open('delivery_notes/save', ['method' => 'post', 'class' => 'form-horizontal panel panel-default']) ?>
        <div class="panel-body">
            <?php if (isset($deliveryNote->delivery_note_id)) : ?>
                <?= form_hidden('delivery_note_id', (string) $deliveryNote->delivery_note_id) ?>
            <?php endif; ?>

            <div class="form-group">
                <?= form_label(lang('DeliveryNotes.document_type'), 'document_type', ['class' => 'col-sm-3 control-label']) ?>
                <div class="col-sm-9">
                    <div class="radio">
                        <label><?= form_radio('document_type', 'customer', isset($deliveryNote->customer_id) ? 'customer' : 'supplier', ['id' => 'customer_radio']) ?> <?= lang('DeliveryNotes.customer') ?></label>
                    </div>
                    <div class="radio">
                        <label><?= form_radio('document_type', 'customer', !isset($deliveryNote->customer_id) ? 'customer' : 'supplier', ['id' => 'supplier_radio']) ?> <?= lang('DeliveryNotes.supplier') ?></label>
                    </div>
                </div>
            </div>

            <div class="form-group customer-section" id="customer_section">
                <?= form_label(lang('Customers.customer'), 'customer_id', ['class' => 'col-sm-3 control-label']) ?>
                <div class="col-sm-9">
                    <?= form_dropdown('customer_id', ['' => '-- ' . lang('Common.select') . ' --'] + array_column($customers->getResultArray(), 'label', 'value'), isset($deliveryNote->customer_id) ? $deliveryNote->customer_id : '', ['class' => 'form-control', 'id' => 'customer_id', 'required' => true]) ?>
                </div>
            </div>

            <div class="form-group supplier-section" id="supplier_section" style="display: none;">
                <?= form_label(lang('Suppliers.supplier'), 'supplier_id', ['class' => 'col-sm-3 control-label']) ?>
                <div class="col-sm-9">
                    <?= form_dropdown('supplier_id', ['' => '-- ' . lang('Common.select') . ' --'] + array_column($suppliers->getResultArray(), 'label', 'value'), isset($deliveryNote->supplier_id) ? $deliveryNote->supplier_id : '', ['class' => 'form-control', 'id' => 'supplier_id', 'required' => true]) ?>
                </div>
            </div>

            <div class="form-group">
                <?= form_label(lang('DeliveryNotes.sales_order'), 'sales_order', ['class' => 'col-sm-3 control-label']) ?>
                <div class="col-sm-9">
                    <?= form_input(['name' => 'sales_order', 'id' => 'sales_order', 'class' => 'form-control', 'placeholder' => lang('DeliveryNotes.sales_order_placeholder'), 'value' => isset($deliveryNote->original_sales_order_number) ? $deliveryNote->original_sales_order_number : '']) ?>
                </div>
            </div>

            <div class="form-group">
                <?= form_label(lang('DeliveryNotes.invoice'), 'invoice', ['class' => 'col-sm-3 control-label']) ?>
                <div class="col-sm-9">
                    <?= form_input(['name' => 'invoice', 'id' => 'invoice', 'class' => 'form-control', 'placeholder' => lang('DeliveryNotes.invoice_placeholder'), 'value' => isset($deliveryNote->original_invoice_number) ? $deliveryNote->original_invoice_number : '']) ?>
                </div>
            </div>

            <div class="form-group">
                <?= form_label(lang('DeliveryNotes.quotation'), 'quotation', ['class' => 'col-sm-3 control-label']) ?>
                <div class="col-sm-9">
                    <?= form_input(['name' => 'quotation', 'id' => 'quotation', 'class' => 'form-control', 'placeholder' => lang('DeliveryNotes.quotation_placeholder'), 'value' => isset($deliveryNote->original_quotation_number) ? $deliveryNote->original_quotation_number : '']) ?>
                </div>
            </div>

            <div class="form-group">
                <?= form_label(lang('DeliveryNotes.delivery_date'), 'delivery_date', ['class' => 'col-sm-3 control-label']) ?>
                <div class="col-sm-9">
                    <?= form_input(['name' => 'delivery_date', 'id' => 'delivery_date', 'class' => 'form-control', 'type' => 'date', 'value' => isset($deliveryNote->delivery_date) ? $deliveryNote->delivery_date : date('Y-m-d'), 'required' => true]) ?>
                </div>
            </div>

            <div class="form-group">
                <?= form_label(lang('DeliveryNotes.warehouse'), 'warehouse_id', ['class' => 'col-sm-3 control-label']) ?>
                <div class="col-sm-9">
                    <?php
                        $warehouseRows    = isset($warehouses) && is_object($warehouses) ? $warehouses->getResultArray() : (is_array($warehouses ?? null) ? $warehouses : []);
                        $warehouseOptions = ['' => '-- ' . lang('Common.select') . ' --'];
                        foreach ($warehouseRows as $warehouseRow) {
                            $warehouseId   = $warehouseRow['location_id'] ?? $warehouseRow['value'] ?? null;
                            $warehouseName = $warehouseRow['location_name'] ?? $warehouseRow['label'] ?? '';
                            if ($warehouseId !== null && $warehouseName !== '') {
                                $warehouseOptions[$warehouseId] = $warehouseName;
                            }
                        }
                    ?>
                    <?= form_dropdown('warehouse_id', $warehouseOptions, isset($deliveryNote->warehouse_id) ? (string) $deliveryNote->warehouse_id : '', ['class' => 'form-control', 'id' => 'warehouse_id', 'required' => true]) ?>
                </div>
            </div>

            <div class="form-group">
                <?= form_label(lang('DeliveryNotes.delivery_person'), 'delivery_person_id', ['class' => 'col-sm-3 control-label']) ?>
                <div class="col-sm-9">
                    <?= form_dropdown('delivery_person_id', ['' => '-- ' . lang('Common.select') . ' --'] + array_column($employees->getResultArray(), 'label', 'value'), isset($deliveryNote->delivery_person_id) ? $deliveryNote->delivery_person_id : '', ['class' => 'form-control', 'id' => 'delivery_person_id', 'required' => true]) ?>
                </div>
            </div>

            <div class="form-group">
                <?= form_label(lang('DeliveryNotes.transport_details'), 'transport_details', ['class' => 'col-sm-3 control-label']) ?>
                <div class="col-sm-9">
                    <?= form_input(['name' => 'transport_details', 'id' => 'transport_details', 'class' => 'form-control', 'placeholder' => lang('DeliveryNotes.transport_details_placeholder'), 'value' => isset($deliveryNote->transport_details) ? $deliveryNote->transport_details : '']) ?>
                </div>
            </div>

            <div class="form-group">
                <?= form_label(lang('DeliveryNotes.delivery_address'), 'delivery_address', ['class' => 'col-sm-3 control-label']) ?>
                <div class="col-sm-9">
                    <?= form_textarea(['name' => 'delivery_address', 'id' => 'delivery_address', 'class' => 'form-control', 'rows' => 3, 'placeholder' => lang('DeliveryNotes.delivery_address_placeholder'), 'value' => isset($deliveryNote->delivery_address) ? $deliveryNote->delivery_address : '']) ?>
                </div>
            </div>

            <div class="form-group">
                <?= form_label(lang('DeliveryNotes.batch_number'), 'batch_number', ['class' => 'col-sm-3 control-label']) ?>
                <div class="col-sm-9">
                    <?= form_input(['name' => 'batch_number', 'id' => 'batch_number', 'class' => 'form-control', 'placeholder' => lang('DeliveryNotes.batch_number_placeholder'), 'value' => isset($deliveryNote->batch_number) ? $deliveryNote->batch_number : '']) ?>
                </div>
            </div>

            <div class="form-group">
                <?= form_label(lang('DeliveryNotes.serial_numbers'), 'serial_numbers', ['class' => 'col-sm-3 control-label']) ?>
                <div class="col-sm-9">
                    <?= form_textarea(['name' => 'serial_numbers', 'id' => 'serial_numbers', 'class' => 'form-control', 'rows' => 3, 'placeholder' => lang('DeliveryNotes.serial_numbers_placeholder'), 'value' => isset($deliveryNote->serial_numbers) ? $deliveryNote->serial_numbers : '']) ?>
                </div>
            </div>

            <div class="form-group">
                <?= form_label(lang('DeliveryNotes.ordered_quantity'), 'ordered_quantity', ['class' => 'col-sm-3 control-label']) ?>
                <div class="col-sm-9">
                    <?= form_input(['name' => 'ordered_quantity', 'id' => 'ordered_quantity', 'class' => 'form-control', 'type' => 'number', 'step' => '0.001', 'min' => '0', 'value' => isset($deliveryNote->ordered_quantity) ? $deliveryNote->ordered_quantity : '0', 'required' => true]) ?>
                </div>
            </div>

            <div class="form-group">
                <?= form_label(lang('DeliveryNotes.delivered_quantity'), 'delivered_quantity', ['class' => 'col-sm-3 control-label']) ?>
                <div class="col-sm-9">
                    <?= form_input(['name' => 'delivered_quantity', 'id' => 'delivered_quantity', 'class' => 'form-control', 'type' => 'number', 'step' => '0.001', 'min' => '0', 'value' => isset($deliveryNote->delivered_quantity) ? $deliveryNote->delivered_quantity : '0', 'required' => true]) ?>
                </div>
            </div>

            <div class="form-group">
                <?= form_label(lang('DeliveryNotes.remaining_quantity'), 'remaining_quantity', ['class' => 'col-sm-3 control-label']) ?>
                <div class="col-sm-9">
                    <?= form_input(['name' => 'remaining_quantity', 'id' => 'remaining_quantity', 'class' => 'form-control', 'type' => 'number', 'step' => '0.001', 'min' => '0', 'value' => isset($deliveryNote->remaining_quantity) ? $deliveryNote->remaining_quantity : '0', 'required' => true]) ?>
                </div>
            </div>

            <div class="form-group">
                <?= form_label(lang('DeliveryNotes.delivery_notes'), 'delivery_notes', ['class' => 'col-sm-3 control-label']) ?>
                <div class="col-sm-9">
                    <?= form_textarea(['name' => 'delivery_notes', 'id' => 'delivery_notes', 'class' => 'form-control', 'rows' => 3, 'placeholder' => lang('DeliveryNotes.delivery_notes_placeholder'), 'value' => isset($deliveryNote->delivery_notes) ? $deliveryNote->delivery_notes : '']) ?>
                </div>
            </div>

            <div class="form-group">
                <?= form_label(lang('DeliveryNotes.status'), 'status', ['class' => 'col-sm-3 control-label']) ?>
                <div class="col-sm-9">
                    <?= form_dropdown('status', ['draft' => lang('DeliveryNotes.draft'), 'being_prepared' => lang('DeliveryNotes.being_prepared'), 'ready_for_dispatch' => lang('DeliveryNotes.ready_for_dispatch'), 'prepared' => lang('DeliveryNotes.prepared'), 'dispatched' => lang('DeliveryNotes.dispatched'), 'in_transit' => lang('DeliveryNotes.in_transit'), 'delivered' => lang('DeliveryNotes.delivered'), 'partially_delivered' => lang('DeliveryNotes.partially_delivered'), 'failed' => lang('DeliveryNotes.failed'), 'returned' => lang('DeliveryNotes.returned')], isset($deliveryNote->status) ? $deliveryNote->status : 'draft', ['class' => 'form-control', 'id' => 'status', 'required' => true]) ?>
                </div>
            </div>

            <div class="form-group">
                <div class="col-sm-offset-3 col-sm-9">
                    <button type="submit" class="btn btn-primary"><?= lang('Common.save') ?></button>
                    <?php if (isset($deliveryNote->delivery_note_id)) : ?>
                        <a class="btn btn-default" href="<?= site_url('delivery_notes/' . $deliveryNote->delivery_note_id) ?>"><?= lang('Common.cancel') ?></a>
                    <?php else : ?>
                        <a class="btn btn-default" href="<?= site_url('delivery_notes') ?>"><?= lang('Common.cancel') ?></button>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    <?= form_close() ?>

    <a class="btn btn-default" href="<?= site_url('reports') ?>"><?= lang('Reports.reports') ?></a>
</div>

<?= view('partial/footer') ?>
