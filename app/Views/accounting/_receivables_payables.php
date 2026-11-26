<?php if ($active_tab === 'accounts_receivable'): ?>
    <div id="toolbar" class="print_hide" style="margin-bottom: 15px;">
        <?= form_open('accounting/accountsReceivable', ['method' => 'get', 'class' => 'form-inline']) ?>
            <label>As of Date:&nbsp;</label>
            <input type="date" name="as_of_date" class="form-control input-sm" value="<?= esc($as_of_date) ?>">
            <button type="submit" class="btn btn-primary btn-sm">Refresh Receivables</button>
        <?= form_close() ?>
    </div>

    <div class="panel panel-default">
        <div class="panel-heading"><strong>Accounts Receivable, Credit Management & Customer Ageing (As of <?= esc($as_of_date) ?>)</strong></div>
        <div class="panel-body">
            <table class="table table-striped table-hover" data-toggle="table" data-search="true" data-show-export="true" data-pagination="true">
                <thead>
                    <tr>
                        <th>Customer</th>
                        <th class="text-right">Credit Limit</th>
                        <th>Terms (Days)</th>
                        <th class="text-right">Current</th>
                        <th class="text-right">1-30d</th>
                        <th class="text-right">31-60d</th>
                        <th class="text-right">61-90d</th>
                        <th class="text-right">&gt;90d</th>
                        <th class="text-right">Outstanding</th>
                        <th>Update Credit</th>
                        <th>Statement</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($ar)): ?>
                        <tr><td colspan="11" class="text-center text-muted">No customers found.</td></tr>
                    <?php else: ?>
                        <?php foreach ($ar as $row): ?>
                            <tr class="<?= ! empty($row['over_limit']) ? 'danger' : '' ?>">
                                <td>
                                    <strong><?= esc($row['name'] ?: $row['company_name']) ?></strong>
                                    <?php if (! empty($row['over_limit'])): ?>
                                        <span class="label label-danger">OVER LIMIT</span>
                                    <?php endif; ?>
                                </td>
                                <td class="text-right"><?= $row['credit_limit'] !== null ? to_currency($row['credit_limit']) : '<span class="text-muted">Unlimited</span>' ?></td>
                                <td><?= (int) $row['credit_terms_days'] ?>d</td>
                                <td class="text-right"><?= to_currency($row['aging']['current']) ?></td>
                                <td class="text-right"><?= to_currency($row['aging']['1_30']) ?></td>
                                <td class="text-right"><?= to_currency($row['aging']['31_60']) ?></td>
                                <td class="text-right"><?= to_currency($row['aging']['61_90']) ?></td>
                                <td class="text-right"><?= to_currency($row['aging']['over_90']) ?></td>
                                <td class="text-right"><strong><?= to_currency($row['aging']['total']) ?></strong></td>
                                <td>
                                    <?= form_open('accounting/updateCustomerCredit/' . (int) $row['person_id'], ['class' => 'form-inline']) ?>
                                        <?= csrf_field() ?>
                                        <input type="number" step="0.01" min="0" name="credit_limit" class="form-control input-sm" style="width:90px;" value="<?= esc($row['credit_limit'] ?? '') ?>" placeholder="Limit">
                                        <input type="number" min="0" name="credit_terms_days" class="form-control input-sm" style="width:65px;" value="<?= (int) $row['credit_terms_days'] ?>" placeholder="Days">
                                        <button type="submit" class="btn btn-default btn-xs">Save</button>
                                    <?= form_close() ?>
                                </td>
                                <td>
                                    <?= anchor('accounting/customerStatement/' . (int) $row['person_id'], 'Statement', ['class' => 'btn btn-info btn-xs']) ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

