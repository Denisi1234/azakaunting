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

        <?php if ($threeColumn): ?>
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
                        <?php if ($partyInfo !== ''): ?>
                            <div class="report-address-label"><?= esc($partyLabel) ?></div>
                            <div><?= nl2br(esc($partyInfo)) ?></div>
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
                                    <td style="padding-right:14px; vertical-align:middle;">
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

        <?php if ($odooLayout === 'light'): ?>
            <div class="report-header-divider"></div>
        <?php endif; ?>
    </header>

    <div class="report-content">
        <?php if (! $threeColumn && $partyInfo !== ''): ?>
            <table class="report-address-row">
                <tr>
                    <td style="width:50%;">&nbsp;</td>
                    <td style="width:50%; text-align:right;">
                        <div class="report-address-label"><?= esc($partyLabel) ?></div>
                        <div><?= nl2br(esc($partyInfo)) ?></div>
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

        <div class="aza-doc-table-scroll">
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

        <?php if (! empty($doc['signatures']) && is_array($doc['signatures']) && count($doc['signatures']) > 0 && empty($isPreview)): ?>
            <table class="report-signatures">
                <tr>
                    <?php foreach (array_slice($doc['signatures'], 0, 3) as $sig): ?>
                        <td style="width:<?= floor(100 / min(3, count($doc['signatures']))) ?>%;">
                            <div class="report-sig-line"><?= esc((string) ($sig['role'] ?? 'Signature')) ?></div>
                            <?php if (! empty($sig['name'])): ?>
                                <div><?= esc((string) $sig['name']) ?></div>
                            <?php endif; ?>
                            <?php if (! empty($sig['caption'])): ?>
                                <div style="font-size:10px;"><?= esc((string) $sig['caption']) ?></div>
                            <?php endif; ?>
                        </td>
                    <?php endforeach; ?>
                </tr>
            </table>
        <?php endif; ?>

        <?php if ($stamp !== '' && empty($doc['amount_only'])): ?>
            <img class="report-stamp" src="<?= esc($stamp, 'attr') ?>" alt="Official stamp">
        <?php endif; ?>
    </div>

    <footer class="report-footer"<?= $footerStyle ?>>
        <?php if (! empty($resolvedFooter) && ! empty($isPdf)): ?>
            <img class="report-pdf-footer-art" src="<?= esc($resolvedFooter, 'attr') ?>" alt="">
        <?php endif; ?>
        <span class="report-footer-text"><?= esc($footerText) ?></span>
        <?php if (in_array($odooLayout, ['folder', 'dual', 'lines', 'compact'], true)): ?>
            <span class="report-footer-page">Page 1 / 1</span>
        <?php endif; ?>
    </footer>
</article>
