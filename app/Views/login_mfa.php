<?php

use App\Libraries\BrandLogo;

?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <base href="<?= base_url() ?>">
    <title>Multi-Factor Authentication</title>
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link rel="shortcut icon" type="image/x-icon" href="images/favicon.ico">
    <link rel="icon" type="image/png" sizes="32x32" href="images/favicon-32x32.png">
    <link rel="stylesheet" href="resources/bootswatch5/flatly/bootstrap.min.css">
    <link rel="stylesheet" href="css/login.css">
</head>
<body class="bg-secondary-subtle d-flex flex-column">
<main class="d-flex justify-content-around align-items-center flex-grow-1">
    <div class="container-login container-fluid bg-body shadow rounded p-4" style="max-width:420px;">
        <div class="text-center mb-3">
            <img src="<?= esc(BrandLogo::url($config ?? null), 'attr') ?>" alt="Aza Akaunting" style="max-height: 64px; width: auto;">
        </div>
        <h4 class="text-center mb-3">Two-Factor Verification</h4>
        <p class="text-muted small text-center">Enter the 6-digit verification code from your authenticator app.</p>
        <?php if (! empty($error)) : ?><div class="alert alert-danger"><?= esc($error) ?></div><?php endif; ?>
        <?= form_open('login/mfa') ?>
            <div class="form-floating mb-3">
                <input type="text" name="mfa_code" id="mfa_code" class="form-control" maxlength="6" placeholder="123456" required autofocus>
                <label for="mfa_code">6-Digit Code</label>
            </div>
            <button type="submit" class="btn btn-primary w-100">Verify &amp; Sign In</button>
            <div class="text-center mt-3"><a href="<?= site_url('login') ?>" class="small">Cancel</a></div>
        <?= form_close() ?>
    </div>
</main>
</body>
</html>
