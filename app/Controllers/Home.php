<?php

namespace App\Controllers;

use App\Libraries\SupabaseClient;
use App\Models\ControlModel;
use App\Models\SensorModel;
use App\Models\ThresholdModel;

class Home extends BaseController
{
    /**
     * Daftar Preset Tanaman Hidroponik beserta nilai batas ambang (Threshold) masing-masing.
     *
     * @return array<string, array<string, mixed>>
     */
    private function getPlantPresets(): array
    {
        return [
            'selada' => [
                'key'      => 'selada',
                'tag'      => 'Selada',
                'name'     => 'Selada Hidroponik',
                'guide'    => 'Estimasi panen 30–35 hari • Nutrisi ringan & suhu sejuk',
                'min_ph'   => 5.50,
                'max_ph'   => 6.50,
                'min_tds'  => 500,
                'max_tds'  => 800,
                'min_temp' => 18.00,
                'max_temp' => 28.00,
                'desc'     => 'Sistem otomatis mengatur takaran nutrisi, keasaman air, dan suhu agar selalu pas untuk tanaman Selada Anda.',
            ],
            'stroberi' => [
                'key'      => 'stroberi',
                'tag'      => 'Stroberi',
                'name'     => 'Stroberi Hidroponik',
                'guide'    => 'Estimasi panen 60–75 hari • Nutrisi tinggi & air sejuk',
                'min_ph'   => 5.50,
                'max_ph'   => 6.20,
                'min_tds'  => 1200,
                'max_tds'  => 1500,
                'min_temp' => 16.00,
                'max_temp' => 25.00,
                'desc'     => 'Sistem otomatis mengatur takaran nutrisi, keasaman air, dan suhu agar selalu pas untuk tanaman Stroberi Anda.',
            ],
            'pakcoy' => [
                'key'      => 'pakcoy',
                'tag'      => 'Pakcoy',
                'name'     => 'Pakcoy Hidroponik',
                'guide'    => 'Estimasi panen 25–30 hari • Pertumbuhan daun cepat',
                'min_ph'   => 6.00,
                'max_ph'   => 6.80,
                'min_tds'  => 1000,
                'max_tds'  => 1400,
                'min_temp' => 18.00,
                'max_temp' => 28.00,
                'desc'     => 'Sistem otomatis mengatur takaran nutrisi, keasaman air, dan suhu agar selalu pas untuk tanaman Pakcoy Anda.',
            ],
        ];
    }

    /**
     * Deteksi preset yang sedang aktif berdasarkan preset_key atau kecocokan nilai di device_thresholds.
     */
    private function detectActivePresetKey(?string $savedKey, float $minPh, float $maxPh, int $minTds, int $maxTds): string
    {
        $presets = $this->getPlantPresets();
        if ($savedKey !== null && isset($presets[$savedKey])) {
            return $savedKey;
        }
        if ($savedKey === 'custom') {
            return 'custom';
        }

        foreach ($presets as $key => $preset) {
            if (
                abs($minPh - $preset['min_ph']) < 0.05 &&
                abs($maxPh - $preset['max_ph']) < 0.05 &&
                $minTds === (int) $preset['min_tds'] &&
                $maxTds === (int) $preset['max_tds']
            ) {
                return $key;
            }
        }

        return 'custom';
    }

    /**
     * Ambil input request baik dari JSON body maupun form POST/GET.
     *
     * @return array<string, mixed>
     */
    private function getRequestPayload(): array
    {
        $json        = [];
        $contentType = strtolower($this->request->getHeaderLine('Content-Type'));
        if (str_contains($contentType, 'application/json')) {
            $decoded = $this->request->getJSON(true);
            if (is_array($decoded)) {
                $json = $decoded;
            }
        }

        return array_merge(
            $this->request->getGet() ?? [],
            $this->request->getPost() ?? [],
            $json
        );
    }

