<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddCustomerServiceEngine extends Migration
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
        if (! $this->tableExists('service_sla_policies')) {
            $this->forge->addField([
                'sla_policy_id'            => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'auto_increment' => true],
                'organization_id'          => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true],
                'code'                     => ['type' => 'VARCHAR', 'constraint' => 40],
                'name'                     => ['type' => 'VARCHAR', 'constraint' => 150],
                'case_type'                => ['type' => 'VARCHAR', 'constraint' => 30, 'null' => true, 'default' => null],
                'priority'                 => ['type' => 'VARCHAR', 'constraint' => 20, 'null' => true, 'default' => null],
                'first_response_minutes'   => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'default' => 60],
                'resolution_minutes'       => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'default' => 1440],
                'escalation_after_minutes' => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'null' => true, 'default' => null],
                'default_department_id'    => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'null' => true, 'default' => null],
                'default_escalation_to'    => ['type' => 'INT', 'constraint' => 10, 'null' => true, 'default' => null],
                'business_hours_only'      => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 0],
                'is_default'               => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 0],
                'is_active'                => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 1],
                'created_by'               => ['type' => 'INT', 'constraint' => 10, 'null' => true, 'default' => null],
                'created_at'               => ['type' => 'DATETIME'],
                'updated_at'               => ['type' => 'DATETIME', 'null' => true, 'default' => null],
            ]);
            $this->forge->addKey('sla_policy_id', true);
            $this->forge->addUniqueKey(['organization_id', 'code'], 'service_sla_policies_org_code_uq');
            $this->forge->addKey(['organization_id', 'case_type', 'priority']);
            $this->forge->createTable('service_sla_policies', true);
        }

        if ($this->tableExists('service_tickets')) {
            $columns = [
                'ticket_number'         => ['type' => 'VARCHAR', 'constraint' => 40, 'null' => true, 'default' => null],
                'tracking_code'         => ['type' => 'VARCHAR', 'constraint' => 24, 'null' => true, 'default' => null],
                'party_type'            => ['type' => 'VARCHAR', 'constraint' => 30, 'default' => 'customer'],
                'customer_id'           => ['type' => 'INT', 'constraint' => 10, 'null' => true, 'default' => null],
                'visitor_id'            => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'null' => true, 'default' => null],
                'visit_id'              => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'null' => true, 'default' => null],
                'lead_id'               => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'null' => true, 'default' => null],
                'sale_id'               => ['type' => 'INT', 'constraint' => 10, 'null' => true, 'default' => null],
                'requester_name'        => ['type' => 'VARCHAR', 'constraint' => 150, 'null' => true, 'default' => null],
                'requester_email'       => ['type' => 'VARCHAR', 'constraint' => 150, 'null' => true, 'default' => null],
                'requester_phone'       => ['type' => 'VARCHAR', 'constraint' => 40, 'null' => true, 'default' => null],
                'requester_company'     => ['type' => 'VARCHAR', 'constraint' => 150, 'null' => true, 'default' => null],
                'channel'               => ['type' => 'VARCHAR', 'constraint' => 30, 'default' => 'portal'],
                'category'              => ['type' => 'VARCHAR', 'constraint' => 60, 'default' => 'general'],
                'severity'              => ['type' => 'VARCHAR', 'constraint' => 20, 'default' => 'moderate'],
                'sla_policy_id'         => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'null' => true, 'default' => null],
                'first_response_due_at' => ['type' => 'DATETIME', 'null' => true, 'default' => null],
                'first_responded_at'    => ['type' => 'DATETIME', 'null' => true, 'default' => null],
                'resolution_due_at'     => ['type' => 'DATETIME', 'null' => true, 'default' => null],
                'sla_status'            => ['type' => 'VARCHAR', 'constraint' => 30, 'default' => 'on_track'],
                'sla_breached'          => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 0],
                'assigned_by'           => ['type' => 'INT', 'constraint' => 10, 'null' => true, 'default' => null],
                'assigned_at'           => ['type' => 'DATETIME', 'null' => true, 'default' => null],
                'escalation_level'      => ['type' => 'TINYINT', 'constraint' => 3, 'unsigned' => true, 'default' => 0],
                'escalated_to'          => ['type' => 'INT', 'constraint' => 10, 'null' => true, 'default' => null],
                'escalated_at'          => ['type' => 'DATETIME', 'null' => true, 'default' => null],
                'root_cause'            => ['type' => 'VARCHAR', 'constraint' => 150, 'null' => true, 'default' => null],
                'resolution_summary'    => ['type' => 'TEXT', 'null' => true, 'default' => null],
                'preventive_action'     => ['type' => 'TEXT', 'null' => true, 'default' => null],
                'resolved_by'           => ['type' => 'INT', 'constraint' => 10, 'null' => true, 'default' => null],
                'closed_at'             => ['type' => 'DATETIME', 'null' => true, 'default' => null],
                'closed_by'             => ['type' => 'INT', 'constraint' => 10, 'null' => true, 'default' => null],
                'reopened_count'        => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'default' => 0],
                'feedback_requested_at' => ['type' => 'DATETIME', 'null' => true, 'default' => null],
                'feedback_submitted_at' => ['type' => 'DATETIME', 'null' => true, 'default' => null],
                'csat_score'            => ['type' => 'TINYINT', 'constraint' => 3, 'unsigned' => true, 'null' => true, 'default' => null],
                'updated_at'            => ['type' => 'DATETIME', 'null' => true, 'default' => null],
            ];

            foreach ($columns as $column => $definition) {
                $this->addColumnIfMissing('service_tickets', $column, $definition);
            }
        }

        if (! $this->tableExists('service_ticket_updates')) {
            $this->forge->addField([
                'update_id'       => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'auto_increment' => true],
                'organization_id' => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true],
                'ticket_id'       => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true],
                'actor_type'      => ['type' => 'VARCHAR', 'constraint' => 30, 'default' => 'staff'],
                'actor_id'        => ['type' => 'INT', 'constraint' => 10, 'null' => true, 'default' => null],
                'actor_name'      => ['type' => 'VARCHAR', 'constraint' => 150, 'null' => true, 'default' => null],
                'update_type'     => ['type' => 'VARCHAR', 'constraint' => 40, 'default' => 'comment'],
                'is_internal'     => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 0],
                'status_from'     => ['type' => 'VARCHAR', 'constraint' => 30, 'null' => true, 'default' => null],
                'status_to'       => ['type' => 'VARCHAR', 'constraint' => 30, 'null' => true, 'default' => null],
                'body'            => ['type' => 'TEXT'],
                'created_at'      => ['type' => 'DATETIME'],
            ]);
            $this->forge->addKey('update_id', true);
            $this->forge->addKey(['organization_id', 'ticket_id', 'created_at']);
            $this->forge->createTable('service_ticket_updates', true);
        }

        if (! $this->tableExists('service_ticket_escalations')) {
            $this->forge->addField([
                'escalation_id'              => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'auto_increment' => true],
                'organization_id'            => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true],
                'ticket_id'                  => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true],
                'from_level'                 => ['type' => 'TINYINT', 'constraint' => 3, 'unsigned' => true, 'default' => 0],
                'to_level'                   => ['type' => 'TINYINT', 'constraint' => 3, 'unsigned' => true, 'default' => 1],
                'escalated_from_employee_id' => ['type' => 'INT', 'constraint' => 10, 'null' => true, 'default' => null],
                'escalated_to_employee_id'   => ['type' => 'INT', 'constraint' => 10, 'null' => true, 'default' => null],
                'escalated_to_department_id' => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'null' => true, 'default' => null],
                'trigger_type'               => ['type' => 'VARCHAR', 'constraint' => 30, 'default' => 'manual'],
                'reason'                     => ['type' => 'TEXT'],
                'escalated_by'               => ['type' => 'INT', 'constraint' => 10, 'null' => true, 'default' => null],
                'acknowledged_at'            => ['type' => 'DATETIME', 'null' => true, 'default' => null],
                'acknowledged_by'            => ['type' => 'INT', 'constraint' => 10, 'null' => true, 'default' => null],
                'created_at'                 => ['type' => 'DATETIME'],
            ]);
            $this->forge->addKey('escalation_id', true);
            $this->forge->addKey(['organization_id', 'ticket_id']);
            $this->forge->createTable('service_ticket_escalations', true);
        }

        if (! $this->tableExists('service_ticket_feedback')) {
            $this->forge->addField([
                'feedback_id'                   => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'auto_increment' => true],
                'organization_id'               => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true],
                'ticket_id'                     => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true],
                'customer_id'                   => ['type' => 'INT', 'constraint' => 10, 'null' => true, 'default' => null],
                'visitor_id'                    => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'null' => true, 'default' => null],
                'respondent_name'               => ['type' => 'VARCHAR', 'constraint' => 150, 'null' => true, 'default' => null],
                'respondent_email'              => ['type' => 'VARCHAR', 'constraint' => 150, 'null' => true, 'default' => null],
                'channel'                       => ['type' => 'VARCHAR', 'constraint' => 30, 'default' => 'portal'],
                'overall_rating'                => ['type' => 'TINYINT', 'constraint' => 3, 'unsigned' => true],
                'response_speed_rating'         => ['type' => 'TINYINT', 'constraint' => 3, 'unsigned' => true, 'null' => true, 'default' => null],
                'resolution_quality_rating'     => ['type' => 'TINYINT', 'constraint' => 3, 'unsigned' => true, 'null' => true, 'default' => null],
                'would_recommend'               => ['type' => 'TINYINT', 'constraint' => 3, 'unsigned' => true, 'null' => true, 'default' => null],
                'issue_resolved_satisfactorily' => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 1],
                'comments'                      => ['type' => 'TEXT', 'null' => true, 'default' => null],
                'follow_up_required'            => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 0],
                'follow_up_notes'               => ['type' => 'TEXT', 'null' => true, 'default' => null],
                'submitted_at'                  => ['type' => 'DATETIME'],
                'created_at'                    => ['type' => 'DATETIME'],
            ]);
            $this->forge->addKey('feedback_id', true);
            $this->forge->addKey(['organization_id', 'ticket_id']);
            $this->forge->addKey(['organization_id', 'overall_rating']);
            $this->forge->createTable('service_ticket_feedback', true);
        }
    }

    public function down(): void
    {
        foreach ([
            'service_ticket_feedback',
            'service_ticket_escalations',
            'service_ticket_updates',
            'service_sla_policies',
        ] as $table) {
            $this->forge->dropTable($table, true);
        }

        $addedColumns = [
            'ticket_number', 'tracking_code', 'party_type', 'customer_id', 'visitor_id', 'visit_id',
            'lead_id', 'sale_id', 'requester_name', 'requester_email', 'requester_phone',
            'requester_company', 'channel', 'category', 'severity', 'sla_policy_id',
            'first_response_due_at', 'first_responded_at', 'resolution_due_at', 'sla_status',
            'sla_breached', 'assigned_by', 'assigned_at', 'escalation_level', 'escalated_to',
            'escalated_at', 'root_cause', 'resolution_summary', 'preventive_action', 'resolved_by',
            'closed_at', 'closed_by', 'reopened_count', 'feedback_requested_at',
            'feedback_submitted_at', 'csat_score', 'updated_at',
        ];

        foreach ($addedColumns as $column) {
            if ($this->tableExists('service_tickets') && $this->columnExists('service_tickets', $column)) {
                $this->forge->dropColumn('service_tickets', $column);
            }
        }
    }
}
