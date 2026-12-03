<?php
/**
 * @var bool                       $isNew
 * @var object                     $expenses_info
 * @var array<string, mixed>|null  $normalized
 * @var array<int|string, string>  $employees
 * @var bool                       $can_assign_employee
 * @var bool                       $canApprove
 * @var array<int|string, string>  $expense_categories
 * @var array<string, string>      $payment_options
 * @var list<array<string, mixed>> $departments
 * @var list<array<string, mixed>> $costCentres
 * @var list<array<string, mixed>> $cashAccounts
 * @var string                     $currencySymbol
 * @var string|null                $success
 * @var string|null                $error
 */

use App\Libraries\AzaIcons;

$expenseId = (int) ($expenses_info->expense_id ?? NEW_ENTRY);
$reference = $isNew ? 'New' : (string) ($normalized['reference'] ?? ('EXP #' . $expenseId));
$isDeleted = ! $isNew && ((int) ($expenses_info->deleted ?? 0) === 1);
$approval  = $isNew ? 'draft' : (string) ($normalized['approval_status'] ?? 'approved');
$amountVal = (float) ($expenses_info->amount ?? 0.0);
$taxVal    = (float) ($expenses_info->tax_amount ?? 0.0);
$totalVal  = $amountVal + $taxVal;
$payType   = (string) ($expenses_info->payment_type ?? 'Cash');
$rawDate   = (string) ($expenses_info->date ?? date('Y-m-d H:i:s'));
$dateTs    = strtotime($rawDate) ?: time();
$dateLocal = date('Y-m-d\TH:i', $dateTs);
$jeId      = (int) ($expenses_info->journal_entry_id ?? 0);
$fmtMoney  = static fn (float $v): string => ($currencySymbol !== '' ? $currencySymbol . ' ' : '') . number_format($v, 2);

$stages = [
    'draft'            => 'Draft',
    'pending_approval' => 'Pending Approval',
    'approved'         => 'Approved',
];
?>

<?= view('partial/header') ?>

