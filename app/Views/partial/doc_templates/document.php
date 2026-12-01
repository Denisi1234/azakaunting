<?php

use App\Libraries\DocumentTemplateHelper;
use App\Libraries\DocumentLogo;
use Config\OSPOS;

$settings = config(OSPOS::class)->settings ?? [];
$family = $documentFamily ?? DocumentTemplateHelper::getSelectedFamily();
$title = (string) ($doc['title'] ?? 'Document');
$logo = ! empty($isPdf) && ! empty($doc['logo_data_uri']) ? $doc['logo_data_uri'] : ($doc['logo_url'] ?? '');
$stamp = '';
foreach (['company_logo' => &$logo, 'company_stamp' => &$stamp] as $key => &$image) {
    if ($image !== '' || empty($settings[$key])) {
        continue;
    }

    $filename = basename((string) $settings[$key]);
    $path = FCPATH . 'uploads/' . $filename;
    if (! empty($isPdf) && is_readable($path)) {
        $mime = mime_content_type($path);
        if (is_string($mime) && str_starts_with($mime, 'image/')) {
            $image = 'data:' . $mime . ';base64,' . base64_encode((string) file_get_contents($path));
        }
    } elseif (empty($isPdf)) {
        $image = base_url('uploads/' . rawurlencode($filename));
    }
}
unset($image);

if (! empty($settings['company_logo'])) {
    $logoPath = FCPATH . 'uploads/' . basename((string) $settings['company_logo']);
    $companyLogoUrl = base_url('uploads/' . rawurlencode(basename((string) $settings['company_logo'])));
    if (empty($doc['logo_url']) || $doc['logo_url'] === $companyLogoUrl || $doc['logo_url'] === base_url('uploads/' . $settings['company_logo'])) {
        $logo = DocumentLogo::transparentSource($logoPath) ?? $logo;
    }
}

$metaRows = $doc['meta_rows'] ?? [
    ['label' => $doc['number_label'] ?? 'Reference', 'value' => $doc['number'] ?? ''],
    ['label' => 'Date', 'value' => $doc['date'] ?? ''],
];
if (empty($doc['meta_rows']) && ! empty($doc['valid_until'])) {
    $metaRows[] = ['label' => $doc['due_label'] ?? 'Valid Until', 'value' => $doc['valid_until']];
}
$companyLines = array_filter([
    $doc['company_address'] ?? $settings['address'] ?? '',
    $doc['company_phone'] ?? $settings['phone'] ?? '',
    $doc['company_website'] ?? $settings['website'] ?? '',
    ! empty($doc['company_tax_id']) ? 'TIN: ' . $doc['company_tax_id'] : '',
]);
$showPrices = (bool) ($doc['show_prices'] ?? true);
$showSku = (bool) ($doc['show_sku'] ?? false);
$showDiscount = (bool) ($doc['show_discount'] ?? false);
$showTax = (bool) ($doc['show_tax'] ?? false);
$qtyColumns = (string) ($doc['qty_columns'] ?? 'single');
$isDelivery = $qtyColumns === 'delivery' || ($doc['doc_kind'] ?? '') === 'delivery_note';
$supplementLabels = ['bank_details' => 'Payment Details', 'terms' => 'Terms and Conditions', 'notes' => 'Notes', 'comments' => 'Comments'];
$sectionId = empty($isTemplatePreview) && empty($isPdf) ? ($doc['html_id'] ?? 'page_wrap') : '';
$companyName = $doc['company_name'] ?? $settings['company'] ?? '';
$partyLabel = $doc['party_label'] ?? 'Customer';
$partyInfo = (string) ($doc['party_info'] ?? '');
$logoOnRight = in_array($family, ['lines', 'bubble', 'striped'], true);
ob_start();
?>
    <strong><?= esc($companyName) ?></strong>
    <?php foreach ($companyLines as $line): ?>
        <div><?= nl2br(esc((string) $line)) ?></div>
    <?php endforeach; ?>
<?php
$companyDetails = ob_get_clean();
ob_start();
?>
    <?php if ($logo !== ''): ?>
        <img src="<?= esc($logo) ?>" alt="<?= esc($companyName, 'attr') ?>">
    <?php else: ?>
        <strong><?= esc($companyName) ?></strong>
    <?php endif; ?>
