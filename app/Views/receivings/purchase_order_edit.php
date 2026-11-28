<?php
/** @var object $order */
/** @var array $items */
/** @var array $locations */
/** @var array $projects */
/** @var bool $canManage */
/** @var string|null $success */
/** @var string|null $error */
?>

<?= view('partial/header') ?>

<?php if ($success !== null): ?>
    <div class="alert alert-success"><?= esc($success) ?></div>
<?php endif; ?>
<?php if ($error !== null): ?>
    <div class="alert alert-danger"><?= esc($error) ?></div>
<?php endif; ?>

<div class="panel panel-default">
    <div class="panel-heading"><h3 class="panel-title"><?= esc($order->order_number) ?> · <?= lang('Receivings.purchase_order_edit') ?></h3></div>
    <div class="panel-body">
        <?= form_open_multipart('purchase_orders/save/' . $order->purchase_order_id, ['class' => 'form-horizontal']) ?>
            <?= csrf_field() ?>
            <div class="form-group">
                <?= form_label(lang('Receivings.purchase_order_supplier_reference'), 'supplier_reference', ['class' => 'control-label col-sm-2']) ?>
                <div class="col-sm-4"><?= form_input(['name' => 'supplier_reference', 'id' => 'supplier_reference', 'class' => 'form-control', 'maxlength' => 64, 'value' => $order->supplier_reference ?? '']) ?></div>
                <?= form_label(lang('Receivings.purchase_order_payment_terms'), 'payment_terms', ['class' => 'control-label col-sm-2']) ?>
                <div class="col-sm-4"><?= form_input(['name' => 'payment_terms', 'id' => 'payment_terms', 'class' => 'form-control', 'maxlength' => 64, 'value' => $order->payment_terms ?? '']) ?></div>
            </div>
            <div class="form-group">
                <?= form_label(lang('Receivings.expected_date'), 'expected_date', ['class' => 'control-label col-sm-2']) ?>
                <div class="col-sm-4"><?= form_input(['type' => 'date', 'name' => 'expected_date', 'id' => 'expected_date', 'class' => 'form-control', 'value' => $order->expected_date ?? '']) ?></div>
                <?= form_label(lang('Receivings.purchase_order_delivery_location'), 'delivery_location_id', ['class' => 'control-label col-sm-2']) ?>
                <div class="col-sm-4">
                    <select name="delivery_location_id" id="delivery_location_id" class="form-control">
                        <?php foreach ($locations as $locationId => $locationName): ?>
                            <option value="<?= (int) $locationId ?>"<?= (int) $locationId === (int) $order->delivery_location_id ? ' selected' : '' ?>><?= esc($locationName) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>
            <div class="form-group">
                <?= form_label(lang('Receivings.purchase_order_project'), 'project_id', ['class' => 'control-label col-sm-2']) ?>
                <div class="col-sm-4">
                    <select name="project_id" id="project_id" class="form-control">
                        <option value=""><?= lang('Receivings.purchase_order_no_project') ?></option>
                        <?php foreach ($projects as $project): ?>
                            <option value="<?= (int) $project['project_id'] ?>"<?= (int) $project['project_id'] === (int) $order->project_id ? ' selected' : '' ?>><?= esc($project['project_name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <?= form_label(lang('Receivings.purchase_order_attachment'), 'attachment', ['class' => 'control-label col-sm-2']) ?>
                <div class="col-sm-4">
                    <input type="file" name="attachment" id="attachment" class="form-control">
                    <?php if (! empty($order->attachment)): ?>
                        <p class="help-block"><?= anchor('purchase_orders/attachment/' . $order->purchase_order_id, lang('Receivings.purchase_order_attachment_download')) ?></p>
                    <?php endif; ?>
                </div>
            </div>
            <div class="form-group">
                <?= form_label(lang('Receivings.purchase_order_shipping_cost'), 'shipping_cost', ['class' => 'control-label col-sm-2']) ?>
                <div class="col-sm-2"><?= form_input(['type' => 'number', 'step' => '0.0001', 'min' => 0, 'name' => 'shipping_cost', 'id' => 'shipping_cost', 'class' => 'form-control', 'value' => $order->shipping_cost]) ?></div>
                <?= form_label(lang('Receivings.discount'), 'discount', ['class' => 'control-label col-sm-2']) ?>
                <div class="col-sm-2"><?= form_input(['type' => 'number', 'step' => '0.0001', 'min' => 0, 'name' => 'discount', 'id' => 'discount', 'class' => 'form-control', 'value' => $order->discount]) ?></div>
                <div class="col-sm-2">
                    <select name="discount_type" class="form-control">
                        <option value="0"<?= (int) $order->discount_type === 0 ? ' selected' : '' ?>><?= lang('Sales.fixed_discount') ?></option>
                        <option value="<?= PERCENT ?>"<?= (int) $order->discount_type === PERCENT ? ' selected' : '' ?>><?= lang('Sales.discount_included') ?></option>
                    </select>
                </div>
                <?= form_label(lang('Receivings.tax'), 'tax', ['class' => 'control-label col-sm-1']) ?>
                <div class="col-sm-1"><?= form_input(['type' => 'number', 'step' => '0.0001', 'min' => 0, 'name' => 'tax', 'id' => 'tax', 'class' => 'form-control', 'value' => $order->tax]) ?></div>
            </div>
            <div class="form-group">
                <?= form_label(lang('Common.comments'), 'comment', ['class' => 'control-label col-sm-2']) ?>
                <div class="col-sm-10"><?= form_textarea(['name' => 'comment', 'id' => 'comment', 'class' => 'form-control', 'rows' => 3, 'value' => $order->comment ?? '']) ?></div>
            </div>

            <div class="table-responsive">
                <table class="table table-condensed table-striped">
                    <thead>
                        <tr>
                            <th><?= lang('Receivings.item_name') ?></th>
                            <th><?= lang('Receivings.quantity') ?></th>
                            <th><?= lang('Receivings.cost') ?></th>
                            <th><?= lang('Receivings.discount') ?></th>
                            <th><?= lang('Receivings.tax') ?></th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($items as $item): ?>
                            <tr>
                                <td><?= esc($item['name']) ?> <small><?= esc($item['item_number']) ?></small></td>
                                <td><input type="number" step="0.0001" min="<?= esc($item['received_quantity']) ?>" class="form-control input-sm" name="items[<?= (int) $item['purchase_order_item_id'] ?>][ordered_quantity]" value="<?= esc($item['ordered_quantity']) ?>" required></td>
                                <td><input type="number" step="0.0001" min="0" class="form-control input-sm" name="items[<?= (int) $item['purchase_order_item_id'] ?>][unit_cost]" value="<?= esc($item['unit_cost']) ?>" required></td>
                                <td>
                                    <div class="input-group">
                                        <input type="number" step="0.0001" min="0" class="form-control input-sm" name="items[<?= (int) $item['purchase_order_item_id'] ?>][discount]" value="<?= esc($item['discount']) ?>">
                                        <select class="form-control input-sm" name="items[<?= (int) $item['purchase_order_item_id'] ?>][discount_type]">
                                            <option value="0"<?= (int) $item['discount_type'] === 0 ? ' selected' : '' ?>>$</option>
                                            <option value="<?= PERCENT ?>"<?= (int) $item['discount_type'] === PERCENT ? ' selected' : '' ?>>%</option>
                                        </select>
                                    </div>
                                </td>
                                <td><input type="number" step="0.0001" min="0" class="form-control input-sm" name="items[<?= (int) $item['purchase_order_item_id'] ?>][tax]" value="<?= esc($item['tax']) ?>"></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

            <button class="btn btn-success" type="submit"><?= lang('Common.submit') ?></button>
            <a class="btn btn-default" href="<?= site_url('purchase_orders/view/' . $order->purchase_order_id) ?>"><?= lang('Common.back') ?></a>
        <?= form_close() ?>
    </div>
</div>

<div class="row">
    <div class="col-md-6">
        <div class="panel panel-default">
            <div class="panel-heading"><h3 class="panel-title"><?= lang('Receivings.purchase_order_add_item') ?></h3></div>
            <div class="panel-body">
                <?= form_open('purchase_orders/addItem/' . $order->purchase_order_id, ['class' => 'form-inline']) ?>
                    <?= csrf_field() ?>
                    <input class="form-control input-sm" name="item" required placeholder="<?= lang('Receivings.find_or_scan_item') ?>">
                    <input type="number" step="0.0001" min="0.0001" class="form-control input-sm" name="quantity" required placeholder="<?= lang('Receivings.quantity') ?>">
                    <input type="number" step="0.0001" min="0" class="form-control input-sm" name="unit_cost" placeholder="<?= lang('Receivings.cost') ?>">
                    <button class="btn btn-default btn-sm" type="submit"><?= lang('Common.submit') ?></button>
                <?= form_close() ?>
            </div>
        </div>
    </div>
    <div class="col-md-6">
        <div class="panel panel-default">
            <div class="panel-heading"><h3 class="panel-title"><?= lang('Receivings.purchase_order_remove_item') ?></h3></div>
            <div class="panel-body">
                <?= form_open('purchase_orders/removeItem/' . $order->purchase_order_id . '/0', ['class' => 'form-inline', 'id' => 'remove_item_form']) ?>
                    <?= csrf_field() ?>
                    <select class="form-control input-sm" id="remove_item_select">
                        <?php foreach ($items as $item): ?>
                            <option value="<?= (int) $item['item_id'] ?>"><?= esc($item['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                    <button class="btn btn-danger btn-sm" type="submit"><?= lang('Common.remove') ?></button>
                <?= form_close() ?>
                <script>
                    document.getElementById('remove_item_form').addEventListener('submit', function (event) {
                        event.preventDefault();
                        const itemId = document.getElementById('remove_item_select').value;
                        this.action = '<?= site_url('purchase_orders/removeItem/' . $order->purchase_order_id) ?>/' + encodeURIComponent(itemId);
                        this.submit();
                    });
                </script>
            </div>
        </div>
    </div>
</div>

<?= view('partial/footer') ?>
