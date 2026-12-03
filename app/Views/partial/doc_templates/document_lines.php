<?php
$showPrices   = $doc['show_prices'] ?? true;
$showSku      = ! empty($doc['show_sku']);
$showDiscount = ! empty($doc['show_discount']) && $showPrices;
$showTax      = ! empty($doc['show_tax']) && $showPrices;
$amountOnly   = ! empty($doc['amount_only']);
$isDelivery   = ($doc['qty_columns'] ?? '') === 'delivery';
$isStatement  = ($doc['qty_columns'] ?? '') === 'statement';
$items        = $doc['items'] ?? [];
?>
<table<?= ! empty($tableId) ? ' id="' . esc($tableId, 'attr') . '"' : '' ?> class="report-lines">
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
        <?php else: ?>
            <th>Description</th>
            <th class="num">Quantity</th>
            <?php if ($showPrices): ?>
                <th class="num">Unit Price</th>
                <?php if ($showDiscount): ?><th class="num">Disc.</th><?php endif; ?>
                <?php if ($showTax): ?><th class="num">Taxes</th><?php endif; ?>
                <th class="num">Amount</th>
            <?php endif; ?>
        <?php endif; ?>
    </tr>
    </thead>
    <tbody>
    <?php foreach ($items as $item): ?>
        <?php
        $itemName = trim((string) ($item['name'] ?? ($item['item'] ?? '')));
        $itemDesc = trim((string) ($item['description'] ?? ''));
        $itemSku  = trim((string) ($item['sku'] ?? ''));
        $itemMeta = trim((string) ($item['meta'] ?? ''));
        $showSub  = $itemDesc !== '' && strcasecmp($itemDesc, $itemName) !== 0;
        ?>
        <tr>
            <td>
                <div class="report-item-name">
                    <?php if ($showSku && $itemSku !== ''): ?>
                        <span class="report-item-sku">[<?= esc($itemSku) ?>]</span>
                    <?php endif; ?>
                    <?= esc($itemName !== '' ? $itemName : $itemDesc) ?>
                </div>
                <?php if ($showSub): ?>
                    <div class="report-item-desc"><?= esc($itemDesc) ?></div>
                <?php endif; ?>
                <?php if ($itemMeta !== ''): ?>
                    <div class="report-item-desc"><?= esc($itemMeta) ?></div>
                <?php endif; ?>
            </td>
            <?php if ($amountOnly): ?>
                <td class="num"><?= esc((string) ($item['total'] ?? ($item['amount'] ?? ''))) ?></td>
            <?php elseif ($isDelivery): ?>
                <td class="num"><?= esc((string) ($item['ordered_qty'] ?? ($item['qty'] ?? ''))) ?></td>
                <td class="num"><?= esc((string) ($item['delivered_qty'] ?? ($item['qty'] ?? ''))) ?></td>
                <td class="num"><?= esc((string) ($item['remaining_qty'] ?? '0')) ?></td>
            <?php elseif ($isStatement): ?>
                <td style="white-space:nowrap;"><?= esc((string) ($item['date'] ?? '')) ?></td>
                <td class="num"><?= esc((string) ($item['debit'] ?? '')) ?></td>
                <td class="num"><?= esc((string) ($item['credit'] ?? '')) ?></td>
                <td class="num"><strong><?= esc((string) ($item['total'] ?? ($item['amount'] ?? ''))) ?></strong></td>
            <?php else: ?>
                <td class="num"><?= esc((string) ($item['qty'] ?? ($item['quantity'] ?? ''))) ?></td>
                <?php if ($showPrices): ?>
                    <td class="num"><?= esc((string) ($item['price'] ?? ($item['unit_price'] ?? ''))) ?></td>
                    <?php if ($showDiscount): ?>
                        <td class="num"><?= esc((string) ($item['discount'] ?? '-')) ?></td>
                    <?php endif; ?>
                    <?php if ($showTax): ?>
                        <td class="num">
                            <?php $taxTxt = trim((string) ($item['tax'] ?? '')); ?>
                            <?php if ($taxTxt !== '' && $taxTxt !== '-'): ?>
                                <span class="report-tax-chip"><?= esc($taxTxt) ?></span>
                            <?php else: ?>
                                -
                            <?php endif; ?>
                        </td>
                    <?php endif; ?>
                    <td class="num"><?= esc((string) ($item['total'] ?? ($item['amount'] ?? ''))) ?></td>
                <?php endif; ?>
            <?php endif; ?>
        </tr>
    <?php endforeach; ?>
    </tbody>
</table>
