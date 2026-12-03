<?= view('partial/header') ?>
<?= view('inventory/_odoo_shell') ?>

<div class="o-inv-shell aza-fullbleed">
    <?= view('inventory/_control_panel', [
        'cpTitle'        => 'Scraps',
        'cpParentLabel'  => 'Inventory Overview',
        'cpParentUrl'    => site_url('inventory'),
        'cpExtraActions' => '<button type="button" id="toggleScrapFormBtn" class="btn btn-odoo-primary btn-sm">New</button>',
        'cpCount'        => count($scraps),
    ]) ?>

    <div class="o-canvas">
        <div id="scrapCreateSheet" class="o-scrap-sheet" style="display:<?= empty($scraps) ? 'block' : 'none' ?>;">
            <form method="post" action="<?= site_url('inventory/scrap_save') ?>">
                <?= csrf_field() ?>
                <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:12px;">
                    <strong style="font-size:15px;">New Scrap Order</strong>
                    <button type="submit" class="btn btn-odoo-primary btn-sm">Confirm</button>
                </div>
                <div class="row">
                    <div class="col-xs-12 col-sm-4">
                        <div class="form-group">
                            <label>Product</label>
                            <select name="item_id" class="form-control input-sm" required>
                                <option value="">Select Product...</option>
                                <?php foreach ($items as $it): ?>
                                    <option value="<?= (int) $it['item_id'] ?>"><?= esc($it['name']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>
                    <div class="col-xs-12 col-sm-3">
                        <div class="form-group">
                            <label>Location</label>
                            <select name="location_id" class="form-control input-sm">
                                <?php foreach ($locations as $loc): ?>
                                    <option value="<?= (int) $loc['location_id'] ?>"><?= esc($loc['location_name']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>
                    <div class="col-xs-6 col-sm-2">
                        <div class="form-group">
                            <label>Quantity</label>
                            <input type="number" step="0.001" min="0.001" name="quantity" class="form-control input-sm" value="1" required>
                        </div>
                    </div>
                    <div class="col-xs-6 col-sm-3">
                        <div class="form-group">
                            <label>Scrap Reason</label>
                            <input type="text" name="reason" class="form-control input-sm" placeholder="Damaged / Expired">
                        </div>
                    </div>
                </div>
            </form>
        </div>

        <?php if (empty($scraps)): ?>
            <div class="o-empty-state">No scrap orders yet.</div>
        <?php else: ?>
            <div class="o-sheet-table-wrap o-desktop-only">
                <table class="table table-hover o-table">
                    <thead>
                        <tr>
                            <th>Reference</th>
                            <th>Date</th>
                            <th>Product</th>
                            <th>Location</th>
                            <th style="text-align:right;">Quantity</th>
                            <th>Reason</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($scraps as $s): ?>
                            <?php $searchStr = strtolower(($s['reference'] ?? '') . ' ' . ($s['item_name'] ?? '') . ' ' . ($s['reason'] ?? '')); ?>
                            <tr data-o-search="<?= esc($searchStr, 'attr') ?>">
                                <td><strong class="o-teal-link"><?= esc($s['reference']) ?></strong></td>
                                <td><?= esc((string) $s['created_at']) ?></td>
                                <td><?= esc($s['item_name'] ?? '—') ?></td>
                                <td><?= esc($s['location_name'] ?? 'WH/Stock') ?></td>
                                <td style="text-align:right; font-weight:600; color:#d23f3a;">-<?= esc((string) (float) $s['quantity']) ?></td>
                                <td><?= esc($s['reason'] ?: '—') ?></td>
                                <td><span class="o-pill o-pill-done"><?= esc(ucfirst($s['status'])) ?></span></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

            <div class="o-mobile-card-list">
                <?php foreach ($scraps as $s): ?>
                    <?php $searchStr = strtolower(($s['reference'] ?? '') . ' ' . ($s['item_name'] ?? '') . ' ' . ($s['reason'] ?? '')); ?>
                    <div class="o-mobile-card" data-o-search="<?= esc($searchStr, 'attr') ?>">
                        <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:4px;">
                            <strong><?= esc($s['reference']) ?></strong>
                            <span class="o-pill o-pill-done"><?= esc(ucfirst($s['status'])) ?></span>
                        </div>
                        <div style="font-size:13px; color:#212529;"><?= esc($s['item_name'] ?? '—') ?> · <strong><?= esc((string) (float) $s['quantity']) ?></strong></div>
                        <div style="font-size:11.5px; color:#6c757d; margin-top:2px;"><?= esc($s['created_at']) ?><?= ! empty($s['reason']) ? ' · ' . esc($s['reason']) : '' ?></div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</div>

<style>
.o-scrap-sheet {
    background: #ffffff;
    border: 1px solid #dee2e6;
    border-radius: 6px;
    padding: 16px;
    margin-bottom: 14px;
}
.o-mobile-card-list { display: none; }
@media (max-width: 767px) {
    .o-mobile-card-list { display: block; margin: -10px -12px 0; }
    .o-mobile-card { background: #ffffff; border-bottom: 1px solid #dee2e6; padding: 12px; }
}
</style>

<script>
document.getElementById('toggleScrapFormBtn').addEventListener('click', function () {
    const sheet = document.getElementById('scrapCreateSheet');
    sheet.style.display = sheet.style.display === 'none' ? 'block' : 'none';
});
</script>

<?= view('partial/footer') ?>
