<?= view('partial/header') ?>
<?= view('inventory/_odoo_shell') ?>

<div class="o-inv-shell aza-fullbleed">
    <?= view('inventory/_control_panel', [
        'cpTitle'        => 'Physical Inventory',
        'cpParentLabel'  => 'Inventory Overview',
        'cpParentUrl'    => site_url('inventory'),
        'cpExtraActions' => '<button type="submit" form="physical-apply-all-form" class="btn btn-odoo-primary btn-sm">Apply All</button>',
        'cpCount'        => count($rows),
    ]) ?>

    <div class="o-canvas">
        <form id="physical-apply-all-form" method="post" action="<?= site_url('inventory/physical_inventory_apply_all') ?>">
            <?= csrf_field() ?>

            <?php if (empty($rows)): ?>
                <div class="o-empty-state">No inventory items found.</div>
            <?php else: ?>
                <div class="o-sheet-table-wrap o-desktop-only">
                    <table class="table table-hover o-table">
                        <thead>
                            <tr>
                                <th>Product</th>
                                <th>Location</th>
                                <th style="text-align:right;">On Hand</th>
                                <th style="width:130px;">Counted</th>
                                <th style="text-align:right;">Difference</th>
                                <th style="width:100px;"></th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($rows as $r): ?>
                                <?php
                                $onHand    = (float) $r['on_hand'];
                                $searchStr = strtolower(($r['name'] ?? '') . ' ' . ($r['item_number'] ?? '') . ' ' . ($r['location_name'] ?? ''));
                                ?>
                                <tr data-o-search="<?= esc($searchStr, 'attr') ?>" data-onhand="<?= esc((string) $onHand, 'attr') ?>">
                                    <td>
                                        <strong><?= esc($r['name']) ?></strong>
                                        <?php if (! empty($r['item_number'])): ?>
                                            <div style="font-size:11px; color:#6c757d;"><?= esc($r['item_number']) ?></div>
                                        <?php endif; ?>
                                        <input type="hidden" name="item_id[]" value="<?= (int) $r['item_id'] ?>">
                                        <input type="hidden" name="location_id[]" value="<?= (int) $r['location_id'] ?>">
                                    </td>
                                    <td><?= esc($r['location_name']) ?></td>
                                    <td style="text-align:right;"><?= esc((string) $onHand) ?></td>
                                    <td>
                                        <input type="number" step="0.001" name="counted_qty[]" class="form-control input-sm o-counted-input" value="<?= esc((string) $onHand, 'attr') ?>">
                                    </td>
                                    <td style="text-align:right;" class="o-diff-cell">0</td>
                                    <td style="text-align:right;">
                                        <button type="button" class="btn btn-odoo-secondary btn-xs o-single-apply-btn"
                                                data-item-id="<?= (int) $r['item_id'] ?>"
                                                data-location-id="<?= (int) $r['location_id'] ?>">Apply</button>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>

                <div class="o-mobile-card-list">
                    <?php foreach ($rows as $r): ?>
                        <?php
                        $onHand    = (float) $r['on_hand'];
                        $searchStr = strtolower(($r['name'] ?? '') . ' ' . ($r['item_number'] ?? '') . ' ' . ($r['location_name'] ?? ''));
                        ?>
                        <div class="o-mobile-card" data-o-search="<?= esc($searchStr, 'attr') ?>" data-onhand="<?= esc((string) $onHand, 'attr') ?>">
                            <div style="display:flex; justify-content:space-between; gap:8px; margin-bottom:6px;">
                                <strong><?= esc($r['name']) ?></strong>
                                <span style="font-size:12px; color:#6c757d;"><?= esc($r['location_name']) ?></span>
                            </div>
                            <div style="display:flex; align-items:center; justify-content:space-between; gap:8px;">
                                <span style="font-size:12px; color:#495057;">On Hand: <strong><?= esc((string) $onHand) ?></strong></span>
                                <div style="display:flex; align-items:center; gap:6px;">
                                    <input type="number" step="0.001" class="form-control input-sm o-mobile-counted" value="<?= esc((string) $onHand, 'attr') ?>" style="width:88px;">
                                    <button type="button" class="btn btn-odoo-primary btn-xs o-mobile-apply-btn"
                                            data-item-id="<?= (int) $r['item_id'] ?>"
                                            data-location-id="<?= (int) $r['location_id'] ?>">Apply</button>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </form>

        <form id="single-physical-apply-form" method="post" action="<?= site_url('inventory/physical_inventory_apply') ?>" style="display:none;">
            <?= csrf_field() ?>
            <input type="hidden" name="item_id" id="single_item_id">
            <input type="hidden" name="location_id" id="single_location_id">
            <input type="hidden" name="counted_qty" id="single_counted_qty">
        </form>
    </div>
</div>

<style>
.o-mobile-card-list { display: none; }
@media (max-width: 767px) {
    .o-mobile-card-list {
        display: block;
        margin: -10px -12px 0;
    }
    .o-mobile-card {
        background: #ffffff;
        border-bottom: 1px solid #dee2e6;
        padding: 12px;
    }
}
</style>

<script>
document.addEventListener('input', function (e) {
    if (e.target.classList.contains('o-counted-input')) {
        const row = e.target.closest('tr');
        const onHand = parseFloat(row.getAttribute('data-onhand') || '0');
        const counted = parseFloat(e.target.value || '0');
        const diff = +(counted - onHand).toFixed(3);
        const cell = row.querySelector('.o-diff-cell');
        cell.textContent = diff > 0 ? '+' + diff : String(diff);
        cell.style.color = diff > 0 ? '#008818' : (diff < 0 ? '#d23f3a' : '#495057');
    }
});

document.addEventListener('click', function (e) {
    const btn = e.target.closest('.o-single-apply-btn, .o-mobile-apply-btn');
    if (!btn) return;
    const container = btn.closest('tr, .o-mobile-card');
    const inp = container.querySelector('.o-counted-input, .o-mobile-counted');
    document.getElementById('single_item_id').value = btn.getAttribute('data-item-id');
    document.getElementById('single_location_id').value = btn.getAttribute('data-location-id');
    document.getElementById('single_counted_qty').value = inp ? inp.value : '0';
    document.getElementById('single-physical-apply-form').submit();
});
</script>

<?= view('partial/footer') ?>
