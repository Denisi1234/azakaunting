<?php

use App\Libraries\AzaIcons;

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
    'customer_statement'  => 'Customer Statement',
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

<?= view('partial/header') ?>

<style>
    .aza-accounting-body .panel {
        background: #fff;
        border: 1px solid #e5e7eb;
        border-radius: 6px;
        box-shadow: 0 1px 2px rgba(15, 23, 42, 0.04);
        margin-bottom: 16px;
    }
    .aza-accounting-body .panel-heading {
        background: #f9fafb !important;
        border-bottom: 1px solid #e5e7eb !important;
        color: #111827 !important;
        padding: 12px 16px;
        font-weight: 600;
        border-top-left-radius: 6px;
        border-top-right-radius: 6px;
    }
    .aza-accounting-body .panel-body {
        padding: 16px;
    }
    .aza-accounting-body #toolbar {
        background: #fff;
        border: 1px solid #e5e7eb;
        border-radius: 6px;
        padding: 10px 14px;
        margin-bottom: 14px !important;
    }
    .aza-accounting-body #toolbar .form-inline {
        display: flex;
        align-items: center;
        flex-wrap: wrap;
        gap: 8px;
    }
    .aza-accounting-body #toolbar .form-control {
        width: auto;
    }
    .aza-accounting-body .label {
        display: inline-block;
        padding: 3px 8px;
        border-radius: 999px;
        font-size: 11px;
        font-weight: 600;
    }
    .aza-accounting-body .label-success { background: #dcfce7; color: #166534; }
    .aza-accounting-body .label-danger { background: #fee2e2; color: #991b1b; }
    .aza-accounting-body .label-warning { background: #fef3c7; color: #92400e; }
    .aza-accounting-body .label-info,
    .aza-accounting-body .label-primary { background: #e0f2fe; color: #075985; }
    .aza-accounting-body .label-default { background: #f3f4f6; color: #374151; }
</style>

<div class="aza-accounting-shell aza-fullbleed">
    <div class="aza-acc-cp print_hide">
        <div class="aza-acc-cp-left">
            <a href="<?= site_url('accounting') ?>" class="btn btn-default btn-sm aza-acc-d-only">Overview</a>
            <h1 class="aza-acc-title"><?= esc($activeAccountingLabel) ?></h1>
        </div>
        <div class="aza-acc-cp-right">
            <?php if (! in_array($active_tab, ['accounting_settings', 'account_groups', 'journal_types', 'renewal_alerts', 'multi_currency', 'controls'], true)): ?>
            <button type="button" class="btn btn-default btn-sm visible-xs-inline-flex" data-toggle="collapse" data-target="#accounting_period_lock_wrap" aria-expanded="false" aria-label="Period Lock">
                <?= AzaIcons::ui('lock', 15) ?>
                <span>Lock</span>
            </button>
            <div id="accounting_period_lock_wrap" class="collapse">
                <?= form_open('accounting/setLockDate', ['class' => 'aza-accounting-lock-form']) ?>
                    <?= csrf_field() ?>
                    <label class="small text-muted" style="margin:0;">Lock:</label>
                    <input type="date" name="accounting_lock_date" class="form-control input-sm" value="<?= esc($lock_date ?? '') ?>" style="width:auto;">
                    <button type="submit" class="btn btn-default btn-sm" style="display:inline-flex;align-items:center;gap:5px;">
                        <?= AzaIcons::ui('lock', 14) ?>
                        <span>Apply</span>
                    </button>
                <?= form_close() ?>
            </div>
            <?php
            $reportPdfUrl = '';
            if ($active_tab === 'profit_loss') {
                $plQuery = http_build_query(array_filter([
                    'start_date'     => $start_date ?? null,
                    'end_date'       => $end_date ?? null,
                    'cost_centre_id' => ! empty($filter_cost_centre_id) ? (int) $filter_cost_centre_id : null,
                    'department_id'  => ! empty($filter_department_id) ? (int) $filter_department_id : null,
                ]));
                $reportPdfUrl = site_url('accounting/profitLossPdf') . ($plQuery !== '' ? '?' . $plQuery : '');
            } elseif ($active_tab === 'journal_entries') {
                $jeQuery = http_build_query(array_filter([
                    'start_date' => $start_date ?? null,
                    'end_date'   => $end_date ?? null,
                ]));
                $reportPdfUrl = site_url('accounting/journalEntriesPdf') . ($jeQuery !== '' ? '?' . $jeQuery : '');
            } elseif ($active_tab === 'bank_reconciliation') {
                $brQuery = http_build_query(array_filter([
                    'start_date' => $start_date ?? null,
                    'end_date'   => $end_date ?? null,
                ]));
                $reportPdfUrl = site_url('accounting/bankReconciliationPdf') . ($brQuery !== '' ? '?' . $brQuery : '');
            } elseif ($active_tab === 'balance_sheet') {
                $bsQuery      = http_build_query(array_filter(['end_date' => $as_of_date ?? null]));
                $reportPdfUrl = site_url('accounting/balanceSheetPdf') . ($bsQuery !== '' ? '?' . $bsQuery : '');
            } elseif ($active_tab === 'cash_flow') {
                $cfQuery      = http_build_query(array_filter(['start_date' => $start_date ?? null, 'end_date' => $end_date ?? null]));
                $reportPdfUrl = site_url('accounting/cashFlowPdf') . ($cfQuery !== '' ? '?' . $cfQuery : '');
            } elseif ($active_tab === 'trial_balance') {
                $tbQuery      = http_build_query(array_filter(['end_date' => $as_of_date ?? null]));
                $reportPdfUrl = site_url('accounting/trialBalancePdf') . ($tbQuery !== '' ? '?' . $tbQuery : '');
            } elseif ($active_tab === 'accounts_receivable') {
                $arQuery      = http_build_query(array_filter(['as_of_date' => $as_of_date ?? null]));
                $reportPdfUrl = site_url('accounting/accountsReceivablePdf') . ($arQuery !== '' ? '?' . $arQuery : '');
            } elseif ($active_tab === 'accounts_payable') {
                $apQuery      = http_build_query(array_filter(['as_of_date' => $as_of_date ?? null]));
                $reportPdfUrl = site_url('accounting/accountsPayablePdf') . ($apQuery !== '' ? '?' . $apQuery : '');
            } elseif ($active_tab === 'general_ledger') {
                $glQuery = http_build_query(array_filter([
                    'start_date' => $start_date ?? null,
                    'end_date'   => $end_date ?? null,
                    'account_id' => ! empty($selected_account_id) ? (int) $selected_account_id : null,
                ]));
                $reportPdfUrl = site_url('accounting/generalLedgerPdf') . ($glQuery !== '' ? '?' . $glQuery : '');
            } elseif ($active_tab === 'chart_of_accounts') {
                $reportPdfUrl = site_url('accounting/chartOfAccountsPdf');
            } elseif ($active_tab === 'cash_bank') {
                $reportPdfUrl = site_url('accounting/cashBankPdf');
            } elseif ($active_tab === 'petty_cash') {
                $reportPdfUrl = site_url('accounting/pettyCashPdf');
            } elseif ($active_tab === 'periods') {
                $reportPdfUrl = site_url('accounting/periodsPdf');
            } elseif ($active_tab === 'fixed_assets') {
                $reportPdfUrl = site_url('accounting/fixedAssetsPdf');
            } elseif ($active_tab === 'tax_compliance') {
                $txQuery      = http_build_query(array_filter(['tax_year' => $tax_year ?? null]));
                $reportPdfUrl = site_url('accounting/taxCompliancePdf') . ($txQuery !== '' ? '?' . $txQuery : '');
            } elseif ($active_tab === 'budgets') {
                $bdgQuery     = http_build_query(array_filter(['start_date' => $start_date ?? null, 'end_date' => $end_date ?? null]));
                $reportPdfUrl = site_url('accounting/budgetsPdf') . ($bdgQuery !== '' ? '?' . $bdgQuery : '');
            }
            ?>
            <?php if ($reportPdfUrl !== ''): ?>
                <a href="<?= esc($reportPdfUrl, 'attr') ?>" target="_blank" class="btn btn-default btn-sm" style="display:inline-flex;align-items:center;gap:5px;">
                    <?= AzaIcons::ui('download', 15) ?>
                    <span>PDF</span>
                </a>
                <button type="button" onclick="azaPrintAccountingPdf(this, <?= esc(json_encode($reportPdfUrl), 'attr') ?>)" class="btn btn-primary btn-sm" style="display:inline-flex;align-items:center;gap:5px;">
                    <?= AzaIcons::ui('printer', 15) ?>
                    <span><?= lang('Common.print') ?></span>
                </button>
                <script type="text/javascript">
                    function azaPrintAccountingPdf(button, pdfUrl) {
                        if (button) {
                            button.disabled = true;
                        }
                        fetch(pdfUrl, { credentials: 'same-origin' })
                            .then((response) => {
                                const contentType = response.headers.get('content-type') || '';
                                if (!response.ok || !contentType.toLowerCase().includes('pdf')) {
                                    throw new Error('PDF unavailable');
                                }
                                return response.blob();
                            })
                            .then((blob) => {
                                const blobUrl = URL.createObjectURL(blob);
                                let frame = document.getElementById('aza_accounting_pdf_frame');
                                if (frame) {
                                    frame.remove();
                                }
                                frame = document.createElement('iframe');
                                frame.id = 'aza_accounting_pdf_frame';
                                frame.style.position = 'fixed';
                                frame.style.right = '0';
                                frame.style.bottom = '0';
                                frame.style.width = '0';
                                frame.style.height = '0';
                                frame.style.border = '0';
                                frame.onload = () => {
                                    try {
                                        frame.contentWindow.focus();
                                        frame.contentWindow.print();
                                    } catch (e) {
                                        window.open(blobUrl, '_blank');
                                    }
                                    setTimeout(() => URL.revokeObjectURL(blobUrl), 60000);
                                };
                                frame.src = blobUrl;
                                document.body.appendChild(frame);
                            })
                            .catch(() => window.print())
                            .finally(() => {
                                if (button) {
                                    button.disabled = false;
                                }
                            });
                    }
                </script>
            <?php else: ?>
                <button type="button" onclick="window.print();" class="btn btn-primary btn-sm" style="display:inline-flex;align-items:center;gap:5px;">
                    <?= AzaIcons::ui('printer', 15) ?>
                    <span><?= lang('Common.print') ?></span>
                </button>
            <?php endif; ?>
            <?php endif; ?>
        </div>
    </div>

    <div class="aza-accounting-body">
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

<?php if ($active_tab === 'profit_loss'): ?>
    <!-- Compact Single-Row Filter Bar -->
    <div class="print_hide" style="display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:10px;background:#fff;border:1px solid #e5e7eb;border-radius:6px;padding:10px 14px;margin-bottom:14px;">
        <?= form_open('accounting/profitLoss', ['method' => 'get', 'style' => 'display:flex;align-items:center;gap:8px;flex-wrap:wrap;margin:0;']) ?>
            <span style="font-size:12px;font-weight:600;color:#4b5563;">Period:</span>
            <input type="date" name="start_date" class="form-control input-sm" style="width:auto;" value="<?= esc($start_date) ?>" title="Start Date">
            <span class="text-muted" style="font-size:12px;">to</span>
            <input type="date" name="end_date" class="form-control input-sm" style="width:auto;" value="<?= esc($end_date) ?>" title="End Date">
            <?php if (! empty($cost_centres)): ?>
                <select name="cost_centre_id" class="form-control input-sm" style="width:auto;" title="Cost Centre">
                    <option value="0">All Cost Centres</option>
                    <?php foreach ($cost_centres as $cc): ?>
                        <option value="<?= (int) $cc['cost_centre_id'] ?>" <?= (int) ($filter_cost_centre_id ?? 0) === (int) $cc['cost_centre_id'] ? 'selected' : '' ?>>
                            <?= esc($cc['code'] . ' - ' . $cc['name']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            <?php endif; ?>
            <?php if (! empty($departments)): ?>
                <select name="department_id" class="form-control input-sm" style="width:auto;" title="Department">
                    <option value="0">All Departments</option>
                    <?php foreach ($departments as $d): ?>
                        <option value="<?= (int) $d['department_id'] ?>" <?= (int) ($filter_department_id ?? 0) === (int) $d['department_id'] ? 'selected' : '' ?>>
                            <?= esc($d['name']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            <?php endif; ?>
            <button type="submit" class="btn btn-primary btn-sm">Apply</button>
        <?= form_close() ?>

        <span class="aza-pill is-info">Basis: Accrual</span>
    </div>

    <!-- KPI Summary Strip -->
    <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(190px,1fr));gap:12px;margin-bottom:16px;">
        <div style="background:#fff;border:1px solid #e5e7eb;border-radius:6px;padding:12px 14px;">
            <div style="font-size:11px;text-transform:uppercase;letter-spacing:0.04em;color:#6b7280;">Net Sales Revenue</div>
            <div style="font-size:18px;font-weight:700;color:#111827;margin-top:2px;"><?= to_currency($net_sales) ?></div>
        </div>
        <div style="background:#fff;border:1px solid #e5e7eb;border-radius:6px;padding:12px 14px;">
            <div style="font-size:11px;text-transform:uppercase;letter-spacing:0.04em;color:#6b7280;">Gross Profit</div>
            <div style="font-size:18px;font-weight:700;color:#059669;margin-top:2px;"><?= to_currency($gross_profit) ?></div>
        </div>
        <div style="background:#fff;border:1px solid #e5e7eb;border-radius:6px;padding:12px 14px;">
            <div style="font-size:11px;text-transform:uppercase;letter-spacing:0.04em;color:#6b7280;">Operating Expenses</div>
            <div style="font-size:18px;font-weight:700;color:#dc2626;margin-top:2px;"><?= to_currency($total_expenses) ?></div>
        </div>
        <div style="background:#fff;border:1px solid #e5e7eb;border-radius:6px;padding:12px 14px;">
            <div style="font-size:11px;text-transform:uppercase;letter-spacing:0.04em;color:#6b7280;">Net Operating Profit</div>
            <div style="font-size:18px;font-weight:700;color:<?= $net_operating_profit >= 0 ? '#059669' : '#dc2626' ?>;margin-top:2px;"><?= to_currency($net_operating_profit) ?></div>
        </div>
    </div>

    <!-- Odoo Financial Report Sheet -->
    <div class="aza-doc-sheet" style="padding:18px 24px;">
        <div style="display:flex;justify-content:space-between;align-items:baseline;flex-wrap:wrap;gap:8px;margin-bottom:12px;">
            <div>
                <div class="aza-doc-overline">Financial Report</div>
                <h2 style="margin:2px 0 0;font-size:18px;font-weight:700;color:#111827;">Profit and Loss Statement</h2>
            </div>
            <div class="text-muted" style="font-size:12px;">
                Period: <strong><?= esc($start_date) ?></strong> to <strong><?= esc($end_date) ?></strong>
            </div>
        </div>

        <ul class="nav nav-tabs print_hide" role="tablist">
            <li role="presentation" class="active">
                <a href="#tab-pl-operational" aria-controls="tab-pl-operational" role="tab" data-toggle="tab">
                    Operational P&amp;L (POS &amp; Expenses)
                </a>
            </li>
            <li role="presentation">
                <a href="#tab-pl-ledger" aria-controls="tab-pl-ledger" role="tab" data-toggle="tab">
                    General Ledger Income Statement
                </a>
            </li>
        </ul>

        <div class="tab-content" style="padding-top:12px;">
            <!-- Tab 1: Operational P&L -->
            <div role="tabpanel" class="tab-pane active" id="tab-pl-operational">
                <table class="aza-lines-table">
                    <thead>
                        <tr>
                            <th>Account Category</th>
                            <th style="width:28%;" class="text-right">Balance (<?= esc($config['currency_symbol']) ?>)</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr style="background:#f9fafb;">
                            <td colspan="2" style="font-weight:700;color:#111827;">Operating Revenue</td>
                        </tr>
                        <tr>
                            <td style="padding-left:24px;">Gross Sales Revenue</td>
                            <td class="text-right"><?= to_currency($gross_sales) ?></td>
                        </tr>
                        <tr>
                            <td style="padding-left:24px;">Less: Sales Discounts &amp; Allowances</td>
                            <td class="text-right" style="color:#dc2626;">-<?= to_currency($discounts) ?></td>
                        </tr>
                        <tr style="font-weight:600;border-top:1px solid #d1d5db;">
                            <td style="padding-left:12px;">Net Sales Revenue</td>
                            <td class="text-right"><?= to_currency($net_sales) ?></td>
                        </tr>

                        <tr style="background:#f9fafb;">
                            <td colspan="2" style="font-weight:700;color:#111827;">Cost of Revenue (COGS)</td>
                        </tr>
                        <tr>
                            <td style="padding-left:24px;">Direct Merchandise Cost</td>
                            <td class="text-right" style="color:#dc2626;">-<?= to_currency($cogs) ?></td>
                        </tr>
                        <tr style="font-weight:700;background:#f0fdf4;border-top:1px solid #bbf7d0;border-bottom:1px solid #bbf7d0;">
                            <td>Gross Profit</td>
                            <td class="text-right" style="color:#15803d;"><?= to_currency($gross_profit) ?></td>
                        </tr>

                        <tr style="background:#f9fafb;">
                            <td colspan="2" style="font-weight:700;color:#111827;">Operating Expenses</td>
                        </tr>
                        <?php if (empty($expense_rows)): ?>
                            <tr>
                                <td colspan="2" class="text-center text-muted" style="padding:16px;">No expenses recorded in this date range.</td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($expense_rows as $exp): ?>
                                <tr>
                                    <td style="padding-left:24px;"><?= esc($exp['category_name'] ?: 'Uncategorized') ?></td>
                                    <td class="text-right" style="color:#dc2626;">-<?= to_currency($exp['category_total']) ?></td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                        <tr style="font-weight:600;border-top:1px solid #d1d5db;">
                            <td style="padding-left:12px;">Total Operating Expenses</td>
                            <td class="text-right" style="color:#dc2626;">-<?= to_currency($total_expenses) ?></td>
                        </tr>

                        <tr style="font-weight:700;font-size:14px;background:<?= $net_operating_profit >= 0 ? '#f0fdfa' : '#fef2f2' ?>;border-top:2px solid #111827;">
                            <td>Net Operating Income / (Loss)</td>
                            <td class="text-right" style="color:<?= $net_operating_profit >= 0 ? '#0f766e' : '#b91c1c' ?>;"><?= to_currency($net_operating_profit) ?></td>
                        </tr>
                        <tr class="text-muted" style="font-size:12px;">
                            <td>Statutory Output VAT Collected</td>
                            <td class="text-right"><?= to_currency($total_tax) ?></td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <!-- Tab 2: General Ledger Income Statement -->
            <div role="tabpanel" class="tab-pane" id="tab-pl-ledger">
                <table class="aza-lines-table">
                    <thead>
                        <tr>
                            <th>GL Account</th>
                            <th style="width:28%;" class="text-right">Balance</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr style="background:#f9fafb;">
                            <td colspan="2" style="font-weight:700;color:#111827;">Revenue Accounts</td>
                        </tr>
                        <?php foreach ($ledger_pl['revenue_lines'] as $rl): ?>
                            <?php $rlLabel = esc($rl['account_code'] . ' - ' . $rl['account_name']); ?>
                            <tr>
                                <td style="padding-left:24px;">
                                    <?php if (! empty($rl['account_id'])): ?>
                                        <?= anchor('accounting/generalLedger?account_id=' . (int) $rl['account_id'] . '&start_date=' . urlencode((string) $ledger_pl['start_date']) . '&end_date=' . urlencode((string) $ledger_pl['end_date']), $rlLabel, ['title' => 'View General Ledger transactions']) ?>
                                    <?php else: ?>
                                        <?= $rlLabel ?>
                                    <?php endif; ?>
                                </td>
                                <td class="text-right"><?= to_currency($rl['amount']) ?></td>
                            </tr>
                        <?php endforeach; ?>
                        <tr style="font-weight:600;border-top:1px solid #d1d5db;">
                            <td style="padding-left:12px;">Total GL Revenue</td>
                            <td class="text-right"><?= to_currency($ledger_pl['total_revenue']) ?></td>
                        </tr>

                        <tr style="background:#f9fafb;">
                            <td colspan="2" style="font-weight:700;color:#111827;">Cost of Goods Sold (5xxx)</td>
                        </tr>
                        <?php foreach ($ledger_pl['cogs_lines'] as $cl): ?>
                            <?php $clLabel = esc($cl['account_code'] . ' - ' . $cl['account_name']); ?>
                            <tr>
                                <td style="padding-left:24px;">
                                    <?php if (! empty($cl['account_id'])): ?>
                                        <?= anchor('accounting/generalLedger?account_id=' . (int) $cl['account_id'] . '&start_date=' . urlencode((string) $ledger_pl['start_date']) . '&end_date=' . urlencode((string) $ledger_pl['end_date']), $clLabel, ['title' => 'View General Ledger transactions']) ?>
                                    <?php else: ?>
                                        <?= $clLabel ?>
                                    <?php endif; ?>
                                </td>
                                <td class="text-right" style="color:#dc2626;">-<?= to_currency($cl['amount']) ?></td>
                            </tr>
                        <?php endforeach; ?>
                        <tr style="font-weight:700;background:#f0fdf4;border-top:1px solid #bbf7d0;border-bottom:1px solid #bbf7d0;">
                            <td>GL Gross Profit</td>
                            <td class="text-right" style="color:#15803d;"><?= to_currency($ledger_pl['gross_profit']) ?></td>
                        </tr>

                        <tr style="background:#f9fafb;">
                            <td colspan="2" style="font-weight:700;color:#111827;">Operating &amp; Admin Expenses</td>
                        </tr>
                        <?php foreach ($ledger_pl['expense_lines'] as $el): ?>
                            <?php $elLabel = esc($el['account_code'] . ' - ' . $el['account_name']); ?>
                            <tr>
                                <td style="padding-left:24px;">
                                    <?php if (! empty($el['account_id'])): ?>
                                        <?= anchor('accounting/generalLedger?account_id=' . (int) $el['account_id'] . '&start_date=' . urlencode((string) $ledger_pl['start_date']) . '&end_date=' . urlencode((string) $ledger_pl['end_date']), $elLabel, ['title' => 'View General Ledger transactions']) ?>
                                    <?php else: ?>
                                        <?= $elLabel ?>
                                    <?php endif; ?>
                                </td>
                                <td class="text-right" style="color:#dc2626;">-<?= to_currency($el['amount']) ?></td>
                            </tr>
                        <?php endforeach; ?>

                        <tr style="font-weight:700;font-size:14px;background:<?= $ledger_pl['net_profit'] >= 0 ? '#f0fdfa' : '#fef2f2' ?>;border-top:2px solid #111827;">
                            <td>GL Net Profit / (Loss)</td>
                            <td class="text-right" style="color:<?= $ledger_pl['net_profit'] >= 0 ? '#0f766e' : '#b91c1c' ?>;"><?= to_currency($ledger_pl['net_profit']) ?></td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

<?php elseif ($active_tab === 'balance_sheet'): ?>
    <!-- Compact Single-Row Filter Bar -->
    <div class="print_hide" style="display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:10px;background:#fff;border:1px solid #e5e7eb;border-radius:6px;padding:10px 14px;margin-bottom:14px;">
        <?= form_open('accounting/balanceSheet', ['method' => 'get', 'style' => 'display:flex;align-items:center;gap:8px;flex-wrap:wrap;margin:0;']) ?>
            <span style="font-size:12px;font-weight:600;color:#4b5563;">As of Date:</span>
            <input type="date" name="end_date" class="form-control input-sm" style="width:auto;" value="<?= esc($as_of_date) ?>">
            <button type="submit" class="btn btn-primary btn-sm">Apply</button>
        <?= form_close() ?>
        <div style="display:flex;align-items:center;gap:6px;">
            <span class="aza-pill is-info">Basis: Accrual</span>
            <span class="aza-pill <?= ! empty($ledger_bs['is_balanced']) ? 'is-success' : 'is-warning' ?>">
                <?= ! empty($ledger_bs['is_balanced']) ? 'GL Balanced' : 'GL Unbalanced' ?>
            </span>
        </div>
    </div>

    <!-- KPI Summary Strip -->
    <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(190px,1fr));gap:12px;margin-bottom:16px;">
        <div style="background:#fff;border:1px solid #e5e7eb;border-radius:6px;padding:12px 14px;">
            <div style="font-size:11px;text-transform:uppercase;letter-spacing:0.04em;color:#6b7280;">Total Assets</div>
            <div style="font-size:18px;font-weight:700;color:#111827;margin-top:2px;"><?= to_currency($total_assets) ?></div>
        </div>
        <div style="background:#fff;border:1px solid #e5e7eb;border-radius:6px;padding:12px 14px;">
            <div style="font-size:11px;text-transform:uppercase;letter-spacing:0.04em;color:#6b7280;">Total Liabilities</div>
            <div style="font-size:18px;font-weight:700;color:#dc2626;margin-top:2px;"><?= to_currency($tax_payable + $accounts_payable) ?></div>
        </div>
        <div style="background:#fff;border:1px solid #e5e7eb;border-radius:6px;padding:12px 14px;">
            <div style="font-size:11px;text-transform:uppercase;letter-spacing:0.04em;color:#6b7280;">Owner Equity</div>
            <div style="font-size:18px;font-weight:700;color:#059669;margin-top:2px;"><?= to_currency($owner_equity) ?></div>
        </div>
        <div style="background:#fff;border:1px solid #e5e7eb;border-radius:6px;padding:12px 14px;">
            <div style="font-size:11px;text-transform:uppercase;letter-spacing:0.04em;color:#6b7280;">Cash &amp; Bank</div>
            <div style="font-size:18px;font-weight:700;color:#0284c7;margin-top:2px;"><?= to_currency($cash_on_hand + $total_bank_digital) ?></div>
        </div>
    </div>

    <!-- Odoo Paper Sheet with Notebook Tabs -->
    <div class="aza-doc-sheet" style="padding:18px 24px;">
        <div style="display:flex;justify-content:space-between;align-items:baseline;flex-wrap:wrap;gap:8px;margin-bottom:12px;">
            <div>
                <div class="aza-doc-overline">Financial Report</div>
                <h2 style="margin:2px 0 0;font-size:18px;font-weight:700;color:#111827;">Balance Sheet</h2>
            </div>
            <div class="text-muted" style="font-size:12px;">As of <strong><?= esc($as_of_date) ?></strong></div>
        </div>

        <ul class="nav nav-tabs print_hide" role="tablist">
            <li role="presentation" class="active"><a href="#tab-bs-operational" role="tab" data-toggle="tab">Operational Summary</a></li>
            <li role="presentation"><a href="#tab-bs-ledger" role="tab" data-toggle="tab">General Ledger Balance Sheet</a></li>
            <?php if (! empty($aging)): ?>
                <li role="presentation"><a href="#tab-bs-aging" role="tab" data-toggle="tab">AR / AP Aging</a></li>
            <?php endif; ?>
        </ul>

        <div class="tab-content" style="padding-top:12px;">
            <div role="tabpanel" class="tab-pane active" id="tab-bs-operational">
                <table class="aza-lines-table">
                    <thead><tr><th>Account Category</th><th style="width:28%;" class="text-right">Balance</th></tr></thead>
                    <tbody>
                        <tr style="background:#f9fafb;"><td colspan="2" style="font-weight:700;color:#111827;">Assets</td></tr>
                        <tr><td style="padding-left:24px;">Cash on Hand</td><td class="text-right"><?= to_currency($cash_on_hand) ?></td></tr>
                        <tr><td style="padding-left:24px;">Bank &amp; Mobile Money Accounts</td><td class="text-right"><?= to_currency($total_bank_digital) ?></td></tr>
                        <tr><td style="padding-left:24px;">Merchandise Inventory Valuation</td><td class="text-right"><?= to_currency($inventory_valuation) ?></td></tr>
                        <tr><td style="padding-left:24px;">Accounts Receivable</td><td class="text-right"><?= to_currency($accounts_receivable) ?></td></tr>
                        <tr><td style="padding-left:24px;">Fixed Assets (Net)</td><td class="text-right"><?= to_currency($net_fixed_assets) ?></td></tr>
                        <tr style="font-weight:700;background:#f0fdfa;border-top:2px solid #111827;"><td>Total Assets</td><td class="text-right"><?= to_currency($total_assets) ?></td></tr>

                        <tr style="background:#f9fafb;"><td colspan="2" style="font-weight:700;color:#111827;">Liabilities &amp; Equity</td></tr>
                        <tr><td style="padding-left:24px;">Sales Tax Payable</td><td class="text-right"><?= to_currency($tax_payable) ?></td></tr>
                        <tr><td style="padding-left:24px;">Accounts Payable (Open Supplier Invoices)</td><td class="text-right"><?= to_currency($accounts_payable) ?></td></tr>
                        <tr><td style="padding-left:24px;">Retained Operating Earnings</td><td class="text-right"><?= to_currency($retained_earnings) ?></td></tr>
                        <tr><td style="padding-left:24px;">Owner Capital &amp; Net Valuation Equity</td><td class="text-right"><?= to_currency($owner_equity - $retained_earnings) ?></td></tr>
                        <tr style="font-weight:700;background:#f0fdfa;border-top:2px solid #111827;"><td>Total Liabilities &amp; Equity</td><td class="text-right"><?= to_currency($total_equity_liab) ?></td></tr>
                    </tbody>
                </table>
            </div>

            <div role="tabpanel" class="tab-pane" id="tab-bs-ledger">
                <table class="aza-lines-table">
                    <thead><tr><th>GL Account</th><th style="width:28%;" class="text-right">Balance</th></tr></thead>
                    <tbody>
                        <tr style="background:#f9fafb;"><td colspan="2" style="font-weight:700;color:#111827;">GL Assets</td></tr>
                        <?php foreach ($ledger_bs['assets'] as $a): ?>
                            <tr><td style="padding-left:24px;"><?= esc($a['account_code'] . ' - ' . $a['account_name']) ?></td><td class="text-right"><?= to_currency($a['balance']) ?></td></tr>
                        <?php endforeach; ?>
                        <tr style="font-weight:700;border-top:1px solid #d1d5db;"><td style="padding-left:12px;">Total GL Assets</td><td class="text-right"><?= to_currency($ledger_bs['total_assets']) ?></td></tr>

                        <tr style="background:#f9fafb;"><td colspan="2" style="font-weight:700;color:#111827;">GL Liabilities</td></tr>
                        <?php foreach ($ledger_bs['liabilities'] as $l): ?>
                            <tr><td style="padding-left:24px;"><?= esc($l['account_code'] . ' - ' . $l['account_name']) ?></td><td class="text-right"><?= to_currency($l['balance']) ?></td></tr>
                        <?php endforeach; ?>
                        <tr style="font-weight:700;border-top:1px solid #d1d5db;"><td style="padding-left:12px;">Total GL Liabilities</td><td class="text-right"><?= to_currency($ledger_bs['total_liabilities']) ?></td></tr>

                        <tr style="background:#f9fafb;"><td colspan="2" style="font-weight:700;color:#111827;">GL Equity &amp; Current Earnings</td></tr>
                        <?php foreach ($ledger_bs['equity'] as $e): ?>
                            <tr><td style="padding-left:24px;"><?= esc($e['account_code'] . ' - ' . $e['account_name']) ?></td><td class="text-right"><?= to_currency($e['balance']) ?></td></tr>
                        <?php endforeach; ?>
                        <tr><td style="padding-left:24px;">Current Period Unclosed Earnings</td><td class="text-right"><?= to_currency($ledger_bs['current_net_earnings']) ?></td></tr>
                        <tr style="font-weight:700;background:#f0fdfa;border-top:2px solid #111827;"><td>Total GL Liabilities &amp; Equity</td><td class="text-right"><?= to_currency($ledger_bs['total_liabilities_equity']) ?></td></tr>
                    </tbody>
                </table>
            </div>

            <?php if (! empty($aging)): ?>
                <div role="tabpanel" class="tab-pane" id="tab-bs-aging">
                    <table class="aza-lines-table">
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
            <?php endif; ?>
        </div>
    </div>

<?php elseif ($active_tab === 'cash_flow'): ?>
    <!-- Compact Single-Row Filter Bar -->
    <div class="print_hide" style="display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:10px;background:#fff;border:1px solid #e5e7eb;border-radius:6px;padding:10px 14px;margin-bottom:14px;">
        <?= form_open('accounting/cashFlow', ['method' => 'get', 'style' => 'display:flex;align-items:center;gap:8px;flex-wrap:wrap;margin:0;']) ?>
            <span style="font-size:12px;font-weight:600;color:#4b5563;">Period:</span>
            <input type="date" name="start_date" class="form-control input-sm" style="width:auto;" value="<?= esc($start_date) ?>">
            <span class="text-muted" style="font-size:12px;">to</span>
            <input type="date" name="end_date" class="form-control input-sm" style="width:auto;" value="<?= esc($end_date) ?>">
            <button type="submit" class="btn btn-primary btn-sm">Apply</button>
        <?= form_close() ?>
        <span class="aza-pill is-info">Basis: Cash</span>
    </div>

    <!-- KPI Summary Strip -->
    <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(190px,1fr));gap:12px;margin-bottom:16px;">
        <div style="background:#fff;border:1px solid #e5e7eb;border-radius:6px;padding:12px 14px;">
            <div style="font-size:11px;text-transform:uppercase;letter-spacing:0.04em;color:#6b7280;">Operating Cash Flow</div>
            <div style="font-size:18px;font-weight:700;color:<?= $cash_flow['net_operating_cash_flow'] >= 0 ? '#059669' : '#dc2626' ?>;margin-top:2px;"><?= to_currency($cash_flow['net_operating_cash_flow']) ?></div>
        </div>
        <div style="background:#fff;border:1px solid #e5e7eb;border-radius:6px;padding:12px 14px;">
            <div style="font-size:11px;text-transform:uppercase;letter-spacing:0.04em;color:#6b7280;">Investing Cash Flow</div>
            <div style="font-size:18px;font-weight:700;color:#111827;margin-top:2px;"><?= to_currency($cash_flow['net_investing_cash_flow']) ?></div>
        </div>
        <div style="background:#fff;border:1px solid #e5e7eb;border-radius:6px;padding:12px 14px;">
            <div style="font-size:11px;text-transform:uppercase;letter-spacing:0.04em;color:#6b7280;">Financing Cash Flow</div>
            <div style="font-size:18px;font-weight:700;color:#111827;margin-top:2px;"><?= to_currency($cash_flow['net_financing_cash_flow']) ?></div>
        </div>
        <div style="background:#fff;border:1px solid #e5e7eb;border-radius:6px;padding:12px 14px;">
            <div style="font-size:11px;text-transform:uppercase;letter-spacing:0.04em;color:#6b7280;">Net Cash Change</div>
            <div style="font-size:18px;font-weight:700;color:<?= $cash_flow['net_cash_change'] >= 0 ? '#059669' : '#dc2626' ?>;margin-top:2px;"><?= to_currency($cash_flow['net_cash_change']) ?></div>
        </div>
    </div>

    <div class="aza-doc-sheet" style="padding:18px 24px;">
        <div style="display:flex;justify-content:space-between;align-items:baseline;flex-wrap:wrap;gap:8px;margin-bottom:12px;">
            <div>
                <div class="aza-doc-overline">Financial Report</div>
                <h2 style="margin:2px 0 0;font-size:18px;font-weight:700;color:#111827;">Statement of Cash Flows</h2>
            </div>
            <div class="text-muted" style="font-size:12px;">Period: <strong><?= esc($start_date) ?></strong> to <strong><?= esc($end_date) ?></strong></div>
        </div>

        <table class="aza-lines-table">
            <thead><tr><th>Cash Flow Activity</th><th style="width:28%;" class="text-right">Amount</th></tr></thead>
            <tbody>
                <tr style="background:#f9fafb;"><td colspan="2" style="font-weight:700;color:#111827;">1. Operating Activities</td></tr>
                <tr><td style="padding-left:24px;">Cash Receipts from Customers</td><td class="text-right"><?= to_currency($cash_flow['receipts_from_customers']) ?></td></tr>
                <tr><td style="padding-left:24px;">Cash Paid for Operating Expenses</td><td class="text-right" style="color:#dc2626;">-<?= to_currency($cash_flow['operating_expenses_paid']) ?></td></tr>
                <tr><td style="padding-left:24px;">Cash Paid to Suppliers (PO Invoices)</td><td class="text-right" style="color:#dc2626;">-<?= to_currency($cash_flow['supplier_payments']) ?></td></tr>
                <tr style="font-weight:600;border-top:1px solid #d1d5db;"><td style="padding-left:12px;">Net Cash from Operating Activities</td><td class="text-right"><?= to_currency($cash_flow['net_operating_cash_flow']) ?></td></tr>

                <tr style="background:#f9fafb;"><td colspan="2" style="font-weight:700;color:#111827;">2. Investing Activities</td></tr>
                <tr><td style="padding-left:24px;">Purchases of Fixed Assets</td><td class="text-right" style="color:#dc2626;">-<?= to_currency($cash_flow['fixed_asset_purchases']) ?></td></tr>
                <tr style="font-weight:600;border-top:1px solid #d1d5db;"><td style="padding-left:12px;">Net Cash from Investing Activities</td><td class="text-right"><?= to_currency($cash_flow['net_investing_cash_flow']) ?></td></tr>

                <tr style="background:#f9fafb;"><td colspan="2" style="font-weight:700;color:#111827;">3. Financing Activities</td></tr>
                <tr><td style="padding-left:24px;">Net Owner Equity &amp; Financing Adjustments</td><td class="text-right"><?= to_currency($cash_flow['net_financing_cash_flow']) ?></td></tr>

                <tr style="font-weight:700;font-size:14px;background:<?= $cash_flow['net_cash_change'] >= 0 ? '#f0fdfa' : '#fef2f2' ?>;border-top:2px solid #111827;">
                    <td>Net Increase / (Decrease) in Cash</td>
                    <td class="text-right" style="color:<?= $cash_flow['net_cash_change'] >= 0 ? '#0f766e' : '#b91c1c' ?>;"><?= to_currency($cash_flow['net_cash_change']) ?></td>
                </tr>
            </tbody>
        </table>
    </div>

<?php elseif ($active_tab === 'trial_balance'): ?>
    <!-- Compact Single-Row Filter & Search Bar -->
    <div class="print_hide" style="display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:10px;background:#fff;border:1px solid #e5e7eb;border-radius:6px;padding:10px 14px;margin-bottom:14px;">
        <div style="display:flex;align-items:center;gap:8px;flex-wrap:wrap;">
            <?= form_open('accounting/trialBalance', ['method' => 'get', 'style' => 'display:flex;align-items:center;gap:6px;margin:0;']) ?>
                <span style="font-size:12px;font-weight:600;color:#4b5563;">As of:</span>
                <input type="date" name="end_date" class="form-control input-sm" style="width:auto;" value="<?= esc($as_of_date) ?>">
                <button type="submit" class="btn btn-primary btn-sm">Apply</button>
            <?= form_close() ?>
            <input type="text" id="aza-tb-search" class="form-control input-sm" placeholder="Filter accounts..." style="width:220px;">
        </div>
        <span class="aza-pill <?= $trial_balance['is_balanced'] ? 'is-success' : 'is-danger' ?>">
            <?= $trial_balance['is_balanced'] ? 'Balanced' : 'Unbalanced' ?>
        </span>
    </div>

    <div class="aza-doc-sheet" style="padding:18px 24px;">
        <div style="display:flex;justify-content:space-between;align-items:baseline;flex-wrap:wrap;gap:8px;margin-bottom:12px;">
            <div>
                <div class="aza-doc-overline">General Ledger</div>
                <h2 style="margin:2px 0 0;font-size:18px;font-weight:700;color:#111827;">Trial Balance</h2>
            </div>
            <div class="text-muted" style="font-size:12px;">As of <strong><?= esc($trial_balance['as_of_date']) ?></strong></div>
        </div>

        <table class="aza-lines-table">
            <thead>
                <tr>
                    <th style="width:14%;">Code</th>
                    <th>Account Name</th>
                    <th style="width:16%;">Type</th>
                    <th style="width:18%;" class="text-right">Debit</th>
                    <th style="width:18%;" class="text-right">Credit</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($trial_balance['rows'] as $row): ?>
                    <tr class="js-tb-row">
                        <td><strong><?= esc($row['account_code']) ?></strong></td>
                        <td><?= anchor('accounting/generalLedger?account_id=' . (int) $row['account_id'], esc($row['account_name'])) ?></td>
                        <td><span class="aza-pill"><?= esc(ucfirst($row['account_type'])) ?></span></td>
                        <td class="text-right"><?= to_currency($row['debit_balance']) ?></td>
                        <td class="text-right"><?= to_currency($row['credit_balance']) ?></td>
                    </tr>
                <?php endforeach; ?>
                <tr style="font-weight:700;background:#f0fdfa;border-top:2px solid #111827;">
                    <td colspan="3">Total</td>
                    <td class="text-right"><?= to_currency($trial_balance['total_debit']) ?></td>
                    <td class="text-right"><?= to_currency($trial_balance['total_credit']) ?></td>
                </tr>
            </tbody>
        </table>
    </div>
    <script>
    (function() {
        const inp = document.getElementById('aza-tb-search');
        if (!inp) return;
        inp.addEventListener('input', function() {
            const q = (inp.value || '').toLowerCase().trim();
            document.querySelectorAll('.js-tb-row').forEach(function(r) {
                r.style.display = (q === '' || (r.textContent || '').toLowerCase().includes(q)) ? '' : 'none';
            });
        });
    })();
    </script>

<?php elseif ($active_tab === 'chart_of_accounts'): ?>
    <div id="aza-coa-filter-bar" class="aza-acc-filter-bar" style="margin-bottom:14px;border:1px solid #e5e7eb;border-radius:6px;background:#fff;padding:10px 14px;display:flex;align-items:center;flex-wrap:wrap;gap:6px;" role="group" aria-label="Account class filter">
        <button type="button" class="aza-acc-chip is-active" data-coa-filter="all">All Accounts</button>
        <button type="button" class="aza-acc-chip" data-coa-filter="asset">Assets (1xxx)</button>
        <button type="button" class="aza-acc-chip" data-coa-filter="liability">Liabilities</button>
        <button type="button" class="aza-acc-chip" data-coa-filter="equity">Equity (2xxx)</button>
        <button type="button" class="aza-acc-chip" data-coa-filter="revenue">Revenue (4xxx)</button>
        <button type="button" class="aza-acc-chip" data-coa-filter="expense">Expenses (5xxx-6xxx)</button>
        <input type="text" id="aza-coa-search" class="form-control input-sm print_hide" placeholder="Search code or name..." style="width:200px;margin-left:auto;">
        <button type="button" class="btn btn-primary btn-sm print_hide" style="white-space:nowrap;" data-toggle="collapse" data-target="#aza-coa-add-wrap" aria-expanded="false">
            <?= AzaIcons::ui('plus', 14) ?> New Account
        </button>
    </div>

    <div id="aza-coa-add-wrap" class="collapse print_hide" style="margin-bottom:16px;">
        <div class="aza-doc-sheet" style="padding:18px 24px;">
            <div class="aza-doc-overline">General Ledger</div>
            <h2 style="margin:2px 0 12px;font-size:18px;font-weight:700;color:#111827;">New Ledger Account</h2>
            <?= form_open('accounting/saveAccount') ?>
                <?= csrf_field() ?>
                <div class="aza-doc-fields">
                    <div class="aza-doc-field">
                        <label>Account Code</label>
                        <input class="form-control input-sm" name="account_code" maxlength="20" required placeholder="e.g. 1030">
                    </div>
                    <div class="aza-doc-field">
                        <label>Account Name</label>
                        <input class="form-control input-sm" name="account_name" maxlength="150" required placeholder="Account Name">
                    </div>
                    <div class="aza-doc-field">
                        <label>Account Type</label>
                        <select name="account_type" class="form-control input-sm" required>
                            <option value="asset">Asset</option>
                            <option value="liability">Liability</option>
                            <option value="equity">Equity</option>
                            <option value="revenue">Revenue</option>
                            <option value="expense">Expense</option>
                        </select>
                    </div>
                    <div class="aza-doc-field">
                        <label>Sub-Type</label>
                        <input class="form-control input-sm" name="sub_type" maxlength="40" placeholder="cash, ar, ap...">
                    </div>
                    <div class="aza-doc-field">
                        <label>Opening Balance &amp; Currency</label>
                        <div style="display:flex;gap:6px;">
                            <input type="number" step="0.01" class="form-control input-sm" name="opening_balance" value="0" placeholder="0.00">
                            <input class="form-control input-sm" name="currency_code" maxlength="3" value="<?= esc((string) ($config['currency_code'] ?? 'USD')) ?>" style="width:90px;">
                        </div>
                    </div>
                    <div class="aza-doc-field">
                        <label>Description</label>
                        <input class="form-control input-sm" name="description" maxlength="255" placeholder="Optional description">
                    </div>
                </div>
                <div style="margin-top:14px;display:flex;justify-content:flex-end;">
                    <button class="btn btn-primary btn-sm" type="submit"><?= AzaIcons::ui('check', 14) ?> Save Account</button>
                </div>
            <?= form_close() ?>
        </div>
    </div>

    <div class="aza-doc-sheet" style="padding:16px 20px;">
        <div class="table-responsive">
            <table class="aza-lines-table" id="aza-coa-table">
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
                        <tr class="js-coa-row" data-acc-type="<?= esc(strtolower((string) $acc['account_type']), 'attr') ?>">
                            <td><strong><?= esc($acc['account_code']) ?></strong></td>
                            <td><?= anchor('accounting/generalLedger?account_id=' . (int) $acc['account_id'], esc($acc['account_name'])) ?></td>
                            <td>
                                <span class="aza-pill is-info"><?= esc(ucfirst($acc['account_type'])) ?></span>
                                <?php if (! empty($acc['sub_type'])): ?>
                                    <span class="aza-pill"><?= esc($acc['sub_type']) ?></span>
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
    <script>
    (function() {
        const inp = document.getElementById('aza-coa-search');
        if (!inp) return;
        inp.addEventListener('input', function() {
            const q = (inp.value || '').toLowerCase().trim();
            document.querySelectorAll('.js-coa-row').forEach(function(r) {
                r.style.display = (q === '' || (r.textContent || '').toLowerCase().includes(q)) ? '' : 'none';
            });
        });
    })();
    </script>

<?php elseif ($active_tab === 'journal_entries'): ?>
    <?php
    $jeTotal    = count($journal_entries ?? []);
    $jeReversed = 0;
    foreach ($journal_entries ?? [] as $jeRow) {
        if (! empty($jeRow['reversed_by_entry_id'])) {
            $jeReversed++;
        }
    }
    $jeActive = $jeTotal - $jeReversed;
    ?>

    <!-- Compact Single-Row Action & Search Bar -->
    <div class="print_hide" style="display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:10px;background:#fff;border:1px solid #e5e7eb;border-radius:6px;padding:10px 14px;margin-bottom:14px;">
        <div style="display:flex;align-items:center;gap:8px;flex-wrap:wrap;">
            <button type="button" class="btn btn-primary btn-sm" data-toggle="collapse" data-target="#aza-je-add-wrap" aria-expanded="false">
                <?= AzaIcons::ui('plus', 14) ?> New Manual Entry
            </button>
            <input type="text" id="aza-je-search" class="form-control input-sm" placeholder="Filter entries by #, description, or account..." style="width:280px;">
        </div>
        <div style="display:flex;align-items:center;gap:6px;">
            <span class="aza-pill is-success"><?= $jeActive ?> Posted</span>
            <?php if ($jeReversed > 0): ?>
                <span class="aza-pill is-danger"><?= $jeReversed ?> Reversed</span>
            <?php endif; ?>
        </div>
    </div>

    <!-- Collapsible Odoo Paper Sheet: New Manual Journal Entry -->
    <div id="aza-je-add-wrap" class="collapse print_hide" style="margin-bottom:16px;">
        <div class="aza-doc-sheet" style="padding:18px 24px;">
            <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:12px;">
                <div>
                    <div class="aza-doc-overline">Double-Entry Posting</div>
                    <h2 style="margin:2px 0 0;font-size:18px;font-weight:700;color:#111827;">New Manual Journal Entry</h2>
                </div>
            </div>

            <?= form_open('accounting/saveJournalEntry') ?>
                <?= csrf_field() ?>
                <div class="aza-doc-fields">
                    <div class="aza-doc-field">
                        <label>Entry Date</label>
                        <input type="date" name="entry_date" class="form-control input-sm" value="<?= esc(date('Y-m-d')) ?>" required>
                    </div>
                    <div class="aza-doc-field">
                        <label>Reference #</label>
                        <input name="reference" class="form-control input-sm" maxlength="64" placeholder="Reference #">
                    </div>
                    <div class="aza-doc-field">
                        <label>Description / Narration</label>
                        <input name="description" class="form-control input-sm" maxlength="255" required placeholder="Journal description / narration">
                    </div>
                    <div class="aza-doc-field">
                        <label>Currency &amp; Exchange Rate</label>
                        <div style="display:flex;gap:6px;">
                            <input name="currency_code" class="form-control input-sm" maxlength="3" value="<?= esc((string) ($config['currency_code'] ?? 'USD')) ?>" placeholder="Currency" style="width:90px;">
                            <input type="number" step="0.000001" min="0.000001" name="exchange_rate" class="form-control input-sm" value="1" placeholder="Rate">
                        </div>
                    </div>
                </div>

                <div class="aza-lines-desktop-wrap" style="margin-top:14px;">
                    <table class="aza-lines-table" id="manual_journal_lines">
                        <thead>
                            <tr>
                                <th style="width:30%;">Account</th>
                                <th style="width:20%;">Cost Centre</th>
                                <th style="width:14%;" class="text-right">Debit</th>
                                <th style="width:14%;" class="text-right">Credit</th>
                                <th style="width:22%;">Memo</th>
                            </tr>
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
                                    <td><input type="number" step="0.01" min="0" name="lines[<?= $i ?>][debit]" class="form-control input-sm text-right" value="0"></td>
                                    <td><input type="number" step="0.01" min="0" name="lines[<?= $i ?>][credit]" class="form-control input-sm text-right" value="0"></td>
                                    <td><input name="lines[<?= $i ?>][memo]" class="form-control input-sm" placeholder="Line memo"></td>
                                </tr>
                            <?php endfor; ?>
                        </tbody>
                    </table>
                    <button type="button" id="add_journal_line_btn" class="aza-add-line-link">
                        <?= AzaIcons::ui('plus', 15) ?>
                        <span>Add a line</span>
                    </button>
                </div>

                <div style="margin-top:14px;display:flex;justify-content:flex-end;">
                    <button class="btn btn-primary btn-sm" type="submit">
                        <?= AzaIcons::ui('check', 14) ?> Post Journal Entry
                    </button>
                </div>
            <?= form_close() ?>
        </div>
    </div>

    <!-- Posted Journal Entries List -->
    <?php if (empty($journal_entries)): ?>
        <div class="aza-doc-sheet" style="padding:28px;text-align:center;">
            <p class="text-muted" style="margin:0;">No journal entries recorded in this period.</p>
        </div>
    <?php else: ?>
        <div id="aza-je-list" style="display:flex;flex-direction:column;gap:12px;">
            <?php foreach ($journal_entries as $je): ?>
                <?php $isReversed = ! empty($je['reversed_by_entry_id']); ?>
                <div class="aza-doc-sheet js-je-card" style="padding:14px 18px;<?= $isReversed ? 'border-left:3px solid #dc2626;' : '' ?>">
                    <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:8px;padding-bottom:10px;border-bottom:1px solid #e5e7eb;margin-bottom:10px;">
                        <div style="display:flex;align-items:center;flex-wrap:wrap;gap:6px;">
                            <strong style="font-size:14px;color:#111827;"><?= esc($je['entry_number']) ?></strong>
                            <span class="text-muted" style="font-size:12px;"><?= esc($je['entry_date']) ?></span>
                            <span style="color:#374151;font-size:13px;">&middot; <?= esc($je['description']) ?></span>
                            <span class="aza-pill is-info"><?= esc(ucfirst((string) ($je['entry_type'] ?? 'manual'))) ?></span>
                            <?php if (! empty($je['source_type'])): ?>
                                <span class="aza-pill"><?= esc($je['source_type'] . '#' . ($je['source_id'] ?? '')) ?></span>
                            <?php endif; ?>
                            <?php if ($isReversed): ?>
                                <span class="aza-pill is-danger">Reversed by JE #<?= (int) $je['reversed_by_entry_id'] ?></span>
                            <?php elseif (($je['status'] ?? '') === 'posted'): ?>
                                <span class="aza-pill is-success">Posted</span>
                            <?php endif; ?>
                        </div>
                        <div class="text-muted" style="font-size:12px;">
                            <?= esc($je['currency_code']) ?> (Rate: <?= esc($je['exchange_rate']) ?>)
                        </div>
                    </div>

                    <table class="aza-lines-table">
                        <thead>
                            <tr>
                                <th>Account</th>
                                <th style="width:16%;" class="text-right">Debit</th>
                                <th style="width:16%;" class="text-right">Credit</th>
                                <th style="width:28%;">Memo</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($je['lines'] as $line): ?>
                                <tr>
                                    <td><?= esc($line['account_code'] . ' - ' . $line['account_name']) ?></td>
                                    <td class="text-right"><?= to_currency($line['debit']) ?></td>
                                    <td class="text-right"><?= to_currency($line['credit']) ?></td>
                                    <td class="text-muted"><?= esc($line['memo'] ?? '') ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>

                    <?php if (($je['status'] ?? '') === 'posted' && ! $isReversed): ?>
                        <div class="print_hide" style="margin-top:10px;padding-top:10px;border-top:1px solid #f3f4f6;display:flex;justify-content:flex-end;">
                            <?= form_open('accounting/reverseJournal/' . (int) $je['journal_entry_id'], ['style' => 'display:flex;align-items:center;gap:6px;flex-wrap:wrap;margin:0;']) ?>
                                <?= csrf_field() ?>
                                <input name="reversal_reason" class="form-control input-sm" style="width:220px;" required placeholder="Reversal reason">
                                <input type="date" name="reversal_date" class="form-control input-sm" style="width:auto;" value="<?= esc(date('Y-m-d')) ?>">
                                <button type="submit" class="btn btn-default btn-xs text-danger">Reverse Entry</button>
                            <?= form_close() ?>
                        </div>
                    <?php endif; ?>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

    <script>
    (function() {
        const searchInput = document.getElementById('aza-je-search');
        if (searchInput) {
            searchInput.addEventListener('input', function() {
                const q = (searchInput.value || '').toLowerCase().trim();
                document.querySelectorAll('.js-je-card').forEach(function(card) {
                    const text = (card.textContent || '').toLowerCase();
                    card.style.display = (q === '' || text.includes(q)) ? '' : 'none';
                });
            });
        }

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
    <?php
    $faCost    = 0.0;
    $faAccum   = 0.0;
    $faBook    = 0.0;
    $faMonthly = 0.0;
    foreach ($fixed_assets ?? [] as $faRow) {
        $faCost    += (float) ($faRow['purchase_cost'] ?? 0);
        $faAccum   += (float) ($faRow['accumulated_depreciation'] ?? 0);
        $faBook    += (float) ($faRow['book_value'] ?? 0);
        $faMonthly += (float) ($faRow['monthly_depreciation'] ?? 0);
    }
    ?>

    <!-- Single-Row Action & Search Bar -->
    <div class="print_hide" style="display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:10px;background:#fff;border:1px solid #e5e7eb;border-radius:6px;padding:10px 14px;margin-bottom:14px;">
        <div style="display:flex;align-items:center;gap:8px;flex-wrap:wrap;">
            <button type="button" class="btn btn-primary btn-sm" data-toggle="collapse" data-target="#aza-fa-new-wrap" aria-expanded="false">
                <?= AzaIcons::ui('plus', 14) ?> Register Fixed Asset
            </button>
            <input type="text" id="aza-fa-search" class="form-control input-sm" placeholder="Filter assets by code or name..." style="width:240px;">
        </div>
        <span class="aza-pill is-info"><?= count($fixed_assets ?? []) ?> Assets</span>
    </div>

    <!-- KPI Summary Strip -->
    <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(190px,1fr));gap:12px;margin-bottom:16px;">
        <div style="background:#fff;border:1px solid #e5e7eb;border-radius:6px;padding:12px 14px;">
            <div style="font-size:11px;text-transform:uppercase;letter-spacing:0.04em;color:#6b7280;">Total Acquisition Cost</div>
            <div style="font-size:18px;font-weight:700;color:#111827;margin-top:2px;"><?= to_currency($faCost) ?></div>
        </div>
        <div style="background:#fff;border:1px solid #e5e7eb;border-radius:6px;padding:12px 14px;">
            <div style="font-size:11px;text-transform:uppercase;letter-spacing:0.04em;color:#6b7280;">Accumulated Depreciation</div>
            <div style="font-size:18px;font-weight:700;color:#dc2626;margin-top:2px;"><?= to_currency($faAccum) ?></div>
        </div>
        <div style="background:#fff;border:1px solid #e5e7eb;border-radius:6px;padding:12px 14px;">
            <div style="font-size:11px;text-transform:uppercase;letter-spacing:0.04em;color:#6b7280;">Net Book Value</div>
            <div style="font-size:18px;font-weight:700;color:#059669;margin-top:2px;"><?= to_currency($faBook) ?></div>
        </div>
        <div style="background:#fff;border:1px solid #e5e7eb;border-radius:6px;padding:12px 14px;">
            <div style="font-size:11px;text-transform:uppercase;letter-spacing:0.04em;color:#6b7280;">Monthly Depreciation</div>
            <div style="font-size:18px;font-weight:700;color:#0284c7;margin-top:2px;"><?= to_currency($faMonthly) ?></div>
        </div>
    </div>

    <!-- Collapsible Odoo Sheet: Register Fixed Asset -->
    <div id="aza-fa-new-wrap" class="collapse print_hide" style="margin-bottom:16px;">
        <div class="aza-doc-sheet" style="padding:18px 24px;">
            <div class="aza-doc-overline">Fixed Assets</div>
            <h2 style="margin:2px 0 12px;font-size:18px;font-weight:700;color:#111827;">Register Fixed Asset</h2>
            <?= form_open('accounting/saveFixedAsset') ?>
                <?= csrf_field() ?>
                <div class="aza-doc-fields">
                    <div class="aza-doc-field">
                        <label>Asset Code</label>
                        <input class="form-control input-sm" name="asset_code" maxlength="32" placeholder="Auto-generated if blank">
                    </div>
                    <div class="aza-doc-field">
                        <label>Asset Name</label>
                        <input class="form-control input-sm" name="asset_name" maxlength="150" required placeholder="Asset Name">
                    </div>
                    <div class="aza-doc-field">
                        <label>Category &amp; Purchase Date</label>
                        <div style="display:flex;gap:6px;">
                            <input class="form-control input-sm" name="category" maxlength="64" placeholder="e.g. Equipment">
                            <input type="date" class="form-control input-sm" name="purchase_date" style="width:auto;" value="<?= esc(date('Y-m-d')) ?>" required>
                        </div>
                    </div>
                    <div class="aza-doc-field">
                        <label>Purchase Cost &amp; Salvage Value</label>
                        <div style="display:flex;gap:6px;">
                            <input type="number" step="0.01" min="0.01" class="form-control input-sm" name="purchase_cost" required placeholder="Cost">
                            <input type="number" step="0.01" min="0" class="form-control input-sm" name="salvage_value" value="0" placeholder="Salvage">
                        </div>
                    </div>
                    <div class="aza-doc-field">
                        <label>Useful Life (Months) &amp; Method</label>
                        <div style="display:flex;gap:6px;">
                            <input type="number" min="1" class="form-control input-sm" name="useful_life_months" value="36" style="width:100px;">
                            <select name="depreciation_method" class="form-control input-sm">
                                <option value="straight_line">Straight-Line</option>
                                <option value="declining_balance">Declining Balance</option>
                            </select>
                        </div>
                    </div>
                </div>
                <div style="margin-top:14px;display:flex;justify-content:flex-end;">
                    <button class="btn btn-primary btn-sm" type="submit"><?= AzaIcons::ui('check', 14) ?> Save Asset</button>
                </div>
            <?= form_close() ?>
        </div>
    </div>

    <!-- Odoo Paper Sheet: Fixed Assets Register -->
    <div class="aza-doc-sheet" style="padding:18px 24px;">
        <div class="table-responsive">
            <table class="aza-lines-table">
                <thead>
                    <tr>
                        <th>Code</th>
                        <th>Asset Name</th>
                        <th>Purchased</th>
                        <th class="text-right">Cost</th>
                        <th class="text-right">Salvage</th>
                        <th class="text-right">Monthly Depr.</th>
                        <th class="text-right">Accumulated</th>
                        <th class="text-right">Net Book Value</th>
                        <th class="text-right print_hide">Run Depreciation</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($fixed_assets)): ?>
                        <tr><td colspan="9" class="text-center text-muted" style="padding:24px;">No fixed assets registered yet.</td></tr>
                    <?php else: ?>
                        <?php foreach ($fixed_assets as $asset): ?>
                            <tr class="js-fa-row">
                                <td><strong><?= esc($asset['asset_code']) ?></strong></td>
                                <td><?= esc($asset['asset_name']) ?></td>
                                <td><?= esc($asset['purchase_date']) ?></td>
                                <td class="text-right"><?= to_currency($asset['purchase_cost']) ?></td>
                                <td class="text-right"><?= to_currency($asset['salvage_value']) ?></td>
                                <td class="text-right"><?= to_currency($asset['monthly_depreciation']) ?></td>
                                <td class="text-right" style="color:#dc2626;"><?= to_currency($asset['accumulated_depreciation']) ?></td>
                                <td class="text-right"><strong><?= to_currency($asset['book_value']) ?></strong></td>
                                <td class="text-right print_hide">
                                    <?= form_open('accounting/depreciateAsset/' . $asset['asset_id'], ['style' => 'display:inline-flex;align-items:center;gap:6px;margin:0;']) ?>
                                        <?= csrf_field() ?>
                                        <input type="date" name="as_of_date" class="form-control input-sm" style="width:auto;" value="<?= esc(date('Y-m-d')) ?>">
                                        <button class="btn btn-default btn-xs" type="submit">Depreciate</button>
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
        const inp = document.getElementById('aza-fa-search');
        if (!inp) return;
        inp.addEventListener('input', function() {
            const q = (inp.value || '').toLowerCase().trim();
            document.querySelectorAll('.js-fa-row').forEach(function(r) {
                r.style.display = (q === '' || (r.textContent || '').toLowerCase().includes(q)) ? '' : 'none';
            });
        });
    })();
    </script>

<?php elseif ($active_tab === 'bank_reconciliation'): ?>
    <!-- Compact Single-Row Action & Filter Bar -->
    <div class="print_hide" style="display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:10px;background:#fff;border:1px solid #e5e7eb;border-radius:6px;padding:10px 14px;margin-bottom:14px;">
        <div style="display:flex;align-items:center;gap:8px;flex-wrap:wrap;">
            <button type="button" class="btn btn-primary btn-sm" data-toggle="collapse" data-target="#aza-rec-new-wrap" aria-expanded="false">
                <?= AzaIcons::ui('plus', 14) ?> New Reconciliation
            </button>
            <input type="text" id="aza-br-search" class="form-control input-sm" placeholder="Filter statements or transactions..." style="width:240px;">
        </div>

        <?= form_open('accounting/bankReconciliation', ['method' => 'get', 'style' => 'display:flex;align-items:center;gap:6px;flex-wrap:wrap;margin:0;']) ?>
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
            <div style="font-size:11px;text-transform:uppercase;letter-spacing:0.04em;color:#6b7280;">POS Electronic Collections</div>
            <div style="font-size:18px;font-weight:700;color:#111827;margin-top:2px;"><?= to_currency($total_electronic) ?></div>
        </div>
        <div style="background:#fff;border:1px solid #e5e7eb;border-radius:6px;padding:12px 14px;">
            <div style="font-size:11px;text-transform:uppercase;letter-spacing:0.04em;color:#6b7280;">Matched with Reference</div>
            <div style="font-size:18px;font-weight:700;color:#059669;margin-top:2px;"><?= to_currency($total_with_ref) ?></div>
        </div>
        <div style="background:#fff;border:1px solid #e5e7eb;border-radius:6px;padding:12px 14px;">
            <div style="font-size:11px;text-transform:uppercase;letter-spacing:0.04em;color:#6b7280;">Pending Reference</div>
            <div style="font-size:18px;font-weight:700;color:<?= $total_pending_ref > 0 ? '#d97706' : '#111827' ?>;margin-top:2px;"><?= to_currency($total_pending_ref) ?></div>
        </div>
        <div style="background:#fff;border:1px solid #e5e7eb;border-radius:6px;padding:12px 14px;">
            <div style="font-size:11px;text-transform:uppercase;letter-spacing:0.04em;color:#6b7280;">Reconciliation Sessions</div>
            <div style="font-size:18px;font-weight:700;color:#111827;margin-top:2px;"><?= count($reconciliations ?? []) ?></div>
        </div>
    </div>

    <!-- Collapsible Odoo Sheet: New Reconciliation Session -->
    <div id="aza-rec-new-wrap" class="collapse print_hide" style="margin-bottom:16px;">
        <div class="aza-doc-sheet" style="padding:18px 24px;">
            <div class="aza-doc-overline">Bank Statement</div>
            <h2 style="margin:2px 0 12px;font-size:18px;font-weight:700;color:#111827;">Start Bank Reconciliation Session</h2>
            <?= form_open('accounting/createReconciliation') ?>
                <?= csrf_field() ?>
                <div class="aza-doc-fields">
                    <div class="aza-doc-field">
                        <label>Bank / Cash Account</label>
                        <select name="cash_account_id" class="form-control input-sm" required>
                            <?php foreach ($cash_accounts ?? [] as $ca): ?>
                                <option value="<?= (int) $ca['cash_account_id'] ?>"><?= esc($ca['account_name'] . ' (' . to_currency($ca['current_balance']) . ')') ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="aza-doc-field">
                        <label>Statement Date</label>
                        <input type="date" name="statement_date" class="form-control input-sm" value="<?= esc(date('Y-m-d')) ?>" required>
                    </div>
                    <div class="aza-doc-field">
                        <label>Statement Reference</label>
                        <input name="statement_reference" class="form-control input-sm" required placeholder="e.g. STMT-2026-12">
                    </div>
                    <div class="aza-doc-field">
                        <label>Ending Bank Balance</label>
                        <input type="number" step="0.01" name="statement_ending_balance" class="form-control input-sm" required placeholder="0.00">
                    </div>
                </div>
                <div style="margin-top:14px;display:flex;justify-content:flex-end;">
                    <button type="submit" class="btn btn-primary btn-sm">
                        <?= AzaIcons::ui('check', 14) ?> Create Session
                    </button>
                </div>
            <?= form_close() ?>
        </div>
    </div>

    <!-- Notebook Tabs: Statement Reconciliations | POS Electronic Channels -->
    <div class="aza-doc-sheet" style="padding:16px 20px;">
        <ul class="nav nav-tabs" role="tablist">
            <li role="presentation" class="active">
                <a href="#tab-br-sessions" aria-controls="tab-br-sessions" role="tab" data-toggle="tab">
                    Bank Statement Sessions (<?= count($reconciliations ?? []) ?>)
                </a>
            </li>
            <li role="presentation">
                <a href="#tab-br-channels" aria-controls="tab-br-channels" role="tab" data-toggle="tab">
                    Electronic &amp; Wallet Transactions (<?= count($transactions ?? []) ?>)
                </a>
            </li>
        </ul>

        <div class="tab-content" style="padding-top:14px;">
            <div role="tabpanel" class="tab-pane active" id="tab-br-sessions">
                <?php if (empty($reconciliations)): ?>
                    <p class="text-muted text-center" style="padding:24px 0;margin:0;">No bank reconciliation sessions yet. Click <strong>New Reconciliation</strong> to start one.</p>
                <?php else: ?>
                    <div style="display:flex;flex-direction:column;gap:14px;">
                        <?php foreach ($reconciliations as $rec): ?>
                            <?php $isApproved = ($rec['status'] ?? '') === 'approved'; ?>
                            <div class="js-br-filter-item" style="border:1px solid #e5e7eb;border-radius:6px;padding:14px 16px;<?= $isApproved ? 'border-left:3px solid #059669;' : 'border-left:3px solid #0284c7;' ?>">
                                <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:8px;padding-bottom:10px;border-bottom:1px solid #f3f4f6;margin-bottom:10px;">
                                    <div style="display:flex;align-items:center;flex-wrap:wrap;gap:8px;">
                                        <strong style="font-size:14px;color:#111827;"><?= esc($rec['statement_reference']) ?></strong>
                                        <span class="text-muted" style="font-size:12px;"><?= esc($rec['account_name'] ?? '') ?> &middot; <?= esc($rec['statement_date']) ?></span>
                                        <span class="aza-pill <?= $isApproved ? 'is-success' : 'is-warning' ?>"><?= esc(ucfirst((string) $rec['status'])) ?></span>
                                    </div>
                                    <div style="display:flex;align-items:center;gap:14px;font-size:12px;flex-wrap:wrap;">
                                        <span>Ending: <strong><?= to_currency($rec['statement_ending_balance']) ?></strong></span>
                                        <span>Cleared: <strong><?= to_currency($rec['cleared_balance']) ?></strong></span>
                                        <span>Variance: <strong style="color:<?= abs((float) $rec['variance']) > 0.005 ? '#dc2626' : '#059669' ?>;"><?= to_currency($rec['variance']) ?></strong></span>
                                    </div>
                                </div>

                                <?php if (! $isApproved): ?>
                                    <?= form_open('accounting/addStatementLine/' . (int) $rec['reconciliation_id'], ['class' => 'print_hide', 'style' => 'display:flex;align-items:center;gap:6px;flex-wrap:wrap;margin-bottom:10px;']) ?>
                                        <?= csrf_field() ?>
                                        <input type="date" name="txn_date" class="form-control input-sm" style="width:auto;" value="<?= esc($rec['statement_date']) ?>" required>
                                        <input name="reference" class="form-control input-sm" style="width:120px;" placeholder="Bank Ref">
                                        <input name="description" class="form-control input-sm" style="flex:1;min-width:160px;" required placeholder="Statement description">
                                        <input type="number" step="0.01" min="0" name="deposit_amount" class="form-control input-sm text-right" style="width:105px;" value="0" placeholder="Deposit">
                                        <input type="number" step="0.01" min="0" name="withdrawal_amount" class="form-control input-sm text-right" style="width:105px;" value="0" placeholder="Withdrawal">
                                        <button type="submit" class="btn btn-default btn-sm">+ Add Line</button>
                                    <?= form_close() ?>
                                <?php endif; ?>

                                <div class="table-responsive">
                                    <table class="aza-lines-table">
                                        <thead>
                                            <tr>
                                                <th>Date</th>
                                                <th>Ref</th>
                                                <th>Description</th>
                                                <th class="text-right">Deposit</th>
                                                <th class="text-right">Withdrawal</th>
                                                <th>Status</th>
                                                <th>Matched Journal</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php if (empty($rec['lines'])): ?>
                                                <tr><td colspan="7" class="text-center text-muted" style="padding:14px;">No statement lines added yet.</td></tr>
                                            <?php else: ?>
                                                <?php foreach ($rec['lines'] as $line): ?>
                                                    <?php $isMatched = ($line['match_status'] ?? '') === 'matched'; ?>
                                                    <tr>
                                                        <td><?= esc($line['txn_date']) ?></td>
                                                        <td><?= esc($line['reference'] ?? '-') ?></td>
                                                        <td><?= esc($line['description']) ?></td>
                                                        <td class="text-right"><?= to_currency($line['deposit_amount']) ?></td>
                                                        <td class="text-right"><?= to_currency($line['withdrawal_amount']) ?></td>
                                                        <td><span class="aza-pill <?= $isMatched ? 'is-success' : 'is-warning' ?>"><?= esc(ucfirst((string) $line['match_status'])) ?></span></td>
                                                        <td>
                                                            <?php if (! $isMatched && ! $isApproved): ?>
                                                                <?= form_open('accounting/matchStatementLine/' . (int) $line['statement_line_id'], ['style' => 'display:flex;align-items:center;gap:4px;margin:0;']) ?>
                                                                    <?= csrf_field() ?>
                                                                    <select name="journal_entry_id" class="form-control input-sm" style="width:180px;" required>
                                                                        <?php foreach ($journal_entries ?? [] as $je): ?>
                                                                            <option value="<?= (int) $je['journal_entry_id'] ?>"><?= esc($je['entry_number'] . ' · ' . $je['description']) ?></option>
                                                                        <?php endforeach; ?>
                                                                    </select>
                                                                    <button type="submit" class="btn btn-primary btn-xs">Match</button>
                                                                <?= form_close() ?>
                                                            <?php else: ?>
                                                                <span class="text-muted"><?= esc($line['entry_number'] ?? ('JE #' . (int) $line['matched_journal_entry_id'])) ?></span>
                                                            <?php endif; ?>
                                                        </td>
                                                    </tr>
                                                <?php endforeach; ?>
                                            <?php endif; ?>
                                        </tbody>
                                    </table>
                                </div>

                                <?php if (! $isApproved): ?>
                                    <div class="print_hide" style="margin-top:10px;display:flex;justify-content:flex-end;">
                                        <?= form_open('accounting/finalizeReconciliation/' . (int) $rec['reconciliation_id']) ?>
                                            <?= csrf_field() ?>
                                            <button type="submit" class="btn btn-primary btn-xs">Finalize &amp; Approve</button>
                                        <?= form_close() ?>
                                    </div>
                                <?php endif; ?>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>

            <div role="tabpanel" class="tab-pane" id="tab-br-channels">
                <div class="table-responsive">
                    <table class="aza-lines-table">
                        <thead>
                            <tr>
                                <th>Trans. ID</th>
                                <th>Date &amp; Time</th>
                                <th>Invoice #</th>
                                <th>Customer</th>
                                <th>Channel</th>
                                <th class="text-right">Amount</th>
                                <th>Bank / Wallet Ref</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($transactions)): ?>
                                <tr><td colspan="7" class="text-center text-muted" style="padding:24px;">No bank transfers, card, or wallet payments recorded in this period.</td></tr>
                            <?php else: ?>
                                <?php foreach ($transactions as $t): ?>
                                    <tr class="js-br-filter-item">
                                        <td><strong><?= anchor("sales/receipt/{$t['sale_id']}", 'POS ' . $t['sale_id'], ['target' => '_blank']) ?></strong></td>
                                        <td><?= to_datetime(strtotime($t['sale_time'])) ?></td>
                                        <td><?= esc($t['invoice_number'] ?: '-') ?></td>
                                        <td><?= esc($t['customer_name'] ?: 'Walk-in Customer') ?></td>
                                        <td><span class="aza-pill is-info"><?= esc($t['payment_type']) ?></span></td>
                                        <td class="text-right"><strong><?= to_currency($t['payment_amount']) ?></strong></td>
                                        <td>
                                            <?php if (! empty($t['reference_code'])): ?>
                                                <span class="aza-pill is-success"><?= esc($t['reference_code']) ?></span>
                                            <?php else: ?>
                                                <span class="aza-pill is-warning">Pending Ref</span>
                                            <?php endif; ?>
                                        </td>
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
        const searchInput = document.getElementById('aza-br-search');
        if (!searchInput) {
            return;
        }
        searchInput.addEventListener('input', function() {
            const q = (searchInput.value || '').toLowerCase().trim();
            document.querySelectorAll('.js-br-filter-item').forEach(function(item) {
                const text = (item.textContent || '').toLowerCase();
                item.style.display = (q === '' || text.includes(q)) ? '' : 'none';
            });
        });
    })();
    </script>

