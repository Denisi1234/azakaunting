<?php

use App\Libraries\BrandLogo;

?>
<!doctype html>
<html lang="en">

<head>
    <meta charset="utf-8">
    <base href="<?= base_url() ?>">
    <title>Register | <?= esc($platform_name ?? 'Aza Akaunting') ?></title>
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="robots" content="noindex, nofollow">
    <link rel="shortcut icon" type="image/x-icon" href="images/favicon.ico">
    <link rel="icon" type="image/png" sizes="32x32" href="images/favicon-32x32.png">
    <link rel="stylesheet" href="resources/bootswatch5/flatly/bootstrap.min.css">
    <link rel="stylesheet" href="css/login.css?v=4">
    <meta name="theme-color" content="#2c3e50">
</head>

<body class="bg-secondary-subtle d-flex flex-column">
    <main class="d-flex justify-content-around align-items-center flex-grow-1">
        <div class="container-login container-fluid d-flex flex-column flex-md-row bg-body shadow rounded m-3 p-4 p-md-0">
            <div class="box-logo d-flex flex-column justify-content-center align-items-center border-end border-secondary-subtle px-4 pb-3 p-md-4">
                <img class="logo w-100" src="<?= esc(BrandLogo::url($config ?? null), 'attr') ?>" alt="<?= esc($platform_name ?? 'Aza Akaunting', 'attr') ?>">
            </div>

            <section class="box-login d-flex flex-column justify-content-center align-items-center p-md-4">
                <div class="w-100">
                    <h3 class="text-center mb-1">Create Account</h3>
                    <p class="text-center text-muted small mb-3">Set up your business workspace in seconds</p>

                    <?php if (! empty($error)) : ?>
                        <div class="alert alert-danger py-2"><?= esc($error) ?></div>
                    <?php endif; ?>

                    <?php if (! empty($provisioned)) : ?>
                        <div class="alert alert-success">
                            <h6 class="alert-heading mb-2"><?= esc($provisioned['company_name']) ?> is ready</h6>
                            <p class="mb-1 small">Your workspace is ready to use. Save your sign-in link below.</p>
                            <p class="mb-3 small"><strong>Phone number:</strong> <code><?= esc($provisioned['admin_phone']) ?></code></p>
                            <p class="small text-break"><a href="<?= esc($provisioned['workspace_url'], 'attr') ?>"><?= esc($provisioned['workspace_url']) ?></a></p>
                            <a href="<?= esc($provisioned['workspace_url'], 'attr') ?>" class="btn btn-success w-100">Open your workspace</a>
                        </div>
                    <?php else : ?>
                        <form id="register-form" method="post">
                            <?= csrf_field() ?>
                            <input type="hidden" name="branch_name" value="Head Office">
                            <input type="hidden" name="base_currency_code" value="TZS">
                            <input type="hidden" name="currency_symbol" value="TZS">
                            <input type="hidden" name="fiscal_year_start_month" value="1">
                            <input type="hidden" name="timezone" value="Africa/Dar_es_Salaam">
                            <input type="hidden" name="industry" value="retail">
                            <?php if (! empty($plans)) : ?>
                                <input type="hidden" name="plan_id" value="<?= esc((string) $plans[0]['plan_id']) ?>">
                            <?php endif; ?>

                            <div class="form-floating mt-2">
                                <input class="form-control" id="input-company" name="name" type="text" placeholder="Business name" required value="<?= esc($old['name'] ?? '') ?>">
                                <label for="input-company">Business name</label>
                            </div>

                            <div class="form-floating mt-2">
                                <input class="form-control" id="input-first-name" name="admin_first_name" type="text" autocomplete="given-name" placeholder="First name" maxlength="80" required value="<?= esc($old['admin_first_name'] ?? '', 'attr') ?>">
                                <label for="input-first-name">First name</label>
                            </div>

                            <div class="form-floating mt-2">
                                <input class="form-control" id="input-phone" name="admin_phone" type="tel" autocomplete="tel" placeholder="+255 7XX XXX XXX" required value="<?= esc($old['admin_phone'] ?? (ENVIRONMENT === 'development' ? (string) env('LOCAL_DEFAULT_PHONE', '') : ''), 'attr') ?>">
                                <label for="input-phone">Phone number</label>
                            </div>

                            <div class="form-floating mt-2 mb-3">
                                <input class="form-control pe-5" id="input-password" name="admin_password" type="password" autocomplete="new-password" minlength="8" placeholder="Password" required>
                                <label for="input-password">Password (min 8 chars)</label>
                                <button type="button" class="btn btn-sm btn-link position-absolute top-50 end-0 translate-middle-y me-1" aria-controls="input-password" aria-label="Show password" data-password-toggle hidden>Show</button>
                            </div>

                            <div class="form-floating mb-3">
                                <input class="form-control pe-5" id="input-password-confirm" name="admin_password_confirm" type="password" autocomplete="new-password" minlength="8" placeholder="Confirm password" required>
                                <label for="input-password-confirm">Confirm password</label>
                                <button type="button" class="btn btn-sm btn-link position-absolute top-50 end-0 translate-middle-y me-1" aria-controls="input-password-confirm" aria-label="Show confirmation password" data-password-toggle hidden>Show</button>
                            </div>

                            <div class="d-grid">
                                <button class="btn btn-lg btn-primary" type="submit">
                                    <span data-register-label>Create Account</span>
                                    <span data-register-loading role="status" hidden>Creating account…</span>
                                </button>
                            </div>
                        </form>

                        <div class="text-center mt-3 small">
                            Already have an account? <a href="<?= site_url('login') ?>" class="text-decoration-none fw-semibold">Sign in</a>
                        </div>
                    <?php endif; ?>
                </div>
            </section>
        </div>
    </main>

    <footer class="d-flex justify-content-center flex-shrink-0 text-center">
        <div class="footer container-fluid bg-body rounded shadow p-3 mb-md-4 mx-md-3">
            <img src="<?= esc(BrandLogo::defaultUrl(), 'attr') ?>" alt="<?= esc($platform_name ?? 'Aza Akaunting', 'attr') ?>" style="height: 1.35em; width: auto; vertical-align: -0.22em; margin-right: 6px;">
            <span><?= esc($platform_name ?? 'Aza Akaunting') ?></span>
        </div>
    </footer>
    <script>
        const registrationForm = document.getElementById('register-form');
        if (registrationForm) {
            const submitButton = registrationForm.querySelector('button[type="submit"]');
            const label = submitButton.querySelector('[data-register-label]');
            const loading = submitButton.querySelector('[data-register-loading]');
            const setSubmitting = submitting => {
                submitButton.disabled = submitting;
                label.hidden = submitting;
                loading.hidden = !submitting;
            };

            registrationForm.addEventListener('submit', event => {
                if (submitButton.disabled) {
                    event.preventDefault();
                    return;
                }
                setSubmitting(true);
            });
            window.addEventListener('pageshow', () => setSubmitting(false));
        }

        document.querySelectorAll('[data-password-toggle]').forEach(button => {
            const input = document.getElementById(button.getAttribute('aria-controls'));
            const showLabel = button.getAttribute('aria-label');

            button.addEventListener('click', () => {
                const reveal = input.type === 'password';
                input.type = reveal ? 'text' : 'password';
                button.textContent = reveal ? 'Hide' : 'Show';
                button.setAttribute('aria-label', reveal ? showLabel.replace(/^Show/, 'Hide') : showLabel);
            });
            button.hidden = false;
        });
    </script>
</body>

</html>
