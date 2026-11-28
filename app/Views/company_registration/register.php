<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <base href="<?= base_url() ?>">
    <title>Register Company | <?= esc($platform_name ?? 'Business OS') ?></title>
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link rel="shortcut icon" type="image/x-icon" href="images/favicon.ico">
    <link rel="stylesheet" href="resources/bootswatch5/flatly/bootstrap.min.css">
</head>
<body class="bg-light py-5">
<div class="container">
    <div class="row justify-content-center">
        <div class="col-lg-9">
            <div class="card shadow-sm">
                <div class="card-header bg-primary text-white d-flex justify-content-between align-items-center">
                    <h4 class="mb-0"><?= esc($platform_name ?? 'Business OS') ?> &mdash; Company Registration</h4>
                    <a href="<?= site_url('login') ?>" class="btn btn-sm btn-outline-light">Back to Sign In</a>
                </div>
                <div class="card-body p-4">
                    <?php if (! empty($error)) : ?>
                        <div class="alert alert-danger"><?= esc($error) ?></div>
                    <?php endif; ?>

                    <?php if (! empty($provisioned)) : ?>
                        <div class="alert alert-success">
                            <h5 class="alert-heading">Organization Provisioned</h5>
                            <p class="mb-2">Your isolated company environment is ready.</p>
                            <ul class="mb-3">
                                <li><strong>Company Code:</strong> <code><?= esc($provisioned['tenant_code']) ?></code></li>
                                <li><strong>Username:</strong> <code><?= esc($provisioned['admin_username']) ?></code></li>
                            </ul>
                            <a href="<?= site_url('login') ?>" class="btn btn-success">Proceed to Login</a>
                        </div>
                    <?php else : ?>
                        <?= form_open('register', ['class' => 'row g-3']) ?>
                            <div class="col-12"><h5 class="border-bottom pb-2">1. Company Profile</h5></div>
                            <div class="col-md-6">
                                <label class="form-label">Company Name *</label>
                                <input type="text" name="name" class="form-control" placeholder="e.g. JOBARN Ltd" required value="<?= esc(old('name') ?? '') ?>">
                            </div>
                            <div class="col-md-3">
                                <label class="form-label">Company Code</label>
                                <input type="text" name="tenant_code" class="form-control" placeholder="e.g. jobarn" value="<?= esc(old('tenant_code') ?? '') ?>">
                            </div>
                            <div class="col-md-3">
                                <label class="form-label">Industry</label>
                                <select name="industry" class="form-select">
                                    <option value="retail">Retail &amp; Distribution</option>
                                    <option value="services">Services &amp; Consulting</option>
                                    <option value="healthcare">Healthcare / Hospital</option>
                                    <option value="construction">Construction &amp; Engineering</option>
                                    <option value="manufacturing">Manufacturing</option>
                                    <option value="hospitality">Hospitality</option>
                                </select>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label">Legal Name</label>
                                <input type="text" name="legal_name" class="form-control" value="<?= esc(old('legal_name') ?? '') ?>">
                            </div>
                            <div class="col-md-4">
                                <label class="form-label">Registration #</label>
                                <input type="text" name="registration_no" class="form-control" value="<?= esc(old('registration_no') ?? '') ?>">
                            </div>
                            <div class="col-md-4">
                                <label class="form-label">Tax ID / TIN</label>
                                <input type="text" name="tax_id" class="form-control" value="<?= esc(old('tax_id') ?? '') ?>">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Business Address</label>
                                <input type="text" name="address" class="form-control" value="<?= esc(old('address') ?? '') ?>">
                            </div>
                            <div class="col-md-3">
                                <label class="form-label">Phone</label>
                                <input type="text" name="phone" class="form-control" value="<?= esc(old('phone') ?? '') ?>">
                            </div>
                            <div class="col-md-3">
                                <label class="form-label">Email</label>
                                <input type="email" name="email" class="form-control" value="<?= esc(old('email') ?? '') ?>">
                            </div>

                            <div class="col-12 mt-4"><h5 class="border-bottom pb-2">2. Branch, Business Settings &amp; Plan</h5></div>
                            <div class="col-md-4">
                                <label class="form-label">Primary Branch Name</label>
                                <input type="text" name="branch_name" class="form-control" value="<?= esc(old('branch_name') ?? 'Head Office') ?>">
                            </div>
                            <div class="col-md-2">
                                <label class="form-label">Currency</label>
                                <input type="text" name="base_currency_code" class="form-control" maxlength="3" value="<?= esc(old('base_currency_code') ?? 'USD') ?>">
                            </div>
                            <div class="col-md-2">
                                <label class="form-label">Symbol</label>
                                <input type="text" name="currency_symbol" class="form-control" value="<?= esc(old('currency_symbol') ?? '$') ?>">
                            </div>
                            <div class="col-md-2">
                                <label class="form-label">Fiscal Year Start</label>
                                <select name="fiscal_year_start_month" class="form-select">
                                    <?php for ($m = 1; $m <= 12; $m++) : ?>
                                        <option value="<?= $m ?>"><?= date('F', mktime(0, 0, 0, $m, 1)) ?></option>
                                    <?php endfor; ?>
                                </select>
                            </div>
                            <div class="col-md-2">
                                <label class="form-label">Timezone</label>
                                <input type="text" name="timezone" class="form-control" value="<?= esc(old('timezone') ?? 'UTC') ?>">
                            </div>
                            <div class="col-md-12">
                                <label class="form-label">Subscription Plan</label>
                                <select name="plan_id" class="form-select" required>
                                    <?php foreach ($plans as $plan) : ?>
                                        <option value="<?= esc((string) $plan['plan_id']) ?>">
                                            <?= esc($plan['name']) ?> ($<?= esc(number_format((float) $plan['monthly_price'], 2)) ?>/mo &middot; up to <?= esc((string) $plan['max_users']) ?> users, <?= esc((string) $plan['max_branches']) ?> branches)
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>

                            <div class="col-12 mt-4"><h5 class="border-bottom pb-2">3. Initial Company Administrator</h5></div>
                            <div class="col-md-3">
                                <label class="form-label">First Name</label>
                                <input type="text" name="admin_first_name" class="form-control" required value="<?= esc(old('admin_first_name') ?? '') ?>">
                            </div>
                            <div class="col-md-3">
                                <label class="form-label">Last Name</label>
                                <input type="text" name="admin_last_name" class="form-control" required value="<?= esc(old('admin_last_name') ?? '') ?>">
                            </div>
                            <div class="col-md-3">
                                <label class="form-label">Admin Username *</label>
                                <input type="text" name="admin_username" class="form-control" required value="<?= esc(old('admin_username') ?? 'admin') ?>">
                            </div>
                            <div class="col-md-3">
                                <label class="form-label">Admin Password *</label>
                                <input type="password" name="admin_password" class="form-control" required>
                            </div>
                            <div class="col-12 mt-3">
                                <button type="submit" class="btn btn-primary btn-lg w-100">Create Isolated Company Environment</button>
                            </div>
                        <?= form_close() ?>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>
</body>
</html>
