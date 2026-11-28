<?php
/**
 * @var array $config
 */
?>

<?= form_open('config/saveLocale/', ['id' => 'locale_config_form', 'class' => 'form-horizontal']) ?>
    <div id="config_wrapper">
        <fieldset id="config_info">

            <div id="required_fields_message"><?= lang('Common.fields_required_message') ?></div>
            <ul id="locale_error_message_box" class="error_message_box"></ul>

            <div class="form-group form-group-sm">
                <?= form_label(lang('Config.timezone'), 'timezone', ['class' => 'control-label col-xs-3 col-sm-2']) ?>
                <div class="col-xs-9 col-sm-6 col-md-5 col-lg-4">
                    <?= form_dropdown(
                        'timezone',
                        get_timezones(),
                        $config['timezone'] ?: 'Africa/Dar_es_Salaam',
                        ['class' => 'form-control input-sm'],
                    ) ?>
                </div>
            </div>

            <?= form_submit([
                'name'  => 'submit_locale',
                'id'    => 'submit_locale',
                'value' => lang('Common.submit'),
                'class' => 'btn btn-primary btn-sm pull-right'
            ]) ?>

        </fieldset>
    </div>
<?= form_close() ?>