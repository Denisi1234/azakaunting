<?php

declare(strict_types=1);

namespace App\Libraries;

final class AzaIcons
{
    private const UI_PATHS = [
        'menu'          => '<line x1="3" y1="6" x2="21" y2="6"/><line x1="3" y1="12" x2="21" y2="12"/><line x1="3" y1="18" x2="21" y2="18"/>',
        'arrow-left'    => '<line x1="19" y1="12" x2="5" y2="12"/><polyline points="12 19 5 12 12 5"/>',
        'search'        => '<circle cx="11" cy="11" r="7"/><line x1="20" y1="20" x2="16.65" y2="16.65"/>',
        'bell'          => '<path d="M18 8a6 6 0 0 0-12 0c0 7-3 9-3 9h18s-3-2-3-9"/><path d="M13.73 21a2 2 0 0 1-3.46 0"/>',
        'sliders'       => '<line x1="4" y1="21" x2="4" y2="14"/><line x1="4" y1="10" x2="4" y2="3"/><line x1="12" y1="21" x2="12" y2="12"/><line x1="12" y1="8" x2="12" y2="3"/><line x1="20" y1="21" x2="20" y2="16"/><line x1="20" y1="12" x2="20" y2="3"/><line x1="1" y1="14" x2="7" y2="14"/><line x1="9" y1="8" x2="15" y2="8"/><line x1="17" y1="16" x2="23" y2="16"/>',
        'list'          => '<line x1="8" y1="6" x2="21" y2="6"/><line x1="8" y1="12" x2="21" y2="12"/><line x1="8" y1="18" x2="21" y2="18"/><line x1="3" y1="6" x2="3.01" y2="6"/><line x1="3" y1="12" x2="3.01" y2="12"/><line x1="3" y1="18" x2="3.01" y2="18"/>',
        'layout-grid'   => '<rect x="3" y="3" width="7" height="7" rx="1"/><rect x="14" y="3" width="7" height="7" rx="1"/><rect x="14" y="14" width="7" height="7" rx="1"/><rect x="3" y="14" width="7" height="7" rx="1"/>',
        'kanban'        => '<rect x="3" y="4" width="5" height="14" rx="1"/><rect x="10" y="4" width="5" height="9" rx="1"/><rect x="17" y="4" width="4" height="16" rx="1"/>',
        'apps'          => '<rect x="3" y="3" width="4" height="4" rx="1" fill="currentColor" stroke="none"/><rect x="10" y="3" width="4" height="4" rx="1" fill="currentColor" stroke="none"/><rect x="17" y="3" width="4" height="4" rx="1" fill="currentColor" stroke="none"/><rect x="3" y="10" width="4" height="4" rx="1" fill="currentColor" stroke="none"/><rect x="10" y="10" width="4" height="4" rx="1" fill="currentColor" stroke="none"/><rect x="17" y="10" width="4" height="4" rx="1" fill="currentColor" stroke="none"/><rect x="3" y="17" width="4" height="4" rx="1" fill="currentColor" stroke="none"/><rect x="10" y="17" width="4" height="4" rx="1" fill="currentColor" stroke="none"/><rect x="17" y="17" width="4" height="4" rx="1" fill="currentColor" stroke="none"/>',
        'more-vertical' => '<circle cx="12" cy="5" r="1.4" fill="currentColor" stroke="none"/><circle cx="12" cy="12" r="1.4" fill="currentColor" stroke="none"/><circle cx="12" cy="19" r="1.4" fill="currentColor" stroke="none"/>',
        'chevron-left'  => '<polyline points="15 18 9 12 15 6"/>',
        'chevron-right' => '<polyline points="9 18 15 12 9 6"/>',
        'chevron-down'  => '<polyline points="6 9 12 15 18 9"/>',
        'x'             => '<line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/>',
        'plus'          => '<line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/>',
        'check'         => '<polyline points="20 6 9 17 4 12"/>',
        'filter'        => '<polygon points="22 3 2 3 10 12.46 10 19 14 21 14 12.46 22 3"/>',
        'layers'        => '<polygon points="12 2 2 7 12 12 22 7 12 2"/><polyline points="2 17 12 22 22 17"/><polyline points="2 12 12 17 22 12"/>',
        'star'          => '<polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"/>',
        'download'      => '<path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" y1="15" x2="12" y2="3"/>',
        'upload'        => '<path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="17 8 12 3 7 8"/><line x1="12" y1="3" x2="12" y2="15"/>',
        'printer'       => '<polyline points="6 9 6 2 18 2 18 9"/><path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"/><rect x="6" y="14" width="12" height="8"/>',
        'lock'          => '<rect x="3" y="11" width="18" height="11" rx="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/>',
        'trash'         => '<polyline points="3 6 5 6 21 6"/><path d="M19 6l-1 14a2 2 0 0 1-2 2H8a2 2 0 0 1-2-2L5 6"/><path d="M10 11v6"/><path d="M14 11v6"/><path d="M9 6V4a1 1 0 0 1 1-1h4a1 1 0 0 1 1 1v2"/>',
        'edit'          => '<path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"/><path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"/>',
        'store'         => '<path d="M3 9l1.5-5h15L21 9"/><path d="M3 9v1a3 3 0 0 0 6 0 3 3 0 0 0 6 0 3 3 0 0 0 6 0V9"/><path d="M5 13v7h14v-7"/>',
        'user'          => '<path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/>',
        'log-out'       => '<path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><polyline points="16 17 21 12 16 7"/><line x1="21" y1="12" x2="9" y2="12"/>',
        'key'           => '<path d="M21 2l-2 2m-7.61 7.61a5.5 5.5 0 1 1-7.778 7.778 5.5 5.5 0 0 1 7.777-7.777zm0 0L15.5 7.5m0 0l3 3L22 7l-3-3m-3.5 3.5L19 4"/>',
        'settings'      => '<circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 0 1-2.83 2.83l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 0 1-4 0v-.09A1.65 1.65 0 0 0 9 19.4a1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 0 1-2.83-2.83l.06-.06a1.65 1.65 0 0 0 .33-1.82 1.65 1.65 0 0 0-1.51-1H3a2 2 0 0 1 0-4h.09A1.65 1.65 0 0 0 4.6 9a1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 0 1 2.83-2.83l.06.06a1.65 1.65 0 0 0 1.82.33H9a1.65 1.65 0 0 0 1-1.51V3a2 2 0 0 1 4 0v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 0 1 2.83 2.83l-.06.06a1.65 1.65 0 0 0-.33 1.82V9a1.65 1.65 0 0 0 1.51 1H21a2 2 0 0 1 0 4h-.09a1.65 1.65 0 0 0-1.51 1z"/>',
        'building'      => '<rect x="4" y="2" width="16" height="20" rx="2"/><line x1="9" y1="6" x2="9.01" y2="6"/><line x1="15" y1="6" x2="15.01" y2="6"/><line x1="9" y1="10" x2="9.01" y2="10"/><line x1="15" y1="10" x2="15.01" y2="10"/><line x1="9" y1="14" x2="9.01" y2="14"/><line x1="15" y1="14" x2="15.01" y2="14"/><path d="M9 22v-4h6v4"/>',
        'calendar'      => '<rect x="3" y="4" width="18" height="18" rx="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/>',
        'inbox'         => '<polyline points="22 12 16 12 14 15 10 15 8 12 2 12"/><path d="M5.45 5.11L2 12v6a2 2 0 0 0 2 2h16a2 2 0 0 0 2-2v-6l-3.45-6.89A2 2 0 0 0 16.76 4H7.24a2 2 0 0 0-1.79 1.11z"/>',
        'bar-chart'     => '<line x1="12" y1="20" x2="12" y2="10"/><line x1="18" y1="20" x2="18" y2="4"/><line x1="6" y1="20" x2="6" y2="16"/>',
        'file-text'     => '<path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/><line x1="16" y1="13" x2="8" y2="13"/><line x1="16" y1="17" x2="8" y2="17"/>',
        'clock'         => '<circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/>',
        'refresh'       => '<polyline points="23 4 23 10 17 10"/><path d="M20.49 15a9 9 0 1 1-2.12-9.36L23 10"/>',
        'panel-left'    => '<rect x="3" y="3" width="18" height="18" rx="2"/><line x1="9" y1="3" x2="9" y2="21"/>',
        'share'         => '<circle cx="18" cy="5" r="3"/><circle cx="6" cy="12" r="3"/><circle cx="18" cy="19" r="3"/><line x1="8.59" y1="13.51" x2="15.42" y2="17.49"/><line x1="15.41" y1="6.51" x2="8.59" y2="10.49"/>',
        'mail'          => '<path d="M4 4h16c1.1 0 2 .9 2 2v12c0 1.1-.9 2-2 2H4c-1.1 0-2-.9-2-2V6c0-1.1.9-2 2-2z"/><polyline points="22 6 12 13 2 6"/>',
        'truck'         => '<rect x="1" y="3" width="15" height="13"/><polygon points="16 8 20 8 23 11 23 16 16 16 16 8"/><circle cx="5.5" cy="18.5" r="2.5"/><circle cx="18.5" cy="18.5" r="2.5"/>',
        'credit-card'   => '<rect x="1" y="4" width="22" height="16" rx="2"/><line x1="1" y1="10" x2="23" y2="10"/>',
        'expand'        => '<polyline points="15 3 21 3 21 9"/><polyline points="9 21 3 21 3 15"/><line x1="21" y1="3" x2="14" y2="10"/><line x1="3" y1="21" x2="10" y2="14"/>',
        'barcode'       => '<path d="M3 5v14M7 5v14M11 5v14M14 5v14M18 5v14M21 5v14" stroke-width="1.6"/>',
        'backspace'     => '<path d="M21 4H8l-7 8 7 8h13a2 2 0 0 0 2-2V6a2 2 0 0 0-2-2z"/><line x1="18" y1="9" x2="12" y2="15"/><line x1="12" y1="9" x2="18" y2="15"/>',
        'minus'         => '<line x1="5" y1="12" x2="19" y2="12"/>',
        'banknote'      => '<rect x="2" y="6" width="20" height="12" rx="2"/><circle cx="12" cy="12" r="2.5"/><line x1="6" y1="12" x2="6.01" y2="12"/><line x1="18" y1="12" x2="18.01" y2="12"/>',
        'pause'         => '<rect x="6" y="4" width="4" height="16" rx="1"/><rect x="14" y="4" width="4" height="16" rx="1"/>',
        'play'          => '<polygon points="6 4 20 12 6 20 6 4"/>',
        'smartphone'    => '<rect x="5" y="2" width="14" height="20" rx="2"/><line x1="12" y1="18" x2="12.01" y2="18"/>',
        'camera'        => '<path d="M23 19a2 2 0 0 1-2 2H3a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h4l2-3h6l2 3h4a2 2 0 0 1 2 2z"/><circle cx="12" cy="13" r="4"/>',
        'users'         => '<path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/>',
        'phone'         => '<path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6 19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72c.127.96.361 1.903.7 2.81a2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45c.907.339 1.85.573 2.81.7A2 2 0 0 1 22 16.92z"/>',
        'map-pin'       => '<path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z"/><circle cx="12" cy="10" r="3"/>',
        'trending-up'   => '<polyline points="23 6 13.5 15.5 8.5 10.5 1 18"/><polyline points="17 6 23 6 23 12"/>',
        'award'         => '<circle cx="12" cy="8" r="7"/><polyline points="8.21 13.89 7 23 12 20 17 23 15.79 13.88"/>',
        'briefcase'     => '<rect x="2" y="7" width="20" height="14" rx="2"/><path d="M16 21V5a2 2 0 0 0-2-2h-4a2 2 0 0 0-2 2v16"/>',
        'shield'        => '<path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/>',
    ];

