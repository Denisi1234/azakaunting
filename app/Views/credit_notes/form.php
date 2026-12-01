<?php

/** @var object|null $note */
/** @var object|null $invoice */
/** @var int|null $sale_id */
/** @var array $sale_lines */
/** @var array $items */
/** @var array $eligible_sales */
/** @var array $locations */
/** @var string|null $success */
/** @var string|null $error */
$isEdit            = $note !== null;
$oldItems          = old('items', []);
$formItems         = is_array($oldItems) && $oldItems !== [] ? $oldItems : $items;
$creditDate        = old('credit_date', $note->credit_date ?? date('Y-m-d'));
$reason            = old('reason', $note->reason ?? '');
$notes             = old('notes', $note->notes ?? '');
$restock           = (bool) old('restock', $note->restock ?? false);
$restockLocationId = (int) old('restock_location_id', $note->restock_location_id ?? 0);
?>

<?= view('partial/header') ?>

<div id="page_title"><?= $isEdit ? lang('CreditNotes.edit_credit_note') : lang('CreditNotes.new_credit_note') ?></div>

<?php if (! empty($success)): ?>
    <div class="alert alert-success"><?= esc($success) ?></div>
<?php endif; ?>

<?php if (! empty($error)): ?>
    <div class="alert alert-danger"><?= esc($error) ?></div>
<?php endif; ?>

<?php if ($invoice === null): ?>
    <div class="panel panel-default">
        <div class="panel-heading">
            <h3 class="panel-title"><?= lang('CreditNotes.choose_invoice') ?></h3>
        </div>
        <div class="panel-body">
            <?= form_open('credit_notes/new', ['method' => 'get', 'class' => 'form-inline']) ?>
                <div class="form-group">
                    <label for="sale_id" class="sr-only"><?= lang('CreditNotes.invoice') ?></label>
                    <select name="sale_id" id="sale_id" class="form-control" required>
                        <option value=""><?= lang('CreditNotes.choose_invoice') ?></option>
                        <?php foreach ($eligible_sales as $sale): ?>
                            <?php $label = ($sale['invoice_number'] ?: '#' . $sale['sale_id']) . ' - ' . ($sale['company_name'] ?: $sale['customer_name']) . ' - ' . $sale['sale_time']; ?>
                            <option value="<?= (int) $sale['sale_id'] ?>"><?= esc($label) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <button type="submit" class="btn btn-primary"><?= lang('CreditNotes.load_invoice') ?></button>
                <a href="<?= site_url('credit_notes') ?>" class="btn btn-default"><?= lang('CreditNotes.cancel') ?></a>
            <?= form_close() ?>
        </div>
    </div>
