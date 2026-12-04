<?php if ($active_tab === 'cash_bank'): ?>
    <?php
    $sumTotal  = 0.0;
    $sumBank   = 0.0;
    $sumCash   = 0.0;
    $sumMobile = 0.0;
    foreach ($cash_accounts ?? [] as $caRow) {
        $bal       = (float) ($caRow['current_balance'] ?? 0);
        $type      = (string) ($caRow['account_type'] ?? '');
        $sumTotal += $bal;
        if ($type === 'bank') {
            $sumBank += $bal;
        } elseif ($type === 'mobile_money') {
            $sumMobile += $bal;
        } else {
            $sumCash += $bal;
        }
    }
    ?>

    <!-- Single-Row Action & Search Bar -->
    <div class="print_hide" style="display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:10px;background:#fff;border:1px solid #e5e7eb;border-radius:6px;padding:10px 14px;margin-bottom:14px;">
        <div style="display:flex;align-items:center;gap:8px;flex-wrap:wrap;">
            <button type="button" class="btn btn-primary btn-sm" data-toggle="collapse" data-target="#aza-cb-new-wrap" aria-expanded="false">
                + New Account
            </button>
            <button type="button" class="btn btn-default btn-sm" data-toggle="collapse" data-target="#aza-cb-transfer-wrap" aria-expanded="false">
                Internal Transfer
            </button>
            <input type="text" id="aza-cb-search" class="form-control input-sm" placeholder="Filter accounts, bank, or code..." style="width:240px;">
        </div>
        <span class="aza-pill is-info"><?= count($cash_accounts ?? []) ?> Active Accounts</span>
    </div>

    <!-- KPI Summary Strip -->
    <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(190px,1fr));gap:12px;margin-bottom:16px;">
        <div style="background:#fff;border:1px solid #e5e7eb;border-radius:6px;padding:12px 14px;">
            <div style="font-size:11px;text-transform:uppercase;letter-spacing:0.04em;color:#6b7280;">Total Treasury Balance</div>
            <div style="font-size:18px;font-weight:700;color:#111827;margin-top:2px;"><?= to_currency($sumTotal) ?></div>
        </div>
        <div style="background:#fff;border:1px solid #e5e7eb;border-radius:6px;padding:12px 14px;">
            <div style="font-size:11px;text-transform:uppercase;letter-spacing:0.04em;color:#6b7280;">Bank Accounts</div>
            <div style="font-size:18px;font-weight:700;color:#0284c7;margin-top:2px;"><?= to_currency($sumBank) ?></div>
        </div>
        <div style="background:#fff;border:1px solid #e5e7eb;border-radius:6px;padding:12px 14px;">
            <div style="font-size:11px;text-transform:uppercase;letter-spacing:0.04em;color:#6b7280;">Cash &amp; Petty Cash</div>
            <div style="font-size:18px;font-weight:700;color:#059669;margin-top:2px;"><?= to_currency($sumCash) ?></div>
        </div>
        <div style="background:#fff;border:1px solid #e5e7eb;border-radius:6px;padding:12px 14px;">
            <div style="font-size:11px;text-transform:uppercase;letter-spacing:0.04em;color:#6b7280;">Mobile Money</div>
            <div style="font-size:18px;font-weight:700;color:#7c3aed;margin-top:2px;"><?= to_currency($sumMobile) ?></div>
        </div>
    </div>

    <!-- Collapsible Odoo Sheet: New Treasury Account -->
    <div id="aza-cb-new-wrap" class="collapse print_hide" style="margin-bottom:16px;">
        <div class="aza-doc-sheet" style="padding:18px 24px;">
            <div class="aza-doc-overline">Treasury</div>
            <h2 style="margin:2px 0 12px;font-size:18px;font-weight:700;color:#111827;">Add / Configure Cash or Bank Account</h2>
            <?= form_open('accounting/saveCashAccount') ?>
                <?= csrf_field() ?>
                <div class="aza-doc-fields">
                    <div class="aza-doc-field">
                        <label>Account Code</label>
                        <input name="account_code" class="form-control input-sm" required placeholder="e.g. BANK-USD">
                    </div>
                    <div class="aza-doc-field">
                        <label>Account Name</label>
                        <input name="account_name" class="form-control input-sm" required placeholder="Account Name">
                    </div>
                    <div class="aza-doc-field">
                        <label>Account Type</label>
                        <select name="account_type" class="form-control input-sm">
                            <option value="bank">Bank Account</option>
                            <option value="cash">Cash Till</option>
                            <option value="petty_cash">Petty Cash Fund</option>
                            <option value="mobile_money">Mobile Money</option>
                        </select>
                    </div>
                    <div class="aza-doc-field">
                        <label>Linked GL Asset Account</label>
                        <select name="gl_account_id" class="form-control input-sm">
                            <option value="">Auto-link GL Asset</option>
                            <?php foreach ($accounts as $acc): ?>
                                <?php if ($acc['account_type'] === 'asset'): ?>
                                    <option value="<?= (int) $acc['account_id'] ?>"><?= esc($acc['account_code'] . ' - ' . $acc['account_name']) ?></option>
                                <?php endif; ?>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="aza-doc-field">
                        <label>Bank Name &amp; Account #</label>
                        <div style="display:flex;gap:6px;">
                            <input name="bank_name" class="form-control input-sm" placeholder="Bank Name">
                            <input name="account_number" class="form-control input-sm" placeholder="Account #">
                        </div>
                    </div>
                    <div class="aza-doc-field">
                        <label>Opening Balance &amp; Currency</label>
                        <div style="display:flex;gap:6px;">
                            <input type="number" step="0.01" name="opening_balance" class="form-control input-sm" value="0" placeholder="0.00">
                            <select name="currency_code" class="form-control input-sm" style="width:120px;">
                                <?php if (empty($currencies)): ?>
                                    <option value="USD">USD</option>
                                <?php else: ?>
                                    <?php foreach ($currencies as $c): ?>
                                        <option value="<?= esc($c['currency_code'], 'attr') ?>"><?= esc($c['currency_code'] . ' - ' . $c['currency_name']) ?></option>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </select>
                        </div>
                    </div>
                </div>
                <div style="margin-top:14px;display:flex;justify-content:flex-end;">
                    <button type="submit" class="btn btn-primary btn-sm">Save Treasury Account</button>
                </div>
            <?= form_close() ?>
        </div>
    </div>

    <!-- Collapsible Odoo Sheet: Internal Transfer -->
    <div id="aza-cb-transfer-wrap" class="collapse print_hide" style="margin-bottom:16px;">
        <div class="aza-doc-sheet" style="padding:18px 24px;">
            <div class="aza-doc-overline">Treasury</div>
            <h2 style="margin:2px 0 12px;font-size:18px;font-weight:700;color:#111827;">Post Internal Cash / Bank Transfer</h2>
            <?= form_open('accounting/internalTransfer') ?>
                <?= csrf_field() ?>
                <div class="aza-doc-fields">
                    <div class="aza-doc-field">
                        <label>From Account</label>
                        <select name="from_cash_account_id" class="form-control input-sm" required>
                            <?php foreach ($cash_accounts as $ca): ?>
                                <option value="<?= (int) $ca['cash_account_id'] ?>"><?= esc($ca['account_code'] . ' - ' . $ca['account_name'] . ' (' . $ca['currency_code'] . ')') ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="aza-doc-field">
                        <label>To Account</label>
                        <select name="to_cash_account_id" class="form-control input-sm" required>
                            <?php foreach ($cash_accounts as $ca): ?>
                                <option value="<?= (int) $ca['cash_account_id'] ?>"><?= esc($ca['account_code'] . ' - ' . $ca['account_name'] . ' (' . $ca['currency_code'] . ')') ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="aza-doc-field">
                        <label>Amount &amp; Transfer Date</label>
                        <div style="display:flex;gap:6px;">
                            <input type="number" step="0.01" min="0.01" name="amount" class="form-control input-sm" required placeholder="Amount">
                            <input type="date" name="transfer_date" class="form-control input-sm" style="width:auto;" value="<?= esc(date('Y-m-d')) ?>" required>
                        </div>
                    </div>
                    <div class="aza-doc-field">
                        <label>Transfer Reference</label>
                        <input name="reference" class="form-control input-sm" placeholder="Transfer Ref">
                    </div>
                </div>
                <div style="margin-top:14px;display:flex;justify-content:flex-end;">
                    <button type="submit" class="btn btn-primary btn-sm">Execute Internal Transfer</button>
                </div>
            <?= form_close() ?>
        </div>
    </div>

    <!-- Notebook Tabs: Active Accounts | Bank Rules -->
    <div class="aza-doc-sheet" style="padding:16px 20px;">
        <ul class="nav nav-tabs" role="tablist">
            <li role="presentation" class="active">
                <a href="#tab-cb-accounts" aria-controls="tab-cb-accounts" role="tab" data-toggle="tab">
                    Cash, Bank &amp; Mobile Money (<?= count($cash_accounts ?? []) ?>)
                </a>
            </li>
            <li role="presentation">
                <a href="#tab-cb-rules" aria-controls="tab-cb-rules" role="tab" data-toggle="tab">
                    Bank Rules (Auto-Categorization)
                </a>
            </li>
        </ul>

        <div class="tab-content" style="padding-top:14px;">
            <div role="tabpanel" class="tab-pane active" id="tab-cb-accounts">
                <div class="table-responsive">
                    <table class="aza-lines-table">
                        <thead>
                            <tr>
                                <th>Code</th>
                                <th>Account Name</th>
                                <th>Type</th>
                                <th>Bank / #</th>
                                <th>Linked GL</th>
                                <th>Currency</th>
                                <th class="text-right">Opening</th>
                                <th class="text-right">Current Balance</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($cash_accounts)): ?>
                                <tr><td colspan="8" class="text-center text-muted" style="padding:24px;">No treasury accounts configured yet.</td></tr>
                            <?php else: ?>
                                <?php foreach ($cash_accounts as $ca): ?>
                                    <tr class="js-cb-row">
                                        <td><strong><?= esc($ca['account_code']) ?></strong></td>
                                        <td><?= esc($ca['account_name']) ?></td>
                                        <td><span class="aza-pill is-info"><?= esc(ucwords(str_replace('_', ' ', (string) $ca['account_type']))) ?></span></td>
                                        <td><?= esc(($ca['bank_name'] ?: '—') . (! empty($ca['account_number']) ? ' · ' . $ca['account_number'] : '')) ?></td>
                                        <td class="text-muted"><?= esc(trim(($ca['gl_code'] ?? '') . ' ' . ($ca['gl_name'] ?? ''))) ?></td>
                                        <td><?= esc($ca['currency_code']) ?></td>
                                        <td class="text-right"><?= to_currency($ca['opening_balance']) ?></td>
                                        <td class="text-right"><strong><?= to_currency($ca['current_balance']) ?></strong></td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <div role="tabpanel" class="tab-pane" id="tab-cb-rules">
                <?= form_open('accounting/saveBankRule', ['style' => 'padding:8px 0;']) ?>
                    <?= csrf_field() ?>
                    <div class="aza-doc-fields">
                        <div class="aza-doc-field">
                            <label>Rule Name</label>
                            <input type="text" name="rule_name" class="form-control input-sm" placeholder="e.g. M-Pesa Fee" required>
                        </div>
                        <div class="aza-doc-field">
                            <label>Match Condition</label>
                            <div style="display:flex;gap:6px;">
                                <select name="match_operator" class="form-control input-sm" style="width:130px;">
                                    <option value="contains">Contains</option>
                                    <option value="equals">Equals</option>
                                    <option value="starts_with">Starts with</option>
                                </select>
                                <input type="text" name="match_value" class="form-control input-sm" placeholder="Match text (e.g. MPESA)" required>
                            </div>
                        </div>
                        <div class="aza-doc-field">
                            <label>Transaction Type</label>
                            <select name="tx_type" class="form-control input-sm">
                                <option value="spend">Spend Money</option>
                                <option value="receive">Receive Money</option>
                            </select>
                        </div>
                    </div>
                    <div style="margin-top:14px;">
                        <button type="submit" class="btn btn-primary btn-sm">Add Bank Rule</button>
                    </div>
                <?= form_close() ?>
            </div>
        </div>
    </div>

    <script>
    (function() {
        const inp = document.getElementById('aza-cb-search');
        if (!inp) return;
        inp.addEventListener('input', function() {
            const q = (inp.value || '').toLowerCase().trim();
            document.querySelectorAll('.js-cb-row').forEach(function(r) {
                r.style.display = (q === '' || (r.textContent || '').toLowerCase().includes(q)) ? '' : 'none';
            });
        });
    })();
    </script>

