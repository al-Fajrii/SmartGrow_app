<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class InitSmartGrowSchema extends Migration
{
    public function up(): void
    {
        // 1. devices
        $this->forge->addField([
            'device_id' => [
                'type'       => 'VARCHAR',
                'constraint' => 64,
            ],
            'device_name' => [
                'type'       => 'VARCHAR',
                'constraint' => 120,
                'default'    => 'SmartGrow Hydroponic Node',
            ],
            'location' => [
                'type'       => 'VARCHAR',
                'constraint' => 120,
                'default'    => 'Kebun Hidroponik Utama',
            ],
            'is_active' => [
                'type'    => 'BOOLEAN',
                'default' => true,
            ],
            'created_at' => [
                'type' => 'TIMESTAMP',
                'null' => true,
            ],
        ]);
        $this->forge->addKey('device_id', true);
        $this->forge->createTable('devices', true);

        // 2. sensor_logs
        $this->forge->addField([
            'log_id' => [
                'type'           => 'BIGINT',
                'auto_increment' => true,
            ],
            'device_id' => [
                'type'       => 'VARCHAR',
                'constraint' => 64,
            ],
            'ph_value' => [
                'type'       => 'DECIMAL',
                'constraint' => '4,2',
            ],
            'tds_value' => [
                'type' => 'INT',
            ],
            'temperature' => [
                'type'       => 'DECIMAL',
                'constraint' => '5,2',
            ],
            'water_level' => [
                'type'       => 'VARCHAR',
                'constraint' => 16,
                'default'    => 'Safe',
            ],
            'created_at' => [
                'type' => 'TIMESTAMP',
                'null' => true,
            ],
        ]);
        $this->forge->addKey('log_id', true);
        $this->forge->addKey(['device_id', 'log_id']);
        $this->forge->createTable('sensor_logs', true);

        // 3. device_thresholds
        $this->forge->addField([
            'id' => [
                'type'           => 'BIGINT',
                'auto_increment' => true,
            ],
            'device_id' => [
                'type'       => 'VARCHAR',
                'constraint' => 64,
                'unique'     => true,
            ],
            'preset_key' => [
                'type'       => 'VARCHAR',
                'constraint' => 32,
                'default'    => 'selada',
            ],
            'min_ph' => [
                'type'       => 'DECIMAL',
                'constraint' => '4,2',
                'default'    => 5.50,
            ],
            'max_ph' => [
                'type'       => 'DECIMAL',
                'constraint' => '4,2',
                'default'    => 6.50,
            ],
            'min_tds' => [
                'type'    => 'INT',
                'default' => 500,
            ],
            'max_tds' => [
                'type'    => 'INT',
                'default' => 800,
            ],
            'min_temp' => [
                'type'       => 'DECIMAL',
                'constraint' => '5,2',
                'default'    => 18.00,
            ],
            'max_temp' => [
                'type'       => 'DECIMAL',
                'constraint' => '5,2',
                'default'    => 28.00,
            ],
            'updated_at' => [
                'type' => 'TIMESTAMP',
                'null' => true,
            ],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->createTable('device_thresholds', true);

        // 4. device_controls
        $this->forge->addField([
            'id' => [
                'type'           => 'BIGINT',
                'auto_increment' => true,
            ],
            'device_id' => [
                'type'       => 'VARCHAR',
                'constraint' => 64,
                'unique'     => true,
            ],
            'pump_on' => [
                'type'    => 'BOOLEAN',
                'default' => true,
            ],
            'grow_light_on' => [
                'type'    => 'BOOLEAN',
                'default' => false,
            ],
            'nutrient_doser_auto' => [
                'type'    => 'BOOLEAN',
                'default' => true,
            ],
            'ph_adjuster_auto' => [
                'type'    => 'BOOLEAN',
                'default' => true,
            ],
            'alert_extreme_enabled' => [
                'type'    => 'BOOLEAN',
                'default' => true,
            ],
            'auto_cutoff_pump' => [
                'type'    => 'BOOLEAN',
                'default' => true,
            ],
            'poll_interval_ms' => [
                'type'    => 'INT',
                'default' => 5000,
            ],
            'updated_at' => [
                'type' => 'TIMESTAMP',
                'null' => true,
            ],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->createTable('device_controls', true);
    }

    public function down(): void
    {
        $this->forge->dropTable('device_controls', true);
        $this->forge->dropTable('device_thresholds', true);
        $this->forge->dropTable('sensor_logs', true);
        $this->forge->dropTable('devices', true);
    }
}
