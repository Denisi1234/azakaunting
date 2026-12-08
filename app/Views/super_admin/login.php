<?php

use App\Libraries\PlatformSettings;

$platformName = (string) ($platform['platform_name'] ?? PlatformSettings::get('platform_name', 'Business OS'));
$platformLogo = PlatformSettings::logoUrl();
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <base href="<?= base_url() ?>">
    <title><?= esc($platformName) ?> | Super Admin</title>
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <link rel="shortcut icon" type="image/x-icon" href="images/favicon.ico">
    <link rel="icon" type="image/png" sizes="32x32" href="images/favicon-32x32.png">
    <link rel="stylesheet" href="resources/bootswatch5/flatly/bootstrap.min.css">
    <link rel="stylesheet" href="css/login.css">
</head>
<body class="bg-secondary-subtle d-flex flex-column">
    <main class="d-flex justify-content-around align-items-center flex-grow-1">
        <div class="container-login container-fluid d-flex flex-column flex-md-row bg-body shadow rounded m-3 p-4 p-md-0">
            <div class="box-logo d-flex flex-column justify-content-center align-items-center border-end border-secondary-subtle px-4 pb-3 p-md-4">
                <img class="logo w-100" src="<?= esc($platformLogo, 'attr') ?>" alt="<?= esc($platformName, 'attr') ?>">
            </div>
            <section class="box-login d-flex flex-column justify-content-center align-items-center p-md-4">
                <?= form_open('super_admin/login', ['id' => 'login-form', 'class' => 'w-100']) ?>
                    <h3 class="text-center mb-3">Super Admin</h3>
                    <?php if (! empty($error)) : ?>
                        <div class="alert alert-danger"><?= esc($error) ?></div>
                    <?php endif; ?>
                    <div class="form-floating mb-3">
                        <input type="text" class="form-control" id="email" name="email" placeholder="admin" required autofocus>
                        <label for="email">Username</label>
                    </div>
                    <div class="form-floating mb-3">
                        <input type="password" class="form-control" id="password" name="password" placeholder="Password" required>
                        <label for="password">Password</label>
                    </div>
                    <button type="submit" class="btn btn-primary w-100">Sign In</button>
                <?= form_close() ?>
            </section>
        </div>
    </main>
</body>
</html>
