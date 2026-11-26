<?php

namespace App\Models;

use CodeIgniter\Model;

class MeetingRoom extends Model
{
    public const STATUSES = [
        'active'      => 'Available',
        'maintenance' => 'Under Maintenance',
        'inactive'    => 'Inactive',
    ];

    protected $table = 'meeting_rooms';
    protected $primaryKey = 'room_id';
    protected $useAutoIncrement = true;
    protected $allowedFields = [
        'organization_id',
        'branch_id',
        'code',
        'name',
        'capacity',
        'floor_location',
        'amenities',
        'status',
        'created_at',
        'updated_at',
    ];

    public function saveRoom(array $data): int|false
    {
        if (! $this->db->tableExists($this->table)) {
            return false;
        }

        $organizationId = (int) ($data['organization_id'] ?? 0);
        $name = trim((string) ($data['name'] ?? ''));
        $rawCode = trim((string) ($data['code'] ?? ''));
        if ($organizationId <= 0 || $name === '') {
            return false;
        }

        $code = strtoupper(preg_replace('/[^A-Za-z0-9_-]+/', '-', $rawCode !== '' ? $rawCode : $name) ?? '');
        $code = trim(mb_substr($code, 0, 30), '-');
        if ($code === '') {
            $code = 'ROOM-' . random_int(100, 999);
        }

        $now = date('Y-m-d H:i:s');
        $status = array_key_exists((string) ($data['status'] ?? ''), self::STATUSES) ? (string) $data['status'] : 'active';
        $payload = [
            'branch_id'      => ! empty($data['branch_id']) ? (int) $data['branch_id'] : null,
            'name'           => mb_substr($name, 0, 120),
            'capacity'       => max(1, (int) ($data['capacity'] ?? 8)),
            'floor_location' => ! empty($data['floor_location']) ? mb_substr(trim((string) $data['floor_location']), 0, 100) : null,
            'amenities'      => ! empty($data['amenities']) ? mb_substr(trim((string) $data['amenities']), 0, 255) : null,
            'status'         => $status,
            'updated_at'     => $now,
        ];

        $existing = $this->asArray()
            ->where('organization_id', $organizationId)
            ->where('code', $code)
            ->first();

        if ($existing !== null) {
            $this->update((int) $existing['room_id'], $payload);

            return (int) $existing['room_id'];
        }

        $payload['organization_id'] = $organizationId;
        $payload['code'] = $code;
        $payload['created_at'] = $now;

        return $this->insert($payload) ? (int) $this->getInsertID() : false;
    }

    public function getByOrganization(int $organizationId, bool $activeOnly = false): array
    {
        if (! $this->db->tableExists($this->table)) {
            return [];
        }

        $builder = $this->db->table($this->table)
            ->select('meeting_rooms.*, branches.name AS branch_name')
            ->join('branches', 'branches.branch_id = meeting_rooms.branch_id', 'left')
            ->where('meeting_rooms.organization_id', $organizationId);

        if ($activeOnly) {
            $builder->where('meeting_rooms.status', 'active');
        }

        return $builder->orderBy('meeting_rooms.name', 'ASC')->get()->getResultArray();
    }

    public function isAvailable(
        int $organizationId,
        int $roomId,
        string $startsAt,
        string $endsAt,
        ?int $excludeBookingId = null
    ): bool {
        if (! $this->db->tableExists($this->table) || ! $this->db->tableExists('room_bookings')) {
            return false;
        }

        $room = $this->asArray()
            ->where('organization_id', $organizationId)
            ->where('room_id', $roomId)
            ->first();

        if ($room === null || $room['status'] !== 'active') {
            return false;
        }

        $builder = $this->db->table('room_bookings')
            ->where('organization_id', $organizationId)
            ->where('room_id', $roomId)
            ->where('status !=', 'cancelled')
            ->where('starts_at <', $endsAt)
            ->where('ends_at >', $startsAt);

        if ($excludeBookingId !== null && $excludeBookingId > 0) {
            $builder->where('booking_id !=', $excludeBookingId);
        }

        return $builder->countAllResults() === 0;
    }
}
