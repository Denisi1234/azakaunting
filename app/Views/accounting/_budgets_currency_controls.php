<?php if ($active_tab === 'budgets'): ?>
    <div id="toolbar" class="print_hide" style="margin-bottom: 15px;">
        <?= form_open('accounting/budgets', ['method' => 'get', 'class' => 'form-inline']) ?>
            <label>Expenditure From:&nbsp;</label>
            <input type="date" name="start_date" class="form-control input-sm" value="<?= esc($start_date) ?>">
            <label>&nbsp;To:&nbsp;</label>
            <input type="date" name="end_date" class="form-control input-sm" value="<?= esc($end_date) ?>">
            <button type="submit" class="btn btn-primary btn-sm">Filter</button>
        <?= form_close() ?>
    </div>

    <div class="row">
        <div class="col-md-5">
            <div class="panel panel-default">
                <div class="panel-heading"><strong>Create Cost Centre</strong></div>
                <div class="panel-body">
                    <?= form_open('accounting/saveCostCentre') ?>
                        <?= csrf_field() ?>
                        <div class="row" style="margin-bottom:8px;">
                            <div class="col-sm-4"><input name="code" class="form-control input-sm" required placeholder="Code (e.g. CC-OPS)"></div>
                            <div class="col-sm-8"><input name="name" class="form-control input-sm" required placeholder="Cost Centre Name"></div>
                        </div>
                        <div class="row" style="margin-bottom:8px;">
                            <div class="col-sm-6">
                                <select name="department_id" class="form-control input-sm">
                                    <option value="">No Department Link</option>
                                    <?php foreach ($departments as $d): ?>
                                        <option value="<?= (int) $d['department_id'] ?>"><?= esc($d['name']) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-sm-6"><input name="description" class="form-control input-sm" placeholder="Description"></div>
                        </div>
                        <button type="submit" class="btn btn-primary btn-sm">Save Cost Centre</button>
                    <?= form_close() ?>
                </div>
            </div>
        </div>

        <div class="col-md-7">
            <div class="panel panel-default">
                <div class="panel-heading"><strong>Create Operating Budget (with Overrun Enforcement)</strong></div>
                <div class="panel-body">
                    <?= form_open('accounting/saveBudget') ?>
                        <?= csrf_field() ?>
                        <div class="row" style="margin-bottom:8px;">
                            <div class="col-sm-3"><input name="budget_code" class="form-control input-sm" required placeholder="Code (BDG-2026)"></div>
                            <div class="col-sm-6"><input name="name" class="form-control input-sm" required placeholder="Budget Title"></div>
                            <div class="col-sm-3"><input type="number" name="fiscal_year" class="form-control input-sm" value="<?= esc(date('Y')) ?>" required></div>
                        </div>
                        <div class="row" style="margin-bottom:8px;">
                            <div class="col-sm-4">
                                <select name="department_id" class="form-control input-sm">
                                    <option value="">All Departments</option>
                                    <?php foreach ($departments as $d): ?>
                                        <option value="<?= (int) $d['department_id'] ?>"><?= esc($d['name']) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-sm-4">
                                <select name="cost_centre_id" class="form-control input-sm">
                                    <option value="">All Cost Centres</option>
                                    <?php foreach ($cost_centres as $cc): ?>
                                        <option value="<?= (int) $cc['cost_centre_id'] ?>"><?= esc($cc['code'] . ' - ' . $cc['name']) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-sm-4">
                                <select name="account_id" class="form-control input-sm">
                                    <option value="">All Expense Accounts</option>
                                    <?php foreach ($accounts as $acc): ?>
                                        <?php if ($acc['account_type'] === 'expense'): ?>
                                            <option value="<?= (int) $acc['account_id'] ?>"><?= esc($acc['account_code'] . ' - ' . $acc['account_name']) ?></option>
                                        <?php endif; ?>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>
                        <div class="row" style="margin-bottom:8px;">
                            <div class="col-sm-3"><input type="date" name="start_date" class="form-control input-sm" value="<?= esc(date('Y-01-01')) ?>"></div>
                            <div class="col-sm-3"><input type="date" name="end_date" class="form-control input-sm" value="<?= esc(date('Y-12-31')) ?>"></div>
                            <div class="col-sm-3"><input type="number" step="0.01" min="0.01" name="allocated_amount" class="form-control input-sm" required placeholder="Allocated Amount"></div>
                            <div class="col-sm-3">
                                <label class="small"><input type="checkbox" name="block_overrun" value="1" checked> Block Overrun</label>
                            </div>
                        </div>
                        <button type="submit" class="btn btn-success btn-sm">Approve &amp; Activate Budget</button>
                    <?= form_close() ?>
                </div>
            </div>
        </div>
    </div>

    <div class="panel panel-default">
        <div class="panel-heading"><strong>Active Budgets vs Actual Utilization</strong></div>
        <div class="panel-body">
            <table class="table table-striped table-hover" data-toggle="table" data-search="true" data-show-export="true" data-export-types="['json', 'xml', 'csv', 'txt', 'sql', 'excel', 'pdf']" data-pagination="true">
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
                        <th>Utilization</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($budgets)): ?>
                        <tr><td colspan="9" class="text-center text-muted">No budgets configured.</td></tr>
                    <?php else: ?>
                        <?php foreach ($budgets as $b): ?>
                            <?php $pct = (float) $b['total_allocated'] > 0 ? round((((float) $b['total_spent'] + (float) $b['total_committed']) / (float) $b['total_allocated']) * 100, 1) : 0; ?>
                            <tr class="<?= $pct >= 100 ? 'danger' : ($pct >= 80 ? 'warning' : '') ?>">
                                <td><strong><?= esc($b['budget_code']) ?></strong></td>
                                <td><?= esc($b['name']) ?></td>
                                <td><?= esc($b['fiscal_year']) ?></td>
                                <td><?= esc(($b['department_name'] ?: 'All Depts') . ' / ' . ($b['cost_centre_code'] ?: 'All CC')) ?></td>
                                <td class="text-right"><?= to_currency($b['total_allocated']) ?></td>
                                <td class="text-right"><?= to_currency($b['total_committed']) ?></td>
                                <td class="text-right"><?= to_currency($b['total_spent']) ?></td>
                                <td class="text-right"><strong><?= to_currency($b['remaining']) ?></strong></td>
                                <td><span class="label label-<?= $pct >= 100 ? 'danger' : ($pct >= 80 ? 'warning' : 'success') ?>"><?= esc($pct) ?>%</span></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <div class="row">
        <div class="col-md-6">
            <div class="panel panel-default">
                <div class="panel-heading"><strong>Cost Centres</strong></div>
                <div class="panel-body">
                    <table class="table table-bordered table-condensed">
                        <thead><tr><th>Code</th><th>Name</th><th>Department</th></tr></thead>
                        <tbody>
                            <?php if (empty($cost_centres)): ?>
                                <tr><td colspan="3" class="text-center text-muted">No cost centres defined.</td></tr>
                            <?php else: ?>
                                <?php foreach ($cost_centres as $cc): ?>
                                    <tr>
                                        <td><strong><?= esc($cc['code']) ?></strong></td>
                                        <td><?= esc($cc['name']) ?></td>
                                        <td><?= esc($cc['department_name'] ?? '-') ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
        <div class="col-md-6">
            <div class="panel panel-default">
                <div class="panel-heading"><strong>Departmental Expenditure Summary (<?= esc($start_date) ?> to <?= esc($end_date) ?>)</strong></div>
                <div class="panel-body">
                    <table class="table table-bordered table-condensed">
                        <thead><tr><th>Department</th><th class="text-right">Recorded Expenses</th><th class="text-right">GL Expense Postings</th></tr></thead>
                        <tbody>
                            <?php if (empty($dept_spend)): ?>
                                <tr><td colspan="3" class="text-center text-muted">No departmental expenditure recorded.</td></tr>
                            <?php else: ?>
                                <?php foreach ($dept_spend as $ds): ?>
                                    <tr>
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

