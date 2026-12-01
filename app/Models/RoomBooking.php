<?php

namespace App\Models;

use CodeIgniter\Model;
use Throwable;

class RoomBooking extends Model
{
    public const STATUSES = [
        'confirmed' => 'Confirmed',
        'cancelled' => 'Cancelled',
        'completed' => 'Completed',
    ];

    protected $table            = 'room_bookings';
    protected $primaryKey       = 'booking_id';
    protected $useAutoIncrement = true;
    protected $allowedFields    = [
        'organization_id',
        'reference',
        'room_id',
        'meeting_id',
        'appointment_id',
        'booked_by',
        'title',
        'starts_at',
        'ends_at',
        'status',
        'notes',
        'cancel_reason',
        'cancelled_at',
        'created_at',
        'updated_at',
    ];

    public function book(array $data): array
    {
        if (! $this->db->tableExists($this->table) || ! $this->db->tableExists('meeting_rooms')) {
            return ['success' => false, 'message' => 'Room booking tables are not migrated.'];
        }

        $organizationId = (int) ($data['organization_id'] ?? 0);
        $roomId         = (int) ($data['room_id'] ?? 0);
        $bookedBy       = (int) ($data['booked_by'] ?? 0);
        $title          = trim((string) ($data['title'] ?? ''));
        $startsAt       = $this->normalizeDateTime($data['starts_at'] ?? null);
        $endsAt         = $this->normalizeDateTime($data['ends_at'] ?? null);

        if ($organizationId <= 0 || $roomId <= 0 || $bookedBy <= 0 || $title === '' || $startsAt === null) {
            return ['success' => false, 'message' => 'Room, title, and valid start time are required.'];
        }
        if ($endsAt === null || $endsAt <= $startsAt) {
            $endsAt = date('Y-m-d H:i:s', strtotime($startsAt) + 3600);
        }

        $roomModel = model(MeetingRoom::class);
        $room      = $roomModel->asArray()->where('organization_id', $organizationId)->find($roomId);
        if ($room === null) {
            return ['success' => false, 'message' => 'Selected meeting room not found.'];
        }
        if ($room['status'] !== 'active') {
            return ['success' => false, 'message' => 'Meeting room "' . $room['name'] . '" is currently ' . $room['status'] . '.'];
        }
        if (! $roomModel->isAvailable($organizationId, $roomId, $startsAt, $endsAt)) {
            return ['success' => false, 'message' => 'Booking conflict: "' . $room['name'] . '" is already reserved during that time window.'];
        }

        $now       = date('Y-m-d H:i:s');
        $reference = $this->generateReference($organizationId);
        $inserted  = $this->insert([
            'organization_id' => $organizationId,
            'reference'       => $reference,
            'room_id'         => $roomId,
            'meeting_id'      => ! empty($data['meeting_id']) ? (int) $data['meeting_id'] : null,
            'appointment_id'  => ! empty($data['appointment_id']) ? (int) $data['appointment_id'] : null,
            'booked_by'       => $bookedBy,
            'title'           => mb_substr($title, 0, 200),
            'starts_at'       => $startsAt,
            'ends_at'         => $endsAt,
            'status'          => 'confirmed',
            'notes'           => ! empty($data['notes']) ? mb_substr(trim((string) $data['notes']), 0, 255) : null,
            'created_at'      => $now,
            'updated_at'      => $now,
        ]);

        if (! $inserted) {
            return ['success' => false, 'message' => 'Could not create room booking.'];
        }

        $bookingId = (int) $this->getInsertID();
        if ($reference === null) {
            $reference = sprintf('RMB-%s-%04d', date('Y'), $bookingId);
            $this->update($bookingId, ['reference' => $reference]);
        }

        return [
            'success'    => true,
            'booking_id' => $bookingId,
            'reference'  => $reference,
            'room'       => $room,
        ];
    }

    public function syncForMeeting(
        int $organizationId,
        int $meetingId,
        ?int $roomId,
        int $actorId,
        string $title,
        string $startsAt,
        string $endsAt,
    ): array {
        if (! $this->db->tableExists($this->table)) {
            return ['success' => true, 'booking_id' => null];
        }

        $existing = $this->asArray()
            ->where('organization_id', $organizationId)
            ->where('meeting_id', $meetingId)
            ->where('status !=', 'cancelled')
            ->first();

        if ($roomId === null || $roomId <= 0) {
            if ($existing !== null) {
                $this->cancel($organizationId, (int) $existing['booking_id'], $actorId, 'Room removed during reschedule');
            }

            return ['success' => true, 'booking_id' => null];
        }

        if ($existing === null) {
            return $this->book([
                'organization_id' => $organizationId,
                'room_id'         => $roomId,
                'meeting_id'      => $meetingId,
                'booked_by'       => $actorId,
                'title'           => $title,
                'starts_at'       => $startsAt,
                'ends_at'         => $endsAt,
            ]);
        }

        if (! model(MeetingRoom::class)->isAvailable($organizationId, $roomId, $startsAt, $endsAt, (int) $existing['booking_id'])) {
            return ['success' => false, 'message' => 'Selected room is already booked during the new time window.'];
        }

        $this->update((int) $existing['booking_id'], [
            'room_id'    => $roomId,
            'title'      => mb_substr($title, 0, 200),
            'starts_at'  => $startsAt,
            'ends_at'    => $endsAt,
            'updated_at' => date('Y-m-d H:i:s'),
        ]);

        return [
            'success'    => true,
            'booking_id' => (int) $existing['booking_id'],
            'room'       => model(MeetingRoom::class)->find($roomId),
        ];
    }

