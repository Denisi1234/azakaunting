<?php

use App\Libraries\AzaIcons;
use App\Libraries\EnterpriseDocumentBuilder;

/**
 * @var int    $sale_id_num
 * @var bool   $print_after_sale
 * @var string $sales_work_order
 * @var string $customer_info
 * @var string $company_info
 * @var string $work_order_number_label
 * @var string $work_order_number
 * @var string $transaction_date
 * @var bool   $print_price_info
 * @var string $total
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

$doc = EnterpriseDocumentBuilder::fromSale('work_order', get_defined_vars(), $config ?? null);

ob_start();
?>
<a href="<?= site_url("sales/pdf/{$sale_id_num}/work_order") ?>" target="_blank" class="btn btn-default btn-sm" id="download_work_order_pdf_button">
    <?= AzaIcons::ui('download', 14) ?> PDF
</a>
<?php if (! empty($customer_email)): ?>
    <button type="button" class="btn btn-default btn-sm" id="show_email_button">
        <?= AzaIcons::ui('mail', 14) ?> <?= lang('Sales.send_work_order') ?>
    </button>
<?php endif; ?>
<a href="<?= site_url('sales_terminal') ?>" class="btn btn-default btn-sm" id="show_sales_button">
    <?= AzaIcons::ui('store', 14) ?> Sales Terminal
</a>
<?php
$actionsHtml = ob_get_clean();

ob_start();
?>
<?php if (! empty($customer_email)): ?>
    <button type="button" class="btn btn-default btn-sm" onclick="document.getElementById('show_email_button').click();">
        <?= AzaIcons::ui('mail', 14) ?> <?= lang('Sales.send_work_order') ?>
    </button>
<?php endif; ?>
<a href="<?= site_url("sales/order/{$sale_id_num}") ?>" class="btn btn-default btn-sm">
    <?= AzaIcons::ui('edit', 14) ?> Open Order
</a>
<a href="<?= site_url('sales/discard_suspended_sale') ?>" class="btn btn-default btn-sm text-danger" id="discard_work_order_button">
    <?= AzaIcons::ui('x', 14) ?> <?= lang('Sales.discard') ?>
</a>
<?php
$sidebarActionsHtml = ob_get_clean();
?>

<?= view('partial/print_receipt', ['print_after_sale' => $print_after_sale ?? false, 'selected_printer' => 'invoice_printer']) ?>
<?= view('partial/doc_templates/bootstrap_document', [
    'doc'                => $doc,
    'actionsHtml'        => $actionsHtml,
    'sidebarActionsHtml' => $sidebarActionsHtml,
    'pdfUrl'             => site_url("sales/pdf/{$sale_id_num}/work_order"),
    'backUrl'            => site_url('sales/orders'),
    'backLabel'          => 'Orders',
    'tableId'            => 'work_order_items_table',
    'exportFileName'     => $doc['number'] ?: 'work_order',
    'usePrintDoc'        => true,
]) ?>

<?php if (! empty($customer_email)): ?>
    <script type="text/javascript">
        $(document).ready(() => {
            const sendEmail = () => {
                $.get('<?= site_url("sales/sendPdf/{$sale_id_num}/work_order") ?>', (response) => {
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
