<?php
/** @var array $doc */

use Config\OSPOS;

$showPrices    = (bool) ($doc['show_prices'] ?? true);
$showSku       = (bool) ($doc['show_sku'] ?? false);
$showDiscount  = (bool) ($doc['show_discount'] ?? false);
$showTax       = (bool) ($doc['show_tax'] ?? false);
$qtyColumns    = (string) ($doc['qty_columns'] ?? 'single');
$osposSettings = config(OSPOS::class)->settings ?? [];
$logoSrc       = ! empty($doc['logo_data_uri']) ? (string) $doc['logo_data_uri'] : (string) ($doc['logo_url'] ?? '');

if ($logoSrc === '' && ! empty($osposSettings['company_logo'])) {
    $logoPath = FCPATH . 'uploads/' . $osposSettings['company_logo'];
    if (is_file($logoPath)) {
        $ext     = strtolower(pathinfo($logoPath, PATHINFO_EXTENSION));
        $mime    = $ext === 'jpg' ? 'image/jpeg' : ('image/' . $ext);
        $logoSrc = 'data:' . $mime . ';base64,' . base64_encode((string) file_get_contents($logoPath));
    }
}

$stampSrc = '';
if (! empty($osposSettings['company_stamp'])) {
    $stampPath = FCPATH . 'uploads/' . $osposSettings['company_stamp'];
    if (is_file($stampPath)) {
        $ext      = strtolower(pathinfo($stampPath, PATHINFO_EXTENSION));
        $mime     = $ext === 'jpg' ? 'image/jpeg' : ('image/' . $ext);
        $stampSrc = 'data:' . $mime . ';base64,' . base64_encode((string) file_get_contents($stampPath));
    }
}

$metaRows = $doc['meta_rows'] ?? [
    ['label' => (string) ($doc['number_label'] ?? 'Ref #'), 'value' => (string) ($doc['number'] ?? '')],
    ['label' => (string) ($doc['date_label'] ?? 'Date'), 'value' => (string) ($doc['date'] ?? '')],
];
if (empty($doc['meta_rows']) && ! empty($doc['valid_until'])) {
    $metaRows[] = ['label' => (string) ($doc['due_label'] ?? 'Valid Until'), 'value' => (string) $doc['valid_until']];
}

