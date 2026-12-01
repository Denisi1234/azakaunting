<?php
/**
 * @var string      $business_date
 * @var array       $locations
 * @var array       $rows
 * @var int         $current_employee_id
 * @var string|null $success
 * @var string|null $error
 */
?>
<?= view('partial/header') ?>

<?php
$totalExpected   = 0.0;
$totalCollected  = 0.0;
$reconciledCount = 0;

foreach ($rows as $r) {
    $totalExpected += (float) ($r['expected_amount'] ?? 0);
    if ($r['collected_amount'] !== null) {
        $totalCollected += (float) $r['collected_amount'];
        $reconciledCount++;
    }
}
$totalVariance = $totalCollected - $totalExpected;
?>

<div id="title_bar" class="print_hide btn-toolbar">
    <button type="button" onclick="window.print();" class="btn btn-info btn-sm pull-right">
        <span class="glyphicon glyphicon-print">&nbsp;</span><?= lang('Common.print') ?>
    </button>
    <a class="btn btn-default btn-sm pull-right" href="<?= site_url('accounting') ?>">
        <span class="glyphicon glyphicon-book">&nbsp;</span>Accounting &amp; GL
    </a>
    <a class="btn btn-default btn-sm pull-right" href="<?= site_url('reports') ?>">
        <span class="glyphicon glyphicon-stats">&nbsp;</span><?= lang('Reports.reports') ?>
    </a>
</div>

<?php if ($success !== null) : ?>
    <div class="alert alert-success alert-dismissible print_hide">
        <button type="button" class="close" data-dismiss="alert">&times;</button>
        <?= esc($success) ?>
    </div>
<?php endif; ?>
<?php if ($error !== null) : ?>
    <div class="alert alert-danger alert-dismissible print_hide">
        <button type="button" class="close" data-dismiss="alert">&times;</button>
        <?= esc($error) ?>
    </div>
<?php endif; ?>

<div id="toolbar" class="print_hide">
    <div class="pull-left form-inline" role="toolbar">
        <?= form_open('payment_reconciliation', ['method' => 'get', 'style' => 'display:inline;']) ?>
            <label for="business_date" class="small"><?= lang('Reports.date') ?>:&nbsp;</label>
            <?= form_input(['name' => 'business_date', 'id' => 'business_date', 'class' => 'form-control input-sm', 'type' => 'date', 'value' => $business_date, 'onchange' => 'this.form.submit()']) ?>
        <?= form_close() ?>

        <?php if (count($locations) > 1) : ?>
            <select id="reconLocationFilter" class="form-control input-sm" style="margin-left: 6px;">
                <option value="">All Locations</option>
                <?php foreach ($locations as $locId => $locName) : ?>
                    <option value="<?= esc((string) $locId) ?>"><?= esc($locName) ?></option>
                <?php endforeach; ?>
            </select>
        <?php endif; ?>

        <span class="text-muted small" style="margin-left: 10px;">
            Expected: <strong><?= esc(to_currency($totalExpected)) ?></strong>
            &nbsp;|&nbsp; Collected: <strong><?= esc(to_currency($totalCollected)) ?></strong>
            &nbsp;|&nbsp; Variance:
            <strong class="<?= abs($totalVariance) < 0.005 ? 'text-success' : 'text-danger' ?>">
                <?= esc(to_currency($totalVariance)) ?>
            </strong>
            &nbsp;|&nbsp; Reconciled: <strong><?= esc((string) $reconciledCount) ?>/<?= esc((string) count($rows)) ?></strong>
        </span>
    </div>
</div>

<?php if ($rows === []) : ?>
    <div class="alert alert-info" style="margin-top: 12px;"><?= lang('Reports.reconciliation_no_payments') ?></div>
