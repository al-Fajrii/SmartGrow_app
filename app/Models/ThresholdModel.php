<?php

namespace App\Models;

use App\Libraries\SupabaseClient;
use CodeIgniter\Model;
use DateTimeImmutable;
use DateTimeZone;

class ThresholdModel extends Model
{
    protected $table         = 'device_thresholds';
    protected $primaryKey    = 'id';
    protected $returnType    = 'object';
    protected $allowedFields = [
        'device_id',
        'preset_key',
        'active_preset_slug',
        'min_ph',
        'max_ph',
        'min_tds',
        'max_tds',
        'min_temp',
        'max_temp',
        'min_moisture',
        'max_moisture',
        'planted_at',
        'growth_stage_auto',
        'updated_at',
    ];

    public function __construct()
    {
        if (SupabaseClient::canUseDirectDatabase()) {
            parent::__construct();
        }
    }

    private static function todayWib(): string
    {
        return (new DateTimeImmutable('today', new DateTimeZone('Asia/Jakarta')))->format('Y-m-d');
    }

    private function toBool($val, bool $default = true): bool
    {
        if (is_bool($val)) {
            return $val;
        }
        if ($val === null) {
            return $default;
        }
        if (is_int($val) || is_float($val)) {
            return (int) $val === 1;
        }

        $str = strtolower(trim((string) $val));
        if (in_array($str, ['1', 'true', 't', 'yes', 'on'], true)) {
            return true;
        }
        if (in_array($str, ['0', 'false', 'f', 'no', 'off'], true)) {
            return false;
        }

        return $default;
    }

    private function normalizeRow(?object $row): ?object
    {
        if ($row === null) {
            return null;
        }

        $row->id                 = isset($row->id) ? (int) $row->id : 0;
        $row->device_id          = (string) ($row->device_id ?? 'SG-LITE-001');
        $row->preset_key         = isset($row->preset_key) ? strtolower((string) $row->preset_key) : null;
        $row->active_preset_slug = isset($row->active_preset_slug) && trim((string) $row->active_preset_slug) !== ''
            ? strtolower(trim((string) $row->active_preset_slug))
            : $row->preset_key;
        $row->min_ph     = isset($row->min_ph) ? (float) $row->min_ph : 5.50;
        $row->max_ph     = isset($row->max_ph) ? (float) $row->max_ph : 6.50;
        $row->min_tds    = isset($row->min_tds) ? (int) $row->min_tds : 500;
        $row->max_tds    = isset($row->max_tds) ? (int) $row->max_tds : 800;
        $row->min_temp     = isset($row->min_temp) ? (float) $row->min_temp : 18.00;
        $row->max_temp     = isset($row->max_temp) ? (float) $row->max_temp : 28.00;
        $row->min_moisture = isset($row->min_moisture) ? (float) $row->min_moisture : 60.00;
        $row->max_moisture = isset($row->max_moisture) ? (float) $row->max_moisture : 80.00;

        $rawPlanted             = isset($row->planted_at) ? substr(trim((string) $row->planted_at), 0, 10) : '';
        $row->planted_at        = preg_match('/^\d{4}-\d{2}-\d{2}$/', $rawPlanted) ? $rawPlanted : self::todayWib();
        $row->growth_stage_auto = $this->toBool($row->growth_stage_auto ?? null, true);
        $row->updated_at        = SupabaseClient::formatLocalTimestamp(isset($row->updated_at) ? (string) $row->updated_at : null);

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
            'select'    => 'id,device_id,preset_key,active_preset_slug,min_ph,max_ph,min_tds,max_tds,min_temp,max_temp,min_moisture,max_moisture,planted_at,growth_stage_auto,updated_at',
            'limit'     => 1,
        ]);

        return $this->normalizeRow($rows[0] ?? null);
    }

    /**
     * Atomic Upsert threshold + umur tanam ke PostgreSQL / Supabase.
     *
     * @param array<string, mixed> $values
     */
    public function updateDeviceThreshold(string $deviceId, array $values, ?string $customToken = null): bool
    {
        $slug      = strtolower(trim((string) ($values['key'] ?? $values['active_preset_slug'] ?? $values['preset_key'] ?? 'selada')));
        $legacyKey = in_array($slug, ['selada', 'stroberi', 'pakcoy'], true) ? $slug : 'custom';

        $plantedAt = isset($values['planted_at']) ? substr(trim((string) $values['planted_at']), 0, 10) : '';
        if (! preg_match('/^\d{4}-\d{2}-\d{2}$/', $plantedAt)) {
            $plantedAt = self::todayWib();
        }

        $stageAuto = array_key_exists('growth_stage_auto', $values)
            ? $this->toBool($values['growth_stage_auto'], true)
            : true;

        $payload = [
            'device_id'          => $deviceId,
            'preset_key'         => $legacyKey,
            'active_preset_slug' => $slug !== '' ? $slug : 'selada',
            'min_ph'             => round((float) $values['min_ph'], 2),
            'max_ph'             => round((float) $values['max_ph'], 2),
            'min_tds'            => (int) $values['min_tds'],
            'max_tds'            => (int) $values['max_tds'],
            'min_temp'           => round((float) $values['min_temp'], 2),
            'max_temp'           => round((float) $values['max_temp'], 2),
            'min_moisture'       => round((float) ($values['min_moisture'] ?? 60.0), 2),
            'max_moisture'       => round((float) ($values['max_moisture'] ?? 80.0), 2),
            'planted_at'         => $plantedAt,
            'growth_stage_auto'  => $stageAuto,
            'updated_at'         => gmdate('Y-m-d\TH:i:s\Z'),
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
