<?= view('partial/header') ?>

<div id="title_bar" class="print_hide btn-toolbar">
    <button type="button" class="btn btn-info btn-sm pull-right" data-toggle="modal" data-target="#newProjectModal">
        <span class="glyphicon glyphicon-plus">&nbsp;</span>New Project
    </button>
    <button type="button" class="btn btn-default btn-sm pull-right" data-toggle="modal" data-target="#logTaskModal">
        <span class="glyphicon glyphicon-time">&nbsp;</span>Log Time / Task
    </button>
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

<ul class="nav nav-tabs" role="tablist" style="margin-bottom: 12px;">
    <li role="presentation" class="active"><a href="#tab-portfolio" role="tab" data-toggle="tab">Portfolio</a></li>
    <li role="presentation"><a href="#tab-tasks" role="tab" data-toggle="tab">Tasks &amp; Timesheets</a></li>
    <li role="presentation"><a href="#tab-resources" role="tab" data-toggle="tab">Resources</a></li>
    <li role="presentation"><a href="#tab-financials" role="tab" data-toggle="tab">Financials &amp; Expenses</a></li>
    <li role="presentation"><a href="#tab-governance" role="tab" data-toggle="tab">Risks &amp; Governance</a></li>
</ul>

<div class="tab-content">
    <!-- 1. Portfolio (Central Bootstrap Table) -->
    <div role="tabpanel" class="tab-pane active" id="tab-portfolio">
        <div id="toolbar">
            <div class="pull-left form-inline" role="toolbar">
                <select id="statusFilter" class="form-control input-sm">
                    <option value="">All Statuses</option>
                    <option value="planned">Planned</option>
                    <option value="active">Active</option>
                    <option value="on_hold">On Hold</option>
                    <option value="completed">Completed</option>
                    <option value="archived">Archived</option>
                </select>
                <span class="text-muted small" style="margin-left: 10px;">
                    Active: <strong><?= esc((string) $kpis['active_projects']) ?>/<?= esc((string) $kpis['total_projects']) ?></strong>
                    &nbsp;|&nbsp; Budget: <strong><?= esc(number_format((float) $kpis['total_budget'], 2)) ?></strong>
                    &nbsp;|&nbsp; Spend: <strong><?= esc(number_format((float) $kpis['total_spend'], 2)) ?></strong> (<?= esc((string) $kpis['portfolio_burn']) ?>%)
                    &nbsp;|&nbsp; Unbilled: <strong><?= esc(number_format((float) $kpis['unbilled_value'], 2)) ?></strong>
                </span>
            </div>
        </div>

        <div id="table_holder">
            <table id="projects_table"
                   class="table table-striped table-hover"
                   data-toggle="table"
                   data-toolbar="#toolbar"
                   data-search="true"
                   data-show-columns="true"
                   data-show-export="true"
                   data-pagination="true"
                   data-page-size="25"
                   data-sort-name="code"
                   data-sort-order="desc">
                <thead>
                    <tr>
                        <th data-field="code" data-sortable="true">Code</th>
                        <th data-field="name" data-sortable="true">Project Name</th>
                        <th data-field="client" data-sortable="true">Client</th>
                        <th data-field="manager" data-sortable="true">Manager</th>
                        <th data-field="start_date" data-sortable="true">Start Date</th>
                        <th data-field="end_date" data-sortable="true">Due Date</th>
                        <th data-field="budget" data-sortable="true" data-align="right">Budget</th>
                        <th data-field="spend" data-sortable="true" data-align="right">Actual Spend</th>
                        <th data-field="burn" data-sortable="true" data-align="right">Burn %</th>
                        <th data-field="status" data-sortable="true">Status</th>
                        <th data-field="actions">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($projects as $project) : ?>
                        <?php $status = (string) ($project['status'] ?? 'active'); ?>
                        <tr data-status="<?= esc($status) ?>">
                            <td><a href="<?= site_url('projects/view/' . $project['project_id']) ?>"><strong><?= esc($project['project_number'] ?? ('#' . $project['project_id'])) ?></strong></a></td>
                            <td><a href="<?= site_url('projects/view/' . $project['project_id']) ?>"><?= esc($project['project_name'] ?? '') ?></a></td>
                            <td><?= esc(trim((string) ($project['customer_name'] ?? '')) ?: '-') ?></td>
                            <td><?= esc(trim((string) ($project['manager_name'] ?? '')) ?: '-') ?></td>
                            <td><?= esc($project['start_date'] ?: '-') ?></td>
                            <td>
                                <?= esc($project['end_date'] ?: '-') ?>
                                <?php if ($project['is_overdue']) : ?>
                                    <span class="label label-danger">Overdue</span>
                                <?php endif; ?>
                            </td>
                            <td><?= esc(number_format((float) $project['budget_amount'], 2)) ?></td>
                            <td><?= esc(number_format((float) $project['actual_spend'], 2)) ?></td>
                            <td><?= esc((string) $project['burn_rate']) ?>%</td>
                            <td>
                                <?= form_open('projects/updateStatus', ['class' => 'form-inline', 'style' => 'margin:0;']) ?>
                                    <input type="hidden" name="project_id" value="<?= esc((string) $project['project_id']) ?>">
                                    <select name="status" class="form-control input-sm" onchange="this.form.submit()" style="height:24px;padding:2px 6px;font-size:12px;">
                                        <?php foreach (['planned' => 'Planned', 'active' => 'Active', 'on_hold' => 'On Hold', 'completed' => 'Completed', 'archived' => 'Archived'] as $optKey => $optLabel) : ?>
                                            <option value="<?= esc($optKey) ?>" <?= $optKey === $status ? 'selected' : '' ?>><?= esc($optLabel) ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                <?= form_close() ?>
                            </td>
                            <td style="white-space:nowrap;">
                                <a href="<?= site_url('projects/view/' . $project['project_id']) ?>" class="btn btn-xs btn-default">Manage</a>
                                <?= form_open('projects/delete/' . $project['project_id'], ['style' => 'display:inline;']) ?>
                                    <button type="submit" class="btn btn-xs btn-danger" onclick="return confirm('Delete this project?');">Delete</button>
                                <?= form_close() ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- 2. Tasks & Timesheets -->
    <div role="tabpanel" class="tab-pane" id="tab-tasks">
        <table id="tasks_table"
               class="table table-striped table-hover"
               data-toggle="table"
               data-search="true"
               data-show-columns="true"
               data-show-export="true"
               data-pagination="true"
               data-page-size="25">
            <thead>
                <tr>
                    <th data-sortable="true">Date</th>
                    <th data-sortable="true">Project</th>
                    <th data-sortable="true">Employee</th>
                    <th data-sortable="true">Task / Notes</th>
                    <th data-sortable="true" data-align="right">Hours</th>
                    <th data-sortable="true" data-align="right">Rate</th>
                    <th data-sortable="true">Billing</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($tasks as $task) : ?>
                    <tr>
                        <td><?= esc($task['task_date'] ?? '') ?></td>
                        <td><?= esc($task['project_name'] ?? '') ?></td>
                        <td><?= esc(trim((string) ($task['employee_name'] ?? '')) ?: '-') ?></td>
                        <td><?= esc($task['description'] ?? '') ?></td>
                        <td><?= esc(number_format((float) ($task['hours'] ?? 0), 2)) ?></td>
                        <td><?= esc(number_format((float) ($task['hourly_rate'] ?? 0), 2)) ?></td>
                        <td>
                            <?php if ((int) ($task['is_billable'] ?? 0) === 1) : ?>
                                <span class="label label-<?= (int) ($task['is_billed'] ?? 0) === 1 ? 'default' : 'success' ?>">
                                    <?= (int) ($task['is_billed'] ?? 0) === 1 ? 'Billed' : 'Billable' ?>
                                </span>
                            <?php else : ?>
                                <span class="label label-default">Non-billable</span>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>

    <!-- 3. Resources -->
    <div role="tabpanel" class="tab-pane" id="tab-resources">
        <table id="resources_table"
               class="table table-striped table-hover"
               data-toggle="table"
               data-search="true"
               data-show-export="true"
               data-pagination="true">
            <thead>
                <tr>
                    <th data-sortable="true">Employee</th>
                    <th data-sortable="true" data-align="right">Projects</th>
                    <th data-sortable="true" data-align="right">Total Hours</th>
                    <th data-sortable="true" data-align="right">Billable Hours</th>
                    <th data-sortable="true" data-align="right">Utilization %</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($resourceStats as $res) : ?>
                    <?php $util = $res['total_hours'] > 0 ? round(($res['billable_hours'] / $res['total_hours']) * 100, 1) : 0; ?>
                    <tr>
                        <td><?= esc($res['name']) ?></td>
                        <td><?= esc((string) count($res['projects'])) ?></td>
                        <td><?= esc(number_format($res['total_hours'], 2)) ?></td>
                        <td><?= esc(number_format($res['billable_hours'], 2)) ?></td>
                        <td>
                            <?= esc((string) $util) ?>%
                            <?php if ($res['total_hours'] > 40) : ?>
                                <span class="label label-danger">Over 40h</span>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>

    <!-- 4. Financials & Expenses -->
    <div role="tabpanel" class="tab-pane" id="tab-financials">
        <h4>Budget &amp; Margin Control</h4>
        <table id="financials_table"
               class="table table-striped table-hover"
               data-toggle="table"
               data-search="true"
               data-show-export="true"
               data-pagination="true">
            <thead>
                <tr>
                    <th data-sortable="true">Project</th>
                    <th data-sortable="true" data-align="right">Budget</th>
                    <th data-sortable="true" data-align="right">Labor Cost</th>
                    <th data-sortable="true" data-align="right">Expenses</th>
                    <th data-sortable="true" data-align="right">Total Spend</th>
                    <th data-sortable="true" data-align="right">Margin</th>
                    <th data-sortable="true" data-align="right">Unbilled AR</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($projects as $fp) : ?>
                    <tr>
                        <td><?= esc($fp['project_name'] ?? '') ?></td>
                        <td><?= esc(number_format((float) $fp['budget_amount'], 2)) ?></td>
                        <td><?= esc(number_format((float) $fp['labor_cost'], 2)) ?></td>
                        <td><?= esc(number_format((float) $fp['expense_cost'], 2)) ?></td>
                        <td><?= esc(number_format((float) $fp['actual_spend'], 2)) ?></td>
                        <td class="<?= $fp['margin_amount'] < 0 ? 'text-danger' : 'text-success' ?>">
                            <?= esc(number_format((float) $fp['margin_amount'], 2)) ?> (<?= esc((string) $fp['margin_pct']) ?>%)
                        </td>
                        <td><?= esc(number_format((float) $fp['unbilled_value'], 2)) ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>

        <h4 style="margin-top: 20px;">Linked Project Expenses</h4>
        <table id="expenses_table"
               class="table table-striped table-hover"
               data-toggle="table"
               data-search="true"
               data-show-export="true"
               data-pagination="true">
            <thead>
                <tr>
                    <th data-sortable="true">Date</th>
                    <th data-sortable="true">Project</th>
                    <th data-sortable="true">Supplier</th>
                    <th data-sortable="true">Description</th>
                    <th data-sortable="true" data-align="right">Amount</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($projectExpenses as $exp) : ?>
                    <tr>
                        <td><?= esc($exp['date'] ?? '') ?></td>
                        <td><?= esc($exp['project_name'] ?? '') ?></td>
                        <td><?= esc($exp['supplier_name'] ?? '-') ?></td>
                        <td><?= esc($exp['description'] ?? '') ?></td>
                        <td><?= esc(number_format((float) ($exp['amount'] ?? 0), 2)) ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>

    <!-- 5. Governance & Risks -->
    <div role="tabpanel" class="tab-pane" id="tab-governance">
        <table id="risks_table"
               class="table table-striped table-hover"
               data-toggle="table"
               data-search="true"
               data-show-export="true"
               data-pagination="true">
            <thead>
                <tr>
                    <th data-sortable="true">Title</th>
                    <th data-sortable="true">Category</th>
                    <th data-sortable="true">Severity</th>
                    <th data-sortable="true">Status</th>
                    <th data-sortable="true">Mitigation Plan</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($risks as $risk) : ?>
                    <tr>
                        <td><?= esc($risk['title'] ?? '') ?></td>
                        <td><?= esc($risk['category'] ?? '') ?></td>
                        <td><span class="label label-<?= ($risk['severity'] ?? '') === 'high' ? 'danger' : (($risk['severity'] ?? '') === 'medium' ? 'warning' : 'info') ?>"><?= esc(ucfirst((string) ($risk['severity'] ?? 'medium'))) ?></span></td>
                        <td><?= esc(ucfirst((string) ($risk['status'] ?? 'open'))) ?></td>
                        <td><?= esc($risk['mitigation_plan'] ?? '') ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- New Project Modal -->
