<?= view('partial/header') ?>
<?= view('inventory/_odoo_shell') ?>

<?php
$title = match ($section) {
    'moves'    => 'Moves History',
    'analysis' => 'Moves Analysis',
    'returns'  => 'Returns',
    default    => 'Stock',
};
$filterChip = $section === 'moves' || $section === 'analysis' ? 'Done' : null;
?>

<div class="o-inv-shell aza-fullbleed">
    <?= view('inventory/_control_panel', [
        'cpTitle'       => $title,
        'cpParentLabel' => 'Inventory Overview',
        'cpParentUrl'   => site_url('inventory'),
        'cpFilterChip'  => $filterChip,
        'cpCount'       => count($rows),
        'activeView'    => $section,
        'cpViews'       => [
            ['key' => 'stock', 'url' => site_url('inventory/reporting/stock'), 'icon' => 'glyphicon-th-list', 'label' => 'Stock'],
            ['key' => 'moves', 'url' => site_url('inventory/reporting/moves'), 'icon' => 'glyphicon-transfer', 'label' => 'Moves History'],
            ['key' => 'analysis', 'url' => site_url('inventory/reporting/analysis'), 'icon' => 'glyphicon-stats', 'label' => 'Moves Analysis'],
            ['key' => 'returns', 'url' => site_url('inventory/reporting/returns'), 'icon' => 'glyphicon-repeat', 'label' => 'Returns'],
        ],
    ]) ?>

    <div class="o-canvas">
        <div class="o-report-layout <?= $section === 'stock' && ! empty($categories) ? 'has-sidebar' : '' ?>">
            <?php if ($section === 'stock' && ! empty($categories)): ?>
                <aside class="o-report-sidebar o-desktop-only">
                    <div class="o-sidebar-heading">Category</div>
                    <a href="<?= site_url('inventory/reporting/stock') ?>" class="o-sidebar-link <?= empty($category) ? 'is-active' : '' ?>">
                        <span>All</span>
                    </a>
                    <?php foreach ($categories as $cat): ?>
                        <a href="<?= site_url('inventory/reporting/stock?category=' . urlencode((string) $cat['category'])) ?>"
                           class="o-sidebar-link <?= ($category ?? '') === $cat['category'] ? 'is-active' : '' ?>">
                            <span><?= esc($cat['category']) ?></span>
                            <span style="color:#6c757d; font-size:11px;"><?= (int) $cat['cnt'] ?></span>
                        </a>
                    <?php endforeach; ?>
                </aside>
            <?php endif; ?>

            <div style="min-width:0; flex:1;">
                <?php if (empty($rows)): ?>
                    <div class="o-empty-state">No records found for <?= esc(strtolower($title)) ?>.</div>
                <?php elseif ($section === 'moves'): ?>
                    <div class="o-sheet-table-wrap o-desktop-only">
                        <table class="table table-hover o-table">
                            <thead><tr><th>Date</th><th>Reference</th><th>Product</th><th>Location</th><th style="text-align:right;">Quantity</th><th>Status</th></tr></thead>
                            <tbody>
                                <?php foreach ($rows as $r): ?>
                                    <?php
                                    $qty       = (float) $r['trans_inventory'];
                                    $searchStr = strtolower(($r['item_name'] ?? '') . ' ' . ($r['trans_comment'] ?? '') . ' ' . ($r['location_name'] ?? ''));
                                    ?>
                                    <tr data-o-search="<?= esc($searchStr, 'attr') ?>">
                                        <td><?= esc($r['trans_date']) ?></td>
                                        <td><span class="o-teal-link"><?= esc($r['trans_comment'] ?: ('MV/' . $r['trans_id'])) ?></span></td>
                                        <td><?= esc($r['item_name'] ?? '—') ?></td>
                                        <td><?= esc($r['location_name'] ?? 'WH/Stock') ?></td>
                                        <td style="text-align:right; font-weight:600; color:<?= $qty < 0 ? '#d23f3a' : '#008818' ?>;"><?= esc((string) $qty) ?></td>
                                        <td><span class="o-pill o-pill-done">Done</span></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>

                    <div class="o-mobile-card-list">
                        <?php foreach ($rows as $r): ?>
                            <?php
                            $qty       = (float) $r['trans_inventory'];
                            $searchStr = strtolower(($r['item_name'] ?? '') . ' ' . ($r['trans_comment'] ?? '') . ' ' . ($r['location_name'] ?? ''));
                            ?>
                            <div class="o-mobile-card" data-o-search="<?= esc($searchStr, 'attr') ?>">
                                <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:4px;">
                                    <strong class="o-teal-link"><?= esc($r['trans_comment'] ?: ('MV/' . $r['trans_id'])) ?></strong>
                                    <span class="o-pill o-pill-done">Done</span>
                                </div>
                                <div style="display:flex; justify-content:space-between; font-size:13px;">
                                    <span><?= esc($r['item_name'] ?? '—') ?></span>
                                    <strong style="color:<?= $qty < 0 ? '#d23f3a' : '#008818' ?>;"><?= esc((string) $qty) ?></strong>
                                </div>
                                <div style="font-size:11px; color:#6c757d; margin-top:2px;"><?= esc($r['trans_date']) ?> · <?= esc($r['location_name'] ?? 'WH/Stock') ?></div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php elseif ($section === 'analysis'): ?>
                    <div class="o-sheet-table-wrap o-desktop-only">
                        <table class="table table-hover o-table">
                            <thead><tr><th>Product</th><th style="text-align:right;">Moves</th><th style="text-align:right;">In</th><th style="text-align:right;">Out</th><th style="text-align:right;">Net</th></tr></thead>
                            <tbody>
                                <?php foreach ($rows as $r): ?>
                                    <tr data-o-search="<?= esc(strtolower($r['item_name'] ?? ''), 'attr') ?>">
                                        <td><strong><?= esc($r['item_name'] ?? '—') ?></strong></td>
                                        <td style="text-align:right;"><?= (int) ($r['move_count'] ?? 0) ?></td>
                                        <td style="text-align:right; color:#008818;">+<?= esc((string) (float) $r['qty_in']) ?></td>
                                        <td style="text-align:right; color:#d23f3a;">-<?= esc((string) (float) $r['qty_out']) ?></td>
                                        <td style="text-align:right;"><strong><?= esc((string) (float) $r['net_qty']) ?></strong></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>

                    <div class="o-mobile-card-list">
                        <?php foreach ($rows as $r): ?>
                            <div class="o-mobile-card" data-o-search="<?= esc(strtolower($r['item_name'] ?? ''), 'attr') ?>">
                                <div style="font-weight:600; margin-bottom:4px;"><?= esc($r['item_name'] ?? '—') ?></div>
                                <div style="display:flex; justify-content:space-between; font-size:12px;">
                                    <span style="color:#008818;">In: +<?= esc((string) (float) $r['qty_in']) ?></span>
                                    <span style="color:#d23f3a;">Out: -<?= esc((string) (float) $r['qty_out']) ?></span>
                                    <strong>Net: <?= esc((string) (float) $r['net_qty']) ?></strong>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php elseif ($section === 'returns'): ?>
                    <div class="o-sheet-table-wrap o-desktop-only">
                        <table class="table table-hover o-table">
                            <thead><tr><th>Date</th><th>Reference</th><th>Product</th><th>Location</th><th style="text-align:right;">Quantity</th></tr></thead>
                            <tbody>
                                <?php foreach ($rows as $r): ?>
                                    <tr data-o-search="<?= esc(strtolower(($r['item_name'] ?? '') . ' ' . ($r['trans_comment'] ?? '')), 'attr') ?>">
                                        <td><?= esc($r['trans_date']) ?></td>
                                        <td><span class="o-teal-link"><?= esc($r['trans_comment'] ?: '—') ?></span></td>
                                        <td><?= esc($r['item_name'] ?? '—') ?></td>
                                        <td><?= esc($r['location_name'] ?? 'WH/Stock') ?></td>
                                        <td style="text-align:right;"><strong><?= esc((string) (float) $r['trans_inventory']) ?></strong></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>

                    <div class="o-mobile-card-list">
                        <?php foreach ($rows as $r): ?>
                            <div class="o-mobile-card" data-o-search="<?= esc(strtolower(($r['item_name'] ?? '') . ' ' . ($r['trans_comment'] ?? '')), 'attr') ?>">
                                <div style="display:flex; justify-content:space-between;">
                                    <strong><?= esc($r['item_name'] ?? '—') ?></strong>
                                    <strong><?= esc((string) (float) $r['trans_inventory']) ?></strong>
                                </div>
                                <div style="font-size:11.5px; color:#6c757d; margin-top:2px;"><?= esc($r['trans_date']) ?> · <?= esc($r['trans_comment'] ?: '—') ?></div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php else: ?>
                    <?php
                    $totalQty = 0.0;
                    $totalVal = 0.0;

                    foreach ($rows as $r) {
                        $q = (float) $r['on_hand'];
                        $totalQty += $q;
                        $totalVal += $q * (float) ($r['cost_price'] ?? 0);
                    }
                    ?>
                    <div class="o-sheet-table-wrap o-desktop-only">
                        <table class="table table-hover o-table">
                            <thead>
                                <tr>
                                    <th>Product</th>
                                    <th>Category</th>
                                    <th>Location</th>
                                    <th style="text-align:right;">On Hand</th>
                                    <th style="text-align:right;">Unit Cost</th>
                                    <th style="text-align:right;">Total Value</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($rows as $r): ?>
                                    <?php
                                    $qty       = (float) $r['on_hand'];
                                    $cost      = (float) ($r['cost_price'] ?? 0);
                                    $val       = $qty * $cost;
                                    $searchStr = strtolower(($r['name'] ?? '') . ' ' . ($r['category'] ?? '') . ' ' . ($r['location_name'] ?? ''));
                                    ?>
                                    <tr data-o-search="<?= esc($searchStr, 'attr') ?>">
                                        <td><strong><?= esc($r['name']) ?></strong></td>
                                        <td><?= esc($r['category'] ?: '—') ?></td>
                                        <td><?= esc($r['location_name']) ?></td>
                                        <td style="text-align:right;" class="o-teal-link"><?= esc((string) $qty) ?></td>
                                        <td style="text-align:right;"><?= esc(to_currency($cost)) ?></td>
                                        <td style="text-align:right;" class="o-teal-link"><?= esc(to_currency($val)) ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                            <tfoot>
                                <tr style="background:#f8f9fa; font-weight:700;">
                                    <td colspan="3">Total</td>
                                    <td style="text-align:right;"><?= esc((string) $totalQty) ?></td>
                                    <td></td>
                                    <td style="text-align:right;"><?= esc(to_currency($totalVal)) ?></td>
                                </tr>
                            </tfoot>
                        </table>
                    </div>

                    <div class="o-mobile-card-list">
                        <?php foreach ($rows as $r): ?>
                            <?php
                            $qty       = (float) $r['on_hand'];
                            $cost      = (float) ($r['cost_price'] ?? 0);
                            $searchStr = strtolower(($r['name'] ?? '') . ' ' . ($r['category'] ?? '') . ' ' . ($r['location_name'] ?? ''));
                            ?>
                            <div class="o-mobile-card" data-o-search="<?= esc($searchStr, 'attr') ?>">
                                <div style="display:flex; justify-content:space-between; margin-bottom:4px;">
                                    <strong><?= esc($r['name']) ?></strong>
                                    <strong class="o-teal-link"><?= esc((string) $qty) ?> On Hand</strong>
                                </div>
                                <div style="display:flex; justify-content:space-between; font-size:12px; color:#6c757d;">
                                    <span><?= esc($r['location_name']) ?></span>
                                    <span>Value: <?= esc(to_currency($qty * $cost)) ?></span>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<style>
.o-report-layout {
    display: flex;
    gap: 16px;
    align-items: flex-start;
}
.o-report-sidebar {
    width: 210px;
    flex: 0 0 210px;
    background: #ffffff;
    border: 1px solid #dee2e6;
    border-radius: 6px;
    padding: 10px 8px;
}
.o-sidebar-heading {
    font-size: 11px;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: 0.04em;
    color: #6c757d;
    padding: 4px 8px 6px;
}
.o-sidebar-link {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: 5px 8px;
    border-radius: 4px;
    font-size: 13px;
    color: #212529 !important;
    text-decoration: none !important;
}
.o-sidebar-link:hover {
    background: #f1f3f5;
}
.o-sidebar-link.is-active {
    background: #e6f2f3;
    color: #017E84 !important;
    font-weight: 600;
}
.o-mobile-card-list { display: none; }
@media (max-width: 767px) {
    .o-mobile-card-list { display: block; margin: -10px -12px 0; }
    .o-mobile-card { background: #ffffff; border-bottom: 1px solid #dee2e6; padding: 12px; }
}
</style>

<?= view('partial/footer') ?>