<div class="aza-exp-shell aza-fullbleed" id="aza-exp-shell">
    <!-- Control Panel -->
    <div class="aza-exp-cp print_hide">
        <div class="aza-exp-cp-left">
            <a href="<?= site_url('expenses/view/-1') ?>" class="btn btn-sm aza-sales-btn-outline-primary">New</a>
            <div class="aza-sales-breadcrumb">
                <a href="<?= site_url('expenses') ?>" class="aza-sales-breadcrumb-parent">Expenses</a>
                <span class="aza-sales-breadcrumb-curr"><?= esc($reference) ?></span>
            </div>
        </div>

        <?php if (! $isNew): ?>
            <div class="aza-smart-strip aza-exp-d-only">
                <a href="<?= site_url('expenses/print/' . $expenseId) ?>" class="aza-smart-btn">
                    <?= AzaIcons::ui('printer', 17) ?>
                    <div><strong>Voucher</strong><span>Print / Document</span></div>
                </a>
                <a href="<?= site_url('expenses/pdf/' . $expenseId) ?>" target="_blank" class="aza-smart-btn">
                    <?= AzaIcons::ui('download', 17) ?>
                    <div><strong>PDF</strong><span>Download</span></div>
                </a>
                <?php if ($jeId > 0): ?>
                    <a href="<?= site_url('accounting/journalEntries') ?>" class="aza-smart-btn">
                        <?= AzaIcons::ui('file-text', 17) ?>
                        <div><strong>JE #<?= $jeId ?></strong><span>Journal Entry</span></div>
                    </a>
                <?php endif; ?>
                <a href="<?= site_url('expenses_categories') ?>" class="aza-smart-btn">
                    <?= AzaIcons::ui('layers', 17) ?>
                    <div><strong><?= esc((string) ($expenses_info->category_name ?? 'Category')) ?></strong><span>Category</span></div>
                </a>
            </div>
        <?php endif; ?>

        <div class="aza-exp-cp-right">
            <a href="<?= site_url('expenses') ?>" class="btn btn-default btn-sm aza-exp-d-only">Back to List</a>
        </div>
    </div>

    <?php if (! empty($success)): ?>
        <div class="alert alert-success alert-dismissible print_hide" style="margin:10px 16px 0;">
            <button type="button" class="close" data-dismiss="alert">&times;</button>
            <?= esc($success) ?>
        </div>
    <?php endif; ?>
    <?php if (! empty($error)): ?>
        <div class="alert alert-danger alert-dismissible print_hide" style="margin:10px 16px 0;">
            <button type="button" class="close" data-dismiss="alert">&times;</button>
            <?= esc($error) ?>
        </div>
    <?php endif; ?>

    <!-- Paper Sheet -->
    <div class="aza-doc-canvas">
        <div class="aza-doc-container">
            <?= form_open("expenses/save/{$expenseId}", ['id' => 'aza-expense-form']) ?>
                <div class="aza-doc-statusbar print_hide">
                    <div class="aza-doc-actions">
                        <button type="submit" class="btn btn-primary btn-sm">
                            <?= $isNew ? 'Save Expense' : 'Save' ?>
                        </button>

                        <?php if (! $isNew && $approval === 'pending_approval' && $canApprove): ?>
                            <button
                                type="button"
                                class="btn btn-success btn-sm js-exp-post-action"
                                data-url="<?= site_url('expenses/approve/' . $expenseId) ?>"
                                data-confirm="Approve this expense and post it to General Ledger?"
                            >Approve &amp; Post</button>
                        <?php endif; ?>

                        <?php if (! $isNew): ?>
                            <?php if ($isDeleted): ?>
                                <button
                                    type="button"
                                    id="aza-exp-single-restore"
                                    class="btn btn-default btn-sm"
                                    data-single-id="<?= $expenseId ?>"
                                    data-url="<?= site_url('expenses/restore') ?>"
                                    data-confirm="Restore this expense?"
                                >Restore</button>
                            <?php else: ?>
                                <button
                                    type="button"
                                    id="aza-exp-single-delete"
                                    class="btn btn-default btn-sm"
                                    style="color:#b91c1c;"
                                    data-single-id="<?= $expenseId ?>"
                                    data-url="<?= site_url('expenses/delete') ?>"
                                    data-confirm="<?= esc(lang('Expenses.confirm_delete'), 'attr') ?>"
                                    data-redirect="<?= site_url('expenses') ?>"
                                >Delete</button>
                            <?php endif; ?>
                        <?php else: ?>
                            <a href="<?= site_url('expenses') ?>" class="btn btn-default btn-sm">Discard</a>
                        <?php endif; ?>
                    </div>

                    <div class="aza-stage-pipeline" aria-label="Expense approval status">
                        <?php foreach ($stages as $sKey => $sLabel): ?>
                            <span class="aza-stage-step<?= $approval === $sKey ? ' is-active' : '' ?>"><?= esc($sLabel) ?></span>
                        <?php endforeach; ?>
                    </div>
                    <div class="aza-stage-mobile-chip">
                        <span><?= esc($stages[$approval] ?? ucfirst($approval)) ?></span>
                    </div>
                </div>

                <div class="aza-doc-sheet">
                    <div class="aza-exp-sheet-head">
                        <div class="aza-exp-sheet-title-wrap">
                            <div class="aza-doc-overline">Expense Record<?= ! $isNew ? ' &middot; ' . esc($reference) : '' ?></div>
                            <input
                                type="text"
                                name="description"
                                id="aza-exp-description"
                                class="aza-exp-title-input"
                                value="<?= esc((string) ($expenses_info->description ?? ''), 'attr') ?>"
                                placeholder="e.g. Fuel for delivery van, Lunch with client..."
                                required
                            >
                        </div>

                        <div class="aza-exp-kpi-box">
                            <span class="aza-exp-kpi-box-val" id="aza-exp-total-display" data-currency="<?= esc($currencySymbol, 'attr') ?>">
                                <?= esc($fmtMoney($totalVal)) ?>
                            </span>
                            <span class="aza-exp-kpi-box-lbl" id="aza-exp-payment-display">
                                Paid by <?= esc($payType) ?>
                            </span>
                        </div>
                    </div>

                    <!-- Primary 2-Column Odoo Fields -->
                    <div class="aza-doc-fields">
                        <div class="aza-doc-field">
                            <label for="aza-exp-category"><?= lang('Expenses_categories.name') ?></label>
                            <div>
                                <div class="aza-exp-inline-group">
                                    <select name="expense_category_id" id="aza-exp-category" class="form-control input-sm" required>
                                        <?php if ($isNew): ?>
                                            <option value="">Select Category...</option>
                                        <?php endif; ?>
                                        <?php foreach ($expense_categories as $catId => $catName): ?>
                                            <option value="<?= (int) $catId ?>" <?= (int) ($expenses_info->expense_category_id ?? 0) === (int) $catId ? 'selected' : '' ?>>
                                                <?= esc($catName) ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                    <button type="button" id="aza-exp-toggle-cat" class="btn btn-default btn-xs" title="<?= esc(lang('Expenses_categories.new'), 'attr') ?>">
                                        <?= AzaIcons::ui('plus', 13) ?>
                                    </button>
                                </div>
                                <input
                                    type="text"
                                    name="new_category_name"
                                    id="aza-exp-new-category"
                                    class="form-control input-sm"
                                    placeholder="<?= esc(lang('Expenses_categories.new'), 'attr') ?>"
                                    style="display:none; margin-top:6px;"
                                >
                            </div>
                        </div>

                        <div class="aza-doc-field">
                            <label for="aza-exp-employee"><?= lang('Expenses.expenses_employee') ?></label>
                            <?php if ($can_assign_employee): ?>
                                <select name="employee_id" id="aza-exp-employee" class="form-control input-sm">
                                    <?php foreach ($employees as $empId => $empName): ?>
                                        <option value="<?= (int) $empId ?>" <?= (int) ($expenses_info->employee_id ?? 0) === (int) $empId ? 'selected' : '' ?>>
                                            <?= esc($empName) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            <?php else: ?>
                                <input type="hidden" name="employee_id" value="<?= (int) ($expenses_info->employee_id ?? 0) ?>">
                                <input type="text" class="form-control input-sm" value="<?= esc((string) ($employees[$expenses_info->employee_id] ?? 'Staff'), 'attr') ?>" readonly>
                            <?php endif; ?>
                        </div>

                        <div class="aza-doc-field">
                            <label for="aza-exp-amount">Base <?= lang('Expenses.amount') ?></label>
                            <input
                                type="number"
                                step="0.01"
                                min="0"
                                name="amount"
                                id="aza-exp-amount"
                                class="form-control input-sm"
                                required
                                value="<?= esc(number_format($amountVal, 2, '.', ''), 'attr') ?>"
                            >
                        </div>

                        <div class="aza-doc-field">
                            <label for="aza-exp-date"><?= lang('Expenses.date') ?></label>
                            <input
                                type="datetime-local"
                                name="date"
                                id="aza-exp-date"
                                class="form-control input-sm"
                                required
                                value="<?= esc($dateLocal, 'attr') ?>"
                            >
                        </div>

                        <div class="aza-doc-field">
                            <label for="aza-exp-tax"><?= lang('Expenses.tax_amount') ?></label>
                            <input
                                type="number"
                                step="0.01"
                                min="0"
                                name="tax_amount"
                                id="aza-exp-tax"
                                class="form-control input-sm"
                                value="<?= esc(number_format($taxVal, 2, '.', ''), 'attr') ?>"
                            >
                        </div>

                        <div class="aza-doc-field">
                            <label for="aza-exp-payment"><?= lang('Expenses.payment') ?></label>
                            <select name="payment_type" id="aza-exp-payment" class="form-control input-sm">
                                <?php foreach ($payment_options as $optKey => $optLabel): ?>
                                    <option value="<?= esc((string) $optKey, 'attr') ?>" <?= (string) $payType === (string) $optKey ? 'selected' : '' ?>>
                                        <?= esc((string) $optLabel) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="aza-doc-field">
                            <label for="aza-exp-supplier-name"><?= lang('Expenses.supplier_name') ?></label>
                            <div class="aza-exp-inline-group">
                                <input
                                    type="text"
                                    id="aza-exp-supplier-name"
                                    name="supplier_name"
                                    class="form-control input-sm"
                                    data-suggest-url="<?= site_url('suppliers/suggest') ?>"
                                    value="<?= esc((string) ($expenses_info->supplier_name ?? ''), 'attr') ?>"
                                    placeholder="Optional vendor name..."
                                    autocomplete="off"
                                >
                                <input type="hidden" id="aza-exp-supplier-id" name="supplier_id" value="<?= ! empty($expenses_info->supplier_id) ? (int) $expenses_info->supplier_id : '' ?>">
                                <button
                                    type="button"
                                    id="aza-exp-clear-supplier"
                                    class="btn btn-default btn-xs"
                                    title="Clear vendor"
                                    style="<?= empty($expenses_info->supplier_id) ? 'display:none;' : '' ?>"
                                >
                                    <?= AzaIcons::ui('x', 12) ?>
                                </button>
                            </div>
                        </div>

                        <div class="aza-doc-field">
                            <label for="aza-exp-tax-code"><?= lang('Expenses.supplier_tax_code') ?></label>
                            <input
                                type="text"
                                id="aza-exp-tax-code"
                                name="supplier_tax_code"
                                class="form-control input-sm"
                                value="<?= esc((string) ($expenses_info->supplier_tax_code ?? ''), 'attr') ?>"
                                placeholder="e.g. TIN / EFD Receipt #"
                            >
                        </div>
                    </div>

                    <!-- Notebook Tabs: Accounting & Cost Allocation | Audit & Controls -->
                    <ul class="nav nav-tabs" role="tablist">
                        <li role="presentation" class="active"><a href="#tab-exp-accounting" role="tab" data-toggle="tab">Accounting &amp; Allocation</a></li>
                        <li role="presentation"><a href="#tab-exp-audit" role="tab" data-toggle="tab">Audit &amp; Status</a></li>
                    </ul>

                    <div class="tab-content">
                        <div role="tabpanel" class="tab-pane active" id="tab-exp-accounting">
                            <div class="aza-doc-fields" style="margin-top:14px; margin-bottom:0;">
                                <?php if ($departments !== []): ?>
                                    <div class="aza-doc-field">
                                        <label for="aza-exp-dept">Department</label>
                                        <select name="department_id" id="aza-exp-dept" class="form-control input-sm">
                                            <option value="0">— None —</option>
                                            <?php foreach ($departments as $dept): ?>
                                                <option value="<?= (int) $dept['department_id'] ?>" <?= (int) ($expenses_info->department_id ?? 0) === (int) $dept['department_id'] ? 'selected' : '' ?>>
                                                    <?= esc((string) $dept['name']) ?>
                                                </option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                <?php endif; ?>

                                <?php if ($costCentres !== []): ?>
                                    <div class="aza-doc-field">
                                        <label for="aza-exp-cc">Cost Centre</label>
                                        <select name="cost_centre_id" id="aza-exp-cc" class="form-control input-sm">
                                            <option value="0">— None —</option>
                                            <?php foreach ($costCentres as $cc): ?>
                                                <option value="<?= (int) $cc['cost_centre_id'] ?>" <?= (int) ($expenses_info->cost_centre_id ?? 0) === (int) $cc['cost_centre_id'] ? 'selected' : '' ?>>
                                                    <?= esc((string) $cc['name']) ?>
                                                </option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                <?php endif; ?>

                                <?php if ($cashAccounts !== []): ?>
                                    <div class="aza-doc-field">
                                        <label for="aza-exp-cash-acc">Payment Account</label>
                                        <select name="cash_account_id" id="aza-exp-cash-acc" class="form-control input-sm">
                                            <option value="0">Auto (by Payment Type)</option>
                                            <?php foreach ($cashAccounts as $ca): ?>
                                                <option value="<?= (int) $ca['cash_account_id'] ?>" <?= (int) ($expenses_info->cash_account_id ?? 0) === (int) $ca['cash_account_id'] ? 'selected' : '' ?>>
                                                    <?= esc((string) ($ca['account_code'] . ' - ' . $ca['account_name'])) ?>
                                                </option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                <?php endif; ?>

                                <div class="aza-doc-field">
                                    <label>Expense Account</label>
                                    <input type="text" class="form-control input-sm" value="6000 - Operating Expenses" readonly>
                                </div>
                            </div>
                        </div>

                        <div role="tabpanel" class="tab-pane" id="tab-exp-audit">
                            <div class="aza-doc-fields" style="margin-top:14px; margin-bottom:0;">
                                <div class="aza-doc-field">
                                    <label>Voucher Reference</label>
                                    <input type="text" class="form-control input-sm" value="<?= esc($reference, 'attr') ?>" readonly>
                                </div>
                                <div class="aza-doc-field">
                                    <label>GL Posting Status</label>
                                    <input type="text" class="form-control input-sm" value="<?= $jeId > 0 ? 'Posted (Journal #' . $jeId . ')' : ($approval === 'pending_approval' ? 'Held Pending Approval' : 'Posts on Save') ?>" readonly>
                                </div>
                                <div class="aza-doc-field">
                                    <label>Approval Status</label>
                                    <input type="text" class="form-control input-sm" value="<?= esc($stages[$approval] ?? ucfirst($approval), 'attr') ?>" readonly>
                                </div>
                                <div class="aza-doc-field">
                                    <label>Archived / Deleted</label>
                                    <label style="font-weight:400; margin:0; display:inline-flex; align-items:center; gap:6px;">
                                        <input type="checkbox" name="deleted" value="1" <?= $isDeleted ? 'checked' : '' ?>>
                                        <span>Mark as deleted (reverses GL entry)</span>
                                    </label>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            <?= form_close() ?>
        </div>
    </div>
</div>

<?= view('partial/footer') ?>
