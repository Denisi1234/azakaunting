<?php
/**
 * @var object $person_info
 * @var array  $packages
 * @var mixed  $selected_package
 * @var bool   $use_destination_based_tax
 * @var string $sales_tax_code_label
 * @var string $employee
 * @var float  $outstanding_balance
 * @var array  $outstanding_sales
 * @var array  $config
 */
$controllerName = 'customers';
?>

<div id="required_fields_message"><?= lang('Common.fields_required_message') ?></div>
<ul id="error_message_box" class="error_message_box"></ul>

<?= form_open("{$controllerName}/save/{$person_info->person_id}", ['id' => 'customer_form', 'class' => 'form-horizontal']) ?>

    <ul class="nav nav-tabs nav-justified" data-tabs="tabs">
        <li class="active" role="presentation">
            <a data-toggle="tab" href="#customer_basic_info"><?= lang('Customers.basic_information') ?></a>
        </li>
        <?php if (! empty($stats)) { ?>
            <li role="presentation">
                <a data-toggle="tab" href="#customer_stats_info"><?= lang('Customers.stats_info') ?></a>
            </li>
        <?php } ?>
        <?php if (! empty($mailchimp_info) && ! empty($mailchimp_activity)) { ?>
            <li role="presentation">
                <a data-toggle="tab" href="#customer_mailchimp_info"><?= lang('Customers.mailchimp_info') ?></a>
            </li>
        <?php } ?>
    </ul>

    <div class="tab-content">
        <div class="tab-pane fade in active" id="customer_basic_info">
            <fieldset>
                <div class="form-group form-group-sm">
                    <?= form_label(lang('Customers.consent'), 'consent', ['class' => 'control-label col-xs-3 text-danger required']) ?>
                    <div class="col-xs-1">
                        <?= form_checkbox('consent', 1, empty($person_info->consent) ? empty($config['enforce_privacy']) : (bool) $person_info->consent) ?>
                    </div>
                </div>

                <?= view('people/form_basic_info') ?>

                <div class="form-group form-group-sm">
                    <?= form_label(lang('Customers.discount_type'), 'discount_type', ['class' => 'control-label col-xs-3']) ?>
                    <div class="col-xs-8">
                        <label class="radio-inline">
                            <?= form_radio([
                                'name'    => 'discount_type',
                                'type'    => 'radio',
                                'id'      => 'discount_type_percent',
                                'value'   => 0,
                                'checked' => (int) ($person_info->discount_type ?? 0) === PERCENT,
                            ]) ?> <?= lang('Customers.discount_percent') ?>
                        </label>
                        <label class="radio-inline">
                            <?= form_radio([
                                'name'    => 'discount_type',
                                'type'    => 'radio',
                                'id'      => 'discount_type_fixed',
                                'value'   => 1,
                                'checked' => (int) ($person_info->discount_type ?? 0) === FIXED,
                            ]) ?> <?= lang('Customers.discount_fixed') ?>
                        </label>
                    </div>
                </div>

                <div class="form-group form-group-sm">
                    <?= form_label(lang('Customers.discount'), 'discount', ['class' => 'control-label col-xs-3']) ?>
                    <div class="col-xs-3">
                        <div class="input-group input-group-sm">
                            <?= form_input([
                                'name'    => 'discount',
                                'id'      => 'discount',
                                'class'   => 'form-control input-sm',
                                'onClick' => 'this.select();',
                                'value'   => (int) ($person_info->discount_type ?? 0) === FIXED ? to_currency_no_money((float) ($person_info->discount ?? 0)) : to_decimals((float) ($person_info->discount ?? 0)),
                            ]) ?>
                        </div>
                    </div>
                </div>

                <div class="form-group form-group-sm">
                    <?= form_label(lang('Customers.company_name'), 'customer_company_name', ['class' => 'control-label col-xs-3']) ?>
                    <div class="col-xs-8">
                        <?= form_input([
                            'name'  => 'company_name',
                            'id'    => 'customer_company_name',
                            'class' => 'form-control input-sm',
                            'value' => $person_info->company_name,
                        ]) ?>
                    </div>
                </div>

                <div class="form-group form-group-sm">
                    <?= form_label(lang('Customers.account_number'), 'account_number', ['class' => 'control-label col-xs-3']) ?>
                    <div class="col-xs-4">
                        <?= form_input([
                            'name'  => 'account_number',
                            'id'    => 'account_number',
                            'class' => 'form-control input-sm',
                            'value' => $person_info->account_number,
                        ]) ?>
                    </div>
                </div>

                <div class="form-group form-group-sm">
                    <?= form_label(lang('Customers.credit_limit'), 'credit_limit', ['class' => 'control-label col-xs-3']) ?>
                    <div class="col-xs-4">
                        <?= form_input([
                            'name'        => 'credit_limit',
                            'id'          => 'credit_limit',
                            'class'       => 'form-control input-sm',
                            'value'       => $person_info->credit_limit === null ? '' : to_currency_no_money((float) $person_info->credit_limit),
                            'placeholder' => lang('Customers.no_credit_limit'),
                        ]) ?>
                    </div>
                </div>

                <div class="form-group form-group-sm">
                    <?= form_label(lang('Customers.outstanding_balance'), 'outstanding_balance', ['class' => 'control-label col-xs-3']) ?>
                    <div class="col-xs-4">
                        <?= form_input([
                            'name'     => 'outstanding_balance',
                            'id'       => 'outstanding_balance',
                            'class'    => 'form-control input-sm',
                            'value'    => to_currency_no_money($outstanding_balance),
                            'disabled' => true,
                        ]) ?>
                    </div>
                </div>

                <div class="form-group form-group-sm">
                    <?= form_label(lang('Customers.credit_terms_days'), 'credit_terms_days', ['class' => 'control-label col-xs-3']) ?>
                    <div class="col-xs-4">
                        <?= form_input([
                            'name'  => 'credit_terms_days',
                            'id'    => 'credit_terms_days',
                            'class' => 'form-control input-sm',
                            'value' => $person_info->credit_terms_days ?? 30,
                            'type'  => 'number',
                            'min'   => 0,
                            'max'   => 3650,
                        ]) ?>
                    </div>
                </div>

                <?php if ($outstanding_sales !== []): ?>
                    <div class="form-group form-group-sm">
                        <div class="col-xs-12">
                            <table class="table table-condensed table-striped">
                                <thead>
                                    <tr>
                                        <th><?= lang('Customers.invoice') ?></th>
                                        <th><?= lang('Customers.due_date') ?></th>
                                        <th><?= lang('Customers.days_overdue') ?></th>
                                        <th class="text-right"><?= lang('Customers.balance_due') ?></th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($outstanding_sales as $creditSale): ?>
                                        <tr>
                                            <td><?= esc($creditSale['invoice_number'] ?: 'POS ' . $creditSale['sale_id']) ?></td>
                                            <td><?= esc($creditSale['due_date']) ?></td>
                                            <td><?= esc((string) $creditSale['days_overdue']) ?></td>
                                            <td class="text-right"><?= to_currency($creditSale['balance']) ?></td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                <?php endif; ?>

                <div class="form-group form-group-sm">
                    <?= form_label(lang('Customers.tax_id'), 'tax_id', ['class' => 'control-label col-xs-3']) ?>
                    <div class="col-xs-4">
                        <?= form_input([
                            'name'  => 'tax_id',
                            'id'    => 'tax_id',
                            'class' => 'form-control input-sm',
                            'value' => $person_info->tax_id,
                        ]) ?>
                    </div>
                </div>

                <?php if (! empty($config['customer_reward_enable'])): ?>
                    <div class="form-group form-group-sm">
                        <?= form_label(lang('Customers.rewards_package'), 'rewards', ['class' => 'control-label col-xs-3']) ?>
                        <div class="col-xs-8">
                            <?= form_dropdown('package_id', $packages, $selected_package, 'class="form-control input-sm"') ?>
                        </div>
                    </div>

                    <div class="form-group form-group-sm">
                        <?= form_label(lang('Customers.available_points'), 'available_points', ['class' => 'control-label col-xs-3']) ?>
                        <div class="col-xs-4">
                            <?= form_input([
                                'name'     => 'available_points',
                                'id'       => 'available_points',
                                'class'    => 'form-control input-sm',
                                'value'    => $person_info->points,
                                'disabled' => '',
                            ]) ?>
                        </div>
                    </div>
                <?php endif; ?>

                <div class="form-group form-group-sm">
                    <?= form_label(lang('Customers.taxable'), 'taxable', ['class' => 'control-label col-xs-3']) ?>
                    <div class="col-xs-1">
                        <?= form_checkbox('taxable', 1, (int) ($person_info->taxable ?? 1) === 1) ?>
                    </div>
                </div>

                <?php if (! empty($use_destination_based_tax)) { ?>
                    <div class="form-group form-group-sm">
                        <?= form_label(lang('Customers.tax_code'), 'sales_tax_code_name', ['class' => 'control-label col-xs-3']) ?>
                        <div class="col-xs-8">
                            <div class="input-group input-group-sm">
                                <?= form_input([
                                    'name'  => 'sales_tax_code_name',
                                    'id'    => 'sales_tax_code_name',
                                    'class' => 'form-control input-sm',
                                    'size'  => '50',
                                    'value' => $sales_tax_code_label,
                                ]) ?>
                                <?= form_hidden('sales_tax_code_id', $person_info->sales_tax_code_id) ?>
                            </div>
                        </div>
                    </div>
                <?php } ?>

                <?= form_hidden('date', to_datetime(strtotime($person_info->date))) ?>
                <?= form_hidden('employee_id', $person_info->employee_id) ?>
            </fieldset>
        </div>

        <?php if (! empty($stats)) { ?>
            <div class="tab-pane" id="customer_stats_info">
                <fieldset style="margin-top:12px;">
                    <div class="form-group form-group-sm">
                        <?= form_label(lang('Customers.total'), 'total', ['class' => 'control-label col-xs-5']) ?>
                        <div class="col-xs-5">
                            <?= form_input(['id' => 'total', 'class' => 'form-control input-sm', 'value' => to_currency((float) ($stats->total ?? 0)), 'disabled' => '']) ?>
                        </div>
                    </div>
                    <div class="form-group form-group-sm">
                        <?= form_label(lang('Customers.max'), 'max', ['class' => 'control-label col-xs-5']) ?>
                        <div class="col-xs-5">
                            <?= form_input(['id' => 'max', 'class' => 'form-control input-sm', 'value' => to_currency((float) ($stats->max ?? 0)), 'disabled' => '']) ?>
                        </div>
                    </div>
                    <div class="form-group form-group-sm">
                        <?= form_label(lang('Customers.min'), 'min', ['class' => 'control-label col-xs-5']) ?>
                        <div class="col-xs-5">
                            <?= form_input(['id' => 'min', 'class' => 'form-control input-sm', 'value' => to_currency((float) ($stats->min ?? 0)), 'disabled' => '']) ?>
                        </div>
                    </div>
                    <div class="form-group form-group-sm">
                        <?= form_label(lang('Customers.average'), 'average', ['class' => 'control-label col-xs-5']) ?>
                        <div class="col-xs-5">
                            <?= form_input(['id' => 'average', 'class' => 'form-control input-sm', 'value' => to_currency((float) ($stats->average ?? 0)), 'disabled' => '']) ?>
                        </div>
                    </div>
                    <div class="form-group form-group-sm">
                        <?= form_label(lang('Customers.quantity'), 'quantity', ['class' => 'control-label col-xs-5']) ?>
                        <div class="col-xs-5">
                            <?= form_input(['id' => 'quantity', 'class' => 'form-control input-sm', 'value' => to_quantity_decimals((float) ($stats->quantity ?? 0)), 'disabled' => '']) ?>
                        </div>
                    </div>
                    <div class="form-group form-group-sm">
                        <?= form_label(lang('Customers.avg_discount'), 'avg_discount', ['class' => 'control-label col-xs-5']) ?>
                        <div class="col-xs-5">
                            <?= form_input(['id' => 'avg_discount', 'class' => 'form-control input-sm', 'value' => to_decimals((float) ($stats->avg_discount ?? 0)) . '%', 'disabled' => '']) ?>
                        </div>
                    </div>
                </fieldset>
            </div>
        <?php } ?>

        <?php if (! empty($mailchimp_info) && ! empty($mailchimp_activity)) { ?>
            <div class="tab-pane" id="customer_mailchimp_info">
                <fieldset style="margin-top:12px;">
                    <div class="form-group form-group-sm">
                        <?= form_label(lang('Customers.mailchimp_status'), 'mailchimp_status', ['class' => 'control-label col-xs-3']) ?>
                        <div class="col-xs-5">
                            <?= form_dropdown(
                                'mailchimp_status',
                                [
                                    'subscribed'   => 'subscribed',
                                    'unsubscribed' => 'unsubscribed',
                                    'cleaned'      => 'cleaned',
                                    'pending'      => 'pending',
                                ],
                                $mailchimp_info['status'],
                                ['id' => 'mailchimp_status', 'class' => 'form-control input-sm'],
                            ) ?>
                        </div>
                    </div>
                    <div class="form-group form-group-sm">
                        <?= form_label(lang('Customers.mailchimp_vip'), 'mailchimp_vip', ['class' => 'control-label col-xs-3']) ?>
                        <div class="col-xs-1">
                            <?= form_checkbox('mailchimp_vip', 1, ($mailchimp_info['vip'] ?? 0) === 1) ?>
                        </div>
                    </div>
                </fieldset>
            </div>
        <?php } ?>
    </div>

