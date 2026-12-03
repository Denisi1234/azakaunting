<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <base href="<?= base_url() ?>">
    <title>System Admin | People &amp; Logins</title>
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link rel="shortcut icon" type="image/x-icon" href="images/favicon.ico">
    <link rel="stylesheet" href="resources/bootswatch5/flatly/bootstrap.min.css">
    <link rel="stylesheet" href="resources/css/bootstrap-table-9415887f7f.css">
    <script src="resources/jquery-2c872dbe60.min.js"></script>
    <script src="resources/js/bootstrap-894d79839f.js"></script>
    <script src="resources/js/bootstrap-table-d4bc308c7c.js"></script>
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
        .badge-pill { font-size: 0.85rem; }
    </style>
</head>
<body>
<div class="sa-topbar">
    <div><?= date('m/d/Y H:i:s') ?></div>
    <div class="fw-bold">SYSTEM ADMIN &mdash; PEOPLE &amp; LOGINS</div>
    <div><?= esc($operator_name ?? 'Admin') ?> | <a href="<?= site_url('super_admin/logout') ?>">Logout</a></div>
</div>
<div class="sa-shell">
    <aside class="sa-sidebar">
        <div class="sa-brand">System Admin</div>
        <ul class="sa-nav">
            <li><a class="active" href="<?= site_url('admin') ?>"><span>&#128100;</span> <span>All Registered People</span></a></li>
            <li><a href="<?= site_url('admin/sessions') ?>"><span>&#128197;</span> <span>Active Login Sessions</span></a></li>
            <li><a href="<?= site_url('admin') ?>#broadcast"><span>&#128222;</span> <span>Send Broadcast SMS</span></a></li>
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
            <h3 class="mb-0">Registered People with Login Accounts (<?= esc((string) $total) ?>)</h3>
            <a href="<?= site_url('super_admin') ?>" class="btn btn-outline-secondary btn-sm">Platform Dashboard</a>
        </div>

        <div class="card mb-4">
            <div class="card-body">
                <form method="get" action="<?= site_url('admin') ?>" class="row g-2 align-items-end">
                    <div class="col-md-3"><input type="search" name="search" class="form-control" placeholder="Search name, email, phone, username" value="<?= esc($search) ?>"></div>
                    <div class="col-md-2">
                        <select name="status" class="form-select">
                            <option value="">All statuses</option>
                            <?php foreach ($statuses as $s) : ?>
                                <option value="<?= esc($s['status']) ?>" <?= $status === $s['status'] ? 'selected' : '' ?>><?= esc($s['status']) ?> (<?= esc((string) $s['cnt']) ?>)</option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-2"><select name="limit" class="form-select"><option value="25">25/page</option><option value="50">50/page</option><option value="100">100/page</option></select></div>
                    <div class="col-md-2"><button type="submit" class="btn btn-primary w-100">Filter</button></div>
                    <div class="col-md-1"><a href="<?= site_url('admin') ?>" class="btn btn-outline-secondary w-100">Clear</a></div>
                    <input type="hidden" name="person_id" value="<?= esc((string) $personId) ?>">
                </form>
            </div>
        </div>

        <div class="card mb-4" id="broadcast">
            <div class="card-header bg-warning text-dark">
                Send Broadcast SMS (SwalaSMS)
            </div>
            <div class="card-body">
                <form method="post" action="<?= site_url('admin/send-broadcast') ?>" class="row g-2" id="broadcastForm">
                    <?= csrf_field() ?>
                    <div class="col-md-8">
                        <textarea name="message" id="broadcastMessage" class="form-control" rows="3" placeholder="Type your message..."></textarea>
                        <div class="form-text">SwalaSMS will send this message to all selected people/accounts above.</div>
                    </div>
                    <div class="col-md-4">
                        <input type="text" name="manual_phone" id="manualPhone" class="form-control" placeholder="Or type a phone number (e.g. 0624105850)">
                        <div class="form-text">Send to a single number directly instead of table selection.</div>
                    </div>
                    <div class="col-md-4 d-flex align-items-end">
                        <button type="submit" class="btn btn-warning w-100" id="broadcastBtn">Send Broadcast</button>
                    </div>
                    <input type="hidden" name="person_ids" id="broadcastPersonIds">
                </form>
            </div>
        </div>

        <table class="table table-striped table-bordered bg-white" data-toggle="table" data-search="true" data-pagination="true" data-page-size="<?= esc((string) $limit) ?>" data-show-columns="true" data-unique-id="person_id">
            <thead>
            <tr>
                <th data-checkbox="true"></th>
                <th data-field="person_id" data-sortable="true">ID</th>
                <th data-field="name" data-sortable="true">Name</th>
                <th data-field="email" data-sortable="true">Email</th>
                <th data-field="phone" data-sortable="true">Phone</th>
                <th data-field="username" data-sortable="true">Username</th>
                <th data-field="account_type" data-sortable="true">Account Type</th>
                <th data-field="account_status" data-sortable="true">Status</th>
                <th data-field="last_login" data-sortable="true">Last Login</th>
                <th data-field="account_created" data-sortable="true">Account Created</th>
                <th>Sessions</th>
            </tr>
            </thead>
            <tbody>
            <?php foreach ($people as $p) : ?>
                <tr>
                    <td><?= esc((string) ($p['person_id'] ?? '')) ?></td>
                    <td><?= esc($p['first_name'] ?? '') . ' ' . esc($p['last_name'] ?? '') ?></td>
                    <td><?= esc($p['email'] ?? '') ?></td>
                    <td><?= esc($p['phone_number'] ?? '-') ?></td>
                    <td><?= esc($p['username'] ?? '-') ?></td>
                    <td><?= esc($p['account_type'] ?? '-') ?></td>
                    <td><span class="badge badge-pill <?= $p['account_status'] === 'active' ? 'bg-success' : 'bg-secondary' ?>"><?= esc($p['account_status'] ?? '-') ?></span></td>
                    <td><?= esc($p['last_login_at'] ?? '-') ?></td>
                    <td><?= esc($p['account_created_at'] ?? '-') ?></td>
                    <td>
                        <a href="<?= site_url('admin/sessions?person_id=' . $p['person_id']) ?>" class="btn btn-sm btn-outline-primary">View</a>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>

        <div class="d-flex justify-content-between align-items-center mt-3 text-muted small">
            <div>Showing <?= esc((string) (($page - 1) * $limit + 1)) ?>-<?= esc((string) min($page * $limit, $total)) ?> of <?= esc((string) $total) ?></div>
            <div>
                <?php for ($pg = 1; $pg <= $pages; $pg++) : ?>
                    <a href="<?= site_url('admin?page=' . $pg . '&search=' . urlencode($search) . '&status=' . urlencode($status) . '&limit=' . $limit . '&person_id=' . $personId) ?>" class="btn btn-sm btn-<?= $pg === $page ? 'primary' : 'outline-secondary' ?>"><?= esc((string) $pg) ?></a>
                <?php endfor; ?>
            </div>
        </div>
    </main>
</div>

<script>
    const table   = $('table');
    const form    = $('#broadcastForm');
    const idsField = $('#broadcastPersonIds');
    const btn     = $('#broadcastBtn');

    function collectSelectedIds() {
        const selections = table.bootstrapTable('getSelections');
        idsField.val(JSON.stringify(selections.map(function (row) { return row.person_id; })));
    }

    table.on('check.bs.table uncheck.bs.table check-all.bs.table uncheck-all.bs.table', collectSelectedIds);

    form.on('submit', function () {
        const ids = JSON.parse(idsField.val() || '[]');
        const manualPhone = $('#manualPhone').val().trim();
        if (ids.length === 0 && manualPhone === '') {
            alert('Select at least one person from the table, or type a phone number.');
            return false;
        }
        const original = btn.html();
        btn.prop('disabled', true).html('<span class="spinner-border spinner-border-sm" role="status"></span> Sending...');
        setTimeout(function () { btn.prop('disabled', false).html(original); }, 5000);
    });
</script>
</body>
</html>
