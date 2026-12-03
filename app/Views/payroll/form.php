<?php
/**
 * @var object $run_info
 * @var bool   $isNew
 * @var string $runRef
 */
$status = strtolower((string) ($run_info->status ?? 'draft'));
$stages = [
    'draft'    => 'Draft',
    'approved' => 'Approved',
    'paid'     => 'Paid',
];
?>

<?= view('partial/header') ?>

<div class="aza-pay-shell aza-fullbleed" id="aza-pay-shell">
    <div class="aza-pay-cp print_hide">
        <div class="aza-pay-cp-left">
            <a href="<?= site_url('payroll/view') ?>" class="btn btn-sm aza-sales-btn-outline-primary">New</a>
            <div class="aza-sales-breadcrumb">
                <a href="<?= site_url('payroll/runs') ?>" class="aza-sales-breadcrumb-parent">Pay Runs</a>
                <span class="aza-sales-breadcrumb-curr"><?= esc($runRef) ?></span>
            </div>
        </div>
        <div class="aza-pay-cp-right">
            <a href="<?= site_url('payroll/runs') ?>" class="btn btn-default btn-sm aza-pay-d-only">Back to List</a>
        </div>
    </div>

    <div class="aza-doc-canvas">
        <div class="aza-doc-container">
            <?= form_open('payroll/save/' . ($run_info->payroll_run_id ?? NEW_ENTRY), ['id' => 'aza-pay-run-form']) ?>
                <div class="aza-doc-statusbar print_hide">
                    <div class="aza-doc-actions">
                        <button type="submit" class="btn btn-primary btn-sm">
                            <?= $isNew ? 'Continue & Generate Payslips' : 'Save' ?>
                        </button>
                        <a href="<?= site_url('payroll/runs') ?>" class="btn btn-default btn-sm">Discard</a>
                    </div>

                    <div class="aza-stage-pipeline" aria-label="Pay run stage">
                        <?php foreach ($stages as $sKey => $sLabel): ?>
                            <span class="aza-stage-step<?= $status === $sKey ? ' is-active' : '' ?>"><?= esc($sLabel) ?></span>
                        <?php endforeach; ?>
                    </div>
                </div>

                <div class="aza-doc-sheet">
                    <div class="aza-doc-overline">Pay Run</div>
                    <h1 class="aza-doc-h1"><?= esc($runRef) ?></h1>

                    <div class="aza-doc-fields">
                        <div class="aza-doc-field">
                            <label for="aza-form-start">Period Start</label>
                            <input type="date" id="aza-form-start" name="period_start" class="form-control input-sm" required value="<?= esc((string) ($run_info->period_start ?? date('Y-m-01')), 'attr') ?>">
                        </div>

                        <div class="aza-doc-field">
                            <label for="aza-form-end">Period End</label>
                            <input type="date" id="aza-form-end" name="period_end" class="form-control input-sm" required value="<?= esc((string) ($run_info->period_end ?? date('Y-m-t')), 'attr') ?>">
                        </div>

                        <?php if ($isNew): ?>
                            <div class="aza-doc-field">
                                <label for="aza-form-emp-type">Employee Types</label>
                                <select name="pay_type_filter" id="aza-form-emp-type" class="form-control input-sm">
                                    <option value="all">All employee types</option>
                                    <option value="monthly">Monthly Salaried Staff</option>
                                    <option value="hourly">Hourly / Timeclock Staff</option>
                                </select>
                            </div>
                        <?php endif; ?>

                        <div class="aza-doc-field">
                            <label for="aza-form-notes">Notes</label>
                            <input type="text" id="aza-form-notes" name="notes" class="form-control input-sm" value="<?= esc((string) ($run_info->notes ?? ''), 'attr') ?>" placeholder="Optional batch notes...">
                        </div>
                    </div>
                </div>
            <?= form_close() ?>
        </div>
    </div>
</div>

<?= view('partial/footer') ?>