<?php elseif ($active_tab === 'customer_statement'): ?>
    <div id="toolbar" class="print_hide" style="margin-bottom: 15px;">
        <?= anchor('accounting/accountsReceivable', '&laquo; Back to Receivables', ['class' => 'btn btn-default btn-sm']) ?>
        <?= form_open('accounting/customerStatement/' . (int) $statement['customer']['person_id'], ['method' => 'get', 'class' => 'form-inline pull-right']) ?>
            <input type="date" name="start_date" class="form-control input-sm" value="<?= esc($start_date) ?>">
            <input type="date" name="end_date" class="form-control input-sm" value="<?= esc($end_date) ?>">
            <button type="submit" class="btn btn-primary btn-sm">Update Range</button>
        <?= form_close() ?>
    </div>

    <div class="panel panel-default">
        <div class="panel-heading">
            <strong>Customer Statement: <?= esc(trim(($statement['customer']['first_name'] ?? '') . ' ' . ($statement['customer']['last_name'] ?? ''))) ?></strong>
            <span class="pull-right"><?= esc($start_date) ?> to <?= esc($end_date) ?></span>
        </div>
        <div class="panel-body">
            <p>
                <strong>Credit Terms:</strong> <?= (int) ($statement['customer']['credit_terms_days'] ?? 30) ?> days
                &nbsp;|&nbsp;
                <strong>Credit Limit:</strong> <?= $statement['customer']['credit_limit'] !== null ? to_currency($statement['customer']['credit_limit']) : 'Unlimited' ?>
                &nbsp;|&nbsp;
                <strong>Opening Balance:</strong> <?= to_currency($statement['opening_balance']) ?>
            </p>
            <table class="table table-striped table-hover" data-toggle="table" data-search="true" data-show-export="true" data-pagination="true">
                <thead>
                    <tr>
                        <th>Date</th>
                        <th>Reference</th>
                        <th>Type</th>
                        <th>Description</th>
                        <th class="text-right">Charges (Debit)</th>
                        <th class="text-right">Payments/Credits</th>
                        <th class="text-right">Running Balance</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($statement['transactions'])): ?>
                        <tr><td colspan="7" class="text-center text-muted">No customer transactions in this date range.</td></tr>
                    <?php else: ?>
                        <?php foreach ($statement['transactions'] as $tx): ?>
                            <tr>
                                <td><?= esc($tx['date']) ?></td>
                                <td><?= esc($tx['reference']) ?></td>
                                <td><?= esc($tx['type']) ?></td>
                                <td><?= esc($tx['description']) ?></td>
                                <td class="text-right"><?= to_currency($tx['debit']) ?></td>
                                <td class="text-right"><?= to_currency($tx['credit']) ?></td>
                                <td class="text-right"><strong><?= to_currency($tx['balance']) ?></strong></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
                <tfoot>
                    <tr class="info">
                        <td colspan="6"><strong>Closing Balance Due</strong></td>
                        <td class="text-right"><strong><?= to_currency($statement['closing_balance']) ?></strong></td>
                    </tr>
                </tfoot>
            </table>
        </div>
    </div>

