<?php

namespace App\Libraries;

use Config\OSPOS;
use Throwable;

class BrandLogo
{
    public const DEFAULT_LOGO_PATH = 'images/aza-app-logo.png';
    public const FAVICON_ICO_PATH  = 'images/favicon.ico';
    public const FAVICON_PNG_PATH  = 'images/favicon-32x32.png';

    public static function defaultUrl(): string
    {
        return base_url(self::DEFAULT_LOGO_PATH);
    }

    public static function url(?array $settings = null): string
    {
        $logoFile = self::resolveUploadedFilename($settings);
        if ($logoFile !== null) {
            return base_url('uploads/' . rawurlencode($logoFile));
        }

        return self::defaultUrl();
    }

    public static function hasCustomLogo(?array $settings = null): bool
    {
        return self::resolveUploadedFilename($settings) !== null;
    }

    private static function resolveUploadedFilename(?array $settings = null): ?string
    {
        if ($settings === null) {
            try {
                $settings = config(OSPOS::class)->settings ?? [];
            } catch (Throwable) {
                $settings = [];
            }
        }

        $raw = trim((string) ($settings['company_logo'] ?? ''));
        if ($raw === '') {
            return null;
        }

        $filename = basename($raw);
        if ($filename === '' || $filename === '.' || $filename === '..') {
            return null;
        }

        if (! is_file(FCPATH . 'uploads/' . $filename)) {
            return null;
        }

        return $filename;
    }
}
