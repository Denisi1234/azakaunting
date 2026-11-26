<?= view('partial/header') ?>

<div id="title_bar" class="print_hide btn-toolbar">
    <a href="<?= site_url('projects') ?>" class="btn btn-default btn-sm pull-left">
        <span class="glyphicon glyphicon-arrow-left">&nbsp;</span>Back to Portfolio
    </a>
    <button type="button" class="btn btn-info btn-sm pull-right" data-toggle="modal" data-target="#editProjectModal">
        <span class="glyphicon glyphicon-pencil">&nbsp;</span>Edit Charter
    </button>
    <button type="button" class="btn btn-default btn-sm pull-right" data-toggle="modal" data-target="#addWbsModal">
        <span class="glyphicon glyphicon-tasks">&nbsp;</span>Add WBS Task
    </button>
    <button type="button" class="btn btn-default btn-sm pull-right" data-toggle="modal" data-target="#logTimeModal">
        <span class="glyphicon glyphicon-time">&nbsp;</span>Log Time
    </button>
    <?php if ($summary['unbilled_value'] > 0) : ?>
        <?= form_open('projects/markBilled/' . $project['project_id'], ['class' => 'pull-right', 'style' => 'margin:0 5px 0 0;']) ?>
            <button type="submit" class="btn btn-success btn-sm" onclick="return confirm('Mark all unbilled billable time for this project as billed?');">
                <span class="glyphicon glyphicon-ok">&nbsp;</span>Mark All Billed (<?= esc(number_format((float) $summary['unbilled_value'], 2)) ?>)
            </button>
        <?= form_close() ?>
    <?php endif; ?>
</div>

<?php if ($success !== null) : ?>
    <div class="alert alert-success alert-dismissible">
        <button type="button" class="close" data-dismiss="alert">&times;</button>
        <?= esc($success) ?>
    </div>
<?php endif; ?>
<?php if ($error !== null) : ?>
    <div class="alert alert-danger alert-dismissible">
        <button type="button" class="close" data-dismiss="alert">&times;</button>
        <?= esc($error) ?>
    </div>
<?php endif; ?>

<div class="panel panel-default" style="margin-bottom: 14px;">
    <div class="panel-body">
        <div class="row">
            <div class="col-sm-6">
                <h4 style="margin-top:0;">
                    <code><?= esc($project['project_number']) ?></code>
                    <?= esc($project['project_name']) ?>
                    <span class="label label-info" style="font-size:11px;"><?= esc(str_replace('_', ' ', ucfirst((string) $project['status']))) ?></span>
                </h4>
                <p class="text-muted small" style="margin-bottom:4px;">
                    Client: <strong><?= esc(trim((string) ($project['customer_name'] ?? '')) ?: 'Internal') ?></strong>
                    &nbsp;|&nbsp; Manager: <strong><?= esc(trim((string) ($project['manager_name'] ?? '')) ?: 'Unassigned') ?></strong>
                    &nbsp;|&nbsp; Schedule: <strong><?= esc($project['start_date'] ?: 'TBD') ?> &rarr; <?= esc($project['end_date'] ?: 'TBD') ?></strong>
                </p>
                <?php if (! empty($project['description'])) : ?>
                    <p class="small" style="margin-bottom:0;"><?= esc($project['description']) ?></p>
                <?php endif; ?>
            </div>
            <div class="col-sm-6 text-right small">
                <div>Budget: <strong><?= esc(number_format((float) $summary['budget'], 2)) ?></strong> &nbsp;|&nbsp; Actual Spend: <strong><?= esc(number_format((float) $summary['actual_spend'], 2)) ?></strong> (<?= esc((string) $summary['burn_rate']) ?>%)</div>
                <div>Labor: <strong><?= esc(number_format((float) $summary['labor_cost'], 2)) ?></strong> &nbsp;|&nbsp; Expenses: <strong><?= esc(number_format((float) $summary['expense_cost'], 2)) ?></strong> &nbsp;|&nbsp; Margin: <strong class="<?= $summary['margin'] < 0 ? 'text-danger' : 'text-success' ?>"><?= esc(number_format((float) $summary['margin'], 2)) ?></strong></div>
                <div>Hours: <strong><?= esc(number_format((float) $summary['total_hours'], 2)) ?>h</strong> (Billable: <?= esc(number_format((float) $summary['billable_hours'], 2)) ?>h) &nbsp;|&nbsp; Unbilled AR: <strong><?= esc(number_format((float) $summary['unbilled_value'], 2)) ?></strong></div>
            </div>
        </div>
    </div>
