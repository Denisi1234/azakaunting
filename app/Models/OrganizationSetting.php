<?php

namespace App\Models;

use CodeIgniter\Model;

class OrganizationSetting extends Model
{
    protected $table            = 'organization_settings';
    protected $primaryKey       = 'setting_key';
    protected $useAutoIncrement = false;
    protected $allowedFields    = ['organization_id', 'setting_key', 'setting_value', 'updated_at'];

    public function getAllForOrganization(int $organizationId): array
    {
        $rows = $this->db->table($this->table)
            ->where('organization_id', $organizationId)
            ->get()
            ->getResultArray();

        $result = [];

        foreach ($rows as $row) {
            $result[$row['setting_key']] = $row['setting_value'];
        }

        return $result;
    }

    public function saveSettingsForOrganization(int $organizationId, array $settings): void
    {
        $now = date('Y-m-d H:i:s');

        foreach ($settings as $key => $value) {
            $exists = $this->db->table($this->table)
                ->where('organization_id', $organizationId)
                ->where('setting_key', $key)
                ->countAllResults() > 0;

            if ($exists) {
                $this->db->table($this->table)
                    ->where('organization_id', $organizationId)
                    ->where('setting_key', $key)
                    ->update(['setting_value' => (string) $value, 'updated_at' => $now]);
            } else {
                $this->db->table($this->table)->insert([
                    'organization_id' => $organizationId,
                    'setting_key'     => (string) $key,
                    'setting_value'   => (string) $value,
                    'updated_at'      => $now,
                ]);
            }
        }
    }
}
