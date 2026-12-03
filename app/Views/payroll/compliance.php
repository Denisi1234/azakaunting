<?php
/**
 * @var string                          $section
 * @var list<array<string, mixed>>      $rows
 * @var list<array<string, mixed>>|null $coa_accounts
 * @var string                          $currencySymbol
 * @var string|null                     $success
 * @var string|null                     $error
 */

use App\Libraries\AzaIcons;

$sectionMeta = [
    'compliance' => ['title' => 'Compliance (SDL / WCF / NSSF)', 'parent' => 'Reporting', 'parentUrl' => 'payroll/report'],
    'paye'       => ['title' => 'PAYE Tax Brackets', 'parent' => 'Reporting', 'parentUrl' => 'payroll/report'],
    'health'     => ['title' => 'Health Insurance (NHIF)', 'parent' => 'Reporting', 'parentUrl' => 'payroll/report'],
    'returns'    => ['title' => 'Statutory Payroll Returns', 'parent' => 'Reporting', 'parentUrl' => 'payroll/report'],
    'accounting' => ['title' => 'Accounting Settings', 'parent' => 'Configuration', 'parentUrl' => 'payroll/salaryStructures'],
];
$meta       = $sectionMeta[$section] ?? $sectionMeta['compliance'];
$sectionNav = [
    'compliance' => ['label' => 'Compliance (SDL / WCF / NSSF)', 'url' => 'payroll/compliance'],
    'paye'       => ['label' => 'PAYE Brackets', 'url' => 'payroll/paye'],
    'health'     => ['label' => 'Health Insurance', 'url' => 'payroll/healthInsurance'],
    'returns'    => ['label' => 'Payroll Returns', 'url' => 'payroll/returns'],
    'accounting' => ['label' => 'Accounting Settings', 'url' => 'payroll/accountingSettings'],
];
?>

<?= view('partial/header') ?>

<div
    class="aza-pay-shell aza-fullbleed"
    id="aza-pay-shell"
    data-view-key="aza_pay_compliance_view"
    data-view-mode="list"