</div>

<ul class="nav nav-tabs" role="tablist" style="margin-bottom: 12px;">
    <li role="presentation" class="active"><a href="#tab-wbs" role="tab" data-toggle="tab">WBS Tasks (<?= esc((string) count($wbsTasks)) ?>)</a></li>
    <li role="presentation"><a href="#tab-timesheets" role="tab" data-toggle="tab">Timesheets (<?= esc((string) count($timesheets)) ?>)</a></li>
    <li role="presentation"><a href="#tab-expenses" role="tab" data-toggle="tab">Expenses (<?= esc((string) count($expenses)) ?>)</a></li>
</ul>

<div class="tab-content">
    <!-- WBS Tasks -->
    <div role="tabpanel" class="tab-pane active" id="tab-wbs">
        <table class="table table-striped table-hover"
               data-toggle="table"
               data-search="true"
               data-show-export="true"
               data-pagination="true">
            <thead>
                <tr>
                    <th data-sortable="true">Task Name</th>
                    <th data-sortable="true">Description</th>
                    <th data-sortable="true" data-align="right">Est. Hours</th>
                    <th data-sortable="true" data-align="right">Rate</th>
                    <th data-sortable="true">Billable</th>
                    <th data-sortable="true">Status</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($wbsTasks as $task) : ?>
                    <tr>
                        <td><strong><?= esc($task['task_name']) ?></strong></td>
                        <td><?= esc($task['description'] ?? '') ?></td>
                        <td><?= esc(number_format((float) ($task['estimated_hours'] ?? 0), 2)) ?></td>
                        <td><?= esc(number_format((float) ($task['hourly_rate'] ?? 0), 2)) ?></td>
                        <td><?= (int) ($task['is_billable'] ?? 0) === 1 ? '<span class="label label-success">Billable</span>' : '<span class="label label-default">Internal</span>' ?></td>
                        <td>
                            <?= form_open('projects/updateWbsTaskStatus/' . $project['project_id'], ['class' => 'form-inline', 'style' => 'margin:0;']) ?>
                                <input type="hidden" name="task_id" value="<?= esc((string) $task['task_id']) ?>">
                                <select name="status" class="form-control input-sm" onchange="this.form.submit()" style="height:24px;padding:2px 6px;font-size:12px;">
                                    <?php foreach (['open' => 'Open', 'in_progress' => 'In Progress', 'completed' => 'Completed'] as $k => $lbl) : ?>
                                        <option value="<?= esc($k) ?>" <?= ($task['status'] ?? 'open') === $k ? 'selected' : '' ?>><?= esc($lbl) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            <?= form_close() ?>
                        </td>
                        <td>
                            <?= form_open('projects/deleteWbsTask/' . $project['project_id'], ['style' => 'display:inline;']) ?>
                                <input type="hidden" name="task_id" value="<?= esc((string) $task['task_id']) ?>">
                                <button type="submit" class="btn btn-xs btn-danger" onclick="return confirm('Delete this WBS task?');">Delete</button>
                            <?= form_close() ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>

    <!-- Timesheets -->
    <div role="tabpanel" class="tab-pane" id="tab-timesheets">
        <table class="table table-striped table-hover"
               data-toggle="table"
               data-search="true"
               data-show-export="true"
               data-pagination="true">
            <thead>
                <tr>
                    <th data-sortable="true">Date</th>
                    <th data-sortable="true">Employee</th>
                    <th data-sortable="true">WBS Task</th>
                    <th data-sortable="true">Notes</th>
                    <th data-sortable="true" data-align="right">Hours</th>
                    <th data-sortable="true" data-align="right">Rate</th>
                    <th data-sortable="true" data-align="right">Amount</th>
                    <th data-sortable="true">Billing</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($timesheets as $ts) : ?>
                    <?php $amt = (float) ($ts['hours'] ?? 0) * (float) ($ts['hourly_rate'] ?? 0); ?>
                    <tr>
                        <td><?= esc($ts['work_date'] ?? '') ?></td>
                        <td><?= esc(trim((string) ($ts['employee_name'] ?? '')) ?: '-') ?></td>
                        <td><?= esc($ts['task_name'] ?? '-') ?></td>
                        <td><?= esc($ts['notes'] ?? '') ?></td>
                        <td><?= esc(number_format((float) ($ts['hours'] ?? 0), 2)) ?></td>
                        <td><?= esc(number_format((float) ($ts['hourly_rate'] ?? 0), 2)) ?></td>
                        <td><?= esc(number_format($amt, 2)) ?></td>
                        <td>
                            <?php if ((int) ($ts['is_billable'] ?? 0) === 1) : ?>
                                <span class="label label-<?= (int) ($ts['billed'] ?? 0) === 1 ? 'default' : 'success' ?>">
                                    <?= (int) ($ts['billed'] ?? 0) === 1 ? 'Billed' : 'Unbilled' ?>
                                </span>
                            <?php else : ?>
                                <span class="label label-default">Internal</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <?php if ((int) ($ts['is_billable'] ?? 0) === 1 && (int) ($ts['billed'] ?? 0) === 0) : ?>
                                <?= form_open('projects/markBilled/' . $project['project_id'], ['style' => 'display:inline;']) ?>
                                    <input type="hidden" name="timesheet_id" value="<?= esc((string) $ts['timesheet_id']) ?>">
                                    <button type="submit" class="btn btn-xs btn-success">Mark Billed</button>
                                <?= form_close() ?>
                            <?php endif; ?>
                            <?= form_open('projects/deleteTimesheet/' . $project['project_id'], ['style' => 'display:inline;']) ?>
                                <input type="hidden" name="timesheet_id" value="<?= esc((string) $ts['timesheet_id']) ?>">
                                <button type="submit" class="btn btn-xs btn-danger" onclick="return confirm('Delete this timesheet entry?');">Delete</button>
                            <?= form_close() ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>

    <!-- Expenses -->
    <div role="tabpanel" class="tab-pane" id="tab-expenses">
        <table class="table table-striped table-hover"
               data-toggle="table"
               data-search="true"
               data-show-export="true"
               data-pagination="true">
            <thead>
                <tr>
                    <th data-sortable="true">Date</th>
                    <th data-sortable="true">Supplier</th>
                    <th data-sortable="true">Description</th>
                    <th data-sortable="true" data-align="right">Amount</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($expenses as $ex) : ?>
                    <tr>
                        <td><?= esc($ex['date'] ?? '') ?></td>
                        <td><?= esc($ex['supplier_name'] ?? '-') ?></td>
                        <td><?= esc($ex['description'] ?? '') ?></td>
                        <td><?= esc(number_format((float) ($ex['amount'] ?? 0), 2)) ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Edit Charter Modal -->
