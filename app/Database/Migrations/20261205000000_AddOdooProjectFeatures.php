<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddOdooProjectFeatures extends Migration
{
    public function up(): void
    {
        if ($this->db->tableExists('projects')) {
            $projectFields = [];
            if (! $this->db->fieldExists('is_favorite', 'projects')) {
                $projectFields['is_favorite'] = ['type' => 'TINYINT', 'constraint' => 1, 'default' => 0];
            }
            if (! $this->db->fieldExists('email_alias', 'projects')) {
                $projectFields['email_alias'] = ['type' => 'VARCHAR', 'constraint' => 150, 'null' => true];
            }
            if (! $this->db->fieldExists('rating_avg', 'projects')) {
                $projectFields['rating_avg'] = ['type' => 'DECIMAL', 'constraint' => '4,2', 'default' => 0];
            }
            if (! $this->db->fieldExists('rating_count', 'projects')) {
                $projectFields['rating_count'] = ['type' => 'INT', 'constraint' => 11, 'default' => 0];
            }
            if (! $this->db->fieldExists('tags', 'projects')) {
                $projectFields['tags'] = ['type' => 'TEXT', 'null' => true];
            }
            if ($projectFields !== []) {
                $this->forge->addColumn('projects', $projectFields);
            }
        }

        if ($this->db->tableExists('project_tasks')) {
            $taskFields = [];
            if (! $this->db->fieldExists('title', 'project_tasks')) {
                $taskFields['title'] = ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true];
            }
            if (! $this->db->fieldExists('stage', 'project_tasks')) {
                $taskFields['stage'] = ['type' => 'VARCHAR', 'constraint' => 50, 'default' => 'Inbox'];
            }
            if (! $this->db->fieldExists('status', 'project_tasks')) {
                $taskFields['status'] = ['type' => 'VARCHAR', 'constraint' => 50, 'default' => 'In Progress'];
            }
            if (! $this->db->fieldExists('priority', 'project_tasks')) {
                $taskFields['priority'] = ['type' => 'TINYINT', 'constraint' => 1, 'default' => 0];
            }
            if (! $this->db->fieldExists('deadline', 'project_tasks')) {
                $taskFields['deadline'] = ['type' => 'DATE', 'null' => true];
            }
            if (! $this->db->fieldExists('tags', 'project_tasks')) {
                $taskFields['tags'] = ['type' => 'TEXT', 'null' => true];
            }
            if (! $this->db->fieldExists('assignees', 'project_tasks')) {
                $taskFields['assignees'] = ['type' => 'TEXT', 'null' => true];
            }
            if (! $this->db->fieldExists('parent_task_id', 'project_tasks')) {
                $taskFields['parent_task_id'] = ['type' => 'INT', 'constraint' => 11, 'null' => true];
            }
            if ($taskFields !== []) {
                $this->forge->addColumn('project_tasks', $taskFields);
            }
        }

        if (! $this->db->tableExists('project_task_messages')) {
            $this->forge->addField([
                'message_id' => [
                    'type'           => 'INT',
                    'constraint'     => 11,
                    'unsigned'       => true,
                    'auto_increment' => true,
                ],
                'task_id' => [
                    'type'       => 'INT',
                    'constraint' => 11,
                ],
                'employee_id' => [
                    'type'       => 'INT',
                    'constraint' => 11,
                    'null'       => true,
                ],
                'message_type' => [
                    'type'       => 'VARCHAR',
                    'constraint' => 30,
                    'default'    => 'comment',
                ],
                'activity_type' => [
                    'type'       => 'VARCHAR',
                    'constraint' => 60,
                    'null'       => true,
                ],
                'activity_due_date' => [
                    'type' => 'DATE',
                    'null' => true,
                ],
                'activity_done' => [
                    'type'       => 'TINYINT',
                    'constraint' => 1,
                    'default'    => 0,
                ],
                'body' => [
                    'type' => 'TEXT',
                ],
                'created_at' => [
                    'type' => 'DATETIME',
                    'null' => true,
                ],
            ]);
            $this->forge->addKey('message_id', true);
            $this->forge->addKey('task_id');
            $this->forge->createTable('project_task_messages', true);
        }
    }

    public function down(): void
    {
        if ($this->db->tableExists('project_task_messages')) {
            $this->forge->dropTable('project_task_messages', true);
        }
    }
}
