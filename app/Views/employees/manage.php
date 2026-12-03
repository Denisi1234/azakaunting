<?php
/**
 * @var list<array<string, mixed>>             $employees
 * @var int                                    $totalEmployees
 * @var int                                    $totalAll
 * @var array<string, mixed>                   $counts
 * @var array<string, int>                     $departments
 * @var list<array{label: string, count: int}> $byDepartment
 * @var list<array{label: string, count: int}> $byType
 * @var string                                 $activeStatus
 * @var string                                 $activeDepartment
 * @var string                                 $activeSort
 * @var string                                 $searchQuery
 * @var string                                 $initialView
 * @var int                                    $page
 * @var int                                    $perPage
 * @var string                                 $currencySymbol
 * @var string|null                            $success
 * @var string|null                            $error
 */

use App\Libraries\AzaIcons;

$startIdx = $totalEmployees > 0 ? (($page - 1) * $perPage) + 1 : 0;
$endIdx   = min($totalEmployees, $page * $perPage);
$hasPrev  = $page > 1;
$hasNext  = $endIdx < $totalEmployees;

$buildUrl = static function (array $overrides = []) use ($activeStatus, $activeDepartment, $activeSort, $searchQuery, $initialView, $page): string {
    $params = [
        'status'     => array_key_exists('status', $overrides) ? $overrides['status'] : $activeStatus,
        'department' => array_key_exists('department', $overrides) ? $overrides['department'] : $activeDepartment,
        'sort'       => array_key_exists('sort', $overrides) ? $overrides['sort'] : $activeSort,
        'q'          => array_key_exists('q', $overrides) ? $overrides['q'] : $searchQuery,
        'view'       => array_key_exists('view', $overrides) ? $overrides['view'] : $initialView,
        'page'       => $overrides['page'] ?? $page,
    ];

    if ($params['status'] === '' || $params['status'] === 'all') {
        unset($params['status']);
    }
    if ($params['department'] === '' || $params['department'] === null) {
        unset($params['department']);
    }
    if ($params['sort'] === '' || $params['sort'] === 'name') {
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

    return site_url('employees') . ($qs !== '' ? '?' . $qs : '');
};

$chips = [
    'all'        => ['label' => 'All Staff', 'count' => (int) ($counts['all'] ?? 0)],
    'active'     => ['label' => 'Active', 'count' => (int) ($counts['active'] ?? 0)],
    'suspended'  => ['label' => 'Suspended', 'count' => (int) ($counts['suspended'] ?? 0)],
    'terminated' => ['label' => 'Terminated', 'count' => (int) ($counts['terminated'] ?? 0)],
    'no_login'   => ['label' => 'HR Only', 'count' => (int) ($counts['no_login'] ?? 0)],
    'archived'   => ['label' => 'Archived', 'count' => (int) ($counts['archived'] ?? 0)],
];

$fmtMoney = static fn (float $v): string => ($currencySymbol !== '' ? $currencySymbol . ' ' : '') . number_format($v, 2);

$maxDeptCount = 1;

foreach ($byDepartment as $row) {
    $maxDeptCount = max($maxDeptCount, (int) $row['count']);
}
$maxTypeCount = 1;

foreach ($byType as $row) {
    $maxTypeCount = max($maxTypeCount, (int) $row['count']);
}
?>

<?= view('partial/header') ?>

<div
    class="aza-cust-shell aza-fullbleed"
    id="aza-cust-shell"
    data-view-key="aza_employees_view"
    data-default-desktop-view="<?= esc($initialView, 'attr') ?>"
    data-view-mode="<?= esc($initialView, 'attr') ?>"
>
    <!-- Odoo 19 3-Slot Control Panel -->
    <div class="aza-cust-cp print_hide">
        <div class="aza-cust-cp-left">
            <a href="<?= site_url('employees/view/-1') ?>" class="btn btn-primary btn-sm">New</a>
            <h1 class="aza-cust-cp-title">Employees</h1>

            <div class="dropdown">
                <button type="button" class="aza-cust-actions-dot dropdown-toggle" data-toggle="dropdown" aria-label="Employee actions">
                    <?= AzaIcons::ui('more-vertical', 16) ?>
                </button>
                <ul class="dropdown-menu">
                    <li>
                        <a
                            href="#"
                            id="aza-cust-delete-selected"
                            data-url="<?= site_url('employees/delete') ?>"
                            data-confirm="<?= esc(lang('Employees.confirm_delete'), 'attr') ?>"
                        >Archive Selected</a>
                    </li>
                    <li>
                        <a
                            href="#"
                            id="aza-cust-restore-selected"
                            data-url="<?= site_url('employees/restore') ?>"
                            data-confirm="<?= esc(lang('Employees.confirm_restore'), 'attr') ?>"
                        >Restore Selected</a>
                    </li>
                    <li><a href="#" id="aza-cust-email-selected">Email Selected</a></li>
                    <li class="divider"></li>
                    <li><a href="<?= site_url('hr/departments') ?>">Manage Departments</a></li>
                    <li><a href="<?= site_url('hr/designations') ?>">Manage Designations</a></li>
                    <li><a href="<?= site_url('payroll/salaryStructures') ?>">Salary Structures</a></li>
                    <li><a href="<?= site_url('timeclocks') ?>">Attendance / Timeclocks</a></li>
                </ul>
            </div>
        </div>

        <div class="aza-cust-cp-center" id="aza-cust-search-slot">
            <form method="get" action="<?= site_url('employees') ?>" class="aza-sales-search-form">
                <?php if ($activeStatus !== '' && $activeStatus !== 'all'): ?>
                    <input type="hidden" name="status" value="<?= esc($activeStatus, 'attr') ?>">
                <?php endif; ?>
                <?php if ($activeDepartment !== ''): ?>
                    <input type="hidden" name="department" value="<?= esc($activeDepartment, 'attr') ?>">
                <?php endif; ?>
                <?php if ($activeSort !== '' && $activeSort !== 'name'): ?>
                    <input type="hidden" name="sort" value="<?= esc($activeSort, 'attr') ?>">
                <?php endif; ?>
                <?php if ($initialView !== 'kanban'): ?>
                    <input type="hidden" name="view" value="<?= esc($initialView, 'attr') ?>">
                <?php endif; ?>

                <div class="aza-sales-search-pill">
                    <span class="aza-bi-search-icon"><?= AzaIcons::ui('search', 15) ?></span>
                    <?php if ($activeDepartment !== ''): ?>
                        <span class="aza-sales-facet">
                            <span>Dept: <?= esc($activeDepartment) ?></span>
                            <a href="<?= esc($buildUrl(['department' => '', 'page' => 1]), 'attr') ?>" aria-label="Clear department">
                                <?= AzaIcons::ui('x', 12) ?>
                            </a>
                        </span>
                    <?php endif; ?>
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
                        placeholder="Search name, job title, department, phone..."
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
                <span id="aza-cust-pager-count"><?= $startIdx ?>&ndash;<?= $endIdx ?> / <?= $totalEmployees ?></span>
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
                <button type="button" class="<?= $initialView === 'kanban' ? 'is-active' : '' ?>" data-cust-view="kanban" title="Kanban cards" aria-label="Kanban cards">
                    <?= AzaIcons::ui('kanban', 15) ?>
                </button>
                <button type="button" class="<?= $initialView === 'graph' ? 'is-active' : '' ?>" data-cust-view="graph" title="Analytics view" aria-label="Analytics view">
                    <?= AzaIcons::ui('bar-chart', 15) ?>
                </button>
            </div>

            <a href="<?= site_url('hr/departments') ?>" class="btn btn-default btn-sm aza-cust-d-only">Departments</a>

            <button type="button" class="aza-cp-icon-btn aza-cust-m-only" data-toggle="modal" data-target="#azaEmpDeptModal" aria-label="Departments">
                <?= AzaIcons::ui('building', 17) ?>
            </button>
            <button type="button" class="aza-cp-icon-btn aza-cust-m-only" id="aza-cust-m-search-btn" aria-label="Search">
                <?= AzaIcons::ui('search', 17) ?>
            </button>
        </div>
    </div>

    <!-- Segment Chips & Sort Controls -->
    <div class="aza-cust-filter-bar print_hide" role="navigation" aria-label="Employee segments">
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

        <form method="get" action="<?= site_url('employees') ?>" class="aza-cust-filter-right">
            <?php if ($activeStatus !== '' && $activeStatus !== 'all'): ?>
                <input type="hidden" name="status" value="<?= esc($activeStatus, 'attr') ?>">
            <?php endif; ?>
            <?php if ($activeDepartment !== ''): ?>
                <input type="hidden" name="department" value="<?= esc($activeDepartment, 'attr') ?>">
            <?php endif; ?>
            <?php if ($searchQuery !== ''): ?>
                <input type="hidden" name="q" value="<?= esc($searchQuery, 'attr') ?>">
            <?php endif; ?>

            <select name="sort" onchange="this.form.submit();" aria-label="Sort employees">
                <option value="name" <?= $activeSort === 'name' ? 'selected' : '' ?>>Sort: Name (A&ndash;Z)</option>
                <option value="department" <?= $activeSort === 'department' ? 'selected' : '' ?>>Sort: Department</option>
                <option value="hire_date" <?= $activeSort === 'hire_date' ? 'selected' : '' ?>>Sort: Hire Date</option>
                <option value="rate" <?= $activeSort === 'rate' ? 'selected' : '' ?>>Sort: Hourly Rate</option>
            </select>
        </form>
    </div>

    <!-- Odoo Horizontal HR Pipeline Summary Strip -->
    <div class="aza-cust-pipeline-bar print_hide">
        <a href="<?= esc($buildUrl(['status' => 'all', 'department' => '', 'page' => 1]), 'attr') ?>" class="aza-cust-pipe-stage<?= ($activeStatus === '' || $activeStatus === 'all') && $activeDepartment === '' ? ' is-active' : '' ?>">
            <span class="aza-cust-pipe-val"><?= (int) ($counts['all'] ?? 0) ?></span>
            <span class="aza-cust-pipe-lbl">Total Workforce</span>
            <span class="aza-cust-pipe-sub"><?= (int) ($counts['active'] ?? 0) ?> active staff</span>
        </a>

        <span class="aza-cust-pipe-chevron" aria-hidden="true"><?= AzaIcons::ui('chevron-right', 18) ?></span>

        <a href="<?= esc($buildUrl(['status' => 'active', 'page' => 1]), 'attr') ?>" class="aza-cust-pipe-stage is-teal<?= $activeStatus === 'active' ? ' is-active' : '' ?>">
            <span class="aza-cust-pipe-val"><?= (int) ($counts['with_login'] ?? 0) ?></span>
            <span class="aza-cust-pipe-lbl">System Users</span>
            <span class="aza-cust-pipe-sub"><?= (int) ($counts['no_login'] ?? 0) ?> HR-only records</span>
        </a>

        <span class="aza-cust-pipe-chevron" aria-hidden="true"><?= AzaIcons::ui('chevron-right', 18) ?></span>

        <a href="<?= site_url('hr/departments') ?>" class="aza-cust-pipe-stage">
            <span class="aza-cust-pipe-val"><?= count($departments) ?></span>
            <span class="aza-cust-pipe-lbl">Departments</span>
            <span class="aza-cust-pipe-sub">Manage units &amp; designations</span>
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

    <!-- Department Filter Sidebar + Multi-View Canvas -->
    <div class="aza-emp-workspace">
        <aside class="aza-emp-dept-aside aza-cust-d-only" aria-label="Departments">
            <div class="aza-emp-dept-head">
                <span>Departments</span>
                <a href="<?= site_url('hr/departments') ?>" title="Manage Departments"><?= AzaIcons::ui('settings', 13) ?></a>
            </div>
            <a href="<?= esc($buildUrl(['department' => '', 'page' => 1]), 'attr') ?>" class="aza-emp-dept-link<?= $activeDepartment === '' ? ' is-active' : '' ?>">
                <span>All Departments</span>
                <span class="aza-emp-dept-badge"><?= (int) $totalAll ?></span>
            </a>
            <?php foreach ($departments as $deptName => $deptCount): ?>
                <a
                    href="<?= esc($buildUrl(['department' => $deptName, 'page' => 1]), 'attr') ?>"
                    class="aza-emp-dept-link<?= strcasecmp($activeDepartment, $deptName) === 0 ? ' is-active' : '' ?>"
                >
                    <span><?= esc($deptName) ?></span>
                    <span class="aza-emp-dept-badge"><?= (int) $deptCount ?></span>
                </a>
            <?php endforeach; ?>
        </aside>

        <div class="aza-emp-main">
            <?php if ($employees === []): ?>
                <div class="aza-cust-empty" style="margin-top:0;">
                    <div class="aza-cust-empty-ico"><?= AzaIcons::ui('users', 28) ?></div>
                    <h2>No Employees Found.</h2>
                    <p>Add team members, assign roles, and configure HR &amp; payroll profiles cleanly in one step.</p>
                    <a href="<?= site_url('employees/view/-1') ?>" class="btn btn-primary btn-sm">Add New Employee</a>
                </div>
            <?php else: ?>
                <!-- High-Density List View -->
                <div class="aza-cust-table-wrap" style="margin:0;">
                    <table class="aza-cust-table">
                        <thead>
                            <tr>
                                <th style="width:36px;"><input type="checkbox" id="aza-cust-select-all" aria-label="Select all"></th>
                                <th>Employee</th>
                                <th>Department</th>
                                <th>Job Position</th>
                                <th>Phone</th>
                                <th>Email</th>
                                <th>Type</th>
                                <th class="is-num">Rate / Base</th>
                                <th>Status</th>
                                <th class="is-num print_hide" style="width:1%;">Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($employees as $emp): ?>
                                <?php
                                $eid       = (int) $emp['person_id'];
                                $editUrl   = site_url('employees/view/' . $eid);
                                $printUrl  = site_url('employees/print/' . $eid);
                                $searchStr = strtolower(implode(' ', [
                                    $emp['reference'],
                                    $emp['full_name'],
                                    $emp['username'],
                                    $emp['job_title'],
                                    $emp['department'],
                                    $emp['email'],
                                    $emp['phone_number'],
                                ]));
                                ?>
                                <tr class="js-cust-clickable-row" data-href="<?= esc($editUrl, 'attr') ?>" data-cust-search="<?= esc($searchStr, 'attr') ?>">
                                    <td onclick="event.stopPropagation();">
                                        <input
                                            type="checkbox"
                                            class="js-cust-row-check"
                                            value="<?= $eid ?>"
                                            data-email="<?= esc($emp['email'], 'attr') ?>"
                                            aria-label="Select employee"
                                        >
                                    </td>
                                    <td>
                                        <div class="aza-cust-name-cell">
                                            <span class="aza-cust-avatar is-<?= esc($emp['avatar_tone'], 'attr') ?>"><?= esc($emp['initials']) ?></span>
                                            <div style="min-width:0;">
                                                <a href="<?= esc($editUrl, 'attr') ?>" class="aza-cust-name-link"><?= esc($emp['full_name']) ?></a>
                                                <div class="text-muted small">
                                                    <?= esc($emp['reference']) ?>
                                                    <?= $emp['username'] !== '' ? ' &middot; @' . esc($emp['username']) : '' ?>
                                                </div>
                                            </div>
                                        </div>
                                    </td>
                                    <td><span class="aza-cust-tag"><?= esc($emp['department_label']) ?></span></td>
                                    <td><?= esc($emp['job_title'] !== '' ? $emp['job_title'] : '—') ?></td>
                                    <td style="white-space:nowrap;"><?= esc($emp['phone_number'] !== '' ? $emp['phone_number'] : '—') ?></td>
                                    <td>
                                        <?php if ($emp['email'] !== ''): ?>
                                            <a href="mailto:<?= esc($emp['email'], 'attr') ?>" onclick="event.stopPropagation();"><?= esc($emp['email']) ?></a>
                                        <?php else: ?>
                                            <span class="text-muted">—</span>
                                        <?php endif; ?>
                                    </td>
                                    <td><?= esc($emp['employment_type_label']) ?></td>
                                    <td class="is-num">
                                        <?php if ((float) $emp['basic_salary'] > 0.0): ?>
                                            <strong><?= esc($fmtMoney((float) $emp['basic_salary'])) ?></strong>
                                            <div class="text-muted small">Monthly</div>
                                        <?php elseif ((float) $emp['hourly_rate'] > 0.0): ?>
                                            <strong><?= esc($fmtMoney((float) $emp['hourly_rate'])) ?></strong>
                                            <div class="text-muted small">/ hr</div>
                                        <?php else: ?>
                                            <span class="text-muted">—</span>
                                        <?php endif; ?>
                                    </td>
                                    <td><span class="aza-cust-pill is-<?= esc($emp['status_tone'], 'attr') ?>"><?= esc($emp['status_label']) ?></span></td>
                                    <td class="is-num print_hide" style="white-space:nowrap;" onclick="event.stopPropagation();">
                                        <a href="<?= esc($printUrl, 'attr') ?>" class="btn btn-default btn-xs">Dossier</a>
                                        <a href="<?= esc($editUrl, 'attr') ?>" class="btn btn-default btn-xs">Open</a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>

                <!-- Odoo Employees Kanban Contact Cards -->
                <div class="aza-cust-kanban" style="padding:0;">
                    <?php foreach ($employees as $emp): ?>
                        <?php
                        $eid       = (int) $emp['person_id'];
                        $editUrl   = site_url('employees/view/' . $eid);
                        $searchStr = strtolower(implode(' ', [
                            $emp['reference'],
                            $emp['full_name'],
                            $emp['username'],
                            $emp['job_title'],
                            $emp['department'],
                            $emp['email'],
                            $emp['phone_number'],
                        ]));
                        ?>
                        <a href="<?= esc($editUrl, 'attr') ?>" class="aza-cust-card" data-cust-search="<?= esc($searchStr, 'attr') ?>">
                            <div class="aza-cust-card-top">
                                <span class="aza-cust-avatar is-<?= esc($emp['avatar_tone'], 'attr') ?>"><?= esc($emp['initials']) ?></span>
                                <div class="aza-cust-card-main">
                                    <div class="aza-cust-card-title"><?= esc($emp['full_name']) ?></div>
                                    <div class="aza-cust-card-sub">
                                        <?= esc($emp['job_title'] !== '' ? $emp['job_title'] : $emp['department_label']) ?>
                                        <?= ($emp['job_title'] !== '' && $emp['department'] !== '') ? ' · ' . esc($emp['department']) : '' ?>
                                    </div>
                                </div>
                                <span class="aza-cust-pill is-<?= esc($emp['status_tone'], 'attr') ?>"><?= esc($emp['status_label']) ?></span>
                            </div>

                            <div class="aza-cust-card-meta-list">
                                <?php if ($emp['email'] !== ''): ?>
                                    <div class="aza-cust-card-meta-item"><?= AzaIcons::ui('mail', 12) ?> <span><?= esc($emp['email']) ?></span></div>
                                <?php endif; ?>
                                <?php if ($emp['phone_number'] !== ''): ?>
                                    <div class="aza-cust-card-meta-item"><?= AzaIcons::ui('phone', 12) ?> <span><?= esc($emp['phone_number']) ?></span></div>
                                <?php endif; ?>
                            </div>

                            <div class="aza-cust-card-foot">
                                <div class="aza-cust-card-stat">
                                    <strong><?= esc($emp['reference']) ?></strong>
                                    <span><?= $emp['has_login_account'] ? '@' . esc($emp['username']) : 'HR Only' ?></span>
                                </div>
                                <span class="aza-cust-tag"><?= esc($emp['department_label']) ?></span>
                            </div>
                        </a>
                    <?php endforeach; ?>
                </div>

                <!-- Analytics / Graph View -->
                <div class="aza-cust-graph-wrap" style="margin:0;">
                    <div class="aza-cust-graph-grid">
                        <div class="aza-cust-graph-card">
                            <h3>Headcount by Department</h3>
                            <?php foreach ($byDepartment as $deptBar): ?>
                                <?php $pct = max(4, (int) round(($deptBar['count'] / $maxDeptCount) * 100)); ?>
                                <div class="aza-cust-bar-row">
                                    <div class="aza-cust-bar-head">
                                        <span><?= esc($deptBar['label']) ?></span>
                                        <strong><?= (int) $deptBar['count'] ?> staff</strong>
                                    </div>
                                    <div class="aza-cust-bar-track">
                                        <div class="aza-cust-bar-fill" style="width: <?= $pct ?>%;"></div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>

                        <div class="aza-cust-graph-card">
                            <h3>Workforce by Contract Type</h3>
                            <?php foreach ($byType as $typeBar): ?>
                                <?php $pct = max(4, (int) round(($typeBar['count'] / $maxTypeCount) * 100)); ?>
                                <div class="aza-cust-bar-row">
                                    <div class="aza-cust-bar-head">
                                        <span><?= esc($typeBar['label']) ?></span>
                                        <strong><?= (int) $typeBar['count'] ?> staff</strong>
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

            <?php if ($totalEmployees > $perPage): ?>
                <div class="aza-cust-pager-foot print_hide" style="padding:14px 0;">
                    <span class="text-muted" style="font-size:12.5px;">Showing <?= $startIdx ?>&ndash;<?= $endIdx ?> of <?= $totalEmployees ?></span>
                    <div class="aza-bi-steppers">
                        <a href="<?= $hasPrev ? esc($buildUrl(['page' => $page - 1]), 'attr') : '#' ?>" class="btn btn-default btn-xs<?= ! $hasPrev ? ' disabled' : '' ?>">Previous</a>
                        <a href="<?= $hasNext ? esc($buildUrl(['page' => $page + 1]), 'attr') : '#' ?>" class="btn btn-default btn-xs<?= ! $hasNext ? ' disabled' : '' ?>">Next</a>
                    </div>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- Mobile Department Drawer Modal -->
<div class="modal fade print_hide" id="azaEmpDeptModal" tabindex="-1" role="dialog" aria-labelledby="azaEmpDeptModalLabel">
    <div class="modal-dialog modal-sm" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <button type="button" class="close" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button>
                <h4 class="modal-title" id="azaEmpDeptModalLabel">Filter by Department</h4>
            </div>
            <div class="list-group" style="margin-bottom:0;">
                <a href="<?= esc($buildUrl(['department' => '', 'page' => 1]), 'attr') ?>" class="list-group-item<?= $activeDepartment === '' ? ' active' : '' ?>">
                    All Departments <span class="badge"><?= (int) $totalAll ?></span>
                </a>
                <?php foreach ($departments as $deptName => $deptCount): ?>
                    <a
                        href="<?= esc($buildUrl(['department' => $deptName, 'page' => 1]), 'attr') ?>"
                        class="list-group-item<?= strcasecmp($activeDepartment, $deptName) === 0 ? ' active' : '' ?>"
                    >
                        <?= esc($deptName) ?> <span class="badge"><?= (int) $deptCount ?></span>
                    </a>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
</div>

<?= view('partial/footer') ?>
