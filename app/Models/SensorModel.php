<?php

namespace App\Models;

use App\Libraries\SupabaseClient;
use CodeIgniter\Model;

class SensorModel extends Model
{
    protected $table         = 'sensor_logs';
    protected $primaryKey    = 'log_id';
    protected $returnType    = 'object';
    protected $allowedFields = [
        'device_id',
        'ph_value',
        'tds_value',
        'temperature',
        'soil_moisture',
        'water_level',
        'created_at',
    ];

    public function __construct()
    {
        if (SupabaseClient::canUseDirectDatabase()) {
            parent::__construct();
        }
    }

    /**
     * Normalisasi tipe data & zona waktu satu baris sensor_logs.
     */
    private function normalizeRow(?object $row): ?object
    {
        if ($row === null) {
            return null;
        }

        $row->log_id        = isset($row->log_id) ? (int) $row->log_id : 0;
        $row->device_id     = (string) ($row->device_id ?? 'SG-LITE-001');
        $row->ph_value      = isset($row->ph_value) ? round((float) $row->ph_value, 2) : 0.0;
        $row->tds_value     = isset($row->tds_value) ? (int) $row->tds_value : 0;
        $row->temperature   = isset($row->temperature) ? round((float) $row->temperature, 2) : 0.0;
        $row->soil_moisture = isset($row->soil_moisture) ? round((float) $row->soil_moisture, 1) : 68.0;
        $row->water_level   = trim((string) ($row->water_level ?? 'Safe'));
        $row->created_at    = SupabaseClient::formatLocalTimestamp(isset($row->created_at) ? (string) $row->created_at : null);

        return $row;
    }

    /**
     * Ambil 1 rekaman terbaru berdasarkan ID perangkat.
     */
    public function getLatestLog(string $deviceId): ?object
    {
        if (SupabaseClient::canUseDirectDatabase()) {
            $row = $this->where('device_id', $deviceId)
                        ->orderBy('log_id', 'DESC')
                        ->first();

            return $this->normalizeRow($row);
        }

        $client = new SupabaseClient();
        $rows   = $client->select('sensor_logs', [
            'device_id' => 'eq.' . $deviceId,
            'select'    => 'log_id,device_id,ph_value,tds_value,temperature,soil_moisture,water_level,created_at',
            'order'     => 'log_id.desc',
            'limit'     => 1,
        ]);

        return $this->normalizeRow($rows[0] ?? null);
    }

    /**
     * Ambil riwayat rekaman terakhir (urut kronologis naik untuk grafik & tabel).
     *
     * @return list<object>
     */
    public function getRecentLogs(string $deviceId, int $limit = 24): array
    {
        if (SupabaseClient::canUseDirectDatabase()) {
            $logs = $this->where('device_id', $deviceId)
                         ->orderBy('log_id', 'DESC')
                         ->findAll($limit);
            $logs = array_reverse($logs);

            return array_values(array_filter(array_map([$this, 'normalizeRow'], $logs)));
        }

        $client = new SupabaseClient();
        $rows   = $client->select('sensor_logs', [
            'device_id' => 'eq.' . $deviceId,
            'select'    => 'log_id,device_id,ph_value,tds_value,temperature,soil_moisture,water_level,created_at',
            'order'     => 'log_id.desc',
            'limit'     => $limit,
        ]);

        $rows = array_reverse($rows);

        return array_values(array_filter(array_map([$this, 'normalizeRow'], $rows)));
    }

    /**
     * Ambil riwayat ringkasan harian untuk grafik 1 Bulan (30 hari terakhir, urut kronologis naik).
     *
     * @return list<object>
     */
    public function getDailyHistoryLogs(string $deviceId, int $days = 30): array
    {
        if (SupabaseClient::canUseDirectDatabase()) {
            try {
                $rows = $this->db->table('sensor_daily_logs')
                    ->where('device_id', $deviceId)
                    ->orderBy('log_date', 'DESC')
                    ->limit($days)
                    ->get()
                    ->getResultObject();

                return array_reverse($rows);
            } catch (\Throwable $e) {
                return [];
            }
        }

        $client = new SupabaseClient();
        $rows   = $client->select('sensor_daily_logs', [
            'device_id' => 'eq.' . $deviceId,
            'select'    => 'id,device_id,log_date,avg_ph,min_ph,max_ph,avg_tds,avg_temp,avg_moisture,water_level,sample_count,updated_at',
            'order'     => 'log_date.desc',
            'limit'     => $days,
        ]);

        return array_reverse($rows);
    }

    /**
     * Simpan pembacaan sensor baru dari mikrokontroler ESP32 / simulator.
     *
     * @param array<string, mixed> $values
     */
    public function insertTelemetry(array $values, ?string $customToken = null): ?object
    {
        $waterLevelNorm = ucfirst(strtolower(trim((string) ($values['water_level'] ?? 'Safe'))));
        if (! in_array($waterLevelNorm, ['Safe', 'Low', 'Empty'], true)) {
            $waterLevelNorm = 'Safe';
        }

        $moisture = isset($values['soil_moisture']) ? round((float) $values['soil_moisture'], 2) : 68.0;
        $moisture = max(0.0, min(100.0, $moisture));

        $payload = [
            'device_id'     => (string) ($values['device_id'] ?? 'SG-LITE-001'),
            'ph_value'      => round((float) ($values['ph_value'] ?? 6.0), 2),
            'tds_value'     => (int) ($values['tds_value'] ?? 600),
            'temperature'   => round((float) ($values['temperature'] ?? 25.0), 2),
            'soil_moisture' => $moisture,
            'water_level'   => $waterLevelNorm,
        ];

        if (SupabaseClient::canUseDirectDatabase()) {
            $payload['created_at'] = date('Y-m-d H:i:s');
            $insertId              = $this->insert($payload, true);
            if (! $insertId) {
                return null;
            }

            return $this->normalizeRow($this->find($insertId));
        }

        $client  = new SupabaseClient($customToken);
        $created = $client->insert('sensor_logs', $payload);

        return $this->normalizeRow($created);
    }
}
