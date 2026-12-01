<?= view('partial/header') ?>

<div id="title_bar" class="print_hide btn-toolbar">
    <?php if ($section !== 'stations') : ?>
        <button type="button" class="btn btn-info btn-sm pull-right" data-toggle="modal" data-target="#hrAddModal">
            <span class="glyphicon glyphicon-plus">&nbsp;</span>Add New
        </button>
    <?php endif; ?>
    <a href="<?= site_url('employees') ?>" class="btn btn-default btn-sm pull-right">
        <span class="glyphicon glyphicon-user">&nbsp;</span>All Employees
    </a>
    <a href="<?= site_url('payroll') ?>" class="btn btn-default btn-sm pull-right">
        <span class="glyphicon glyphicon-usd">&nbsp;</span>Payroll
    </a>
</div>

<?= view('hr/_nav', ['active_hr' => $section]) ?>

<?php if ($success !== null) : ?>
    <div class="alert alert-success alert-dismissible"><button type="button" class="close" data-dismiss="alert">&times;</button><?= esc($success) ?></div>
<?php endif; ?>
<?php if ($error !== null) : ?>
    <div class="alert alert-danger alert-dismissible"><button type="button" class="close" data-dismiss="alert">&times;</button><?= esc($error) ?></div>
<?php endif; ?>

