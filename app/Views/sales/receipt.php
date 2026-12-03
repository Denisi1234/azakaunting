<?php
/**
 * @var int    $sale_id_num
 * @var bool   $print_after_sale
 * @var string $receipt_template_view
 * @var array  $config
 */

use App\Libraries\AzaIcons;
use App\Models\Employee;

$template = $receipt_template_view ?? 'receipt_default';
?>

<?= view('partial/header') ?>

<?php
if (isset($error_message)) {
    echo '<div class="alert alert-dismissible alert-danger">' . esc($error_message) . '</div>';
    echo view('partial/footer');

    return;
}
?>

<?php if (! empty($customer_email)): ?>
    <script type="text/javascript">
        $(document).ready(function() {
            const sendEmail = function() {
                $.get('<?= site_url() . esc("/sales/sendPdf/{$sale_id_num}/receipt") ?>',
                    function(response) {
                        $.notify({
                            message: response.message
                        }, {
                            type: response.success ? 'success' : 'danger'
                        });
                    }, 'json'
                );
            };

            $('#show_email_button').click(sendEmail);

            <?php if (! empty($email_receipt)): ?>
                sendEmail();
            <?php endif; ?>
        });
    </script>
<?php endif; ?>

<?= view('partial/print_receipt', ['print_after_sale' => $print_after_sale, 'selected_printer' => 'receipt_printer']) ?>

<div class="aza-sales-shell aza-fullbleed">
    <div class="aza-sales-cp print_hide" id="control_buttons">
        <div class="aza-sales-cp-left">
            <a href="<?= site_url('sales_terminal') ?>" class="btn btn-primary btn-sm" id="show_sales_button">Sales Terminal</a>
            <div class="aza-sales-breadcrumb aza-sales-d-only">
                <a href="<?= site_url('sales/orders') ?>" class="aza-sales-breadcrumb-parent">Orders</a>
                <span class="aza-sales-breadcrumb-curr">Receipt POS <?= (int) $sale_id_num ?></span>
            </div>
        </div>
        <div class="aza-sales-cp-right">
            <button type="button" onclick="printdoc();" class="btn btn-default btn-sm" id="show_print_button">
                <?= AzaIcons::ui('printer', 14) ?> <?= esc(lang('Common.print')) ?>
            </button>
            <?php if (! empty($customer_email)): ?>
                <button type="button" class="btn btn-default btn-sm" id="show_email_button">
                    <?= AzaIcons::ui('mail', 14) ?> <?= esc(lang('Sales.send_receipt')) ?>
                </button>
            <?php endif; ?>
            <?php
            $employee = model(Employee::class);
if ($employee->has_grant('reports_sales', session('person_id'))): ?>
                <a href="<?= site_url('sales/manage') ?>" class="btn btn-default btn-sm" id="show_takings_button">
                    <?= AzaIcons::ui('list', 14) ?> <?= esc(lang('Sales.takings')) ?>
                </a>
            <?php endif; ?>
        </div>
    </div>

    <div style="padding: 16px;">
        <?= view('sales/' . $template) ?>
    </div>
</div>

<?= view('partial/footer') ?>