<?php elseif ($active_tab === 'tax_compliance'): ?>
    <?php
    $sumTaxCtrl = 0.0;
    foreach ($tax_accounts ?? [] as $taRow) {
        $sumTaxCtrl += (float) ($taRow['current_balance'] ?? 0);
    }
    $req1099Count = 0;
    $sumVendorPay = 0.0;
    foreach ($vendors ?? [] as $vRow) {
        $sumVendorPay += (float) ($vRow['total_paid'] ?? 0);
        if (! empty($vRow['requires_1099'])) {
            $req1099Count++;
        }
    }
    ?>

    <!-- Single-Row Filter & Action Bar -->
    <div class="print_hide" style="display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:10px;background:#fff;border:1px solid #e5e7eb;border-radius:6px;padding:10px 14px;margin-bottom:14px;">
        <div style="display:flex;align-items:center;gap:8px;flex-wrap:wrap;">
            <?= form_open('accounting/taxCompliance', ['method' => 'get', 'style' => 'display:flex;align-items:center;gap:6px;margin:0;']) ?>
                <span style="font-size:12px;font-weight:600;color:#4b5563;">Tax Year:</span>
                <input type="number" name="tax_year" class="form-control input-sm" style="width:90px;" value="<?= esc($tax_year) ?>">
                <button class="btn btn-primary btn-sm" type="submit">Apply</button>
            <?= form_close() ?>
            <input type="text" id="aza-tax-search" class="form-control input-sm" placeholder="Filter vendors or tax accounts..." style="width:230px;">
        </div>
        <?= anchor('taxes', 'Configure POS Taxes', ['class' => 'btn btn-default btn-sm']) ?>
    </div>

    <!-- KPI Summary Strip -->
    <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(190px,1fr));gap:12px;margin-bottom:16px;">
        <div style="background:#fff;border:1px solid #e5e7eb;border-radius:6px;padding:12px 14px;">
            <div style="font-size:11px;text-transform:uppercase;letter-spacing:0.04em;color:#6b7280;">Tax Control Balance</div>
            <div style="font-size:18px;font-weight:700;color:#111827;margin-top:2px;"><?= to_currency($sumTaxCtrl) ?></div>
        </div>
        <div style="background:#fff;border:1px solid #e5e7eb;border-radius:6px;padding:12px 14px;">
            <div style="font-size:11px;text-transform:uppercase;letter-spacing:0.04em;color:#6b7280;">POS Tax Codes</div>
            <div style="font-size:18px;font-weight:700;color:#0284c7;margin-top:2px;"><?= count($tax_codes ?? []) ?></div>
        </div>
        <div style="background:#fff;border:1px solid #e5e7eb;border-radius:6px;padding:12px 14px;">
            <div style="font-size:11px;text-transform:uppercase;letter-spacing:0.04em;color:#6b7280;">1099 Required (<?= esc($tax_year) ?>)</div>
            <div style="font-size:18px;font-weight:700;color:<?= $req1099Count > 0 ? '#dc2626' : '#059669' ?>;margin-top:2px;"><?= $req1099Count ?></div>
        </div>
        <div style="background:#fff;border:1px solid #e5e7eb;border-radius:6px;padding:12px 14px;">
            <div style="font-size:11px;text-transform:uppercase;letter-spacing:0.04em;color:#6b7280;">Vendor Payments (<?= esc($tax_year) ?>)</div>
            <div style="font-size:18px;font-weight:700;color:#111827;margin-top:2px;"><?= to_currency($sumVendorPay) ?></div>
        </div>
    </div>

    <!-- Notebook Tabs: Tax Control Accounts | Vendor 1099 / W-9 Compliance -->
    <div class="aza-doc-sheet" style="padding:18px 24px;">
        <ul class="nav nav-tabs" role="tablist">
            <li role="presentation" class="active">
                <a href="#tab-tax-controls" aria-controls="tab-tax-controls" role="tab" data-toggle="tab">
                    Statutory Tax Accounts &amp; Codes
                </a>
            </li>
            <li role="presentation">
                <a href="#tab-tax-vendors" aria-controls="tab-tax-vendors" role="tab" data-toggle="tab">
                    1099 &amp; W-9 Vendor Compliance (<?= count($vendors ?? []) ?>)
                </a>
            </li>
        </ul>

        <div class="tab-content" style="padding-top:14px;">
            <div role="tabpanel" class="tab-pane active" id="tab-tax-controls">
                <div class="table-responsive" style="margin-bottom:16px;">
                    <table class="aza-lines-table">
                        <thead>
                            <tr>
                                <th style="width:16%;">Code</th>
                                <th>GL Statutory Tax Control Account</th>
                                <th style="width:24%;" class="text-right">Current Balance</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($tax_accounts)): ?>
                                <tr><td colspan="3" class="text-center text-muted" style="padding:20px;">No tax control accounts configured.</td></tr>
                            <?php else: ?>
                                <?php foreach ($tax_accounts as $ta): ?>
                                    <tr class="js-tax-row">
                                        <td><strong><?= esc($ta['account_code']) ?></strong></td>
                                        <td><?= esc($ta['account_name']) ?></td>
                                        <td class="text-right"><strong><?= to_currency($ta['current_balance']) ?></strong></td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>

                <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(260px,1fr));gap:12px;padding-top:8px;border-top:1px solid #f3f4f6;">
                    <div>
                        <div style="font-size:12px;font-weight:600;color:#4b5563;margin-bottom:6px;">Configured POS Tax Codes</div>
                        <div style="display:flex;flex-wrap:wrap;gap:6px;">
                            <?php foreach ($tax_codes ?? [] as $tc): ?>
                                <span class="aza-pill is-info"><?= esc(($tc['tax_code'] ?? '') . ' - ' . ($tc['tax_code_name'] ?? '')) ?></span>
                            <?php endforeach; ?>
                        </div>
                    </div>
                    <div>
                        <div style="font-size:12px;font-weight:600;color:#4b5563;margin-bottom:6px;">Tax Categories</div>
                        <div style="display:flex;flex-wrap:wrap;gap:6px;">
                            <?php foreach ($tax_categories ?? [] as $tcat): ?>
                                <span class="aza-pill"><?= esc($tcat['tax_category'] ?? '') ?></span>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>
            </div>

            <div role="tabpanel" class="tab-pane" id="tab-tax-vendors">
                <div class="table-responsive">
                    <table class="aza-lines-table">
                        <thead>
                            <tr>
                                <th>Vendor</th>
                                <th>TIN / Tax ID</th>
                                <th>W-9 Status</th>
                                <th>Form</th>
                                <th class="text-right">Total Paid (<?= esc($tax_year) ?>)</th>
                                <th>1099 Status</th>
                                <th>Portal</th>
                                <th class="print_hide">Update W-9 / 1099</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($vendors)): ?>
                                <tr><td colspan="8" class="text-center text-muted" style="padding:24px;">No vendor payment records found for <?= esc($tax_year) ?>.</td></tr>
                            <?php else: ?>
                                <?php foreach ($vendors as $v): ?>
                                    <tr class="js-tax-row">
                                        <td><strong><?= esc($v['company_name'] ?: ($v['first_name'] . ' ' . $v['last_name'])) ?></strong></td>
                                        <td><?= esc($v['tax_id'] ?: 'Missing') ?></td>
                                        <td>
                                            <span class="aza-pill <?= $v['w9_status'] === 'verified' ? 'is-success' : ($v['w9_status'] === 'received' ? 'is-info' : 'is-warning') ?>">
                                                <?= esc(ucfirst((string) $v['w9_status'])) ?>
                                            </span>
                                        </td>
                                        <td><?= esc($v['form_1099_type']) ?></td>
                                        <td class="text-right"><strong><?= to_currency($v['total_paid']) ?></strong></td>
                                        <td>
                                            <?php if ($v['requires_1099']): ?>
                                                <span class="aza-pill is-danger">1099 Required</span>
                                            <?php else: ?>
                                                <span class="aza-pill">Below Threshold</span>
                                            <?php endif; ?>
                                        </td>
                                        <td><?= anchor('portal/vendor/' . $v['person_id'] . (! empty($v['portal_token']) ? '?token=' . rawurlencode($v['portal_token']) : ''), 'Portal', ['class' => 'btn btn-default btn-xs', 'target' => '_blank']) ?></td>
                                        <td class="print_hide">
                                            <?= form_open('accounting/saveVendorTaxProfile/' . $v['person_id'], ['style' => 'display:inline-flex;align-items:center;gap:4px;margin:0;']) ?>
                                                <?= csrf_field() ?>
                                                <input type="hidden" name="is_1099_eligible" value="1">
                                                <input class="form-control input-sm" style="width:105px;" name="tax_id" value="<?= esc($v['tax_id'] ?? '') ?>" placeholder="TIN / EIN">
                                                <select name="w9_status" class="form-control input-sm" style="width:auto;">
                                                    <option value="missing" <?= $v['w9_status'] === 'missing' ? 'selected' : '' ?>>Missing</option>
                                                    <option value="received" <?= $v['w9_status'] === 'received' ? 'selected' : '' ?>>Received</option>
                                                    <option value="verified" <?= $v['w9_status'] === 'verified' ? 'selected' : '' ?>>Verified</option>
                                                </select>
                                                <select name="form_1099_type" class="form-control input-sm" style="width:auto;">
                                                    <option value="1099-NEC" <?= $v['form_1099_type'] === '1099-NEC' ? 'selected' : '' ?>>1099-NEC</option>
                                                    <option value="1099-MISC" <?= $v['form_1099_type'] === '1099-MISC' ? 'selected' : '' ?>>1099-MISC</option>
                                                </select>
                                                <button class="btn btn-primary btn-xs" type="submit">Save</button>
                                            <?= form_close() ?>
                                        </td>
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
        const inp = document.getElementById('aza-tax-search');
        if (!inp) return;
        inp.addEventListener('input', function() {
            const q = (inp.value || '').toLowerCase().trim();
            document.querySelectorAll('.js-tax-row').forEach(function(r) {
                r.style.display = (q === '' || (r.textContent || '').toLowerCase().includes(q)) ? '' : 'none';
            });
        });
    })();
    </script>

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
    </div>
</div>

<?= view('partial/footer') ?>
