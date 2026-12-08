<?php

namespace App\Libraries;

use CodeIgniter\Database\BaseConnection;
use Config\Database;
use Throwable;

class PlatformSettings
{
    private const DEFAULTS = [
        'platform_name'           => 'Aza Akaunting',
        'platform_logo'           => '',
        'default_currency'        => 'TZS',
        'default_timezone'        => 'UTC',
        'support_email'           => '',
        'allow_self_registration' => '1',
        'default_trial_plan'      => 'trial',
    ];

    /**
     * @var ?array<string, string>
     */
    private static ?array $cache = null;

    public static function clearCache(): void
    {
        self::$cache = null;
    }

    /**
     * @return array<string, string>
     */
    public static function defaults(): array
    {
        return self::DEFAULTS;
    }

    /**
     * Loads platform-wide settings from `platform_settings` without touching tenant
     * `app_config` or `organization_settings`.
     *
     * @return array<string, string>
     */
    public static function all(?BaseConnection $db = null): array
    {
        if ($db === null && self::$cache !== null) {
            return self::$cache;
        }

        $settings = self::DEFAULTS;

        try {
            $conn = $db ?? Database::connect();
            if ($conn->tableExists('platform_settings')) {
                $rows = $conn->table('platform_settings')->get()->getResultArray();

                foreach ($rows as $row) {
                    $key = (string) ($row['setting_key'] ?? '');
                    if ($key !== '') {
                        $settings[$key] = (string) ($row['setting_value'] ?? '');
                    }
                }
            }
        } catch (Throwable) {
        }

        if ($db === null) {
            self::$cache = $settings;
        }

        return $settings;
    }

    public static function get(string $key, ?string $default = null, ?BaseConnection $db = null): string
    {
        $all = self::all($db);

        return $all[$key] ?? $default ?? (self::DEFAULTS[$key] ?? '');
    }

    public static function logoUrl(?BaseConnection $db = null): string
    {
        $raw      = trim(self::get('platform_logo', '', $db));
        $filename = $raw === '' ? '' : basename($raw);

        if ($filename !== '' && $filename !== '.' && $filename !== '..' && is_file(FCPATH . 'uploads/' . $filename)) {
            return base_url('uploads/' . rawurlencode($filename));
        }

        return BrandLogo::defaultUrl();
    }

    /**
     * @param array<string, string> $values
     */
    public static function save(array $values, ?BaseConnection $db = null): void
    {
        $conn = $db ?? Database::connect();
        if (! $conn->tableExists('platform_settings')) {
            return;
        }

        $now = date('Y-m-d H:i:s');

        foreach ($values as $key => $value) {
            $settingKey   = (string) $key;
            $settingValue = (string) $value;
            $exists       = $conn->table('platform_settings')
                ->where('setting_key', $settingKey)
                ->countAllResults() > 0;

            if ($exists) {
                $conn->table('platform_settings')
                    ->where('setting_key', $settingKey)
                    ->update(['setting_value' => $settingValue, 'updated_at' => $now]);
            } else {
                $conn->table('platform_settings')->insert([
                    'setting_key'   => $settingKey,
                    'setting_value' => $settingValue,
                    'updated_at'    => $now,
                ]);
            }
        }

        self::clearCache();
    }
}
