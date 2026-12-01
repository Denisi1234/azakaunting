<?php

namespace Tests\Libraries;

use App\Libraries\BrandLogo;
use CodeIgniter\Test\CIUnitTestCase;

class BrandLogoTest extends CIUnitTestCase
{
    public function testUrl_ReturnsDefaultLogoWhenCompanyLogoUnset(): void
    {
        $url = BrandLogo::url(['company_logo' => '']);

        $this->assertStringEndsWith('images/aza-app-logo.png', $url);
        $this->assertFalse(BrandLogo::hasCustomLogo(['company_logo' => '']));
    }

    public function testUrl_ReturnsDefaultLogoWhenUploadedFileIsMissing(): void
    {
        $url = BrandLogo::url(['company_logo' => 'does_not_exist_12345.png']);

        $this->assertStringEndsWith('images/aza-app-logo.png', $url);
        $this->assertFalse(BrandLogo::hasCustomLogo(['company_logo' => 'does_not_exist_12345.png']));
    }

    public function testUrl_ReturnsUploadedCompanyLogoWhenFileExists(): void
    {
        $uploadsDir = FCPATH . 'uploads';
        if (! is_dir($uploadsDir)) {
            mkdir($uploadsDir, 0777, true);
        }

        $filename = 'brand_logo_test_' . uniqid() . '.png';
        $fullPath = $uploadsDir . DIRECTORY_SEPARATOR . $filename;
        file_put_contents($fullPath, 'png');

        try {
            $url = BrandLogo::url(['company_logo' => $filename]);

            $this->assertStringEndsWith('uploads/' . rawurlencode($filename), $url);
            $this->assertTrue(BrandLogo::hasCustomLogo(['company_logo' => $filename]));
        } finally {
            @unlink($fullPath);
        }
    }
}
