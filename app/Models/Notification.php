<?php

namespace App\Models;

use App\Libraries\TenantContext;
use CodeIgniter\Database\ResultInterface;
use CodeIgniter\Model;
use Config\Services;

/**
 * Notification class
 */
class Notification extends Model
{
    protected $table            = 'notifications';
    protected $primaryKey       = 'notification_id';
    protected $useAutoIncrement = true;
    protected $useSoftDeletes   = false;
    protected $allowedFields    = [
        'organization_id',
        'person_id',
        'category',
        'title',
        'message',
        'type',
        'link',
        'source_type',
        'source_id',
        'is_read',
        'created_at',
        'deleted',
    ];

    public function get_for_person(int $person_id, int $limit = 20): ResultInterface
    {
        $builder = $this->db->table('notifications');
        $builder->where('deleted', 0);
        $this->applyRecipientScope($builder, $person_id);
        $builder->orderBy('created_at', 'desc');
        $builder->orderBy('notification_id', 'desc');
        $builder->limit($limit);

        return $builder->get();
    }

    public function get_unread_count(int $person_id): int
    {
        $builder = $this->db->table('notifications');
        $builder->where('deleted', 0);
        $builder->where('is_read', 0);
        $this->applyRecipientScope($builder, $person_id);

        return $builder->countAllResults();
    }

    public function mark_read(int $notification_id, int $person_id): bool
    {
        $builder = $this->db->table('notifications');
        $builder->where('notification_id', $notification_id);
        $this->applyRecipientScope($builder, $person_id);

        return $builder->update(['is_read' => 1]);
    }

    public function mark_all_read(int $person_id): bool
    {
        $builder = $this->db->table('notifications');
        $builder->where('is_read', 0);
        $builder->where('deleted', 0);
        $this->applyRecipientScope($builder, $person_id);

        return $builder->update(['is_read' => 1]);
    }

    public function create(int $person_id, string $title, string $message, string $type = 'info', ?string $link = null): bool
    {
        $data = [
            'person_id'  => $person_id > 0 ? $person_id : null,
            'title'      => $title,
            'message'    => $message,
            'type'       => $type,
            'link'       => $link,
            'is_read'    => 0,
            'created_at' => date('Y-m-d H:i:s'),
            'deleted'    => 0,
        ];

        if ($this->hasColumn('organization_id')) {
            $data['organization_id'] = TenantContext::getOrganizationId();
        }
        if ($this->hasColumn('category')) {
            $data['category'] = 'system';
        }

        return $this->db->table('notifications')->insert($data);
    }

    private function applyRecipientScope(object $builder, int $person_id): void
    {
        $builder->groupStart();
        $builder->where('person_id', $person_id);
        $builder->orGroupStart();
        $builder->where('person_id', null);
        if ($this->hasColumn('organization_id')) {
            $organizationId = TenantContext::getOrganizationId();
            $builder->groupStart();
            $builder->where('organization_id', $organizationId);
            $builder->orWhere('organization_id', null);
            $builder->groupEnd();
        }
        $builder->groupEnd();
        $builder->groupEnd();
    }

    private function hasColumn(string $column): bool
    {
        $isTesting = (defined('ENVIRONMENT') && ENVIRONMENT === 'testing');
        if ($isTesting) {
            return $this->db->fieldExists($column, 'notifications');
        }

        $cacheKey = 'ospos_notifications_col_' . $column;
        $cache    = Services::cache();
        $cached   = $cache->get($cacheKey);
        if (is_bool($cached)) {
            return $cached;
        }

        $exists = $this->db->fieldExists($column, 'notifications');
        $cache->save($cacheKey, $exists, 300);

        return $exists;
    }
}
