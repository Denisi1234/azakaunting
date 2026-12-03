<?php
/**
 * @var string                            $scope
 * @var string                            $viewType
 * @var int                               $projectId
 * @var string                            $searchQuery
 * @var list<array<string, mixed>>        $projects
 * @var list<array<string, mixed>>        $tasks
 * @var list<array<string, mixed>>        $employees
 * @var list<string>                      $stages
 * @var array<string, int>                $stageCounts
 * @var array<string, array<string, int>> $pivot
 * @var string|null                       $success
 * @var string|null                       $error
 */

use App\Libraries\AzaIcons;

$buildTaskUrl = static function (array $overrides = []) use ($scope, $viewType, $projectId, $searchQuery): string {
    $params = [
        'scope'      => array_key_exists('scope', $overrides) ? $overrides['scope'] : $scope,
        'view'       => array_key_exists('view', $overrides) ? $overrides['view'] : $viewType,
        'project_id' => array_key_exists('project_id', $overrides) ? $overrides['project_id'] : $projectId,
        'q'          => array_key_exists('q', $overrides) ? $overrides['q'] : $searchQuery,
    ];
    if ((int) $params['project_id'] <= 0) {
        unset($params['project_id']);
    }
    if ($params['q'] === '' || $params['q'] === null) {
        unset($params['q']);
    }

    return site_url('projects/tasks') . '?' . http_build_query($params);
};

$maxStageCnt = max(1, ...array_values($stageCounts ?: [1]));
?>

<?= view('partial/header') ?>

