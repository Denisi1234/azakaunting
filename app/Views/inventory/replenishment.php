<?= view('partial/header') ?>
<?= view('inventory/_odoo_shell') ?>

<div class="o-inv-shell aza-fullbleed">
    <?= view('inventory/_control_panel', [
        'cpTitle'       => 'Replenishment',
        'cpParentLabel' => 'Inventory Overview',
        'cpParentUrl'   => site_url('inventory'),
        'cpFilterChip'  => 'To Reorder',
        'cpCount'       => count($rows),
    ]) ?>

    <div class="o-canvas">
        <?php if (empty($rows)): ?>
            <div class="o-empty-state">
                <p style="font-size:15px; font-weight:600; color:#212529; margin-bottom:4px;">All stock levels are healthy</p>
                <p style="margin:0;">No products are currently at or below their minimum reorder quantity.</p>
            </div>
        <?php else: ?>
            <div class="o-sheet-table-wrap o-desktop-only">
                <table class="table table-hover o-table">
                    <thead>
                        <tr>
                            <th>Product</th>
                            <th style="text-align:right;">On Hand</th>
                            <th style="text-align:right;">Min</th>
                            <th style="width:120px;">To Order</th>
                            <th style="width:120px;"></th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($rows as $r): ?>
                            <?php $suggested = max(1, (float) $r['reorder_level'] - (float) $r['on_hand']); ?>
                            <tr data-o-search="<?= esc(strtolower($r['name']), 'attr') ?>">
                                <td><strong><?= esc($r['name']) ?></strong></td>
                                <td style="text-align:right; color:#d23f3a; font-weight:600;"><?= esc((string) (float) $r['on_hand']) ?></td>
                                <td style="text-align:right;"><?= esc((string) (float) $r['reorder_level']) ?></td>
                                <td colspan="2">
                                    <form method="post" action="<?= site_url('inventory/replenishment_order') ?>" style="display:flex; gap:8px; align-items:center;">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="item_id" value="<?= (int) $r['item_id'] ?>">
                                        <input type="number" step="0.001" min="0.001" name="order_qty" class="form-control input-sm" value="<?= esc((string) $suggested, 'attr') ?>" style="width:96px;">
                                        <button type="submit" class="btn btn-odoo-primary btn-xs">Order Once</button>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

            <div class="o-mobile-card-list">
                <?php foreach ($rows as $r): ?>
                    <?php $suggested = max(1, (float) $r['reorder_level'] - (float) $r['on_hand']); ?>
                    <div class="o-mobile-card" data-o-search="<?= esc(strtolower($r['name']), 'attr') ?>">
                        <div style="display:flex; justify-content:space-between; margin-bottom:6px;">
                            <strong><?= esc($r['name']) ?></strong>
                            <span style="font-size:12px; color:#d23f3a; font-weight:600;">On Hand: <?= esc((string) (float) $r['on_hand']) ?> / Min: <?= esc((string) (float) $r['reorder_level']) ?></span>
                        </div>
                        <form method="post" action="<?= site_url('inventory/replenishment_order') ?>" style="display:flex; gap:8px; align-items:center;">
                            <?= csrf_field() ?>
                            <input type="hidden" name="item_id" value="<?= (int) $r['item_id'] ?>">
                            <input type="number" step="0.001" min="0.001" name="order_qty" class="form-control input-sm" value="<?= esc((string) $suggested, 'attr') ?>" style="flex:1;">
                            <button type="submit" class="btn btn-odoo-primary btn-sm">Order Once</button>
                        </form>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</div>

<style>
.o-mobile-card-list { display: none; }
@media (max-width: 767px) {
    .o-mobile-card-list { display: block; margin: -10px -12px 0; }
    .o-mobile-card { background: #ffffff; border-bottom: 1px solid #dee2e6; padding: 12px; }
}
</style>

<?= view('partial/footer') ?>
