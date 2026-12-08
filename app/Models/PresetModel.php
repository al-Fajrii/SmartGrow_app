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
        'min_moisture',
        'max_moisture',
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
                'guide'        => 'Estimasi panen 30–35 hari • Nutrisi bertahap & kelembaban merata',
                'min_ph'       => 5.50,
                'max_ph'       => 6.50,
                'min_tds'      => 500,
                'max_tds'      => 800,
                'min_temp'     => 18.00,
                'max_temp'     => 28.00,
                'min_moisture' => 60.00,
                'max_moisture' => 80.00,
                'harvest_days' => 32,
                'is_builtin'   => true,
                'desc'         => 'Takaran nutrisi, keasaman pH, dan kelembaban tanah dijaga otomatis sesuai fase umur Selada.',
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
                'min_moisture' => 60.00,
                'max_moisture' => 78.00,
                'harvest_days' => 28,
                'is_builtin'   => true,
                'desc'         => 'Takaran nutrisi, keasaman pH, dan kelembaban tanah dijaga otomatis sesuai fase umur Pakcoy.',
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
                'min_moisture' => 55.00,
                'max_moisture' => 75.00,
                'harvest_days' => 65,
                'is_builtin'   => true,
                'desc'         => 'Takaran nutrisi, keasaman pH, dan kelembaban tanah dijaga otomatis sesuai fase umur Stroberi.',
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
        $minMoist    = round((float) ($arr['min_moisture'] ?? ($fallback['min_moisture'] ?? 60.0)), 1);
        $maxMoist    = round((float) ($arr['max_moisture'] ?? ($fallback['max_moisture'] ?? 80.0)), 1);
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
        if ($desc === '' || stripos($desc, 'suhu') !== false) {
            $desc = $isBuiltinCheck = (isset($builtins[$key]) || ControlModel::toBoolStatic($arr['is_builtin'] ?? false, false))
                ? sprintf('Takaran nutrisi, keasaman pH %.1f–%.1f, dan kelembaban tanah %d–%d%% dijaga otomatis sesuai fase umur %s.', $minPh, $maxPh, (int) round($minMoist), (int) round($maxMoist), $name)
                : sprintf('Racikan kustom %s: pH %.1f–%.1f, nutrisi puncak %d–%d ppm, dan kelembaban tanah %d–%d%%.', $name, $minPh, $maxPh, $minTd, $maxTd, (int) round($minMoist), (int) round($maxMoist));
        }

        $guide = preg_replace('/\s*&\s*suhu sejuk/i', ' & kelembaban merata', $guide) ?? $guide;

        $isBuiltin = isset($builtins[$key]) || ControlModel::toBoolStatic($arr['is_builtin'] ?? false, false);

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
            'min_moisture' => $minMoist,
            'max_moisture' => $maxMoist,
            'harvest_days' => $harvestDays,
            'stages'       => $stages,
            'is_builtin'   => $isBuiltin,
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
     * Ambil seluruh katalog preset aktif: Rekomendasi Riset (is_builtin = true) + Preset Kustom Pengguna.
     *
     * @return array<string, array<string, mixed>>
     */
    public function getActivePresets(string $deviceId = 'SG-LITE-001'): array
    {
        $map = self::getBuiltinPresets();

        try {
            if (SupabaseClient::canUseDirectDatabase()) {
                $rows = $this->where('is_deleted', false)
                    ->groupStart()
                        ->where('is_builtin', true)
                        ->orWhere('device_id', $deviceId)
                        ->orWhere('device_id', null)
                    ->groupEnd()
                    ->orderBy('is_builtin', 'DESC')
                    ->orderBy('created_at', 'ASC')
                    ->findAll();
            } else {
                $client = new SupabaseClient();
                $rows   = $client->select('plant_presets', [
                    'is_deleted' => 'eq.false',
                    'or'         => '(is_builtin.eq.true,device_id.eq.' . $deviceId . ',device_id.is.null)',
                    'select'     => 'preset_key,device_id,name,tag,guide,desc_text,min_ph,max_ph,min_tds,max_tds,min_temp,max_temp,min_moisture,max_moisture,harvest_days,stages_json,is_builtin,created_at',
                    'order'      => 'is_builtin.desc,created_at.asc',
                ]);
            }

            foreach ($rows as $row) {
                $norm = self::normalizePresetArray($row);
                if ($norm['key'] !== '' && $norm['key'] !== 'custom') {
                    $map[$norm['key']] = $norm;
                }
            }
        } catch (\Throwable $e) {
            // Gunakan preset riset bawaan jika koneksi database sedang sibuk
        }

        return $map;
    }

    /**
     * Bentuk slug aman untuk preset kustom dan cegah tabrakan dengan kunci preset riset bawaan.
     */
    public static function buildCustomPresetSlug(string $name): string
    {
        $slug = strtolower(trim($name));
        $slug = (string) preg_replace('/[^a-z0-9]+/', '-', $slug);
        $slug = trim($slug, '-');

        if ($slug === '') {
            $slug = 'racikan-' . substr((string) time(), -4);
        }

        $reserved = array_merge(array_keys(self::getBuiltinPresets()), ['custom']);
        if (in_array($slug, $reserved, true)) {
            $slug = 'kustom-' . $slug;
        }

        return substr($slug, 0, 48);
    }

    /**
     * Buat atau perbarui (CRUD) Preset Tanaman Kustom milik pengguna di tabel plant_presets.
     *
     * @param array<string, mixed> $input
     * @return array<string, mixed>
     */
    public function saveCustomPreset(string $deviceId, array $input, ?string $customToken = null): array
    {
        $builtins   = self::getBuiltinPresets();
        $editingKey = strtolower(trim((string) ($input['editing_key'] ?? $input['preset_key'] ?? '')));

        if ($editingKey !== '' && (isset($builtins[$editingKey]) || $editingKey === 'custom')) {
            throw new \InvalidArgumentException('Preset rekomendasi riset mendalam tidak dapat diubah.');
        }

        $name = trim((string) ($input['name'] ?? ''));
        if (mb_strlen($name) < 2 || mb_strlen($name) > 60) {
            throw new \InvalidArgumentException('Nama tanaman wajib diisi (2–60 karakter).');
        }

        $minPh       = isset($input['min_ph']) ? round((float) $input['min_ph'], 2) : 5.50;
        $maxPh       = isset($input['max_ph']) ? round((float) $input['max_ph'], 2) : 6.50;
        $minTds      = isset($input['min_tds']) ? (int) $input['min_tds'] : 600;
        $maxTds      = isset($input['max_tds']) ? (int) $input['max_tds'] : 900;
        $minTemp     = isset($input['min_temp']) ? round((float) $input['min_temp'], 2) : 18.00;
        $maxTemp     = isset($input['max_temp']) ? round((float) $input['max_temp'], 2) : 28.00;
        if ($minTemp < 5 || $maxTemp > 50 || $minTemp >= $maxTemp) {
            $minTemp = 18.00;
            $maxTemp = 28.00;
        }
        $minMoist    = isset($input['min_moisture']) ? round((float) $input['min_moisture'], 1) : 60.0;
        $maxMoist    = isset($input['max_moisture']) ? round((float) $input['max_moisture'], 1) : 80.0;
        $harvestDays = isset($input['harvest_days']) ? (int) $input['harvest_days'] : 30;
        $guideInput  = trim((string) ($input['guide'] ?? ''));

        if ($minPh < 0 || $maxPh > 14 || $minPh >= $maxPh) {
            throw new \InvalidArgumentException('Rentang pH tidak valid (0–14 dan pH Maks harus lebih besar dari pH Min).');
        }
        if ($minTds < 50 || $maxTds > 5000 || $minTds >= $maxTds) {
            throw new \InvalidArgumentException('Rentang Nutrisi TDS tidak valid (50–5000 ppm dan Maks harus lebih besar dari Min).');
        }
        if ($minMoist < 0 || $maxMoist > 100 || $minMoist >= $maxMoist) {
            throw new \InvalidArgumentException('Rentang Kelembaban Tanah tidak valid (0–100% dan Maks harus lebih besar dari Min).');
        }
        if ($harvestDays < 7 || $harvestDays > 365) {
            throw new \InvalidArgumentException('Estimasi hari panen harus di antara 7–365 hari.');
        }

        $activeCatalog = $this->getActivePresets($deviceId);

        if ($editingKey !== '') {
            $slug = (string) preg_replace('/[^a-z0-9\-]+/', '', $editingKey);
            if ($slug === '' || isset($builtins[$slug]) || $slug === 'custom') {
                throw new \InvalidArgumentException('Kunci preset kustom tidak valid.');
            }
        } else {
            $slug = self::buildCustomPresetSlug($name);
            if (isset($activeCatalog[$slug])) {
                $slug = substr($slug, 0, 42) . '-' . substr((string) time(), -4);
            }
        }

        $words = preg_split('/\s+/', $name) ?: [$name];
        $tag   = mb_substr((string) ($words[0] ?? $name), 0, 24);
        $guide = $guideInput !== ''
            ? mb_substr($guideInput, 0, 140)
            : sprintf('Estimasi panen ±%d hari • Racikan kustom pengguna', $harvestDays);
        $desc = sprintf(
            'Racikan kustom %s: pH %.1f–%.1f, nutrisi puncak %d–%d ppm, dan kelembaban tanah %d–%d%%.',
            $name,
            $minPh,
            $maxPh,
            $minTds,
            $maxTds,
            (int) round($minMoist),
            (int) round($maxMoist)
        );

        $stages = self::buildDefaultStages($harvestDays, $minTds, $maxTds);

        $payload = [
            'preset_key'   => $slug,
            'device_id'    => $deviceId,
            'name'         => $name,
            'tag'          => $tag,
            'guide'        => $guide,
            'desc_text'    => $desc,
            'min_ph'       => $minPh,
            'max_ph'       => $maxPh,
            'min_tds'      => $minTds,
            'max_tds'      => $maxTds,
            'min_temp'     => $minTemp,
            'max_temp'     => $maxTemp,
            'min_moisture' => $minMoist,
            'max_moisture' => $maxMoist,
            'harvest_days' => $harvestDays,
            'stages_json'  => $stages,
            'is_builtin'   => false,
            'is_deleted'   => false,
            'updated_at'   => gmdate('Y-m-d\TH:i:s\Z'),
        ];

        if (SupabaseClient::canUseDirectDatabase()) {
            $dbRow               = $payload;
            $dbRow['stages_json'] = json_encode($stages, JSON_UNESCAPED_UNICODE);
            $dbRow['updated_at'] = date('Y-m-d H:i:s');

            $existing = $this->where('preset_key', $slug)->first();
            if ($existing) {
                $this->update($slug, $dbRow);
            } else {
                $dbRow['created_at'] = date('Y-m-d H:i:s');
                $this->insert($dbRow);
            }
        } else {
            $client = new SupabaseClient($customToken);
            $client->upsert('plant_presets', $payload, 'preset_key');
        }

        return self::normalizePresetArray($payload);
    }

    /**
     * Soft-delete Preset Tanaman Kustom (preset rekomendasi riset tetap terkunci aman).
     */
    public function deleteCustomPreset(string $deviceId, string $presetKey, ?string $customToken = null): bool
    {
        $builtins = self::getBuiltinPresets();
        $cleanKey = strtolower(trim($presetKey));

        if ($cleanKey === '' || isset($builtins[$cleanKey]) || $cleanKey === 'custom') {
            throw new \InvalidArgumentException('Preset rekomendasi riset mendalam tidak dapat dihapus.');
        }

        if (SupabaseClient::canUseDirectDatabase()) {
            return (bool) $this->where('preset_key', $cleanKey)
                ->where('is_builtin', false)
                ->set([
                    'is_deleted' => true,
                    'updated_at' => date('Y-m-d H:i:s'),
                ])
                ->update();
        }

        $client  = new SupabaseClient($customToken);
        $patched = $client->patch('plant_presets', [
            'preset_key' => 'eq.' . $cleanKey,
            'is_builtin' => 'eq.false',
        ], [
            'is_deleted' => true,
            'updated_at' => gmdate('Y-m-d\TH:i:s\Z'),
        ]);

        return $patched !== null;
    }
}
