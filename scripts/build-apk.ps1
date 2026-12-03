$ErrorActionPreference = "Stop"
$root = Split-Path -Parent $PSScriptRoot
Set-Location $root

# 1. Pastikan PHP XAMPP ditemukan meskipun belum masuk PATH sistem
$phpCmd = "php"
if (-not (Get-Command $phpCmd -ErrorAction SilentlyContinue)) {
    if (Test-Path "C:\xampp\php\php.exe") {
        $phpCmd = "C:\xampp\php\php.exe"
    }
}

# 2. Naikkan otomatis versi Service Worker (public/sw.js) agar cache PWA ikut terbarui
$swFile = Join-Path $root "public\sw.js"
if (Test-Path $swFile) {
    $swContent = Get-Content $swFile -Raw
    if ($swContent -match "const SW_VERSION = 'v(\d+)';") {
        $nextSw = [int]$Matches[1] + 1
        $swContent = $swContent -replace "const SW_VERSION = 'v\d+';", "const SW_VERSION = 'v$nextSw';"
        Set-Content -Path $swFile -Value $swContent -NoNewline
        Write-Host "[1/4] SW_VERSION dinaikkan ke v$nextSw" -ForegroundColor Cyan
    }
}

# 3. Naikkan otomatis versionCode di android/app/build.gradle agar APK bisa langsung di-Update di HP
$gradleAppFile = Join-Path $root "android\app\build.gradle"
if (Test-Path $gradleAppFile) {
    $gradleContent = Get-Content $gradleAppFile -Raw
    if ($gradleContent -match "versionCode\s+(\d+)") {
        $nextCode = [int]$Matches[1] + 1
        $gradleContent = $gradleContent -replace "versionCode\s+\d+", "versionCode $nextCode"
        Set-Content -Path $gradleAppFile -Value $gradleContent -NoNewline
        Write-Host "[2/4] Android versionCode dinaikkan ke $nextCode" -ForegroundColor Cyan
    }
}

# 4. Kompilasi View CodeIgniter -> mobile/www & sinkronkan ke Capacitor Android
Write-Host "[3/4] Menyusun ulang bundle mobile & sinkronisasi Capacitor..." -ForegroundColor Cyan
& $phpCmd scripts/build-mobile-www.php
npx cap sync android

# 5. Build APK via Gradle menggunakan JDK 17 & Android SDK lokal
if (Test-Path "C:\Users\Syafiq\.jdks\temurin-17") {
    $env:JAVA_HOME = "C:\Users\Syafiq\.jdks\temurin-17"
}
if (Test-Path "$env:LOCALAPPDATA\Android\Sdk") {
    $env:ANDROID_HOME = "$env:LOCALAPPDATA\Android\Sdk"
}

Write-Host "[4/4] Mengompilasi file APK Android..." -ForegroundColor Cyan
Set-Location (Join-Path $root "android")
.\gradlew.bat assembleDebug --no-daemon

$src = Join-Path $root "android\app\build\outputs\apk\debug\app-debug.apk"
$dst = Join-Path $root "SmartGrow-IoT-Prototype.apk"
Copy-Item $src $dst -Force
Set-Location $root

Write-Host "`nSELESAI! File APK terbaru siap di: $dst" -ForegroundColor Green
