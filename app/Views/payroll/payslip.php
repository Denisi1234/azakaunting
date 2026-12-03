<?php
/**
 * @var bool                       $isNew
 * @var object                     $item
 * @var array<string, mixed>|null  $slip
 * @var list<array<string, mixed>> $employees
 * @var list<array<string, mixed>> $draftRuns
 * @var string                     $currencySymbol
 * @var string|null                $success
 * @var string|null                $error
 */

use App\Libraries\AzaIcons;

$itemId      = (int) ($item->payroll_item_id ?? 0);
$runId       = (int) ($item->payroll_run_id ?? 0);
$status      = strtolower((string) ($item->status ?? 'draft'));
$isDraft     = $isNew || $status === 'draft';
$empName     = $isNew ? 'New' : (string) ($slip['employee_name'] ?? trim(($item->first_name ?? '') . ' ' . ($item->last_name ?? '')));
$periodStart = (string) ($item->period_start ?? date('Y-m-01'));
$periodEnd   = (string) ($item->period_end ?? date('Y-m-t'));
$periodLabel = $slip['period_label'] ?? (date('M j', strtotime($periodStart)) . ' → ' . date('M j', strtotime($periodEnd)));
$basic       = (float) ($item->basic_salary ?? 0.0);
$allowances  = (float) ($item->allowances ?? 0.0);
$deductions  = (float) ($item->deductions ?? 0.0);
$gross       = $basic + $allowances;
$netPay      = (float) ($item->net_pay ?? max(0.0, $gross - $deductions));
$totalHours  = (float) ($item->total_hours ?? 0.0);
$estDays     = $totalHours > 0 ? round($totalHours / 8, 1) : 0;

$fmtMoney = static fn (float $v): string => ($currencySymbol !== '' ? $currencySymbol . ' ' : '') . number_format($v, 2);

$stages = [
    'draft'    => 'Draft',
    'approved' => 'Validated',
    'paid'     => 'Paid',
];
$statusLabel = $stages[$status] ?? ucfirst($status);
$statusTone  = (string) ($slip['status_tone'] ?? match ($status) {
    'paid'                  => 'done',
    'approved'              => 'ready',
    'canceled', 'cancelled' => 'cancelled',
    default                 => 'draft',
});
$runRef     = (string) ($slip['run_reference'] ?? ($runId > 0 ? 'PR #' . $runId : 'Off-Cycle Draft'));
$payTypeLbl = ucfirst((string) ($item->pay_type ?? 'monthly'));
$formAction = $isNew ? 'payroll/payslip/save' : ('payroll/item/save/' . $itemId);
?>

<?= view('partial/header') ?>

