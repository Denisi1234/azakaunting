<?php if ($active_tab === 'cash_bank'): ?>
    <div class="row">
        <div class="col-md-6">
            <div class="panel panel-default">
                <div class="panel-heading"><strong>Add / Configure Cash or Bank Account</strong></div>
                <div class="panel-body">
                    <?= form_open('accounting/saveCashAccount') ?>
                        <?= csrf_field() ?>
                        <div class="row" style="margin-bottom:8px;">
                            <div class="col-sm-4"><input name="account_code" class="form-control input-sm" required placeholder="Code (e.g. BANK-USD)"></div>
                            <div class="col-sm-8"><input name="account_name" class="form-control input-sm" required placeholder="Account Name"></div>
                        </div>
                        <div class="row" style="margin-bottom:8px;">
                            <div class="col-sm-4">
                                <select name="account_type" class="form-control input-sm">
                                    <option value="bank">Bank Account</option>
                                    <option value="cash">Cash Till</option>
                                    <option value="petty_cash">Petty Cash Fund</option>
                                    <option value="mobile_money">Mobile Money</option>
                                </select>
                            </div>
                            <div class="col-sm-4">
                                <select name="gl_account_id" class="form-control input-sm">
                                    <option value="">Auto-link GL Asset</option>
                                    <?php foreach ($accounts as $acc): ?>
                                        <?php if ($acc['account_type'] === 'asset'): ?>
                                            <option value="<?= (int) $acc['account_id'] ?>"><?= esc($acc['account_code'] . ' - ' . $acc['account_name']) ?></option>
                                        <?php endif; ?>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-sm-4">
                                <select name="currency_code" class="form-control input-sm">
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
                        <div class="row" style="margin-bottom:8px;">
                            <div class="col-sm-4"><input name="bank_name" class="form-control input-sm" placeholder="Bank Name"></div>
                            <div class="col-sm-4"><input name="account_number" class="form-control input-sm" placeholder="Account #"></div>
                            <div class="col-sm-4"><input type="number" step="0.01" name="opening_balance" class="form-control input-sm" value="0" placeholder="Opening Balance"></div>
                        </div>
                        <button type="submit" class="btn btn-primary btn-sm">Save Treasury Account</button>
                    <?= form_close() ?>
                </div>
            </div>
        </div>

        <div class="col-md-6">
            <div class="panel panel-default">
                <div class="panel-heading"><strong>Post Internal Cash / Bank Transfer</strong></div>
                <div class="panel-body">
                    <?= form_open('accounting/internalTransfer') ?>
                        <?= csrf_field() ?>
                        <div class="row" style="margin-bottom:8px;">
                            <div class="col-sm-6">
                                <label>From Account</label>
                                <select name="from_cash_account_id" class="form-control input-sm" required>
                                    <?php foreach ($cash_accounts as $ca): ?>
                                        <option value="<?= (int) $ca['cash_account_id'] ?>"><?= esc($ca['account_code'] . ' - ' . $ca['account_name'] . ' (' . $ca['currency_code'] . ')') ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-sm-6">
                                <label>To Account</label>
                                <select name="to_cash_account_id" class="form-control input-sm" required>
                                    <?php foreach ($cash_accounts as $ca): ?>
                                        <option value="<?= (int) $ca['cash_account_id'] ?>"><?= esc($ca['account_code'] . ' - ' . $ca['account_name'] . ' (' . $ca['currency_code'] . ')') ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>
                        <div class="row" style="margin-bottom:8px;">
                            <div class="col-sm-4"><input type="number" step="0.01" min="0.01" name="amount" class="form-control input-sm" required placeholder="Amount"></div>
                            <div class="col-sm-4"><input type="date" name="transfer_date" class="form-control input-sm" value="<?= esc(date('Y-m-d')) ?>" required></div>
                            <div class="col-sm-4"><input name="reference" class="form-control input-sm" placeholder="Transfer Ref"></div>
                        </div>
                        <button type="submit" class="btn btn-success btn-sm">Execute Internal Transfer</button>
                    <?= form_close() ?>
                </div>
            </div>
        </div>
    </div>

    <div class="panel panel-default">
        <div class="panel-heading"><strong>Active Cash, Bank & Mobile Money Accounts</strong></div>
        <div class="panel-body">
            <table class="table table-striped table-hover" data-toggle="table" data-search="true" data-show-export="true" data-export-types="['json', 'xml', 'csv', 'txt', 'sql', 'excel', 'pdf']" data-pagination="true">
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
                    <?php foreach ($cash_accounts as $ca): ?>
                        <tr>
                            <td><strong><?= esc($ca['account_code']) ?></strong></td>
                            <td><?= esc($ca['account_name']) ?></td>
                            <td><span class="label label-info"><?= esc(strtoupper($ca['account_type'])) ?></span></td>
                            <td><?= esc(($ca['bank_name'] ?: '-') . (! empty($ca['account_number']) ? ' Â· ' . $ca['account_number'] : '')) ?></td>
                            <td><?= esc(($ca['gl_code'] ?? '') . ' ' . ($ca['gl_name'] ?? '')) ?></td>
                            <td><?= esc($ca['currency_code']) ?></td>
                            <td class="text-right"><?= to_currency($ca['opening_balance']) ?></td>
                            <td class="text-right"><strong><?= to_currency($ca['current_balance']) ?></strong></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>

    <div class="panel panel-default" style="margin-top: 16px;">
        <div class="panel-heading"><strong>Bank Rules (Auto-Categorization)</strong></div>
        <div class="panel-body">
            <?= form_open('accounting/saveBankRule', ['class' => 'form-inline']) ?>
                <?= csrf_field() ?>
                <input type="text" name="rule_name" class="form-control input-sm" placeholder="Rule name (e.g. M-Pesa Fee)" required>
                <select name="match_operator" class="form-control input-sm">
                    <option value="contains">Contains</option>
                    <option value="equals">Equals</option>
                    <option value="starts_with">Starts with</option>
                </select>
                <input type="text" name="match_value" class="form-control input-sm" placeholder="Match text (e.g. MPESA)" required>
                <select name="tx_type" class="form-control input-sm">
                    <option value="spend">Spend Money</option>
                    <option value="receive">Receive Money</option>
                </select>
                <button type="submit" class="btn btn-primary btn-sm">Add Rule</button>
            <?= form_close() ?>
        </div>
    </div>

