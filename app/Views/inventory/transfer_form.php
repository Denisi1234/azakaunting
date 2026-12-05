<?= view('partial/header') ?>
<?= view('inventory/_odoo_shell') ?>

<?php
$opType  = (string) ($picking['operation_type'] ?? 'receipts');
$opTitle = match ($opType) {
    'deliveries' => 'Delivery Orders',
    'internal'   => 'Internal Transfers',
    default      => 'Receipts',
};
$status = strtolower((string) ($picking['status'] ?? 'draft'));
?>

<div class="o-inv-shell aza-fullbleed">
    <?php if ($error = session()->getFlashdata('error')): ?>
        <div class="alert alert-danger" role="alert"><?= esc($error) ?></div>
    <?php endif; ?>
    <form method="post" action="<?= site_url('inventory/transfer_save') ?>">
        <?= csrf_field() ?>
        <input type="hidden" name="picking_id" value="<?= (int) $picking['picking_id'] ?>">
        <input type="hidden" name="operation_type" value="<?= esc($opType, 'attr') ?>">

        <?= view('inventory/_control_panel', [
            'cpTitle'       => $picking['reference'],
            'cpParentLabel' => $opTitle,
            'cpParentUrl'   => site_url("inventory/operations/{$opType}"),
            'cpNewUrl'      => site_url("inventory/transfer/0?type={$opType}"),
            'cpCount'       => -1,
            'cpShowSearch'  => false,
        ]) ?>

        <div class="o-form-statusbar-bar">
            <div class="o-form-actions">
                <?php if ($status === 'draft'): ?>
                    <button type="submit" name="workflow_action" value="mark_todo" class="btn btn-odoo-primary btn-sm">Mark as To Do</button>
                <?php endif; ?>
                <?php if (in_array($status, ['draft', 'ready'], true)): ?>
                    <?php if ($opType === 'internal'): ?>
                        <a href="<?= site_url('stock_transfers') ?>" class="btn btn-odoo-primary btn-sm">Stock Transfers</a>
                    <?php else: ?>
                        <button type="submit" name="workflow_action" value="validate" class="btn <?= $status === 'ready' ? 'btn-odoo-primary' : 'btn-odoo-secondary' ?> btn-sm">Validate</button>
                    <?php endif; ?>
                    <button type="submit" name="workflow_action" value="cancel" class="btn btn-odoo-secondary btn-sm">Cancel</button>
                <?php endif; ?>
                <button type="submit" name="workflow_action" value="save" class="btn btn-odoo-secondary btn-sm">Save</button>
            </div>

            <div class="o-statusbar-steps">
                <?php
                $steps = $status === 'cancelled'
                    ? ['draft' => 'Draft', 'ready' => 'Ready', 'cancelled' => 'Cancelled']
                    : ['draft' => 'Draft', 'ready' => 'Ready', 'done' => 'Done'];
?>
                <?php foreach ($steps as $stKey => $stLabel): ?>
                    <span class="o-step-item <?= $status === $stKey ? 'is-current' : '' ?>">
                        <?= esc($stLabel) ?>
                    </span>
                <?php endforeach; ?>
            </div>
        </div>

        <div class="o-canvas">
            <div class="o-form-sheet">
                <div class="o-sheet-title-row">
                    <label class="o-star-toggle" title="Urgent">
                        <input type="checkbox" name="is_urgent" value="1" <?= ! empty($picking['is_urgent']) ? 'checked' : '' ?>>
                        <span>★</span>
                    </label>
                    <h2 style="margin:0; font-size:22px; font-weight:700;"><?= esc($picking['reference']) ?></h2>
                </div>

                <div class="row" style="margin-top:16px;">
                    <div class="col-xs-12 col-md-6">
                        <div class="form-group">
                            <label><?= $opType === 'deliveries' ? 'Delivery Address / Contact' : 'Receive From / Contact' ?></label>
                            <input type="text" name="partner_name" class="form-control input-sm" value="<?= esc($picking['partner_name'] ?? '', 'attr') ?>" placeholder="Vendor / Customer">
                        </div>
                        <div class="form-group">
                            <label>Warehouse Location</label>
                            <select name="location_id" class="form-control input-sm">
                                <?php foreach ($locations as $loc): ?>
                                    <option value="<?= (int) $loc['location_id'] ?>" <?= (int) $picking['location_id'] === (int) $loc['location_id'] ? 'selected' : '' ?>>
                                        <?= esc($loc['location_name']) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>
                    <div class="col-xs-12 col-md-6">
                        <div class="form-group">
                            <label>Scheduled Date</label>
                            <input type="datetime-local" name="scheduled_date" class="form-control input-sm" value="<?= esc(str_replace(' ', 'T', substr((string) $picking['scheduled_date'], 0, 16)), 'attr') ?>">
                        </div>
                        <div class="form-group">
                            <label>Source Document</label>
                            <input type="text" name="source_document" class="form-control input-sm" value="<?= esc($picking['source_document'] ?? '', 'attr') ?>" placeholder="e.g. PO0001">
                        </div>
                    </div>
                </div>

                <ul class="nav nav-tabs o-sheet-tabs" style="margin-top:14px;">
                    <li class="active"><a href="#tab-ops" data-toggle="tab">Operations</a></li>
                    <li><a href="#tab-info" data-toggle="tab">Additional Info</a></li>
                    <li><a href="#tab-note" data-toggle="tab">Note</a></li>
                </ul>

                <div class="tab-content" style="padding-top:14px;">
                    <div class="tab-pane active" id="tab-ops">
                        <div class="table-responsive">
                            <table class="table o-table" id="picking-lines-table">
                                <thead>
                                    <tr>
                                        <th>Product</th>
                                        <th style="width:120px;">Demand</th>
                                        <th style="width:120px;">Done</th>
                                        <th style="width:44px;"></th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($lines as $line): ?>
                                        <tr>
                                            <td>
                                                <select name="line_item_id[]" class="form-control input-sm">
                                                    <?php foreach ($items as $it): ?>
                                                        <option value="<?= (int) $it['item_id'] ?>" <?= (int) $line['item_id'] === (int) $it['item_id'] ? 'selected' : '' ?>>
                                                            <?= esc($it['name']) ?>
                                                        </option>
                                                    <?php endforeach; ?>
                                                </select>
                                            </td>
                                            <td><input type="number" step="0.001" name="line_demand_qty[]" class="form-control input-sm" value="<?= esc((string) $line['demand_qty'], 'attr') ?>"></td>
                                            <td><input type="number" step="0.001" name="line_done_qty[]" class="form-control input-sm" value="<?= esc((string) $line['done_qty'], 'attr') ?>"></td>
                                            <td><button type="button" class="btn btn-xs btn-default remove-line-btn" title="Remove">&times;</button></td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                        <button type="button" id="add-picking-line" class="btn btn-link btn-sm o-teal-link" style="padding-left:0; margin-top:6px;">+ Add a Product</button>
                    </div>

                    <div class="tab-pane" id="tab-info">
                        <div class="row">
                            <div class="col-xs-12 col-sm-6">
                                <p class="text-muted" style="font-size:13px;">
                                    <strong>Operation Type:</strong> <?= esc($opTitle) ?><br>
                                    <strong>Status:</strong> <?= esc(ucfirst($status)) ?>
                                </p>
                            </div>
                        </div>
                    </div>

                    <div class="tab-pane" id="tab-note">
                        <textarea name="note" class="form-control" rows="4" placeholder="Add an internal note..."><?= esc($picking['note'] ?? '') ?></textarea>
                    </div>
                </div>
            </div>
        </div>
    </form>
