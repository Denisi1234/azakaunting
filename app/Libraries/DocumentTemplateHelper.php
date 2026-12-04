<?php

namespace App\Libraries;

use Config\OSPOS;

class DocumentTemplateHelper
{
    public const CONFIG_KEY              = 'document_template_family';
    public const TABLE_STYLE_KEY         = 'document_table_style';
    public const FONT_KEY                = 'document_font';
    public const PRIMARY_COLOR_KEY       = 'document_primary_color';
    public const SECONDARY_COLOR_KEY     = 'document_secondary_color';
    public const TAGLINE_KEY             = 'document_tagline';
    public const PAPER_FORMAT_KEY        = 'document_paper_format';
    public const FOOTER_KEY              = 'document_footer';
    public const SHOW_QR_KEY             = 'document_show_qr';
    public const DEFAULT_FAMILY          = 'classic_ledger';
    public const DEFAULT_TABLE_STYLE     = 'light';
    public const DEFAULT_FONT            = 'lato';
    public const DEFAULT_PRIMARY_COLOR   = '#529faf';
    public const DEFAULT_SECONDARY_COLOR = '#2dc2d2';
    public const DEFAULT_PAPER_FORMAT    = 'a4';

    /**
     * All supported document layout families (preserving legacy keys while mapping to Odoo 19/20 layouts).
     *
     * @return array<string, array<string, string>>
     */
    public static function families(): array
    {
        return [
            'classic_ledger' => [
                'id'            => 'classic_ledger',
                'odoo_key'      => 'light',
                'name'          => 'Light',
                'subtitle'      => 'Minimalist header with clean whitespace and balanced hierarchy.',
                'description'   => 'Clean logo-left header with customer address block and thin horizontal rules.',
                'default_table' => 'light',
                'sample_title'  => 'Invoice',
                'sample_number' => 'INV/2026/00042',
            ],
            'bubble' => [
                'id'            => 'bubble',
                'odoo_key'      => 'bubble',
                'name'          => 'Bubble',
                'subtitle'      => 'Soft geometric quarter-circle header & footer curve with modern airiness.',
                'description'   => 'Right-aligned logo inside soft tinted bubble accent with matching footer curve.',
                'default_table' => 'bubble',
                'sample_title'  => 'Quotation',
                'sample_number' => 'QTN/2026/00018',
            ],
            'minimal_monochrome' => [
                'id'            => 'minimal_monochrome',
                'odoo_key'      => 'wave',
                'name'          => 'Wave',
                'subtitle'      => 'Flowing full-width wave banner at top and matching footer band.',
                'description'   => 'Full-bleed soft tinted wave header and footer framing company and client blocks.',
                'default_table' => 'boxed',
                'sample_title'  => 'Proforma Invoice',
                'sample_number' => 'INV/2026/00041',
            ],
            'corporate_letterhead' => [
                'id'            => 'corporate_letterhead',
                'odoo_key'      => 'folder',
                'name'          => 'Folder',
                'subtitle'      => 'Stepped architectural folder-tab corner tint with right-aligned heading.',
                'description'   => 'Logo anchored inside stepped corner fold with crisp footer divider and page count.',
                'default_table' => 'striped',
                'sample_title'  => 'Tax Invoice',
                'sample_number' => 'TAX/2026/00105',
            ],
            'center' => [
                'id'            => 'center',
                'odoo_key'      => 'center',
                'name'          => 'Center',
                'subtitle'      => 'Symmetric 3-column header with centered brand mark and shaded band.',
                'description'   => 'Company address left, centered logo mark, customer address right inside soft band.',
                'default_table' => 'bold',
                'sample_title'  => 'Sales Order',
                'sample_number' => 'SO/2026/00084',
            ],
            'dual' => [
                'id'            => 'dual',
                'odoo_key'      => 'dual',
                'name'          => 'Dual',
                'subtitle'      => 'Crisp diagonal chevron bands anchoring header corners and bottom footer.',
                'description'   => 'Modern diagonal accents in primary & secondary brand tones.',
                'default_table' => 'column',
                'sample_title'  => 'Commercial Invoice',
                'sample_number' => 'INV/2026/00043',
            ],
            'lines' => [
                'id'            => 'lines',
                'odoo_key'      => 'lines',
                'name'          => 'Lines',
                'subtitle'      => 'Fine contoured guilloche curves with centered document heading.',
                'description'   => 'Company details left, logo right, subtle contour curves at header and footer.',
                'default_table' => 'compact',
                'sample_title'  => 'Statement',
                'sample_number' => 'STM/2026/00012',
            ],
            'compact' => [
                'id'            => 'compact',
                'odoo_key'      => 'compact',
                'name'          => 'Compact',
                'subtitle'      => 'Unshaded 3-column header strip maximizing vertical room for line items.',
                'description'   => 'Zero header fill, high information density, crisp hairline dividers.',
                'default_table' => 'compact',
                'sample_title'  => 'Delivery Note',
                'sample_number' => 'DN/2026/00029',
            ],
            'trade_dispatch' => [
                'id'            => 'trade_dispatch',
                'odoo_key'      => 'light',
                'name'          => 'Boxed Classic',
                'subtitle'      => 'Structured boxed grids for logistics, warehouse, and dispatch sign-off.',
                'description'   => 'Clean header paired with crisp full-border boxed tables for operations.',
                'default_table' => 'boxed',
                'sample_title'  => 'Delivery Note',
                'sample_number' => 'DN/2026/00031',
            ],
            'modern_business' => [
                'id'            => 'modern_business',
                'odoo_key'      => 'light',
                'name'          => 'Bold Classic',
                'subtitle'      => 'Clean letterhead paired with strong horizontal rules and clear hierarchy.',
                'description'   => 'Minimal header paired with high-contrast bold horizontal line borders.',
                'default_table' => 'bold',
                'sample_title'  => 'Invoice',
                'sample_number' => 'INV/2026/00045',
            ],
            'striped' => [
                'id'            => 'striped',
                'odoo_key'      => 'light',
                'name'          => 'Striped Classic',
                'subtitle'      => 'Soft alternating row tinting for effortless long-list price legibility.',
                'description'   => 'Minimal header paired with alternating tinted line items and totals.',
                'default_table' => 'striped',
                'sample_title'  => 'Quotation',
                'sample_number' => 'QTN/2026/00022',
            ],
            'jobarn' => [
                'id'            => 'jobarn',
                'odoo_key'      => 'jobarn',
                'name'          => 'Jobarn Style',
                'subtitle'      => 'Clean corporate header with logo, company details, and right-aligned document title.',
                'description'   => 'Structured business form with Bill To block, right-aligned dates, and bordered line-item table.',
                'default_table' => 'boxed',
                'sample_title'  => 'Quotation',
                'sample_number' => 'PROF-0374',
            ],
        ];
    }

