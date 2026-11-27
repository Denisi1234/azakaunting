<?= view('partial/header') ?>

<div id="title_bar" class="print_hide btn-toolbar">
    <?php if ($section !== 'accounting') : ?>
        <button type="button" class="btn btn-info btn-sm pull-right" data-toggle="modal" data-target="#payrollAddModal">
            <span class="glyphicon glyphicon-plus">&nbsp;</span>Add New
        </button>
    <?php endif; ?>
    <a href="<?= site_url('payroll/view') ?>" class="btn btn-success btn-sm pull-right">
        <span class="glyphicon glyphicon-play">&nbsp;</span>Run Payroll
    </a>
</div>

<?= view('payroll/_nav', ['active_payroll' => $section]) ?>

<?php if ($success !== null) : ?>
    <div class="alert alert-success alert-dismissible"><button type="button" class="close" data-dismiss="alert">&times;</button><?= esc($success) ?></div>
<?php endif; ?>
<?php if ($error !== null) : ?>
    <div class="alert alert-danger alert-dismissible"><button type="button" class="close" data-dismiss="alert">&times;</button><?= esc($error) ?></div>
<?php endif; ?>

<div id="table_holder">
    <table class="table table-striped table-hover"
           data-toggle="table"
           data-search="true"
           data-show-export="true"
           data-export-types="['json', 'xml', 'csv', 'txt', 'sql', 'excel', 'pdf']"
           data-pagination="true"
           data-page-size="25">
        <?php if ($section === 'compliance') : ?>
            <thead><tr><th data-sortable="true">Code</th><th data-sortable="true">Statutory Fund / Levy</th><th data-sortable="true" data-align="right">Employee %</th><th data-sortable="true" data-align="right">Employer %</th><th data-sortable="true">Notes</th><th data-sortable="true">Status</th></tr></thead>
            <tbody>
                <?php foreach ($rows as $r) : ?>
                    <tr><td><code><?= esc($r['code']) ?></code></td><td><strong><?= esc($r['name']) ?></strong></td><td><?= esc((string) $r['employee_rate_pct']) ?>%</td><td><?= esc((string) $r['employer_rate_pct']) ?>%</td><td><?= esc($r['notes'] ?: '-') ?></td><td><span class="label label-success">Active</span></td></tr>
                <?php endforeach; ?>
            </tbody>
        <?php elseif ($section === 'paye') : ?>
            <thead><tr><th data-sortable="true" data-align="right">Min Income</th><th data-sortable="true" data-align="right">Max Income</th><th data-sortable="true" data-align="right">Fixed Tax</th><th data-sortable="true" data-align="right">Rate %</th><th data-sortable="true">Status</th></tr></thead>
            <tbody>
                <?php foreach ($rows as $r) : ?>
                    <tr><td><?= esc(to_currency($r['min_income'])) ?></td><td><?= $r['max_income'] !== null ? esc(to_currency($r['max_income'])) : 'Above' ?></td><td><?= esc(to_currency($r['fixed_amount'])) ?></td><td><strong><?= esc((string) $r['rate_pct']) ?>%</strong></td><td><span class="label label-success">Active</span></td></tr>
                <?php endforeach; ?>
            </tbody>
        <?php elseif ($section === 'health') : ?>
            <thead><tr><th data-sortable="true">Health Scheme</th><th data-sortable="true" data-align="right">Employee %</th><th data-sortable="true" data-align="right">Employer %</th><th data-sortable="true" data-align="right">Fixed Amount</th><th data-sortable="true">Status</th></tr></thead>
            <tbody>
                <?php foreach ($rows as $r) : ?>
                    <tr><td><strong><?= esc($r['scheme_name']) ?></strong></td><td><?= esc((string) $r['employee_rate_pct']) ?>%</td><td><?= esc((string) $r['employer_rate_pct']) ?>%</td><td><?= esc(to_currency($r['fixed_amount'])) ?></td><td><span class="label label-success">Active</span></td></tr>
                <?php endforeach; ?>
            </tbody>
        <?php elseif ($section === 'returns') : ?>
            <thead><tr><th data-sortable="true">Return Type</th><th data-sortable="true">Pay Period</th><th data-sortable="true" data-align="right">Total Amount</th><th data-sortable="true">Reference #</th><th data-sortable="true">Status</th><th data-sortable="true">Filed At</th><th>Action</th></tr></thead>
            <tbody>
                <?php foreach ($rows as $r) : ?>
                    <tr>
                        <td><span class="label label-info"><?= esc($r['return_type']) ?></span></td>
                        <td><strong><?= esc($r['pay_period']) ?></strong></td>
                        <td><?= esc(to_currency($r['total_amount'])) ?></td>
                        <td><code><?= esc($r['reference_no'] ?: '-') ?></code></td>
                        <td><span class="label label-<?= $r['status'] === 'filed' ? 'success' : 'warning' ?>"><?= esc(ucfirst($r['status'])) ?></span></td>
                        <td><?= esc($r['filed_at'] ?: '-') ?></td>
                        <td>
                            <?php if ($r['status'] !== 'filed') : ?>
                                <?= form_open('payroll/fileReturn', ['style' => 'display:inline;']) ?>
                                    <?= form_hidden('return_id', (string) $r['return_id']) ?>
                                    <button type="submit" class="btn btn-xs btn-success">Mark Filed</button>
                                <?= form_close() ?>
                            <?php else : ?>-<?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        <?php elseif ($section === 'accounting') : ?>
            <thead><tr><th data-sortable="true">Payroll Resource</th><th>Default GL Account</th><th>Action</th></tr></thead>
            <tbody>
                <?php foreach ($rows as $rs) : ?>
                    <?php $formId = 'pay_acc_' . $rs['setting_id']; ?>
                    <tr>
                        <td><strong><?= esc($rs['resource_label']) ?></strong> <div class="small text-muted"><code><?= esc($rs['resource_key']) ?></code></div></td>
                        <td>
                            <?= form_open('accounting/saveAccountingSetting', ['id' => $formId, 'style' => 'margin:0;']) ?>
                                <?= form_hidden('setting_id', (string) $rs['setting_id']) ?>
                                <select name="default_account_id" class="form-control input-sm">
                                    <option value="0">-- Not Mapped --</option>
                                    <?php foreach ($coa_accounts as $acc) : ?>
                                        <option value="<?= (int) $acc['account_id'] ?>" <?= (int) ($rs['default_account_id'] ?? 0) === (int) $acc['account_id'] ? 'selected' : '' ?>>
                                            <?= esc($acc['account_code'] . ' - ' . $acc['account_name']) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            <?= form_close() ?>
                        </td>
                        <td><button type="submit" form="<?= esc($formId) ?>" class="btn btn-xs btn-primary">Save</button></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        <?php endif; ?>
    </table>
