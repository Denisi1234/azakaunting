<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddWorkflowManagementEngine extends Migration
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
        if ($this->tableExists('approval_workflows')) {
            $workflowColumns = [
                'name'                 => ['type' => 'VARCHAR', 'constraint' => 150, 'null' => true, 'default' => null],
                'entity_type'          => ['type' => 'VARCHAR', 'constraint' => 60, 'default' => 'universal_request'],
                'priority'             => ['type' => 'INT', 'constraint' => 5, 'default' => 10],
                'conditions_json'      => ['type' => 'TEXT', 'null' => true, 'default' => null],
                'hierarchy_mode'       => ['type' => 'VARCHAR', 'constraint' => 30, 'default' => 'explicit'],
                'max_hierarchy_levels' => ['type' => 'INT', 'constraint' => 5, 'default' => 3],
                'allow_resubmission'   => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 1],
                'max_resubmissions'    => ['type' => 'INT', 'constraint' => 5, 'default' => 3],
                'created_at'           => ['type' => 'DATETIME', 'null' => true, 'default' => null],
                'updated_at'           => ['type' => 'DATETIME', 'null' => true, 'default' => null],
            ];

            foreach ($workflowColumns as $column => $definition) {
                $this->addColumnIfMissing('approval_workflows', $column, $definition);
            }
        }

        if ($this->tableExists('approval_steps')) {
            $stepColumns = [
                'step_name'            => ['type' => 'VARCHAR', 'constraint' => 120, 'null' => true, 'default' => null],
                'assignment_strategy'  => ['type' => 'VARCHAR', 'constraint' => 40, 'default' => 'role'],
                'approver_position_id' => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'null' => true, 'default' => null],
                'condition_json'       => ['type' => 'TEXT', 'null' => true, 'default' => null],
                'min_approvals'        => ['type' => 'INT', 'constraint' => 5, 'default' => 1],
                'sla_hours'            => ['type' => 'INT', 'constraint' => 5, 'default' => 24],
                'escalate_after_hours' => ['type' => 'INT', 'constraint' => 5, 'null' => true, 'default' => null],
                'escalate_to_user_id'  => ['type' => 'INT', 'constraint' => 10, 'null' => true, 'default' => null],
                'escalate_to_role'     => ['type' => 'VARCHAR', 'constraint' => 80, 'null' => true, 'default' => null],
            ];

            foreach ($stepColumns as $column => $definition) {
                $this->addColumnIfMissing('approval_steps', $column, $definition);
            }
        }

        if ($this->tableExists('delegated_authorities')) {
            $delegationColumns = [
                'request_type' => ['type' => 'VARCHAR', 'constraint' => 60, 'null' => true, 'default' => null],
                'max_amount'   => ['type' => 'DECIMAL', 'constraint' => '15,2', 'null' => true, 'default' => null],
                'reason'       => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true, 'default' => null],
                'is_active'    => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 1],
                'revoked_at'   => ['type' => 'DATETIME', 'null' => true, 'default' => null],
                'created_at'   => ['type' => 'DATETIME', 'null' => true, 'default' => null],
            ];

            foreach ($delegationColumns as $column => $definition) {
                $this->addColumnIfMissing('delegated_authorities', $column, $definition);
            }
        }

        if ($this->tableExists('approval_records')) {
            $recordColumns = [
                'instance_id'     => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'null' => true, 'default' => null],
                'organization_id' => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'default' => 1],
                'on_behalf_of_id' => ['type' => 'INT', 'constraint' => 10, 'null' => true, 'default' => null],
                'delegation_id'   => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'null' => true, 'default' => null],
                'revision_no'     => ['type' => 'INT', 'constraint' => 5, 'default' => 1],
            ];

            foreach ($recordColumns as $column => $definition) {
                $this->addColumnIfMissing('approval_records', $column, $definition);
            }
        }

        if ($this->tableExists('universal_requests')) {
            $requestColumns = [
                'workflow_instance_id' => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'null' => true, 'default' => null],
                'revision_no'          => ['type' => 'INT', 'constraint' => 5, 'default' => 1],
                'rejection_reason'     => ['type' => 'TEXT', 'null' => true, 'default' => null],
            ];

            foreach ($requestColumns as $column => $definition) {
                $this->addColumnIfMissing('universal_requests', $column, $definition);
            }
        }

        if (! $this->tableExists('workflow_instances')) {
            $this->forge->addField([
                'instance_id'        => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'auto_increment' => true],
                'organization_id'    => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true],
                'workflow_id'        => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'null' => true, 'default' => null],
                'entity_type'        => ['type' => 'VARCHAR', 'constraint' => 60],
                'entity_id'          => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true],
                'request_type'       => ['type' => 'VARCHAR', 'constraint' => 60],
                'requester_id'       => ['type' => 'INT', 'constraint' => 10],
                'department_id'      => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'null' => true, 'default' => null],
                'amount'             => ['type' => 'DECIMAL', 'constraint' => '15,2', 'default' => '0.00'],
                'priority'           => ['type' => 'VARCHAR', 'constraint' => 20, 'default' => 'normal'],
                'context_json'       => ['type' => 'TEXT', 'null' => true, 'default' => null],
                'status'             => ['type' => 'VARCHAR', 'constraint' => 30, 'default' => 'pending'],
                'current_step_order' => ['type' => 'INT', 'constraint' => 5, 'default' => 1],
                'total_steps'        => ['type' => 'INT', 'constraint' => 5, 'default' => 1],
                'revision_no'        => ['type' => 'INT', 'constraint' => 5, 'default' => 1],
                'resubmitted_at'     => ['type' => 'DATETIME', 'null' => true, 'default' => null],
                'completed_at'       => ['type' => 'DATETIME', 'null' => true, 'default' => null],
                'created_at'         => ['type' => 'DATETIME'],
                'updated_at'         => ['type' => 'DATETIME', 'null' => true, 'default' => null],
            ]);
            $this->forge->addKey('instance_id', true);
            $this->forge->addKey(['organization_id', 'status']);
            $this->forge->addKey(['entity_type', 'entity_id']);
            $this->forge->createTable('workflow_instances', true);
        }

        if (! $this->tableExists('workflow_instance_steps')) {
            $this->forge->addField([
                'instance_step_id'      => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'auto_increment' => true],
                'instance_id'           => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true],
                'organization_id'       => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true],
                'revision_no'           => ['type' => 'INT', 'constraint' => 5, 'default' => 1],
                'step_order'            => ['type' => 'INT', 'constraint' => 5],
                'step_name'             => ['type' => 'VARCHAR', 'constraint' => 120, 'null' => true, 'default' => null],
                'approver_role'         => ['type' => 'VARCHAR', 'constraint' => 80, 'null' => true, 'default' => null],
                'assignment_strategy'   => ['type' => 'VARCHAR', 'constraint' => 40, 'default' => 'role'],
                'assigned_approver_id'  => ['type' => 'INT', 'constraint' => 10, 'null' => true, 'default' => null],
                'effective_approver_id' => ['type' => 'INT', 'constraint' => 10, 'null' => true, 'default' => null],
                'delegation_id'         => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'null' => true, 'default' => null],
                'escalated_from_id'     => ['type' => 'INT', 'constraint' => 10, 'null' => true, 'default' => null],
                'escalate_to_user_id'   => ['type' => 'INT', 'constraint' => 10, 'null' => true, 'default' => null],
                'escalate_to_role'      => ['type' => 'VARCHAR', 'constraint' => 80, 'null' => true, 'default' => null],
                'sla_hours'             => ['type' => 'INT', 'constraint' => 5, 'default' => 24],
                'status'                => ['type' => 'VARCHAR', 'constraint' => 30, 'default' => 'waiting'],
                'due_at'                => ['type' => 'DATETIME', 'null' => true, 'default' => null],
                'escalation_count'      => ['type' => 'INT', 'constraint' => 5, 'default' => 0],
                'last_escalated_at'     => ['type' => 'DATETIME', 'null' => true, 'default' => null],
                'decided_by'            => ['type' => 'INT', 'constraint' => 10, 'null' => true, 'default' => null],
                'decision_comment'      => ['type' => 'TEXT', 'null' => true, 'default' => null],
                'decided_at'            => ['type' => 'DATETIME', 'null' => true, 'default' => null],
                'created_at'            => ['type' => 'DATETIME'],
                'updated_at'            => ['type' => 'DATETIME', 'null' => true, 'default' => null],
            ]);
            $this->forge->addKey('instance_step_id', true);
            $this->forge->addKey(['instance_id', 'revision_no', 'step_order']);
            $this->forge->addKey(['organization_id', 'status', 'assigned_approver_id']);
            $this->forge->addKey(['organization_id', 'status', 'due_at']);
            $this->forge->createTable('workflow_instance_steps', true);
        }

        if (! $this->tableExists('workflow_history')) {
            $this->forge->addField([
                'history_id'      => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'auto_increment' => true],
                'organization_id' => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true],
                'instance_id'     => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'null' => true, 'default' => null],
                'entity_type'     => ['type' => 'VARCHAR', 'constraint' => 60],
                'entity_id'       => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true],
                'revision_no'     => ['type' => 'INT', 'constraint' => 5, 'default' => 1],
                'step_order'      => ['type' => 'INT', 'constraint' => 5, 'null' => true, 'default' => null],
                'event_type'      => ['type' => 'VARCHAR', 'constraint' => 50],
                'actor_id'        => ['type' => 'INT', 'constraint' => 10, 'null' => true, 'default' => null],
                'on_behalf_of_id' => ['type' => 'INT', 'constraint' => 10, 'null' => true, 'default' => null],
                'from_status'     => ['type' => 'VARCHAR', 'constraint' => 30, 'null' => true, 'default' => null],
                'to_status'       => ['type' => 'VARCHAR', 'constraint' => 30, 'null' => true, 'default' => null],
                'summary'         => ['type' => 'VARCHAR', 'constraint' => 255],
                'metadata_json'   => ['type' => 'TEXT', 'null' => true, 'default' => null],
                'created_at'      => ['type' => 'DATETIME'],
            ]);
            $this->forge->addKey('history_id', true);
            $this->forge->addKey(['organization_id', 'entity_type', 'entity_id']);
            $this->forge->addKey(['instance_id', 'history_id']);
            $this->forge->addKey(['organization_id', 'event_type']);
            $this->forge->createTable('workflow_history', true);
        }
    }

    public function down(): void
    {
        foreach (['workflow_history', 'workflow_instance_steps', 'workflow_instances'] as $table) {
            $this->forge->dropTable($table, true);
        }
    }
}
