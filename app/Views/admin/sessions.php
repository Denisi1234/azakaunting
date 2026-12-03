<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <base href="<?= base_url() ?>">
    <title>System Admin | Active Sessions</title>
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
        .sa-sidebar { width: 220px; flex-shrink: 0; background: #273746; color: #fff; }
        .sa-brand { padding: 18px 20px; font-size: 20px; font-weight: 600; border-bottom: 1px solid rgba(255,255,255,0.08); }
        .sa-nav { list-style: none; padding: 10px 0; margin: 0; }
        .sa-nav a { display: flex; align-items: center; gap: 12px; padding: 12px 20px; color: #ecf0f1; text-decoration: none; font-size: 14px; }
        .sa-nav a:hover { background: rgba(255,255,255,0.06); }
        .sa-nav a.active { background: #ffffff; color: #2c3e50; font-weight: 600; }
        .sa-main { flex: 1; padding: 24px; overflow-x: auto; }
    </style>
</head>
<body>
<div class="sa-topbar">
    <div><?= date('m/d/Y H:i:s') ?></div>
    <div class="fw-bold">SYSTEM ADMIN &mdash; ACTIVE SESSIONS</div>
    <div><?= esc($operator_name ?? 'Admin') ?> | <a href="<?= site_url('super_admin/logout') ?>">Logout</a></div>
</div>
<div class="sa-shell">
    <aside class="sa-sidebar">
        <div class="sa-brand">System Admin</div>
        <ul class="sa-nav">
            <li><a href="<?= site_url('admin') ?>"><span>&#128100;</span> <span>All Registered People</span></a></li>
            <li><a class="active" href="<?= site_url('admin/sessions') ?>"><span>&#128197;</span> <span>Active Login Sessions</span></a></li>
            <li><a href="<?= site_url('super_admin') ?>"><span>&#128203;</span> <span>Platform Dashboard</span></a></li>
        </ul>
    </aside>
    <main class="sa-main">
        <?php if (session()->getFlashdata('success')) : ?>
            <div class="alert alert-success"><?= esc(session()->getFlashdata('success')) ?></div>
        <?php endif; ?>
        <?php if (session()->getFlashdata('error')) : ?>
            <div class="alert alert-danger"><?= esc(session()->getFlashdata('error')) ?></div>
        <?php endif; ?>

        <div class="d-flex justify-content-between align-items-center mb-3">
            <h3 class="mb-0">Active Login Sessions (<?= esc((string) $total) ?>)</h3>
            <a href="<?= site_url('admin') ?>" class="btn btn-outline-secondary btn-sm">Back to People</a>
        </div>

        <?php if ($personId > 0) : ?>
            <div class="alert alert-info mb-3">Showing sessions for person ID <?= esc((string) $personId) ?>.</div>
        <?php endif; ?>

        <table class="table table-striped table-bordered bg-white" data-toggle="table" data-search="true" data-pagination="true" data-page-size="<?= esc((string) $limit) ?>" data-show-columns="true">
            <thead>
            <tr>
                <th data-field="session_row_id" data-sortable="true">Session ID</th>
                <th data-field="name" data-sortable="true">Person</th>
                <th data-field="username" data-sortable="true">Username</th>
                <th data-field="email" data-sortable="true">Email</th>
                <th data-field="account_type" data-sortable="true">Account Type</th>
                <th data-field="ip_address" data-sortable="true">IP Address</th>
                <th data-field="device_label">Device</th>
                <th data-field="last_active_at" data-sortable="true">Last Active</th>
                <th data-field="created_at" data-sortable="true">Created</th>
                <th>Action</th>
            </tr>
            </thead>
            <tbody>
            <?php foreach ($sessions as $s) : ?>
                <tr>
                    <td><?= esc((string) ($s['session_row_id'] ?? '')) ?></td>
                    <td><?= esc($s['first_name'] ?? '') . ' ' . esc($s['last_name'] ?? '') ?></td>
                    <td><?= esc($s['username'] ?? '-') ?></td>
                    <td><?= esc($s['email'] ?? '-') ?></td>
                    <td><?= esc($s['account_type'] ?? '-') ?></td>
                    <td><?= esc($s['ip_address'] ?? '-') ?></td>
                    <td><?= esc($s['device_label'] ?? '-') ?></td>
                    <td><?= esc($s['last_active_at'] ?? '-') ?></td>
                    <td><?= esc($s['created_at'] ?? '-') ?></td>
                    <td>
                        <form method="post" action="<?= site_url('admin/session/revoke/' . $s['session_row_id']) ?>" class="d-inline" onsubmit="return confirm('Revoke this session?');">
                            <?= csrf_field() ?>
                            <button type="submit" class="btn btn-sm btn-danger">Revoke</button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>

        <div class="d-flex justify-content-between align-items-center mt-3 text-muted small">
            <div>Showing <?= esc((string) (($page - 1) * $limit + 1)) ?>-<?= esc((string) min($page * $limit, $total)) ?> of <?= esc((string) $total) ?></div>
            <div>
                <?php for ($pg = 1; $pg <= $pages; $pg++) : ?>
                    <a href="<?= site_url('admin/sessions?page=' . $pg . '&limit=' . $limit . '&person_id=' . $personId) ?>" class="btn btn-sm btn-<?= $pg === $page ? 'primary' : 'outline-secondary' ?>"><?= esc((string) $pg) ?></a>
                <?php endfor; ?>
            </div>
        </div>
    </main>
</div>
</body>
</html>
