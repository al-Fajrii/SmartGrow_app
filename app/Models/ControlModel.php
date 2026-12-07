<?php

namespace App\Models;

use App\Libraries\SupabaseClient;
use CodeIgniter\Model;
use DateInterval;
use DateTimeImmutable;
use DateTimeZone;

class ControlModel extends Model
{
    protected $table         = 'device_controls';
    protected $primaryKey    = 'id';
    protected $returnType    = 'object';
    protected $allowedFields = [
        'device_id',
        'pump_on',
        'pump_auto',
        'grow_light_on',
        'grow_light_auto',
        'light_on_hour',
        'light_off_hour',
        'nutrient_doser_auto',
        'ph_adjuster_auto',
        'alert_extreme_enabled',
        'auto_cutoff_pump',
        'poll_interval_ms',
        'tank_flush_interval_days',
        'last_tank_flush_at',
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

    public static function toBoolStatic($val, bool $default = false): bool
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

    private function toBool($val, bool $default = false): bool
    {
        return self::toBoolStatic($val, $default);
    }

    /**
     * Evaluasi Jadwal Otomatis Lampu Tanam (Photoperiod Timer — Fitur 1B) di zona waktu Asia/Jakarta.
     *
     * @return array<string, mixed>
     */
    public static function evaluatePhotoperiod(bool $lightAuto, int $onHour, int $offHour, bool $manualLightOn): array
    {
        $tz      = new DateTimeZone('Asia/Jakarta');
        $nowWib  = new DateTimeImmutable('now', $tz);
        $curHour = (int) $nowWib->format('G');

        $onH  = max(0, min(23, $onHour));
        $offH = max(0, min(23, $offHour));

        if ($onH === $offH) {
            $scheduledOn = true;
            $lightHours  = 24;
        } elseif ($onH < $offH) {
            $scheduledOn = ($curHour >= $onH && $curHour < $offH);
            $lightHours  = $offH - $onH;
        } else {
            $scheduledOn = ($curHour >= $onH || $curHour < $offH);
            $lightHours  = (24 - $onH) + $offH;
        }

        $darkHours   = max(0, 24 - $lightHours);
        $effectiveOn = $lightAuto ? $scheduledOn : false;
        $onStr       = sprintf('%02d:00', $onH);
        $offStr      = sprintf('%02d:00', $offH);

        if ($lightAuto) {
            $statusText = $effectiveOn
                ? "Menyala Terjadwal ({$onStr}–{$offStr})"
                : "Istirahat Gelap (Nyala {$onStr})";
        } else {
            $statusText = 'Mode Manual (Jadwal Nonaktif)';
        }

        return [
            'grow_light_auto'      => $lightAuto,
            'light_on_hour'        => $onH,
            'light_off_hour'       => $offH,
            'current_hour_wib'     => $curHour,
            'duration_light_hours' => $lightHours,
            'duration_dark_hours'  => $darkHours,
            'schedule_label'       => "{$onStr}–{$offStr} WIB",
            'cycle_note'           => "{$lightHours} jam terang • {$darkHours} jam istirahat gelap",
            'effective_light_on'   => $effectiveOn,
            'status_text'          => $statusText,
        ];
    }

    /**
     * Evaluasi Pengingat Kuras Air Tandon (Anti-Nutrient Lockout — Fitur 1C) di zona waktu Asia/Jakarta.
     *
     * @return array<string, mixed>
     */
    public static function evaluateTankFlush(?string $lastFlushRaw, int $intervalDays = 14): array
    {
        $tz    = new DateTimeZone('Asia/Jakarta');
        $today = new DateTimeImmutable('today', $tz);

        $interval = in_array($intervalDays, [10, 14, 21, 30], true) ? $intervalDays : 14;

        $lastFlushDate = $today;
        if ($lastFlushRaw !== null && trim($lastFlushRaw) !== '') {
            $clean  = substr(trim($lastFlushRaw), 0, 10);
            $parsed = DateTimeImmutable::createFromFormat('!Y-m-d', $clean, $tz);
            if ($parsed instanceof DateTimeImmutable) {
                $lastFlushDate = $parsed > $today ? $today : $parsed;
            }
        }

        $daysSince     = (int) $lastFlushDate->diff($today)->format('%a');
        $daysRemaining = max(0, $interval - $daysSince);
        $isDue         = ($daysSince >= $interval);
        $isSoon        = (! $isDue && $daysRemaining <= 2);
        $freshnessPct  = max(0, min(100, (int) round((($interval - min($interval, $daysSince)) / $interval) * 100)));
        $nextFlushDate = $lastFlushDate->add(new DateInterval('P' . $interval . 'D'));

        if ($isDue) {
            $tone       = 'danger';
            $badgeLabel = 'Waktunya Kuras!';
            $heroText   = 'Waktunya Ganti Air Tandon!';
            $noteText   = 'Air tandon sudah dipakai ' . $daysSince . ' hari. Yuk kuras & ganti air nutrisi baru agar sayur tetap segar dan tidak menguning.';
        } elseif ($isSoon) {
            $tone       = 'warning';
            $badgeLabel = 'Segera Kuras';
            $heroText   = 'Kuras Tandon: ' . $daysRemaining . ' hari lagi';
            $noteText   = 'Jadwal ganti air tandon sebentar lagi (' . $daysRemaining . ' hari lagi) untuk mencegah penumpukan sisa garam nutrisi.';
        } else {
            $tone       = 'success';
            $badgeLabel = 'Air Masih Segar';
            $heroText   = 'Kuras Tandon: ' . $daysRemaining . ' hari lagi';
            $noteText   = 'Kualitas larutan nutrisi masih seimbang. Ganti air tandon secara rutin agar akar selalu menyerap nutrisi secara maksimal.';
        }

        return [
            'last_flush_at'    => $lastFlushDate->format('Y-m-d'),
            'today_wib'        => $today->format('Y-m-d'),
            'last_flush_label' => PresetModel::formatShortIndoDate($lastFlushDate),
            'next_flush_date'  => $nextFlushDate->format('Y-m-d'),
            'next_flush_label' => PresetModel::formatShortIndoDate($nextFlushDate),
            'interval_days'    => $interval,
            'days_since'       => $daysSince,
            'days_remaining'   => $daysRemaining,
            'freshness_pct'    => $freshnessPct,
            'is_due'           => $isDue,
            'is_soon'          => $isSoon,
            'tone'             => $tone,
            'badge_label'      => $badgeLabel,
            'hero_text'        => $heroText,
            'note_text'        => $noteText,
        ];
    }

    public function getDefaults(string $deviceId = 'SG-LITE-001'): object
    {
        $photo = self::evaluatePhotoperiod(true, 6, 20, false);

        return (object) [
            'id'                       => 0,
            'device_id'                => $deviceId,
            'pump_on'                  => true,
            'pump_auto'                => true,
            'grow_light_on'            => (bool) $photo['effective_light_on'],
            'grow_light_auto'          => true,
            'light_on_hour'            => 6,
            'light_off_hour'           => 20,
            'nutrient_doser_auto'      => true,
            'ph_adjuster_auto'         => true,
            'alert_extreme_enabled'    => true,
            'auto_cutoff_pump'         => true,
            'poll_interval_ms'         => 5000,
            'tank_flush_interval_days' => 14,
            'last_tank_flush_at'       => self::todayWib(),
            'updated_at'               => null,
        ];
    }

    public function normalizeRow(?object $row, string $deviceId = 'SG-LITE-001'): object
    {
        if ($row === null) {
            return $this->getDefaults($deviceId);
        }

        $pollMs = isset($row->poll_interval_ms) ? (int) $row->poll_interval_ms : 5000;
        if (! in_array($pollMs, [3000, 5000, 10000, 30000], true)) {
            $pollMs = 5000;
        }

        $onHour  = isset($row->light_on_hour) ? max(0, min(23, (int) $row->light_on_hour)) : 6;
        $offHour = isset($row->light_off_hour) ? max(0, min(23, (int) $row->light_off_hour)) : 20;

        $flushInt = isset($row->tank_flush_interval_days) ? (int) $row->tank_flush_interval_days : 14;
        if (! in_array($flushInt, [10, 14, 21, 30], true)) {
            $flushInt = 14;
        }

        $rawFlush = isset($row->last_tank_flush_at) ? substr(trim((string) $row->last_tank_flush_at), 0, 10) : '';
        $flushAt  = preg_match('/^\d{4}-\d{2}-\d{2}$/', $rawFlush) ? $rawFlush : self::todayWib();

        return (object) [
            'id'                       => isset($row->id) ? (int) $row->id : 0,
            'device_id'                => (string) ($row->device_id ?? $deviceId),
            'pump_on'                  => $this->toBool($row->pump_on ?? null, true),
            'pump_auto'                => $this->toBool($row->pump_auto ?? null, true),
            'grow_light_on'            => $this->toBool($row->grow_light_on ?? null, false),
            'grow_light_auto'          => $this->toBool($row->grow_light_auto ?? null, true),
            'light_on_hour'            => $onHour,
            'light_off_hour'           => $offHour,
            'nutrient_doser_auto'      => $this->toBool($row->nutrient_doser_auto ?? null, true),
            'ph_adjuster_auto'         => $this->toBool($row->ph_adjuster_auto ?? null, true),
            'alert_extreme_enabled'    => $this->toBool($row->alert_extreme_enabled ?? null, true),
            'auto_cutoff_pump'         => $this->toBool($row->auto_cutoff_pump ?? null, true),
            'poll_interval_ms'         => $pollMs,
            'tank_flush_interval_days' => $flushInt,
            'last_tank_flush_at'       => $flushAt,
            'updated_at'               => SupabaseClient::formatLocalTimestamp(isset($row->updated_at) ? (string) $row->updated_at : null),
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
            'select'    => 'id,device_id,pump_on,pump_auto,grow_light_on,grow_light_auto,light_on_hour,light_off_hour,nutrient_doser_auto,ph_adjuster_auto,alert_extreme_enabled,auto_cutoff_pump,poll_interval_ms,tank_flush_interval_days,last_tank_flush_at,updated_at',
            'limit'     => 1,
        ]);

        return $this->normalizeRow($rows[0] ?? null, $deviceId);
    }

