<?php
/** @var array $doc */
$showPrices   = (bool) ($doc['show_prices'] ?? true);
$showSku      = (bool) ($doc['show_sku'] ?? false);
$showDiscount = (bool) ($doc['show_discount'] ?? false);
$showTax      = (bool) ($doc['show_tax'] ?? false);
$qtyColumns   = (string) ($doc['qty_columns'] ?? 'single');
$logoSrc      = ! empty($doc['logo_data_uri']) ? (string) $doc['logo_data_uri'] : (string) ($doc['logo_url'] ?? '');
$metaRows     = $doc['meta_rows'] ?? [
    ['label' => (string) ($doc['number_label'] ?? 'Ref #'), 'value' => (string) ($doc['number'] ?? '')],
    ['label' => (string) ($doc['date_label'] ?? 'Date'), 'value' => (string) ($doc['date'] ?? '')],
];
if (empty($doc['meta_rows']) && ! empty($doc['valid_until'])) {
    $metaRows[] = ['label' => (string) ($doc['due_label'] ?? 'Valid Until'), 'value' => (string) $doc['valid_until']];
}
$labelBg = match ((string) ($doc['status_tone'] ?? 'default')) {
    'success' => '#dff0d8',
    'warning' => '#fcf8e3',
    'danger'  => '#f2dede',
    'info'    => '#d9edf7',
    default   => '#f5f5f5',
};
$labelFg = match ((string) ($doc['status_tone'] ?? 'default')) {
    'success' => '#3c763d',
    'warning' => '#8a6d3b',
    'danger'  => '#a94442',
    'info'    => '#31708f',
    default   => '#333333',
};
$contactLine = implode(' · ', array_filter([
    $doc['company_phone'] ?? '',
    $doc['company_email'] ?? '',
    $doc['company_website'] ?? '',
    ! empty($doc['company_tax_id']) ? ('TIN: ' . $doc['company_tax_id']) : '',
]));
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
            font-size: 11px;
            color: #333333;
            line-height: 1.42;
            margin: 0;
            padding: 0;
        }
        table {
            width: 100%;
            border-collapse: collapse;
        }
        .text-right { text-align: right; white-space: nowrap; }
        .text-center { text-align: center; }
        .text-muted { color: #777777; }
        .small { font-size: 9.5px; }
        .panel-hdr {
            background-color: #f5f5f5;
            border: 1px solid #dddddd;
            padding: 8px 10px;
            margin-bottom: 12px;
        }
        .doc-title {
            font-size: 15px;
            font-weight: bold;
            color: #333333;
        }
        .status-label {
            display: inline-block;
            padding: 2px 7px;
            font-size: 9px;
            font-weight: bold;
            border-radius: 3px;
            border: 1px solid #dddddd;
            background-color: <?= $labelBg ?>;
            color: <?= $labelFg ?>;
        }
        .bs-table {
            border: 1px solid #dddddd;
            margin-bottom: 12px;
        }
        .bs-table th {
            background-color: #f5f5f5;
            color: #333333;
            font-weight: bold;
            padding: 6px 7px;
            border: 1px solid #dddddd;
            border-bottom: 2px solid #dddddd;
            font-size: 10px;
            text-align: left;
        }
        .bs-table td {
            padding: 6px 7px;
            border: 1px solid #dddddd;
            vertical-align: top;
            font-size: 10.5px;
        }
        .bs-table tr.striped td {
            background-color: #f9f9f9;
        }
        .bs-table tr.active td,
        .bs-table tr.active th {
            background-color: #f5f5f5;
            font-weight: bold;
        }
        .sign-line {
            border-top: 1px solid #cccccc;
            margin-top: 24px;
            padding-top: 4px;
        }
    </style>
</head>
<body>
    <div class="panel-hdr">
        <table>
            <tr>
                <td class="doc-title">
                    <?= esc((string) ($doc['title'] ?? 'Document')) ?>
                    <?php if (! empty($doc['number'])): ?>
                        <span class="text-muted" style="font-weight:normal;"> &mdash; <?= esc((string) $doc['number']) ?></span>
                    <?php endif; ?>
                </td>
                <td class="text-right">
                    <?php if (! empty($doc['status'])): ?>
                        <span class="status-label"><?= esc((string) $doc['status']) ?></span>
                    <?php endif; ?>
                </td>
            </tr>
        </table>
    </div>

    <table style="margin-bottom:12px;">
        <tr>
            <td style="width:52%; vertical-align:top; padding-right:12px;">
                <?php if ($logoSrc !== ''): ?>
                    <img src="<?= esc($logoSrc, 'attr') ?>" alt="Logo" style="max-height:48px; max-width:170px; margin-bottom:6px;"><br>
                <?php endif; ?>
                <div style="font-size:14px; font-weight:bold; margin-bottom:3px;"><?= esc((string) ($doc['company_name'] ?? '')) ?></div>
                <?php if (! empty($doc['company_address'])): ?>
                    <div class="small text-muted" style="margin-bottom:3px;"><?= nl2br(esc((string) $doc['company_address'])) ?></div>
                <?php endif; ?>
                <?php if ($contactLine !== ''): ?>
                    <div class="small text-muted"><?= esc($contactLine) ?></div>
                <?php endif; ?>
            </td>
            <td style="width:48%; vertical-align:top;">
                <table class="bs-table" style="margin-bottom:0;">
                    <?php foreach ($metaRows as $mRow): ?>
                        <tr>
                            <th style="width:44%;"><?= esc((string) $mRow['label']) ?></th>
                            <td class="text-right"><strong><?= esc((string) $mRow['value']) ?></strong></td>
                        </tr>
                    <?php endforeach; ?>
                </table>
            </td>
        </tr>
    </table>

    <table style="margin-bottom:12px;">
        <tr>
            <td style="width:<?= ! empty($doc['secondary_lines']) ? '49%' : '100%' ?>; vertical-align:top; <?= ! empty($doc['secondary_lines']) ? 'padding-right:8px;' : '' ?>">
                <table class="bs-table" style="margin-bottom:0;">
                    <thead>
                        <tr><th><?= esc((string) ($doc['party_label'] ?? 'Bill To')) ?></th></tr>
                    </thead>
                    <tbody>
                        <tr><td><?= nl2br(esc((string) ($doc['party_info'] ?? ''))) ?></td></tr>
                    </tbody>
                </table>
            </td>
            <?php if (! empty($doc['secondary_lines'])): ?>
                <td style="width:51%; vertical-align:top; padding-left:8px;">
                    <table class="bs-table" style="margin-bottom:0;">
                        <thead>
                            <tr><th colspan="2"><?= esc((string) ($doc['secondary_label'] ?? 'Details')) ?></th></tr>
                        </thead>
                        <tbody>
                            <?php foreach ($doc['secondary_lines'] as $sLine): ?>
                                <tr>
                                    <td class="text-muted" style="width:46%;"><?= esc((string) $sLine['label']) ?></td>
                                    <td class="text-right"><strong><?= esc((string) $sLine['value']) ?></strong></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </td>
            <?php endif; ?>
        </tr>
    </table>

    <table class="bs-table">
        <thead>
            <tr>
                <th class="text-center" style="width:5%;">#</th>
                <?php if ($showSku): ?>
                    <th style="width:14%;">Item #</th>
                <?php endif; ?>
                <th>Description</th>
                <?php if ($qtyColumns === 'delivery'): ?>
                    <th class="text-center" style="width:10%;">Ordered</th>
                    <th class="text-center" style="width:10%;">Delivered</th>
                    <th class="text-center" style="width:10%;">Remaining</th>
                <?php elseif ($qtyColumns === 'lpo'): ?>
                    <th class="text-center" style="width:9%;">Ordered</th>
                    <th class="text-center" style="width:9%;">Received</th>
                <?php else: ?>
                    <th class="text-center" style="width:9%;">Qty</th>
                <?php endif; ?>
                <?php if ($showPrices): ?>
                    <th class="text-right" style="width:13%;">Price</th>
                    <?php if ($showDiscount): ?>
                        <th class="text-right" style="width:9%;">Disc</th>
                    <?php endif; ?>
                    <?php if ($showTax): ?>
                        <th class="text-right" style="width:10%;">Tax</th>
                    <?php endif; ?>
                    <th class="text-right" style="width:14%;">Total</th>
                <?php endif; ?>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($doc['items'] ?? [] as $idx => $item): ?>
                <tr class="<?= $idx % 2 === 1 ? 'striped' : '' ?>">
                    <td class="text-center"><?= $idx + 1 ?></td>
                    <?php if ($showSku): ?>
                        <td><?= esc((string) ($item['sku'] ?? '-')) ?></td>
                    <?php endif; ?>
                    <td>
                        <strong><?= esc((string) ($item['name'] ?? '')) ?></strong>
                        <?php if (! empty($item['description']) && $item['description'] !== ($item['name'] ?? '')): ?>
                            <div class="small text-muted"><?= nl2br(esc((string) $item['description'])) ?></div>
                        <?php endif; ?>
                        <?php if (! empty($item['meta'])): ?>
                            <div class="small text-muted"><?= esc((string) $item['meta']) ?></div>
                        <?php endif; ?>
                    </td>
                    <?php if ($qtyColumns === 'delivery'): ?>
                        <td class="text-center"><?= esc((string) ($item['ordered_qty'] ?? ($item['qty'] ?? '0'))) ?></td>
                        <td class="text-center"><strong><?= esc((string) ($item['delivered_qty'] ?? ($item['qty'] ?? '0'))) ?></strong></td>
                        <td class="text-center"><?= esc((string) ($item['remaining_qty'] ?? '0')) ?></td>
                    <?php elseif ($qtyColumns === 'lpo'): ?>
                        <td class="text-center"><strong><?= esc((string) ($item['ordered_qty'] ?? ($item['qty'] ?? '0'))) ?></strong></td>
                        <td class="text-center"><?= esc((string) ($item['delivered_qty'] ?? '0')) ?></td>
                    <?php else: ?>
                        <td class="text-center"><?= esc((string) ($item['qty'] ?? '1')) ?></td>
                    <?php endif; ?>
                    <?php if ($showPrices): ?>
                        <td class="text-right"><?= esc((string) ($item['price'] ?? '')) ?></td>
                        <?php if ($showDiscount): ?>
                            <td class="text-right"><?= esc((string) ($item['discount'] ?? '-')) ?></td>
                        <?php endif; ?>
                        <?php if ($showTax): ?>
                            <td class="text-right"><?= esc((string) ($item['tax'] ?? '-')) ?></td>
                        <?php endif; ?>
                        <td class="text-right"><strong><?= esc((string) ($item['total'] ?? '')) ?></strong></td>
                    <?php endif; ?>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>

    <table style="margin-bottom:12px;">
        <tr>
            <td style="width:52%; vertical-align:top; padding-right:12px;">
                <?php if (! empty($doc['bank_details'])): ?>
                    <div class="small" style="margin-bottom:6px;">
                        <strong>Payment Details:</strong><br>
                        <?= nl2br(esc((string) $doc['bank_details'])) ?>
                    </div>
                <?php endif; ?>
                <?php if (! empty($doc['comments'])): ?>
                    <div class="small" style="margin-bottom:6px;">
                        <strong>Comments:</strong><br>
                        <?= nl2br(esc((string) $doc['comments'])) ?>
                    </div>
                <?php endif; ?>
                <?php if (! empty($doc['terms'])): ?>
                    <div class="small text-muted" style="margin-bottom:6px;">
                        <strong>Terms &amp; Conditions:</strong><br>
                        <?= nl2br(esc((string) $doc['terms'])) ?>
                    </div>
                <?php endif; ?>
                <?php if (! empty($doc['barcode_html'])): ?>
                    <div style="margin-top:6px;"><?= $doc['barcode_html'] ?></div>
                <?php endif; ?>
            </td>
            <td style="width:48%; vertical-align:top;">
                <?php if (! empty($doc['totals'])): ?>
                    <table class="bs-table" style="margin-bottom:0;">
                        <?php foreach ($doc['totals'] as $row): ?>
                            <?php $isGrand = ! empty($row['is_grand']); ?>
                            <tr class="<?= $isGrand ? 'active' : '' ?>">
                                <td><?= esc((string) $row['label']) ?></td>
                                <td class="text-right"><strong><?= esc((string) $row['value']) ?></strong></td>
                            </tr>
                        <?php endforeach; ?>
                    </table>
                <?php endif; ?>
            </td>
        </tr>
    </table>

    <?php if (! empty($doc['signatures'])): ?>
        <table>
            <tr>
                <?php $colWidth = (int) floor(100 / count($doc['signatures'])); ?>
                <?php foreach ($doc['signatures'] as $sig): ?>
                    <td style="width:<?= $colWidth ?>%; vertical-align:bottom; padding-right:12px;">
                        <div class="sign-line small">
                            <strong><?= esc((string) $sig['role']) ?></strong>
                            <?php if (! empty($sig['name'])): ?>
                                <br><?= esc((string) $sig['name']) ?>
                            <?php endif; ?>
                            <br><span class="text-muted"><?= esc((string) ($sig['caption'] ?? 'Signature & Date')) ?></span>
                        </div>
                    </td>
                <?php endforeach; ?>
            </tr>
        </table>
    <?php endif; ?>
</body>
</html>