<div id="table_holder">
    <table class="table table-striped table-bordered table-hover"
           data-toggle="table"
           data-search="true"
           data-show-columns="true"
           data-show-export="true"
           data-export-types="['json', 'xml', 'csv', 'txt', 'sql', 'excel', 'pdf']"
           data-pagination="true"
           data-page-size="25">
        <?php if ($section === 'allowances') : ?>
            <thead><tr><th data-sortable="true">Employee</th><th data-sortable="true">Allowance Type</th><th data-sortable="true" data-align="right">Amount</th><th data-sortable="true">Frequency</th><th data-sortable="true">Effective Date</th><th data-sortable="true">Status</th></tr></thead>
            <tbody>
                <?php foreach ($rows as $r) : ?>
                    <tr><td><strong><?= esc($r['employee_name'] ?: '-') ?></strong></td><td><?= esc($r['allowance_type']) ?></td><td><?= esc(to_currency($r['amount'])) ?></td><td><?= esc(ucfirst($r['frequency'])) ?></td><td><?= esc($r['effective_date'] ?: '-') ?></td><td><span class="label label-success"><?= esc(ucfirst($r['status'])) ?></span></td></tr>
                <?php endforeach; ?>
            </tbody>
        <?php elseif ($section === 'deductions') : ?>
            <thead><tr><th data-sortable="true">Employee</th><th data-sortable="true">Deduction Type</th><th data-sortable="true" data-align="right">Amount</th><th data-sortable="true">Frequency</th><th data-sortable="true">Effective Date</th><th data-sortable="true">Status</th></tr></thead>
            <tbody>
                <?php foreach ($rows as $r) : ?>
                    <tr><td><strong><?= esc($r['employee_name'] ?: '-') ?></strong></td><td><?= esc($r['deduction_type']) ?></td><td><?= esc(to_currency($r['amount'])) ?></td><td><?= esc(ucfirst($r['frequency'])) ?></td><td><?= esc($r['effective_date'] ?: '-') ?></td><td><span class="label label-warning"><?= esc(ucfirst($r['status'])) ?></span></td></tr>
                <?php endforeach; ?>
            </tbody>
        <?php elseif ($section === 'loans') : ?>
            <thead><tr><th data-sortable="true">Employee</th><th data-sortable="true">Loan / Advance Type</th><th data-sortable="true" data-align="right">Principal</th><th data-sortable="true" data-align="right">Monthly Installment</th><th data-sortable="true" data-align="right">Balance</th><th data-sortable="true">Start Date</th><th data-sortable="true">Status</th></tr></thead>
            <tbody>
                <?php foreach ($rows as $r) : ?>
                    <tr><td><strong><?= esc($r['employee_name'] ?: '-') ?></strong></td><td><?= esc($r['loan_type']) ?></td><td><?= esc(to_currency($r['principal_amount'])) ?></td><td><?= esc(to_currency($r['monthly_installment'])) ?></td><td><?= esc(to_currency($r['balance_amount'])) ?></td><td><?= esc($r['start_date'] ?: '-') ?></td><td><span class="label label-info"><?= esc(ucfirst($r['status'])) ?></span></td></tr>
                <?php endforeach; ?>
            </tbody>
        <?php elseif ($section === 'bulk_recovery') : ?>
            <thead><tr><th data-sortable="true">Batch Ref</th><th data-sortable="true">Type</th><th data-sortable="true">Pay Period</th><th data-sortable="true" data-align="right">Total Amount</th><th data-sortable="true">Status</th><th>Action</th></tr></thead>
            <tbody>
                <?php foreach ($rows as $r) : ?>
                    <tr>
                        <td><code><?= esc($r['batch_reference']) ?></code></td>
                        <td><?= esc(ucfirst($r['recovery_type'])) ?></td>
                        <td><?= esc($r['pay_period']) ?></td>
                        <td><?= esc(to_currency($r['total_amount'])) ?></td>
                        <td><span class="label label-<?= $r['status'] === 'approved' ? 'success' : 'warning' ?>"><?= esc(ucfirst($r['status'])) ?></span></td>
                        <td>
                            <?php if ($r['status'] !== 'approved') : ?>
                                <?= form_open('hr/approveBulkRecovery', ['style' => 'display:inline;']) ?>
                                    <?= form_hidden('recovery_id', (string) $r['recovery_id']) ?>
                                    <button type="submit" class="btn btn-xs btn-success">Approve</button>
                                <?= form_close() ?>
                            <?php else : ?>-<?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        <?php elseif ($section === 'status_changes') : ?>
            <thead><tr><th data-sortable="true">Employee</th><th data-sortable="true">Status Change</th><th data-sortable="true">Effective Date</th><th data-sortable="true">Reason</th><th data-sortable="true">Status</th></tr></thead>
            <tbody>
                <?php foreach ($rows as $r) : ?>
                    <tr><td><strong><?= esc($r['employee_name'] ?: '-') ?></strong></td><td><?= esc(ucwords(str_replace('_', ' ', $r['change_type']))) ?></td><td><?= esc($r['effective_date']) ?></td><td><?= esc($r['reason'] ?: '-') ?></td><td><span class="label label-info"><?= esc(ucfirst($r['status'])) ?></span></td></tr>
                <?php endforeach; ?>
            </tbody>
        <?php elseif ($section === 'particular_changes') : ?>
            <thead><tr><th data-sortable="true">Employee</th><th data-sortable="true">Category</th><th data-sortable="true">Old Value</th><th data-sortable="true">New Value</th><th data-sortable="true">Effective Date</th></tr></thead>
            <tbody>
                <?php foreach ($rows as $r) : ?>
                    <tr><td><strong><?= esc($r['employee_name'] ?: '-') ?></strong></td><td><?= esc(ucwords(str_replace('_', ' ', $r['change_category']))) ?></td><td><?= esc($r['old_value'] ?: '-') ?></td><td><strong><?= esc($r['new_value']) ?></strong></td><td><?= esc($r['effective_date']) ?></td></tr>
                <?php endforeach; ?>
            </tbody>
        <?php elseif ($section === 'departments') : ?>
            <thead><tr><th data-sortable="true">Code</th><th data-sortable="true">Department / Unit Name</th></tr></thead>
            <tbody>
                <?php foreach ($rows as $r) : ?>
                    <tr><td><code><?= esc($r['code'] ?? '-') ?></code></td><td><strong><?= esc($r['name']) ?></strong></td></tr>
                <?php endforeach; ?>
            </tbody>
        <?php elseif ($section === 'designations') : ?>
            <thead><tr><th data-sortable="true">Designation Title</th><th data-sortable="true">Grade</th><th data-sortable="true">Description</th></tr></thead>
            <tbody>
                <?php foreach ($rows as $r) : ?>
                    <tr><td><strong><?= esc($r['title']) ?></strong></td><td><?= esc($r['grade'] ?: '-') ?></td><td><?= esc($r['description'] ?: '-') ?></td></tr>
                <?php endforeach; ?>
            </tbody>
        <?php elseif ($section === 'stations') : ?>
            <thead><tr><th data-sortable="true">Station ID</th><th data-sortable="true">Station / Branch Name</th></tr></thead>
            <tbody>
                <?php foreach ($rows as $r) : ?>
                    <tr><td><code>#<?= esc((string) $r['location_id']) ?></code></td><td><strong><?= esc($r['location_name']) ?></strong></td></tr>
                <?php endforeach; ?>
            </tbody>
        <?php elseif ($section === 'banks') : ?>
            <thead><tr><th data-sortable="true">Bank Name</th><th data-sortable="true">Bank Code</th><th data-sortable="true">SWIFT Code</th><th data-sortable="true">Branch</th></tr></thead>
            <tbody>
                <?php foreach ($rows as $r) : ?>
                    <tr><td><strong><?= esc($r['bank_name']) ?></strong></td><td><code><?= esc($r['bank_code'] ?: '-') ?></code></td><td><?= esc($r['swift_code'] ?: '-') ?></td><td><?= esc($r['branch_name'] ?: '-') ?></td></tr>
                <?php endforeach; ?>
            </tbody>
        <?php endif; ?>
    </table>
