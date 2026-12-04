<?php if ($active_tab === 'general_ledger'): ?>
    <!-- Compact Single-Row Filter & Search Bar -->
    <div class="print_hide" style="display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:10px;background:#fff;border:1px solid #e5e7eb;border-radius:6px;padding:10px 14px;margin-bottom:14px;">
        <?= form_open('accounting/generalLedger', ['method' => 'get', 'style' => 'display:flex;align-items:center;gap:6px;flex-wrap:wrap;margin:0;']) ?>
            <select name="account_id" class="form-control input-sm" style="width:auto;max-width:240px;" title="Account">
                <option value="0">All Ledger Accounts</option>
                <?php foreach ($accounts as $acc): ?>
                    <option value="<?= (int) $acc['account_id'] ?>" <?= (int) $selected_account_id === (int) $acc['account_id'] ? 'selected' : '' ?>>
                        <?= esc($acc['account_code'] . ' - ' . $acc['account_name']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
            <?php if (! empty($cost_centres)): ?>
                <select name="cost_centre_id" class="form-control input-sm" style="width:auto;" title="Cost Centre">
                    <option value="0">All Cost Centres</option>
                    <?php foreach ($cost_centres as $cc): ?>
                        <option value="<?= (int) $cc['cost_centre_id'] ?>" <?= (int) $filter_cost_centre_id === (int) $cc['cost_centre_id'] ? 'selected' : '' ?>>
                            <?= esc($cc['code'] . ' - ' . $cc['name']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            <?php endif; ?>
            <input type="date" name="start_date" class="form-control input-sm" style="width:auto;" value="<?= esc($start_date) ?>" title="Start Date">
            <span class="text-muted" style="font-size:12px;">to</span>
            <input type="date" name="end_date" class="form-control input-sm" style="width:auto;" value="<?= esc($end_date) ?>" title="End Date">
            <button type="submit" class="btn btn-primary btn-sm">Apply</button>
        <?= form_close() ?>

        <input type="text" id="aza-gl-search" class="form-control input-sm" placeholder="Filter entries, accounts, memos..." style="width:230px;">
    </div>

    <!-- KPI Summary Strip -->
    <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(190px,1fr));gap:12px;margin-bottom:16px;">
        <div style="background:#fff;border:1px solid #e5e7eb;border-radius:6px;padding:12px 14px;">
            <div style="font-size:11px;text-transform:uppercase;letter-spacing:0.04em;color:#6b7280;">Opening Balance</div>
            <div style="font-size:18px;font-weight:700;color:#0284c7;margin-top:2px;"><?= to_currency($gl['opening_balance']) ?></div>
        </div>
        <div style="background:#fff;border:1px solid #e5e7eb;border-radius:6px;padding:12px 14px;">
            <div style="font-size:11px;text-transform:uppercase;letter-spacing:0.04em;color:#6b7280;">Period Total Debits</div>
            <div style="font-size:18px;font-weight:700;color:#111827;margin-top:2px;"><?= to_currency($gl['period_debit']) ?></div>
        </div>
        <div style="background:#fff;border:1px solid #e5e7eb;border-radius:6px;padding:12px 14px;">
            <div style="font-size:11px;text-transform:uppercase;letter-spacing:0.04em;color:#6b7280;">Period Total Credits</div>
            <div style="font-size:18px;font-weight:700;color:#111827;margin-top:2px;"><?= to_currency($gl['period_credit']) ?></div>
        </div>
        <div style="background:#fff;border:1px solid #e5e7eb;border-radius:6px;padding:12px 14px;">
            <div style="font-size:11px;text-transform:uppercase;letter-spacing:0.04em;color:#6b7280;">Closing Running Balance</div>
            <div style="font-size:18px;font-weight:700;color:#059669;margin-top:2px;"><?= to_currency($gl['closing_balance']) ?></div>
        </div>
    </div>

    <!-- Odoo Paper Sheet: General Ledger Detail -->
    <div class="aza-doc-sheet" style="padding:18px 24px;">
        <div style="display:flex;justify-content:space-between;align-items:baseline;flex-wrap:wrap;gap:8px;margin-bottom:14px;">
            <div>
                <div class="aza-doc-overline">General Ledger</div>
                <h2 style="margin:2px 0 0;font-size:18px;font-weight:700;color:#111827;">
                    <?= ! empty($gl['account']) ? esc($gl['account']['account_code'] . ' — ' . $gl['account']['account_name']) : 'All Ledger Accounts' ?>
                </h2>
            </div>
            <div class="text-muted" style="font-size:12px;">
                Period: <strong><?= esc($start_date) ?></strong> to <strong><?= esc($end_date) ?></strong>
                &middot; <strong><?= count($gl['entries'] ?? []) ?></strong> lines
            </div>
        </div>

        <div class="table-responsive">
            <table class="aza-lines-table" id="aza-gl-table">
                <thead>
                    <tr>
                        <th style="width:9%;">Date</th>
                        <th style="width:11%;">Entry #</th>
                        <th style="width:12%;">Source</th>
                        <th style="width:18%;">Account</th>
                        <th style="width:9%;">Cost Centre</th>
                        <th>Description / Memo</th>
                        <th style="width:10%;" class="text-right">Debit</th>
                        <th style="width:10%;" class="text-right">Credit</th>
                        <th style="width:11%;" class="text-right">Balance</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($gl['entries'])): ?>
                        <tr>
                            <td colspan="9" class="text-center text-muted" style="padding:28px 12px;">
                                No posted ledger lines match the selected criteria.
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($gl['entries'] as $row): ?>
                            <tr class="js-gl-row">
                                <td style="white-space:nowrap;"><?= esc($row['entry_date']) ?></td>
                                <td style="white-space:nowrap;"><strong><?= esc($row['entry_number']) ?></strong></td>
                                <td>
                                    <span class="aza-pill is-info"><?= esc(ucfirst((string) ($row['entry_type'] ?? 'manual'))) ?></span>
                                    <?php if (! empty($row['source_type'])): ?>
                                        <div class="text-muted" style="font-size:11px;margin-top:2px;"><?= esc($row['source_type'] . '#' . ($row['source_id'] ?? '')) ?></div>
                                    <?php endif; ?>
                                </td>
                                <td><?= esc($row['account_code'] . ' - ' . $row['account_name']) ?></td>
                                <td class="text-muted"><?= esc($row['cost_centre_code'] ?? '—') ?></td>
                                <td>
                                    <?= esc($row['description']) ?>
                                    <?php if (! empty($row['memo'])): ?>
                                        <div class="text-muted" style="font-size:11px;"><?= esc($row['memo']) ?></div>
                                    <?php endif; ?>
                                </td>
                                <td class="text-right"><?= to_currency($row['base_debit']) ?></td>
                                <td class="text-right"><?= to_currency($row['base_credit']) ?></td>
                                <td class="text-right"><strong><?= to_currency($row['running_balance']) ?></strong></td>
                            </tr>
                        <?php endforeach; ?>
                        <tr style="font-weight:700;background:#f0fdfa;border-top:2px solid #111827;">
                            <td colspan="6">Period Totals &amp; Closing Balance</td>
                            <td class="text-right"><?= to_currency($gl['period_debit']) ?></td>
                            <td class="text-right"><?= to_currency($gl['period_credit']) ?></td>
                            <td class="text-right"><?= to_currency($gl['closing_balance']) ?></td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <script>
    (function() {
        const inp = document.getElementById('aza-gl-search');
        if (!inp) return;
        inp.addEventListener('input', function() {
            const q = (inp.value || '').toLowerCase().trim();
            document.querySelectorAll('.js-gl-row').forEach(function(r) {
                r.style.display = (q === '' || (r.textContent || '').toLowerCase().includes(q)) ? '' : 'none';
            });
        });
    })();
    </script>

