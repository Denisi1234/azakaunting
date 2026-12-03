<?php
/**
 * @var array  $sale_info
 * @var bool   $balance_due
 * @var array  $new_payment_options
 * @var string $payment_type_new
 * @var float  $payment_amount_new
 * @var array  $payments
 * @var array  $payment_amounts
 * @var array  $payment_options
 * @var string $selected_customer_name
 * @var int    $selected_customer_id
 * @var string $selected_employee_name
 * @var int    $selected_employee_id
 * @var string $controller_name
 * @var array  $config
 */
use App\Libraries\AzaIcons;

?>

<?php if (! service('request')->isAJAX()): ?>
<?= view('partial/header') ?>
<div class="aza-sales-shell aza-fullbleed">
    <div class="aza-sales-cp print_hide">
        <div class="aza-sales-cp-left">
            <a href="<?= site_url('sales/manage') ?>" class="btn btn-default btn-sm">
                <?= AzaIcons::ui('arrow-left', 14) ?> Sales History
            </a>
            <div class="aza-sales-breadcrumb aza-sales-d-only">
                <a href="<?= site_url('sales/orders') ?>" class="aza-sales-breadcrumb-parent">Orders</a>
                <span class="aza-sales-breadcrumb-curr">POS <?= (int) $sale_info['sale_id'] ?></span>
            </div>
        </div>
        <div class="aza-sales-cp-right">
            <a href="<?= site_url('sales/order/' . $sale_info['sale_id']) ?>" class="btn btn-default btn-sm">
                <?= AzaIcons::ui('file-text', 14) ?> Order View
            </a>
            <button type="button" class="btn btn-primary btn-sm" onclick="$('#sales_edit_form').submit();">Save</button>
        </div>
    </div>

    <div class="aza-doc-canvas">
        <div class="aza-doc-container" style="max-width: 820px;">
            <div class="aza-doc-sheet">
                <div class="aza-doc-overline">Sale Record</div>
                <h1 class="aza-doc-h1" style="margin-bottom: 18px;">POS <?= (int) $sale_info['sale_id'] ?></h1>
<?php endif; ?>
<div id="required_fields_message"><?= lang('Common.fields_required_message') ?></div>
<ul id="error_message_box" class="error_message_box"></ul>

