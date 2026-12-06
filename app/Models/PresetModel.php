<?php

namespace App\Models;

use App\Libraries\SupabaseClient;
use CodeIgniter\Model;
use DateInterval;
use DateTimeImmutable;
use DateTimeZone;

class PresetModel extends Model
{
    protected $table         = 'plant_presets';
    protected $primaryKey    = 'preset_key';
    protected $returnType    = 'object';
    protected $allowedFields = [
        'preset_key',
        'device_id',
        'name',
        'tag',
        'guide',
        'desc_text',
        'min_ph',
        'max_ph',
        'min_tds',
        'max_tds',
        'min_temp',
        'max_temp',
        'harvest_days',
        'stages_json',
        'is_builtin',
        'is_deleted',
        'created_at',
        'updated_at',
    ];

    private const INDO_MONTHS = [
        1  => 'Jan',
        2  => 'Feb',
        3  => 'Mar',
        4  => 'Apr',
        5  => 'Mei',
        6  => 'Jun',
        7  => 'Jul',
        8  => 'Agu',
        9  => 'Sep',
        10 => 'Okt',
        11 => 'Nov',
        12 => 'Des',
    ];

    public function __construct()
    {
        if (SupabaseClient::canUseDirectDatabase()) {
            parent::__construct();
        }
    }

    /**
     * Daftar preset bawaan teruji riset beserta kurva 3 fase pertumbuhan (Bibit -> Remaja -> Dewasa).
     *
     * @return array<string, array<string, mixed>>
     */
    public static function getBuiltinPresets(): array
    {
        return [
            'selada' => [
                'key'          => 'selada',
                'tag'          => 'Selada',
                'name'         => 'Selada Hidroponik',
                'guide'        => 'Estimasi panen 30–35 hari • Nutrisi bertahap & suhu sejuk',
                'min_ph'       => 5.50,
                'max_ph'       => 6.50,
                'min_tds'      => 500,
                'max_tds'      => 800,
                'min_temp'     => 18.00,
                'max_temp'     => 28.00,
                'harvest_days' => 32,
                'is_builtin'   => true,
                'desc'         => 'Takaran nutrisi, keasaman pH, dan suhu air dijaga otomatis sesuai fase umur Selada.',
                'stages'       => [
                    [
                        'key'        => 'bibit',
                        'day_start'  => 1,
                        'day_end'    => 10,
                        'label'      => 'Fase Bibit',
                        'short_desc' => 'Nutrisi lembut agar akar baru cepat beradaptasi',
                        'min_tds'    => 350,
                        'max_tds'    => 500,
                    ],
                    [
                        'key'        => 'remaja',
                        'day_start'  => 11,
                        'day_end'    => 21,
                        'label'      => 'Fase Remaja',
                        'short_desc' => 'Pertumbuhan helai daun hijau mulai pesat',
                        'min_tds'    => 500,
                        'max_tds'    => 650,
                    ],
                    [
                        'key'        => 'dewasa',
                        'day_start'  => 22,
                        'day_end'    => 32,
                        'label'      => 'Fase Dewasa',
                        'short_desc' => 'Pemadatan daun renyah menjelang panen',
                        'min_tds'    => 650,
                        'max_tds'    => 800,
                    ],
                ],
            ],
            'pakcoy' => [
                'key'          => 'pakcoy',
                'tag'          => 'Pakcoy',
                'name'         => 'Pakcoy Hidroponik',
                'guide'        => 'Estimasi panen 25–30 hari • Pertumbuhan daun cepat & renyah',
                'min_ph'       => 6.00,
                'max_ph'       => 6.80,
                'min_tds'      => 1000,
                'max_tds'      => 1400,
                'min_temp'     => 18.00,
                'max_temp'     => 28.00,
                'harvest_days' => 28,
                'is_builtin'   => true,
                'desc'         => 'Takaran nutrisi, keasaman pH, dan suhu air dijaga otomatis sesuai fase umur Pakcoy.',
                'stages'       => [
                    [
                        'key'        => 'bibit',
                        'day_start'  => 1,
                        'day_end'    => 8,
                        'label'      => 'Fase Bibit',
                        'short_desc' => 'Nutrisi awal agar akar bibit muda tidak stres',
                        'min_tds'    => 500,
                        'max_tds'    => 750,
                    ],
                    [
                        'key'        => 'remaja',
                        'day_start'  => 9,
                        'day_end'    => 18,
                        'label'      => 'Fase Remaja',
                        'short_desc' => 'Pembentukan batang & daun hijau segar',
                        'min_tds'    => 800,
                        'max_tds'    => 1100,
                    ],
                    [
                        'key'        => 'dewasa',
                        'day_start'  => 19,
                        'day_end'    => 28,
                        'label'      => 'Fase Dewasa',
                        'short_desc' => 'Penebalan bonggol renyah siap dipanen',
                        'min_tds'    => 1050,
                        'max_tds'    => 1400,
                    ],
                ],
            ],
            'stroberi' => [
                'key'          => 'stroberi',
                'tag'          => 'Stroberi',
                'name'         => 'Stroberi Hidroponik',
                'guide'        => 'Estimasi panen 60–75 hari • Nutrisi bertahap hingga berbuah',
                'min_ph'       => 5.50,
                'max_ph'       => 6.20,
                'min_tds'      => 1200,
                'max_tds'      => 1500,
                'min_temp'     => 16.00,
                'max_temp'     => 25.00,
                'harvest_days' => 65,
                'is_builtin'   => true,
                'desc'         => 'Takaran nutrisi, keasaman pH, dan suhu air dijaga otomatis sesuai fase umur Stroberi.',
                'stages'       => [
                    [
                        'key'        => 'bibit',
                        'day_start'  => 1,
                        'day_end'    => 18,
                        'label'      => 'Fase Bibit',
                        'short_desc' => 'Penguatan akar & tunas daun awal',
                        'min_tds'    => 600,
                        'max_tds'    => 900,
                    ],
                    [
                        'key'        => 'remaja',
                        'day_start'  => 19,
                        'day_end'    => 42,
                        'label'      => 'Fase Berbunga',
                        'short_desc' => 'Pertumbuhan tajuk rimbun & muncul bunga',
                        'min_tds'    => 900,
                        'max_tds'    => 1200,
                    ],
                    [
                        'key'        => 'dewasa',
                        'day_start'  => 43,
                        'day_end'    => 65,
                        'label'      => 'Fase Berbuah',
                        'short_desc' => 'Pembesaran & pemanisan buah stroberi',
                        'min_tds'    => 1200,
                        'max_tds'    => 1500,
                    ],
                ],
            ],
        ];
    }

