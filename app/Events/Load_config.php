<?php

namespace App\Events;

use App\Libraries\MY_Migration;
use App\Models\Appconfig;
use CodeIgniter\Session\Session;
use Config\OSPOS;
use Config\Services;

/**
 * @property Appconfig appconfig;
 * @property MY_Migration migration;
 * @property Session session;
 * @property mixed $config
 * @property mixed $migrationConfig
 */
class Load_config
{
    public Session $session;

    public function load_config(): void
    {
        $this->session = session();

        $config = config(OSPOS::class);

        $hasAuthentication = $this->session->has('person_id')
            || $this->session->has('pending_mfa_account_id')
            || $this->session->has('super_admin_id');
        if ($hasAuthentication && ! $this->isMigrationLatestCached()) {
            $this->session->destroy();
        }

        $this->setDefaultLanguage($config);

        $language = Services::language();
        $language->setLocale(current_language_code());

        date_default_timezone_set($config->settings['timezone'] ?? ini_get('date.timezone'));

        bcscale(max(2, totals_decimals() + tax_decimals()));
    }

    private function isMigrationLatestCached(): bool
    {
        $isTesting = (defined('ENVIRONMENT') && ENVIRONMENT === 'testing');

        if (! $isTesting) {
            $migrationsDir = APPPATH . 'Database/Migrations';
            $dirMtime      = @filemtime($migrationsDir) ?: 0;
            $files         = glob($migrationsDir . '/*.php');
            $fileCount     = is_array($files) ? count($files) : 0;
            $fingerprint   = $dirMtime . ':' . $fileCount;
            $cache         = Services::cache();
            $cached        = $cache->get('ospos_migration_is_latest');

            if (is_array($cached) && ($cached['fingerprint'] ?? null) === $fingerprint && ($cached['is_latest'] ?? false) === true) {
                return true;
            }

            $migration = new MY_Migration(config('Migrations'));
            $isLatest  = $migration->isLatest();

            if ($isLatest) {
                $cache->save('ospos_migration_is_latest', [
                    'fingerprint' => $fingerprint,
                    'is_latest'   => true,
                ], 300);
            }

            return $isLatest;
        }

        $migration = new MY_Migration(config('Migrations'));

        return $migration->isLatest();
    }

    private function setDefaultLanguage(OSPOS $config): void
    {
        $languageCode = $config->settings['language_code'] ?? null;

        if (empty($config->settings) || $languageCode === null) {
            $config->settings['language']      = 'english';
            $config->settings['language_code'] = 'en';

            return;
        }

        if (! $this->languageExists($languageCode)) {
            $config->settings['language']      = 'english';
            $config->settings['language_code'] = 'en';
        }
    }

    private function languageExists(string $languageCode): bool
    {
        if (strpbrk($languageCode, '/\\') !== false || str_contains($languageCode, '..') || str_contains($languageCode, "\0")) {
            return false;
        }

        return file_exists(APPPATH . 'Language/' . $languageCode);
    }
}
