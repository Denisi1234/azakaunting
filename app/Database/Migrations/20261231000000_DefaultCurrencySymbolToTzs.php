<?php

namespace App\Database\Migrations;

use App\Libraries\TenantContext;
use CodeIgniter\Database\Migration;
use Config\OSPOS;

class DefaultCurrencySymbolToTzs extends Migration
{
    public function up(): void
    {
        if ($this->db->tableExists('app_config')) {
            $this->upsertDefaultAppConfig('currency_symbol', ['', '$'], 'TZS');
            $this->upsertDefaultAppConfig('currency_code', ['', 'USD'], 'TZS');
        }

        if ($this->db->tableExists('organizations')) {
            if ($this->db->fieldExists('currency_symbol', 'organizations')) {
                $this->forge->modifyColumn('organizations', [
                    'currency_symbol' => ['type' => 'VARCHAR', 'constraint' => 16, 'default' => 'TZS'],
                ]);
                $this->db->table('organizations')
                    ->groupStart()
                    ->where('currency_symbol IS NULL', null, false)
                    ->orWhereIn('currency_symbol', ['', '$'])
                    ->groupEnd()
                    ->update(['currency_symbol' => 'TZS']);
            }

            if ($this->db->fieldExists('base_currency_code', 'organizations')) {
                $this->forge->modifyColumn('organizations', [
                    'base_currency_code' => ['type' => 'CHAR', 'constraint' => 3, 'default' => 'TZS'],
                ]);
                $this->db->table('organizations')
                    ->groupStart()
                    ->where('base_currency_code IS NULL', null, false)
                    ->orWhereIn('base_currency_code', ['', 'USD'])
                    ->groupEnd()
                    ->update(['base_currency_code' => 'TZS']);
            }
        }

        if ($this->db->tableExists('organization_settings')) {
            $this->db->table('organization_settings')
                ->where('setting_key', 'currency_symbol')
                ->whereIn('setting_value', ['', '$'])
                ->update(['setting_value' => 'TZS']);

            $this->db->table('organization_settings')
                ->where('setting_key', 'currency_code')
                ->whereIn('setting_value', ['', 'USD'])
                ->update(['setting_value' => 'TZS']);
        }

        if ($this->db->tableExists('legal_entities') && $this->db->fieldExists('base_currency_code', 'legal_entities')) {
            $this->forge->modifyColumn('legal_entities', [
                'base_currency_code' => ['type' => 'CHAR', 'constraint' => 3, 'default' => 'TZS'],
            ]);
            $this->db->table('legal_entities')
                ->groupStart()
                ->where('base_currency_code IS NULL', null, false)
                ->orWhereIn('base_currency_code', ['', 'USD'])
                ->groupEnd()
                ->update(['base_currency_code' => 'TZS']);
        }

        if ($this->db->tableExists('currencies')) {
            $this->db->table('currencies')
                ->where('currency_code', 'TZS')
                ->whereIn('currency_symbol', ['', 'TSh', '$'])
                ->update(['currency_symbol' => 'TZS']);
        }

        config(OSPOS::class)->update_settings();
        TenantContext::clearCache();
    }

    public function down(): void
    {
        // Intentional non-destructive data/default migration.
    }

    /**
     * @param array<int, string> $legacyValues
     */
    private function upsertDefaultAppConfig(string $key, array $legacyValues, string $targetValue): void
    {
        $existing = $this->db->table('app_config')
            ->where('key', $key)
            ->get()
            ->getRowArray();

        if ($existing === null) {
            $this->db->table('app_config')->insert([
                'key'   => $key,
                'value' => $targetValue,
            ]);

            return;
        }

        $current = trim((string) ($existing['value'] ?? ''));
        if (in_array($current, $legacyValues, true)) {
            $this->db->table('app_config')
                ->where('key', $key)
                ->update(['value' => $targetValue]);
        }
    }
}
