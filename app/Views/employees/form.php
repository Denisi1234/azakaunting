<?php
/**
 * @var string $controller_name
 * @var object $person_info
 * @var array  $all_modules
 * @var array  $all_subpermissions
 * @var int    $employee_id
 * @var bool   $show_hr_info
 * @var array  $role_presets
 * @var string $selected_role
 */
?>

<div id="required_fields_message"><?= lang('Common.fields_required_message') ?></div>
<ul id="error_message_box" class="error_message_box"></ul>

<?= form_open("{$controller_name}/save/{$person_info->person_id}", ['id' => 'employee_form', 'class' => 'form-horizontal']) ?>

    <ul class="nav nav-tabs nav-justified" data-tabs="tabs">
        <li class="active" role="presentation">
            <a data-toggle="tab" href="#employee_basic_info"><?= lang('Employees.basic_information') ?></a>
        </li>
        <?php if (! empty($show_hr_info)): ?>
            <li role="presentation">
                <a data-toggle="tab" href="#employee_hr_info"><?= lang('Employees.employment_info') ?></a>
            </li>
        <?php endif; ?>
        <li role="presentation">
            <a data-toggle="tab" href="#employee_login_info"><?= lang('Employees.login_info') ?></a>
        </li>
        <li role="presentation">
            <a data-toggle="tab" href="#employee_permission_info"><?= lang('Employees.permission_info') ?></a>
        </li>
    </ul>

    <div class="tab-content">
        <div class="tab-pane active" id="employee_basic_info">
            <fieldset>
                <?= view('people/form_basic_info') ?>
            </fieldset>
        </div>

        <?php if (! empty($show_hr_info)): ?>
            <div class="tab-pane" id="employee_hr_info">
                <fieldset>
                    <?= view('employees/form_hr_info', ['person_info' => $person_info]) ?>
                </fieldset>
            </div>
        <?php endif; ?>

        <div class="tab-pane" id="employee_login_info">
            <fieldset>
                <div class="form-group form-group-sm">
                    <?= form_label(lang('Employees.username'), 'username', ['class' => 'control-label col-xs-3 text-danger required']) ?>
                    <div class="col-xs-8">
                        <div class="input-group">
                            <span class="input-group-addon input-sm"><span class="glyphicon glyphicon-user"></span></span>
                            <?= form_input([
                                'name'  => 'username',
                                'id'    => 'username',
                                'class' => 'form-control input-sm',
                                'value' => $person_info->username,
                            ]) ?>
                        </div>
                    </div>
                </div>

                <?php $password_label_attributes = $person_info->person_id === '' ? ['class' => 'required'] : []; ?>

                <div class="form-group form-group-sm">
                    <?= form_label(lang('Employees.password'), 'password', array_merge($password_label_attributes, ['class' => 'control-label col-xs-3'])) ?>
                    <div class="col-xs-8">
                        <div class="input-group">
                            <span class="input-group-addon input-sm"><span class="glyphicon glyphicon-lock"></span></span>
                            <?= form_password([
                                'name'  => 'password',
                                'id'    => 'password',
                                'class' => 'form-control input-sm',
                            ]) ?>
                        </div>
                    </div>
                </div>

                <div class="form-group form-group-sm">
                    <?= form_label(lang('Employees.repeat_password'), 'repeat_password', array_merge($password_label_attributes, ['class' => 'control-label col-xs-3'])) ?>
                    <div class="col-xs-8">
                        <div class="input-group">
                            <span class="input-group-addon input-sm"><span class="glyphicon glyphicon-lock"></span></span>
                            <?= form_password([
                                'name'  => 'repeat_password',
                                'id'    => 'repeat_password',
                                'class' => 'form-control input-sm',
                            ]) ?>
                        </div>
                    </div>
                </div>

                <div class="form-group form-group-sm">
                    <?= form_label(lang('Employees.language'), 'language', ['class' => 'control-label col-xs-3']) ?>
                    <div class="col-xs-8">
                        <div class="input-group">
                            <?php
                            $languages = get_languages();
$languages[':']                        = lang('Employees.system_language');
$language_code                         = current_language_code();
$language                              = current_language();

// If No language is set then it will display "System Language"
if ($language_code === current_language_code(true)) {
    $language_code = '';
    $language      = '';
}

