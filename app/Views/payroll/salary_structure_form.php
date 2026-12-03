<?php
/**
 * @var int         $employee_id
 * @var object|null $employee
 * @var object      $structure
 * @var string      $employee_name
 * @var string      $currencySymbol
 */
$init     = strtoupper(substr($employee_name !== '' ? $employee_name : 'E', 0, 1));
$payType  = (string) ($structure->pay_type ?? 'monthly');
$basic    = (float) ($structure->basic_salary ?? 0.0);
$hourly   = (float) ($structure->hourly_rate ?? 0.0);
$allow    = (float) ($structure->allowances ?? 0.0);
$deduct   = (float) ($structure->deductions ?? 0.0);
$baseEst  = $payType === 'hourly' ? ($hourly * 160) : $basic;
$netEst   = max(0.0, ($baseEst + $allow) - $deduct);
$fmtMoney = static fn (float $v): string => ($currencySymbol !== '' ? $currencySymbol . ' ' : '') . number_format($v, 2);
?>

<?= view('partial/header') ?>

<div class="aza-pay-shell aza-fullbleed" id="aza-pay-shell">
    <div class="aza-pay-cp print_hide">
        <div class="aza-pay-cp-left">
            <a href="<?= site_url('payroll/salaryStructures') ?>" class="btn btn-sm aza-sales-btn-outline-primary">All Structures</a>
            <div class="aza-sales-breadcrumb">
                <a href="<?= site_url('payroll/salaryStructures') ?>" class="aza-sales-breadcrumb-parent">Salary Structures</a>
                <span class="aza-sales-breadcrumb-curr"><?= esc($employee_name) ?></span>
            </div>
        </div>
        <div class="aza-pay-cp-right">
            <a href="<?= site_url('employees/view/' . (int) $employee_id) ?>" class="btn btn-default btn-sm aza-pay-d-only">Employee Profile</a>
        </div>
    </div>

    <div class="aza-doc-canvas">
        <div class="aza-doc-container">
            <?= form_open("salary_structures/save/{$employee_id}", ['id' => 'aza-struct-form']) ?>
                <div class="aza-doc-statusbar print_hide">
                    <div class="aza-doc-actions">
                        <button type="submit" class="btn btn-primary btn-sm">Save</button>
                        <a href="<?= site_url('payroll/salaryStructures') ?>" class="btn btn-default btn-sm">Discard</a>
                    </div>
                    <span class="aza-pay-pill <?= ($basic > 0 || $hourly > 0) ? 'is-done' : 'is-draft' ?>">
                        <?= ($basic > 0 || $hourly > 0) ? 'Confirmed' : 'Pending Wage' ?>
                    </span>
                </div>

                <div class="aza-doc-sheet">
                    <div style="display:flex; align-items:center; justify-content:space-between; gap:16px; padding-bottom:18px; margin-bottom:20px; border-bottom:1px solid #f1f3f5; flex-wrap:wrap;">
                        <div style="display:flex; align-items:center; gap:16px;">
                            <div style="width:68px; height:68px; border-radius:8px; background:#b7851c; color:#ffffff; font-size:28px; font-weight:700; display:flex; align-items:center; justify-content:center; flex-shrink:0;">
                                <?= esc($init) ?>
                            </div>
                            <div>
                                <h1 style="margin:0 0 4px; font-size:24px; font-weight:600; color:#111827;"><?= esc($employee_name) ?></h1>
                                <div style="font-size:13px; color:#6b7280;">
                                    <?= esc((string) ($employee->job_title ?? 'Employee')) ?>
                                    <?php if (! empty($employee->department)): ?>
                                        &middot; <?= esc((string) $employee->department) ?>
                                    <?php endif; ?>
                                    <?php if (! empty($employee->email)): ?>
                                        &middot; <?= esc((string) $employee->email) ?>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>

                        <div class="aza-pay-slip-kpi">
                            <span class="aza-pay-slip-kpi-val" id="aza-struct-net-preview" data-currency="<?= esc($currencySymbol, 'attr') ?>">
                                <?= esc($fmtMoney($netEst)) ?>
                            </span>
                            <span class="aza-pay-slip-kpi-lbl">Estimated Net / month</span>
                        </div>
                    </div>

                    <div class="aza-pay-section-grid">
                        <div>
                            <h3 class="aza-pay-section-title">Contract Overview</h3>

                            <div class="aza-doc-field" style="margin-bottom:12px;">
                                <label for="aza-struct-pay-type">Wage Type</label>
                                <select name="pay_type" id="aza-struct-pay-type" class="form-control input-sm">
                                    <option value="monthly" <?= $payType === 'monthly' ? 'selected' : '' ?>><?= lang('Payroll.monthly') ?> (Fixed)</option>
                                    <option value="hourly" <?= $payType === 'hourly' ? 'selected' : '' ?>><?= lang('Payroll.hourly') ?> (Timeclocks)</option>
                                </select>
                            </div>

                            <div class="aza-doc-field" id="aza-struct-basic-group" style="margin-bottom:12px;">
                                <label for="aza-struct-basic">Basic Wage</label>
                                <input type="text" id="aza-struct-basic" name="basic_salary" class="form-control input-sm" value="<?= esc(to_currency_no_money($basic), 'attr') ?>">
                            </div>

                            <div class="aza-doc-field" id="aza-struct-hourly-group" style="margin-bottom:12px;">
                                <label for="aza-struct-hourly">Hourly Rate</label>
                                <input type="text" id="aza-struct-hourly" name="hourly_rate" class="form-control input-sm" value="<?= esc(to_currency_no_money($hourly), 'attr') ?>">
                            </div>
                        </div>

                        <div>
                            <h3 class="aza-pay-section-title">Allowances &amp; Deductions</h3>

                            <div class="aza-doc-field" style="margin-bottom:12px;">
                                <label for="aza-struct-allowances">Allowances</label>
                                <input type="text" id="aza-struct-allowances" name="allowances" class="form-control input-sm" value="<?= esc(to_currency_no_money($allow), 'attr') ?>">
                            </div>

                            <div class="aza-doc-field" style="margin-bottom:12px;">
                                <label for="aza-struct-deductions">Deductions</label>
                                <input type="text" id="aza-struct-deductions" name="deductions" class="form-control input-sm" value="<?= esc(to_currency_no_money($deduct), 'attr') ?>">
                            </div>

                            <div class="aza-doc-field">
                                <label for="aza-struct-notes">Notes</label>
                                <input type="text" id="aza-struct-notes" name="notes" class="form-control input-sm" value="<?= esc((string) ($structure->notes ?? ''), 'attr') ?>" placeholder="Contract reference or notes...">
                            </div>
                        </div>
                    </div>
                </div>
            <?= form_close() ?>
        </div>
    </div>
</div>

<?= view('partial/footer') ?>
