<?php

use App\Libraries\DocumentLogo;
use App\Libraries\DocumentTemplateHelper;
use Config\OSPOS;

$docCfg     = DocumentTemplateHelper::getDocumentConfig($docLayoutOverrides ?? []);
$family     = $documentFamily ?? $docCfg['family'];
$tableStyle = $documentTableStyle ?? $docCfg['table_style'];
$odooLayout = DocumentTemplateHelper::families()[$family]['odoo_key'] ?? $docCfg['odoo_layout'];

$settings = is_object(config(OSPOS::class)) ? config(OSPOS::class)->settings : [];
$logo     = ! empty($isPdf) && ! empty($doc['logo_data_uri']) ? (string) $doc['logo_data_uri'] : trim((string) ($doc['logo_url'] ?? ''));
$stamp    = ! empty($isPdf) && ! empty($doc['stamp_data_uri']) ? (string) $doc['stamp_data_uri'] : trim((string) ($doc['stamp_url'] ?? ''));

foreach (['company_logo' => &$logo, 'company_stamp' => &$stamp] as $cfgKey => &$imageRef) {
    if ($imageRef !== '' || empty($settings[$cfgKey])) {
        continue;
    }
    $filename = basename((string) $settings[$cfgKey]);
    $path     = FCPATH . 'uploads/' . $filename;
    if (! empty($isPdf) && is_readable($path)) {
        $mime = mime_content_type($path);
        if (is_string($mime) && str_starts_with($mime, 'image/')) {
            $imageRef = 'data:' . $mime . ';base64,' . base64_encode((string) file_get_contents($path));
        }
    } elseif (empty($isPdf)) {
        $imageRef = base_url('uploads/' . rawurlencode($filename));
    }
}
unset($imageRef);

if (! empty($settings['company_logo']) && class_exists(DocumentLogo::class)) {
    $logoPath       = FCPATH . 'uploads/' . basename((string) $settings['company_logo']);
    $companyLogoUrl = base_url('uploads/' . rawurlencode(basename((string) $settings['company_logo'])));
    if (empty($doc['logo_url']) || $doc['logo_url'] === $companyLogoUrl || $doc['logo_url'] === base_url('uploads/' . $settings['company_logo'])) {
        $logo = DocumentLogo::transparentSource($logoPath) ?? $logo;
    }
}
if ($logo === '' && ! empty($doc['logo_data_uri'])) {
    $logo = (string) $doc['logo_data_uri'];
}

if (! empty($settings['company_stamp']) && class_exists(DocumentLogo::class)) {
    $stampPath       = FCPATH . 'uploads/' . basename((string) $settings['company_stamp']);
    $companyStampUrl = base_url('uploads/' . rawurlencode(basename((string) $settings['company_stamp'])));
    if (empty($doc['stamp_url']) || $doc['stamp_url'] === $companyStampUrl || $doc['stamp_url'] === base_url('uploads/' . $settings['company_stamp'])) {
        $stamp = DocumentLogo::transparentSource($stampPath) ?? $stamp;
    }
}
if ($stamp === '' && ! empty($doc['stamp_data_uri'])) {
    $stamp = (string) $doc['stamp_data_uri'];
}

$isPreview  = ! empty($isTemplatePreview);
$isDelivery = ! empty($doc['qty_columns']) && $doc['qty_columns'] === 'delivery';

$primaryColor   = (string) ($docLayoutOverrides['primary_color'] ?? $docCfg['primary_color']);
$secondaryColor = (string) ($docLayoutOverrides['secondary_color'] ?? $docCfg['secondary_color']);
$resolvedHeader = $headerArtwork ?? DocumentTemplateHelper::headerArtwork($family, $primaryColor, $secondaryColor);
$resolvedFooter = $footerArtwork ?? DocumentTemplateHelper::footerArtwork($family, $primaryColor, $secondaryColor);

$companyName    = trim((string) ($doc['company_name'] ?? ($settings['company'] ?? 'Company')));
$companyAddress = trim((string) ($doc['company_address'] ?? ($doc['company_info'] ?? '')));
$tagline        = trim((string) ($doc['tagline'] ?? $docCfg['tagline'] ?? ''));
$tin            = trim((string) ($doc['company_tax_id'] ?? ($settings['tax_id'] ?? '')));
$companyPhone   = trim((string) ($doc['company_phone'] ?? ($settings['phone'] ?? '')));
$companyEmail   = trim((string) ($doc['company_email'] ?? ($settings['email'] ?? '')));
$companyWebsite = trim((string) ($doc['company_website'] ?? ($settings['website'] ?? '')));
$companyReg     = trim((string) ($doc['company_reg_no'] ?? ($settings['account_number'] ?? '')));

