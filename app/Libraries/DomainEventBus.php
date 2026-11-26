<?php

namespace App\Libraries;

use CodeIgniter\Database\BaseConnection;
use Config\Database;

class DomainEventBus
{
    private BaseConnection $db;
    private array $listeners = [];

    public function __construct(?BaseConnection $db = null)
    {
        $this->db = $db ?? Database::connect();
    }

    public function subscribe(string $eventName, callable $listener): void
    {
        $this->listeners[$eventName][] = $listener;
    }

    public function publish(int $organizationId, string $eventName, array $payload): int
    {
        $now = date('Y-m-d H:i:s');
        $this->db->table('domain_events')->insert([
            'organization_id' => $organizationId,
            'event_name'      => $eventName,
            'payload_json'    => json_encode($payload),
            'status'          => 'pending',
            'created_at'      => $now,
        ]);

        $eventId = (int) $this->db->insertID();

        foreach ($this->listeners[$eventName] ?? [] as $listener) {
            $listener($payload, $organizationId);
        }

        $this->db->table('domain_events')
            ->where('event_id', $eventId)
            ->update([
                'status'        => 'dispatched',
                'dispatched_at' => date('Y-m-d H:i:s'),
            ]);

        return $eventId;
    }
}
