<?php

use App\Libraries\EnterpriseDocumentBuilder;

/**
 * @var int    $sale_id_num
 * @var bool   $print_after_sale
 * @var string $customer_info
 * @var string $company_info
 * @var string $quote_number
 * @var string $transaction_date
 * @var float  $total
 * @var float  $discount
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

$doc = EnterpriseDocumentBuilder::fromSale('quote', get_defined_vars(), $config ?? null);

ob_start();
?>
<?= anchor("sales/delivery_note/{$sale_id_num}", '<span class="glyphicon glyphicon-file"></span> ' . lang('Sales.delivery_note'), ['class' => 'btn btn-default btn-sm', 'id' => 'show_delivery_note_button']) ?>
<?= anchor("sales/pdf/{$sale_id_num}/quote", '<span class="glyphicon glyphicon-download-alt"></span> PDF', ['class' => 'btn btn-default btn-sm', 'id' => 'download_quote_pdf_button', 'target' => '_blank']) ?>
<?php if (! empty($customer_email)): ?>
    <button type="button" class="btn btn-info btn-sm" id="show_email_button"><span class="glyphicon glyphicon-envelope"></span> <?= lang('Sales.send_quote') ?></button>
<?php endif; ?>
<?= anchor('sales', '<span class="glyphicon glyphicon-shopping-cart"></span> ' . lang('Sales.register'), ['class' => 'btn btn-default btn-sm', 'id' => 'show_sales_button']) ?>
<?= anchor('sales/discardsuspendedsale', '<span class="glyphicon glyphicon-remove"></span> ' . lang('Sales.discard'), ['class' => 'btn btn-danger btn-sm', 'id' => 'discard_quote_button']) ?>
<?php
$actionsHtml = ob_get_clean();
?>

<?= view('partial/print_receipt', ['print_after_sale' => $print_after_sale ?? false, 'selected_printer' => 'invoice_printer']) ?>
<?= view('partial/doc_templates/bootstrap_document', [
    'doc'            => $doc,
    'actionsHtml'    => $actionsHtml,
    'tableId'        => 'quote_items_table',
    'exportFileName' => $doc['number'] ?: 'quotation',
    'usePrintDoc'    => true,
]) ?>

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
