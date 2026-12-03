<?= view('partial/header') ?>
<?= view('inventory/_odoo_shell') ?>

<?php
$title = match ($section) {
    'operation_types' => 'Operations Types',
    'categories'      => 'Product Categories',
    'settings'        => 'Inventory Settings',
    default           => 'Warehouses',
};
?>

<div class="o-inv-shell aza-fullbleed">
    <?= view('inventory/_control_panel', [
        'cpTitle'       => $title,
        'cpParentLabel' => 'Inventory Overview',
        'cpParentUrl'   => site_url('inventory'),
        'cpCount'       => count($rows),
        'activeView'    => $section,
        'cpViews'       => [
            ['key' => 'warehouses', 'url' => site_url('inventory/config/warehouses'), 'icon' => 'glyphicon-home', 'label' => 'Warehouses'],
            ['key' => 'operation_types', 'url' => site_url('inventory/config/operation_types'), 'icon' => 'glyphicon-cog', 'label' => 'Operation Types'],
            ['key' => 'categories', 'url' => site_url('inventory/config/categories'), 'icon' => 'glyphicon-tags', 'label' => 'Categories'],
            ['key' => 'settings', 'url' => site_url('inventory/config/settings'), 'icon' => 'glyphicon-wrench', 'label' => 'Settings'],
        ],
    ]) ?>

    <div class="o-canvas">
        <?php if ($section === 'settings'): ?>
            <div class="o-inv-settings-grid">
                <?php foreach ($rows as $r): ?>
                    <a href="<?= esc($r['url'], 'attr') ?>" class="o-inv-setting-card" data-o-search="<?= esc(strtolower($r['group'] . ' ' . $r['title'] . ' ' . $r['description']), 'attr') ?>">
                        <div class="o-inv-setting-group"><?= esc($r['group']) ?></div>
                        <div class="o-inv-setting-title"><?= esc($r['title']) ?></div>
                        <div class="o-inv-setting-desc"><?= esc($r['description']) ?></div>
                    </a>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
        <div class="o-sheet-table-wrap o-desktop-only">
            <table class="table table-hover o-table">
                <?php if ($section === 'operation_types'): ?>
                    <thead><tr><th>Operation Type</th><th>Prefix</th><th>Direction</th><th></th></tr></thead>
                    <tbody>
                        <?php foreach ($rows as $r): ?>
                            <tr data-o-search="<?= esc(strtolower($r['name'] . ' ' . $r['code']), 'attr') ?>">
                                <td><strong><?= esc($r['name']) ?></strong></td>
                                <td><code><?= esc($r['code']) ?></code></td>
                                <td><?= esc($r['type']) ?></td>
                                <td style="text-align:right;"><a href="<?= esc($r['url'], 'attr') ?>" class="btn btn-odoo-secondary btn-xs">Open</a></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                <?php elseif ($section === 'categories'): ?>
                    <thead><tr><th>Product Category</th><th style="text-align:right;">Products</th></tr></thead>
                    <tbody>
                        <?php foreach ($rows as $r): ?>
                            <tr data-o-search="<?= esc(strtolower($r['category']), 'attr') ?>">
                                <td><strong><?= esc($r['category']) ?></strong></td>
                                <td style="text-align:right;"><?= (int) $r['product_count'] ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                <?php else: ?>
                    <thead><tr><th style="width:70px;">ID</th><th>Warehouse / Location</th></tr></thead>
                    <tbody>
                        <?php foreach ($rows as $r): ?>
                            <tr data-o-search="<?= esc(strtolower($r['location_name']), 'attr') ?>">
                                <td><?= (int) $r['location_id'] ?></td>
                                <td><strong><?= esc($r['location_name']) ?></strong></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                <?php endif; ?>
            </table>
        </div>

        <div class="o-mobile-card-list">
            <?php foreach ($rows as $r): ?>
                <?php if ($section === 'operation_types'): ?>
                    <a href="<?= esc($r['url'], 'attr') ?>" class="o-mobile-card" style="display:flex; justify-content:space-between; align-items:center; text-decoration:none; color:inherit;" data-o-search="<?= esc(strtolower($r['name'] . ' ' . $r['code']), 'attr') ?>">
                        <div>
                            <strong><?= esc($r['name']) ?></strong>
                            <div style="font-size:12px; color:#6c757d;"><?= esc($r['code']) ?> · <?= esc($r['type']) ?></div>
                        </div>
                        <span class="glyphicon glyphicon-chevron-right" style="color:#6c757d;"></span>
                    </a>
                <?php elseif ($section === 'categories'): ?>
                    <div class="o-mobile-card" style="display:flex; justify-content:space-between;" data-o-search="<?= esc(strtolower($r['category']), 'attr') ?>">
                        <strong><?= esc($r['category']) ?></strong>
                        <span style="color:#6c757d;"><?= (int) $r['product_count'] ?> products</span>
                    </div>
                <?php else: ?>
                    <div class="o-mobile-card" style="display:flex; justify-content:space-between;" data-o-search="<?= esc(strtolower($r['location_name']), 'attr') ?>">
                        <strong><?= esc($r['location_name']) ?></strong>
                        <span style="color:#6c757d;">#<?= (int) $r['location_id'] ?></span>
                    </div>
                <?php endif; ?>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>
    </div>
</div>

<style>
.o-inv-settings-grid {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 14px;
}
.o-inv-setting-card {
    display: block;
    background: #ffffff;
    border: 1px solid #dee2e6;
    border-radius: 8px;
    padding: 14px 16px;
    text-decoration: none !important;
    color: inherit;
}
.o-inv-setting-card:hover {
    border-color: #017E84;
}
.o-inv-setting-group {
    font-size: 11px;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: 0.04em;
    color: #017E84;
    margin-bottom: 4px;
}
.o-inv-setting-title {
    font-size: 14px;
    font-weight: 600;
    color: #212529;
    margin-bottom: 4px;
}
.o-inv-setting-desc {
    font-size: 12.5px;
    color: #6c757d;
}
.o-mobile-card-list { display: none; }
@media (max-width: 767px) {
    .o-inv-settings-grid { grid-template-columns: 1fr; }
    .o-mobile-card-list { display: block; margin: -10px -12px 0; }
    .o-mobile-card { background: #ffffff; border-bottom: 1px solid #dee2e6; padding: 12px; }
}
</style>

<?= view('partial/footer') ?>
