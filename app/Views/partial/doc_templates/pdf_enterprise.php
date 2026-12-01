<?php

use App\Libraries\DocumentTemplateHelper;

$family = $documentFamily ?? DocumentTemplateHelper::getSelectedFamily();
$headerArtwork = match ($family) {
    'minimal_monochrome' => 'wave-header',
    'dual' => 'dual-header',
    'lines' => 'lines-header',
    default => null,
};
$artworkPath = $headerArtwork === null ? null : FCPATH . 'images/document-templates/' . $headerArtwork . '.png';
$artwork = $artworkPath !== null && is_readable($artworkPath) ? file_get_contents($artworkPath) : false;
$artworkSource = $artwork === false ? null : 'data:image/png;base64,' . base64_encode($artwork);
if ($family === 'bubble') {
    $artworkSource = 'data:image/svg+xml;base64,' . base64_encode(
        '<svg xmlns="http://www.w3.org/2000/svg" width="590" height="160" viewBox="0 730 590 160">'
        . '<circle cx="460" cy="460" r="460" fill="#efedf0"/></svg>'
    );
}
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title><?= esc(trim(($doc['title'] ?? 'Document') . ' ' . ($doc['number'] ?? ''))) ?></title>
    <?= DocumentTemplateHelper::renderStyleTag() ?>
    <style>
        @page { size: A4 portrait; margin: 0; }
        html, body { margin: 0; padding: 0; font-family: Helvetica, Arial, sans-serif; }
        .aza-document { display: block !important; width: 100% !important; max-width: none !important; min-height: 0 !important; margin: 0 !important; box-shadow: none !important; font-family: Helvetica, Arial, sans-serif !important; }
        .aza-document h1 { font-family: Helvetica, Arial, sans-serif !important; font-weight: bold !important; }
        .aza-document .report-letterhead { position: relative; overflow: hidden; }
        .aza-document .report-identification { position: relative; z-index: 2; }
        .aza-document .report-content { position: relative; z-index: 2; padding-bottom: 90px; }
        .aza-document--bubble .report-letterhead,
        .aza-document--bubble .report-footer,
        .aza-document--minimal_monochrome .report-letterhead,
        .aza-document--minimal_monochrome .report-footer,
        .aza-document--dual .report-letterhead,
        .aza-document--lines .report-letterhead { background-image: none !important; }
        .report-pdf-header-art { position: absolute; top: 0; right: 0; width: 100%; height: 145px; z-index: 0; }
        .aza-document--bubble .report-pdf-header-art { width: 590px; height: 155px; }
        .aza-document--lines .report-pdf-header-art { width: 46%; height: 135px; }
        .aza-document--dual .report-pdf-header-art { width: 100%; height: 140px; }
        .aza-document .report-footer { position: fixed; left: 0; right: 0; bottom: 0; margin-top: 0; }
        .aza-document--bubble .report-footer { height: 36px; padding: 28px 30px 0; }
        .aza-document--minimal_monochrome .report-footer { height: 35px; padding: 35px 30px 0; }
        .report-footer-text { position: relative; z-index: 2; }
        .report-pdf-footer-art { position: absolute; left: 0; top: 0; width: 100%; height: 70px; z-index: 0; }
        .aza-document--bubble .report-pdf-footer-art { width: 62%; height: 64px; }
        .aza-document--trade_dispatch { padding: 8mm; }
        .aza-document--trade_dispatch .report-footer { left: 8mm; right: 8mm; bottom: 8mm; }
    </style>
</head>
<body>
<?= view('partial/doc_templates/document', [
    'doc' => $doc,
    'documentFamily' => $family,
    'isPdf' => true,
    'headerArtwork' => $artworkSource,
    'footerArtwork' => DocumentTemplateHelper::footerArtwork($family),
], ['saveData' => false]) ?>
</body>
</html>
