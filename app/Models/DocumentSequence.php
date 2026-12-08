<?php

namespace App\Models;

use App\Libraries\TenantContext;
use App\Models\Traits\TenantScopedTrait;
use CodeIgniter\Model;
use RuntimeException;

class DocumentSequence extends Model
{
    use TenantScopedTrait;

    protected $table            = 'document_sequences';
    protected $primaryKey       = 'sequence_id';
    protected $useAutoIncrement = true;
    protected $useTimestamps    = false;
    protected $allowedFields    = [
        'organization_id',
        'sequence_type',
        'entity_id',
        'period_key',
        'prefix',
        'next_value',
        'padding',
        'updated_at',
    ];

    public function nextNumber(string $sequenceType, int $entityId = 0, string $periodKey = '', string $prefix = '', int $padding = 1): string
    {
        $this->ensureExists($sequenceType, $entityId, $periodKey, $prefix, $padding);

        $table = $this->db->prefixTable('document_sequences');
        $orgId = TenantContext::getOrganizationId();

        $this->db->transBegin();

        if ($this->hasTenantColumn()) {
            $row = $this->db->query(
                "SELECT sequence_id, next_value FROM {$table} WHERE organization_id = ? AND sequence_type = ? AND entity_id = ? AND period_key = ? FOR UPDATE",
                [$orgId, $sequenceType, $entityId, $periodKey],
            )->getRow();
        } else {
            $row = $this->db->query(
                "SELECT sequence_id, next_value FROM {$table} WHERE sequence_type = ? AND entity_id = ? AND period_key = ? FOR UPDATE",
                [$sequenceType, $entityId, $periodKey],
            )->getRow();
        }

        if ($row === null) {
            $this->db->transRollback();

            throw new RuntimeException('Unable to acquire document sequence for ' . $sequenceType);
        }

        $value = (int) $row->next_value;

        $this->db->table('document_sequences')
            ->where('sequence_id', $row->sequence_id)
            ->update([
                'next_value' => $value + 1,
                'updated_at' => date('Y-m-d H:i:s'),
            ]);

        $this->db->transCommit();

        return $prefix . str_pad((string) $value, max(1, $padding), '0', STR_PAD_LEFT);
    }

    public function peekNumber(string $sequenceType, int $entityId = 0, string $periodKey = '', string $prefix = '', int $padding = 1): string
    {
        $this->ensureExists($sequenceType, $entityId, $periodKey, $prefix, $padding);

        $table = $this->db->prefixTable('document_sequences');
        if ($this->hasTenantColumn()) {
            $row = $this->db->query(
                "SELECT next_value FROM {$table} WHERE organization_id = ? AND sequence_type = ? AND entity_id = ? AND period_key = ?",
                [TenantContext::getOrganizationId(), $sequenceType, $entityId, $periodKey],
            )->getRow();
        } else {
            $row = $this->db->query(
                "SELECT next_value FROM {$table} WHERE sequence_type = ? AND entity_id = ? AND period_key = ?",
                [$sequenceType, $entityId, $periodKey],
            )->getRow();
        }

        $value = $row === null ? 1 : (int) $row->next_value;

        return $prefix . str_pad((string) $value, max(1, $padding), '0', STR_PAD_LEFT);
    }

    private function ensureExists(string $sequenceType, int $entityId, string $periodKey, string $prefix, int $padding): void
    {
        $table = $this->db->prefixTable('document_sequences');

        if ($this->hasTenantColumn()) {
            $this->db->query(
                "INSERT IGNORE INTO {$table} (organization_id, sequence_type, entity_id, period_key, prefix, next_value, padding, updated_at) VALUES (?, ?, ?, ?, ?, 1, ?, ?)",
                [TenantContext::getOrganizationId(), $sequenceType, $entityId, $periodKey, $prefix, max(1, $padding), date('Y-m-d H:i:s')],
            );

            return;
        }

        $this->db->query(
            "INSERT IGNORE INTO {$table} (sequence_type, entity_id, period_key, prefix, next_value, padding, updated_at) VALUES (?, ?, ?, ?, 1, ?, ?)",
            [$sequenceType, $entityId, $periodKey, $prefix, max(1, $padding), date('Y-m-d H:i:s')],
        );
    }
}
