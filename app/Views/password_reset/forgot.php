<?php

use App\Libraries\BrandLogo;

?>
<!doctype html>
<html lang="en">

<head>
    <meta charset="utf-8">
    <base href="<?= base_url() ?>">
    <title>Forgot Password | Aza Akaunting</title>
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
                    <h3 class="text-center mb-3">Forgot Password</h3>

                    <?php if (! empty($error)) : ?>
                        <div class="alert alert-danger py-2"><?= esc($error) ?></div>
                    <?php endif; ?>

                    <?php if (! empty($message)) : ?>
                        <div class="alert alert-success py-2"><?= esc($message) ?></div>
                    <?php endif; ?>

                    <?= form_open('forgot_password') ?>
                        <div class="form-floating mt-2 mb-3">
                            <input class="form-control" id="input-identifier" name="identifier" type="text" placeholder="Email or Username" required>
                            <label for="input-identifier">Email or Username</label>
                        </div>

                        <div class="d-grid">
                            <button class="btn btn-lg btn-primary" type="submit">Send Reset Link</button>
                        </div>
                    <?= form_close() ?>

                    <div class="text-center mt-3 small">
                        <a href="<?= site_url('login') ?>" class="text-decoration-none fw-semibold">&larr; Back to Sign In</a>
                    </div>
                </div>
            </section>
        </div>
    </main>
</body>

</html>
