<?php
/**
 * @var bool                       $isNew
 * @var object                     $person_info
 * @var array<string, mixed>|null  $normalized
 * @var list<array<string, mixed>> $recentActivity
 * @var float                      $payableBalance
 * @var array<int, string>         $categories
 * @var string                     $currencySymbol
 * @var string|null                $success
 * @var string|null                $error
 */

use App\Libraries\AzaIcons;

$personId       = (int) ($person_info->person_id ?? NEW_ENTRY);
$isDeleted      = ! $isNew && ((int) ($person_info->deleted ?? 0) === 1);
$displayName    = $isNew ? 'New' : (string) ($normalized['display_name'] ?? ('Supplier #' . $personId));
$reference      = $isNew ? 'New Vendor' : (string) ($normalized['reference'] ?? ('SUP/' . $personId));
$initials       = $isNew ? 'VN' : (string) ($normalized['initials'] ?? 'VN');
$avatarTone     = $isNew ? 'teal' : (string) ($normalized['avatar_tone'] ?? 'teal');
$purchasesCount = (int) ($normalized['purchases_count'] ?? count($recentActivity));
$totalPurchases = (float) ($normalized['total_purchases'] ?? 0.0);
$statusKey      = $isNew ? 'active' : (string) ($normalized['status_key'] ?? 'active');
$selectedCat    = (int) ($person_info->category ?? GOODS_SUPPLIER);
$fmtMoney       = static fn (float $v): string => ($currencySymbol !== '' ? $currencySymbol . ' ' : '') . number_format($v, 2);