    /**
     * Update parsial atau penuh state kontrol aktuator, jadwal lampu (1B), & pengingat kuras tandon (1C).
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

        $onHour = array_key_exists('light_on_hour', $changes)
            ? max(0, min(23, (int) $changes['light_on_hour']))
            : (int) $current->light_on_hour;
        $offHour = array_key_exists('light_off_hour', $changes)
            ? max(0, min(23, (int) $changes['light_off_hour']))
            : (int) $current->light_off_hour;

        if (array_key_exists('grow_light_auto', $changes)) {
            $lightAuto = $this->toBool($changes['grow_light_auto'], true);
        } elseif (array_key_exists('grow_light_on', $changes) && ! array_key_exists('light_on_hour', $changes) && ! array_key_exists('light_off_hour', $changes)) {
            // Jika pengguna menggeser sakelar lampu secara manual, alihkan ke mode Manual
            $lightAuto = false;
        } else {
            $lightAuto = (bool) $current->grow_light_auto;
        }

        $manualLight = array_key_exists('grow_light_on', $changes)
            ? $this->toBool($changes['grow_light_on'])
            : (bool) $current->grow_light_on;

        $photo          = self::evaluatePhotoperiod($lightAuto, $onHour, $offHour, $manualLight);
        $effectiveLight = (bool) $photo['effective_light_on'];

        $flushInt = array_key_exists('tank_flush_interval_days', $changes)
            ? (int) $changes['tank_flush_interval_days']
            : (int) $current->tank_flush_interval_days;
        if (! in_array($flushInt, [10, 14, 21, 30], true)) {
            $flushInt = 14;
        }

        if (! empty($changes['reset_tank_flush'])) {
            $flushAt = self::todayWib();
        } elseif (! empty($changes['last_tank_flush_at'])) {
            $cand    = substr(trim((string) $changes['last_tank_flush_at']), 0, 10);
            $flushAt = preg_match('/^\d{4}-\d{2}-\d{2}$/', $cand) ? $cand : (string) $current->last_tank_flush_at;
        } else {
            $flushAt = (string) $current->last_tank_flush_at;
        }

        // Pastikan tanggal kuras tidak melebihi hari ini WIB
        if ($flushAt > self::todayWib()) {
            $flushAt = self::todayWib();
        }

        if (array_key_exists('pump_auto', $changes)) {
            $pumpAuto = $this->toBool($changes['pump_auto'], true);
        } elseif (array_key_exists('pump_on', $changes)) {
            // Menggeser sakelar pompa secara manual otomatis mengalihkan pompa ke mode Manual
            $pumpAuto = false;
        } else {
            $pumpAuto = (bool) $current->pump_auto;
        }

        $payload = [
            'device_id'                => $deviceId,
            'pump_on'                  => array_key_exists('pump_on', $changes) ? $this->toBool($changes['pump_on']) : $current->pump_on,
            'pump_auto'                => $pumpAuto,
            'grow_light_on'            => $effectiveLight,
            'grow_light_auto'          => $lightAuto,
            'light_on_hour'            => $onHour,
            'light_off_hour'           => $offHour,
            'nutrient_doser_auto'      => array_key_exists('nutrient_doser_auto', $changes) ? $this->toBool($changes['nutrient_doser_auto']) : $current->nutrient_doser_auto,
            'ph_adjuster_auto'         => array_key_exists('ph_adjuster_auto', $changes) ? $this->toBool($changes['ph_adjuster_auto']) : $current->ph_adjuster_auto,
            'alert_extreme_enabled'    => array_key_exists('alert_extreme_enabled', $changes) ? $this->toBool($changes['alert_extreme_enabled']) : $current->alert_extreme_enabled,
            'auto_cutoff_pump'         => array_key_exists('auto_cutoff_pump', $changes) ? $this->toBool($changes['auto_cutoff_pump']) : $current->auto_cutoff_pump,
            'poll_interval_ms'         => $pollMs,
            'tank_flush_interval_days' => $flushInt,
            'last_tank_flush_at'       => $flushAt,
            'updated_at'               => gmdate('Y-m-d\TH:i:s\Z'),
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
