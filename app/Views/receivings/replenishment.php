<?= view('partial/header') ?>
<h1>Replenishment</h1>
<?php foreach (['error' => 'danger', 'success' => 'success'] as $key => $type): ?>
    <?php if ($notice = session()->getFlashdata($key)): ?>
        <div class="alert alert-<?= $type ?>"><?= esc($notice) ?></div>
    <?php endif; ?>
<?php endforeach; ?>
<form method="get" action="<?= site_url('purchase_orders/replenishment') ?>" class="form-inline">
    <label for="replenishment_location">Location</label>
    <?= form_dropdown('location', $locations, $locationId, 'id="replenishment_location" class="form-control"') ?>
    <button type="submit" class="btn btn-default">Apply</button>
</form>
<p>Planned stock includes outstanding draft and open purchase orders. Set a target quantity before creating a draft.</p>
<?= form_open('purchase_orders/replenishment', ['id' => 'replenishment-form'], ['location' => $locationId]) ?>
<div class="table-responsive">
    <table class="table table-striped">
        <thead><tr><th scope="col">Select</th><th scope="col">Product</th><th scope="col">On hand</th><th scope="col">Planned</th><th scope="col">Minimum</th><th scope="col">Target</th><th scope="col">To order</th></tr></thead>
        <tbody>
        <?php foreach ($items as $item): ?>
            <?php
            $id = (int) $item['item_id'];
            $minimum = (float) $item['reorder_level'];
            $forecast = (float) $item['on_hand'] + (float) $item['incoming'];
            $target = round($minimum * 2, 4);
            ?>
            <tr>
                <td><input type="checkbox" name="selected[<?= $id ?>]" value="1" aria-label="<?= esc('Select ' . $item['name'], 'attr') ?>" <?= empty($item['supplier_id']) ? 'disabled' : '' ?>></td>
                <td><?= esc($item['name']) ?> <small><?= esc($item['item_number'] ?? '') ?></small>
                    <?php if (empty($item['supplier_id'])): ?><div class="text-muted">Supplier required</div><?php endif; ?>
                </td>
                <td><?= esc($item['on_hand']) ?></td><td><?= esc($item['incoming']) ?></td><td><?= esc($minimum) ?></td>
                <td><input class="form-control input-sm" name="target[<?= $id ?>]" type="number" step="0.0001" min="<?= esc($minimum) ?>" value="<?= esc($target) ?>" aria-label="<?= esc('Target for ' . $item['name'], 'attr') ?>" data-forecast="<?= esc($forecast) ?>"></td>
                <td><output><?= esc(round($target - $forecast, 4)) ?></output></td>
            </tr>
        <?php endforeach; ?>
        <?php if ($items === []): ?><tr><td colspan="7">No products below minimum stock at this location.</td></tr><?php endif; ?>
        </tbody>
    </table>
</div>
<?php if ($items !== []): ?><button type="submit" class="btn btn-primary">Create draft purchase orders</button><?php endif; ?>
<?= form_close() ?>
<script>
document.getElementById('replenishment-form').addEventListener('input', function (event) {
    const target = event.target;
    if (target.dataset.forecast !== undefined) {
        target.closest('tr').querySelector('output').value = Math.max(0, Number(target.value) - Number(target.dataset.forecast)).toFixed(4);
    }
});
</script>
<?= view('partial/footer') ?>