    /**
     * Olah data sensor_logs, device_thresholds, dan device_controls dalam 1 RPC cepat (atau direct PostgreSQL).
     *
     * @return array<string, mixed>
     */
    private function buildTelemetryData(string $deviceId = 'SG-LITE-001'): array
    {
        $controlModel = new ControlModel();
        $thresholdRow = null;
        $controlsObj  = $controlModel->getDefaults($deviceId);
        $chart_logs   = [];
        $db_online    = true;

        if (SupabaseClient::canUseDirectDatabase()) {
            $sensorModel    = new SensorModel();
            $thresholdModel = new ThresholdModel();

            try {
                $thresholdRow = $thresholdModel->getByDevice($deviceId);
                $controlsObj  = $controlModel->getByDevice($deviceId);
                $chart_logs   = $sensorModel->getRecentLogs($deviceId, 24);
            } catch (\Throwable $e) {
                $db_online = false;
            }
        } else {
            // Mode cepat 1-Roundtrip RPC ke Supabase Cloud (~150ms via IPv4)
            try {
                $client = new SupabaseClient();
                $bundle = $client->rpc('get_dashboard_state', ['p_device_id' => $deviceId], 'GET');

                if (is_array($bundle)) {
                    if (isset($bundle['threshold']) && is_array($bundle['threshold'])) {
                        $t                     = (object) $bundle['threshold'];
                        $t->updated_at         = SupabaseClient::formatLocalTimestamp(isset($t->updated_at) ? (string) $t->updated_at : null);
                        $thresholdRow          = $t;
                    }

                    if (isset($bundle['controls']) && is_array($bundle['controls'])) {
                        $c = $bundle['controls'];
                        $controlsObj = (object) [
                            'pump_on'               => ! empty($c['pump_on']),
                            'grow_light_on'         => ! empty($c['grow_light_on']),
                            'nutrient_doser_auto'   => ! empty($c['nutrient_doser_auto']),
                            'ph_adjuster_auto'      => ! empty($c['ph_adjuster_auto']),
                            'alert_extreme_enabled' => ! empty($c['alert_extreme_enabled']),
                            'auto_cutoff_pump'      => ! empty($c['auto_cutoff_pump']),
                            'poll_interval_ms'      => isset($c['poll_interval_ms']) ? (int) $c['poll_interval_ms'] : 5000,
                            'updated_at'            => SupabaseClient::formatLocalTimestamp(isset($c['updated_at']) ? (string) $c['updated_at'] : null),
                        ];
                    }

                    if (isset($bundle['logs']) && is_array($bundle['logs'])) {
                        $reversed = array_reverse($bundle['logs']);
                        foreach ($reversed as $rawLog) {
                            if (! is_array($rawLog)) {
                                continue;
                            }
                            $chart_logs[] = (object) [
                                'log_id'      => isset($rawLog['log_id']) ? (int) $rawLog['log_id'] : 0,
                                'device_id'   => (string) ($rawLog['device_id'] ?? $deviceId),
                                'ph_value'    => isset($rawLog['ph_value']) ? round((float) $rawLog['ph_value'], 2) : 0.0,
                                'tds_value'   => isset($rawLog['tds_value']) ? (int) $rawLog['tds_value'] : 0,
                                'temperature' => isset($rawLog['temperature']) ? round((float) $rawLog['temperature'], 2) : 0.0,
                                'water_level' => trim((string) ($rawLog['water_level'] ?? 'Safe')),
                                'created_at'  => SupabaseClient::formatLocalTimestamp(isset($rawLog['created_at']) ? (string) $rawLog['created_at'] : null),
                            ];
                        }
                    }
                } else {
                    $db_online = false;
                }
            } catch (\Throwable $e) {
                $db_online = false;
            }
        }

        $min_ph               = $thresholdRow ? (float) $thresholdRow->min_ph : 5.50;
        $max_ph               = $thresholdRow ? (float) $thresholdRow->max_ph : 6.50;
        $min_tds              = $thresholdRow ? (int) $thresholdRow->min_tds : 500;
        $max_tds              = $thresholdRow ? (int) $thresholdRow->max_tds : 800;
        $min_temp             = $thresholdRow ? (float) $thresholdRow->min_temp : 18.00;
        $max_temp             = $thresholdRow ? (float) $thresholdRow->max_temp : 28.00;
        $threshold_updated_at = $thresholdRow->updated_at ?? null;
        $saved_preset_key     = isset($thresholdRow->preset_key) ? strtolower((string) $thresholdRow->preset_key) : null;

        $presets           = $this->getPlantPresets();
        $active_preset_key = $this->detectActivePresetKey($saved_preset_key, $min_ph, $max_ph, $min_tds, $max_tds);
        $active_preset     = $presets[$active_preset_key] ?? [
            'key'      => 'custom',
            'tag'      => 'Pengaturan Sendiri',
            'name'     => 'Pengaturan Target Sendiri',
            'guide'    => 'Rentang keasaman, nutrisi, dan suhu disesuaikan manual',
            'min_ph'   => $min_ph,
            'max_ph'   => $max_ph,
            'min_tds'  => $min_tds,
            'max_tds'  => $max_tds,
            'min_temp' => $min_temp,
            'max_temp' => $max_temp,
            'desc'     => sprintf(
                'Target khusus aktif: pH %.2f–%.2f, nutrisi %d–%d ppm, dan suhu %.1f–%.1f°C.',
                $min_ph,
                $max_ph,
                $min_tds,
                $max_tds,
                $min_temp,
                $max_temp
            ),
        ];

        $data_terbaru = ! empty($chart_logs) ? $chart_logs[count($chart_logs) - 1] : null;
        $recent_logs  = array_slice($chart_logs, -10);

        $has_data    = ($data_terbaru !== null);
        $log_id      = $has_data ? (int) $data_terbaru->log_id : 0;
        $ph_value    = $has_data ? (float) $data_terbaru->ph_value : 0.0;
        $tds_value   = $has_data ? (int) $data_terbaru->tds_value : 0;
        $temperature = $has_data ? (float) $data_terbaru->temperature : 0.0;
        $water_level = $has_data ? trim((string) $data_terbaru->water_level) : '-';
        $created_at  = $has_data ? (string) $data_terbaru->created_at : null;

        $alerts = [];

        // Evaluasi status pH Level
        if (! $has_data || $ph_value <= 0) {
            $ph_status = 'Menunggu Data';
            $ph_tone   = 'secondary';
            $ph_icon   = 'bi-hourglass-split';
        } elseif ($ph_value < $min_ph) {
            $ph_status = 'Terlalu Asam';
            $ph_tone   = 'danger';
            $ph_icon   = 'bi-exclamation-triangle-fill';
            $alerts[]  = 'Air terlalu asam (pH ' . number_format($ph_value, 2) . ')';
        } elseif ($ph_value > $max_ph) {
            $ph_status = 'Terlalu Basa';
            $ph_tone   = 'danger';
            $ph_icon   = 'bi-exclamation-triangle-fill';
            $alerts[]  = 'Air terlalu basa (pH ' . number_format($ph_value, 2) . ')';
        } else {
            $ph_status = 'Ideal';
            $ph_tone   = 'success';
            $ph_icon   = 'bi-check-circle-fill';
        }

        // Evaluasi status TDS Nutrisi
        if (! $has_data || $tds_value <= 0) {
            $tds_status = 'Menunggu Data';
            $tds_tone   = 'secondary';
            $tds_icon   = 'bi-hourglass-split';
        } elseif ($tds_value < $min_tds) {
            $tds_status = 'Kurang Nutrisi';
            $tds_tone   = 'warning';
            $tds_icon   = 'bi-arrow-down-circle-fill';
            $alerts[]   = 'Takaran nutrisi kurang (' . $tds_value . ' ppm)';
        } elseif ($tds_value > $max_tds) {
            $tds_status = 'Terlalu Pekat';
            $tds_tone   = 'danger';
            $tds_icon   = 'bi-exclamation-circle-fill';
            $alerts[]   = 'Air nutrisi terlalu pekat (' . $tds_value . ' ppm)';
        } else {
            $tds_status = 'Ideal';
            $tds_tone   = 'success';
            $tds_icon   = 'bi-check-circle-fill';
        }

        // Evaluasi status Suhu Air
        if (! $has_data || $temperature <= 0) {
            $temp_status = 'Menunggu Data';
            $temp_tone   = 'secondary';
            $temp_icon   = 'bi-hourglass-split';
        } elseif ($temperature < $min_temp) {
            $temp_status = 'Terlalu Dingin';
            $temp_tone   = 'warning';
            $temp_icon   = 'bi-snow';
        } elseif ($temperature > $max_temp) {
            $temp_status = 'Terlalu Panas';
            $temp_tone   = 'danger';
            $temp_icon   = 'bi-thermometer-high';
            $alerts[]    = 'Suhu air terlalu panas (' . number_format($temperature, 1) . '°C)';
        } else {
            $temp_status = 'Sejuk Normal';
            $temp_tone   = 'success';
            $temp_icon   = 'bi-shield-check';
        }

        // Evaluasi status Water Level ('Safe', 'Low', 'Empty')
        $wl_lower = strtolower($water_level);
        if (! $has_data || $water_level === '' || $water_level === '-') {
            $water_status = 'Menunggu Data';
            $water_tone   = 'secondary';
            $water_icon   = 'bi-hourglass-split';
        } elseif ($wl_lower === 'safe') {
            $water_status = 'Aman';
            $water_tone   = 'success';
            $water_icon   = 'bi-droplet-fill';
        } elseif ($wl_lower === 'low') {
            $water_status = 'Segera Isi Air';
            $water_tone   = 'warning';
            $water_icon   = 'bi-exclamation-triangle-fill';
            $alerts[]     = 'Air di dalam tangki mulai menipis';
        } elseif ($wl_lower === 'empty') {
            $water_status = 'Tangki Kosong!';
            $water_tone   = 'danger';
            $water_icon   = 'bi-x-octagon-fill';
            $alerts[]     = 'Air tangki habis! Pompa dimatikan otomatis demi keamanan.';
        } else {
            $water_status = 'Aman';
            $water_tone   = 'success';
            $water_icon   = 'bi-droplet-fill';
        }

        return [
            'db_online'         => $db_online,
            'has_data'          => $has_data,
            'log_id'            => $log_id,
            'device_id'         => $has_data ? (string) $data_terbaru->device_id : $deviceId,
            'created_at'        => $created_at,
            'presets'           => $presets,
            'active_preset_key' => $active_preset_key,
            'active_preset'     => $active_preset,
            'threshold'         => [
                'min_ph'     => number_format($min_ph, 2, '.', ''),
                'max_ph'     => number_format($max_ph, 2, '.', ''),
                'min_tds'    => $min_tds,
                'max_tds'    => $max_tds,
                'min_temp'   => number_format($min_temp, 1, '.', ''),
                'max_temp'   => number_format($max_temp, 1, '.', ''),
                'updated_at' => $threshold_updated_at,
            ],
            'controls'          => [
                'pump_on'               => (bool) $controlsObj->pump_on,
                'grow_light_on'         => (bool) $controlsObj->grow_light_on,
                'nutrient_doser_auto'   => (bool) $controlsObj->nutrient_doser_auto,
                'ph_adjuster_auto'      => (bool) $controlsObj->ph_adjuster_auto,
                'alert_extreme_enabled' => (bool) $controlsObj->alert_extreme_enabled,
                'auto_cutoff_pump'      => (bool) $controlsObj->auto_cutoff_pump,
                'poll_interval_ms'      => (int) $controlsObj->poll_interval_ms,
                'updated_at'            => $controlsObj->updated_at,
            ],
            'alerts'            => $alerts,
            'ph_value'          => $ph_value,
            'ph_formatted'      => $has_data ? number_format($ph_value, 2, '.', '') : '0.00',
            'ph_status'         => $ph_status,
            'ph_tone'           => $ph_tone,
            'ph_icon'           => $ph_icon,
            'tds_value'         => $tds_value,
            'tds_status'        => $tds_status,
            'tds_tone'          => $tds_tone,
            'tds_icon'          => $tds_icon,
            'temperature'       => $temperature,
            'temp_formatted'    => $has_data ? number_format($temperature, 2, '.', '') : '0.00',
            'temp_status'       => $temp_status,
            'temp_tone'         => $temp_tone,
            'temp_icon'         => $temp_icon,
            'water_level'       => $water_level,
            'water_status'      => $water_status,
            'water_tone'        => $water_tone,
            'water_icon'        => $water_icon,
            'recent_logs'       => $recent_logs,
            'chart_logs'        => $chart_logs,
        ];
    }

