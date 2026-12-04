<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <base href="<?= base_url() ?>">
    <title>Business OS | Super Admin</title>
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link rel="shortcut icon" type="image/x-icon" href="images/favicon.ico">
    <link rel="stylesheet" href="resources/bootswatch5/flatly/bootstrap.min.css">
    <link rel="stylesheet" href="resources/bootstrap-table/bootstrap-table.min.css">
    <script src="resources/jquery/jquery.min.js"></script>
    <script src="resources/bootstrap5/js/bootstrap.bundle.min.js"></script>
    <script src="resources/bootstrap-table/bootstrap-table.min.js"></script>
    <style>
        body { background: #f5f6f8; margin: 0; }
        .sa-topbar { background: #0f2537; color: #fff; height: 42px; display: flex; align-items: center; justify-content: space-between; padding: 0 20px; font-size: 13px; }
        .sa-topbar a { color: #18bc9c; text-decoration: none; }
        .sa-shell { display: flex; min-height: calc(100vh - 42px); }
        .sa-sidebar { width: 240px; flex-shrink: 0; background: #273746; color: #fff; }
        .sa-brand { padding: 18px 20px; font-size: 20px; font-weight: 600; border-bottom: 1px solid rgba(255,255,255,0.08); }
        .sa-nav { list-style: none; padding: 10px 0; margin: 0; }
        .sa-nav a { display: flex; align-items: center; gap: 12px; padding: 12px 20px; color: #ecf0f1; text-decoration: none; font-size: 14px; }
        .sa-nav a:hover { background: rgba(255,255,255,0.06); }
        .sa-nav a.active { background: #ffffff; color: #2c3e50; font-weight: 600; }
        .sa-icon { width: 28px; height: 28px; border-radius: 50%; background: rgba(255,255,255,0.12); display: inline-flex; align-items: center; justify-content: center; flex-shrink: 0; }
        .sa-nav a.active .sa-icon { background: #e8f4f8; color: #1a3a5c; }
        .sa-main { flex: 1; padding: 24px; overflow-x: auto; }
        .sa-table thead tr { background: #1a3a5c; color: #fff; }
        .sa-table thead th { background: #1a3a5c !important; color: #fff !important; border-color: #2c4d6e !important; }
    </style>
</head>
<body>
<div class="sa-topbar">
    <div><?= date('m/d/Y H:i:s') ?></div>
    <div class="fw-bold">BUSINESS OS &mdash; SUPER ADMIN</div>
    <div>
        <?= esc($operator_name ?? 'Admin') ?> |
        <a href="#" onclick="document.getElementById('saChangePasswordModal').style.display='flex';return false;">Change Password</a> |
        <a href="<?= site_url('super_admin/logout') ?>">Logout</a>
    </div>
</div>
<div id="saChangePasswordModal" style="display:none;position:fixed;inset:0;background:rgba(15,23,42,0.5);z-index:9999;align-items:center;justify-content:center;padding:16px;">
    <div style="background:#fff;border-radius:8px;max-width:400px;width:100%;padding:20px 24px;box-shadow:0 10px 30px rgba(0,0,0,0.2);">
        <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:14px;">
            <strong style="font-size:16px;color:#111827;">Change Super Admin Password</strong>
            <button type="button" onclick="document.getElementById('saChangePasswordModal').style.display='none';" style="border:0;background:transparent;font-size:20px;cursor:pointer;color:#6b7280;">&times;</button>
        </div>
        <?= form_open('super_admin/change_password') ?>
            <?= csrf_field() ?>
            <div style="margin-bottom:10px;">
                <label style="display:block;font-size:12px;font-weight:600;color:#4b5563;margin-bottom:4px;">Current Password</label>
                <input type="password" name="current_password" class="form-control input-sm" required>
            </div>
            <div style="margin-bottom:10px;">
                <label style="display:block;font-size:12px;font-weight:600;color:#4b5563;margin-bottom:4px;">New Password (min 8 chars)</label>
                <input type="password" name="new_password" class="form-control input-sm" minlength="8" required>
            </div>
            <div style="margin-bottom:14px;">
                <label style="display:block;font-size:12px;font-weight:600;color:#4b5563;margin-bottom:4px;">Confirm New Password</label>
                <input type="password" name="confirm_password" class="form-control input-sm" minlength="8" required>
            </div>
            <div style="display:flex;justify-content:flex-end;gap:8px;">
                <button type="button" class="btn btn-default btn-sm" onclick="document.getElementById('saChangePasswordModal').style.display='none';">Cancel</button>
                <button type="submit" class="btn btn-primary btn-sm">Update Password</button>
            </div>
        <?= form_close() ?>
    </div>
</div>
<div class="sa-shell">
    <aside class="sa-sidebar">
        <div class="sa-brand">Business OS</div>
        <ul class="sa-nav">
            <li><a class="<?= $active_section === 'a1' ? 'active' : '' ?>" href="<?= site_url('super_admin/section/a1') ?>"><span class="sa-icon"><svg width="14" height="14" fill="currentColor" viewBox="0 0 16 16"><path d="M0 0h1v15h15v1H0V0zm10 3.5a.5.5 0 0 1 .5-.5h4a.5.5 0 0 1 .5.5v4a.5.5 0 0 1-1 0V4.9l-3.613 4.417a.5.5 0 0 1-.74.037L7.06 6.767l-3.656 5.027a.5.5 0 0 1-.808-.588l4-5.5a.5.5 0 0 1 .758-.06l2.609 2.61L13.445 4H10.5a.5.5 0 0 1-.5-.5z"/></svg></span><span>Dashboard</span></a></li>
            <li><a class="<?= $active_section === 'a2' ? 'active' : '' ?>" href="<?= site_url('super_admin/section/a2') ?>"><span class="sa-icon"><svg width="14" height="14" fill="currentColor" viewBox="0 0 16 16"><path d="M2 1a1 1 0 0 1 1-1h10a1 1 0 0 1 1 1v14a1 1 0 0 1-1 1H3a1 1 0 0 1-1-1V1Zm11 0H3v14h3v-2.5a.5.5 0 0 1 .5-.5h3a.5.5 0 0 1 .5.5V15h3V1Z"/></svg></span><span>Tenants</span></a></li>
            <li><a class="<?= $active_section === 'a3' ? 'active' : '' ?>" href="<?= site_url('super_admin/section/a3') ?>"><span class="sa-icon"><svg width="14" height="14" fill="currentColor" viewBox="0 0 16 16"><path d="M0 4a2 2 0 0 1 2-2h12a2 2 0 0 1 2 2v8a2 2 0 0 1-2 2H2a2 2 0 0 1-2-2V4zm2-1a1 1 0 0 0-1 1v1h14V4a1 1 0 0 0-1-1H2zm13 4H1v5a1 1 0 0 0 1 1h12a1 1 0 0 0 1-1V7z"/></svg></span><span>Plans &amp; Billing</span></a></li>
            <li><a class="<?= $active_section === 'a4' ? 'active' : '' ?>" href="<?= site_url('super_admin/section/a4') ?>"><span class="sa-icon"><svg width="14" height="14" fill="currentColor" viewBox="0 0 16 16"><path d="M1 2.5A1.5 1.5 0 0 1 2.5 1h3A1.5 1.5 0 0 1 7 2.5v3A1.5 1.5 0 0 1 5.5 7h-3A1.5 1.5 0 0 1 1 5.5v-3zm8 0A1.5 1.5 0 0 1 10.5 1h3A1.5 1.5 0 0 1 15 2.5v3A1.5 1.5 0 0 1 13.5 7h-3A1.5 1.5 0 0 1 9 5.5v-3z"/></svg></span><span>Modules</span></a></li>
            <li><a class="<?= $active_section === 'a5' ? 'active' : '' ?>" href="<?= site_url('super_admin/section/a5') ?>"><span class="sa-icon"><svg width="14" height="14" fill="currentColor" viewBox="0 0 16 16"><path d="M7 14s-1 0-1-1 1-4 5-4 5 3 5 4-1 1-1 1H7zm4-6a3 3 0 1 0 0-6 3 3 0 0 0 0 6z"/></svg></span><span>Platform Users</span></a></li>
            <li><a class="<?= $active_section === 'a6' ? 'active' : '' ?>" href="<?= site_url('super_admin/section/a6') ?>"><span class="sa-icon"><svg width="14" height="14" fill="currentColor" viewBox="0 0 16 16"><path d="M4 10.781c.148 1.667 1.513 2.85 3.591 3.003V15h1.043v-1.216c2.27-.179 3.678-1.438 3.678-3.3 0-1.59-.947-2.51-2.956-3.028l-.722-.187V3.467c1.122.11 1.879.714 2.07 1.616h1.47c-.166-1.6-1.54-2.748-3.54-2.875V1H7.591v1.233c-1.939.23-3.27 1.472-3.27 3.156 0 1.454.966 2.483 2.661 2.917l.61.162v4.031c-1.149-.17-1.94-.8-2.131-1.718H4z"/></svg></span><span>Platform Finance</span></a></li>
            <li><a class="<?= $active_section === 'a8' ? 'active' : '' ?>" href="<?= site_url('super_admin/section/a8') ?>"><span class="sa-icon"><svg width="14" height="14" fill="currentColor" viewBox="0 0 16 16"><path d="M8 4.754a3.246 3.246 0 1 0 0 6.492 3.246 3.246 0 0 0 0-6.492zM5.754 8a2.246 2.246 0 1 1 4.492 0 2.246 2.246 0 0 1-4.492 0z"/></svg></span><span>System Config</span></a></li>
            <li><a class="<?= $active_section === 'a9' ? 'active' : '' ?>" href="<?= site_url('super_admin/section/a9') ?>"><span class="sa-icon"><svg width="14" height="14" fill="currentColor" viewBox="0 0 16 16"><path d="M8.982 1.566a1.13 1.13 0 0 0-1.96 0L.165 13.233c-.457.778.091 1.767.98 1.767h13.713c.889 0 1.438-.99.98-1.767L8.982 1.566z"/></svg></span><span>Incidents</span></a></li>
            <li><a href="<?= site_url('admin') ?>"><span class="sa-icon"><svg width="14" height="14" fill="currentColor" viewBox="0 0 16 16"><path d="M13.5 2a.5.5 0 0 1 .5.5V4h2.5a.5.5 0 0 1 0 1H14v1.5a.5.5 0 0 1-1 0V4h-13v1.5a.5.5 0 0 1-1 0V4h-2.5a.5.5 0 0 1 0-1H3V2.5a.5.5 0 0 1 .5-.5H1v-1h11v1zm-11 1H13v1H2.5zM0 2v2h2V2H0zm1 3h12v1H1V3zm0 2v1h13V6H1zm0 3h12v1H1V9zm1 4h12v1H2v-.5a.5.5 0 0 1 .5-.5H2v-1h10v1H2z"/></svg></span><span>Broadcast SMS</span></a></li>
        </ul>
    </aside>
    <main class="sa-main">
            <?php if ($success !== null) : ?><div class="alert alert-success"><?= esc($success) ?></div><?php endif; ?>
            <?php if ($error !== null) : ?><div class="alert alert-danger"><?= esc($error) ?></div><?php endif; ?>

            <?php if ($active_section === 'a1') : ?>
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <h3 class="mb-0">Platform Overview</h3>
                    <div class="d-flex gap-2">
                        <a href="<?= site_url('super_admin/section/a2') ?>" class="btn btn-primary btn-sm">+ Provision Tenant</a>
                        <a href="<?= site_url('super_admin/section/a6') ?>" class="btn btn-outline-primary btn-sm">Issue Invoice</a>
                        <a href="<?= site_url('super_admin/section/a9') ?>" class="btn btn-outline-danger btn-sm">Log Incident</a>
                    </div>
                </div>
                <div class="row g-3 mb-4">
                    <div class="col-md-2"><div class="card text-bg-primary"><div class="card-body"><div class="small">Total Orgs</div><h3><?= esc((string) $total_orgs) ?></h3></div></div></div>
                    <div class="col-md-2"><div class="card text-bg-success"><div class="card-body"><div class="small">Active</div><h3><?= esc((string) $active_orgs) ?></h3></div></div></div>
                    <div class="col-md-2"><div class="card text-bg-warning"><div class="card-body"><div class="small">Trial</div><h3><?= esc((string) $trial_orgs) ?></h3></div></div></div>
                    <div class="col-md-2"><div class="card text-bg-danger"><div class="card-body"><div class="small">Suspended</div><h3><?= esc((string) $suspended_orgs) ?></h3></div></div></div>
                    <div class="col-md-2"><div class="card text-bg-info"><div class="card-body"><div class="small">MRR</div><h3>$<?= esc(number_format($mrr, 2)) ?></h3></div></div></div>
                    <div class="col-md-2"><div class="card bg-white"><div class="card-body"><div class="small text-muted">ARR</div><h3>$<?= esc(number_format($arr, 2)) ?></h3></div></div></div>
                </div>
                <div class="card">
                    <div class="card-header bg-white fw-bold">Recent Tenant Registrations</div>
                    <div class="card-body">
                        <table class="table table-striped table-bordered sa-table" data-toggle="table" data-page-size="5">
                            <thead><tr><th>ID</th><th>Organization</th><th>Status</th><th>Created</th></tr></thead>
                            <tbody>
                                <?php foreach (array_slice($organizations, 0, 5) as $org) : ?>
                                    <tr>
                                        <td><?= esc((string) $org['organization_id']) ?></td>
                                        <td><?= esc($org['name']) ?></td>
                                        <td><span class="badge bg-info"><?= esc($org['status']) ?></span></td>
                                        <td><?= esc($org['created_at'] ?? '') ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            <?php endif; ?>

            <?php if ($active_section === 'a2') : ?>
                <h3 class="mb-3">Tenant Organizations</h3>
                <?php if (! empty($selected_tenant)) : ?>
                    <div class="card border-primary mb-3">
                        <div class="card-header bg-primary text-white d-flex justify-content-between align-items-center">
                            <span>Tenant Profile: <?= esc($selected_tenant['name']) ?> (Code: <code><?= esc($selected_tenant['tenant_code'] ?? '') ?></code>)</span>
                            <a href="<?= site_url('super_admin/section/a2') ?>" class="btn btn-sm btn-outline-light">Close</a>
                        </div>
                        <div class="card-body">
                            <div class="row mb-3">
                                <div class="col-md-3"><strong>Industry:</strong> <?= esc($selected_tenant['industry'] ?? 'general') ?></div>
                                <div class="col-md-3"><strong>Reg #:</strong> <?= esc($selected_tenant['registration_no'] ?? '-') ?></div>
                                <div class="col-md-3"><strong>Tax ID:</strong> <?= esc($selected_tenant['tax_id'] ?? '-') ?></div>
                                <div class="col-md-3"><strong>Currency / TZ:</strong> <?= esc($selected_tenant['base_currency_code'] ?? 'TZS') ?> / <?= esc($selected_tenant['timezone'] ?? 'UTC') ?></div>
                            </div>
                            <div class="row mb-3">
                                <div class="col-md-3"><strong>Entities:</strong> <?= esc((string) $selected_tenant['entity_count']) ?></div>
                                <div class="col-md-3"><strong>Branches:</strong> <?= esc((string) $selected_tenant['branch_count']) ?></div>
                                <div class="col-md-3"><strong>Employees:</strong> <?= esc((string) $selected_tenant['employee_count']) ?></div>
                                <div class="col-md-3"><strong>Current Plan:</strong> <?= esc($selected_tenant['subscription']['plan_name'] ?? 'None') ?></div>
                            </div>
                            <?= form_open('super_admin/assign_plan', ['class' => 'row g-2']) ?>
                                <?= form_hidden('organization_id', (string) $selected_tenant['organization_id']) ?>
                                <div class="col-md-4">
                                    <select name="plan_id" class="form-select">
                                        <?php foreach ($plans as $plan) : ?>
                                            <option value="<?= esc((string) $plan['plan_id']) ?>"><?= esc($plan['name']) ?> ($<?= esc(number_format((float) $plan['monthly_price'], 2)) ?>/mo)</option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <div class="col-md-3"><button type="submit" class="btn btn-primary">Assign / Change Plan</button></div>
                            <?= form_close() ?>
                        </div>
                    </div>
                <?php endif; ?>
                <div class="card mb-3">
                    <div class="card-header">Provision New Tenant Organization</div>
                    <div class="card-body">
                        <?= form_open('super_admin/create_tenant', ['class' => 'row g-2']) ?>
                            <div class="col-md-3"><input type="text" name="name" class="form-control" placeholder="Company name (e.g. JOBARN)" required></div>
                            <div class="col-md-2"><input type="text" name="tenant_code" class="form-control" placeholder="Code (jobarn)"></div>
                            <div class="col-md-2">
                                <select name="industry" class="form-select">
                                    <option value="retail">Retail</option>
                                    <option value="healthcare">Hospital</option>
                                    <option value="construction">Construction</option>
                                    <option value="services">Services</option>
                                </select>
                            </div>
                            <div class="col-md-2"><input type="text" name="admin_username" class="form-control" placeholder="Admin username" value="admin" required></div>
                            <div class="col-md-2"><input type="password" name="admin_password" class="form-control" placeholder="Admin password" required></div>
                            <div class="col-md-3">
                                <select name="plan_id" class="form-select" required>
                                    <?php foreach ($plans as $plan) : ?>
                                        <option value="<?= esc((string) $plan['plan_id']) ?>"><?= esc($plan['name']) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-md-2"><input type="text" name="registration_no" class="form-control" placeholder="Registration #"></div>
                            <div class="col-md-2"><input type="text" name="base_currency_code" class="form-control" placeholder="Currency (TZS)" value="TZS" maxlength="3"></div>
                            <div class="col-md-2"><button type="submit" class="btn btn-primary w-100">Provision Tenant</button></div>
                        <?= form_close() ?>
                    </div>
                </div>
                <table class="table table-striped table-bordered bg-white sa-table" data-toggle="table" data-search="true" data-pagination="true" data-show-columns="true">
                    <thead><tr><th data-sortable="true">ID</th><th data-sortable="true">Code</th><th data-sortable="true">Organization</th><th data-sortable="true">Industry</th><th data-sortable="true">Status</th><th data-sortable="true">Created</th><th>Action</th></tr></thead>
                    <tbody>
                        <?php foreach ($organizations as $org) : ?>
                            <tr>
                                <td><?= esc((string) $org['organization_id']) ?></td>
                                <td><code><?= esc($org['tenant_code'] ?? '') ?></code></td>
                                <td><?= esc($org['name']) ?></td>
                                <td><?= esc($org['industry'] ?? 'general') ?></td>
                                <td><span class="badge bg-info"><?= esc($org['status']) ?></span></td>
                                <td><?= esc($org['created_at'] ?? '') ?></td>
                                <td>
                                    <a href="<?= site_url('super_admin/section/a2?tenant_id=' . $org['organization_id']) ?>" class="btn btn-sm btn-outline-primary">Profile</a>
                                    <?= form_open('super_admin/update_tenant_status', ['class' => 'd-inline']) ?>
                                        <?= form_hidden('organization_id', (string) $org['organization_id']) ?>
                                        <?= form_hidden('status', $org['status'] === 'suspended' ? 'active' : 'suspended') ?>
                                        <button type="submit" class="btn btn-sm <?= $org['status'] === 'suspended' ? 'btn-success' : 'btn-danger' ?>">
                                            <?= $org['status'] === 'suspended' ? 'Reactivate' : 'Suspend' ?>
                                        </button>
                                    <?= form_close() ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php endif; ?>
            <?php if ($active_section === 'a3') : ?>
                    <h3 class="mb-3">Subscription Plans</h3>
                    <div class="card mb-3">
                        <div class="card-header">Create Subscription Plan</div>
                        <div class="card-body">
                            <?= form_open('super_admin/save_plan', ['class' => 'row g-2']) ?>
                                <div class="col-md-2"><input type="text" name="code" class="form-control" placeholder="Code (e.g. growth)" required></div>
                                <div class="col-md-3"><input type="text" name="name" class="form-control" placeholder="Plan Name" required></div>
                                <div class="col-md-2"><input type="number" name="monthly_price" class="form-control" step="0.01" min="0" placeholder="Monthly ($)" required></div>
                                <div class="col-md-2"><input type="number" name="max_users" class="form-control" min="1" placeholder="Max Users" required></div>
                                <div class="col-md-1"><input type="number" name="max_branches" class="form-control" min="1" value="1" placeholder="Branches"></div>
                                <div class="col-md-2"><button type="submit" class="btn btn-primary w-100">Save Plan</button></div>
                            <?= form_close() ?>
                        </div>
                    </div>
                    <table class="table table-striped table-bordered bg-white sa-table" data-toggle="table" data-search="true" data-pagination="true" data-show-columns="true">
                        <thead><tr><th data-sortable="true">Code</th><th data-sortable="true">Plan</th><th data-sortable="true">Monthly</th><th data-sortable="true">Annual</th><th>Max Users</th><th>Max Branches</th></tr></thead>
                        <tbody>
                            <?php foreach ($plans as $plan) : ?>
                                <tr>
                                    <td><?= esc($plan['code']) ?></td>
                                    <td><?= esc($plan['name']) ?></td>
                                    <td>$<?= esc(number_format((float) $plan['monthly_price'], 2)) ?></td>
                                    <td>$<?= esc(number_format((float) $plan['annual_price'], 2)) ?></td>
                                    <td><?= esc((string) $plan['max_users']) ?></td>
                                    <td><?= esc((string) $plan['max_branches']) ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
            <?php endif; ?>
            <?php if ($active_section === 'a4') : ?>
                    <h3 class="mb-3">Module Entitlements</h3>
                    <div class="card">
                        <div class="card-body">
                            <?= form_open('super_admin/toggle_module', ['class' => 'row g-2']) ?>
                                <div class="col-md-4">
                                    <select name="organization_id" class="form-select">
                                        <?php foreach ($organizations as $org) : ?>
                                            <option value="<?= esc((string) $org['organization_id']) ?>"><?= esc($org['name']) ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <div class="col-md-4">
                                    <select name="module_key" class="form-select">
                                        <option value="organization">Organization</option>
                                        <option value="reception">Reception</option>
                                        <option value="crm">CRM</option>
                                        <option value="accounting">Accounting</option>
                                        <option value="hr">HR</option>
                                        <option value="procurement">Procurement</option>
                                        <option value="advanced_bi">Advanced BI</option>
                                    </select>
                                </div>
                                <div class="col-md-2">
                                    <select name="access_level" class="form-select">
                                        <option value="full">Full</option>
                                        <option value="limited">Limited</option>
                                    </select>
                                </div>
                                <div class="col-md-2"><button type="submit" class="btn btn-primary w-100">Toggle</button></div>
                            <?= form_close() ?>
                        </div>
                    </div>
                    <table class="table table-striped table-bordered bg-white sa-table mt-3" data-toggle="table" data-search="true" data-pagination="true">
                        <thead><tr><th data-sortable="true">Org ID</th><th data-sortable="true">Module</th><th data-sortable="true">Access Level</th><th data-sortable="true">Enabled</th></tr></thead>
                        <tbody>
                            <?php foreach ($entitlements as $ent) : ?>
                                <tr>
                                    <td><?= esc((string) $ent['organization_id']) ?></td>
                                    <td><?= esc($ent['module_key']) ?></td>
                                    <td><?= esc($ent['access_level']) ?></td>
                                    <td><span class="badge <?= $ent['is_enabled'] ? 'bg-success' : 'bg-secondary' ?>"><?= $ent['is_enabled'] ? 'Enabled' : 'Disabled' ?></span></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
            <?php endif; ?>
            <?php if ($active_section === 'a5') : ?>
                    <h3 class="mb-3">Platform Operators</h3>
                    <?= form_open('super_admin/save_platform_user', ['class' => 'row g-2 mb-3']) ?>
                        <div class="col-md-3"><input type="text" name="email" class="form-control" placeholder="Username / Email" required></div>
                        <div class="col-md-3"><input type="text" name="full_name" class="form-control" placeholder="Full Name" required></div>
                        <div class="col-md-2"><input type="password" name="password" class="form-control" placeholder="Password" required></div>
                        <div class="col-md-2">
                            <select name="role" class="form-select">
                                <option value="super_admin">Super Admin</option>
                                <option value="platform_admin">Platform Admin</option>
                                <option value="billing_officer">Billing Officer</option>
                                <option value="support_officer">Support Officer</option>
                                <option value="security_officer">Security Officer</option>
                            </select>
                        </div>
                        <div class="col-md-2"><button type="submit" class="btn btn-primary w-100">Add Operator</button></div>
                    <?= form_close() ?>
                    <table class="table table-striped table-bordered bg-white sa-table" data-toggle="table" data-search="true" data-pagination="true" data-show-columns="true">
                        <thead><tr><th data-sortable="true">ID</th><th data-sortable="true">Name</th><th>Username</th><th data-sortable="true">Role</th><th>Status</th></tr></thead>
                        <tbody>
                            <?php foreach ($platform_users as $pu) : ?>
                                <tr><td><?= esc((string) $pu['platform_user_id']) ?></td><td><?= esc($pu['full_name']) ?></td><td><?= esc($pu['email']) ?></td><td><?= esc($pu['role']) ?></td><td><?= esc($pu['status']) ?></td></tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
            <?php endif; ?>
            <?php if ($active_section === 'a6') : ?>
                    <h3 class="mb-3">Platform Invoices &amp; Revenue</h3>
                    <?= form_open('super_admin/create_invoice', ['class' => 'row g-2 mb-3']) ?>
                        <div class="col-md-5">
                            <select name="organization_id" class="form-select">
                                <?php foreach ($organizations as $org) : ?>
                                    <option value="<?= esc((string) $org['organization_id']) ?>"><?= esc($org['name']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-4"><input type="number" name="amount" class="form-control" step="0.01" min="0.01" placeholder="Amount ($)" required></div>
                        <div class="col-md-3"><button type="submit" class="btn btn-primary w-100">Issue Invoice</button></div>
                    <?= form_close() ?>
                    <table class="table table-striped table-bordered bg-white sa-table" data-toggle="table" data-search="true" data-pagination="true" data-show-columns="true">
                        <thead><tr><th data-sortable="true">ID</th><th>Org ID</th><th data-sortable="true">Amount</th><th data-sortable="true">Status</th><th>Issued</th><th>Action</th></tr></thead>
                        <tbody>
                            <?php foreach ($invoices as $inv) : ?>
                                <tr>
                                    <td><?= esc((string) $inv['invoice_id']) ?></td>
                                    <td><?= esc((string) $inv['organization_id']) ?></td>
                                    <td>$<?= esc(number_format((float) $inv['amount'], 2)) ?></td>
                                    <td><span class="badge bg-info"><?= esc($inv['status']) ?></span></td>
                                    <td><?= esc($inv['issued_at']) ?></td>
                                    <td>
                                        <?php if ($inv['status'] !== 'paid') : ?>
                                            <?= form_open('super_admin/mark_invoice_paid', ['class' => 'd-inline']) ?>
                                                <?= form_hidden('invoice_id', (string) $inv['invoice_id']) ?>
                                                <button type="submit" class="btn btn-sm btn-success">Mark Paid</button>
                                            <?= form_close() ?>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
            <?php endif; ?>
            <?php if ($active_section === 'a8') : ?>
                    <h3 class="mb-3">System Configuration</h3>
                    <?= form_open('super_admin/save_settings', ['class' => 'card card-body']) ?>
                        <div class="mb-3"><label class="form-label">Platform Name</label><input type="text" name="platform_name" class="form-control" value="<?= esc($settings['platform_name'] ?? 'Aza Group Business OS') ?>"></div>
                        <div class="mb-3"><label class="form-label">Default Currency</label><input type="text" name="default_currency" class="form-control" value="<?= esc($settings['default_currency'] ?? 'USD') ?>"></div>
                        <div class="mb-3"><label class="form-label">Default Timezone</label><input type="text" name="default_timezone" class="form-control" value="<?= esc($settings['default_timezone'] ?? 'UTC') ?>"></div>
                        <div class="mb-3"><label class="form-label">Support Email</label><input type="email" name="support_email" class="form-control" value="<?= esc($settings['support_email'] ?? '') ?>"></div>
                        <div class="mb-3">
                            <label class="form-label">Self-Service Company Registration</label>
                            <select name="allow_self_registration" class="form-select">
                                <option value="1" <?= ($settings['allow_self_registration'] ?? '1') === '1' ? 'selected' : '' ?>>Enabled (/register)</option>
                                <option value="0" <?= ($settings['allow_self_registration'] ?? '1') === '0' ? 'selected' : '' ?>>Disabled (Super Admin Only)</option>
                            </select>
                        </div>
                        <div class="mb-3"><label class="form-label">Default Trial Plan Code</label><input type="text" name="default_trial_plan" class="form-control" value="<?= esc($settings['default_trial_plan'] ?? 'trial') ?>"></div>
                        <button type="submit" class="btn btn-primary">Save Settings</button>
                    <?= form_close() ?>
            <?php endif; ?>
            <?php if ($active_section === 'a9') : ?>
                    <h3 class="mb-3">Open Platform Incidents: <?= esc((string) $open_incidents) ?></h3>
                    <?= form_open('super_admin/create_incident', ['class' => 'row g-2 mb-3']) ?>
                        <div class="col-md-5"><input type="text" name="title" class="form-control" placeholder="Incident title" required></div>
                        <div class="col-md-3">
                            <select name="severity" class="form-select">
                                <option value="low">Low</option>
                                <option value="medium" selected>Medium</option>
                                <option value="high">High</option>
                                <option value="critical">Critical</option>
                            </select>
                        </div>
                        <div class="col-md-2">
                            <select name="organization_id" class="form-select">
                                <option value="0">Platform-wide</option>
                                <?php foreach ($organizations as $org) : ?>
                                    <option value="<?= esc((string) $org['organization_id']) ?>"><?= esc($org['name']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-2"><button type="submit" class="btn btn-danger w-100">Log Incident</button></div>
                    <?= form_close() ?>
                    <table class="table table-striped table-bordered bg-white sa-table" data-toggle="table" data-search="true" data-pagination="true" data-show-columns="true">
                        <thead><tr><th data-sortable="true">ID</th><th data-sortable="true">Title</th><th data-sortable="true">Severity</th><th data-sortable="true">Status</th><th>Created</th><th>Action</th></tr></thead>
                        <tbody>
                            <?php foreach ($incidents as $inc) : ?>
                                <tr>
                                    <td><?= esc((string) $inc['incident_id']) ?></td>
                                    <td><?= esc($inc['title']) ?></td>
                                    <td><?= esc($inc['severity']) ?></td>
                                    <td><span class="badge bg-warning"><?= esc($inc['status']) ?></span></td>
                                    <td><?= esc($inc['created_at']) ?></td>
                                    <td>
                                        <?php if ($inc['status'] === 'open') : ?>
                                            <?= form_open('super_admin/resolve_incident', ['class' => 'd-inline']) ?>
                                                <?= form_hidden('incident_id', (string) $inc['incident_id']) ?>
                                                <button type="submit" class="btn btn-sm btn-success">Resolve</button>
                                            <?= form_close() ?>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
            <?php endif; ?>
            </main>
</div>
</body>
</html>
