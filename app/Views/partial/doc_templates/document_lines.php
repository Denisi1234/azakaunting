<?php if (! empty($doc['amount_only'])): ?>
    <table class="report-lines">
        <thead>
            <tr><th scope="col">Description</th><th scope="col" style="text-align:right">Amount</th></tr>
        </thead>
        <tbody>
            <?php foreach ($doc['items'] ?? [] as $item): ?>
                <tr>
                    <td><?= esc($item['name']) ?></td>
                    <td class="amt"><?= esc($item['total']) ?></td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
<?php else: ?>
    <table class="report-lines">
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
            <?php foreach (array_values($doc['items'] ?? []) as $index => $item): ?>
                <tr>
                    <td style="text-align: center;"><?= $index + 1 ?></td>
                    <?php if ($showSku): ?><td><?= esc((string) ($item['sku'] ?? '-')) ?></td><?php endif; ?>
                    <td>
                        <?= esc((string) ($item['name'] ?? '')) ?>
                        <?php if (! empty($item['description']) && $item['description'] !== ($item['name'] ?? '')): ?>
                            <div class="report-item-description"><?= nl2br(esc((string) $item['description'])) ?></div>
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
        </tbody>
    </table>


<?php endif; ?>