</div>

<template id="picking-line-template">
    <tr>
        <td>
            <select name="line_item_id[]" class="form-control input-sm">
                <?php foreach ($items as $it): ?>
                    <option value="<?= (int) $it['item_id'] ?>"><?= esc($it['name']) ?></option>
                <?php endforeach; ?>
            </select>
        </td>
        <td><input type="number" step="0.001" name="line_demand_qty[]" class="form-control input-sm" value="1"></td>
        <td><input type="number" step="0.001" name="line_done_qty[]" class="form-control input-sm" value="0"></td>
        <td><button type="button" class="btn btn-xs btn-default remove-line-btn" title="Remove">&times;</button></td>
    </tr>
</template>

<style>
.o-form-statusbar-bar {
    background: #ffffff;
    border-bottom: 1px solid #dee2e6;
    padding: 8px 16px;
    display: flex;
    flex-wrap: wrap;
    justify-content: space-between;
    align-items: center;
    gap: 10px;
}
.o-form-actions {
    display: flex;
    flex-wrap: wrap;
    gap: 6px;
}
.o-statusbar-steps {
    display: inline-flex;
    align-items: center;
    border: 1px solid #dee2e6;
    border-radius: 6px;
    overflow: hidden;
}
.o-step-item {
    padding: 4px 12px;
    font-size: 12px;
    font-weight: 600;
    color: #6c757d;
    background: #ffffff;
    border-left: 1px solid #dee2e6;
}
.o-step-item:first-child {
    border-left: 0;
}
.o-step-item.is-current {
    background: #e6f2f3;
    color: #017E84;
}
.o-form-sheet {
    max-width: 1140px;
    margin: 0 auto;
    background: #ffffff;
    border: 1px solid #dee2e6;
    border-radius: 6px;
    padding: 20px 24px;
}
.o-sheet-title-row {
    display: flex;
    align-items: center;
    gap: 10px;
}
.o-star-toggle {
    cursor: pointer;
    margin: 0;
    font-size: 20px;
    line-height: 1;
    color: #cbd5e1;
}
.o-star-toggle input {
    display: none;
}
.o-star-toggle input:checked + span {
    color: #f59e0b;
}
@media (max-width: 767px) {
    .o-form-statusbar-bar {
        padding: 8px 12px;
    }
    .o-form-sheet {
        padding: 14px 12px;
        border-radius: 0;
        border-left: 0;
        border-right: 0;
    }
    #picking-lines-table select {
        min-width: 170px;
    }
    #picking-lines-table input[type="number"] {
        min-width: 78px;
    }
}
</style>

<script>
document.getElementById('add-picking-line').addEventListener('click', function () {
    const tpl = document.getElementById('picking-line-template');
    const tbody = document.querySelector('#picking-lines-table tbody');
    tbody.appendChild(tpl.content.cloneNode(true));
});
document.addEventListener('click', function (e) {
    if (e.target.classList.contains('remove-line-btn')) {
        e.target.closest('tr').remove();
    }
});
</script>

<?= view('partial/footer') ?>
