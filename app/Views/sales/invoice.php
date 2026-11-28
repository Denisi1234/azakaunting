<?php
/**
 * @var string      $sale_id_num
 * @var bool        $print_after_sale
 * @var string      $customer_info
 * @var string      $company_info
 * @var string      $invoice_number
 * @var string      $transaction_date
 * @var float       $total
 * @var float       $discount
 * @var array       $cart
 * @var float       $subtotal
 * @var array       $taxes
 * @var array       $payments
 * @var float       $amount_change
 * @var array       $config
 * @var string|null $employee
 * @var int|null    $customer_id
 * @var string|null $customer_email
 * @var string|null $company_logo
 */
?>

<?= view('partial/header') ?>

<?php
if (isset($error_message)) {
    echo '<div class="alert alert-dismissible alert-danger">' . esc($error_message) . '</div>';
    echo view('partial/footer');

    return;
}

$taxTotal   = 0.0;
$taxLines   = [];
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
        $paymentType = strtolower(trim((string) ($payment['payment_type'] ?? '')));
        if (str_contains($paymentType, 'due') || (int) ($payment['cash_adjustment'] ?? 0) !== 0) {
            continue;
        }
        $amountPaid += (float) ($payment['payment_amount'] ?? 0) - (float) ($payment['cash_refund'] ?? 0);
    }
}
$amountPaid  = max(0.0, round($amountPaid, 2));
$balanceDue  = max(0.0, round((float) ($total ?? 0) - $amountPaid, 2));
$invoiceDate = date('d/m/Y', strtotime($transaction_date ?: date('Y-m-d')));
$dueDate     = date('d/m/Y', strtotime(($transaction_date ?: date('Y-m-d')) . ' +30 days'));
$minRows     = 12;
$flashSuccess = session()->getFlashdata('success');
$flashError   = session()->getFlashdata('error');
?>

<?php if (! empty($flashSuccess)): ?>
    <div class="alert alert-success alert-dismissible print_hide">
        <button type="button" class="close" data-dismiss="alert">&times;</button>
        <?= esc($flashSuccess) ?>
    </div>
<?php endif; ?>
<?php if (! empty($flashError)): ?>
    <div class="alert alert-danger alert-dismissible print_hide">
        <button type="button" class="close" data-dismiss="alert">&times;</button>
        <?= esc($flashError) ?>
    </div>
<?php endif; ?>

<?= view('partial/print_receipt', ['print_after_sale' => $print_after_sale ?? false, 'selected_printer' => 'invoice_printer']) ?>

<div class="print_hide" id="control_buttons" style="text-align:right; margin-bottom: 12px;">
    <?php if ($balanceDue > 0.01): ?>
        <button type="button" class="btn btn-success btn-sm" data-toggle="modal" data-target="#recordInvoicePaymentModal" id="record_invoice_payment_button">
            <span class="glyphicon glyphicon-usd">&nbsp;</span>Record Payment
        </button>
    <?php endif; ?>
    <button type="button" onclick="printdoc();" class="btn btn-info btn-sm" id="show_print_button">
        <span class="glyphicon glyphicon-print">&nbsp;</span><?= lang('Common.print') ?>
    </button>
    <?= anchor("sales/delivery_note/{$sale_id_num}", '<span class="glyphicon glyphicon-file">&nbsp;</span>' . lang('Sales.delivery_note'), ['class' => 'btn btn-default btn-sm', 'id' => 'show_delivery_note_button']) ?>
    <?= anchor("sales/pdf/{$sale_id_num}/invoice", '<span class="glyphicon glyphicon-download-alt">&nbsp;</span>PDF', ['class' => 'btn btn-default btn-sm', 'id' => 'download_invoice_pdf_button', 'target' => '_blank']) ?>
    <?php if (! empty($customer_email)): ?>
        <button type="button" class="btn btn-info btn-sm" id="show_email_button"><span class="glyphicon glyphicon-envelope">&nbsp;</span><?= lang('Sales.send_invoice') ?></button>
    <?php endif; ?>
    <?= anchor('sales', '<span class="glyphicon glyphicon-shopping-cart">&nbsp;</span>' . lang('Sales.register'), ['class' => 'btn btn-default btn-sm', 'id' => 'show_sales_button']) ?>
    <?= anchor('sales/manage', '<span class="glyphicon glyphicon-list-alt">&nbsp;</span>' . lang('Sales.takings'), ['class' => 'btn btn-default btn-sm', 'id' => 'show_takings_button']) ?>
</div>

