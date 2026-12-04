<?php
$showPrices   = $doc['show_prices'] ?? true;
$showSku      = ! empty($doc['show_sku']);
$showDiscount = ! empty($doc['show_discount']) && $showPrices;
$showTax      = ! empty($doc['show_tax']) && $showPrices;
$amountOnly   = ! empty($doc['amount_only']);
$isDelivery   = ($doc['qty_columns'] ?? '') === 'delivery';
$isStatement  = ($doc['qty_columns'] ?? '') === 'statement';
$layoutKey    = (string) ($odooLayout ?? 'light');
$isCustomItem = ! $amountOnly && ! $isDelivery && ! $isStatement;
$itemVariant  = $isCustomItem ? $layoutKey : 'standard';
$items        = $doc['items'] ?? [];
?>
<table<?= ! empty($tableId) ? ' id="' . esc($tableId, 'attr') . '"' : '' ?> class="report-lines report-lines--<?= esc($itemVariant, 'attr') ?>">
    <thead>
    <tr>
        <?php if ($amountOnly): ?>
            <th>Description</th>
            <th class="num">Amount</th>
        <?php elseif ($isDelivery): ?>
            <th>Description</th>
            <th class="num">Ordered</th>
            <th class="num">Delivered</th>
            <th class="num">Remaining</th>
        <?php elseif ($isStatement): ?>
            <th>Description</th>
            <th>Date</th>
            <th class="num">Charges (Debit)</th>
            <th class="num">Payments (Credit)</th>
            <th class="num">Balance</th>
        <?php elseif ($itemVariant === 'jobarn'): ?>
            <th style="width:5%;">#</th>
            <th style="width:24%;">Item</th>
            <th style="width:33%;">Description</th>
            <th class="num" style="width:8%;">Qty</th>
            <?php if ($showPrices): ?>
                <th class="num" style="width:14%;">Rate</th>
                <?php if ($showDiscount): ?><th class="num" style="width:8%;">Disc.</th><?php endif; ?>
                <th class="num" style="width:16%;"><?= $showTax ? 'Amount Net Tax' : 'Amount' ?></th>
            <?php endif; ?>
        <?php elseif ($itemVariant === 'wave'): ?>
            <th style="width:24%;">Item</th>
            <th style="width:32%;">Description</th>
            <th class="num" style="width:8%;">Qty</th>
            <?php if ($showPrices): ?>
                <th class="num" style="width:13%;">Rate</th>
                <?php if ($showDiscount): ?><th class="num" style="width:8%;">Disc.</th><?php endif; ?>
                <?php if ($showTax): ?><th class="num" style="width:10%;">Tax</th><?php endif; ?>
                <th class="num" style="width:13%;">Amount</th>
            <?php endif; ?>
        <?php elseif ($itemVariant === 'folder'): ?>
            <th style="width:5%;">#</th>
            <th style="width:14%;">Code</th>
            <th style="width:41%;">Item &amp; Description</th>
            <th class="num" style="width:8%;">Qty</th>
            <?php if ($showPrices): ?>
                <th class="num" style="width:15%;">Rate</th>
                <?php if ($showDiscount): ?><th class="num" style="width:8%;">Disc.</th><?php endif; ?>
                <th class="num" style="width:17%;">Amount</th>
            <?php endif; ?>
        <?php elseif ($itemVariant === 'lines'): ?>
            <th style="width:5%;">#</th>
            <th style="width:22%;">Item</th>
            <th style="width:29%;">Description</th>
            <th class="num" style="width:8%;">Qty</th>
            <?php if ($showPrices): ?>
                <th class="num" style="width:13%;">Unit Price</th>
                <?php if ($showDiscount): ?><th class="num" style="width:8%;">Disc.</th><?php endif; ?>
                <?php if ($showTax): ?><th class="num" style="width:10%;">Tax</th><?php endif; ?>
                <th class="num" style="width:13%;">Amount</th>
            <?php endif; ?>
        <?php elseif ($itemVariant === 'bubble'): ?>
            <th style="width:7%;">No.</th>
            <th style="width:43%;">Item</th>
            <th class="num" style="width:9%;">Qty</th>
            <?php if ($showPrices): ?>
                <th class="num" style="width:14%;">Price</th>
                <?php if ($showDiscount): ?><th class="num" style="width:8%;">Disc.</th><?php endif; ?>
                <?php if ($showTax): ?><th class="num" style="width:11%;">Tax</th><?php endif; ?>
                <th class="num" style="width:16%;">Line Total</th>
            <?php endif; ?>
        <?php elseif ($itemVariant === 'center'): ?>
            <th style="width:52%;">Description</th>
            <th class="ctr" style="width:12%;">Qty</th>
            <?php if ($showPrices): ?>
                <th class="num" style="width:17%;">Unit Price</th>
                <?php if ($showDiscount): ?><th class="num" style="width:9%;">Disc.</th><?php endif; ?>
                <th class="num" style="width:19%;">Amount</th>
            <?php endif; ?>
        <?php elseif ($itemVariant === 'dual'): ?>
            <th style="width:5%;">#</th>
            <th style="width:45%;">Item &amp; Specifications</th>
            <?php if ($showPrices): ?>
                <th class="num" style="width:22%;">Qty &times; Rate</th>
                <?php if ($showDiscount): ?><th class="num" style="width:8%;">Disc.</th><?php endif; ?>
                <?php if ($showTax): ?><th class="num" style="width:10%;">Tax</th><?php endif; ?>
                <th class="num" style="width:18%;">Amount</th>
            <?php else: ?>
                <th class="num" style="width:14%;">Qty</th>
            <?php endif; ?>
        <?php elseif ($itemVariant === 'compact'): ?>
            <th style="width:5%;">#</th>
            <th style="width:55%;">Item</th>
            <th class="num" style="width:10%;">Qty</th>
            <?php if ($showPrices): ?>
                <th class="num" style="width:14%;">Rate</th>
                <th class="num" style="width:16%;">Amount</th>
            <?php endif; ?>
        <?php else: ?>
            <th>Item &amp; Description</th>
            <th class="num">Qty</th>
            <?php if ($showPrices): ?>
                <th class="num">Unit Price</th>
                <?php if ($showDiscount): ?><th class="num">Disc.</th><?php endif; ?>
                <?php if ($showTax): ?><th class="num">Tax</th><?php endif; ?>
                <th class="num">Amount</th>
            <?php endif; ?>
        <?php endif; ?>
    </tr>
    </thead>
    <tbody>
    <?php foreach ($items as $idx => $item): ?>
        <?php
        $itemName = trim((string) ($item['name'] ?? ($item['item'] ?? '')));
        $itemDesc = trim((string) ($item['description'] ?? ''));
        $itemSku  = trim((string) ($item['sku'] ?? ''));
        $itemMeta = trim((string) ($item['meta'] ?? ''));
        $showSub  = $itemDesc !== '' && strcasecmp($itemDesc, $itemName) !== 0;
        $qtyTxt   = (string) ($item['qty'] ?? ($item['quantity'] ?? ''));
        $priceTxt = (string) ($item['price'] ?? ($item['unit_price'] ?? ''));
        $discTxt  = (string) ($item['discount'] ?? '-');
        $taxTxt   = trim((string) ($item['tax'] ?? ''));
        $totalTxt = (string) ($item['total'] ?? ($item['amount'] ?? ''));
        $rowNum   = $idx + 1;
        ?>
        <tr>
            <?php if ($itemVariant === 'jobarn'): ?>
                <td class="report-jobarn-idx"><?= esc((string) $rowNum) ?></td>
                <td>
                    <div class="report-item-name"><?= esc($itemName !== '' ? $itemName : $itemDesc) ?></div>
                    <?php if ($showSku && $itemSku !== ''): ?>
                        <div class="report-item-desc"><?= esc($itemSku) ?></div>
                    <?php endif; ?>
                </td>
                <td>
                    <?php if ($showSub): ?>
                        <div class="report-jobarn-desc"><?= nl2br(esc($itemDesc)) ?></div>
                    <?php elseif ($itemMeta === ''): ?>
                        <div class="report-jobarn-desc">—</div>
                    <?php endif; ?>
                    <?php if ($itemMeta !== ''): ?>
                        <div class="report-item-desc"><?= esc($itemMeta) ?></div>
                    <?php endif; ?>
                    <?php if ($showTax && $taxTxt !== '' && $taxTxt !== '-'): ?>
                        <div class="report-item-desc"><?= esc($taxTxt) ?></div>
                    <?php endif; ?>
                </td>
                <td class="num"><?= esc($qtyTxt) ?></td>
                <?php if ($showPrices): ?>
                    <td class="num"><?= esc($priceTxt) ?></td>
                    <?php if ($showDiscount): ?>
                        <td class="num"><?= esc($discTxt) ?></td>
                    <?php endif; ?>
                    <td class="num"><?= esc($totalTxt) ?></td>
                <?php endif; ?>
            <?php elseif ($itemVariant === 'wave'): ?>
                <td>
                    <div class="report-item-name"><?= esc($itemName !== '' ? $itemName : $itemDesc) ?></div>
                    <?php if ($showSku && $itemSku !== ''): ?>
                        <div class="report-item-desc"><?= esc($itemSku) ?></div>
                    <?php endif; ?>
                </td>
                <td>
                    <div class="report-line-desc"><?= $showSub ? nl2br(esc($itemDesc)) : '—' ?></div>
                    <?php if ($itemMeta !== ''): ?>
                        <div class="report-item-desc"><?= esc($itemMeta) ?></div>
                    <?php endif; ?>
                </td>
                <td class="num"><?= esc($qtyTxt) ?></td>
                <?php if ($showPrices): ?>
                    <td class="num"><?= esc($priceTxt) ?></td>
                    <?php if ($showDiscount): ?><td class="num"><?= esc($discTxt) ?></td><?php endif; ?>
                    <?php if ($showTax): ?><td class="num report-line-muted"><?= esc($taxTxt !== '' ? $taxTxt : '-') ?></td><?php endif; ?>
                    <td class="num report-line-strong"><?= esc($totalTxt) ?></td>
                <?php endif; ?>
            <?php elseif ($itemVariant === 'folder'): ?>
                <td class="report-line-idx"><?= esc((string) $rowNum) ?></td>
                <td class="report-line-code"><?= esc($itemSku !== '' ? $itemSku : '—') ?></td>
                <td>
                    <div class="report-item-name"><?= esc($itemName !== '' ? $itemName : $itemDesc) ?></div>
                    <?php if ($showSub): ?>
                        <div class="report-item-desc"><?= esc($itemDesc) ?></div>
                    <?php endif; ?>
                    <?php if ($itemMeta !== ''): ?>
                        <div class="report-item-desc"><?= esc($itemMeta) ?></div>
                    <?php endif; ?>
                </td>
                <td class="num"><?= esc($qtyTxt) ?></td>
                <?php if ($showPrices): ?>
                    <td class="num"><?= esc($priceTxt) ?></td>
                    <?php if ($showDiscount): ?><td class="num"><?= esc($discTxt) ?></td><?php endif; ?>
                    <td class="num">
                        <div class="report-line-strong"><?= esc($totalTxt) ?></div>
                        <?php if ($showTax && $taxTxt !== '' && $taxTxt !== '-'): ?>
                            <div class="report-item-desc"><?= esc($taxTxt) ?></div>
                        <?php endif; ?>
                    </td>
                <?php endif; ?>
            <?php elseif ($itemVariant === 'lines'): ?>
                <td class="report-line-idx"><?= esc((string) $rowNum) ?></td>
                <td>
                    <div class="report-item-name"><?= esc($itemName !== '' ? $itemName : $itemDesc) ?></div>
                    <?php if ($showSku && $itemSku !== ''): ?>
                        <div class="report-item-desc"><?= esc($itemSku) ?></div>
                    <?php endif; ?>
                </td>
                <td>
                    <div class="report-line-desc"><?= $showSub ? nl2br(esc($itemDesc)) : '—' ?></div>
                    <?php if ($itemMeta !== ''): ?>
                        <div class="report-item-desc"><?= esc($itemMeta) ?></div>
                    <?php endif; ?>
                </td>
                <td class="num"><?= esc($qtyTxt) ?></td>
                <?php if ($showPrices): ?>
                    <td class="num"><?= esc($priceTxt) ?></td>
                    <?php if ($showDiscount): ?><td class="num"><?= esc($discTxt) ?></td><?php endif; ?>
                    <?php if ($showTax): ?><td class="num report-line-muted"><?= esc($taxTxt !== '' ? $taxTxt : '-') ?></td><?php endif; ?>
                    <td class="num report-line-strong"><?= esc($totalTxt) ?></td>
                <?php endif; ?>
            <?php elseif ($itemVariant === 'bubble'): ?>
                <td class="report-line-idx"><?= esc(str_pad((string) $rowNum, 2, '0', STR_PAD_LEFT)) ?></td>
                <td>
                    <div class="report-item-name"><?= esc($itemName !== '' ? $itemName : $itemDesc) ?></div>
                    <?php if ($showSub): ?>
                        <div class="report-item-desc"><?= esc($itemDesc) ?></div>
                    <?php endif; ?>
                    <?php if ($showSku && $itemSku !== ''): ?>
                        <div class="report-item-desc">SKU: <?= esc($itemSku) ?></div>
                    <?php endif; ?>
                    <?php if ($itemMeta !== ''): ?>
                        <div class="report-item-desc"><?= esc($itemMeta) ?></div>
                    <?php endif; ?>
                </td>
                <td class="num"><?= esc($qtyTxt) ?></td>
                <?php if ($showPrices): ?>
                    <td class="num"><?= esc($priceTxt) ?></td>
                    <?php if ($showDiscount): ?><td class="num"><?= esc($discTxt) ?></td><?php endif; ?>
                    <?php if ($showTax): ?><td class="num report-line-muted"><?= esc($taxTxt !== '' ? $taxTxt : '-') ?></td><?php endif; ?>
                    <td class="num report-line-strong"><?= esc($totalTxt) ?></td>
                <?php endif; ?>
            <?php elseif ($itemVariant === 'center'): ?>
                <td>
                    <div class="report-item-name"><?= esc($itemName !== '' ? $itemName : $itemDesc) ?></div>
                    <?php if ($showSub): ?>
                        <div class="report-item-desc"><?= esc($itemDesc) ?></div>
                    <?php endif; ?>
                    <?php if ($itemMeta !== ''): ?>
                        <div class="report-item-desc"><?= esc($itemMeta) ?></div>
                    <?php endif; ?>
                </td>
                <td class="ctr"><?= esc($qtyTxt) ?></td>
                <?php if ($showPrices): ?>
                    <td class="num"><?= esc($priceTxt) ?></td>
                    <?php if ($showDiscount): ?><td class="num"><?= esc($discTxt) ?></td><?php endif; ?>
                    <td class="num">
                        <div class="report-line-strong"><?= esc($totalTxt) ?></div>
                        <?php if ($showTax && $taxTxt !== '' && $taxTxt !== '-'): ?>
                            <div class="report-item-desc"><?= esc($taxTxt) ?></div>
                        <?php endif; ?>
                    </td>
                <?php endif; ?>
            <?php elseif ($itemVariant === 'dual'): ?>
                <td class="report-line-idx"><?= esc((string) $rowNum) ?></td>
                <td>
                    <div class="report-item-name"><?= esc($itemName !== '' ? $itemName : $itemDesc) ?></div>
                    <?php if ($showSub): ?>
                        <div class="report-item-desc"><?= esc($itemDesc) ?></div>
                    <?php endif; ?>
                    <?php if ($showSku && $itemSku !== ''): ?>
                        <div class="report-item-desc">Ref: <?= esc($itemSku) ?></div>
                    <?php endif; ?>
                    <?php if ($itemMeta !== ''): ?>
                        <div class="report-item-desc"><?= esc($itemMeta) ?></div>
                    <?php endif; ?>
                </td>
                <?php if ($showPrices): ?>
                    <td class="num report-line-muted"><?= esc($qtyTxt . ' × ' . $priceTxt) ?></td>
                    <?php if ($showDiscount): ?><td class="num"><?= esc($discTxt) ?></td><?php endif; ?>
                    <?php if ($showTax): ?><td class="num report-line-muted"><?= esc($taxTxt !== '' ? $taxTxt : '-') ?></td><?php endif; ?>
                    <td class="num report-line-strong"><?= esc($totalTxt) ?></td>
                <?php else: ?>
                    <td class="num"><?= esc($qtyTxt) ?></td>
                <?php endif; ?>
            <?php elseif ($itemVariant === 'compact'): ?>
                <td class="report-line-idx"><?= esc((string) $rowNum) ?></td>
                <td>
                    <span class="report-item-name"><?= esc($itemName !== '' ? $itemName : $itemDesc) ?></span>
                    <?php if ($showSub): ?>
                        <span class="report-compact-inline-desc"> — <?= esc($itemDesc) ?></span>
                    <?php endif; ?>
                    <?php if ($showTax && $taxTxt !== '' && $taxTxt !== '-'): ?>
                        <span class="report-compact-inline-desc"> (<?= esc($taxTxt) ?>)</span>
                    <?php endif; ?>
                </td>
                <td class="num"><?= esc($qtyTxt) ?></td>
                <?php if ($showPrices): ?>
                    <td class="num"><?= esc($priceTxt) ?></td>
                    <td class="num report-line-strong"><?= esc($totalTxt) ?></td>
                <?php endif; ?>
            <?php else: ?>
                <td>
                    <div class="report-item-name"><?= esc($itemName !== '' ? $itemName : $itemDesc) ?></div>
                    <?php if ($showSub): ?>
                        <div class="report-item-desc"><?= esc($itemDesc) ?></div>
                    <?php endif; ?>
                    <?php if ($showSku && $itemSku !== ''): ?>
                        <div class="report-item-desc">SKU: <?= esc($itemSku) ?></div>
                    <?php endif; ?>
                    <?php if ($itemMeta !== ''): ?>
                        <div class="report-item-desc"><?= esc($itemMeta) ?></div>
                    <?php endif; ?>
                </td>
                <?php if ($amountOnly): ?>
                    <td class="num"><?= esc($totalTxt) ?></td>
                <?php elseif ($isDelivery): ?>
                    <td class="num"><?= esc((string) ($item['ordered_qty'] ?? $qtyTxt)) ?></td>
                    <td class="num"><?= esc((string) ($item['delivered_qty'] ?? $qtyTxt)) ?></td>
                    <td class="num"><?= esc((string) ($item['remaining_qty'] ?? '0')) ?></td>
                <?php elseif ($isStatement): ?>
                    <td style="white-space:nowrap;"><?= esc((string) ($item['date'] ?? '')) ?></td>
                    <td class="num"><?= esc((string) ($item['debit'] ?? '')) ?></td>
                    <td class="num"><?= esc((string) ($item['credit'] ?? '')) ?></td>
                    <td class="num"><strong><?= esc($totalTxt) ?></strong></td>
                <?php else: ?>
                    <td class="num"><?= esc($qtyTxt) ?></td>
                    <?php if ($showPrices): ?>
                        <td class="num"><?= esc($priceTxt) ?></td>
                        <?php if ($showDiscount): ?>
                            <td class="num"><?= esc($discTxt) ?></td>
                        <?php endif; ?>
                        <?php if ($showTax): ?>
                            <td class="num report-line-muted"><?= esc($taxTxt !== '' ? $taxTxt : '-') ?></td>
                        <?php endif; ?>
                        <td class="num report-line-strong"><?= esc($totalTxt) ?></td>
                    <?php endif; ?>
                <?php endif; ?>
            <?php endif; ?>
        </tr>
    <?php endforeach; ?>
    </tbody>
</table>
