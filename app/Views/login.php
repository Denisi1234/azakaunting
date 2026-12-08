<?php
/**
 * @var bool            $hasErrors
 * @var bool            $isLatest
 * @var bool            $isNewInstall
 * @var string          $latestVersion
 * @var bool            $gcaptchaEnabled
 * @var IncomingRequest $request
 * @var array           $config
 * @var $validation
 */

use App\Libraries\BrandLogo;
use App\Libraries\PlatformSettings;
use CodeIgniter\HTTP\IncomingRequest;
use Config\Services;

$request      = Services::request();
$resetSuccess = session()->getFlashdata('reset_success');
$signInError  = session()->getFlashdata('error');
$defaultPhone = $submittedPhone ?? session()->getFlashdata('reset_phone')
    ?? (ENVIRONMENT === 'development' ? (string) env('LOCAL_DEFAULT_PHONE', '') : '');
$formLayout = $config['login_form'] ?? '';
?>

<!doctype html>
<html lang="<?= current_language_code() ?>">

<head>
    <meta charset="utf-8">
    <base href="<?= base_url() ?>">
    <title><?= esc($config['company']) . '&nbsp;|&nbsp;' . esc(lang('Common.software_short')) . '&nbsp;|&nbsp;' . esc(lang('Login.login')) ?></title>
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <link rel="shortcut icon" type="image/x-icon" href="images/favicon.ico">
    <link rel="icon" type="image/png" sizes="32x32" href="images/favicon-32x32.png">
    <?php
    $theme = (empty($config['theme'])
        || 'paper' === $config['theme']
        || 'readable' === $config['theme']
        ? 'flatly'
        : $config['theme']);
?>
    <link rel="stylesheet" href="resources/bootswatch5/<?= esc($theme, 'attr') ?>/bootstrap.min.css">
    <link rel="stylesheet" href="css/login.css?v=4">
    <meta name="theme-color" content="#2c3e50">
</head>

