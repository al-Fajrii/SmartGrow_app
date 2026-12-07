<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <title><?= esc($page_title ?? 'SMARTGROW IoT — Pemantauan Hidroponik Pintar') ?></title>
    <link rel="manifest" href="<?= base_url('manifest.json') ?>">

    <!-- PWA & Mobile App Meta Tags -->
    <meta name="theme-color" content="#188655">
    <meta name="mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="default">
    <link rel="icon" type="image/png" href="<?= base_url('assets/icons/icon-192x192.png') ?>">
    <link rel="apple-touch-icon" href="<?= base_url('assets/icons/icon-192x192.png') ?>">

    <!-- Google Fonts: Inter -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    <!-- Bootstrap 5.3 CSS & Bootstrap Icons -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">

    <!-- Custom CSS Modular (Palet 60:30:10 TaniPintar) -->
    <link href="<?= base_url('assets/css/smartgrow.css') ?>" rel="stylesheet">
</head>

<body>
    <!-- CONTAINER MOBILE-FIRST PWA & HYBRID APP -->
    <div class="pwa-shell">

        <!-- KONTEN DINAMIS DARI MASING-MASING VIEW / MENU -->
        <?= $this->renderSection('content') ?>

        <!-- PARTIAL FOOTER / BOTTOM NAVIGATION BAR -->
        <?= $this->include('partials/bottom_nav') ?>

    </div>

    <!-- Konfigurasi Endpoint API & Fallback Cloud Supabase -->
    <script>
        window.SMARTGROW_CONFIG = {
            mode: 'hybrid',
            deviceId: <?= json_encode($device_id ?? 'SG-LITE-001') ?>,
            telemetryUrl: <?= json_encode(site_url('api/telemetry')) ?>,
            presetUrl: <?= json_encode(site_url('api/preset')) ?>,
            presetSaveUrl: <?= json_encode(site_url('api/preset/save')) ?>,
            presetDeleteUrl: <?= json_encode(site_url('api/preset/delete')) ?>,
            plantingUrl: <?= json_encode(site_url('api/planting')) ?>,
            controlUrl: <?= json_encode(site_url('api/control')) ?>,
            swUrl: <?= json_encode(base_url('sw.js')) ?>,
            supabaseUrl: <?= json_encode((string) env('SUPABASE_URL', '')) ?>,
            supabaseKey: <?= json_encode((string) env('SUPABASE_PUBLISHABLE_KEY', '')) ?>,
            deviceToken: <?= json_encode((string) env('SMARTGROW_DEVICE_TOKEN', '')) ?>
        };

        window.SMARTGROW_INITIAL_DATA = <?= json_encode([
            'db_online'         => $db_online ?? true,
            'has_data'          => $has_data ?? false,
            'device_id'         => $device_id ?? 'SG-LITE-001',
            'log_id'            => $log_id ?? 0,
            'created_at'        => $created_at ?? null,
            'presets'           => $presets ?? [],
            'active_preset_key' => $active_preset_key ?? 'selada',
            'active_preset'     => $active_preset ?? null,
            'growth'            => $growth ?? null,
            'photoperiod'       => $photoperiod ?? null,
            'tank_flush'        => $tank_flush ?? null,
            'threshold'         => $threshold ?? null,
            'controls'          => $controls ?? null,
            'alerts'            => $alerts ?? [],
            'ph_value'          => $ph_value ?? 0,
            'ph_formatted'      => $ph_formatted ?? '0.00',
            'ph_status'         => $ph_status ?? 'Menunggu Data',
            'ph_tone'           => $ph_tone ?? 'secondary',
            'ph_icon'           => $ph_icon ?? 'bi-hourglass-split',
            'tds_value'         => $tds_value ?? 0,
            'tds_status'        => $tds_status ?? 'Menunggu Data',
            'tds_tone'          => $tds_tone ?? 'secondary',
            'tds_icon'          => $tds_icon ?? 'bi-hourglass-split',
            'temperature'       => $temperature ?? 0,
            'temp_formatted'    => $temp_formatted ?? '0.00',
            'temp_status'        => $temp_status ?? 'Menunggu Data',
            'temp_tone'          => $temp_tone ?? 'secondary',
            'temp_icon'          => $temp_icon ?? 'bi-hourglass-split',
            'soil_moisture'      => $soil_moisture ?? 0,
            'moisture_formatted' => $moisture_formatted ?? '0',
            'moisture_status'    => $moisture_status ?? 'Menunggu Data',
            'moisture_tone'      => $moisture_tone ?? 'secondary',
            'moisture_icon'      => $moisture_icon ?? 'bi-hourglass-split',
            'water_level'        => $water_level ?? '-',
            'water_status'      => $water_status ?? 'Menunggu Data',
            'water_tone'        => $water_tone ?? 'secondary',
            'water_icon'        => $water_icon ?? 'bi-hourglass-split',
            'chart_logs'        => $chart_logs ?? [],
            'daily_logs'        => $daily_logs ?? [],
            'recent_logs'       => $recent_logs ?? [],
        ], JSON_UNESCAPED_UNICODE) ?>;
    </script>

    <!-- Bootstrap 5 JS, Chart.js 4, & Script Modular SmartGrow -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.3/dist/chart.umd.min.js"></script>
    <script src="<?= base_url('assets/js/smartgrow.js') ?>"></script>
</body>

</html>
