<?php if ($active_tab === 'account_groups'): ?>
    <!-- Single-Row Action & Search Bar -->
    <div class="print_hide" style="display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:10px;background:#fff;border:1px solid #e5e7eb;border-radius:6px;padding:10px 14px;margin-bottom:14px;">
        <div style="display:flex;align-items:center;gap:8px;flex-wrap:wrap;">
            <button type="button" class="btn btn-primary btn-sm" data-toggle="collapse" data-target="#aza-ag-new-wrap" aria-expanded="false">
                + New Account Group
            </button>
            <input type="text" id="aza-ag-search" class="form-control input-sm" placeholder="Filter classes or groups..." style="width:240px;">
        </div>
        <span class="aza-pill is-info"><?= count($account_groups ?? []) ?> Groups</span>
    </div>

    <!-- Collapsible Odoo Sheet: Add Account Class & Group -->
    <div id="aza-ag-new-wrap" class="collapse print_hide" style="margin-bottom:16px;">
        <div class="aza-doc-sheet" style="padding:18px 24px;">
            <div class="aza-doc-overline">Configuration</div>
            <h2 style="margin:2px 0 12px;font-size:18px;font-weight:700;color:#111827;">Add Account Class &amp; Group</h2>
            <?= form_open('accounting/saveAccountGroup') ?>
                <?= csrf_field() ?>
                <div class="aza-doc-fields">
                    <div class="aza-doc-field">
                        <label>Account Type *</label>
                        <select name="account_type" class="form-control input-sm" required>
                            <option value="asset">Asset</option>
                            <option value="liability">Liability</option>
                            <option value="equity">Equity</option>
                            <option value="revenue">Revenue</option>
                            <option value="expense">Expense</option>
                        </select>
                    </div>
                    <div class="aza-doc-field">
                        <label>Code Prefix</label>
                        <input type="text" name="code_prefix" class="form-control input-sm" placeholder="e.g. 1100">
                    </div>
                    <div class="aza-doc-field">
                        <label>Class Name *</label>
                        <input type="text" name="class_name" class="form-control input-sm" placeholder="e.g. Current Assets, Operating Expenses" required>
                    </div>
                    <div class="aza-doc-field">
                        <label>Group Name *</label>
                        <input type="text" name="group_name" class="form-control input-sm" placeholder="e.g. Cash & Bank, Receivables, Utilities" required>
                    </div>
                </div>
                <div style="margin-top:10px;">
                    <label style="font-size:12px;font-weight:600;color:#4b5563;">Description</label>
                    <input type="text" name="description" class="form-control input-sm" placeholder="Optional description">
                </div>
                <div style="margin-top:14px;display:flex;justify-content:flex-end;">
                    <button type="submit" class="btn btn-primary btn-sm">Save Group</button>
                </div>
            <?= form_close() ?>
        </div>
    </div>

    <!-- Odoo Paper Sheet: Account Groups Table -->
    <div class="aza-doc-sheet" style="padding:18px 24px;">
        <div class="table-responsive">
            <table class="aza-lines-table">
                <thead>
                    <tr>
                        <th>Account Type</th>
                        <th>Class</th>
                        <th>Group Name</th>
                        <th>Code Prefix</th>
                        <th>Description</th>
                        <th>Status</th>
                        <th class="text-right print_hide">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($account_groups)): ?>
                        <tr><td colspan="7" class="text-center text-muted" style="padding:24px;">No account groups configured yet.</td></tr>
                    <?php else: ?>
                        <?php foreach ($account_groups as $grp): ?>
                            <tr class="js-ag-row">
                                <td><span class="aza-pill is-info"><?= esc(ucfirst((string) $grp['account_type'])) ?></span></td>
                                <td><strong><?= esc($grp['class_name']) ?></strong></td>
                                <td><?= esc($grp['group_name']) ?></td>
                                <td><code><?= esc($grp['code_prefix'] ?: '—') ?></code></td>
                                <td class="text-muted"><?= esc($grp['description'] ?: '—') ?></td>
                                <td>
                                    <span class="aza-pill <?= (int) $grp['is_active'] === 1 ? 'is-success' : '' ?>">
                                        <?= (int) $grp['is_active'] === 1 ? 'Active' : 'Inactive' ?>
                                    </span>
                                </td>
                                <td class="text-right print_hide">
                                    <?= form_open('accounting/deleteAccountGroup', ['style' => 'display:inline;margin:0;']) ?>
                                        <?= csrf_field() ?>
                                        <?= form_hidden('group_id', (string) $grp['group_id']) ?>
                                        <button type="submit" class="btn btn-default btn-xs text-danger" onclick="return confirm('Delete this account group?');">Delete</button>
                                    <?= form_close() ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <script>
    (function() {
        const inp = document.getElementById('aza-ag-search');
        if (!inp) return;
        inp.addEventListener('input', function() {
            const q = (inp.value || '').toLowerCase().trim();
            document.querySelectorAll('.js-ag-row').forEach(function(r) {
                r.style.display = (q === '' || (r.textContent || '').toLowerCase().includes(q)) ? '' : 'none';
            });
        });
    })();
    </script>

