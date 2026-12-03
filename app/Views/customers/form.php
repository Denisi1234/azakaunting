<?php
/**
 * @var bool                       $isNew
 * @var object                     $person_info
 * @var array<string, mixed>|null  $normalized
 * @var list<array<string, mixed>> $outstanding_sales
 * @var float                      $outstanding_balance
 * @var list<array<string, mixed>> $recentSales
 * @var string                     $employee
 * @var string                     $sales_tax_code_label
 * @var array<int|string, string>  $packages
 * @var mixed                      $selected_package
 * @var bool                       $use_destination_based_tax
 * @var object|null                $stats
 * @var array<string, mixed>|null  $mailchimp_info
 * @var array<string, mixed>|null  $mailchimp_activity
 * @var string                     $currencySymbol
 * @var array<string, mixed>       $config
 * @var string|null                $success
 * @var string|null                $error
 */

use App\Libraries\AzaIcons;

$personId    = (int) ($person_info->person_id ?? NEW_ENTRY);
$isDeleted   = ! $isNew && ((int) ($person_info->deleted ?? 0) === 1);
$displayName = $isNew ? 'New' : (string) ($normalized['display_name'] ?? ('Customer #' . $personId));
$reference   = $isNew ? 'New Contact' : (string) ($normalized['reference'] ?? ('CUS/' . $personId));
$initials    = $isNew ? 'CU' : (string) ($normalized['initials'] ?? 'CU');
$avatarTone  = $isNew ? 'plum' : (string) ($normalized['avatar_tone'] ?? 'plum');
$salesCount  = (int) ($normalized['sales_count'] ?? count($recentSales));
$totalSpent  = (float) ($normalized['total_spent'] ?? ($stats->total ?? 0.0));
$statusKey   = $isNew ? 'active' : (string) ($normalized['status_key'] ?? 'active');
$fmtMoney    = static fn (float $v): string => ($currencySymbol !== '' ? $currencySymbol . ' ' : '') . number_format($v, 2);

$stages = [
    'active'       => 'Active',
    'with_balance' => 'Balance Due',
    'over_limit'   => 'Over Limit',
];
if ($isDeleted) {
    $stages['archived'] = 'Archived';
}
?>

<?= view('partial/header') ?>

