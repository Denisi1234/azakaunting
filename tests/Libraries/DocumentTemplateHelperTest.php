<?php

namespace Tests\Libraries;

use App\Libraries\DocumentTemplateHelper;
use CodeIgniter\Test\CIUnitTestCase;

class DocumentTemplateHelperTest extends CIUnitTestCase
{
    public function testRenderStyleTag_EnforcesPrintColorsAndBackgroundLayoutRules(): void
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

    public function testRenderStyleTag_UsesConsistentA4SheetLayoutForScreenAndPrint(): void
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

    public function testRenderStyleTag_AppliesPrintOnlyMediaAttributeWhenRequested(): void
    {
        $css = DocumentTemplateHelper::renderStyleTag(true);

        $this->assertStringContainsString('<style media="print">', $css);
    }
}