echo form_dropdown(
    'language',
    $languages,
    "{$language_code}:{$language}",
    ['class' => 'form-control input-sm'],
);
?>
                        </div>
                    </div>
                </div>
            </fieldset>
        </div>

        <div class="tab-pane" id="employee_permission_info">
            <fieldset>
                <?php
                $presets     = $role_presets ?? [];
                $currentRole = (string) ($selected_role ?? 'cashier');
                ?>

                <div class="form-group form-group-sm">
                    <?= form_label('Role', 'employee_role', ['class' => 'control-label col-xs-3 required']) ?>
                    <div class="col-xs-8">
                        <select id="employee_role" name="employee_role" class="form-control input-sm">
                            <?php foreach ($presets as $roleCode => $preset): ?>
                                <option value="<?= esc($roleCode) ?>"<?= $currentRole === $roleCode ? ' selected' : '' ?>><?= esc($preset['label']) ?></option>
                            <?php endforeach; ?>
                            <option value="custom"<?= $currentRole === 'custom' ? ' selected' : '' ?>>Custom</option>
                        </select>
                        <span class="help-block" id="emp_role_desc" style="margin-bottom: 0;"></span>
                    </div>
                </div>

                <div class="form-group form-group-sm">
                    <label class="control-label col-xs-3">Access</label>
                    <div class="col-xs-8">
                        <p class="form-control-static" id="emp_role_modules" style="font-size: 12.5px; color: #555555;"></p>
                    </div>
                </div>

                <div class="form-group form-group-sm">
                    <div class="col-xs-8 col-xs-offset-3">
                        <label class="checkbox-inline">
                            <input type="checkbox" id="emp_toggle_custom_perms"<?= $currentRole === 'custom' ? ' checked' : '' ?>>
                            Customize individual module permissions
                        </label>
                    </div>
                </div>

                <div id="emp_custom_perms_wrap" style="<?= $currentRole === 'custom' ? '' : 'display: none;' ?> border: 1px solid #dce4ec; border-radius: 4px; padding: 10px 12px; margin-top: 6px; max-height: 260px; overflow-y: auto;">
                    <ul id="permission_list">
                        <?= form_hidden('module_validation', '1', 'class="module"') ?>
                        <?php foreach ($all_modules as $module) { ?>
                            <?php $moduleLabel = lang("Module.{$module->module_id}"); ?>
                            <li data-module-id="<?= esc($module->module_id) ?>" data-module-label="<?= esc($moduleLabel) ?>">
                                <?= form_checkbox("grant_{$module->module_id}", $module->module_id, $module->grant === 1, 'class="module-toggle"') ?>
                                <?= form_dropdown(
                                    "menu_group_{$module->module_id}",
                                    [
                                        'home'   => lang('Module.home'),
                                        'office' => lang('Module.office'),
                                        'both'   => lang('Module.both'),
                                    ],
                                    $module->menu_group,
                                ) ?>

                                <span class="medium"><?= esc($moduleLabel) ?>:</span>
                                <span class="small"><?= lang("Module.{$module->module_id}_desc") ?></span>
                                <?php
                                foreach ($all_subpermissions as $permission) {
                                    $exploded_permission = explode('_', $permission->permission_id, 2);
                                    if ($permission->module_id === $module->module_id) {
                                        $lang_key  = $module->module_id . '.' . $exploded_permission[1];
                                        $lang_line = lang(ucfirst($lang_key));
                                        $lang_line = (lang(ucfirst($lang_key)) === $lang_line) ? ucwords(str_replace('_', ' ', $exploded_permission[1])) : $lang_line;
                                        if (! empty($lang_line)) {
                                            ?>
                                            <ul>
                                                <li>
                                                    <?= form_checkbox("grant_{$permission->permission_id}", $permission->permission_id, $permission->grant === 1) ?>
                                                    <?= form_hidden("menu_group_{$permission->permission_id}", '--') ?>
                                                    <span class="medium"><?= esc($lang_line) ?></span>
                                                </li>
                                            </ul>
                                <?php
                                        }
                                    }
                                }
                            ?>
                            </li>
                        <?php } ?>
                    </ul>
                </div>
            </fieldset>
        </div>
    </div>

<?= form_close() ?>