<style>
    .inv-sheet {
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
    .inv-watermark {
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
    .inv-header {
        display: flex;
        justify-content: space-between;
        align-items: flex-start;
        margin-bottom: 14px;
    }
    .inv-brand {
        display: flex;
        align-items: center;
        gap: 14px;
        margin-bottom: 8px;
    }
    .inv-brand-logo {
        max-height: 76px;
        max-width: 150px;
        object-fit: contain;
        flex-shrink: 0;
    }
    .inv-brand-text {
        border-left: 2px solid #3b4f81;
        padding-left: 12px;
    }
    .inv-company-name {
        font-size: 24px;
        font-weight: 700;
        color: #2c3e75;
        margin: 0 0 2px 0;
        line-height: 1.15;
    }
    .inv-company-meta {
        font-size: 12.5px;
        color: #111827;
    }
    .inv-title-col {
        text-align: right;
        min-width: 245px;
    }
    .inv-title {
        font-size: 32px;
        font-weight: 700;
        color: #7f94bd;
        letter-spacing: 1px;
        margin: 0 0 12px 0;
        line-height: 1;
    }
    .inv-meta-table {
        width: 100%;
        border-collapse: collapse;
        font-size: 12px;
    }
    .inv-meta-table td.meta-label {
        text-align: right;
        padding: 2px 8px 2px 0;
        font-weight: 600;
        color: #111827;
    }
    .inv-meta-table td.meta-value {
        border: 1px solid #111827;
        text-align: center;
        padding: 2px 10px;
        min-width: 115px;
        background: #ffffff;
    }
    .inv-section-bar {
        background: #3b4f81;
        color: #ffffff;
        font-weight: 700;
        font-size: 12.5px;
        letter-spacing: 0.4px;
        padding: 4px 8px;
        text-transform: uppercase;
    }
    .inv-customer-box {
        width: 44%;
        margin: 10px 0 18px 0;
    }
    .inv-customer-details {
        padding: 4px 2px;
        font-size: 12.5px;
        white-space: pre-line;
    }
    .inv-items-table {
        width: 100%;
        border-collapse: collapse;
        border: 1px solid #111827;
        margin-bottom: 0;
    }
    .inv-items-table thead th {
        background: #3b4f81;
        color: #ffffff;
        font-weight: 700;
        font-size: 12px;
        text-transform: uppercase;
        padding: 5px 8px;
        border-bottom: 1px solid #111827;
    }
    .inv-items-table tbody td {
        padding: 4px 8px;
        height: 22px;
        border-left: 1px solid #111827;
        border-right: 1px solid #111827;
        vertical-align: top;
    }
    .inv-items-table tbody tr:nth-child(even) td {
        background: #f2f2f2;
    }
    .inv-items-table tbody tr:nth-child(odd) td {
        background: #ffffff;
    }
    .inv-items-table tbody td.amount-col {
        background: #f2f2f2;
        text-align: right;
    }
    .inv-bottom-row {
        display: flex;
        justify-content: space-between;
        align-items: flex-start;
        margin-top: 12px;
        gap: 24px;
    }
    .inv-terms-box {
        flex: 0 0 60%;
    }
    .inv-terms-body {
        padding: 6px 10px 12px 10px;
        font-size: 12px;
    }
    .inv-terms-body p {
        margin: 0 0 4px 0;
    }
    .inv-signature {
        margin-top: 20px;
    }
    .inv-signature-line {
        display: inline-block;
        width: 260px;
        border-bottom: 1px solid #111827;
        margin-left: 4px;
    }
    .inv-totals-box {
        flex: 1 1 auto;
    }
    .inv-totals-table {
        width: 100%;
        border-collapse: collapse;
        font-size: 12.5px;
    }
    .inv-totals-table td {
        padding: 3px 6px;
    }
    .inv-totals-table td.tot-label {
        text-align: left;
        color: #111827;
    }
    .inv-totals-table td.tot-val {
        text-align: right;
        white-space: nowrap;
    }
    .inv-totals-table tr.boxed-row td.tot-val {
        border: 1px solid #9ca3af;
    }
    .inv-totals-table tr.grand-total-row td {
        border-top: 3px double #111827;
        font-weight: 700;
        padding-top: 5px;
        padding-bottom: 5px;
    }
    .inv-totals-table tr.grand-total-row td.tot-val {
        background: #d9e1f2;
    }
    .inv-footer {
        text-align: center;
        margin-top: 26px;
        font-size: 12px;
    }
    .inv-footer .thank-you {
        font-weight: 700;
        font-style: italic;
        font-size: 13.5px;
        margin-top: 4px;
    }
    @media print {
        * { -webkit-print-color-adjust: exact !important; print-color-adjust: exact !important; }
        body { background: #fff !important; }
        .topbar, .ospos-sidebar, .ospos-drawer-backdrop, .print_hide, #debug-icon, #toolbarContainer { display: none !important; }
        .ospos-layout { display: block !important; }
        .ospos-main, .ospos-main .container { width: 100% !important; max-width: 100% !important; margin: 0 !important; padding: 0 !important; }
        .inv-sheet { border: none !important; padding: 0 !important; max-width: 100% !important; margin: 0 !important; background: #ffffff !important; }
        .inv-company-name { color: #2c3e75 !important; }
        .inv-title { color: #7f94bd !important; }
        .inv-brand-text { border-left: 2px solid #3b4f81 !important; }
        .inv-section-bar, .inv-items-table thead th { background: #3b4f81 !important; color: #ffffff !important; }
        .inv-items-table tbody tr:nth-child(even) td { background: #f2f2f2 !important; }
        .inv-items-table tbody tr:nth-child(odd) td { background: #ffffff !important; }
        .inv-items-table tbody td.amount-col { background: #f2f2f2 !important; }
        .inv-totals-table tr.grand-total-row td.tot-val { background: #d9e1f2 !important; }
    }
</style>

<div class="inv-sheet" id="page_wrap">
    <?php $logoFile = ! empty($company_logo) ? $company_logo : ($config['company_logo'] ?? ''); ?>
    <?php if ($logoFile !== ''): ?>
        <img class="inv-watermark" src="<?= base_url('uploads/' . esc($logoFile, 'url')) ?>" alt="">
    <?php endif; ?>
    <div class="inv-header">
        <div>
            <div class="inv-brand">
                <?php if ($logoFile !== ''): ?>
                    <img class="inv-brand-logo" src="<?= base_url('uploads/' . esc($logoFile, 'url')) ?>" alt="Logo">
                <?php endif; ?>
                <div class="<?= $logoFile !== '' ? 'inv-brand-text' : '' ?>">
                    <h1 class="inv-company-name"><?= esc($config['company'] ?? 'Company Name') ?></h1>
                    <div class="inv-company-meta">
                        <div><?= nl2br(esc($config['address'] ?? '')) ?></div>
                        <?php if (! empty($config['website'])): ?>
                            <div>Website: <?= esc($config['website']) ?></div>
                        <?php endif; ?>
                        <?php if (! empty($config['phone'])): ?>
                            <div>Phone: <?= esc($config['phone']) ?></div>
                        <?php endif; ?>
                        <?php if (! empty($config['fax'])): ?>
                            <div>Fax: <?= esc($config['fax']) ?></div>
                        <?php endif; ?>
                        <div>Prepared by: <?= esc($employee ?? '') ?></div>
                    </div>
                </div>
            </div>
        </div>

        <div class="inv-title-col">
            <div class="inv-title">INVOICE</div>
            <table class="inv-meta-table">
                <tr>
                    <td class="meta-label">DATE</td>
                    <td class="meta-value"><?= esc($invoiceDate) ?></td>
                </tr>
                <tr>
                    <td class="meta-label">INVOICE #</td>
                    <td class="meta-value"><?= esc($invoice_number ?? ('INV-' . $sale_id_num)) ?></td>
                </tr>
                <tr>
                    <td class="meta-label">CUSTOMER ID</td>
                    <td class="meta-value"><?= esc(! empty($customer_id) ? (string) $customer_id : '-') ?></td>
                </tr>
                <tr>
                    <td class="meta-label">DUE DATE</td>
                    <td class="meta-value"><?= esc($dueDate) ?></td>
                </tr>
            </table>
        </div>
    </div>

    <div class="inv-customer-box">
        <div class="inv-section-bar">BILL TO</div>
        <div class="inv-customer-details"><?= esc(trim((string) ($customer_info ?? ''))) ?: 'Walk-in Customer' ?></div>
    </div>

    <table class="inv-items-table">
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
            foreach ($cart as $item):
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

    <div class="inv-bottom-row">
        <div class="inv-terms-box">
            <div class="inv-section-bar">BANK DETAILS &amp; PAYMENT TERMS</div>
            <div class="inv-terms-body">
                <p><strong>Bank / Payment Details:</strong></p>
                <p><?= nl2br(esc(! empty($config['quote_payment_details']) ? $config['quote_payment_details'] : "Payment is due within 30 days of invoice date.\nBank transfer details are available on request.")) ?></p>
                <p style="margin-top: 6px;"><strong>Payment Terms:</strong></p>
                <p><?= nl2br(esc(! empty($config['invoice_default_comments']) ? $config['invoice_default_comments'] : 'Thank you for your business.')) ?></p>
            </div>
        </div>

        <div class="inv-totals-box">
            <table class="inv-totals-table">
                <tr>
                    <td class="tot-label">Subtotal (Excl. VAT)</td>
                    <td class="tot-val"><?= esc(to_currency($subtotal ?? 0)) ?></td>
                </tr>
                <?php if ($taxLines !== []): ?>
                    <?php foreach ($taxLines as $tl): ?>
                        <tr>
                            <td class="tot-label"><?= esc($tl['label'] ?: 'VAT (18%)') ?></td>
                            <td class="tot-val"><?= esc(to_currency($tl['amount'])) ?></td>
                        </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr>
                        <td class="tot-label">VAT (18%)</td>
                        <td class="tot-val"><?= esc(to_currency($taxTotal)) ?></td>
                    </tr>
                <?php endif; ?>
                <tr class="grand-total-row">
                    <td class="tot-label">TOTAL (Incl. VAT)</td>
                    <td class="tot-val"><?= esc(to_currency($total ?? 0)) ?></td>
                </tr>
                <tr>
                    <td class="tot-label">Amount Paid</td>
                    <td class="tot-val"><?= esc(to_currency($amountPaid)) ?></td>
                </tr>
                <tr class="boxed-row">
                    <td class="tot-label"><strong>Balance Due</strong></td>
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

    <div class="inv-footer">
        <div class="thank-you">Thank You For Your Business!</div>
    </div>
</div>

<?php if ($balanceDue > 0.01): ?>
    <div class="modal fade print_hide" id="recordInvoicePaymentModal" tabindex="-1" role="dialog">
        <div class="modal-dialog" role="document">
            <div class="modal-content">
                <?= form_open('sales/recordInvoicePayment/' . $sale_id_num) ?>
                    <div class="modal-header">
                        <button type="button" class="close" data-dismiss="modal">&times;</button>
                        <h4 class="modal-title">Record Invoice Payment</h4>
                    </div>
                    <div class="modal-body">
                        <div class="form-group">
                            <label for="invoice_payment_type">Payment Method</label>
                            <select name="payment_type" id="invoice_payment_type" class="form-control input-sm" required>
                                <option value="Cash">Cash</option>
                                <option value="Bank Transfer">Bank Transfer</option>
                                <option value="Mobile Money">Mobile Money</option>
                                <option value="Credit Card">Credit Card</option>
                                <option value="Debit Card">Debit Card</option>
                                <option value="Check">Check</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label for="invoice_payment_amount">Amount (Balance Due: <?= esc(to_currency($balanceDue)) ?>)</label>
                            <input type="number" name="payment_amount" id="invoice_payment_amount" class="form-control input-sm" step="0.01" min="0.01" max="<?= esc(number_format($balanceDue, 2, '.', '')) ?>" value="<?= esc(number_format($balanceDue, 2, '.', '')) ?>" required>
                        </div>
                        <div class="form-group">
                            <label for="invoice_payment_date">Payment Date</label>
                            <input type="date" name="payment_date" id="invoice_payment_date" class="form-control input-sm" value="<?= esc(date('Y-m-d')) ?>" required>
                        </div>
                        <div class="form-group">
                            <label for="invoice_payment_reference">Reference # (Optional)</label>
                            <input type="text" name="reference_code" id="invoice_payment_reference" class="form-control input-sm" maxlength="40" placeholder="Receipt / transaction ref">
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-default btn-sm" data-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-success btn-sm">Save Payment</button>
                    </div>
                <?= form_close() ?>
            </div>
        </div>
    </div>
<?php endif; ?>

<?php if (! empty($customer_email)): ?>
    <script type="text/javascript">
        $(document).ready(() => {
            const sendEmail = () => {
                $.get('<?= site_url() . esc("/sales/sendPdf/{$sale_id_num}/invoice") ?>', (response) => {
                    $.notify({ message: response.message }, { type: response.success ? 'success' : 'danger' });
                }, 'json');
            };
            $('#show_email_button').on('click', sendEmail);
            <?php if (! empty($email_receipt)): ?>
                sendEmail();
            <?php endif; ?>
        });
    </script>
<?php endif; ?>

<?= view('partial/footer') ?>
