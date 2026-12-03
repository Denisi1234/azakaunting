<?= view('partial/header') ?>
<?= view('inventory/_odoo_shell') ?>

<div class="o-inv-shell aza-fullbleed">
    <?= view('inventory/_control_panel', [
        'cpTitle' => 'Inventory Overview',
        'cpCount' => count($cards),
    ]) ?>

    <div class="o-canvas">
        <div class="o-overview-grid" id="inventory-operation-list">
            <?php foreach ($cards as $card): ?>
                <?php $bars = $card['bars'] ?? [36, 18, 72, 30, 28, 64]; ?>
                <article class="o-overview-card" data-o-search="<?= esc(strtolower($card['title']), 'attr') ?>">
                    <div class="o-overview-card-top">
                        <div>
                            <div class="o-overview-card-head">
                                <h2><a href="<?= esc($card['url'], 'attr') ?>"><?= esc($card['title']) ?></a></h2>
                                <?php if (($card['late'] ?? 0) > 0): ?>
                                    <span class="o-pill o-pill-cancelled"><?= (int) $card['late'] ?> Late</span>
                                <?php endif; ?>
                            </div>
                            <div class="o-overview-card-actions">
                                <a class="btn btn-odoo-primary btn-sm" href="<?= esc($card['url'], 'attr') ?>">
                                    <?= ($card['to_process'] ?? 0) > 0 ? (int) $card['to_process'] . ' To Process' : 'Open' ?>
                                </a>
                            </div>
                        </div>

                        <div class="dropdown o-card-menu-wrap">
                            <button type="button" class="btn btn-link btn-xs o-card-dots dropdown-toggle" data-toggle="dropdown" aria-label="More options">
                                <span class="glyphicon glyphicon-option-vertical"></span>
                            </button>
                            <ul class="dropdown-menu dropdown-menu-right">
                                <li class="dropdown-header">View</li>
                                <li><a href="<?= esc($card['url'], 'attr') ?>">Operations</a></li>
                                <?php if (! empty($card['new'])): ?>
                                    <li><a href="<?= esc($card['new'], 'attr') ?>">New Transfer</a></li>
                                <?php endif; ?>
                                <?php if (! empty($card['reporting_url'])): ?>
                                    <li><a href="<?= esc($card['reporting_url'], 'attr') ?>">Detailed Moves</a></li>
                                <?php endif; ?>
                                <?php if (! empty($card['config_url'])): ?>
                                    <li class="divider"></li>
                                    <li><a href="<?= esc($card['config_url'], 'attr') ?>">Configuration</a></li>
                                <?php endif; ?>
                            </ul>
                        </div>
                    </div>

                    <div class="o-card-bars" aria-hidden="true">
                        <?php foreach ($bars as $h): ?>
                            <span style="height:<?= (int) $h ?>%"></span>
                        <?php endforeach; ?>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
    </div>
</div>

<style>
.o-overview-grid {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 16px;
}
@media (max-width: 767px) {
    .o-overview-grid {
        grid-template-columns: 1fr;
        gap: 12px;
    }
}
.o-overview-card {
    background: #ffffff;
    border: 1px solid #dee2e6;
    border-radius: 8px;
    padding: 14px 16px 0;
    min-height: 205px;
    display: flex;
    flex-direction: column;
    justify-content: space-between;
}
.o-overview-card-top {
    display: flex;
    justify-content: space-between;
    align-items: flex-start;
    gap: 8px;
}
.o-overview-card-head {
    display: flex;
    align-items: center;
    gap: 8px;
    margin-bottom: 10px;
}
.o-overview-card-head h2 {
    margin: 0;
    font-size: 14px;
    font-weight: 500;
}
.o-overview-card-head h2 a {
    color: #017E84;
    text-decoration: none;
}
.o-overview-card-head h2 a:hover {
    color: #01585c;
}
.o-card-dots {
    color: #6c757d !important;
    opacity: 0;
    transition: opacity 0.12s ease;
    padding: 2px 6px !important;
}
.o-overview-card:hover .o-card-dots,
.o-card-menu-wrap.open .o-card-dots {
    opacity: 1;
}
@media (max-width: 767px) {
    .o-card-dots {
        opacity: 1;
    }
    .o-overview-card {
        min-height: 175px;
    }
}
.o-card-bars {
    display: grid;
    grid-template-columns: repeat(6, 1fr);
    align-items: end;
    gap: 14px;
    height: 88px;
    margin-top: 16px;
}
.o-card-bars span {
    display: block;
    background: #e5e7eb;
    border-radius: 2px 2px 0 0;
}
</style>

<?= view('partial/footer') ?>
