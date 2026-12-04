<?php
/**
 * @var array       $assets
 * @var string|null $success
 * @var string|null $error
 */

use App\Libraries\AzaIcons;

$totalAssetValue = 0.0;
$activeCount     = 0;
foreach ($assets as $asset) {
    $totalAssetValue += (float) ($asset['purchase_cost'] ?? 0);
    if (in_array((string) ($asset['status'] ?? 'active'), ['active', 'available'], true)) {
        $activeCount++;
    }
}
$categoryLabels = [
    'it_equipment' => 'IT Equipment',
    'vehicle'      => 'Vehicle',
    'building'     => 'Building / Facility',
    'furniture'    => 'Furniture',
];
$pdfUrl = site_url('asset_register/pdf');
?>

<?= view('partial/header') ?>

<div class="aza-accounting-shell aza-fullbleed">
    <!-- Odoo Control Panel -->
    <div class="aza-acc-cp print_hide">
        <div class="aza-acc-cp-left">
            <a href="<?= site_url('accounting') ?>" class="btn btn-default btn-sm aza-acc-d-only">Overview</a>
            <h1 class="aza-acc-title">Fixed Asset Register</h1>
        </div>
        <div class="aza-acc-cp-right">
            <a href="<?= esc($pdfUrl, 'attr') ?>" target="_blank" class="btn btn-default btn-sm" style="display:inline-flex;align-items:center;gap:5px;">
                <?= AzaIcons::ui('download', 15) ?>
                <span>PDF</span>
            </a>
            <button type="button" onclick="azaPrintAssetsPdf(this, <?= esc(json_encode($pdfUrl), 'attr') ?>)" class="btn btn-primary btn-sm" style="display:inline-flex;align-items:center;gap:5px;">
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

        <!-- Single-Row Action & Filter Bar -->
        <div class="print_hide" style="display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:10px;background:#fff;border:1px solid #e5e7eb;border-radius:6px;padding:10px 14px;margin-bottom:14px;">
            <div style="display:flex;align-items:center;gap:8px;flex-wrap:wrap;">
                <button type="button" class="btn btn-primary btn-sm" data-toggle="collapse" data-target="#aza-asset-new-wrap" aria-expanded="false">
                    <?= AzaIcons::ui('plus', 14) ?> Register Asset
                </button>
                <select id="assetCategoryFilter" class="form-control input-sm" style="width:auto;">
                    <option value="">All Categories</option>
                    <?php foreach ($categoryLabels as $catKey => $catLabel): ?>
                        <option value="<?= esc($catKey) ?>"><?= esc($catLabel) ?></option>
                    <?php endforeach; ?>
                </select>
                <input type="text" id="aza-asset-search" class="form-control input-sm" placeholder="Search tag, name, or serial #..." style="width:230px;">
            </div>
            <span class="aza-pill is-info"><?= count($assets) ?> Assets</span>
        </div>

        <!-- KPI Summary Strip -->
        <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(190px,1fr));gap:12px;margin-bottom:16px;">
            <div style="background:#fff;border:1px solid #e5e7eb;border-radius:6px;padding:12px 14px;">
                <div style="font-size:11px;text-transform:uppercase;letter-spacing:0.04em;color:#6b7280;">Total Registered Assets</div>
                <div style="font-size:18px;font-weight:700;color:#111827;margin-top:2px;"><?= count($assets) ?></div>
            </div>
            <div style="background:#fff;border:1px solid #e5e7eb;border-radius:6px;padding:12px 14px;">
                <div style="font-size:11px;text-transform:uppercase;letter-spacing:0.04em;color:#6b7280;">Active / Available</div>
                <div style="font-size:18px;font-weight:700;color:#059669;margin-top:2px;"><?= $activeCount ?></div>
            </div>
            <div style="background:#fff;border:1px solid #e5e7eb;border-radius:6px;padding:12px 14px;">
                <div style="font-size:11px;text-transform:uppercase;letter-spacing:0.04em;color:#6b7280;">Total Acquisition Cost</div>
                <div style="font-size:18px;font-weight:700;color:#0284c7;margin-top:2px;"><?= esc(to_currency($totalAssetValue)) ?></div>
            </div>
        </div>

        <!-- Collapsible Odoo Sheet: Register Asset -->
        <div id="aza-asset-new-wrap" class="collapse print_hide" style="margin-bottom:16px;">
            <div class="aza-doc-sheet" style="padding:18px 24px;">
                <div class="aza-doc-overline">Asset Management</div>
                <h2 style="margin:2px 0 12px;font-size:18px;font-weight:700;color:#111827;">Register Fixed Asset</h2>
                <?= form_open('asset_register/register') ?>
                    <?= csrf_field() ?>
                    <div class="aza-doc-fields">
                        <div class="aza-doc-field">
                            <label>Asset Tag # *</label>
                            <input type="text" name="asset_tag" class="form-control input-sm" placeholder="AST-001" required>
                        </div>
                        <div class="aza-doc-field">
                            <label>Asset Name *</label>
                            <input type="text" name="name" class="form-control input-sm" placeholder="e.g. Dell POS Terminal" required>
                        </div>
                        <div class="aza-doc-field">
                            <label>Category</label>
                            <select name="category" class="form-control input-sm">
                                <?php foreach ($categoryLabels as $catKey => $catLabel): ?>
                                    <option value="<?= esc($catKey) ?>"><?= esc($catLabel) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="aza-doc-field">
                            <label>Serial # &amp; Purchase Cost</label>
                            <div style="display:flex;gap:6px;">
                                <input type="text" name="serial_no" class="form-control input-sm" placeholder="Serial number">
                                <input type="number" step="0.01" min="0" name="purchase_cost" class="form-control input-sm" placeholder="0.00" value="0">
                            </div>
                        </div>
                    </div>
                    <div style="margin-top:14px;display:flex;justify-content:flex-end;">
                        <button type="submit" class="btn btn-primary btn-sm"><?= AzaIcons::ui('check', 14) ?> Save Asset</button>
                    </div>
                <?= form_close() ?>
            </div>
        </div>

        <!-- Odoo Paper Sheet: Assets Table -->
        <div class="aza-doc-sheet" style="padding:18px 24px;">
            <div class="table-responsive">
                <table id="assets_table" class="aza-lines-table">
                    <thead>
                        <tr>
                            <th>Asset Tag</th>
                            <th>Name</th>
                            <th>Category</th>
                            <th>Serial #</th>
                            <th class="text-right">Purchase Cost</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($assets)): ?>
                            <tr><td colspan="6" class="text-center text-muted" style="padding:24px;">No assets registered yet. Click <strong>Register Asset</strong> above to add one.</td></tr>
                        <?php else: ?>
                            <?php foreach ($assets as $asset): ?>
                                <?php
                                $cat       = (string) ($asset['category'] ?? '');
                                $statusVal = (string) ($asset['status'] ?? 'active');
                                $pillClass = in_array($statusVal, ['active', 'available'], true) ? 'is-success' : '';
                                ?>
                                <tr class="js-asset-row" data-category="<?= esc($cat) ?>">
                                    <td><code><?= esc($asset['asset_tag']) ?></code></td>
                                    <td><strong><?= esc($asset['name']) ?></strong></td>
                                    <td><span class="aza-pill is-info"><?= esc($categoryLabels[$cat] ?? ucwords(str_replace('_', ' ', $cat))) ?></span></td>
                                    <td class="text-muted"><?= esc($asset['serial_no'] ?: '—') ?></td>
                                    <td class="text-right"><strong><?= esc(to_currency((float) $asset['purchase_cost'])) ?></strong></td>
                                    <td><span class="aza-pill <?= esc($pillClass) ?>"><?= esc(ucfirst($statusVal)) ?></span></td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<script type="text/javascript">
function azaPrintAssetsPdf(button, pdfUrl) {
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
            let frame = document.getElementById('aza_assets_pdf_frame');
            if (frame) {
                frame.remove();
            }
            frame = document.createElement('iframe');
            frame.id = 'aza_assets_pdf_frame';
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
    const applyFilters = () => {
        const cat = $('#assetCategoryFilter').val() || '';
        const q = ($('#aza-asset-search').val() || '').toLowerCase().trim();
        $('#assets_table tbody tr.js-asset-row').each(function () {
            const matchCat = !cat || String($(this).data('category')) === cat;
            const matchQ = q === '' || ($(this).text() || '').toLowerCase().includes(q);
            $(this).toggle(matchCat && matchQ);
        });
    };

    $('#assetCategoryFilter').on('change', applyFilters);
    $('#aza-asset-search').on('input', applyFilters);
});
</script>

<?= view('partial/footer') ?>