<?php else : ?>
    <div id="table_holder">
        <table id="reconciliation_table"
               class="table table-striped table-hover"
               data-toggle="table"
               data-toolbar="#toolbar"
               data-search="true"
               data-show-columns="true"
               data-show-export="true"
               data-export-types="['json', 'xml', 'csv', 'txt', 'sql', 'excel', 'pdf']"
               data-pagination="true"
               data-page-size="25">
            <thead>
                <tr>
                    <th data-sortable="true"><?= lang('Reports.stock_location') ?></th>
                    <th data-sortable="true"><?= lang('Reports.payment_type') ?></th>
                    <th data-sortable="true" data-align="right"><?= lang('Reports.expected_amount') ?></th>
                    <th><?= lang('Reports.collected_amount') ?></th>
                    <th data-sortable="true" data-align="right"><?= lang('Reports.variance') ?></th>
                    <th><?= lang('Reports.reconciliation_note') ?></th>
                    <th data-sortable="true"><?= lang('Reports.reconciled_by') ?></th>
                    <th data-sortable="true"><?= lang('Reports.reconciliation_approval_status') ?></th>
                    <th class="print_hide">Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($rows as $row) : ?>
                    <?php
                    $formId         = 'reconcile_' . $row['location_id'] . '_' . substr(md5($row['payment_type']), 0, 8);
                    $expectedVal    = (float) ($row['expected_amount'] ?? 0);
                    $collectedVal   = $row['collected_amount'] !== null ? (float) $row['collected_amount'] : null;
                    $varianceVal    = $row['variance'] !== null ? (float) $row['variance'] : null;
                    $approvalStatus = (string) ($row['approval_status'] ?? '');
                    $statusClass    = $approvalStatus === 'approved' ? 'label-success' : ($approvalStatus === 'pending' ? 'label-warning' : 'label-default');
                    $statusLabel    = $approvalStatus !== '' ? ucfirst($approvalStatus) : 'Unreconciled';
                    ?>
                    <tr data-location-id="<?= esc((string) $row['location_id']) ?>">
                        <td><?= esc($locations[$row['location_id']] ?? '') ?></td>
                        <td><strong><?= esc($row['payment_type']) ?></strong></td>
                        <td><?= esc(to_currency($expectedVal)) ?></td>
                        <td style="min-width: 140px;">
                            <?= form_open('payment_reconciliation/save', ['id' => $formId, 'style' => 'margin:0;']) ?>
                                <?= form_hidden('business_date', $business_date) ?>
                                <?= form_hidden('location_id', (string) $row['location_id']) ?>
                                <?= form_hidden('payment_type', $row['payment_type']) ?>
                                <div class="input-group input-group-sm">
                                    <?= form_input([
                                        'name'          => 'collected_amount',
                                        'class'         => 'form-control input-sm recon-collected-input',
                                        'type'          => 'number',
                                        'min'           => '0',
                                        'step'          => '0.01',
                                        'data-expected' => number_format($expectedVal, 2, '.', ''),
                                        'value'         => $collectedVal === null ? '' : number_format($collectedVal, 2, '.', ''),
                                        'required'      => true,
                                    ]) ?>
                                    <span class="input-group-btn print_hide">
                                        <button type="button" class="btn btn-default recon-fill-btn" title="Match expected amount" data-expected="<?= esc(number_format($expectedVal, 2, '.', '')) ?>">=</button>
                                    </span>
                                </div>
                            <?= form_close() ?>
                        </td>
                        <td class="recon-variance-cell <?= $varianceVal === null ? '' : (abs($varianceVal) < 0.005 ? 'text-success' : 'text-danger') ?>">
                            <?= $varianceVal === null ? '-' : esc(to_currency($varianceVal)) ?>
                        </td>
                        <td><?= form_input(['name' => 'note', 'form' => $formId, 'class' => 'form-control input-sm', 'maxlength' => 255, 'placeholder' => lang('Reports.reconciliation_note'), 'value' => $row['note']]) ?></td>
                        <td class="small">
                            <?= esc($row['reconciled_by'] ?? '-') ?>
                            <?php if (! empty($row['reconciled_at'])) : ?>
                                <div class="text-muted"><?= esc($row['reconciled_at']) ?></div>
                            <?php endif; ?>
                        </td>
                        <td>
                            <span class="label <?= esc($statusClass) ?>"><?= esc($statusLabel) ?></span>
                            <?php if (! empty($row['approved_by'])) : ?>
                                <div class="small text-muted">by <?= esc($row['approved_by']) ?></div>
                            <?php endif; ?>
                        </td>
                        <td class="print_hide" style="white-space:nowrap;">
                            <button class="btn btn-primary btn-xs" type="submit" form="<?= esc($formId) ?>"><?= lang('Reports.save_reconciliation') ?></button>
                            <?php if ($approvalStatus === 'pending' && ! empty($row['reconciliation_id']) && ($row['reconciled_by_id'] ?? null) !== ($current_employee_id ?? 0)) : ?>
                                <?= form_open('payment_reconciliation/approve', ['style' => 'display:inline;']) ?>
                                    <?= form_hidden('business_date', $business_date) ?>
                                    <?= form_hidden('reconciliation_id', (string) $row['reconciliation_id']) ?>
                                    <button class="btn btn-success btn-xs" type="submit"><?= lang('Reports.approve_reconciliation') ?></button>
                                <?= form_close() ?>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <p class="text-muted small print_hide" style="margin-top: 8px;"><?= lang('Reports.reconciliation_help') ?></p>

    <div class="visible-print-block" style="margin-top: 30px;">
        <hr>
        <div class="row">
            <div class="col-xs-4"><strong>Prepared By:</strong> ______________________</div>
            <div class="col-xs-4"><strong>Approved By:</strong> ______________________</div>
            <div class="col-xs-4"><strong>Date:</strong> <?= esc($business_date) ?></div>
        </div>
    </div>
<?php endif; ?>

<script>
$(document).ready(function () {
    const updateRowVariance = ($input) => {
        const expected = parseFloat($input.data('expected')) || 0;
        const raw = $input.val();
        const $cell = $input.closest('tr').find('.recon-variance-cell');
        if (raw === '') {
            $cell.text('-').removeClass('text-success text-danger');
            return;
        }
        const collected = parseFloat(raw) || 0;
        const variance = collected - expected;
        $cell
            .text(variance.toFixed(2))
            .toggleClass('text-success', Math.abs(variance) < 0.005)
            .toggleClass('text-danger', Math.abs(variance) >= 0.005);
    };

    $(document).on('input', '.recon-collected-input', function () {
        updateRowVariance($(this));
    });

    $(document).on('click', '.recon-fill-btn', function () {
        const $input = $(this).closest('.input-group').find('.recon-collected-input');
        $input.val($(this).data('expected')).trigger('input');
    });

    $('#reconLocationFilter').on('change', function () {
        const locId = $(this).val();
        $('#reconciliation_table tbody tr').each(function () {
            $(this).toggle(!locId || String($(this).data('location-id')) === locId);
        });
    });
});
</script>

<?= view('partial/footer') ?>
