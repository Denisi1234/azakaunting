<?php

namespace Tests\Libraries;

use App\Libraries\AzaIcons;
use CodeIgniter\Test\CIUnitTestCase;

/**
 * @internal
 */
final class AzaIconsTest extends CIUnitTestCase
{
    public function testUiRendersAccessibleOutlineSvgWithCustomSize(): void
    {
        $svg = AzaIcons::ui('search', 20, 'custom-icon');

        $this->assertStringContainsString('<svg', $svg);
        $this->assertStringContainsString('width="20"', $svg);
        $this->assertStringContainsString('height="20"', $svg);
        $this->assertStringContainsString('class="custom-icon"', $svg);
        $this->assertStringContainsString('aria-hidden="true"', $svg);
    }

    public function testUiFallsBackGracefullyOnUnknownIconName(): void
    {
        $svg = AzaIcons::ui('nonexistent-icon');

        $this->assertStringContainsString('<svg', $svg);
        $this->assertStringContainsString('viewBox="0 0 24 24"', $svg);
    }

    public function testAppRendersDistinctLayeredSvgForCoreModules(): void
    {
        $accountingSvg = AzaIcons::app('accounting', 44);
        $inventorySvg  = AzaIcons::app('inventory', 22);

        $this->assertStringContainsString('class="aza-app-svg"', $accountingSvg);
        $this->assertStringContainsString('width="44"', $accountingSvg);
        $this->assertStringContainsString('width="22"', $inventorySvg);
        $this->assertNotSame($accountingSvg, $inventorySvg);
    }
}