<div class="aza-cust-shell aza-fullbleed" id="aza-cust-shell">
    <!-- Odoo 19 3-Slot Control Panel -->
    <div class="aza-cust-cp print_hide">
        <div class="aza-cust-cp-left">
            <a href="<?= site_url('projects/task/0' . ($projectId > 0 ? '?project_id=' . $projectId : '')) ?>" class="btn btn-primary btn-sm">New</a>
            <div class="aza-sales-breadcrumb">
                <a href="<?= site_url('projects') ?>" class="aza-sales-breadcrumb-parent">Projects</a>
                <span class="aza-sales-breadcrumb-curr"><?= $scope === 'my' ? 'My Tasks' : 'All Tasks' ?></span>
            </div>
        </div>

        <div class="aza-cust-cp-center" id="aza-cust-search-slot">
            <form method="get" action="<?= site_url('projects/tasks') ?>" class="aza-sales-search-form">
                <input type="hidden" name="scope" value="<?= esc($scope, 'attr') ?>">
                <input type="hidden" name="view" value="<?= esc($viewType, 'attr') ?>">
                <?php if ($projectId > 0): ?>
                    <input type="hidden" name="project_id" value="<?= $projectId ?>">
                <?php endif; ?>

                <div class="aza-sales-search-pill">
                    <span class="aza-bi-search-icon"><?= AzaIcons::ui('search', 15) ?></span>
                    <input
                        type="search"
                        name="q"
                        id="aza-cust-live-search"
                        value="<?= esc($searchQuery, 'attr') ?>"
                        placeholder="Search tasks, tags, projects..."
                        autocomplete="off"
                    >
                    <?php if ($searchQuery !== ''): ?>
                        <a href="<?= esc($buildTaskUrl(['q' => '']), 'attr') ?>" class="aza-sales-clear-q" aria-label="Clear search">
                            <?= AzaIcons::ui('x', 14) ?>
                        </a>
                    <?php endif; ?>
                </div>
            </form>
        </div>

        <div class="aza-cust-cp-right">
            <div class="aza-view-switcher aza-cust-d-only" role="group" aria-label="Task views">
                <a href="<?= esc($buildTaskUrl(['view' => 'kanban']), 'attr') ?>" class="btn btn-xs <?= $viewType === 'kanban' ? 'is-active' : '' ?>" title="Kanban">
                    <?= AzaIcons::ui('kanban', 15) ?>
                </a>
                <a href="<?= esc($buildTaskUrl(['view' => 'list']), 'attr') ?>" class="btn btn-xs <?= $viewType === 'list' ? 'is-active' : '' ?>" title="List">
                    <?= AzaIcons::ui('list', 15) ?>
                </a>
                <a href="<?= esc($buildTaskUrl(['view' => 'calendar']), 'attr') ?>" class="btn btn-xs <?= $viewType === 'calendar' ? 'is-active' : '' ?>" title="Schedule">
                    <?= AzaIcons::ui('calendar', 15) ?>
                </a>
                <a href="<?= esc($buildTaskUrl(['view' => 'pivot']), 'attr') ?>" class="btn btn-xs <?= $viewType === 'pivot' ? 'is-active' : '' ?>" title="Pivot">
                    <?= AzaIcons::ui('layout-grid', 15) ?>
                </a>
                <a href="<?= esc($buildTaskUrl(['view' => 'graph']), 'attr') ?>" class="btn btn-xs <?= $viewType === 'graph' ? 'is-active' : '' ?>" title="Graph">
                    <?= AzaIcons::ui('bar-chart', 15) ?>
                </a>
            </div>

            <button type="button" class="aza-cp-icon-btn aza-cust-m-only" id="aza-cust-m-search-btn" aria-label="Search">
                <?= AzaIcons::ui('search', 17) ?>
            </button>
        </div>
    </div>

    <!-- Scope Chips & Project Filter -->
    <div class="aza-cust-filter-bar print_hide">
        <div class="aza-cust-filter-chips">
            <a href="<?= esc($buildTaskUrl(['scope' => 'all']), 'attr') ?>" class="aza-acc-chip<?= $scope !== 'my' ? ' is-active' : '' ?>">All Tasks</a>
            <a href="<?= esc($buildTaskUrl(['scope' => 'my']), 'attr') ?>" class="aza-acc-chip<?= $scope === 'my' ? ' is-active' : '' ?>">My Tasks</a>
        </div>

        <form method="get" action="<?= site_url('projects/tasks') ?>" class="aza-cust-filter-right">
            <input type="hidden" name="scope" value="<?= esc($scope, 'attr') ?>">
            <input type="hidden" name="view" value="<?= esc($viewType, 'attr') ?>">
            <?php if ($searchQuery !== ''): ?>
                <input type="hidden" name="q" value="<?= esc($searchQuery, 'attr') ?>">
            <?php endif; ?>
            <select name="project_id" onchange="this.form.submit();" aria-label="Filter by project">
                <option value="0">All Projects</option>
                <?php foreach ($projects as $proj): ?>
                    <option value="<?= (int) $proj['project_id'] ?>" <?= $projectId === (int) $proj['project_id'] ? 'selected' : '' ?>>
                        <?= esc((string) $proj['project_name']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </form>
    </div>

    <?php if (! empty($success)): ?>
        <div class="alert alert-success alert-dismissible print_hide" style="margin:10px 16px 0;">
            <button type="button" class="close" data-dismiss="alert">&times;</button>
            <?= esc($success) ?>
        </div>
    <?php endif; ?>

    <?php if ($viewType === 'kanban'): ?>
        <div class="aza-prj-board">
            <?php foreach ($stages as $stageName): ?>
                <?php
                $stageTasks = array_values(array_filter(
                    $tasks,
                    static fn (array $t): bool => ($t['stage'] ?? 'Inbox') === $stageName,
                ));
                ?>
                <div class="aza-prj-col">
                    <div class="aza-prj-col-head">
                        <span><?= esc($stageName) ?></span>
                        <span class="aza-cust-tag"><?= count($stageTasks) ?></span>
                    </div>
                    <?php foreach ($stageTasks as $t): ?>
                        <?php
                        $tid  = (int) $t['task_id'];
                        $prio = (int) ($t['priority'] ?? 0);
                        $sStr = strtolower($t['display_title'] . ' ' . ($t['project_name'] ?? '') . ' ' . ($t['tags'] ?? ''));
                        ?>
                        <a href="<?= site_url('projects/task/' . $tid) ?>" class="aza-prj-task-card" data-cust-search="<?= esc($sStr, 'attr') ?>">
                            <div class="aza-prj-task-title"><?= esc((string) $t['display_title']) ?></div>
                            <div class="aza-prj-task-proj"><?= esc((string) ($t['project_name'] ?? 'Project')) ?></div>
                            <div class="aza-prj-task-foot">
                                <span class="aza-prj-stars">
                                    <?php for ($i = 1; $i <= 3; $i++): ?>
                                        <span class="<?= $i <= $prio ? 'is-on' : 'is-off' ?>"><?= AzaIcons::ui('star', 12) ?></span>
                                    <?php endfor; ?>
                                </span>
                                <span class="aza-cust-tag"><?= esc((string) ($t['status'] ?? 'open')) ?></span>
                            </div>
                        </a>
                    <?php endforeach; ?>
                </div>
            <?php endforeach; ?>
        </div>
    <?php elseif ($viewType === 'pivot'): ?>
        <div class="aza-cust-table-wrap" style="display:block;">
            <table class="aza-cust-table">
                <thead>
                    <tr>
                        <th>Project</th>
                        <?php foreach ($stages as $s): ?>
                            <th class="is-num"><?= esc($s) ?></th>
                        <?php endforeach; ?>
                        <th class="is-num">Total</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($pivot as $pName => $pCounts): ?>
                        <tr>
                            <td><strong><?= esc($pName) ?></strong></td>
                            <?php $rowSum = 0;

                        foreach ($stages as $s): $cnt = (int) ($pCounts[$s] ?? 0);
                            $rowSum += $cnt; ?>
                                <td class="is-num"><?= $cnt ?></td>
                            <?php endforeach; ?>
                            <td class="is-num"><strong><?= $rowSum ?></strong></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php elseif ($viewType === 'graph'): ?>
        <div class="aza-cust-graph-wrap" style="display:block;">
            <div class="aza-cust-graph-card">
                <h3>Tasks by Stage</h3>
                <?php foreach ($stageCounts as $st => $cnt): ?>
                    <?php $pct = max(4, (int) round(($cnt / $maxStageCnt) * 100)); ?>
                    <div class="aza-cust-bar-row">
                        <div class="aza-cust-bar-head">
                            <span><?= esc($st) ?></span>
                            <strong><?= (int) $cnt ?> tasks</strong>
                        </div>
                        <div class="aza-cust-bar-track">
                            <div class="aza-cust-bar-fill" style="width: <?= $pct ?>%;"></div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    <?php else: ?>
        <div class="aza-cust-table-wrap" style="display:block;">
            <table class="aza-cust-table">
                <thead>
                    <tr>
                        <th>Title</th>
                        <th>Project</th>
                        <th>Assignee</th>
                        <th>Priority</th>
                        <th><?= $viewType === 'calendar' ? 'Scheduled / Deadline' : 'Deadline' ?></th>
                        <th>Stage</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($tasks === []): ?>
                        <tr>
                            <td colspan="7" class="text-center text-muted" style="padding:28px;">
                                No tasks found. Click <strong>New</strong> to add a task.
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($tasks as $t): ?>
                            <?php
                            $tid  = (int) $t['task_id'];
                            $prio = (int) ($t['priority'] ?? 0);
                            $sStr = strtolower($t['display_title'] . ' ' . ($t['project_name'] ?? '') . ' ' . ($t['tags'] ?? ''));
                            ?>
                            <tr class="js-cust-clickable-row" data-href="<?= site_url('projects/task/' . $tid) ?>" data-cust-search="<?= esc($sStr, 'attr') ?>">
                                <td><a href="<?= site_url('projects/task/' . $tid) ?>" class="aza-cust-name-link"><?= esc((string) $t['display_title']) ?></a></td>
                                <td><?= esc((string) ($t['project_name'] ?? '—')) ?></td>
                                <td><?= esc(trim((string) ($t['assignee_name'] ?? '')) ?: 'Unassigned') ?></td>
                                <td>
                                    <span class="aza-prj-stars">
                                        <?php for ($i = 1; $i <= 3; $i++): ?>
                                            <span class="<?= $i <= $prio ? 'is-on' : 'is-off' ?>"><?= AzaIcons::ui('star', 12) ?></span>
                                        <?php endfor; ?>
                                    </span>
                                </td>
                                <td style="white-space:nowrap;"><?= esc((string) ($t['deadline'] ?: ($t['task_date'] ?? '—'))) ?></td>
                                <td><span class="aza-cust-tag"><?= esc((string) ($t['stage'] ?? 'Inbox')) ?></span></td>
                                <td><span class="aza-cust-tag"><?= esc((string) ($t['status'] ?? 'open')) ?></span></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>

<?= view('partial/footer') ?>
