<?php

use App\Libraries\BrandLogo;

?>
<!doctype html>
<html lang="en">

<head>
    <meta charset="utf-8">
    <base href="<?= base_url() ?>">
    <title>Reset Password | Aza Akaunting</title>
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <link rel="shortcut icon" type="image/x-icon" href="images/favicon.ico">
    <link rel="icon" type="image/png" sizes="32x32" href="images/favicon-32x32.png">
    <link rel="stylesheet" href="resources/bootswatch5/flatly/bootstrap.min.css">
    <link rel="stylesheet" href="css/login.css">
    <meta name="theme-color" content="#2c3e50">
</head>

<body class="bg-secondary-subtle d-flex flex-column">
    <main class="d-flex justify-content-around align-items-center flex-grow-1">
        <div class="container-login container-fluid d-flex flex-column flex-md-row bg-body shadow rounded m-3 p-4 p-md-0">
            <div class="box-logo d-flex flex-column justify-content-center align-items-center border-end border-secondary-subtle px-4 pb-3 p-md-4">
                <img class="logo w-100" src="<?= esc(BrandLogo::url($config ?? null), 'attr') ?>" alt="Aza Akaunting">
            </div>

            <section class="box-login d-flex flex-column justify-content-center align-items-center p-md-4">
                <div class="w-100">
                    <h3 class="text-center mb-3">Set New Password</h3>

                    <?php if (! empty($error)) : ?>
                        <div class="alert alert-danger py-2"><?= esc($error) ?></div>
                    <?php endif; ?>

                    <p class="text-center">If your number matches an account, you'll receive a six-digit SMS code. The code expires in 10 minutes.</p>

                    <?= form_open('reset_password') ?>
                        <div class="form-floating mt-2">
                            <input class="form-control" id="input-otp" name="otp" type="text" inputmode="numeric" autocomplete="one-time-code" pattern="[0-9]{6}" maxlength="6" placeholder="SMS code" required>
                            <label for="input-otp">SMS code</label>
                        </div>
                        <div class="form-floating mt-2">
                            <input class="form-control" id="input-password" name="password" type="password" autocomplete="new-password" minlength="8" placeholder="New Password" required>
                            <label for="input-password">New Password (min 8 chars)</label>
                        </div>

                        <div class="form-floating mt-2 mb-3">
                            <input class="form-control" id="input-password-confirm" name="password_confirm" type="password" autocomplete="new-password" minlength="8" placeholder="Confirm Password" required>
                            <label for="input-password-confirm">Confirm Password</label>
                        </div>

                        <div class="d-grid">
                            <button class="btn btn-lg btn-primary" type="submit">Reset Password</button>
                        </div>
                    <?= form_close() ?>

                    <div class="text-center mt-3 small">
                        <a href="<?= site_url('forgot_password') ?>" class="text-decoration-none fw-semibold">Request a new code</a>
                    </div>
                    <div class="text-center mt-3 small">
                        <a href="<?= site_url('login') ?>" class="text-decoration-none fw-semibold">&larr; Back to Sign In</a>
                    </div>
                </div>
            </section>
        </div>
    </main>
</body>

</html>