<?= form_open('sales/save/' . $sale_info['sale_id'], ['id' => 'sales_edit_form', 'class' => 'form-horizontal']) ?>
    <fieldset id="sale_basic_info">

        <div class="form-group form-group-sm">
            <?= form_label(lang('Sales.receipt_number'), 'receipt_number', ['class' => 'control-label col-xs-3']) ?>
            <?= anchor('sales/receipt/' . $sale_info['sale_id'], 'POS ' . $sale_info['sale_id'], ['target' => '_blank', 'class' => 'control-label col-xs-8', 'style' => 'text-align: left']) ?>
        </div>

        <div class="form-group form-group-sm">
            <?= form_label(lang('Sales.date'), 'date', ['class' => 'control-label col-xs-3']) ?>
            <div class="col-xs-8">
                <?= form_input(['name' => 'date', 'value' => to_datetime(strtotime($sale_info['sale_time'])), 'class' => 'datetime form-control input-sm']) ?>
            </div>
        </div>

        <?php if ($config['invoice_enable']) { ?>
            <div class="form-group form-group-sm">
                <?= form_label(lang('Sales.invoice_number'), 'invoice_number', ['class' => 'control-label col-xs-3']) ?>
                <div class="col-xs-8">
                    <?php if (! empty($sale_info['invoice_number']) && isset($sale_info['customer_id']) && ! empty($sale_info['email'])): ?>
                        <?= form_input(['name' => 'invoice_number', 'size' => 10, 'value' => $sale_info['invoice_number'], 'id' => 'invoice_number', 'class' => 'form-control input-sm']) ?>
                        <a id="send_invoice" href="javascript:void(0);"><?= lang('Sales.send_invoice') ?></a>
                    <?php else: ?>
                        <?= form_input(['name' => 'invoice_number', 'value' => $sale_info['invoice_number'], 'id' => 'invoice_number', 'class' => 'form-control input-sm']) ?>
                    <?php endif; ?>
                </div>
            </div>
        <?php } ?>

        <?php if ($balance_due) { ?>
            <div class="form-group form-group-sm">
                <?= form_label(lang('Sales.payment'), 'payment_new', ['class' => 'control-label col-xs-3']) ?>
                <div class="col-xs-4">
                    <?= form_dropdown('payment_type_new', $new_payment_options, $payment_type_new, ['id' => 'payment_types_new', 'class' => 'form-control']) ?>
                </div>
                <div class="col-xs-4">
                    <div class="input-group input-group-sm">
                        <?php if (! is_right_side_currency_symbol()): ?>
                            <span class="input-group-addon input-sm"><b><?= esc($config['currency_symbol']) ?></b></span>
                        <?php endif; ?>
                        <?= form_input(['name' => 'payment_amount_new', 'value' => $payment_amount_new, 'id' => 'payment_amount_new', 'class' => 'form-control input-sm']) // TODO: potentially we need to add type to be float/decimal/numeric to reduce improper data entry?>
                        <?php if (is_right_side_currency_symbol()): ?>
                            <span class="input-group-addon input-sm"><b><?= esc($config['currency_symbol']) ?></b></span>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
            <div class="form-group form-group-sm reference-code-input-new" style="display:none;">
                <?= form_label(lang('Sales.reference_code'), 'reference_code_new', ['class' => 'control-label col-xs-3']) ?>
                <div class="col-xs-8">
                    <?= form_input(['name' => 'reference_code_new', 'id' => 'reference_code_new', 'value' => '', 'class' => 'form-control input-sm', 'disabled' => true]) ?>
                </div>
            </div>
        <?php } ?>

        <?php
        $i = 0;