    public function index()
    {
        $defaultDevice = (string) env('SMARTGROW_DEVICE_ID', 'SG-LITE-001');
        $data          = $this->buildTelemetryData($defaultDevice);

        return view('home_lite', $data);
    }

    /**
     * Endpoint JSON Real-Time untuk Auto-Polling Web / PWA / Mobile.
     * Mengembalikan HTTP 503 jika koneksi ke cloud gagal sementara agar UI tidak menimpa data dengan 0.00.
     */
    public function telemetry()
    {
        $defaultDevice = (string) env('SMARTGROW_DEVICE_ID', 'SG-LITE-001');
        $deviceId      = (string) ($this->request->getGet('device_id') ?: $defaultDevice);
        $data          = $this->buildTelemetryData($deviceId);

        if (! $data['db_online']) {
            return $this->response->setStatusCode(503)->setJSON([
                'db_online' => false,
                'message'   => 'Sinkronisasi cloud sedang sibuk, mempertahankan data terakhir.',
            ]);
        }

        return $this->response->setJSON($data);
    }

    public function ingestTelemetry()
    {
        $payload       = $this->getRequestPayload();
        $defaultDevice = (string) env('SMARTGROW_DEVICE_ID', 'SG-LITE-001');
        $deviceId      = trim((string) ($payload['device_id'] ?? $defaultDevice));

        $ph   = isset($payload['ph_value']) ? (float) $payload['ph_value'] : null;
        $tds  = isset($payload['tds_value']) ? (int) $payload['tds_value'] : null;
        $temp = isset($payload['temperature']) ? (float) $payload['temperature'] : null;
        $wl   = trim((string) ($payload['water_level'] ?? 'Safe'));

        if ($ph === null || $tds === null || $temp === null) {
            return $this->response->setStatusCode(400)->setJSON([
                'success' => false,
                'message' => 'Parameter ph_value, tds_value, dan temperature wajib dikirim.',
            ]);
        }

        if ($ph < 0 || $ph > 14 || $tds < 0 || $tds > 5000 || $temp < -10 || $temp > 60) {
            return $this->response->setStatusCode(422)->setJSON([
                'success' => false,
                'message' => 'Nilai sensor berada di luar rentang fisik yang diizinkan.',
            ]);
        }

        $headerToken = $this->request->getHeaderLine('X-SmartGrow-Token') ?: ($payload['device_token'] ?? null);
        $sensorModel = new SensorModel();

        try {
            $inserted = $sensorModel->insertTelemetry([
                'device_id'   => $deviceId,
                'ph_value'    => $ph,
                'tds_value'   => $tds,
                'temperature' => $temp,
                'water_level' => $wl,
            ], is_string($headerToken) ? $headerToken : null);

            if (strtolower($wl) === 'empty' && SupabaseClient::canUseDirectDatabase()) {
                $controlModel = new ControlModel();
                $curCtrl      = $controlModel->getByDevice($deviceId);
                if ($curCtrl->auto_cutoff_pump && $curCtrl->pump_on) {
                    $controlModel->updateControls($deviceId, ['pump_on' => false], is_string($headerToken) ? $headerToken : null);
                }
            }
        } catch (\Throwable $e) {
            return $this->response->setStatusCode(500)->setJSON([
                'success' => false,
                'message' => 'Gagal menyimpan data telemetri: ' . $e->getMessage(),
            ]);
        }

        $telemetry            = $this->buildTelemetryData($deviceId);
        $telemetry['success'] = ($inserted !== null);

        return $this->response->setStatusCode(201)->setJSON($telemetry);
    }