<?= form_close() ?>

<script type="text/javascript">
    $(document).ready(function() {
        $("input[name='sales_tax_code_name']").change(function() {
            if (!$("input[name='sales_tax_code_name']").val()) {
                $("input[name='sales_tax_code_id']").val('');
            }
        });

        const fill_value = function(event, ui) {
            event.preventDefault();
            $("input[name='sales_tax_code_id']").val(ui.item.value);
            $("input[name='sales_tax_code_name']").val(ui.item.label);
        };

        $('#sales_tax_code_name').autocomplete({
            source: "<?= esc('taxes/suggestTaxCodes') ?>",
            minChars: 0,
            delay: 15,
            cacheLength: 1,
            appendTo: '.modal-content',
            select: fill_value,
            focus: fill_value
        });

        $('#customer_form').validate($.extend({
            submitHandler: function(form) {
                $(form).ajaxSubmit({
                    success: function(response) {
                        dialog_support.hide();
                        table_support.handle_submit("<?= $controllerName ?>", response);
                    },
                    dataType: 'json'
                });
            },
            errorLabelContainer: '#error_message_box',
            rules: {
                first_name: 'required',
                last_name: 'required',
                consent: 'required',
                email: {
                    remote: {
                        url: "<?= "{$controllerName}/checkEmail" ?>",
                        type: 'POST',
                        data: { 'person_id': "<?= $person_info->person_id ?>" }
                    }
                },
                account_number: {
                    remote: {
                        url: "<?= "{$controllerName}/checkAccountNumber" ?>",
                        type: 'POST',
                        data: { 'person_id': "<?= $person_info->person_id ?>" }
                    }
                }
            },
            messages: {
                first_name: "<?= lang('Common.first_name_required') ?>",
                last_name: "<?= lang('Common.last_name_required') ?>",
                consent: "<?= lang('Customers.consent_required') ?>",
                email: "<?= lang('Customers.email_duplicate') ?>",
                account_number: "<?= lang('Customers.account_number_duplicate') ?>"
            }
        }, form_support.error));
    });
</script>
