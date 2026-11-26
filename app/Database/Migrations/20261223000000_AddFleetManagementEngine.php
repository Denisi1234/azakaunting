<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddFleetManagementEngine extends Migration
{
    public function up(): void
    {
        $this->forge->addField([
            'vehicle_id'               => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
            'organization_id'          => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'default' => 1],
            'fleet_code'               => ['type' => 'VARCHAR', 'constraint' => 40],
            'registration_number'      => ['type' => 'VARCHAR', 'constraint' => 40],
            'vin_chassis_no'           => ['type' => 'VARCHAR', 'constraint' => 80, 'null' => true],
            'engine_no'                => ['type' => 'VARCHAR', 'constraint' => 80, 'null' => true],
            'make'                     => ['type' => 'VARCHAR', 'constraint' => 80],
            'model'                    => ['type' => 'VARCHAR', 'constraint' => 80],
            'model_year'               => ['type' => 'INT', 'constraint' => 4, 'default' => 2024],
            'vehicle_type'             => ['type' => 'VARCHAR', 'constraint' => 40, 'default' => 'pickup'],
            'fuel_type'                => ['type' => 'VARCHAR', 'constraint' => 30, 'default' => 'diesel'],
            'color'                    => ['type' => 'VARCHAR', 'constraint' => 40, 'null' => true],
            'seating_capacity'         => ['type' => 'INT', 'constraint' => 5, 'default' => 4],
            'payload_kg'               => ['type' => 'DECIMAL', 'constraint' => '12,2', 'default' => 0.00],
            'odometer_km'              => ['type' => 'DECIMAL', 'constraint' => '12,2', 'default' => 0.00],
            'purchase_date'            => ['type' => 'DATE', 'null' => true],
            'purchase_cost'            => ['type' => 'DECIMAL', 'constraint' => '15,2', 'default' => 0.00],
            'insurance_provider'       => ['type' => 'VARCHAR', 'constraint' => 120, 'null' => true],
            'insurance_policy_no'      => ['type' => 'VARCHAR', 'constraint' => 80, 'null' => true],
            'insurance_expiry_date'    => ['type' => 'DATE', 'null' => true],
            'road_license_expiry_date' => ['type' => 'DATE', 'null' => true],
            'inspection_expiry_date'   => ['type' => 'DATE', 'null' => true],
            'asset_id'                 => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
            'current_driver_id'        => ['type' => 'INT', 'constraint' => 11, 'null' => true],
            'assigned_department_id'   => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
            'status'                   => ['type' => 'VARCHAR', 'constraint' => 30, 'default' => 'available'],
            'notes'                    => ['type' => 'TEXT', 'null' => true],
            'created_by'               => ['type' => 'INT', 'constraint' => 11, 'null' => true],
            'created_at'               => ['type' => 'DATETIME', 'null' => true],
            'updated_at'               => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('vehicle_id', true);
        $this->forge->addUniqueKey(['organization_id', 'registration_number']);
        $this->forge->addKey(['organization_id', 'status']);
        $this->forge->createTable('fleet_vehicles', true);

        $this->forge->addField([
            'assignment_id'       => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
            'organization_id'     => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'default' => 1],
            'vehicle_id'          => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
            'driver_id'           => ['type' => 'INT', 'constraint' => 11],
            'license_number'      => ['type' => 'VARCHAR', 'constraint' => 60, 'null' => true],
            'license_class'       => ['type' => 'VARCHAR', 'constraint' => 30, 'null' => true],
            'license_expiry_date' => ['type' => 'DATE', 'null' => true],
            'assignment_type'     => ['type' => 'VARCHAR', 'constraint' => 30, 'default' => 'primary'],
            'assigned_date'       => ['type' => 'DATE'],
            'unassigned_date'     => ['type' => 'DATE', 'null' => true],
            'start_odometer_km'   => ['type' => 'DECIMAL', 'constraint' => '12,2', 'default' => 0.00],
            'end_odometer_km'     => ['type' => 'DECIMAL', 'constraint' => '12,2', 'null' => true],
            'status'              => ['type' => 'VARCHAR', 'constraint' => 30, 'default' => 'active'],
            'notes'               => ['type' => 'TEXT', 'null' => true],
            'assigned_by'         => ['type' => 'INT', 'constraint' => 11, 'null' => true],
            'created_at'          => ['type' => 'DATETIME', 'null' => true],
            'updated_at'          => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('assignment_id', true);
        $this->forge->addKey(['organization_id', 'vehicle_id', 'status']);
        $this->forge->addKey(['organization_id', 'driver_id']);
        $this->forge->createTable('fleet_driver_assignments', true);

        $this->forge->addField([
            'allocation_id'        => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
            'organization_id'      => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'default' => 1],
            'allocation_number'    => ['type' => 'VARCHAR', 'constraint' => 50],
            'vehicle_id'           => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
            'driver_id'            => ['type' => 'INT', 'constraint' => 11, 'null' => true],
            'department_id'        => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
            'requested_by'         => ['type' => 'INT', 'constraint' => 11, 'null' => true],
            'purpose'              => ['type' => 'VARCHAR', 'constraint' => 200],
            'destination'          => ['type' => 'VARCHAR', 'constraint' => 180, 'null' => true],
            'start_date'           => ['type' => 'DATE'],
            'expected_return_date' => ['type' => 'DATE', 'null' => true],
            'actual_return_date'   => ['type' => 'DATE', 'null' => true],
            'start_odometer_km'    => ['type' => 'DECIMAL', 'constraint' => '12,2', 'default' => 0.00],
            'end_odometer_km'      => ['type' => 'DECIMAL', 'constraint' => '12,2', 'null' => true],
            'distance_km'          => ['type' => 'DECIMAL', 'constraint' => '12,2', 'default' => 0.00],
            'status'               => ['type' => 'VARCHAR', 'constraint' => 30, 'default' => 'active'],
            'approved_by'          => ['type' => 'INT', 'constraint' => 11, 'null' => true],
            'notes'                => ['type' => 'TEXT', 'null' => true],
            'created_at'           => ['type' => 'DATETIME', 'null' => true],
            'updated_at'           => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('allocation_id', true);
        $this->forge->addUniqueKey(['organization_id', 'allocation_number']);
        $this->forge->addKey(['organization_id', 'vehicle_id', 'status']);
        $this->forge->createTable('fleet_allocations', true);

        $this->forge->addField([
            'fuel_id'                => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
            'organization_id'        => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'default' => 1],
            'voucher_number'         => ['type' => 'VARCHAR', 'constraint' => 50],
            'vehicle_id'             => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
            'driver_id'              => ['type' => 'INT', 'constraint' => 11, 'null' => true],
            'fill_date'              => ['type' => 'DATE'],
            'station_name'           => ['type' => 'VARCHAR', 'constraint' => 140, 'null' => true],
            'fuel_type'              => ['type' => 'VARCHAR', 'constraint' => 30, 'default' => 'diesel'],
            'liters'                 => ['type' => 'DECIMAL', 'constraint' => '12,3'],
            'price_per_liter'        => ['type' => 'DECIMAL', 'constraint' => '12,4'],
            'total_cost'             => ['type' => 'DECIMAL', 'constraint' => '15,2'],
            'odometer_km'            => ['type' => 'DECIMAL', 'constraint' => '12,2'],
            'previous_odometer_km'   => ['type' => 'DECIMAL', 'constraint' => '12,2', 'default' => 0.00],
            'distance_since_last_km' => ['type' => 'DECIMAL', 'constraint' => '12,2', 'default' => 0.00],
            'km_per_liter'           => ['type' => 'DECIMAL', 'constraint' => '10,3', 'default' => 0.000],
            'cost_per_km'            => ['type' => 'DECIMAL', 'constraint' => '10,4', 'default' => 0.0000],
            'full_tank'              => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 1],
            'receipt_reference'      => ['type' => 'VARCHAR', 'constraint' => 80, 'null' => true],
            'journal_entry_id'       => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
            'notes'                  => ['type' => 'TEXT', 'null' => true],
            'created_by'             => ['type' => 'INT', 'constraint' => 11, 'null' => true],
            'created_at'             => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('fuel_id', true);
        $this->forge->addUniqueKey(['organization_id', 'voucher_number']);
        $this->forge->addKey(['organization_id', 'vehicle_id', 'fill_date']);
        $this->forge->createTable('fleet_fuel_records', true);

        $this->forge->addField([
            'schedule_id'           => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
            'organization_id'       => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'default' => 1],
            'schedule_number'       => ['type' => 'VARCHAR', 'constraint' => 50],
            'vehicle_id'            => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
            'maintenance_type'      => ['type' => 'VARCHAR', 'constraint' => 40, 'default' => 'preventive_service'],
            'title'                 => ['type' => 'VARCHAR', 'constraint' => 180],
            'priority'              => ['type' => 'VARCHAR', 'constraint' => 20, 'default' => 'normal'],
            'scheduled_date'        => ['type' => 'DATE'],
            'due_odometer_km'       => ['type' => 'DECIMAL', 'constraint' => '12,2', 'null' => true],
            'interval_days'         => ['type' => 'INT', 'constraint' => 11, 'default' => 0],
            'interval_km'           => ['type' => 'DECIMAL', 'constraint' => '12,2', 'default' => 0.00],
            'service_provider'      => ['type' => 'VARCHAR', 'constraint' => 140, 'null' => true],
            'estimated_cost'        => ['type' => 'DECIMAL', 'constraint' => '15,2', 'default' => 0.00],
            'actual_cost'           => ['type' => 'DECIMAL', 'constraint' => '15,2', 'default' => 0.00],
            'completed_date'        => ['type' => 'DATE', 'null' => true],
            'completed_odometer_km' => ['type' => 'DECIMAL', 'constraint' => '12,2', 'null' => true],
            'status'                => ['type' => 'VARCHAR', 'constraint' => 30, 'default' => 'scheduled'],
            'expense_id'            => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
            'work_notes'            => ['type' => 'TEXT', 'null' => true],
            'created_by'            => ['type' => 'INT', 'constraint' => 11, 'null' => true],
            'created_at'            => ['type' => 'DATETIME', 'null' => true],
            'updated_at'            => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('schedule_id', true);
        $this->forge->addUniqueKey(['organization_id', 'schedule_number']);
        $this->forge->addKey(['organization_id', 'vehicle_id', 'status']);
        $this->forge->createTable('fleet_maintenance_schedules', true);

        $this->forge->addField([
            'expense_id'        => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
            'organization_id'   => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'default' => 1],
            'voucher_number'    => ['type' => 'VARCHAR', 'constraint' => 50],
            'vehicle_id'        => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
            'driver_id'         => ['type' => 'INT', 'constraint' => 11, 'null' => true],
            'expense_category'  => ['type' => 'VARCHAR', 'constraint' => 40, 'default' => 'other'],
            'expense_date'      => ['type' => 'DATE'],
            'vendor_name'       => ['type' => 'VARCHAR', 'constraint' => 140, 'null' => true],
            'invoice_reference' => ['type' => 'VARCHAR', 'constraint' => 80, 'null' => true],
            'amount'            => ['type' => 'DECIMAL', 'constraint' => '15,2'],
            'tax_amount'        => ['type' => 'DECIMAL', 'constraint' => '15,2', 'default' => 0.00],
            'total_amount'      => ['type' => 'DECIMAL', 'constraint' => '15,2'],
            'odometer_km'       => ['type' => 'DECIMAL', 'constraint' => '12,2', 'null' => true],
            'status'            => ['type' => 'VARCHAR', 'constraint' => 30, 'default' => 'approved'],
            'journal_entry_id'  => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
            'notes'             => ['type' => 'TEXT', 'null' => true],
            'created_by'        => ['type' => 'INT', 'constraint' => 11, 'null' => true],
            'created_at'        => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('expense_id', true);
        $this->forge->addUniqueKey(['organization_id', 'voucher_number']);
        $this->forge->addKey(['organization_id', 'vehicle_id', 'expense_category']);
        $this->forge->createTable('fleet_expenses', true);
    }

    public function down(): void
    {
        $tables = [
            'fleet_expenses',
            'fleet_maintenance_schedules',
            'fleet_fuel_records',
            'fleet_allocations',
            'fleet_driver_assignments',
            'fleet_vehicles',
        ];

        foreach ($tables as $table) {
            $this->forge->dropTable($table, true);
        }
    }
}
