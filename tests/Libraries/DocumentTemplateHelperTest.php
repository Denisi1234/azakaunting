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
}
