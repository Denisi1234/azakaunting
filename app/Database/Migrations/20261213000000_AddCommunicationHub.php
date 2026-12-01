<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddCommunicationHub extends Migration
{
    private function tableExists(string $table): bool
    {
        $realTable = $this->db->prefixTable($table);
        $row       = $this->db->query(
            'SELECT COUNT(*) AS cnt FROM information_schema.TABLES WHERE TABLE_SCHEMA = ? AND TABLE_NAME = ?',
            [$this->db->database, $realTable],
        )->getRow();

        return (int) ($row->cnt ?? 0) > 0;
    }

    private function columnExists(string $table, string $column): bool
    {
        $realTable = $this->db->prefixTable($table);
        $row       = $this->db->query(
            'SELECT COUNT(*) AS cnt FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = ? AND TABLE_NAME = ? AND COLUMN_NAME = ?',
            [$this->db->database, $realTable, $column],
        )->getRow();

        return (int) ($row->cnt ?? 0) > 0;
    }

    private function addColumnIfMissing(string $table, string $column, array $definition): void
    {
        if ($this->tableExists($table) && ! $this->columnExists($table, $column)) {
            $this->forge->addColumn($table, [$column => $definition]);
        }
    }

    public function up(): void
    {
        if (! $this->tableExists('conversations')) {
            $this->forge->addField([
                'conversation_id' => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'auto_increment' => true],
                'organization_id' => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true],
                'type'            => ['type' => 'VARCHAR', 'constraint' => 20, 'default' => 'direct'],
                'title'           => ['type' => 'VARCHAR', 'constraint' => 150, 'null' => true, 'default' => null],
                'description'     => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true, 'default' => null],
                'direct_key'      => ['type' => 'VARCHAR', 'constraint' => 40, 'null' => true, 'default' => null],
                'department_id'   => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'null' => true, 'default' => null],
                'created_by'      => ['type' => 'INT', 'constraint' => 10],
                'is_archived'     => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 0],
                'last_message_at' => ['type' => 'DATETIME', 'null' => true, 'default' => null],
                'created_at'      => ['type' => 'DATETIME'],
                'updated_at'      => ['type' => 'DATETIME', 'null' => true, 'default' => null],
            ]);
            $this->forge->addKey('conversation_id', true);
            $this->forge->addKey(['organization_id', 'type']);
            $this->forge->addUniqueKey(['organization_id', 'direct_key'], 'conversations_org_direct_uq');
            $this->forge->addUniqueKey(['organization_id', 'type', 'department_id'], 'conversations_org_dept_uq');
            $this->forge->createTable('conversations', true);
        }

        if (! $this->tableExists('conversation_participants')) {
            $this->forge->addField([
                'participant_id'       => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'auto_increment' => true],
                'organization_id'      => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true],
                'conversation_id'      => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true],
                'person_id'            => ['type' => 'INT', 'constraint' => 10],
                'role'                 => ['type' => 'VARCHAR', 'constraint' => 20, 'default' => 'member'],
                'last_read_message_id' => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'default' => 0],
                'is_muted'             => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 0],
                'joined_at'            => ['type' => 'DATETIME'],
                'left_at'              => ['type' => 'DATETIME', 'null' => true, 'default' => null],
            ]);
            $this->forge->addKey('participant_id', true);
            $this->forge->addUniqueKey(['conversation_id', 'person_id'], 'conversation_participants_uq');
            $this->forge->addKey(['organization_id', 'person_id']);
            $this->forge->createTable('conversation_participants', true);
        }

        if (! $this->tableExists('conversation_messages')) {
            $this->forge->addField([
                'message_id'        => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'auto_increment' => true],
                'organization_id'   => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true],
                'conversation_id'   => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true],
                'sender_id'         => ['type' => 'INT', 'constraint' => 10, 'null' => true, 'default' => null],
                'parent_message_id' => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'null' => true, 'default' => null],
                'body'              => ['type' => 'TEXT'],
                'is_system'         => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 0],
                'edited_at'         => ['type' => 'DATETIME', 'null' => true, 'default' => null],
                'deleted_at'        => ['type' => 'DATETIME', 'null' => true, 'default' => null],
                'created_at'        => ['type' => 'DATETIME'],
            ]);
            $this->forge->addKey('message_id', true);
            $this->forge->addKey(['organization_id', 'conversation_id', 'message_id']);
            $this->forge->createTable('conversation_messages', true);
        }

        if (! $this->tableExists('announcements')) {
            $this->forge->addField([
                'announcement_id'          => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'auto_increment' => true],
                'organization_id'          => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true],
                'title'                    => ['type' => 'VARCHAR', 'constraint' => 200],
                'body'                     => ['type' => 'TEXT'],
                'audience_type'            => ['type' => 'VARCHAR', 'constraint' => 20, 'default' => 'all'],
                'audience_id'              => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'null' => true, 'default' => null],
                'priority'                 => ['type' => 'VARCHAR', 'constraint' => 20, 'default' => 'normal'],
                'requires_acknowledgement' => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 0],
                'is_pinned'                => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 0],
                'send_email'               => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 0],
                'status'                   => ['type' => 'VARCHAR', 'constraint' => 20, 'default' => 'published'],
                'publish_at'               => ['type' => 'DATETIME'],
                'expires_at'               => ['type' => 'DATETIME', 'null' => true, 'default' => null],
                'notified_at'              => ['type' => 'DATETIME', 'null' => true, 'default' => null],
                'created_by'               => ['type' => 'INT', 'constraint' => 10],
                'created_at'               => ['type' => 'DATETIME'],
                'updated_at'               => ['type' => 'DATETIME', 'null' => true, 'default' => null],
            ]);
            $this->forge->addKey('announcement_id', true);
            $this->forge->addKey(['organization_id', 'status', 'publish_at']);
            $this->forge->createTable('announcements', true);
        }

        if (! $this->tableExists('announcement_reads')) {
            $this->forge->addField([
                'read_id'         => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'auto_increment' => true],
                'organization_id' => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true],
                'announcement_id' => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true],
                'person_id'       => ['type' => 'INT', 'constraint' => 10],
                'read_at'         => ['type' => 'DATETIME', 'null' => true, 'default' => null],
                'acknowledged_at' => ['type' => 'DATETIME', 'null' => true, 'default' => null],
            ]);
            $this->forge->addKey('read_id', true);
            $this->forge->addUniqueKey(['announcement_id', 'person_id'], 'announcement_reads_uq');
            $this->forge->createTable('announcement_reads', true);
        }

        if (! $this->tableExists('meeting_participants')) {
            $this->forge->addField([
                'participant_id'  => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'auto_increment' => true],
                'organization_id' => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true],
                'meeting_id'      => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true],
                'person_id'       => ['type' => 'INT', 'constraint' => 10],
                'is_required'     => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 1],
                'rsvp_status'     => ['type' => 'VARCHAR', 'constraint' => 20, 'default' => 'pending'],
                'rsvp_note'       => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true, 'default' => null],
                'invited_at'      => ['type' => 'DATETIME'],
                'responded_at'    => ['type' => 'DATETIME', 'null' => true, 'default' => null],
            ]);
            $this->forge->addKey('participant_id', true);
            $this->forge->addUniqueKey(['meeting_id', 'person_id'], 'meeting_participants_uq');
            $this->forge->addKey(['organization_id', 'person_id']);
            $this->forge->createTable('meeting_participants', true);
        }

        if (! $this->tableExists('email_outbox')) {
            $this->forge->addField([
                'outbox_id'       => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'auto_increment' => true],
                'organization_id' => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true],
                'to_person_id'    => ['type' => 'INT', 'constraint' => 10, 'null' => true, 'default' => null],
                'to_email'        => ['type' => 'VARCHAR', 'constraint' => 190, 'null' => true, 'default' => null],
                'subject'         => ['type' => 'VARCHAR', 'constraint' => 255],
                'body_html'       => ['type' => 'TEXT'],
                'source_type'     => ['type' => 'VARCHAR', 'constraint' => 40, 'null' => true, 'default' => null],
                'source_id'       => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'null' => true, 'default' => null],
                'status'          => ['type' => 'VARCHAR', 'constraint' => 20, 'default' => 'queued'],
                'attempts'        => ['type' => 'TINYINT', 'constraint' => 3, 'default' => 0],
                'last_error'      => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true, 'default' => null],
                'sent_at'         => ['type' => 'DATETIME', 'null' => true, 'default' => null],
                'created_at'      => ['type' => 'DATETIME'],
            ]);
            $this->forge->addKey('outbox_id', true);
            $this->forge->addKey(['organization_id', 'status']);
            $this->forge->createTable('email_outbox', true);
        }

        if (! $this->tableExists('notification_preferences')) {
            $this->forge->addField([
                'preference_id'   => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'auto_increment' => true],
                'organization_id' => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true],
                'person_id'       => ['type' => 'INT', 'constraint' => 10],
                'category'        => ['type' => 'VARCHAR', 'constraint' => 40],
                'in_app'          => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 1],
                'email'           => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 0],
                'updated_at'      => ['type' => 'DATETIME', 'null' => true, 'default' => null],
            ]);
            $this->forge->addKey('preference_id', true);
            $this->forge->addUniqueKey(['organization_id', 'person_id', 'category'], 'notification_preferences_uq');
            $this->forge->createTable('notification_preferences', true);
        }

        $this->addColumnIfMissing('notifications', 'organization_id', ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'null' => true, 'default' => null]);
        $this->addColumnIfMissing('notifications', 'category', ['type' => 'VARCHAR', 'constraint' => 40, 'default' => 'system']);
        $this->addColumnIfMissing('notifications', 'source_type', ['type' => 'VARCHAR', 'constraint' => 40, 'null' => true, 'default' => null]);
        $this->addColumnIfMissing('notifications', 'source_id', ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'null' => true, 'default' => null]);

        $this->addColumnIfMissing('meetings', 'agenda', ['type' => 'TEXT', 'null' => true, 'default' => null]);
        $this->addColumnIfMissing('meetings', 'ends_at', ['type' => 'DATETIME', 'null' => true, 'default' => null]);
        $this->addColumnIfMissing('meetings', 'meeting_type', ['type' => 'VARCHAR', 'constraint' => 20, 'default' => 'in_person']);
        $this->addColumnIfMissing('meetings', 'meeting_link', ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true, 'default' => null]);
        $this->addColumnIfMissing('meetings', 'department_id', ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'null' => true, 'default' => null]);
        $this->addColumnIfMissing('meetings', 'cancel_reason', ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true, 'default' => null]);
        $this->addColumnIfMissing('meetings', 'updated_at', ['type' => 'DATETIME', 'null' => true, 'default' => null]);
    }

    public function down(): void
    {
        foreach (['notification_preferences', 'email_outbox', 'meeting_participants', 'announcement_reads', 'announcements', 'conversation_messages', 'conversation_participants', 'conversations'] as $table) {
            $this->forge->dropTable($table, true);
        }

        foreach (['organization_id', 'category', 'source_type', 'source_id'] as $column) {
            if ($this->tableExists('notifications') && $this->columnExists('notifications', $column)) {
                $this->forge->dropColumn('notifications', $column);
            }
        }

        foreach (['agenda', 'ends_at', 'meeting_type', 'meeting_link', 'department_id', 'cancel_reason', 'updated_at'] as $column) {
            if ($this->tableExists('meetings') && $this->columnExists('meetings', $column)) {
                $this->forge->dropColumn('meetings', $column);
            }
        }
    }
}
