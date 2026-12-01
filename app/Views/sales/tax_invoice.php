<?php

use App\Libraries\EnterpriseDocumentBuilder;

/**
 * @var int    $sale_id_num
 * @var bool   $print_after_sale
 * @var string $customer_info
 * @var string $company_info
 * @var string $invoice_number
 * @var string $transaction_date
 * @var float  $total
 * @var bool   $include_hsn
 * @var string $discount
 * @var array  $cart
 * @var float  $subtotal
 * @var array  $taxes
 * @var array  $payments
 * @var string $amount_change
 * @var string $barcode
 * @var int    $sale_id
 * @var array  $config
 */
?>

<?= view('partial/header') ?>

<?php
if (isset($error_message)) {
    echo '<div class="alert alert-dismissible alert-danger">' . esc($error_message) . '</div>';
    echo view('partial/footer');

    return;
}

$doc = EnterpriseDocumentBuilder::fromSale('tax_invoice', get_defined_vars(), $config ?? null);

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
$balanceDue   = max(0.0, round((float) ($total ?? 0) - max(0.0, $amountPaid), 2));
$flashSuccess = session()->getFlashdata('success');
$flashError   = session()->getFlashdata('error');

ob_start();
?>
<?php if ($balanceDue > 0.01): ?>
    <button type="button" class="btn btn-success btn-sm" data-toggle="modal" data-target="#recordInvoicePaymentModal" id="record_invoice_payment_button">
        <span class="glyphicon glyphicon-usd"></span> Record Payment
    </button>
<?php endif; ?>
<?= anchor("sales/delivery_note/{$sale_id_num}", '<span class="glyphicon glyphicon-file"></span> ' . lang('Sales.delivery_note'), ['class' => 'btn btn-default btn-sm', 'id' => 'show_delivery_note_button']) ?>
<?= anchor("sales/pdf/{$sale_id_num}/tax_invoice", '<span class="glyphicon glyphicon-download-alt"></span> PDF', ['class' => 'btn btn-default btn-sm', 'id' => 'download_tax_invoice_pdf_button', 'target' => '_blank']) ?>
<?php if (! empty($customer_email)): ?>
    <button type="button" class="btn btn-info btn-sm" id="show_email_button"><span class="glyphicon glyphicon-envelope"></span> <?= lang('Sales.send_invoice') ?></button>
<?php endif; ?>
<?= anchor('sales', '<span class="glyphicon glyphicon-shopping-cart"></span> ' . lang('Sales.register'), ['class' => 'btn btn-default btn-sm', 'id' => 'show_sales_button']) ?>
<?= anchor('sales/manage', '<span class="glyphicon glyphicon-list-alt"></span> ' . lang('Sales.takings'), ['class' => 'btn btn-default btn-sm', 'id' => 'show_takings_button']) ?>
<?php
$actionsHtml = ob_get_clean();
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
<?= view('partial/doc_templates/bootstrap_document', [
    'doc'            => $doc,
    'actionsHtml'    => $actionsHtml,
    'tableId'        => 'tax_invoice_items_table',
    'exportFileName' => $doc['number'] ?: 'tax_invoice',
    'usePrintDoc'    => true,
]) ?>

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
                            <label for="tax_invoice_payment_type">Payment Method</label>
                            <select name="payment_type" id="tax_invoice_payment_type" class="form-control input-sm" required>
                                <option value="Cash">Cash</option>
                                <option value="Bank Transfer">Bank Transfer</option>
                                <option value="Mobile Money">Mobile Money</option>
                                <option value="Credit Card">Credit Card</option>
                                <option value="Debit Card">Debit Card</option>
                                <option value="Check">Check</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label for="tax_invoice_payment_amount">Amount (Balance Due: <?= esc(to_currency($balanceDue)) ?>)</label>
                            <input type="number" name="payment_amount" id="tax_invoice_payment_amount" class="form-control input-sm" step="0.01" min="0.01" max="<?= esc(number_format($balanceDue, 2, '.', '')) ?>" value="<?= esc(number_format($balanceDue, 2, '.', '')) ?>" required>
                        </div>
                        <div class="form-group">
                            <label for="tax_invoice_payment_date">Payment Date</label>
                            <input type="date" name="payment_date" id="tax_invoice_payment_date" class="form-control input-sm" value="<?= esc(date('Y-m-d')) ?>" required>
                        </div>
                        <div class="form-group">
                            <label for="tax_invoice_payment_reference">Reference # (Optional)</label>
                            <input type="text" name="reference_code" id="tax_invoice_payment_reference" class="form-control input-sm" maxlength="40" placeholder="Receipt / transaction ref">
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
                $.get('<?= site_url("sales/sendPdf/{$sale_id_num}") ?>', (response) => {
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

<script type="text/javascript">
    $(window).on('load', () => {
        if (window.jsPrintSetup) {
            <?php if (empty($config['print_header'])): ?>
                jsPrintSetup.setOption('headerStrLeft', '');
                jsPrintSetup.setOption('headerStrCenter', '');
                jsPrintSetup.setOption('headerStrRight', '');
            <?php endif; ?>
            <?php if (empty($config['print_footer'])): ?>
                jsPrintSetup.setOption('footerStrLeft', '');
                jsPrintSetup.setOption('footerStrCenter', '');
                jsPrintSetup.setOption('footerStrRight', '');
            <?php endif; ?>
        }
    });
</script>

<?= view('partial/footer') ?>
