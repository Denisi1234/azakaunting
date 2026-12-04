<?= view('partial/header') ?>
<?= view('inventory/_odoo_shell') ?>

<?php
$buildUrl = static function (string $view) use ($filterQuery): string {
    $params = array_merge($filterQuery ?? [], ['view' => $view]);

    return site_url('inventory/products?' . http_build_query($params));
};
?>

<div class="o-inv-shell aza-fullbleed">
    <?= view('inventory/_control_panel', [
        'cpTitle'      => $pageTitle ?? 'Products',
        'cpNewUrl'     => site_url('items/view/-1'),
        'cpFilterChip' => $pageTitle ?? 'Goods',
        'cpCount'      => count($rows),
        'activeView'   => $viewType === 'list' ? 'list' : 'kanban',
        'cpViews'      => [
            ['key' => 'kanban', 'url' => $buildUrl('kanban'), 'icon' => 'glyphicon-th', 'label' => 'Kanban'],
            ['key' => 'list', 'url' => $buildUrl('list'), 'icon' => 'glyphicon-th-list', 'label' => 'List'],
        ],
    ]) ?>

    <div class="o-canvas">
        <?php if ($success = session()->getFlashdata('success')): ?>
            <div class="alert alert-success" role="status"><?= esc($success) ?></div>
        <?php endif; ?>
        <?php if ($error = session()->getFlashdata('error')): ?>
            <div class="alert alert-danger" role="alert"><?= esc($error) ?></div>
        <?php endif; ?>
        <?php if (empty($rows)): ?>
            <div class="o-empty-state">
                <p style="font-size:15px; font-weight:600; color:#212529; margin-bottom:6px;">No <?= esc(strtolower($pageTitle ?? 'products')) ?> found</p>
                <p style="margin-bottom:14px;">Click New to create a product.</p>
                <a href="<?= site_url('items/view/-1') ?>" class="btn btn-odoo-primary btn-sm">New</a>
            </div>
        <?php elseif ($viewType === 'list'): ?>
            <div class="o-sheet-table-wrap o-desktop-only">
                <table class="table table-hover o-table">
                    <thead>
                        <tr>
                            <th>Product Name</th>
                            <th>Internal Reference</th>
                            <th>Category</th>
                            <th style="text-align:right;">Sales Price</th>
                            <th style="text-align:right;">Cost</th>
                            <th style="text-align:right;">On Hand</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($rows as $r): ?>
                            <?php $searchStr = strtolower(($r['name'] ?? '') . ' ' . ($r['item_number'] ?? '') . ' ' . ($r['category'] ?? '')); ?>
                            <tr data-o-search="<?= esc($searchStr, 'attr') ?>">
                                <td>
                                    <a href="<?= site_url('items/view/' . (int) $r['item_id']) ?>" class="o-teal-link">
                                        <?= esc($r['name']) ?>
                                    </a>
                                </td>
                                <td><?= esc($r['item_number'] ?: '—') ?></td>
                                <td><?= esc($r['category'] ?: '—') ?></td>
                                <td style="text-align:right;"><?= esc(to_currency((float) $r['unit_price'])) ?></td>
                                <td style="text-align:right;"><?= esc(to_currency((float) $r['cost_price'])) ?></td>
                                <td style="text-align:right;"><strong><?= esc((string) (float) $r['on_hand']) ?></strong></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

            <div class="o-prod-kanban-grid o-mobile-only-grid">
                <?php foreach ($rows as $r): ?>
                    <?php
                    $searchStr = strtolower(($r['name'] ?? '') . ' ' . ($r['item_number'] ?? '') . ' ' . ($r['category'] ?? ''));
                    $picUrl    = ! empty($r['pic_filename']) ? base_url('uploads/item_pics/' . $r['pic_filename']) : null;
                    ?>
                    <a href="<?= site_url('items/view/' . (int) $r['item_id']) ?>" class="o-prod-card" data-o-search="<?= esc($searchStr, 'attr') ?>">
                        <div class="o-prod-card-body">
                            <div class="o-prod-name"><?= esc($r['name']) ?></div>
                            <div class="o-prod-price-row">
                                <strong><?= esc(to_currency((float) $r['unit_price'])) ?></strong>
                                <?php if (! empty($r['item_number'])): ?>
                                    <span class="o-prod-ref"><?= esc($r['item_number']) ?></span>
                                <?php endif; ?>
                            </div>
                            <?php if ((string) ($r['stock_type'] ?? '0') === '0'): ?>
                                <div class="o-prod-onhand">On hand: <?= esc((string) (float) $r['on_hand']) ?> Units</div>
                            <?php elseif (! empty($r['category'])): ?>
                                <div class="o-prod-onhand"><?= esc($r['category']) ?></div>
                            <?php endif; ?>
                        </div>
                        <div class="o-prod-thumb">
                            <?php if ($picUrl !== null): ?>
                                <img src="<?= esc($picUrl, 'attr') ?>" alt="">
                            <?php else: ?>
                                <span class="glyphicon glyphicon-picture" style="font-size:20px; color:#cbd5e1;"></span>
                            <?php endif; ?>
                        </div>
                    </a>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <div class="o-prod-kanban-grid">
                <?php foreach ($rows as $r): ?>
                    <?php
                    $searchStr = strtolower(($r['name'] ?? '') . ' ' . ($r['item_number'] ?? '') . ' ' . ($r['category'] ?? ''));
                    $picUrl    = ! empty($r['pic_filename']) ? base_url('uploads/item_pics/' . $r['pic_filename']) : null;
                    ?>
                    <a href="<?= site_url('items/view/' . (int) $r['item_id']) ?>" class="o-prod-card" data-o-search="<?= esc($searchStr, 'attr') ?>">
                        <div class="o-prod-card-body">
                            <div class="o-prod-name"><?= esc($r['name']) ?></div>
                            <div class="o-prod-price-row">
                                <strong><?= esc(to_currency((float) $r['unit_price'])) ?></strong>
                                <?php if (! empty($r['item_number'])): ?>
                                    <span class="o-prod-ref"><?= esc($r['item_number']) ?></span>
                                <?php endif; ?>
                            </div>
                            <?php if ((string) ($r['stock_type'] ?? '0') === '0'): ?>
                                <div class="o-prod-onhand">On hand: <?= esc((string) (float) $r['on_hand']) ?> Units</div>
                            <?php elseif (! empty($r['category'])): ?>
                                <div class="o-prod-onhand"><?= esc($r['category']) ?></div>
                            <?php endif; ?>
                        </div>
                        <div class="o-prod-thumb">
                            <?php if ($picUrl !== null): ?>
                                <img src="<?= esc($picUrl, 'attr') ?>" alt="">
                            <?php else: ?>
                                <span class="glyphicon glyphicon-picture" style="font-size:20px; color:#cbd5e1;"></span>
                            <?php endif; ?>
                        </div>
                    </a>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</div>

