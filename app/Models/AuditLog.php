<?php

namespace App\Models;

use CodeIgniter\Model;

class AuditLog extends Model
{
    protected $table            = 'audit_logs';
    protected $primaryKey       = 'audit_id';
    protected $useAutoIncrement = true;
    protected $allowedFields    = [
        'organization_id',
        'actor_id',
        'action',
        'entity_type',
        'entity_id',
        'before_json',
        'after_json',
        'created_at',
    ];

    public function record(
        int $organizationId,
        int $actorId,
        string $action,
        string $entityType,
        int $entityId,
        ?array $before = null,
        ?array $after = null,
    ): false|int {
        $inserted = $this->insert([
            'organization_id' => $organizationId,
            'actor_id'        => $actorId,
            'action'          => $action,
            'entity_type'     => $entityType,
            'entity_id'       => $entityId,
            'before_json'     => $before === null ? null : json_encode($before),
            'after_json'      => $after === null ? null : json_encode($after),
            'created_at'      => date('Y-m-d H:i:s'),
        ]);

        return $inserted ? (int) $this->getInsertID() : false;
    }
}