    /**
     * Bangun kurva 3 fase proporsional otomatis jika ada tanaman baru di DB yang belum mengisi stages_json.
     *
     * @return list<array<string, mixed>>
     */
    public static function buildDefaultStages(int $harvestDays, int $minTds, int $maxTds): array
    {
        $days = max(14, $harvestDays);
        $d1   = max(3, (int) round($days * 0.30));
        $d2   = max($d1 + 3, (int) round($days * 0.65));

        $s1Min = max(250, (int) (round(($minTds * 0.65) / 10) * 10));
        $s1Max = max($s1Min + 100, (int) (round(($maxTds * 0.65) / 10) * 10));
        $s2Min = max($s1Min + 50, (int) (round(($minTds * 0.85) / 10) * 10));
        $s2Max = max($s2Min + 100, (int) (round(($maxTds * 0.85) / 10) * 10));

        return [
            [
                'key'        => 'bibit',
                'day_start'  => 1,
                'day_end'    => $d1,
                'label'      => 'Fase Bibit',
                'short_desc' => 'Nutrisi lembut untuk adaptasi akar muda',
                'min_tds'    => $s1Min,
                'max_tds'    => $s1Max,
            ],
            [
                'key'        => 'remaja',
                'day_start'  => $d1 + 1,
                'day_end'    => $d2,
                'label'      => 'Fase Remaja',
                'short_desc' => 'Pertumbuhan daun dan batang mulai aktif',
                'min_tds'    => $s2Min,
                'max_tds'    => $s2Max,
            ],
            [
                'key'        => 'dewasa',
                'day_start'  => $d2 + 1,
                'day_end'    => $days,
                'label'      => 'Fase Dewasa',
                'short_desc' => 'Pematangan optimal menjelang waktu panen',
                'min_tds'    => $minTds,
                'max_tds'    => $maxTds,
            ],
        ];
    }

