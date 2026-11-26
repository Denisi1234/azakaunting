<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddDocumentManagementEngine extends Migration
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
        if (! $this->tableExists('document_categories')) {
            $this->forge->addField([
                'category_id'           => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'auto_increment' => true],
                'organization_id'       => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'default' => 1],
                'parent_category_id'    => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'null' => true, 'default' => null],
                'code'                  => ['type' => 'VARCHAR', 'constraint' => 40],
                'name'                  => ['type' => 'VARCHAR', 'constraint' => 120],
                'number_prefix'         => ['type' => 'VARCHAR', 'constraint' => 40, 'default' => 'DOC'],
                'retention_days'        => ['type' => 'INT', 'constraint' => 6, 'default' => 2555],
                'default_reminder_days' => ['type' => 'INT', 'constraint' => 5, 'default' => 30],
                'requires_approval'     => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 0],
                'description'           => ['type' => 'TEXT', 'null' => true, 'default' => null],
                'is_active'             => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 1],
                'created_at'            => ['type' => 'DATETIME', 'null' => true, 'default' => null],
            ]);
            $this->forge->addKey('category_id', true);
            $this->forge->addUniqueKey(['organization_id', 'code'], 'document_categories_org_code_uq');
            $this->forge->addKey(['organization_id', 'parent_category_id']);
            $this->forge->createTable('document_categories', true);

            $now = date('Y-m-d H:i:s');
            $this->db->table('document_categories')->insertBatch([
                ['organization_id' => 1, 'code' => 'POL', 'name' => 'Policies & Procedures', 'number_prefix' => 'POL', 'retention_days' => 2555, 'default_reminder_days' => 30, 'requires_approval' => 1, 'is_active' => 1, 'created_at' => $now],
                ['organization_id' => 1, 'code' => 'CTR', 'name' => 'Contracts & Agreements', 'number_prefix' => 'CTR', 'retention_days' => 3650, 'default_reminder_days' => 60, 'requires_approval' => 1, 'is_active' => 1, 'created_at' => $now],
                ['organization_id' => 1, 'code' => 'SOP', 'name' => 'Standard Operating Procedures', 'number_prefix' => 'SOP', 'retention_days' => 1825, 'default_reminder_days' => 30, 'requires_approval' => 1, 'is_active' => 1, 'created_at' => $now],
                ['organization_id' => 1, 'code' => 'FIN', 'name' => 'Financial & Tax Records', 'number_prefix' => 'FIN', 'retention_days' => 2555, 'default_reminder_days' => 30, 'requires_approval' => 1, 'is_active' => 1, 'created_at' => $now],
                ['organization_id' => 1, 'code' => 'HR', 'name' => 'HR & Personnel', 'number_prefix' => 'HRD', 'retention_days' => 2555, 'default_reminder_days' => 30, 'requires_approval' => 0, 'is_active' => 1, 'created_at' => $now],
                ['organization_id' => 1, 'code' => 'LIC', 'name' => 'Licenses & Compliance', 'number_prefix' => 'LIC', 'retention_days' => 3650, 'default_reminder_days' => 45, 'requires_approval' => 1, 'is_active' => 1, 'created_at' => $now],
                ['organization_id' => 1, 'code' => 'GEN', 'name' => 'General Documents', 'number_prefix' => 'DOC', 'retention_days' => 1095, 'default_reminder_days' => 14, 'requires_approval' => 0, 'is_active' => 1, 'created_at' => $now],
            ]);
        }

        if (! $this->tableExists('document_templates')) {
            $this->forge->addField([
                'template_id'         => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'auto_increment' => true],
                'organization_id'     => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'default' => 1],
                'category_id'         => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'null' => true, 'default' => null],
                'code'                => ['type' => 'VARCHAR', 'constraint' => 50],
                'name'                => ['type' => 'VARCHAR', 'constraint' => 150],
                'description'         => ['type' => 'TEXT', 'null' => true, 'default' => null],
                'body_template'       => ['type' => 'LONGTEXT', 'null' => true, 'default' => null],
                'placeholders_json'   => ['type' => 'TEXT', 'null' => true, 'default' => null],
                'file_path'           => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true, 'default' => null],
                'original_name'       => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true, 'default' => null],
                'mime_type'           => ['type' => 'VARCHAR', 'constraint' => 100, 'null' => true, 'default' => null],
                'default_visibility'  => ['type' => 'VARCHAR', 'constraint' => 30, 'default' => 'department'],
                'requires_approval'   => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 1],
                'default_expiry_days' => ['type' => 'INT', 'constraint' => 5, 'null' => true, 'default' => null],
                'is_active'           => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 1],
                'created_by'          => ['type' => 'INT', 'constraint' => 10, 'null' => true, 'default' => null],
                'created_at'          => ['type' => 'DATETIME', 'null' => true, 'default' => null],
                'updated_at'          => ['type' => 'DATETIME', 'null' => true, 'default' => null],
            ]);
            $this->forge->addKey('template_id', true);
            $this->forge->addUniqueKey(['organization_id', 'code'], 'document_templates_org_code_uq');
            $this->forge->addKey(['organization_id', 'category_id']);
            $this->forge->createTable('document_templates', true);
        }

        if ($this->tableExists('documents')) {
            $documentColumns = [
                'document_number'       => ['type' => 'VARCHAR', 'constraint' => 60, 'null' => true, 'default' => null],
                'title'                 => ['type' => 'VARCHAR', 'constraint' => 200, 'null' => true, 'default' => null],
                'description'           => ['type' => 'TEXT', 'null' => true, 'default' => null],
                'category_id'           => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'null' => true, 'default' => null],
                'template_id'           => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'null' => true, 'default' => null],
                'department_id'         => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'null' => true, 'default' => null],
                'owner_id'              => ['type' => 'INT', 'constraint' => 10, 'null' => true, 'default' => null],
                'status'                => ['type' => 'VARCHAR', 'constraint' => 30, 'default' => 'draft'],
                'visibility'            => ['type' => 'VARCHAR', 'constraint' => 30, 'default' => 'private'],
                'tags'                  => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true, 'default' => null],
                'checksum_sha256'       => ['type' => 'VARCHAR', 'constraint' => 64, 'null' => true, 'default' => null],
                'current_version_id'    => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'null' => true, 'default' => null],
                'workflow_instance_id'  => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'null' => true, 'default' => null],
                'approved_by'           => ['type' => 'INT', 'constraint' => 10, 'null' => true, 'default' => null],
                'approved_at'           => ['type' => 'DATETIME', 'null' => true, 'default' => null],
                'effective_date'        => ['type' => 'DATE', 'null' => true, 'default' => null],
                'expires_at'            => ['type' => 'DATETIME', 'null' => true, 'default' => null],
                'reminder_days_before'  => ['type' => 'INT', 'constraint' => 5, 'default' => 30],
                'last_reminder_sent_at' => ['type' => 'DATETIME', 'null' => true, 'default' => null],
                'is_archived'           => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 0],
                'archived_at'           => ['type' => 'DATETIME', 'null' => true, 'default' => null],
                'archived_by'           => ['type' => 'INT', 'constraint' => 10, 'null' => true, 'default' => null],
                'archive_reason'        => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true, 'default' => null],
                'retention_until'       => ['type' => 'DATE', 'null' => true, 'default' => null],
                'updated_at'            => ['type' => 'DATETIME', 'null' => true, 'default' => null],
            ];

            foreach ($documentColumns as $column => $definition) {
                $this->addColumnIfMissing('documents', $column, $definition);
            }
        }

        if (! $this->tableExists('document_versions')) {
            $this->forge->addField([
                'version_id'      => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'auto_increment' => true],
                'organization_id' => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true],
                'document_id'     => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true],
                'version_number'  => ['type' => 'INT', 'constraint' => 5, 'default' => 1],
                'version_label'   => ['type' => 'VARCHAR', 'constraint' => 30, 'default' => '1.0'],
                'file_path'       => ['type' => 'VARCHAR', 'constraint' => 255],
                'original_name'   => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true, 'default' => null],
                'mime_type'       => ['type' => 'VARCHAR', 'constraint' => 100, 'null' => true, 'default' => null],
                'size_bytes'      => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'default' => 0],
                'checksum_sha256' => ['type' => 'VARCHAR', 'constraint' => 64, 'null' => true, 'default' => null],
                'change_notes'    => ['type' => 'TEXT', 'null' => true, 'default' => null],
                'uploaded_by'     => ['type' => 'INT', 'constraint' => 10],
                'is_current'      => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 1],
                'created_at'      => ['type' => 'DATETIME'],
            ]);
            $this->forge->addKey('version_id', true);
            $this->forge->addKey(['organization_id', 'document_id', 'version_number']);
            $this->forge->createTable('document_versions', true);
        }

        if (! $this->tableExists('document_shares')) {
            $this->forge->addField([
                'share_id'        => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'auto_increment' => true],
                'organization_id' => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true],
                'document_id'     => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true],
                'grantee_type'    => ['type' => 'VARCHAR', 'constraint' => 20],
                'grantee_id'      => ['type' => 'INT', 'constraint' => 10, 'null' => true, 'default' => null],
                'permission'      => ['type' => 'VARCHAR', 'constraint' => 20, 'default' => 'view'],
                'shared_by'       => ['type' => 'INT', 'constraint' => 10],
                'expires_at'      => ['type' => 'DATETIME', 'null' => true, 'default' => null],
                'is_active'       => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 1],
                'revoked_at'      => ['type' => 'DATETIME', 'null' => true, 'default' => null],
                'created_at'      => ['type' => 'DATETIME'],
            ]);
            $this->forge->addKey('share_id', true);
            $this->forge->addKey(['organization_id', 'document_id', 'is_active']);
            $this->forge->addKey(['organization_id', 'grantee_type', 'grantee_id']);
            $this->forge->createTable('document_shares', true);
        }

        if (! $this->tableExists('document_reminders')) {
            $this->forge->addField([
                'reminder_id'     => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'auto_increment' => true],
                'organization_id' => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true],
                'document_id'     => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true],
                'recipient_id'    => ['type' => 'INT', 'constraint' => 10],
                'reminder_type'   => ['type' => 'VARCHAR', 'constraint' => 30, 'default' => 'expiring_soon'],
                'days_remaining'  => ['type' => 'INT', 'constraint' => 6, 'default' => 0],
                'sent_at'         => ['type' => 'DATETIME'],
            ]);
            $this->forge->addKey('reminder_id', true);
            $this->forge->addKey(['organization_id', 'document_id', 'reminder_type']);
            $this->forge->createTable('document_reminders', true);
        }
    }

    public function down(): void
    {
        foreach (['document_reminders', 'document_shares', 'document_versions', 'document_templates', 'document_categories'] as $table) {
            $this->forge->dropTable($table, true);
        }
    }
}
