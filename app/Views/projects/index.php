<?php
/**
 * @var list<array<string, mixed>> $projects
 * @var int                        $totalProjects
 * @var array<string, mixed>       $counts
 * @var array<string, mixed>       $kpis
 * @var list<array<string, mixed>> $byStatus
 * @var list<array<string, mixed>> $topBudgets
 * @var list<array<string, mixed>> $customers
 * @var list<array<string, mixed>> $employees
 * @var string                     $activeStatus
 * @var string                     $activeSort
 * @var string                     $searchQuery
 * @var string                     $initialView
 * @var int                        $page
 * @var int                        $perPage
 * @var string                     $currencySymbol
 * @var string|null                $success
 * @var string|null                $error
 */

use App\Libraries\AzaIcons;

$startIdx = $totalProjects > 0 ? (($page - 1) * $perPage) + 1 : 0;
$endIdx   = min($totalProjects, $page * $perPage);
$hasPrev  = $page > 1;
$hasNext  = $endIdx < $totalProjects;

$buildUrl = static function (array $overrides = []) use ($activeStatus, $activeSort, $searchQuery, $initialView, $page): string {
    $params = [
        'status' => array_key_exists('status', $overrides) ? $overrides['status'] : $activeStatus,
        'sort'   => array_key_exists('sort', $overrides) ? $overrides['sort'] : $activeSort,
        'q'      => array_key_exists('q', $overrides) ? $overrides['q'] : $searchQuery,
        'view'   => array_key_exists('view', $overrides) ? $overrides['view'] : $initialView,
        'page'   => $overrides['page'] ?? $page,
    ];

    if ($params['status'] === '' || $params['status'] === 'all') {
        unset($params['status']);
    }
    if ($params['sort'] === '' || $params['sort'] === 'recent') {
        unset($params['sort']);
    }
    if ($params['q'] === '' || $params['q'] === null) {
        unset($params['q']);
    }
    if ($params['view'] === '' || $params['view'] === 'kanban') {
        unset($params['view']);
    }
    if ((int) $params['page'] <= 1) {
        unset($params['page']);
    }

    $qs = http_build_query($params);

    return site_url('projects') . ($qs !== '' ? '?' . $qs : '');
};

$chips = [
    'all'       => ['label' => 'All Projects', 'count' => (int) ($counts['all'] ?? 0)],
    'active'    => ['label' => 'Active', 'count' => (int) ($counts['active'] ?? 0)],
    'planned'   => ['label' => 'Planned', 'count' => (int) ($counts['planned'] ?? 0)],
    'on_hold'   => ['label' => 'On Hold', 'count' => (int) ($counts['on_hold'] ?? 0)],
    'completed' => ['label' => 'Completed', 'count' => (int) ($counts['completed'] ?? 0)],
    'favorites' => ['label' => 'Favorites', 'count' => (int) ($counts['favorites'] ?? 0)],
    'overdue'   => ['label' => 'Overdue', 'count' => (int) ($counts['overdue'] ?? 0)],
    'archived'  => ['label' => 'Archived', 'count' => (int) ($counts['archived'] ?? 0)],
];

$fmtMoney = static fn (float $v): string => ($currencySymbol !== '' ? $currencySymbol . ' ' : '') . number_format($v, 2);

$maxStatusCount = 1;

foreach ($byStatus as $row) {
    $maxStatusCount = max($maxStatusCount, (int) ($row['count'] ?? 0));
}
$maxBudget = 1.0;

foreach ($topBudgets as $row) {
    $maxBudget = max($maxBudget, (float) ($row['budget_amount'] ?? 0.0), (float) ($row['actual_spend'] ?? 0.0));
}
?>

<?= view('partial/header') ?>

<div
    class="aza-cust-shell aza-fullbleed"
    id="aza-cust-shell"
    data-view-key="aza_projects_view"
    data-default-desktop-view="<?= esc($initialView, 'attr') ?>"
    data-view-mode="<?= esc($initialView, 'attr') ?>"
