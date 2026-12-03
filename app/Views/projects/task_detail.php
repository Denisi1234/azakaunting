<?php
/**
 * @var array<string, mixed>       $task
 * @var list<array<string, mixed>> $messages
 * @var list<array<string, mixed>> $projects
 * @var list<array<string, mixed>> $employees
 * @var list<string>               $stages
 * @var list<string>               $statuses
 * @var string|null                $success
 * @var string|null                $error
 */

use App\Libraries\AzaIcons;

$taskId    = (int) ($task['task_id'] ?? 0);
$title     = trim((string) ($task['display_title'] ?? ''));
$heading   = $title !== '' ? $title : ($taskId > 0 ? 'Task #' . $taskId : 'New Task');
$currStage = (string) ($task['stage'] ?? 'Inbox');
$currPrio  = (int) ($task['priority'] ?? 0);
?>

<?= view('partial/header') ?>

<div class="aza-cust-shell aza-fullbleed" id="aza-cust-shell">
    <!-- Control Panel -->
    <div class="aza-cust-cp print_hide">
        <div class="aza-cust-cp-left">
            <a href="<?= site_url('projects/task/0') ?>" class="btn btn-sm aza-sales-btn-outline-primary">New</a>
            <div class="aza-sales-breadcrumb">
                <a href="<?= site_url('projects/tasks') ?>" class="aza-sales-breadcrumb-parent">Tasks</a>
                <span class="aza-sales-breadcrumb-curr"><?= esc($heading) ?></span>
            </div>
        </div>

        <div class="aza-cust-cp-right">
            <?php if ((int) ($task['project_id'] ?? 0) > 0): ?>
                <a href="<?= site_url('projects/view/' . (int) $task['project_id']) ?>" class="btn btn-default btn-sm aza-cust-d-only">Project Dossier</a>
            <?php endif; ?>
            <a href="<?= site_url('projects/tasks') ?>" class="btn btn-default btn-sm aza-cust-d-only">All Tasks</a>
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

    <!-- Paper Sheet + Chatter Grid -->
    <div class="aza-doc-canvas">
        <div class="aza-prj-detail-grid">
            <div>
                <form method="post" action="<?= site_url('projects/saveTask') ?>" id="aza-task-form">
                    <?= csrf_field() ?>
                    <input type="hidden" name="task_id" value="<?= $taskId ?>">
                    <input type="hidden" name="stage" id="aza-task-stage-input" value="<?= esc($currStage, 'attr') ?>">
                    <input type="hidden" name="priority" id="aza-task-prio-input" value="<?= $currPrio ?>">

                    <div class="aza-doc-statusbar">
                        <div class="aza-doc-actions">
                            <button type="submit" class="btn btn-primary btn-sm">
                                <?= $taskId > 0 ? 'Save Task' : 'Create Task' ?>
                            </button>
                            <a href="<?= site_url('projects/tasks') ?>" class="btn btn-default btn-sm">Back</a>
                        </div>

                        <div class="aza-stage-pipeline" aria-label="Task stage">
                            <?php foreach ($stages as $s): ?>
                                <span
                                    class="aza-stage-step js-task-stage-btn<?= $currStage === $s ? ' is-active' : '' ?>"
                                    data-stage="<?= esc($s, 'attr') ?>"
                                    style="cursor:pointer;"
                                ><?= esc($s) ?></span>
                            <?php endforeach; ?>
                        </div>
                    </div>

                    <div class="aza-doc-sheet">
                        <div class="aza-cust-sheet-head" style="align-items:center;">
                            <div class="aza-cust-sheet-title-wrap">
                                <div class="aza-doc-overline">Project Task <?= $taskId > 0 ? '&middot; #' . $taskId : '&middot; Draft' ?></div>
                                <input
                                    type="text"
                                    name="title"
                                    class="aza-cust-title-input"
                                    style="width:100%;"
                                    value="<?= esc($title, 'attr') ?>"
                                    placeholder="Task Title *"
                                    required
                                >
                            </div>

                            <div class="aza-prj-stars is-interactive" title="Set priority">
                                <?php for ($i = 1; $i <= 3; $i++): ?>
                                    <button
                                        type="button"
                                        class="aza-prj-fav-btn js-task-prio-star<?= $i <= $currPrio ? ' is-fav' : '' ?>"
                                        data-val="<?= $i ?>"
                                        aria-label="Priority <?= $i ?>"
                                    >
                                        <?= AzaIcons::ui('star', 18) ?>
                                    </button>
                                <?php endfor; ?>
                            </div>
                        </div>

                        <div class="aza-doc-fields">
                            <div class="aza-doc-field">
                                <label for="aza-task-project">Project *</label>
                                <select name="project_id" id="aza-task-project" class="form-control input-sm" required>
                                    <option value="">Select Project...</option>
                                    <?php foreach ($projects as $p): ?>
                                        <option value="<?= (int) $p['project_id'] ?>" <?= (int) ($task['project_id'] ?? 0) === (int) $p['project_id'] ? 'selected' : '' ?>>
                                            <?= esc((string) $p['project_name']) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>

                            <div class="aza-doc-field">
                                <label for="aza-task-emp">Assignee</label>
                                <select name="employee_id" id="aza-task-emp" class="form-control input-sm">
                                    <option value="0">Unassigned</option>
                                    <?php foreach ($employees as $emp): ?>
                                        <option value="<?= (int) $emp['person_id'] ?>" <?= (int) ($task['employee_id'] ?? 0) === (int) $emp['person_id'] ? 'selected' : '' ?>>
                                            <?= esc((string) $emp['full_name']) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>

                            <div class="aza-doc-field">
                                <label for="aza-task-status">Status</label>
                                <select name="status" id="aza-task-status" class="form-control input-sm">
                                    <?php foreach ($statuses as $st): ?>
                                        <option value="<?= esc($st, 'attr') ?>" <?= ($task['status'] ?? 'open') === $st ? 'selected' : '' ?>><?= esc($st) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>

                            <div class="aza-doc-field">
                                <label for="aza-task-deadline">Deadline</label>
                                <input type="date" name="deadline" id="aza-task-deadline" class="form-control input-sm" value="<?= esc((string) ($task['deadline'] ?? ''), 'attr') ?>">
                            </div>

                            <div class="aza-doc-field">
                                <label for="aza-task-hours">Estimated / Planned Hours</label>
                                <input type="number" step="0.25" min="0" name="hours" id="aza-task-hours" class="form-control input-sm" value="<?= esc((string) ($task['hours'] ?? ($task['estimated_hours'] ?? 0)), 'attr') ?>">
                            </div>

                            <div class="aza-doc-field">
                                <label for="aza-task-rate">Hourly Rate</label>
                                <input type="number" step="0.01" min="0" name="hourly_rate" id="aza-task-rate" class="form-control input-sm" value="<?= esc((string) ($task['hourly_rate'] ?? 0), 'attr') ?>">
                            </div>

                            <div class="aza-doc-field">
                                <label for="aza-task-tags">Tags</label>
                                <input type="text" name="tags" id="aza-task-tags" class="form-control input-sm" value="<?= esc((string) ($task['tags'] ?? ''), 'attr') ?>" placeholder="urgent, design, backend">
                            </div>

                            <div class="aza-doc-field">
                                <label>Billing</label>
                                <label style="font-weight:400; margin:0; display:inline-flex; align-items:center; gap:6px;">
                                    <input type="checkbox" name="is_billable" value="1" <?= (int) ($task['is_billable'] ?? 1) === 1 ? 'checked' : '' ?>>
                                    <span>Billable task</span>
                                </label>
                            </div>

                            <div class="aza-doc-field" style="grid-column: 1 / -1;">
                                <label for="aza-task-desc">Description</label>
                                <textarea name="description" id="aza-task-desc" rows="5" class="form-control input-sm" placeholder="Acceptance criteria, notes, or checklist..."><?= esc((string) ($task['description'] ?? '')) ?></textarea>
                            </div>
                        </div>
                    </div>
                </form>
            </div>

            <!-- Chatter & Activity Panel -->
            <div class="aza-doc-sheet" style="height:fit-content;">
                <div class="aza-doc-overline" style="margin-bottom:8px;">Chatter &amp; Activities</div>
                <?php if ($taskId > 0): ?>
                    <form method="post" action="<?= site_url('projects/taskMessage/' . $taskId) ?>">
                        <?= csrf_field() ?>
                        <div class="aza-cust-filter-chips" style="margin-bottom:10px;">
                            <button type="button" class="aza-acc-chip is-active js-task-chatter-btn" data-mode="comment">Message</button>
                            <button type="button" class="aza-acc-chip js-task-chatter-btn" data-mode="note">Log Note</button>
                            <button type="button" class="aza-acc-chip js-task-chatter-btn" data-mode="activity">Activity</button>
                        </div>

                        <input type="hidden" name="message_type" id="aza-task-chatter-mode" value="comment">
                        <div id="aza-task-activity-fields" style="display:none; margin-bottom:8px;">
                            <input type="text" name="activity_type" class="form-control input-sm" placeholder="Activity type (Call, Review, Follow-up)" style="margin-bottom:6px;">
                            <input type="date" name="activity_due_date" class="form-control input-sm">
                        </div>
                        <div class="form-group" style="margin-bottom:8px;">
                            <textarea name="body" rows="3" class="form-control input-sm" placeholder="Write a message or log an update..." required></textarea>
                        </div>
                        <button type="submit" class="btn btn-primary btn-sm">Post</button>
                    </form>

                    <div style="margin-top:16px; border-top:1px solid var(--aza-border); padding-top:12px;">
                        <?php if ($messages === []): ?>
                            <p class="text-muted small">No messages or activities logged yet.</p>
                        <?php else: ?>
                            <?php foreach ($messages as $m): ?>
                                <div class="aza-prj-feed-item">
                                    <div class="aza-prj-feed-head">
                                        <strong><?= esc(trim((string) ($m['author_name'] ?? '')) ?: 'System') ?></strong>
                                        <span class="text-muted"><?= esc((string) ($m['created_at'] ?? '')) ?></span>
                                    </div>
                                    <?php if (($m['message_type'] ?? '') === 'activity'): ?>
                                        <span class="aza-cust-pill is-warning" style="margin-bottom:4px;"><?= esc(($m['activity_type'] ?: 'Activity') . ' ' . ($m['activity_due_date'] ?? '')) ?></span>
                                    <?php elseif (($m['message_type'] ?? '') === 'note'): ?>
                                        <span class="aza-cust-tag" style="margin-bottom:4px;">Internal Note</span>
                                    <?php endif; ?>
                                    <div><?= nl2br(esc((string) ($m['body'] ?? ''))) ?></div>
                                </div>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                <?php else: ?>
                    <p class="text-muted small" style="margin:0;">Save the task first to post messages, log notes, or schedule activities.</p>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<?= view('partial/footer') ?>