    /**
     * Seven independent Odoo 19/20 table formatting styles.
     *
     * @return array<string, array<string, string>>
     */
    public static function tableStyles(): array
    {
        return [
            'light'   => ['id' => 'light', 'name' => 'Light', 'description' => 'Thin hairline rules, open breathing room, clean totals dividers.'],
            'boxed'   => ['id' => 'boxed', 'name' => 'Boxed', 'description' => 'Full rectangular outer frame & vertical borders with solid primary Total row.'],
            'bold'    => ['id' => 'bold', 'name' => 'Bold', 'description' => 'Strong 2px horizontal header & summary borders across every row.'],
            'striped' => ['id' => 'striped', 'name' => 'Striped', 'description' => 'Colored column header with soft alternating tinted zebra rows.'],
            'bubble'  => ['id' => 'bubble', 'name' => 'Bubble', 'description' => 'Rounded pill table header bar & matching soft tinted totals capsule.'],
            'column'  => ['id' => 'column', 'name' => 'Column', 'description' => 'Secondary-accent full header bar with clean column alignment.'],
            'compact' => ['id' => 'compact', 'name' => 'Compact', 'description' => 'Condensed vertical spacing with fine 1px row hairlines.'],
        ];
    }

    /**
     * Typography choices matching Odoo Document Layout.
     *
     * @return array<string, array<string, string>>
     */
    public static function fonts(): array
    {
        return [
            'lato'       => ['id' => 'lato', 'name' => 'Lato', 'stack' => "'Lato', 'Helvetica Neue', Arial, sans-serif"],
            'roboto'     => ['id' => 'roboto', 'name' => 'Roboto', 'stack' => "'Roboto', 'Helvetica Neue', Arial, sans-serif"],
            'open_sans'  => ['id' => 'open_sans', 'name' => 'Open Sans', 'stack' => "'Open Sans', 'Helvetica Neue', Arial, sans-serif"],
            'montserrat' => ['id' => 'montserrat', 'name' => 'Montserrat', 'stack' => "'Montserrat', 'Helvetica Neue', Arial, sans-serif"],
            'oswald'     => ['id' => 'oswald', 'name' => 'Oswald', 'stack' => "'Oswald', 'Arial Narrow', Arial, sans-serif"],
            'raleway'    => ['id' => 'raleway', 'name' => 'Raleway', 'stack' => "'Raleway', 'Helvetica Neue', Arial, sans-serif"],
            'mono'       => ['id' => 'mono', 'name' => 'Noto Sans Mono', 'stack' => "'Noto Sans Mono', 'DejaVu Sans Mono', monospace"],
            'georgia'    => ['id' => 'georgia', 'name' => 'Classic Serif', 'stack' => "Georgia, 'Times New Roman', serif"],
        ];
    }