$tinDisplay   = $tin !== '' ? (str_starts_with(strtoupper($tin), 'TIN') ? $tin : ('TIN: ' . $tin)) : '';
$footerCustom = trim((string) ($doc['footer'] ?? $docCfg['footer'] ?? ''));
$footerParts  = array_filter([
    $footerCustom !== '' ? $footerCustom : implode(' | ', array_filter([$companyPhone, $companyEmail, $companyWebsite])),
    $tinDisplay,
    $companyReg !== '' ? 'Reg: ' . $companyReg : '',
]);
$footerText = $footerParts !== [] ? implode(' | ', $footerParts) : $companyName;

$partyLabel  = trim((string) ($doc['party_label'] ?? 'CUSTOMER'));
$partyInfo   = trim((string) ($doc['party_info'] ?? ''));
$docHeading  = trim((string) ($doc['document_heading'] ?? trim(($doc['title'] ?? 'Document') . ' ' . ($doc['number'] ?? ''))));
$statusRaw   = strtoupper(trim((string) ($doc['status'] ?? '')));
$ribbonClass = match ($statusRaw) {
    'PAID', 'SETTLED'         => 'is-paid',
    'PARTIALLY PAID'          => 'is-partial',
    'DRAFT', 'OPEN QUOTATION' => 'is-draft',
    default                   => '',
};
$showRibbon = ! empty($doc['show_ribbon']) && $ribbonClass !== '' && ! $isDelivery;

$metaRows = $doc['meta_rows'] ?? array_filter([
    ! empty($doc['date']) ? ['label' => (string) ($doc['date_label'] ?? 'Date'), 'value' => (string) $doc['date']] : null,
    ! empty($doc['valid_until']) ? ['label' => (string) ($doc['due_label'] ?? 'Due Date'), 'value' => (string) $doc['valid_until']] : null,
    ! empty($doc['source_doc']) ? ['label' => 'Source', 'value' => (string) $doc['source_doc']] : null,
]);

$paymentComm = trim((string) ($doc['payment_communication'] ?? ($doc['number'] ?? '')));
$showQr      = ! empty($doc['show_qr']) || ! empty($docCfg['show_qr']);
$qrImgSrc    = $showQr ? DocumentTemplateHelper::buildQrSvgDataUri($docHeading . '|' . ($doc['date'] ?? '') . '|' . ($doc['hero_value'] ?? '')) : '';

$supplementLabels = [
    'comments'        => 'Notes',
    'amount_in_words' => 'Amount in Words',
    'terms'           => 'Terms & Conditions',
];

$headerStyle = $resolvedHeader && empty($isPdf) ? ' style="background-image:url(\'' . esc($resolvedHeader, 'attr') . '\') !important;"' : '';
$footerStyle = $resolvedFooter && empty($isPdf) ? ' style="background-image:url(\'' . esc($resolvedFooter, 'attr') . '\') !important;"' : '';
$threeColumn = in_array($odooLayout, ['center', 'compact'], true);
$logoRight   = in_array($odooLayout, ['bubble', 'lines'], true);
$isJobarn    = $odooLayout === 'jobarn';

$partyLines        = $partyInfo !== '' ? array_values(array_filter(array_map('trim', preg_split('/\r?\n/', $partyInfo) ?: []), static fn (string $line): bool => $line !== '')) : [];
$partyName         = $partyLines[0] ?? '';
$partyDetails      = array_slice($partyLines, 1);
$currencyCode      = strtoupper(trim((string) ($doc['currency_code'] ?? ($settings['currency_code'] ?? ($settings['currency_symbol'] ?? 'TZS')))));
$paymentTermsValue = trim((string) ($doc['payment_terms'] ?? ''));
if ($paymentTermsValue === '' && ! empty($doc['bank_details'])) {
    if (preg_match('/Payment\s+Terms\s*:\s*([^\r\n]+)/i', (string) $doc['bank_details'], $termMatch) === 1) {
        $paymentTermsValue = trim($termMatch[1]);
    }
}
$billToLabel = strtoupper($partyLabel) === 'CUSTOMER' ? 'Bill To:' : (ucwords(strtolower($partyLabel)) . ':');

