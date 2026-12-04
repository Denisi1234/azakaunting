<?php

use App\Libraries\DocumentTemplateHelper;
use Config\OSPOS;

$docCfg         = DocumentTemplateHelper::getDocumentConfig($docLayoutOverrides ?? []);
$family         = $documentFamily ?? $docCfg['family'];
$tableStyle     = $documentTableStyle ?? $docCfg['table_style'];
$primaryColor   = $docCfg['primary_color'];
$secondaryColor = $docCfg['secondary_color'];
$primaryRgb     = $docCfg['primary_rgb'];
$secondaryRgb   = $docCfg['secondary_rgb'];
$resolvedHeader = DocumentTemplateHelper::headerArtwork($family, $primaryColor, $secondaryColor);
$resolvedFooter = DocumentTemplateHelper::footerArtwork($family, $primaryColor, $secondaryColor);
$paperSizeCss   = DocumentTemplateHelper::paperFormats()[$docCfg['paper_format']]['css_size'] ?? 'A4 portrait';
$styleTag       = (string) preg_replace('/@page[^{]*\{[^}]*\}/', '', DocumentTemplateHelper::renderStyleTag());
$styleTag       = strtr($styleTag, [
    'var(--doc-primary)'            => $primaryColor,
    'var(--doc-secondary)'          => $secondaryColor,
    'var(--doc-primary-soft)'       => 'rgba(' . $primaryRgb . ', 0.09)',
    'var(--doc-primary-tint)'       => 'rgba(' . $primaryRgb . ', 0.045)',
    'var(--doc-secondary-soft)'     => 'rgba(' . $secondaryRgb . ', 0.12)',
    'var(--doc-ink)'                => '#111827',
    'var(--doc-muted)'              => '#6b7280',
    'var(--doc-border)'             => '#d1d5db',
    'var(--doc-border-soft)'        => '#e5e7eb',
    'var(--doc-font)'               => 'Helvetica, Arial, sans-serif',
    'var(--aza-border, #e5e7eb)'    => '#e5e7eb',
    'var(--aza-ink, #111827)'       => '#111827',
    'var(--aza-ink-muted, #6b7280)' => '#6b7280',
]);

