<!doctype html>
<html lang="en">

<head>
    <meta charset="utf-8">
    <base href="<?= base_url() ?>">
    <title>Register | <?= esc($platform_name ?? 'Aza Akaunting') ?></title>
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="robots" content="noindex, nofollow">
    <link rel="shortcut icon" type="image/x-icon" href="images/favicon.ico">
    <link rel="stylesheet" href="resources/bootswatch5/flatly/bootstrap.min.css">
    <link rel="stylesheet" href="css/login.css">
    <meta name="theme-color" content="#2c3e50">
</head>

<body class="bg-secondary-subtle d-flex flex-column">
    <main class="d-flex justify-content-around align-items-center flex-grow-1">
        <div class="container-login container-fluid d-flex flex-column flex-md-row bg-body shadow rounded m-3 p-4 p-md-0">
            <div class="box-logo d-flex flex-column justify-content-center align-items-center border-end border-secondary-subtle px-4 pb-3 p-md-4">
                <svg class="logo text-primary" role="img" viewBox="0 0 308.57998 308.57997" xmlns="http://www.w3.org/2000/svg">
                    <title><?= esc($platform_name ?? 'Aza Akaunting') ?></title>
                    <circle cx="154.28999" cy="154.28999" r="154.28999" fill="currentColor" />
                    <path fill="#fff" d="M154.88998 145.66999c-.03-1.26-.03-3.29.19-4.29 4.6-11.1 15.57-18.82 28.3-18.82h.41v58.3c0 .12-.03.78-.04.9-.54 16.46-14.01 29.7-30.59 29.7v27.08c21 0 39.17-11.27 49.29-28.07l.07-.11c2.9.45 5.86.75 8.9.75 31.95 0 57.81-26 57.81-57.81 0-30.87-24.37-56.46-55.1-57.81h-30.74c-17.18 0-32.61 7.64-43.22 19.63-10.59-11.92-25.86-19.59-43.02-19.59-31.86 0-57.77 25.91-57.77 57.77 0 31.86 25.91 57.77 57.77 57.77 31.86 0 57.77-25.91 57.77-57.77v-3.68c-.01.01-.02-3.31-.03-3.95zm-57.75 38.33c-16.92 0-30.69-13.77-30.69-30.69s13.77-30.69 30.69-30.69 30.69 13.77 30.69 30.69-13.77 30.69-30.69 30.69zm142.96-19.87c-4.33 11.64-15.57 19.9-28.7 19.9h-.54v-61.47h.54c13.13 0 24.37 8.26 28.7 19.9 1.35 3.25 2.03 6.91 2.03 10.83s-.67 7.59-2.03 10.84z" />
                </svg>
            </div>

            <section class="box-login d-flex flex-column justify-content-center align-items-center p-md-4">
                <div class="w-100">
                    <h3 class="text-center mb-3">Create Account</h3>

                    <?php if (! empty($error)) : ?>
                        <div class="alert alert-danger py-2"><?= esc($error) ?></div>
                    <?php endif; ?>

                    <?php if (! empty($provisioned)) : ?>
                        <div class="alert alert-success">
                            <h6 class="alert-heading mb-2">Account Ready</h6>
                            <p class="mb-1 small"><strong>Company Code:</strong> <code><?= esc($provisioned['tenant_code']) ?></code></p>
                            <p class="mb-3 small"><strong>Phone number:</strong> <code><?= esc($provisioned['admin_phone']) ?></code></p>
                            <a href="<?= site_url('login') ?>" class="btn btn-success w-100">Proceed to Sign In</a>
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
                                <input class="form-control" id="input-phone" name="admin_phone" type="tel" autocomplete="tel" placeholder="+255 7XX XXX XXX" required value="<?= esc($old['admin_phone'] ?? (ENVIRONMENT === 'development' ? (string) env('LOCAL_DEFAULT_PHONE', '') : ''), 'attr') ?>">
                                <label for="input-phone">Phone number</label>
                            </div>

                            <div class="form-floating mt-2 mb-3">
                                <input class="form-control" id="input-password" name="admin_password" type="password" autocomplete="new-password" minlength="8" placeholder="Password" required>
                                <label for="input-password">Password (min 8 chars)</label>
                            </div>

                            <div class="form-floating mb-3">
                                <input class="form-control" id="input-password-confirm" name="admin_password_confirm" type="password" autocomplete="new-password" minlength="8" placeholder="Confirm password" required>
                                <label for="input-password-confirm">Confirm password</label>
                            </div>

                            <div class="d-grid">
                                <button class="btn btn-lg btn-primary" type="submit">Create Account</button>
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
</body>

</html>