$jobarnMetaRows = [];
if ($currencyCode !== '' && ! $isDelivery) {
    $jobarnMetaRows[] = ['label' => 'Currency', 'value' => $currencyCode];
}

foreach (array_slice($metaRows, 0, 5) as $meta) {
    $jobarnMetaRows[] = ['label' => (string) $meta['label'], 'value' => (string) $meta['value']];
}
if ($paymentTermsValue !== '' && ! $isDelivery) {
    $hasTermsRow = false;

    foreach ($jobarnMetaRows as $row) {
        if (strcasecmp($row['label'], 'Payment Terms') === 0) {
            $hasTermsRow = true;
            break;
        }
    }
    if (! $hasTermsRow) {
        $jobarnMetaRows[] = ['label' => 'Payment Terms', 'value' => $paymentTermsValue];
    }
}
?>
<article
    <?= ! empty($doc['html_id']) ? 'id="' . esc($doc['html_id'], 'attr') . '" ' : '' ?>
    class="aza-document <?= esc(DocumentTemplateHelper::documentClasses($family, $tableStyle), 'attr') ?> <?= $isPreview ? 'aza-document--preview' : '' ?> <?= $showRibbon ? 'aza-doc-has-ribbon' : '' ?>"
    data-layout="<?= esc($odooLayout, 'attr') ?>"
    data-table-style="<?= esc($tableStyle, 'attr') ?>"
