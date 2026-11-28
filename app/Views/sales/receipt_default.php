<?php
/**
 * @var string      $sale_id
 * @var int         $sale_id_num
 * @var string      $transaction_time
 * @var string|null $transaction_date
 * @var string|null $customer
 * @var string|null $customer_info
 * @var int|null    $customer_id
 * @var string|null $employee
 * @var array       $cart
 * @var float       $subtotal
 * @var array       $taxes
 * @var float       $total
 * @var float       $discount
 * @var array       $payments
 * @var float       $amount_change
 * @var array       $config
 * @var string|null $company_logo
 */

$taxTotal = 0.0;
$taxLines = [];
foreach ($taxes ?? [] as $taxKey => $taxVal) {
    if (is_array($taxVal)) {
        $amt   = (float) ($taxVal['tax_amount'] ?? $taxVal['sale_tax_amount'] ?? 0);
        $label = (string) ($taxVal['tax_group'] ?? $taxVal['name'] ?? $taxKey);
    } else {
        $amt   = (float) $taxVal;
        $label = (string) $taxKey;
    }
    $taxTotal += $amt;
    $taxLines[] = ['label' => $label, 'amount' => $amt];
}

$amountPaid = 0.0;
foreach ($payments ?? [] as $payment) {
    if (is_array($payment)) {
        $amountPaid += (float) ($payment['payment_amount'] ?? 0);
    }
}
$amountTendered = $amountPaid;
$changeDue      = abs((float) ($amount_change ?? 0));
if ($amountPaid > (float) ($total ?? 0) && $changeDue > 0.005) {
    $amountPaid = max(0.0, $amountPaid - $changeDue);
}
$balanceDue  = max(0.0, (float) ($total ?? 0) - $amountPaid);
$receiptDate = date('d/m/Y', strtotime($transaction_date ?? $transaction_time ?: date('Y-m-d')));
$logoFile    = ! empty($company_logo) ? $company_logo : ($config['company_logo'] ?? '');
$minRows     = 10;
?>

