<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddCommercialOperationsEngine extends Migration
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

    public function up(): void
    {
        if (! $this->tableExists('commercial_catalog_items')) {
            $this->forge->addField([
                'catalog_item_id'  => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'auto_increment' => true],
                'organization_id'  => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true],
                'catalog_type'     => ['type' => 'VARCHAR', 'constraint' => 20, 'default' => 'product'],
                'sku_code'         => ['type' => 'VARCHAR', 'constraint' => 60],
                'name'             => ['type' => 'VARCHAR', 'constraint' => 180],
                'category'         => ['type' => 'VARCHAR', 'constraint' => 100, 'default' => 'General'],
                'description'      => ['type' => 'TEXT', 'null' => true, 'default' => null],
                'unit_of_measure'  => ['type' => 'VARCHAR', 'constraint' => 40, 'default' => 'unit'],
                'billing_cycle'    => ['type' => 'VARCHAR', 'constraint' => 30, 'null' => true, 'default' => null],
                'sla_hours'        => ['type' => 'INT', 'constraint' => 5, 'null' => true, 'default' => null],
                'cost_price'       => ['type' => 'DECIMAL', 'constraint' => '15,2', 'default' => '0.00'],
                'base_price'       => ['type' => 'DECIMAL', 'constraint' => '15,2', 'default' => '0.00'],
                'default_tax_rate' => ['type' => 'DECIMAL', 'constraint' => '5,2', 'default' => '0.00'],
                'currency_code'    => ['type' => 'CHAR', 'constraint' => 3, 'default' => 'USD'],
                'linked_item_id'   => ['type' => 'INT', 'constraint' => 10, 'null' => true, 'default' => null],
                'is_taxable'       => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 1],
                'is_active'        => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 1],
                'created_by'       => ['type' => 'INT', 'constraint' => 10, 'null' => true, 'default' => null],
                'created_at'       => ['type' => 'DATETIME'],
                'updated_at'       => ['type' => 'DATETIME', 'null' => true, 'default' => null],
            ]);
            $this->forge->addKey('catalog_item_id', true);
            $this->forge->addUniqueKey(['organization_id', 'sku_code'], 'comm_catalog_org_sku_uq');
            $this->forge->addKey(['organization_id', 'catalog_type', 'is_active']);
            $this->forge->createTable('commercial_catalog_items', true);
        }

        if (! $this->tableExists('commercial_price_lists')) {
            $this->forge->addField([
                'price_list_id'    => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'auto_increment' => true],
                'organization_id'  => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true],
                'code'             => ['type' => 'VARCHAR', 'constraint' => 50],
                'name'             => ['type' => 'VARCHAR', 'constraint' => 150],
                'customer_segment' => ['type' => 'VARCHAR', 'constraint' => 40, 'default' => 'standard'],
                'currency_code'    => ['type' => 'CHAR', 'constraint' => 3, 'default' => 'USD'],
                'effective_from'   => ['type' => 'DATE', 'null' => true, 'default' => null],
                'effective_to'     => ['type' => 'DATE', 'null' => true, 'default' => null],
                'is_default'       => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 0],
                'is_active'        => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 1],
                'created_at'       => ['type' => 'DATETIME'],
                'updated_at'       => ['type' => 'DATETIME', 'null' => true, 'default' => null],
            ]);
            $this->forge->addKey('price_list_id', true);
            $this->forge->addUniqueKey(['organization_id', 'code'], 'comm_price_lists_org_code_uq');
            $this->forge->createTable('commercial_price_lists', true);
        }

        if (! $this->tableExists('commercial_price_list_items')) {
            $this->forge->addField([
                'price_list_item_id'   => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'auto_increment' => true],
                'organization_id'      => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true],
                'price_list_id'        => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true],
                'catalog_item_id'      => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true],
                'min_quantity'         => ['type' => 'DECIMAL', 'constraint' => '15,3', 'default' => '1.000'],
                'unit_price'           => ['type' => 'DECIMAL', 'constraint' => '15,2'],
                'max_discount_percent' => ['type' => 'DECIMAL', 'constraint' => '5,2', 'default' => '100.00'],
                'created_at'           => ['type' => 'DATETIME'],
            ]);
            $this->forge->addKey('price_list_item_id', true);
            $this->forge->addKey(['organization_id', 'price_list_id', 'catalog_item_id']);
            $this->forge->createTable('commercial_price_list_items', true);
        }

        if (! $this->tableExists('commercial_discount_rules')) {
            $this->forge->addField([
                'discount_rule_id'                => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'auto_increment' => true],
                'organization_id'                 => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true],
                'code'                            => ['type' => 'VARCHAR', 'constraint' => 50],
                'name'                            => ['type' => 'VARCHAR', 'constraint' => 150],
                'discount_type'                   => ['type' => 'VARCHAR', 'constraint' => 20, 'default' => 'percent'],
                'discount_value'                  => ['type' => 'DECIMAL', 'constraint' => '15,2', 'default' => '0.00'],
                'applies_to'                      => ['type' => 'VARCHAR', 'constraint' => 30, 'default' => 'all'],
                'target_category'                 => ['type' => 'VARCHAR', 'constraint' => 100, 'null' => true, 'default' => null],
                'target_catalog_item_id'          => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'null' => true, 'default' => null],
                'target_customer_id'              => ['type' => 'INT', 'constraint' => 10, 'null' => true, 'default' => null],
                'min_quantity'                    => ['type' => 'DECIMAL', 'constraint' => '15,3', 'default' => '1.000'],
                'min_order_amount'                => ['type' => 'DECIMAL', 'constraint' => '15,2', 'default' => '0.00'],
                'max_discount_amount'             => ['type' => 'DECIMAL', 'constraint' => '15,2', 'null' => true, 'default' => null],
                'requires_approval_above_percent' => ['type' => 'DECIMAL', 'constraint' => '5,2', 'null' => true, 'default' => null],
                'valid_from'                      => ['type' => 'DATE', 'null' => true, 'default' => null],
                'valid_to'                        => ['type' => 'DATE', 'null' => true, 'default' => null],
                'max_uses'                        => ['type' => 'INT', 'constraint' => 10, 'null' => true, 'default' => null],
                'used_count'                      => ['type' => 'INT', 'constraint' => 10, 'default' => 0],
                'is_stackable'                    => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 0],
                'is_active'                       => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 1],
                'created_by'                      => ['type' => 'INT', 'constraint' => 10, 'null' => true, 'default' => null],
                'created_at'                      => ['type' => 'DATETIME'],
                'updated_at'                      => ['type' => 'DATETIME', 'null' => true, 'default' => null],
            ]);
            $this->forge->addKey('discount_rule_id', true);
            $this->forge->addUniqueKey(['organization_id', 'code'], 'comm_discount_rules_org_code_uq');
            $this->forge->addKey(['organization_id', 'is_active', 'applies_to']);
            $this->forge->createTable('commercial_discount_rules', true);
        }

        if (! $this->tableExists('commercial_contracts')) {
            $this->forge->addField([
                'contract_id'               => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'auto_increment' => true],
                'organization_id'           => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true],
                'contract_number'           => ['type' => 'VARCHAR', 'constraint' => 50],
                'customer_id'               => ['type' => 'INT', 'constraint' => 10],
                'title'                     => ['type' => 'VARCHAR', 'constraint' => 200],
                'contract_type'             => ['type' => 'VARCHAR', 'constraint' => 40, 'default' => 'master_service'],
                'price_list_id'             => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'null' => true, 'default' => null],
                'contract_discount_percent' => ['type' => 'DECIMAL', 'constraint' => '5,2', 'default' => '0.00'],
                'contract_value'            => ['type' => 'DECIMAL', 'constraint' => '15,2', 'default' => '0.00'],
                'billing_cycle'             => ['type' => 'VARCHAR', 'constraint' => 30, 'default' => 'monthly'],
                'currency_code'             => ['type' => 'CHAR', 'constraint' => 3, 'default' => 'USD'],
                'start_date'                => ['type' => 'DATE'],
                'end_date'                  => ['type' => 'DATE', 'null' => true, 'default' => null],
                'auto_renew'                => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 0],
                'renewal_notice_days'       => ['type' => 'INT', 'constraint' => 5, 'default' => 30],
                'status'                    => ['type' => 'VARCHAR', 'constraint' => 30, 'default' => 'draft'],
                'owner_id'                  => ['type' => 'INT', 'constraint' => 10, 'null' => true, 'default' => null],
                'linked_document_id'        => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'null' => true, 'default' => null],
                'terms_summary'             => ['type' => 'TEXT', 'null' => true, 'default' => null],
                'signed_at'                 => ['type' => 'DATETIME', 'null' => true, 'default' => null],
                'created_by'                => ['type' => 'INT', 'constraint' => 10, 'null' => true, 'default' => null],
                'created_at'                => ['type' => 'DATETIME'],
                'updated_at'                => ['type' => 'DATETIME', 'null' => true, 'default' => null],
            ]);
            $this->forge->addKey('contract_id', true);
            $this->forge->addUniqueKey(['organization_id', 'contract_number'], 'comm_contracts_org_num_uq');
            $this->forge->addKey(['organization_id', 'customer_id', 'status']);
            $this->forge->createTable('commercial_contracts', true);
        }

        if (! $this->tableExists('commercial_commission_plans')) {
            $this->forge->addField([
                'plan_id'                 => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'auto_increment' => true],
                'organization_id'         => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true],
                'name'                    => ['type' => 'VARCHAR', 'constraint' => 150],
                'plan_type'               => ['type' => 'VARCHAR', 'constraint' => 30, 'default' => 'flat_percent'],
                'rate_percent'            => ['type' => 'DECIMAL', 'constraint' => '5,2', 'default' => '5.00'],
                'fixed_amount'            => ['type' => 'DECIMAL', 'constraint' => '15,2', 'default' => '0.00'],
                'tiers_json'              => ['type' => 'TEXT', 'null' => true, 'default' => null],
                'applies_to_catalog_type' => ['type' => 'VARCHAR', 'constraint' => 20, 'default' => 'all'],
                'trigger_event'           => ['type' => 'VARCHAR', 'constraint' => 30, 'default' => 'invoice_issued'],
                'is_active'               => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 1],
                'created_at'              => ['type' => 'DATETIME'],
            ]);
            $this->forge->addKey('plan_id', true);
            $this->forge->addKey(['organization_id', 'is_active']);
            $this->forge->createTable('commercial_commission_plans', true);
        }

        if (! $this->tableExists('commercial_commissions')) {
            $this->forge->addField([
                'commission_id'     => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'auto_increment' => true],
                'organization_id'   => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true],
                'commission_number' => ['type' => 'VARCHAR', 'constraint' => 50],
                'plan_id'           => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'null' => true, 'default' => null],
                'salesperson_id'    => ['type' => 'INT', 'constraint' => 10],
                'commercial_doc_id' => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'null' => true, 'default' => null],
                'customer_id'       => ['type' => 'INT', 'constraint' => 10, 'null' => true, 'default' => null],
                'base_amount'       => ['type' => 'DECIMAL', 'constraint' => '15,2', 'default' => '0.00'],
                'applied_rate'      => ['type' => 'DECIMAL', 'constraint' => '5,2', 'default' => '0.00'],
                'commission_amount' => ['type' => 'DECIMAL', 'constraint' => '15,2', 'default' => '0.00'],
                'period_key'        => ['type' => 'VARCHAR', 'constraint' => 20],
                'status'            => ['type' => 'VARCHAR', 'constraint' => 20, 'default' => 'accrued'],
                'approved_by'       => ['type' => 'INT', 'constraint' => 10, 'null' => true, 'default' => null],
                'approved_at'       => ['type' => 'DATETIME', 'null' => true, 'default' => null],
                'paid_at'           => ['type' => 'DATETIME', 'null' => true, 'default' => null],
                'notes'             => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true, 'default' => null],
                'created_at'        => ['type' => 'DATETIME'],
                'updated_at'        => ['type' => 'DATETIME', 'null' => true, 'default' => null],
            ]);
            $this->forge->addKey('commission_id', true);
            $this->forge->addUniqueKey(['organization_id', 'commission_number'], 'comm_commissions_org_num_uq');
            $this->forge->addKey(['organization_id', 'salesperson_id', 'status']);
            $this->forge->addKey(['organization_id', 'commercial_doc_id']);
            $this->forge->createTable('commercial_commissions', true);
        }

        if (! $this->tableExists('commercial_sales_targets')) {
            $this->forge->addField([
                'target_id'          => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'auto_increment' => true],
                'organization_id'    => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true],
                'salesperson_id'     => ['type' => 'INT', 'constraint' => 10, 'null' => true, 'default' => null],
                'department_id'      => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'null' => true, 'default' => null],
                'period_type'        => ['type' => 'VARCHAR', 'constraint' => 20, 'default' => 'monthly'],
                'period_start'       => ['type' => 'DATE'],
                'period_end'         => ['type' => 'DATE'],
                'target_revenue'     => ['type' => 'DECIMAL', 'constraint' => '15,2', 'default' => '0.00'],
                'target_deals'       => ['type' => 'INT', 'constraint' => 10, 'default' => 0],
                'commission_plan_id' => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'null' => true, 'default' => null],
                'notes'              => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true, 'default' => null],
                'created_by'         => ['type' => 'INT', 'constraint' => 10, 'null' => true, 'default' => null],
                'created_at'         => ['type' => 'DATETIME'],
                'updated_at'         => ['type' => 'DATETIME', 'null' => true, 'default' => null],
            ]);
            $this->forge->addKey('target_id', true);
            $this->forge->addKey(['organization_id', 'salesperson_id', 'period_start']);
            $this->forge->createTable('commercial_sales_targets', true);
        }

        if (! $this->tableExists('commercial_salesperson_assignments')) {
            $this->forge->addField([
                'assignment_id'      => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'auto_increment' => true],
                'organization_id'    => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true],
                'salesperson_id'     => ['type' => 'INT', 'constraint' => 10],
                'assignment_type'    => ['type' => 'VARCHAR', 'constraint' => 30, 'default' => 'customer'],
                'customer_id'        => ['type' => 'INT', 'constraint' => 10, 'null' => true, 'default' => null],
                'department_id'      => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'null' => true, 'default' => null],
                'territory_name'     => ['type' => 'VARCHAR', 'constraint' => 120, 'null' => true, 'default' => null],
                'catalog_category'   => ['type' => 'VARCHAR', 'constraint' => 100, 'null' => true, 'default' => null],
                'commission_plan_id' => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'null' => true, 'default' => null],
                'is_primary'         => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 1],
                'effective_from'     => ['type' => 'DATE', 'null' => true, 'default' => null],
                'effective_to'       => ['type' => 'DATE', 'null' => true, 'default' => null],
                'is_active'          => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 1],
                'assigned_by'        => ['type' => 'INT', 'constraint' => 10, 'null' => true, 'default' => null],
                'created_at'         => ['type' => 'DATETIME'],
                'updated_at'         => ['type' => 'DATETIME', 'null' => true, 'default' => null],
            ]);
            $this->forge->addKey('assignment_id', true);
            $this->forge->addKey(['organization_id', 'salesperson_id', 'is_active']);
            $this->forge->addKey(['organization_id', 'customer_id', 'is_active']);
            $this->forge->createTable('commercial_salesperson_assignments', true);
        }
    }

    public function down(): void
    {
        foreach ([
            'commercial_salesperson_assignments',
            'commercial_sales_targets',
            'commercial_commissions',
            'commercial_commission_plans',
            'commercial_contracts',
            'commercial_discount_rules',
            'commercial_price_list_items',
            'commercial_price_lists',
            'commercial_catalog_items',
        ] as $table) {
            $this->forge->dropTable($table, true);
        }
    }
}
