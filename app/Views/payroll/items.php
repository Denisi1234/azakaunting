<?php
/**
 * @var object                     $run
 * @var array<string, mixed>       $runData
 * @var list<array<string, mixed>> $items
 * @var float                      $sumBasic
 * @var float                      $sumAllowances
 * @var float                      $sumDeductions
 * @var float                      $sumGross
 * @var float                      $sumNet
 * @var string                     $currencySymbol
 * @var string|null                $success
 * @var string|null                $error
 */

use App\Libraries\AzaIcons;

$runId       = (int) ($runData['payroll_run_id'] ?? 0);
$runRef      = (string) ($runData['reference'] ?? ('PR/' . date('Y') . '/' . $runId));
$status      = (string) ($runData['status'] ?? 'draft');
$statusLabel = (string) ($runData['status_label'] ?? ucfirst($status));
$statusTone  = (string) ($runData['status_tone'] ?? 'draft');
$stages      = [
    'draft'    => 'Draft',
    'approved' => 'Approved',
    'paid'     => 'Paid',
];
$fmtMoney = static fn (float $v): string => ($currencySymbol !== '' ? $currencySymbol . ' ' : '') . number_format($v, 2);
?>

<?= view('partial/header') ?>

<div class="aza-pay-shell aza-fullbleed" id="aza-pay-shell">
    <div class="aza-pay-cp print_hide">
        <div class="aza-pay-cp-left">
            <button type="button" class="btn btn-sm aza-sales-btn-outline-primary" data-toggle="modal" data-target="#azaNewPayRunModal">New</button>
            <div class="aza-sales-breadcrumb">
                <a href="<?= site_url('payroll/runs') ?>" class="aza-sales-breadcrumb-parent">Pay Runs</a>
                <span class="aza-sales-breadcrumb-curr"><?= esc($runRef) ?></span>
            </div>
        </div>

        <div class="aza-smart-strip aza-pay-d-only">
            <a href="#tab-run-payslips" data-toggle="tab" class="aza-smart-btn">
                <?= AzaIcons::ui('file-text', 17) ?>
                <div><strong><?= count($items) ?></strong><span>Payslips</span></div>
            </a>
            <a href="<?= site_url('payroll/view/' . $runId) ?>" class="aza-smart-btn">
                <?= AzaIcons::ui('edit', 17) ?>
                <div><strong>Edit</strong><span>Period</span></div>
            </a>
            <a href="<?= site_url('payroll/report') ?>" class="aza-smart-btn">
                <?= AzaIcons::ui('bar-chart', 17) ?>
                <div><strong>Report</strong><span>Summary</span></div>
            </a>
        </div>

        <div class="aza-pay-cp-right">
            <a href="<?= site_url('payroll/runs') ?>" class="btn btn-default btn-sm aza-pay-d-only">Back to List</a>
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
            <div class="aza-doc-statusbar print_hide">
                <div class="aza-doc-actions">
                    <?php if ($status === 'draft'): ?>
                        <button
                            type="button"
                            class="btn btn-primary btn-sm js-pay-post-action"
                            data-url="<?= site_url('payroll/approve/' . $runId) ?>"
                            data-confirm="<?= esc(lang('Payroll.confirm_approve'), 'attr') ?>"
                        >Approve</button>
                    <?php elseif ($status === 'approved'): ?>
                        <button
                            type="button"
                            class="btn btn-success btn-sm js-pay-post-action"
                            data-url="<?= site_url('payroll/pay/' . $runId) ?>"
                            data-confirm="<?= esc(lang('Payroll.confirm_pay'), 'attr') ?>"
                        >Mark as Paid</button>
                    <?php endif; ?>
                    <a href="<?= site_url('payroll/payslip/new') ?>" class="btn btn-default btn-sm">Add Payslip</a>
                    <a href="<?= site_url('payroll/runPrint/' . $runId) ?>" class="btn btn-default btn-sm">Print</a>
                </div>

                <div class="aza-stage-pipeline" aria-label="Pay run status">
                    <?php foreach ($stages as $sKey => $sLabel): ?>
                        <span class="aza-stage-step<?= $status === $sKey ? ' is-active' : '' ?>"><?= esc($sLabel) ?></span>
                    <?php endforeach; ?>
                </div>
                <div class="aza-stage-mobile-chip">
                    <span><?= esc($stages[$status] ?? ucfirst($status)) ?></span>
                </div>
            </div>

            <div class="aza-doc-sheet">
                <div class="aza-doc-overline">Pay Run</div>
                <h1 class="aza-doc-h1"><?= esc($runRef) ?></h1>

                <div class="aza-doc-fields">
                    <div class="aza-doc-field">
                        <label>Period</label>
                        <input type="text" class="form-control input-sm" value="<?= esc((string) $runData['period_label'], 'attr') ?>" readonly>
                    </div>
                    <div class="aza-doc-field">
                        <label>Payslips Count</label>
                        <input type="text" class="form-control input-sm" value="<?= count($items) ?> employee<?= count($items) === 1 ? '' : 's' ?>" readonly>
                    </div>
                    <div class="aza-doc-field">
                        <label>Created At</label>
                        <input type="text" class="form-control input-sm" value="<?= esc((string) ($runData['created_at'] ?: '—'), 'attr') ?>" readonly>
                    </div>
                    <div class="aza-doc-field">
                        <label>Notes</label>
                        <input type="text" class="form-control input-sm" value="<?= esc((string) ($runData['notes'] ?: '—'), 'attr') ?>" readonly>
                    </div>
                </div>

                <ul class="nav nav-tabs" role="tablist">
                    <li role="presentation" class="active"><a href="#tab-run-payslips" role="tab" data-toggle="tab">Payslips (<?= count($items) ?>)</a></li>
                    <li role="presentation"><a href="#tab-run-other" role="tab" data-toggle="tab">Other Info</a></li>
                </ul>

                <div class="tab-content">
                    <div role="tabpanel" class="tab-pane active" id="tab-run-payslips">
                        <?php if ($items === []): ?>
                            <p class="text-muted" style="padding:20px 0;">No payslips generated in this pay run yet.</p>
                        <?php else: ?>
                            <div class="aza-pay-table-wrap">
                                <table class="aza-pay-table">
                                    <thead>
                                        <tr>
                                            <th>Employee</th>
                                            <th>Pay Type</th>
                                            <th class="is-num">Basic Salary</th>
                                            <th class="is-num">Allowances</th>
                                            <th class="is-num">Deductions</th>
                                            <th class="is-num">Net Pay</th>
                                            <th>Status</th>
                                            <th class="is-num print_hide">Payslip</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($items as $item): ?>
                                            <?php $slipUrl = site_url('payroll/payslip/' . (int) $item['payroll_item_id']); ?>
                                            <tr class="js-pay-clickable-row" data-href="<?= esc($slipUrl, 'attr') ?>">
                                                <td>
                                                    <a href="<?= esc($slipUrl, 'attr') ?>" class="aza-pay-ref-link"><?= esc($item['employee_name']) ?></a>
                                                    <?php if ($item['username'] !== ''): ?>
                                                        <span class="text-muted small">(<?= esc($item['username']) ?>)</span>
                                                    <?php endif; ?>
                                                </td>
                                                <td><?= esc(ucfirst((string) $item['pay_type'])) ?></td>
                                                <td class="is-num"><?= esc($fmtMoney((float) $item['basic_salary'])) ?></td>
                                                <td class="is-num" style="color:#15803d;">+ <?= esc($fmtMoney((float) $item['allowances'])) ?></td>
                                                <td class="is-num" style="color:#b91c1c;">- <?= esc($fmtMoney((float) $item['deductions'])) ?></td>
                                                <td class="is-num"><strong><?= esc($fmtMoney((float) $item['net_pay'])) ?></strong></td>
                                                <td><span class="aza-pay-pill is-<?= esc($item['status_tone'], 'attr') ?>"><?= esc($item['status_label']) ?></span></td>
                                                <td class="is-num print_hide">
                                                    <a href="<?= esc($slipUrl, 'attr') ?>" class="btn btn-default btn-xs">Open</a>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        <?php endif; ?>

                        <div class="aza-doc-footer-grid">
                            <div class="aza-doc-notes">
                                <span class="small text-muted">
                                    Click any employee row to inspect computation lines, adjust draft earnings/deductions, or print their payslip.
                                </span>
                            </div>
                            <div class="aza-doc-totals">
                                <div class="aza-doc-total-row">
                                    <span>Basic Salaries</span>
                                    <strong><?= esc($fmtMoney($sumBasic)) ?></strong>
                                </div>
                                <div class="aza-doc-total-row">
                                    <span>Allowances</span>
                                    <strong>+ <?= esc($fmtMoney($sumAllowances)) ?></strong>
                                </div>
                                <div class="aza-doc-total-row">
                                    <span>Deductions</span>
                                    <strong>- <?= esc($fmtMoney($sumDeductions)) ?></strong>
                                </div>
                                <div class="aza-doc-total-row is-grand">
                                    <span>Total Net Pay</span>
                                    <span><?= esc($fmtMoney($sumNet)) ?></span>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div role="tabpanel" class="tab-pane" id="tab-run-other">
                        <div class="aza-doc-fields" style="margin-top:12px; margin-bottom:0;">
                            <div class="aza-doc-field">
                                <label>Approved At</label>
                                <input type="text" class="form-control input-sm" value="<?= esc((string) ($runData['approved_at'] ?: '—'), 'attr') ?>" readonly>
                            </div>
                            <div class="aza-doc-field">
                                <label>Paid At</label>
                                <input type="text" class="form-control input-sm" value="<?= esc((string) ($runData['paid_at'] ?: '—'), 'attr') ?>" readonly>
                            </div>
                            <div class="aza-doc-field">
                                <label>Total Cost (Gross)</label>
                                <input type="text" class="form-control input-sm" value="<?= esc($fmtMoney($sumGross), 'attr') ?>" readonly>
                            </div>
                            <div class="aza-doc-field">
                                <label>Salary Journal</label>
                                <input type="text" class="form-control input-sm" value="<?= $status === 'paid' ? 'Posted to Salaries & Payroll Expense (6200)' : 'Posts upon payment' ?>" readonly>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?= view('payroll/_new_pay_run_modal') ?>
<?= view('partial/footer') ?>
