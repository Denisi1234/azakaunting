<?php

namespace Tests\Libraries;

use App\Libraries\DocumentTemplateHelper;
use CodeIgniter\Test\CIUnitTestCase;

/**
 * @internal
 */
final class DocumentTemplateHelperTest extends CIUnitTestCase
{
    public function testRenderStyleTagEnforcesPrintColorsAndBackgroundLayoutRules(): void
    {
        $css = DocumentTemplateHelper::renderStyleTag();

        $this->assertStringNotContainsString('<!--', $css);
        $this->assertStringNotContainsString('DEBUG-VIEW', $css);
        $this->assertStringContainsString('print-color-adjust: exact !important;', $css);
        $this->assertStringContainsString('-webkit-print-color-adjust: exact !important;', $css);
        $this->assertStringContainsString('color-adjust: exact !important;', $css);
        $this->assertStringContainsString('.aza-document .report-logo img { max-width: 108px !important; max-height: 68px !important;', $css);
        $this->assertStringContainsString('.aza-document .report-stamp { display: block; margin-left: auto; max-width: 150px !important; max-height: 82px !important;', $css);

        preg_match_all('/background-(?:size|repeat|position):[^;]+;/', $css, $matches);
        $this->assertNotEmpty($matches[0]);

        foreach ($matches[0] as $declaration) {
            $this->assertStringContainsString(
                '!important',
                $declaration,
                'Print stylesheet must mark background layout property !important to override Bootstrap 3 print reset: ' . $declaration,
            );
        }
    }

    public function testRenderStyleTagUsesConsistentA4SheetLayoutForScreenAndPrint(): void
    {
        $css = DocumentTemplateHelper::renderStyleTag();

        $this->assertStringContainsString('width: 210mm;', $css);
        $this->assertStringContainsString('min-height: 297mm;', $css);
        $this->assertStringContainsString('.aza-document--preview {', $css);
        $this->assertStringContainsString('@page { size: A4 portrait; margin: 10mm 0 0 0; }', $css);
        $this->assertStringContainsString('@page :first { size: A4 portrait; margin: 0; }', $css);
        $this->assertStringContainsString('min-height: 100vh !important;', $css);
        $this->assertStringContainsString('height: auto !important;', $css);
        $this->assertStringContainsString('max-height: none !important;', $css);
        $this->assertStringContainsString('overflow: visible !important;', $css);
    }

    public function testRenderStyleTagAppliesPrintOnlyMediaAttributeWhenRequested(): void
    {
        $css = DocumentTemplateHelper::renderStyleTag(true);

        $this->assertStringContainsString('<style media="print">', $css);
    }

    public function testTableStylesAndFontsExposeAllOdooOptions(): void
    {
        $tableStyles = DocumentTemplateHelper::tableStyles();
        $this->assertSame(['light', 'boxed', 'bold', 'striped', 'bubble', 'column', 'compact'], array_keys($tableStyles));

        $fonts = DocumentTemplateHelper::fonts();
        $this->assertArrayHasKey('lato', $fonts);
        $this->assertArrayHasKey('roboto', $fonts);
        $this->assertArrayHasKey('mono', $fonts);
        $this->assertTrue(DocumentTemplateHelper::isValid('compact'));
        $this->assertTrue(DocumentTemplateHelper::isValidTableStyle('bubble'));
        $this->assertFalse(DocumentTemplateHelper::isValidTableStyle('unknown_style'));
    }

    public function testSanitizeHexColorRejectsInvalidHexAndFallsBackSafely(): void
    {
        $this->assertSame('#714b67', DocumentTemplateHelper::sanitizeHexColor('#714B67', '#529faf'));
        $this->assertSame('#529faf', DocumentTemplateHelper::sanitizeHexColor('javascript:alert(1)', '#529faf'));
        $this->assertSame('#529faf', DocumentTemplateHelper::sanitizeHexColor('#123', '#529faf'));
    }

    public function testHeaderAndFooterArtworkTintSvgWithConfiguredColors(): void
    {
        $header = DocumentTemplateHelper::headerArtwork('bubble', '#714b67', '#017e84');
        $footer = DocumentTemplateHelper::footerArtwork('bubble', '#714b67', '#017e84');

        $this->assertNotNull($header);
        $this->assertNotNull($footer);
        $this->assertStringStartsWith('data:image/svg+xml;base64,', $header);
        $this->assertStringContainsString('#714b67', (string) base64_decode(substr($header, strlen('data:image/svg+xml;base64,')), true));
        $this->assertNull(DocumentTemplateHelper::headerArtwork('classic_ledger'));
    }