$minRows  = 10;
$colCount = 2 + ($showSku ? 1 : 0)
    + ($qtyColumns === 'delivery' ? 3 : ($qtyColumns === 'lpo' ? 2 : 1))
    + ($showPrices ? (2 + ($showDiscount ? 1 : 0) + ($showTax ? 1 : 0)) : 0);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title><?= esc(($doc['title'] ?? 'Document') . (! empty($doc['number']) ? (' - ' . $doc['number']) : '')) ?></title>
    <style>
        @page { margin: 12mm; }
        body {
            font-family: "DejaVu Sans", Helvetica, Arial, sans-serif;
            font-size: 10.5px;
            color: #111827;
            line-height: 1.4;
            margin: 0;
            padding: 0;
        }
        table { width: 100%; border-collapse: collapse; }
        .watermark {
            position: fixed;
            top: 36%;
            left: 28%;
            width: 44%;
            opacity: 0.08;
            z-index: -1;
        }
        .company-name { font-size: 20px; font-weight: bold; color: #2c3e75; margin: 0 0 2px 0; }
        .doc-title { font-size: 24px; font-weight: bold; color: #7f94bd; text-transform: uppercase; letter-spacing: 0.8px; text-align: right; margin: 0 0 8px 0; }
        .meta-tbl td.m-lbl { text-align: right; padding: 2px 6px 2px 0; font-weight: bold; font-size: 9.5px; text-transform: uppercase; }
        .meta-tbl td.m-val { border: 1px solid #111827; text-align: center; padding: 2px 8px; font-size: 9.5px; width: 105px; }
        .sec-bar { background: #3b4f81; color: #ffffff; font-weight: bold; font-size: 10px; text-transform: uppercase; padding: 4px 8px; letter-spacing: 0.4px; }
        .items-tbl { border: 1px solid #111827; margin-top: 12px; }
        .items-tbl th { background: #3b4f81; color: #ffffff; font-weight: bold; font-size: 9.5px; text-transform: uppercase; padding: 5px 6px; border-bottom: 1px solid #111827; }
        .items-tbl td { padding: 4px 6px; border-left: 1px solid #111827; border-right: 1px solid #111827; vertical-align: top; }
        .items-tbl tr.even td { background: #f2f2f2; }
        .items-tbl td.amt { background: #f2f2f2; text-align: right; white-space: nowrap; }
        .tot-tbl td { padding: 3px 5px; font-size: 10.5px; }
        .tot-tbl tr.grand td { border-top: 2px double #111827; font-weight: bold; padding-top: 5px; }
        .tot-tbl tr.grand td.val { background: #d9e1f2; }
        .footer { text-align: center; margin-top: 22px; font-weight: bold; font-style: italic; font-size: 11.5px; }
    </style>
</head>
<body>
    <?php if ($logoSrc !== ''): ?>
        <img class="watermark" src="<?= $logoSrc ?>" alt="">
    <?php endif; ?>

    <!-- Header -->
    <table>
        <tr>
            <td style="width: 58%; vertical-align: top;">
                <table>
                    <tr>
                        <?php if ($logoSrc !== ''): ?>
                            <td style="width: 115px; vertical-align: middle; padding-right: 10px;">
                                <img src="<?= $logoSrc ?>" alt="Logo" style="max-height: 68px; max-width: 110px;">
                            </td>
                        <?php endif; ?>
                        <td style="vertical-align: middle; <?= $logoSrc !== '' ? 'border-left: 2px solid #3b4f81; padding-left: 10px;' : '' ?>">
                            <div class="company-name"><?= esc((string) ($doc['company_name'] ?? ($osposSettings['company'] ?? 'Company Name'))) ?></div>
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
                        </td>
                    </tr>
                </table>
            </td>
            <td style="width: 42%; vertical-align: top;">
                <div class="doc-title"><?= esc((string) ($doc['title'] ?? 'DOCUMENT')) ?></div>
                <table class="meta-tbl">
                    <?php foreach ($metaRows as $mRow): ?>
                        <tr>
                            <td class="m-lbl"><?= esc((string) $mRow['label']) ?></td>
                            <td class="m-val"><?= esc((string) $mRow['value']) ?></td>
                        </tr>
                    <?php endforeach; ?>
                </table>
            </td>
        </tr>
    </table>

    <!-- Party / Bill To -->
    <table style="margin-top: 12px;">
        <tr>
            <td style="width: 46%; vertical-align: top;">
                <div class="sec-bar"><?= esc((string) ($doc['party_label'] ?? 'CUSTOMER')) ?></div>
                <div style="padding: 4px 2px;"><?= nl2br(esc(trim((string) ($doc['party_info'] ?? '')) ?: '-')) ?></div>
            </td>
            <td style="width: 8%;"></td>
            <td style="width: 46%; vertical-align: top;">
                <?php if (! empty($doc['secondary_lines'])): ?>
                    <div class="sec-bar"><?= esc((string) ($doc['secondary_label'] ?? 'DETAILS')) ?></div>
                    <div style="padding: 4px 2px;">
                        <?php foreach ($doc['secondary_lines'] as $sLine): ?>
                            <div><strong><?= esc((string) $sLine['label']) ?>:</strong> <?= esc((string) $sLine['value']) ?></div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </td>
        </tr>
    </table>

    <!-- Items -->
    <table class="items-tbl">
        <thead>
            <tr>
                <th style="width: 6%; text-align: center;">#</th>
                <?php if ($showSku): ?><th style="width: 14%; text-align: left;">SKU</th><?php endif; ?>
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
                    <?php if ($showDiscount): ?><th style="width: 10%; text-align: right;">DISC</th><?php endif; ?>
                    <?php if ($showTax): ?><th style="width: 10%; text-align: right;">TAX</th><?php endif; ?>
                    <th style="width: 15%; text-align: right;">AMOUNT</th>
                <?php endif; ?>
            </tr>
        </thead>
        <tbody>
            <?php $rendered = 0; foreach ($doc['items'] ?? [] as $idx => $item): $rendered++; ?>
                <tr class="<?= $rendered % 2 === 0 ? 'even' : '' ?>">
                    <td style="text-align: center;"><?= $idx + 1 ?></td>
                    <?php if ($showSku): ?><td><?= esc((string) ($item['sku'] ?? '-')) ?></td><?php endif; ?>
                    <td>
                        <?= esc((string) ($item['name'] ?? '')) ?>
                        <?php if (! empty($item['description']) && $item['description'] !== ($item['name'] ?? '')): ?>
                            <div style="font-size: 9px; color: #4b5563;"><?= nl2br(esc((string) $item['description'])) ?></div>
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
                        <?php if ($showDiscount): ?><td style="text-align: right;"><?= esc((string) ($item['discount'] ?? '')) ?></td><?php endif; ?>
                        <?php if ($showTax): ?><td style="text-align: right;"><?= esc((string) ($item['tax'] ?? '')) ?></td><?php endif; ?>
                        <td class="amt"><?= esc((string) ($item['total'] ?? '')) ?></td>
                    <?php endif; ?>
                </tr>
            <?php endforeach; ?>
            <?php for ($i = $rendered; $i < $minRows; $i++): ?>
                <tr class="<?= ($i + 1) % 2 === 0 ? 'even' : '' ?>">
                    <?php for ($c = 0; $c < $colCount; $c++): ?>
                        <td class="<?= ($showPrices && $c === $colCount - 1) ? 'amt' : '' ?>"><?= ($showPrices && $c === $colCount - 1) ? '-' : '&nbsp;' ?></td>
                    <?php endfor; ?>
                </tr>
            <?php endfor; ?>
        </tbody>
    </table>

    <!-- Bottom: Delivery Sign-Off OR Bank Details / Terms + Totals & Official Stamp -->
    <?php $isDeliveryNote = ($qtyColumns === 'delivery' || ($doc['doc_kind'] ?? '') === 'delivery_note'); ?>
    <table style="margin-top: 12px;">
        <tr>
            <td style="width: 62%; vertical-align: top; padding-right: 16px;">
                <?php if ($isDeliveryNote): ?>
                    <div class="sec-bar">DELIVERY ACKNOWLEDGEMENT &amp; SIGN-OFF</div>
                    <div style="padding: 6px 2px; font-size: 9.5px;">
                        <div style="font-style: italic; margin-bottom: 10px;">Received the above goods in good order and condition.</div>
                        <table>
                            <tr>
                                <td style="padding: 5px 0; width: 58%;"><strong>Received By (Name):</strong> ______________________</td>
                                <td style="padding: 5px 0;"><strong>Phone / ID:</strong> _______________</td>
                            </tr>
                            <tr>
                                <td style="padding: 9px 0;"><strong>Receiver Signature:</strong> _______________________</td>
                                <td style="padding: 9px 0;"><strong>Date:</strong> ____________________</td>
                            </tr>
                            <tr>
                                <td style="padding: 9px 0;"><strong>Dispatched By:</strong> ___________________________</td>
                                <td style="padding: 9px 0;"><strong>Signature:</strong> ________________</td>
                            </tr>
                        </table>
                    </div>
                <?php else: ?>
                    <div class="sec-bar">BANK DETAILS &amp; PAYMENT TERMS</div>
                    <div style="padding: 6px 2px; font-size: 9.5px;">
                        <div style="margin-bottom: 4px;"><strong>Bank / Payment Details:</strong></div>
                        <div style="margin-bottom: 6px;"><?= nl2br(esc(! empty($osposSettings['quote_payment_details']) ? $osposSettings['quote_payment_details'] : "Payment is due within 30 days of invoice date.\nBank transfer details are available on request.")) ?></div>
                        <div style="margin-bottom: 2px;"><strong>Payment Terms:</strong></div>
                        <div><?= nl2br(esc(! empty($doc['notes']) ? (string) $doc['notes'] : (! empty($osposSettings['invoice_default_comments']) ? $osposSettings['invoice_default_comments'] : 'Thank you for your business.'))) ?></div>
                    </div>
                <?php endif; ?>
            </td>
            <td style="width: 38%; vertical-align: top;">
                <?php if (! empty($doc['totals'])): ?>
                    <table class="tot-tbl">
                        <?php foreach ($doc['totals'] as $tRow): ?>
                            <tr class="<?= ! empty($tRow['emphasis']) ? 'grand' : '' ?>">
                                <td><?= esc((string) $tRow['label']) ?></td>
                                <td class="val" style="text-align: right; white-space: nowrap;"><?= esc((string) $tRow['value']) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </table>
                <?php endif; ?>
                <div style="margin-top: 14px; text-align: center;">
                    <?php if ($stampSrc !== ''): ?>
                        <img src="<?= $stampSrc ?>" alt="Official Stamp" style="max-height: 85px; max-width: 160px; display: block; margin: 0 auto 4px auto;">
                    <?php else: ?>
                        <div style="height: 50px;"></div>
                    <?php endif; ?>
                    <div style="border-top: 1px solid #111827; padding-top: 3px; font-size: 9.5px; font-weight: bold;">Official Stamp</div>
                </div>
            </td>
        </tr>
    </table>

    <div class="footer">Thank You For Your Business!</div>
</body>
</html>