>
    <!-- Odoo 19 3-Slot Control Panel -->
    <div class="aza-cust-cp print_hide">
        <div class="aza-cust-cp-left">
            <button type="button" class="btn btn-primary btn-sm" data-toggle="modal" data-target="#azaPrjNewModal">
                New
            </button>
            <h1 class="aza-cust-cp-title">Projects</h1>

            <div class="dropdown">
                <button type="button" class="aza-cust-actions-dot dropdown-toggle" data-toggle="dropdown" aria-label="Project actions">
                    <?= AzaIcons::ui('more-vertical', 16) ?>
                </button>
                <ul class="dropdown-menu">
                    <li><a href="<?= site_url('projects/view/-1') ?>">New Full Project Sheet</a></li>
                    <li><a href="<?= site_url('projects/tasks?scope=my') ?>">My Tasks</a></li>
                    <li><a href="<?= site_url('projects/tasks?scope=all') ?>">All Tasks</a></li>
                    <li class="divider"></li>
                    <li>
                        <a
                            href="#"
                            id="aza-cust-delete-selected"
                            data-url="<?= site_url('projects/delete') ?>"
                            data-confirm="<?= esc(lang('Projects.confirm_delete'), 'attr') ?>"
                        >Archive Selected</a>
                    </li>
                    <li>
                        <a
                            href="#"
                            id="aza-cust-restore-selected"
                            data-url="<?= site_url('projects/restore') ?>"
                            data-confirm="Restore selected project(s)?"
                        >Restore Selected</a>
                    </li>
                    <li class="divider"></li>
                    <li><a href="<?= site_url('analytics/projects') ?>">Portfolio Analytics</a></li>
                </ul>
            </div>
        </div>

        <div class="aza-cust-cp-center" id="aza-cust-search-slot">
            <form method="get" action="<?= site_url('projects') ?>" class="aza-sales-search-form">
                <?php if ($activeStatus !== '' && $activeStatus !== 'all'): ?>
                    <input type="hidden" name="status" value="<?= esc($activeStatus, 'attr') ?>">
                <?php endif; ?>
                <?php if ($activeSort !== '' && $activeSort !== 'recent'): ?>
                    <input type="hidden" name="sort" value="<?= esc($activeSort, 'attr') ?>">
                <?php endif; ?>
                <?php if ($initialView !== 'kanban'): ?>
                    <input type="hidden" name="view" value="<?= esc($initialView, 'attr') ?>">
                <?php endif; ?>

                <div class="aza-sales-search-pill">
                    <span class="aza-bi-search-icon"><?= AzaIcons::ui('search', 15) ?></span>
                    <?php if ($activeStatus !== '' && $activeStatus !== 'all' && isset($chips[$activeStatus])): ?>
                        <span class="aza-sales-facet">
                            <span><?= esc($chips[$activeStatus]['label']) ?></span>
                            <a href="<?= esc($buildUrl(['status' => 'all', 'page' => 1]), 'attr') ?>" aria-label="Clear filter">
                                <?= AzaIcons::ui('x', 12) ?>
                            </a>
                        </span>
                    <?php endif; ?>
                    <input
                        type="search"
                        name="q"
                        id="aza-cust-live-search"
                        value="<?= esc($searchQuery, 'attr') ?>"
                        placeholder="Search project, code, client, manager..."
                        autocomplete="off"
                    >
                    <?php if ($searchQuery !== ''): ?>
                        <a href="<?= esc($buildUrl(['q' => '', 'page' => 1]), 'attr') ?>" class="aza-sales-clear-q" aria-label="Clear search">
                            <?= AzaIcons::ui('x', 14) ?>
                        </a>
                    <?php endif; ?>
                </div>
            </form>
        </div>

        <div class="aza-cust-cp-right">
            <div class="aza-sales-pager aza-cust-d-only">
                <span id="aza-cust-pager-count"><?= $startIdx ?>&ndash;<?= $endIdx ?> / <?= $totalProjects ?></span>
                <div class="aza-bi-steppers">
                    <a href="<?= $hasPrev ? esc($buildUrl(['page' => $page - 1]), 'attr') : '#' ?>" class="aza-bi-step-btn<?= ! $hasPrev ? ' is-disabled' : '' ?>" aria-label="Previous">
                        <?= AzaIcons::ui('chevron-left', 15) ?>
                    </a>
                    <a href="<?= $hasNext ? esc($buildUrl(['page' => $page + 1]), 'attr') : '#' ?>" class="aza-bi-step-btn<?= ! $hasNext ? ' is-disabled' : '' ?>" aria-label="Next">
                        <?= AzaIcons::ui('chevron-right', 15) ?>
                    </a>
                </div>
            </div>

            <div class="aza-view-switcher aza-cust-d-only" role="group" aria-label="View switcher">
                <button type="button" class="<?= $initialView === 'list' ? 'is-active' : '' ?>" data-cust-view="list" title="List view" aria-label="List view">
                    <?= AzaIcons::ui('list', 15) ?>
                </button>
                <button type="button" class="<?= $initialView === 'kanban' ? 'is-active' : '' ?>" data-cust-view="kanban" title="Kanban view" aria-label="Kanban view">
                    <?= AzaIcons::ui('kanban', 15) ?>
                </button>
                <button type="button" class="<?= $initialView === 'graph' ? 'is-active' : '' ?>" data-cust-view="graph" title="Analytics view" aria-label="Analytics view">
                    <?= AzaIcons::ui('bar-chart', 15) ?>
                </button>
            </div>

            <a href="<?= site_url('projects/tasks?scope=all') ?>" class="btn btn-default btn-sm aza-cust-d-only">All Tasks</a>

            <button type="button" class="aza-cp-icon-btn aza-cust-m-only" id="aza-cust-m-search-btn" aria-label="Search">
                <?= AzaIcons::ui('search', 17) ?>
            </button>
        </div>
    </div>

    <!-- Segment Chips & Sort Controls -->
    <div class="aza-cust-filter-bar print_hide" role="navigation" aria-label="Project segments">
        <div class="aza-cust-filter-chips">
            <?php foreach ($chips as $key => $meta): ?>
                <?php $isCurrent = ($activeStatus === '' && $key === 'all') || $activeStatus === $key; ?>
                <a href="<?= esc($buildUrl(['status' => $key, 'page' => 1]), 'attr') ?>" class="aza-acc-chip<?= $isCurrent ? ' is-active' : '' ?>">
                    <span><?= esc($meta['label']) ?></span>
                    <?php if ($meta['count'] > 0): ?>
                        <span class="text-muted" style="font-size:11px;">(<?= $meta['count'] ?>)</span>
                    <?php endif; ?>
                </a>
            <?php endforeach; ?>
        </div>

        <form method="get" action="<?= site_url('projects') ?>" class="aza-cust-filter-right">
            <?php if ($activeStatus !== '' && $activeStatus !== 'all'): ?>
                <input type="hidden" name="status" value="<?= esc($activeStatus, 'attr') ?>">
            <?php endif; ?>
            <?php if ($searchQuery !== ''): ?>
                <input type="hidden" name="q" value="<?= esc($searchQuery, 'attr') ?>">
            <?php endif; ?>

            <select name="sort" onchange="this.form.submit();" aria-label="Sort projects">
                <option value="recent" <?= $activeSort === 'recent' ? 'selected' : '' ?>>Sort: Favorites &amp; Recent</option>
                <option value="name" <?= $activeSort === 'name' ? 'selected' : '' ?>>Sort: Name (A&ndash;Z)</option>
                <option value="budget" <?= $activeSort === 'budget' ? 'selected' : '' ?>>Sort: Highest Budget</option>
                <option value="burn" <?= $activeSort === 'burn' ? 'selected' : '' ?>>Sort: Highest Burn Rate</option>
            </select>
        </form>
    </div>

    <!-- Odoo Portfolio Pipeline Strip -->
    <div class="aza-cust-pipeline-bar print_hide">
        <a href="<?= esc($buildUrl(['status' => 'active', 'page' => 1]), 'attr') ?>" class="aza-cust-pipe-stage<?= ($activeStatus === '' || $activeStatus === 'all' || $activeStatus === 'active') ? ' is-active' : '' ?>">
            <span class="aza-cust-pipe-val"><?= esc($fmtMoney((float) ($kpis['total_budget'] ?? 0.0))) ?></span>
            <span class="aza-cust-pipe-lbl">Portfolio Budget</span>
            <span class="aza-cust-pipe-sub"><?= (int) ($kpis['active_projects'] ?? 0) ?> active &middot; <?= (int) ($kpis['total_projects'] ?? 0) ?> total</span>
        </a>

        <span class="aza-cust-pipe-chevron" aria-hidden="true"><?= AzaIcons::ui('chevron-right', 18) ?></span>

        <a href="<?= esc($buildUrl(['status' => 'all', 'sort' => 'burn', 'page' => 1]), 'attr') ?>" class="aza-cust-pipe-stage is-teal">
            <span class="aza-cust-pipe-val"><?= esc($fmtMoney((float) ($kpis['total_spend'] ?? 0.0))) ?></span>
            <span class="aza-cust-pipe-lbl">Actual Spend</span>
            <span class="aza-cust-pipe-sub"><?= number_format((float) ($kpis['portfolio_burn'] ?? 0.0), 1) ?>% portfolio burn</span>
        </a>

        <span class="aza-cust-pipe-chevron" aria-hidden="true"><?= AzaIcons::ui('chevron-right', 18) ?></span>

        <a href="<?= site_url('projects/tasks?scope=all') ?>" class="aza-cust-pipe-stage is-warn">
            <span class="aza-cust-pipe-val"><?= esc($fmtMoney((float) ($kpis['unbilled_value'] ?? 0.0))) ?></span>
            <span class="aza-cust-pipe-lbl">Unbilled Time</span>
            <span class="aza-cust-pipe-sub"><?= (int) ($counts['total_tasks'] ?? 0) ?> tasks &middot; <?= number_format((float) ($kpis['utilization_rate'] ?? 0.0), 1) ?>% billable</span>
        </a>
    </div>

    <?php if (! empty($success)): ?>
        <div class="alert alert-success alert-dismissible print_hide" style="margin:10px 16px 0;">
            <button type="button" class="close" data-dismiss="alert">&times;</button>
            <?= esc($success) ?>
        </div>
    <?php endif; ?>
    <?php if (! empty($error)): ?>
        <div class="alert alert-danger alert-dismissible print_hide" style="margin:10px 16px 0;">
            <button type="button" class="close" data-dismiss="alert">&times;</button>
            <?= esc($error) ?>
        </div>
    <?php endif; ?>

    <?php if ($projects === []): ?>
        <div class="aza-cust-empty">
            <div class="aza-cust-empty-ico"><?= AzaIcons::ui('layers', 28) ?></div>
            <h2>No Projects Found.</h2>
            <p>Organize tasks, billable timesheets, expenses, and customer deliverables cleanly inside Odoo Projects.</p>
            <button type="button" class="btn btn-primary btn-sm" data-toggle="modal" data-target="#azaPrjNewModal">Create First Project</button>
        </div>
    <?php else: ?>
        <!-- Kanban Portfolio Cards -->
        <div class="aza-cust-kanban">
            <?php foreach ($projects as $proj): ?>
                <?php
                $pid       = (int) $proj['project_id'];
                $viewUrl   = site_url('projects/view/' . $pid);
                $tasksUrl  = site_url('projects/tasks?project_id=' . $pid);
                $burnPct   = min(100, max(0, (int) round((float) $proj['burn_rate'])));
                $searchStr = strtolower(implode(' ', [
                    $proj['project_number'],
                    $proj['project_name'],
                    $proj['customer_name'],
                    $proj['manager_name'],
                    $proj['status_label'],
                ]));
                ?>
                <div class="aza-cust-card aza-prj-card" data-cust-search="<?= esc($searchStr, 'attr') ?>">
                    <div class="aza-cust-card-top">
                        <span class="aza-cust-avatar is-<?= esc($proj['avatar_tone'], 'attr') ?>"><?= esc($proj['initials']) ?></span>
                        <div class="aza-cust-card-main">
                            <a href="<?= esc($viewUrl, 'attr') ?>" class="aza-cust-card-title aza-prj-card-link">
                                <?= esc($proj['project_name']) ?>
                            </a>
                            <div class="aza-cust-card-sub">
                                <?= esc($proj['project_number']) ?> &middot; <?= esc($proj['customer_name']) ?>
                            </div>
                        </div>
                        <button
                            type="button"
                            class="aza-prj-fav-btn js-prj-fav-btn<?= $proj['is_favorite'] ? ' is-fav' : '' ?>"
                            data-url="<?= esc(site_url('projects/toggleFavorite/' . $pid), 'attr') ?>"
                            title="Toggle favorite"
                            aria-label="Toggle favorite"
                        >
                            <?= AzaIcons::ui('star', 15) ?>
                        </button>
                    </div>

                    <div class="aza-cust-card-meta-list">
                        <div class="aza-cust-card-meta-item"><?= AzaIcons::ui('user', 12) ?> <span><?= esc($proj['manager_name']) ?></span></div>
                        <?php if ($proj['start_date'] !== '' || $proj['end_date'] !== ''): ?>
                            <div class="aza-cust-card-meta-item">
                                <?= AzaIcons::ui('calendar', 12) ?>
                                <span><?= esc($proj['start_date'] ?: 'TBD') ?> &rarr; <?= esc($proj['end_date'] ?: 'TBD') ?></span>
                            </div>
                        <?php endif; ?>
                    </div>

                    <?php if ((float) $proj['budget_amount'] > 0.0): ?>
                        <div class="aza-prj-burn-wrap">
                            <div class="aza-cust-bar-head" style="font-size:11.5px; margin-bottom:3px;">
                                <span><?= esc($fmtMoney((float) $proj['actual_spend'])) ?> / <?= esc($fmtMoney((float) $proj['budget_amount'])) ?></span>
                                <strong><?= number_format((float) $proj['burn_rate'], 0) ?>%</strong>
                            </div>
                            <div class="aza-cust-bar-track" style="height:6px;">
                                <div class="aza-cust-bar-fill<?= $proj['burn_rate'] > 90 ? '' : ' is-teal' ?>" style="width: <?= $burnPct ?>%;"></div>
                            </div>
                        </div>
                    <?php endif; ?>

                    <div class="aza-cust-card-foot">
                        <div style="display:flex; align-items:center; gap:6px;">
                            <a href="<?= esc($tasksUrl, 'attr') ?>" class="btn btn-default btn-xs">
                                Tasks (<?= (int) $proj['tasks_open'] ?>/<?= (int) $proj['tasks_total'] ?>)
                            </a>
                            <a href="<?= esc($viewUrl, 'attr') ?>" class="btn btn-default btn-xs">Dossier</a>
                        </div>
                        <span class="aza-cust-pill is-<?= esc($proj['status_tone'], 'attr') ?>"><?= esc($proj['status_label']) ?></span>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>

        <!-- High-Density List View -->
        <div class="aza-cust-table-wrap">
            <table class="aza-cust-table">
                <thead>
                    <tr>
                        <th style="width:36px;"><input type="checkbox" id="aza-cust-select-all" aria-label="Select all"></th>
                        <th style="width:28px;"></th>
                        <th>Project</th>
                        <th>Customer</th>
                        <th>Manager</th>
                        <th class="is-num">Tasks</th>
                        <th class="is-num">Budget</th>
                        <th class="is-num">Spend</th>
                        <th>Status</th>
                        <th class="is-num print_hide" style="width:1%;">Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($projects as $proj): ?>
                        <?php
                        $pid       = (int) $proj['project_id'];
                        $viewUrl   = site_url('projects/view/' . $pid);
                        $tasksUrl  = site_url('projects/tasks?project_id=' . $pid);
                        $searchStr = strtolower(implode(' ', [
                            $proj['project_number'],
                            $proj['project_name'],
                            $proj['customer_name'],
                            $proj['manager_name'],
                        ]));
                        ?>
                        <tr class="js-cust-clickable-row" data-href="<?= esc($viewUrl, 'attr') ?>" data-cust-search="<?= esc($searchStr, 'attr') ?>">
                            <td onclick="event.stopPropagation();">
                                <input type="checkbox" class="js-cust-row-check" value="<?= $pid ?>" aria-label="Select project">
                            </td>
                            <td onclick="event.stopPropagation();">
                                <button
                                    type="button"
                                    class="aza-prj-fav-btn js-prj-fav-btn<?= $proj['is_favorite'] ? ' is-fav' : '' ?>"
                                    data-url="<?= esc(site_url('projects/toggleFavorite/' . $pid), 'attr') ?>"
                                    title="Toggle favorite"
                                >
                                    <?= AzaIcons::ui('star', 14) ?>
                                </button>
                            </td>
                            <td>
                                <div class="aza-cust-name-cell">
                                    <span class="aza-cust-avatar is-<?= esc($proj['avatar_tone'], 'attr') ?>"><?= esc($proj['initials']) ?></span>
                                    <div style="min-width:0;">
                                        <a href="<?= esc($viewUrl, 'attr') ?>" class="aza-cust-name-link"><?= esc($proj['project_name']) ?></a>
                                        <div class="text-muted small"><?= esc($proj['project_number']) ?></div>
                                    </div>
                                </div>
                            </td>
                            <td><?= esc($proj['customer_name']) ?></td>
                            <td><?= esc($proj['manager_name']) ?></td>
                            <td class="is-num">
                                <a href="<?= esc($tasksUrl, 'attr') ?>" onclick="event.stopPropagation();" class="aza-cust-tag">
                                    <?= (int) $proj['tasks_done'] ?> / <?= (int) $proj['tasks_total'] ?>
                                </a>
                            </td>
                            <td class="is-num"><strong><?= esc($fmtMoney((float) $proj['budget_amount'])) ?></strong></td>
                            <td class="is-num">
                                <strong><?= esc($fmtMoney((float) $proj['actual_spend'])) ?></strong>
                                <div class="text-muted small"><?= number_format((float) $proj['burn_rate'], 1) ?>%</div>
                            </td>
                            <td><span class="aza-cust-pill is-<?= esc($proj['status_tone'], 'attr') ?>"><?= esc($proj['status_label']) ?></span></td>
                            <td class="is-num print_hide" style="white-space:nowrap;" onclick="event.stopPropagation();">
                                <a href="<?= esc($tasksUrl, 'attr') ?>" class="btn btn-default btn-xs">Tasks</a>
                                <a href="<?= esc($viewUrl, 'attr') ?>" class="btn btn-default btn-xs">Open</a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <!-- Analytics / Graph View -->
        <div class="aza-cust-graph-wrap">
            <div class="aza-cust-graph-grid">
                <div class="aza-cust-graph-card">
                    <h3>Projects by Stage</h3>
                    <?php foreach ($byStatus as $row): ?>
                        <?php $pct = max(4, (int) round(($row['count'] / $maxStatusCount) * 100)); ?>
                        <div class="aza-cust-bar-row">
                            <div class="aza-cust-bar-head">
                                <span><?= esc((string) $row['label']) ?></span>
                                <strong><?= (int) $row['count'] ?> projects</strong>
                            </div>
                            <div class="aza-cust-bar-track">
                                <div class="aza-cust-bar-fill" style="width: <?= $pct ?>%;"></div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>

                <div class="aza-cust-graph-card">
                    <h3>Top Project Budgets</h3>
                    <?php foreach ($topBudgets as $row): ?>
                        <?php $pct = $maxBudget > 0 ? max(4, (int) round(((float) $row['budget_amount'] / $maxBudget) * 100)) : 4; ?>
                        <div class="aza-cust-bar-row">
                            <div class="aza-cust-bar-head">
                                <span><?= esc((string) $row['project_name']) ?></span>
                                <strong><?= esc($fmtMoney((float) $row['budget_amount'])) ?></strong>
                            </div>
                            <div class="aza-cust-bar-track">
                                <div class="aza-cust-bar-fill is-teal" style="width: <?= $pct ?>%;"></div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
    <?php endif; ?>

    <?php if ($totalProjects > $perPage): ?>
        <div class="aza-cust-pager-foot print_hide">
            <span class="text-muted" style="font-size:12.5px;">Showing <?= $startIdx ?>&ndash;<?= $endIdx ?> of <?= $totalProjects ?></span>
            <div class="aza-bi-steppers">
                <a href="<?= $hasPrev ? esc($buildUrl(['page' => $page - 1]), 'attr') : '#' ?>" class="btn btn-default btn-xs<?= ! $hasPrev ? ' disabled' : '' ?>">Previous</a>
                <a href="<?= $hasNext ? esc($buildUrl(['page' => $page + 1]), 'attr') : '#' ?>" class="btn btn-default btn-xs<?= ! $hasNext ? ' disabled' : '' ?>">Next</a>
            </div>
        </div>
    <?php endif; ?>
