<?php

namespace App\Controllers;

use App\Libraries\SupabaseClient;
use App\Models\ControlModel;
use App\Models\PresetModel;
use App\Models\SensorModel;
use App\Models\ThresholdModel;

class Home extends BaseController
{
    /**
     * Deteksi preset yang sedang aktif berdasarkan active_preset_slug, preset_key, atau kecocokan nilai.
     *
     * @param array<string, array<string, mixed>> $presets
     */
    private function detectActivePresetKey(?string $savedKey, array $presets, float $minPh, float $maxPh, int $minTds, int $maxTds): string
    {
        if ($savedKey !== null && isset($presets[$savedKey])) {
            return $savedKey;
        }

        foreach ($presets as $key => $preset) {
            if (
                abs($minPh - (float) $preset['min_ph']) < 0.05 &&
                abs($maxPh - (float) $preset['max_ph']) < 0.05 &&
                $minTds === (int) $preset['min_tds'] &&
                $maxTds === (int) $preset['max_tds']
            ) {
                return $key;
            }
        }

        return 'selada';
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
        $presetModel  = new PresetModel();
        $presets      = PresetModel::getBuiltinPresets();
        $thresholdRow = null;
        $controlsObj  = $controlModel->getDefaults($deviceId);
        $chart_logs   = [];
        $daily_logs   = [];
        $db_online    = true;

        if (SupabaseClient::canUseDirectDatabase()) {
            $sensorModel    = new SensorModel();
            $thresholdModel = new ThresholdModel();

            try {
                $presets      = $presetModel->getActivePresets($deviceId);
                $thresholdRow = $thresholdModel->getByDevice($deviceId);
                $controlsObj  = $controlModel->getByDevice($deviceId);
                $chart_logs   = $sensorModel->getRecentLogs($deviceId, 24);
                $daily_logs   = $sensorModel->getDailyHistoryLogs($deviceId, 30);
            } catch (\Throwable $e) {
                $db_online = false;
            }
        } else {
            // Mode cepat 1-Roundtrip RPC ke Supabase Cloud (~150ms via IPv4)
            try {
                $client = new SupabaseClient();
                $bundle = $client->rpc('get_dashboard_state', ['p_device_id' => $deviceId], 'GET');

                if (is_array($bundle)) {
                    if (isset($bundle['presets']) && is_array($bundle['presets'])) {
                        foreach ($bundle['presets'] as $rawPreset) {
                            if (is_array($rawPreset)) {
                                $norm = PresetModel::normalizePresetArray($rawPreset);
                                if ($norm['key'] !== '' && $norm['key'] !== 'custom') {
                                    $presets[$norm['key']] = $norm;
                                }
                            }
                        }
                    }

                    if (isset($bundle['threshold']) && is_array($bundle['threshold'])) {
                        $t                     = (object) $bundle['threshold'];
                        $t->updated_at         = SupabaseClient::formatLocalTimestamp(isset($t->updated_at) ? (string) $t->updated_at : null);
                        $thresholdRow          = $t;
                    }

                    if (isset($bundle['controls']) && is_array($bundle['controls'])) {
                        $controlsObj = $controlModel->normalizeRow((object) $bundle['controls'], $deviceId);
                    }

                    if (isset($bundle['logs']) && is_array($bundle['logs'])) {
                        $reversed = array_reverse($bundle['logs']);
                        foreach ($reversed as $rawLog) {
                            if (! is_array($rawLog)) {
                                continue;
                            }
                            $chart_logs[] = (object) [
                                'log_id'        => isset($rawLog['log_id']) ? (int) $rawLog['log_id'] : 0,
                                'device_id'     => (string) ($rawLog['device_id'] ?? $deviceId),
                                'ph_value'      => isset($rawLog['ph_value']) ? round((float) $rawLog['ph_value'], 2) : 0.0,
                                'tds_value'     => isset($rawLog['tds_value']) ? (int) $rawLog['tds_value'] : 0,
                                'temperature'   => isset($rawLog['temperature']) ? round((float) $rawLog['temperature'], 2) : 0.0,
                                'soil_moisture' => isset($rawLog['soil_moisture']) ? round((float) $rawLog['soil_moisture'], 1) : 68.0,
                                'water_level'   => trim((string) ($rawLog['water_level'] ?? 'Safe')),
                                'created_at'    => SupabaseClient::formatLocalTimestamp(isset($rawLog['created_at']) ? (string) $rawLog['created_at'] : null),
                            ];
                        }
                    }

                    if (isset($bundle['daily_logs']) && is_array($bundle['daily_logs'])) {
                        $revDaily = array_reverse($bundle['daily_logs']);
                        foreach ($revDaily as $rawDay) {
                            if (! is_array($rawDay)) {
                                continue;
                            }
                            $daily_logs[] = (object) [
                                'log_date'     => (string) ($rawDay['log_date'] ?? ''),
                                'avg_ph'       => isset($rawDay['avg_ph']) ? round((float) $rawDay['avg_ph'], 2) : 0.0,
                                'min_ph'       => isset($rawDay['min_ph']) ? round((float) $rawDay['min_ph'], 2) : 0.0,
                                'max_ph'       => isset($rawDay['max_ph']) ? round((float) $rawDay['max_ph'], 2) : 0.0,
                                'avg_tds'      => isset($rawDay['avg_tds']) ? (int) $rawDay['avg_tds'] : 0,
                                'avg_temp'     => isset($rawDay['avg_temp']) ? round((float) $rawDay['avg_temp'], 2) : 0.0,
                                'avg_moisture' => isset($rawDay['avg_moisture']) ? round((float) $rawDay['avg_moisture'], 1) : 68.0,
                                'water_level'  => trim((string) ($rawDay['water_level'] ?? 'Safe')),
                                'sample_count' => isset($rawDay['sample_count']) ? (int) $rawDay['sample_count'] : 1,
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
        $min_moisture         = ($thresholdRow && isset($thresholdRow->min_moisture)) ? (float) $thresholdRow->min_moisture : 60.0;
        $max_moisture         = ($thresholdRow && isset($thresholdRow->max_moisture)) ? (float) $thresholdRow->max_moisture : 80.0;
        $threshold_updated_at = $thresholdRow->updated_at ?? null;
        $planted_at           = ($thresholdRow && isset($thresholdRow->planted_at)) ? (string) $thresholdRow->planted_at : null;
        $growth_stage_auto    = ($thresholdRow && isset($thresholdRow->growth_stage_auto))
            ? filter_var($thresholdRow->growth_stage_auto, FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE) ?? true
            : true;

        $saved_slug = null;
        if ($thresholdRow) {
            $rawSlug    = $thresholdRow->active_preset_slug ?? $thresholdRow->preset_key ?? null;
            $saved_slug = $rawSlug !== null ? strtolower(trim((string) $rawSlug)) : null;
        }

        $active_preset_key = $this->detectActivePresetKey($saved_slug, $presets, $min_ph, $max_ph, $min_tds, $max_tds);
        $active_preset     = $presets[$active_preset_key] ?? reset($presets);

        // Evaluasi Hari Setelah Tanam (HST), Fase Pertumbuhan, & Target Nutrisi Bertahap
        $growth = PresetModel::evaluateGrowthState($active_preset, $planted_at, $growth_stage_auto);
        if ($growth_stage_auto) {
            $stageMinTds = (int) $growth['target_min_tds'];
            $stageMaxTds = (int) $growth['target_max_tds'];

            if ($db_online && $thresholdRow && ($min_tds !== $stageMinTds || $max_tds !== $stageMaxTds)) {
                try {
                    $syncModel = new ThresholdModel();
                    $syncModel->updateDeviceThreshold($deviceId, [
                        'key'               => $active_preset_key,
                        'min_ph'            => $min_ph,
                        'max_ph'            => $max_ph,
                        'min_tds'           => $stageMinTds,
                        'max_tds'           => $stageMaxTds,
                        'min_temp'          => $min_temp,
                        'max_temp'          => $max_temp,
                        'min_moisture'      => $min_moisture,
                        'max_moisture'      => $max_moisture,
                        'planted_at'        => $growth['planted_at'],
                        'growth_stage_auto' => true,
                    ]);
                } catch (\Throwable $e) {
                    // Abaikan jika sinkronisasi latar belakang sibuk
                }
            }

            $min_tds = $stageMinTds;
            $max_tds = $stageMaxTds;
        }

        // Evaluasi Fitur 1B (Jadwal Otomatis Lampu Tanam) & Fitur 1C (Pengingat Kuras Air Tandon)
        $photoperiod = ControlModel::evaluatePhotoperiod(
            (bool) $controlsObj->grow_light_auto,
            (int) $controlsObj->light_on_hour,
            (int) $controlsObj->light_off_hour,
            (bool) $controlsObj->grow_light_on
        );

        if ($controlsObj->grow_light_auto && (bool) $controlsObj->grow_light_on !== (bool) $photoperiod['effective_light_on']) {
            $controlsObj->grow_light_on = (bool) $photoperiod['effective_light_on'];
            if ($db_online) {
                try {
                    $controlModel->updateControls($deviceId, [
                        'grow_light_auto' => true,
                        'grow_light_on'   => $controlsObj->grow_light_on,
                    ]);
                } catch (\Throwable $e) {
                    // Abaikan jika sinkronisasi jadwal lampu latar belakang sedang sibuk
                }
            }
        }

        $tank_flush = ControlModel::evaluateTankFlush(
            (string) $controlsObj->last_tank_flush_at,
            (int) $controlsObj->tank_flush_interval_days
        );

        $data_terbaru = ! empty($chart_logs) ? $chart_logs[count($chart_logs) - 1] : null;
        $recent_logs  = array_slice($chart_logs, -10);

        $has_data      = ($data_terbaru !== null);
        $log_id        = $has_data ? (int) $data_terbaru->log_id : 0;
        $ph_value      = $has_data ? (float) $data_terbaru->ph_value : 0.0;
        $tds_value     = $has_data ? (int) $data_terbaru->tds_value : 0;
        $temperature   = $has_data ? (float) $data_terbaru->temperature : 0.0;
        $soil_moisture = $has_data ? (float) ($data_terbaru->soil_moisture ?? 68.0) : 0.0;
        $water_level   = $has_data ? trim((string) $data_terbaru->water_level) : '-';
        $created_at    = $has_data ? (string) $data_terbaru->created_at : null;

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

        // Evaluasi status Kelembaban Tanah (0–100%)
        if (! $has_data) {
            $moisture_status = 'Menunggu Data';
            $moisture_tone   = 'secondary';
            $moisture_icon   = 'bi-hourglass-split';
        } elseif ($soil_moisture < $min_moisture) {
            $isVeryDry       = ($soil_moisture < max(20.0, $min_moisture - 18.0));
            $moisture_status = $isVeryDry ? 'Sangat Kering!' : 'Tanah Kering';
            $moisture_tone   = $isVeryDry ? 'danger' : 'warning';
            $moisture_icon   = 'bi-exclamation-triangle-fill';
            $alerts[]        = 'Kelembaban tanah kurang (' . number_format($soil_moisture, 0) . '%)';
        } elseif ($soil_moisture > $max_moisture) {
            $moisture_status = 'Terlalu Basah';
            $moisture_tone   = 'warning';
            $moisture_icon   = 'bi-moisture';
            $alerts[]        = 'Media tanah terlalu basah (' . number_format($soil_moisture, 0) . '%)';
        } else {
            $moisture_status = 'Lembab Ideal';
            $moisture_tone   = 'success';
            $moisture_icon   = 'bi-check-circle-fill';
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

        if (! empty($tank_flush['is_due'])) {
            $alerts[] = 'Waktunya ganti air tandon (sudah ' . $tank_flush['days_since'] . ' hari) agar sayur tetap segar';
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
            'growth'            => $growth,
            'photoperiod'       => $photoperiod,
            'tank_flush'        => $tank_flush,
            'threshold'         => [
                'min_ph'            => number_format($min_ph, 2, '.', ''),
                'max_ph'            => number_format($max_ph, 2, '.', ''),
                'min_tds'           => $min_tds,
                'max_tds'           => $max_tds,
                'min_temp'          => number_format($min_temp, 1, '.', ''),
                'max_temp'          => number_format($max_temp, 1, '.', ''),
                'min_moisture'      => (int) round($min_moisture),
                'max_moisture'      => (int) round($max_moisture),
                'planted_at'        => $growth['planted_at'],
                'growth_stage_auto' => $growth_stage_auto,
                'updated_at'        => $threshold_updated_at,
            ],
            'controls'          => [
                'pump_on'                  => (bool) $controlsObj->pump_on,
                'pump_auto'                => (bool) ($controlsObj->pump_auto ?? true),
                'grow_light_on'            => (bool) $controlsObj->grow_light_on,
                'grow_light_auto'          => (bool) $controlsObj->grow_light_auto,
                'light_on_hour'            => (int) $controlsObj->light_on_hour,
                'light_off_hour'           => (int) $controlsObj->light_off_hour,
                'nutrient_doser_auto'      => (bool) $controlsObj->nutrient_doser_auto,
                'ph_adjuster_auto'         => (bool) $controlsObj->ph_adjuster_auto,
                'alert_extreme_enabled'    => (bool) $controlsObj->alert_extreme_enabled,
                'auto_cutoff_pump'         => (bool) $controlsObj->auto_cutoff_pump,
                'poll_interval_ms'         => (int) $controlsObj->poll_interval_ms,
                'tank_flush_interval_days' => (int) $controlsObj->tank_flush_interval_days,
                'last_tank_flush_at'       => (string) $controlsObj->last_tank_flush_at,
                'updated_at'               => $controlsObj->updated_at,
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
            'temp_status'        => $temp_status,
            'temp_tone'          => $temp_tone,
            'temp_icon'          => $temp_icon,
            'soil_moisture'      => $soil_moisture,
            'moisture_formatted' => $has_data ? number_format($soil_moisture, 0, '.', '') : '0',
            'moisture_status'    => $moisture_status,
            'moisture_tone'      => $moisture_tone,
            'moisture_icon'      => $moisture_icon,
            'water_level'        => $water_level,
            'water_status'      => $water_status,
            'water_tone'        => $water_tone,
            'water_icon'        => $water_icon,
            'recent_logs'       => $recent_logs,
            'chart_logs'        => $chart_logs,
            'daily_logs'        => $daily_logs,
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

        $ph       = isset($payload['ph_value']) ? (float) $payload['ph_value'] : null;
        $tds      = isset($payload['tds_value']) ? (int) $payload['tds_value'] : null;
        $temp     = isset($payload['temperature']) ? (float) $payload['temperature'] : null;
        $moisture = isset($payload['soil_moisture']) ? (float) $payload['soil_moisture'] : 68.0;
        $wl       = trim((string) ($payload['water_level'] ?? 'Safe'));

        if ($ph === null || $tds === null || $temp === null) {
            return $this->response->setStatusCode(400)->setJSON([
                'success' => false,
                'message' => 'Parameter ph_value, tds_value, dan temperature wajib dikirim.',
            ]);
        }

        if ($ph < 0 || $ph > 14 || $tds < 0 || $tds > 5000 || $temp < -10 || $temp > 60 || $moisture < 0 || $moisture > 100) {
            return $this->response->setStatusCode(422)->setJSON([
                'success' => false,
                'message' => 'Nilai sensor berada di luar rentang fisik yang diizinkan.',
            ]);
        }

        $headerToken = $this->request->getHeaderLine('X-SmartGrow-Token') ?: ($payload['device_token'] ?? null);
        $sensorModel = new SensorModel();

        try {
            $inserted = $sensorModel->insertTelemetry([
                'device_id'     => $deviceId,
                'ph_value'      => $ph,
                'tds_value'     => $tds,
                'temperature'   => $temp,
                'soil_moisture' => $moisture,
                'water_level'   => $wl,
            ], is_string($headerToken) ? $headerToken : null);

            if (SupabaseClient::canUseDirectDatabase()) {
                $controlModel = new ControlModel();
                $curCtrl      = $controlModel->getByDevice($deviceId);
                if (strtolower($wl) === 'empty' && $curCtrl->auto_cutoff_pump && $curCtrl->pump_on) {
                    $controlModel->updateControls($deviceId, ['pump_on' => false, 'pump_auto' => $curCtrl->pump_auto], is_string($headerToken) ? $headerToken : null);
                } elseif (strtolower($wl) !== 'empty' && ! empty($curCtrl->pump_auto)) {
                    $thModel = new ThresholdModel();
                    $thRow   = $thModel->getByDevice($deviceId);
                    $minM    = $thRow ? (float) $thRow->min_moisture : 60.0;
                    $maxM    = $thRow ? (float) $thRow->max_moisture : 80.0;
                    if ($moisture < $minM && ! $curCtrl->pump_on) {
                        $controlModel->updateControls($deviceId, ['pump_on' => true, 'pump_auto' => true], is_string($headerToken) ? $headerToken : null);
                    } elseif ($moisture >= $maxM && $curCtrl->pump_on) {
                        $controlModel->updateControls($deviceId, ['pump_on' => false, 'pump_auto' => true], is_string($headerToken) ? $headerToken : null);
                    }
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

        $presetModel = new PresetModel();
        $presets     = $presetModel->getActivePresets($deviceId);

        if (! isset($presets[$presetKey])) {
            return $this->response->setStatusCode(400)->setJSON([
                'success' => false,
                'message' => 'Preset tanaman tidak ditemukan dalam katalog riset.',
            ]);
        }

        $chosen         = $presets[$presetKey];
        $headerToken    = $this->request->getHeaderLine('X-SmartGrow-Token') ?: ($payload['device_token'] ?? null);
        $thresholdModel = new ThresholdModel();
        $updated        = false;

        try {
            $curRow    = $thresholdModel->getByDevice($deviceId);
            $plantedAt = isset($payload['planted_at'])
                ? (string) $payload['planted_at']
                : ($curRow->planted_at ?? null);
            $stageAuto = array_key_exists('growth_stage_auto', $payload)
                ? filter_var($payload['growth_stage_auto'], FILTER_VALIDATE_BOOLEAN)
                : ($curRow->growth_stage_auto ?? true);

            $growth                      = PresetModel::evaluateGrowthState($chosen, $plantedAt, $stageAuto);
            $chosen['min_tds']           = (int) $growth['target_min_tds'];
            $chosen['max_tds']           = (int) $growth['target_max_tds'];
            $chosen['planted_at']        = $growth['planted_at'];
            $chosen['growth_stage_auto'] = $stageAuto;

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

    /**
     * Endpoint CRUD Simpan (Tambah Baru / Edit) Preset Tanaman Kustom Pengguna.
     */
    public function savePreset()
    {
        $payload       = $this->getRequestPayload();
        $defaultDevice = (string) env('SMARTGROW_DEVICE_ID', 'SG-LITE-001');
        $deviceId      = trim((string) ($payload['device_id'] ?? $defaultDevice));
        $headerToken   = $this->request->getHeaderLine('X-SmartGrow-Token') ?: ($payload['device_token'] ?? null);
        $tokenStr      = is_string($headerToken) ? $headerToken : null;

        $presetModel    = new PresetModel();
        $thresholdModel = new ThresholdModel();

        try {
            $savedPreset = $presetModel->saveCustomPreset($deviceId, $payload, $tokenStr);

            $curRow  = $thresholdModel->getByDevice($deviceId);
            $curSlug = $curRow ? strtolower(trim((string) ($curRow->active_preset_slug ?? $curRow->preset_key ?? ''))) : '';
            $applyNow = ! empty($payload['apply_now']) || ($curSlug === $savedPreset['key']);

            if ($applyNow) {
                $isEditingActive = ($curSlug === $savedPreset['key']);
                $plantedAt       = $isEditingActive ? ($curRow->planted_at ?? null) : null;
                $stageAuto       = $isEditingActive ? ($curRow->growth_stage_auto ?? true) : true;

                $growth                           = PresetModel::evaluateGrowthState($savedPreset, $plantedAt, $stageAuto);
                $savedPreset['min_tds']           = (int) $growth['target_min_tds'];
                $savedPreset['max_tds']           = (int) $growth['target_max_tds'];
                $savedPreset['planted_at']        = $growth['planted_at'];
                $savedPreset['growth_stage_auto'] = $stageAuto;

                $thresholdModel->updateDeviceThreshold($deviceId, $savedPreset, $tokenStr);
            }
        } catch (\InvalidArgumentException $e) {
            return $this->response->setStatusCode(422)->setJSON([
                'success' => false,
                'message' => $e->getMessage(),
            ]);
        } catch (\Throwable $e) {
            return $this->response->setStatusCode(500)->setJSON([
                'success' => false,
                'message' => 'Gagal menyimpan preset kustom: ' . $e->getMessage(),
            ]);
        }

        $telemetry                     = $this->buildTelemetryData($deviceId);
        $telemetry['success']          = true;
        $telemetry['saved_preset_key'] = $savedPreset['key'];

        return $this->response->setJSON($telemetry);
    }

    /**
     * Endpoint CRUD Hapus Preset Tanaman Kustom Pengguna (otomatis fallback ke Selada bila sedang aktif).
     */
    public function deletePreset()
    {
        $payload       = $this->getRequestPayload();
        $defaultDevice = (string) env('SMARTGROW_DEVICE_ID', 'SG-LITE-001');
        $deviceId      = trim((string) ($payload['device_id'] ?? $defaultDevice));
        $presetKey     = strtolower(trim((string) ($payload['preset_key'] ?? $payload['preset'] ?? '')));
        $headerToken   = $this->request->getHeaderLine('X-SmartGrow-Token') ?: ($payload['device_token'] ?? null);
        $tokenStr      = is_string($headerToken) ? $headerToken : null;

        $presetModel    = new PresetModel();
        $thresholdModel = new ThresholdModel();

        try {
            $presetModel->deleteCustomPreset($deviceId, $presetKey, $tokenStr);

            $curRow  = $thresholdModel->getByDevice($deviceId);
            $curSlug = $curRow ? strtolower(trim((string) ($curRow->active_preset_slug ?? $curRow->preset_key ?? ''))) : '';
            if ($curSlug === $presetKey) {
                $builtins                    = PresetModel::getBuiltinPresets();
                $fallback                    = $builtins['selada'];
                $growth                      = PresetModel::evaluateGrowthState($fallback, null, true);
                $fallback['min_tds']         = (int) $growth['target_min_tds'];
                $fallback['max_tds']         = (int) $growth['target_max_tds'];
                $fallback['planted_at']      = $growth['planted_at'];
                $fallback['growth_stage_auto'] = true;

                $thresholdModel->updateDeviceThreshold($deviceId, $fallback, $tokenStr);
            }
        } catch (\InvalidArgumentException $e) {
            return $this->response->setStatusCode(422)->setJSON([
                'success' => false,
                'message' => $e->getMessage(),
            ]);
        } catch (\Throwable $e) {
            return $this->response->setStatusCode(500)->setJSON([
                'success' => false,
                'message' => 'Gagal menghapus preset kustom: ' . $e->getMessage(),
            ]);
        }

        $telemetry                       = $this->buildTelemetryData($deviceId);
        $telemetry['success']            = true;
        $telemetry['deleted_preset_key'] = $presetKey;

        return $this->response->setJSON($telemetry);
    }

    /**
     * Endpoint untuk mengatur Tanggal Mulai Tanam / Fase Umur Tanam (HST) & mereset sesi tanam baru.
     */
    public function updatePlanting()
    {
        $payload       = $this->getRequestPayload();
        $defaultDevice = (string) env('SMARTGROW_DEVICE_ID', 'SG-LITE-001');
        $deviceId      = trim((string) ($payload['device_id'] ?? $defaultDevice));
        $headerToken   = $this->request->getHeaderLine('X-SmartGrow-Token') ?: ($payload['device_token'] ?? null);

        $presetModel    = new PresetModel();
        $thresholdModel = new ThresholdModel();

        try {
            $presets = $presetModel->getActivePresets($deviceId);
            $curRow  = $thresholdModel->getByDevice($deviceId);

            $curSlug = $curRow ? strtolower(trim((string) ($curRow->active_preset_slug ?? $curRow->preset_key ?? 'selada'))) : 'selada';
            if (! isset($presets[$curSlug])) {
                $curSlug = 'selada';
            }
            $chosen = $presets[$curSlug];

            $stageAuto = array_key_exists('growth_stage_auto', $payload)
                ? (filter_var($payload['growth_stage_auto'], FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE) ?? true)
                : ($curRow->growth_stage_auto ?? true);

            $stageKey   = isset($payload['stage_key']) ? strtolower(trim((string) $payload['stage_key'])) : '';
            $resetToday = ! empty($payload['reset_today']);

            if ($resetToday) {
                $plantedAt  = PresetModel::resolvePlantedDateForStage($chosen, 'bibit');
                $stageAuto  = true;
            } elseif (in_array($stageKey, ['bibit', 'remaja', 'dewasa'], true)) {
                $plantedAt = PresetModel::resolvePlantedDateForStage($chosen, $stageKey);
                $stageAuto = true;
            } elseif (! empty($payload['planted_at'])) {
                $plantedAt = substr(trim((string) $payload['planted_at']), 0, 10);
            } else {
                $plantedAt = $curRow->planted_at ?? null;
            }

            $growth                      = PresetModel::evaluateGrowthState($chosen, $plantedAt, $stageAuto);
            $chosen['min_tds']           = (int) $growth['target_min_tds'];
            $chosen['max_tds']           = (int) $growth['target_max_tds'];
            $chosen['planted_at']        = $growth['planted_at'];
            $chosen['growth_stage_auto'] = $stageAuto;

            $updated = $thresholdModel->updateDeviceThreshold(
                $deviceId,
                $chosen,
                is_string($headerToken) ? $headerToken : null
            );
        } catch (\Throwable $e) {
            return $this->response->setStatusCode(500)->setJSON([
                'success' => false,
                'message' => 'Gagal memperbarui umur tanam: ' . $e->getMessage(),
            ]);
        }

        $telemetry                    = $this->buildTelemetryData($deviceId);
        $telemetry['success']         = true;
        $telemetry['planting_synced'] = $updated;

        return $this->response->setJSON($telemetry);
    }

    public function updateControl()
    {
        $payload       = $this->getRequestPayload();
        $defaultDevice = (string) env('SMARTGROW_DEVICE_ID', 'SG-LITE-001');
        $deviceId      = trim((string) ($payload['device_id'] ?? $defaultDevice));

        $allowedKeys = [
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
            'reset_tank_flush',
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