<?php elseif ($active_tab === 'periods'): ?>
    <?php
    $perTotal  = count($periods ?? []);
    $perOpen   = 0;
    $perClosed = 0;
    foreach ($periods ?? [] as $pRow) {
        if (($pRow['status'] ?? '') === 'open') {
            $perOpen++;
        } else {
            $perClosed++;
        }
    }
    ?>

    <!-- Single-Row Action & Search Bar -->
    <div class="print_hide" style="display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:10px;background:#fff;border:1px solid #e5e7eb;border-radius:6px;padding:10px 14px;margin-bottom:14px;">
        <div style="display:flex;align-items:center;gap:8px;flex-wrap:wrap;">
            <button type="button" class="btn btn-primary btn-sm" data-toggle="collapse" data-target="#aza-per-new-wrap" aria-expanded="false">
                + New Accounting Period
            </button>
            <input type="text" id="aza-per-search" class="form-control input-sm" placeholder="Filter periods by name or year..." style="width:240px;">
        </div>
        <div style="display:flex;align-items:center;gap:6px;">
            <span class="aza-pill is-success"><?= $perOpen ?> Open</span>
            <?php if ($perClosed > 0): ?>
                <span class="aza-pill is-danger"><?= $perClosed ?> Closed</span>
            <?php endif; ?>
        </div>
    </div>

    <!-- Collapsible Odoo Sheet: Create / Update Accounting Period -->
    <div id="aza-per-new-wrap" class="collapse print_hide" style="margin-bottom:16px;">
        <div class="aza-doc-sheet" style="padding:18px 24px;">
            <div class="aza-doc-overline">Fiscal Calendar</div>
            <h2 style="margin:2px 0 12px;font-size:18px;font-weight:700;color:#111827;">Create / Update Accounting Period</h2>
            <?= form_open('accounting/savePeriod') ?>
                <?= csrf_field() ?>
                <div class="aza-doc-fields">
                    <div class="aza-doc-field">
                        <label>Period Code</label>
                        <input name="period_code" class="form-control input-sm" required placeholder="2026-11" value="<?= esc(date('Y-m')) ?>">
                    </div>
                    <div class="aza-doc-field">
                        <label>Period Name</label>
                        <input name="name" class="form-control input-sm" required placeholder="e.g. FY2026 - November">
                    </div>
                    <div class="aza-doc-field">
                        <label>Fiscal Year</label>
                        <input type="number" name="fiscal_year" class="form-control input-sm" value="<?= esc(date('Y')) ?>" required>
                    </div>
                    <div class="aza-doc-field">
                        <label>Date Range</label>
                        <div style="display:flex;gap:6px;align-items:center;">
                            <input type="date" name="start_date" class="form-control input-sm" style="width:auto;" value="<?= esc(date('Y-m-01')) ?>" required>
                            <span class="text-muted" style="font-size:12px;">to</span>
                            <input type="date" name="end_date" class="form-control input-sm" style="width:auto;" value="<?= esc(date('Y-m-t')) ?>" required>
                        </div>
                    </div>
                </div>
                <div style="margin-top:12px;display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:8px;">
                    <label style="font-size:12px;font-weight:500;margin:0;">
                        <input type="checkbox" name="is_year_end" value="1"> Year-End Closing Period
                    </label>
                    <button type="submit" class="btn btn-primary btn-sm">Save Accounting Period</button>
                </div>
            <?= form_close() ?>
        </div>
    </div>

    <!-- Notebook Tabs: Fiscal Periods | Opening Balances -->
    <div class="aza-doc-sheet" style="padding:16px 20px;">
        <ul class="nav nav-tabs" role="tablist">
            <li role="presentation" class="active">
                <a href="#tab-per-list" aria-controls="tab-per-list" role="tab" data-toggle="tab">
                    Accounting Periods (<?= $perTotal ?>)
                </a>
            </li>
            <li role="presentation">
                <a href="#tab-per-opening" aria-controls="tab-per-opening" role="tab" data-toggle="tab">
                    Post Opening Balances
                </a>
            </li>
        </ul>

        <div class="tab-content" style="padding-top:14px;">
            <div role="tabpanel" class="tab-pane active" id="tab-per-list">
                <div class="table-responsive">
                    <table class="aza-lines-table">
                        <thead>
                            <tr>
                                <th>Period</th>
                                <th style="width:10%;">Year</th>
                                <th style="width:22%;">Range</th>
                                <th style="width:12%;">Status</th>
                                <th class="text-right">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($periods)): ?>
                                <tr><td colspan="5" class="text-center text-muted" style="padding:24px;">No fiscal periods configured yet.</td></tr>
                            <?php else: ?>
                                <?php foreach ($periods as $p): ?>
                                    <tr class="js-per-row">
                                        <td>
                                            <strong><?= esc($p['name'] ?? ($p['period_name'] ?? '')) ?></strong>
                                            <?php if (! empty($p['is_year_end'])): ?>
                                                <span class="aza-pill is-info" style="margin-left:6px;">Year-End</span>
                                            <?php endif; ?>
                                        </td>
                                        <td><?= esc($p['fiscal_year']) ?></td>
                                        <td><?= esc($p['start_date']) ?> to <?= esc($p['end_date']) ?></td>
                                        <td>
                                            <span class="aza-pill <?= $p['status'] === 'open' ? 'is-success' : 'is-danger' ?>">
                                                <?= esc(ucfirst((string) $p['status'])) ?>
                                            </span>
                                        </td>
                                        <td class="text-right">
                                            <?php if ($p['status'] === 'open'): ?>
                                                <?= form_open('accounting/closePeriod', ['style' => 'display:inline-flex;align-items:center;gap:8px;margin:0;']) ?>
                                                    <?= csrf_field() ?>
                                                    <input type="hidden" name="period_id" value="<?= (int) $p['period_id'] ?>">
                                                    <label class="small text-muted" style="margin:0;font-weight:500;">
                                                        <input type="checkbox" name="close_to_retained_earnings" value="1" <?= ! empty($p['is_year_end']) ? 'checked' : '' ?>> Post RE Close
                                                    </label>
                                                    <button type="submit" class="btn btn-default btn-xs">Close Period</button>
                                                <?= form_close() ?>
                                            <?php else: ?>
                                                <span class="text-muted" style="font-size:12px;">Closed <?= esc($p['closed_at'] ?? '') ?></span>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <div role="tabpanel" class="tab-pane" id="tab-per-opening">
                <?= form_open('accounting/postOpeningBalances') ?>
                    <?= csrf_field() ?>
                    <div style="display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:10px;margin-bottom:12px;">
                        <div class="text-muted" style="font-size:12px;">
                            Offsets are automatically balanced to <strong>3000 Retained Earnings / Opening Equity</strong>.
                        </div>
                        <div style="display:flex;align-items:center;gap:8px;">
                            <label style="font-size:12px;color:#4b5563;margin:0;">As of:</label>
                            <input type="date" name="as_of_date" class="form-control input-sm" style="width:auto;" value="<?= esc(date('Y-01-01')) ?>" required>
                            <button type="submit" class="btn btn-primary btn-sm">Post Opening Balances</button>
                        </div>
                    </div>
                    <div class="table-responsive">
                        <table class="aza-lines-table">
                            <thead>
                                <tr>
                                    <th style="width:12%;">Code</th>
                                    <th>Account</th>
                                    <th style="width:14%;">Type</th>
                                    <th style="width:18%;" class="text-right">Current Opening</th>
                                    <th style="width:20%;" class="text-right">New Opening Balance</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($accounts as $acc): ?>
                                    <?php if (in_array($acc['account_type'], ['asset', 'liability', 'equity'], true) && (string) $acc['account_code'] !== '3000'): ?>
                                        <tr>
                                            <td><strong><?= esc($acc['account_code']) ?></strong></td>
                                            <td><?= esc($acc['account_name']) ?></td>
                                            <td><span class="aza-pill"><?= esc(ucfirst($acc['account_type'])) ?></span></td>
                                            <td class="text-right"><?= to_currency($acc['opening_balance']) ?></td>
                                            <td>
                                                <input type="number" step="0.01" min="0" name="balances[<?= (int) $acc['account_id'] ?>]" class="form-control input-sm text-right" value="0">
                                            </td>
                                        </tr>
                                    <?php endif; ?>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?= form_close() ?>
            </div>
        </div>
    </div>

    <script>
    (function() {
        const inp = document.getElementById('aza-per-search');
        if (!inp) return;
        inp.addEventListener('input', function() {
            const q = (inp.value || '').toLowerCase().trim();
            document.querySelectorAll('.js-per-row').forEach(function(r) {
                r.style.display = (q === '' || (r.textContent || '').toLowerCase().includes(q)) ? '' : 'none';
            });
        });
    })();
    </script>
<?php endif; ?>
