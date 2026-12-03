<?php
/**
 * @var string $defaultStart
 * @var string $defaultEnd
 */
$defaultStart ??= date('Y-m-01');
$defaultEnd ??= date('Y-m-t');
?>
<div class="modal fade aza-pay-modal print_hide" id="azaNewPayRunModal" tabindex="-1" role="dialog" aria-labelledby="azaNewPayRunTitle">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <?= form_open('payroll/save') ?>
                <div class="modal-header">
                    <button type="button" class="close" data-dismiss="modal" aria-label="Close">&times;</button>
                    <h4 class="modal-title" id="azaNewPayRunTitle">New Pay Run</h4>
                </div>
                <div class="modal-body" style="padding:18px 22px;">
                    <div class="aza-pay-modal-row">
                        <label for="aza-run-emp-type">Employee Types</label>
                        <select name="pay_type_filter" id="aza-run-emp-type" class="form-control input-sm">
                            <option value="all">All employee types</option>
                            <option value="monthly">Monthly Salaried Staff</option>
                            <option value="hourly">Hourly / Timeclock Staff</option>
                        </select>
                    </div>

                    <div class="aza-pay-modal-row">
                        <label for="aza-run-notes">Pay Structure / Notes</label>
                        <input type="text" name="notes" id="aza-run-notes" class="form-control input-sm" placeholder="e.g. Regular Monthly Payroll">
                    </div>

                    <div class="aza-pay-modal-row" style="margin-bottom:0;">
                        <label for="aza-run-start">Period</label>
                        <div class="aza-pay-modal-period">
                            <input type="date" name="period_start" id="aza-run-start" class="form-control input-sm" required value="<?= esc($defaultStart, 'attr') ?>">
                            <span style="color:#6b7280; font-weight:600;">&rarr;</span>
                            <input type="date" name="period_end" id="aza-run-end" class="form-control input-sm" required value="<?= esc($defaultEnd, 'attr') ?>">
                        </div>
                    </div>
                </div>
                <div class="modal-footer" style="display:flex; justify-content:flex-start; gap:8px;">
                    <button type="submit" class="btn btn-primary btn-sm">Continue</button>
                    <button type="button" class="btn btn-default btn-sm" data-dismiss="modal">Discard</button>
                </div>
            <?= form_close() ?>
        </div>
    </div>
</div>