<?php elseif ($active_tab === 'multi_currency'): ?>
    <div class="row">
        <div class="col-md-6">
            <div class="panel panel-default">
                <div class="panel-heading"><strong>Add / Update Currency Exchange Rate</strong></div>
                <div class="panel-body">
                    <?= form_open('accounting/saveCurrencyRate', ['class' => 'form-inline']) ?>
                        <?= csrf_field() ?>
                        <input name="code" maxlength="3" class="form-control input-sm" style="width:75px;" required placeholder="EUR">
                        <input name="name" class="form-control input-sm" placeholder="Euro">
                        <input name="symbol" maxlength="5" class="form-control input-sm" style="width:70px;" placeholder="â‚¬">
                        <input type="number" step="0.000001" min="0.000001" name="exchange_rate" class="form-control input-sm" required placeholder="Rate to Base">
                        <button type="submit" class="btn btn-primary btn-sm">Save Rate</button>
                    <?= form_close() ?>
                </div>
            </div>
        </div>

        <div class="col-md-6">
            <div class="panel panel-default">
                <div class="panel-heading"><strong>Multi-Currency FX Revaluation (Posts Unrealized Gain/Loss GL Journal)</strong></div>
                <div class="panel-body">
                    <?= form_open('accounting/runFxRevaluation', ['class' => 'form-inline']) ?>
                        <?= csrf_field() ?>
                        <label>As of Date:&nbsp;</label>
                        <input type="date" name="as_of_date" class="form-control input-sm" value="<?= esc(date('Y-m-d')) ?>" required>
                        <button type="submit" class="btn btn-warning btn-sm">Run FX Revaluation</button>
                    <?= form_close() ?>
                </div>
            </div>
        </div>
    </div>

    <div class="panel panel-default">
        <div class="panel-heading"><strong>Configured Currencies</strong></div>
        <div class="panel-body">
            <table class="table table-striped table-hover" data-toggle="table" data-search="true" data-show-export="true" data-export-types="['json', 'xml', 'csv', 'txt', 'sql', 'excel', 'pdf']" data-pagination="true">
                <thead><tr><th>Code</th><th>Currency</th><th>Symbol</th><th class="text-right">Exchange Rate</th><th>Base Currency</th></tr></thead>
                <tbody>
                    <?php foreach ($currencies as $c): ?>
                        <tr>
                            <td><strong><?= esc($c['currency_code']) ?></strong></td>
                            <td><?= esc($c['currency_name']) ?></td>
                            <td><?= esc($c['currency_symbol']) ?></td>
                            <td class="text-right"><?= esc($c['exchange_rate']) ?></td>
                            <td><?= ! empty($c['is_default']) ? '<span class="label label-success">BASE</span>' : '-' ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>

