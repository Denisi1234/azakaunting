<?= view('partial/header') ?>

<style>
.accounting-nav-tabs {
    display: flex;
    flex-wrap: wrap;
}
.panel-body {
    overflow-x: auto;
}
.table td.text-right,
.table th.text-right {
    white-space: nowrap;
}
@media (min-width: 768px) {
    #accounting_period_lock_wrap.collapse {
        display: inline-block !important;
        height: auto !important;
        visibility: visible !important;
    }
}
@media (max-width: 767px) {
    #title_bar.accounting-toolbar {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        gap: 8px;
        height: auto;
        margin-bottom: 12px;
    }
    #title_bar.accounting-toolbar .pull-right {
        float: none !important;
        margin-right: 0 !important;
    }
    #title_bar.accounting-toolbar .btn {
        height: auto;
        line-height: 1.5;
    }
    #title_bar.accounting-toolbar form.form-inline {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        gap: 6px;
        width: 100%;
    }
    #title_bar.accounting-toolbar form.form-inline .form-control {
        width: auto;
        flex: 1 1 140px;
    }
}
</style>

<div id="title_bar" class="btn-toolbar print_hide accounting-toolbar">
    <button onclick="window.print();" class="btn btn-info btn-sm pull-right">
        <span class="glyphicon glyphicon-print">&nbsp;</span><?= lang('Common.print') ?>
    </button>
    <button type="button" class="btn btn-default btn-sm visible-xs-inline-block" data-toggle="collapse" data-target="#accounting_period_lock_wrap" aria-expanded="false">
        <span class="glyphicon glyphicon-lock">&nbsp;</span>Period Lock
    </button>
    <div id="accounting_period_lock_wrap" class="collapse in-desktop pull-right" style="margin-right:10px;">
        <?= form_open('accounting/setLockDate', ['class' => 'form-inline']) ?>
            <?= csrf_field() ?>
            <label class="small text-muted">Period Lock Date:&nbsp;</label>
            <input type="date" name="accounting_lock_date" class="form-control input-sm" value="<?= esc($lock_date ?? '') ?>">
            <button type="submit" class="btn btn-warning btn-sm">
                <span class="glyphicon glyphicon-lock">&nbsp;</span>Lock Period
            </button>
        <?= form_close() ?>
    </div>
</div>

<?php if (! empty($success)): ?>
    <div class="alert alert-success alert-dismissible print_hide">
        <button type="button" class="close" data-dismiss="alert">&times;</button>
        <?= esc($success) ?>
    </div>
<?php endif; ?>
<?php if (! empty($error)): ?>
    <div class="alert alert-danger alert-dismissible print_hide">
        <button type="button" class="close" data-dismiss="alert">&times;</button>
        <?= esc($error) ?>
    </div>
<?php endif; ?>

<?php
$isStatementsActive = in_array($active_tab, ['profit_loss', 'balance_sheet', 'cash_flow', 'trial_balance'], true);
$isLedgerActive     = in_array($active_tab, ['general_ledger', 'chart_of_accounts', 'account_groups', 'accounting_settings', 'renewal_alerts', 'journal_entries', 'journal_types', 'periods'], true);
$isArApActive       = in_array($active_tab, ['accounts_receivable', 'customer_statement', 'accounts_payable'], true);
$isTreasuryActive   = in_array($active_tab, ['cash_bank', 'bank_reconciliation', 'petty_cash', 'multi_currency'], true);
$isControlsActive   = in_array($active_tab, ['budgets', 'fixed_assets', 'tax_compliance', 'controls'], true);

$accountingTabLabels = [
    'profit_loss'         => 'Profit & Loss (P&L)',
    'balance_sheet'       => 'Balance Sheet',
    'cash_flow'           => 'Cash Flow Statement',
    'trial_balance'       => 'Trial Balance',
    'general_ledger'      => 'General Ledger',
    'chart_of_accounts'   => 'Chart of Accounts (COA)',
    'account_groups'      => 'Account Classes & Groups',
    'accounting_settings' => 'Accounting Settings',
    'renewal_alerts'      => 'Account Renewal Alerts',
    'journal_entries'     => 'Manage Journal',
    'journal_types'       => 'Journal Transaction Types',
    'periods'             => 'Periods & Close',
    'accounts_receivable' => 'Accounts Receivable & Credit',
    'customer_statement'  => 'Accounts Receivable & Credit',
    'accounts_payable'    => 'Accounts Payable & Schedules',
    'cash_bank'           => 'Cash & Bank',
    'bank_reconciliation' => 'Bank Reconciliation',
    'petty_cash'          => 'Petty Cash',
    'multi_currency'      => 'Multi-Currency / FX',
    'budgets'             => 'Budgets & Cost Centres',
    'fixed_assets'        => 'Fixed Assets',
    'tax_compliance'      => 'Tax & Compliance',
    'controls'            => 'Controls & Audit',
];
$activeAccountingLabel = $accountingTabLabels[$active_tab] ?? 'Accounting';
?>

<div class="dropdown visible-xs print_hide" style="margin-bottom: 12px;">
    <button type="button"
        class="btn btn-default btn-block dropdown-toggle"
        data-toggle="dropdown"
        aria-haspopup="true"
        aria-expanded="false"
        style="display: flex; align-items: center; justify-content: space-between; text-align: left;">
        <span><span class="glyphicon glyphicon-stats">&nbsp;</span><?= esc($activeAccountingLabel) ?></span>
        <span class="caret"></span>
    </button>
    <ul class="dropdown-menu" style="width: 100%; max-height: 70vh; overflow-y: auto;">
        <li class="dropdown-header">Financial Statements</li>
        <li class="<?= $active_tab === 'profit_loss' ? 'active' : '' ?>"><?= anchor('accounting/profitLoss?start_date=' . ($start_date ?? '') . '&end_date=' . ($end_date ?? ''), 'Profit &amp; Loss (P&amp;L)') ?></li>
        <li class="<?= $active_tab === 'balance_sheet' ? 'active' : '' ?>"><?= anchor('accounting/balanceSheet?end_date=' . ($as_of_date ?? date('Y-m-d')), 'Balance Sheet') ?></li>
        <li class="<?= $active_tab === 'cash_flow' ? 'active' : '' ?>"><?= anchor('accounting/cashFlow?start_date=' . ($start_date ?? '') . '&end_date=' . ($end_date ?? ''), 'Cash Flow Statement') ?></li>
        <li class="<?= $active_tab === 'trial_balance' ? 'active' : '' ?>"><?= anchor('accounting/trialBalance?end_date=' . ($as_of_date ?? date('Y-m-d')), 'Trial Balance') ?></li>
        <li role="separator" class="divider"></li>
        <li class="dropdown-header">General Ledger</li>
        <li class="<?= $active_tab === 'general_ledger' ? 'active' : '' ?>"><?= anchor('accounting/generalLedger', 'General Ledger') ?></li>
        <li class="<?= $active_tab === 'chart_of_accounts' ? 'active' : '' ?>"><?= anchor('accounting/chartOfAccounts', 'Chart of Accounts (COA)') ?></li>
        <li class="<?= $active_tab === 'account_groups' ? 'active' : '' ?>"><?= anchor('accounting/accountGroups', 'Account Classes &amp; Groups') ?></li>
        <li class="<?= $active_tab === 'accounting_settings' ? 'active' : '' ?>"><?= anchor('accounting/accountingSettings', 'Accounting Settings') ?></li>
        <li class="<?= $active_tab === 'renewal_alerts' ? 'active' : '' ?>"><?= anchor('accounting/renewalAlerts', 'Account Renewal Alerts') ?></li>
        <li class="<?= $active_tab === 'journal_entries' ? 'active' : '' ?>"><?= anchor('accounting/journalEntries', 'Manage Journal') ?></li>
        <li class="<?= $active_tab === 'journal_types' ? 'active' : '' ?>"><?= anchor('accounting/journalTypes', 'Journal Transaction Types') ?></li>
        <li class="<?= $active_tab === 'periods' ? 'active' : '' ?>"><?= anchor('accounting/periods', 'Periods &amp; Close') ?></li>
        <li role="separator" class="divider"></li>
        <li class="dropdown-header">AR &amp; AP</li>
        <li class="<?= in_array($active_tab, ['accounts_receivable', 'customer_statement'], true) ? 'active' : '' ?>"><?= anchor('accounting/accountsReceivable', 'Accounts Receivable &amp; Credit') ?></li>
        <li class="<?= $active_tab === 'accounts_payable' ? 'active' : '' ?>"><?= anchor('accounting/accountsPayable', 'Accounts Payable &amp; Schedules') ?></li>
        <li role="separator" class="divider"></li>
        <li class="dropdown-header">Treasury &amp; Banking</li>
        <li class="<?= $active_tab === 'cash_bank' ? 'active' : '' ?>"><?= anchor('accounting/cashBank', 'Cash &amp; Bank') ?></li>
        <li class="<?= $active_tab === 'bank_reconciliation' ? 'active' : '' ?>"><?= anchor('accounting/bankReconciliation?start_date=' . ($start_date ?? '') . '&end_date=' . ($end_date ?? ''), 'Bank Reconciliation') ?></li>
        <li class="<?= $active_tab === 'petty_cash' ? 'active' : '' ?>"><?= anchor('accounting/pettyCash', 'Petty Cash') ?></li>
        <li class="<?= $active_tab === 'multi_currency' ? 'active' : '' ?>"><?= anchor('accounting/multiCurrency', 'Multi-Currency / FX') ?></li>
        <li role="separator" class="divider"></li>
        <li class="dropdown-header">Controls &amp; Compliance</li>
        <li class="<?= $active_tab === 'budgets' ? 'active' : '' ?>"><?= anchor('accounting/budgets', 'Budgets &amp; Cost Centres') ?></li>
        <li class="<?= $active_tab === 'fixed_assets' ? 'active' : '' ?>"><?= anchor('accounting/fixedAssets', 'Fixed Assets') ?></li>
        <li class="<?= $active_tab === 'tax_compliance' ? 'active' : '' ?>"><?= anchor('accounting/taxCompliance', 'Tax &amp; Compliance') ?></li>
        <li class="<?= $active_tab === 'controls' ? 'active' : '' ?>"><?= anchor('accounting/controls', 'Controls &amp; Audit') ?></li>
    </ul>