<?php
$brand = ob_get_clean();
$docClass = DocumentTemplateHelper::layoutClass($family) . (! empty($isTemplatePreview) ? ' aza-document--preview' : '');
?>
<article class="<?= esc($docClass, 'attr') ?>"<?= $sectionId !== '' ? ' id="' . esc($sectionId, 'attr') . '"' : '' ?>>
    <div class="report-letterhead">
        <?php if (! empty($headerArtwork)): ?>
            <img class="report-pdf-header-art" src="<?= esc($headerArtwork) ?>" alt="">
        <?php endif; ?>
        <table class="report-identification">
            <tr>
                <?php if ($family === 'center'): ?>
                    <td class="report-company"><?= $companyDetails ?></td>
                    <td class="report-logo"><?= $brand ?></td>
                    <td class="report-recipient"><strong><?= esc($partyLabel) ?></strong><br><?= nl2br(esc($partyInfo)) ?></td>
                <?php elseif ($logoOnRight): ?>
                    <td class="report-company"><?= $companyDetails ?></td>
                    <td class="report-logo"><?= $brand ?></td>
                <?php else: ?>
                    <?php if ($logo !== '' || in_array($family, ['dual', 'minimal_monochrome'], true)): ?>
                        <td class="report-logo"><?= $brand ?></td>
                    <?php endif; ?>
                    <td class="report-company"><?= $companyDetails ?></td>
                <?php endif; ?>
            </tr>
        </table>
        <?php if ($family === 'corporate_letterhead'): ?>
            <h1 class="report-folder-tab"><?= esc($title) ?></h1>
        <?php elseif ($family === 'modern_business'): ?>
            <h1 class="report-bold-title"><?= esc($title) ?></h1>
        <?php endif; ?>
    </div>

    <div class="report-content">
        <?php if ($family === 'bubble'): ?>
            <h1 class="report-bubble-title"><?= esc($title) ?></h1>
        <?php endif; ?>
        <?php if ($family !== 'center' || ! empty($doc['secondary_lines'])): ?>
        <table class="report-address">
            <tr>
                <?php if ($family !== 'center'): ?>
                <td>
                    <strong><?= esc($partyLabel) ?></strong>
                    <div><?= nl2br(esc($partyInfo)) ?></div>
                </td>
                <?php endif; ?>
                <?php if (! empty($doc['secondary_lines'])): ?>
                    <td class="report-reference">
                        <?php foreach ($doc['secondary_lines'] as $line): ?>
                            <div><strong><?= esc($line['label']) ?></strong> <?= esc($line['value']) ?></div>
                        <?php endforeach; ?>
                    </td>
                <?php endif; ?>
            </tr>
        </table>
        <?php endif; ?>
        <?php if (! in_array($family, ['corporate_letterhead', 'bubble', 'modern_business'], true)): ?>
            <h1><?= esc($title) ?></h1>
        <?php endif; ?>
        <table class="report-meta">
            <tr>
                <?php foreach ($metaRows as $meta): ?>
                    <td><strong><?= esc($meta['label']) ?></strong><br><?= esc($meta['value']) ?></td>
                <?php endforeach; ?>
            </tr>
        </table>

        <?php require __DIR__ . '/document_lines.php'; ?>

        <?php if (! empty($doc['totals'])): ?>
            <table class="report-totals">
                <?php foreach ($doc['totals'] as $total): ?>
                    <tr<?= (! empty($total['emphasis']) || ! empty($total['is_grand'])) ? ' class="report-grand-total"' : '' ?>>
                        <th scope="row"><?= esc($total['label']) ?></th>
                        <td><?= esc($total['value']) ?></td>
                    </tr>
                <?php endforeach; ?>
            </table>
        <?php endif; ?>

        <?php if ($isDelivery): ?>
            <div class="report-terms">
                <strong>Delivery Acknowledgement</strong>
                <p>Received by: ____________________ &nbsp; Phone / ID: ____________________</p>
                <p>Signature: ____________________ &nbsp; Date: ____________________</p>
                <p>Dispatched by: ____________________ &nbsp; Signature: ____________________</p>
            </div>
        <?php endif; ?>
        <?php foreach ($supplementLabels as $key => $label): ?>
            <?php if (! empty($doc[$key])): ?>
                <div class="report-terms"><strong><?= esc($label) ?></strong><br><?= nl2br(esc((string) $doc[$key])) ?></div>
            <?php endif; ?>
        <?php endforeach; ?>
        <?php if ($stamp !== '' && empty($doc['amount_only'])): ?>
            <img class="report-stamp" src="<?= esc($stamp, 'attr') ?>" alt="Official stamp">
        <?php endif; ?>
    </div>

    <div class="report-footer">
        <?php if (! empty($footerArtwork)): ?>
            <img class="report-pdf-footer-art" src="<?= esc($footerArtwork) ?>" alt="">
        <?php endif; ?>
        <span class="report-footer-text"><?= nl2br(esc((string) ($doc['footer'] ?? $settings['website'] ?? ''))) ?></span>
    </div>
</article>