<?php elseif ($active_tab === 'accounts_payable'): ?>
    <div id="toolbar" class="print_hide" style="margin-bottom: 15px;">
        <?= form_open('accounting/accountsPayable', ['method' => 'get', 'class' => 'form-inline']) ?>
            <label>As of Date:&nbsp;</label>
            <input type="date" name="as_of_date" class="form-control input-sm" value="<?= esc($as_of_date) ?>">
            <button type="submit" class="btn btn-primary btn-sm">Refresh Payables</button>
        <?= form_close() ?>
    </div>

    <div class="panel panel-default">
        <div class="panel-heading"><strong>Supplier Payables Ageing</strong></div>
        <div class="panel-body">
            <table class="table table-striped table-hover" data-toggle="table" data-search="true" data-show-export="true" data-pagination="true">
                <thead>
                    <tr>
                        <th>Supplier</th>
                        <th class="text-right">Current</th>
                        <th class="text-right">1-30d</th>
                        <th class="text-right">31-60d</th>
                        <th class="text-right">61-90d</th>
                        <th class="text-right">&gt;90d</th>
                        <th class="text-right">Total Liability</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($ap['supplier_aging'])): ?>
                        <tr><td colspan="7" class="text-center text-muted">No unpaid supplier invoices.</td></tr>
                    <?php else: ?>
                        <?php foreach ($ap['supplier_aging'] as $s): ?>
                            <tr>
                                <td><strong><?= esc($s['supplier_name']) ?></strong></td>
                                <td class="text-right"><?= to_currency($s['current']) ?></td>
                                <td class="text-right"><?= to_currency($s['1_30']) ?></td>
                                <td class="text-right"><?= to_currency($s['31_60']) ?></td>
                                <td class="text-right"><?= to_currency($s['61_90']) ?></td>
                                <td class="text-right"><?= to_currency($s['over_90']) ?></td>
                                <td class="text-right"><strong><?= to_currency($s['total']) ?></strong></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <div class="panel panel-default">
        <div class="panel-heading"><strong>Supplier Invoices & Payment Scheduling</strong></div>
        <div class="panel-body">
            <table class="table table-striped table-hover" data-toggle="table" data-search="true" data-show-export="true" data-pagination="true">
                <thead>
                    <tr>
                        <th>Invoice #</th>
                        <th>PO #</th>
                        <th>Supplier</th>
                        <th>Invoice Date</th>
                        <th>Due Date</th>
                        <th class="text-right">Amount</th>
                        <th class="text-right">Paid</th>
                        <th class="text-right">Outstanding</th>
                        <th>Status</th>
                        <th>Schedule Payment</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($ap['bills'])): ?>
                        <tr><td colspan="10" class="text-center text-muted">No supplier invoices recorded.</td></tr>
                    <?php else: ?>
                        <?php foreach ($ap['bills'] as $b): ?>
                            <tr>
                                <td><strong><?= esc($b['invoice_number']) ?></strong></td>
                                <td><?= esc($b['order_number'] ?? '-') ?></td>
                                <td><?= esc($b['company_name'] ?: trim(($b['first_name'] ?? '') . ' ' . ($b['last_name'] ?? ''))) ?></td>
                                <td><?= esc($b['invoice_date']) ?></td>
                                <td><?= esc($b['due_date_effective']) ?></td>
                                <td class="text-right"><?= to_currency($b['invoice_amount']) ?></td>
                                <td class="text-right"><?= to_currency($b['paid_amount']) ?></td>
                                <td class="text-right"><strong><?= to_currency($b['outstanding']) ?></strong></td>
                                <td><span class="label label-<?= $b['payment_status'] === 'paid' ? 'success' : 'warning' ?>"><?= esc(strtoupper($b['payment_status'])) ?></span></td>
                                <td>
                                    <?php if ($b['outstanding'] > 0): ?>
                                        <?= form_open('accounting/scheduleSupplierPayment', ['class' => 'form-inline']) ?>
                                            <?= csrf_field() ?>
                                            <input type="hidden" name="supplier_id" value="<?= (int) $b['supplier_id'] ?>">
                                            <input type="hidden" name="po_invoice_id" value="<?= (int) $b['invoice_id'] ?>">
                                            <input type="date" name="scheduled_date" class="form-control input-sm" value="<?= esc($b['due_date_effective']) ?>">
                                            <input type="number" step="0.01" min="0.01" name="amount" class="form-control input-sm" style="width:90px;" value="<?= esc($b['outstanding']) ?>">
                                            <select name="cash_account_id" class="form-control input-sm">
                                                <?php foreach ($cash_accounts as $ca): ?>
                                                    <option value="<?= (int) $ca['cash_account_id'] ?>"><?= esc($ca['account_name']) ?></option>
                                                <?php endforeach; ?>
                                            </select>
                                            <label class="small"><input type="checkbox" name="submit_for_auth" value="1" checked> Request Auth</label>
                                            <button type="submit" class="btn btn-primary btn-xs">Schedule</button>
                                        <?= form_close() ?>
                                    <?php else: ?>
                                        <span class="text-muted">Settled</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <div class="panel panel-default">
        <div class="panel-heading"><strong>Payment Schedules</strong></div>
        <div class="panel-body">
            <table class="table table-bordered table-condensed">
                <thead><tr><th>Due Date</th><th>Supplier</th><th>Invoice</th><th class="text-right">Amount</th><th>Status</th><th>Notes</th></tr></thead>
                <tbody>
                    <?php if (empty($ap['schedules'])): ?>
                        <tr><td colspan="6" class="text-center text-muted">No scheduled supplier payments.</td></tr>
                    <?php else: ?>
                        <?php foreach ($ap['schedules'] as $sch): ?>
                            <tr>
                                <td><?= esc($sch['due_date']) ?></td>
                                <td><?= esc($sch['company_name'] ?? '-') ?></td>
                                <td><?= esc($sch['invoice_number'] ?? '-') ?></td>
                                <td class="text-right"><?= to_currency($sch['amount_due']) ?></td>
                                <td><span class="label label-info"><?= esc(strtoupper($sch['status'])) ?></span></td>
                                <td><?= esc($sch['notes'] ?? '') ?></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
<?php endif; ?>