    public function testBuildQrSvgDataUriProducesValidSvgDataUri(): void
    {
        $qr = DocumentTemplateHelper::buildQrSvgDataUri('INV/2026/00042|2026-12-02|4850000');

        $this->assertStringStartsWith('data:image/svg+xml;base64,', $qr);
        $svg = (string) base64_decode(substr($qr, strlen('data:image/svg+xml;base64,')), true);
        $this->assertStringContainsString('<svg', $svg);
        $this->assertStringContainsString('</svg>', $svg);
    }

    public function testDocumentClassesCombineFamilyLayoutAndTableStyle(): void
    {
        $classes = DocumentTemplateHelper::documentClasses('minimal_monochrome', 'boxed');

        $this->assertStringContainsString('aza-document--minimal_monochrome', $classes);
        $this->assertStringContainsString('aza-doc-layout-wave', $classes);
        $this->assertStringContainsString('aza-doc-table-boxed', $classes);
    }

    public function testRenderStyleTagEnforcesFullA4FlexPrintParity(): void
    {
        $css = DocumentTemplateHelper::renderStyleTag();

        $this->assertStringContainsString('display: flex !important;', $css);
        $this->assertStringContainsString('flex-direction: column !important;', $css);
        $this->assertStringContainsString('width: 210mm !important;', $css);
        $this->assertStringContainsString('.aza-document a[href]::after', $css);
        $this->assertStringContainsString('background-color: var(--doc-primary) !important;', $css);
    }

    public function testDocumentViewKeepsContactDetailsOutOfHeaderLetterhead(): void
    {
        $docSource = file_get_contents(APPPATH . 'Views/partial/doc_templates/document.php');
        $this->assertIsString($docSource);

        $headerStart = strpos($docSource, '<header class="report-letterhead"');
        $headerEnd   = strpos($docSource, '</header>');
        $this->assertNotFalse($headerStart);
        $this->assertNotFalse($headerEnd);

        $headerBlock = substr($docSource, $headerStart, $headerEnd - $headerStart);
        $this->assertStringNotContainsString('$companyContactLine', $headerBlock);
    }