<div class="modal fade" id="editProjectModal" tabindex="-1" role="dialog">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <?= form_open('projects/update/' . $project['project_id']) ?>
                <div class="modal-header">
                    <button type="button" class="close" data-dismiss="modal">&times;</button>
                    <h4 class="modal-title">Edit Project Charter</h4>
                </div>
                <div class="modal-body">
                    <div class="row">
                        <div class="col-sm-8">
                            <div class="form-group">
                                <label>Project Name *</label>
                                <input type="text" name="name" class="form-control input-sm" value="<?= esc($project['project_name']) ?>" required>
                            </div>
                        </div>
                        <div class="col-sm-4">
                            <div class="form-group">
                                <label>Code</label>
                                <input type="text" name="project_number" class="form-control input-sm" value="<?= esc($project['project_number']) ?>" required>
                            </div>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-sm-6">
                            <div class="form-group">
                                <label>Client</label>
                                <select name="customer_id" class="form-control input-sm">
                                    <option value="">Internal / None</option>
                                    <?php foreach ($customers as $c) : ?>
                                        <option value="<?= esc((string) $c['person_id']) ?>" <?= (int) $c['person_id'] === (int) ($project['customer_id'] ?? 0) ? 'selected' : '' ?>>
                                            <?= esc(trim((string) $c['full_name'])) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>
                        <div class="col-sm-6">
                            <div class="form-group">
                                <label>Manager</label>
                                <select name="employee_id" class="form-control input-sm">
                                    <option value="">Unassigned</option>
                                    <?php foreach ($employees as $e) : ?>
                                        <option value="<?= esc((string) $e['person_id']) ?>" <?= (int) $e['person_id'] === (int) ($project['employee_id'] ?? 0) ? 'selected' : '' ?>>
                                            <?= esc($e['full_name']) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-sm-4">
                            <div class="form-group">
                                <label>Budget</label>
                                <input type="number" name="budget" class="form-control input-sm" step="0.01" min="0" value="<?= esc((string) ($project['budget_amount'] ?? 0)) ?>">
                            </div>
                        </div>
                        <div class="col-sm-4">
                            <div class="form-group">
                                <label>Start Date</label>
                                <input type="date" name="start_date" class="form-control input-sm" value="<?= esc($project['start_date'] ?? '') ?>">
                            </div>
                        </div>
                        <div class="col-sm-4">
                            <div class="form-group">
                                <label>Due Date</label>
                                <input type="date" name="due_date" class="form-control input-sm" value="<?= esc($project['end_date'] ?? '') ?>">
                            </div>
                        </div>
                    </div>
                    <div class="form-group">
                        <label>Status</label>
                        <select name="status" class="form-control input-sm">
                            <?php foreach (['planned' => 'Planned', 'active' => 'Active', 'on_hold' => 'On Hold', 'completed' => 'Completed', 'archived' => 'Archived'] as $k => $lbl) : ?>
                                <option value="<?= esc($k) ?>" <?= ($project['status'] ?? 'active') === $k ? 'selected' : '' ?>><?= esc($lbl) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Description</label>
                        <textarea name="description" class="form-control input-sm" rows="2"><?= esc($project['description'] ?? '') ?></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-default btn-sm" data-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary btn-sm">Save Changes</button>
                </div>
            <?= form_close() ?>
        </div>
    </div>