    /**
     * @return array<string, array<string, string>>
     */
    public static function paperFormats(): array
    {
        return [
            'a4'     => ['id' => 'a4', 'name' => 'A4 (210 × 297 mm)', 'css_size' => 'A4 portrait'],
            'letter' => ['id' => 'letter', 'name' => 'US Letter (215.9 × 279.4 mm)', 'css_size' => 'letter portrait'],
        ];
    }

    public static function isValid(string $templateId): bool
    {
        return array_key_exists($templateId, self::families());
    }

    public static function isValidTableStyle(string $style): bool
    {
        return array_key_exists($style, self::tableStyles());
    }

    public static function isValidFont(string $font): bool
    {
        return array_key_exists($font, self::fonts());
    }

    public static function isValidPaperFormat(string $paper): bool
    {
        return array_key_exists($paper, self::paperFormats());
    }

    public static function getSelectedFamily(): string
    {
        $configured = config(OSPOS::class)->settings[self::CONFIG_KEY] ?? self::DEFAULT_FAMILY;

        return is_string($configured) && self::isValid($configured) ? $configured : self::DEFAULT_FAMILY;
    }

    public static function getSelectedTableStyle(?string $family = null): string
    {
        $settings   = config(OSPOS::class)->settings ?? [];
        $configured = $settings[self::TABLE_STYLE_KEY] ?? '';
        if (is_string($configured) && self::isValidTableStyle($configured)) {
            return $configured;
        }

        $resolvedFamily = $family ?? self::getSelectedFamily();
        $meta           = self::families()[$resolvedFamily] ?? null;
        if (is_array($meta) && isset($meta['default_table']) && self::isValidTableStyle($meta['default_table'])) {
            return $meta['default_table'];
        }

        return self::DEFAULT_TABLE_STYLE;
    }

    public static function getSelectedFont(): string
    {
        $configured = config(OSPOS::class)->settings[self::FONT_KEY] ?? self::DEFAULT_FONT;

        return is_string($configured) && self::isValidFont($configured) ? $configured : self::DEFAULT_FONT;
    }

    public static function getSelectedPaperFormat(): string
    {
        $configured = config(OSPOS::class)->settings[self::PAPER_FORMAT_KEY] ?? self::DEFAULT_PAPER_FORMAT;

        return is_string($configured) && self::isValidPaperFormat($configured) ? $configured : self::DEFAULT_PAPER_FORMAT;
    }

    public static function sanitizeHexColor(?string $value, string $fallback): string
    {
        $clean = strtoupper(trim((string) $value));
        if (preg_match('/^#[0-9A-F]{6}$/', $clean) === 1) {
            return strtolower($clean);
        }

        return strtolower($fallback);
    }

