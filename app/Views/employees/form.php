<?php
/**
 * @var string                    $controller_name
 * @var bool                      $isNew
 * @var object                    $person_info
 * @var int                       $employee_id
 * @var array<string, mixed>|null $normalized
 * @var bool                      $show_hr_info
 * @var array<int, object>        $all_modules
 * @var array<int, object>        $all_subpermissions
 * @var array<string, mixed>      $role_presets
 * @var string                    $selected_role
 * @var array<string, mixed>      $lookups
 * @var array<string, mixed>      $activity
 * @var array<string, string>     $languages
 * @var string                    $currentLanguageKey
 * @var string                    $currencySymbol
 * @var bool                      $canDelete
 * @var string|null               $success
 * @var string|null               $error
 */

use App\Libraries\AzaIcons;

$personId      = $isNew ? NEW_ENTRY : (int) ($person_info->person_id ?? NEW_ENTRY);
$isDeleted     = ! $isNew && ((int) ($person_info->deleted ?? 0) === 1);
$fullName      = $isNew ? 'New Employee' : (string) ($normalized['full_name'] ?? ('Employee #' . $personId));
$reference     = $isNew ? (string) ($lookups['suggested_employee_number'] ?? 'New Staff') : (string) ($normalized['reference'] ?? ('EMP/' . $personId));
$initials      = $isNew ? 'EM' : (string) ($normalized['initials'] ?? 'EM');
$avatarTone    = $isNew ? 'amber' : (string) ($normalized['avatar_tone'] ?? 'amber');
$statusKey     = $isNew ? 'active' : (string) ($normalized['status_key'] ?? 'active');
$hasLoginAcc   = $isNew ? true : ! empty($normalized['has_login_account']);
$payslipCount  = (int) ($activity['payslip_count'] ?? 0);
$totalNetPaid  = (float) ($activity['total_net_paid'] ?? 0.0);
$timeclocks    = (int) ($activity['timeclock_count'] ?? 0);
$basicSalary   = (float) ($activity['salary_structure']['basic_salary'] ?? 0.0);
$payslips      = is_array($activity['payslips'] ?? null) ? $activity['payslips'] : [];
$statusChanges = is_array($activity['status_changes'] ?? null) ? $activity['status_changes'] : [];
$deptOptions   = is_array($lookups['departments'] ?? null) ? $lookups['departments'] : [];
$desigOptions  = is_array($lookups['designations'] ?? null) ? $lookups['designations'] : [];
$suggestedNo   = (string) ($lookups['suggested_employee_number'] ?? '');
$fmtMoney      = static fn (float $v): string => ($currencySymbol !== '' ? $currencySymbol . ' ' : '') . number_format($v, 2);

$stages = [
    'active'     => 'Active',
    'suspended'  => 'Suspended',
    'terminated' => 'Terminated',
];
if ($isDeleted) {
    $stages['archived'] = 'Archived';
}

$empNumberVal = $isNew ? $suggestedNo : (string) ($person_info->employee_number ?? '');
$hireDateVal  = $isNew ? date('Y-m-d') : (string) ($person_info->hire_date ?? '');
$empTypeVal   = $isNew ? 'full_time' : (string) ($person_info->employment_type ?? '');
$empStatusVal = strtolower((string) ($person_info->employment_status ?? 'active'));

$subPermsByModule = [];

foreach ($all_subpermissions as $perm) {
    $modId = (string) ($perm->module_id ?? '');
    if ($modId !== '') {
        $subPermsByModule[$modId][] = $perm;
    }
}
?>

<?= view('partial/header') ?>

