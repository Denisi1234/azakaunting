<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddTaskManagementEngine extends Migration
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
        if ($this->tableExists('tasks')) {
            $taskColumns = [
                'task_number'      => ['type' => 'VARCHAR', 'constraint' => 40, 'null' => true, 'default' => null],
                'description'      => ['type' => 'TEXT', 'null' => true, 'default' => null],
                'priority'         => ['type' => 'VARCHAR', 'constraint' => 20, 'default' => 'normal'],
                'progress_percent' => ['type' => 'TINYINT', 'constraint' => 3, 'default' => 0],
                'created_by'       => ['type' => 'INT', 'constraint' => 10, 'null' => true, 'default' => null],
                'verified_by'      => ['type' => 'INT', 'constraint' => 10, 'null' => true, 'default' => null],
                'verified_at'      => ['type' => 'DATETIME', 'null' => true, 'default' => null],
                'completed_at'     => ['type' => 'DATETIME', 'null' => true, 'default' => null],
                'updated_at'       => ['type' => 'DATETIME', 'null' => true, 'default' => null],
            ];

            foreach ($taskColumns as $column => $definition) {
                $this->addColumnIfMissing('tasks', $column, $definition);
            }
        }

        if (! $this->tableExists('task_comments')) {
            $this->forge->addField([
                'comment_id'      => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'auto_increment' => true],
                'organization_id' => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true],
                'task_id'         => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true],
                'author_id'       => ['type' => 'INT', 'constraint' => 10],
                'comment'         => ['type' => 'TEXT'],
                'created_at'      => ['type' => 'DATETIME'],
            ]);
            $this->forge->addKey('comment_id', true);
            $this->forge->addKey(['organization_id', 'task_id']);
            $this->forge->createTable('task_comments', true);
        }

        if ($this->tableExists('documents')) {
            $this->addColumnIfMissing('documents', 'original_name', ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true, 'default' => null]);
            $this->addColumnIfMissing('documents', 'mime_type', ['type' => 'VARCHAR', 'constraint' => 100, 'null' => true, 'default' => null]);
            $this->addColumnIfMissing('documents', 'size_bytes', ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'default' => 0]);
        }
    }

    public function down(): void
    {
        $this->forge->dropTable('task_comments', true);
    }
}
