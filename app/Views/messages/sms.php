<?php
/**
 * @var list<array{name: string, type: string, phone: string}> $recipients
 * @var string                                                 $prefill
 * @var string|null                                            $success
 * @var string|null                                            $error
 */

use App\Libraries\AzaIcons;

$recipientCount = count($recipients);
?>

<?= view('partial/header') ?>

<div class="aza-cust-shell aza-fullbleed" id="aza-cust-shell">
    <!-- Control Panel -->
    <div class="aza-cust-cp">
        <div class="aza-cust-cp-left">
            <a href="<?= site_url('contacts') ?>" class="btn btn-sm aza-sales-btn-outline-primary">Contacts</a>
            <h1 class="aza-cust-cp-title">Messages</h1>
        </div>

        <div class="aza-cust-cp-right">
            <a href="<?= site_url('customers') ?>" class="btn btn-default btn-sm aza-cust-d-only">Customers</a>
            <a href="<?= site_url('suppliers') ?>" class="btn btn-default btn-sm aza-cust-d-only">Suppliers</a>
        </div>
    </div>

    <?php if (! empty($success)): ?>
        <div class="alert alert-success alert-dismissible" style="margin:10px 16px 0;">
            <button type="button" class="close" data-dismiss="alert">&times;</button>
            <?= esc($success) ?>
        </div>
    <?php endif; ?>
    <?php if (! empty($error)): ?>
        <div class="alert alert-danger alert-dismissible" style="margin:10px 16px 0;">
            <button type="button" class="close" data-dismiss="alert">&times;</button>
            <?= esc($error) ?>
        </div>
    <?php endif; ?>

    <!-- Paper Sheet Composer -->
    <div class="aza-doc-canvas">
        <div class="aza-doc-container">
            <?= form_open('messages/send', ['id' => 'aza-sms-form']) ?>
                <div class="aza-doc-statusbar">
                    <div class="aza-doc-actions">
                        <button type="submit" class="btn btn-primary btn-sm">
                            <?= AzaIcons::ui('mail', 14) ?>
                            <span><?= esc(lang('Messages.sms_send')) ?></span>
                        </button>
                        <a href="<?= site_url('contacts') ?>" class="btn btn-default btn-sm">Cancel</a>
                    </div>

                    <div class="aza-stage-pipeline" aria-label="Message flow">
                        <span class="aza-stage-step is-active">Draft</span>
                        <span class="aza-stage-step">SMS Gateway</span>
                    </div>
                </div>

                <div class="aza-doc-sheet">
                    <div class="aza-doc-overline">Direct Contact Communication</div>
                    <h2 style="margin:4px 0 6px; font-size:22px; font-weight:700; color:var(--aza-ink);">Compose SMS Message</h2>
                    <p class="text-muted" style="font-size:13px; margin:0 0 18px;">
                        <?= esc(lang('Messages.multiple_phones')) ?>
                    </p>

                    <div class="aza-doc-fields">
                        <div class="aza-doc-field" style="grid-column: 1 / -1;">
                            <label for="aza-msg-phone"><?= esc(lang('Messages.phone')) ?> *</label>
                            <input
                                type="text"
                                name="phone"
                                id="aza-msg-phone"
                                class="form-control input-sm"
                                value="<?= esc($prefill, 'attr') ?>"
                                placeholder="<?= esc(lang('Messages.phone_placeholder'), 'attr') ?>"
                                required
                            >
                        </div>

                        <div class="aza-doc-field" style="grid-column: 1 / -1;">
                            <label for="aza-msg-text"><?= esc(lang('Messages.message')) ?> *</label>
                            <textarea
                                name="message"
                                id="aza-msg-text"
                                class="form-control input-sm"
                                rows="5"
                                placeholder="<?= esc(lang('Messages.message_placeholder'), 'attr') ?>"
                                required
                            ></textarea>
                            <div class="aza-msg-counter" id="aza-msg-counter">0 chars &middot; 0 SMS</div>
                        </div>
                    </div>

                    <?php if ($recipients !== []): ?>
                        <div style="margin-top:18px; padding-top:16px; border-top:1px solid var(--aza-border);">
                            <div style="display:flex; align-items:center; justify-content:space-between; gap:8px; margin-bottom:10px;">
                                <strong style="font-size:13px; color:var(--aza-ink);">Quick-Pick Directory Recipients</strong>
                                <span class="text-muted" style="font-size:12px;">Click a contact to append their mobile number (<?= $recipientCount ?> shown)</span>
                            </div>

                            <div class="aza-msg-chips">
                                <?php foreach ($recipients as $rec): ?>
                                    <button
                                        type="button"
                                        class="aza-msg-chip js-msg-recipient"
                                        data-phone="<?= esc($rec['phone'], 'attr') ?>"
                                        title="Add <?= esc($rec['phone'], 'attr') ?>"
                                    >
                                        <span class="aza-msg-chip-name"><?= esc($rec['name']) ?></span>
                                        <span class="aza-cust-tag"><?= esc($rec['type']) ?></span>
                                        <span class="aza-msg-chip-phone"><?= esc($rec['phone']) ?></span>
                                    </button>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    <?php endif; ?>
                </div>
            <?= form_close() ?>
        </div>
    </div>
</div>

<?= view('partial/footer') ?>
