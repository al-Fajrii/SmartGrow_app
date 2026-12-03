<?php

namespace App\Models;

use App\Libraries\SupabaseClient;
use CodeIgniter\Model;

class ThresholdModel extends Model
{
    protected $table         = 'device_thresholds';
    protected $primaryKey    = 'id';
    protected $returnType    = 'object';
    protected $allowedFields = [
        'device_id',
        'preset_key',
        'min_ph',
        'max_ph',
        'min_tds',
        'max_tds',
        'min_temp',
        'max_temp',
        'updated_at',
    ];

    public function __construct()
    {
        if (SupabaseClient::canUseDirectDatabase()) {
            parent::__construct();
        }
    }

    private function normalizeRow(?object $row): ?object
    {
        if ($row === null) {
            return null;
        }

        $row->id         = isset($row->id) ? (int) $row->id : 0;
        $row->device_id  = (string) ($row->device_id ?? 'SG-LITE-001');
        $row->preset_key = isset($row->preset_key) ? strtolower((string) $row->preset_key) : null;
        $row->min_ph     = isset($row->min_ph) ? (float) $row->min_ph : 5.50;
        $row->max_ph     = isset($row->max_ph) ? (float) $row->max_ph : 6.50;
        $row->min_tds    = isset($row->min_tds) ? (int) $row->min_tds : 500;
        $row->max_tds    = isset($row->max_tds) ? (int) $row->max_tds : 800;
        $row->min_temp   = isset($row->min_temp) ? (float) $row->min_temp : 18.00;
        $row->max_temp   = isset($row->max_temp) ? (float) $row->max_temp : 28.00;
        $row->updated_at = SupabaseClient::formatLocalTimestamp(isset($row->updated_at) ? (string) $row->updated_at : null);

        return $row;
    }

    /**
     * Ambil baris threshold berdasarkan ID perangkat.
     */
    public function getByDevice(string $deviceId): ?object
    {
        if (SupabaseClient::canUseDirectDatabase()) {
            $row = $this->where('device_id', $deviceId)
                        ->orderBy('id', 'DESC')
                        ->first();

            return $this->normalizeRow($row);
        }

        $client = new SupabaseClient();
        $rows   = $client->select('device_thresholds', [
            'device_id' => 'eq.' . $deviceId,
            'select'    => 'id,device_id,preset_key,min_ph,max_ph,min_tds,max_tds,min_temp,max_temp,updated_at',
            'limit'     => 1,
        ]);

        return $this->normalizeRow($rows[0] ?? null);
    }

    /**
     * Atomic Upsert threshold ke PostgreSQL / Supabase.
     *
     * @param array<string, mixed> $values
     */
    public function updateDeviceThreshold(string $deviceId, array $values, ?string $customToken = null): bool
    {
        $presetKey = strtolower((string) ($values['key'] ?? $values['preset_key'] ?? 'custom'));
        if (! in_array($presetKey, ['selada', 'stroberi', 'pakcoy', 'custom'], true)) {
            $presetKey = 'custom';
        }

        $payload = [
            'device_id'  => $deviceId,
            'preset_key' => $presetKey,
            'min_ph'     => round((float) $values['min_ph'], 2),
            'max_ph'     => round((float) $values['max_ph'], 2),
            'min_tds'    => (int) $values['min_tds'],
            'max_tds'    => (int) $values['max_tds'],
            'min_temp'   => round((float) $values['min_temp'], 2),
            'max_temp'   => round((float) $values['max_temp'], 2),
            'updated_at' => gmdate('Y-m-d\TH:i:s\Z'),
        ];

        if (SupabaseClient::canUseDirectDatabase()) {
            $payload['updated_at'] = date('Y-m-d H:i:s');
            $existing              = $this->where('device_id', $deviceId)->first();
            if ($existing && isset($existing->id)) {
                return (bool) $this->update($existing->id, $payload);
            }

            return (bool) $this->insert($payload);
        }

        $client = new SupabaseClient($customToken);
        $saved  = $client->upsert('device_thresholds', $payload, 'device_id');

        return $saved !== null;
    }
}