<?php elseif ($active_tab === 'petty_cash'): ?>
    <div class="panel panel-default">
        <div class="panel-heading"><strong>Submit Petty Cash Voucher (Disbursement / Replenishment)</strong></div>
        <div class="panel-body">
            <?= form_open('accounting/createPettyCash') ?>
                <?= csrf_field() ?>
                <div class="row" style="margin-bottom:8px;">
                    <div class="col-sm-3">
                        <label>Petty Cash Fund</label>
                        <select name="cash_account_id" class="form-control input-sm" required>
                            <?php foreach ($cash_accounts as $ca): ?>
                                <?php if (in_array($ca['account_type'], ['petty_cash', 'cash'], true)): ?>
                                    <option value="<?= (int) $ca['cash_account_id'] ?>"><?= esc($ca['account_name'] . ' (' . to_currency($ca['current_balance']) . ')') ?></option>
                                <?php endif; ?>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-sm-2">
                        <label>Type</label>
                        <select name="voucher_type" class="form-control input-sm">
                            <option value="disbursement">Disbursement</option>
                            <option value="replenishment">Replenishment</option>
                        </select>
                    </div>
                    <div class="col-sm-2">
                        <label>Date</label>
                        <input type="date" name="voucher_date" class="form-control input-sm" value="<?= esc(date('Y-m-d')) ?>" required>
                    </div>
                    <div class="col-sm-3">
                        <label>Payee</label>
                        <input name="payee_name" class="form-control input-sm" required placeholder="Recipient Name">
                    </div>
                    <div class="col-sm-2">
                        <label>Amount</label>
                        <input type="number" step="0.01" min="0.01" name="amount" class="form-control input-sm" required placeholder="0.00">
                    </div>
                </div>
                <div class="row" style="margin-bottom:8px;">
                    <div class="col-sm-4">
                        <select name="expense_account_id" class="form-control input-sm">
                            <option value="">Default Expense Account (6000)</option>
                            <?php foreach ($accounts as $acc): ?>
                                <?php if ($acc['account_type'] === 'expense'): ?>
                                    <option value="<?= (int) $acc['account_id'] ?>"><?= esc($acc['account_code'] . ' - ' . $acc['account_name']) ?></option>
                                <?php endif; ?>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-sm-3">
                        <select name="cost_centre_id" class="form-control input-sm">
                            <option value="">Cost Centre (Optional)</option>
                            <?php foreach ($cost_centres as $cc): ?>
                                <option value="<?= (int) $cc['cost_centre_id'] ?>"><?= esc($cc['code'] . ' - ' . $cc['name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-sm-5">
                        <input name="purpose" class="form-control input-sm" required placeholder="Purpose / Expense narration">
                    </div>
                </div>
                <button type="submit" class="btn btn-primary btn-sm">Submit Petty Cash Voucher</button>
            <?= form_close() ?>
        </div>
    </div>

    <div class="panel panel-default">
        <div class="panel-heading"><strong>Petty Cash Vouchers (Dual-Control Approval Required)</strong></div>
        <div class="panel-body">
            <table class="table table-striped table-hover" data-toggle="table" data-search="true" data-show-export="true" data-export-types="['json', 'xml', 'csv', 'txt', 'sql', 'excel', 'pdf']" data-pagination="true">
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
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($vouchers)): ?>
                        <tr><td colspan="10" class="text-center text-muted">No petty cash vouchers recorded.</td></tr>
                    <?php else: ?>
                        <?php foreach ($vouchers as $v): ?>
                            <tr>
                                <td><strong><?= esc($v['voucher_number']) ?></strong></td>
                                <td><?= esc($v['voucher_date']) ?></td>
                                <td><?= esc($v['fund_name'] ?? '-') ?></td>
                                <td><span class="label label-default"><?= esc(strtoupper($v['voucher_type'])) ?></span></td>
                                <td><?= esc($v['payee_name']) ?></td>
                                <td><?= esc($v['purpose']) ?></td>
                                <td class="text-right"><strong><?= to_currency($v['amount']) ?></strong></td>
                                <td><?= esc(trim(($v['req_first'] ?? '') . ' ' . ($v['req_last'] ?? ''))) ?></td>
                                <td>
                                    <span class="label label-<?= $v['status'] === 'disbursed' ? 'success' : 'warning' ?>">
                                        <?= esc(strtoupper($v['status'])) ?>
                                    </span>
                                </td>
                                <td>
                                    <?php if ($v['status'] === 'pending_approval'): ?>
                                        <?= form_open('accounting/approvePettyCash/' . (int) $v['voucher_id'], ['class' => 'form-inline']) ?>
                                            <?= csrf_field() ?>
                                            <button type="submit" class="btn btn-success btn-xs">Approve &amp; Post</button>
                                        <?= form_close() ?>
                                    <?php else: ?>
                                        <small class="text-muted">JE #<?= (int) ($v['journal_entry_id'] ?? 0) ?></small>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
<?php endif; ?>