$stages = [
    'active'       => 'Active',
    'with_balance' => 'Payable Due',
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
            <a href="<?= site_url('suppliers/view/-1') ?>" class="btn btn-sm aza-sales-btn-outline-primary">New</a>
            <div class="aza-sales-breadcrumb">
                <a href="<?= site_url('suppliers') ?>" class="aza-sales-breadcrumb-parent">Suppliers</a>
                <span class="aza-sales-breadcrumb-curr"><?= esc($displayName) ?></span>
            </div>
        </div>

        <?php if (! $isNew): ?>
            <div class="aza-smart-strip aza-cust-d-only">
                <a href="#tab-sup-activity" data-toggle="tab" class="aza-smart-btn">
                    <?= AzaIcons::ui('trending-up', 17) ?>
                    <div><strong><?= esc($fmtMoney($totalPurchases)) ?></strong><span><?= $purchasesCount ?> Purchases</span></div>
                </a>
                <a href="<?= site_url('accounting/accountsPayable') ?>" class="aza-smart-btn">
                    <?= AzaIcons::ui('file-text', 17) ?>
                    <div><strong><?= esc($fmtMoney($payableBalance)) ?></strong><span>Payable Balance</span></div>
                </a>
                <a href="<?= site_url('suppliers/print/' . $personId) ?>" class="aza-smart-btn">
                    <?= AzaIcons::ui('printer', 17) ?>
                    <div><strong>Profile</strong><span>Print / Document</span></div>
                </a>
                <a href="<?= site_url('suppliers/pdf/' . $personId) ?>" target="_blank" class="aza-smart-btn">
                    <?= AzaIcons::ui('download', 17) ?>
                    <div><strong>PDF</strong><span>Download</span></div>
                </a>
            </div>
        <?php endif; ?>

        <div class="aza-cust-cp-right">
            <a href="<?= site_url('suppliers') ?>" class="btn btn-default btn-sm aza-cust-d-only">Back to Suppliers</a>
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
            <?= form_open("suppliers/save/{$personId}", ['id' => 'aza-supplier-form']) ?>
                <div class="aza-doc-statusbar print_hide">
                    <div class="aza-doc-actions">
                        <button type="submit" class="btn btn-primary btn-sm">
                            <?= $isNew ? 'Save Supplier' : 'Save' ?>
                        </button>

                        <?php if (! $isNew): ?>
                            <a href="<?= site_url('accounting/accountsPayable') ?>" class="btn btn-default btn-sm">Payables</a>
                            <?php if ($isDeleted): ?>
                                <button
                                    type="button"
                                    id="aza-cust-single-restore"
                                    class="btn btn-default btn-sm"
                                    data-single-id="<?= $personId ?>"
                                    data-url="<?= site_url('suppliers/restore') ?>"
                                    data-confirm="<?= esc(lang('Suppliers.confirm_restore'), 'attr') ?>"
                                >Restore</button>
                            <?php else: ?>
                                <button
                                    type="button"
                                    id="aza-cust-single-delete"
                                    class="btn btn-default btn-sm"
                                    style="color:#b91c1c;"
                                    data-single-id="<?= $personId ?>"
                                    data-url="<?= site_url('suppliers/delete') ?>"
                                    data-confirm="<?= esc(lang('Suppliers.confirm_delete'), 'attr') ?>"
                                    data-redirect="<?= site_url('suppliers') ?>"
                                >Archive</button>
                            <?php endif; ?>
                        <?php else: ?>
                            <a href="<?= site_url('suppliers') ?>" class="btn btn-default btn-sm">Discard</a>
                        <?php endif; ?>
                    </div>

                    <div class="aza-stage-pipeline" aria-label="Supplier status">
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
                                Vendor Profile<?= ! $isNew ? ' &middot; ' . esc($reference) : '' ?>
                            </div>

                            <input
                                type="text"
                                name="company_name"
                                id="aza-cust-company"
                                class="aza-cust-title-input"
                                style="margin-bottom:8px; width:100%;"
                                value="<?= esc((string) ($person_info->company_name ?? ''), 'attr') ?>"
                                placeholder="<?= esc(lang('Suppliers.company_name'), 'attr') ?> * (e.g. Serengeti Wholesale Ltd)"
                                required
                            >

                            <div class="aza-cust-name-inputs">
                                <input
                                    type="text"
                                    name="first_name"
                                    id="aza-cust-first-name"
                                    class="aza-cust-company-input"
                                    value="<?= esc((string) ($person_info->first_name ?? ''), 'attr') ?>"
                                    placeholder="Contact <?= esc(lang('Common.first_name'), 'attr') ?> *"
                                    required
                                >
                                <input
                                    type="text"
                                    name="last_name"
                                    id="aza-cust-last-name"
                                    class="aza-cust-company-input"
                                    value="<?= esc((string) ($person_info->last_name ?? ''), 'attr') ?>"
                                    placeholder="Contact <?= esc(lang('Common.last_name'), 'attr') ?> *"
                                    required
                                >
                            </div>
                        </div>

                        <div
                            class="aza-cust-avatar is-lg is-<?= esc($avatarTone, 'attr') ?>"
                            id="aza-cust-avatar-preview"
                            data-default-initials="VN"
                            data-prefer-company="1"
                        >
                            <?= esc($initials) ?>
                        </div>
                    </div>

                    <!-- Primary 2-Column Odoo Vendor Fields -->
                    <div class="aza-doc-fields">
                        <div class="aza-doc-field">
                            <label for="aza-sup-category"><?= esc(lang('Suppliers.category')) ?></label>
                            <select name="category" id="aza-sup-category" class="form-control input-sm">
                                <?php foreach ($categories as $catId => $catLabel): ?>
                                    <option value="<?= (int) $catId ?>" <?= $selectedCat === (int) $catId ? 'selected' : '' ?>>
                                        <?= esc((string) $catLabel) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="aza-doc-field">
                            <label for="aza-sup-agency"><?= esc(lang('Suppliers.agency_name')) ?></label>
                            <input
                                type="text"
                                name="agency_name"
                                id="aza-sup-agency"
                                class="form-control input-sm"
                                value="<?= esc((string) ($person_info->agency_name ?? ''), 'attr') ?>"
                                placeholder="Division, branch, or trading agency..."
                            >
                        </div>

                        <div class="aza-doc-field">
                            <label for="aza-sup-phone"><?= esc(lang('Common.phone_number')) ?></label>
                            <input
                                type="text"
                                name="phone_number"
                                id="aza-sup-phone"
                                class="form-control input-sm"
                                value="<?= esc((string) ($person_info->phone_number ?? ''), 'attr') ?>"
                                placeholder="+255 7XX XXX XXX"
                            >
                        </div>

                        <div class="aza-doc-field">
                            <label for="aza-sup-account"><?= esc(lang('Suppliers.account_number')) ?></label>
                            <input
                                type="text"
                                name="account_number"
                                id="aza-sup-account"
                                class="form-control input-sm"
                                value="<?= esc((string) ($person_info->account_number ?? ''), 'attr') ?>"
                                placeholder="Vendor account code..."
                            >
                        </div>

                        <div class="aza-doc-field">
                            <label for="aza-sup-email"><?= esc(lang('Common.email')) ?></label>
                            <input
                                type="email"
                                name="email"
                                id="aza-sup-email"
                                class="form-control input-sm"
                                value="<?= esc((string) ($person_info->email ?? ''), 'attr') ?>"
                                placeholder="accounts@supplier.com"
                            >
                        </div>

                        <div class="aza-doc-field">
                            <label for="aza-sup-tax-id"><?= esc(lang('Suppliers.tax_id')) ?></label>
                            <input
                                type="text"
                                name="tax_id"
                                id="aza-sup-tax-id"
                                class="form-control input-sm"
                                value="<?= esc((string) ($person_info->tax_id ?? ''), 'attr') ?>"
                                placeholder="TIN / VAT #..."
                            >
                        </div>

                        <div class="aza-doc-field">
                            <label for="aza-sup-addr1"><?= esc(lang('Common.address_1')) ?></label>
                            <input
                                type="text"
                                name="address_1"
                                id="aza-sup-addr1"
                                class="form-control input-sm"
                                value="<?= esc((string) ($person_info->address_1 ?? ''), 'attr') ?>"
                                placeholder="Street / Building"
                            >
                        </div>

                        <div class="aza-doc-field">
                            <label for="aza-sup-addr2"><?= esc(lang('Common.address_2')) ?></label>
                            <input
                                type="text"
                                name="address_2"
                                id="aza-sup-addr2"
                                class="form-control input-sm"
                                value="<?= esc((string) ($person_info->address_2 ?? ''), 'attr') ?>"
                                placeholder="Suite / P.O. Box"
                            >
                        </div>

                        <div class="aza-doc-field">
                            <label for="aza-sup-city"><?= esc(lang('Common.city')) ?></label>
                            <input
                                type="text"
                                name="city"
                                id="aza-sup-city"
                                class="form-control input-sm"
                                value="<?= esc((string) ($person_info->city ?? ''), 'attr') ?>"
                            >
                        </div>

                        <div class="aza-doc-field">
                            <label for="aza-sup-state"><?= esc(lang('Common.state')) ?></label>
                            <input
                                type="text"
                                name="state"
                                id="aza-sup-state"
                                class="form-control input-sm"
                                value="<?= esc((string) ($person_info->state ?? ''), 'attr') ?>"
                            >
                        </div>

                        <div class="aza-doc-field">
                            <label for="aza-sup-zip"><?= esc(lang('Common.zip')) ?></label>
                            <input
                                type="text"
                                name="zip"
                                id="aza-sup-zip"
                                class="form-control input-sm"
                                value="<?= esc((string) ($person_info->zip ?? ''), 'attr') ?>"
                            >
                        </div>

                        <div class="aza-doc-field">
                            <label for="aza-sup-country"><?= esc(lang('Common.country')) ?></label>
                            <input
                                type="text"
                                name="country"
                                id="aza-sup-country"
                                class="form-control input-sm"
                                value="<?= esc((string) ($person_info->country ?? ''), 'attr') ?>"
                            >
                        </div>

                        <div class="aza-doc-field">
                            <label for="aza-sup-gender"><?= esc(lang('Common.gender')) ?></label>
                            <select name="gender" id="aza-sup-gender" class="form-control input-sm">
                                <option value="" <?= ($person_info->gender === null || $person_info->gender === '') ? 'selected' : '' ?>>&mdash; Select &mdash;</option>
                                <option value="1" <?= (string) ($person_info->gender ?? '') === '1' ? 'selected' : '' ?>><?= esc(lang('Common.gender_male')) ?></option>
                                <option value="0" <?= (string) ($person_info->gender ?? '') === '0' ? 'selected' : '' ?>><?= esc(lang('Common.gender_female')) ?></option>
                            </select>
                        </div>
                    </div>

                    <!-- Odoo Notebook Tabs -->
                    <ul class="nav nav-tabs" role="tablist">
                        <li role="presentation" class="active"><a href="#tab-sup-activity" role="tab" data-toggle="tab">Purchasing &amp; Activity</a></li>
                        <li role="presentation"><a href="#tab-sup-notes" role="tab" data-toggle="tab">Notes &amp; Archive</a></li>
                    </ul>

                    <div class="tab-content">
                        <div role="tabpanel" class="tab-pane active" id="tab-sup-activity">
                            <div class="aza-cust-stats-grid" style="margin-top:14px;">
                                <div class="aza-cust-stat-box">
                                    <div class="aza-cust-stat-box-lbl">Total Purchases</div>
                                    <div class="aza-cust-stat-box-val"><?= esc($fmtMoney($totalPurchases)) ?></div>
                                </div>
                                <div class="aza-cust-stat-box">
                                    <div class="aza-cust-stat-box-lbl">Payable Balance</div>
                                    <div class="aza-cust-stat-box-val"><?= esc($fmtMoney($payableBalance)) ?></div>
                                </div>
                                <div class="aza-cust-stat-box">
                                    <div class="aza-cust-stat-box-lbl">Recorded Bills / Receivings</div>
                                    <div class="aza-cust-stat-box-val"><?= $purchasesCount ?></div>
                                </div>
                            </div>

                            <?php if ($recentActivity !== []): ?>
                                <h4 style="font-size:13.5px; font-weight:600; margin:16px 0 8px;">Recent Receivings &amp; Vendor Bills</h4>
                                <div style="overflow-x:auto;">
                                    <table class="aza-cust-table" style="border:1px solid var(--aza-border); border-radius:6px;">
                                        <thead>
                                            <tr>
                                                <th>Reference</th>
                                                <th>Type</th>
                                                <th>Date</th>
                                                <th class="is-num">Total</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php foreach ($recentActivity as $act): ?>
                                                <tr>
                                                    <td><strong><?= esc((string) ($act['reference'] ?? '')) ?></strong></td>
                                                    <td><span class="aza-cust-tag"><?= esc((string) ($act['kind'] ?? 'Transaction')) ?></span></td>
                                                    <td class="text-muted" style="white-space:nowrap;"><?= esc((string) ($act['date_label'] ?? '—')) ?></td>
                                                    <td class="is-num"><strong><?= esc($fmtMoney((float) ($act['amount'] ?? 0.0))) ?></strong></td>
                                                </tr>
                                            <?php endforeach; ?>
                                        </tbody>
                                    </table>
                                </div>
                            <?php else: ?>
                                <p class="text-muted" style="margin-top:14px; font-size:13px;">
                                    <?= $isNew ? 'Save this vendor record first to track receivings, bills, and payable balances.' : 'No receivings or vendor expenses recorded yet for this supplier.' ?>
                                </p>
                            <?php endif; ?>
                        </div>

                        <div role="tabpanel" class="tab-pane" id="tab-sup-notes">
                            <div class="aza-doc-fields" style="margin-top:14px;">
                                <div class="aza-doc-field" style="grid-column: 1 / -1;">
                                    <label for="aza-sup-comments"><?= esc(lang('Common.comments')) ?></label>
                                    <textarea
                                        name="comments"
                                        id="aza-sup-comments"
                                        class="form-control input-sm"
                                        rows="4"
                                        placeholder="Bank details, payment terms, lead times, or internal procurement notes..."
                                    ><?= esc((string) ($person_info->comments ?? '')) ?></textarea>
                                </div>

                                <div class="aza-doc-field">
                                    <label>Archived Status</label>
                                    <label style="font-weight:400; margin:0; display:inline-flex; align-items:center; gap:6px;">
                                        <input type="checkbox" name="deleted" value="1" <?= $isDeleted ? 'checked' : '' ?>>
                                        <span>Archive supplier record</span>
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