<body class="bg-secondary-subtle d-flex flex-column">
    <main class="d-flex justify-content-around align-items-center flex-grow-1">
        <div class="container-login container-fluid d-flex flex-column flex-md-row bg-body shadow rounded m-3 p-4 p-md-0">
            <div class="box-logo d-flex flex-column justify-content-center align-items-center border-end border-secondary-subtle px-4 pb-3 p-md-4">
                <?php $loginLogo = ! empty($config['is_platform_login']) ? PlatformSettings::logoUrl() : BrandLogo::url($config ?? null); ?>
                <img class="logo w-100" src="<?= esc($loginLogo, 'attr') ?>" alt="<?= esc(lang('Common.logo') . ' ' . ($config['company'] ?? lang('Common.software_title')), 'attr') ?>">
            </div>
            <section class="box-login d-flex flex-column justify-content-center align-items-center p-md-4">
                <?= form_open('login', ['id' => 'login-form']) ?>
                <?php if (! empty($tenantCode)) : ?>
                    <input type="hidden" name="tenant_code" value="<?= esc($tenantCode, 'attr') ?>">
                <?php endif; ?>

                <h3 id="form-heading" class="text-center m-0">
                    <?php if ($isNewInstall): ?>
                        <?= lang('Login.initialization_required') ?>
                    <?php elseif (! $isLatest): ?>
                        <?= lang('Login.migration_required') ?>
                    <?php else: ?>
                        <?= lang('Login.welcome', [lang('Common.software_title')]) ?>
                    <?php endif; ?>
                </h3>

                <?php if ($isLatest && ! $isNewInstall): ?>
                    <p id="login-subtitle" class="text-center text-muted small mt-2 mb-0">
                        <?= lang('Login.welcome_subtitle') ?>
                    </p>
                <?php endif; ?>

                <div id="migration-warning" class="alert alert-warning mt-3<?= ($isNewInstall || ! $isLatest) ? '' : ' d-none' ?>">
                    <strong>
                        <?php if ($isNewInstall): ?>
                            <?= lang('Login.initialization_message') ?>
                        <?php else: ?>
                            <?= lang('Login.migration_auth_message', [$latestVersion]) ?>
                        <?php endif; ?>
                    </strong>
                </div>

                <?php if ($resetSuccess): ?>
                    <div class="alert alert-success mt-3" role="status">
                        <?= esc($resetSuccess) ?>
                    </div>
                <?php endif; ?>

                <?php if (is_string($signInError) && $signInError !== ''): ?>
                    <div class="alert alert-danger mt-3" role="alert"><?= esc($signInError) ?></div>
                <?php endif; ?>

                <?php if ($hasErrors): ?>
                    <?php foreach ($validation->getErrors() as $error): ?>
                        <div class="alert alert-danger mt-3">
                            <?= esc($error) ?>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>

                <div id="migration-success" class="alert alert-success d-none mt-3">
                    <strong><?= lang('Login.migration_complete') ?></strong> <?= lang('Login.migration_complete_login') ?>
                </div>

                <div id="migration-progress" class="d-none mt-4">
                    <h3 class="text-center mb-4"><?= lang('Login.migration_initializing') ?></h3>
                    <div class="progress mb-3" style="height: 30px;">
                        <div class="progress-bar progress-bar-striped progress-bar-animated bg-primary"
                             role="progressbar"
                             style="width: 100%">
                        </div>
                    </div>
                    <p class="text-center text-muted" id="migration-status">
                        <?= lang('Login.migration_running') ?>
                    </p>
                </div>

                <div id="migration-error" class="alert alert-danger d-none mt-3" role="alert">
                    <strong>Error:</strong> <span id="migration-error-message"></span>
                </div>

                <div id="login-fields" class="w-100<?= $isNewInstall ? ' d-none' : '' ?>">
                    <?php if ($formLayout !== 'input_groups'): ?>
                        <div class="form-floating mt-3 mb-2">
                            <input class="form-control" id="input-phone" name="phone_number" type="tel" autocomplete="username" value="<?= esc($defaultPhone, 'attr') ?>" placeholder="<?= lang('Common.phone_number') ?>">
                            <label for="input-phone"><?= lang('Common.phone_number') ?></label>
                        </div>
                        <div class="form-floating mb-3 position-relative">
                            <input class="form-control" id="input-password" name="password" type="password" autocomplete="current-password" placeholder="<?= lang('Login.password') ?>" <?php if (ENVIRONMENT === 'testing') {
                                echo 'value="pointofsale"';
                            } ?>>
                            <label for="input-password"><?= lang('Login.password') ?></label>
                            <button type="button" class="btn password-toggle position-absolute" style="right: 10px; top: 50%; transform: translateY(-50%); border: none; background: transparent; color: var(--bs-secondary-color); padding: 0; z-index: 5;" aria-label="Toggle password visibility" aria-pressed="false">
                                <svg class="bi bi-eye-fill" fill="currentColor" viewBox="0 0 16 16" width="18" height="18" aria-hidden="true"><path d="M10.56 8.313A7.2 7.2 0 0 1 16 8c0-3.868-3.072-7-7-7s-7 3.132-7 7c0 1.19.248 2.323.686 3.334.282.676.68 1.293 1.168 1.787l.511.521a10 10 0 0 0 1.364.487l.516.43a10.02 10.02 0 0 0 4.137 1.268c1.616 0 3.09-.416 4.33-1.182l.522-.482a9 9 0 0 0 1.35-.382l.51-.522a6.96 6.96 0 0 0 .688-3.333zm-5.36-1.323a5 5 0 0 0-.468.546l-.51.52A5 5 0 0 0 3 8c0-.817.164-1.58.464-2.227l.509-.52a6 6 0 0 1 1.435-1.14l.512-.524A7 7 0 0 1 8 7c.936 0 1.747.244 2.388.624l.51.518a6 6 0 0 1 1.425 1.14l.508.52A5 5 0 0 0 13 8c0-.816-.163-1.57-.46-2.227l-.51-.52A5 5 0 0 0 10 5c-1.118 0-2.07.558-2.664 1.35l-.508.52a6 6 0 0 1-1.435 1.14l-.512.523a7 7 0 0 1-2.39-.623zM8 13.5a5.5 5.5 0 0 1-5.5-5.5c0-.882.245-1.707.67-2.395l.508-.52a4 4 0 0 1 .95-.76l.512-.522a3 3 0 0 1 2.124-1.137l.51-.52A5.5 5.5 0 0 1 8 12.5c-.882 0-1.707-.245-2.39-.67l-.52-.508a4 4 0 0 1-.76-.95l-.522-.512a3 3 0 0 1-1.137-2.124l-.52-.51A5.5 5.5 0 0 1 5.5 4c.882 0 1.707.245 2.39.67l.52.508a4 4 0 0 1 .76.95l.522.512a3 3 0 0 1 1.137 2.124l.52.51A5.5 5.5 0 0 1 8 13.5"/></svg>
                                <svg class="bi bi-eye-slash-fill d-none" fill="currentColor" viewBox="0 0 16 16" width="18" height="18" aria-hidden="true"><path d="M10.79 12.312c.166.166.333.317.492.454l.513.512a10 10 0 0 0 1.364.487l.516.43a10.02 10.02 0 0 0 4.137 1.268c1.616 0 3.09-.416 4.33-1.182l.522-.482a9 9 0 0 0 1.35-.382l.51-.522a6.96 6.96 0 0 0 .688-3.333zM5.21 8.81c-.166-.166-.333-.317-.492-.454l-.513-.512a10 10 0 0 0-1.364-.487l-.516-.43a10.02 10.02 0 0 0-4.137-1.268c-1.616 0-3.09.416-4.33 1.182l-.522.482a9 9 0 0 0-1.35.382l-.51.522a6.96 6.96 0 0 0-.688 3.333zM11.8 7H8a6 6 0 0 0-6 6c0 .882.245 1.707.67 2.395l.508.52a4 4 0 0 1-.95.76l-.512.522a3 3 0 0 1-2.124 1.137l-.51.52A5.5 5.5 0 0 1 8 14.5c.882 0 1.707.245 2.39.67l.52.508a4 4 0 0 1 .76.95l.522.512a3 3 0 0 1 1.137 2.124l.52.51A5.5 5.5 0 0 1 14.5 8c0-.882-.245-1.707-.67-2.395l-.508-.52a4 4 0 0 1 .95-.76l.512.522a3 3 0 0 1 2.124 1.137l.51.52A5.5 5.5 0 0 1 11.8 7z"/></svg>
                            </button>
                        </div>
                    <?php else: ?>
                        <div class="input-group mt-3">
                            <span class="input-group-text" id="input-phone-icon">
                                <svg class="bi bi-person-fill" fill="currentColor" viewBox="0 0 16 16" xmlns="http://www.w3.org/2000/svg">
                                    <title><?= lang('Common.icon') . '&nbsp;' . lang('Common.phone_number') ?></title>
                                    <path d="M3 14s-1 0-1-1 1-4 6-4 6 3 6 4-1 1-1 1zm5-6a3 3 0 1 0 0-6 3 3 0 0 0 0 6" />
                                </svg>
                            </span>
                            <input class="form-control" id="input-phone" name="phone_number" type="tel" autocomplete="username" value="<?= esc($defaultPhone, 'attr') ?>" placeholder="<?= lang('Common.phone_number'); ?>" aria-label="<?= lang('Common.phone_number') ?>" aria-describedby="input-phone-icon">
                        </div>
                        <div class="input-group mb-3">
                            <span class="input-group-text" id="input-password">
                                <svg class="bi bi-key-fill" fill="currentColor" viewBox="0 0 16 16" xmlns="http://www.w3.org/2000/svg">
                                    <title><?= lang('Common.icon') . '&nbsp;' . lang('Login.password') ?></title>
                                    <path d="M3.5 11.5a3.5 3.5 0 1 1 3.163-5H14L15.5 8 14 9.5l-1-1-1 1-1-1-1 1-1-1-1 1H6.663a3.5 3.5 0 0 1-3.163 2M2.5 9a1 1 0 1 0 0-2 1 1 0 0 1 0 2" />
                                </svg>
                            </span>
                            <input class="form-control" name="password" type="password" autocomplete="current-password" placeholder="<?= lang('Login.password') ?>" aria-label="<?= lang('Login.password') ?>" aria-describedby="input-password" <?php if (ENVIRONMENT === 'testing') {
                                echo 'value="pointofsale"';
                            } ?>>
                            <button type="button" class="btn password-toggle" style="border: none; background: transparent; color: var(--bs-secondary-color); padding: 0 8px; z-index: 5;" aria-label="Toggle password visibility" aria-pressed="false">
                                <svg class="bi bi-eye-fill" fill="currentColor" viewBox="0 0 16 16" width="16" height="16" aria-hidden="true"><path d="M10.56 8.313A7.2 7.2 0 0 1 16 8c0-3.868-3.072-7-7-7s-7 3.132-7 7c0 1.19.248 2.323.686 3.334.282.676.68 1.293 1.168 1.787l.511.521a10 10 0 0 0 1.364.487l.516.43a10.02 10.02 0 0 0 4.137 1.268c1.616 0 3.09-.416 4.33-1.182l.522-.482a9 9 0 0 0 1.35-.382l.51-.522a6.96 6.96 0 0 0 .688-3.333zm-5.36-1.323a5 5 0 0 0-.468.546l-.51.52A5 5 0 0 0 3 8c0-.817.164-1.58.464-2.227l.509-.52a6 6 0 0 1 1.435-1.14l.512-.524A7 7 0 0 1 8 7c.936 0 1.747.244 2.388.624l.51.518a6 6 0 0 1 1.425 1.14l.508.52A5 5 0 0 0 13 8c0-.816-.163-1.57-.46-2.227l-.51-.52A5 5 0 0 0 10 5c-1.118 0-2.07.558-2.664 1.35l-.508.52a6 6 0 0 1-1.435 1.14l-.512.523a7 7 0 0 1-2.39-.623zM8 13.5a5.5 5.5 0 0 1-5.5-5.5c0-.882.245-1.707.67-2.395l.508-.52a4 4 0 0 1 .95-.76l.512-.522a3 3 0 0 1 2.124-1.137l.51-.52A5.5 5.5 0 0 1 8 12.5c-.882 0-1.707-.245-2.39-.67l-.52-.508a4 4 0 0 1-.76-.95l-.522-.512a3 3 0 0 1-1.137-2.124l-.52-.51A5.5 5.5 0 0 1 5.5 4c.882 0 1.707.245 2.39.67l.52.508a4 4 0 0 1 .76.95l.522.512a3 3 0 0 1 1.137 2.124l.52.51A5.5 5.5 0 0 1 8 13.5"/></svg>
                                <svg class="bi bi-eye-slash-fill d-none" fill="currentColor" viewBox="0 0 16 16" width="16" height="16" aria-hidden="true"><path d="M10.79 12.312c.166.166.333.317.492.454l.513.512a10 10 0 0 0 1.364.487l.516.43a10.02 10.02 0 0 0 4.137 1.268c1.616 0 3.09-.416 4.33-1.182l.522-.482a9 9 0 0 0 1.35-.382l.51-.522a6.96 6.96 0 0 0 .688-3.333zM5.21 8.81c-.166-.166-.333-.317-.492-.454l-.513-.512a10 10 0 0 0-1.364-.487l-.516-.43a10.02 10.02 0 0 0-4.137-1.268c-1.616 0-3.09.416-4.33 1.182l-.522.482a9 9 0 0 0-1.35.382l-.51.522a6.96 6.96 0 0 0-.688 3.333zM11.8 7H8a6 6 0 0 0-6 6c0 .882.245 1.707.67 2.395l.508.52a4 4 0 0 1-.95.76l-.512.522a3 3 0 0 1-2.124 1.137l-.51.52A5.5 5.5 0 0 1 8 14.5c.882 0 1.707.245 2.39.67l.52.508a4 4 0 0 1 .76.95l.522.512a3 3 0 0 1 1.137 2.124l.52.51A5.5 5.5 0 0 1 14.5 8c0-.882-.245-1.707-.67-2.395l-.508-.52a4 4 0 0 1 .95-.76l.512.522a3 3 0 0 1 2.124 1.137l.51.52A5.5 5.5 0 0 1 11.8 7z"/></svg>
                            </button>
                        </div>
                    <?php endif; ?>

                    <?php if ($gcaptchaEnabled): ?>
                        <script src="https://www.google.com/recaptcha/api.js"></script>
                        <div class="g-recaptcha mb-3" style="text-align: center;" data-sitekey="<?= esc($config['gcaptcha_site_key']) ?>"></div>
                    <?php endif; ?>
                </div>

                <div class="d-grid">
                    <button id="submit-button" class="btn btn-lg btn-primary" name="login-button" type="submit">
                        <span class="btn-label">
                            <?php if ($isNewInstall): ?>
                                <?= lang('Login.initialize') ?>
                            <?php elseif (! $isLatest): ?>
                                <?= lang('Module.migrate') ?>
                            <?php else: ?>
                                <?= lang('Login.go') ?>
                            <?php endif; ?>
                        </span>
                        <span class="btn-loading d-none" role="status"><svg aria-hidden="true" class="bi bi-border-all" width="16" height="16" fill="currentColor" viewBox="0 0 16 16"><path d="M0 0v16h16V0zm1-1h14v14H1zm13 2V1h-2v14h2V9h-2V5h2V3zm-5 0v2H9V3zm2 0v2h-2V3zm-2 2v2H7V5zm-2 2v2H5V7zm2 0v2H5v2H3V3h2v2zm0 2v2H5v2H3V7h2zm0 2v2H5v2H3v-2h2zm-2 2v2H5v2H3v-2h2z"/></svg><?= esc(lang('Bootstrap_tables.loading')) ?></span>
                    </button>
                </div>
                <div class="d-flex justify-content-between align-items-center mt-3">
                    <a href="<?= site_url('register') ?>" class="small text-decoration-none"><?= lang('Login.create_account') ?></a>
                    <a href="<?= site_url('forgot_password') ?>" class="small text-decoration-none"><?= lang('Login.forgot_password') ?></a>
                </div>
                <?= form_close() ?>
            </section>
        </div>
    </main>

    <footer class="d-flex justify-content-center flex-shrink-0 text-center">
        <div class="footer container-fluid bg-body rounded shadow p-3 mb-md-4 mx-md-3">
            <img src="<?= esc(BrandLogo::defaultUrl(), 'attr') ?>" alt="<?= esc(lang('Common.software_title'), 'attr') ?>" style="height: 1.35em; width: auto; vertical-align: -0.22em; margin-right: 6px;">
            <span><?= lang('Common.software_title') ?></span>
        </div>
    </footer>

    <?php if (ENVIRONMENT === 'development' || get_cookie('debug') === 'true' || $request->getGet('debug') === 'true') : ?>
        <!-- inject:login:debug:js -->
        <script src="resources/js/jquery-12e87d2f3a.js"></script>
        <!-- endinject -->
    <?php else : ?>
        <!-- inject:login:prod:js -->
        <script src="resources/jquery-2c872dbe60.min.js"></script>
        <!-- endinject -->
    <?php endif; ?>
    <script>
        // @noinspection JSInitializingVariableWithUndefined
        const APP_STATE = {
            isNewInstall: <?= $isNewInstall ? 'true' : 'false' ?>,
            isLatest: <?= $isLatest ? 'true' : 'false' ?>,
            migrateUrl: '<?= site_url('migrate') ?>',
            i18n: {
                welcome: <?= json_encode(lang('Login.welcome', [lang('Common.software_title')])) ?>,
                initialize: <?= json_encode(lang('Login.initialize')) ?>,
                initializationRequired: <?= json_encode(lang('Login.initialization_required')) ?>,
                initializationMessage: <?= json_encode(lang('Login.initialization_message')) ?>,
                migrate: <?= json_encode(lang('Module.migrate')) ?>,
                go: <?= json_encode(lang('Login.go')) ?>,
                migrationRequired: <?= json_encode(lang('Login.migration_required')) ?>,
                migrationInitializing: <?= json_encode(lang('Login.migration_initializing')) ?>,
                migratingDatabase: <?= json_encode(lang('Login.migrating_database')) ?>,
                migrationRunning: <?= json_encode(lang('Login.migration_running')) ?>,
                migrationComplete: <?= json_encode(lang('Login.migration_complete')) ?>,
                migrationCompleteMigrate: <?= json_encode(lang('Login.migration_complete_migrate')) ?>,
                migrationCompleteLogin: <?= json_encode(lang('Login.migration_complete_login')) ?>,
                migrationFailed: <?= json_encode(lang('Login.migration_failed')) ?>,
                migrationErrorConnection: <?= json_encode(lang('Login.migration_error_connection')) ?>
            }
        };

        $(document).ready(function() {
            const $form = $('#login-form');
            const $heading = $('#form-heading');
            const $warning = $('#migration-warning');
            const $success = $('#migration-success');
            const $progress = $('#migration-progress');
            const $error = $('#migration-error');
            const $errorMessage = $('#migration-error-message');
            const $loginFields = $('#login-fields');
            const $submitButton = $('#submit-button');

            function showMigrationRequired() {
                if (APP_STATE.isNewInstall) {
                    $heading.text(APP_STATE.i18n.initializationRequired);
                    $submitButton.find('.btn-label').text(APP_STATE.i18n.initialize);
                    $loginFields.addClass('d-none');
                } else {
                    $heading.text(APP_STATE.i18n.migrationRequired);
                    $submitButton.find('.btn-label').text(APP_STATE.i18n.migrate);
                    $loginFields.removeClass('d-none');
                }
                $warning.removeClass('d-none');
                $success.addClass('d-none');
                $progress.addClass('d-none');
                $error.addClass('d-none');
            }

            function showMigrationProgress() {
                $warning.addClass('d-none');
                $success.addClass('d-none');
                $error.addClass('d-none');
                $loginFields.addClass('d-none');
                $progress.find('h3').text(APP_STATE.isNewInstall ? APP_STATE.i18n.migrationInitializing : APP_STATE.i18n.migratingDatabase);
                $progress.removeClass('d-none');
                $submitButton.prop('disabled', true);
            }

            function showMigrationSuccess() {
                $progress.addClass('d-none');
                $error.addClass('d-none');
                $warning.addClass('d-none');
                $success.find('strong').text(APP_STATE.isNewInstall ? APP_STATE.i18n.migrationComplete : APP_STATE.i18n.migrationCompleteMigrate);
                $success.removeClass('d-none');
                $heading.text(APP_STATE.i18n.welcome);
                $loginFields.removeClass('d-none');
                $submitButton.find('.btn-label').text(APP_STATE.i18n.go);
                $submitButton.prop('disabled', false);
            }

            function showMigrationError(message) {
                window.grecaptcha?.reset?.();
                $progress.addClass('d-none');
                $success.addClass('d-none');
                $errorMessage.text(message);
                $error.removeClass('d-none');
                $warning.addClass('d-none');
                if (APP_STATE.isNewInstall) {
                    $loginFields.addClass('d-none');
                    $submitButton.find('.btn-label').text(APP_STATE.i18n.initialize);
                } else {
                    $loginFields.removeClass('d-none');
                    $submitButton.find('.btn-label').text(APP_STATE.i18n.migrate);
                }
                $submitButton.prop('disabled', false);
            }

            function showLoginForm() {
                $heading.text(APP_STATE.i18n.welcome);
                $warning.addClass('d-none');
                $progress.addClass('d-none');
                $error.addClass('d-none');
                $success.addClass('d-none');
                $loginFields.removeClass('d-none');
                $submitButton.find('.btn-label').text(APP_STATE.i18n.go);
            }

            if (!APP_STATE.isNewInstall && APP_STATE.isLatest) {
                showLoginForm();
            } else {
                showMigrationRequired();
            }

            // Password visibility toggle
            $('.password-toggle').on('click', function() {
                const $btn = $(this);
                const $iconOpen = $btn.find('.bi-eye-fill');
                const $iconClosed = $btn.find('.bi-eye-slash-fill');
                const $input = $btn.closest('.form-floating, .input-group').find('input[name="password"]');
                const isPassword = $input.attr('type') === 'password';
                $input.attr('type', isPassword ? 'text' : 'password');
                $iconOpen.toggleClass('d-none', isPassword);
                $iconClosed.toggleClass('d-none', !isPassword);
                $btn.attr('aria-pressed', !isPassword);
            });

            function setSubmitLoading(isLoading) {
                $submitButton.prop('disabled', isLoading);
                $submitButton.find('.btn-label').toggleClass('d-none', isLoading);
                $submitButton.find('.btn-loading').toggleClass('d-none', !isLoading);
            }

            window.addEventListener('pageshow', event => {
                if (event.persisted) setSubmitLoading(false);
            });

            $form.on('submit', function(e) {
                if ($submitButton.prop('disabled')) {
                    e.preventDefault();
                    return;
                }

                if (APP_STATE.isNewInstall || !APP_STATE.isLatest) {
                    e.preventDefault();
                    setSubmitLoading(true);
                    const formData = $form.serialize();
                    showMigrationProgress();

                    $.ajax({
                        url: APP_STATE.migrateUrl,
                        type: 'POST',
                        dataType: 'json',
                        timeout: 3600000,
                        data: formData,
                        success: function(response) {
                            if (response.success && response.nextUrl) {
                                window.location.assign(response.nextUrl);
                                return;
                            }
                            setSubmitLoading(false);
                            if (response.success) {
                                APP_STATE.isNewInstall = false;
                                APP_STATE.isLatest = true;
                                showMigrationSuccess();
                            } else {
                                showMigrationError(response.message || APP_STATE.i18n.migrationFailed);
                            }
                        },
                        error: function(xhr, status, error) {
                            setSubmitLoading(false);
                            let message = APP_STATE.i18n.migrationErrorConnection;
                            if (xhr.responseJSON && xhr.responseJSON.message) {
                                message = xhr.responseJSON.message;
                            }
                            showMigrationError(message);
                        }
                    });
                } else {
                    // Normal login submission: show loading state while the browser posts
                    setSubmitLoading(true);
                }
            });
        });
    </script>
</body>

</html>