<div class="aza-cust-shell aza-fullbleed" id="aza-cust-shell">
    <!-- Control Panel -->
    <div class="aza-cust-cp print_hide">
        <div class="aza-cust-cp-left">
            <a href="<?= site_url('employees/view/-1') ?>" class="btn btn-sm aza-sales-btn-outline-primary">New</a>
            <div class="aza-sales-breadcrumb">
                <a href="<?= site_url('employees') ?>" class="aza-sales-breadcrumb-parent">Employees</a>
                <span class="aza-sales-breadcrumb-curr"><?= esc($fullName) ?></span>
            </div>
        </div>

        <?php if (! $isNew): ?>
            <div class="aza-smart-strip aza-cust-d-only">
                <a href="<?= site_url('payroll/salaryStructures/view/' . $personId) ?>" class="aza-smart-btn">
                    <?= AzaIcons::ui('banknote', 17) ?>
                    <div><strong><?= esc($fmtMoney($basicSalary)) ?></strong><span>Salary Structure</span></div>
                </a>
                <a href="<?= site_url('payroll/payslips') ?>" class="aza-smart-btn">
                    <?= AzaIcons::ui('file-text', 17) ?>
                    <div><strong><?= $payslipCount ?> Payslips</strong><span><?= esc($fmtMoney($totalNetPaid)) ?></span></div>
                </a>
                <a href="<?= site_url('timeclocks') ?>" class="aza-smart-btn">
                    <?= AzaIcons::ui('clock', 17) ?>
                    <div><strong><?= $timeclocks ?></strong><span>Timeclocks</span></div>
                </a>
                <a href="<?= site_url('employees/print/' . $personId) ?>" class="aza-smart-btn">
                    <?= AzaIcons::ui('printer', 17) ?>
                    <div><strong>Dossier</strong><span>Print / Document</span></div>
                </a>
                <a href="<?= site_url('employees/pdf/' . $personId) ?>" target="_blank" class="aza-smart-btn">
                    <?= AzaIcons::ui('download', 17) ?>
                    <div><strong>PDF</strong><span>Download</span></div>
                </a>
            </div>
        <?php endif; ?>

        <div class="aza-cust-cp-right">
            <a href="<?= site_url('employees') ?>" class="btn btn-default btn-sm aza-cust-d-only">Back to Employees</a>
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
            <?= form_open(
                "employees/save/{$personId}",
                [
                    'id'                  => 'aza-employee-form',
                    'data-is-new'         => $isNew ? '1' : '0',
                    'data-selected-role'  => (string) $selected_role,
                    'data-role-presets'   => json_encode($role_presets, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP),
                    'data-check-username' => site_url('employees/checkUsername/' . $personId),
                    'novalidate'          => 'novalidate',
                ],
            ) ?>
                <div class="aza-doc-statusbar print_hide">
                    <div class="aza-doc-actions">
                        <button type="submit" id="aza-emp-save-btn" class="btn btn-primary btn-sm">
                            <?= $isNew ? 'Create Employee' : 'Save Changes' ?>
                        </button>

                        <?php if (! $isNew): ?>
                            <?php if ($isDeleted): ?>
                                <button
                                    type="button"
                                    id="aza-cust-single-restore"
                                    class="btn btn-default btn-sm"
                                    data-single-id="<?= $personId ?>"
                                    data-url="<?= site_url('employees/restore') ?>"
                                    data-confirm="<?= esc(lang('Employees.confirm_restore'), 'attr') ?>"
                                >Restore</button>
                            <?php elseif ($canDelete): ?>
                                <button
                                    type="button"
                                    id="aza-cust-single-delete"
                                    class="btn btn-default btn-sm"
                                    style="color:#b91c1c;"
                                    data-single-id="<?= $personId ?>"
                                    data-url="<?= site_url('employees/delete') ?>"
                                    data-confirm="<?= esc(lang('Employees.confirm_delete'), 'attr') ?>"
                                    data-redirect="<?= site_url('employees') ?>"
                                >Archive</button>
                            <?php endif; ?>
                        <?php else: ?>
                            <a href="<?= site_url('employees') ?>" class="btn btn-default btn-sm">Discard</a>
                        <?php endif; ?>
                    </div>

                    <div class="aza-stage-pipeline" aria-label="Employment status">
                        <?php foreach ($stages as $sKey => $sLabel): ?>
                            <span
                                class="aza-stage-step<?= $statusKey === $sKey ? ' is-active' : '' ?>"
                                <?php if ($show_hr_info && $sKey !== 'archived'): ?>
                                    data-emp-stage="<?= esc($sKey, 'attr') ?>"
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
                    <div id="aza-emp-form-alert" class="alert alert-danger" style="display:none; margin-bottom:14px;"></div>

                    <!-- Hero Identity Header -->
                    <div class="aza-cust-sheet-head">
                        <div class="aza-cust-sheet-title-wrap">
                            <div class="aza-doc-overline">
                                <?= $isNew ? 'Employee Onboarding &middot; Next ID: ' . esc($reference) : 'Employee Profile &middot; ' . esc($reference) ?>
                            </div>

                            <div class="aza-cust-name-inputs">
                                <input
                                    type="text"
                                    name="first_name"
                                    id="aza-cust-first-name"
                                    class="aza-cust-title-input"
                                    value="<?= esc((string) ($person_info->first_name ?? ''), 'attr') ?>"
                                    placeholder="<?= esc(lang('Common.first_name'), 'attr') ?> *"
                                    required
                                >
                                <input
                                    type="text"
                                    name="last_name"
                                    id="aza-cust-last-name"
                                    class="aza-cust-title-input"
                                    value="<?= esc((string) ($person_info->last_name ?? ''), 'attr') ?>"
                                    placeholder="<?= esc(lang('Common.last_name'), 'attr') ?> *"
                                    required
                                >
                            </div>

                            <?php if ($show_hr_info): ?>
                                <div class="aza-cust-name-inputs" style="margin-top:8px;">
                                    <input
                                        type="text"
                                        name="job_title"
                                        id="aza-emp-job-title"
                                        list="aza-emp-designations-list"
                                        class="aza-cust-company-input"
                                        value="<?= esc((string) ($person_info->job_title ?? ''), 'attr') ?>"
                                        placeholder="Job Position (e.g. Sales Cashier, Accountant)"
                                    >
                                    <input
                                        type="text"
                                        name="department"
                                        id="aza-emp-department"
                                        list="aza-emp-departments-list"
                                        class="aza-cust-company-input"
                                        value="<?= esc((string) ($person_info->department ?? ''), 'attr') ?>"
                                        placeholder="Department (e.g. Sales, Operations)"
                                    >
                                </div>
                                <datalist id="aza-emp-designations-list">
                                    <?php foreach ($desigOptions as $desig): ?>
                                        <option value="<?= esc($desig, 'attr') ?>">
                                    <?php endforeach; ?>
                                </datalist>
                                <datalist id="aza-emp-departments-list">
                                    <?php foreach ($deptOptions as $deptOpt): ?>
                                        <option value="<?= esc($deptOpt, 'attr') ?>">
                                    <?php endforeach; ?>
                                </datalist>
                            <?php endif; ?>
                        </div>

                        <div
                            class="aza-cust-avatar is-lg is-<?= esc($avatarTone, 'attr') ?>"
                            id="aza-cust-avatar-preview"
                            data-default-initials="EM"
                        >
                            <?= esc($initials) ?>
                        </div>
                    </div>

                    <!-- Onboarding & Management Notebook Tabs -->
                    <ul class="nav nav-tabs" role="tablist" id="aza-emp-tabs">
                        <li role="presentation" class="active">
                            <a href="#tab-emp-onboarding" role="tab" data-toggle="tab">Work, Login &amp; Role</a>
                        </li>
                        <li role="presentation">
                            <a href="#tab-emp-permissions" role="tab" data-toggle="tab">Module Permissions</a>
                        </li>
                        <li role="presentation">
                            <a href="#tab-emp-personal" role="tab" data-toggle="tab">Personal, Address &amp; Activity</a>
                        </li>
                    </ul>

                    <div class="tab-content">
                        <!-- TAB 1: Work Details, Login Onboarding & Role Selection -->
                        <div role="tabpanel" class="tab-pane active" id="tab-emp-onboarding">
                            <div class="aza-doc-fields" style="margin-top:14px;">
                                <div class="aza-doc-field">
                                    <label for="aza-emp-phone">Work Phone</label>
                                    <input
                                        type="text"
                                        name="phone_number"
                                        id="aza-emp-phone"
                                        class="form-control input-sm"
                                        value="<?= esc((string) ($person_info->phone_number ?? ''), 'attr') ?>"
                                        placeholder="+255 7XX XXX XXX"
                                    >
                                </div>

                                <div class="aza-doc-field">
                                    <label for="aza-emp-email">Work Email</label>
                                    <input
                                        type="email"
                                        name="email"
                                        id="aza-emp-email"
                                        class="form-control input-sm"
                                        value="<?= esc((string) ($person_info->email ?? ''), 'attr') ?>"
                                        placeholder="employee@company.com"
                                    >
                                </div>

                                <?php if ($show_hr_info): ?>
                                    <div class="aza-doc-field">
                                        <label for="aza-emp-number"><?= esc(lang('Employees.employee_number')) ?></label>
                                        <input
                                            type="text"
                                            name="employee_number"
                                            id="aza-emp-number"
                                            class="form-control input-sm"
                                            value="<?= esc($empNumberVal, 'attr') ?>"
                                            placeholder="<?= esc($suggestedNo, 'attr') ?>"
                                        >
                                    </div>

                                    <div class="aza-doc-field">
                                        <label for="aza-emp-type"><?= esc(lang('Employees.employment_type')) ?></label>
                                        <select name="employment_type" id="aza-emp-type" class="form-control input-sm">
                                            <option value="">&mdash; Select Contract Type &mdash;</option>
                                            <option value="full_time" <?= $empTypeVal === 'full_time' ? 'selected' : '' ?>><?= esc(lang('Employees.employment_full_time')) ?></option>
                                            <option value="part_time" <?= $empTypeVal === 'part_time' ? 'selected' : '' ?>><?= esc(lang('Employees.employment_part_time')) ?></option>
                                            <option value="contract" <?= $empTypeVal === 'contract' ? 'selected' : '' ?>><?= esc(lang('Employees.employment_contract')) ?></option>
                                            <option value="intern" <?= $empTypeVal === 'intern' ? 'selected' : '' ?>><?= esc(lang('Employees.employment_intern')) ?></option>
                                            <option value="temporary" <?= $empTypeVal === 'temporary' ? 'selected' : '' ?>><?= esc(lang('Employees.employment_temporary')) ?></option>
                                        </select>
                                    </div>

                                    <div class="aza-doc-field">
                                        <label for="aza-emp-hire-date"><?= esc(lang('Employees.hire_date')) ?></label>
                                        <input
                                            type="date"
                                            name="hire_date"
                                            id="aza-emp-hire-date"
                                            class="form-control input-sm"
                                            value="<?= esc($hireDateVal, 'attr') ?>"
                                        >
                                    </div>

                                    <div class="aza-doc-field">
                                        <label for="aza-emp-hourly-rate"><?= esc(lang('Employees.hourly_rate')) ?></label>
                                        <input
                                            type="number"
                                            step="0.01"
                                            min="0"
                                            name="hourly_rate"
                                            id="aza-emp-hourly-rate"
                                            class="form-control input-sm"
                                            value="<?= esc((string) ($person_info->hourly_rate ?? ''), 'attr') ?>"
                                            placeholder="0.00"
                                        >
                                    </div>

                                    <div class="aza-doc-field">
                                        <label for="aza-emp-status">Employment Status</label>
                                        <select name="employment_status" id="aza-emp-status" class="form-control input-sm">
                                            <option value="active" <?= $empStatusVal === 'active' || $empStatusVal === '' ? 'selected' : '' ?>>Active</option>
                                            <option value="suspended" <?= $empStatusVal === 'suspended' ? 'selected' : '' ?>>Suspended</option>
                                            <option value="terminated" <?= $empStatusVal === 'terminated' ? 'selected' : '' ?>>Terminated</option>
                                        </select>
                                    </div>
                                <?php endif; ?>
                            </div>

                            <!-- Login Credentials Section -->
                            <div class="aza-emp-section-title">
                                <span><?= AzaIcons::ui('key', 14) ?> System Login &amp; Onboarding Account</span>
                                <label style="font-weight:500; font-size:12.5px; text-transform:none; letter-spacing:0; margin:0; display:inline-flex; align-items:center; gap:6px; cursor:pointer;">
                                    <input type="hidden" name="has_login_account" value="0">
                                    <input type="checkbox" name="has_login_account" id="aza-emp-has-login" value="1" <?= $hasLoginAcc ? 'checked' : '' ?>>
                                    <span>Grant POS / Backoffice Login</span>
                                </label>
                            </div>

                            <div class="aza-doc-fields" id="aza-emp-login-fields" style="<?= $hasLoginAcc ? '' : 'opacity:0.55;' ?>">
                                <div class="aza-doc-field">
                                    <label for="aza-emp-username">
                                        <?= esc(lang('Employees.username')) ?> <span id="aza-emp-req-user">*</span>
                                    </label>
                                    <input
                                        type="text"
                                        name="username"
                                        id="aza-emp-username"
                                        class="form-control input-sm"
                                        value="<?= esc((string) ($person_info->username ?? ''), 'attr') ?>"
                                        placeholder="min 5 characters (auto-filled from name)"
                                        autocomplete="off"
                                    >
                                    <div class="aza-emp-hint" id="aza-emp-username-status"></div>
                                </div>

                                <div class="aza-doc-field">
                                    <label for="aza-emp-language"><?= esc(lang('Employees.language')) ?></label>
                                    <select name="language" id="aza-emp-language" class="form-control input-sm">
                                        <?php foreach ($languages as $langKey => $langLabel): ?>
                                            <option value="<?= esc((string) $langKey, 'attr') ?>" <?= (string) $currentLanguageKey === (string) $langKey ? 'selected' : '' ?>>
                                                <?= esc((string) $langLabel) ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>

                                <div class="aza-doc-field">
                                    <label for="aza-emp-password">
                                        <?= esc(lang('Employees.password')) ?><?= $isNew ? ' <span id="aza-emp-req-pwd">*</span>' : '' ?>
                                    </label>
                                    <div class="aza-emp-pwd-wrap">
                                        <input
                                            type="password"
                                            name="password"
                                            id="aza-emp-password"
                                            class="form-control input-sm"
                                            placeholder="<?= $isNew ? 'Min 8 characters...' : 'Leave blank to keep current password' ?>"
                                            autocomplete="new-password"
                                        >
                                        <button type="button" class="btn btn-default btn-sm js-emp-toggle-pwd" data-target="aza-emp-password" title="Show/hide password">Show</button>
                                        <button type="button" class="btn btn-default btn-sm" id="aza-emp-gen-pwd" title="Generate random 12-char password">Generate</button>
                                    </div>
                                    <div class="aza-emp-hint" id="aza-emp-pwd-status"></div>
                                </div>

                                <div class="aza-doc-field">
                                    <label for="aza-emp-repeat-password">
                                        <?= esc(lang('Employees.repeat_password')) ?><?= $isNew ? ' <span id="aza-emp-req-rep">*</span>' : '' ?>
                                    </label>
                                    <div class="aza-emp-pwd-wrap">
                                        <input
                                            type="password"
                                            name="repeat_password"
                                            id="aza-emp-repeat-password"
                                            class="form-control input-sm"
                                            placeholder="Re-enter password..."
                                            autocomplete="new-password"
                                        >
                                        <button type="button" class="btn btn-default btn-sm js-emp-toggle-pwd" data-target="aza-emp-repeat-password" title="Show/hide password">Show</button>
                                    </div>
                                    <div class="aza-emp-hint" id="aza-emp-match-status"></div>
                                </div>
                            </div>

                            <!-- Role Preset Selection -->
                            <div class="aza-emp-section-title">
                                <span><?= AzaIcons::ui('shield', 14) ?> Role &amp; Access Profile</span>
                                <a href="#tab-emp-permissions" id="aza-emp-open-custom-tab" style="font-size:12px; font-weight:600; text-transform:none; letter-spacing:0;">Customize Permissions &rarr;</a>
                            </div>

                            <input type="hidden" name="employee_role" id="aza-emp-role-input" value="<?= esc((string) $selected_role, 'attr') ?>">

                            <div class="aza-emp-role-grid">
                                <?php foreach ($role_presets as $roleCode => $preset): ?>
                                    <?php $isSel = $selected_role === $roleCode; ?>
                                    <button
                                        type="button"
                                        class="aza-emp-role-card js-emp-role-card<?= $isSel ? ' is-selected' : '' ?>"
                                        data-role-code="<?= esc((string) $roleCode, 'attr') ?>"
                                    >
                                        <div class="aza-emp-role-head">
                                            <span class="aza-emp-role-name"><?= esc((string) $preset['label']) ?></span>
                                            <span class="aza-cust-tag"><?= esc((string) $preset['badge']) ?></span>
                                        </div>
                                        <div class="aza-emp-role-desc"><?= esc((string) $preset['description']) ?></div>
                                    </button>
                                <?php endforeach; ?>

                                <button
                                    type="button"
                                    class="aza-emp-role-card js-emp-role-card<?= $selected_role === 'custom' ? ' is-selected' : '' ?>"
                                    data-role-code="custom"
                                >
                                    <div class="aza-emp-role-head">
                                        <span class="aza-emp-role-name">Custom</span>
                                        <span class="aza-cust-tag">Fine-Grained</span>
                                    </div>
                                    <div class="aza-emp-role-desc">Hand-pick individual POS &amp; backoffice modules on the Module Permissions tab.</div>
                                </button>
                            </div>

                            <div class="aza-emp-hint" id="aza-emp-role-summary" style="font-size:12.5px; color:var(--aza-ink-secondary);"></div>
                        </div>

                        <!-- TAB 2: Granular Module & Sub-Permission Matrix -->
                        <div role="tabpanel" class="tab-pane" id="tab-emp-permissions">
                            <div style="display:flex; flex-wrap:wrap; align-items:center; justify-content:space-between; gap:10px; margin:14px 0 12px;">
                                <div>
                                    <strong style="font-size:13.5px; color:var(--aza-ink);">Module Access Control</strong>
                                    <span class="text-muted" style="font-size:12.5px; margin-left:8px;">Toggle enabled modules and choose Home / Office placement.</span>
                                </div>
                                <div style="display:flex; gap:6px;">
                                    <button type="button" class="btn btn-default btn-xs" id="aza-emp-perms-all">Select All</button>
                                    <button type="button" class="btn btn-default btn-xs" id="aza-emp-perms-none">Clear All</button>
                                </div>
                            </div>

                            <div class="aza-emp-mod-grid" id="aza-emp-perm-grid">
                                <?php foreach ($all_modules as $module): ?>
                                    <?php
                                    $modId       = (string) $module->module_id;
                                    $modLabelKey = "Module.{$modId}";
                                    $modLabel    = lang($modLabelKey);
                                    if ($modLabel === $modLabelKey) {
                                        $modLabel = ucwords(str_replace('_', ' ', $modId));
                                    }
                                    $modDescKey = "Module.{$modId}_desc";
                                    $modDesc    = lang($modDescKey);
                                    if ($modDesc === $modDescKey) {
                                        $modDesc = '';
                                    }
                                    $isGranted = (int) ($module->grant ?? 0) === 1;
                                    $menuGroup = (string) ($module->menu_group ?? 'home');
                                    $subPerms  = $subPermsByModule[$modId] ?? [];
                                    ?>
                                    <div
                                        class="aza-emp-mod-card js-emp-mod-card<?= $isGranted ? ' is-enabled' : '' ?>"
                                        data-module-id="<?= esc($modId, 'attr') ?>"
                                        data-module-label="<?= esc($modLabel, 'attr') ?>"
                                    >
                                        <div class="aza-emp-mod-top">
                                            <div>
                                                <label class="aza-emp-mod-title">
                                                    <input
                                                        type="checkbox"
                                                        class="js-emp-mod-toggle"
                                                        name="grant_<?= esc($modId, 'attr') ?>"
                                                        value="<?= esc($modId, 'attr') ?>"
                                                        <?= $isGranted ? 'checked' : '' ?>
                                                    >
                                                    <span><?= esc($modLabel) ?></span>
                                                </label>
                                                <?php if ($modDesc !== ''): ?>
                                                    <div class="text-muted" style="font-size:11.5px; margin-top:2px;"><?= esc($modDesc) ?></div>
                                                <?php endif; ?>
                                            </div>

                                            <select
                                                name="menu_group_<?= esc($modId, 'attr') ?>"
                                                class="form-control input-sm js-emp-menu-group"
                                                style="width:auto; min-width:96px;"
                                                <?= $isGranted ? '' : 'disabled' ?>
                                            >
                                                <option value="home" <?= $menuGroup === 'home' ? 'selected' : '' ?>><?= esc(lang('Module.home')) ?></option>
                                                <option value="office" <?= $menuGroup === 'office' ? 'selected' : '' ?>><?= esc(lang('Module.office')) ?></option>
                                                <option value="both" <?= $menuGroup === 'both' ? 'selected' : '' ?>><?= esc(lang('Module.both')) ?></option>
                                            </select>
                                        </div>

                                        <?php if ($subPerms !== []): ?>
                                            <div class="aza-emp-mod-sub-list">
                                                <?php foreach ($subPerms as $perm): ?>
                                                    <?php
                                                    $permId   = (string) $perm->permission_id;
                                                    $parts    = explode('_', $permId, 2);
                                                    $suffix   = $parts[1] ?? $permId;
                                                    $langKey  = ucfirst($modId . '.' . $suffix);
                                                    $permName = lang($langKey);
                                                    if ($permName === $langKey) {
                                                        $permName = ucwords(str_replace('_', ' ', $suffix));
                                                    }
                                                    $subChecked = (int) ($perm->grant ?? 0) === 1;
                                                    ?>
                                                    <label class="aza-emp-sub-chip js-emp-sub-chip<?= $isGranted ? '' : ' is-disabled' ?>">
                                                        <input
                                                            type="checkbox"
                                                            class="js-emp-sub-toggle"
                                                            name="grant_<?= esc($permId, 'attr') ?>"
                                                            value="<?= esc($permId, 'attr') ?>"
                                                            <?= $subChecked ? 'checked' : '' ?>
                                                            <?= $isGranted ? '' : 'disabled' ?>
                                                        >
                                                        <input type="hidden" name="menu_group_<?= esc($permId, 'attr') ?>" value="--">
                                                        <span><?= esc($permName) ?></span>
                                                    </label>
                                                <?php endforeach; ?>
                                            </div>
                                        <?php endif; ?>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        </div>

                        <!-- TAB 3: Personal Info, Address, Emergency Contact & Activity -->
                        <div role="tabpanel" class="tab-pane" id="tab-emp-personal">
                            <div class="aza-doc-fields" style="margin-top:14px;">
                                <div class="aza-doc-field">
                                    <label for="aza-emp-gender"><?= esc(lang('Common.gender')) ?></label>
                                    <select name="gender" id="aza-emp-gender" class="form-control input-sm">
                                        <option value="" <?= ($person_info->gender === null || $person_info->gender === '') ? 'selected' : '' ?>>&mdash; Select &mdash;</option>
                                        <option value="1" <?= (string) ($person_info->gender ?? '') === '1' ? 'selected' : '' ?>><?= esc(lang('Common.gender_male')) ?></option>
                                        <option value="0" <?= (string) ($person_info->gender ?? '') === '0' ? 'selected' : '' ?>><?= esc(lang('Common.gender_female')) ?></option>
                                    </select>
                                </div>

                                <div class="aza-doc-field">
                                    <label for="aza-emp-addr1"><?= esc(lang('Common.address_1')) ?></label>
                                    <input
                                        type="text"
                                        name="address_1"
                                        id="aza-emp-addr1"
                                        class="form-control input-sm"
                                        value="<?= esc((string) ($person_info->address_1 ?? ''), 'attr') ?>"
                                    >
                                </div>

                                <div class="aza-doc-field">
                                    <label for="aza-emp-addr2"><?= esc(lang('Common.address_2')) ?></label>
                                    <input
                                        type="text"
                                        name="address_2"
                                        id="aza-emp-addr2"
                                        class="form-control input-sm"
                                        value="<?= esc((string) ($person_info->address_2 ?? ''), 'attr') ?>"
                                    >
                                </div>

                                <div class="aza-doc-field">
                                    <label for="aza-emp-city"><?= esc(lang('Common.city')) ?></label>
                                    <input
                                        type="text"
                                        name="city"
                                        id="aza-emp-city"
                                        class="form-control input-sm"
                                        value="<?= esc((string) ($person_info->city ?? ''), 'attr') ?>"
                                    >
                                </div>

                                <div class="aza-doc-field">
                                    <label for="aza-emp-state"><?= esc(lang('Common.state')) ?></label>
                                    <input
                                        type="text"
                                        name="state"
                                        id="aza-emp-state"
                                        class="form-control input-sm"
                                        value="<?= esc((string) ($person_info->state ?? ''), 'attr') ?>"
                                    >
                                </div>

                                <div class="aza-doc-field">
                                    <label for="aza-emp-zip"><?= esc(lang('Common.zip')) ?></label>
                                    <input
                                        type="text"
                                        name="zip"
                                        id="aza-emp-zip"
                                        class="form-control input-sm"
                                        value="<?= esc((string) ($person_info->zip ?? ''), 'attr') ?>"
                                    >
                                </div>

                                <div class="aza-doc-field">
                                    <label for="aza-emp-country"><?= esc(lang('Common.country')) ?></label>
                                    <input
                                        type="text"
                                        name="country"
                                        id="aza-emp-country"
                                        class="form-control input-sm"
                                        value="<?= esc((string) ($person_info->country ?? ''), 'attr') ?>"
                                    >
                                </div>

                                <?php if ($show_hr_info): ?>
                                    <div class="aza-doc-field">
                                        <label for="aza-emp-emerg-name"><?= esc(lang('Employees.emergency_contact_name')) ?></label>
                                        <input
                                            type="text"
                                            name="emergency_contact_name"
                                            id="aza-emp-emerg-name"
                                            class="form-control input-sm"
                                            value="<?= esc((string) ($person_info->emergency_contact_name ?? ''), 'attr') ?>"
                                        >
                                    </div>

                                    <div class="aza-doc-field">
                                        <label for="aza-emp-emerg-phone"><?= esc(lang('Employees.emergency_contact_phone')) ?></label>
                                        <input
                                            type="text"
                                            name="emergency_contact_phone"
                                            id="aza-emp-emerg-phone"
                                            class="form-control input-sm"
                                            value="<?= esc((string) ($person_info->emergency_contact_phone ?? ''), 'attr') ?>"
                                        >
                                    </div>

                                    <div class="aza-doc-field">
                                        <label for="aza-emp-emerg-rel"><?= esc(lang('Employees.emergency_contact_relation')) ?></label>
                                        <input
                                            type="text"
                                            name="emergency_contact_relation"
                                            id="aza-emp-emerg-rel"
                                            class="form-control input-sm"
                                            value="<?= esc((string) ($person_info->emergency_contact_relation ?? ''), 'attr') ?>"
                                            placeholder="Spouse, Parent, Sibling..."
                                        >
                                    </div>
                                <?php endif; ?>

                                <div class="aza-doc-field" style="grid-column: 1 / -1;">
                                    <label for="aza-emp-comments"><?= esc(lang('Common.comments')) ?></label>
                                    <textarea
                                        name="comments"
                                        id="aza-emp-comments"
                                        class="form-control input-sm"
                                        rows="3"
                                        placeholder="Contract notes, bank/NSSF reference, or onboarding notes..."
                                    ><?= esc((string) ($person_info->comments ?? '')) ?></textarea>
                                </div>
                            </div>

                            <?php if (! $isNew): ?>
                                <div class="aza-cust-stats-grid" style="margin-top:16px;">
                                    <div class="aza-cust-stat-box">
                                        <div class="aza-cust-stat-box-lbl">Base Salary</div>
                                        <div class="aza-cust-stat-box-val"><?= esc($fmtMoney($basicSalary)) ?></div>
                                    </div>
                                    <div class="aza-cust-stat-box">
                                        <div class="aza-cust-stat-box-lbl">Total Net Payslips</div>
                                        <div class="aza-cust-stat-box-val"><?= esc($fmtMoney($totalNetPaid)) ?></div>
                                    </div>
                                    <div class="aza-cust-stat-box">
                                        <div class="aza-cust-stat-box-lbl">Timeclock Entries</div>
                                        <div class="aza-cust-stat-box-val"><?= $timeclocks ?></div>
                                    </div>
                                </div>

                                <?php if ($payslips !== []): ?>
                                    <h4 style="font-size:13.5px; font-weight:600; margin:16px 0 8px;">Recent Payslips</h4>
                                    <div style="overflow-x:auto;">
                                        <table class="aza-cust-table" style="border:1px solid var(--aza-border); border-radius:6px;">
                                            <thead>
                                                <tr>
                                                    <th>Period</th>
                                                    <th>Status</th>
                                                    <th class="is-num">Gross</th>
                                                    <th class="is-num">Deductions</th>
                                                    <th class="is-num">Net Pay</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                <?php foreach ($payslips as $ps): ?>
                                                    <tr>
                                                        <td>
                                                            <a href="<?= site_url('payroll/payslip/' . (int) $ps['payslip_id']) ?>" class="aza-cust-name-link">
                                                                <?= esc((string) ($ps['period_label'] ?? ('Payslip #' . (int) $ps['payslip_id']))) ?>
                                                            </a>
                                                        </td>
                                                        <td><span class="aza-cust-tag"><?= esc(ucfirst((string) ($ps['status'] ?? 'draft'))) ?></span></td>
                                                        <td class="is-num"><?= esc($fmtMoney((float) ($ps['gross_pay'] ?? 0.0))) ?></td>
                                                        <td class="is-num"><?= esc($fmtMoney((float) ($ps['total_deductions'] ?? 0.0))) ?></td>
                                                        <td class="is-num"><strong><?= esc($fmtMoney((float) ($ps['net_pay'] ?? 0.0))) ?></strong></td>
                                                    </tr>
                                                <?php endforeach; ?>
                                            </tbody>
                                        </table>
                                    </div>
                                <?php endif; ?>

                                <?php if ($statusChanges !== []): ?>
                                    <h4 style="font-size:13.5px; font-weight:600; margin:16px 0 8px;">HR Status History</h4>
                                    <div style="overflow-x:auto;">
                                        <table class="aza-cust-table" style="border:1px solid var(--aza-border); border-radius:6px;">
                                            <thead>
                                                <tr>
                                                    <th>Effective Date</th>
                                                    <th>Change</th>
                                                    <th>Reason</th>
                                                    <th>Status</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                <?php foreach ($statusChanges as $chg): ?>
                                                    <tr>
                                                        <td><?= esc((string) ($chg['effective_date'] ?? '—')) ?></td>
                                                        <td><strong><?= esc(ucwords(str_replace('_', ' ', (string) ($chg['change_type'] ?? '')))) ?></strong></td>
                                                        <td><?= esc((string) ($chg['reason'] ?? '—')) ?></td>
                                                        <td><span class="aza-cust-tag"><?= esc(ucfirst((string) ($chg['status'] ?? 'approved'))) ?></span></td>
                                                    </tr>
                                                <?php endforeach; ?>
                                            </tbody>
                                        </table>
                                    </div>
                                <?php endif; ?>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            <?= form_close() ?>
        </div>
    </div>
</div>

<?= view('partial/footer') ?>