<?php elseif ($active_tab === 'petty_cash'): ?>
    <?php
    $pcTotal   = count($vouchers ?? []);
    $pcPending = 0;
    foreach ($vouchers ?? [] as $vRow) {
        if (($vRow['status'] ?? '') === 'pending_approval') {
            $pcPending++;
        }
    }
    ?>

    <div class="print_hide" style="display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:10px;background:#fff;border:1px solid #e5e7eb;border-radius:6px;padding:10px 14px;margin-bottom:14px;">
        <div style="display:flex;align-items:center;gap:8px;flex-wrap:wrap;">
            <button type="button" class="btn btn-primary btn-sm" data-toggle="collapse" data-target="#aza-pc-new-wrap" aria-expanded="false">
                + New Petty Cash Voucher
            </button>
            <input type="text" id="aza-pc-search" class="form-control input-sm" placeholder="Filter vouchers by #, payee, or purpose..." style="width:260px;">
        </div>
        <div style="display:flex;align-items:center;gap:6px;">
            <span class="aza-pill is-info"><?= $pcTotal ?> Total</span>
            <?php if ($pcPending > 0): ?>
                <span class="aza-pill is-warning"><?= $pcPending ?> Pending Approval</span>
            <?php endif; ?>
        </div>
    </div>

    <div id="aza-pc-new-wrap" class="collapse print_hide" style="margin-bottom:16px;">
        <div class="aza-doc-sheet" style="padding:18px 24px;">
            <div class="aza-doc-overline">Treasury</div>
            <h2 style="margin:2px 0 12px;font-size:18px;font-weight:700;color:#111827;">New Petty Cash Voucher</h2>
            <?= form_open('accounting/createPettyCash') ?>
                <?= csrf_field() ?>
                <div class="aza-doc-fields">
                    <div class="aza-doc-field">
                        <label>Petty Cash Fund</label>
                        <select name="cash_account_id" class="form-control input-sm" required>
                            <?php foreach ($cash_accounts as $ca): ?>
                                <?php if (in_array($ca['account_type'], ['petty_cash', 'cash'], true)): ?>
                                    <option value="<?= (int) $ca['cash_account_id'] ?>"><?= esc($ca['account_name'] . ' (' . to_currency($ca['current_balance']) . ')') ?></option>
                                <?php endif; ?>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="aza-doc-field">
                        <label>Voucher Type &amp; Date</label>
                        <div style="display:flex;gap:6px;">
                            <select name="voucher_type" class="form-control input-sm" style="flex:1;">
                                <option value="disbursement">Disbursement</option>
                                <option value="replenishment">Replenishment</option>
                            </select>
                            <input type="date" name="voucher_date" class="form-control input-sm" style="width:auto;" value="<?= esc(date('Y-m-d')) ?>" required>
                        </div>
                    </div>
                    <div class="aza-doc-field">
                        <label>Payee</label>
                        <input name="payee_name" class="form-control input-sm" required placeholder="Recipient Name">
                    </div>
                    <div class="aza-doc-field">
                        <label>Amount</label>
                        <input type="number" step="0.01" min="0.01" name="amount" class="form-control input-sm" required placeholder="0.00">
                    </div>
                    <div class="aza-doc-field">
                        <label>Expense Account</label>
                        <select name="expense_account_id" class="form-control input-sm">
                            <option value="">Default Expense Account (6000)</option>
                            <?php foreach ($accounts as $acc): ?>
                                <?php if ($acc['account_type'] === 'expense'): ?>
                                    <option value="<?= (int) $acc['account_id'] ?>"><?= esc($acc['account_code'] . ' - ' . $acc['account_name']) ?></option>
                                <?php endif; ?>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="aza-doc-field">
                        <label>Cost Centre (Optional)</label>
                        <select name="cost_centre_id" class="form-control input-sm">
                            <option value="">None</option>
                            <?php foreach ($cost_centres as $cc): ?>
                                <option value="<?= (int) $cc['cost_centre_id'] ?>"><?= esc($cc['code'] . ' - ' . $cc['name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
                <div style="margin-top:10px;">
                    <label style="font-size:12px;font-weight:600;color:#4b5563;">Purpose / Narration</label>
                    <input name="purpose" class="form-control input-sm" required placeholder="Purpose / Expense narration">
                </div>
                <div style="margin-top:14px;display:flex;justify-content:flex-end;">
                    <button type="submit" class="btn btn-primary btn-sm">Submit Petty Cash Voucher</button>
                </div>
            <?= form_close() ?>
        </div>
    </div>

    <div class="aza-doc-sheet" style="padding:16px 20px;">
        <div class="table-responsive">
            <table class="aza-lines-table">
                <thead>
                    <tr>
                        <th>Voucher #</th>
                        <th>Date</th>
                        <th>Fund</th>
                        <th>Type</th>
                        <th>Payee</th>
                        <th>Purpose</th>
                        <th class="text-right">Amount</th>
                        <th>Requested By</th>
                        <th>Status</th>
                        <th class="text-right">Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($vouchers)): ?>
                        <tr><td colspan="10" class="text-center text-muted" style="padding:24px;">No petty cash vouchers recorded.</td></tr>
                    <?php else: ?>
                        <?php foreach ($vouchers as $v): ?>
                            <tr class="js-pc-row">
                                <td><strong><?= esc($v['voucher_number']) ?></strong></td>
                                <td><?= esc($v['voucher_date']) ?></td>
                                <td><?= esc($v['fund_name'] ?? '-') ?></td>
                                <td><span class="aza-pill"><?= esc(ucfirst((string) $v['voucher_type'])) ?></span></td>
                                <td><?= esc($v['payee_name']) ?></td>
                                <td><?= esc($v['purpose']) ?></td>
                                <td class="text-right"><strong><?= to_currency($v['amount']) ?></strong></td>
                                <td><?= esc(trim(($v['req_first'] ?? '') . ' ' . ($v['req_last'] ?? ''))) ?></td>
                                <td>
                                    <span class="aza-pill <?= $v['status'] === 'disbursed' ? 'is-success' : 'is-warning' ?>">
                                        <?= esc(ucwords(str_replace('_', ' ', (string) $v['status']))) ?>
                                    </span>
                                </td>
                                <td class="text-right">
                                    <?php if ($v['status'] === 'pending_approval'): ?>
                                        <?= form_open('accounting/approvePettyCash/' . (int) $v['voucher_id'], ['style' => 'margin:0;display:inline;']) ?>
                                            <?= csrf_field() ?>
                                            <button type="submit" class="btn btn-primary btn-xs">Approve &amp; Post</button>
                                        <?= form_close() ?>
                                    <?php else: ?>
                                        <span class="text-muted" style="font-size:12px;">JE #<?= (int) ($v['journal_entry_id'] ?? 0) ?></span>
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
        const inp = document.getElementById('aza-pc-search');
        if (!inp) return;
        inp.addEventListener('input', function() {
            const q = (inp.value || '').toLowerCase().trim();
            document.querySelectorAll('.js-pc-row').forEach(function(r) {
                r.style.display = (q === '' || (r.textContent || '').toLowerCase().includes(q)) ? '' : 'none';
            });
        });
    })();
    </script>
<?php endif; ?>