    /**
     * @return array{0: int, 1: int, 2: int}
     */
    public static function hexToRgb(string $hex): array
    {
        $clean = ltrim(self::sanitizeHexColor($hex, self::DEFAULT_PRIMARY_COLOR), '#');

        return [
            hexdec(substr($clean, 0, 2)),
            hexdec(substr($clean, 2, 2)),
            hexdec(substr($clean, 4, 2)),
        ];
    }

    /**
     * Resolve effective document layout preferences with optional per-render overrides.
     *
     * @param array<string, mixed> $overrides
     *
     * @return array<string, mixed>
     */
    public static function getDocumentConfig(array $overrides = []): array
    {
        $settings = config(OSPOS::class)->settings ?? [];
        $family   = isset($overrides['family']) && is_string($overrides['family']) && self::isValid($overrides['family'])
            ? $overrides['family']
            : self::getSelectedFamily();

        $tableStyle = isset($overrides['table_style']) && is_string($overrides['table_style']) && self::isValidTableStyle($overrides['table_style'])
            ? $overrides['table_style']
            : self::getSelectedTableStyle($family);

        $font = isset($overrides['font']) && is_string($overrides['font']) && self::isValidFont($overrides['font'])
            ? $overrides['font']
            : (is_string($settings[self::FONT_KEY] ?? null) && self::isValidFont($settings[self::FONT_KEY]) ? $settings[self::FONT_KEY] : self::DEFAULT_FONT);

        $paper = isset($overrides['paper_format']) && is_string($overrides['paper_format']) && self::isValidPaperFormat($overrides['paper_format'])
            ? $overrides['paper_format']
            : self::getSelectedPaperFormat();

        $primary   = self::sanitizeHexColor((string) ($overrides['primary_color'] ?? ($settings[self::PRIMARY_COLOR_KEY] ?? '')), self::DEFAULT_PRIMARY_COLOR);
        $secondary = self::sanitizeHexColor((string) ($overrides['secondary_color'] ?? ($settings[self::SECONDARY_COLOR_KEY] ?? '')), self::DEFAULT_SECONDARY_COLOR);
        $tagline   = trim((string) ($overrides['tagline'] ?? ($settings[self::TAGLINE_KEY] ?? '')));
        $footer    = trim((string) ($overrides['footer'] ?? ($settings[self::FOOTER_KEY] ?? '')));
        $showQr    = ! empty($overrides['show_qr'] ?? ($settings[self::SHOW_QR_KEY] ?? false));

        $familyMeta = self::families()[$family] ?? self::families()[self::DEFAULT_FAMILY];
        $fontMeta   = self::fonts()[$font] ?? self::fonts()[self::DEFAULT_FONT];

        return [
            'family'          => $family,
            'family_name'     => $familyMeta['name'] ?? 'Light',
            'odoo_layout'     => $familyMeta['odoo_key'] ?? 'light',
            'table_style'     => $tableStyle,
            'font'            => $font,
            'font_name'       => $fontMeta['name'] ?? 'Lato',
            'font_stack'      => $fontMeta['stack'] ?? "'Lato', sans-serif",
            'primary_color'   => $primary,
            'secondary_color' => $secondary,
            'primary_rgb'     => implode(', ', self::hexToRgb($primary)),
            'secondary_rgb'   => implode(', ', self::hexToRgb($secondary)),
            'tagline'         => $tagline,
            'footer'          => $footer,
            'paper_format'    => $paper,
            'show_qr'         => $showQr,
        ];
    }

    public static function layoutClass(?string $family = null): string
    {
        $resolved = $family !== null && self::isValid($family) ? $family : self::getSelectedFamily();

        return 'aza-document--' . $resolved;
    }

    public static function documentClasses(?string $family = null, ?string $tableStyle = null): string
    {
        $cfg        = self::getDocumentConfig(['family' => $family, 'table_style' => $tableStyle]);
        $familyKey  = $cfg['family'];
        $odooLayout = $cfg['odoo_layout'];
        $tableKey   = $cfg['table_style'];

        return 'aza-document--' . $familyKey . ' aza-doc-layout-' . $odooLayout . ' aza-doc-table-' . $tableKey;
    }

