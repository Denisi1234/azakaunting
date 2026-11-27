<?php
/**
 * @var array       $doc
 * @var string|null $actionsHtml
 * @var string|null $tableId
 * @var string|null $exportFileName
 * @var bool|null   $usePrintDoc
 */

use Config\OSPOS;

$showPrices   = (bool) ($doc['show_prices'] ?? true);
$showSku      = (bool) ($doc['show_sku'] ?? false);
$showDiscount = (bool) ($doc['show_discount'] ?? false);
$showTax      = (bool) ($doc['show_tax'] ?? false);
$qtyColumns   = (string) ($doc['qty_columns'] ?? 'single');
$metaRows     = $doc['meta_rows'] ?? [
    ['label' => (string) ($doc['number_label'] ?? 'Ref #'), 'value' => (string) ($doc['number'] ?? '')],
    ['label' => (string) ($doc['date_label'] ?? 'Date'), 'value' => (string) ($doc['date'] ?? '')],
];
if (empty($doc['meta_rows']) && ! empty($doc['valid_until'])) {
    $metaRows[] = ['label' => (string) ($doc['due_label'] ?? 'Valid Until'), 'value' => (string) $doc['valid_until']];
}
$osposSettings = config(OSPOS::class)->settings ?? [];
$logoUrl       = ! empty($doc['logo_url'])
    ? (string) $doc['logo_url']
    : (! empty($osposSettings['company_logo']) ? base_url('uploads/' . esc($osposSettings['company_logo'], 'url')) : '');
$stampFile     = (string) ($osposSettings['company_stamp'] ?? '');
$minRows       = 10;
$colCount      = 2 + ($showSku ? 1 : 0)
    + ($qtyColumns === 'delivery' ? 3 : ($qtyColumns === 'lpo' ? 2 : 1))
    + ($showPrices ? (2 + ($showDiscount ? 1 : 0) + ($showTax ? 1 : 0)) : 0);
?>

<div id="title_bar" class="btn-toolbar print_hide" style="margin-bottom: 12px;">
    <div class="pull-right">
        <?php if (! empty($actionsHtml)): ?>
            <?= $actionsHtml ?>
        <?php endif; ?>
        <button type="button" class="btn btn-info btn-sm" id="show_print_button" onclick="<?= ! empty($usePrintDoc) ? 'printdoc();' : 'window.print();' ?>">
            <span class="glyphicon glyphicon-print">&nbsp;</span><?= lang('Common.print') ?>
        </button>
    </div>
</div>