<style>
.o-prod-kanban-grid {
    display: grid;
    grid-template-columns: repeat(3, minmax(0, 1fr));
    gap: 12px;
}
@media (max-width: 1100px) {
    .o-prod-kanban-grid {
        grid-template-columns: repeat(2, minmax(0, 1fr));
    }
}
.o-mobile-only-grid {
    display: none;
}
.o-prod-card {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 12px;
    background: #ffffff;
    border: 1px solid #dee2e6;
    border-radius: 8px;
    padding: 12px 14px;
    text-decoration: none !important;
    color: inherit;
    min-height: 92px;
}
.o-prod-card:hover {
    border-color: #017E84;
}
.o-prod-card-body {
    min-width: 0;
    flex: 1 1 auto;
}
.o-prod-name {
    font-size: 14px;
    font-weight: 600;
    color: #212529;
    margin-bottom: 4px;
    word-break: break-word;
}
.o-prod-price-row {
    display: flex;
    align-items: baseline;
    gap: 8px;
    font-size: 13px;
    color: #212529;
    margin-bottom: 4px;
}
.o-prod-ref {
    font-size: 12px;
    color: #6c757d;
}
.o-prod-onhand {
    font-size: 12px;
    color: #6c757d;
}
.o-prod-thumb {
    width: 64px;
    height: 64px;
    flex: 0 0 64px;
    border-radius: 6px;
    background: #f8f9fa;
    border: 1px solid #e9ecef;
    display: flex;
    align-items: center;
    justify-content: center;
    overflow: hidden;
}
.o-prod-thumb img {
    width: 100%;
    height: 100%;
    object-fit: cover;
}
@media (max-width: 767px) {
    .o-mobile-only-grid {
        display: grid;
    }
    .o-prod-kanban-grid {
        grid-template-columns: 1fr;
        gap: 0;
        margin: -10px -12px 0;
    }
    .o-prod-card {
        border-radius: 0;
        border-left: 0;
        border-right: 0;
        border-top: 0;
    }
}
</style>

<?= view('partial/footer') ?>