</div>

<ul class="nav nav-tabs accounting-dropdown-tabs hidden-xs print_hide accounting-nav-tabs" style="margin-bottom: 16px;">
    <li class="dropdown <?= $isStatementsActive ? 'active' : '' ?>">
        <a href="#" class="dropdown-toggle" data-toggle="dropdown" role="button" aria-haspopup="true" aria-expanded="false">
            <span class="glyphicon glyphicon-stats">&nbsp;</span>Financial Statements <span class="caret"></span>
        </a>
        <ul class="dropdown-menu">
            <li class="<?= $active_tab === 'profit_loss' ? 'active' : '' ?>">
                <?= anchor('accounting/profitLoss?start_date=' . ($start_date ?? '') . '&end_date=' . ($end_date ?? ''), 'Profit &amp; Loss (P&amp;L)') ?>
            </li>
            <li class="<?= $active_tab === 'balance_sheet' ? 'active' : '' ?>">
                <?= anchor('accounting/balanceSheet?end_date=' . ($as_of_date ?? date('Y-m-d')), 'Balance Sheet') ?>
            </li>
            <li class="<?= $active_tab === 'cash_flow' ? 'active' : '' ?>">
                <?= anchor('accounting/cashFlow?start_date=' . ($start_date ?? '') . '&end_date=' . ($end_date ?? ''), 'Cash Flow Statement') ?>
            </li>
            <li class="<?= $active_tab === 'trial_balance' ? 'active' : '' ?>">
                <?= anchor('accounting/trialBalance?end_date=' . ($as_of_date ?? date('Y-m-d')), 'Trial Balance') ?>
            </li>
        </ul>
    </li>

    <li class="dropdown <?= $isLedgerActive ? 'active' : '' ?>">
        <a href="#" class="dropdown-toggle" data-toggle="dropdown" role="button" aria-haspopup="true" aria-expanded="false">
            <span class="glyphicon glyphicon-book">&nbsp;</span>General Ledger <span class="caret"></span>
        </a>
        <ul class="dropdown-menu">
            <li class="<?= $active_tab === 'general_ledger' ? 'active' : '' ?>">
                <?= anchor('accounting/generalLedger', 'General Ledger') ?>
            </li>
            <li class="<?= $active_tab === 'chart_of_accounts' ? 'active' : '' ?>">
                <?= anchor('accounting/chartOfAccounts', 'Chart of Accounts (COA)') ?>
            </li>
            <li class="<?= $active_tab === 'account_groups' ? 'active' : '' ?>">
                <?= anchor('accounting/accountGroups', 'Account Classes &amp; Groups') ?>
            </li>
            <li class="<?= $active_tab === 'accounting_settings' ? 'active' : '' ?>">
                <?= anchor('accounting/accountingSettings', 'Accounting Settings') ?>
            </li>
            <li class="<?= $active_tab === 'renewal_alerts' ? 'active' : '' ?>">
                <?= anchor('accounting/renewalAlerts', 'Account Renewal Alerts') ?>
            </li>
            <li role="separator" class="divider"></li>
            <li class="<?= $active_tab === 'journal_entries' ? 'active' : '' ?>">
                <?= anchor('accounting/journalEntries', 'Manage Journal') ?>
            </li>
            <li class="<?= $active_tab === 'journal_types' ? 'active' : '' ?>">
                <?= anchor('accounting/journalTypes', 'Journal Transaction Types') ?>
            </li>
            <li class="<?= $active_tab === 'periods' ? 'active' : '' ?>">
                <?= anchor('accounting/periods', 'Periods &amp; Close') ?>
            </li>
        </ul>
    </li>

    <li class="dropdown <?= $isArApActive ? 'active' : '' ?>">
        <a href="#" class="dropdown-toggle" data-toggle="dropdown" role="button" aria-haspopup="true" aria-expanded="false">
            <span class="glyphicon glyphicon-transfer">&nbsp;</span>AR &amp; AP <span class="caret"></span>
        </a>
        <ul class="dropdown-menu">
            <li class="<?= in_array($active_tab, ['accounts_receivable', 'customer_statement'], true) ? 'active' : '' ?>">
                <?= anchor('accounting/accountsReceivable', 'Accounts Receivable &amp; Credit') ?>
            </li>
            <li class="<?= $active_tab === 'accounts_payable' ? 'active' : '' ?>">
                <?= anchor('accounting/accountsPayable', 'Accounts Payable &amp; Schedules') ?>
            </li>
        </ul>
    </li>

    <li class="dropdown <?= $isTreasuryActive ? 'active' : '' ?>">
        <a href="#" class="dropdown-toggle" data-toggle="dropdown" role="button" aria-haspopup="true" aria-expanded="false">
            <span class="glyphicon glyphicon-piggy-bank">&nbsp;</span>Treasury &amp; Banking <span class="caret"></span>
        </a>
        <ul class="dropdown-menu">
            <li class="<?= $active_tab === 'cash_bank' ? 'active' : '' ?>">
                <?= anchor('accounting/cashBank', 'Cash &amp; Bank') ?>
            </li>
            <li class="<?= $active_tab === 'bank_reconciliation' ? 'active' : '' ?>">
                <?= anchor('accounting/bankReconciliation?start_date=' . ($start_date ?? '') . '&end_date=' . ($end_date ?? ''), 'Bank Reconciliation') ?>
            </li>
            <li class="<?= $active_tab === 'petty_cash' ? 'active' : '' ?>">
                <?= anchor('accounting/pettyCash', 'Petty Cash') ?>
            </li>
            <li class="<?= $active_tab === 'multi_currency' ? 'active' : '' ?>">
                <?= anchor('accounting/multiCurrency', 'Multi-Currency / FX') ?>
            </li>
        </ul>
    </li>

    <li class="dropdown <?= $isControlsActive ? 'active' : '' ?>">
        <a href="#" class="dropdown-toggle" data-toggle="dropdown" role="button" aria-haspopup="true" aria-expanded="false">
            <span class="glyphicon glyphicon-tasks">&nbsp;</span>Controls &amp; Compliance <span class="caret"></span>
        </a>
        <ul class="dropdown-menu">
            <li class="<?= $active_tab === 'budgets' ? 'active' : '' ?>">
                <?= anchor('accounting/budgets', 'Budgets &amp; Cost Centres') ?>
            </li>
            <li class="<?= $active_tab === 'fixed_assets' ? 'active' : '' ?>">
                <?= anchor('accounting/fixedAssets', 'Fixed Assets') ?>
            </li>
            <li class="<?= $active_tab === 'tax_compliance' ? 'active' : '' ?>">
                <?= anchor('accounting/taxCompliance', 'Tax &amp; Compliance') ?>
            </li>
            <li class="<?= $active_tab === 'controls' ? 'active' : '' ?>">
                <?= anchor('accounting/controls', 'Controls &amp; Audit') ?>
            </li>
        </ul>
    </li>
