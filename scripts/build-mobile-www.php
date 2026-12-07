<?php

/**
 * Generator Bundle Statis Mobile (mobile/www) untuk Capacitor Android APK.
 * Mengompilasi langsung View CodeIgniter 4 + aset public/ menjadi paket mandiri
 * yang langsung terhubung ke Supabase PostgreSQL Cloud (tanpa butuh server PHP/XAMPP menyala).
 *
 * Jalankan: php scripts/build-mobile-www.php
 */

declare(strict_types=1);

$rootDir   = dirname(__DIR__);
$publicDir = $rootDir . DIRECTORY_SEPARATOR . 'public';
$outDir    = $rootDir . DIRECTORY_SEPARATOR . 'mobile' . DIRECTORY_SEPARATOR . 'www';

// 1. Baca variabel .env
$envVars = [];
$envFile = $rootDir . DIRECTORY_SEPARATOR . '.env';
if (is_file($envFile)) {
    $lines = file($envFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) ?: [];
    foreach ($lines as $line) {
        $trimmed = trim($line);
        if ($trimmed === '' || str_starts_with($trimmed, '#') || ! str_contains($trimmed, '=')) {
            continue;
        }
        [$k, $v] = explode('=', $trimmed, 2);
        $k       = trim($k);
        $v       = trim($v);
        $v       = trim($v, "'\"");
        $envVars[$k] = $v;
    }
}

$supabaseUrl = $envVars['SUPABASE_URL'] ?? '';
$supabaseKey = $envVars['SUPABASE_PUBLISHABLE_KEY'] ?? '';
$deviceId    = $envVars['SMARTGROW_DEVICE_ID'] ?? 'SG-LITE-001';
$deviceToken = $envVars['SMARTGROW_DEVICE_TOKEN'] ?? '';

// 2. Fungsi bantu salin direktori rekursif (mengecualikan file master mentah logo-apk.png)
function copyDirectory(string $src, string $dst): void
{
    if (! is_dir($dst)) {
        mkdir($dst, 0775, true);
    }
    $items = scandir($src);
    if ($items === false) {
        return;
    }
    foreach ($items as $item) {
        if ($item === '.' || $item === '..' || $item === 'logo-apk.png') {
            continue;
        }
        $srcPath = $src . DIRECTORY_SEPARATOR . $item;
        $dstPath = $dst . DIRECTORY_SEPARATOR . $item;
        if (is_dir($srcPath)) {
            copyDirectory($srcPath, $dstPath);
        } else {
            copy($srcPath, $dstPath);
        }
    }
}

if (! is_dir($outDir)) {
    mkdir($outDir, 0775, true);
}

copyDirectory($publicDir . DIRECTORY_SEPARATOR . 'assets', $outDir . DIRECTORY_SEPARATOR . 'assets');
copy($publicDir . DIRECTORY_SEPARATOR . 'manifest.json', $outDir . DIRECTORY_SEPARATOR . 'manifest.json');
if (is_file($publicDir . DIRECTORY_SEPARATOR . 'sw.js')) {
    copy($publicDir . DIRECTORY_SEPARATOR . 'sw.js', $outDir . DIRECTORY_SEPARATOR . 'sw.js');
}

// 3. Helper minimal pengganti fungsi global view CI4 saat kompilasi statis
if (! function_exists('esc')) {
    function esc($data): string
    {
        return htmlspecialchars((string) $data, ENT_QUOTES, 'UTF-8');
    }
}
if (! function_exists('base_url')) {
    function base_url(string $uri = ''): string
    {
        $clean = ltrim($uri, '/');

        return $clean === '' ? './' : './' . $clean;
    }
}
if (! function_exists('env')) {
    function env(string $key, $default = null)
    {
        global $envVars;

        return $envVars[$key] ?? $default;
    }
}

function renderPartialFile(string $filePath, array $vars): string
{
    extract($vars, EXTR_SKIP);
    ob_start();
    include $filePath;

    return (string) ob_get_clean();
}