$settings       = is_object(config(OSPOS::class)) ? config(OSPOS::class)->settings : [];
$companyName    = trim((string) ($doc['company_name'] ?? ($settings['company'] ?? 'Company')));
$companyPhone   = trim((string) ($doc['company_phone'] ?? ($settings['phone'] ?? '')));
$companyEmail   = trim((string) ($doc['company_email'] ?? ($settings['email'] ?? '')));
$companyWebsite = trim((string) ($doc['company_website'] ?? ($settings['website'] ?? '')));
$companyReg     = trim((string) ($doc['company_reg_no'] ?? ($settings['account_number'] ?? '')));
$tin            = trim((string) ($doc['company_tax_id'] ?? ($settings['tax_id'] ?? '')));
$tinDisplay     = $tin !== '' ? (str_starts_with(strtoupper($tin), 'TIN') ? $tin : ('TIN: ' . $tin)) : '';
$footerCustom   = trim((string) ($doc['footer'] ?? $docCfg['footer'] ?? ''));
$footerParts    = array_filter([
    $footerCustom !== '' ? $footerCustom : implode(' | ', array_filter([$companyPhone, $companyEmail, $companyWebsite])),
    $tinDisplay,
    $companyReg !== '' ? 'Reg: ' . $companyReg : '',
]);
$pdfFooterText = $footerParts !== [] ? implode(' | ', $footerParts) : $companyName;
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title><?= esc(trim(($doc['title'] ?? 'Document') . ' ' . ($doc['number'] ?? ''))) ?></title>
    <?= $styleTag ?>
    <style>
        @page { size: <?= esc($paperSizeCss) ?>; margin: 14mm 0 22mm 0; }
        html { margin: 0 !important; padding: 0 !important; }
        body { margin: 14mm 0 22mm 0 !important; padding: 0 !important; font-family: Helvetica, Arial, sans-serif; background: #fff; }
        .aza-document { display: block !important; width: 100% !important; max-width: none !important; min-height: 0 !important; margin: 0 !important; box-shadow: none !important; border: 0 !important; font-family: Helvetica, Arial, sans-serif !important; overflow: visible !important; }
        .aza-document h1, .aza-document .aza-doc-heading { font-family: Helvetica, Arial, sans-serif !important; font-weight: 700 !important; font-size: 21px !important; }
        .aza-document .report-letterhead { position: relative; margin-top: -14mm !important; padding: 24px 32px 26px !important; overflow: hidden; background-image: none !important; }
        .aza-document .report-identification { position: relative; z-index: 2; }
        .aza-document .report-content { position: relative; z-index: 2; padding: 10px 32px 12px !important; }
        .aza-document .report-summary-split,
        .aza-document .report-mid-split,
        .aza-document .report-mid-jobarn,
        .aza-document .report-mid-lines-grid,
        .aza-document .report-mid-compact-bar,
        .aza-document .report-remittance-table { display: table !important; width: 100% !important; }
        .aza-document .report-summary-split > tbody,
        .aza-document .report-mid-split > tbody,
        .aza-document .report-mid-jobarn > tbody,
        .aza-document .report-mid-lines-grid > tbody,
        .aza-document .report-mid-compact-bar > tbody,
        .aza-document .report-remittance-table > tbody { display: table-row-group !important; }
        .aza-document .report-summary-split > tbody > tr,
        .aza-document .report-mid-split > tbody > tr,
        .aza-document .report-mid-jobarn > tbody > tr,
        .aza-document .report-mid-lines-grid > tbody > tr,
        .aza-document .report-mid-compact-bar > tbody > tr,
        .aza-document .report-remittance-table > tbody > tr { display: table-row !important; }
        .aza-document .report-summary-left,
        .aza-document .report-summary-right,
        .aza-document .report-mid-col-left,
        .aza-document .report-mid-col-right,
        .aza-document .report-mid-jobarn-left,
        .aza-document .report-mid-jobarn-right,
        .aza-document .report-mid-lines-cell,
        .aza-document .report-mid-compact-title,
        .aza-document .report-mid-compact-meta,
        .aza-document .report-remittance-main,
        .aza-document .report-remittance-qr { display: table-cell !important; margin-top: 0 !important; }
        .aza-document .report-summary-totals .report-summary-left { display: table-cell !important; width: 58% !important; padding-right: 18px !important; }
        .aza-document .report-summary-right { width: 42% !important; }
        .aza-document .report-mid-col-right,
        .aza-document .report-mid-jobarn-right,
        .aza-document .report-mid-compact-meta,
        .aza-document .report-remittance-qr { text-align: right !important; }
        .aza-document .report-remittance-qr { width: 1% !important; padding-left: 16px !important; }
        .aza-document .report-lines th, .aza-document .report-lines td { padding: 7px 8px !important; font-size: 11.5px !important; }
        .aza-document .report-lines th.num, .aza-document .report-lines td.num { padding: 7px 8px !important; font-size: 11.5px !important; }
        .aza-document .report-item-name { font-size: 11.5px !important; }
        .aza-document .report-item-desc, .aza-document .report-line-desc { font-size: 10.5px !important; }
        .report-pdf-header-art { position: absolute; top: 0; left: 0; width: 100%; height: 130px; z-index: 0; }
        .aza-pdf-running-footer {
            position: fixed;
            left: 0;
            right: 0;
            bottom: 0;
            height: 22mm;
            overflow: hidden;
        }
        .aza-pdf-running-footer .report-pdf-footer-art {
            position: absolute;
            left: 0;
            bottom: 0;
            width: 100%;
            height: 22mm;
            z-index: 0;
        }
        .aza-pdf-running-footer-inner {
            position: relative;
            z-index: 2;
            padding: 11.5mm 110px 0 32px;
            font-size: 10px;
            line-height: 1.35;
            color: #374151;
            text-align: left;
        }
    </style>
</head>
<body>
<div class="aza-pdf-running-footer">
    <?php if (! empty($resolvedFooter)): ?>
        <img class="report-pdf-footer-art" src="<?= esc($resolvedFooter, 'attr') ?>" alt="">
    <?php endif; ?>
    <div class="aza-pdf-running-footer-inner">
        <span class="report-footer-text"><?= esc($pdfFooterText) ?></span>
    </div>
</div>
<?= view('partial/doc_templates/document', [
    'doc'                => $doc,
    'documentFamily'     => $family,
    'documentTableStyle' => $tableStyle,
    'isPdf'              => true,
    'headerArtwork'      => $resolvedHeader,
    'footerArtwork'      => $resolvedFooter,
], ['saveData' => false]) ?>
</body>
</html>