    /**
     * Konversi baris mentah RPC / DB ke array format standar aplikasi.
     *
     * @param array<string, mixed>|object $raw
     * @return array<string, mixed>
     */
    public static function normalizePresetArray($raw): array
    {
        $builtins = self::getBuiltinPresets();
        $arr      = is_object($raw) ? (array) $raw : (array) $raw;
        $key      = strtolower(trim((string) ($arr['preset_key'] ?? $arr['key'] ?? 'selada')));
        $fallback = $builtins[$key] ?? null;

        $name        = trim((string) ($arr['name'] ?? ($fallback['name'] ?? 'Tanaman Hidroponik')));
        $tag         = trim((string) ($arr['tag'] ?? $name));
        $minPh       = round((float) ($arr['min_ph'] ?? ($fallback['min_ph'] ?? 5.50)), 2);
        $maxPh       = round((float) ($arr['max_ph'] ?? ($fallback['max_ph'] ?? 6.50)), 2);
        $minTd       = (int) ($arr['min_tds'] ?? ($fallback['min_tds'] ?? 500));
        $maxTd       = (int) ($arr['max_tds'] ?? ($fallback['max_tds'] ?? 800));
        $minTp       = round((float) ($arr['min_temp'] ?? ($fallback['min_temp'] ?? 18.0)), 2);
        $maxTp       = round((float) ($arr['max_temp'] ?? ($fallback['max_temp'] ?? 28.0)), 2);
        $harvestDays = (int) ($arr['harvest_days'] ?? ($fallback['harvest_days'] ?? 32));
        if ($harvestDays < 7) {
            $harvestDays = 32;
        }

        $rawStages = $arr['stages'] ?? $arr['stages_json'] ?? null;
        if (is_string($rawStages) && trim($rawStages) !== '') {
            $decoded = json_decode($rawStages, true);
            if (is_array($decoded)) {
                $rawStages = $decoded;
            }
        }

        $stages = [];
        if (is_array($rawStages) && count($rawStages) >= 3) {
            foreach (array_values($rawStages) as $idx => $st) {
                if (! is_array($st)) {
                    continue;
                }
                $stages[] = [
                    'key'        => (string) ($st['key'] ?? ($idx === 0 ? 'bibit' : ($idx === 1 ? 'remaja' : 'dewasa'))),
                    'day_start'  => (int) ($st['day_start'] ?? 1),
                    'day_end'    => (int) ($st['day_end'] ?? $harvestDays),
                    'label'      => (string) ($st['label'] ?? 'Fase Tumbuh'),
                    'short_desc' => (string) ($st['short_desc'] ?? ''),
                    'min_tds'    => (int) ($st['min_tds'] ?? $minTd),
                    'max_tds'    => (int) ($st['max_tds'] ?? $maxTd),
                ];
            }
        }

        if (count($stages) < 3) {
            $stages = $fallback['stages'] ?? self::buildDefaultStages($harvestDays, $minTd, $maxTd);
        }

        $guide = trim((string) ($arr['guide'] ?? ''));
        if ($guide === '') {
            $guide = sprintf('Estimasi panen ±%d hari • pH %.1f–%.1f', $harvestDays, $minPh, $maxPh);
        }

        $desc = trim((string) ($arr['desc'] ?? $arr['desc_text'] ?? ''));
        if ($desc === '') {
            $desc = sprintf(
                'Takaran nutrisi, keasaman pH %.2f–%.2f, dan suhu %.1f–%.1f°C dijaga otomatis sesuai fase umur %s.',
                $minPh,
                $maxPh,
                $minTp,
                $maxTp,
                $name
            );
        }

        return [
            'key'          => $key,
            'tag'          => $tag,
            'name'         => $name,
            'guide'        => $guide,
            'min_ph'       => $minPh,
            'max_ph'       => $maxPh,
            'min_tds'      => $minTd,
            'max_tds'      => $maxTd,
            'min_temp'     => $minTp,
            'max_temp'     => $maxTp,
            'harvest_days' => $harvestDays,
            'stages'       => $stages,
            'is_builtin'   => ! empty($arr['is_builtin']) || isset($builtins[$key]),
            'desc'         => $desc,
        ];
    }

    public static function formatShortIndoDate(DateTimeImmutable $dt): string
    {
        $day   = $dt->format('d');
        $month = self::INDO_MONTHS[(int) $dt->format('n')] ?? $dt->format('M');
        $year  = $dt->format('Y');

        return "{$day} {$month} {$year}";
    }