    public function testDocumentClassesExposesJobarnLayoutAndDistinctMiddleSections(): void
    {
        $this->assertTrue(DocumentTemplateHelper::isValid('jobarn'));

        $classes = DocumentTemplateHelper::documentClasses('jobarn', 'boxed');
        $this->assertStringContainsString('aza-document--jobarn', $classes);
        $this->assertStringContainsString('aza-doc-layout-jobarn', $classes);
        $this->assertStringContainsString('aza-doc-table-boxed', $classes);

        $sampleDoc = [
            'title'           => 'Quotation',
            'number'          => 'PROF-0374',
            'date'            => '02-Dec-2026',
            'date_label'      => 'Invoice Date',
            'due_label'       => 'Due Date',
            'valid_until'     => '02-Dec-2026',
            'currency_code'   => 'TZS',
            'payment_terms'   => 'Due Upon Receipt',
            'company_name'    => 'Jobarn General Trading Company',
            'company_address' => "P.O Box\nSurvey, Mliman City\nDar es Salaam",
            'party_label'     => 'CUSTOMER',
            'party_info'      => "ORBIT SECURITY COMPANY LIMITED\nP.O Box 70254\nDar Es Salaam",
            'show_prices'     => true,
            'show_tax'        => true,
            'items'           => [
                [
                    'name'        => 'LOGITECH HEADSET',
                    'description' => 'H390 USB-A Computer Headset',
                    'qty'         => '15',
                    'price'       => '150,000.00',
                    'tax'         => '18% VAT',
                    'total'       => '2,250,000.00',
                ],
            ],
            'totals' => [
                ['label' => 'Total', 'value' => 'TZS 2,250,000.00', 'is_grand' => true],
            ],
        ];

        $expectedMarkers = [
            'classic_ledger'       => 'report-lines--light',
            'bubble'               => 'report-lines--bubble',
            'minimal_monochrome'   => 'report-lines--wave',
            'corporate_letterhead' => 'report-lines--folder',
            'center'               => 'report-lines--center',
            'dual'                 => 'report-lines--dual',
            'lines'                => 'report-lines--lines',
            'compact'              => 'report-lines--compact',
            'jobarn'               => 'report-lines--jobarn',
        ];

        foreach ($expectedMarkers as $family => $marker) {
            $html = view('partial/doc_templates/document', [
                'doc'               => $sampleDoc,
                'documentFamily'    => $family,
                'isTemplatePreview' => true,
            ], ['saveData' => false]);

            $this->assertStringContainsString($marker, $html, "Layout '{$family}' should render distinct middle section marker '{$marker}'.");

            if ($family === 'jobarn') {
                $this->assertStringContainsString('Ref No.: PROF-0374', $html);
                $this->assertStringContainsString('Bill To:', $html);
                $this->assertStringContainsString('Currency: TZS', $html);
                $this->assertStringContainsString('Payment Terms: Due Upon Receipt', $html);
                $this->assertStringContainsString('report-lines--jobarn', $html);
                $this->assertStringContainsString('Amount Net Tax', $html);
            }
        }

        $nonPreviewHtml = view('partial/doc_templates/document', [
            'doc' => $sampleDoc + [
                'signatures' => [
                    ['role' => 'Authorized Signatory', 'name' => 'Staff', 'caption' => 'For & On Behalf of Company (Stamp)'],
                    ['role' => 'Customer Acknowledgement', 'name' => '', 'caption' => 'Name, Signature & Date'],
                ],
            ],
            'documentFamily'    => 'jobarn',
            'isTemplatePreview' => false,
        ], ['saveData' => false]);

        $this->assertStringContainsString('report-auth-stamp', $nonPreviewHtml);
        $this->assertStringContainsString('Signature', $nonPreviewHtml);
        $this->assertStringContainsString('Stamp', $nonPreviewHtml);
        $this->assertStringNotContainsString('Authorized Signatory', $nonPreviewHtml);
        $this->assertStringNotContainsString('Customer Acknowledgement', $nonPreviewHtml);
        $this->assertStringNotContainsString('For &amp; On Behalf of Company (Stamp)', $nonPreviewHtml);
    }

    public function testPdfEnterpriseRendersRepeatingFooterAndContinuationMargins(): void
    {
        $items = [];

        for ($i = 1; $i <= 30; $i++) {
            $items[] = [
                'sku'         => 'SKU-' . $i,
                'name'        => 'Item #' . $i,
                'description' => 'Spec ' . $i,
                'qty'         => '1.00',
                'price'       => '10,000.00',
                'tax'         => '18% VAT',
                'total'       => '10,000.00',
            ];
        }

        $html = view('partial/doc_templates/pdf_enterprise', [
            'documentFamily'     => 'minimal_monochrome',
            'documentTableStyle' => 'light',
            'doc'                => [
                'title'         => 'Invoice',
                'number'        => 'INV/2026/00030',
                'date'          => '04 Dec 2026',
                'company_name'  => 'AZA GROUP LTD',
                'company_phone' => '+255 784 837 946',
                'company_email' => 'billing@azakaunting.com',
                'party_label'   => 'CUSTOMER',
                'party_info'    => 'Kilimanjaro Supplies Ltd',
                'show_prices'   => true,
                'show_tax'      => true,
                'items'         => $items,
                'totals'        => [
                    ['label' => 'Total', 'value' => 'TZS 300,000.00', 'is_grand' => true],
                ],
            ],
        ], ['saveData' => false]);

        $this->assertStringContainsString('margin: 14mm 0 22mm 0;', $html);
        $this->assertStringContainsString('aza-pdf-running-footer', $html);
        $this->assertStringContainsString('report-pdf-footer-art', $html);
        $this->assertStringContainsString('+255 784 837 946 | billing@azakaunting.com', $html);
        $this->assertStringNotContainsString('Page 1 / 1', $html);

        helper('dompdf');
        $pdfBytes = create_pdf($html);
        $this->assertStringStartsWith('%PDF-', $pdfBytes);
        $this->assertGreaterThan(1000, strlen($pdfBytes));
    }
}