</div>

<!-- Quick Create Project Modal -->
<div class="modal fade print_hide" id="azaPrjNewModal" tabindex="-1" role="dialog" aria-labelledby="azaPrjNewModalLabel">
    <div class="modal-dialog" role="document">
        <form method="post" action="<?= site_url('projects/save') ?>" class="modal-content">
            <?= csrf_field() ?>
            <div class="modal-header">
                <button type="button" class="close" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button>
                <h4 class="modal-title" id="azaPrjNewModalLabel">New Project</h4>
            </div>
            <div class="modal-body">
                <div class="row">
                    <div class="col-sm-8">
                        <div class="form-group">
                            <label for="aza-prj-modal-name">Project Name *</label>
                            <input type="text" name="project_name" id="aza-prj-modal-name" class="form-control input-sm" required placeholder="e.g. ERP Rollout Phase II">
                        </div>
                    </div>
                    <div class="col-sm-4">
                        <div class="form-group">
                            <label for="aza-prj-modal-code">Code</label>
                            <input type="text" name="project_number" id="aza-prj-modal-code" class="form-control input-sm" placeholder="Auto PRJ-XXXX">
                        </div>
                    </div>
                </div>
                <div class="row">
                    <div class="col-sm-6">
                        <div class="form-group">
                            <label for="aza-prj-modal-customer">Customer</label>
                            <select name="customer_id" id="aza-prj-modal-customer" class="form-control input-sm">
                                <option value="0">Internal / None</option>
                                <?php foreach ($customers as $c): ?>
                                    <option value="<?= (int) $c['person_id'] ?>"><?= esc(trim((string) $c['full_name'])) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>
                    <div class="col-sm-6">
                        <div class="form-group">
                            <label for="aza-prj-modal-manager">Project Manager</label>
                            <select name="employee_id" id="aza-prj-modal-manager" class="form-control input-sm">
                                <option value="0">Current User</option>
                                <?php foreach ($employees as $e): ?>
                                    <option value="<?= (int) $e['person_id'] ?>"><?= esc((string) $e['full_name']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>
                </div>
                <div class="row">
                    <div class="col-sm-4">
                        <div class="form-group">
                            <label for="aza-prj-modal-budget">Budget</label>
                            <input type="number" step="0.01" min="0" name="budget_amount" id="aza-prj-modal-budget" class="form-control input-sm" value="0.00">
                        </div>
                    </div>
                    <div class="col-sm-4">
                        <div class="form-group">
                            <label for="aza-prj-modal-start">Start Date</label>
                            <input type="date" name="start_date" id="aza-prj-modal-start" class="form-control input-sm" value="<?= esc(date('Y-m-d'), 'attr') ?>">
                        </div>
                    </div>
                    <div class="col-sm-4">
                        <div class="form-group">
                            <label for="aza-prj-modal-end">End Date</label>
                            <input type="date" name="end_date" id="aza-prj-modal-end" class="form-control input-sm">
                        </div>
                    </div>
                </div>
                <div class="form-group" style="margin-bottom:0;">
                    <label for="aza-prj-modal-desc">Description</label>
                    <textarea name="description" id="aza-prj-modal-desc" rows="3" class="form-control input-sm" placeholder="Deliverables, scope, or milestones..."></textarea>
                </div>
            </div>
            <div class="modal-footer">
                <a href="<?= site_url('projects/view/-1') ?>" class="btn btn-link btn-sm pull-left">Open Full Charter Form</a>
                <button type="button" class="btn btn-default btn-sm" data-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-primary btn-sm">Create Project</button>
            </div>
        </form>
    </div>
</div>

<?= view('partial/footer') ?>
