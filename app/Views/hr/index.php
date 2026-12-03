<?php
/**
 * @var string                     $section
 * @var list<array<string, mixed>> $rows
 * @var list<array<string, mixed>> $employees
 * @var string|null                $success
 * @var string|null                $error
 */

use App\Libraries\AzaIcons;

$isPayrollHrSection = in_array($section, ['allowances', 'deductions', 'loans', 'bulk_recovery', 'banks'], true);
$sectionTitles      = [
    'allowances'         => 'Manage Allowances',
    'deductions'         => 'Manage Deductions',
    'loans'              => 'Loans / Advance Salary',
    'bulk_recovery'      => 'Bulk Recovery Approvals',
    'status_changes'     => 'Status Changes',
    'particular_changes' => 'Particular Changes',
    'departments'        => 'Departments & Units',
    'designations'       => 'Designations',
    'stations'           => 'Stations / Branches',
    'banks'              => 'Registered Banks',
];
$cpTitle       = $sectionTitles[$section] ?? ucwords(str_replace('_', ' ', $section));
$cpParentLabel = $isPayrollHrSection ? 'Payroll' : 'Employees';
$cpParentUrl   = $isPayrollHrSection ? site_url('payroll') : site_url('employees');
?>

<?= view('partial/header') ?>

<div
    class="aza-pay-shell aza-fullbleed"
    id="aza-pay-shell"
    data-view-key="aza_hr_<?= esc($section, 'attr') ?>_view"
    data-view-mode="list"
