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

# 2. Generate otomatis seluruh ukuran ikon Web/PWA & Android APK dari 1 file master: public/assets/icons/logo-apk.png
$masterLogo = Join-Path $root "public\assets\icons\logo-apk.png"
if (Test-Path $masterLogo) {
    Write-Host "[1/5] Memperbarui seluruh ukuran ikon PWA & Android dari logo-apk.png..." -ForegroundColor Cyan
    Add-Type -AssemblyName System.Drawing
    $srcImg = [System.Drawing.Image]::FromFile($masterLogo)

    function Save-ResizedPng([System.Drawing.Image]$img, [string]$outPath, [int]$canvasSize, [double]$scaleRatio = 1.0) {
        $bmp = New-Object System.Drawing.Bitmap($canvasSize, $canvasSize)
        $g = [System.Drawing.Graphics]::FromImage($bmp)
        $g.Clear([System.Drawing.Color]::White)
        $g.InterpolationMode = [System.Drawing.Drawing2D.InterpolationMode]::HighQualityBicubic
        $g.SmoothingMode = [System.Drawing.Drawing2D.SmoothingMode]::HighQuality
        $g.PixelOffsetMode = [System.Drawing.Drawing2D.PixelOffsetMode]::HighQuality

        $drawSize = [int][math]::Round($canvasSize * $scaleRatio)
        $offset = [int][math]::Round(($canvasSize - $drawSize) / 2.0)
        $g.DrawImage($img, $offset, $offset, $drawSize, $drawSize)
        $bmp.Save($outPath, [System.Drawing.Imaging.ImageFormat]::Png)
        $g.Dispose()
        $bmp.Dispose()
    }

    # Update ikon PWA
    Save-ResizedPng $srcImg (Join-Path $root "public\assets\icons\icon-192x192.png") 192 1.0
    Save-ResizedPng $srcImg (Join-Path $root "public\assets\icons\icon-512x512.png") 512 1.0

    # Update seluruh folder mipmap Android (Legacy + Adaptive Foreground Safe-Zone 66%)
    $mipmaps = @{
        "mdpi"    = @{ legacy = 48;  fg = 108 }
        "hdpi"    = @{ legacy = 72;  fg = 162 }
        "xhdpi"   = @{ legacy = 96;  fg = 216 }
        "xxhdpi"  = @{ legacy = 144; fg = 324 }
        "xxxhdpi" = @{ legacy = 192; fg = 432 }
    }
    foreach ($dpi in $mipmaps.Keys) {
        $dir = Join-Path $root "android\app\src\main\res\mipmap-$dpi"
        if (Test-Path $dir) {
            $legSz = $mipmaps[$dpi].legacy
            $fgSz  = $mipmaps[$dpi].fg
            Save-ResizedPng $srcImg (Join-Path $dir "ic_launcher.png") $legSz 1.0
            Save-ResizedPng $srcImg (Join-Path $dir "ic_launcher_round.png") $legSz 1.0
            Save-ResizedPng $srcImg (Join-Path $dir "ic_launcher_foreground.png") $fgSz 0.66
        }
    }
    $srcImg.Dispose()
}

# 3. Naikkan otomatis versi Service Worker (public/sw.js)
$swFile = Join-Path $root "public\sw.js"
if (Test-Path $swFile) {
    $swContent = Get-Content $swFile -Raw
    if ($swContent -match "const SW_VERSION = 'v(\d+)';") {
        $nextSw = [int]$Matches[1] + 1
        $swContent = $swContent -replace "const SW_VERSION = 'v\d+';", "const SW_VERSION = 'v$nextSw';"
        Set-Content -Path $swFile -Value $swContent -NoNewline
        Write-Host "[2/5] SW_VERSION dinaikkan ke v$nextSw" -ForegroundColor Cyan
    }
}

# 4. Naikkan otomatis versionCode di android/app/build.gradle
$gradleAppFile = Join-Path $root "android\app\build.gradle"
if (Test-Path $gradleAppFile) {
    $gradleContent = Get-Content $gradleAppFile -Raw
    if ($gradleContent -match "versionCode\s+(\d+)") {
        $nextCode = [int]$Matches[1] + 1
        $gradleContent = $gradleContent -replace "versionCode\s+\d+", "versionCode $nextCode"
        Set-Content -Path $gradleAppFile -Value $gradleContent -NoNewline
        Write-Host "[3/5] Android versionCode dinaikkan ke $nextCode" -ForegroundColor Cyan
    }
}

# 5. Kompilasi View CodeIgniter -> mobile/www & sinkronkan ke Capacitor Android
Write-Host "[4/5] Menyusun ulang bundle mobile & sinkronisasi Capacitor..." -ForegroundColor Cyan
& $phpCmd scripts/build-mobile-www.php
npx cap sync android

# 6. Build APK via Gradle menggunakan JDK 17 & Android SDK lokal (portabel untuk seluruh anggota tim)
if (-not $env:JAVA_HOME -or -not (Test-Path (Join-Path $env:JAVA_HOME "bin\java.exe"))) {
    $jdkCandidates = @(
        "$env:USERPROFILE\.jdks\temurin-17*"
        "C:\Program Files\Eclipse Adoptium\jdk-17*"
        "C:\Program Files\Android\Android Studio\jbr"
    )
    foreach ($pattern in $jdkCandidates) {
        $foundJdk = Get-Item $pattern -ErrorAction SilentlyContinue | Select-Object -First 1
        if ($foundJdk) {
            $env:JAVA_HOME = $foundJdk.FullName
            break
        }
    }
}
if (-not $env:ANDROID_HOME -and (Test-Path "$env:LOCALAPPDATA\Android\Sdk")) {
    $env:ANDROID_HOME = "$env:LOCALAPPDATA\Android\Sdk"
}

Write-Host "[5/5] Mengompilasi file APK Android..." -ForegroundColor Cyan
Set-Location (Join-Path $root "android")
.\gradlew.bat assembleDebug --no-daemon
if ($LASTEXITCODE -ne 0) {
    Set-Location $root
    throw "Kompilasi Gradle gagal dengan kode keluar $LASTEXITCODE"
}

$src = Join-Path $root "android\app\build\outputs\apk\debug\app-debug.apk"
$dst = Join-Path $root "SmartGrow-IoT-Prototype.apk"
Copy-Item $src $dst -Force
Set-Location $root

Write-Host "`nSELESAI! File APK terbaru siap di: $dst" -ForegroundColor Green
