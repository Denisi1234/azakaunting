<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddSuperAdminExtendedTables extends Migration
{
    public function up(): void
    {
        $this->forge->addField([
            'platform_user_id' => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'auto_increment' => true],
            'email'            => ['type' => 'VARCHAR', 'constraint' => 150],
            'full_name'        => ['type' => 'VARCHAR', 'constraint' => 150],
            'password_hash'    => ['type' => 'VARCHAR', 'constraint' => 255, 'default' => ''],
            'role'             => ['type' => 'VARCHAR', 'constraint' => 40, 'default' => 'platform_admin'],
            'mfa_enabled'      => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 0],
            'last_login_at'    => ['type' => 'DATETIME', 'null' => true, 'default' => null],
            'status'           => ['type' => 'VARCHAR', 'constraint' => 20, 'default' => 'active'],
            'created_at'       => ['type' => 'DATETIME'],
        ]);
        $this->forge->addKey('platform_user_id', true);
        $this->forge->addUniqueKey('email');
        $this->forge->createTable('platform_users', true);

        $this->forge->addField([
            'setting_key'   => ['type' => 'VARCHAR', 'constraint' => 80],
            'setting_value' => ['type' => 'TEXT', 'null' => true, 'default' => null],
            'updated_at'    => ['type' => 'DATETIME'],
        ]);
        $this->forge->addKey('setting_key', true);
        $this->forge->createTable('platform_settings', true);

        $this->forge->addField([
            'extension_id' => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'auto_increment' => true],
            'code'         => ['type' => 'VARCHAR', 'constraint' => 60],
            'name'         => ['type' => 'VARCHAR', 'constraint' => 150],
            'category'     => ['type' => 'VARCHAR', 'constraint' => 60],
            'version'      => ['type' => 'VARCHAR', 'constraint' => 20, 'default' => '1.0.0'],
            'status'       => ['type' => 'VARCHAR', 'constraint' => 20, 'default' => 'approved'],
        ]);
        $this->forge->addKey('extension_id', true);
        $this->forge->addUniqueKey('code');
        $this->forge->createTable('platform_extensions', true);

        $this->db->table('platform_users')->insert([
            'email'         => 'admin',
            'full_name'     => 'Platform Super Admin',
            'password_hash' => password_hash('admin', PASSWORD_DEFAULT),
            'role'          => 'super_admin',
            'status'        => 'active',
            'created_at'    => date('Y-m-d H:i:s'),
        ]);
    }

    public function down(): void
    {
        $this->forge->dropTable('platform_extensions', true);
        $this->forge->dropTable('platform_settings', true);
        $this->forge->dropTable('platform_users', true);
    }
}
