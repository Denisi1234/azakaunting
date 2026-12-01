<div class="doc-tpl-shell doc-family-classic-ledger" style="font-family: Georgia, 'Times New Roman', serif; color: #1f2937;">
    <div class="doc-header" style="display:flex; justify-content:space-between; border-bottom:2px solid #1f2937; padding-bottom:10px; margin-bottom:14px;">
        <div>
            <strong style="font-size:18px;"><?= esc($company_name ?? 'AZA GROUP') ?></strong><br>
            <span style="font-size:12px;"><?= nl2br(esc($company_info ?? '')) ?></span>
        </div>
        <div style="text-align:right;">
            <div class="doc-title" style="font-size:22px; font-weight:700;"><?= esc($doc_title ?? 'INVOICE') ?></div>
            <div style="font-size:12px;">No: <?= esc($doc_number ?? '') ?></div>
            <div style="font-size:12px;">Date: <?= esc($doc_date ?? '') ?></div>
        </div>
    </div>
    <?php if (! empty($recipient_info)): ?>
        <div style="margin-bottom:14px; font-size:12px;"><strong>Bill To:</strong><br><?= nl2br(esc($recipient_info)) ?></div>
    <?php endif; ?>
    <?= $body_html ?? '' ?>
    <?php if (! empty($totals_html)): ?>
        <div class="doc-totals" style="margin-top:12px; border-top:1px solid #1f2937; border-bottom:3px double #1f2937; padding:8px 0; text-align:right;">
            <?= $totals_html ?>
        </div>
    <?php endif; ?>
</div>
