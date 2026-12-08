<?php

namespace Tests\Libraries;

use App\Libraries\DocumentLogo;
use CodeIgniter\Test\CIUnitTestCase;

/**
 * @internal
 */
final class DocumentLogoTest extends CIUnitTestCase
{
    public function testTransparentSourceRejectsMissingFile(): void
    {
        $this->assertNull(DocumentLogo::transparentSource(sys_get_temp_dir() . '/missing_logo_' . uniqid() . '.png'));
    }

    public function testTransparentSourceAcceptsWhiteBackgroundLogoAndCachesResult(): void
    {
        if (! function_exists('imagecreatetruecolor') || ! function_exists('imagepng')) {
            $this->markTestSkipped('GD extension is required.');
        }

        $path = tempnam(sys_get_temp_dir(), 'doclogo_') . '.png';
        $img  = imagecreatetruecolor(12, 12);
        $bg   = imagecolorallocate($img, 255, 255, 255);
        $fg   = imagecolorallocate($img, 20, 40, 120);
        imagefilledrectangle($img, 0, 0, 11, 11, $bg);
        imagefilledrectangle($img, 4, 4, 7, 7, $fg);
        imagepng($img, $path);
        imagedestroy($img);

        try {
            $first  = DocumentLogo::transparentSource($path);
            $second = DocumentLogo::transparentSource($path);

            $this->assertNotNull($first);
            $this->assertStringStartsWith('data:image/png;base64,', $first);
            $this->assertSame($first, $second);
        } finally {
            @unlink($path);
        }
    }
}