>
    <div class="aza-pay-cp print_hide">
        <div class="aza-pay-cp-left">
            <?php if ($section !== 'accounting'): ?>
                <button type="button" class="btn btn-primary btn-sm" data-toggle="modal" data-target="#payrollAddModal">New</button>
            <?php endif; ?>
            <button type="button" class="btn btn-default btn-sm aza-pay-d-only" data-toggle="modal" data-target="#azaNewPayRunModal">Pay Run</button>
            <div class="aza-sales-breadcrumb">
                <a href="<?= site_url($meta['parentUrl']) ?>" class="aza-sales-breadcrumb-parent"><?= esc($meta['parent']) ?></a>
                <span class="aza-sales-breadcrumb-curr"><?= esc($meta['title']) ?></span>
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

    <!-- Clean Section Pills -->
    <div class="aza-acc-filter-bar print_hide" role="navigation" aria-label="Payroll compliance sections">
        <?php foreach ($sectionNav as $sKey => $sItem): ?>
            <a href="<?= site_url($sItem['url']) ?>" class="aza-acc-chip<?= $section === $sKey ? ' is-active' : '' ?>">
                <span><?= esc($sItem['label']) ?></span>
            </a>
        <?php endforeach; ?>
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

    <?php if ($rows === []): ?>
        <div class="aza-pay-empty">
            <h2>No <?= esc($meta['title']) ?> Configured.</h2>
            <p>Add rules or records for <?= esc(strtolower($meta['title'])) ?> to keep statutory payroll calculations accurate.</p>
            <?php if ($section !== 'accounting'): ?>
                <button type="button" class="btn btn-default btn-sm" data-toggle="modal" data-target="#payrollAddModal">Add Record</button>
            <?php endif; ?>
        </div>
    <?php else: ?>
        <div class="aza-pay-table-wrap">
            <table class="aza-pay-table">
                <?php if ($section === 'compliance'): ?>
                    <thead>
                        <tr>
                            <th>Code</th>
                            <th>Statutory Fund / Levy</th>
                            <th class="is-num">Employee %</th>
                            <th class="is-num">Employer %</th>
                            <th>Notes</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($rows as $r): ?>
                            <tr data-pay-search="<?= esc(strtolower($r['code'] . ' ' . $r['name'] . ' ' . ($r['notes'] ?? '')), 'attr') ?>">
                                <td><span class="aza-pay-ref-link"><?= esc($r['code']) ?></span></td>
                                <td><strong><?= esc($r['name']) ?></strong></td>
                                <td class="is-num"><?= esc((string) $r['employee_rate_pct']) ?>%</td>
                                <td class="is-num"><?= esc((string) $r['employer_rate_pct']) ?>%</td>
                                <td class="text-muted"><?= esc($r['notes'] ?: '—') ?></td>
                                <td><span class="aza-pay-pill is-done">Active</span></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                <?php elseif ($section === 'paye'): ?>
                    <thead>
                        <tr>
                            <th class="is-num">Min Income</th>
                            <th class="is-num">Max Income</th>
                            <th class="is-num">Fixed Tax</th>
                            <th class="is-num">Rate %</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($rows as $r): ?>
                            <tr data-pay-search="<?= esc(strtolower($r['min_income'] . ' ' . ($r['max_income'] ?? 'above') . ' ' . $r['rate_pct']), 'attr') ?>">
                                <td class="is-num"><?= esc(to_currency($r['min_income'])) ?></td>
                                <td class="is-num"><?= $r['max_income'] !== null ? esc(to_currency($r['max_income'])) : 'Above' ?></td>
                                <td class="is-num"><?= esc(to_currency($r['fixed_amount'])) ?></td>
                                <td class="is-num"><strong><?= esc((string) $r['rate_pct']) ?>%</strong></td>
                                <td><span class="aza-pay-pill is-done">Active</span></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                <?php elseif ($section === 'health'): ?>
                    <thead>
                        <tr>
                            <th>Health Scheme</th>
                            <th class="is-num">Employee %</th>
                            <th class="is-num">Employer %</th>
                            <th class="is-num">Fixed Amount</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($rows as $r): ?>
                            <tr data-pay-search="<?= esc(strtolower($r['scheme_name']), 'attr') ?>">
                                <td><strong><?= esc($r['scheme_name']) ?></strong></td>
                                <td class="is-num"><?= esc((string) $r['employee_rate_pct']) ?>%</td>
                                <td class="is-num"><?= esc((string) $r['employer_rate_pct']) ?>%</td>
                                <td class="is-num"><?= esc(to_currency($r['fixed_amount'])) ?></td>
                                <td><span class="aza-pay-pill is-done">Active</span></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                <?php elseif ($section === 'returns'): ?>
                    <thead>
                        <tr>
                            <th>Return Type</th>
                            <th>Pay Period</th>
                            <th class="is-num">Total Amount</th>
                            <th>Reference #</th>
                            <th>Status</th>
                            <th>Filed At</th>
                            <th class="is-num print_hide">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($rows as $r): ?>
                            <tr data-pay-search="<?= esc(strtolower($r['return_type'] . ' ' . $r['pay_period'] . ' ' . ($r['reference_no'] ?? '') . ' ' . $r['status']), 'attr') ?>">
                                <td><span class="aza-pay-pill is-ready"><?= esc($r['return_type']) ?></span></td>
                                <td><strong><?= esc($r['pay_period']) ?></strong></td>
                                <td class="is-num"><strong><?= esc(to_currency($r['total_amount'])) ?></strong></td>
                                <td class="text-muted"><?= esc($r['reference_no'] ?: '—') ?></td>
                                <td><span class="aza-pay-pill <?= $r['status'] === 'filed' ? 'is-done' : 'is-draft' ?>"><?= esc(ucfirst($r['status'])) ?></span></td>
                                <td class="text-muted"><?= esc($r['filed_at'] ?: '—') ?></td>
                                <td class="is-num print_hide">
                                    <?php if ($r['status'] !== 'filed'): ?>
                                        <?= form_open('payroll/fileReturn', ['style' => 'display:inline;']) ?>
                                            <?= form_hidden('return_id', (string) $r['return_id']) ?>
                                            <button type="submit" class="btn btn-primary btn-xs">Mark Filed</button>
                                        <?= form_close() ?>
                                    <?php else: ?>
                                        <span class="text-muted">—</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                <?php elseif ($section === 'accounting'): ?>
                    <thead>
                        <tr>
                            <th>Payroll Resource</th>
                            <th>Default GL Account</th>
                            <th class="is-num print_hide">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($rows as $rs): ?>
                            <?php $formId = 'pay_acc_' . $rs['setting_id']; ?>
                            <tr data-pay-search="<?= esc(strtolower($rs['resource_label'] . ' ' . $rs['resource_key']), 'attr') ?>">
                                <td>
                                    <strong><?= esc($rs['resource_label']) ?></strong>
                                    <div class="small text-muted"><?= esc($rs['resource_key']) ?></div>
                                </td>
                                <td>
                                    <?= form_open('payroll/saveAccountingSetting', ['id' => $formId, 'style' => 'margin:0;']) ?>
                                        <?= form_hidden('setting_id', (string) $rs['setting_id']) ?>
                                        <select name="default_account_id" class="form-control input-sm">
                                            <option value="0">-- Not Mapped --</option>
                                            <?php foreach ($coa_accounts ?? [] as $acc): ?>
                                                <option value="<?= (int) $acc['account_id'] ?>" <?= (int) ($rs['default_account_id'] ?? 0) === (int) $acc['account_id'] ? 'selected' : '' ?>>
                                                    <?= esc($acc['account_code'] . ' - ' . $acc['account_name']) ?>
                                                </option>
                                            <?php endforeach; ?>
                                        </select>
                                    <?= form_close() ?>
                                </td>
                                <td class="is-num print_hide">
                                    <button type="submit" form="<?= esc($formId, 'attr') ?>" class="btn btn-primary btn-xs">Save</button>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                <?php endif; ?>
            </table>
        </div>

        <div class="aza-pay-kanban">
            <?php foreach ($rows as $r): ?>
                <div class="aza-pay-card" data-pay-search="<?= esc(strtolower(implode(' ', array_map('strval', array_filter($r, 'is_scalar')))), 'attr') ?>">
                    <?php if ($section === 'compliance'): ?>
                        <div class="aza-pay-card-row">
                            <span class="aza-pay-card-title"><?= esc($r['code']) ?> &middot; <?= esc($r['name']) ?></span>
                            <span class="aza-pay-pill is-done">Active</span>
                        </div>
                        <div class="aza-pay-card-row">
                            <span class="aza-pay-card-meta">Emp: <?= esc((string) $r['employee_rate_pct']) ?>% &middot; Employer: <?= esc((string) $r['employer_rate_pct']) ?>%</span>
                        </div>
                    <?php elseif ($section === 'paye'): ?>
                        <div class="aza-pay-card-row">
                            <span class="aza-pay-card-title"><?= esc(to_currency($r['min_income'])) ?> &ndash; <?= $r['max_income'] !== null ? esc(to_currency($r['max_income'])) : 'Above' ?></span>
                            <span class="aza-pay-card-amount"><?= esc((string) $r['rate_pct']) ?>%</span>
                        </div>
                        <div class="aza-pay-card-meta">Fixed Tax: <?= esc(to_currency($r['fixed_amount'])) ?></div>
                    <?php elseif ($section === 'health'): ?>
                        <div class="aza-pay-card-row">
                            <span class="aza-pay-card-title"><?= esc($r['scheme_name']) ?></span>
                            <span class="aza-pay-pill is-done">Active</span>
                        </div>
                        <div class="aza-pay-card-meta">Emp: <?= esc((string) $r['employee_rate_pct']) ?>% &middot; Employer: <?= esc((string) $r['employer_rate_pct']) ?>%</div>
                    <?php elseif ($section === 'returns'): ?>
                        <div class="aza-pay-card-row">
                            <span class="aza-pay-card-title"><?= esc($r['return_type']) ?> &middot; <?= esc($r['pay_period']) ?></span>
                            <span class="aza-pay-card-amount"><?= esc(to_currency($r['total_amount'])) ?></span>
                        </div>
                        <div class="aza-pay-card-row">
                            <span class="aza-pay-card-meta">Ref: <?= esc($r['reference_no'] ?: '—') ?></span>
                            <span class="aza-pay-pill <?= $r['status'] === 'filed' ? 'is-done' : 'is-draft' ?>"><?= esc(ucfirst($r['status'])) ?></span>
                        </div>
                    <?php elseif ($section === 'accounting'): ?>
                        <div class="aza-pay-card-row">
                            <span class="aza-pay-card-title"><?= esc($r['resource_label']) ?></span>
                        </div>
                        <div class="aza-pay-card-meta"><?= esc($r['resource_key']) ?></div>
                    <?php endif; ?>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>

