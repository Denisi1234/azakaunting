<?php
use App\Libraries\EnterpriseDocumentBuilder;
/**
 * @var int         $sale_id_num
 * @var bool        $print_after_sale
 * @var string      $customer_info
 * @var string      $company_info
 * @var string      $quote_number
 * @var string      $transaction_date
 * @var float       $total
 * @var float       $discount
 * @var array       $cart
 * @var float       $subtotal
 * @var array       $taxes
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

$validUntil = date('d/m/Y', strtotime(($transaction_date ?: date('Y-m-d')) . ' +30 days'));
?>

<?= view('partial/print_receipt', ['print_after_sale' => $print_after_sale ?? false, 'selected_printer' => 'invoice_printer']) ?>

<div class="print_hide" id="control_buttons" style="text-align:right; margin-bottom: 12px;">
    <button type="button" onclick="printdoc();" class="btn btn-info btn-sm" id="show_print_button">
        <span class="glyphicon glyphicon-print">&nbsp;</span><?= lang('Common.print') ?>
    </button>
    <?= anchor("sales/delivery_note/{$sale_id_num}", '<span class="glyphicon glyphicon-file">&nbsp;</span>' . lang('Sales.delivery_note'), ['class' => 'btn btn-default btn-sm', 'id' => 'show_delivery_note_button']) ?>
    <?= anchor("sales/pdf/{$sale_id_num}/quote", '<span class="glyphicon glyphicon-download-alt">&nbsp;</span>PDF', ['class' => 'btn btn-default btn-sm', 'id' => 'download_quote_pdf_button', 'target' => '_blank']) ?>
    <?php if (! empty($customer_email)): ?>
        <button type="button" class="btn btn-info btn-sm" id="show_email_button"><span class="glyphicon glyphicon-envelope">&nbsp;</span><?= lang('Sales.send_quote') ?></button>
    <?php endif; ?>
    <?= anchor('sales', '<span class="glyphicon glyphicon-shopping-cart">&nbsp;</span>' . lang('Sales.register'), ['class' => 'btn btn-default btn-sm', 'id' => 'show_sales_button']) ?>
    <?= anchor('sales/discardsuspendedsale', '<span class="glyphicon glyphicon-remove">&nbsp;</span>' . lang('Sales.discard'), ['class' => 'btn btn-danger btn-sm', 'id' => 'discard_quote_button']) ?>
</div>

<?php
$doc = EnterpriseDocumentBuilder::fromSale('quote', get_defined_vars(), $config ?? null);
if (empty($quote_expiry_date)) {
    $doc['meta_rows'][] = ['label' => 'Valid Until', 'value' => $validUntil];
}
echo view('partial/doc_templates/bootstrap_document', ['doc' => $doc, 'hideDocumentToolbar' => true], ['saveData' => false]);
?>

<?php if (! empty($customer_email)): ?>
    <script type="text/javascript">
        $(document).ready(() => {
            const sendEmail = () => {
                $.get('<?= site_url() . esc("/sales/sendPdf/{$sale_id_num}/quote") ?>', (response) => {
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