    /**
     * Hitung Hari Setelah Tanam (HST), Fase Pertumbuhan Aktif, Estimasi Panen, & Target Nutrisi Bertahap.
     *
     * @param array<string, mixed> $preset
     * @return array<string, mixed>
     */
    public static function evaluateGrowthState(array $preset, ?string $plantedAtRaw, bool $stageAuto = true): array
    {
        $tz    = new DateTimeZone('Asia/Jakarta');
        $today = new DateTimeImmutable('today', $tz);

        $plantedDate = $today;
        if ($plantedAtRaw !== null && trim($plantedAtRaw) !== '') {
            $cleanDate = substr(trim($plantedAtRaw), 0, 10);
            $parsed    = DateTimeImmutable::createFromFormat('!Y-m-d', $cleanDate, $tz);
            if ($parsed instanceof DateTimeImmutable) {
                $plantedDate = $parsed > $today ? $today : $parsed;
            }
        }

        $diffDays       = (int) $plantedDate->diff($today)->format('%a');
        $hst            = max(1, $diffDays + 1);
        $harvestDays    = max(7, (int) ($preset['harvest_days'] ?? 32));
        $daysRemaining  = max(0, $harvestDays - $hst);
        $isHarvestReady = ($hst >= $harvestDays);
        $progressPct    = min(100, max(4, (int) round(($hst / $harvestDays) * 100)));

        $harvestDate = $plantedDate->add(new DateInterval('P' . max(0, $harvestDays - 1) . 'D'));

        $stages = (! empty($preset['stages']) && is_array($preset['stages']))
            ? array_values($preset['stages'])
            : self::buildDefaultStages($harvestDays, (int) ($preset['min_tds'] ?? 500), (int) ($preset['max_tds'] ?? 800));

        $stageIndex = 2;
        if ($hst <= (int) ($stages[0]['day_end'] ?? 10)) {
            $stageIndex = 0;
        } elseif ($hst <= (int) ($stages[1]['day_end'] ?? 20)) {
            $stageIndex = 1;
        }

        $activeStage = $stages[$stageIndex] ?? $stages[count($stages) - 1];
        $targetMin   = $stageAuto ? (int) $activeStage['min_tds'] : (int) ($preset['min_tds'] ?? 500);
        $targetMax   = $stageAuto ? (int) $activeStage['max_tds'] : (int) ($preset['max_tds'] ?? 800);

        return [
            'planted_at'        => $plantedDate->format('Y-m-d'),
            'today_wib'         => $today->format('Y-m-d'),
            'planted_label'     => self::formatShortIndoDate($plantedDate),
            'harvest_date'      => $harvestDate->format('Y-m-d'),
            'harvest_label'     => self::formatShortIndoDate($harvestDate),
            'hst'               => $hst,
            'harvest_days'      => $harvestDays,
            'days_remaining'    => $daysRemaining,
            'is_harvest_ready'  => $isHarvestReady,
            'progress_pct'      => $progressPct,
            'growth_stage_auto' => $stageAuto,
            'stage_index'       => $stageIndex,
            'stage_key'         => (string) ($activeStage['key'] ?? 'bibit'),
            'stage_base_label'  => (string) ($activeStage['label'] ?? 'Fase Bibit'),
            'stage_label'       => $isHarvestReady ? 'Siap Dipanen!' : (string) ($activeStage['label'] ?? 'Fase Bibit'),
            'stage_desc'        => $isHarvestReady
                ? 'Tanaman sudah mencapai usia panen optimal dan siap dipetik segar.'
                : (string) ($activeStage['short_desc'] ?? ''),
            'target_min_tds'    => $targetMin,
            'target_max_tds'    => $targetMax,
            'stages'            => $stages,
        ];
    }

    /**
     * Hitung tanggal tanam mundur otomatis ketika pengguna memilih fase (Bibit / Remaja / Dewasa).
     *
     * @param array<string, mixed> $preset
     */
    public static function resolvePlantedDateForStage(array $preset, string $stageKey): string
    {
        $tz     = new DateTimeZone('Asia/Jakarta');
        $today  = new DateTimeImmutable('today', $tz);
        $stages = (! empty($preset['stages']) && is_array($preset['stages']))
            ? array_values($preset['stages'])
            : self::buildDefaultStages((int) ($preset['harvest_days'] ?? 32), (int) ($preset['min_tds'] ?? 500), (int) ($preset['max_tds'] ?? 800));

        $dayStart = 1;
        foreach ($stages as $st) {
            if (($st['key'] ?? '') === $stageKey) {
                $dayStart = max(1, (int) ($st['day_start'] ?? 1));
                break;
            }
        }

        if ($dayStart <= 1) {
            return $today->format('Y-m-d');
        }

        return $today->sub(new DateInterval('P' . ($dayStart - 1) . 'D'))->format('Y-m-d');
    }

    /**
     * Ambil katalog preset resmi hasil riset (is_builtin = true & is_deleted = false).
     *
     * @return array<string, array<string, mixed>>
     */
    public function getActivePresets(string $deviceId = 'SG-LITE-001'): array
    {
        $map = self::getBuiltinPresets();

        try {
            if (SupabaseClient::canUseDirectDatabase()) {
                $rows = $this->where('is_deleted', false)
                    ->where('is_builtin', true)
                    ->orderBy('created_at', 'ASC')
                    ->findAll();
            } else {
                $client = new SupabaseClient();
                $rows   = $client->select('plant_presets', [
                    'is_deleted' => 'eq.false',
                    'is_builtin' => 'eq.true',
                    'select'     => 'preset_key,name,tag,guide,desc_text,min_ph,max_ph,min_tds,max_tds,min_temp,max_temp,harvest_days,stages_json,is_builtin',
                    'order'      => 'created_at.asc',
                ]);
            }

            foreach ($rows as $row) {
                $norm = self::normalizePresetArray($row);
                if (! empty($norm['is_builtin']) && $norm['key'] !== '' && $norm['key'] !== 'custom') {
                    $map[$norm['key']] = $norm;
                }
            }
        } catch (\Throwable $e) {
            // Gunakan preset riset bawaan jika koneksi database sedang sibuk
        }

        return $map;
    }
}