>
    <?php if ($showRibbon): ?>
        <div class="aza-doc-ribbon <?= esc($ribbonClass, 'attr') ?>"><?= esc($statusRaw === 'OPEN QUOTATION' ? 'DRAFT' : $statusRaw) ?></div>
    <?php endif; ?>

    <header class="report-letterhead"<?= $headerStyle ?>>
        <?php if (! empty($resolvedHeader) && ! empty($isPdf)): ?>
            <img class="report-pdf-header-art" src="<?= esc($resolvedHeader, 'attr') ?>" alt="">
        <?php endif; ?>

        <?php if ($isJobarn): ?>
            <table class="report-identification report-jobarn-header">
                <tr>
                    <td style="width:68%; text-align:left; vertical-align:top; padding-right:16px;">
                        <table style="border-collapse:collapse;">
                            <tr>
                                <?php if ($logo !== ''): ?>
                                    <td style="width:1%; white-space:nowrap; padding-right:14px; vertical-align:top;">
                                        <div class="report-logo">
                                            <img src="<?= esc($logo, 'attr') ?>" alt="<?= esc($companyName, 'attr') ?>">
                                        </div>
                                    </td>
                                <?php endif; ?>
                                <td style="vertical-align:top;">
                                    <div class="report-jobarn-company-name"><?= esc($companyName) ?></div>
                                    <div class="report-jobarn-company-meta">
                                        <?php if ($companyAddress !== ''): ?>
                                            <?= nl2br(esc($companyAddress)) ?><br>
                                        <?php endif; ?>
                                        <?php if ($companyPhone !== '' && stripos($companyAddress, $companyPhone) === false): ?>
                                            Phone : <?= esc($companyPhone) ?><br>
                                        <?php endif; ?>
                                        <?php if ($companyEmail !== '' && stripos($companyAddress, $companyEmail) === false): ?>
                                            <?= esc($companyEmail) ?><br>
                                        <?php endif; ?>
                                        <?php if ($companyWebsite !== '' && stripos($companyAddress, $companyWebsite) === false): ?>
                                            <?= esc($companyWebsite) ?><br>
                                        <?php endif; ?>
                                        <?php if ($tinDisplay !== '' && stripos($companyAddress, $tin) === false): ?>
                                            <?= esc($tinDisplay) ?>
                                        <?php endif; ?>
                                    </div>
                                </td>
                            </tr>
                        </table>
                    </td>
                    <td style="width:32%; text-align:left; vertical-align:top; padding-left:10px;">
                        <div class="report-jobarn-doc-title"><?= esc($doc['title'] ?? 'Document') ?></div>
                        <?php if (! empty($doc['number'])): ?>
                            <div class="report-jobarn-ref">Ref No.: <?= esc($doc['number']) ?></div>
                        <?php endif; ?>
                    </td>
                </tr>
            </table>
        <?php elseif ($threeColumn): ?>
            <table class="report-identification">
                <tr>
                    <td style="width:36%; text-align:left;">
                        <div class="report-company-name"><?= esc($companyName) ?></div>
                        <?php if ($tagline !== ''): ?>
                            <div class="report-tagline"><?= esc($tagline) ?></div>
                        <?php endif; ?>
                        <div class="report-company-meta">
                            <?= $companyAddress !== '' ? nl2br(esc($companyAddress)) : '' ?>
                        </div>
                    </td>
                    <td style="width:28%; text-align:center;">
                        <?php if ($logo !== ''): ?>
                            <div class="report-logo" style="display:inline-block;">
                                <img src="<?= esc($logo, 'attr') ?>" alt="<?= esc($companyName, 'attr') ?>">
                            </div>
                        <?php endif; ?>
                    </td>
                    <td style="width:36%; text-align:right;">
                        <?php if ($odooLayout === 'compact' && $partyInfo !== ''): ?>
                            <div class="report-address-label"><?= esc($partyLabel) ?></div>
                            <?php if ($partyName !== ''): ?>
                                <div class="report-mid-party-strong"><?= esc($partyName) ?></div>
                            <?php endif; ?>
                            <?php if ($partyDetails !== []): ?>
                                <div class="report-mid-party-sub"><?= nl2br(esc(implode("\n", $partyDetails))) ?></div>
                            <?php endif; ?>
                        <?php else: ?>
                            &nbsp;
                        <?php endif; ?>
                    </td>
                </tr>
            </table>
        <?php elseif ($logoRight): ?>
            <table class="report-identification">
                <tr>
                    <td style="width:58%; text-align:left;">
                        <?php if ($odooLayout === 'lines'): ?>
                            <div class="report-company-name"><?= esc($companyName) ?></div>
                            <?php if ($tagline !== ''): ?>
                                <div class="report-tagline"><?= esc($tagline) ?></div>
                            <?php endif; ?>
                            <div class="report-company-meta">
                                <?= $companyAddress !== '' ? nl2br(esc($companyAddress)) : '' ?>
                            </div>
                        <?php else: ?>
                            &nbsp;
                        <?php endif; ?>
                    </td>
                    <td style="width:42%; text-align:right;">
                        <?php if ($logo !== ''): ?>
                            <div class="report-logo" style="display:inline-block; margin-bottom:4px;">
                                <img src="<?= esc($logo, 'attr') ?>" alt="<?= esc($companyName, 'attr') ?>">
                            </div>
                        <?php endif; ?>
                        <?php if ($odooLayout !== 'lines'): ?>
                            <div class="report-company-name"><?= esc($companyName) ?></div>
                            <?php if ($tagline !== ''): ?>
                                <div class="report-tagline"><?= esc($tagline) ?></div>
                            <?php endif; ?>
                            <div class="report-company-meta">
                                <?= $companyAddress !== '' ? nl2br(esc($companyAddress)) : '' ?>
                            </div>
                        <?php endif; ?>
                    </td>
                </tr>
            </table>
        <?php else: ?>
            <table class="report-identification">
                <tr>
                    <td style="width:100%; text-align:left;">
                        <table style="border-collapse:collapse;">
                            <tr>
                                <?php if ($logo !== ''): ?>
                                    <td style="width:1%; white-space:nowrap; padding-right:12px; vertical-align:top;">
                                        <div class="report-logo"><img src="<?= esc($logo, 'attr') ?>" alt="<?= esc($companyName, 'attr') ?>"></div>
                                    </td>
                                <?php endif; ?>
                                <td style="vertical-align:top;">
                                    <div class="report-company-name"><?= esc($companyName) ?></div>
                                    <?php if ($tagline !== ''): ?>
                                        <div class="report-tagline"><?= esc($tagline) ?></div>
                                    <?php endif; ?>
                                    <div class="report-company-meta">
                                        <?= $companyAddress !== '' ? nl2br(esc($companyAddress)) : '' ?>
                                    </div>
                                </td>
                            </tr>
                        </table>
                    </td>
                </tr>
            </table>
        <?php endif; ?>

        <?php if (in_array($odooLayout, ['light', 'jobarn'], true)): ?>
            <div class="report-header-divider"></div>
        <?php endif; ?>
    </header>

    <div class="report-content">
        <?php if ($isJobarn): ?>
            <table class="report-mid-jobarn">
                <tr>
                    <td class="report-mid-jobarn-left">
                        <?php if ($partyInfo !== ''): ?>
                            <div class="report-jobarn-billto-label"><?= esc($billToLabel) ?></div>
                            <?php if ($partyName !== ''): ?>
                                <div class="report-jobarn-party-name"><?= esc($partyName) ?></div>
                            <?php endif; ?>
                            <?php if ($partyDetails !== []): ?>
                                <div class="report-jobarn-party-details"><?= nl2br(esc(implode("\n", $partyDetails))) ?></div>
                            <?php endif; ?>
                        <?php endif; ?>
                    </td>
                    <td class="report-mid-jobarn-right">
                        <?php foreach ($jobarnMetaRows as $meta): ?>
                            <div class="report-jobarn-meta-line">
                                <?= esc($meta['label']) ?>: <?= esc($meta['value']) ?>
                            </div>
                        <?php endforeach; ?>
                    </td>
                </tr>
            </table>
        <?php elseif ($odooLayout === 'bubble'): ?>
            <div class="report-mid-bubble-card">
                <table class="report-mid-split">
                    <tr>
                        <td class="report-mid-col-left">
                            <?php if ($partyInfo !== ''): ?>
                                <div class="report-mid-pill-tag"><?= esc($partyLabel) ?></div>
                                <?php if ($partyName !== ''): ?>
                                    <div class="report-mid-party-strong"><?= esc($partyName) ?></div>
                                <?php endif; ?>
                                <?php if ($partyDetails !== []): ?>
                                    <div class="report-mid-party-sub"><?= nl2br(esc(implode("\n", $partyDetails))) ?></div>
                                <?php endif; ?>
                            <?php endif; ?>
                        </td>
                        <td class="report-mid-col-right" style="text-align:right;">
                            <h1 class="aza-doc-heading"><?= esc($docHeading) ?></h1>
                            <?php if (! empty($metaRows)): ?>
                                <div class="report-mid-bubble-pills">
                                    <?php foreach (array_slice($metaRows, 0, 5) as $meta): ?>
                                        <span class="report-mid-meta-chip">
                                            <strong><?= esc((string) $meta['label']) ?>:</strong> <?= esc((string) $meta['value']) ?>
                                        </span>
                                    <?php endforeach; ?>
                                </div>
                            <?php endif; ?>
                        </td>
                    </tr>
                </table>
            </div>
        <?php elseif ($odooLayout === 'wave'): ?>
            <table class="report-mid-split report-mid-wave-top">
                <tr>
                    <td class="report-mid-col-left">
                        <div class="report-mid-wave-title-wrap">
                            <h1 class="aza-doc-heading"><?= esc($docHeading) ?></h1>
                            <?php if ($statusRaw !== ''): ?>
                                <div class="report-mid-wave-sub"><?= esc(ucwords(strtolower($statusRaw))) ?></div>
                            <?php endif; ?>
                        </div>
                    </td>
                    <td class="report-mid-col-right" style="text-align:right;">
                        <?php if ($partyInfo !== ''): ?>
                            <div class="report-address-label"><?= esc($partyLabel) ?></div>
                            <?php if ($partyName !== ''): ?>
                                <div class="report-mid-party-strong"><?= esc($partyName) ?></div>
                            <?php endif; ?>
                            <?php if ($partyDetails !== []): ?>
                                <div class="report-mid-party-sub"><?= nl2br(esc(implode("\n", $partyDetails))) ?></div>
                            <?php endif; ?>
                        <?php endif; ?>
                    </td>
                </tr>
            </table>
            <?php if (! empty($metaRows)): ?>
                <table class="report-meta report-mid-wave-band">
                    <tr>
                        <?php foreach (array_slice($metaRows, 0, 5) as $meta): ?>
                            <td>
                                <span class="report-meta-label"><?= esc((string) $meta['label']) ?></span>
                                <span class="report-meta-val"><?= esc((string) $meta['value']) ?></span>
                            </td>
                        <?php endforeach; ?>
                    </tr>
                </table>
            <?php endif; ?>
        <?php elseif ($odooLayout === 'folder'): ?>
            <table class="report-mid-split report-mid-folder">
                <tr>
                    <td class="report-mid-col-left" style="width:52%; padding-right:16px;">
                        <?php if ($partyInfo !== ''): ?>
                            <div class="report-mid-folder-box">
                                <div class="report-address-label"><?= esc($partyLabel) ?></div>
                                <?php if ($partyName !== ''): ?>
                                    <div class="report-mid-party-strong"><?= esc($partyName) ?></div>
                                <?php endif; ?>
                                <?php if ($partyDetails !== []): ?>
                                    <div class="report-mid-party-sub"><?= nl2br(esc(implode("\n", $partyDetails))) ?></div>
                                <?php endif; ?>
                            </div>
                        <?php endif; ?>
                    </td>
                    <td class="report-mid-col-right" style="width:48%; text-align:right;">
                        <h1 class="aza-doc-heading report-mid-folder-heading"><?= esc($docHeading) ?></h1>
                        <?php if (! empty($metaRows)): ?>
                            <table class="report-mid-kv-table">
                                <?php foreach (array_slice($metaRows, 0, 5) as $meta): ?>
                                    <tr>
                                        <th><?= esc((string) $meta['label']) ?></th>
                                        <td><?= esc((string) $meta['value']) ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            </table>
                        <?php endif; ?>
                    </td>
                </tr>
            </table>
        <?php elseif ($odooLayout === 'center'): ?>
            <?php if ($partyInfo !== ''): ?>
                <div class="report-party-clean" style="margin:6px 0 12px;">
                    <div class="report-address-label"><?= esc($partyLabel) ?></div>
                    <?php if ($partyName !== ''): ?>
                        <div class="report-mid-party-strong"><?= esc($partyName) ?></div>
                    <?php endif; ?>
                    <?php if ($partyDetails !== []): ?>
                        <div class="report-mid-party-sub"><?= nl2br(esc(implode("\n", $partyDetails))) ?></div>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
            <div class="report-mid-center-banner">
                <h1 class="aza-doc-heading"><?= esc($docHeading) ?></h1>
                <div class="report-mid-center-rule"></div>
            </div>
            <?php if (! empty($metaRows)): ?>
                <table class="report-meta report-mid-center-meta">
                    <tr>
                        <?php foreach (array_slice($metaRows, 0, 5) as $meta): ?>
                            <td>
                                <span class="report-meta-label"><?= esc((string) $meta['label']) ?></span>
                                <span class="report-meta-val"><?= esc((string) $meta['value']) ?></span>
                            </td>
                        <?php endforeach; ?>
                    </tr>
                </table>
            <?php endif; ?>
        <?php elseif ($odooLayout === 'dual'): ?>
            <table class="report-mid-split report-mid-dual">
                <tr>
                    <td class="report-mid-col-left" style="width:55%; padding-right:18px;">
                        <h1 class="aza-doc-heading report-mid-dual-heading"><?= esc($docHeading) ?></h1>
                        <div class="report-mid-dual-accent"></div>
                        <?php if ($partyInfo !== ''): ?>
                            <div class="report-mid-dual-party">
                                <div class="report-address-label"><?= esc($partyLabel) ?></div>
                                <?php if ($partyName !== ''): ?>
                                    <div class="report-mid-party-strong"><?= esc($partyName) ?></div>
                                <?php endif; ?>
                                <?php if ($partyDetails !== []): ?>
                                    <div class="report-mid-party-sub"><?= nl2br(esc(implode("\n", $partyDetails))) ?></div>
                                <?php endif; ?>
                            </div>
                        <?php endif; ?>
                    </td>
                    <td class="report-mid-col-right" style="width:45%;">
                        <div class="report-mid-dual-panel">
                            <div class="report-address-label">Document Details</div>
                            <table class="report-mid-kv-table report-mid-kv-table--left">
                                <?php foreach (array_slice($metaRows, 0, 5) as $meta): ?>
                                    <tr>
                                        <th><?= esc((string) $meta['label']) ?></th>
                                        <td><?= esc((string) $meta['value']) ?></td>
                                    </tr>
                                <?php endforeach; ?>
                                <?php if ($currencyCode !== '' && ! $isDelivery): ?>
                                    <tr>
                                        <th>Currency</th>
                                        <td><?= esc($currencyCode) ?></td>
                                    </tr>
                                <?php endif; ?>
                            </table>
                        </div>
                    </td>
                </tr>
            </table>
        <?php elseif ($odooLayout === 'lines'): ?>
            <div class="report-mid-lines-title">
                <h1 class="aza-doc-heading"><?= esc($docHeading) ?></h1>
            </div>
            <table class="report-mid-lines-grid">
                <tr>
                    <td class="report-mid-lines-cell" style="width:54%;">
                        <?php if ($partyInfo !== ''): ?>
                            <div class="report-address-label"><?= esc($partyLabel) ?></div>
                            <?php if ($partyName !== ''): ?>
                                <div class="report-mid-party-strong"><?= esc($partyName) ?></div>
                            <?php endif; ?>
                            <?php if ($partyDetails !== []): ?>
                                <div class="report-mid-party-sub"><?= nl2br(esc(implode("\n", $partyDetails))) ?></div>
                            <?php endif; ?>
                        <?php endif; ?>
                    </td>
                    <td class="report-mid-lines-cell report-mid-lines-cell--meta" style="width:46%;">
                        <div class="report-address-label">Reference &amp; Schedule</div>
                        <table class="report-mid-kv-table report-mid-kv-table--left">
                            <?php foreach (array_slice($metaRows, 0, 5) as $meta): ?>
                                <tr>
                                    <th><?= esc((string) $meta['label']) ?></th>
                                    <td><?= esc((string) $meta['value']) ?></td>
                                </tr>
                            <?php endforeach; ?>
                            <?php if ($currencyCode !== '' && ! $isDelivery): ?>
                                <tr>
                                    <th>Currency</th>
                                    <td><?= esc($currencyCode) ?></td>
                                </tr>
                            <?php endif; ?>
                        </table>
                    </td>
                </tr>
            </table>
        <?php elseif ($odooLayout === 'compact'): ?>
            <table class="report-mid-compact-bar">
                <tr>
                    <td class="report-mid-compact-title">
                        <h1 class="aza-doc-heading"><?= esc($docHeading) ?></h1>
                    </td>
                    <td class="report-mid-compact-meta">
                        <?php foreach (array_slice($metaRows, 0, 5) as $meta): ?>
                            <span class="report-mid-compact-item">
                                <strong><?= esc((string) $meta['label']) ?>:</strong> <?= esc((string) $meta['value']) ?>
                            </span>
                        <?php endforeach; ?>
                    </td>
                </tr>
            </table>
        <?php else: ?>
            <?php if (! $threeColumn && $partyInfo !== ''): ?>
                <table class="report-address-row">
                    <tr>
                        <td style="width:50%;">&nbsp;</td>
                        <td style="width:50%; text-align:right;">
                            <div class="report-address-label"><?= esc($partyLabel) ?></div>
                            <?php if ($partyName !== ''): ?>
                                <div class="report-mid-party-strong"><?= esc($partyName) ?></div>
                            <?php endif; ?>
                            <?php if ($partyDetails !== []): ?>
                                <div class="report-mid-party-sub"><?= nl2br(esc(implode("\n", $partyDetails))) ?></div>
                            <?php endif; ?>
                        </td>
                    </tr>
                </table>
            <?php endif; ?>

            <h1 class="aza-doc-heading"><?= esc($docHeading) ?></h1>

            <?php if (! empty($metaRows)): ?>
                <table class="report-meta">
                    <tr>
                        <?php foreach (array_slice($metaRows, 0, 5) as $meta): ?>
                            <td>
                                <span class="report-meta-label"><?= esc((string) $meta['label']) ?></span>
                                <span><?= esc((string) $meta['value']) ?></span>
                            </td>
                        <?php endforeach; ?>
                    </tr>
                </table>
            <?php endif; ?>
        <?php endif; ?>

        <div class="aza-doc-table-scroll<?= $isJobarn ? ' report-jobarn-table-wrap' : '' ?>">
            <?php if ($isJobarn && $logo !== ''): ?>
                <img class="report-jobarn-watermark" src="<?= esc($logo, 'attr') ?>" alt="" aria-hidden="true">
            <?php endif; ?>
            <?php require __DIR__ . '/document_lines.php'; ?>
        </div>

        <?php if (! empty($doc['totals'])): ?>
            <table class="report-summary-split report-summary-totals">
                <tr>
                    <td class="report-summary-left">&nbsp;</td>
                    <td class="report-summary-right">
                        <table class="report-totals">
                            <?php foreach ($doc['totals'] as $total): ?>
                                <?php
                                $rowClasses = [];
                                if (! empty($total['is_primary'])) {
                                    $rowClasses[] = 'report-total-primary';
                                }
                                if (! empty($total['is_paid'])) {
                                    $rowClasses[] = 'report-paid-row';
                                }
                                if (! empty($total['emphasis']) || ! empty($total['is_grand'])) {
                                    $rowClasses[] = 'report-grand-total';
                                }
                                ?>
                                <tr<?= $rowClasses !== [] ? ' class="' . esc(implode(' ', $rowClasses), 'attr') . '"' : '' ?>>
                                    <th scope="row"><?= esc((string) $total['label']) ?></th>
                                    <td><?= esc((string) $total['value']) ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </table>
                    </td>
                </tr>
            </table>
        <?php endif; ?>

        <?php $hasRemittance = ! empty($doc['bank_details']) || ($paymentComm !== '' && ! $isDelivery) || ($showQr && $qrImgSrc !== ''); ?>
        <?php if ($hasRemittance): ?>
            <div class="report-remittance-section">
                <?php if ($showQr && $qrImgSrc !== ''): ?>
                    <table class="report-remittance-table">
                        <tr>
                            <td class="report-remittance-main">
                                <?php if (! empty($doc['bank_details'])): ?>
                                    <div class="report-payment-comm">
                                        <strong>Payment Terms / Remittance:</strong><br>
                                        <span style="color:#4b5563;"><?= nl2br(esc((string) $doc['bank_details'])) ?></span>
                                    </div>
                                <?php endif; ?>

                                <?php if ($paymentComm !== '' && ! $isDelivery): ?>
                                    <div class="report-payment-comm">
                                        Payment Communication: <strong><?= esc($paymentComm) ?></strong>
                                    </div>
                                <?php endif; ?>
                            </td>
                            <td class="report-remittance-qr">
                                <div class="report-qr-block">
                                    <img src="<?= esc($qrImgSrc, 'attr') ?>" alt="Document verification QR">
                                    <div class="report-qr-caption">
                                        <strong>Scan to Verify</strong><br>
                                        <?= esc($paymentComm !== '' ? $paymentComm : $docHeading) ?>
                                    </div>
                                </div>
                            </td>
                        </tr>
                    </table>
                <?php else: ?>
                    <?php if (! empty($doc['bank_details'])): ?>
                        <div class="report-payment-comm">
                            <strong>Payment Terms / Remittance:</strong><br>
                            <span style="color:#4b5563;"><?= nl2br(esc((string) $doc['bank_details'])) ?></span>
                        </div>
                    <?php endif; ?>

                    <?php if ($paymentComm !== '' && ! $isDelivery): ?>
                        <div class="report-payment-comm">
                            Payment Communication: <strong><?= esc($paymentComm) ?></strong>
                        </div>
                    <?php endif; ?>
                <?php endif; ?>
            </div>
        <?php endif; ?>

        <?php if ($isDelivery): ?>
            <div class="report-terms">
                <strong>Delivery Acknowledgement</strong>
                <p style="margin:6px 0 4px;">Received by: ____________________ &nbsp; Phone / ID: ____________________</p>
                <p style="margin:4px 0 4px;">Signature: ____________________ &nbsp; Date: ____________________</p>
                <p style="margin:4px 0 0;">Dispatched by: ____________________ &nbsp; Signature: ____________________</p>
            </div>
        <?php endif; ?>

        <?php foreach ($supplementLabels as $key => $label): ?>
            <?php if (! empty($doc[$key])): ?>
                <div class="report-terms">
                    <strong><?= esc($label) ?>:</strong>
                    <?= nl2br(esc((string) $doc[$key])) ?>
                </div>
            <?php endif; ?>
        <?php endforeach; ?>

        <?php if (empty($isPreview) || $stamp !== ''): ?>
            <table class="report-auth-stamp">
                <tr>
                    <td class="report-auth-sig-col">
                        <div class="report-auth-sig">
                            <span>Signature</span><span class="report-auth-sig-dots"></span>
                        </div>
                        <?php if ($paymentComm !== '' && ! $isDelivery): ?>
                            <div class="report-auth-note">Please quote above document number on all documents.</div>
                        <?php endif; ?>
                    </td>
                    <td class="report-auth-stamp-col">
                        <div class="report-auth-stamp-label">Stamp</div>
                        <?php if ($stamp !== '' && empty($doc['amount_only'])): ?>
                            <img class="report-stamp" src="<?= esc($stamp, 'attr') ?>" alt="Official stamp">
                        <?php endif; ?>
                    </td>
                </tr>
            </table>
        <?php endif; ?>
    </div>

    <?php if (empty($isPdf)): ?>
        <footer class="report-footer"<?= $footerStyle ?>>
            <span class="report-footer-text"><?= esc($footerText) ?></span>
            <?php if (in_array($odooLayout, ['folder', 'dual', 'lines', 'compact'], true)): ?>
                <span class="report-footer-page">Page 1 / 1</span>
            <?php endif; ?>
        </footer>
    <?php endif; ?>
</article>