    public function syncForAppointment(
        int $organizationId,
        int $appointmentId,
        ?int $roomId,
        int $actorId,
        string $title,
        string $startsAt,
        string $endsAt,
    ): array {
        if (! $this->db->tableExists($this->table)) {
            return ['success' => true, 'booking_id' => null];
        }

        $existing = $this->asArray()
            ->where('organization_id', $organizationId)
            ->where('appointment_id', $appointmentId)
            ->where('status !=', 'cancelled')
            ->first();

        if ($roomId === null || $roomId <= 0) {
            if ($existing !== null) {
                $this->cancel($organizationId, (int) $existing['booking_id'], $actorId, 'Room removed during reschedule');
            }

            return ['success' => true, 'booking_id' => null];
        }

        if ($existing === null) {
            return $this->book([
                'organization_id' => $organizationId,
                'room_id'         => $roomId,
                'appointment_id'  => $appointmentId,
                'booked_by'       => $actorId,
                'title'           => $title,
                'starts_at'       => $startsAt,
                'ends_at'         => $endsAt,
            ]);
        }

        if (! model(MeetingRoom::class)->isAvailable($organizationId, $roomId, $startsAt, $endsAt, (int) $existing['booking_id'])) {
            return ['success' => false, 'message' => 'Selected room is already booked during that window.'];
        }

        $this->update((int) $existing['booking_id'], [
            'room_id'    => $roomId,
            'title'      => mb_substr($title, 0, 200),
            'starts_at'  => $startsAt,
            'ends_at'    => $endsAt,
            'updated_at' => date('Y-m-d H:i:s'),
        ]);

        return ['success' => true, 'booking_id' => (int) $existing['booking_id']];
    }

    public function cancel(int $organizationId, int $bookingId, int $actorId, ?string $reason = null): bool
    {
        if (! $this->db->tableExists($this->table)) {
            return false;
        }

        $existing = $this->asArray()->where('organization_id', $organizationId)->find($bookingId);
        if ($existing === null || $existing['status'] === 'cancelled') {
            return false;
        }

        $now = date('Y-m-d H:i:s');

        return $this->update($bookingId, [
            'status'        => 'cancelled',
            'cancel_reason' => $reason !== null && trim($reason) !== '' ? mb_substr(trim($reason), 0, 255) : 'Cancelled',
            'cancelled_at'  => $now,
            'updated_at'    => $now,
        ]);
    }

    public function cancelForSource(int $organizationId, string $sourceColumn, int $sourceId, ?string $reason = null): void
    {
        if (! $this->db->tableExists($this->table) || ! in_array($sourceColumn, ['meeting_id', 'appointment_id'], true)) {
            return;
        }

        $now = date('Y-m-d H:i:s');
        $this->db->table($this->table)
            ->where('organization_id', $organizationId)
            ->where($sourceColumn, $sourceId)
            ->where('status !=', 'cancelled')
            ->update([
                'status'        => 'cancelled',
                'cancel_reason' => $reason ?? 'Parent schedule cancelled',
                'cancelled_at'  => $now,
                'updated_at'    => $now,
            ]);
    }

    public function getFiltered(int $organizationId, array $filters = []): array
    {
        if (! $this->db->tableExists($this->table)) {
            return [];
        }

        $builder = $this->db->table($this->table)
            ->select('room_bookings.*, meeting_rooms.name AS room_name, meeting_rooms.code AS room_code, meeting_rooms.floor_location, people.first_name AS booker_first_name, people.last_name AS booker_last_name')
            ->join('meeting_rooms', 'meeting_rooms.room_id = room_bookings.room_id', 'left')
            ->join('people', 'people.person_id = room_bookings.booked_by', 'left')
            ->where('room_bookings.organization_id', $organizationId);

        if (! empty($filters['room_id'])) {
            $builder->where('room_bookings.room_id', (int) $filters['room_id']);
        }
        if (! empty($filters['status'])) {
            $builder->where('room_bookings.status', (string) $filters['status']);
        }
        if (! empty($filters['date_from'])) {
            $builder->where('room_bookings.ends_at >=', (string) $filters['date_from']);
        }
        if (! empty($filters['date_to'])) {
            $builder->where('room_bookings.starts_at <=', (string) $filters['date_to']);
        }

        return $builder->orderBy('room_bookings.starts_at', 'DESC')->get()->getResultArray();
    }

    private function generateReference(int $organizationId): ?string
    {
        if (! $this->db->tableExists('document_sequences')) {
            return null;
        }

        try {
            $year = date('Y');

            return model(DocumentSequence::class)->nextNumber('room_booking', $organizationId, $year, 'RMB-' . $year . '-', 4);
        } catch (Throwable) {
            return null;
        }
    }

    private function normalizeDateTime(mixed $value): ?string
    {
        $raw = trim((string) ($value ?? ''));
        if ($raw === '') {
            return null;
        }

        $timestamp = strtotime(str_replace('T', ' ', $raw));

        return $timestamp === false ? null : date('Y-m-d H:i:s', $timestamp);
    }
}