<style>
    .rcpt-sheet {
        position: relative;
        overflow: hidden;
        max-width: 820px;
        margin: 12px auto 24px auto;
        background: #ffffff;
        padding: 32px 38px;
        border: 1px solid #d1d5db;
        color: #111827;
        font-family: Calibri, "Segoe UI", Arial, sans-serif;
        font-size: 13px;
        line-height: 1.4;
    }
    .rcpt-watermark {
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
    .rcpt-header {
        display: flex;
        justify-content: space-between;
        align-items: flex-start;
        margin-bottom: 14px;
    }
    .rcpt-brand {
        display: flex;
        align-items: center;
        gap: 14px;
        margin-bottom: 8px;
    }
    .rcpt-brand-logo {
        max-height: 76px;
        max-width: 150px;
        object-fit: contain;
        flex-shrink: 0;
    }
    .rcpt-brand-text {
        border-left: 2px solid #3b4f81;
        padding-left: 12px;
    }
    .rcpt-company-name {
        font-size: 24px;
        font-weight: 700;
        color: #2c3e75;
        margin: 0 0 2px 0;
        line-height: 1.15;
    }
    .rcpt-company-meta {
        font-size: 12.5px;
        color: #111827;
    }
    .rcpt-title-col {
        text-align: right;
        min-width: 245px;
    }
    .rcpt-title {
        font-size: 28px;
        font-weight: 700;
        color: #7f94bd;
        letter-spacing: 0.8px;
        margin: 0 0 12px 0;
        line-height: 1;
    }
    .rcpt-meta-table {
        width: 100%;
        border-collapse: collapse;
        font-size: 12px;
    }
    .rcpt-meta-table td.meta-label {
        text-align: right;
        padding: 2px 8px 2px 0;
        font-weight: 600;
    }
    .rcpt-meta-table td.meta-value {
        border: 1px solid #111827;
        text-align: center;
        padding: 2px 10px;
        min-width: 115px;
        background: #ffffff;
    }
    .rcpt-section-bar {
        background: #3b4f81;
        color: #ffffff;
        font-weight: 700;
        font-size: 12.5px;
        letter-spacing: 0.4px;
        padding: 4px 8px;
        text-transform: uppercase;
    }
    .rcpt-customer-box {
        width: 44%;
        margin: 10px 0 18px 0;
    }
    .rcpt-customer-details {
        padding: 4px 2px;
        font-size: 12.5px;
        white-space: pre-line;
    }
    .rcpt-items-table {
        width: 100%;
        border-collapse: collapse;
        border: 1px solid #111827;
    }
    .rcpt-items-table thead th {
        background: #3b4f81;
        color: #ffffff;
        font-weight: 700;
        font-size: 12px;
        text-transform: uppercase;
        padding: 5px 8px;
        border-bottom: 1px solid #111827;
    }
    .rcpt-items-table tbody td {
        padding: 4px 8px;
        height: 22px;
        border-left: 1px solid #111827;
        border-right: 1px solid #111827;
        vertical-align: top;
    }
    .rcpt-items-table tbody tr:nth-child(even) td { background: #f2f2f2; }
    .rcpt-items-table tbody tr:nth-child(odd) td { background: #ffffff; }
    .rcpt-items-table tbody td.amount-col { background: #f2f2f2; text-align: right; }
    .rcpt-bottom-row {
        display: flex;
        justify-content: space-between;
        align-items: flex-start;
        margin-top: 12px;
        gap: 24px;
    }
    .rcpt-terms-box { flex: 0 0 60%; }
    .rcpt-terms-body { padding: 6px 2px 12px 2px; font-size: 12px; }
    .rcpt-terms-body p { margin: 0 0 4px 0; }
    .rcpt-totals-box { flex: 1 1 auto; }
    .rcpt-totals-table { width: 100%; border-collapse: collapse; font-size: 12.5px; }
    .rcpt-totals-table td { padding: 3px 6px; }
    .rcpt-totals-table td.tot-val { text-align: right; white-space: nowrap; }
    .rcpt-totals-table tr.boxed-row td.tot-val { border: 1px solid #9ca3af; }
    .rcpt-totals-table tr.grand-total-row td { border-top: 3px double #111827; font-weight: 700; padding: 5px 6px; }
    .rcpt-totals-table tr.grand-total-row td.tot-val { background: #d9e1f2; }
    .rcpt-footer { text-align: center; margin-top: 24px; font-size: 12px; }
    .rcpt-footer .thank-you { font-weight: 700; font-style: italic; font-size: 13.5px; }
    @media print {
        * { -webkit-print-color-adjust: exact !important; print-color-adjust: exact !important; }
        body { background: #fff !important; }
        .rcpt-sheet { border: none !important; padding: 0 !important; max-width: 100% !important; margin: 0 !important; background: #ffffff !important; }
        .rcpt-company-name { color: #2c3e75 !important; }
        .rcpt-title { color: #7f94bd !important; }
        .rcpt-brand-text { border-left: 2px solid #3b4f81 !important; }
        .rcpt-section-bar, .rcpt-items-table thead th { background: #3b4f81 !important; color: #ffffff !important; }
        .rcpt-items-table tbody tr:nth-child(even) td { background: #f2f2f2 !important; }
        .rcpt-items-table tbody tr:nth-child(odd) td { background: #ffffff !important; }
        .rcpt-items-table tbody td.amount-col { background: #f2f2f2 !important; }
        .rcpt-totals-table tr.grand-total-row td.tot-val { background: #d9e1f2 !important; }
    }
</style>

<div class="rcpt-sheet" id="receipt_wrapper">
    <?php if ($logoFile !== ''): ?>
        <img class="rcpt-watermark" src="<?= base_url('uploads/' . esc($logoFile, 'url')) ?>" alt="">
    <?php endif; ?>

    <div class="rcpt-header">
        <div>
            <div class="rcpt-brand">
                <?php if ($logoFile !== ''): ?>
                    <img class="rcpt-brand-logo" src="<?= base_url('uploads/' . esc($logoFile, 'url')) ?>" alt="Logo">
                <?php endif; ?>
                <div class="<?= $logoFile !== '' ? 'rcpt-brand-text' : '' ?>">
                    <h1 class="rcpt-company-name"><?= esc($config['company'] ?? 'Company Name') ?></h1>
                    <div class="rcpt-company-meta">
                        <div><?= nl2br(esc($config['address'] ?? '')) ?></div>
                        <?php if (! empty($config['website'])): ?>
                            <div>Website: <?= esc($config['website']) ?></div>
                        <?php endif; ?>
                        <?php if (! empty($config['phone'])): ?>
                            <div>Phone: <?= esc($config['phone']) ?></div>
                        <?php endif; ?>
                        <div>Served by: <?= esc($employee ?? '') ?></div>
                    </div>
                </div>
            </div>
        </div>

        <div class="rcpt-title-col">
            <div class="rcpt-title">SALES RECEIPT</div>
            <table class="rcpt-meta-table">
                <tr>
                    <td class="meta-label">DATE</td>
                    <td class="meta-value"><?= esc($receiptDate) ?></td>
                </tr>
                <tr>
                    <td class="meta-label">RECEIPT #</td>
                    <td class="meta-value"><?= esc($sale_id ?? ('POS ' . ($sale_id_num ?? ''))) ?></td>
                </tr>
                <tr>
                    <td class="meta-label">CUSTOMER ID</td>
                    <td class="meta-value"><?= esc(! empty($customer_id) ? (string) $customer_id : '-') ?></td>
                </tr>
            </table>
        </div>
    </div>

    <div class="rcpt-customer-box">
        <div class="rcpt-section-bar">CUSTOMER</div>
        <div class="rcpt-customer-details"><?= esc(trim((string) ($customer_info ?? $customer ?? ''))) ?: 'Walk-in Customer' ?></div>
    </div>

    <table class="rcpt-items-table">
        <thead>
            <tr>
                <th style="width: 48%; text-align: left;">DESCRIPTION</th>
                <th style="width: 15%; text-align: right;">UNIT PRICE</th>
                <th style="width: 10%; text-align: center;">QTY</th>
                <th style="width: 11%; text-align: center;">TAXED</th>
                <th style="width: 16%; text-align: right;">AMOUNT</th>
            </tr>
        </thead>
        <tbody>
            <?php
            $renderedRows = 0;
            foreach ($cart ?? [] as $item):
                $renderedRows++;
                $isTaxed = ! empty($item['taxed_flag']) || $taxTotal > 0;
            ?>
                <tr>
                    <td>
                        <?= esc($item['name'] ?? '') ?>
                        <?php if (! empty($item['description'])): ?>
                            <div style="font-size:11px; color:#4b5563;"><?= esc($item['description']) ?></div>
                        <?php endif; ?>
                    </td>
                    <td style="text-align: right;"><?= esc(number_format((float) ($item['price'] ?? 0), 2)) ?></td>
                    <td style="text-align: center;"><?= esc(to_quantity_decimals($item['quantity'] ?? 0)) ?></td>
                    <td style="text-align: center;"><?= $isTaxed ? 'X' : '' ?></td>
                    <td class="amount-col"><?= esc(number_format((float) ($item['discounted_total'] ?? $item['total'] ?? 0), 2)) ?></td>
                </tr>
            <?php endforeach; ?>

            <?php if (! empty($discount) && (float) $discount > 0): $renderedRows++; ?>
                <tr>
                    <td>Discount</td>
                    <td></td>
                    <td></td>
                    <td></td>
                    <td class="amount-col">-<?= esc(number_format((float) $discount, 2)) ?></td>
                </tr>
            <?php endif; ?>

            <?php for ($i = $renderedRows; $i < $minRows; $i++): ?>
                <tr>
                    <td>&nbsp;</td>
                    <td></td>
                    <td></td>
                    <td></td>
                    <td class="amount-col">-</td>
                </tr>
            <?php endfor; ?>
        </tbody>
    </table>

    <div class="rcpt-bottom-row">
        <div class="rcpt-terms-box">
            <div class="rcpt-section-bar">BANK DETAILS &amp; PAYMENT TERMS</div>
            <div class="rcpt-terms-body">
                <p><strong>Bank / Payment Details:</strong></p>
                <p><?= nl2br(esc(! empty($config['quote_payment_details']) ? $config['quote_payment_details'] : "Payment is due within 30 days of invoice date.\nBank transfer details are available on request.")) ?></p>
                <p style="margin-top: 6px;"><strong>Payment Terms:</strong></p>
                <p><?= nl2br(esc(! empty($config['return_policy']) ? $config['return_policy'] : 'Thank you for your business.')) ?></p>
            </div>
        </div>

        <div class="rcpt-totals-box">
            <table class="rcpt-totals-table">
                <tr>
                    <td>Subtotal (Excl. VAT)</td>
                    <td class="tot-val"><?= esc(to_currency($subtotal ?? 0)) ?></td>
                </tr>
                <?php if ($taxLines !== []): ?>
                    <?php foreach ($taxLines as $tl): ?>
                        <tr>
                            <td><?= esc($tl['label'] ?: 'VAT (18%)') ?></td>
                            <td class="tot-val"><?= esc(to_currency($tl['amount'])) ?></td>
                        </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr>
                        <td>VAT (18%)</td>
                        <td class="tot-val"><?= esc(to_currency($taxTotal)) ?></td>
                    </tr>
                <?php endif; ?>
                <tr class="grand-total-row">
                    <td>TOTAL (Incl. VAT)</td>
                    <td class="tot-val"><?= esc(to_currency($total ?? 0)) ?></td>
                </tr>
                <tr>
                    <td>Amount Paid</td>
                    <td class="tot-val"><?= esc(to_currency($amountPaid)) ?></td>
                </tr>
                <?php if ($changeDue > 0.005): ?>
                <tr>
                    <td>Cash Tendered</td>
                    <td class="tot-val"><?= esc(to_currency($amountTendered)) ?></td>
                </tr>
                <tr>
                    <td><strong>Change Due</strong></td>
                    <td class="tot-val"><strong><?= esc(to_currency($changeDue)) ?></strong></td>
                </tr>
                <?php endif; ?>
                <tr class="boxed-row">
                    <td><strong>Balance Due</strong></td>
                    <td class="tot-val"><strong><?= esc(to_currency($balanceDue)) ?></strong></td>
                </tr>
            </table>
            <div style="margin-top: 14px; text-align: center;">
                <?php if (! empty($config['company_stamp'])): ?>
                    <img src="<?= base_url('uploads/' . esc($config['company_stamp'], 'url')) ?>" alt="Official Stamp" style="max-height: 95px; max-width: 180px; display: block; margin: 0 auto 4px auto;">
                <?php else: ?>
                    <div style="height: 60px;"></div>
                <?php endif; ?>
                <div style="border-top: 1px solid #111827; padding-top: 3px; font-size: 11.5px; font-weight: 600;">Official Stamp</div>
            </div>
        </div>
    </div>

    <div class="rcpt-footer">
        <div class="thank-you">Thank You For Your Business!</div>
    </div>
</div>