</div>

<?php if ($section !== 'accounting') : ?>
    <?php
    $postUrl = match ($section) {
        'compliance' => 'payroll/saveCompliance',
        'paye'       => 'payroll/savePaye',
        'health'     => 'payroll/saveHealthScheme',
        'returns'    => 'payroll/saveReturn',
        default      => 'payroll/saveCompliance',
    };
    ?>
    <div class="modal fade" id="payrollAddModal" tabindex="-1" role="dialog">
        <div class="modal-dialog" role="document">
            <div class="modal-content">
                <?= form_open($postUrl) ?>
                    <div class="modal-header">
                        <button type="button" class="close" data-dismiss="modal">&times;</button>
                        <h4 class="modal-title">Add <?= esc(ucfirst($section)) ?></h4>
                    </div>
                    <div class="modal-body">
                        <?php if ($section === 'compliance') : ?>
                            <div class="row">
                                <div class="col-sm-4 form-group"><label>Code *</label><input type="text" name="code" class="form-control input-sm" placeholder="SDL / WCF / NSSF" required></div>
                                <div class="col-sm-8 form-group"><label>Name *</label><input type="text" name="name" class="form-control input-sm" required></div>
                            </div>
                            <div class="row">
                                <div class="col-sm-6 form-group"><label>Employee Rate %</label><input type="number" name="employee_rate_pct" class="form-control input-sm" step="0.01" min="0" value="0"></div>
                                <div class="col-sm-6 form-group"><label>Employer Rate %</label><input type="number" name="employer_rate_pct" class="form-control input-sm" step="0.01" min="0" value="0"></div>
                            </div>
                            <div class="form-group"><label>Notes</label><input type="text" name="notes" class="form-control input-sm"></div>
                        <?php elseif ($section === 'paye') : ?>
                            <div class="row">
                                <div class="col-sm-6 form-group"><label>Min Income *</label><input type="number" name="min_income" class="form-control input-sm" step="0.01" min="0" required></div>
                                <div class="col-sm-6 form-group"><label>Max Income (blank = Above)</label><input type="number" name="max_income" class="form-control input-sm" step="0.01" min="0"></div>
                            </div>
                            <div class="row">
                                <div class="col-sm-6 form-group"><label>Fixed Tax Amount</label><input type="number" name="fixed_amount" class="form-control input-sm" step="0.01" min="0" value="0"></div>
                                <div class="col-sm-6 form-group"><label>Rate % *</label><input type="number" name="rate_pct" class="form-control input-sm" step="0.01" min="0" required></div>
                            </div>
                        <?php elseif ($section === 'health') : ?>
                            <div class="form-group"><label>Scheme Name *</label><input type="text" name="scheme_name" class="form-control input-sm" placeholder="e.g. NHIF" required></div>
                            <div class="row">
                                <div class="col-sm-4 form-group"><label>Employee %</label><input type="number" name="employee_rate_pct" class="form-control input-sm" step="0.01" min="0" value="3"></div>
                                <div class="col-sm-4 form-group"><label>Employer %</label><input type="number" name="employer_rate_pct" class="form-control input-sm" step="0.01" min="0" value="3"></div>
                                <div class="col-sm-4 form-group"><label>Fixed Amount</label><input type="number" name="fixed_amount" class="form-control input-sm" step="0.01" min="0" value="0"></div>
                            </div>
                        <?php elseif ($section === 'returns') : ?>
                            <div class="row">
                                <div class="col-sm-6 form-group"><label>Return Type *</label><select name="return_type" class="form-control input-sm"><option value="PAYE">PAYE</option><option value="NSSF">NSSF</option><option value="NHIF">NHIF</option><option value="SDL">SDL</option><option value="WCF">WCF</option><option value="BANK">BANK</option></select></div>
                                <div class="col-sm-6 form-group"><label>Pay Period *</label><input type="month" name="pay_period" class="form-control input-sm" value="<?= esc(date('Y-m')) ?>" required></div>
                            </div>
                            <div class="row">
                                <div class="col-sm-6 form-group"><label>Total Amount *</label><input type="number" name="total_amount" class="form-control input-sm" step="0.01" min="0" required></div>
                                <div class="col-sm-6 form-group"><label>Control / Reference #</label><input type="text" name="reference_no" class="form-control input-sm"></div>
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