    public static function renderStyleTag(bool $printOnly = false): string
    {
        $mediaAttr = $printOnly ? ' media="print"' : '';
        $css       = view('partial/doc_templates/layout_styles', [], ['debug' => false, 'saveData' => false]);
        $css       = trim((string) preg_replace('/<!--.*?-->/s', '', $css));

        return "<style{$mediaAttr}>\n{$css}\n</style>";
    }

    public static function headerArtwork(?string $family = null, ?string $primaryColor = null, ?string $secondaryColor = null): ?string
    {
        $resolved = $family !== null && self::isValid($family) ? $family : self::getSelectedFamily();
        $odooKey  = self::families()[$resolved]['odoo_key'] ?? $resolved;
        $primary  = self::sanitizeHexColor($primaryColor ?? (config(OSPOS::class)->settings[self::PRIMARY_COLOR_KEY] ?? null), self::DEFAULT_PRIMARY_COLOR);
        $second   = self::sanitizeHexColor($secondaryColor ?? (config(OSPOS::class)->settings[self::SECONDARY_COLOR_KEY] ?? null), self::DEFAULT_SECONDARY_COLOR);

        $svg = match ($odooKey) {
            'bubble' => '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 800 180" preserveAspectRatio="none">'
                . '<circle cx="670" cy="-95" r="245" fill="' . $primary . '" fill-opacity="0.11"/>'
                . '<circle cx="760" cy="40" r="110" fill="' . $second . '" fill-opacity="0.09"/>'
                . '</svg>',
            'wave' => '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 800 170" preserveAspectRatio="none">'
                . '<path d="M0,0 L800,0 L800,122 C630,170 430,85 215,126 C110,145 45,138 0,124 Z" fill="' . $primary . '" fill-opacity="0.11"/>'
                . '<path d="M0,0 L800,0 L800,98 C620,140 430,72 215,112 C110,130 45,122 0,110 Z" fill="' . $second . '" fill-opacity="0.07"/>'
                . '</svg>',
            'folder' => '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 800 155" preserveAspectRatio="none">'
                . '<polygon points="0,0 800,0 800,48 390,48 345,135 0,135" fill="' . $primary . '" fill-opacity="0.11"/>'
                . '</svg>',
            'center' => '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 800 140" preserveAspectRatio="none">'
                . '<rect x="0" y="0" width="800" height="140" fill="' . $primary . '" fill-opacity="0.08"/>'
                . '</svg>',
            'dual' => '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 800 145" preserveAspectRatio="none">'
                . '<polygon points="0,0 530,0 265,68 0,98" fill="' . $primary . '" fill-opacity="0.14"/>'
                . '<polygon points="290,0 800,0 800,82 520,42" fill="' . $second . '" fill-opacity="0.10"/>'
                . '</svg>',
            'lines' => '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 800 145" preserveAspectRatio="none">'
                . '<path d="M-20,25 C190,115 410,-15 820,80" fill="none" stroke="' . $primary . '" stroke-opacity="0.18" stroke-width="1.4"/>'
                . '<path d="M-20,48 C210,132 420,5 820,98" fill="none" stroke="' . $second . '" stroke-opacity="0.18" stroke-width="1.1"/>'
                . '<path d="M-20,70 C230,148 440,26 820,114" fill="none" stroke="' . $primary . '" stroke-opacity="0.14" stroke-width="1"/>'
                . '<path d="M-20,92 C250,164 460,48 820,128" fill="none" stroke="' . $second . '" stroke-opacity="0.12" stroke-width="0.9"/>'
                . '</svg>',
            default => null,
        };

        return $svg === null ? null : 'data:image/svg+xml;base64,' . base64_encode($svg);
    }

