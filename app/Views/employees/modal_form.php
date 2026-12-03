<?php
/**
 * @var string                $controller_name
 * @var object                $person_info
 * @var int                   $employee_id
 * @var bool                  $show_hr_info
 * @var array<int, object>    $all_modules
 * @var array<int, object>    $all_subpermissions
 * @var array<string, mixed>  $role_presets
 * @var string                $selected_role
 * @var array<string, string> $languages
 * @var string                $currentLanguageKey
 */
?>

<div id="required_fields_message"><?= lang('Common.fields_required_message') ?></div>
<ul id="error_message_box" class="error_message_box"></ul>

<?= form_open("{$controller_name}/save/{$person_info->person_id}", ['id' => 'employee_form', 'class' => 'form-horizontal']) ?>
    <div class="form-group form-group-sm">
        <?= form_label(lang('Common.first_name'), 'first_name', ['class' => 'control-label col-xs-3 text-danger required']) ?>
        <div class="col-xs-8">
            <?= form_input(['name' => 'first_name', 'id' => 'first_name', 'class' => 'form-control input-sm', 'value' => $person_info->first_name]) ?>
        </div>
    </div>

    <div class="form-group form-group-sm">
        <?= form_label(lang('Common.last_name'), 'last_name', ['class' => 'control-label col-xs-3 text-danger required']) ?>
        <div class="col-xs-8">
            <?= form_input(['name' => 'last_name', 'id' => 'last_name', 'class' => 'form-control input-sm', 'value' => $person_info->last_name]) ?>
        </div>
    </div>

    <div class="form-group form-group-sm">
        <?= form_label(lang('Common.email'), 'email', ['class' => 'control-label col-xs-3']) ?>
        <div class="col-xs-8">
            <?= form_input(['name' => 'email', 'id' => 'email', 'class' => 'form-control input-sm', 'value' => $person_info->email]) ?>
        </div>
    </div>

    <div class="form-group form-group-sm">
        <?= form_label(lang('Common.phone_number'), 'phone_number', ['class' => 'control-label col-xs-3']) ?>
        <div class="col-xs-8">
            <?= form_input(['name' => 'phone_number', 'id' => 'phone_number', 'class' => 'form-control input-sm', 'value' => $person_info->phone_number]) ?>
        </div>
    </div>

    <div class="form-group form-group-sm">
        <?= form_label(lang('Employees.username'), 'username', ['class' => 'control-label col-xs-3 text-danger required']) ?>
        <div class="col-xs-8">
            <?= form_input(['name' => 'username', 'id' => 'username', 'class' => 'form-control input-sm', 'value' => $person_info->username]) ?>
        </div>
    </div>

    <?php $passwordRequired = (int) ($person_info->person_id ?? NEW_ENTRY) <= 0 ? ['class' => 'required'] : []; ?>
    <div class="form-group form-group-sm">
        <?= form_label(lang('Employees.password'), 'password', array_merge($passwordRequired, ['class' => 'control-label col-xs-3'])) ?>
        <div class="col-xs-8">
            <?= form_password(['name' => 'password', 'id' => 'password', 'class' => 'form-control input-sm']) ?>
        </div>
    </div>

    <div class="form-group form-group-sm">
        <?= form_label(lang('Employees.repeat_password'), 'repeat_password', array_merge($passwordRequired, ['class' => 'control-label col-xs-3'])) ?>
        <div class="col-xs-8">
            <?= form_password(['name' => 'repeat_password', 'id' => 'repeat_password', 'class' => 'form-control input-sm']) ?>
        </div>
    </div>

    <div class="form-group form-group-sm">
        <?= form_label(lang('Employees.language'), 'language', ['class' => 'control-label col-xs-3']) ?>
        <div class="col-xs-8">
            <?= form_dropdown('language', $languages, $currentLanguageKey, ['class' => 'form-control input-sm']) ?>
        </div>
    </div>

    <?php foreach ($all_modules as $module): ?>
        <?php if ((int) ($module->grant ?? 0) === 1): ?>
            <?= form_hidden("grant_{$module->module_id}", $module->module_id) ?>
            <?= form_hidden("menu_group_{$module->module_id}", (string) ($module->menu_group ?? 'home')) ?>
        <?php endif; ?>
    <?php endforeach; ?>
    <?php foreach ($all_subpermissions as $perm): ?>
        <?php if ((int) ($perm->grant ?? 0) === 1): ?>
            <?= form_hidden("grant_{$perm->permission_id}", $perm->permission_id) ?>
            <?= form_hidden("menu_group_{$perm->permission_id}", '--') ?>
        <?php endif; ?>
    <?php endforeach; ?>
<?= form_close() ?>

<script type="text/javascript">
    $(document).ready(function() {
        $('#employee_form').validate($.extend({
            submitHandler: function(form) {
                $(form).ajaxSubmit({
                    success: function(response) {
                        dialog_support.hide();
                        table_support.handle_submit("<?= esc($controller_name) ?>", response);
                    },
                    dataType: 'json'
                });
            },
            errorLabelContainer: '#error_message_box',
            rules: {
                first_name: 'required',
                last_name: 'required',
                username: {
                    required: true,
                    minlength: 5,
                    remote: '<?= esc("{$controller_name}/checkUsername/{$employee_id}") ?>'
                },
                email: 'email'
            },
            messages: {
                first_name: "<?= lang('Common.first_name_required') ?>",
                last_name: "<?= lang('Common.last_name_required') ?>",
                username: {
                    required: "<?= lang('Employees.username_required') ?>",
                    minlength: "<?= lang('Employees.username_minlength') ?>",
                    remote: "<?= lang('Employees.username_duplicate') ?>"
                },
                email: "<?= lang('Common.email_invalid_format') ?>"
            }
        }, form_support.error));
    });
</script>