<?php elseif ($active_tab === 'accounting_settings'): ?>
    <div class="aza-doc-sheet" style="padding:18px 24px;">
        <div style="margin-bottom:14px;">
            <div class="aza-doc-overline">Configuration</div>
            <h2 style="margin:2px 0 0;font-size:18px;font-weight:700;color:#111827;">Default GL Account Mapping</h2>
            <p class="text-muted small" style="margin:4px 0 0;">Map each operational resource to its default General Ledger account for automated double-entry postings.</p>
        </div>

        <div class="table-responsive">
            <table class="aza-lines-table">
                <thead>
                    <tr>
                        <th style="width:28%;">Resource</th>
                        <th style="width:32%;">Default GL Account</th>
                        <th style="width:30%;">Optional / Secondary Account</th>
                        <th style="width:10%;" class="text-right">Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($resource_settings as $rs): ?>
                        <?php $formId = 'res_set_' . $rs['setting_id']; ?>
                        <tr>
                            <td>
                                <strong><?= esc($rs['resource_label']) ?></strong>
                                <div class="small text-muted"><code><?= esc($rs['resource_key']) ?></code></div>
                            </td>
                            <td>
                                <?= form_open('accounting/saveAccountingSetting', ['id' => $formId, 'style' => 'margin:0;']) ?>
                                    <?= form_hidden('setting_id', (string) $rs['setting_id']) ?>
                                    <select name="default_account_id" class="form-control input-sm">
                                        <option value="0">-- Not Mapped --</option>
                                        <?php foreach ($coa_accounts as $acc): ?>
                                            <option value="<?= (int) $acc['account_id'] ?>" <?= (int) ($rs['default_account_id'] ?? 0) === (int) $acc['account_id'] ? 'selected' : '' ?>>
                                                <?= esc($acc['account_code'] . ' - ' . $acc['account_name']) ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                <?= form_close() ?>
                            </td>
                            <td>
                                <select name="optional_account_id" form="<?= esc($formId) ?>" class="form-control input-sm">
                                    <option value="0">-- None --</option>
                                    <?php foreach ($coa_accounts as $acc): ?>
                                        <option value="<?= (int) $acc['account_id'] ?>" <?= (int) ($rs['optional_account_id'] ?? 0) === (int) $acc['account_id'] ? 'selected' : '' ?>>
                                            <?= esc($acc['account_code'] . ' - ' . $acc['account_name']) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </td>
                            <td class="text-right">
                                <button type="submit" form="<?= esc($formId) ?>" class="btn btn-primary btn-xs">Save</button>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>