</div>

<?php if ($section !== 'stations') : ?>
    <?php
    $postAction = match ($section) {
        'allowances'         => 'hr/saveAllowance',
        'deductions'         => 'hr/saveDeduction',
        'loans'              => 'hr/saveLoan',
        'bulk_recovery'      => 'hr/saveBulkRecovery',
        'status_changes'     => 'hr/saveStatusChange',
        'particular_changes' => 'hr/saveParticularChange',
        'departments'        => 'hr/saveDepartment',
        'designations'       => 'hr/saveDesignation',
        'banks'              => 'hr/saveBank',
        default              => 'hr/saveAllowance',
    };
    ?>
    <div class="modal fade" id="hrAddModal" tabindex="-1" role="dialog">
        <div class="modal-dialog" role="document">
            <div class="modal-content">
                <?= form_open($postAction) ?>
                    <div class="modal-header">
                        <button type="button" class="close" data-dismiss="modal">&times;</button>
                        <h4 class="modal-title">Add <?= esc(ucwords(str_replace('_', ' ', $section))) ?></h4>
                    </div>
                    <div class="modal-body">
                        <?php if (in_array($section, ['allowances', 'deductions', 'loans', 'status_changes', 'particular_changes'], true)) : ?>
                            <div class="form-group">
                                <label>Employee *</label>
                                <select name="employee_id" class="form-control input-sm" required>
                                    <?php foreach ($employees as $emp) : ?>
                                        <option value="<?= (int) $emp['person_id'] ?>"><?= esc($emp['full_name']) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        <?php endif; ?>

                        <?php if ($section === 'allowances' || $section === 'deductions') : ?>
                            <div class="form-group"><label>Type *</label><input type="text" name="<?= $section === 'allowances' ? 'allowance_type' : 'deduction_type' ?>" class="form-control input-sm" placeholder="e.g. Housing / Transport / PAYE / NSSF" required></div>
                            <div class="row">
                                <div class="col-sm-6 form-group"><label>Amount *</label><input type="number" name="amount" class="form-control input-sm" step="0.01" min="0" required></div>
                                <div class="col-sm-6 form-group"><label>Effective Date</label><input type="date" name="effective_date" class="form-control input-sm" value="<?= esc(date('Y-m-d')) ?>"></div>
                            </div>
                        <?php elseif ($section === 'loans') : ?>
                            <div class="form-group"><label>Loan / Advance Type *</label><input type="text" name="loan_type" class="form-control input-sm" placeholder="e.g. Salary Advance / Staff Loan" required></div>
                            <div class="row">
                                <div class="col-sm-6 form-group"><label>Principal Amount *</label><input type="number" name="principal_amount" class="form-control input-sm" step="0.01" min="0" required></div>
                                <div class="col-sm-6 form-group"><label>Monthly Installment</label><input type="number" name="monthly_installment" class="form-control input-sm" step="0.01" min="0" value="0"></div>
                            </div>
                        <?php elseif ($section === 'bulk_recovery') : ?>
                            <div class="row">
                                <div class="col-sm-6 form-group"><label>Batch Ref</label><input type="text" name="batch_reference" class="form-control input-sm" placeholder="Auto"></div>
                                <div class="col-sm-6 form-group"><label>Pay Period</label><input type="month" name="pay_period" class="form-control input-sm" value="<?= esc(date('Y-m')) ?>"></div>
                            </div>
                            <div class="row">
                                <div class="col-sm-6 form-group"><label>Type</label><select name="recovery_type" class="form-control input-sm"><option value="deduction">Deduction</option><option value="allowance">Allowance</option></select></div>
                                <div class="col-sm-6 form-group"><label>Total Amount *</label><input type="number" name="total_amount" class="form-control input-sm" step="0.01" min="0" required></div>
                            </div>
                        <?php elseif ($section === 'status_changes') : ?>
                            <div class="row">
                                <div class="col-sm-6 form-group"><label>Change Type</label><select name="change_type" class="form-control input-sm"><option value="new_hire">New Hire</option><option value="reinstate">Reinstate</option><option value="suspension">Suspension</option><option value="termination">Termination</option></select></div>
                                <div class="col-sm-6 form-group"><label>Effective Date</label><input type="date" name="effective_date" class="form-control input-sm" value="<?= esc(date('Y-m-d')) ?>"></div>
                            </div>
                            <div class="form-group"><label>Reason</label><input type="text" name="reason" class="form-control input-sm"></div>
                        <?php elseif ($section === 'particular_changes') : ?>
                            <div class="row">
                                <div class="col-sm-6 form-group"><label>Category</label><select name="change_category" class="form-control input-sm"><option value="general_info">General Information</option><option value="document">Document</option><option value="duty_station">Duty Station</option><option value="salary_change">Salary Change</option></select></div>
                                <div class="col-sm-6 form-group"><label>Effective Date</label><input type="date" name="effective_date" class="form-control input-sm" value="<?= esc(date('Y-m-d')) ?>"></div>
                            </div>
                            <div class="row">
                                <div class="col-sm-6 form-group"><label>Old Value</label><input type="text" name="old_value" class="form-control input-sm"></div>
                                <div class="col-sm-6 form-group"><label>New Value *</label><input type="text" name="new_value" class="form-control input-sm" required></div>
                            </div>
                        <?php elseif ($section === 'departments') : ?>
                            <div class="row">
                                <div class="col-sm-4 form-group"><label>Code</label><input type="text" name="code" class="form-control input-sm" placeholder="FIN"></div>
                                <div class="col-sm-8 form-group"><label>Department / Unit Name *</label><input type="text" name="name" class="form-control input-sm" required></div>
                            </div>
                        <?php elseif ($section === 'designations') : ?>
                            <div class="row">
                                <div class="col-sm-8 form-group"><label>Designation Title *</label><input type="text" name="title" class="form-control input-sm" required></div>
                                <div class="col-sm-4 form-group"><label>Grade</label><input type="text" name="grade" class="form-control input-sm"></div>
                            </div>
                            <div class="form-group"><label>Description</label><input type="text" name="description" class="form-control input-sm"></div>
                        <?php elseif ($section === 'banks') : ?>
                            <div class="form-group"><label>Bank Name *</label><input type="text" name="bank_name" class="form-control input-sm" placeholder="e.g. CRDB Bank / NMB Bank" required></div>
                            <div class="row">
                                <div class="col-sm-4 form-group"><label>Bank Code</label><input type="text" name="bank_code" class="form-control input-sm"></div>
                                <div class="col-sm-4 form-group"><label>SWIFT Code</label><input type="text" name="swift_code" class="form-control input-sm"></div>
                                <div class="col-sm-4 form-group"><label>Branch</label><input type="text" name="branch_name" class="form-control input-sm"></div>
                            </div>
                        <?php endif; ?>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-default btn-sm" data-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-primary btn-sm">Save</button>
                    </div>
                <?= form_close() ?>
            </div>
        </div>
    </div>
<?php endif; ?>

<?= view('partial/footer') ?>
