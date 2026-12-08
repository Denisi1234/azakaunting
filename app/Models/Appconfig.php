<?php

namespace App\Models;

use App\Libraries\TenantContext;
use CodeIgniter\Database\ResultInterface;
use CodeIgniter\Model;
use Config\OSPOS;
use ReflectionException;

/**
 * Appconfig class
 */
class Appconfig extends Model
{
    protected $table            = 'app_config';
    protected $primaryKey       = 'key';
    protected $useAutoIncrement = false;
    protected $useSoftDeletes   = false;
    protected $allowedFields    = [
        'key',
        'value',
    ];

    /**
     * Checks to see if a given configuration exists in the database.
     *
     * @param string $key Key name to be searched.
     *
     * @return bool True if the key is found in the database or false if it does not exist.
     */
    public function exists(string $key): bool
    {
        $builder = $this->db->table('app_config');
        $builder->where('key', $key);

        return $builder->get()->getNumRows() === 1;
    }

    /**
     * Get all OpenSourcePOS configuration values from the database.
     */
    public function get_all(): ResultInterface
    {
        $builder = $this->db->table('app_config');
        $builder->orderBy('key', 'asc');

        return $builder->get();
    }

    public function get_value(string $key, string $default = ''): string
    {
        if ($this->isTenantScoped()) {
            $orgId = TenantContext::getOrganizationId();
            $row   = $this->db->table('organization_settings')
                ->where('organization_id', $orgId)
                ->where('setting_key', $key)
                ->get(1)
                ->getRow();

            if ($row !== null) {
                return (string) $row->setting_value;
            }

            if (! in_array($key, TenantContext::SAFE_PLATFORM_INHERIT_KEYS, true)) {
                $hasOrgSettings = $this->db->table('organization_settings')
                    ->where('organization_id', $orgId)
                    ->countAllResults() > 0;

                if ($orgId !== 1 || $hasOrgSettings) {
                    return OSPOS::neutralDefaults()[$key] ?? $default;
                }
            }
        }

        $builder = $this->db->table('app_config');
        $query   = $builder->getWhere(['key' => $key], 1);

        if ($query->getNumRows() === 1) {
            return $query->getRow()->value;
        }

        return $default;
    }

    /**
     * Calls the parent save() from BaseModel and updates the cached reference.
     *
     * @param array|object $data
     *
     * @return bool true when the save was successful and false if the save failed.
     *
     * @throws ReflectionException
     */
    public function save($data): bool
    {
        $key = array_keys($data)[0];

        return $this->batch_save([$key => $data[$key]]);
    }

    /**
     * Persists many key/value pairs in a single transaction and refreshes the
     * cached settings exactly once after the transaction commits successfully.
     *
     * @param array $data Map of setting keys to their new values.
     *
     * @return bool true when the save was successful and false if it failed.
     *
     * @throws ReflectionException
     */
    public function batch_save(array $data): bool
    {
        $success = true;

        $this->db->transStart();

        if ($this->isTenantScoped()) {
            $this->saveForOrganization(TenantContext::getOrganizationId(), $data);
        } else {
            foreach ($data as $key => $value) {
                $success &= parent::save(['key' => $key, 'value' => $value]);
            }
        }

        $this->db->transComplete();

        $success &= $this->db->transStatus();

        if ($success) {
            config(OSPOS::class)->update_settings();
        }

        return $success;
    }

    /**
     * Deletes a row from the Appconfig table given the name of the setting to delete.
     *
     * @param ?string $id    The field name to be deleted in the Appconfig table.
     * @param bool    $purge A hard delete is conducted if true and soft delete on false.
     *
     * @return bool Result of the delete operation.
     */
    public function delete($id = null, bool $purge = false): bool
    {
        if ($this->isTenantScoped()) {
            $success = $this->db->table('organization_settings')
                ->where('organization_id', TenantContext::getOrganizationId())
                ->where('setting_key', $id)
                ->delete();

            config(OSPOS::class)->update_settings();

            return (bool) $success;
        }

        $builder = $this->db->table('app_config');

        return $builder->delete(['key' => $id]);
    }

    private function isTenantScoped(): bool
    {
        return TenantContext::isOrganizationScoped() && $this->db->tableExists('organization_settings');
    }

    private function saveForOrganization(int $organizationId, array $data): void
    {
        $now = date('Y-m-d H:i:s');

        foreach ($data as $key => $value) {
            $builder = $this->db->table('organization_settings')
                ->where('organization_id', $organizationId)
                ->where('setting_key', (string) $key);

            if ($builder->countAllResults() > 0) {
                $this->db->table('organization_settings')
                    ->where('organization_id', $organizationId)
                    ->where('setting_key', (string) $key)
                    ->update(['setting_value' => (string) $value, 'updated_at' => $now]);
            } else {
                $this->db->table('organization_settings')->insert([
                    'organization_id' => $organizationId,
                    'setting_key'     => (string) $key,
                    'setting_value'   => (string) $value,
                    'updated_at'      => $now,
                ]);
            }
        }
    }

    public function delete_all(): bool    // TODO: This function is never used in the code. Consider removing it.
    {
        $builder = $this->db->table('app_config');

        return $builder->emptyTable();
    }

    /**
     * @throws ReflectionException
     */
    public function acquire_next_invoice_sequence(bool $save = true): string
    {
        $sequence = model(DocumentSequence::class);

        return $save
            ? $sequence->nextNumber('invoice')
            : $sequence->peekNumber('invoice');
    }

    public function acquire_next_quote_sequence(bool $save = true): string
    {
        $sequence = model(DocumentSequence::class);

        return $save
            ? $sequence->nextNumber('quote')
            : $sequence->peekNumber('quote');
    }

    public function acquire_next_work_order_sequence(bool $save = true): string
    {
        $sequence = model(DocumentSequence::class);

        return $save
            ? $sequence->nextNumber('work_order')
            : $sequence->peekNumber('work_order');
    }
}