<?php elseif ($active_tab === 'renewal_alerts'): ?>
    <?php
    $todayTs     = strtotime(date('Y-m-d'));
    $expiringCnt = 0;
    foreach ($renewal_alerts ?? [] as $alRow) {
        if (($alRow['status'] ?? 'active') !== 'renewed') {
            $dLeft = (int) round((strtotime((string) $alRow['expiry_date']) - $todayTs) / 86400);
            if ($dLeft <= (int) ($alRow['alert_days_before'] ?? 30)) {
                $expiringCnt++;
            }
        }
    }
    ?>

    <!-- Single-Row Action & Search Bar -->
    <div class="print_hide" style="display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:10px;background:#fff;border:1px solid #e5e7eb;border-radius:6px;padding:10px 14px;margin-bottom:14px;">
        <div style="display:flex;align-items:center;gap:8px;flex-wrap:wrap;">
            <button type="button" class="btn btn-primary btn-sm" data-toggle="collapse" data-target="#aza-ra-new-wrap" aria-expanded="false">
                + New Renewal Alert
            </button>
            <input type="text" id="aza-ra-search" class="form-control input-sm" placeholder="Filter alerts by title, account, or notes..." style="width:260px;">
        </div>
        <div style="display:flex;align-items:center;gap:6px;">
            <span class="aza-pill is-info"><?= count($renewal_alerts ?? []) ?> Alerts</span>
            <?php if ($expiringCnt > 0): ?>
                <span class="aza-pill is-warning"><?= $expiringCnt ?> Due / Expired</span>
            <?php endif; ?>
        </div>
    </div>

    <!-- Collapsible Odoo Sheet: Add Account Renewal Alert -->
    <div id="aza-ra-new-wrap" class="collapse print_hide" style="margin-bottom:16px;">
        <div class="aza-doc-sheet" style="padding:18px 24px;">
            <div class="aza-doc-overline">Configuration</div>
            <h2 style="margin:2px 0 12px;font-size:18px;font-weight:700;color:#111827;">Add Account Renewal Alert</h2>
            <?= form_open('accounting/saveRenewalAlert') ?>
                <?= csrf_field() ?>
                <div class="aza-doc-fields">
                    <div class="aza-doc-field">
                        <label>GL Account *</label>
                        <select name="account_id" class="form-control input-sm" required>
                            <?php foreach ($coa_accounts as $acc): ?>
                                <option value="<?= (int) $acc['account_id'] ?>"><?= esc($acc['account_code'] . ' - ' . $acc['account_name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="aza-doc-field">
                        <label>Renewal / License / Contract Title *</label>
                        <input type="text" name="renewal_title" class="form-control input-sm" placeholder="e.g. Annual Business License / Insurance Policy" required>
                    </div>
                    <div class="aza-doc-field">
                        <label>Expiry Date &amp; Alert Days Before *</label>
                        <div style="display:flex;gap:6px;">
                            <input type="date" name="expiry_date" class="form-control input-sm" style="width:auto;" required>
                            <input type="number" name="alert_days_before" class="form-control input-sm" min="1" value="30" style="width:100px;" title="Days before expiry">
                        </div>
                    </div>
                    <div class="aza-doc-field">
                        <label>Notes</label>
                        <input type="text" name="notes" class="form-control input-sm" placeholder="Optional notes">
                    </div>
                </div>
                <div style="margin-top:14px;display:flex;justify-content:flex-end;">
                    <button type="submit" class="btn btn-primary btn-sm">Save Alert</button>
                </div>
            <?= form_close() ?>
        </div>
    </div>

    <!-- Odoo Paper Sheet: Renewal Alerts Table -->
    <div class="aza-doc-sheet" style="padding:18px 24px;">
        <div class="table-responsive">
            <table class="aza-lines-table">
                <thead>
                    <tr>
                        <th>Account</th>
                        <th>Renewal / Contract Title</th>
                        <th>Expiry Date</th>
                        <th class="text-right">Days Left</th>
                        <th>Alert State</th>
                        <th>Notes</th>
                        <th class="text-right print_hide">Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($renewal_alerts)): ?>
                        <tr><td colspan="7" class="text-center text-muted" style="padding:24px;">No renewal alerts configured yet.</td></tr>
                    <?php else: ?>
                        <?php foreach ($renewal_alerts as $al): ?>
                            <?php
                            $daysLeft = (int) round((strtotime((string) $al['expiry_date']) - $todayTs) / 86400);
                            $isDone   = ($al['status'] ?? 'active') === 'renewed';
                            $pillCls  = $isDone ? '' : ($daysLeft < 0 ? 'is-danger' : ($daysLeft <= (int) $al['alert_days_before'] ? 'is-warning' : 'is-success'));
                            $stateLbl = $isDone ? 'Renewed' : ($daysLeft < 0 ? 'Expired' : ($daysLeft <= (int) $al['alert_days_before'] ? 'Expiring Soon' : 'Active'));
                            ?>
                            <tr class="js-ra-row">
                                <td><code><?= esc($al['account_code'] ?? '') ?></code> <?= esc($al['account_name'] ?? '') ?></td>
                                <td><strong><?= esc($al['renewal_title']) ?></strong></td>
                                <td><?= esc($al['expiry_date']) ?></td>
                                <td class="text-right"><?= $isDone ? '—' : esc((string) $daysLeft) ?></td>
                                <td><span class="aza-pill <?= esc($pillCls) ?>"><?= esc($stateLbl) ?></span></td>
                                <td class="text-muted"><?= esc($al['notes'] ?: '—') ?></td>
                                <td class="text-right print_hide">
                                    <?php if (! $isDone): ?>
                                        <?= form_open('accounting/markRenewalDone', ['style' => 'display:inline;margin:0;']) ?>
                                            <?= csrf_field() ?>
                                            <?= form_hidden('alert_id', (string) $al['alert_id']) ?>
                                            <button type="submit" class="btn btn-primary btn-xs">Mark Renewed</button>
                                        <?= form_close() ?>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <script>
    (function() {
        const inp = document.getElementById('aza-ra-search');
        if (!inp) return;
        inp.addEventListener('input', function() {
            const q = (inp.value || '').toLowerCase().trim();
            document.querySelectorAll('.js-ra-row').forEach(function(r) {
                r.style.display = (q === '' || (r.textContent || '').toLowerCase().includes(q)) ? '' : 'none';
            });
        });
    })();
    </script>

<?php elseif ($active_tab === 'journal_types'): ?>
    <!-- Single-Row Action & Search Bar -->
    <div class="print_hide" style="display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:10px;background:#fff;border:1px solid #e5e7eb;border-radius:6px;padding:10px 14px;margin-bottom:14px;">
        <div style="display:flex;align-items:center;gap:8px;flex-wrap:wrap;">
            <button type="button" class="btn btn-primary btn-sm" data-toggle="collapse" data-target="#aza-jt-new-wrap" aria-expanded="false">
                + New Journal Type
            </button>
            <input type="text" id="aza-jt-search" class="form-control input-sm" placeholder="Filter journal types..." style="width:240px;">
        </div>
        <span class="aza-pill is-info"><?= count($journal_types ?? []) ?> Types</span>
    </div>

    <!-- Collapsible Odoo Sheet: Add Journal Transaction Type -->
    <div id="aza-jt-new-wrap" class="collapse print_hide" style="margin-bottom:16px;">
        <div class="aza-doc-sheet" style="padding:18px 24px;">
            <div class="aza-doc-overline">Configuration</div>
            <h2 style="margin:2px 0 12px;font-size:18px;font-weight:700;color:#111827;">Add Journal Transaction Type</h2>
            <?= form_open('accounting/saveJournalType') ?>
                <?= csrf_field() ?>
                <div class="aza-doc-fields">
                    <div class="aza-doc-field">
                        <label>Type Code *</label>
                        <input type="text" name="type_code" class="form-control input-sm" placeholder="e.g. SALES_INV" required>
                    </div>
                    <div class="aza-doc-field">
                        <label>Type Name *</label>
                        <input type="text" name="type_name" class="form-control input-sm" placeholder="e.g. Sales Invoice Posting" required>
                    </div>
                    <div class="aza-doc-field">
                        <label>Default Debit Account</label>
                        <select name="default_debit_account_id" class="form-control input-sm">
                            <option value="0">-- None --</option>
                            <?php foreach ($coa_accounts as $acc): ?>
                                <option value="<?= (int) $acc['account_id'] ?>"><?= esc($acc['account_code'] . ' - ' . $acc['account_name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="aza-doc-field">
                        <label>Default Credit Account</label>
                        <select name="default_credit_account_id" class="form-control input-sm">
                            <option value="0">-- None --</option>
                            <?php foreach ($coa_accounts as $acc): ?>
                                <option value="<?= (int) $acc['account_id'] ?>"><?= esc($acc['account_code'] . ' - ' . $acc['account_name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
                <div style="margin-top:10px;">
                    <label style="font-size:12px;font-weight:600;color:#4b5563;">Description</label>
                    <input type="text" name="description" class="form-control input-sm" placeholder="Optional description">
                </div>
                <div style="margin-top:14px;display:flex;justify-content:flex-end;">
                    <button type="submit" class="btn btn-primary btn-sm">Save Transaction Type</button>
                </div>
            <?= form_close() ?>
        </div>
    </div>

    <!-- Odoo Paper Sheet: Journal Types Table -->
    <div class="aza-doc-sheet" style="padding:18px 24px;">
        <div class="table-responsive">
            <table class="aza-lines-table">
                <thead>
                    <tr>
                        <th>Code</th>
                        <th>Transaction Type</th>
                        <th>Default Debit Account</th>
                        <th>Default Credit Account</th>
                        <th>Description</th>
                        <th class="text-right print_hide">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($journal_types)): ?>
                        <tr><td colspan="6" class="text-center text-muted" style="padding:24px;">No journal transaction types configured yet.</td></tr>
                    <?php else: ?>
                        <?php foreach ($journal_types as $jt): ?>
                            <tr class="js-jt-row">
                                <td><code><?= esc($jt['type_code']) ?></code></td>
                                <td><strong><?= esc($jt['type_name']) ?></strong></td>
                                <td><?= ! empty($jt['debit_code']) ? esc($jt['debit_code'] . ' - ' . $jt['debit_name']) : '—' ?></td>
                                <td><?= ! empty($jt['credit_code']) ? esc($jt['credit_code'] . ' - ' . $jt['credit_name']) : '—' ?></td>
                                <td class="text-muted"><?= esc($jt['description'] ?: '—') ?></td>
                                <td class="text-right print_hide">
                                    <?= form_open('accounting/deleteJournalType', ['style' => 'display:inline;margin:0;']) ?>
                                        <?= csrf_field() ?>
                                        <?= form_hidden('type_id', (string) $jt['type_id']) ?>
                                        <button type="submit" class="btn btn-default btn-xs text-danger" onclick="return confirm('Delete this journal type?');">Delete</button>
                                    <?= form_close() ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <script>
    (function() {
        const inp = document.getElementById('aza-jt-search');
        if (!inp) return;
        inp.addEventListener('input', function() {
            const q = (inp.value || '').toLowerCase().trim();
            document.querySelectorAll('.js-jt-row').forEach(function(r) {
                r.style.display = (q === '' || (r.textContent || '').toLowerCase().includes(q)) ? '' : 'none';
            });
        });
    })();
    </script>
<?php endif; ?>
