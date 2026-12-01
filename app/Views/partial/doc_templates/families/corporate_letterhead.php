<div class="doc-tpl-shell doc-family-corporate-letterhead" style="font-family: Georgia, 'Times New Roman', serif; color: #1e293b;">
    <div style="border-top:4px solid #1e3a5f; border-bottom:1px solid #cbd5e1; padding:12px 0; margin-bottom:16px;">
        <div style="font-size:20px; font-weight:700; color:#1e3a5f;"><?= esc($company_name ?? 'AZA GROUP') ?></div>
        <div style="font-size:11px; color:#475569;"><?= nl2br(esc($company_info ?? '')) ?></div>
    </div>
    <div style="display:flex; justify-content:space-between; margin-bottom:16px; font-size:12px;">
        <div>
            <div style="font-size:16px; font-weight:700; color:#1e3a5f; margin-bottom:4px;"><?= esc($doc_title ?? 'INVOICE') ?></div>
            <?= nl2br(esc($recipient_info ?? '')) ?>
        </div>
        <div style="text-align:right;">
            <div><strong>Document #:</strong> <?= esc($doc_number ?? '') ?></div>
            <div><strong>Date:</strong> <?= esc($doc_date ?? '') ?></div>
        </div>
    </div>
    <?= $body_html ?? '' ?>
    <?php if (! empty($totals_html)): ?>
        <div class="doc-totals" style="margin-top:14px; border-top:2px solid #1e3a5f; padding-top:8px; text-align:right;">
            <?= $totals_html ?>
        </div>
    <?php endif; ?>
</div>