<?php else: ?>
    <?= form_open($isEdit ? 'credit_notes/save/' . $note->credit_note_id : 'credit_notes/save', ['class' => 'form-horizontal']) ?>
        <input type="hidden" name="sale_id" value="<?= (int) $sale_id ?>">

        <div class="panel panel-default">
            <div class="panel-heading">
                <h3 class="panel-title"><?= lang('CreditNotes.credit_note_details') ?></h3>
            </div>
            <div class="panel-body">
                <div class="form-group">
                    <label class="control-label col-sm-2"><?= lang('CreditNotes.customer') ?></label>
                    <div class="col-sm-4">
                        <p class="form-control-static"><?= esc($invoice->company_name ?: trim($invoice->first_name . ' ' . $invoice->last_name)) ?></p>
                    </div>
                    <label class="control-label col-sm-2"><?= lang('CreditNotes.invoice') ?></label>
                    <div class="col-sm-4">
                        <p class="form-control-static"><?= esc($invoice->invoice_number ?: '#' . $invoice->sale_id) ?> (<?= esc($invoice->sale_time) ?>)</p>
                    </div>
                </div>
                <div class="form-group">
                    <?= form_label(lang('CreditNotes.credit_date'), 'credit_date', ['class' => 'control-label col-sm-2']) ?>
                    <div class="col-sm-4">
                        <?= form_input(['type' => 'date', 'name' => 'credit_date', 'id' => 'credit_date', 'class' => 'form-control', 'value' => $creditDate, 'required' => true]) ?>
                    </div>
                    <label class="control-label col-sm-2"><?= lang('CreditNotes.status') ?></label>
                    <div class="col-sm-4">
                        <p class="form-control-static"><?= esc(lang('CreditNotes.status_' . ($note->status ?? 'draft'))) ?></p>
                    </div>
                </div>
                <div class="form-group">
                    <?= form_label(lang('CreditNotes.reason'), 'reason', ['class' => 'control-label col-sm-2']) ?>
                    <div class="col-sm-10">
                        <?= form_input(['name' => 'reason', 'id' => 'reason', 'class' => 'form-control', 'value' => $reason, 'maxlength' => 255, 'required' => true]) ?>
                    </div>
                </div>
                <div class="form-group">
                    <?= form_label(lang('CreditNotes.notes'), 'notes', ['class' => 'control-label col-sm-2']) ?>
                    <div class="col-sm-10">
                        <?= form_textarea(['name' => 'notes', 'id' => 'notes', 'class' => 'form-control', 'value' => $notes, 'rows' => 3]) ?>
                    </div>
                </div>
                <div class="form-group">
                    <div class="col-sm-offset-2 col-sm-10">
                        <div class="checkbox">
                            <label>
                                <input type="checkbox" name="restock" value="1"<?= $restock ? ' checked' : '' ?>>
                                <?= lang('CreditNotes.restock') ?>
                            </label>
                            <p class="help-block"><?= lang('CreditNotes.restock_help') ?></p>
                        </div>
                    </div>
                </div>
                <div class="form-group">
                    <?= form_label(lang('CreditNotes.restock_location'), 'restock_location_id', ['class' => 'control-label col-sm-2']) ?>
                    <div class="col-sm-4">
                        <select name="restock_location_id" id="restock_location_id" class="form-control">
                            <option value=""><?= lang('CreditNotes.restock_location') ?></option>
                            <?php foreach ($locations as $locationId => $locationName): ?>
                                <option value="<?= (int) $locationId ?>"<?= $restockLocationId === (int) $locationId ? ' selected' : '' ?>><?= esc($locationName) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-sm-6">
                        <p class="help-block"><?= lang('CreditNotes.over_credit_help') ?></p>
                    </div>
                </div>
            </div>
        </div>

        <div class="panel panel-default">
            <div class="panel-heading">
                <h3 class="panel-title"><?= lang('CreditNotes.items') ?></h3>
            </div>
            <div class="panel-body table-responsive">
                <?php if ($sale_lines === []): ?>
                    <p class="text-center"><?= lang('CreditNotes.no_items') ?></p>
                <?php else: ?>
                    <table class="table table-striped" id="credit_note_items">
                        <thead>
                            <tr>
                                <th><?= lang('CreditNotes.item') ?></th>
                                <th><?= lang('CreditNotes.sale_line') ?></th>
                                <th><?= lang('CreditNotes.quantity') ?></th>
                                <th><?= lang('CreditNotes.available_quantity') ?></th>
                                <th><?= lang('CreditNotes.unit_price') ?></th>
                                <th><?= lang('CreditNotes.discount') ?></th>
                                <th><?= lang('CreditNotes.discount_type') ?></th>
                                <th><?= lang('CreditNotes.tax_amount') ?></th>
                                <th><?= lang('CreditNotes.description') ?></th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($sale_lines as $line): ?>
                                <?php
                                $lineNumber   = (int) $line['line'];
                                $item         = $formItems[$lineNumber] ?? null;
                                $available    = (float) $line['available_quantity'];
                                $quantity     = $item['quantity'] ?? 0;
                                $unitPrice    = $item['unit_price'] ?? $line['item_unit_price'];
                                $discount     = $item['discount'] ?? $line['discount'];
                                $discountType = (int) ($item['discount_type'] ?? $line['discount_type']);
                                $taxAmount    = $item['tax_amount'] ?? 0;
                                $description  = $item['description'] ?? $line['description'];
                                ?>
                                <tr data-original-quantity="<?= esc($line['quantity_purchased']) ?>" data-original-tax="<?= esc($line['tax_amount']) ?>">
                                    <td>
                                        <?= esc($line['name']) ?><br>
                                        <small><?= esc($line['item_number']) ?></small>
                                        <input type="hidden" name="items[<?= $lineNumber ?>][sale_line]" value="<?= $lineNumber ?>">
                                    </td>
                                    <td><?= esc(to_quantity_decimals($line['quantity_purchased'])) ?></td>
                                    <td>
                                        <input type="number" step="0.0001" min="0" max="<?= esc($available) ?>" class="form-control input-sm credit-note-quantity" name="items[<?= $lineNumber ?>][quantity]" value="<?= esc($quantity) ?>"<?= $available <= 0 ? ' disabled' : '' ?>>
                                    </td>
                                    <td><?= esc(to_quantity_decimals($available)) ?></td>
                                    <td><input type="number" step="0.0001" min="0" class="form-control input-sm" name="items[<?= $lineNumber ?>][unit_price]" value="<?= esc($unitPrice) ?>"<?= $available <= 0 ? ' disabled' : '' ?>></td>
                                    <td><input type="number" step="0.0001" min="0" class="form-control input-sm" name="items[<?= $lineNumber ?>][discount]" value="<?= esc($discount) ?>"<?= $available <= 0 ? ' disabled' : '' ?>></td>
                                    <td>
                                        <select name="items[<?= $lineNumber ?>][discount_type]" class="form-control input-sm"<?= $available <= 0 ? ' disabled' : '' ?>>
                                            <option value="<?= PERCENT ?>"<?= $discountType === PERCENT ? ' selected' : '' ?>><?= lang('CreditNotes.discount_percent') ?></option>
                                            <option value="1"<?= $discountType !== PERCENT ? ' selected' : '' ?>><?= lang('CreditNotes.discount_amount') ?></option>
                                        </select>
                                    </td>
                                    <td><input type="number" step="0.0001" min="0" class="form-control input-sm credit-note-tax" name="items[<?= $lineNumber ?>][tax_amount]" value="<?= esc($taxAmount) ?>"<?= $available <= 0 ? ' disabled' : '' ?>></td>
                                    <td><input type="text" maxlength="255" class="form-control input-sm" name="items[<?= $lineNumber ?>][description]" value="<?= esc($description) ?>"<?= $available <= 0 ? ' disabled' : '' ?>></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                <?php endif; ?>
            </div>
        </div>

        <div class="form-group">
            <label class="control-label col-sm-2" for="attachment"><?= lang('CreditNotes.attachments') ?></label>
            <div class="col-sm-4">
                <input type="file" name="attachment" id="attachment" class="form-control">
            </div>
            <div class="col-sm-6">
                <button type="submit" class="btn btn-primary"><?= lang('CreditNotes.save') ?></button>
                <a href="<?= site_url('credit_notes') ?>" class="btn btn-default"><?= lang('CreditNotes.cancel') ?></a>
            </div>
        </div>
    <?= form_close() ?>
<?php endif; ?>

<script type="text/javascript">
    document.querySelectorAll('.credit-note-quantity').forEach(function (quantityInput) {
        quantityInput.addEventListener('input', function () {
            const row = quantityInput.closest('tr');
            const taxInput = row.querySelector('.credit-note-tax');
            const originalQuantity = parseFloat(row.dataset.originalQuantity || '0');
            const originalTax = parseFloat(row.dataset.originalTax || '0');
            const quantity = parseFloat(quantityInput.value || '0');

            if (taxInput && originalQuantity > 0) {
                taxInput.value = (originalTax * quantity / originalQuantity).toFixed(4);
            }
        });
    });
</script>

<?= view('partial/footer') ?>
