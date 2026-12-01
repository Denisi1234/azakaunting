<div class="doc-tpl-shell doc-family-trade-dispatch" style="font-family: Tahoma, Arial, sans-serif; color: #111827;">
    <div style="border:1px solid #374151; background:#f9fafb; padding:12px; margin-bottom:14px; display:flex; justify-content:space-between;">
        <div>
            <strong style="font-size:16px;"><?= esc($company_name ?? 'AZA GROUP') ?></strong><br>
            <span style="font-size:11px;"><?= nl2br(esc($company_info ?? '')) ?></span>
        </div>
        <div style="border-left:1px solid #374151; padding-left:12px; text-align:right;">
            <div style="font-size:16px; font-weight:700; text-transform:uppercase;"><?= esc($doc_title ?? 'DELIVERY NOTE') ?></div>
            <div style="font-size:12px;">Ref: <strong><?= esc($doc_number ?? '') ?></strong></div>
            <div style="font-size:12px;">Date: <?= esc($doc_date ?? '') ?></div>
        </div>
    </div>
    <?php if (! empty($recipient_info)): ?>
        <div style="border:1px solid #d1d5db; padding:8px 12px; margin-bottom:12px; font-size:12px;">
            <strong>Deliver / Bill To:</strong> <?= nl2br(esc($recipient_info)) ?>
        </div>
    <?php endif; ?>
    <?= $body_html ?? '' ?>
    <?php if (! empty($totals_html)): ?>
        <div class="doc-totals" style="margin-top:12px; border:1px solid #374151; background:#f9fafb; padding:8px 12px; text-align:right;">
            <?= $totals_html ?>
        </div>
    <?php endif; ?>
</div>