<div class="modal fade" id="newProjectModal" tabindex="-1" role="dialog">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <?= form_open('projects/create') ?>
                <div class="modal-header">
                    <button type="button" class="close" data-dismiss="modal">&times;</button>
                    <h4 class="modal-title">New Project</h4>
                </div>
                <div class="modal-body">
                    <div class="row">
                        <div class="col-sm-8">
                            <div class="form-group">
                                <label>Project Name *</label>
                                <input type="text" name="name" class="form-control input-sm" required>
                            </div>
                        </div>
                        <div class="col-sm-4">
                            <div class="form-group">
                                <label>Project Code</label>
                                <input type="text" name="project_number" class="form-control input-sm" placeholder="Auto">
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
                                        <option value="<?= esc((string) $c['person_id']) ?>">
                                            <?= esc(trim((string) $c['full_name']) . (! empty($c['company_name']) ? ' (' . $c['company_name'] . ')' : '')) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>
                        <div class="col-sm-6">
                            <div class="form-group">
                                <label>Manager</label>
                                <select name="employee_id" class="form-control input-sm">
                                    <option value="">Assign to me</option>
                                    <?php foreach ($employees as $e) : ?>
                                        <option value="<?= esc((string) $e['person_id']) ?>"><?= esc($e['full_name']) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-sm-4">
                            <div class="form-group">
                                <label>Budget</label>
                                <input type="number" name="budget" class="form-control input-sm" step="0.01" min="0" value="0.00">
                            </div>
                        </div>
                        <div class="col-sm-4">
                            <div class="form-group">
                                <label>Start Date</label>
                                <input type="date" name="start_date" class="form-control input-sm" value="<?= esc(date('Y-m-d')) ?>">
                            </div>
                        </div>
                        <div class="col-sm-4">
                            <div class="form-group">
                                <label>Due Date</label>
                                <input type="date" name="due_date" class="form-control input-sm">
                            </div>
                        </div>
                    </div>
                    <div class="form-group">
                        <label>Status</label>
                        <select name="status" class="form-control input-sm">
                            <option value="planned">Planned</option>
                            <option value="active" selected>Active</option>
                            <option value="on_hold">On Hold</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Description</label>
                        <textarea name="description" class="form-control input-sm" rows="2"></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-default btn-sm" data-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary btn-sm">Create Project</button>
                </div>
            <?= form_close() ?>
        </div>
    </div>
</div>

<!-- Log Time / Task Modal -->
<div class="modal fade" id="logTaskModal" tabindex="-1" role="dialog">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <?= form_open('projects/addTask') ?>
                <div class="modal-header">
                    <button type="button" class="close" data-dismiss="modal">&times;</button>
                    <h4 class="modal-title">Log Time / Task</h4>
                </div>
                <div class="modal-body">
                    <div class="form-group">
                        <label>Project *</label>
                        <select name="project_id" class="form-control input-sm" required>
                            <option value="">Select project...</option>
                            <?php foreach ($projects as $p) : ?>
                                <option value="<?= esc((string) $p['project_id']) ?>"><?= esc($p['project_number'] . ' - ' . $p['project_name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Task / Notes *</label>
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
                    <button type="submit" class="btn btn-primary btn-sm">Save</button>
                </div>
            <?= form_close() ?>
        </div>
    </div>
</div>

<script>
$(document).ready(function () {
    $('#statusFilter').on('change', function () {
        const selected = $(this).val();
        $('#projects_table tbody tr').each(function () {
            const rowStatus = $(this).data('status');
            $(this).toggle(!selected || rowStatus === selected);
        });
    });
});
</script>

<?= view('partial/footer') ?>