<div class="aza-cust-shell aza-fullbleed" id="aza-cust-shell">
    <!-- Control Panel -->
    <div class="aza-cust-cp print_hide">
        <div class="aza-cust-cp-left">
            <a href="<?= site_url('customers/view/-1') ?>" class="btn btn-sm aza-sales-btn-outline-primary">New</a>
            <div class="aza-sales-breadcrumb">
                <a href="<?= site_url('customers') ?>" class="aza-sales-breadcrumb-parent">Customers</a>
                <span class="aza-sales-breadcrumb-curr"><?= esc($displayName) ?></span>
            </div>
        </div>

        <?php if (! $isNew): ?>
            <div class="aza-smart-strip aza-cust-d-only">
                <a href="#tab-cust-sales" data-toggle="tab" class="aza-smart-btn">
                    <?= AzaIcons::ui('trending-up', 17) ?>
                    <div><strong><?= esc($fmtMoney($totalSpent)) ?></strong><span><?= $salesCount ?> Sales</span></div>
                </a>
                <a href="<?= site_url('accounting/customerStatement/' . $personId) ?>" class="aza-smart-btn">
                    <?= AzaIcons::ui('file-text', 17) ?>
                    <div><strong><?= esc($fmtMoney($outstanding_balance)) ?></strong><span>Statement &amp; Due</span></div>
                </a>
                <a href="<?= site_url('customers/print/' . $personId) ?>" class="aza-smart-btn">
                    <?= AzaIcons::ui('printer', 17) ?>
                    <div><strong>Profile</strong><span>Print / Document</span></div>
                </a>
                <a href="<?= site_url('customers/pdf/' . $personId) ?>" target="_blank" class="aza-smart-btn">
                    <?= AzaIcons::ui('download', 17) ?>
                    <div><strong>PDF</strong><span>Download</span></div>
                </a>
                <?php if (! empty($config['customer_reward_enable'])): ?>
                    <a href="#tab-cust-sales" data-toggle="tab" class="aza-smart-btn">
                        <?= AzaIcons::ui('award', 17) ?>
                        <div><strong><?= (int) ($person_info->points ?? 0) ?></strong><span>Reward Points</span></div>
                    </a>
                <?php endif; ?>
            </div>
        <?php endif; ?>

        <div class="aza-cust-cp-right">
            <a href="<?= site_url('customers') ?>" class="btn btn-default btn-sm aza-cust-d-only">Back to Customers</a>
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
            <?= form_open("customers/save/{$personId}", ['id' => 'aza-customer-form']) ?>
                <div class="aza-doc-statusbar print_hide">
                    <div class="aza-doc-actions">
                        <button type="submit" class="btn btn-primary btn-sm">
                            <?= $isNew ? 'Save Customer' : 'Save' ?>
                        </button>

                        <?php if (! $isNew): ?>
                            <a href="<?= site_url('accounting/customerStatement/' . $personId) ?>" class="btn btn-default btn-sm">Statement</a>
                            <?php if ($isDeleted): ?>
                                <button
                                    type="button"
                                    id="aza-cust-single-restore"
                                    class="btn btn-default btn-sm"
                                    data-single-id="<?= $personId ?>"
                                    data-url="<?= site_url('customers/restore') ?>"
                                    data-confirm="Restore this customer?"
                                >Restore</button>
                            <?php else: ?>
                                <button
                                    type="button"
                                    id="aza-cust-single-delete"
                                    class="btn btn-default btn-sm"
                                    style="color:#b91c1c;"
                                    data-single-id="<?= $personId ?>"
                                    data-url="<?= site_url('customers/delete') ?>"
                                    data-confirm="<?= esc(lang('Customers.confirm_delete'), 'attr') ?>"
                                    data-redirect="<?= site_url('customers') ?>"
                                >Archive</button>
                            <?php endif; ?>
                        <?php else: ?>
                            <a href="<?= site_url('customers') ?>" class="btn btn-default btn-sm">Discard</a>
                        <?php endif; ?>
                    </div>

                    <div class="aza-stage-pipeline" aria-label="Customer credit status">
                        <?php foreach ($stages as $sKey => $sLabel): ?>
                            <span class="aza-stage-step<?= $statusKey === $sKey ? ' is-active' : '' ?>"><?= esc($sLabel) ?></span>
                        <?php endforeach; ?>
                    </div>
                    <div class="aza-stage-mobile-chip">
                        <span><?= esc($stages[$statusKey] ?? ucfirst($statusKey)) ?></span>
                    </div>
                </div>

                <div class="aza-doc-sheet">
                    <div class="aza-cust-sheet-head">
                        <div class="aza-cust-sheet-title-wrap">
                            <div class="aza-doc-overline">
                                Contact Profile<?= ! $isNew ? ' &middot; ' . esc($reference) : '' ?>
                            </div>

                            <div class="aza-cust-name-inputs">
                                <input
                                    type="text"
                                    name="first_name"
                                    id="aza-cust-first-name"
                                    class="aza-cust-title-input"
                                    value="<?= esc((string) ($person_info->first_name ?? ''), 'attr') ?>"
                                    placeholder="<?= esc(lang('Common.first_name'), 'attr') ?> *"
                                    required
                                >
                                <input
                                    type="text"
                                    name="last_name"
                                    id="aza-cust-last-name"
                                    class="aza-cust-title-input"
                                    value="<?= esc((string) ($person_info->last_name ?? ''), 'attr') ?>"
                                    placeholder="<?= esc(lang('Common.last_name'), 'attr') ?> *"
                                    required
                                >
                            </div>

                            <input
                                type="text"
                                name="company_name"
                                id="aza-cust-company"
                                class="aza-cust-company-input"
                                value="<?= esc((string) ($person_info->company_name ?? ''), 'attr') ?>"
                                placeholder="<?= esc(lang('Customers.company_name'), 'attr') ?> (optional, e.g. Kilimanjaro Trading Ltd)"
                            >
                        </div>

                        <div class="aza-cust-avatar is-lg is-<?= esc($avatarTone, 'attr') ?>" id="aza-cust-avatar-preview">
                            <?= esc($initials) ?>
                        </div>
                    </div>

                    <!-- Primary 2-Column Odoo Contact Fields -->
                    <div class="aza-doc-fields">
                        <div class="aza-doc-field">
                            <label for="aza-cust-phone"><?= esc(lang('Common.phone_number')) ?></label>
                            <input
                                type="text"
                                name="phone_number"
                                id="aza-cust-phone"
                                class="form-control input-sm"
                                value="<?= esc((string) ($person_info->phone_number ?? ''), 'attr') ?>"
                                placeholder="+255 7XX XXX XXX"
                            >
                        </div>

                        <div class="aza-doc-field">
                            <label for="aza-cust-account"><?= esc(lang('Customers.account_number')) ?></label>
                            <input
                                type="text"
                                name="account_number"
                                id="aza-cust-account"
                                class="form-control input-sm"
                                value="<?= esc((string) ($person_info->account_number ?? ''), 'attr') ?>"
                                placeholder="Unique account code..."
                            >
                        </div>

                        <div class="aza-doc-field">
                            <label for="aza-cust-email"><?= esc(lang('Common.email')) ?></label>
                            <input
                                type="email"
                                name="email"
                                id="aza-cust-email"
                                class="form-control input-sm"
                                value="<?= esc((string) ($person_info->email ?? ''), 'attr') ?>"
                                placeholder="customer@company.com"
                            >
                        </div>

                        <div class="aza-doc-field">
                            <label for="aza-cust-tax-id"><?= esc(lang('Customers.tax_id')) ?></label>
                            <input
                                type="text"
                                name="tax_id"
                                id="aza-cust-tax-id"
                                class="form-control input-sm"
                                value="<?= esc((string) ($person_info->tax_id ?? ''), 'attr') ?>"
                                placeholder="TIN / VAT #..."
                            >
                        </div>

                        <div class="aza-doc-field">
                            <label for="aza-cust-addr1"><?= esc(lang('Common.address_1')) ?></label>
                            <input
                                type="text"
                                name="address_1"
                                id="aza-cust-addr1"
                                class="form-control input-sm"
                                value="<?= esc((string) ($person_info->address_1 ?? ''), 'attr') ?>"
                                placeholder="Street / Building"
                            >
                        </div>

                        <div class="aza-doc-field">
                            <label for="aza-cust-addr2"><?= esc(lang('Common.address_2')) ?></label>
                            <input
                                type="text"
                                name="address_2"
                                id="aza-cust-addr2"
                                class="form-control input-sm"
                                value="<?= esc((string) ($person_info->address_2 ?? ''), 'attr') ?>"
                                placeholder="Suite / P.O. Box"
                            >
                        </div>

                        <div class="aza-doc-field">
                            <label for="aza-cust-city"><?= esc(lang('Common.city')) ?></label>
                            <input
                                type="text"
                                name="city"
                                id="aza-cust-city"
                                class="form-control input-sm"
                                value="<?= esc((string) ($person_info->city ?? ''), 'attr') ?>"
                            >
                        </div>

                        <div class="aza-doc-field">
                            <label for="aza-cust-state"><?= esc(lang('Common.state')) ?></label>
                            <input
                                type="text"
                                name="state"
                                id="aza-cust-state"
                                class="form-control input-sm"
                                value="<?= esc((string) ($person_info->state ?? ''), 'attr') ?>"
                            >
                        </div>

                        <div class="aza-doc-field">
                            <label for="aza-cust-zip"><?= esc(lang('Common.zip')) ?></label>
                            <input
                                type="text"
                                name="zip"
                                id="aza-cust-zip"
                                class="form-control input-sm"
                                value="<?= esc((string) ($person_info->zip ?? ''), 'attr') ?>"
                            >
                        </div>

                        <div class="aza-doc-field">
                            <label for="aza-cust-country"><?= esc(lang('Common.country')) ?></label>
                            <input
                                type="text"
                                name="country"
                                id="aza-cust-country"
                                class="form-control input-sm"
                                value="<?= esc((string) ($person_info->country ?? ''), 'attr') ?>"
                            >
                        </div>

                        <div class="aza-doc-field">
                            <label for="aza-cust-gender"><?= esc(lang('Common.gender')) ?></label>
                            <select name="gender" id="aza-cust-gender" class="form-control input-sm">
                                <option value="" <?= ($person_info->gender === null || $person_info->gender === '') ? 'selected' : '' ?>>— Select —</option>
                                <option value="1" <?= (string) ($person_info->gender ?? '') === '1' ? 'selected' : '' ?>><?= esc(lang('Common.gender_male')) ?></option>
                                <option value="0" <?= (string) ($person_info->gender ?? '') === '0' ? 'selected' : '' ?>><?= esc(lang('Common.gender_female')) ?></option>
                            </select>
                        </div>

                        <div class="aza-doc-field">
                            <label><?= esc(lang('Customers.employee')) ?></label>
                            <input type="text" class="form-control input-sm" value="<?= esc($employee !== '' ? $employee : 'System', 'attr') ?>" readonly>
                            <input type="hidden" name="employee_id" value="<?= (int) ($person_info->employee_id ?? 0) ?>">
                            <input type="hidden" name="date" value="<?= esc((string) ($person_info->date ?? date('Y-m-d H:i:s')), 'attr') ?>">
                        </div>
                    </div>

                    <!-- Odoo Notebook Tabs -->
                    <ul class="nav nav-tabs" role="tablist">
                        <li role="presentation" class="active"><a href="#tab-cust-sales" role="tab" data-toggle="tab">Sales &amp; Credit</a></li>
                        <li role="presentation"><a href="#tab-cust-notes" role="tab" data-toggle="tab">Notes &amp; Preferences</a></li>
                    </ul>

                    <div class="tab-content">
                        <!-- Tab 1: Sales, Credit Controls & Receivables -->
                        <div role="tabpanel" class="tab-pane active" id="tab-cust-sales">
                            <div class="aza-doc-fields" style="margin-top:14px;">
                                <div class="aza-doc-field">
                                    <label for="aza-cust-credit-limit"><?= esc(lang('Customers.credit_limit')) ?></label>
                                    <input
                                        type="number"
                                        step="0.01"
                                        min="0"
                                        name="credit_limit"
                                        id="aza-cust-credit-limit"
                                        class="form-control input-sm"
                                        value="<?= $person_info->credit_limit === null ? '' : esc(number_format((float) $person_info->credit_limit, 2, '.', ''), 'attr') ?>"
                                        placeholder="<?= esc(lang('Customers.no_credit_limit'), 'attr') ?>"
                                    >
                                </div>

                                <div class="aza-doc-field">
                                    <label for="aza-cust-credit-terms"><?= esc(lang('Customers.credit_terms_days')) ?></label>
                                    <input
                                        type="number"
                                        min="0"
                                        max="3650"
                                        name="credit_terms_days"
                                        id="aza-cust-credit-terms"
                                        class="form-control input-sm"
                                        value="<?= (int) ($person_info->credit_terms_days ?? 30) ?>"
                                    >
                                </div>

                                <div class="aza-doc-field">
                                    <label for="aza-cust-discount-type"><?= esc(lang('Customers.discount_type')) ?></label>
                                    <select name="discount_type" id="aza-cust-discount-type" class="form-control input-sm">
                                        <option value="0" <?= (int) ($person_info->discount_type ?? 0) === PERCENT ? 'selected' : '' ?>><?= esc(lang('Customers.discount_percent')) ?></option>
                                        <option value="1" <?= (int) ($person_info->discount_type ?? 0) === FIXED ? 'selected' : '' ?>><?= esc(lang('Customers.discount_fixed')) ?></option>
                                    </select>
                                </div>

                                <div class="aza-doc-field">
                                    <label for="aza-cust-discount"><?= esc(lang('Customers.discount')) ?></label>
                                    <input
                                        type="number"
                                        step="0.01"
                                        min="0"
                                        name="discount"
                                        id="aza-cust-discount"
                                        class="form-control input-sm"
                                        value="<?= esc(number_format((float) ($person_info->discount ?? 0.0), 2, '.', ''), 'attr') ?>"
                                    >
                                </div>

                                <?php if (! empty($config['customer_reward_enable'])): ?>
                                    <div class="aza-doc-field">
                                        <label for="aza-cust-package"><?= esc(lang('Customers.rewards_package')) ?></label>
                                        <select name="package_id" id="aza-cust-package" class="form-control input-sm">
                                            <?php foreach ($packages as $pkgId => $pkgName): ?>
                                                <option value="<?= esc((string) $pkgId, 'attr') ?>" <?= (string) $selected_package === (string) $pkgId ? 'selected' : '' ?>>
                                                    <?= esc((string) $pkgName) ?>
                                                </option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>

                                    <div class="aza-doc-field">
                                        <label><?= esc(lang('Customers.available_points')) ?></label>
                                        <input type="text" class="form-control input-sm" value="<?= (int) ($person_info->points ?? 0) ?>" readonly>
                                    </div>
                                <?php endif; ?>

                                <?php if (! empty($use_destination_based_tax)): ?>
                                    <div class="aza-doc-field">
                                        <label for="aza-cust-tax-code-name"><?= esc(lang('Customers.tax_code')) ?></label>
                                        <div>
                                            <input
                                                type="text"
                                                name="sales_tax_code_name"
                                                id="aza-cust-tax-code-name"
                                                class="form-control input-sm"
                                                data-suggest-url="<?= site_url('taxes/suggestTaxCodes') ?>"
                                                value="<?= esc($sales_tax_code_label, 'attr') ?>"
                                                placeholder="Search tax code..."
                                            >
                                            <input type="hidden" name="sales_tax_code_id" id="aza-cust-tax-code-id" value="<?= esc((string) ($person_info->sales_tax_code_id ?? ''), 'attr') ?>">
                                        </div>
                                    </div>
                                <?php endif; ?>

                                <div class="aza-doc-field">
                                    <label for="aza-cust-taxable"><?= esc(lang('Customers.taxable')) ?></label>
                                    <label style="font-weight:400; margin:0; display:inline-flex; align-items:center; gap:6px;">
                                        <input type="checkbox" name="taxable" id="aza-cust-taxable" value="1" <?= (int) ($person_info->taxable ?? 1) === 1 ? 'checked' : '' ?>>
                                        <span>Subject to sales taxes</span>
                                    </label>
                                </div>

                                <div class="aza-doc-field">
                                    <label for="aza-cust-consent"><?= esc(lang('Customers.consent')) ?></label>
                                    <label style="font-weight:400; margin:0; display:inline-flex; align-items:center; gap:6px;">
                                        <input
                                            type="checkbox"
                                            name="consent"
                                            id="aza-cust-consent"
                                            value="1"
                                            <?= (empty($person_info->consent) ? empty($config['enforce_privacy']) : (bool) $person_info->consent) ? 'checked' : '' ?>
                                        >
                                        <span>Customer privacy &amp; data consent confirmed</span>
                                    </label>
                                </div>
                            </div>

                            <?php if (! $isNew && ! empty($stats)): ?>
                                <div class="aza-cust-stats-grid">
                                    <div class="aza-cust-stat-box">
                                        <div class="aza-cust-stat-box-lbl"><?= esc(lang('Customers.total')) ?></div>
                                        <div class="aza-cust-stat-box-val"><?= esc($fmtMoney((float) ($stats->total ?? 0))) ?></div>
                                    </div>
                                    <div class="aza-cust-stat-box">
                                        <div class="aza-cust-stat-box-lbl"><?= esc(lang('Customers.average')) ?></div>
                                        <div class="aza-cust-stat-box-val"><?= esc($fmtMoney((float) ($stats->average ?? 0))) ?></div>
                                    </div>
                                    <div class="aza-cust-stat-box">
                                        <div class="aza-cust-stat-box-lbl"><?= esc(lang('Customers.quantity')) ?></div>
                                        <div class="aza-cust-stat-box-val"><?= esc(to_quantity_decimals((float) ($stats->quantity ?? 0))) ?></div>
                                    </div>
                                </div>
                            <?php endif; ?>

                            <?php if ($outstanding_sales !== []): ?>
                                <h4 style="font-size:13.5px; font-weight:600; margin:16px 0 8px;">Open Credit Invoices</h4>
                                <div style="overflow-x:auto;">
                                    <table class="aza-cust-table" style="border:1px solid var(--aza-border); border-radius:6px;">
                                        <thead>
                                            <tr>
                                                <th><?= esc(lang('Customers.invoice')) ?></th>
                                                <th><?= esc(lang('Customers.due_date')) ?></th>
                                                <th><?= esc(lang('Customers.days_overdue')) ?></th>
                                                <th class="is-num"><?= esc(lang('Customers.balance_due')) ?></th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php foreach ($outstanding_sales as $creditSale): ?>
                                                <tr>
                                                    <td>
                                                        <a href="<?= site_url('sales/order/' . (int) $creditSale['sale_id']) ?>" class="aza-cust-name-link">
                                                            <?= esc($creditSale['invoice_number'] ?: ('POS ' . $creditSale['sale_id'])) ?>
                                                        </a>
                                                    </td>
                                                    <td style="white-space:nowrap;"><?= esc((string) $creditSale['due_date']) ?></td>
                                                    <td>
                                                        <?php $overdue = (int) ($creditSale['days_overdue'] ?? 0); ?>
                                                        <span class="aza-cust-pill <?= $overdue > 0 ? 'is-danger' : 'is-done' ?>">
                                                            <?= $overdue > 0 ? ($overdue . 'd overdue') : 'Current' ?>
                                                        </span>
                                                    </td>
                                                    <td class="is-num"><strong><?= esc($fmtMoney((float) $creditSale['balance'])) ?></strong></td>
                                                </tr>
                                            <?php endforeach; ?>
                                        </tbody>
                                    </table>
                                </div>
                            <?php endif; ?>

                            <?php if ($recentSales !== []): ?>
                                <h4 style="font-size:13.5px; font-weight:600; margin:16px 0 8px;">Recent Orders</h4>
                                <div style="overflow-x:auto;">
                                    <table class="aza-cust-table" style="border:1px solid var(--aza-border); border-radius:6px;">
                                        <thead>
                                            <tr>
                                                <th>Reference</th>
                                                <th>Date</th>
                                                <th>Status</th>
                                                <th class="is-num">Total Paid</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php foreach ($recentSales as $saleRow): ?>
                                                <tr>
                                                    <td>
                                                        <a href="<?= site_url('sales/order/' . (int) $saleRow['sale_id']) ?>" class="aza-cust-name-link">
                                                            <?= esc((string) $saleRow['reference']) ?>
                                                        </a>
                                                    </td>
                                                    <td class="text-muted" style="white-space:nowrap;"><?= esc((string) $saleRow['date_label']) ?></td>
                                                    <td><span class="aza-cust-tag"><?= esc((string) $saleRow['status']) ?></span></td>
                                                    <td class="is-num"><strong><?= esc($fmtMoney((float) $saleRow['total'])) ?></strong></td>
                                                </tr>
                                            <?php endforeach; ?>
                                        </tbody>
                                    </table>
                                </div>
                            <?php endif; ?>
                        </div>

                        <!-- Tab 2: Internal Notes & Preferences -->
                        <div role="tabpanel" class="tab-pane" id="tab-cust-notes">
                            <div class="aza-doc-fields" style="margin-top:14px;">
                                <div class="aza-doc-field" style="grid-column: 1 / -1;">
                                    <label for="aza-cust-comments"><?= esc(lang('Common.comments')) ?></label>
                                    <textarea
                                        name="comments"
                                        id="aza-cust-comments"
                                        class="form-control input-sm"
                                        rows="4"
                                        placeholder="Internal notes, delivery instructions, or account terms..."
                                    ><?= esc((string) ($person_info->comments ?? '')) ?></textarea>
                                </div>

                                <div class="aza-doc-field">
                                    <label><?= esc(lang('Customers.date')) ?></label>
                                    <input type="text" class="form-control input-sm" value="<?= esc(to_datetime(strtotime((string) ($person_info->date ?? date('Y-m-d H:i:s')))), 'attr') ?>" readonly>
                                </div>

                                <div class="aza-doc-field">
                                    <label>Archived Status</label>
                                    <label style="font-weight:400; margin:0; display:inline-flex; align-items:center; gap:6px;">
                                        <input type="checkbox" name="deleted" value="1" <?= $isDeleted ? 'checked' : '' ?>>
                                        <span>Archive customer record</span>
                                    </label>
                                </div>

                                <?php if (! empty($mailchimp_info) && ! empty($mailchimp_activity)): ?>
                                    <div class="aza-doc-field">
                                        <label for="aza-cust-mc-status"><?= esc(lang('Customers.mailchimp_status')) ?></label>
                                        <select name="mailchimp_status" id="aza-cust-mc-status" class="form-control input-sm">
                                            <?php foreach (['subscribed', 'unsubscribed', 'cleaned', 'pending'] as $mcSt): ?>
                                                <option value="<?= $mcSt ?>" <?= ($mailchimp_info['status'] ?? '') === $mcSt ? 'selected' : '' ?>><?= $mcSt ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                    <div class="aza-doc-field">
                                        <label for="aza-cust-mc-vip"><?= esc(lang('Customers.mailchimp_vip')) ?></label>
                                        <label style="font-weight:400; margin:0; display:inline-flex; align-items:center; gap:6px;">
                                            <input type="checkbox" name="mailchimp_vip" id="aza-cust-mc-vip" value="1" <?= ! empty($mailchimp_info['vip']) ? 'checked' : '' ?>>
                                            <span>VIP Subscriber (Opens: <?= (int) ($mailchimp_activity['open'] ?? 0) ?> / Sent: <?= (int) ($mailchimp_activity['total'] ?? 0) ?>)</span>
                                        </label>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>
            <?= form_close() ?>
        </div>
    </div>
</div>

<?= view('partial/footer') ?>