</div>

<!-- Add WBS Task Modal -->
<div class="modal fade" id="addWbsModal" tabindex="-1" role="dialog">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <?= form_open('projects/createWbsTask/' . $project['project_id']) ?>
                <div class="modal-header">
                    <button type="button" class="close" data-dismiss="modal">&times;</button>
                    <h4 class="modal-title">Add WBS Task</h4>
                </div>
                <div class="modal-body">
                    <div class="form-group">
                        <label>Task Name *</label>
                        <input type="text" name="task_name" class="form-control input-sm" required>
                    </div>
                    <div class="form-group">
                        <label>Description</label>
                        <textarea name="description" class="form-control input-sm" rows="2"></textarea>
                    </div>
                    <div class="row">
                        <div class="col-sm-6">
                            <div class="form-group">
                                <label>Estimated Hours</label>
                                <input type="number" name="estimated_hours" class="form-control input-sm" step="0.25" min="0" value="0">
                            </div>
                        </div>
                        <div class="col-sm-6">
                            <div class="form-group">
                                <label>Hourly Rate</label>
                                <input type="number" name="hourly_rate" class="form-control input-sm" step="0.01" min="0" value="0.00">
                            </div>
                        </div>
                    </div>
                    <div class="checkbox">
                        <label><input type="checkbox" name="is_billable" value="1" checked> Billable</label>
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

<!-- Log Time Modal -->
<div class="modal fade" id="logTimeModal" tabindex="-1" role="dialog">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <?= form_open('projects/addTask') ?>
                <input type="hidden" name="project_id" value="<?= esc((string) $project['project_id']) ?>">
                <input type="hidden" name="return_to" value="view">
                <div class="modal-header">
                    <button type="button" class="close" data-dismiss="modal">&times;</button>
                    <h4 class="modal-title">Log Timesheet Entry</h4>
                </div>
                <div class="modal-body">
                    <div class="form-group">
                        <label>WBS Task (Optional)</label>
                        <select name="task_id" class="form-control input-sm">
                            <option value="">General Project Time</option>
                            <?php foreach ($wbsTasks as $wt) : ?>
                                <option value="<?= esc((string) $wt['task_id']) ?>"><?= esc($wt['task_name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Notes *</label>
                        <input type="text" name="description" class="form-control input-sm" required>
                    </div>
                    <div class="row">
                        <div class="col-sm-6">
                            <div class="form-group">
                                <label>Employee</label>
                                <select name="employee_id" class="form-control input-sm">
                                    <option value="">Current User</option>
                                    <?php foreach ($employees as $e) : ?>
                                        <option value="<?= esc((string) $e['person_id']) ?>"><?= esc($e['full_name']) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>
                        <div class="col-sm-6">
                            <div class="form-group">
                                <label>Date</label>
                                <input type="date" name="task_date" class="form-control input-sm" value="<?= esc(date('Y-m-d')) ?>">
                            </div>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-sm-6">
                            <div class="form-group">
                                <label>Hours</label>
                                <input type="number" name="hours" class="form-control input-sm" step="0.25" min="0.25" value="1.0" required>
                            </div>
                        </div>
                        <div class="col-sm-6">
                            <div class="form-group">
                                <label>Hourly Rate</label>
                                <input type="number" name="hourly_rate" class="form-control input-sm" step="0.01" min="0" value="0.00">
                            </div>
                        </div>
                    </div>
                    <div class="checkbox">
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

<?= view('partial/footer') ?>
