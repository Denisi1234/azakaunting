<?php
/**
 * @var bool                       $isNew
 * @var array<string, mixed>       $project
 * @var list<array<string, mixed>> $wbsTasks
 * @var list<array<string, mixed>> $timesheets
 * @var list<array<string, mixed>> $expenses
 * @var list<array<string, mixed>> $customers
 * @var list<array<string, mixed>> $employees
 * @var string                     $currencySymbol
 * @var string|null                $success
 * @var string|null                $error
 */

use App\Libraries\AzaIcons;

$projectId = $isNew ? NEW_ENTRY : (int) ($project['project_id'] ?? NEW_ENTRY);
$isDeleted = ! $isNew && ! empty($project['deleted']);
$statusKey = (string) ($project['status'] ?? 'active');
$fmtMoney  = static fn (float $v): string => ($currencySymbol !== '' ? $currencySymbol . ' ' : '') . number_format($v, 2);

$stages = [
    'planned'   => 'Planned',
    'active'    => 'Active',
    'on_hold'   => 'On Hold',
    'completed' => 'Completed',
];
if ($isDeleted) {
    $stages['archived'] = 'Archived';
}
?>

<?= view('partial/header') ?>

<div class="aza-cust-shell aza-fullbleed" id="aza-cust-shell">
    <!-- Control Panel -->
    <div class="aza-cust-cp print_hide">
        <div class="aza-cust-cp-left">
            <a href="<?= site_url('projects/view/-1') ?>" class="btn btn-sm aza-sales-btn-outline-primary">New</a>
            <div class="aza-sales-breadcrumb">
                <a href="<?= site_url('projects') ?>" class="aza-sales-breadcrumb-parent">Projects</a>
                <span class="aza-sales-breadcrumb-curr"><?= esc($isNew ? 'New Project' : (string) $project['project_name']) ?></span>
            </div>
        </div>

        <?php if (! $isNew): ?>
            <div class="aza-smart-strip aza-cust-d-only">
                <a href="<?= site_url('projects/tasks?project_id=' . $projectId) ?>" class="aza-smart-btn">
                    <?= AzaIcons::ui('check', 17) ?>
                    <div><strong><?= count($wbsTasks) ?></strong><span>Tasks</span></div>
                </a>
                <a href="#tab-prj-timesheets" data-toggle="tab" class="aza-smart-btn">
                    <?= AzaIcons::ui('clock', 17) ?>
                    <div><strong><?= number_format((float) $project['hours_logged'], 1) ?>h</strong><span>Logged Hours</span></div>
                </a>
                <a href="#tab-prj-expenses" data-toggle="tab" class="aza-smart-btn">
                    <?= AzaIcons::ui('banknote', 17) ?>
                    <div><strong><?= esc($fmtMoney((float) $project['expense_cost'])) ?></strong><span><?= count($expenses) ?> Expenses</span></div>
                </a>
                <a href="<?= site_url('projects/print/' . $projectId) ?>" class="aza-smart-btn">
                    <?= AzaIcons::ui('printer', 17) ?>
                    <div><strong>Dossier</strong><span>Print / Summary</span></div>
                </a>
                <a href="<?= site_url('projects/pdf/' . $projectId) ?>" target="_blank" class="aza-smart-btn">
                    <?= AzaIcons::ui('download', 17) ?>
                    <div><strong>PDF</strong><span>Download</span></div>
                </a>
            </div>
        <?php endif; ?>

        <div class="aza-cust-cp-right">
            <a href="<?= site_url('projects') ?>" class="btn btn-default btn-sm aza-cust-d-only">Back to Portfolio</a>
        </div>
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

    <!-- Paper Sheet -->
    <div class="aza-doc-canvas">
        <div class="aza-doc-container">
            <?= form_open('projects/save/' . $projectId, ['id' => 'aza-project-form']) ?>
                <div class="aza-doc-statusbar print_hide">
                    <div class="aza-doc-actions">
                        <button type="submit" class="btn btn-primary btn-sm">
                            <?= $isNew ? 'Create Project' : 'Save Changes' ?>
                        </button>

                        <?php if (! $isNew): ?>
                            <button type="button" class="btn btn-default btn-sm" data-toggle="modal" data-target="#azaPrjTaskModal">
                                + Task
                            </button>
                            <button type="button" class="btn btn-default btn-sm" data-toggle="modal" data-target="#azaPrjTimeModal">
                                + Log Time
                            </button>
                            <?php if ((float) $project['unbilled_value'] > 0.0): ?>
                                <button type="submit" form="aza-prj-mark-all-billed" class="btn btn-success btn-sm" onclick="return confirm('Mark all unbilled billable hours on this project as billed?');">
                                    Bill Time (<?= esc($fmtMoney((float) $project['unbilled_value'])) ?>)
                                </button>
                            <?php endif; ?>
                            <?php if ($isDeleted): ?>
                                <button
                                    type="button"
                                    id="aza-cust-single-restore"
                                    class="btn btn-default btn-sm"
                                    data-single-id="<?= $projectId ?>"
                                    data-url="<?= site_url('projects/restore') ?>"
                                    data-confirm="Restore this project?"
                                >Restore</button>
                            <?php else: ?>
                                <button
                                    type="button"
                                    id="aza-cust-single-delete"
                                    class="btn btn-default btn-sm"
                                    style="color:#b91c1c;"
                                    data-single-id="<?= $projectId ?>"
                                    data-url="<?= site_url('projects/delete') ?>"
                                    data-confirm="<?= esc(lang('Projects.confirm_delete'), 'attr') ?>"
                                    data-redirect="<?= site_url('projects') ?>"
                                >Archive</button>
                            <?php endif; ?>
                        <?php else: ?>
                            <a href="<?= site_url('projects') ?>" class="btn btn-default btn-sm">Discard</a>
                        <?php endif; ?>
                    </div>

                    <div class="aza-stage-pipeline" aria-label="Project lifecycle stage">
                        <?php foreach ($stages as $sKey => $sLabel): ?>
                            <span
                                class="aza-stage-step<?= $statusKey === $sKey ? ' is-active' : '' ?>"
                                <?php if ($sKey !== 'archived'): ?>
                                    data-prj-stage="<?= esc($sKey, 'attr') ?>"
                                    style="cursor:pointer;"
                                <?php endif; ?>
                            ><?= esc($sLabel) ?></span>
                        <?php endforeach; ?>
                    </div>
                    <div class="aza-stage-mobile-chip">
                        <span><?= esc($stages[$statusKey] ?? ucfirst($statusKey)) ?></span>
                    </div>
                </div>

                <div class="aza-doc-sheet">
                    <div class="aza-cust-sheet-head">
                        <div class="aza-cust-sheet-title-wrap">
                            <div class="aza-doc-overline">
                                Project Charter &middot; <?= esc((string) $project['project_number']) ?>
                            </div>
                            <input
                                type="text"
                                name="project_name"
                                id="aza-prj-name"
                                class="aza-cust-title-input"
                                style="width:100%;"
                                value="<?= esc((string) $project['project_name'], 'attr') ?>"
                                placeholder="Project Name * (e.g. Store POS Rollout)"
                                required
                            >
                        </div>

                        <div class="aza-cust-avatar is-lg is-<?= esc((string) $project['avatar_tone'], 'attr') ?>">
                            <?= esc((string) $project['initials']) ?>
                        </div>
                    </div>

                    <!-- Primary 2-Column Charter Fields -->
                    <div class="aza-doc-fields">
                        <div class="aza-doc-field">
                            <label for="aza-prj-code">Project Code</label>
                            <input
                                type="text"
                                name="project_number"
                                id="aza-prj-code"
                                class="form-control input-sm"
                                value="<?= esc((string) $project['project_number'], 'attr') ?>"
                            >
                        </div>

                        <div class="aza-doc-field">
                            <label for="aza-prj-status">Status</label>
                            <select name="status" id="aza-prj-status" class="form-control input-sm">
                                <?php foreach ($stages as $sKey => $sLabel): ?>
                                    <?php if ($sKey !== 'archived'): ?>
                                        <option value="<?= esc($sKey, 'attr') ?>" <?= $statusKey === $sKey ? 'selected' : '' ?>><?= esc($sLabel) ?></option>
                                    <?php endif; ?>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="aza-doc-field">
                            <label for="aza-prj-customer">Customer</label>
                            <select name="customer_id" id="aza-prj-customer" class="form-control input-sm">
                                <option value="0">Internal / None</option>
                                <?php foreach ($customers as $c): ?>
                                    <option value="<?= (int) $c['person_id'] ?>" <?= (int) $c['person_id'] === (int) $project['customer_id'] ? 'selected' : '' ?>>
                                        <?= esc(trim((string) $c['full_name'])) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="aza-doc-field">
                            <label for="aza-prj-manager">Project Manager</label>
                            <select name="employee_id" id="aza-prj-manager" class="form-control input-sm">
                                <option value="0">Unassigned</option>
                                <?php foreach ($employees as $e): ?>
                                    <option value="<?= (int) $e['person_id'] ?>" <?= (int) $e['person_id'] === (int) $project['employee_id'] ? 'selected' : '' ?>>
                                        <?= esc((string) $e['full_name']) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="aza-doc-field">
                            <label for="aza-prj-budget">Approved Budget</label>
                            <input
                                type="number"
                                step="0.01"
                                min="0"
                                name="budget_amount"
                                id="aza-prj-budget"
                                class="form-control input-sm"
                                value="<?= esc(number_format((float) $project['budget_amount'], 2, '.', ''), 'attr') ?>"
                            >
                        </div>

                        <div class="aza-doc-field">
                            <label for="aza-prj-tags">Tags</label>
                            <input
                                type="text"
                                name="tags"
                                id="aza-prj-tags"
                                class="form-control input-sm"
                                value="<?= esc((string) $project['tags'], 'attr') ?>"
                                placeholder="e.g. rollout, retail, enterprise"
                            >
                        </div>

                        <div class="aza-doc-field">
                            <label for="aza-prj-start">Start Date</label>
                            <input
                                type="date"
                                name="start_date"
                                id="aza-prj-start"
                                class="form-control input-sm"
                                value="<?= esc((string) $project['start_date'], 'attr') ?>"
                            >
                        </div>

                        <div class="aza-doc-field">
                            <label for="aza-prj-end">Deadline / End Date</label>
                            <input
                                type="date"
                                name="end_date"
                                id="aza-prj-end"
                                class="form-control input-sm"
                                value="<?= esc((string) $project['end_date'], 'attr') ?>"
                            >
                        </div>

                        <div class="aza-doc-field" style="grid-column: 1 / -1;">
                            <label for="aza-prj-desc">Scope &amp; Charter Notes</label>
                            <textarea
                                name="description"
                                id="aza-prj-desc"
                                rows="3"
                                class="form-control input-sm"
                                placeholder="Objectives, deliverables, milestones..."
                            ><?= esc((string) $project['description']) ?></textarea>
                        </div>
                    </div>

                    <?php if (! $isNew): ?>
                        <div class="aza-cust-stats-grid">
                            <div class="aza-cust-stat-box">
                                <div class="aza-cust-stat-box-lbl">Actual Spend (Burn <?= number_format((float) $project['burn_rate'], 1) ?>%)</div>
                                <div class="aza-cust-stat-box-val"><?= esc($fmtMoney((float) $project['actual_spend'])) ?></div>
                            </div>
                            <div class="aza-cust-stat-box">
                                <div class="aza-cust-stat-box-lbl">Remaining / Margin</div>
                                <div class="aza-cust-stat-box-val" style="color:<?= (float) $project['margin'] < 0 ? '#b91c1c' : '#15803d' ?>;">
                                    <?= esc($fmtMoney((float) $project['margin'])) ?>
                                </div>
                            </div>
                            <div class="aza-cust-stat-box">
                                <div class="aza-cust-stat-box-lbl">Unbilled Time (<?= number_format((float) $project['billable_hours'], 1) ?>h billable)</div>
                                <div class="aza-cust-stat-box-val"><?= esc($fmtMoney((float) $project['unbilled_value'])) ?></div>
                            </div>
                        </div>
                    <?php endif; ?>
                </div>
            <?= form_close() ?>

            <?php if (! $isNew && (float) $project['unbilled_value'] > 0.0): ?>
                <?= form_open('projects/markBilled/' . $projectId, ['id' => 'aza-prj-mark-all-billed', 'style' => 'display:none;']) ?><?= form_close() ?>
            <?php endif; ?>

            <?php if (! $isNew): ?>
                <!-- Project Delivery Notebook Sheet -->
                <div class="aza-doc-sheet" style="margin-top:16px;">
                    <ul class="nav nav-tabs" role="tablist">
                        <li role="presentation" class="active"><a href="#tab-prj-wbs" role="tab" data-toggle="tab">Tasks (<?= count($wbsTasks) ?>)</a></li>
                        <li role="presentation"><a href="#tab-prj-timesheets" role="tab" data-toggle="tab">Timesheets (<?= count($timesheets) ?>)</a></li>
                        <li role="presentation"><a href="#tab-prj-expenses" role="tab" data-toggle="tab">Expenses (<?= count($expenses) ?>)</a></li>
                    </ul>

                    <div class="tab-content" style="margin-top:14px;">
                        <!-- TAB 1: WBS & Kanban Tasks -->
                        <div role="tabpanel" class="tab-pane active" id="tab-prj-wbs">
                            <?php if ($wbsTasks === []): ?>
                                <p class="text-muted" style="font-size:13px;">No project tasks added yet. Click <strong>+ Task</strong> to add deliverables.</p>
                            <?php else: ?>
                                <div style="overflow-x:auto;">
                                    <table class="aza-cust-table" style="border:1px solid var(--aza-border); border-radius:6px;">
                                        <thead>
                                            <tr>
                                                <th>Task</th>
                                                <th>Assignee</th>
                                                <th class="is-num">Est. Hours</th>
                                                <th class="is-num">Rate</th>
                                                <th>Billing</th>
                                                <th>Status</th>
                                                <th class="is-num print_hide">Action</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php foreach ($wbsTasks as $wt): ?>
                                                <?php
                                                $tid   = (int) ($wt['task_id'] ?? 0);
                                                $title = trim((string) ($wt['title'] ?? '')) ?: (string) ($wt['task_name'] ?? 'Task');
                                                ?>
                                                <tr>
                                                    <td>
                                                        <a href="<?= site_url('projects/task/' . $tid) ?>" class="aza-cust-name-link"><?= esc($title) ?></a>
                                                        <?php if (! empty($wt['description'])): ?>
                                                            <div class="text-muted small"><?= esc((string) $wt['description']) ?></div>
                                                        <?php endif; ?>
                                                    </td>
                                                    <td><?= esc(trim((string) ($wt['assignee_name'] ?? '')) ?: 'Unassigned') ?></td>
                                                    <td class="is-num"><?= number_format((float) ($wt['estimated_hours'] ?? 0.0), 2) ?>h</td>
                                                    <td class="is-num"><?= esc($fmtMoney((float) ($wt['hourly_rate'] ?? 0.0))) ?></td>
                                                    <td>
                                                        <span class="aza-cust-tag"><?= (int) ($wt['is_billable'] ?? 0) === 1 ? 'Billable' : 'Internal' ?></span>
                                                    </td>
                                                    <td>
                                                        <?= form_open('projects/updateWbsTaskStatus/' . $projectId, ['style' => 'margin:0;']) ?>
                                                            <input type="hidden" name="task_id" value="<?= $tid ?>">
                                                            <select name="status" class="form-control input-sm" style="height:28px; padding:2px 6px; width:auto;" onchange="this.form.submit()">
                                                                <?php foreach (['open' => 'Open', 'in_progress' => 'In Progress', 'completed' => 'Completed'] as $k => $lbl): ?>
                                                                    <option value="<?= esc($k, 'attr') ?>" <?= ($wt['status'] ?? 'open') === $k ? 'selected' : '' ?>><?= esc($lbl) ?></option>
                                                                <?php endforeach; ?>
                                                            </select>
                                                        <?= form_close() ?>
                                                    </td>
                                                    <td class="is-num print_hide" style="white-space:nowrap;">
                                                        <a href="<?= site_url('projects/task/' . $tid) ?>" class="btn btn-default btn-xs">Open</a>
                                                        <?= form_open('projects/deleteWbsTask/' . $projectId, ['style' => 'display:inline;']) ?>
                                                            <input type="hidden" name="task_id" value="<?= $tid ?>">
                                                            <button type="submit" class="btn btn-default btn-xs" style="color:#b91c1c;" onclick="return confirm('Delete this task?');">Delete</button>
                                                        <?= form_close() ?>
                                                    </td>
                                                </tr>
                                            <?php endforeach; ?>
                                        </tbody>
                                    </table>
                                </div>
                            <?php endif; ?>
                        </div>

                        <!-- TAB 2: Timesheets -->
                        <div role="tabpanel" class="tab-pane" id="tab-prj-timesheets">
                            <?php if ($timesheets === []): ?>
                                <p class="text-muted" style="font-size:13px;">No timesheet entries logged yet. Click <strong>+ Log Time</strong> above.</p>
                            <?php else: ?>
                                <div style="overflow-x:auto;">
                                    <table class="aza-cust-table" style="border:1px solid var(--aza-border); border-radius:6px;">
                                        <thead>
                                            <tr>
                                                <th>Date</th>
                                                <th>Employee</th>
                                                <th>Task / Notes</th>
                                                <th class="is-num">Hours</th>
                                                <th class="is-num">Amount</th>
                                                <th>Billing</th>
                                                <th class="is-num print_hide">Action</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php foreach ($timesheets as $ts): ?>
                                                <?php
                                                $amt    = (float) ($ts['hours'] ?? 0.0) * (float) ($ts['hourly_rate'] ?? 0.0);
                                                $isBill = (int) ($ts['is_billable'] ?? 0) === 1;
                                                $billed = (int) ($ts['billed'] ?? 0) === 1;
                                                ?>
                                                <tr>
                                                    <td style="white-space:nowrap;"><?= esc((string) ($ts['work_date'] ?? '—')) ?></td>
                                                    <td><?= esc(trim((string) ($ts['employee_name'] ?? '')) ?: '—') ?></td>
                                                    <td>
                                                        <strong><?= esc((string) ($ts['task_name'] ?: 'General Time')) ?></strong>
                                                        <?php if (! empty($ts['notes'])): ?>
                                                            <div class="text-muted small"><?= esc((string) $ts['notes']) ?></div>
                                                        <?php endif; ?>
                                                    </td>
                                                    <td class="is-num"><?= number_format((float) ($ts['hours'] ?? 0.0), 2) ?>h</td>
                                                    <td class="is-num"><strong><?= esc($fmtMoney($amt)) ?></strong></td>
                                                    <td>
                                                        <?php if ($isBill): ?>
                                                            <span class="aza-cust-pill <?= $billed ? 'is-done' : 'is-warning' ?>">
                                                                <?= $billed ? 'Billed' : 'Unbilled' ?>
                                                            </span>
                                                        <?php else: ?>
                                                            <span class="aza-cust-tag">Internal</span>
                                                        <?php endif; ?>
                                                    </td>
                                                    <td class="is-num print_hide" style="white-space:nowrap;">
                                                        <?php if ($isBill && ! $billed): ?>
                                                            <?= form_open('projects/markBilled/' . $projectId, ['style' => 'display:inline;']) ?>
                                                                <input type="hidden" name="timesheet_id" value="<?= (int) $ts['timesheet_id'] ?>">
                                                                <button type="submit" class="btn btn-default btn-xs">Mark Billed</button>
                                                            <?= form_close() ?>
                                                        <?php endif; ?>
                                                        <?= form_open('projects/deleteTimesheet/' . $projectId, ['style' => 'display:inline;']) ?>
                                                            <input type="hidden" name="timesheet_id" value="<?= (int) $ts['timesheet_id'] ?>">
                                                            <button type="submit" class="btn btn-default btn-xs" style="color:#b91c1c;" onclick="return confirm('Delete this timesheet entry?');">Delete</button>
                                                        <?= form_close() ?>
                                                    </td>
                                                </tr>
                                            <?php endforeach; ?>
                                        </tbody>
                                    </table>
                                </div>
                            <?php endif; ?>
                        </div>

                        <!-- TAB 3: Linked Expenses -->
                        <div role="tabpanel" class="tab-pane" id="tab-prj-expenses">
                            <?php if ($expenses === []): ?>
                                <p class="text-muted" style="font-size:13px;">No direct expenses linked to this project yet.</p>
                            <?php else: ?>
                                <div style="overflow-x:auto;">
                                    <table class="aza-cust-table" style="border:1px solid var(--aza-border); border-radius:6px;">
                                        <thead>
                                            <tr>
                                                <th>Date</th>
                                                <th>Supplier</th>
                                                <th>Description</th>
                                                <th class="is-num">Amount</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php foreach ($expenses as $ex): ?>
                                                <tr>
                                                    <td style="white-space:nowrap;"><?= esc((string) ($ex['date'] ?? '—')) ?></td>
                                                    <td><?= esc((string) ($ex['supplier_name'] ?? '—')) ?></td>
                                                    <td><?= esc((string) ($ex['description'] ?? '—')) ?></td>
                                                    <td class="is-num"><strong><?= esc($fmtMoney((float) ($ex['amount'] ?? 0.0))) ?></strong></td>
                                                </tr>
                                            <?php endforeach; ?>
                                        </tbody>
                                    </table>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php if (! $isNew): ?>
    <!-- Add Project Task Modal -->
    <div class="modal fade print_hide" id="azaPrjTaskModal" tabindex="-1" role="dialog" aria-labelledby="azaPrjTaskModalLabel">
        <div class="modal-dialog" role="document">
            <div class="modal-content">
                <?= form_open('projects/createWbsTask/' . $projectId) ?>
                    <div class="modal-header">
                        <button type="button" class="close" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button>
                        <h4 class="modal-title" id="azaPrjTaskModalLabel">Add Project Task</h4>
                    </div>
                    <div class="modal-body">
                        <div class="form-group">
                            <label for="aza-wbs-name">Task Title *</label>
                            <input type="text" name="task_name" id="aza-wbs-name" class="form-control input-sm" required>
                        </div>
                        <div class="row">
                            <div class="col-sm-6">
                                <div class="form-group">
                                    <label for="aza-wbs-assignee">Assignee</label>
                                    <select name="employee_id" id="aza-wbs-assignee" class="form-control input-sm">
                                        <option value="0">Unassigned</option>
                                        <?php foreach ($employees as $e): ?>
                                            <option value="<?= (int) $e['person_id'] ?>"><?= esc((string) $e['full_name']) ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                            </div>
                            <div class="col-sm-6">
                                <div class="form-group">
                                    <label for="aza-wbs-deadline">Deadline</label>
                                    <input type="date" name="deadline" id="aza-wbs-deadline" class="form-control input-sm">
                                </div>
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-sm-6">
                                <div class="form-group">
                                    <label for="aza-wbs-hours">Estimated Hours</label>
                                    <input type="number" name="estimated_hours" id="aza-wbs-hours" class="form-control input-sm" step="0.25" min="0" value="0">
                                </div>
                            </div>
                            <div class="col-sm-6">
                                <div class="form-group">
                                    <label for="aza-wbs-rate">Hourly Rate</label>
                                    <input type="number" name="hourly_rate" id="aza-wbs-rate" class="form-control input-sm" step="0.01" min="0" value="0.00">
                                </div>
                            </div>
                        </div>
                        <div class="form-group">
                            <label for="aza-wbs-desc">Description</label>
                            <textarea name="description" id="aza-wbs-desc" class="form-control input-sm" rows="2"></textarea>
                        </div>
                        <div class="checkbox" style="margin-bottom:0;">
                            <label><input type="checkbox" name="is_billable" value="1" checked> Billable to customer</label>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-default btn-sm" data-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-primary btn-sm">Add Task</button>
                    </div>
                <?= form_close() ?>
            </div>
        </div>
    </div>

    <!-- Log Timesheet Modal -->
    <div class="modal fade print_hide" id="azaPrjTimeModal" tabindex="-1" role="dialog" aria-labelledby="azaPrjTimeModalLabel">
        <div class="modal-dialog" role="document">
            <div class="modal-content">
                <?= form_open('projects/addTask') ?>
                    <input type="hidden" name="project_id" value="<?= $projectId ?>">
                    <input type="hidden" name="return_to" value="view">
                    <div class="modal-header">
                        <button type="button" class="close" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button>
                        <h4 class="modal-title" id="azaPrjTimeModalLabel">Log Timesheet Entry</h4>
                    </div>
                    <div class="modal-body">
                        <div class="form-group">
                            <label for="aza-ts-task">Task (Optional)</label>
                            <select name="task_id" id="aza-ts-task" class="form-control input-sm">
                                <option value="">General Project Time</option>
                                <?php foreach ($wbsTasks as $wt): ?>
                                    <option value="<?= (int) $wt['task_id'] ?>"><?= esc(trim((string) ($wt['title'] ?? '')) ?: (string) $wt['task_name']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="form-group">
                            <label for="aza-ts-notes">Work Notes *</label>
                            <input type="text" name="description" id="aza-ts-notes" class="form-control input-sm" required placeholder="What work was completed?">
                        </div>
                        <div class="row">
                            <div class="col-sm-6">
                                <div class="form-group">
                                    <label for="aza-ts-emp">Employee</label>
                                    <select name="employee_id" id="aza-ts-emp" class="form-control input-sm">
                                        <option value="">Current User</option>
                                        <?php foreach ($employees as $e): ?>
                                            <option value="<?= (int) $e['person_id'] ?>"><?= esc((string) $e['full_name']) ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                            </div>
                            <div class="col-sm-6">
                                <div class="form-group">
                                    <label for="aza-ts-date">Date</label>
                                    <input type="date" name="task_date" id="aza-ts-date" class="form-control input-sm" value="<?= esc(date('Y-m-d'), 'attr') ?>">
                                </div>
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-sm-6">
                                <div class="form-group">
                                    <label for="aza-ts-hours">Hours</label>
                                    <input type="number" name="hours" id="aza-ts-hours" class="form-control input-sm" step="0.25" min="0.25" value="1.0" required>
                                </div>
                            </div>
                            <div class="col-sm-6">
                                <div class="form-group">
                                    <label for="aza-ts-rate">Hourly Rate</label>
                                    <input type="number" name="hourly_rate" id="aza-ts-rate" class="form-control input-sm" step="0.01" min="0" value="0.00">
                                </div>
                            </div>
                        </div>
                        <div class="checkbox" style="margin-bottom:0;">
                            <label><input type="checkbox" name="is_billable" value="1" checked> Billable</label>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-default btn-sm" data-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-primary btn-sm">Log Time</button>
                    </div>
                <?= form_close() ?>
            </div>
        </div>
    </div>
<?php endif; ?>

<?= view('partial/footer') ?>