<script type="text/javascript">
    // Validation and submit handling
    $(document).ready(function() {
        $.validator.setDefaults({
            ignore: []
        });

        $.validator.addMethod('module', function() {
            let result = $('#permission_list input').is(':checked');
            $('.module-toggle').each(function(index, element) {
                const parent = $(element);
                const checked = $(element).is(':checked');
                if ($('ul', parent).length > 0 && result) {
                    result &= !checked || (checked && $('ul > li > input:checked', parent).length > 0);
                }
            });
            return result;
        }, "<?= lang('Employees.subpermission_required') ?>");

        $('ul#permission_list > li > input.module-toggle').each(function() {
            const $this = $(this);
            $('ul > li > input,select', $this.parent()).each(function() {
                const $that = $(this);
                const updateInputs = function(checked) {
                    $that.prop('disabled', !checked);
                    !checked && $that.prop('checked', false);
                }
                $this.change(function() {
                    updateInputs($this.is(':checked'));
                });
                updateInputs($this.is(':checked'));
            });
        });

        const rolePresets = <?= json_encode($role_presets ?? []) ?>;
        const selectedRoleInitial = <?= json_encode($selected_role ?? 'cashier') ?>;
        const isNewEmployee = <?= json_encode($employee_id === NEW_ENTRY) ?>;
        let isApplyingPreset = false;

        const renderRoleSummary = function() {
            const $roleSelect = $('#employee_role');
            const roleCode = String($roleSelect.val() || 'custom');
            const preset = rolePresets && rolePresets[roleCode];

            $('#emp_role_desc').text(preset ? preset.description : 'Custom module and subpermission selection.');

            const labels = [];
            $('ul#permission_list > li').each(function() {
                const $li = $(this);
                if ($li.children('input.module-toggle').is(':checked')) {
                    labels.push($li.attr('data-module-label') || $li.attr('data-module-id') || '');
                }
            });

            $('#emp_role_modules').text(labels.length > 0 ? labels.join(', ') : 'No modules selected');
        };

        const applyRolePreset = function(roleCode) {
            const preset = rolePresets && rolePresets[roleCode];
            if (!preset) {
                return;
            }

            isApplyingPreset = true;
            try {
                const moduleSet = new Set(Array.isArray(preset.modules) ? preset.modules : []);
                const subSet = new Set(Array.isArray(preset.subpermissions) ? preset.subpermissions : []);
                const menuGroups = preset.menu_groups || {};

                $('ul#permission_list > li').each(function() {
                    const $li = $(this);
                    const modId = $li.attr('data-module-id') || '';
                    const shouldGrant = moduleSet.has(modId);
                    const $toggle = $li.children('input.module-toggle');

                    $toggle.prop('checked', shouldGrant).trigger('change');

                    if (shouldGrant) {
                        const $menuSelect = $li.children('select[name="menu_group_' + modId + '"]');
                        if ($menuSelect.length > 0 && menuGroups[modId]) {
                            $menuSelect.val(menuGroups[modId]);
                        }

                        $li.find('ul > li > input[type="checkbox"]').each(function() {
                            const $subBox = $(this);
                            const permVal = String($subBox.val() || '');
                            $subBox.prop('checked', subSet.has(permVal));
                        });
                    }
                });

                $('#employee_role').val(roleCode);
                renderRoleSummary();
            } finally {
                isApplyingPreset = false;
            }
        };

        $('#employee_role').on('change', function() {
            const val = String($(this).val() || 'custom');
            if (val === 'custom') {
                $('#emp_toggle_custom_perms').prop('checked', true);
                $('#emp_custom_perms_wrap').slideDown(140);
                renderRoleSummary();
            } else {
                applyRolePreset(val);
            }
        });

        $('#emp_toggle_custom_perms').on('change', function() {
            if ($(this).is(':checked')) {
                $('#emp_custom_perms_wrap').slideDown(140);
            } else {
                $('#emp_custom_perms_wrap').slideUp(140);
            }
        });

        $('#permission_list').on('change', 'input[type="checkbox"], select', function() {
            if (isApplyingPreset) {
                return;
            }
            $('#employee_role').val('custom');
            renderRoleSummary();
        });

        if (isNewEmployee && selectedRoleInitial && rolePresets && rolePresets[selectedRoleInitial]) {
            applyRolePreset(selectedRoleInitial);
        } else {
            renderRoleSummary();
        }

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
                password: {
                    <?php if ($person_info->person_id === '') { ?>
                        required: true,
                    <?php } ?>
                    minlength: 8
                },
                repeat_password: {
                    equalTo: '#password'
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
                password: {
                    <?php if ($person_info->person_id === '') { ?>
                        required: "<?= lang('Employees.password_required') ?>",
                    <?php } ?>
                    minlength: "<?= lang('Employees.password_minlength') ?>"
                },
                repeat_password: {
                    equalTo: "<?= lang('Employees.password_must_match') ?>"
                },
                email: "<?= lang('Common.email_invalid_format') ?>"
            }
        }, form_support.error));
    });
</script>
