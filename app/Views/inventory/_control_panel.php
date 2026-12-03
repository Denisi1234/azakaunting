<?php
$cpTitle ??= 'Inventory';
$cpParentLabel ??= null;
$cpParentUrl ??= null;
$cpNewUrl ??= null;
$cpNewLabel ??= 'New';
$cpNewClass ??= '';
$cpNewAttrs ??= '';
$cpExtraActions ??= '';
$cpFilterChip ??= null;
$cpCount = (int) ($cpCount ?? 0);
$cpViews ??= [];
$activeView ??= 'list';
$cpShowSearch ??= true;
$pagerText = $cpCount > 0 ? "1-{$cpCount} / {$cpCount}" : '0 / 0';
?>
<div class="o-cp print_hide">
    <div class="o-cp-grid">
        <div class="o-cp-left">
            <?php if ($cpNewUrl !== null): ?>
                <a href="<?= esc($cpNewUrl, 'attr') ?>" class="btn btn-odoo-primary btn-sm <?= esc($cpNewClass, 'attr') ?>" <?= $cpNewAttrs ?>>
                    <?= esc($cpNewLabel) ?>
                </a>
            <?php endif; ?>
            <?= $cpExtraActions ?>
            <?php if ($cpParentLabel !== null && $cpParentUrl !== null): ?>
                <div class="o-cp-breadcrumb">
                    <a href="<?= esc($cpParentUrl, 'attr') ?>"><?= esc($cpParentLabel) ?></a>
                    <span style="color:#6c757d;">/</span>
                    <span style="color:#212529; overflow:hidden; text-overflow:ellipsis; white-space:nowrap;"><?= esc($cpTitle) ?></span>
                </div>
            <?php else: ?>
                <h1 class="o-cp-title"><?= esc($cpTitle) ?></h1>
            <?php endif; ?>
        </div>

        <div class="o-cp-center">
            <?php if ($cpShowSearch): ?>
                <div class="o-search-pill">
                    <span class="glyphicon glyphicon-search" style="color:#6c757d; font-size:12px;"></span>
                    <?php if ($cpFilterChip !== null): ?>
                        <span class="o-filter-chip"><?= esc($cpFilterChip) ?></span>
                    <?php endif; ?>
                    <input type="search" id="oDesktopSearchInput" placeholder="Search..." aria-label="Search">
                </div>
            <?php endif; ?>
        </div>

        <div class="o-cp-right">
            <?php if ($cpCount >= 0): ?>
                <span class="o-pager-text" id="oPagerCount"><?= esc($pagerText) ?></span>
                <div class="btn-group btn-group-sm">
                    <button type="button" class="btn btn-default" disabled aria-label="Previous">&lsaquo;</button>
                    <button type="button" class="btn btn-default" disabled aria-label="Next">&rsaquo;</button>
                </div>
            <?php endif; ?>

            <?php if ($cpViews !== []): ?>
                <div class="btn-group btn-group-sm o-view-switcher" role="group" aria-label="Switch view">
                    <?php foreach ($cpViews as $viewOpt): ?>
                        <a href="<?= esc($viewOpt['url'], 'attr') ?>"
                           class="btn <?= $activeView === $viewOpt['key'] ? 'is-active' : '' ?>"
                           title="<?= esc($viewOpt['label'], 'attr') ?>">
                            <span class="glyphicon <?= esc($viewOpt['icon'], 'attr') ?>"></span>
                        </a>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>

            <?php if ($cpShowSearch): ?>
                <button type="button" id="oMobileSearchToggle" class="btn btn-default btn-sm o-mobile-search-toggle" aria-label="Toggle search">
                    <span class="glyphicon glyphicon-search"></span>
                </button>
            <?php endif; ?>
        </div>
    </div>

    <?php if ($cpShowSearch): ?>
        <div class="o-mobile-search-row" id="oMobileSearchRow">
            <div class="o-search-pill">
                <span class="glyphicon glyphicon-search" style="color:#6c757d; font-size:12px;"></span>
                <?php if ($cpFilterChip !== null): ?>
                    <span class="o-filter-chip"><?= esc($cpFilterChip) ?></span>
                <?php endif; ?>
                <input type="search" id="oMobileSearchInput" placeholder="Search..." aria-label="Mobile search">
            </div>
        </div>
    <?php endif; ?>
</div>
