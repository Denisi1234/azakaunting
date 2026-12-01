<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddIdentityAndOrgStructure extends Migration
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
        if (! $this->tableExists('user_accounts')) {
            $this->forge->addField([
                'account_id'      => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'auto_increment' => true],
                'organization_id' => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'default' => 1],
                'person_id'       => ['type' => 'INT', 'constraint' => 10, 'null' => true, 'default' => null],
                'account_type'    => ['type' => 'VARCHAR', 'constraint' => 30, 'default' => 'employee'],
                'username'        => ['type' => 'VARCHAR', 'constraint' => 150],
                'email'           => ['type' => 'VARCHAR', 'constraint' => 150, 'null' => true, 'default' => null],
                'password_hash'   => ['type' => 'VARCHAR', 'constraint' => 255],
                'mfa_enabled'     => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 0],
                'mfa_secret'      => ['type' => 'VARCHAR', 'constraint' => 64, 'null' => true, 'default' => null],
                'status'          => ['type' => 'VARCHAR', 'constraint' => 20, 'default' => 'active'],
                'last_login_at'   => ['type' => 'DATETIME', 'null' => true, 'default' => null],
                'created_at'      => ['type' => 'DATETIME', 'null' => true, 'default' => null],
            ]);
            $this->forge->addKey('account_id', true);
            $this->forge->addUniqueKey(['organization_id', 'username'], 'user_accounts_org_username_uq');
            $this->forge->addKey(['organization_id', 'person_id']);
            $this->forge->createTable('user_accounts', true);
        }

        if (! $this->tableExists('user_sessions')) {
            $this->forge->addField([
                'session_row_id'  => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'auto_increment' => true],
                'organization_id' => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'default' => 1],
                'account_id'      => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'null' => true, 'default' => null],
                'person_id'       => ['type' => 'INT', 'constraint' => 10, 'null' => true, 'default' => null],
                'session_token'   => ['type' => 'VARCHAR', 'constraint' => 128],
                'ip_address'      => ['type' => 'VARCHAR', 'constraint' => 45, 'null' => true, 'default' => null],
                'user_agent'      => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true, 'default' => null],
                'device_label'    => ['type' => 'VARCHAR', 'constraint' => 120, 'null' => true, 'default' => null],
                'last_active_at'  => ['type' => 'DATETIME'],
                'revoked_at'      => ['type' => 'DATETIME', 'null' => true, 'default' => null],
                'created_at'      => ['type' => 'DATETIME'],
            ]);
            $this->forge->addKey('session_row_id', true);
            $this->forge->addUniqueKey('session_token', 'user_sessions_token_uq');
            $this->forge->addKey(['organization_id', 'person_id', 'revoked_at']);
            $this->forge->createTable('user_sessions', true);
        }

        if (! $this->tableExists('roles')) {
            $this->forge->addField([
                'role_id'         => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'auto_increment' => true],
                'organization_id' => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'default' => 1],
                'code'            => ['type' => 'VARCHAR', 'constraint' => 60],
                'name'            => ['type' => 'VARCHAR', 'constraint' => 120],
                'description'     => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true, 'default' => null],
                'created_at'      => ['type' => 'DATETIME', 'null' => true, 'default' => null],
            ]);
            $this->forge->addKey('role_id', true);
            $this->forge->addUniqueKey(['organization_id', 'code'], 'roles_org_code_uq');
            $this->forge->createTable('roles', true);
        }

        if (! $this->tableExists('role_permissions')) {
            $this->forge->addField([
                'role_id'       => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true],
                'permission_id' => ['type' => 'VARCHAR', 'constraint' => 100],
            ]);
            $this->forge->addKey(['role_id', 'permission_id'], true);
            $this->forge->createTable('role_permissions', true);
        }

        if (! $this->tableExists('user_roles')) {
            $this->forge->addField([
                'organization_id' => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'default' => 1],
                'account_id'      => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true],
                'role_id'         => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true],
            ]);
            $this->forge->addKey(['account_id', 'role_id'], true);
            $this->forge->addKey(['organization_id', 'role_id']);
            $this->forge->createTable('user_roles', true);
        }

        if (! $this->tableExists('department_permissions')) {
            $this->forge->addField([
                'organization_id' => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'default' => 1],
                'department_id'   => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true],
                'permission_id'   => ['type' => 'VARCHAR', 'constraint' => 100],
            ]);
            $this->forge->addKey(['department_id', 'permission_id'], true);
            $this->forge->addKey('organization_id');
            $this->forge->createTable('department_permissions', true);
        }

        if (! $this->tableExists('user_permission_exceptions')) {
            $this->forge->addField([
                'organization_id' => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'default' => 1],
                'person_id'       => ['type' => 'INT', 'constraint' => 10],
                'permission_id'   => ['type' => 'VARCHAR', 'constraint' => 100],
                'effect'          => ['type' => 'VARCHAR', 'constraint' => 10, 'default' => 'allow'],
            ]);
            $this->forge->addKey(['organization_id', 'person_id', 'permission_id'], true);
            $this->forge->createTable('user_permission_exceptions', true);
        }

        $this->addColumnIfMissing('departments', 'code', ['type' => 'VARCHAR', 'constraint' => 40, 'null' => true, 'default' => null]);
        $this->addColumnIfMissing('departments', 'unit_type', ['type' => 'VARCHAR', 'constraint' => 30, 'default' => 'department']);
        $this->addColumnIfMissing('departments', 'branch_id', ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'null' => true, 'default' => null]);
        $this->addColumnIfMissing('departments', 'description', ['type' => 'TEXT', 'null' => true, 'default' => null]);
        $this->addColumnIfMissing('departments', 'status', ['type' => 'VARCHAR', 'constraint' => 20, 'default' => 'active']);

        $this->addColumnIfMissing('positions', 'organization_id', ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'default' => 1]);
        $this->addColumnIfMissing('positions', 'code', ['type' => 'VARCHAR', 'constraint' => 40, 'null' => true, 'default' => null]);
        $this->addColumnIfMissing('positions', 'reports_to_position_id', ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'null' => true, 'default' => null]);
        $this->addColumnIfMissing('positions', 'job_description', ['type' => 'TEXT', 'null' => true, 'default' => null]);
        $this->addColumnIfMissing('positions', 'responsibilities', ['type' => 'TEXT', 'null' => true, 'default' => null]);
        $this->addColumnIfMissing('positions', 'is_management', ['type' => 'TINYINT', 'constraint' => 1, 'default' => 0]);
        $this->addColumnIfMissing('positions', 'status', ['type' => 'VARCHAR', 'constraint' => 20, 'default' => 'active']);

        $this->addColumnIfMissing('employee_assignments', 'department_id', ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'null' => true, 'default' => null]);
        $this->addColumnIfMissing('employee_assignments', 'branch_id', ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'null' => true, 'default' => null]);
        $this->addColumnIfMissing('employee_assignments', 'manager_employee_id', ['type' => 'INT', 'constraint' => 10, 'null' => true, 'default' => null]);
        $this->addColumnIfMissing('employee_assignments', 'assignment_type', ['type' => 'VARCHAR', 'constraint' => 20, 'default' => 'primary']);
        $this->addColumnIfMissing('employee_assignments', 'status', ['type' => 'VARCHAR', 'constraint' => 20, 'default' => 'active']);

        $this->addColumnIfMissing('employees', 'employment_status', ['type' => 'VARCHAR', 'constraint' => 30, 'default' => 'active']);
        $this->addColumnIfMissing('employees', 'has_login_account', ['type' => 'TINYINT', 'constraint' => 1, 'default' => 1]);

        if ($this->tableExists('employees') && $this->tableExists('user_accounts')) {
            $employees = $this->db->table('employees')
                ->select('employees.*, people.email')
                ->join('people', 'people.person_id = employees.person_id', 'left')
                ->where('employees.deleted', 0)
                ->get()
                ->getResultArray();

            $now = date('Y-m-d H:i:s');

            foreach ($employees as $emp) {
                $username = trim((string) ($emp['username'] ?? ''));
                if ($username === '') {
                    continue;
                }
                $orgId  = (int) ($emp['organization_id'] ?? 1);
                $exists = $this->db->table('user_accounts')
                    ->where('organization_id', $orgId)
                    ->where('username', $username)
                    ->countAllResults() > 0;

                if (! $exists) {
                    $this->db->table('user_accounts')->insert([
                        'organization_id' => $orgId,
                        'person_id'       => (int) $emp['person_id'],
                        'account_type'    => 'employee',
                        'username'        => $username,
                        'email'           => $emp['email'] ?? null,
                        'password_hash'   => (string) ($emp['password'] ?? ''),
                        'mfa_enabled'     => 0,
                        'status'          => 'active',
                        'created_at'      => $now,
                    ]);
                }
            }
        }
    }

    public function down(): void
    {
        foreach ([
            'user_permission_exceptions',
            'department_permissions',
            'user_roles',
            'role_permissions',
            'roles',
            'user_sessions',
            'user_accounts',
        ] as $table) {
            $this->forge->dropTable($table, true);
        }
    }
}
