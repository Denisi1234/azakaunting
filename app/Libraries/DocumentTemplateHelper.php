<?php

namespace App\Libraries;

use App\Models\Appconfig;

class DocumentTemplateHelper
{
    public const CONFIG_KEY = 'document_template_family';
    public const DEFAULT_ID = 'classic_ledger';

    public static function families(): array
    {
        // Keep existing IDs so saved company selections carry forward.
        return [
            'classic_ledger'         => ['name' => 'Standard', 'subtitle' => 'Open letterhead and a plain document body.'],
            'trade_dispatch'         => ['name' => 'Boxed', 'subtitle' => 'Framed details and a bordered item grid.'],
            'modern_business'        => ['name' => 'Bold', 'subtitle' => 'A dark letterhead and prominent document title.'],
            'striped'                => ['name' => 'Striped', 'subtitle' => 'Alternating item rows and a shaded reference strip.'],
            'bubble'                 => ['name' => 'Bubble', 'subtitle' => 'Rounded page decoration and a right-aligned title.'],
            'corporate_letterhead'   => ['name' => 'Folder', 'subtitle' => 'A coloured letterhead with a folder-tab title.'],
            'minimal_monochrome'    => ['name' => 'Wave', 'subtitle' => 'Curved decoration on the letterhead and footer.'],
            'center'                => ['name' => 'Center', 'subtitle' => 'Centered branding between the company and recipient addresses.'],
            'dual'                  => ['name' => 'Dual', 'subtitle' => 'Two diagonal accents frame the letterhead.'],
            'lines'                 => ['name' => 'Lines', 'subtitle' => 'Fine curves frame the company details and right-aligned logo.'],
        ];
    }

    public static function isValid(string $templateId): bool
    {
        return array_key_exists($templateId, self::families());
    }

    public static function getSelectedFamily(): string
    {
        $family = model(Appconfig::class)->get_value(self::CONFIG_KEY, self::DEFAULT_ID);

        return self::isValid($family) ? $family : self::DEFAULT_ID;
    }

    public static function layoutClass(?string $family = null): string
    {
        $family ??= self::getSelectedFamily();

        return 'aza-document aza-document--' . (self::isValid($family) ? $family : self::DEFAULT_ID);
    }

    public static function renderStyleTag(bool $printOnly = false): string
    {
        return view('partial/doc_templates/layout_styles', ['printOnly' => $printOnly]);
    }

    public static function footerArtwork(string $family): ?string
    {
        $shape = match ($family) {
            'bubble' => ['0 0 500 228', 'M500 228H0V6.52743C26.3323 2.23278 53.3561 0 80.9008 0C256.522 0 410.969 90.7656 500 228Z'],
            'minimal_monochrome' => ['0 0 1000 180', 'M427.731 19.757C686.904 51.3469 898.971 38.039 1000 27.6922V180H0V8.20934C66.363 -0.991089 198.347 -8.20218 427.731 19.757Z'],
            default => null,
        };
        if ($shape === null) {
            return null;
        }

        [$viewBox, $path] = $shape;
        [, , $width, $height] = explode(' ', $viewBox);

        return 'data:image/svg+xml;base64,' . base64_encode(
            '<svg xmlns="http://www.w3.org/2000/svg" width="' . $width . '" height="' . $height
            . '" viewBox="' . $viewBox . '" preserveAspectRatio="none">'
            . '<path fill="#efedf0" d="' . $path . '"/></svg>'
        );
    }
}