>
    <div class="aza-pay-cp print_hide">
        <div class="aza-pay-cp-left">
            <?php if ($section !== 'stations'): ?>
                <button type="button" class="btn btn-primary btn-sm" data-toggle="modal" data-target="#hrAddModal">New</button>
            <?php endif; ?>
            <div class="aza-sales-breadcrumb">
                <a href="<?= esc($cpParentUrl, 'attr') ?>" class="aza-sales-breadcrumb-parent"><?= esc($cpParentLabel) ?></a>
                <span class="aza-sales-breadcrumb-curr"><?= esc($cpTitle) ?></span>
            </div>
        </div>

        <div class="aza-pay-cp-center" id="aza-pay-search-slot">
            <div class="aza-sales-search-form">
                <div class="aza-sales-search-pill">
                    <span class="aza-bi-search-icon"><?= AzaIcons::ui('search', 15) ?></span>
                    <input
                        type="search"
                        id="aza-pay-live-search"
                        class="aza-sales-search-input"
                        placeholder="Search..."
                        autocomplete="off"
                    >
                </div>
            </div>
        </div>

        <div class="aza-pay-cp-right">
            <span class="aza-sales-pager aza-pay-d-only" id="aza-pay-pager-count">
                1&ndash;<?= count($rows) ?> / <?= count($rows) ?>
            </span>

            <div class="aza-bi-segmented aza-pay-d-only" role="group" aria-label="View switcher">
                <button type="button" class="aza-bi-seg-btn is-active" data-pay-view="list" title="List view" aria-label="List view">
                    <?= AzaIcons::ui('list', 15) ?>
                </button>
                <button type="button" class="aza-bi-seg-btn" data-pay-view="kanban" title="Kanban view" aria-label="Kanban view">
                    <?= AzaIcons::ui('layout-grid', 15) ?>
                </button>
            </div>

            <button type="button" class="aza-cp-icon-btn aza-pay-m-only" id="aza-pay-m-search-btn" aria-label="Search">
                <?= AzaIcons::ui('search', 17) ?>
            </button>
        </div>
    </div>

    <?php if ($isPayrollHrSection): ?>
        <div class="aza-acc-filter-bar print_hide" role="navigation" aria-label="Compensation & banking sections">
            <a href="<?= site_url('hr/allowances') ?>" class="aza-acc-chip<?= $section === 'allowances' ? ' is-active' : '' ?>">Allowances</a>
            <a href="<?= site_url('hr/deductions') ?>" class="aza-acc-chip<?= $section === 'deductions' ? ' is-active' : '' ?>">Deductions</a>
            <a href="<?= site_url('hr/loans') ?>" class="aza-acc-chip<?= $section === 'loans' ? ' is-active' : '' ?>">Loans / Advances</a>
            <a href="<?= site_url('hr/bulkRecovery') ?>" class="aza-acc-chip<?= $section === 'bulk_recovery' ? ' is-active' : '' ?>">Bulk Recovery</a>
            <a href="<?= site_url('hr/banks') ?>" class="aza-acc-chip<?= $section === 'banks' ? ' is-active' : '' ?>">Registered Banks</a>
        </div>
    <?php endif; ?>

    <?php if ($success !== null): ?>
        <div class="alert alert-success alert-dismissible print_hide" style="margin:10px 16px 0;">
            <button type="button" class="close" data-dismiss="alert">&times;</button>
            <?= esc($success) ?>
        </div>
    <?php endif; ?>
    <?php if ($error !== null): ?>
        <div class="alert alert-danger alert-dismissible print_hide" style="margin:10px 16px 0;">
            <button type="button" class="close" data-dismiss="alert">&times;</button>
            <?= esc($error) ?>
        </div>
    <?php endif; ?>

    <?php if ($rows === []): ?>
        <div class="aza-pay-empty">
            <h2>No <?= esc($cpTitle) ?> Found.</h2>
            <p>Use the New button above to record <?= esc(strtolower($cpTitle)) ?>.</p>
            <?php if ($section !== 'stations'): ?>
                <button type="button" class="btn btn-default btn-sm" data-toggle="modal" data-target="#hrAddModal">Add Record</button>
            <?php endif; ?>
        </div>
    <?php else: ?>
        <div class="aza-pay-table-wrap">
            <table class="aza-pay-table">
                <?php if ($section === 'allowances'): ?>
                    <thead>
                        <tr>
                            <th>Employee</th>
                            <th>Allowance Type</th>
                            <th class="is-num">Amount</th>
                            <th>Frequency</th>
                            <th>Effective Date</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($rows as $r): ?>
                            <tr data-pay-search="<?= esc(strtolower(($r['employee_name'] ?: '') . ' ' . $r['allowance_type'] . ' ' . $r['frequency']), 'attr') ?>">
                                <td><strong><?= esc($r['employee_name'] ?: '—') ?></strong></td>
                                <td><?= esc($r['allowance_type']) ?></td>
                                <td class="is-num"><strong><?= esc(to_currency($r['amount'])) ?></strong></td>
                                <td><?= esc(ucfirst($r['frequency'])) ?></td>
                                <td><?= esc($r['effective_date'] ?: '—') ?></td>
                                <td><span class="aza-pay-pill is-done"><?= esc(ucfirst($r['status'])) ?></span></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                <?php elseif ($section === 'deductions'): ?>
                    <thead>
                        <tr>
                            <th>Employee</th>
                            <th>Deduction Type</th>
                            <th class="is-num">Amount</th>
                            <th>Frequency</th>
                            <th>Effective Date</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($rows as $r): ?>
                            <tr data-pay-search="<?= esc(strtolower(($r['employee_name'] ?: '') . ' ' . $r['deduction_type'] . ' ' . $r['frequency']), 'attr') ?>">
                                <td><strong><?= esc($r['employee_name'] ?: '—') ?></strong></td>
                                <td><?= esc($r['deduction_type']) ?></td>
                                <td class="is-num"><strong><?= esc(to_currency($r['amount'])) ?></strong></td>
                                <td><?= esc(ucfirst($r['frequency'])) ?></td>
                                <td><?= esc($r['effective_date'] ?: '—') ?></td>
                                <td><span class="aza-pay-pill is-draft"><?= esc(ucfirst($r['status'])) ?></span></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                <?php elseif ($section === 'loans'): ?>
                    <thead>
                        <tr>
                            <th>Employee</th>
                            <th>Loan / Advance Type</th>
                            <th class="is-num">Principal</th>
                            <th class="is-num">Monthly Installment</th>
                            <th class="is-num">Balance</th>
                            <th>Start Date</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($rows as $r): ?>
                            <tr data-pay-search="<?= esc(strtolower(($r['employee_name'] ?: '') . ' ' . $r['loan_type'] . ' ' . $r['status']), 'attr') ?>">
                                <td><strong><?= esc($r['employee_name'] ?: '—') ?></strong></td>
                                <td><?= esc($r['loan_type']) ?></td>
                                <td class="is-num"><?= esc(to_currency($r['principal_amount'])) ?></td>
                                <td class="is-num"><?= esc(to_currency($r['monthly_installment'])) ?></td>
                                <td class="is-num"><strong><?= esc(to_currency($r['balance_amount'])) ?></strong></td>
                                <td><?= esc($r['start_date'] ?: '—') ?></td>
                                <td><span class="aza-pay-pill is-ready"><?= esc(ucfirst($r['status'])) ?></span></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                <?php elseif ($section === 'bulk_recovery'): ?>
                    <thead>
                        <tr>
                            <th>Batch Ref</th>
                            <th>Type</th>
                            <th>Pay Period</th>
                            <th class="is-num">Total Amount</th>
                            <th>Status</th>
                            <th class="is-num print_hide">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($rows as $r): ?>
                            <tr data-pay-search="<?= esc(strtolower($r['batch_reference'] . ' ' . $r['recovery_type'] . ' ' . $r['pay_period']), 'attr') ?>">
                                <td><span class="aza-pay-ref-link"><?= esc($r['batch_reference']) ?></span></td>
                                <td><?= esc(ucfirst($r['recovery_type'])) ?></td>
                                <td><?= esc($r['pay_period']) ?></td>
                                <td class="is-num"><strong><?= esc(to_currency($r['total_amount'])) ?></strong></td>
                                <td><span class="aza-pay-pill <?= $r['status'] === 'approved' ? 'is-done' : 'is-draft' ?>"><?= esc(ucfirst($r['status'])) ?></span></td>
                                <td class="is-num print_hide">
                                    <?php if ($r['status'] !== 'approved'): ?>
                                        <?= form_open('hr/approveBulkRecovery', ['style' => 'display:inline;']) ?>
                                            <?= form_hidden('recovery_id', (string) $r['recovery_id']) ?>
                                            <button type="submit" class="btn btn-primary btn-xs">Approve</button>
                                        <?= form_close() ?>
                                    <?php else: ?>
                                        <span class="text-muted">—</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                <?php elseif ($section === 'status_changes'): ?>
                    <thead>
                        <tr>
                            <th>Employee</th>
                            <th>Status Change</th>
                            <th>Effective Date</th>
                            <th>Reason</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($rows as $r): ?>
                            <tr data-pay-search="<?= esc(strtolower(($r['employee_name'] ?: '') . ' ' . $r['change_type'] . ' ' . ($r['reason'] ?? '')), 'attr') ?>">
                                <td><strong><?= esc($r['employee_name'] ?: '—') ?></strong></td>
                                <td><?= esc(ucwords(str_replace('_', ' ', $r['change_type']))) ?></td>
                                <td><?= esc($r['effective_date']) ?></td>
                                <td class="text-muted"><?= esc($r['reason'] ?: '—') ?></td>
                                <td><span class="aza-pay-pill is-ready"><?= esc(ucfirst($r['status'])) ?></span></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                <?php elseif ($section === 'particular_changes'): ?>
                    <thead>
                        <tr>
                            <th>Employee</th>
                            <th>Category</th>
                            <th>Old Value</th>
                            <th>New Value</th>
                            <th>Effective Date</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($rows as $r): ?>
                            <tr data-pay-search="<?= esc(strtolower(($r['employee_name'] ?: '') . ' ' . $r['change_category'] . ' ' . $r['new_value']), 'attr') ?>">
                                <td><strong><?= esc($r['employee_name'] ?: '—') ?></strong></td>
                                <td><?= esc(ucwords(str_replace('_', ' ', $r['change_category']))) ?></td>
                                <td class="text-muted"><?= esc($r['old_value'] ?: '—') ?></td>
                                <td><strong><?= esc($r['new_value']) ?></strong></td>
                                <td><?= esc($r['effective_date']) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                <?php elseif ($section === 'departments'): ?>
                    <thead>
                        <tr>
                            <th>Code</th>
                            <th>Department / Unit Name</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($rows as $r): ?>
                            <tr data-pay-search="<?= esc(strtolower(($r['code'] ?? '') . ' ' . $r['name']), 'attr') ?>">
                                <td><span class="aza-pay-ref-link"><?= esc($r['code'] ?? '—') ?></span></td>
                                <td><strong><?= esc($r['name']) ?></strong></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                <?php elseif ($section === 'designations'): ?>
                    <thead>
                        <tr>
                            <th>Designation Title</th>
                            <th>Grade</th>
                            <th>Description</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($rows as $r): ?>
                            <tr data-pay-search="<?= esc(strtolower($r['title'] . ' ' . ($r['grade'] ?? '') . ' ' . ($r['description'] ?? '')), 'attr') ?>">
                                <td><strong><?= esc($r['title']) ?></strong></td>
                                <td><?= esc($r['grade'] ?: '—') ?></td>
                                <td class="text-muted"><?= esc($r['description'] ?: '—') ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                <?php elseif ($section === 'stations'): ?>
                    <thead>
                        <tr>
                            <th>Station ID</th>
                            <th>Station / Branch Name</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($rows as $r): ?>
                            <tr data-pay-search="<?= esc(strtolower((string) $r['location_name']), 'attr') ?>">
                                <td><span class="aza-pay-ref-link">#<?= esc((string) $r['location_id']) ?></span></td>
                                <td><strong><?= esc($r['location_name']) ?></strong></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                <?php elseif ($section === 'banks'): ?>
                    <thead>
                        <tr>
                            <th>Bank Name</th>
                            <th>Bank Code</th>
                            <th>SWIFT Code</th>
                            <th>Branch</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($rows as $r): ?>
                            <tr data-pay-search="<?= esc(strtolower($r['bank_name'] . ' ' . ($r['bank_code'] ?? '') . ' ' . ($r['swift_code'] ?? '') . ' ' . ($r['branch_name'] ?? '')), 'attr') ?>">
                                <td><strong><?= esc($r['bank_name']) ?></strong></td>
                                <td><span class="aza-pay-ref-link"><?= esc($r['bank_code'] ?: '—') ?></span></td>
                                <td><?= esc($r['swift_code'] ?: '—') ?></td>
                                <td class="text-muted"><?= esc($r['branch_name'] ?: '—') ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                <?php endif; ?>
            </table>
        </div>

        <div class="aza-pay-kanban">
            <?php foreach ($rows as $r): ?>
                <div class="aza-pay-card" data-pay-search="<?= esc(strtolower(implode(' ', array_map('strval', array_filter($r, 'is_scalar')))), 'attr') ?>">
                    <div class="aza-pay-card-row">
                        <span class="aza-pay-card-title">
                            <?= esc((string) ($r['employee_name'] ?? $r['batch_reference'] ?? $r['bank_name'] ?? $r['name'] ?? $r['title'] ?? $r['location_name'] ?? 'Record')) ?>
                        </span>
                        <?php if (isset($r['amount'])): ?>
                            <span class="aza-pay-card-amount"><?= esc(to_currency($r['amount'])) ?></span>
                        <?php elseif (isset($r['balance_amount'])): ?>
                            <span class="aza-pay-card-amount"><?= esc(to_currency($r['balance_amount'])) ?></span>
                        <?php elseif (isset($r['total_amount'])): ?>
                            <span class="aza-pay-card-amount"><?= esc(to_currency($r['total_amount'])) ?></span>
                        <?php endif; ?>
                    </div>
                    <div class="aza-pay-card-meta">
                        <?= esc((string) ($r['allowance_type'] ?? $r['deduction_type'] ?? $r['loan_type'] ?? $r['pay_period'] ?? $r['bank_code'] ?? $r['grade'] ?? $r['change_type'] ?? '')) ?>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>

