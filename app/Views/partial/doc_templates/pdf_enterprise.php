<?php

use App\Libraries\DocumentTemplateHelper;

$docCfg         = DocumentTemplateHelper::getDocumentConfig($docLayoutOverrides ?? []);
$family         = $documentFamily ?? $docCfg['family'];
$tableStyle     = $documentTableStyle ?? $docCfg['table_style'];
$primaryColor   = $docCfg['primary_color'];
$secondaryColor = $docCfg['secondary_color'];
$resolvedHeader = DocumentTemplateHelper::headerArtwork($family, $primaryColor, $secondaryColor);
$resolvedFooter = DocumentTemplateHelper::footerArtwork($family, $primaryColor, $secondaryColor);
$paperSizeCss   = DocumentTemplateHelper::paperFormats()[$docCfg['paper_format']]['css_size'] ?? 'A4 portrait';
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title><?= esc(trim(($doc['title'] ?? 'Document') . ' ' . ($doc['number'] ?? ''))) ?></title>
    <?= DocumentTemplateHelper::renderStyleTag() ?>
    <style>
        @page { size: <?= esc($paperSizeCss) ?>; margin: 0; }
        html, body { margin: 0; padding: 0; font-family: Helvetica, Arial, sans-serif; background: #fff; }
        .aza-document { display: block !important; width: 100% !important; max-width: none !important; min-height: 0 !important; margin: 0 !important; box-shadow: none !important; border: 0 !important; font-family: Helvetica, Arial, sans-serif !important; }
        .aza-document h1, .aza-document .aza-doc-heading { font-family: Helvetica, Arial, sans-serif !important; font-weight: 600 !important; }
        .aza-document .report-letterhead { position: relative; overflow: hidden; background-image: none !important; }
        .aza-document .report-identification { position: relative; z-index: 2; }
        .aza-document .report-content { position: relative; z-index: 2; padding-bottom: 84px; }
        .report-pdf-header-art { position: absolute; top: 0; left: 0; width: 100%; height: 140px; z-index: 0; }
        .aza-document .report-footer { position: fixed; left: 0; right: 0; bottom: 0; margin-top: 0; background-image: none !important; }
        .report-footer-text, .report-footer-page { position: relative; z-index: 2; }
        .report-pdf-footer-art { position: absolute; left: 0; bottom: 0; width: 100%; height: 68px; z-index: 0; }
    </style>
</head>
<body>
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