    public static function footerArtwork(string $family, ?string $primaryColor = null, ?string $secondaryColor = null): ?string
    {
        $resolved = self::isValid($family) ? $family : self::getSelectedFamily();
        $odooKey  = self::families()[$resolved]['odoo_key'] ?? $resolved;
        $primary  = self::sanitizeHexColor($primaryColor ?? (config(OSPOS::class)->settings[self::PRIMARY_COLOR_KEY] ?? null), self::DEFAULT_PRIMARY_COLOR);
        $second   = self::sanitizeHexColor($secondaryColor ?? (config(OSPOS::class)->settings[self::SECONDARY_COLOR_KEY] ?? null), self::DEFAULT_SECONDARY_COLOR);

        $svg = match ($odooKey) {
            'bubble' => '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 800 110" preserveAspectRatio="none">'
                . '<circle cx="95" cy="145" r="145" fill="' . $primary . '" fill-opacity="0.12"/>'
                . '</svg>',
            'wave' => '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 800 95" preserveAspectRatio="none">'
                . '<path d="M0,44 C200,4 460,82 800,18 L800,95 L0,95 Z" fill="' . $primary . '" fill-opacity="0.11"/>'
                . '</svg>',
            'dual' => '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 800 80" preserveAspectRatio="none">'
                . '<polygon points="0,80 350,80 0,38" fill="' . $second . '" fill-opacity="0.12"/>'
                . '<polygon points="330,80 800,80 800,12" fill="' . $primary . '" fill-opacity="0.13"/>'
                . '</svg>',
            'lines' => '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 800 85" preserveAspectRatio="none">'
                . '<path d="M-20,62 C210,12 480,74 820,18" fill="none" stroke="' . $primary . '" stroke-opacity="0.18" stroke-width="1.2"/>'
                . '<path d="M-20,76 C220,26 490,88 820,34" fill="none" stroke="' . $second . '" stroke-opacity="0.16" stroke-width="1"/>'
                . '</svg>',
            default => null,
        };

        return $svg === null ? null : 'data:image/svg+xml;base64,' . base64_encode($svg);
    }

    /**
     * Generates a clean deterministic geometric QR badge SVG data URI for document verification.
     */
    public static function buildQrSvgDataUri(string $payload): string
    {
        $hash  = md5($payload);
        $cells = [];
        $size  = 11;
        $step  = 4;
        $rects = '';

        // Fixed finder corners (3x3 outer modules)
        $drawFinder = static function (int $ox, int $oy) use ($step): string {
            $x = $ox * $step;
            $y = $oy * $step;

            return '<rect x="' . $x . '" y="' . $y . '" width="' . ($step * 3) . '" height="' . ($step * 3) . '" fill="#111827"/>'
                . '<rect x="' . ($x + 2) . '" y="' . ($y + 2) . '" width="' . ($step * 3 - 4) . '" height="' . ($step * 3 - 4) . '" fill="#ffffff"/>'
                . '<rect x="' . ($x + 4) . '" y="' . ($y + 4) . '" width="' . ($step * 3 - 8) . '" height="' . ($step * 3 - 8) . '" fill="#111827"/>';
        };

        $rects .= $drawFinder(0, 0);
        $rects .= $drawFinder($size - 3, 0);
        $rects .= $drawFinder(0, $size - 3);

        for ($r = 0; $r < $size; $r++) {
            for ($c = 0; $c < $size; $c++) {
                $inTopLeft    = $r < 4 && $c < 4;
                $inTopRight   = $r < 4 && $c >= $size - 4;
                $inBottomLeft = $r >= $size - 4 && $c < 4;
                if ($inTopLeft || $inTopRight || $inBottomLeft) {
                    continue;
                }
                $idx = ($r * $size + $c) % 32;
                if (hexdec($hash[$idx]) >= 7) {
                    $cells[] = '<rect x="' . ($c * $step) . '" y="' . ($r * $step) . '" width="' . ($step - 0.5) . '" height="' . ($step - 0.5) . '" fill="#111827"/>';
                }
            }
        }

        $totalPx = $size * $step;
        $svg     = '<svg xmlns="http://www.w3.org/2000/svg" width="56" height="56" viewBox="0 0 ' . $totalPx . ' ' . $totalPx . '">'
            . '<rect width="' . $totalPx . '" height="' . $totalPx . '" fill="#ffffff"/>'
            . $rects . implode('', $cells)
            . '</svg>';

        return 'data:image/svg+xml;base64,' . base64_encode($svg);
    }
}
