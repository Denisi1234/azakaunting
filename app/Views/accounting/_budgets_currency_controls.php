<?php if ($active_tab === 'budgets'): ?>
    <?php
    $bdgAllocated = 0.0;
    $bdgSpent     = 0.0;
    $bdgRemaining = 0.0;
    foreach ($budgets ?? [] as $bRow) {
        $bdgAllocated += (float) ($bRow['total_allocated'] ?? 0);
        $bdgSpent     += (float) ($bRow['total_spent'] ?? 0);
        $bdgRemaining += (float) ($bRow['remaining'] ?? 0);
    }
    ?>

    <!-- Single-Row Action & Filter Bar -->
    <div class="print_hide" style="display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:10px;background:#fff;border:1px solid #e5e7eb;border-radius:6px;padding:10px 14px;margin-bottom:14px;">
        <div style="display:flex;align-items:center;gap:8px;flex-wrap:wrap;">
            <button type="button" class="btn btn-primary btn-sm" data-toggle="collapse" data-target="#aza-bdg-new-wrap" aria-expanded="false">
                + New Budget
            </button>
            <button type="button" class="btn btn-default btn-sm" data-toggle="collapse" data-target="#aza-cc-new-wrap" aria-expanded="false">
                + Cost Centre
            </button>
            <input type="text" id="aza-bdg-search" class="form-control input-sm" placeholder="Filter budgets or cost centres..." style="width:220px;">
        </div>

        <?= form_open('accounting/budgets', ['method' => 'get', 'style' => 'display:flex;align-items:center;gap:6px;flex-wrap:wrap;margin:0;']) ?>
            <span style="font-size:12px;font-weight:600;color:#4b5563;">Period:</span>
            <input type="date" name="start_date" class="form-control input-sm" style="width:auto;" value="<?= esc($start_date) ?>">
            <span class="text-muted" style="font-size:12px;">to</span>
            <input type="date" name="end_date" class="form-control input-sm" style="width:auto;" value="<?= esc($end_date) ?>">
            <button type="submit" class="btn btn-default btn-sm">Apply</button>
        <?= form_close() ?>
    </div>

    <!-- KPI Summary Strip -->
    <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(190px,1fr));gap:12px;margin-bottom:16px;">
        <div style="background:#fff;border:1px solid #e5e7eb;border-radius:6px;padding:12px 14px;">
            <div style="font-size:11px;text-transform:uppercase;letter-spacing:0.04em;color:#6b7280;">Total Allocated</div>
            <div style="font-size:18px;font-weight:700;color:#111827;margin-top:2px;"><?= to_currency($bdgAllocated) ?></div>
        </div>
        <div style="background:#fff;border:1px solid #e5e7eb;border-radius:6px;padding:12px 14px;">
            <div style="font-size:11px;text-transform:uppercase;letter-spacing:0.04em;color:#6b7280;">Actual Spent</div>
            <div style="font-size:18px;font-weight:700;color:#dc2626;margin-top:2px;"><?= to_currency($bdgSpent) ?></div>
        </div>
        <div style="background:#fff;border:1px solid #e5e7eb;border-radius:6px;padding:12px 14px;">
            <div style="font-size:11px;text-transform:uppercase;letter-spacing:0.04em;color:#6b7280;">Remaining Budget</div>
            <div style="font-size:18px;font-weight:700;color:#059669;margin-top:2px;"><?= to_currency($bdgRemaining) ?></div>
        </div>
        <div style="background:#fff;border:1px solid #e5e7eb;border-radius:6px;padding:12px 14px;">
            <div style="font-size:11px;text-transform:uppercase;letter-spacing:0.04em;color:#6b7280;">Cost Centres</div>
            <div style="font-size:18px;font-weight:700;color:#0284c7;margin-top:2px;"><?= count($cost_centres ?? []) ?></div>
        </div>
    </div>

    <!-- Collapsible Odoo Sheet: Create Operating Budget -->
    <div id="aza-bdg-new-wrap" class="collapse print_hide" style="margin-bottom:16px;">
        <div class="aza-doc-sheet" style="padding:18px 24px;">
            <div class="aza-doc-overline">Budgeting</div>
            <h2 style="margin:2px 0 12px;font-size:18px;font-weight:700;color:#111827;">Create Operating Budget</h2>
            <?= form_open('accounting/saveBudget') ?>
                <?= csrf_field() ?>
                <div class="aza-doc-fields">
                    <div class="aza-doc-field">
                        <label>Budget Code &amp; Fiscal Year *</label>
                        <div style="display:flex;gap:6px;">
                            <input name="budget_code" class="form-control input-sm" required placeholder="BDG-2026">
                            <input type="number" name="fiscal_year" class="form-control input-sm" style="width:100px;" value="<?= esc(date('Y')) ?>" required>
                        </div>
                    </div>
                    <div class="aza-doc-field">
                        <label>Budget Title *</label>
                        <input name="name" class="form-control input-sm" required placeholder="Budget Title">
                    </div>
                    <div class="aza-doc-field">
                        <label>Department &amp; Cost Centre</label>
                        <div style="display:flex;gap:6px;">
                            <select name="department_id" class="form-control input-sm">
                                <option value="">All Departments</option>
                                <?php foreach ($departments as $d): ?>
                                    <option value="<?= (int) $d['department_id'] ?>"><?= esc($d['name']) ?></option>
                                <?php endforeach; ?>
                            </select>
                            <select name="cost_centre_id" class="form-control input-sm">
                                <option value="">All Cost Centres</option>
                                <?php foreach ($cost_centres as $cc): ?>
                                    <option value="<?= (int) $cc['cost_centre_id'] ?>"><?= esc($cc['code'] . ' - ' . $cc['name']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>
                    <div class="aza-doc-field">
                        <label>Expense Account</label>
                        <select name="account_id" class="form-control input-sm">
                            <option value="">All Expense Accounts</option>
                            <?php foreach ($accounts as $acc): ?>
                                <?php if ($acc['account_type'] === 'expense'): ?>
                                    <option value="<?= (int) $acc['account_id'] ?>"><?= esc($acc['account_code'] . ' - ' . $acc['account_name']) ?></option>
                                <?php endif; ?>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="aza-doc-field">
                        <label>Period Range</label>
                        <div style="display:flex;gap:6px;align-items:center;">
                            <input type="date" name="start_date" class="form-control input-sm" style="width:auto;" value="<?= esc(date('Y-01-01')) ?>">
                            <span class="text-muted" style="font-size:12px;">to</span>
                            <input type="date" name="end_date" class="form-control input-sm" style="width:auto;" value="<?= esc(date('Y-12-31')) ?>">
                        </div>
                    </div>
                    <div class="aza-doc-field">
                        <label>Allocated Amount *</label>
                        <input type="number" step="0.01" min="0.01" name="allocated_amount" class="form-control input-sm" required placeholder="0.00">
                    </div>
                </div>
                <div style="margin-top:12px;display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:8px;">
                    <label style="font-size:12px;font-weight:500;margin:0;">
                        <input type="checkbox" name="block_overrun" value="1" checked> Block Overrun Enforcement
                    </label>
                    <button type="submit" class="btn btn-primary btn-sm">Approve &amp; Activate Budget</button>
                </div>
            <?= form_close() ?>
        </div>
    </div>

    <!-- Collapsible Odoo Sheet: Create Cost Centre -->
    <div id="aza-cc-new-wrap" class="collapse print_hide" style="margin-bottom:16px;">
        <div class="aza-doc-sheet" style="padding:18px 24px;">
            <div class="aza-doc-overline">Budgeting</div>
            <h2 style="margin:2px 0 12px;font-size:18px;font-weight:700;color:#111827;">Create Cost Centre</h2>
            <?= form_open('accounting/saveCostCentre') ?>
                <?= csrf_field() ?>
                <div class="aza-doc-fields">
                    <div class="aza-doc-field">
                        <label>Code *</label>
                        <input name="code" class="form-control input-sm" required placeholder="e.g. CC-OPS">
                    </div>
                    <div class="aza-doc-field">
                        <label>Cost Centre Name *</label>
                        <input name="name" class="form-control input-sm" required placeholder="Cost Centre Name">
                    </div>
                    <div class="aza-doc-field">
                        <label>Department Link</label>
                        <select name="department_id" class="form-control input-sm">
                            <option value="">No Department Link</option>
                            <?php foreach ($departments as $d): ?>
                                <option value="<?= (int) $d['department_id'] ?>"><?= esc($d['name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="aza-doc-field">
                        <label>Description</label>
                        <input name="description" class="form-control input-sm" placeholder="Optional description">
                    </div>
                </div>
                <div style="margin-top:14px;display:flex;justify-content:flex-end;">
                    <button type="submit" class="btn btn-primary btn-sm">Save Cost Centre</button>
                </div>
            <?= form_close() ?>
        </div>
    </div>

    <!-- Notebook Tabs: Active Budgets | Cost Centres | Departmental Spend -->
    <div class="aza-doc-sheet" style="padding:18px 24px;">
        <ul class="nav nav-tabs" role="tablist">
            <li role="presentation" class="active">
                <a href="#tab-bdg-active" aria-controls="tab-bdg-active" role="tab" data-toggle="tab">
                    Active Budgets (<?= count($budgets ?? []) ?>)
                </a>
            </li>
            <li role="presentation">
                <a href="#tab-bdg-cc" aria-controls="tab-bdg-cc" role="tab" data-toggle="tab">
                    Cost Centres (<?= count($cost_centres ?? []) ?>)
                </a>
            </li>
            <li role="presentation">
                <a href="#tab-bdg-dept" aria-controls="tab-bdg-dept" role="tab" data-toggle="tab">
                    Departmental Expenditure
                </a>
            </li>
        </ul>

        <div class="tab-content" style="padding-top:14px;">
            <div role="tabpanel" class="tab-pane active" id="tab-bdg-active">
                <div class="table-responsive">
                    <table class="aza-lines-table">
                        <thead>
                            <tr>
                                <th>Code</th>
                                <th>Budget Name</th>
                                <th>FY</th>
                                <th>Department / Cost Centre</th>
                                <th class="text-right">Allocated</th>
                                <th class="text-right">Committed</th>
                                <th class="text-right">Actual Spent</th>
                                <th class="text-right">Remaining</th>
                                <th class="text-right">Utilization</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($budgets)): ?>
                                <tr><td colspan="9" class="text-center text-muted" style="padding:24px;">No budgets configured yet.</td></tr>
                            <?php else: ?>
                                <?php foreach ($budgets as $b): ?>
                                    <?php $pct = (float) $b['total_allocated'] > 0 ? round((((float) $b['total_spent'] + (float) $b['total_committed']) / (float) $b['total_allocated']) * 100, 1) : 0; ?>
                                    <tr class="js-bdg-row" style="<?= $pct >= 100 ? 'background:#fef2f2;' : '' ?>">
                                        <td><strong><?= esc($b['budget_code']) ?></strong></td>
                                        <td><?= esc($b['name']) ?></td>
                                        <td><?= esc($b['fiscal_year']) ?></td>
                                        <td class="text-muted"><?= esc(($b['department_name'] ?: 'All Depts') . ' / ' . ($b['cost_centre_code'] ?: 'All CC')) ?></td>
                                        <td class="text-right"><?= to_currency($b['total_allocated']) ?></td>
                                        <td class="text-right"><?= to_currency($b['total_committed']) ?></td>
                                        <td class="text-right"><?= to_currency($b['total_spent']) ?></td>
                                        <td class="text-right"><strong><?= to_currency($b['remaining']) ?></strong></td>
                                        <td class="text-right">
                                            <span class="aza-pill <?= $pct >= 100 ? 'is-danger' : ($pct >= 80 ? 'is-warning' : 'is-success') ?>">
                                                <?= esc((string) $pct) ?>%
                                            </span>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <div role="tabpanel" class="tab-pane" id="tab-bdg-cc">
                <div class="table-responsive">
                    <table class="aza-lines-table">
                        <thead><tr><th>Code</th><th>Name</th><th>Department</th></tr></thead>
                        <tbody>
                            <?php if (empty($cost_centres)): ?>
                                <tr><td colspan="3" class="text-center text-muted" style="padding:24px;">No cost centres defined.</td></tr>
                            <?php else: ?>
                                <?php foreach ($cost_centres as $cc): ?>
                                    <tr class="js-bdg-row">
                                        <td><strong><?= esc($cc['code']) ?></strong></td>
                                        <td><?= esc($cc['name']) ?></td>
                                        <td class="text-muted"><?= esc($cc['department_name'] ?? '—') ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <div role="tabpanel" class="tab-pane" id="tab-bdg-dept">
                <div class="table-responsive">
                    <table class="aza-lines-table">
                        <thead><tr><th>Department</th><th class="text-right">Recorded Expenses</th><th class="text-right">GL Expense Postings</th></tr></thead>
                        <tbody>
                            <?php if (empty($dept_spend)): ?>
                                <tr><td colspan="3" class="text-center text-muted" style="padding:24px;">No departmental expenditure recorded for <?= esc($start_date) ?> to <?= esc($end_date) ?>.</td></tr>
                            <?php else: ?>
                                <?php foreach ($dept_spend as $ds): ?>
                                    <tr class="js-bdg-row">
                                        <td><strong><?= esc($ds['department_name']) ?></strong></td>
                                        <td class="text-right"><?= to_currency($ds['expense_total']) ?></td>
                                        <td class="text-right"><strong><?= to_currency($ds['gl_expenditure']) ?></strong></td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <script>
    (function() {
        const inp = document.getElementById('aza-bdg-search');
        if (!inp) return;
        inp.addEventListener('input', function() {
            const q = (inp.value || '').toLowerCase().trim();
            document.querySelectorAll('.js-bdg-row').forEach(function(r) {
                r.style.display = (q === '' || (r.textContent || '').toLowerCase().includes(q)) ? '' : 'none';
            });
        });
    })();
    </script>

<?php elseif ($active_tab === 'multi_currency'): ?>
    <!-- Single-Row Action & Search Bar -->
    <div class="print_hide" style="display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:10px;background:#fff;border:1px solid #e5e7eb;border-radius:6px;padding:10px 14px;margin-bottom:14px;">
        <div style="display:flex;align-items:center;gap:8px;flex-wrap:wrap;">
            <button type="button" class="btn btn-primary btn-sm" data-toggle="collapse" data-target="#aza-mc-rate-wrap" aria-expanded="false">
                + Add / Update Rate
            </button>
            <button type="button" class="btn btn-default btn-sm" data-toggle="collapse" data-target="#aza-mc-reval-wrap" aria-expanded="false">
                FX Revaluation
            </button>
            <input type="text" id="aza-mc-search" class="form-control input-sm" placeholder="Filter currencies..." style="width:220px;">
        </div>
        <span class="aza-pill is-info"><?= count($currencies ?? []) ?> Currencies</span>
    </div>

    <!-- Collapsible Odoo Sheet: Add / Update Currency Rate -->
    <div id="aza-mc-rate-wrap" class="collapse print_hide" style="margin-bottom:16px;">
        <div class="aza-doc-sheet" style="padding:18px 24px;">
            <div class="aza-doc-overline">Multi-Currency</div>
            <h2 style="margin:2px 0 12px;font-size:18px;font-weight:700;color:#111827;">Add / Update Currency Exchange Rate</h2>
            <?= form_open('accounting/saveCurrencyRate') ?>
                <?= csrf_field() ?>
                <div class="aza-doc-fields">
                    <div class="aza-doc-field">
                        <label>Currency Code *</label>
                        <input name="code" maxlength="3" class="form-control input-sm" required placeholder="e.g. EUR">
                    </div>
                    <div class="aza-doc-field">
                        <label>Currency Name</label>
                        <input name="name" class="form-control input-sm" placeholder="e.g. Euro">
                    </div>
                    <div class="aza-doc-field">
                        <label>Symbol</label>
                        <input name="symbol" maxlength="5" class="form-control input-sm" placeholder="e.g. €">
                    </div>
                    <div class="aza-doc-field">
                        <label>Exchange Rate to Base *</label>
                        <input type="number" step="0.000001" min="0.000001" name="exchange_rate" class="form-control input-sm" required placeholder="1.000000">
                    </div>
                </div>
                <div style="margin-top:14px;display:flex;justify-content:flex-end;">
                    <button type="submit" class="btn btn-primary btn-sm">Save Rate</button>
                </div>
            <?= form_close() ?>
        </div>
    </div>

    <!-- Collapsible Odoo Sheet: FX Revaluation -->
    <div id="aza-mc-reval-wrap" class="collapse print_hide" style="margin-bottom:16px;">
        <div class="aza-doc-sheet" style="padding:18px 24px;">
            <div class="aza-doc-overline">Multi-Currency</div>
            <h2 style="margin:2px 0 6px;font-size:18px;font-weight:700;color:#111827;">Run FX Revaluation</h2>
            <p class="text-muted small" style="margin:0 0 12px;">Posts unrealized FX gain/loss General Ledger journal entries as of the selected date.</p>
            <?= form_open('accounting/runFxRevaluation', ['style' => 'display:flex;align-items:center;gap:8px;flex-wrap:wrap;margin:0;']) ?>
                <?= csrf_field() ?>
                <label style="font-size:12px;color:#4b5563;margin:0;">As of Date:</label>
                <input type="date" name="as_of_date" class="form-control input-sm" style="width:auto;" value="<?= esc(date('Y-m-d')) ?>" required>
                <button type="submit" class="btn btn-primary btn-sm">Run FX Revaluation</button>
            <?= form_close() ?>
        </div>
    </div>

    <!-- Odoo Paper Sheet: Configured Currencies -->
    <div class="aza-doc-sheet" style="padding:18px 24px;">
        <div class="table-responsive">
            <table class="aza-lines-table">
                <thead>
                    <tr>
                        <th>Code</th>
                        <th>Currency</th>
                        <th>Symbol</th>
                        <th class="text-right">Exchange Rate</th>
                        <th>Base Currency</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($currencies)): ?>
                        <tr><td colspan="5" class="text-center text-muted" style="padding:24px;">No currencies configured yet.</td></tr>
                    <?php else: ?>
                        <?php foreach ($currencies as $c): ?>
                            <tr class="js-mc-row">
                                <td><strong><?= esc($c['currency_code']) ?></strong></td>
                                <td><?= esc($c['currency_name']) ?></td>
                                <td><?= esc($c['currency_symbol']) ?></td>
                                <td class="text-right"><?= esc($c['exchange_rate']) ?></td>
                                <td><?= ! empty($c['is_default']) ? '<span class="aza-pill is-success">Base</span>' : '—' ?></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <script>
    (function() {
        const inp = document.getElementById('aza-mc-search');
        if (!inp) return;
        inp.addEventListener('input', function() {
            const q = (inp.value || '').toLowerCase().trim();
            document.querySelectorAll('.js-mc-row').forEach(function(r) {
                r.style.display = (q === '' || (r.textContent || '').toLowerCase().includes(q)) ? '' : 'none';
            });
        });
    })();
    </script>

<?php elseif ($active_tab === 'controls'): ?>
    <?php
    $pendingAuthCount = 0;
    foreach ($authorizations ?? [] as $aRow) {
        if (($aRow['status'] ?? '') === 'pending_approval') {
            $pendingAuthCount++;
        }
    }
    ?>

    <!-- Single-Row Action & Search Bar -->
    <div class="print_hide" style="display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:10px;background:#fff;border:1px solid #e5e7eb;border-radius:6px;padding:10px 14px;margin-bottom:14px;">
        <div style="display:flex;align-items:center;gap:8px;flex-wrap:wrap;">
            <button type="button" class="btn btn-primary btn-sm" data-toggle="collapse" data-target="#aza-ctrl-auth-wrap" aria-expanded="false">
                + Request Authorization
            </button>
            <button type="button" class="btn btn-default btn-sm" data-toggle="collapse" data-target="#aza-ctrl-policy-wrap" aria-expanded="false">
                + Spending Policy
            </button>
            <input type="text" id="aza-ctrl-search" class="form-control input-sm" placeholder="Filter authorizations, policies, or audit log..." style="width:260px;">
        </div>
        <div style="display:flex;align-items:center;gap:6px;">
            <?php if ($pendingAuthCount > 0): ?>
                <span class="aza-pill is-warning"><?= $pendingAuthCount ?> Pending</span>
            <?php endif; ?>
            <span class="aza-pill is-info"><?= count($policies ?? []) ?> Policies</span>
        </div>
    </div>

    <!-- Collapsible Odoo Sheet: Request Payment Authorization -->
    <div id="aza-ctrl-auth-wrap" class="collapse print_hide" style="margin-bottom:16px;">
        <div class="aza-doc-sheet" style="padding:18px 24px;">
            <div class="aza-doc-overline">Maker-Checker Dual Control</div>
            <h2 style="margin:2px 0 12px;font-size:18px;font-weight:700;color:#111827;">Request Payment Authorization</h2>
            <?= form_open('accounting/requestPaymentAuthorization') ?>
                <?= csrf_field() ?>
                <div class="aza-doc-fields">
                    <div class="aza-doc-field">
                        <label>Cash / Bank Account</label>
                        <select name="cash_account_id" class="form-control input-sm">
                            <?php foreach ($cash_accounts as $ca): ?>
                                <option value="<?= (int) $ca['cash_account_id'] ?>"><?= esc($ca['account_name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="aza-doc-field">
                        <label>Department</label>
                        <select name="department_id" class="form-control input-sm">
                            <option value="">No Department</option>
                            <?php foreach ($departments as $d): ?>
                                <option value="<?= (int) $d['department_id'] ?>"><?= esc($d['name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="aza-doc-field">
                        <label>Amount &amp; Payment Method *</label>
                        <div style="display:flex;gap:6px;">
                            <input type="number" step="0.01" min="0.01" name="amount" class="form-control input-sm" required placeholder="0.00">
                            <input name="payment_method" class="form-control input-sm" value="Bank Transfer" placeholder="Method">
                        </div>
                    </div>
                    <div class="aza-doc-field">
                        <label>Business Justification *</label>
                        <input name="description" class="form-control input-sm" required placeholder="Payment description / justification">
                    </div>
                </div>
                <div style="margin-top:14px;display:flex;justify-content:flex-end;">
                    <button type="submit" class="btn btn-primary btn-sm">Submit Authorization Request</button>
                </div>
            <?= form_close() ?>
        </div>
    </div>

    <!-- Collapsible Odoo Sheet: Configure Spending Limit Policy -->
    <div id="aza-ctrl-policy-wrap" class="collapse print_hide" style="margin-bottom:16px;">
        <div class="aza-doc-sheet" style="padding:18px 24px;">
            <div class="aza-doc-overline">Internal Controls</div>
            <h2 style="margin:2px 0 12px;font-size:18px;font-weight:700;color:#111827;">Configure Spending Limit Policy</h2>
            <?= form_open('accounting/saveSpendingLimit') ?>
                <?= csrf_field() ?>
                <div class="aza-doc-fields">
                    <div class="aza-doc-field">
                        <label>Policy Name *</label>
                        <input name="name" class="form-control input-sm" required placeholder="e.g. Ops Expense Control">
                    </div>
                    <div class="aza-doc-field">
                        <label>Transaction Scope</label>
                        <select name="transaction_type" class="form-control input-sm">
                            <option value="all">All Financial Transactions</option>
                            <option value="expense">Expenses</option>
                            <option value="ap_payment">Supplier AP Payments</option>
                            <option value="petty_cash">Petty Cash</option>
                        </select>
                    </div>
                    <div class="aza-doc-field">
                        <label>Department Scope</label>
                        <select name="department_id" class="form-control input-sm">
                            <option value="">Organization-wide</option>
                            <?php foreach ($departments as $d): ?>
                                <option value="<?= (int) $d['department_id'] ?>"><?= esc($d['name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="aza-doc-field">
                        <label>Single Txn Limit &amp; Approval Threshold *</label>
                        <div style="display:flex;gap:6px;">
                            <input type="number" step="0.01" min="0.01" name="single_txn_limit" class="form-control input-sm" required placeholder="Single Limit">
                            <input type="number" step="0.01" min="0" name="requires_approval_above" class="form-control input-sm" placeholder="Auth Above">
                        </div>
                    </div>
                </div>
                <div style="margin-top:14px;display:flex;justify-content:flex-end;">
                    <button type="submit" class="btn btn-primary btn-sm">Save Spending Policy</button>
                </div>
            <?= form_close() ?>
        </div>
    </div>

    <!-- Notebook Tabs: Authorization Queue | Spending Policies | Audit Trail -->
    <div class="aza-doc-sheet" style="padding:18px 24px;">
        <ul class="nav nav-tabs" role="tablist">
            <li role="presentation" class="active">
                <a href="#tab-ctrl-auths" aria-controls="tab-ctrl-auths" role="tab" data-toggle="tab">
                    Payment Authorizations (<?= count($authorizations ?? []) ?>)
                </a>
            </li>
            <li role="presentation">
                <a href="#tab-ctrl-policies" aria-controls="tab-ctrl-policies" role="tab" data-toggle="tab">
                    Spending Policies (<?= count($policies ?? []) ?>)
                </a>
            </li>
            <li role="presentation">
                <a href="#tab-ctrl-audit" aria-controls="tab-ctrl-audit" role="tab" data-toggle="tab">
                    Financial Audit Trail (<?= count($audit_logs ?? []) ?>)
                </a>
            </li>
        </ul>

        <div class="tab-content" style="padding-top:14px;">
            <div role="tabpanel" class="tab-pane active" id="tab-ctrl-auths">
                <div class="table-responsive">
                    <table class="aza-lines-table">
                        <thead>
                            <tr>
                                <th>Auth #</th>
                                <th>Source</th>
                                <th>Description</th>
                                <th class="text-right">Amount</th>
                                <th>Budget / Limit Check</th>
                                <th>Status</th>
                                <th class="text-right print_hide">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($authorizations)): ?>
                                <tr><td colspan="7" class="text-center text-muted" style="padding:24px;">No payment authorization requests.</td></tr>
                            <?php else: ?>
                                <?php foreach ($authorizations as $a): ?>
                                    <?php
                                    $st      = (string) ($a['status'] ?? '');
                                    $pillCls = $st === 'executed' ? 'is-success' : ($st === 'approved' ? 'is-info' : ($st === 'rejected' ? 'is-danger' : 'is-warning'));
                                    ?>
                                    <tr class="js-ctrl-row">
                                        <td><strong><?= esc($a['auth_number']) ?></strong></td>
                                        <td><span class="aza-pill"><?= esc($a['source_type']) ?></span></td>
                                        <td><?= esc($a['description']) ?></td>
                                        <td class="text-right"><strong><?= to_currency($a['amount']) ?></strong></td>
                                        <td class="small text-muted">
                                            <?= esc($a['budget_check_note'] ?? '') ?>
                                            <?php if (! empty($a['limit_check_note'])): ?>
                                                <div><?= esc($a['limit_check_note']) ?></div>
                                            <?php endif; ?>
                                        </td>
                                        <td><span class="aza-pill <?= esc($pillCls) ?>"><?= esc(ucwords(str_replace('_', ' ', $st))) ?></span></td>
                                        <td class="text-right print_hide" style="white-space:nowrap;">
                                            <?php if ($st === 'pending_approval'): ?>
                                                <?= form_open('accounting/decidePaymentAuthorization/' . (int) $a['authorization_id'], ['style' => 'display:inline;margin:0;']) ?>
                                                    <?= csrf_field() ?>
                                                    <input type="hidden" name="decision" value="approved">
                                                    <button type="submit" class="btn btn-primary btn-xs">Approve</button>
                                                <?= form_close() ?>
                                                <?= form_open('accounting/decidePaymentAuthorization/' . (int) $a['authorization_id'], ['style' => 'display:inline;margin:0;']) ?>
                                                    <?= csrf_field() ?>
                                                    <input type="hidden" name="decision" value="rejected">
                                                    <button type="submit" class="btn btn-default btn-xs text-danger">Reject</button>
                                                <?= form_close() ?>
                                            <?php elseif ($st === 'approved'): ?>
                                                <?= form_open('accounting/executePaymentAuthorization/' . (int) $a['authorization_id'], ['style' => 'display:inline;margin:0;']) ?>
                                                    <?= csrf_field() ?>
                                                    <button type="submit" class="btn btn-primary btn-xs">Execute &amp; Post GL</button>
                                                <?= form_close() ?>
                                            <?php elseif (! empty($a['journal_entry_id'])): ?>
                                                <span class="text-muted small">JE #<?= (int) $a['journal_entry_id'] ?></span>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <div role="tabpanel" class="tab-pane" id="tab-ctrl-policies">
                <div class="table-responsive">
                    <table class="aza-lines-table">
                        <thead><tr><th>Policy</th><th>Scope</th><th class="text-right">Single Limit</th><th class="text-right">Auth Above</th></tr></thead>
                        <tbody>
                            <?php if (empty($policies)): ?>
                                <tr><td colspan="4" class="text-center text-muted" style="padding:24px;">No spending limit policies configured.</td></tr>
                            <?php else: ?>
                                <?php foreach ($policies as $pol): ?>
                                    <tr class="js-ctrl-row">
                                        <td><strong><?= esc($pol['name']) ?></strong></td>
                                        <td><span class="aza-pill is-info"><?= esc(ucwords(str_replace('_', ' ', (string) $pol['transaction_type']))) ?></span></td>
                                        <td class="text-right"><?= to_currency($pol['single_txn_limit']) ?></td>
                                        <td class="text-right"><?= to_currency($pol['requires_approval_above']) ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <div role="tabpanel" class="tab-pane" id="tab-ctrl-audit">
                <div class="table-responsive">
                    <table class="aza-lines-table">
                        <thead><tr><th>Timestamp</th><th>Actor</th><th>Action</th><th>Entity</th><th>Details</th></tr></thead>
                        <tbody>
                            <?php if (empty($audit_logs)): ?>
                                <tr><td colspan="5" class="text-center text-muted" style="padding:24px;">No financial control events recorded yet.</td></tr>
                            <?php else: ?>
                                <?php foreach ($audit_logs as $log): ?>
                                    <tr class="js-ctrl-row">
                                        <td style="white-space:nowrap;"><?= esc($log['created_at'] ?? '') ?></td>
                                        <td><?= esc(trim(($log['first_name'] ?? '') . ' ' . ($log['last_name'] ?? '')) ?: 'System') ?></td>
                                        <td><span class="aza-pill is-info"><?= esc($log['action'] ?? '') ?></span></td>
                                        <td><code><?= esc(($log['entity_type'] ?? '') . '#' . ($log['entity_id'] ?? '')) ?></code></td>
                                        <td class="small text-muted"><?= esc($log['after_json'] ?? '—') ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <script>
    (function() {
        const inp = document.getElementById('aza-ctrl-search');
        if (!inp) return;
        inp.addEventListener('input', function() {
            const q = (inp.value || '').toLowerCase().trim();
            document.querySelectorAll('.js-ctrl-row').forEach(function(r) {
                r.style.display = (q === '' || (r.textContent || '').toLowerCase().includes(q)) ? '' : 'none';
            });
        });
    })();
    </script>
<?php endif; ?>
