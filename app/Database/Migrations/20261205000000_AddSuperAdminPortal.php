<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddSuperAdminPortal extends Migration
{
    public function up(): void
    {
        $this->forge->addField([
            'plan_id'       => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'auto_increment' => true],
            'code'          => ['type' => 'VARCHAR', 'constraint' => 40],
            'name'          => ['type' => 'VARCHAR', 'constraint' => 100],
            'monthly_price' => ['type' => 'DECIMAL', 'constraint' => '15,2', 'default' => '0.00'],
            'annual_price'  => ['type' => 'DECIMAL', 'constraint' => '15,2', 'default' => '0.00'],
            'max_users'     => ['type' => 'INT', 'constraint' => 10, 'default' => 5],
            'max_branches'  => ['type' => 'INT', 'constraint' => 10, 'default' => 1],
            'storage_mb'    => ['type' => 'INT', 'constraint' => 10, 'default' => 1024],
            'trial_days'    => ['type' => 'INT', 'constraint' => 5, 'default' => 14],
            'is_active'     => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 1],
        ]);
        $this->forge->addKey('plan_id', true);
        $this->forge->addUniqueKey('code');
        $this->forge->createTable('subscription_plans', true);

        $this->forge->addField([
            'subscription_id' => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'auto_increment' => true],
            'organization_id' => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true],
            'plan_id'         => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true],
            'status'          => ['type' => 'VARCHAR', 'constraint' => 30, 'default' => 'active'],
            'billing_cycle'   => ['type' => 'VARCHAR', 'constraint' => 20, 'default' => 'monthly'],
            'mrr'             => ['type' => 'DECIMAL', 'constraint' => '15,2', 'default' => '0.00'],
            'started_at'      => ['type' => 'DATETIME'],
            'expires_at'      => ['type' => 'DATETIME', 'null' => true, 'default' => null],
        ]);
        $this->forge->addKey('subscription_id', true);
        $this->forge->addKey(['organization_id', 'status']);
        $this->forge->createTable('tenant_subscriptions', true);

        $this->forge->addField([
            'entitlement_id'  => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'auto_increment' => true],
            'organization_id' => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true],
            'module_key'      => ['type' => 'VARCHAR', 'constraint' => 60],
            'access_level'    => ['type' => 'VARCHAR', 'constraint' => 20, 'default' => 'full'],
            'is_enabled'      => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 1],
        ]);
        $this->forge->addKey('entitlement_id', true);
        $this->forge->addUniqueKey(['organization_id', 'module_key']);
        $this->forge->createTable('tenant_module_entitlements', true);

        $this->forge->addField([
            'invoice_id'      => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'auto_increment' => true],
            'organization_id' => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true],
            'subscription_id' => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true],
            'amount'          => ['type' => 'DECIMAL', 'constraint' => '15,2'],
            'status'          => ['type' => 'VARCHAR', 'constraint' => 20, 'default' => 'pending'],
            'issued_at'       => ['type' => 'DATETIME'],
            'paid_at'         => ['type' => 'DATETIME', 'null' => true, 'default' => null],
        ]);
        $this->forge->addKey('invoice_id', true);
        $this->forge->addKey(['organization_id', 'status']);
        $this->forge->createTable('platform_invoices', true);

        $this->forge->addField([
            'incident_id'     => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'auto_increment' => true],
            'organization_id' => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'null' => true, 'default' => null],
            'title'           => ['type' => 'VARCHAR', 'constraint' => 200],
            'severity'        => ['type' => 'VARCHAR', 'constraint' => 20, 'default' => 'medium'],
            'status'          => ['type' => 'VARCHAR', 'constraint' => 20, 'default' => 'open'],
            'created_at'      => ['type' => 'DATETIME'],
        ]);
        $this->forge->addKey('incident_id', true);
        $this->forge->createTable('platform_incidents', true);

        $this->db->table('subscription_plans')->insertBatch([
            ['code' => 'trial', 'name' => 'Free Trial', 'monthly_price' => 0, 'annual_price' => 0, 'max_users' => 5, 'max_branches' => 1, 'storage_mb' => 512, 'trial_days' => 14, 'is_active' => 1],
            ['code' => 'basic', 'name' => 'Basic', 'monthly_price' => 29, 'annual_price' => 290, 'max_users' => 15, 'max_branches' => 2, 'storage_mb' => 5120, 'trial_days' => 14, 'is_active' => 1],
            ['code' => 'professional', 'name' => 'Professional', 'monthly_price' => 99, 'annual_price' => 990, 'max_users' => 100, 'max_branches' => 10, 'storage_mb' => 25600, 'trial_days' => 14, 'is_active' => 1],
            ['code' => 'enterprise', 'name' => 'Enterprise', 'monthly_price' => 299, 'annual_price' => 2990, 'max_users' => 1000, 'max_branches' => 100, 'storage_mb' => 102400, 'trial_days' => 30, 'is_active' => 1],
        ]);
    }

    public function down(): void
    {
        foreach (['platform_incidents', 'platform_invoices', 'tenant_module_entitlements', 'tenant_subscriptions', 'subscription_plans'] as $table) {
            $this->forge->dropTable($table, true);
        }
    }
}
