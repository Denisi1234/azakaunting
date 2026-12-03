<?php

use App\Libraries\AzaIcons;

?>
<?= view('partial/header') ?>

<div class="aza-inv-shell aza-fullbleed">
    <div class="aza-inv-cp print_hide">
        <div class="aza-inv-cp-left">
            <a href="<?= site_url('items/overview') ?>" class="btn btn-default btn-sm">
                <?= AzaIcons::ui('arrow-left', 14) ?> Overview
            </a>
            <div class="aza-inv-breadcrumb aza-inv-d-only">
                <span class="aza-inv-breadcrumb-parent">Operations</span>
                <span class="aza-inv-breadcrumb-curr">Replenishment</span>
            </div>
        </div>
        <div class="aza-inv-cp-right">
            <form method="get" action="<?= site_url('purchase_orders/replenishment') ?>" class="form-inline" style="display: flex; gap: 6px; align-items: center;">
                <?= form_dropdown('location', $locations, $locationId, 'id="replenishment_location" class="form-control input-sm"') ?>
                <button type="submit" class="btn btn-default btn-sm">Apply</button>
            </form>
        </div>
    </div>

    <div class="aza-inv-canvas">
        <div class="aza-inv-container">
            <?php foreach (['error' => 'danger', 'success' => 'success'] as $key => $type): ?>
                <?php if ($notice = session()->getFlashdata($key)): ?>
                    <div class="alert alert-<?= $type ?>"><?= esc($notice) ?></div>
                <?php endif; ?>
            <?php endforeach; ?>

            <div class="aza-inv-sheet">
                <div class="aza-inv-overline">Reordering Rules</div>
                <h1 class="aza-inv-h1" style="margin-bottom: 6px;">Replenishment</h1>
                <p class="small text-muted" style="margin-bottom: 14px;">Planned stock includes outstanding draft and open purchase orders. Set a target quantity before creating a draft.</p>
                <?= form_open('purchase_orders/replenishment', ['id' => 'replenishment-form'], ['location' => $locationId]) ?>
                <div class="table-responsive">
                    <table class="aza-inv-table">
                        <thead><tr><th scope="col">Select</th><th scope="col">Product</th><th scope="col">On hand</th><th scope="col">Planned</th><th scope="col">Minimum</th><th scope="col">Target</th><th scope="col">To order</th></tr></thead>
                        <tbody>
                        <?php foreach ($items as $item): ?>
                            <?php
                            $id       = (int) $item['item_id'];
                            $minimum  = (float) $item['reorder_level'];
                            $forecast = (float) $item['on_hand'] + (float) $item['incoming'];
                            $target   = round($minimum * 2, 4);
                            ?>
                            <tr>
                                <td><input type="checkbox" name="selected[<?= $id ?>]" value="1" aria-label="<?= esc('Select ' . $item['name'], 'attr') ?>" <?= empty($item['supplier_id']) ? 'disabled' : '' ?>></td>
                                <td><strong><?= esc($item['name']) ?></strong> <small class="text-muted"><?= esc($item['item_number'] ?? '') ?></small>
                                    <?php if (empty($item['supplier_id'])): ?><div class="text-muted small">Supplier required</div><?php endif; ?>
                                </td>
                                <td><?= esc($item['on_hand']) ?></td><td><?= esc($item['incoming']) ?></td><td><?= esc($minimum) ?></td>
                                <td><input class="form-control input-sm" name="target[<?= $id ?>]" type="number" step="0.0001" min="<?= esc($minimum) ?>" value="<?= esc($target) ?>" aria-label="<?= esc('Target for ' . $item['name'], 'attr') ?>" data-forecast="<?= esc($forecast) ?>"></td>
                                <td><strong><output><?= esc(round($target - $forecast, 4)) ?></output></strong></td>
                            </tr>
                        <?php endforeach; ?>
                        <?php if ($items === []): ?><tr><td colspan="7" class="text-center text-muted" style="padding: 24px;">No products below minimum stock at this location.</td></tr><?php endif; ?>
                        </tbody>
                    </table>
                </div>
                <?php if ($items !== []): ?>
                    <div style="margin-top: 14px;">
                        <button type="submit" class="btn btn-primary btn-sm">Create draft purchase orders</button>
                    </div>
                <?php endif; ?>
                <?= form_close() ?>
            </div>
        </div>
    </div>
</div>
<script>
document.getElementById('replenishment-form').addEventListener('input', function (event) {
    const target = event.target;
    if (target.dataset.forecast !== undefined) {
        target.closest('tr').querySelector('output').value = Math.max(0, Number(target.value) - Number(target.dataset.forecast)).toFixed(4);
    }
});
</script>
<?= view('partial/footer') ?>
