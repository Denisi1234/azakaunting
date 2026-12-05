<?php
$directoryUrl = site_url('super_admin/section/a7');
$pageUrl = static fn (int $page): string => $directoryUrl . '?' . http_build_query([
    'tenant_id' => $directory['organizationId'],
    'q'         => $directory['query'],
    'page'      => $page,
]);
?>
<h3 class="mb-3">Tenant users</h3>
<form method="get" action="<?= esc($directoryUrl, 'attr') ?>" class="card card-body mb-3">
    <div class="row g-2 align-items-end">
        <div class="col-sm-5">
            <label for="tenant-users-query" class="form-label">Name or phone number</label>
            <input id="tenant-users-query" type="search" name="q" class="form-control" value="<?= esc($directory['query'], 'attr') ?>">
        </div>
        <div class="col-sm-5">
            <label for="tenant-users-organization" class="form-label">Organization</label>
            <select id="tenant-users-organization" name="tenant_id" class="form-select">
                <option value="0">All organizations</option>
                <?php foreach ($organizations as $organization) : ?>
                    <option value="<?= (int) $organization['organization_id'] ?>" <?= (int) $organization['organization_id'] === $directory['organizationId'] ? 'selected' : '' ?>>
                        <?= esc($organization['name']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-sm-2"><button type="submit" class="btn btn-primary w-100">Search</button></div>
    </div>
</form>
<div class="table-responsive">
    <table class="table table-striped table-bordered sa-table bg-white">
        <thead><tr><th>Name</th><th>Organization</th><th>Phone number</th><th>Action</th></tr></thead>
        <tbody>
            <?php foreach ($directory['people'] as $person) : ?>
                <tr>
                    <td><?= esc(trim($person['first_name'] . ' ' . $person['last_name'])) ?></td>
                    <td><a href="<?= esc(site_url('super_admin/section/a2?tenant_id=' . (int) $person['organization_id']), 'attr') ?>"><?= esc($person['name']) ?></a></td>
                    <td><?= esc($person['phone_number'] ?: 'Missing phone') ?></td>
                    <td>
                        <?= view('super_admin/delete_account', [
                            'action' => 'super_admin/delete_tenant_user',
                            'identifiers' => [
                                'organization_id' => (int) $person['organization_id'],
                                'person_id'       => (int) $person['person_id'],
                            ],
                            'description' => 'This removes the user’s login, sessions and personal profile. Business records keep an anonymous reference.',
                        ]) ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            <?php if ($directory['total'] === 0) : ?>
                <tr><td colspan="4" class="text-center text-muted py-4">No tenant users match this search.</td></tr>
            <?php endif; ?>
        </tbody>
    </table>
</div>
<?php if ($directory['pages'] > 1) : ?>
    <nav class="d-flex align-items-center gap-3" aria-label="Tenant user pages">
        <?php if ($directory['page'] > 1) : ?>
            <a class="btn btn-outline-primary btn-sm" href="<?= esc($pageUrl($directory['page'] - 1), 'attr') ?>">Previous</a>
        <?php endif; ?>
        <span>Page <?= (int) $directory['page'] ?> of <?= (int) $directory['pages'] ?></span>
        <?php if ($directory['page'] < $directory['pages']) : ?>
            <a class="btn btn-outline-primary btn-sm" href="<?= esc($pageUrl($directory['page'] + 1), 'attr') ?>">Next</a>
        <?php endif; ?>
    </nav>
<?php endif; ?>
