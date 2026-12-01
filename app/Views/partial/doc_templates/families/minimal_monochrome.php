<div class="doc-tpl-shell doc-family-minimal-monochrome" style="font-family: Arial, Helvetica, sans-serif; color: #000;">
    <div style="text-align:center; border-bottom:1px solid #000; padding-bottom:10px; margin-bottom:14px;">
        <div style="font-size:18px; font-weight:700; text-transform:uppercase; letter-spacing:1px;"><?= esc($company_name ?? 'AZA GROUP') ?></div>
        <div style="font-size:11px;"><?= nl2br(esc($company_info ?? '')) ?></div>
    </div>
    <div style="display:flex; justify-content:space-between; margin-bottom:14px; font-size:12px;">
        <div><strong><?= esc($doc_title ?? 'INVOICE') ?></strong> &mdash; <?= esc($doc_number ?? '') ?></div>
        <div><?= esc($doc_date ?? '') ?></div>
    </div>
    <?php if (! empty($recipient_info)): ?>
        <div style="margin-bottom:12px; font-size:12px;"><?= nl2br(esc($recipient_info)) ?></div>
    <?php endif; ?>
    <?= $body_html ?? '' ?>
    <?php if (! empty($totals_html)): ?>
        <div class="doc-totals" style="margin-top:12px; border-top:2px solid #000; padding-top:8px; text-align:right;">
            <?= $totals_html ?>
        </div>
    <?php endif; ?>
</div>