    public function applyPreset()
    {
        $payload       = $this->getRequestPayload();
        $defaultDevice = (string) env('SMARTGROW_DEVICE_ID', 'SG-LITE-001');
        $presetKey     = strtolower(trim((string) ($payload['preset'] ?? 'selada')));
        $deviceId      = trim((string) ($payload['device_id'] ?? $defaultDevice));

        $presets = $this->getPlantPresets();

        if ($presetKey === 'custom') {
            $minPh   = round((float) ($payload['min_ph'] ?? 5.50), 2);
            $maxPh   = round((float) ($payload['max_ph'] ?? 6.50), 2);
            $minTds  = (int) ($payload['min_tds'] ?? 500);
            $maxTds  = (int) ($payload['max_tds'] ?? 800);
            $minTemp = round((float) ($payload['min_temp'] ?? 18.0), 2);
            $maxTemp = round((float) ($payload['max_temp'] ?? 28.0), 2);

            if ($minPh > $maxPh || $minTds > $maxTds || $minTemp > $maxTemp) {
                return $this->response->setStatusCode(422)->setJSON([
                    'success' => false,
                    'message' => 'Nilai batas minimum tidak boleh lebih besar dari batas maksimum.',
                ]);
            }

            $chosen = [
                'key'      => 'custom',
                'tag'      => '[ CUSTOM ]',
                'name'     => 'Kustom Manual',
                'min_ph'   => $minPh,
                'max_ph'   => $maxPh,
                'min_tds'  => $minTds,
                'max_tds'  => $maxTds,
                'min_temp' => $minTemp,
                'max_temp' => $maxTemp,
            ];
        } elseif (isset($presets[$presetKey])) {
            $chosen = $presets[$presetKey];
        } else {
            return $this->response->setStatusCode(400)->setJSON([
                'success' => false,
                'message' => 'Preset tanaman tidak dikenali.',
            ]);
        }

        $headerToken    = $this->request->getHeaderLine('X-SmartGrow-Token') ?: ($payload['device_token'] ?? null);
        $thresholdModel = new ThresholdModel();
        $updated        = false;

        try {
            $updated = $thresholdModel->updateDeviceThreshold(
                $deviceId,
                $chosen,
                is_string($headerToken) ? $headerToken : null
            );
        } catch (\Throwable $e) {
            return $this->response->setStatusCode(500)->setJSON([
                'success' => false,
                'message' => 'Gagal menyimpan threshold ke Supabase: ' . $e->getMessage(),
            ]);
        }

        $telemetry                       = $this->buildTelemetryData($deviceId);
        $telemetry['success']            = true;
        $telemetry['db_threshold_saved'] = $updated;

        return $this->response->setJSON($telemetry);
    }

