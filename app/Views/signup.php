<?php

use App\Libraries\BrandLogo;

/**
 * @var string $selected_plan
 * @var array  $errors
 * @var array  $old
 */
$plan = (string) ($old['plan'] ?? $selected_plan ?? '2-user');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <title>Create Account | Aza Akaunting</title>
    <link rel="shortcut icon" type="image/x-icon" href="<?= base_url('images/favicon.ico') ?>">
    <link rel="icon" type="image/png" sizes="32x32" href="<?= base_url('images/favicon-32x32.png') ?>">
    <style>
        * { box-sizing: border-box; }
        body {
            margin: 0;
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, "Helvetica Neue", Arial, sans-serif;
            background: #f8fafc;
            color: #111827;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 24px 16px;
        }
        .signup-card {
            width: 100%;
            max-width: 460px;
            background: #ffffff;
            border: 1px solid #e4e7ec;
            border-radius: 10px;
            padding: 28px 26px;
            box-shadow: 0 6px 24px rgba(15, 23, 42, 0.05);
        }
        .brand-row {
            display: flex;
            align-items: center;
            gap: 10px;
            margin-bottom: 18px;
        }
        .brand-row img {
            height: 40px;
            width: auto;
        }
        .brand-row span {
            font-size: 20px;
            font-weight: 700;
            color: #111827;
            letter-spacing: -0.02em;
        }
        h1 {
            margin: 0 0 6px;
            font-size: 22px;
            font-weight: 700;
            color: #111827;
        }
        .subtitle {
            margin: 0 0 20px;
            font-size: 14px;
            color: #4b5563;
        }
        .alert-error {
            background: #fef2f2;
            border: 1px solid #fecaca;
            color: #991b1b;
            border-radius: 6px;
            padding: 10px 12px;
            margin-bottom: 16px;
            font-size: 13.5px;
        }
        .alert-error ul {
            margin: 0;
            padding-left: 18px;
        }
        .form-group {
            margin-bottom: 14px;
        }
        label {
            display: block;
            font-size: 13px;
            font-weight: 600;
            color: #374151;
            margin-bottom: 5px;
        }
        input, select {
            width: 100%;
            height: 42px;
            padding: 0 12px;
            border: 1px solid #d0d5dd;
            border-radius: 6px;
            font-size: 14px;
            color: #111827;
            background: #ffffff;
        }
        input:focus, select:focus {
            outline: none;
            border-color: #1e3a5f;
            box-shadow: 0 0 0 3px rgba(30, 58, 95, 0.12);
        }
        .row-2 {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 12px;
        }
        @media (max-width: 480px) {
            .row-2 {
                grid-template-columns: 1fr;
                gap: 0;
            }
            .signup-card {
                padding: 22px 18px;
            }
            input, select {
                font-size: 16px;
                height: 46px;
            }
            .btn-submit {
                height: 48px;
                font-size: 16px;
            }
        }
        .btn-submit {
            width: 100%;
            height: 44px;
            border: none;
            border-radius: 6px;
            background: #1e3a5f;
            color: #ffffff;
            font-size: 15px;
            font-weight: 600;
            cursor: pointer;
            margin-top: 6px;
        }
        .btn-submit:hover {
            background: #142842;
        }
        .footer-note {
            margin-top: 16px;
            text-align: center;
            font-size: 13.5px;
            color: #4b5563;
        }
        .footer-note a {
            color: #1e3a5f;
            font-weight: 600;
            text-decoration: none;
        }
        .footer-note a:hover {
            text-decoration: underline;
        }
        .d-none { display: none !important; }
        @media (max-width: 480px) {
            .signup-card { padding: 22px 18px; }
            .row-2 { grid-template-columns: 1fr; gap: 0; }
        }
    </style>
