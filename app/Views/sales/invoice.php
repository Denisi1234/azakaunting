<?php

use App\Libraries\AzaIcons;
use App\Libraries\EnterpriseDocumentBuilder;

/**
 * @var int    $sale_id_num
 * @var bool   $print_after_sale
 * @var string $customer_info
 * @var string $company_info
 * @var string $invoice_number
 * @var string $transaction_date
 * @var float  $total
 * @var array  $cart
 * @var float  $subtotal
 * @var array  $taxes
 * @var array  $payments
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

if (session('success_message')) {
    echo '<div class="alert alert-dismissible alert-success print_hide">' . esc(session('success_message')) . '</div>';
}
if (session('error_message')) {
    echo '<div class="alert alert-dismissible alert-danger print_hide">' . esc(session('error_message')) . '</div>';
}

$paidTotal = 0.0;

foreach ($payments ?? [] as $payment) {
    $ptype = strtolower(trim((string) ($payment['payment_type'] ?? '')));
    if (str_contains($ptype, 'due')) {
        continue;
    }
    $paidTotal += (float) ($payment['payment_amount'] ?? 0) - (float) ($payment['cash_refund'] ?? 0);
}
$balanceDue = max(0.0, (float) ($total ?? 0) - $paidTotal);

$doc = EnterpriseDocumentBuilder::fromSale('invoice', get_defined_vars(), $config ?? null);

ob_start();
?>
<?php if ($balanceDue > 0.005): ?>
    <button type="button" class="btn btn-primary btn-sm" id="record_payment_btn" data-toggle="modal" data-target="#invoice_payment_modal">
        <?= AzaIcons::ui('credit-card', 14) ?> Register Payment
    </button>
<?php endif; ?>
<a href="<?= site_url("sales/pdf/{$sale_id_num}/invoice") ?>" target="_blank" class="btn btn-default btn-sm" id="download_invoice_pdf_button">
    <?= AzaIcons::ui('download', 14) ?> PDF
</a>
<?php if (! empty($customer_email)): ?>
    <button type="button" class="btn btn-default btn-sm" id="show_email_button">
        <?= AzaIcons::ui('mail', 14) ?> <?= lang('Sales.send_invoice') ?>
    </button>
<?php endif; ?>
<a href="<?= site_url("sales/delivery_note/{$sale_id_num}") ?>" class="btn btn-default btn-sm" id="show_delivery_note_button">
    <?= AzaIcons::ui('truck', 14) ?> Delivery Note
</a>
<?php
$actionsHtml = ob_get_clean();

ob_start();
?>
<?php if ($balanceDue > 0.005): ?>
    <button type="button" class="btn btn-primary btn-sm" data-toggle="modal" data-target="#invoice_payment_modal">
        <?= AzaIcons::ui('credit-card', 14) ?> Register Payment
    </button>
<?php endif; ?>
<?php if (! empty($customer_email)): ?>
    <button type="button" class="btn btn-default btn-sm" onclick="document.getElementById('show_email_button').click();">
        <?= AzaIcons::ui('mail', 14) ?> <?= lang('Sales.send_invoice') ?>
    </button>
<?php endif; ?>
<a href="<?= site_url("sales/delivery_note/{$sale_id_num}") ?>" class="btn btn-default btn-sm">
    <?= AzaIcons::ui('truck', 14) ?> Delivery Note
</a>
<a href="<?= site_url("sales/order/{$sale_id_num}") ?>" class="btn btn-default btn-sm">
    <?= AzaIcons::ui('edit', 14) ?> Open Order
</a>
<?php
$sidebarActionsHtml = ob_get_clean();
?>

<?= view('partial/print_receipt', ['print_after_sale' => $print_after_sale ?? false, 'selected_printer' => 'invoice_printer']) ?>
<?= view('partial/doc_templates/bootstrap_document', [
    'doc'                => $doc,
    'actionsHtml'        => $actionsHtml,
    'sidebarActionsHtml' => $sidebarActionsHtml,
    'pdfUrl'             => site_url("sales/pdf/{$sale_id_num}/invoice"),
    'backUrl'            => site_url('accounting/invoices'),
    'backLabel'          => 'Invoices',
    'tableId'            => 'invoice_items_table',
    'exportFileName'     => $doc['number'] ?: 'invoice',
    'usePrintDoc'        => true,
]) ?>

<?php if ($balanceDue > 0.005): ?>
    <div class="modal fade print_hide" id="invoice_payment_modal" tabindex="-1" role="dialog" aria-labelledby="invoicePaymentModalLabel">
        <div class="modal-dialog modal-sm" role="document">
            <div class="modal-content">
                <?= form_open("sales/recordInvoicePayment/{$sale_id_num}", ['id' => 'invoice_payment_form']) ?>
                    <div class="modal-header">
                        <button type="button" class="close" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button>
                        <h4 class="modal-title" id="invoicePaymentModalLabel">Register Payment</h4>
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
                        <button type="submit" class="btn btn-primary btn-sm">Save Payment</button>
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