    public function updateControl()
    {
        $payload       = $this->getRequestPayload();
        $defaultDevice = (string) env('SMARTGROW_DEVICE_ID', 'SG-LITE-001');
        $deviceId      = trim((string) ($payload['device_id'] ?? $defaultDevice));

        $allowedKeys = [
            'pump_on',
            'grow_light_on',
            'nutrient_doser_auto',
            'ph_adjuster_auto',
            'alert_extreme_enabled',
            'auto_cutoff_pump',
            'poll_interval_ms',
        ];

        $changes = [];
        foreach ($allowedKeys as $key) {
            if (array_key_exists($key, $payload)) {
                $changes[$key] = $payload[$key];
            }
        }

        if ($changes === []) {
            return $this->response->setStatusCode(400)->setJSON([
                'success' => false,
                'message' => 'Tidak ada parameter kontrol yang dikirim.',
            ]);
        }

        $headerToken  = $this->request->getHeaderLine('X-SmartGrow-Token') ?: ($payload['device_token'] ?? null);
        $controlModel = new ControlModel();

        try {
            $saved = $controlModel->updateControls(
                $deviceId,
                $changes,
                is_string($headerToken) ? $headerToken : null
            );
        } catch (\Throwable $e) {
            return $this->response->setStatusCode(500)->setJSON([
                'success' => false,
                'message' => 'Gagal menyimpan kontrol perangkat: ' . $e->getMessage(),
            ]);
        }

        $telemetry                    = $this->buildTelemetryData($deviceId);
        $telemetry['success']         = ($saved !== null);
        $telemetry['controls_synced'] = true;

        return $this->response->setJSON($telemetry);
    }
}
