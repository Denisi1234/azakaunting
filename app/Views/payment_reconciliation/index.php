<?php
/**
 * @var string      $business_date
 * @var array       $locations
 * @var array       $rows
 * @var int         $current_employee_id
 * @var string|null $success
 * @var string|null $error
 */

use App\Libraries\AzaIcons;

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
$pdfUrl        = site_url('payment_reconciliation/pdf') . '?business_date=' . rawurlencode($business_date);
?>

<?= view('partial/header') ?>

<div class="aza-accounting-shell aza-fullbleed">
    <!-- Odoo Control Panel -->
    <div class="aza-acc-cp print_hide">
        <div class="aza-acc-cp-left">
            <a href="<?= site_url('accounting') ?>" class="btn btn-default btn-sm aza-acc-d-only">Overview</a>
            <h1 class="aza-acc-title">Payment Reconciliation</h1>
        </div>
        <div class="aza-acc-cp-right">
            <a href="<?= site_url('reports') ?>" class="btn btn-default btn-sm aza-acc-d-only">Reports</a>
            <a href="<?= esc($pdfUrl, 'attr') ?>" target="_blank" class="btn btn-default btn-sm" style="display:inline-flex;align-items:center;gap:5px;">
                <?= AzaIcons::ui('download', 15) ?>
                <span>PDF</span>
            </a>
            <button type="button" onclick="azaPrintReconPdf(this, <?= esc(json_encode($pdfUrl), 'attr') ?>)" class="btn btn-primary btn-sm" style="display:inline-flex;align-items:center;gap:5px;">
                <?= AzaIcons::ui('printer', 15) ?>
                <span><?= lang('Common.print') ?></span>
            </button>
        </div>
    </div>

    <div class="aza-accounting-body">
        <?php if ($success !== null): ?>
            <div class="alert alert-success alert-dismissible print_hide">
                <button type="button" class="close" data-dismiss="alert">&times;</button>
                <?= esc($success) ?>
            </div>
        <?php endif; ?>
        <?php if ($error !== null): ?>
            <div class="alert alert-danger alert-dismissible print_hide">
                <button type="button" class="close" data-dismiss="alert">&times;</button>
                <?= esc($error) ?>
            </div>
        <?php endif; ?>

        <!-- Single-Row Filter & Search Bar -->
        <div class="print_hide" style="display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:10px;background:#fff;border:1px solid #e5e7eb;border-radius:6px;padding:10px 14px;margin-bottom:14px;">
            <div style="display:flex;align-items:center;gap:8px;flex-wrap:wrap;">
                <?= form_open('payment_reconciliation', ['method' => 'get', 'style' => 'display:flex;align-items:center;gap:6px;margin:0;']) ?>
                    <label for="business_date" style="font-size:12px;font-weight:600;color:#4b5563;margin:0;"><?= lang('Reports.date') ?>:</label>
                    <input type="date" name="business_date" id="business_date" class="form-control input-sm" style="width:auto;" value="<?= esc($business_date) ?>" onchange="this.form.submit()">
                <?= form_close() ?>

                <?php if (count($locations) > 1): ?>
                    <select id="reconLocationFilter" class="form-control input-sm" style="width:auto;">
                        <option value="">All Locations</option>
                        <?php foreach ($locations as $locId => $locName): ?>
                            <option value="<?= esc((string) $locId) ?>"><?= esc($locName) ?></option>
                        <?php endforeach; ?>
                    </select>
                <?php endif; ?>

                <input type="text" id="aza-pr-search" class="form-control input-sm" placeholder="Filter payment channel..." style="width:210px;">
            </div>
            <span class="aza-pill <?= abs($totalVariance) < 0.005 ? 'is-success' : 'is-warning' ?>">
                <?= esc((string) $reconciledCount) ?> / <?= esc((string) count($rows)) ?> Reconciled
            </span>
        </div>

        <!-- KPI Summary Strip -->
        <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(190px,1fr));gap:12px;margin-bottom:16px;">
            <div style="background:#fff;border:1px solid #e5e7eb;border-radius:6px;padding:12px 14px;">
                <div style="font-size:11px;text-transform:uppercase;letter-spacing:0.04em;color:#6b7280;">Expected Amount</div>
                <div style="font-size:18px;font-weight:700;color:#111827;margin-top:2px;"><?= esc(to_currency($totalExpected)) ?></div>
            </div>
            <div style="background:#fff;border:1px solid #e5e7eb;border-radius:6px;padding:12px 14px;">
                <div style="font-size:11px;text-transform:uppercase;letter-spacing:0.04em;color:#6b7280;">Collected Amount</div>
                <div style="font-size:18px;font-weight:700;color:#0284c7;margin-top:2px;"><?= esc(to_currency($totalCollected)) ?></div>
            </div>
            <div style="background:#fff;border:1px solid #e5e7eb;border-radius:6px;padding:12px 14px;">
                <div style="font-size:11px;text-transform:uppercase;letter-spacing:0.04em;color:#6b7280;">Total Variance</div>
                <div style="font-size:18px;font-weight:700;color:<?= abs($totalVariance) < 0.005 ? '#059669' : '#dc2626' ?>;margin-top:2px;"><?= esc(to_currency($totalVariance)) ?></div>
            </div>
            <div style="background:#fff;border:1px solid #e5e7eb;border-radius:6px;padding:12px 14px;">
                <div style="font-size:11px;text-transform:uppercase;letter-spacing:0.04em;color:#6b7280;">Channels Reconciled</div>
                <div style="font-size:18px;font-weight:700;color:#111827;margin-top:2px;"><?= esc((string) $reconciledCount) ?> / <?= esc((string) count($rows)) ?></div>
            </div>
        </div>

        <!-- Odoo Paper Sheet -->
        <div class="aza-doc-sheet" style="padding:18px 24px;">
            <div style="display:flex;justify-content:space-between;align-items:baseline;flex-wrap:wrap;gap:8px;margin-bottom:14px;">
                <div>
                    <div class="aza-doc-overline">Daily Reconciliation</div>
                    <h2 style="margin:2px 0 0;font-size:18px;font-weight:700;color:#111827;">Payment Channel Reconciliation</h2>
                </div>
                <div class="text-muted" style="font-size:12px;">Business Date: <strong><?= esc($business_date) ?></strong></div>
            </div>

            <?php if ($rows === []): ?>
                <p class="text-muted text-center" style="padding:28px 12px;margin:0;"><?= lang('Reports.reconciliation_no_payments') ?></p>
            <?php else: ?>
                <div class="table-responsive">
                    <table id="reconciliation_table" class="aza-lines-table">
                        <thead>
                            <tr>
                                <th><?= lang('Reports.stock_location') ?></th>
                                <th><?= lang('Reports.payment_type') ?></th>
                                <th class="text-right"><?= lang('Reports.expected_amount') ?></th>
                                <th><?= lang('Reports.collected_amount') ?></th>
                                <th class="text-right"><?= lang('Reports.variance') ?></th>
                                <th><?= lang('Reports.reconciliation_note') ?></th>
                                <th><?= lang('Reports.reconciled_by') ?></th>
                                <th><?= lang('Reports.reconciliation_approval_status') ?></th>
                                <th class="text-right print_hide">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($rows as $row): ?>
                                <?php
                                $formId         = 'reconcile_' . $row['location_id'] . '_' . substr(md5($row['payment_type']), 0, 8);
                                $expectedVal    = (float) ($row['expected_amount'] ?? 0);
                                $collectedVal   = $row['collected_amount'] !== null ? (float) $row['collected_amount'] : null;
                                $varianceVal    = $row['variance'] !== null ? (float) $row['variance'] : null;
                                $approvalStatus = (string) ($row['approval_status'] ?? '');
                                $pillClass      = $approvalStatus === 'approved' ? 'is-success' : ($approvalStatus === 'pending' ? 'is-warning' : '');
                                $statusLabel    = $approvalStatus !== '' ? ucfirst($approvalStatus) : 'Unreconciled';
                                ?>
                                <tr class="js-pr-row" data-location-id="<?= esc((string) $row['location_id']) ?>">
                                    <td><?= esc($locations[$row['location_id']] ?? '') ?></td>
                                    <td><strong><?= esc($row['payment_type']) ?></strong></td>
                                    <td class="text-right"><?= esc(to_currency($expectedVal)) ?></td>
                                    <td style="min-width:145px;">
                                        <?= form_open('payment_reconciliation/save', ['id' => $formId, 'style' => 'margin:0;']) ?>
                                            <?= form_hidden('business_date', $business_date) ?>
                                            <?= form_hidden('location_id', (string) $row['location_id']) ?>
                                            <?= form_hidden('payment_type', $row['payment_type']) ?>
                                            <div class="input-group input-group-sm">
                                                <?= form_input([
                                                    'name'          => 'collected_amount',
                                                    'class'         => 'form-control input-sm text-right recon-collected-input',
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
                                    <td class="text-right recon-variance-cell <?= $varianceVal === null ? '' : (abs($varianceVal) < 0.005 ? 'text-success' : 'text-danger') ?>">
                                        <strong><?= $varianceVal === null ? '—' : esc(to_currency($varianceVal)) ?></strong>
                                    </td>
                                    <td>
                                        <?= form_input(['name' => 'note', 'form' => $formId, 'class' => 'form-control input-sm', 'maxlength' => 255, 'placeholder' => lang('Reports.reconciliation_note'), 'value' => $row['note']]) ?>
                                    </td>
                                    <td class="small">
                                        <?= esc($row['reconciled_by'] ?? '—') ?>
                                        <?php if (! empty($row['reconciled_at'])): ?>
                                            <div class="text-muted"><?= esc($row['reconciled_at']) ?></div>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <span class="aza-pill <?= esc($pillClass) ?>"><?= esc($statusLabel) ?></span>
                                        <?php if (! empty($row['approved_by'])): ?>
                                            <div class="small text-muted" style="margin-top:2px;">by <?= esc($row['approved_by']) ?></div>
                                        <?php endif; ?>
                                    </td>
                                    <td class="text-right print_hide" style="white-space:nowrap;">
                                        <button class="btn btn-primary btn-xs" type="submit" form="<?= esc($formId) ?>"><?= lang('Reports.save_reconciliation') ?></button>
                                        <?php if ($approvalStatus === 'pending' && ! empty($row['reconciliation_id']) && ($row['reconciled_by_id'] ?? null) !== ($current_employee_id ?? 0)): ?>
                                            <?= form_open('payment_reconciliation/approve', ['style' => 'display:inline;margin:0;']) ?>
                                                <?= form_hidden('business_date', $business_date) ?>
                                                <?= form_hidden('reconciliation_id', (string) $row['reconciliation_id']) ?>
                                                <button class="btn btn-default btn-xs" type="submit"><?= lang('Reports.approve_reconciliation') ?></button>
                                            <?= form_close() ?>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <p class="text-muted small print_hide" style="margin-top:10px;margin-bottom:0;"><?= lang('Reports.reconciliation_help') ?></p>
            <?php endif; ?>
        </div>
    </div>
</div>

<script type="text/javascript">
function azaPrintReconPdf(button, pdfUrl) {
    if (button) {
        button.disabled = true;
    }
    fetch(pdfUrl, { credentials: 'same-origin' })
        .then((response) => {
            const contentType = response.headers.get('content-type') || '';
            if (!response.ok || !contentType.toLowerCase().includes('pdf')) {
                throw new Error('PDF unavailable');
            }
            return response.blob();
        })
        .then((blob) => {
            const blobUrl = URL.createObjectURL(blob);
            let frame = document.getElementById('aza_recon_pdf_frame');
            if (frame) {
                frame.remove();
            }
            frame = document.createElement('iframe');
            frame.id = 'aza_recon_pdf_frame';
            frame.style.position = 'fixed';
            frame.style.right = '0';
            frame.style.bottom = '0';
            frame.style.width = '0';
            frame.style.height = '0';
            frame.style.border = '0';
            frame.onload = () => {
                try {
                    frame.contentWindow.focus();
                    frame.contentWindow.print();
                } catch (e) {
                    window.open(blobUrl, '_blank');
                }
                setTimeout(() => URL.revokeObjectURL(blobUrl), 60000);
            };
            frame.src = blobUrl;
            document.body.appendChild(frame);
        })
        .catch(() => window.print())
        .finally(() => {
            if (button) {
                button.disabled = false;
            }
        });
}

$(document).ready(function () {
    const updateRowVariance = ($input) => {
        const expected = parseFloat($input.data('expected')) || 0;
        const raw = $input.val();
        const $cell = $input.closest('tr').find('.recon-variance-cell');
        if (raw === '') {
            $cell.html('<strong>—</strong>').removeClass('text-success text-danger');
            return;
        }
        const collected = parseFloat(raw) || 0;
        const variance = collected - expected;
        $cell
            .html('<strong>' + variance.toFixed(2) + '</strong>')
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

    const applyFilters = () => {
        const locId = $('#reconLocationFilter').val() || '';
        const q = ($('#aza-pr-search').val() || '').toLowerCase().trim();
        $('#reconciliation_table tbody tr.js-pr-row').each(function () {
            const matchLoc = !locId || String($(this).data('location-id')) === locId;
            const matchQ = q === '' || ($(this).text() || '').toLowerCase().includes(q);
            $(this).toggle(matchLoc && matchQ);
        });
    };

    $('#reconLocationFilter').on('change', applyFilters);
    $('#aza-pr-search').on('input', applyFilters);
});
</script>

<?= view('partial/footer') ?>