<?php if ($section !== 'accounting'): ?>
    <?php
    $postUrl = match ($section) {
        'compliance' => 'payroll/saveCompliance',
        'paye'       => 'payroll/savePaye',
        'health'     => 'payroll/saveHealthScheme',
        'returns'    => 'payroll/saveReturn',
        default      => 'payroll/saveCompliance',
    };
    ?>
    <div class="modal fade aza-pay-modal" id="payrollAddModal" tabindex="-1" role="dialog">
        <div class="modal-dialog" role="document">
            <div class="modal-content">
                <?= form_open($postUrl) ?>
                    <div class="modal-header">
                        <button type="button" class="close" data-dismiss="modal">&times;</button>
                        <h4 class="modal-title">Add <?= esc($meta['title']) ?></h4>
                    </div>
                    <div class="modal-body" style="padding:18px 22px;">
                        <?php if ($section === 'compliance'): ?>
                            <div class="aza-pay-modal-row">
                                <label>Code *</label>
                                <input type="text" name="code" class="form-control input-sm" placeholder="SDL / WCF / NSSF" required>
                            </div>
                            <div class="aza-pay-modal-row">
                                <label>Name *</label>
                                <input type="text" name="name" class="form-control input-sm" required>
                            </div>
                            <div class="aza-pay-modal-row">
                                <label>Employee %</label>
                                <input type="number" name="employee_rate_pct" class="form-control input-sm" step="0.01" min="0" value="0">
                            </div>
                            <div class="aza-pay-modal-row">
                                <label>Employer %</label>
                                <input type="number" name="employer_rate_pct" class="form-control input-sm" step="0.01" min="0" value="0">
                            </div>
                            <div class="aza-pay-modal-row" style="margin-bottom:0;">
                                <label>Notes</label>
                                <input type="text" name="notes" class="form-control input-sm">
                            </div>
                        <?php elseif ($section === 'paye'): ?>
                            <div class="aza-pay-modal-row">
                                <label>Min Income *</label>
                                <input type="number" name="min_income" class="form-control input-sm" step="0.01" min="0" required>
                            </div>
                            <div class="aza-pay-modal-row">
                                <label>Max Income</label>
                                <input type="number" name="max_income" class="form-control input-sm" step="0.01" min="0" placeholder="Leave blank for Above">
                            </div>
                            <div class="aza-pay-modal-row">
                                <label>Fixed Tax</label>
                                <input type="number" name="fixed_amount" class="form-control input-sm" step="0.01" min="0" value="0">
                            </div>
                            <div class="aza-pay-modal-row" style="margin-bottom:0;">
                                <label>Rate % *</label>
                                <input type="number" name="rate_pct" class="form-control input-sm" step="0.01" min="0" required>
                            </div>
                        <?php elseif ($section === 'health'): ?>
                            <div class="aza-pay-modal-row">
                                <label>Scheme Name *</label>
                                <input type="text" name="scheme_name" class="form-control input-sm" placeholder="e.g. NHIF" required>
                            </div>
                            <div class="aza-pay-modal-row">
                                <label>Employee %</label>
                                <input type="number" name="employee_rate_pct" class="form-control input-sm" step="0.01" min="0" value="3">
                            </div>
                            <div class="aza-pay-modal-row">
                                <label>Employer %</label>
                                <input type="number" name="employer_rate_pct" class="form-control input-sm" step="0.01" min="0" value="3">
                            </div>
                            <div class="aza-pay-modal-row" style="margin-bottom:0;">
                                <label>Fixed Amount</label>
                                <input type="number" name="fixed_amount" class="form-control input-sm" step="0.01" min="0" value="0">
                            </div>
                        <?php elseif ($section === 'returns'): ?>
                            <div class="aza-pay-modal-row">
                                <label>Return Type *</label>
                                <select name="return_type" class="form-control input-sm">
                                    <option value="PAYE">PAYE</option>
                                    <option value="NSSF">NSSF</option>
                                    <option value="NHIF">NHIF</option>
                                    <option value="SDL">SDL</option>
                                    <option value="WCF">WCF</option>
                                    <option value="BANK">BANK</option>
                                </select>
                            </div>
                            <div class="aza-pay-modal-row">
                                <label>Pay Period *</label>
                                <input type="month" name="pay_period" class="form-control input-sm" value="<?= esc(date('Y-m'), 'attr') ?>" required>
                            </div>
                            <div class="aza-pay-modal-row">
                                <label>Total Amount *</label>
                                <input type="number" name="total_amount" class="form-control input-sm" step="0.01" min="0" required>
                            </div>
                            <div class="aza-pay-modal-row" style="margin-bottom:0;">
                                <label>Reference #</label>
                                <input type="text" name="reference_no" class="form-control input-sm">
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

<?= view('payroll/_new_pay_run_modal') ?>
<?= view('partial/footer') ?>