<div class="aza-pay-shell aza-fullbleed" id="aza-pay-shell">
    <div class="aza-pay-cp print_hide">
        <div class="aza-pay-cp-left">
            <a href="<?= site_url('payroll/payslip/new') ?>" class="btn btn-sm aza-sales-btn-outline-primary">New</a>
            <div class="aza-sales-breadcrumb">
                <a href="<?= site_url('payroll/payslips') ?>" class="aza-sales-breadcrumb-parent">Employee Payslips</a>
                <span class="aza-sales-breadcrumb-curr"><?= esc($empName) ?></span>
            </div>
        </div>

        <?php if (! $isNew && $runId > 0): ?>
            <div class="aza-smart-strip aza-pay-d-only">
                <a href="<?= site_url('payroll/items/' . $runId) ?>" class="aza-smart-btn">
                    <?= AzaIcons::ui('layers', 17) ?>
                    <div><strong><?= esc((string) ($slip['run_reference'] ?? ('PR #' . $runId))) ?></strong><span>Pay Run</span></div>
                </a>
                <a href="<?= site_url('salary_structures/view/' . (int) ($item->employee_id ?? 0)) ?>" class="aza-smart-btn">
                    <?= AzaIcons::ui('user', 17) ?>
                    <div><strong>Contract</strong><span>Salary Structure</span></div>
                </a>
                <a href="<?= site_url('payroll/payslipPrint/' . $itemId) ?>" class="aza-smart-btn">
                    <?= AzaIcons::ui('printer', 17) ?>
                    <div><strong>Print</strong><span>Payslip PDF</span></div>
                </a>
            </div>
        <?php endif; ?>

        <div class="aza-pay-cp-right">
            <a href="<?= site_url('payroll/payslips') ?>" class="btn btn-default btn-sm aza-pay-d-only">Back to List</a>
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

    <div class="aza-doc-canvas">
        <div class="aza-doc-container">
            <?= form_open($formAction, ['id' => 'aza-payslip-form']) ?>
                <div class="aza-doc-statusbar print_hide">
                    <div class="aza-doc-actions">
                        <?php if ($isDraft): ?>
                            <button type="submit" class="btn btn-primary btn-sm">Compute</button>
                        <?php endif; ?>
                        <?php if (! $isNew): ?>
                            <a href="<?= site_url('payroll/payslipPrint/' . $itemId) ?>" class="btn <?= $isDraft ? 'btn-default' : 'btn-primary' ?> btn-sm">
                                Print Payslip
                            </a>
                            <?php if ($runId > 0): ?>
                                <a href="<?= site_url('payroll/items/' . $runId) ?>" class="btn btn-default btn-sm">Open Pay Run</a>
                            <?php endif; ?>
                        <?php else: ?>
                            <a href="<?= site_url('payroll/payslips') ?>" class="btn btn-default btn-sm">Cancel</a>
                        <?php endif; ?>
                    </div>

                    <div class="aza-stage-pipeline" aria-label="Payslip status">
                        <?php foreach ($stages as $sKey => $sLabel): ?>
                            <span class="aza-stage-step<?= $status === $sKey ? ' is-active' : '' ?>"><?= esc($sLabel) ?></span>
                        <?php endforeach; ?>
                    </div>
                    <div class="aza-stage-mobile-chip">
                        <span><?= esc($stages[$status] ?? ucfirst($status)) ?></span>
                    </div>
                </div>

                <div class="aza-doc-sheet">
                    <!-- Top Payslip Header: Employee + Period | Right Net Salary & Hours KPIs -->
                    <div class="aza-pay-slip-head">
                        <div class="aza-pay-slip-emp">
                            <?php if ($isNew): ?>
                                <select name="employee_id" id="aza-new-slip-employee" class="form-control" required style="font-size:20px; font-weight:600; height:44px; border:0; border-bottom:1px solid #017E84; border-radius:0; padding-left:0; box-shadow:none; margin-bottom:10px;">
                                    <option value="">Employee...</option>
                                    <?php foreach ($employees as $emp): ?>
                                        <option
                                            value="<?= (int) $emp['employee_id'] ?>"
                                            data-basic="<?= esc((string) ($emp['pay_type'] === 'hourly' ? round($emp['hourly_rate'] * 160, 2) : $emp['basic_salary']), 'attr') ?>"
                                            data-allowances="<?= esc((string) $emp['allowances'], 'attr') ?>"
                                            data-deductions="<?= esc((string) $emp['deductions'], 'attr') ?>"
                                            data-hours="<?= esc((string) ($emp['pay_type'] === 'hourly' ? 160 : 0), 'attr') ?>"
                                        ><?= esc($emp['name']) ?></option>
                                    <?php endforeach; ?>
                                </select>
                                <div class="aza-pay-slip-period">
                                    <input type="date" id="aza-slip-period-start" name="period_start" class="form-control input-sm" value="<?= esc($periodStart, 'attr') ?>" style="width:auto;">
                                    <span>&rarr;</span>
                                    <input type="date" id="aza-slip-period-end" name="period_end" class="form-control input-sm" value="<?= esc($periodEnd, 'attr') ?>" style="width:auto;">
                                </div>
                            <?php else: ?>
                                <h1 class="aza-pay-slip-emp-name"><?= esc($empName) ?></h1>
                                <div class="aza-pay-slip-period">
                                    <span><?= esc($periodLabel) ?></span>
                                    <span>&middot;</span>
                                    <span><?= esc($payTypeLbl) ?></span>
                                    <?php if ($itemId > 0): ?>
                                        <span>&middot;</span>
                                        <span class="text-muted">Payslip #<?= $itemId ?></span>
                                    <?php endif; ?>
                                </div>
                            <?php endif; ?>
                        </div>

                        <div class="aza-pay-slip-kpis">
                            <div class="aza-pay-slip-kpi">
                                <span class="aza-pay-slip-kpi-val" id="aza-slip-net-display" data-currency="<?= esc($currencySymbol, 'attr') ?>">
                                    <?= esc($fmtMoney($netPay)) ?>
                                </span>
                                <span class="aza-pay-slip-kpi-lbl">Net Salary</span>
                            </div>
                            <div class="aza-pay-slip-kpi">
                                <span class="aza-pay-slip-kpi-val" id="aza-slip-days-display"><?= esc((string) $estDays) ?> Days</span>
                                <span class="aza-pay-slip-kpi-lbl" id="aza-slip-hours-kpi"><?= number_format($totalHours, 1) ?>h</span>
                            </div>
                        </div>
                    </div>

                    <?php if ($isDraft): ?>
                        <button type="button" class="aza-pay-inputs-box print_hide" onclick="document.getElementById('aza-slip-allow').focus();">
                            <?= AzaIcons::ui('plus', 16) ?>
                            <span>Add Inputs</span>
                        </button>
                    <?php endif; ?>

                    <!-- Notebook Tabs: Salary Computation | Other Info -->
                    <ul class="nav nav-tabs" role="tablist">
                        <li role="presentation" class="active"><a href="#tab-slip-calc" role="tab" data-toggle="tab">Salary Computation</a></li>
                        <li role="presentation"><a href="#tab-slip-other" role="tab" data-toggle="tab">Other Info</a></li>
                    </ul>

                    <div class="tab-content">
                        <div role="tabpanel" class="tab-pane active" id="tab-slip-calc">
                            <div class="aza-pay-table-wrap">
                                <table class="aza-pay-table">
                                    <thead>
                                        <tr>
                                            <th>Name</th>
                                            <th class="is-num">Quantity / Hours</th>
                                            <th class="is-num">Rate (%)</th>
                                            <th class="is-num">Base</th>
                                            <th class="is-num">Total</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <tr>
                                            <td><strong>Basic Salary</strong></td>
                                            <td class="is-num">
                                                <?php if ($isDraft): ?>
                                                    <input type="number" step="0.01" min="0" name="total_hours" id="aza-slip-hours" class="form-control input-sm text-right" style="width:100px; display:inline-block;" value="<?= esc((string) $totalHours, 'attr') ?>">
                                                <?php else: ?>
                                                    <?= $totalHours > 0 ? number_format($totalHours, 2) . 'h' : '1.00' ?>
                                                <?php endif; ?>
                                            </td>
                                            <td class="is-num">100%</td>
                                            <td class="is-num">
                                                <?php if ($isDraft): ?>
                                                    <input type="number" step="0.01" min="0" name="basic_salary" id="aza-slip-basic" class="form-control input-sm text-right" style="width:140px; display:inline-block;" value="<?= esc(number_format($basic, 2, '.', ''), 'attr') ?>">
                                                <?php else: ?>
                                                    <?= esc($fmtMoney($basic)) ?>
                                                <?php endif; ?>
                                            </td>
                                            <td class="is-num"><strong id="aza-slip-basic-row"><?= esc($fmtMoney($basic)) ?></strong></td>
                                        </tr>
                                        <tr>
                                            <td>Allowances</td>
                                            <td class="is-num">1.00</td>
                                            <td class="is-num">100%</td>
                                            <td class="is-num">
                                                <?php if ($isDraft): ?>
                                                    <input type="number" step="0.01" min="0" name="allowances" id="aza-slip-allow" class="form-control input-sm text-right" style="width:140px; display:inline-block;" value="<?= esc(number_format($allowances, 2, '.', ''), 'attr') ?>">
                                                <?php else: ?>
                                                    <?= esc($fmtMoney($allowances)) ?>
                                                <?php endif; ?>
                                            </td>
                                            <td class="is-num" style="color:#15803d;" id="aza-slip-allow-row">+ <?= esc($fmtMoney($allowances)) ?></td>
                                        </tr>
                                        <tr style="background:#fafafa;">
                                            <td><strong>Gross</strong></td>
                                            <td class="is-num">1.00</td>
                                            <td class="is-num">100%</td>
                                            <td class="is-num"></td>
                                            <td class="is-num"><strong id="aza-slip-gross-row"><?= esc($fmtMoney($gross)) ?></strong></td>
                                        </tr>
                                        <tr>
                                            <td>Deductions</td>
                                            <td class="is-num">1.00</td>
                                            <td class="is-num">100%</td>
                                            <td class="is-num">
                                                <?php if ($isDraft): ?>
                                                    <input type="number" step="0.01" min="0" name="deductions" id="aza-slip-deduct" class="form-control input-sm text-right" style="width:140px; display:inline-block;" value="<?= esc(number_format($deductions, 2, '.', ''), 'attr') ?>">
                                                <?php else: ?>
                                                    <?= esc($fmtMoney($deductions)) ?>
                                                <?php endif; ?>
                                            </td>
                                            <td class="is-num" style="color:#b91c1c;" id="aza-slip-deduct-row">- <?= esc($fmtMoney($deductions)) ?></td>
                                        </tr>
                                    </tbody>
                                    <tfoot>
                                        <tr>
                                            <td colspan="4">Net Salary</td>
                                            <td class="is-num" id="aza-slip-net-row"><?= esc($fmtMoney($netPay)) ?></td>
                                        </tr>
                                    </tfoot>
                                </table>
                            </div>
                        </div>

                        <div role="tabpanel" class="tab-pane" id="tab-slip-other">
                            <div class="aza-doc-fields" style="margin-top:12px; margin-bottom:0;">
                                <div class="aza-doc-field">
                                    <label>Pay Run</label>
                                    <?php if ($isNew): ?>
                                        <select name="payroll_run_id" class="form-control input-sm">
                                            <option value="0">Create Dedicated Off-Cycle Batch</option>
                                            <?php foreach ($draftRuns as $dr): ?>
                                                <option value="<?= (int) $dr['payroll_run_id'] ?>"><?= esc($dr['reference'] . ' · ' . $dr['period_label']) ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                    <?php else: ?>
                                        <input type="text" class="form-control input-sm" value="<?= esc((string) ($slip['run_reference'] ?? ('PR #' . $runId)), 'attr') ?>" readonly>
                                    <?php endif; ?>
                                </div>

                                <div class="aza-doc-field">
                                    <label>Payment Date</label>
                                    <input type="text" class="form-control input-sm" value="<?= esc((string) (($item->paid_date ?? '') ?: 'Pending'), 'attr') ?>" readonly>
                                </div>

                                <div class="aza-doc-field">
                                    <label>Salary Journal</label>
                                    <input type="text" class="form-control input-sm" value="6200 - Salaries &amp; Payroll Expense" readonly>
                                </div>

                                <div class="aza-doc-field">
                                    <label for="aza-slip-notes">Notes on Payslip</label>
                                    <input type="text" id="aza-slip-notes" name="notes" class="form-control input-sm" value="<?= esc((string) ($item->notes ?? ''), 'attr') ?>" <?= $isDraft ? '' : 'readonly' ?> placeholder="Add a note on the printed payslip...">
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            <?= form_close() ?>
        </div>
    </div>
</div>

<?= view('partial/footer') ?>