$viewsDir = $rootDir . DIRECTORY_SEPARATOR . 'app' . DIRECTORY_SEPARATOR . 'Views';
$defaultVars = [
    'device_id'         => $deviceId,
    'log_id'            => 0,
    'created_at'        => 'Menghubungkan ke Supabase...',
    'db_online'         => true,
    'active_preset_key' => 'selada',
    'active_preset'     => [
        'key'          => 'selada',
        'tag'          => 'Selada',
        'name'         => 'Selada Hidroponik',
        'harvest_days' => 32,
        'guide'        => 'Estimasi panen 30–35 hari • Nutrisi bertahap & suhu sejuk',
        'desc'         => 'Takaran nutrisi, keasaman pH, dan suhu air dijaga otomatis sesuai fase umur Selada.',
    ],
    'threshold' => [
        'min_ph'       => '5.50',
        'max_ph'       => '6.50',
        'min_tds'      => 350,
        'max_tds'      => 500,
        'min_temp'     => '18.0',
        'max_temp'     => '28.0',
        'min_moisture' => 60,
        'max_moisture' => 80,
    ],
    'controls' => [
        'pump_on'                  => true,
        'pump_auto'                => true,
        'grow_light_on'            => false,
        'grow_light_auto'          => true,
        'light_on_hour'            => 6,
        'light_off_hour'           => 20,
        'nutrient_doser_auto'      => true,
        'ph_adjuster_auto'         => true,
        'alert_extreme_enabled'    => true,
        'auto_cutoff_pump'         => true,
        'poll_interval_ms'         => 5000,
        'tank_flush_interval_days' => 14,
        'last_tank_flush_at'       => date('Y-m-d'),
    ],
    'alerts'             => [],
    'ph_formatted'       => '0.00',
    'ph_status'          => 'Memuat Cloud...',
    'ph_tone'            => 'secondary',
    'ph_icon'            => 'bi-hourglass-split',
    'tds_value'          => 0,
    'tds_status'         => 'Memuat Cloud...',
    'tds_tone'           => 'secondary',
    'tds_icon'           => 'bi-hourglass-split',
    'temp_formatted'     => '0.00',
    'temp_status'        => 'Memuat Cloud...',
    'temp_tone'          => 'secondary',
    'temp_icon'          => 'bi-hourglass-split',
    'moisture_formatted' => '0',
    'moisture_status'    => 'Memuat Cloud...',
    'moisture_tone'      => 'secondary',
    'moisture_icon'      => 'bi-hourglass-split',
    'water_level'        => '-',
    'water_status'   => 'Memuat Cloud...',
    'water_tone'     => 'secondary',
    'water_icon'     => 'bi-hourglass-split',
    'recent_logs'    => [],
    'chart_logs'     => [],
    'daily_logs'     => [],
];

$berandaHtml    = renderPartialFile($viewsDir . '/menus/beranda.php', $defaultVars);
$riwayatHtml    = renderPartialFile($viewsDir . '/menus/riwayat.php', $defaultVars);
$kontrolHtml    = renderPartialFile($viewsDir . '/menus/kontrol.php', $defaultVars);
$pengaturanHtml = renderPartialFile($viewsDir . '/menus/pengaturan.php', $defaultVars);
$bottomNavHtml  = renderPartialFile($viewsDir . '/partials/bottom_nav.php', $defaultVars);

$mobileConfigJson = json_encode([
    'mode'            => 'supabase',
    'deviceId'        => $deviceId,
    'telemetryUrl'    => '',
    'presetUrl'       => '',
    'presetSaveUrl'   => '',
    'presetDeleteUrl' => '',
    'plantingUrl'     => '',
    'controlUrl'      => '',
    'swUrl'           => './sw.js',
    'supabaseUrl'     => $supabaseUrl,
    'supabaseKey'     => $supabaseKey,
    'deviceToken'     => $deviceToken,
], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);

$indexHtml = <<<HTML
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <title>SMARTGROW IoT — Mobile App</title>
    <link rel="manifest" href="./manifest.json">
    <meta name="theme-color" content="#188655">
    <meta name="mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <link rel="icon" type="image/png" href="./assets/icons/icon-192x192.png">
    <link rel="apple-touch-icon" href="./assets/icons/icon-192x192.png">

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="./assets/css/smartgrow.css" rel="stylesheet">
</head>

<body>
    <div class="pwa-shell">
        <div id="screen-dashboard" class="screen-pane">
            {$berandaHtml}
            {$riwayatHtml}
        </div>

        <div id="screen-control" class="screen-pane d-none">
            {$kontrolHtml}
        </div>

        <div id="screen-settings" class="screen-pane d-none">
            {$pengaturanHtml}
        </div>

        {$bottomNavHtml}
    </div>

    <script>
        window.SMARTGROW_CONFIG = {$mobileConfigJson};
    </script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.3/dist/chart.umd.min.js"></script>
    <script src="./assets/js/smartgrow.js"></script>
</body>

</html>
HTML;

file_put_contents($outDir . DIRECTORY_SEPARATOR . 'index.html', $indexHtml);

echo "Mobile bundle berhasil dibuat di: {$outDir}\n";