foreach ($payments as $row) {
    ?>
            <div class="form-group form-group-sm">
                <?= form_label(lang('Sales.payment'), "payment_{$i}", ['class' => 'control-label col-xs-3']) ?>
                <div class="col-xs-4">
                    <?php // No editing of Gift Card payments as it's a complex change?>
                    <?= form_hidden("payment_id_{$i}", $row->payment_id) ?>
                    <?= form_hidden("reference_code_{$i}", $row->reference_code ?? '') ?>
                    <?php if (! empty(strstr($row->payment_type, lang('Sales.giftcard')))): ?>
                        <?= form_input(['name' => "payment_type_{$i}", 'value' => $row->payment_type, 'id' => "payment_type_{$i}", 'class' => 'form-control input-sm', 'readonly' => 'true']) ?>
                    <?php else: ?>
                        <?= form_dropdown("payment_type_{$i}", $payment_options, $row->payment_type, ['id' => "payment_types_{$i}", 'class' => 'form-control']) ?>
                    <?php endif; ?>
                </div>
                <div class="col-xs-4">
                    <div class="input-group input-group-sm">
                        <?php if (! is_right_side_currency_symbol()): ?>
                            <span class="input-group-addon input-sm"><b><?= esc($config['currency_symbol']) ?></b></span>
                        <?php endif; ?>
                        <?= form_input(['name' => "payment_amount_{$i}", 'value' => to_currency_no_money($row->payment_amount), 'id' => "payment_amount_{$i}", 'class' => 'form-control input-sm', 'readonly' => 'true'])    // TODO: add type attribute?>
                        <?php if (is_right_side_currency_symbol()): ?>
                            <span class="input-group-addon input-sm"><b><?= esc($config['currency_symbol']) ?></b></span>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <div class="form-group form-group-sm">
                <?= form_label(lang('Sales.refund'), "refund_{$i}", ['class' => 'control-label col-xs-3']) ?>
                <div class="col-xs-4">
                    <?php // No editing of Gift Card payments as it's a complex change?>
                    <?php if (! empty(strstr($row->payment_type, lang('Sales.giftcard')))): ?>
                        <?= form_input(['name' => "refund_type_{$i}", 'value' => lang('Sales.cash'), 'id' => "refund_type_{$i}", 'class' => 'form-control input-sm', 'readonly' => 'true']) ?>
                    <?php else: ?>
                        <?= form_dropdown("refund_type_{$i}", $payment_options, lang('Sales.cash'), ['id' => "refund_types_{$i}", 'class' => 'form-control']) ?>
                    <?php endif; ?>
                </div>
                <div class="col-xs-4">
                    <div class="input-group input-group-sm">
                        <?php if (! is_right_side_currency_symbol()): ?>
                            <span class="input-group-addon input-sm"><b><?= esc($config['currency_symbol']) ?></b></span>
                        <?php endif; ?>
                        <?= form_input(['name' => "refund_amount_{$i}", 'value' => to_currency_no_money($row->cash_refund), 'id' => "refund_amount_{$i}", 'class' => 'form-control input-sm', 'readonly' => 'true']) ?>
                        <?php if (is_right_side_currency_symbol()): ?>
                            <span class="input-group-addon input-sm"><b><?= esc($config['currency_symbol']) ?></b></span>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        <?php
        $i++;
}
echo form_hidden('number_of_payments', (string) $i);
?>

        <div class="form-group form-group-sm">
            <?= form_label(lang('Sales.customer'), 'customer', ['class' => 'control-label col-xs-3']) ?>
            <div class="col-xs-8">
                <?= form_input(['name' => 'customer_name', 'value' => $selected_customer_name, 'id' => 'customer_name', 'class' => 'form-control input-sm']) ?>
                <?= form_hidden('customer_id', $selected_customer_id ?? '') ?>
            </div>
        </div>

        <div class="form-group form-group-sm">
            <?= form_label(lang('Sales.employee'), 'employee', ['class' => 'control-label col-xs-3']) ?>
            <div class="col-xs-8">
                <?= form_input(['name' => 'employee_name', 'value' => $selected_employee_name, 'id' => 'employee_name', 'class' => 'form-control input-sm']) ?>
                <?= form_hidden('employee_id', $selected_employee_id) ?>
            </div>
        </div>

        <div class="form-group form-group-sm">
            <?= form_label(lang('Sales.comment'), 'comment', ['class' => 'control-label col-xs-3']) ?>
            <div class="col-xs-8">
                <?= form_textarea(['name' => 'comment', 'value' => $sale_info['comment'], 'id' => 'comment', 'class' => 'form-control input-sm']) ?>
            </div>
        </div>

    </fieldset>
<?= form_close() ?>

