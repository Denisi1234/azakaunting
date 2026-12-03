<?php
/**
 * @var list<array<string, mixed>> $catalog
 * @var array<string, mixed>       $activeMeta
 * @var string                     $activeSlug
 * @var array<string, mixed>       $period
 * @var list<array<string, mixed>> $periodPresets
 * @var int                        $locationId
 * @var array<int|string, string>  $locations
 * @var string                     $customStart
 * @var string                     $customEnd
 * @var string                     $currencySymbol
 * @var array<string, mixed>       $dashboardData
 */

use App\Libraries\AzaIcons;

$supportsPeriod = (bool) ($activeMeta['supportsPeriod'] ?? true);
$canStep        = $supportsPeriod && ! empty($period['canStep']);
$currentOffset  = (int) ($period['offset'] ?? 0);
$activeLocation = $locationId > 0 && isset($locations[$locationId]) ? (string) $locations[$locationId] : '';

$buildUrl = static function (array $overrides = []) use ($activeSlug, $period, $locationId): string {
    $params = [
        'd'           => $overrides['d'] ?? $activeSlug,
        'period'      => $overrides['period'] ?? ($period['preset'] ?? 'last_90'),
        'offset'      => $overrides['offset'] ?? (int) ($period['offset'] ?? 0),
        'location_id' => $overrides['location_id'] ?? $locationId,
    ];

    if (isset($overrides['start_date'])) {
        $params['start_date'] = $overrides['start_date'];
    }

    if (isset($overrides['end_date'])) {
        $params['end_date'] = $overrides['end_date'];
    }

    if ($params['offset'] === 0) {
        unset($params['offset']);
    }

    if ((int) $params['location_id'] === 0) {
        unset($params['location_id']);
    }

    return site_url('analytics') . '?' . http_build_query($params);
};

$prevStepUrl = $buildUrl(['offset' => $currentOffset - 1]);
$nextStepUrl = $buildUrl(['offset' => $currentOffset + 1]);
$kpis        = $dashboardData['kpis'] ?? [];
$mainChart   = $dashboardData['mainChart'] ?? null;
$cards       = $dashboardData['cards'] ?? [];
?>

<?= view('partial/header') ?>

<div
    class="aza-bi-shell aza-fullbleed"
    id="aza-bi-shell"
    data-active-slug="<?= esc($activeSlug, 'attr') ?>"
    data-active-title="<?= esc($activeMeta['label'], 'attr') ?>"
    data-currency-symbol="<?= esc($currencySymbol, 'attr') ?>"