    public static function ui(string $name, int $size = 18, string $class = ''): string
    {
        $paths     = self::UI_PATHS[$name] ?? self::UI_PATHS['apps'];
        $classAttr = $class !== '' ? ' class="' . htmlspecialchars($class, ENT_QUOTES, 'UTF-8') . '"' : '';

        return sprintf(
            '<svg%s width="%d" height="%d" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">%s</svg>',
            $classAttr,
            $size,
            $size,
            $paths,
        );
    }

    public static function app(string $appKey, int $size = 44): string
    {
        $inner = match ($appKey) {
            'dashboard' => '<rect x="6" y="7" width="16" height="14" rx="3" fill="#714B67"/>'
                . '<rect x="25" y="7" width="17" height="8" rx="3" fill="#E86F52"/>'
                . '<rect x="25" y="18" width="17" height="10" rx="3" fill="#017E84"/>'
                . '<rect x="6" y="24" width="16" height="17" rx="3" fill="#2B7DE9"/>'
                . '<rect x="25" y="31" width="17" height="10" rx="3" fill="#24B47E"/>',

            'pos' => '<path d="M9 11h30l3 10H6l3-10z" fill="#F2A93B"/>'
                . '<path d="M17 11h7l1 10h-9l1-10z" fill="#714B67"/>'
                . '<path d="M31 11h8l3 10h-9l-2-10z" fill="#8F5D82"/>'
                . '<rect x="9" y="21" width="30" height="18" rx="2" fill="#E6E9EF"/>'
                . '<rect x="13" y="25" width="11" height="14" rx="1.5" fill="#714B67"/>'
                . '<rect x="27" y="25" width="9" height="8" rx="1.5" fill="#017E84"/>',

            'sales' => '<rect x="7" y="24" width="11" height="16" rx="2.5" fill="#714B67"/>'
                . '<rect x="18.5" y="16" width="11" height="24" rx="2.5" fill="#E86F52"/>'
                . '<rect x="30" y="9" width="11" height="31" rx="2.5" fill="#F4B740"/>',

            'accounting' => '<circle cx="15" cy="15" r="7" fill="#F4B740"/>'
                . '<circle cx="33" cy="33" r="7" fill="#00B8A9"/>'
                . '<path d="M13 37L35 11" stroke="#714B67" stroke-width="6.5" stroke-linecap="round"/>',

            'inventory' => '<polygon points="24,6 40,15 24,24 8,15" fill="#F4B740"/>'
                . '<polygon points="8,15 24,24 24,42 8,33" fill="#E86F52"/>'
                . '<polygon points="40,15 24,24 24,42 40,33" fill="#714B67"/>',

            'purchases' => '<rect x="10" y="14" width="28" height="26" rx="4" fill="#017E84"/>'
                . '<path d="M17 14v-2a7 7 0 0 1 14 0v2" fill="none" stroke="#714B67" stroke-width="4" stroke-linecap="round"/>'
                . '<rect x="16" y="22" width="16" height="4" rx="2" fill="#FFFFFF" opacity="0.9"/>'
                . '<rect x="16" y="29" width="10" height="4" rx="2" fill="#F4B740"/>',

            'expenses' => '<rect x="7" y="10" width="34" height="28" rx="5" fill="#714B67"/>'
                . '<path d="M13 18h22M13 24h14M13 30h10" stroke="#FFFFFF" stroke-width="2.6" stroke-linecap="round" opacity="0.92"/>'
                . '<circle cx="34" cy="29" r="6" fill="#017E84"/>'
                . '<path d="M34 26v6M31.8 29h4.4" stroke="#F4B740" stroke-width="2.2" stroke-linecap="round"/>',

            'contacts' => '<circle cx="13" cy="18" r="4.5" fill="#F4B740"/>'
                . '<path d="M6 34a7 7 0 0 1 14 0v3H6v-3z" fill="#F4B740"/>'
                . '<circle cx="35" cy="18" r="4.5" fill="#00B8A9"/>'
                . '<path d="M28 34a7 7 0 0 1 14 0v3H28v-3z" fill="#00B8A9"/>'
                . '<circle cx="24" cy="15" r="5.5" fill="#714B67"/>'
                . '<path d="M14 35a10 10 0 0 1 20 0v4H14v-4z" fill="#714B67"/>',

            'hr' => '<rect x="7" y="12" width="34" height="24" rx="4" fill="#714B67"/>'
                . '<rect x="7" y="12" width="34" height="8" rx="3" fill="#E86F52"/>'
                . '<circle cx="31" cy="27" r="3.5" fill="#FFFFFF"/>'
                . '<rect x="12" y="25" width="11" height="3" rx="1.5" fill="#F3ECF1"/>'
                . '<rect x="12" y="30" width="8" height="2.5" rx="1.25" fill="#F3ECF1" opacity="0.75"/>',

            'payroll' => '<rect x="6" y="10" width="36" height="28" rx="5" fill="#714B67"/>'
                . '<rect x="6" y="10" width="36" height="10" rx="4" fill="#9E6C8E"/>'
                . '<rect x="11" y="25" width="12" height="4" rx="2" fill="#FFFFFF" opacity="0.92"/>'
                . '<circle cx="34" cy="27" r="4.5" fill="#E86F52"/>'
                . '<circle cx="34" cy="27" r="2" fill="#F4B740"/>',

            'projects' => '<path d="M10 25l8 8 20-20" fill="none" stroke="#00B8A9" stroke-width="7.5" stroke-linecap="round" stroke-linejoin="round"/>'
                . '<path d="M10 25l8 8" fill="none" stroke="#714B67" stroke-width="7.5" stroke-linecap="round"/>',

            'reports' => '<rect x="7" y="9" width="34" height="30" rx="4" fill="#E6F4F5"/>'
                . '<path d="M12 31l7-8 6 5 11-13" fill="none" stroke="#017E84" stroke-width="4" stroke-linecap="round" stroke-linejoin="round"/>'
                . '<circle cx="36" cy="15" r="3.5" fill="#E86F52"/>'
                . '<circle cx="19" cy="23" r="3" fill="#714B67"/>',

            'settings' => '<polygon points="24,6 39,14.5 39,33.5 24,42 9,33.5 9,14.5" fill="#714B67"/>'
                . '<polygon points="24,6 39,14.5 24,24 9,14.5" fill="#E86F52"/>'
                . '<polygon points="39,14.5 39,33.5 24,42 24,24" fill="#F4B740"/>'
                . '<circle cx="24" cy="24" r="6.5" fill="#FFFFFF"/>',

            default => '<rect x="7" y="7" width="15" height="15" rx="3.5" fill="#714B67"/>'
                . '<rect x="26" y="7" width="15" height="15" rx="3.5" fill="#017E84"/>'
                . '<rect x="7" y="26" width="15" height="15" rx="3.5" fill="#F4B740"/>'
                . '<rect x="26" y="26" width="15" height="15" rx="3.5" fill="#E86F52"/>',
        };

        return sprintf(
            '<svg class="aza-app-svg" width="%d" height="%d" viewBox="0 0 48 48" aria-hidden="true">%s</svg>',
            $size,
            $size,
            $inner,
        );
    }
}