</ul>

<?php if ($active_tab === 'profit_loss'): ?>
    <div id="toolbar" class="print_hide" style="margin-bottom: 15px;">
        <?= form_open('accounting/profitLoss', ['method' => 'get', 'class' => 'form-inline']) ?>
            <div class="form-group form-group-sm">
                <label>From:&nbsp;</label>
                <input type="date" name="start_date" class="form-control input-sm" value="<?= esc($start_date) ?>">
            </div>
            <div class="form-group form-group-sm">
                <label>&nbsp;To:&nbsp;</label>
                <input type="date" name="end_date" class="form-control input-sm" value="<?= esc($end_date) ?>">
            </div>
            <?php if (! empty($cost_centres)): ?>
                <div class="form-group form-group-sm">
                    <label>&nbsp;Cost Centre:&nbsp;</label>
                    <select name="cost_centre_id" class="form-control input-sm">
                        <option value="0">All</option>
                        <?php foreach ($cost_centres as $cc): ?>
                            <option value="<?= (int) $cc['cost_centre_id'] ?>" <?= (int) ($filter_cost_centre_id ?? 0) === (int) $cc['cost_centre_id'] ? 'selected' : '' ?>>
                                <?= esc($cc['code'] . ' - ' . $cc['name']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
            <?php endif; ?>
            <?php if (! empty($departments)): ?>
                <div class="form-group form-group-sm">
                    <label>&nbsp;Department:&nbsp;</label>
                    <select name="department_id" class="form-control input-sm">
                        <option value="0">All</option>
                        <?php foreach ($departments as $d): ?>
                            <option value="<?= (int) $d['department_id'] ?>" <?= (int) ($filter_department_id ?? 0) === (int) $d['department_id'] ? 'selected' : '' ?>>
                                <?= esc($d['name']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
            <?php endif; ?>
            <button type="submit" class="btn btn-primary btn-sm">
                <span class="glyphicon glyphicon-search">&nbsp;</span>Filter
            </button>
        <?= form_close() ?>
    </div>

    <div class="row">
        <div class="col-md-6">
            <div class="panel panel-default">
                <div class="panel-heading text-center">
                    <h3 class="panel-title" style="font-size: 16px; font-weight: bold;">
                        Operational Profit &amp; Loss (POS &amp; Expenses)
                    </h3>
                    <small class="text-muted">For Period: <?= esc($start_date) ?> to <?= esc($end_date) ?> &nbsp;<span class="label label-info">Basis: Accrual</span></small>
                </div>
                <div class="panel-body">
                    <table class="table table-bordered table-striped" data-toggle="table" data-search="false" data-show-export="true" data-export-types="['json', 'xml', 'csv', 'txt', 'sql', 'excel', 'pdf']" data-pagination="false">
                        <thead>
                            <tr style="background-color: #f5f5f5;">
                                <th>Account Category</th>
                                <th style="width: 32%; text-align: right;">Amount (<?= esc($config['currency_symbol']) ?>)</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr class="active"><td colspan="2"><strong>1. Operating Revenue (Sales)</strong></td></tr>
                            <tr>
                                <td style="padding-left: 25px;">Gross Sales Revenue</td>
                                <td style="text-align: right;"><?= to_currency($gross_sales) ?></td>
                            </tr>
                            <tr>
                                <td style="padding-left: 25px;">Less: Sales Discounts &amp; Allowances</td>
                                <td style="text-align: right; color: #a94442;">-<?= to_currency($discounts) ?></td>
                            </tr>
                            <tr style="font-weight: bold;">
                                <td style="padding-left: 15px;">Net Sales Revenue</td>
                                <td style="text-align: right;"><?= to_currency($net_sales) ?></td>
                            </tr>
                            <tr class="active"><td colspan="2"><strong>2. Cost of Goods Sold (COGS)</strong></td></tr>
                            <tr>
                                <td style="padding-left: 25px;">Direct Merchandise Cost</td>
                                <td style="text-align: right; color: #a94442;">-<?= to_currency($cogs) ?></td>
                            </tr>
                            <tr style="font-weight: bold; background-color: #dff0d8;">
                                <td>Gross Operating Profit</td>
                                <td style="text-align: right; color: #3c763d;"><?= to_currency($gross_profit) ?></td>
                            </tr>
                            <tr class="active"><td colspan="2"><strong>3. Operating Expenses (Overhead)</strong></td></tr>
                            <?php if (empty($expense_rows)): ?>
                                <tr><td colspan="2" class="text-center text-muted">No expenses recorded in this date range.</td></tr>
                            <?php else: ?>
                                <?php foreach ($expense_rows as $exp): ?>
                                    <tr>
                                        <td style="padding-left: 25px;"><?= esc($exp['category_name'] ?: 'Uncategorized') ?></td>
                                        <td style="text-align: right; color: #a94442;">-<?= to_currency($exp['category_total']) ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                            <tr style="font-weight: bold;">
                                <td style="padding-left: 15px;">Total Operating Expenses</td>
                                <td style="text-align: right; color: #a94442;">-<?= to_currency($total_expenses) ?></td>
                            </tr>
                            <tr style="font-weight: bold; background-color: <?= $net_operating_profit >= 0 ? '#d9edf7' : '#f2dede' ?>;">
                                <td>Net Operating Income / (Loss)</td>
                                <td style="text-align: right;"><?= to_currency($net_operating_profit) ?></td>
                            </tr>
                            <tr class="text-muted" style="font-size: 12px;">
                                <td>Statutory Output VAT Collected</td>
                                <td style="text-align: right;"><?= to_currency($total_tax) ?></td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <div class="col-md-6">
            <div class="panel panel-info">
                <div class="panel-heading text-center">
                    <h3 class="panel-title" style="font-size: 16px; font-weight: bold;">
                        General Ledger Income Statement (Posted Double-Entry)
                    </h3>
                    <small class="text-muted"><?= esc($ledger_pl['start_date']) ?> to <?= esc($ledger_pl['end_date']) ?> &nbsp;<span class="label label-info">Basis: Accrual</span></small>
                </div>
                <div class="panel-body">
                    <table class="table table-bordered table-striped" data-toggle="table" data-search="false" data-show-export="true" data-export-types="['json', 'xml', 'csv', 'txt', 'sql', 'excel', 'pdf']" data-pagination="false">
                        <thead>
                            <tr><th>GL Account</th><th class="text-right">Amount</th></tr>
                        </thead>
                        <tbody>
                            <tr class="active"><td colspan="2"><strong>Revenue Accounts</strong></td></tr>
                            <?php foreach ($ledger_pl['revenue_lines'] as $rl): ?>
                                <?php $rlLabel = esc($rl['account_code'] . ' - ' . $rl['account_name']); ?>
                                <tr>
                                    <td>
                                        <?php if (! empty($rl['account_id'])): ?>
                                            <?= anchor('accounting/generalLedger?account_id=' . (int) $rl['account_id'] . '&start_date=' . urlencode((string) $ledger_pl['start_date']) . '&end_date=' . urlencode((string) $ledger_pl['end_date']), $rlLabel, ['title' => 'View General Ledger transactions']) ?>
                                        <?php else: ?>
                                            <?= $rlLabel ?>
                                        <?php endif; ?>
                                    </td>
                                    <td class="text-right"><?= to_currency($rl['amount']) ?></td>
                                </tr>
                            <?php endforeach; ?>
                            <tr style="font-weight:bold;">
                                <td>Total GL Revenue</td>
                                <td class="text-right"><?= to_currency($ledger_pl['total_revenue']) ?></td>
                            </tr>

                            <tr class="active"><td colspan="2"><strong>Cost of Goods Sold (5xxx)</strong></td></tr>
                            <?php foreach ($ledger_pl['cogs_lines'] as $cl): ?>
                                <?php $clLabel = esc($cl['account_code'] . ' - ' . $cl['account_name']); ?>
                                <tr>
                                    <td>
                                        <?php if (! empty($cl['account_id'])): ?>
                                            <?= anchor('accounting/generalLedger?account_id=' . (int) $cl['account_id'] . '&start_date=' . urlencode((string) $ledger_pl['start_date']) . '&end_date=' . urlencode((string) $ledger_pl['end_date']), $clLabel, ['title' => 'View General Ledger transactions']) ?>
                                        <?php else: ?>
                                            <?= $clLabel ?>
                                        <?php endif; ?>
                                    </td>
                                    <td class="text-right text-danger">-<?= to_currency($cl['amount']) ?></td>
                                </tr>
                            <?php endforeach; ?>
                            <tr class="success" style="font-weight:bold;">
                                <td>GL Gross Profit</td>
                                <td class="text-right"><?= to_currency($ledger_pl['gross_profit']) ?></td>
                            </tr>

                            <tr class="active"><td colspan="2"><strong>Operating &amp; Admin Expenses</strong></td></tr>
                            <?php foreach ($ledger_pl['expense_lines'] as $el): ?>
                                <?php $elLabel = esc($el['account_code'] . ' - ' . $el['account_name']); ?>
                                <tr>
                                    <td>
                                        <?php if (! empty($el['account_id'])): ?>
                                            <?= anchor('accounting/generalLedger?account_id=' . (int) $el['account_id'] . '&start_date=' . urlencode((string) $ledger_pl['start_date']) . '&end_date=' . urlencode((string) $ledger_pl['end_date']), $elLabel, ['title' => 'View General Ledger transactions']) ?>
                                        <?php else: ?>
                                            <?= $elLabel ?>
                                        <?php endif; ?>
                                    </td>
                                    <td class="text-right text-danger">-<?= to_currency($el['amount']) ?></td>
                                </tr>
                            <?php endforeach; ?>
                            <tr class="info" style="font-weight:bold; font-size:15px;">
                                <td>GL Net Profit / (Loss)</td>
                                <td class="text-right"><?= to_currency($ledger_pl['net_profit']) ?></td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

<?php elseif ($active_tab === 'balance_sheet'): ?>
    <div id="toolbar" class="print_hide" style="margin-bottom: 15px;">
        <?= form_open('accounting/balanceSheet', ['method' => 'get', 'class' => 'form-inline']) ?>
            <div class="form-group form-group-sm">
                <label>As of Date:&nbsp;</label>
                <input type="date" name="end_date" class="form-control input-sm" value="<?= esc($as_of_date) ?>">
            </div>
            <button type="submit" class="btn btn-primary btn-sm">
                <span class="glyphicon glyphicon-search">&nbsp;</span>View
            </button>
        <?= form_close() ?>
    </div>

    <div class="row">
        <div class="col-md-6">
            <div class="panel panel-default">
                <div class="panel-heading text-center">
                    <h3 class="panel-title" style="font-size: 16px; font-weight: bold;">
                        Statement of Financial Position (Operational Summary)
                        <span class="label label-primary" style="margin-left: 6px; font-size: 11px; vertical-align: middle;">Basis: Accrual</span>
                    </h3>
                    <small class="text-muted">As of <?= esc($as_of_date) ?></small>
                </div>
                <div class="panel-body">
                    <table class="table table-striped table-hover table-condensed">
                        <tbody>
                            <tr class="info"><td colspan="2"><strong>ASSETS</strong></td></tr>
                            <tr><td>Cash on Hand</td><td class="text-right"><?= to_currency($cash_on_hand) ?></td></tr>
                            <tr><td>Bank &amp; Mobile Money Accounts</td><td class="text-right"><?= to_currency($total_bank_digital) ?></td></tr>
                            <tr><td>Merchandise Inventory Valuation</td><td class="text-right"><?= to_currency($inventory_valuation) ?></td></tr>
                            <tr><td>Accounts Receivable</td><td class="text-right"><?= to_currency($accounts_receivable) ?></td></tr>
                            <tr><td>Fixed Assets (Net)</td><td class="text-right"><?= to_currency($net_fixed_assets) ?></td></tr>
                            <tr style="font-weight:bold;"><td>TOTAL ASSETS</td><td class="text-right"><?= to_currency($total_assets) ?></td></tr>

                            <tr class="warning"><td colspan="2"><strong>LIABILITIES &amp; EQUITY</strong></td></tr>
                            <tr><td>Sales Tax Payable</td><td class="text-right"><?= to_currency($tax_payable) ?></td></tr>
                            <tr><td>Accounts Payable (Open Supplier Invoices)</td><td class="text-right"><?= to_currency($accounts_payable) ?></td></tr>
                            <tr><td>Retained Operating Earnings</td><td class="text-right"><?= to_currency($retained_earnings) ?></td></tr>
                            <tr><td>Owner Capital &amp; Net Valuation Equity</td><td class="text-right"><?= to_currency($owner_equity - $retained_earnings) ?></td></tr>
                            <tr style="font-weight:bold;"><td>TOTAL LIABILITIES &amp; EQUITY</td><td class="text-right"><?= to_currency($total_equity_liab) ?></td></tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <div class="col-md-6">
            <div class="panel panel-info">
                <div class="panel-heading text-center">
                    <h3 class="panel-title" style="font-size: 16px; font-weight: bold;">
                        General Ledger Balance Sheet
                        <span class="label label-<?= ! empty($ledger_bs['is_balanced']) ? 'success' : 'warning' ?>">
                            <?= ! empty($ledger_bs['is_balanced']) ? 'Balanced' : 'Unbalanced' ?>
                        </span>
                    </h3>
                    <small class="text-muted">As of <?= esc($ledger_bs['as_of_date']) ?></small>
                </div>
                <div class="panel-body">
                    <table class="table table-bordered table-condensed">
                        <tbody>
                            <tr class="info"><td colspan="2"><strong>GL Assets</strong></td></tr>
                            <?php foreach ($ledger_bs['assets'] as $a): ?>
                                <tr>
                                    <td><?= esc($a['account_code'] . ' - ' . $a['account_name']) ?></td>
                                    <td class="text-right"><?= to_currency($a['balance']) ?></td>
                                </tr>
                            <?php endforeach; ?>
                            <tr style="font-weight:bold;"><td>Total GL Assets</td><td class="text-right"><?= to_currency($ledger_bs['total_assets']) ?></td></tr>

                            <tr class="warning"><td colspan="2"><strong>GL Liabilities</strong></td></tr>
                            <?php foreach ($ledger_bs['liabilities'] as $l): ?>
                                <tr>
                                    <td><?= esc($l['account_code'] . ' - ' . $l['account_name']) ?></td>
                                    <td class="text-right"><?= to_currency($l['balance']) ?></td>
                                </tr>
                            <?php endforeach; ?>
                            <tr style="font-weight:bold;"><td>Total GL Liabilities</td><td class="text-right"><?= to_currency($ledger_bs['total_liabilities']) ?></td></tr>

                            <tr class="active"><td colspan="2"><strong>GL Equity &amp; Current Earnings</strong></td></tr>
                            <?php foreach ($ledger_bs['equity'] as $e): ?>
                                <tr>
                                    <td><?= esc($e['account_code'] . ' - ' . $e['account_name']) ?></td>
                                    <td class="text-right"><?= to_currency($e['balance']) ?></td>
                                </tr>
                            <?php endforeach; ?>
                            <tr>
                                <td>Current Period Unclosed Earnings</td>
                                <td class="text-right"><?= to_currency($ledger_bs['current_net_earnings']) ?></td>
                            </tr>
                            <tr style="font-weight:bold;"><td>Total GL Liabilities &amp; Equity</td><td class="text-right"><?= to_currency($ledger_bs['total_liabilities_equity']) ?></td></tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <?php if (! empty($aging)): ?>
        <div class="panel panel-default">
            <div class="panel-heading"><strong>Receivables &amp; Payables Aging Schedule (As of <?= esc($as_of_date) ?>)</strong></div>
            <div class="panel-body">
                <table class="table table-bordered table-condensed">
                    <thead>
                        <tr>
                            <th>Category</th>
                            <th class="text-right">Current</th>
                            <th class="text-right">1-30 Days</th>
                            <th class="text-right">31-60 Days</th>
                            <th class="text-right">61-90 Days</th>
                            <th class="text-right">Over 90 Days</th>
                            <th class="text-right">Total</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr>
                            <td><strong>Accounts Receivable (AR)</strong></td>
                            <td class="text-right"><?= to_currency($aging['ar_buckets']['current']) ?></td>
                            <td class="text-right"><?= to_currency($aging['ar_buckets']['1_30']) ?></td>
                            <td class="text-right"><?= to_currency($aging['ar_buckets']['31_60']) ?></td>
                            <td class="text-right"><?= to_currency($aging['ar_buckets']['61_90']) ?></td>
                            <td class="text-right"><?= to_currency($aging['ar_buckets']['over_90']) ?></td>
                            <td class="text-right"><strong><?= to_currency($aging['ar_buckets']['total']) ?></strong></td>
                        </tr>
                        <tr>
                            <td><strong>Accounts Payable (AP)</strong></td>
                            <td class="text-right"><?= to_currency($aging['ap_buckets']['current']) ?></td>
                            <td class="text-right"><?= to_currency($aging['ap_buckets']['1_30']) ?></td>
                            <td class="text-right"><?= to_currency($aging['ap_buckets']['31_60']) ?></td>
                            <td class="text-right"><?= to_currency($aging['ap_buckets']['61_90']) ?></td>
                            <td class="text-right"><?= to_currency($aging['ap_buckets']['over_90']) ?></td>
                            <td class="text-right"><strong><?= to_currency($aging['ap_buckets']['total']) ?></strong></td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
    <?php endif; ?>

<?php elseif ($active_tab === 'cash_flow'): ?>
    <div id="toolbar" class="print_hide" style="margin-bottom: 15px;">
        <?= form_open('accounting/cashFlow', ['method' => 'get', 'class' => 'form-inline']) ?>
            <div class="form-group form-group-sm">
                <label>From:&nbsp;</label>
                <input type="date" name="start_date" class="form-control input-sm" value="<?= esc($start_date) ?>">
            </div>
            <div class="form-group form-group-sm">
                <label>&nbsp;To:&nbsp;</label>
                <input type="date" name="end_date" class="form-control input-sm" value="<?= esc($end_date) ?>">
            </div>
            <button type="submit" class="btn btn-primary btn-sm"><span class="glyphicon glyphicon-search">&nbsp;</span>Filter</button>
        <?= form_close() ?>
    </div>

    <div class="row">
        <div class="col-md-10 col-md-offset-1">
            <div class="panel panel-default">
                <div class="panel-heading text-center">
                    <h3 class="panel-title">
                        Statement of Cash Flows
                        <span class="label label-default" style="margin-left: 6px; font-size: 11px; vertical-align: middle;">Basis: Cash</span>
                    </h3>
                    <small class="text-muted"><?= esc($start_date) ?> to <?= esc($end_date) ?></small>
                </div>
                <div class="panel-body">
                    <table class="table table-striped table-hover table-condensed">
                        <tbody>
                            <tr class="info"><td colspan="2"><strong>1. Cash Flows from Operating Activities</strong></td></tr>
                            <tr><td style="padding-left:30px;">Cash Receipts from Customers</td><td class="text-right"><?= to_currency($cash_flow['receipts_from_customers']) ?></td></tr>
                            <tr><td style="padding-left:30px;">Cash Paid for Operating Expenses</td><td class="text-right text-danger">-<?= to_currency($cash_flow['operating_expenses_paid']) ?></td></tr>
                            <tr><td style="padding-left:30px;">Cash Paid to Suppliers (PO Invoices)</td><td class="text-right text-danger">-<?= to_currency($cash_flow['supplier_payments']) ?></td></tr>
                            <tr style="font-weight:bold;"><td>Net Cash Provided by Operating Activities</td><td class="text-right"><?= to_currency($cash_flow['net_operating_cash_flow']) ?></td></tr>

                            <tr class="warning"><td colspan="2"><strong>2. Cash Flows from Investing Activities</strong></td></tr>
                            <tr><td style="padding-left:30px;">Purchases of Fixed Assets</td><td class="text-right text-danger">-<?= to_currency($cash_flow['fixed_asset_purchases']) ?></td></tr>
                            <tr style="font-weight:bold;"><td>Net Cash Used in Investing Activities</td><td class="text-right"><?= to_currency($cash_flow['net_investing_cash_flow']) ?></td></tr>

                            <tr class="active"><td colspan="2"><strong>3. Cash Flows from Financing Activities</strong></td></tr>
                            <tr><td style="padding-left:30px;">Net Owner Equity &amp; Financing Adjustments</td><td class="text-right"><?= to_currency($cash_flow['net_financing_cash_flow']) ?></td></tr>

                            <tr class="success" style="font-weight:bold; font-size:15px;"><td>Net Increase / (Decrease) in Cash</td><td class="text-right"><?= to_currency($cash_flow['net_cash_change']) ?></td></tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

<?php elseif ($active_tab === 'trial_balance'): ?>
    <div id="toolbar" class="print_hide" style="margin-bottom: 15px;">
        <?= form_open('accounting/trialBalance', ['method' => 'get', 'class' => 'form-inline']) ?>
            <label>As of Date:&nbsp;</label>
            <input type="date" name="end_date" class="form-control input-sm" value="<?= esc($as_of_date) ?>">
            <button type="submit" class="btn btn-primary btn-sm">Refresh</button>
        <?= form_close() ?>
    </div>

    <div class="panel panel-default">
        <div class="panel-heading">
            <strong>Trial Balance (As of <?= esc($trial_balance['as_of_date']) ?>)</strong>
            <span class="label label-<?= $trial_balance['is_balanced'] ? 'success' : 'danger' ?> pull-right">
                <?= $trial_balance['is_balanced'] ? 'Balanced' : 'Unbalanced' ?>
            </span>
        </div>
        <div class="panel-body">
            <table class="table table-striped table-hover" data-toggle="table" data-search="true" data-show-export="true" data-export-types="['json', 'xml', 'csv', 'txt', 'sql', 'excel', 'pdf']" data-pagination="false">
                <thead>
                    <tr>
                        <th>Code</th>
                        <th>Account Name</th>
                        <th>Type</th>
                        <th class="text-right">Debit</th>
                        <th class="text-right">Credit</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($trial_balance['rows'] as $row): ?>
                        <tr>
                            <td><?= esc($row['account_code']) ?></td>
                            <td><?= anchor('accounting/generalLedger?account_id=' . (int) $row['account_id'], esc($row['account_name'])) ?></td>
                            <td><?= esc(ucfirst($row['account_type'])) ?></td>
                            <td class="text-right"><?= to_currency($row['debit_balance']) ?></td>
                            <td class="text-right"><?= to_currency($row['credit_balance']) ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
                <tfoot>
                    <tr style="font-weight:bold;">
                        <td colspan="3">Total</td>
                        <td class="text-right"><?= to_currency($trial_balance['total_debit']) ?></td>
                        <td class="text-right"><?= to_currency($trial_balance['total_credit']) ?></td>
                    </tr>
                </tfoot>
            </table>
        </div>
    </div>

<?php elseif ($active_tab === 'chart_of_accounts'): ?>
    <div class="panel panel-default">
        <div class="panel-heading"><strong>Add Ledger Account</strong></div>
        <div class="panel-body">
            <?= form_open('accounting/saveAccount', ['class' => 'form-inline']) ?>
                <?= csrf_field() ?>
                <input class="form-control input-sm" name="account_code" maxlength="20" required placeholder="Code (e.g. 1030)">
                <input class="form-control input-sm" name="account_name" maxlength="150" required placeholder="Account Name">
                <select name="account_type" class="form-control input-sm" required>
                    <option value="asset">Asset</option>
                    <option value="liability">Liability</option>
                    <option value="equity">Equity</option>
                    <option value="revenue">Revenue</option>
                    <option value="expense">Expense</option>
                </select>
                <input class="form-control input-sm" name="sub_type" maxlength="40" placeholder="Sub-type (cash, ar, ap)">
                <input type="number" step="0.01" class="form-control input-sm" name="opening_balance" value="0" placeholder="Opening Balance">
                <input class="form-control input-sm" name="currency_code" maxlength="3" value="USD" placeholder="Currency">
                <input class="form-control input-sm" name="description" maxlength="255" placeholder="Description">
                <button class="btn btn-primary btn-sm" type="submit">Add Account</button>
            <?= form_close() ?>
        </div>
    </div>

    <div class="panel panel-default">
        <div class="panel-heading"><strong>Chart of Accounts</strong></div>
        <div class="panel-body">
            <table class="table table-striped table-hover" data-toggle="table" data-search="true" data-show-export="true" data-export-types="['json', 'xml', 'csv', 'txt', 'sql', 'excel', 'pdf']" data-pagination="false">
                <thead>
                    <tr>
                        <th>Code</th>
                        <th>Account Name</th>
                        <th>Type / Sub-Type</th>
                        <th>Normal</th>
                        <th>Currency</th>
                        <th class="text-right">Opening</th>
                        <th class="text-right">Debits</th>
                        <th class="text-right">Credits</th>
                        <th class="text-right">Current Balance</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($accounts as $acc): ?>
                        <tr>
                            <td><strong><?= esc($acc['account_code']) ?></strong></td>
                            <td><?= anchor('accounting/generalLedger?account_id=' . (int) $acc['account_id'], esc($acc['account_name'])) ?></td>
                            <td>
                                <?= esc(ucfirst($acc['account_type'])) ?>
                                <?php if (! empty($acc['sub_type'])): ?>
                                    <span class="label label-default"><?= esc($acc['sub_type']) ?></span>
                                <?php endif; ?>
                            </td>
                            <td><?= esc(ucfirst($acc['normal_balance'])) ?></td>
                            <td><?= esc($acc['currency_code']) ?></td>
                            <td class="text-right"><?= to_currency($acc['opening_balance']) ?></td>
                            <td class="text-right"><?= to_currency($acc['total_debit']) ?></td>
                            <td class="text-right"><?= to_currency($acc['total_credit']) ?></td>
                            <td class="text-right"><strong><?= to_currency($acc['current_balance']) ?></strong></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>

<?php elseif ($active_tab === 'journal_entries'): ?>
    <div class="panel panel-default">
        <div class="panel-heading">
            <strong>New Manual Journal Entry (Double-Entry)</strong>
            <button type="button" id="add_journal_line_btn" class="btn btn-default btn-xs pull-right">+ Add Line</button>
        </div>
        <div class="panel-body">
            <?= form_open('accounting/saveJournalEntry') ?>
                <?= csrf_field() ?>
                <div class="row" style="margin-bottom:10px;">
                    <div class="col-sm-2"><input type="date" name="entry_date" class="form-control input-sm" value="<?= esc(date('Y-m-d')) ?>" required></div>
                    <div class="col-sm-2"><input name="reference" class="form-control input-sm" maxlength="64" placeholder="Reference #"></div>
                    <div class="col-sm-4"><input name="description" class="form-control input-sm" maxlength="255" required placeholder="Journal description / narration"></div>
                    <div class="col-sm-2"><input name="currency_code" class="form-control input-sm" maxlength="3" value="USD" placeholder="Currency"></div>
                    <div class="col-sm-2"><input type="number" step="0.000001" min="0.000001" name="exchange_rate" class="form-control input-sm" value="1" placeholder="Exchange Rate"></div>
                </div>
                <table class="table table-condensed" id="manual_journal_lines">
                    <thead>
                        <tr><th>Account</th><th>Cost Centre</th><th>Debit</th><th>Credit</th><th>Memo</th></tr>
                    </thead>
                    <tbody>
                        <?php for ($i = 0; $i < 2; $i++): ?>
                            <tr>
                                <td>
                                    <select name="lines[<?= $i ?>][account_id]" class="form-control input-sm" required>
                                        <?php foreach ($accounts as $acc): ?>
                                            <option value="<?= (int) $acc['account_id'] ?>"><?= esc($acc['account_code'] . ' - ' . $acc['account_name']) ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </td>
                                <td>
                                    <select name="lines[<?= $i ?>][cost_centre_id]" class="form-control input-sm">
                                        <option value="">None</option>
                                        <?php foreach ($cost_centres ?? [] as $cc): ?>
                                            <option value="<?= (int) $cc['cost_centre_id'] ?>"><?= esc($cc['code'] . ' - ' . $cc['name']) ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </td>
                                <td><input type="number" step="0.01" min="0" name="lines[<?= $i ?>][debit]" class="form-control input-sm" value="0"></td>
                                <td><input type="number" step="0.01" min="0" name="lines[<?= $i ?>][credit]" class="form-control input-sm" value="0"></td>
                                <td><input name="lines[<?= $i ?>][memo]" class="form-control input-sm" placeholder="Line memo"></td>
                            </tr>
                        <?php endfor; ?>
                    </tbody>
                </table>
                <button class="btn btn-primary btn-sm" type="submit">Post Journal Entry</button>
            <?= form_close() ?>
        </div>
    </div>

    <div class="panel panel-default">
        <div class="panel-heading"><strong>Posted Journal Entries &amp; Reversals</strong></div>
        <div class="panel-body">
            <?php if (empty($journal_entries)): ?>
                <p class="text-muted">No journal entries recorded in this period.</p>
            <?php else: ?>
                <?php foreach ($journal_entries as $je): ?>
                    <div class="panel panel-<?= ! empty($je['reversed_by_entry_id']) ? 'warning' : 'default' ?>">
                        <div class="panel-heading">
                            <strong><?= esc($je['entry_number']) ?></strong> Â· <?= esc($je['entry_date']) ?> Â· <?= esc($je['description']) ?>
                            <span class="label label-info"><?= esc($je['entry_type'] ?? 'manual') ?></span>
                            <?php if (! empty($je['source_type'])): ?>
                                <span class="label label-default"><?= esc($je['source_type'] . '#' . ($je['source_id'] ?? '')) ?></span>
                            <?php endif; ?>
                            <?php if (! empty($je['reversed_by_entry_id'])): ?>
                                <span class="label label-danger">REVERSED by JE #<?= (int) $je['reversed_by_entry_id'] ?></span>
                            <?php endif; ?>
                            <span class="pull-right"><?= esc($je['currency_code']) ?> (Rate: <?= esc($je['exchange_rate']) ?>)</span>
                        </div>
                        <div class="panel-body">
                            <table class="table table-condensed">
                                <thead><tr><th>Account</th><th class="text-right">Debit</th><th class="text-right">Credit</th><th>Memo</th></tr></thead>
                                <tbody>
                                    <?php foreach ($je['lines'] as $line): ?>
                                        <tr>
                                            <td><?= esc($line['account_code'] . ' - ' . $line['account_name']) ?></td>
                                            <td class="text-right"><?= to_currency($line['debit']) ?></td>
                                            <td class="text-right"><?= to_currency($line['credit']) ?></td>
                                            <td><?= esc($line['memo'] ?? '') ?></td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                            <?php if ($je['status'] === 'posted' && empty($je['reversed_by_entry_id'])): ?>
                                <?= form_open('accounting/reverseJournal/' . (int) $je['journal_entry_id'], ['class' => 'form-inline print_hide']) ?>
                                    <?= csrf_field() ?>
                                    <input name="reversal_reason" class="form-control input-sm" required placeholder="Reversal reason">
                                    <input type="date" name="reversal_date" class="form-control input-sm" value="<?= esc(date('Y-m-d')) ?>">
                                    <button type="submit" class="btn btn-danger btn-xs">Reverse Journal</button>
                                <?= form_close() ?>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>

    <script>
    (function() {
        const btn = document.getElementById('add_journal_line_btn');
        const tbody = document.querySelector('#manual_journal_lines tbody');
        if (!btn || !tbody) {
            return;
        }
        let lineIndex = tbody.querySelectorAll('tr').length;
        btn.addEventListener('click', function() {
            const firstRow = tbody.querySelector('tr');
            if (!firstRow) {
                return;
            }
            const clone = firstRow.cloneNode(true);
            clone.querySelectorAll('select, input').forEach(function(el) {
                const name = el.getAttribute('name');
                if (name) {
                    el.setAttribute('name', name.replace(/lines\[\d+\]/, 'lines[' + lineIndex + ']'));
                }
                if (el.tagName === 'INPUT') {
                    el.value = el.type === 'number' ? '0' : '';
                }
            });
            tbody.appendChild(clone);
            lineIndex++;
        });
    })();
    </script>

<?php elseif ($active_tab === 'fixed_assets'): ?>
    <div class="panel panel-default">
        <div class="panel-heading"><strong>Register Fixed Asset</strong></div>
        <div class="panel-body">
            <?= form_open('accounting/saveFixedAsset', ['class' => 'form-inline']) ?>
                <?= csrf_field() ?>
                <input class="form-control input-sm" name="asset_code" maxlength="32" placeholder="Asset Code (auto)">
                <input class="form-control input-sm" name="asset_name" maxlength="150" required placeholder="Asset Name">
                <input class="form-control input-sm" name="category" maxlength="64" placeholder="Category (e.g. Equipment)">
                <input type="date" class="form-control input-sm" name="purchase_date" value="<?= esc(date('Y-m-d')) ?>" required>
                <input type="number" step="0.01" min="0.01" class="form-control input-sm" name="purchase_cost" required placeholder="Purchase Cost">
                <input type="number" step="0.01" min="0" class="form-control input-sm" name="salvage_value" value="0" placeholder="Salvage Value">
                <input type="number" min="1" class="form-control input-sm" name="useful_life_months" value="36" placeholder="Life (Months)">
                <select name="depreciation_method" class="form-control input-sm">
                    <option value="straight_line">Straight-Line</option>
                    <option value="declining_balance">Declining Balance</option>
                </select>
                <button class="btn btn-primary btn-sm" type="submit">Add Asset</button>
            <?= form_close() ?>
        </div>
    </div>

    <div class="panel panel-default">
        <div class="panel-heading"><strong>Fixed Assets &amp; Automated Depreciation Schedule</strong></div>
        <div class="panel-body">
            <table class="table table-striped table-hover" data-toggle="table" data-search="true" data-show-export="true" data-export-types="['json', 'xml', 'csv', 'txt', 'sql', 'excel', 'pdf']" data-pagination="false">
                <thead>
                    <tr>
                        <th>Code</th>
                        <th>Asset Name</th>
                        <th>Purchased</th>
                        <th class="text-right">Cost</th>
                        <th class="text-right">Salvage</th>
                        <th class="text-right">Monthly Depr.</th>
                        <th class="text-right">Accumulated Depr.</th>
                        <th class="text-right">Net Book Value</th>
                        <th>Run Depreciation</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($fixed_assets as $asset): ?>
                        <tr>
                            <td><?= esc($asset['asset_code']) ?></td>
                            <td><?= esc($asset['asset_name']) ?></td>
                            <td><?= esc($asset['purchase_date']) ?></td>
                            <td class="text-right"><?= to_currency($asset['purchase_cost']) ?></td>
                            <td class="text-right"><?= to_currency($asset['salvage_value']) ?></td>
                            <td class="text-right"><?= to_currency($asset['monthly_depreciation']) ?></td>
                            <td class="text-right"><?= to_currency($asset['accumulated_depreciation']) ?></td>
                            <td class="text-right"><strong><?= to_currency($asset['book_value']) ?></strong></td>
                            <td>
                                <?= form_open('accounting/depreciateAsset/' . $asset['asset_id'], ['class' => 'form-inline']) ?>
                                    <?= csrf_field() ?>
                                    <input type="date" name="as_of_date" class="form-control input-sm" value="<?= esc(date('Y-m-d')) ?>">
                                    <button class="btn btn-info btn-xs" type="submit">Depreciate</button>
                                <?= form_close() ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>

<?php elseif ($active_tab === 'bank_reconciliation'): ?>
    <div id="toolbar" class="print_hide" style="margin-bottom: 15px;">
        <?= form_open('accounting/bankReconciliation', ['method' => 'get', 'class' => 'form-inline']) ?>
            <div class="form-group form-group-sm">
                <label>From:&nbsp;</label>
                <input type="date" name="start_date" class="form-control input-sm" value="<?= esc($start_date) ?>">
            </div>
            <div class="form-group form-group-sm">
                <label>&nbsp;To:&nbsp;</label>
                <input type="date" name="end_date" class="form-control input-sm" value="<?= esc($end_date) ?>">
            </div>
            <button type="submit" class="btn btn-primary btn-sm"><span class="glyphicon glyphicon-search">&nbsp;</span>Filter</button>
        <?= form_close() ?>
    </div>

    <div class="panel panel-default">
        <div class="panel-heading"><strong>Start Bank Statement Reconciliation Session</strong></div>
        <div class="panel-body">
            <?= form_open('accounting/createReconciliation', ['class' => 'form-inline']) ?>
                <?= csrf_field() ?>
                <select name="cash_account_id" class="form-control input-sm" required>
                    <?php foreach ($cash_accounts ?? [] as $ca): ?>
                        <option value="<?= (int) $ca['cash_account_id'] ?>"><?= esc($ca['account_name'] . ' (' . to_currency($ca['current_balance']) . ')') ?></option>
                    <?php endforeach; ?>
                </select>
                <input type="date" name="statement_date" class="form-control input-sm" value="<?= esc(date('Y-m-d')) ?>" required>
                <input name="statement_reference" class="form-control input-sm" required placeholder="Statement Ref (STMT-NOV)">
                <input type="number" step="0.01" name="statement_ending_balance" class="form-control input-sm" required placeholder="Ending Bank Balance">
                <button type="submit" class="btn btn-primary btn-sm">New Reconciliation</button>
            <?= form_close() ?>
        </div>
    </div>

    <?php foreach ($reconciliations ?? [] as $rec): ?>
        <div class="panel panel-<?= $rec['status'] === 'approved' ? 'success' : 'info' ?>">
            <div class="panel-heading">
                <strong><?= esc($rec['statement_reference']) ?></strong> Â· <?= esc($rec['account_name'] ?? '') ?> Â· Date: <?= esc($rec['statement_date']) ?>
                Â· Statement Ending: <strong><?= to_currency($rec['statement_ending_balance']) ?></strong>
                Â· Cleared: <strong><?= to_currency($rec['cleared_balance']) ?></strong>
                Â· Variance: <strong><?= to_currency($rec['variance']) ?></strong>
                <span class="label label-<?= $rec['status'] === 'approved' ? 'success' : 'warning' ?> pull-right"><?= esc(strtoupper($rec['status'])) ?></span>
            </div>
            <div class="panel-body">
                <?php if ($rec['status'] !== 'approved'): ?>
                    <?= form_open('accounting/addStatementLine/' . (int) $rec['reconciliation_id'], ['class' => 'form-inline', 'style' => 'margin-bottom:10px;']) ?>
                        <?= csrf_field() ?>
                        <input type="date" name="txn_date" class="form-control input-sm" value="<?= esc($rec['statement_date']) ?>" required>
                        <input name="reference" class="form-control input-sm" placeholder="Bank Ref">
                        <input name="description" class="form-control input-sm" required placeholder="Statement description">
                        <input type="number" step="0.01" min="0" name="deposit_amount" class="form-control input-sm" value="0" placeholder="Deposit">
                        <input type="number" step="0.01" min="0" name="withdrawal_amount" class="form-control input-sm" value="0" placeholder="Withdrawal">
                        <button type="submit" class="btn btn-default btn-xs">+ Add Statement Line</button>
                    <?= form_close() ?>
                <?php endif; ?>

                <table class="table table-bordered table-condensed">
                    <thead><tr><th>Date</th><th>Ref</th><th>Description</th><th class="text-right">Deposit</th><th class="text-right">Withdrawal</th><th>Match Status</th><th>Match GL Journal</th></tr></thead>
                    <tbody>
                        <?php foreach ($rec['lines'] ?? [] as $line): ?>
                            <tr>
                                <td><?= esc($line['txn_date']) ?></td>
                                <td><?= esc($line['reference'] ?? '-') ?></td>
                                <td><?= esc($line['description']) ?></td>
                                <td class="text-right"><?= to_currency($line['deposit_amount']) ?></td>
                                <td class="text-right"><?= to_currency($line['withdrawal_amount']) ?></td>
                                <td><span class="label label-<?= $line['match_status'] === 'matched' ? 'success' : 'warning' ?>"><?= esc(strtoupper($line['match_status'])) ?></span></td>
                                <td>
                                    <?php if ($line['match_status'] !== 'matched' && $rec['status'] !== 'approved'): ?>
                                        <?= form_open('accounting/matchStatementLine/' . (int) $line['statement_line_id'], ['class' => 'form-inline']) ?>
                                            <?= csrf_field() ?>
                                            <select name="journal_entry_id" class="form-control input-sm" required>
                                                <?php foreach ($journal_entries ?? [] as $je): ?>
                                                    <option value="<?= (int) $je['journal_entry_id'] ?>"><?= esc($je['entry_number'] . ' Â· ' . $je['description']) ?></option>
                                                <?php endforeach; ?>
                                            </select>
                                            <button type="submit" class="btn btn-info btn-xs">Match</button>
                                        <?= form_close() ?>
                                    <?php else: ?>
                                        <span class="text-muted"><?= esc($line['entry_number'] ?? ('JE #' . (int) $line['matched_journal_entry_id'])) ?></span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>

                <?php if ($rec['status'] !== 'approved'): ?>
                    <?= form_open('accounting/finalizeReconciliation/' . (int) $rec['reconciliation_id']) ?>
                        <?= csrf_field() ?>
                        <button type="submit" class="btn btn-success btn-xs">Finalize &amp; Approve Reconciliation</button>
                    <?= form_close() ?>
                <?php endif; ?>
            </div>
        </div>
    <?php endforeach; ?>

    <div class="row" style="margin-bottom: 15px;">
        <div class="col-md-4"><div class="alert alert-info" style="margin-bottom: 0;"><h4><?= to_currency($total_electronic) ?></h4><small>POS Electronic Collections</small></div></div>
        <div class="col-md-4"><div class="alert alert-success" style="margin-bottom: 0;"><h4><?= to_currency($total_with_ref) ?></h4><small>Matched with Reference Codes</small></div></div>
        <div class="col-md-4"><div class="alert <?= $total_pending_ref > 0 ? 'alert-warning' : 'alert-default' ?>" style="margin-bottom: 0;"><h4><?= to_currency($total_pending_ref) ?></h4><small>Pending Reference Entry</small></div></div>
    </div>

    <div class="panel panel-default">
        <div class="panel-heading"><strong>POS Electronic &amp; Wallet Channel Transactions</strong></div>
        <div class="panel-body">
            <table class="table table-striped table-hover" data-toggle="table" data-search="true" data-show-export="true" data-export-types="['json', 'xml', 'csv', 'txt', 'sql', 'excel', 'pdf']" data-pagination="true">
                <thead>
                    <tr><th>Trans. ID</th><th>Date &amp; Time</th><th>Invoice #</th><th>Customer</th><th>Channel</th><th class="text-right">Amount</th><th>Bank/Wallet Ref</th></tr>
                </thead>
                <tbody>
                    <?php if (empty($transactions)): ?>
                        <tr><td colspan="7" class="text-center text-muted">No bank transfers, card, or wallet payments recorded in this period.</td></tr>
                    <?php else: ?>
                        <?php foreach ($transactions as $t): ?>
                            <tr>
                                <td><?= anchor("sales/receipt/{$t['sale_id']}", 'POS ' . $t['sale_id'], ['target' => '_blank']) ?></td>
                                <td><?= to_datetime(strtotime($t['sale_time'])) ?></td>
                                <td><?= esc($t['invoice_number'] ?: '-') ?></td>
                                <td><?= esc($t['customer_name'] ?: 'Walk-in Customer') ?></td>
                                <td><span class="label label-info"><?= esc($t['payment_type']) ?></span></td>
                                <td class="text-right"><strong><?= to_currency($t['payment_amount']) ?></strong></td>
                                <td><?= ! empty($t['reference_code']) ? '<span class="label label-success">' . esc($t['reference_code']) . '</span>' : '<span class="label label-warning">Pending Ref</span>' ?></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

<?php elseif ($active_tab === 'tax_compliance'): ?>
    <div id="toolbar" class="print_hide" style="margin-bottom: 15px;">
        <?= form_open('accounting/taxCompliance', ['method' => 'get', 'class' => 'form-inline']) ?>
            <label>Tax Year:&nbsp;</label>
            <input type="number" name="tax_year" class="form-control input-sm" value="<?= esc($tax_year) ?>">
            <button class="btn btn-primary btn-sm" type="submit">Load 1099 Report</button>
        <?= form_close() ?>
    </div>

    <div class="row" style="margin-bottom: 15px;">
        <div class="col-md-6">
            <div class="panel panel-default">
                <div class="panel-heading"><strong>GL Statutory Tax Control Accounts</strong></div>
                <div class="panel-body">
                    <table class="table table-bordered table-condensed">
                        <thead><tr><th>Code</th><th>Tax Control Account</th><th class="text-right">Balance</th></tr></thead>
                        <tbody>
                            <?php foreach ($tax_accounts ?? [] as $ta): ?>
                                <tr>
                                    <td><strong><?= esc($ta['account_code']) ?></strong></td>
                                    <td><?= esc($ta['account_name']) ?></td>
                                    <td class="text-right"><strong><?= to_currency($ta['current_balance']) ?></strong></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
        <div class="col-md-6">
            <div class="panel panel-default">
                <div class="panel-heading">
                    <strong>Configured POS Tax Codes &amp; Categories</strong>
                    <?= anchor('taxes', 'Configure Taxes', ['class' => 'btn btn-default btn-xs pull-right']) ?>
                </div>
                <div class="panel-body">
                    <p><strong>Tax Codes:</strong>
                        <?php foreach ($tax_codes ?? [] as $tc): ?>
                            <span class="label label-info"><?= esc(($tc['tax_code'] ?? '') . ' - ' . ($tc['tax_code_name'] ?? '')) ?></span>
                        <?php endforeach; ?>
                    </p>
                    <p><strong>Tax Categories:</strong>
                        <?php foreach ($tax_categories ?? [] as $tcat): ?>
                            <span class="label label-default"><?= esc($tcat['tax_category'] ?? '') ?></span>
                        <?php endforeach; ?>
                    </p>
                </div>
            </div>
        </div>
    </div>

    <div class="panel panel-default">
        <div class="panel-heading"><strong>US 1099-NEC / 1099-MISC &amp; W-9 Vendor Compliance (<?= esc($tax_year) ?>)</strong></div>
        <div class="panel-body">
            <table class="table table-striped table-hover" data-toggle="table" data-search="true" data-show-export="true" data-export-types="['json', 'xml', 'csv', 'txt', 'sql', 'excel', 'pdf']" data-pagination="true">
                <thead>
                    <tr>
                        <th>Vendor</th>
                        <th>TIN / Tax ID</th>
                        <th>W-9 Status</th>
                        <th>Form</th>
                        <th class="text-right">Total Paid (<?= esc($tax_year) ?>)</th>
                        <th>1099 Required</th>
                        <th>Vendor Portal</th>
                        <th>Update W-9 / 1099</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($vendors as $v): ?>
                        <tr>
                            <td><?= esc($v['company_name'] ?: ($v['first_name'] . ' ' . $v['last_name'])) ?></td>
                            <td><?= esc($v['tax_id'] ?: 'Missing') ?></td>
                            <td><span class="label label-<?= $v['w9_status'] === 'verified' ? 'success' : ($v['w9_status'] === 'received' ? 'info' : 'warning') ?>"><?= esc(strtoupper($v['w9_status'])) ?></span></td>
                            <td><?= esc($v['form_1099_type']) ?></td>
                            <td class="text-right"><strong><?= to_currency($v['total_paid']) ?></strong></td>
                            <td>
                                <?php if ($v['requires_1099']): ?>
                                    <span class="label label-danger">1099 Required</span>
                                <?php else: ?>
                                    <span class="label label-default">Below Threshold / Exempt</span>
                                <?php endif; ?>
                            </td>
                            <td><?= anchor('portal/vendor/' . $v['person_id'] . (! empty($v['portal_token']) ? '?token=' . rawurlencode($v['portal_token']) : ''), 'Vendor Portal', ['class' => 'btn btn-default btn-xs', 'target' => '_blank']) ?></td>
                            <td>
                                <?= form_open('accounting/saveVendorTaxProfile/' . $v['person_id'], ['class' => 'form-inline']) ?>
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="is_1099_eligible" value="1">
                                    <input class="form-control input-sm" name="tax_id" value="<?= esc($v['tax_id'] ?? '') ?>" placeholder="TIN / EIN">
                                    <select name="w9_status" class="form-control input-sm">
                                        <option value="missing" <?= $v['w9_status'] === 'missing' ? 'selected' : '' ?>>Missing</option>
                                        <option value="received" <?= $v['w9_status'] === 'received' ? 'selected' : '' ?>>Received</option>
                                        <option value="verified" <?= $v['w9_status'] === 'verified' ? 'selected' : '' ?>>Verified</option>
                                    </select>
                                    <select name="form_1099_type" class="form-control input-sm">
                                        <option value="1099-NEC" <?= $v['form_1099_type'] === '1099-NEC' ? 'selected' : '' ?>>1099-NEC</option>
                                        <option value="1099-MISC" <?= $v['form_1099_type'] === '1099-MISC' ? 'selected' : '' ?>>1099-MISC</option>
                                    </select>
                                    <button class="btn btn-primary btn-xs" type="submit">Save</button>
                                <?= form_close() ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>

<?php elseif (in_array($active_tab, ['general_ledger', 'periods'], true)): ?>
    <?= view('accounting/_general_ledger_periods') ?>

<?php elseif (in_array($active_tab, ['accounts_receivable', 'customer_statement', 'accounts_payable'], true)): ?>
    <?= view('accounting/_receivables_payables') ?>

<?php elseif (in_array($active_tab, ['cash_bank', 'petty_cash'], true)): ?>
    <?= view('accounting/_treasury_bank_petty') ?>

<?php elseif (in_array($active_tab, ['budgets', 'multi_currency', 'controls'], true)): ?>
    <?= view('accounting/_budgets_currency_controls') ?>
<?php elseif (in_array($active_tab, ['account_groups', 'accounting_settings', 'renewal_alerts', 'journal_types'], true)): ?>
    <?= view('accounting/_gl_configuration') ?>
<?php endif; ?>

<?= view('partial/footer') ?>