>
    <!-- Desktop 50px Control Panel -->
    <div class="aza-bi-cp print_hide">
        <div class="aza-bi-cp-left">
            <h1 class="aza-bi-cp-title">Dashboards</h1>
        </div>

        <div class="aza-bi-cp-center">
            <div class="aza-bi-search-wrap">
                <div class="aza-bi-search-pill">
                    <span class="aza-bi-search-icon"><?= AzaIcons::ui('search', 15) ?></span>
                    <?php if ($activeLocation !== ''): ?>
                        <span class="aza-bi-filter-chip">
                            <span><?= esc($activeLocation) ?></span>
                            <a href="<?= esc($buildUrl(['location_id' => 0]), 'attr') ?>" class="aza-bi-filter-chip-x" aria-label="Clear location filter">
                                <?= AzaIcons::ui('x', 12) ?>
                            </a>
                        </span>
                    <?php endif; ?>
                    <input
                        type="search"
                        id="aza-bi-search-desktop"
                        name="bi_search_desktop"
                        class="aza-bi-search-input js-bi-search"
                        placeholder="Search widgets and rows..."
                        autocomplete="off"
                        aria-label="Search dashboard data"
                    >
                    <button type="button" class="aza-bi-filter-chevron" id="aza-bi-filter-toggle" aria-haspopup="true" aria-expanded="false" aria-label="Filter options">
                        <?= AzaIcons::ui('chevron-down', 15) ?>
                    </button>
                </div>

                <div class="aza-bi-popover" id="aza-bi-filter-popover" role="dialog" aria-label="Dashboard filters">
                    <form method="get" action="<?= site_url('analytics') ?>">
                        <input type="hidden" name="d" value="<?= esc($activeSlug, 'attr') ?>">
                        <input type="hidden" name="period" value="<?= esc((string) ($period['preset'] ?? 'last_90'), 'attr') ?>">

                        <div class="aza-bi-popover-field">
                            <label class="aza-bi-popover-label" for="aza-bi-loc-desktop">Store / Location</label>
                            <select name="location_id" id="aza-bi-loc-desktop" class="form-control input-sm">
                                <option value="0">All Locations</option>
                                <?php foreach ($locations as $locId => $locName): ?>
                                    <option value="<?= esc((string) $locId, 'attr') ?>" <?= $locationId === (int) $locId ? 'selected' : '' ?>>
                                        <?= esc($locName) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="aza-bi-popover-actions">
                            <a href="<?= esc(site_url('analytics') . '?d=' . urlencode($activeSlug), 'attr') ?>" class="btn btn-default btn-sm">Discard</a>
                            <button type="submit" class="btn btn-primary btn-sm">Filter</button>
                        </div>
                    </form>
                </div>
            </div>

            <?php if ($supportsPeriod): ?>
                <div class="aza-bi-period-group" id="aza-bi-period-group">
                    <button type="button" class="aza-bi-period-btn" id="aza-bi-period-toggle" aria-haspopup="true" aria-expanded="false">
                        <?= AzaIcons::ui('calendar', 15) ?>
                        <span><?= esc((string) $period['label']) ?></span>
                    </button>
                    <div class="aza-bi-steppers">
                        <a href="<?= esc($prevStepUrl, 'attr') ?>" class="aza-bi-step-btn<?= $canStep ? '' : ' is-disabled' ?>" aria-label="Previous period" title="Previous period">
                            <?= AzaIcons::ui('chevron-left', 15) ?>
                        </a>
                        <a href="<?= esc($nextStepUrl, 'attr') ?>" class="aza-bi-step-btn<?= $canStep ? '' : ' is-disabled' ?>" aria-label="Next period" title="Next period">
                            <?= AzaIcons::ui('chevron-right', 15) ?>
                        </a>
                    </div>

                    <div class="aza-bi-popover aza-bi-popover-right aza-bi-period-menu" id="aza-bi-period-popover" role="dialog" aria-label="Select period">
                        <?php $lastGroup = null; ?>
                        <?php foreach ($periodPresets as $presetItem): ?>
                            <?php if ($lastGroup !== null && $lastGroup !== $presetItem['group']): ?>
                                <div class="aza-bi-period-divider"></div>
                            <?php endif; ?>
                            <?php $lastGroup = $presetItem['group']; ?>

                            <?php if ($presetItem['key'] === 'custom'): ?>
                                <form method="get" action="<?= site_url('analytics') ?>" class="aza-bi-custom-range">
                                    <input type="hidden" name="d" value="<?= esc($activeSlug, 'attr') ?>">
                                    <input type="hidden" name="period" value="custom">
                                    <?php if ($locationId > 0): ?>
                                        <input type="hidden" name="location_id" value="<?= $locationId ?>">
                                    <?php endif; ?>
                                    <span class="aza-bi-popover-label" style="margin-bottom:0;">Custom Range</span>
                                    <div class="aza-bi-custom-range-row">
                                        <input type="date" name="start_date" class="form-control input-sm" value="<?= esc($customStart, 'attr') ?>" aria-label="Start date">
                                        <input type="date" name="end_date" class="form-control input-sm" value="<?= esc($customEnd, 'attr') ?>" aria-label="End date">
                                    </div>
                                    <button type="submit" class="btn btn-primary btn-sm">Apply Range</button>
                                </form>
                            <?php else: ?>
                                <?php $isActivePreset = ($period['preset'] ?? '') === $presetItem['key']; ?>
                                <a href="<?= esc($buildUrl(['period' => $presetItem['key'], 'offset' => 0]), 'attr') ?>" class="aza-bi-period-option<?= $isActivePreset ? ' is-active' : '' ?>">
                                    <span><?= esc($presetItem['label']) ?></span>
                                    <?php if ($isActivePreset): ?>
                                        <?= AzaIcons::ui('check', 15) ?>
                                    <?php endif; ?>
                                </a>
                            <?php endif; ?>
                        <?php endforeach; ?>
                    </div>
                </div>
            <?php endif; ?>
        </div>

        <div class="aza-bi-cp-right">
            <button type="button" class="aza-bi-action-btn js-bi-share" title="Copy shareable link">
                <?= AzaIcons::ui('share', 15) ?>
                <span>Share</span>
            </button>
            <button type="button" class="aza-bi-action-btn js-bi-star" aria-label="Pin favorite dashboard" title="Favorite dashboard">
                <?= AzaIcons::ui('star', 16) ?>
            </button>
            <button type="button" class="aza-bi-action-btn" onclick="window.print();" aria-label="Print dashboard" title="Print">
                <?= AzaIcons::ui('printer', 16) ?>
            </button>
        </div>
    </div>

    <!-- Mobile Sticky 2-Row Control Header (<992px) -->
    <div class="aza-bi-mobile-header print_hide">
        <div class="aza-bi-m-row1">
            <button type="button" class="aza-bi-m-switcher" id="aza-bi-m-cat-btn" aria-label="Switch dashboard" aria-controls="aza-bi-cat-drawer" aria-expanded="false">
                <?= AzaIcons::ui('panel-left', 19) ?>
                <span><?= esc($activeMeta['label']) ?></span>
            </button>

            <div class="aza-bi-m-actions">
                <button type="button" class="aza-bi-m-icon-btn js-bi-share" aria-label="Share dashboard">
                    <?= AzaIcons::ui('share', 17) ?>
                </button>
                <button type="button" class="aza-bi-m-icon-btn js-bi-star" aria-label="Favorite dashboard">
                    <?= AzaIcons::ui('star', 17) ?>
                </button>
                <button type="button" class="aza-bi-m-icon-btn is-bordered" id="aza-bi-m-search-btn" aria-label="Search and filter" aria-expanded="false">
                    <?= AzaIcons::ui('search', 17) ?>
                </button>
            </div>
        </div>

        <div class="aza-bi-m-search-row" id="aza-bi-m-search-row">
            <div class="aza-bi-search-pill">
                <span class="aza-bi-search-icon"><?= AzaIcons::ui('search', 16) ?></span>
                <?php if ($activeLocation !== ''): ?>
                    <span class="aza-bi-filter-chip">
                        <span><?= esc($activeLocation) ?></span>
                        <a href="<?= esc($buildUrl(['location_id' => 0]), 'attr') ?>" class="aza-bi-filter-chip-x" aria-label="Clear location">
                            <?= AzaIcons::ui('x', 12) ?>
                        </a>
                    </span>
                <?php endif; ?>
                <input
                    type="search"
                    id="aza-bi-search-mobile"
                    name="bi_search_mobile"
                    class="aza-bi-search-input js-bi-search"
                    placeholder="Search widgets and rows..."
                    autocomplete="off"
                    aria-label="Search dashboard data"
                >
                <button type="button" class="aza-bi-filter-chevron" id="aza-bi-m-filter-sheet-btn" aria-label="Open filters">
                    <?= AzaIcons::ui('chevron-down', 16) ?>
                </button>
            </div>
        </div>

        <?php if ($supportsPeriod): ?>
            <div class="aza-bi-m-period-row">
                <button type="button" class="aza-bi-period-btn" id="aza-bi-m-period-btn">
                    <?= AzaIcons::ui('calendar', 16) ?>
                    <span><?= esc((string) $period['label']) ?></span>
                </button>
                <div class="aza-bi-steppers">
                    <a href="<?= esc($prevStepUrl, 'attr') ?>" class="aza-bi-step-btn<?= $canStep ? '' : ' is-disabled' ?>" aria-label="Previous period">
                        <?= AzaIcons::ui('chevron-left', 16) ?>
                    </a>
                    <a href="<?= esc($nextStepUrl, 'attr') ?>" class="aza-bi-step-btn<?= $canStep ? '' : ' is-disabled' ?>" aria-label="Next period">
                        <?= AzaIcons::ui('chevron-right', 16) ?>
                    </a>
                </div>
            </div>
        <?php endif; ?>
    </div>

    <!-- Mobile Category Slide-Over Drawer (Odoo Plum ← BACK Header) -->
    <aside class="aza-bi-cat-drawer print_hide" id="aza-bi-cat-drawer" aria-label="Dashboard categories" aria-hidden="true">
        <div class="aza-bi-cat-drawer-head">
            <button type="button" class="aza-bi-cat-back" id="aza-bi-cat-back">
                <?= AzaIcons::ui('arrow-left', 17) ?>
                <span>Back</span>
            </button>
        </div>
        <div class="aza-bi-cat-drawer-body">
            <?php foreach ($catalog as $group): ?>
                <div class="aza-bi-section-heading"><?= esc($group['section']) ?></div>
                <?php foreach ($group['items'] as $item): ?>
                    <a
                        href="<?= esc($buildUrl(['d' => $item['slug'], 'period' => $item['defaultPeriod'], 'offset' => 0]), 'attr') ?>"
                        class="aza-bi-nav-link<?= $activeSlug === $item['slug'] ? ' is-active' : '' ?>"
                    >
                        <?= esc($item['label']) ?>
                    </a>
                <?php endforeach; ?>
            <?php endforeach; ?>
        </div>
    </aside>

    <!-- Hidden Templates for Native Mobile Bottom Sheets (Period Picker & Location Filter) -->
    <template id="aza-bi-period-sheet-tpl">
        <div class="aza-bi-period-sheet-body">
            <?php $lastGroup = null; ?>
            <?php foreach ($periodPresets as $presetItem): ?>
                <?php if ($lastGroup !== null && $lastGroup !== $presetItem['group']): ?>
                    <div class="aza-bi-period-divider"></div>
                <?php endif; ?>
                <?php $lastGroup = $presetItem['group']; ?>

                <?php if ($presetItem['key'] === 'custom'): ?>
                    <form method="get" action="<?= site_url('analytics') ?>" class="aza-bi-custom-range">
                        <input type="hidden" name="d" value="<?= esc($activeSlug, 'attr') ?>">
                        <input type="hidden" name="period" value="custom">
                        <?php if ($locationId > 0): ?>
                            <input type="hidden" name="location_id" value="<?= $locationId ?>">
                        <?php endif; ?>
                        <span class="aza-bi-popover-label" style="margin-bottom:0;">Custom Range</span>
                        <div class="aza-bi-custom-range-row">
                            <input type="date" name="start_date" class="form-control" value="<?= esc($customStart, 'attr') ?>" aria-label="Start date">
                            <input type="date" name="end_date" class="form-control" value="<?= esc($customEnd, 'attr') ?>" aria-label="End date">
                        </div>
                        <button type="submit" class="btn btn-primary" style="min-height:42px;">Apply Custom Range</button>
                    </form>
                <?php else: ?>
                    <?php $isActivePreset = ($period['preset'] ?? '') === $presetItem['key']; ?>
                    <a href="<?= esc($buildUrl(['period' => $presetItem['key'], 'offset' => 0]), 'attr') ?>" class="aza-bi-period-option<?= $isActivePreset ? ' is-active' : '' ?>">
                        <span><?= esc($presetItem['label']) ?></span>
                        <?php if ($isActivePreset): ?>
                            <?= AzaIcons::ui('check', 17) ?>
                        <?php endif; ?>
                    </a>
                <?php endif; ?>
            <?php endforeach; ?>
        </div>
    </template>

    <template id="aza-bi-filter-sheet-tpl">
        <form method="get" action="<?= site_url('analytics') ?>" style="display:flex;flex-direction:column;gap:14px;">
            <input type="hidden" name="d" value="<?= esc($activeSlug, 'attr') ?>">
            <input type="hidden" name="period" value="<?= esc((string) ($period['preset'] ?? 'last_90'), 'attr') ?>">
            <div>
                <label class="aza-bi-popover-label" for="aza-bi-loc-mobile">Store / Location</label>
                <select name="location_id" id="aza-bi-loc-mobile" class="form-control">
                    <option value="0">All Locations</option>
                    <?php foreach ($locations as $locId => $locName): ?>
                        <option value="<?= esc((string) $locId, 'attr') ?>" <?= $locationId === (int) $locId ? 'selected' : '' ?>>
                            <?= esc($locName) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div style="display:flex;gap:8px;">
                <a href="<?= esc(site_url('analytics') . '?d=' . urlencode($activeSlug), 'attr') ?>" class="btn btn-default" style="flex:1;min-height:42px;display:inline-flex;align-items:center;justify-content:center;">Discard</a>
                <button type="submit" class="btn btn-primary" style="flex:1;min-height:42px;">Apply Filter</button>
            </div>
        </form>
    </template>

    <!-- Main Body: Collapsible Desktop Sidebar + BI Canvas -->
    <div class="aza-bi-body">
        <aside class="aza-bi-sidebar print_hide" id="aza-bi-sidebar" aria-label="Dashboards list">
            <div class="aza-bi-sidebar-top">
                <button type="button" class="aza-bi-sidebar-toggle" id="aza-bi-sidebar-toggle" aria-label="Collapse sidebar" title="Toggle sidebar">
                    <?= AzaIcons::ui('panel-left', 17) ?>
                </button>
            </div>
            <div class="aza-bi-sidebar-rail-label" id="aza-bi-rail-expand" title="Expand sidebar">
                <strong><?= esc(ucwords(strtolower((string) $activeMeta['section']))) ?></strong> / <?= esc($activeMeta['label']) ?>
            </div>
            <nav class="aza-bi-sidebar-nav">
                <?php foreach ($catalog as $group): ?>
                    <div class="aza-bi-section-heading"><?= esc($group['section']) ?></div>
                    <?php foreach ($group['items'] as $item): ?>
                        <a
                            href="<?= esc($buildUrl(['d' => $item['slug'], 'period' => $item['defaultPeriod'], 'offset' => 0]), 'attr') ?>"
                            class="aza-bi-nav-link<?= $activeSlug === $item['slug'] ? ' is-active' : '' ?>"
                            <?= $activeSlug === $item['slug'] ? 'aria-current="page"' : '' ?>
                        >
                            <?= esc($item['label']) ?>
                        </a>
                    <?php endforeach; ?>
                <?php endforeach; ?>
            </nav>
        </aside>

        <main class="aza-bi-canvas">
            <div class="aza-bi-canvas-inner">
                <!-- 4 KPI Scorecards (4-col desktop / 2x2 grid mobile) -->
                <?php if ($kpis !== []): ?>
                    <section class="aza-bi-kpis" aria-label="Key metrics">
                        <?php foreach ($kpis as $kpi): ?>
                            <?php
                            $toneClass = match ($kpi['tone'] ?? 'default') {
                                'success' => ' is-success',
                                'warning' => ' is-warning',
                                'danger'  => ' is-danger',
                                default   => '',
                            };
                            $delta = $kpi['delta'] ?? null;
                            ?>
                            <div class="aza-bi-kpi-card" title="<?= esc((string) ($kpi['full'] ?? $kpi['formatted']), 'attr') ?>">
                                <div class="aza-bi-kpi-label"><?= esc((string) $kpi['label']) ?></div>
                                <div class="aza-bi-kpi-value<?= $toneClass ?>"><?= esc((string) $kpi['formatted']) ?></div>
                                <div class="aza-bi-kpi-foot">
                                    <?php if (is_array($delta)): ?>
                                        <?php
                                        $dir   = $delta['direction'] ?? 'flat';
                                        $arrow = $dir === 'up' ? '&#8593; ' : ($dir === 'down' ? '&#8595; ' : '');
                                        ?>
                                        <span class="aza-bi-delta is-<?= esc($dir, 'attr') ?>"><?= $arrow . esc((string) $delta['label']) ?></span>
                                        <span>since last period</span>
                                    <?php elseif (! empty($kpi['sub'])): ?>
                                        <span><?= esc((string) $kpi['sub']) ?></span>
                                    <?php else: ?>
                                        <span>&nbsp;</span>
                                    <?php endif; ?>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </section>
                <?php endif; ?>

                <!-- Primary Trend Visualization -->
                <?php if (is_array($mainChart)): ?>
                    <section class="aza-bi-card" data-bi-card>
                        <div class="aza-bi-card-head">
                            <h2 class="aza-bi-card-title"><?= esc((string) $mainChart['title']) ?></h2>
                            <div class="aza-bi-card-tools">
                                <?php if (count($mainChart['series'] ?? []) > 1): ?>
                                    <div class="aza-bi-legend">
                                        <span><i style="background:#017e84;"></i><?= esc((string) $mainChart['series'][0]['name']) ?></span>
                                        <span><i style="background:#714b67;"></i><?= esc((string) $mainChart['series'][1]['name']) ?></span>
                                    </div>
                                <?php endif; ?>
                                <button type="button" class="aza-bi-expand-btn js-bi-expand" aria-label="Expand chart" title="Full screen">
                                    <?= AzaIcons::ui('expand', 15) ?>
                                </button>
                            </div>
                        </div>

                        <?php if (! empty($mainChart['labels'])): ?>
                            <div
                                id="aza-bi-main-chart"
                                class="aza-bi-chart-canvas"
                                data-chart-config="<?= esc(json_encode($mainChart, JSON_UNESCAPED_SLASHES), 'attr') ?>"
                            ></div>
                        <?php else: ?>
                            <div class="aza-bi-chart-empty">No activity recorded for <?= esc((string) $period['label']) ?>.</div>
                        <?php endif; ?>
                    </section>
                <?php endif; ?>

                <!-- Lower 2-Column Widget Grid (Ranked Data Bars, Comparative Statements, Record Tables) -->
                <?php if ($cards !== []): ?>
                    <section class="aza-bi-grid" aria-label="Dashboard details">
                        <?php foreach ($cards as $card): ?>
                            <?php
                            $cardType = (string) ($card['type'] ?? 'table');
                            $isWide   = ! empty($card['wide']);
                            $rows     = $card['rows'] ?? [];
                            $cols     = $card['columns'] ?? [];
                            ?>
                            <article class="aza-bi-card<?= $isWide ? ' is-wide' : '' ?>" data-bi-card>
                                <div class="aza-bi-card-head">
                                    <h2 class="aza-bi-card-title"><?= esc((string) $card['title']) ?></h2>
                                    <button type="button" class="aza-bi-expand-btn js-bi-expand" aria-label="Expand table" title="Full screen">
                                        <?= AzaIcons::ui('expand', 15) ?>
                                    </button>
                                </div>

                                <?php if ($rows === []): ?>
                                    <div class="aza-bi-empty"><?= esc((string) ($card['empty'] ?? 'No records found.')) ?></div>
                                <?php elseif ($cardType === 'ranked_bars'): ?>
                                    <div class="aza-bi-table-wrap">
                                        <table class="aza-bi-ranked-table">
                                            <thead>
                                                <tr>
                                                    <?php foreach ($cols as $idx => $colTitle): ?>
                                                        <th><?= esc((string) $colTitle) ?><?= $idx === count($cols) - 1 ? ' &#9662;' : '' ?></th>
                                                    <?php endforeach; ?>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                <?php foreach ($rows as $row): ?>
                                                    <tr data-bi-row="<?= esc(strtolower((string) $row['label'] . ' ' . implode(' ', $row['cols'] ?? [])), 'attr') ?>">
                                                        <td>
                                                            <div class="aza-bi-bar-cell">
                                                                <span class="aza-bi-bar-fill" style="width: <?= (int) ($row['barPct'] ?? 0) ?>%;"></span>
                                                                <a href="<?= site_url((string) ($row['href'] ?? 'home')) ?>" class="aza-bi-bar-link" title="<?= esc((string) $row['label'], 'attr') ?>">
                                                                    <?= esc((string) $row['label']) ?>
                                                                </a>
                                                                <?php if (! empty($row['badge'])): ?>
                                                                    <span class="aza-bi-pill is-<?= esc((string) $row['badge']['tone'], 'attr') ?>"><?= esc((string) $row['badge']['text']) ?></span>
                                                                <?php endif; ?>
                                                            </div>
                                                        </td>
                                                        <?php foreach ($row['cols'] ?? [] as $cell): ?>
                                                            <td><?= esc((string) $cell) ?></td>
                                                        <?php endforeach; ?>
                                                    </tr>
                                                <?php endforeach; ?>
                                            </tbody>
                                        </table>
                                    </div>
                                <?php elseif ($cardType === 'comparative'): ?>
                                    <div class="aza-bi-table-wrap">
                                        <table class="aza-bi-comp-table">
                                            <thead>
                                                <tr>
                                                    <?php foreach ($cols as $colTitle): ?>
                                                        <th><?= esc((string) $colTitle) ?></th>
                                                    <?php endforeach; ?>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                <?php foreach ($rows as $row): ?>
                                                    <tr data-bi-row="<?= esc(strtolower((string) $row['label']), 'attr') ?>">
                                                        <td><?= esc((string) $row['label']) ?></td>
                                                        <td><?= esc((string) $row['curr']) ?></td>
                                                        <td class="text-muted"><?= esc((string) $row['prev']) ?></td>
                                                        <td>
                                                            <span class="aza-bi-delta is-<?= esc((string) ($row['direction'] ?? 'flat'), 'attr') ?>">
                                                                <?= esc((string) $row['delta']) ?>
                                                            </span>
                                                        </td>
                                                    </tr>
                                                <?php endforeach; ?>
                                            </tbody>
                                        </table>
                                    </div>
                                <?php else: ?>
                                    <div class="aza-bi-table-wrap">
                                        <table class="aza-bi-detail-table">
                                            <thead>
                                                <tr>
                                                    <?php foreach ($cols as $colTitle): ?>
                                                        <th><?= esc((string) $colTitle) ?></th>
                                                    <?php endforeach; ?>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                <?php foreach ($rows as $row): ?>
                                                    <tr data-bi-row="<?= esc(strtolower((string) $row['label'] . ' ' . implode(' ', $row['cols'] ?? [])), 'attr') ?>">
                                                        <td>
                                                            <a href="<?= site_url((string) ($row['href'] ?? 'home')) ?>" style="font-weight:500;">
                                                                <?= esc((string) $row['label']) ?>
                                                            </a>
                                                            <?php if (! empty($row['badge'])): ?>
                                                                <span class="aza-bi-pill is-<?= esc((string) $row['badge']['tone'], 'attr') ?>"><?= esc((string) $row['badge']['text']) ?></span>
                                                            <?php endif; ?>
                                                        </td>
                                                        <?php foreach ($row['cols'] ?? [] as $cell): ?>
                                                            <td><?= esc((string) $cell) ?></td>
                                                        <?php endforeach; ?>
                                                    </tr>
                                                <?php endforeach; ?>
                                            </tbody>
                                        </table>
                                    </div>
                                <?php endif; ?>
                            </article>
                        <?php endforeach; ?>
                    </section>
                <?php endif; ?>
            </div>
        </main>
    </div>

    <!-- Full-Screen Widget Lightbox (Desktop) -->
    <div class="aza-bi-lightbox print_hide" id="aza-bi-lightbox" role="dialog" aria-modal="true" aria-hidden="true">
        <div class="aza-bi-lightbox-panel">
            <div class="aza-bi-card-head">
                <h2 class="aza-bi-card-title" id="aza-bi-lightbox-title"></h2>
                <button type="button" class="aza-drawer-close" id="aza-bi-lightbox-close" aria-label="Close expanded view">
                    <?= AzaIcons::ui('x', 20) ?>
                </button>
            </div>
            <div id="aza-bi-lightbox-body"></div>
        </div>
    </div>
</div>

<?= view('partial/footer') ?>