</head>
<body>
    <div class="signup-card">
        <div class="brand-row">
            <img src="<?= esc(BrandLogo::url($config ?? null), 'attr') ?>" alt="Aza Akaunting">
            <span>Aza Akaunting</span>
        </div>
        <h1>Create your shop account</h1>
        <p class="subtitle">Start running POS checkout, stock, and accounting in minutes.</p>

        <?php if (! empty($errors)): ?>
            <div class="alert-error" role="alert">
                <ul>
                    <?php foreach ($errors as $err): ?>
                        <li><?= esc($err) ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>

        <?= form_open('signup') ?>
            <?= csrf_field() ?>
            <div class="form-group">
                <label for="company_name">Shop or Business Name</label>
                <input type="text" id="company_name" name="company_name" required value="<?= esc($old['company_name'] ?? '') ?>" placeholder="e.g. Kariakoo Mini-Mart">
            </div>
            <div class="form-group">
                <label for="full_name">Your Full Name</label>
                <input type="text" id="full_name" name="full_name" required value="<?= esc($old['full_name'] ?? '') ?>" placeholder="e.g. Asha Juma">
            </div>
            <div class="row-2">
                <div class="form-group">
                    <label for="phone_number">Phone Number</label>
                    <input type="tel" id="phone_number" name="phone_number" autocomplete="tel" required value="<?= esc($old['phone_number'] ?? (ENVIRONMENT === 'development' ? (string) env('LOCAL_DEFAULT_PHONE', '') : ''), 'attr') ?>" placeholder="+255 7XX XXX XXX">
                </div>
                <div class="form-group">
                    <label for="plan">Plan</label>
                    <select id="plan" name="plan">
                        <option value="2-user" <?= $plan === '2-user' ? 'selected' : '' ?>>2 Users — TZS 25,000/mo</option>
                        <option value="6-user" <?= $plan === '6-user' ? 'selected' : '' ?>>6 Users — TZS 40,000/mo</option>
                    </select>
                </div>
            </div>
                <div class="row-2">
                    <div class="form-group" style="position: relative;">
                        <label for="password">Password (min 8 chars)</label>
                        <input type="password" id="password" name="password" required minlength="8">
                        <button type="button" class="password-toggle" style="position:absolute;right:10px;top:38px;border:none;background:transparent;color:#6b7280;padding:0;z-index:5;cursor:pointer;" aria-label="Toggle password visibility" aria-pressed="false">
                            <svg class="bi bi-eye-fill" fill="currentColor" viewBox="0 0 16 16" width="16" height="16" aria-hidden="true"><path d="M10.56 8.313A7.2 7.2 0 0 1 16 8c0-3.868-3.072-7-7-7s-7 3.132-7 7c0 1.19.248 2.323.686 3.334.282.676.68 1.293 1.168 1.787l.511.521a10 10 0 0 0 1.364.487l.516.43a10.02 10.02 0 0 0 4.137 1.268c1.616 0 3.09-.416 4.33-1.182l.522-.482a9 9 0 0 0 1.35-.382l.51-.522a6.96 6.96 0 0 0 .688-3.333zm-5.36-1.323a5 5 0 0 0-.468.546l-.51.52A5 5 0 0 0 3 8c0-.817.164-1.58.464-2.227l.509-.52a6 6 0 0 1 1.435-1.14l.512-.524A7 7 0 0 1 8 7c.936 0 1.747.244 2.388.624l.51.518a6 6 0 0 1 1.425 1.14l.508.52A5 5 0 0 0 13 8c0-.816-.163-1.57-.46-2.227l-.51-.52A5 5 0 0 0 10 5c-1.118 0-2.07.558-2.664 1.35l-.508.52a6 6 0 0 1-1.435 1.14l-.512.523a7 7 0 0 1-2.39-.623zM8 13.5a5.5 5.5 0 0 1-5.5-5.5c0-.882.245-1.707.67-2.395l.508-.52a4 4 0 0 1 .95-.76l.512-.522a3 3 0 0 1 2.124-1.137l.51-.52A5.5 5.5 0 0 1 8 12.5c-.882 0-1.707-.245-2.39-.67l-.52-.508a4 4 0 0 1-.76-.95l-.522-.512a3 3 0 0 1-1.137-2.124l-.52-.51A5.5 5.5 0 0 1 5.5 4c.882 0 1.707.245 2.39.67l.52.508a4 4 0 0 1 .76.95l.522.512a3 3 0 0 1 1.137 2.124l.52.51A5.5 5.5 0 0 1 8 13.5"/></svg>
                            <svg class="bi bi-eye-slash-fill d-none" fill="currentColor" viewBox="0 0 16 16" width="16" height="16" aria-hidden="true"><path d="M10.79 12.312c.166.166.333.317.492.454l.513.512a10 10 0 0 0 1.364.487l.516.43a10.02 10.02 0 0 0 4.137 1.268c1.616 0 3.09-.416 4.33-1.182l.522-.482a9 9 0 0 0 1.35-.382l.51-.522a6.96 6.96 0 0 0 .688-3.333zM5.21 8.81c-.166-.166-.333-.317-.492-.454l-.513-.512a10 10 0 0 0-1.364-.487l-.516-.43a10.02 10.02 0 0 0-4.137-1.268c-1.616 0-3.09.416-4.33 1.182l-.522.482a9 9 0 0 0-1.35.382l-.51.522a6.96 6.96 0 0 0-.688 3.333zM11.8 7H8a6 6 0 0 0-6 6c0 .882.245 1.707.67 2.395l.508.52a4 4 0 0 1-.95.76l-.512.522a3 3 0 0 1-2.124 1.137l-.51.52A5.5 5.5 0 0 1 8 14.5c.882 0 1.707.245 2.39.67l.52.508a4 4 0 0 1 .76.95l.522.512a3 3 0 0 1 1.137 2.124l.52.51A5.5 5.5 0 0 1 14.5 8c0-.882-.245-1.707-.67-2.395l-.508-.52a4 4 0 0 1 .95-.76l.512.522a3 3 0 0 1 2.124 1.137l.51.52A5.5 5.5 0 0 1 11.8 7z"/></svg>
                        </button>
                    </div>
                    <div class="form-group" style="position: relative;">
                        <label for="password_confirm">Confirm Password</label>
                        <input type="password" id="password_confirm" name="password_confirm" required minlength="8">
                        <button type="button" class="password-toggle" style="position:absolute;right:10px;top:38px;border:none;background:transparent;color:#6b7280;padding:0;z-index:5;cursor:pointer;" aria-label="Toggle password visibility" aria-pressed="false">
                            <svg class="bi bi-eye-fill" fill="currentColor" viewBox="0 0 16 16" width="16" height="16" aria-hidden="true"><path d="M10.56 8.313A7.2 7.2 0 0 1 16 8c0-3.868-3.072-7-7-7s-7 3.132-7 7c0 1.19.248 2.323.686 3.334.282.676.68 1.293 1.168 1.787l.511.521a10 10 0 0 0 1.364.487l.516.43a10.02 10.02 0 0 0 4.137 1.268c1.616 0 3.09-.416 4.33-1.182l.522-.482a9 9 0 0 0 1.35-.382l.51-.522a6.96 6.96 0 0 0 .688-3.333zm-5.36-1.323a5 5 0 0 0-.468.546l-.51.52A5 5 0 0 0 3 8c0-.817.164-1.58.464-2.227l.509-.52a6 6 0 0 1 1.435-1.14l.512-.524A7 7 0 0 1 8 7c.936 0 1.747.244 2.388.624l.51.518a6 6 0 0 1 1.425 1.14l.508.52A5 5 0 0 0 13 8c0-.816-.163-1.57-.46-2.227l-.51-.52A5 5 0 0 0 10 5c-1.118 0-2.07.558-2.664 1.35l-.508.52a6 6 0 0 1-1.435 1.14l-.512.523a7 7 0 0 1-2.39-.623zM8 13.5a5.5 5.5 0 0 1-5.5-5.5c0-.882.245-1.707.67-2.395l.508-.52a4 4 0 0 1 .95-.76l.512-.522a3 3 0 0 1 2.124-1.137l.51-.52A5.5 5.5 0 0 1 8 12.5c-.882 0-1.707-.245-2.39-.67l-.52-.508a4 4 0 0 1-.76-.95l-.522-.512a3 3 0 0 1-1.137-2.124l-.52-.51A5.5 5.5 0 0 1 5.5 4c.882 0 1.707.245 2.39.67l.52.508a4 4 0 0 1 .76.95l.522.512a3 3 0 0 1 1.137 2.124l.52.51A5.5 5.5 0 0 1 8 13.5"/></svg>
                            <svg class="bi bi-eye-slash-fill d-none" fill="currentColor" viewBox="0 0 16 16" width="16" height="16" aria-hidden="true"><path d="M10.79 12.312c.166.166.333.317.492.454l.513.512a10 10 0 0 0 1.364.487l.516.43a10.02 10.02 0 0 0 4.137 1.268c1.616 0 3.09-.416 4.33-1.182l.522-.482a9 9 0 0 0 1.35-.382l.51-.522a6.96 6.96 0 0 0 .688-3.333zM5.21 8.81c-.166-.166-.333-.317-.492-.454l-.513-.512a10 10 0 0 0-1.364-.487l-.516-.43a10.02 10.02 0 0 0-4.137-1.268c-1.616 0-3.09.416-4.33 1.182l-.522.482a9 9 0 0 0-1.35.382l-.51.522a6.96 6.96 0 0 0-.688 3.333zM11.8 7H8a6 6 0 0 0-6 6c0 .882.245 1.707.67 2.395l.508.52a4 4 0 0 1-.95.76l-.512.522a3 3 0 0 1-2.124 1.137l-.51.52A5.5 5.5 0 0 1 8 14.5c.882 0 1.707.245 2.39.67l.52.508a4 4 0 0 1 .76.95l.522.512a3 3 0 0 1 1.137 2.124l.52.51A5.5 5.5 0 0 1 14.5 8c0-.882-.245-1.707-.67-2.395l-.508-.52a4 4 0 0 1 .95-.76l.512.522a3 3 0 0 1 2.124 1.137l.51.52A5.5 5.5 0 0 1 11.8 7z"/></svg>
                        </button>
                    </div>
                </div>
                <button type="submit" class="btn-submit" id="signup-submit">
                    <span class="btn-label">Create Account &amp; Open App</span>
                    <span class="btn-loading d-none" role="status" aria-hidden="true"><svg class="bi bi-border-all" width="16" height="16" fill="currentColor" viewBox="0 0 16 16"><path d="M0 0v16h16V0zm1-1h14v14H1zm13 2V1h-2v14h2V9h-2V5h2V3zm-5 0v2H9V3zm2 0v2h-2V3zm-2 2v2H7V5zm-2 2v2H5V7zm2 0v2H5v2H3V3h2v2zm0 2v2H5v2H3v-2h2zm-2 2v2H5v2H3v-2h2z"/></svg></span>
                </button>
        <?= form_close() ?>

        <div class="footer-note">
            Already have an account? <a href="<?= site_url('login') ?>">Sign in</a>
        </div>
    </div>

    <script>
        document.querySelectorAll('.password-toggle').forEach(function(btn) {
            btn.addEventListener('click', function() {
                const group = btn.closest('.form-group');
                const input = group.querySelector('input[type="password"], input[type="text"]');
                const isPassword = input.type === 'password';
                input.type = isPassword ? 'text' : 'password';
                btn.setAttribute('aria-pressed', String(!isPassword));
                btn.querySelectorAll('.d-none').forEach(el => el.classList.remove('d-none'));
                btn.querySelector(':not(.d-none)').classList.add('d-none');
            });
        });

        document.getElementById('signup-submit').addEventListener('click', function() {
            const btn = this;
            const label = btn.querySelector('.btn-label');
            const loading = btn.querySelector('.btn-loading');
            label.classList.add('d-none');
            loading.classList.remove('d-none');
            btn.disabled = true;
            // Re-enable after submit so the form can proceed normally
            setTimeout(() => {
                label.classList.remove('d-none');
                loading.classList.add('d-none');
                btn.disabled = false;
            }, 3000);
        });
    </script>
</body>
</html>
