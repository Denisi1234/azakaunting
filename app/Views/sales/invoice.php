<?php
use App\Libraries\EnterpriseDocumentBuilder;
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
$amountPaid   = max(0.0, round($amountPaid, 2));
$balanceDue   = max(0.0, round((float) ($total ?? 0) - $amountPaid, 2));
$dueDate      = date('d/m/Y', strtotime(($transaction_date ?: date('Y-m-d')) . ' +30 days'));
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

<?php
$doc = EnterpriseDocumentBuilder::fromSale('invoice', get_defined_vars(), $config ?? null);
$doc['meta_rows'][] = ['label' => 'Due Date', 'value' => $dueDate];
echo view('partial/doc_templates/bootstrap_document', ['doc' => $doc, 'hideDocumentToolbar' => true], ['saveData' => false]);
?>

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
