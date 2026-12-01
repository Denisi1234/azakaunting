<div class="doc-tpl-shell doc-family-modern-business" style="font-family: 'Segoe UI', Arial, sans-serif; color: #1f2937;">
    <div style="background:#0f4c81; color:#fff; padding:14px 18px; margin-bottom:16px; display:flex; justify-content:space-between; align-items:center;">
        <div style="font-size:18px; font-weight:700;"><?= esc($company_name ?? 'AZA GROUP') ?></div>
        <div style="font-size:20px; font-weight:700; letter-spacing:0.5px;"><?= esc($doc_title ?? 'INVOICE') ?></div>
    </div>
    <div style="display:flex; justify-content:space-between; margin-bottom:16px; font-size:12px; border-bottom:1px solid #e2e8f0; padding-bottom:10px;">
        <div><strong>From:</strong><br><?= nl2br(esc($company_info ?? '')) ?></div>
        <div><strong>To:</strong><br><?= nl2br(esc($recipient_info ?? '')) ?></div>
        <div style="text-align:right;"><strong>Reference:</strong> <?= esc($doc_number ?? '') ?><br><strong>Date:</strong> <?= esc($doc_date ?? '') ?></div>
    </div>
    <?= $body_html ?? '' ?>
    <?php if (! empty($totals_html)): ?>
        <div class="doc-totals" style="margin-top:14px; background:#f1f5f9; border-left:4px solid #0f4c81; padding:10px 14px; text-align:right;">
            <?= $totals_html ?>
        </div>
    <?php endif; ?>
</div>