<style>
    .doc-sheet {
        position: relative;
        overflow: hidden;
        max-width: 820px;
        margin: 0 auto 24px auto;
        background: #ffffff;
        padding: 32px 38px;
        border: 1px solid #d1d5db;
        color: #111827;
        font-family: Calibri, "Segoe UI", Arial, sans-serif;
        font-size: 13px;
        line-height: 1.4;
    }
    .doc-watermark {
        position: absolute;
        top: 50%;
        left: 50%;
        transform: translate(-50%, -50%);
        width: 340px;
        max-width: 60%;
        opacity: 0.09;
        pointer-events: none;
        z-index: 5;
    }
    .doc-header {
        display: flex;
        justify-content: space-between;
        align-items: flex-start;
        margin-bottom: 14px;
    }
    .doc-brand {
        display: flex;
        align-items: center;
        gap: 14px;
        margin-bottom: 8px;
    }
    .doc-brand-logo {
        max-height: 76px;
        max-width: 150px;
        object-fit: contain;
        flex-shrink: 0;
    }
    .doc-brand-text {
        border-left: 2px solid #3b4f81;
        padding-left: 12px;
    }
    .doc-company-name {
        font-size: 24px;
        font-weight: 700;
        color: #2c3e75;
        margin: 0 0 2px 0;
        line-height: 1.15;
    }
    .doc-company-meta {
        font-size: 12.5px;
        color: #111827;
    }
    .doc-title-col {
        text-align: right;
        min-width: 245px;
    }
    .doc-title {
        font-size: 28px;
        font-weight: 700;
        color: #7f94bd;
        letter-spacing: 0.8px;
        text-transform: uppercase;
        margin: 0 0 12px 0;
        line-height: 1;
    }
    .doc-meta-table {
        width: 100%;
        border-collapse: collapse;
        font-size: 12px;
    }
    .doc-meta-table td.meta-label {
        text-align: right;
        padding: 2px 8px 2px 0;
        font-weight: 600;
        color: #111827;
        text-transform: uppercase;
    }
    .doc-meta-table td.meta-value {
        border: 1px solid #111827;
        text-align: center;
        padding: 2px 10px;
        min-width: 115px;
        background: #ffffff;
    }
    .doc-section-bar {
        background: #3b4f81;
        color: #ffffff;
        font-weight: 700;
        font-size: 12.5px;
        letter-spacing: 0.4px;
        padding: 4px 8px;
        text-transform: uppercase;
    }
    .doc-party-row {
        display: flex;
        justify-content: space-between;
        gap: 24px;
        margin: 10px 0 18px 0;
    }
    .doc-party-box {
        flex: 0 0 46%;
    }
    .doc-party-details {
        padding: 4px 2px;
        font-size: 12.5px;
        white-space: pre-line;
    }
    .doc-items-table {
        width: 100%;
        border-collapse: collapse;
        border: 1px solid #111827;
        margin-bottom: 0;
    }
    .doc-items-table thead th {
        background: #3b4f81;
        color: #ffffff;
        font-weight: 700;
        font-size: 12px;
        text-transform: uppercase;
        padding: 5px 8px;
        border-bottom: 1px solid #111827;
    }
    .doc-items-table tbody td {
        padding: 4px 8px;
        height: 22px;
        border-left: 1px solid #111827;
        border-right: 1px solid #111827;
        vertical-align: top;
    }
    .doc-items-table tbody tr:nth-child(even) td {
        background: #f2f2f2;
    }
    .doc-items-table tbody tr:nth-child(odd) td {
        background: #ffffff;
    }
    .doc-items-table tbody td.amount-col {
        background: #f2f2f2;
        text-align: right;
    }
    .doc-bottom-row {
        display: flex;
        justify-content: space-between;
        align-items: flex-start;
        margin-top: 12px;
        gap: 24px;
    }
    .doc-terms-box {
        flex: 0 0 60%;
    }
    .doc-terms-body {
        padding: 6px 2px 12px 2px;
        font-size: 12px;
    }
    .doc-terms-body p {
        margin: 0 0 4px 0;
    }
    .doc-totals-box {
        flex: 1 1 auto;
    }
    .doc-totals-table {
        width: 100%;
        border-collapse: collapse;
        font-size: 12.5px;
    }
    .doc-totals-table td {
        padding: 3px 6px;
    }
    .doc-totals-table td.tot-label {
        text-align: left;
    }
    .doc-totals-table td.tot-val {
        text-align: right;
        white-space: nowrap;
    }
    .doc-totals-table tr.grand-total-row td {
        border-top: 3px double #111827;
        font-weight: 700;
        padding-top: 5px;
        padding-bottom: 5px;
    }
    .doc-totals-table tr.grand-total-row td.tot-val {
        background: #d9e1f2;
    }
    .doc-footer {
        text-align: center;
        margin-top: 24px;
        font-size: 12px;
    }
    .doc-footer .thank-you {
        font-weight: 700;
        font-style: italic;
        font-size: 13.5px;
    }
    @media print {
        * { -webkit-print-color-adjust: exact !important; print-color-adjust: exact !important; }
        body { background: #fff !important; }
        .topbar, .ospos-sidebar, .ospos-drawer-backdrop, .print_hide, #debug-icon, #toolbarContainer { display: none !important; }
        .ospos-layout { display: block !important; }
        .ospos-main, .ospos-main .container { width: 100% !important; max-width: 100% !important; margin: 0 !important; padding: 0 !important; }
        .doc-sheet { border: none !important; padding: 0 !important; max-width: 100% !important; margin: 0 !important; background: #ffffff !important; }
        .doc-company-name { color: #2c3e75 !important; }
        .doc-title { color: #7f94bd !important; }
        .doc-brand-text { border-left: 2px solid #3b4f81 !important; }
        .doc-section-bar, .doc-items-table thead th { background: #3b4f81 !important; color: #ffffff !important; }
        .doc-items-table tbody tr:nth-child(even) td { background: #f2f2f2 !important; }
        .doc-items-table tbody tr:nth-child(odd) td { background: #ffffff !important; }
        .doc-items-table tbody td.amount-col { background: #f2f2f2 !important; }
        .doc-totals-table tr.grand-total-row td.tot-val { background: #d9e1f2 !important; }
    }
</style>

<div class="doc-sheet" id="page_wrap">
    <?php if ($logoUrl !== ''): ?>
        <img class="doc-watermark" src="<?= esc($logoUrl, 'attr') ?>" alt="">
    <?php endif; ?>

    <div class="doc-header">
        <div>
            <div class="doc-brand">
                <?php if ($logoUrl !== ''): ?>
                    <img class="doc-brand-logo" src="<?= esc($logoUrl, 'attr') ?>" alt="Logo">
                <?php endif; ?>
                <div class="<?= $logoUrl !== '' ? 'doc-brand-text' : '' ?>">
                    <h1 class="doc-company-name"><?= esc((string) ($doc['company_name'] ?? ($osposSettings['company'] ?? 'Company Name'))) ?></h1>
                    <div class="doc-company-meta">
                        <?php if (! empty($doc['company_address'])): ?>
                            <div><?= nl2br(esc((string) $doc['company_address'])) ?></div>
                        <?php endif; ?>
                        <?php if (! empty($doc['company_website'])): ?>
                            <div>Website: <?= esc((string) $doc['company_website']) ?></div>
                        <?php endif; ?>
                        <?php if (! empty($doc['company_phone'])): ?>
                            <div>Phone: <?= esc((string) $doc['company_phone']) ?></div>
                        <?php endif; ?>
                        <?php if (! empty($doc['company_tax_id'])): ?>
                            <div>TIN: <?= esc((string) $doc['company_tax_id']) ?></div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>

        <div class="doc-title-col">
            <div class="doc-title"><?= esc((string) ($doc['title'] ?? 'DOCUMENT')) ?></div>
            <table class="doc-meta-table">
                <?php foreach ($metaRows as $mRow): ?>
                    <tr>
                        <td class="meta-label"><?= esc((string) $mRow['label']) ?></td>
                        <td class="meta-value"><?= esc((string) $mRow['value']) ?></td>
                    </tr>
                <?php endforeach; ?>
            </table>
        </div>
    </div>

    <div class="doc-party-row">
        <div class="doc-party-box">
            <div class="doc-section-bar"><?= esc((string) ($doc['party_label'] ?? 'CUSTOMER')) ?></div>
            <div class="doc-party-details"><?= esc(trim((string) ($doc['party_info'] ?? ''))) ?: '-' ?></div>
        </div>
        <?php if (! empty($doc['secondary_lines'])): ?>
            <div class="doc-party-box">
                <div class="doc-section-bar"><?= esc((string) ($doc['secondary_label'] ?? 'DETAILS')) ?></div>
                <div class="doc-party-details">
                    <?php foreach ($doc['secondary_lines'] as $sLine): ?>
                        <div><strong><?= esc((string) $sLine['label']) ?>:</strong> <?= esc((string) $sLine['value']) ?></div>
                    <?php endforeach; ?>
                </div>
            </div>
        <?php endif; ?>
    </div>

    <table class="doc-items-table">
        <thead>
            <tr>
                <th style="width: 6%; text-align: center;">#</th>
                <?php if ($showSku): ?>
                    <th style="width: 14%; text-align: left;">SKU</th>
                <?php endif; ?>
                <th style="text-align: left;">DESCRIPTION</th>
                <?php if ($qtyColumns === 'delivery'): ?>
                    <th style="width: 11%; text-align: center;">ORDERED</th>
                    <th style="width: 11%; text-align: center;">DELIVERED</th>
                    <th style="width: 11%; text-align: center;">REMAINING</th>
                <?php elseif ($qtyColumns === 'lpo'): ?>
                    <th style="width: 11%; text-align: center;">ORDERED</th>
                    <th style="width: 11%; text-align: center;">RECEIVED</th>
                <?php else: ?>
                    <th style="width: 10%; text-align: center;">QTY</th>
                <?php endif; ?>
                <?php if ($showPrices): ?>
                    <th style="width: 14%; text-align: right;">UNIT PRICE</th>
                    <?php if ($showDiscount): ?>
                        <th style="width: 10%; text-align: right;">DISC</th>
                    <?php endif; ?>
                    <?php if ($showTax): ?>
                        <th style="width: 10%; text-align: right;">TAX</th>
                    <?php endif; ?>
                    <th style="width: 15%; text-align: right;">AMOUNT</th>
                <?php endif; ?>
            </tr>
        </thead>
        <tbody>
            <?php
            $renderedRows = 0;
            foreach ($doc['items'] ?? [] as $idx => $item):
                $renderedRows++;
            ?>
                <tr>
                    <td style="text-align: center;"><?= $idx + 1 ?></td>
                    <?php if ($showSku): ?>
                        <td><?= esc((string) ($item['sku'] ?? '-')) ?></td>
                    <?php endif; ?>
                    <td>
                        <?= esc((string) ($item['name'] ?? '')) ?>
                        <?php if (! empty($item['description']) && $item['description'] !== ($item['name'] ?? '')): ?>
                            <div style="font-size:11px; color:#4b5563;"><?= nl2br(esc((string) $item['description'])) ?></div>
                        <?php endif; ?>
                    </td>
                    <?php if ($qtyColumns === 'delivery'): ?>
                        <td style="text-align: center;"><?= esc((string) ($item['ordered_qty'] ?? ($item['qty'] ?? '0'))) ?></td>
                        <td style="text-align: center;"><strong><?= esc((string) ($item['delivered_qty'] ?? ($item['qty'] ?? '0'))) ?></strong></td>
                        <td style="text-align: center;"><?= esc((string) ($item['remaining_qty'] ?? '0')) ?></td>
                    <?php elseif ($qtyColumns === 'lpo'): ?>
                        <td style="text-align: center;"><strong><?= esc((string) ($item['ordered_qty'] ?? ($item['qty'] ?? '0'))) ?></strong></td>
                        <td style="text-align: center;"><?= esc((string) ($item['delivered_qty'] ?? '0')) ?></td>
                    <?php else: ?>
                        <td style="text-align: center;"><?= esc((string) ($item['qty'] ?? '1')) ?></td>
                    <?php endif; ?>
                    <?php if ($showPrices): ?>
                        <td style="text-align: right;"><?= esc((string) ($item['price'] ?? '')) ?></td>
                        <?php if ($showDiscount): ?>
                            <td style="text-align: right;"><?= esc((string) ($item['discount'] ?? '')) ?></td>
                        <?php endif; ?>
                        <?php if ($showTax): ?>
                            <td style="text-align: right;"><?= esc((string) ($item['tax'] ?? '')) ?></td>
                        <?php endif; ?>
                        <td class="amount-col"><?= esc((string) ($item['total'] ?? '')) ?></td>
                    <?php endif; ?>
                </tr>
            <?php endforeach; ?>

            <?php for ($i = $renderedRows; $i < $minRows; $i++): ?>
                <tr>
                    <?php for ($c = 0; $c < $colCount; $c++): ?>
                        <td class="<?= ($showPrices && $c === $colCount - 1) ? 'amount-col' : '' ?>"><?= ($showPrices && $c === $colCount - 1) ? '-' : '&nbsp;' ?></td>
                    <?php endfor; ?>
                </tr>
            <?php endfor; ?>
        </tbody>
    </table>

    <?php $isDeliveryNote = ($qtyColumns === 'delivery' || ($doc['doc_kind'] ?? '') === 'delivery_note'); ?>
    <div class="doc-bottom-row">
        <div class="doc-terms-box">
            <?php if ($isDeliveryNote): ?>
                <div class="doc-section-bar">DELIVERY ACKNOWLEDGEMENT &amp; SIGN-OFF</div>
                <div class="doc-terms-body">
                    <p style="font-style: italic; margin-bottom: 10px;">Received the above goods in good order and condition.</p>
                    <table style="width: 100%; border-collapse: collapse; font-size: 12px;">
                        <tr>
                            <td style="padding: 6px 0; width: 55%;"><strong>Received By (Name):</strong> ___________________________</td>
                            <td style="padding: 6px 0;"><strong>Phone / ID:</strong> ___________________</td>
                        </tr>
                        <tr>
                            <td style="padding: 10px 0;"><strong>Receiver Signature:</strong> ____________________________</td>
                            <td style="padding: 10px 0;"><strong>Date:</strong> ________________________</td>
                        </tr>
                        <tr>
                            <td style="padding: 10px 0;"><strong>Dispatched By:</strong> _________________________________</td>
                            <td style="padding: 10px 0;"><strong>Signature:</strong> ____________________</td>
                        </tr>
                    </table>
                </div>
            <?php else: ?>
                <div class="doc-section-bar">BANK DETAILS &amp; PAYMENT TERMS</div>
                <div class="doc-terms-body">
                    <p><strong>Bank / Payment Details:</strong></p>
                    <p><?= nl2br(esc(! empty($osposSettings['quote_payment_details']) ? $osposSettings['quote_payment_details'] : "Payment is due within 30 days of invoice date.\nBank transfer details are available on request.")) ?></p>
                    <p style="margin-top: 6px;"><strong>Payment Terms:</strong></p>
                    <p><?= nl2br(esc(! empty($doc['notes']) ? (string) $doc['notes'] : (! empty($osposSettings['invoice_default_comments']) ? $osposSettings['invoice_default_comments'] : 'Thank you for your business.'))) ?></p>
                </div>
            <?php endif; ?>
        </div>

        <div class="doc-totals-box">
            <?php if (! empty($doc['totals'])): ?>
                <table class="doc-totals-table">
                    <?php foreach ($doc['totals'] as $tRow): ?>
                        <tr class="<?= ! empty($tRow['emphasis']) ? 'grand-total-row' : '' ?>">
                            <td class="tot-label"><?= esc((string) $tRow['label']) ?></td>
                            <td class="tot-val"><?= esc((string) $tRow['value']) ?></td>
                        </tr>
                    <?php endforeach; ?>
                </table>
            <?php endif; ?>
            <div style="margin-top: 14px; text-align: center;">
                <?php if ($stampFile !== ''): ?>
                    <img src="<?= base_url('uploads/' . esc($stampFile, 'url')) ?>" alt="Official Stamp" style="max-height: 95px; max-width: 180px; display: block; margin: 0 auto 4px auto;">
                <?php else: ?>
                    <div style="height: 60px;"></div>
                <?php endif; ?>
                <div style="border-top: 1px solid #111827; padding-top: 3px; font-size: 11.5px; font-weight: 600;">Official Stamp</div>
            </div>
        </div>
    </div>

    <div class="doc-footer">
        <div class="thank-you">Thank You For Your Business!</div>
    </div>
</div>