<script type="text/javascript">
    $(document).ready(function() {
        <?php if (! empty($sale_info['email'])): ?>
            $('#send_invoice').click(function(event) {
                if (confirm("<?= lang('Sales.invoice_confirm') . ' ' . $sale_info['email'] ?>")) {
                    $.get("<?= esc(site_url($controller_name . '/sendPdf/' . $sale_info['sale_id'])) ?>",
                        function(response) {
                            if (typeof BootstrapDialog !== 'undefined') {
                                BootstrapDialog.closeAll();
                            }
                            $.notify({
                                message: response.message
                            }, {
                                type: response.success ? 'success' : 'danger'
                            });
                        }, 'json'
                    );
                }
            });
        <?php endif; ?>

        <?= view('partial/datepicker_locale') ?>

        const fill_value_customer = function(event, ui) {
            event.preventDefault();
            $("input[name='customer_id']").val(ui.item.value);
            $("input[name='customer_name']").val(ui.item.label);
        };

        $('#customer_name').autocomplete({
            source: "<?= esc(site_url('customers/suggest')) ?>",
            minChars: 0,
            delay: 15,
            cacheLength: 1,
            appendTo: $('.modal-content').length ? '.modal-content' : 'body',
            select: fill_value_customer,
            focus: fill_value_customer
        });

        const fill_value_employee = function(event, ui) {
            event.preventDefault();
            $("input[name='employee_id']").val(ui.item.value);
            $("input[name='employee_name']").val(ui.item.label);
        };

        $('#employee_name').autocomplete({
            source: "<?= esc(site_url('employees/suggest')) ?>",
            minChars: 0,
            delay: 15,
            cacheLength: 1,
            appendTo: $('.modal-content').length ? '.modal-content' : 'body',
            select: fill_value_employee,
            focus: fill_value_employee
        });

        const referenceCodePaymentTypes = <?= json_encode($reference_code_payment_types ?? []) ?>;

        $('#payment_types_new').on('change', function() {
            const paymentType = $(this).val();
            const needsReferenceCode = referenceCodePaymentTypes.indexOf(paymentType) !== -1;
            if (needsReferenceCode) {
                $('.reference-code-input-new').show();
                $('#reference_code_new').attr('disabled', false);
            } else {
                $('.reference-code-input-new').hide();
                $('#reference_code_new').attr('disabled', true).val('');
            }
        });

        $('button#delete').click(function() {
            if (typeof dialog_support !== 'undefined') {
                dialog_support.hide();
            }
            table_support.do_delete("<?= esc($controller_name); ?>", <?= $sale_info['sale_id'] ?>);
        });

        $('button#restore').click(function() {
            if (typeof dialog_support !== 'undefined') {
                dialog_support.hide();
            }
            table_support.do_restore("<?= esc($controller_name) ?>", <?= $sale_info['sale_id'] ?>);
        });

        const isStandaloneEdit = <?= service('request')->isAJAX() ? 'false' : 'true' ?>;

        $('#sales_edit_form').validate($.extend({
            submitHandler: function(form) {
                $(form).ajaxSubmit({
                    success: function(response) {
                        if (isStandaloneEdit) {
                            if (response && response.success) {
                                $.notify({ message: response.message || 'Sale updated.' }, { type: 'success' });
                                window.location.href = "<?= esc(! empty($sale_info['invoice_number']) ? site_url('sales/invoice/' . $sale_info['sale_id']) : site_url('sales/manage')) ?>";
                            } else {
                                $.notify({ message: (response && response.message) || 'Unable to update sale.' }, { type: 'danger' });
                            }
                            return;
                        }

                        if (typeof dialog_support !== 'undefined') {
                            dialog_support.hide();
                        }
                        table_support.handle_submit("<?= esc($controller_name) ?>", response);

                        const params = $.param(table_support.query_params());
                        $.get("<?= esc(site_url($controller_name . '/search')) ?>?" + params, function(searchResponse) {
                            $("#payment_summary").html(searchResponse.payment_summary);
                        }, 'json');
                    },
                    dataType: 'json'
                });
            },

            errorLabelContainer: '#error_message_box',

            rules: {
                invoice_number: {
                    remote: {
                        url: "<?= esc(site_url($controller_name . '/checkInvoiceNumber')) ?>",
                        type: 'POST',
                        data: {
                            'sale_id': <?= $sale_info['sale_id'] ?>,
                            'invoice_number': function() {
                                return $('#invoice_number').val();
                            }
                        }
                    }
                }
            },

            messages: {
                invoice_number: "<?= lang('Sales.invoice_number_duplicate') ?>"
            }
        }, typeof form_support !== 'undefined' ? form_support.error : {}));
    });
</script>

<?php if (! service('request')->isAJAX()): ?>
            <script type="text/javascript">
                if (typeof table_support !== 'undefined' && !table_support.options) {
                    table_support.query_params = function() { return {}; };
                    table_support.handle_submit = function(resource, response) {
                        if (response && response.success) {
                            window.location.href = "<?= site_url('sales/manage') ?>";
                        } else if (response && response.message) {
                            $.notify(response.message, { type: 'danger' });
                        }
                    };
                }
            </script>
            <div class="text-right" style="margin-top: 18px; padding-top: 14px; border-top: 1px solid var(--aza-border);">
                <a href="<?= site_url('sales/manage') ?>" class="btn btn-default btn-sm">Back</a>
                <button type="button" class="btn btn-primary btn-sm" onclick="$('#sales_edit_form').submit();">Save Changes</button>
            </div>
            </div>
        </div>
    </div>
</div>
<?= view('partial/footer') ?>
<?php endif; ?>
