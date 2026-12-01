<?php
/** @var array $config */
?>

<?= form_open('config/saveLocale/', ['id' => 'locale_config_form', 'class' => 'form-horizontal']) ?>
    <div id="config_wrapper">
        <fieldset id="config_info">

            <div id="required_fields_message"><?= lang('Common.fields_required_message') ?></div>
            <ul id="locale_error_message_box" class="error_message_box"></ul>

            <div class="form-group form-group-sm">
                <?= form_label(lang('Config.language'), 'language', ['class' => 'control-label col-xs-3 col-sm-2']) ?>
                <div class="col-xs-9 col-sm-6 col-md-5 col-lg-4">
                    <?= form_dropdown(
                        'language',
                        get_languages(),
                        current_language_code() . ':' . current_language(),
                        ['class' => 'form-control input-sm', 'id' => 'language'],
                    ) ?>
                </div>
            </div>

            <div class="form-group form-group-sm">
                <?= form_label(lang('Config.currency_symbol'), 'currency_symbol', ['class' => 'control-label col-xs-3 col-sm-2']) ?>
                <div class="col-xs-9 col-sm-6 col-md-5 col-lg-4">
                    <?= form_input([
                        'name'  => 'currency_symbol',
                        'id'    => 'currency_symbol',
                        'class' => 'form-control input-sm',
                        'value' => ($config['currency_symbol'] ?? '') !== '' ? $config['currency_symbol'] : 'TZS',
                    ]) ?>
                </div>
            </div>

            <div class="form-group form-group-sm">
                <?= form_label(lang('Config.currency_code'), 'currency_code', ['class' => 'control-label col-xs-3 col-sm-2']) ?>
                <div class="col-xs-9 col-sm-6 col-md-5 col-lg-4">
                    <?= form_input([
                        'name'        => 'currency_code',
                        'id'          => 'currency_code',
                        'class'       => 'form-control input-sm',
                        'placeholder' => 'e.g. TZS, USD, KES, EUR',
                        'value'       => ($config['currency_code'] ?? '') !== '' ? $config['currency_code'] : 'TZS',
                    ]) ?>
                </div>
            </div>

            <div class="form-group form-group-sm">
                <?= form_label(lang('Config.currency_decimals'), 'currency_decimals', ['class' => 'control-label col-xs-3 col-sm-2']) ?>
                <div class="col-xs-9 col-sm-6 col-md-5 col-lg-4">
                    <?= form_dropdown(
                        'currency_decimals',
                        ['0' => '0', '1' => '1', '2' => '2'],
                        (string) ($config['currency_decimals'] ?? '2'),
                        ['class' => 'form-control input-sm', 'id' => 'currency_decimals'],
                    ) ?>
                </div>
            </div>

            <div class="form-group form-group-sm">
                <?= form_label(lang('Config.currency_side'), 'currency_side', ['class' => 'control-label col-xs-3 col-sm-2']) ?>
                <div class="col-xs-9 col-sm-6 col-md-5 col-lg-4">
                    <div class="checkbox">
                        <label>
                            <?= form_checkbox([
                                'name'    => 'currency_side',
                                'id'      => 'currency_side',
                                'value'   => 'currency_side',
                                'checked' => ! empty($config['currency_side']),
                            ]) ?>
                            <?= lang('Config.currency_side') ?>
                        </label>
                    </div>
                </div>
            </div>

            <div class="form-group form-group-sm">
                <?= form_label(lang('Config.timezone'), 'timezone', ['class' => 'control-label col-xs-3 col-sm-2']) ?>
                <div class="col-xs-9 col-sm-6 col-md-5 col-lg-4">
                    <?= form_dropdown(
                        'timezone',
                        get_timezones(),
                        $config['timezone'] ?: 'Africa/Dar_es_Salaam',
                        ['class' => 'form-control input-sm', 'id' => 'timezone'],
                    ) ?>
                </div>
            </div>

            <?= form_submit([
                'name'  => 'submit_locale',
                'id'    => 'submit_locale',
                'value' => lang('Common.submit'),
                'class' => 'btn btn-primary btn-sm pull-right',
            ]) ?>

        </fieldset>
    </div>
<?= form_close() ?>

<script type="text/javascript">
$(document).ready(function() {
    $('#locale_config_form').validate({
        submitHandler: function(form) {
            $(form).ajaxSubmit({
                success: function(response) {
                    $.notify({ message: response.message }, { type: response.success ? 'success' : 'danger' });
                    if (response.success) {
                        window.location.reload();
                    }
                },
                dataType: 'json'
            });
        },
        errorLabelContainer: '#locale_error_message_box'
    });
});
</script>
