<?= view('partial/header') ?>
<?= view('inventory/_odoo_shell') ?>

<?php
$statusPill = static function (string $status): string {
    return match (strtolower($status)) {
        'ready'     => 'o-pill-ready',
        'done'      => 'o-pill-done',
        'waiting'   => 'o-pill-waiting',
        'cancelled' => 'o-pill-cancelled',
        default     => 'o-pill-draft',
    };
};
?>

<div class="o-inv-shell aza-fullbleed">
    <?= view('inventory/_control_panel', [
        'cpTitle'       => $title,
        'cpParentLabel' => 'Inventory Overview',
        'cpParentUrl'   => site_url('inventory'),
        'cpNewUrl'      => $newUrl,
        'cpFilterChip'  => $title,
        'cpCount'       => count($rows),
        'activeView'    => $viewType === 'kanban' ? 'kanban' : 'list',
        'cpViews'       => [
            ['key' => 'list', 'url' => site_url("inventory/operations/{$type}?view=list"), 'icon' => 'glyphicon-th-list', 'label' => 'List'],
            ['key' => 'kanban', 'url' => site_url("inventory/operations/{$type}?view=kanban"), 'icon' => 'glyphicon-th', 'label' => 'Kanban'],
        ],
    ]) ?>

    <div class="o-canvas">
        <?php if (empty($rows)): ?>
            <div class="o-empty-state">
                <p style="font-size:15px; font-weight:600; color:#212529; margin-bottom:6px;">No <?= esc(strtolower($title)) ?> found</p>
                <p style="margin-bottom:14px;">Create a new transfer to receive, deliver, or move stock.</p>
                <a href="<?= esc($newUrl, 'attr') ?>" class="btn btn-odoo-primary btn-sm">New</a>
            </div>
        <?php else: ?>
            <?php if ($viewType !== 'kanban'): ?>
                <div class="o-sheet-table-wrap o-desktop-only">
                    <table class="table table-hover o-table">
                        <thead>
                            <tr>
                                <th style="width:32px;"></th>
                                <th>Reference</th>
                                <th>Contact</th>
                                <th>Scheduled Date</th>
                                <th>Source Document</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($rows as $r): ?>
                                <?php
                                $editUrl   = site_url('inventory/transfer/' . (int) $r['picking_id']);
                                $searchStr = strtolower(($r['reference'] ?? '') . ' ' . ($r['partner_name'] ?? '') . ' ' . ($r['source_document'] ?? '') . ' ' . ($r['status'] ?? ''));
                                ?>
                                <tr data-o-search="<?= esc($searchStr, 'attr') ?>">
                                    <td style="text-align:center; color:<?= ! empty($r['is_urgent']) ? '#f59e0b' : '#cbd5e1' ?>;">
                                        <?= ! empty($r['is_urgent']) ? '★' : '☆' ?>
                                    </td>
                                    <td><a href="<?= esc($editUrl, 'attr') ?>" class="o-teal-link"><?= esc($r['reference']) ?></a></td>
                                    <td><?= esc($r['partner_name'] ?: '—') ?></td>
                                    <td><?= esc($r['scheduled_date']) ?></td>
                                    <td><?= esc($r['source_document'] ?: '—') ?></td>
                                    <td><span class="o-pill <?= $statusPill((string) $r['status']) ?>"><?= esc(ucfirst($r['status'])) ?></span></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>

            <div class="o-op-kanban-grid <?= $viewType === 'kanban' ? '' : 'o-mobile-only-grid' ?>">
                <?php foreach ($rows as $r): ?>
                    <?php
                    $editUrl   = site_url('inventory/transfer/' . (int) $r['picking_id']);
                    $searchStr = strtolower(($r['reference'] ?? '') . ' ' . ($r['partner_name'] ?? '') . ' ' . ($r['source_document'] ?? '') . ' ' . ($r['status'] ?? ''));
                    ?>
                    <a href="<?= esc($editUrl, 'attr') ?>" class="o-op-kanban-card" data-o-search="<?= esc($searchStr, 'attr') ?>">
                        <div class="o-op-kanban-row1">
                            <span>
                                <span style="color:<?= ! empty($r['is_urgent']) ? '#f59e0b' : '#cbd5e1' ?>;"><?= ! empty($r['is_urgent']) ? '★' : '☆' ?></span>
                                <strong style="color:#212529;"><?= esc($r['reference']) ?></strong>
                            </span>
                            <span class="o-pill <?= $statusPill((string) $r['status']) ?>"><?= esc(ucfirst($r['status'])) ?></span>
                        </div>
                        <div class="o-op-kanban-row2">
                            <span><?= esc($r['partner_name'] ?: '—') ?></span>
                            <span><?= esc(substr((string) $r['scheduled_date'], 0, 16)) ?></span>
                        </div>
                        <?php if (! empty($r['source_document'])): ?>
                            <div class="o-op-kanban-meta"><?= esc($r['source_document']) ?></div>
                        <?php endif; ?>
                    </a>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</div>

<style>
.o-op-kanban-grid {
    display: grid;
    grid-template-columns: repeat(3, minmax(0, 1fr));
    gap: 12px;
}
.o-mobile-only-grid {
    display: none;
}
.o-op-kanban-card {
    display: block;
    background: #ffffff;
    border: 1px solid #dee2e6;
    border-radius: 8px;
    padding: 12px 14px;
    text-decoration: none !important;
    color: inherit;
}
.o-op-kanban-card:hover {
    border-color: #017E84;
}
.o-op-kanban-row1 {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 8px;
    margin-bottom: 6px;
}
.o-op-kanban-row2 {
    display: flex;
    justify-content: space-between;
    align-items: center;
    font-size: 12px;
    color: #495057;
    gap: 8px;
}
.o-op-kanban-meta {
    margin-top: 4px;
    font-size: 11px;
    color: #6c757d;
}
@media (max-width: 767px) {
    .o-mobile-only-grid {
        display: grid;
    }
    .o-op-kanban-grid {
        grid-template-columns: 1fr;
        gap: 0;
        margin: -10px -12px 0;
    }
    .o-op-kanban-card {
        border-radius: 0;
        border-left: 0;
        border-right: 0;
        border-top: 0;
    }
}
</style>

<?= view('partial/footer') ?>
