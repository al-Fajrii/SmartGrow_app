<?php

namespace App\Models;

use App\Libraries\SupabaseClient;
use CodeIgniter\Model;

class ControlModel extends Model
{
    protected $table         = 'device_controls';
    protected $primaryKey    = 'id';
    protected $returnType    = 'object';
    protected $allowedFields = [
        'device_id',
        'pump_on',
        'grow_light_on',
        'nutrient_doser_auto',
        'ph_adjuster_auto',
        'alert_extreme_enabled',
        'auto_cutoff_pump',
        'poll_interval_ms',
        'updated_at',
    ];

    public function __construct()
    {
        if (SupabaseClient::canUseDirectDatabase()) {
            parent::__construct();
        }
    }

    private function toBool($val, bool $default = false): bool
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

    public function getDefaults(string $deviceId = 'SG-LITE-001'): object
    {
        return (object) [
            'id'                    => 0,
            'device_id'             => $deviceId,
            'pump_on'               => true,
            'grow_light_on'         => false,
            'nutrient_doser_auto'   => true,
            'ph_adjuster_auto'      => true,
            'alert_extreme_enabled' => true,
            'auto_cutoff_pump'      => true,
            'poll_interval_ms'      => 5000,
            'updated_at'            => null,
        ];
    }

    private function normalizeRow(?object $row, string $deviceId = 'SG-LITE-001'): object
    {
        if ($row === null) {
            return $this->getDefaults($deviceId);
        }

        $pollMs = isset($row->poll_interval_ms) ? (int) $row->poll_interval_ms : 5000;
        if (! in_array($pollMs, [3000, 5000, 10000, 30000], true)) {
            $pollMs = 5000;
        }

        return (object) [
            'id'                    => isset($row->id) ? (int) $row->id : 0,
            'device_id'             => (string) ($row->device_id ?? $deviceId),
            'pump_on'               => $this->toBool($row->pump_on ?? null, true),
            'grow_light_on'         => $this->toBool($row->grow_light_on ?? null, false),
            'nutrient_doser_auto'   => $this->toBool($row->nutrient_doser_auto ?? null, true),
            'ph_adjuster_auto'      => $this->toBool($row->ph_adjuster_auto ?? null, true),
            'alert_extreme_enabled' => $this->toBool($row->alert_extreme_enabled ?? null, true),
            'auto_cutoff_pump'      => $this->toBool($row->auto_cutoff_pump ?? null, true),
            'poll_interval_ms'      => $pollMs,
            'updated_at'            => SupabaseClient::formatLocalTimestamp(isset($row->updated_at) ? (string) $row->updated_at : null),
        ];
    }

    public function getByDevice(string $deviceId): object
    {
        if (SupabaseClient::canUseDirectDatabase()) {
            $row = $this->where('device_id', $deviceId)
                        ->orderBy('id', 'DESC')
                        ->first();

            return $this->normalizeRow($row, $deviceId);
        }

        $client = new SupabaseClient();
        $rows   = $client->select('device_controls', [
            'device_id' => 'eq.' . $deviceId,
            'select'    => 'id,device_id,pump_on,grow_light_on,nutrient_doser_auto,ph_adjuster_auto,alert_extreme_enabled,auto_cutoff_pump,poll_interval_ms,updated_at',
            'limit'     => 1,
        ]);

        return $this->normalizeRow($rows[0] ?? null, $deviceId);
    }

    /**
     * Update parsial atau penuh state kontrol aktuator & pengaturan proteksi di Supabase.
     *
     * @param array<string, mixed> $changes
     */
    public function updateControls(string $deviceId, array $changes, ?string $customToken = null): ?object
    {
        $current = $this->getByDevice($deviceId);

        $pollMs = isset($changes['poll_interval_ms'])
            ? (int) $changes['poll_interval_ms']
            : (int) $current->poll_interval_ms;
        if (! in_array($pollMs, [3000, 5000, 10000, 30000], true)) {
            $pollMs = 5000;
        }

        $payload = [
            'device_id'             => $deviceId,
            'pump_on'               => array_key_exists('pump_on', $changes) ? $this->toBool($changes['pump_on']) : $current->pump_on,
            'grow_light_on'         => array_key_exists('grow_light_on', $changes) ? $this->toBool($changes['grow_light_on']) : $current->grow_light_on,
            'nutrient_doser_auto'   => array_key_exists('nutrient_doser_auto', $changes) ? $this->toBool($changes['nutrient_doser_auto']) : $current->nutrient_doser_auto,
            'ph_adjuster_auto'      => array_key_exists('ph_adjuster_auto', $changes) ? $this->toBool($changes['ph_adjuster_auto']) : $current->ph_adjuster_auto,
            'alert_extreme_enabled' => array_key_exists('alert_extreme_enabled', $changes) ? $this->toBool($changes['alert_extreme_enabled']) : $current->alert_extreme_enabled,
            'auto_cutoff_pump'      => array_key_exists('auto_cutoff_pump', $changes) ? $this->toBool($changes['auto_cutoff_pump']) : $current->auto_cutoff_pump,
            'poll_interval_ms'      => $pollMs,
            'updated_at'            => gmdate('Y-m-d\TH:i:s\Z'),
        ];

        if (SupabaseClient::canUseDirectDatabase()) {
            $payload['updated_at'] = date('Y-m-d H:i:s');
            $existing              = $this->where('device_id', $deviceId)->first();
            if ($existing && isset($existing->id)) {
                $this->update($existing->id, $payload);
            } else {
                $this->insert($payload);
            }

            return $this->getByDevice($deviceId);
        }

        $client = new SupabaseClient($customToken);
        $saved  = $client->upsert('device_controls', $payload, 'device_id');

        return $saved ? $this->normalizeRow($saved, $deviceId) : null;
    }
}