<?php elseif ($active_tab === 'controls'): ?>
    <div class="row">
        <div class="col-md-5">
            <div class="panel panel-default">
                <div class="panel-heading"><strong>Configure Spending Limit Policy</strong></div>
                <div class="panel-body">
                    <?= form_open('accounting/saveSpendingLimit') ?>
                        <?= csrf_field() ?>
                        <div class="form-group">
                            <input name="name" class="form-control input-sm" required placeholder="Policy Name (e.g. Ops Expense Control)">
                        </div>
                        <div class="row" style="margin-bottom:8px;">
                            <div class="col-sm-6">
                                <select name="transaction_type" class="form-control input-sm">
                                    <option value="all">All Financial Transactions</option>
                                    <option value="expense">Expenses</option>
                                    <option value="ap_payment">Supplier AP Payments</option>
                                    <option value="petty_cash">Petty Cash</option>
                                </select>
                            </div>
                            <div class="col-sm-6">
                                <select name="department_id" class="form-control input-sm">
                                    <option value="">Organization-wide</option>
                                    <?php foreach ($departments as $d): ?>
                                        <option value="<?= (int) $d['department_id'] ?>"><?= esc($d['name']) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>
                        <div class="row" style="margin-bottom:8px;">
                            <div class="col-sm-6"><input type="number" step="0.01" min="0.01" name="single_txn_limit" class="form-control input-sm" required placeholder="Single Txn Limit"></div>
                            <div class="col-sm-6"><input type="number" step="0.01" min="0" name="requires_approval_above" class="form-control input-sm" placeholder="Require Auth Above"></div>
                        </div>
                        <button type="submit" class="btn btn-primary btn-sm">Save Spending Policy</button>
                    <?= form_close() ?>
                </div>
            </div>
        </div>

        <div class="col-md-7">
            <div class="panel panel-default">
                <div class="panel-heading"><strong>Request Payment Authorization (Maker-Checker Dual Control)</strong></div>
                <div class="panel-body">
                    <?= form_open('accounting/requestPaymentAuthorization') ?>
                        <?= csrf_field() ?>
                        <div class="row" style="margin-bottom:8px;">
                            <div class="col-sm-4">
                                <select name="cash_account_id" class="form-control input-sm">
                                    <?php foreach ($cash_accounts as $ca): ?>
                                        <option value="<?= (int) $ca['cash_account_id'] ?>"><?= esc($ca['account_name']) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-sm-4">
                                <select name="department_id" class="form-control input-sm">
                                    <option value="">No Department</option>
                                    <?php foreach ($departments as $d): ?>
                                        <option value="<?= (int) $d['department_id'] ?>"><?= esc($d['name']) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-sm-4">
                                <input type="number" step="0.01" min="0.01" name="amount" class="form-control input-sm" required placeholder="Payment Amount">
                            </div>
                        </div>
                        <div class="row" style="margin-bottom:8px;">
                            <div class="col-sm-4">
                                <input name="payment_method" class="form-control input-sm" value="Bank Transfer" placeholder="Method">
                            </div>
                            <div class="col-sm-8">
                                <input name="description" class="form-control input-sm" required placeholder="Business justification / payment description">
                            </div>
                        </div>
                        <button type="submit" class="btn btn-warning btn-sm">Submit Authorization Request</button>
                    <?= form_close() ?>
                </div>
            </div>
        </div>
    </div>

    <div class="panel panel-default">
        <div class="panel-heading"><strong>Payment Authorization Queue (Approval + Execution with Segregation of Duties)</strong></div>
        <div class="panel-body">
            <table class="table table-striped table-hover" data-toggle="table" data-search="true" data-show-export="true" data-export-types="['json', 'xml', 'csv', 'txt', 'sql', 'excel', 'pdf']" data-pagination="true">
                <thead>
                    <tr>
                        <th>Auth #</th>
                        <th>Source</th>
                        <th>Description</th>
                        <th class="text-right">Amount</th>
                        <th>Budget / Limit Check</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($authorizations)): ?>
                        <tr><td colspan="7" class="text-center text-muted">No payment authorization requests.</td></tr>
                    <?php else: ?>
                        <?php foreach ($authorizations as $a): ?>
                            <tr>
                                <td><strong><?= esc($a['auth_number']) ?></strong></td>
                                <td><span class="label label-default"><?= esc($a['source_type']) ?></span></td>
                                <td><?= esc($a['description']) ?></td>
                                <td class="text-right"><strong><?= to_currency($a['amount']) ?></strong></td>
                                <td>
                                    <small class="text-muted"><?= esc($a['budget_check_note'] ?? '') ?></small><br>
                                    <small class="text-muted"><?= esc($a['limit_check_note'] ?? '') ?></small>
                                </td>
                                <td>
                                    <span class="label label-<?= $a['status'] === 'executed' ? 'success' : ($a['status'] === 'approved' ? 'info' : ($a['status'] === 'rejected' ? 'danger' : 'warning')) ?>">
                                        <?= esc(strtoupper($a['status'])) ?>
                                    </span>
                                </td>
                                <td>
                                    <?php if ($a['status'] === 'pending_approval'): ?>
                                        <?= form_open('accounting/decidePaymentAuthorization/' . (int) $a['authorization_id'], ['class' => 'form-inline', 'style' => 'display:inline-block;']) ?>
                                            <?= csrf_field() ?>
                                            <input type="hidden" name="decision" value="approved">
                                            <button type="submit" class="btn btn-success btn-xs">Approve</button>
                                        <?= form_close() ?>
                                        <?= form_open('accounting/decidePaymentAuthorization/' . (int) $a['authorization_id'], ['class' => 'form-inline', 'style' => 'display:inline-block;']) ?>
                                            <?= csrf_field() ?>
                                            <input type="hidden" name="decision" value="rejected">
                                            <button type="submit" class="btn btn-danger btn-xs">Reject</button>
                                        <?= form_close() ?>
                                    <?php elseif ($a['status'] === 'approved'): ?>
                                        <?= form_open('accounting/executePaymentAuthorization/' . (int) $a['authorization_id'], ['class' => 'form-inline']) ?>
                                            <?= csrf_field() ?>
                                            <button type="submit" class="btn btn-primary btn-xs">Execute &amp; Post GL</button>
                                        <?= form_close() ?>
                                    <?php elseif (! empty($a['journal_entry_id'])): ?>
                                        <small class="text-muted">JE #<?= (int) $a['journal_entry_id'] ?></small>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <div class="row">
        <div class="col-md-5">
            <div class="panel panel-default">
                <div class="panel-heading"><strong>Active Spending Policies</strong></div>
                <div class="panel-body">
                    <table class="table table-bordered table-condensed">
                        <thead><tr><th>Policy</th><th>Scope</th><th class="text-right">Single Limit</th><th class="text-right">Auth Above</th></tr></thead>
                        <tbody>
                            <?php if (empty($policies)): ?>
                                <tr><td colspan="4" class="text-center text-muted">No spending limit policies configured.</td></tr>
                            <?php else: ?>
                                <?php foreach ($policies as $pol): ?>
                                    <tr>
                                        <td><strong><?= esc($pol['name']) ?></strong></td>
                                        <td><?= esc($pol['transaction_type']) ?></td>
                                        <td class="text-right"><?= to_currency($pol['single_txn_limit']) ?></td>
                                        <td class="text-right"><?= to_currency($pol['requires_approval_above']) ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
        <div class="col-md-7">
            <div class="panel panel-default">
                <div class="panel-heading"><strong>Financial Audit Trail (Immutable Control Log)</strong></div>
                <div class="panel-body">
                    <table class="table table-bordered table-condensed">
                        <thead><tr><th>Timestamp</th><th>Actor</th><th>Action</th><th>Entity</th><th>Details</th></tr></thead>
                        <tbody>
                            <?php if (empty($audit_logs)): ?>
                                <tr><td colspan="5" class="text-center text-muted">No financial control events recorded yet.</td></tr>
                            <?php else: ?>
                                <?php foreach ($audit_logs as $log): ?>
                                    <tr>
                                        <td><?= esc($log['created_at'] ?? '') ?></td>
                                        <td><?= esc(trim(($log['first_name'] ?? '') . ' ' . ($log['last_name'] ?? '')) ?: 'System') ?></td>
                                        <td><span class="label label-info"><?= esc($log['action'] ?? '') ?></span></td>
                                        <td><?= esc(($log['entity_type'] ?? '') . '#' . ($log['entity_id'] ?? '')) ?></td>
                                        <td><small class="text-muted"><?= esc($log['after_json'] ?? '') ?></small></td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
<?php endif; ?>
