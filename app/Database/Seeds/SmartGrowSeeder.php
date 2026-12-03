<?php

namespace App\Database\Seeds;

use CodeIgniter\Database\Seeder;

class SmartGrowSeeder extends Seeder
{
    public function run(): void
    {
        $now = date('Y-m-d H:i:s');

        $this->db->table('devices')->ignore(true)->insert([
            'device_id'   => 'SG-LITE-001',
            'device_name' => 'SmartGrow Hydroponic Node 01',
            'location'    => 'Greenhouse NFT Utama',
            'is_active'   => true,
            'created_at'  => $now,
        ]);

        $this->db->table('device_thresholds')->ignore(true)->insert([
            'device_id'  => 'SG-LITE-001',
            'preset_key' => 'selada',
            'min_ph'     => 5.50,
            'max_ph'     => 6.50,
            'min_tds'    => 500,
            'max_tds'    => 800,
            'min_temp'   => 18.00,
            'max_temp'   => 28.00,
            'updated_at' => $now,
        ]);

        $this->db->table('device_controls')->ignore(true)->insert([
            'device_id'             => 'SG-LITE-001',
            'pump_on'               => true,
            'grow_light_on'         => false,
            'nutrient_doser_auto'   => true,
            'ph_adjuster_auto'      => true,
            'alert_extreme_enabled' => true,
            'auto_cutoff_pump'      => true,
            'poll_interval_ms'      => 5000,
            'updated_at'            => $now,
        ]);
    }
}