<?php if ($section !== 'stations'): ?>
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
    <div class="modal fade aza-pay-modal" id="hrAddModal" tabindex="-1" role="dialog">
        <div class="modal-dialog" role="document">
            <div class="modal-content">
                <?= form_open($postAction) ?>
                    <div class="modal-header">
                        <button type="button" class="close" data-dismiss="modal">&times;</button>
                        <h4 class="modal-title">New <?= esc($cpTitle) ?></h4>
                    </div>
                    <div class="modal-body" style="padding:18px 22px;">
                        <?php if (in_array($section, ['allowances', 'deductions', 'loans', 'status_changes', 'particular_changes'], true)): ?>
                            <div class="aza-pay-modal-row">
                                <label>Employee *</label>
                                <select name="employee_id" class="form-control input-sm" required>
                                    <?php foreach ($employees as $emp): ?>
                                        <option value="<?= (int) $emp['person_id'] ?>"><?= esc($emp['full_name']) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        <?php endif; ?>

                        <?php if ($section === 'allowances' || $section === 'deductions'): ?>
                            <div class="aza-pay-modal-row">
                                <label>Type *</label>
                                <input type="text" name="<?= $section === 'allowances' ? 'allowance_type' : 'deduction_type' ?>" class="form-control input-sm" placeholder="e.g. Housing / Transport / PAYE / NSSF" required>
                            </div>
                            <div class="aza-pay-modal-row">
                                <label>Amount *</label>
                                <input type="number" name="amount" class="form-control input-sm" step="0.01" min="0" required>
                            </div>
                            <div class="aza-pay-modal-row" style="margin-bottom:0;">
                                <label>Effective Date</label>
                                <input type="date" name="effective_date" class="form-control input-sm" value="<?= esc(date('Y-m-d'), 'attr') ?>">
                            </div>
                        <?php elseif ($section === 'loans'): ?>
                            <div class="aza-pay-modal-row">
                                <label>Loan Type *</label>
                                <input type="text" name="loan_type" class="form-control input-sm" placeholder="e.g. Salary Advance / Staff Loan" required>
                            </div>
                            <div class="aza-pay-modal-row">
                                <label>Principal *</label>
                                <input type="number" name="principal_amount" class="form-control input-sm" step="0.01" min="0" required>
                            </div>
                            <div class="aza-pay-modal-row" style="margin-bottom:0;">
                                <label>Installment</label>
                                <input type="number" name="monthly_installment" class="form-control input-sm" step="0.01" min="0" value="0">
                            </div>
                        <?php elseif ($section === 'bulk_recovery'): ?>
                            <div class="aza-pay-modal-row">
                                <label>Batch Ref</label>
                                <input type="text" name="batch_reference" class="form-control input-sm" placeholder="Auto">
                            </div>
                            <div class="aza-pay-modal-row">
                                <label>Pay Period</label>
                                <input type="month" name="pay_period" class="form-control input-sm" value="<?= esc(date('Y-m'), 'attr') ?>">
                            </div>
                            <div class="aza-pay-modal-row">
                                <label>Type</label>
                                <select name="recovery_type" class="form-control input-sm">
                                    <option value="deduction">Deduction</option>
                                    <option value="allowance">Allowance</option>
                                </select>
                            </div>
                            <div class="aza-pay-modal-row" style="margin-bottom:0;">
                                <label>Total Amount *</label>
                                <input type="number" name="total_amount" class="form-control input-sm" step="0.01" min="0" required>
                            </div>
                        <?php elseif ($section === 'status_changes'): ?>
                            <div class="aza-pay-modal-row">
                                <label>Change Type</label>
                                <select name="change_type" class="form-control input-sm">
                                    <option value="new_hire">New Hire</option>
                                    <option value="reinstate">Reinstate</option>
                                    <option value="suspension">Suspension</option>
                                    <option value="termination">Termination</option>
                                </select>
                            </div>
                            <div class="aza-pay-modal-row">
                                <label>Effective Date</label>
                                <input type="date" name="effective_date" class="form-control input-sm" value="<?= esc(date('Y-m-d'), 'attr') ?>">
                            </div>
                            <div class="aza-pay-modal-row" style="margin-bottom:0;">
                                <label>Reason</label>
                                <input type="text" name="reason" class="form-control input-sm">
                            </div>
                        <?php elseif ($section === 'particular_changes'): ?>
                            <div class="aza-pay-modal-row">
                                <label>Category</label>
                                <select name="change_category" class="form-control input-sm">
                                    <option value="general_info">General Information</option>
                                    <option value="document">Document</option>
                                    <option value="duty_station">Duty Station</option>
                                    <option value="salary_change">Salary Change</option>
                                </select>
                            </div>
                            <div class="aza-pay-modal-row">
                                <label>Old Value</label>
                                <input type="text" name="old_value" class="form-control input-sm">
                            </div>
                            <div class="aza-pay-modal-row">
                                <label>New Value *</label>
                                <input type="text" name="new_value" class="form-control input-sm" required>
                            </div>
                            <div class="aza-pay-modal-row" style="margin-bottom:0;">
                                <label>Effective Date</label>
                                <input type="date" name="effective_date" class="form-control input-sm" value="<?= esc(date('Y-m-d'), 'attr') ?>">
                            </div>
                        <?php elseif ($section === 'departments'): ?>
                            <div class="aza-pay-modal-row">
                                <label>Code</label>
                                <input type="text" name="code" class="form-control input-sm" placeholder="FIN">
                            </div>
                            <div class="aza-pay-modal-row" style="margin-bottom:0;">
                                <label>Department Name *</label>
                                <input type="text" name="name" class="form-control input-sm" required>
                            </div>
                        <?php elseif ($section === 'designations'): ?>
                            <div class="aza-pay-modal-row">
                                <label>Designation Title *</label>
                                <input type="text" name="title" class="form-control input-sm" required>
                            </div>
                            <div class="aza-pay-modal-row">
                                <label>Grade</label>
                                <input type="text" name="grade" class="form-control input-sm">
                            </div>
                            <div class="aza-pay-modal-row" style="margin-bottom:0;">
                                <label>Description</label>
                                <input type="text" name="description" class="form-control input-sm">
                            </div>
                        <?php elseif ($section === 'banks'): ?>
                            <div class="aza-pay-modal-row">
                                <label>Bank Name *</label>
                                <input type="text" name="bank_name" class="form-control input-sm" placeholder="e.g. CRDB Bank / NMB Bank" required>
                            </div>
                            <div class="aza-pay-modal-row">
                                <label>Bank Code</label>
                                <input type="text" name="bank_code" class="form-control input-sm">
                            </div>
                            <div class="aza-pay-modal-row">
                                <label>SWIFT Code</label>
                                <input type="text" name="swift_code" class="form-control input-sm">
                            </div>
                            <div class="aza-pay-modal-row" style="margin-bottom:0;">
                                <label>Branch</label>
                                <input type="text" name="branch_name" class="form-control input-sm">
                            </div>
                        <?php endif; ?>
                    </div>
                    <div class="modal-footer" style="display:flex; justify-content:flex-start; gap:8px;">
                        <button type="submit" class="btn btn-primary btn-sm">Save</button>
                        <button type="button" class="btn btn-default btn-sm" data-dismiss="modal">Discard</button>
                    </div>
                <?= form_close() ?>
            </div>
        </div>
    </div>
<?php endif; ?>

<?= view('partial/footer') ?>
