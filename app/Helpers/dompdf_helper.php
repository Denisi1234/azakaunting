<?php

use Dompdf\Dompdf;

/**
 * PDF helper
 */
function create_pdf(string $html, string $filename = '', string $paper = 'A4', string $orientation = 'portrait'): string
{
    // Security: Disable PHP execution in PDFs to prevent RCE attacks
    // Security: Disable remote file access to prevent SSRF attacks
    // Only local files referenced in HTML are allowed
    $dompdf = new Dompdf([
        'isRemoteEnabled' => false,
        'isPhpEnabled'    => false,
    ]);
    $dompdf->setPaper($paper, $orientation);
    $dompdf->loadHtml(str_replace(['\n', '\r'], '', $html));
    $dompdf->render();

    $canvas = $dompdf->getCanvas();
    $font   = $dompdf->getFontMetrics()->getFont('Helvetica', 'normal');
    $size   = 8.5;
    $label  = 'Page {PAGE_NUM} / {PAGE_COUNT}';
    $textW  = $dompdf->getFontMetrics()->getTextWidth('Page 99 / 99', $font, $size);
    $canvas->page_text(
        max(24.0, $canvas->get_width() - $textW - 24.0),
        max(16.0, $canvas->get_height() - 30.0),
        $label,
        $font,
        $size,
        [0.22, 0.25, 0.32],
    );

    if ($filename !== '') {
        $dompdf->stream($filename . '.pdf');
    } else {    // TODO: Not all paths return a value.
        return $dompdf->output();
    }

    return '';
}
