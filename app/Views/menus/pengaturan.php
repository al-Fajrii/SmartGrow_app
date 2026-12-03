<?php
    $ctrl = $controls ?? [
        'alert_extreme_enabled' => true,
        'auto_cutoff_pump'      => true,
        'poll_interval_ms'      => 5000,
    ];
    $pollMs    = (int) ($ctrl['poll_interval_ms'] ?? 5000);
    $alertOn   = ! empty($ctrl['alert_extreme_enabled']);
    $autoCutOn = ! empty($ctrl['auto_cutoff_pump']);
?>

<!-- ==========================================================================
     MENU PENGATURAN: RAMAH PELANGGAN (TANPA JARGON DATABASE / ENDPOINT API)
     ========================================================================== -->
<header class="pwa-header d-flex align-items-center justify-content-between gap-2">
    <div class="d-flex align-items-center gap-2 min-w-0">
        <button type="button" class="btn-back-header flex-shrink-0" onclick="switchScreen('screen-dashboard')"
            aria-label="Kembali ke Beranda" title="Kembali">
            <i class="bi bi-chevron-left fw-bold"></i>
        </button>
        <div class="min-w-0">
            <h2 class="brand-title text-truncate">Pengaturan</h2>
        </div>
    </div>
</header>

<div class="app-content-pad pt-3 pb-3">
    <div class="row g-4 align-items-start">
        <!-- KOLOM KIRI / ATAS: KEAMANAN KEBUN & PEMBARUAN DATA -->
        <div class="col-12 col-lg-6">
            <div class="section-heading">
                <span class="text-truncate"><i class="bi bi-shield-check me-1 text-success"></i>PERLINDUNGAN OTOMATIS</span>
            </div>

            <div class="list-group control-list-group mb-4">
                <label class="list-group-item control-row-tap" for="settingAlertPh">
                    <div class="control-item-body">
                        <span class="control-item-icon <?= $alertOn ? 'is-active' : '' ?>" id="iconAlertPh">
                            <i class="bi bi-bell"></i>
                        </span>
                        <div class="min-w-0">
                            <div class="control-item-title">Peringatan Kondisi Air</div>
                            <small class="text-muted d-block text-truncate" style="font-size: 0.72rem;">Beri tahu jika pH atau nutrisi tidak sesuai</small>
                        </div>
                    </div>
                    <div class="control-item-action form-check form-switch m-0">
                        <input class="form-check-input touch-switch" type="checkbox" role="switch" id="settingAlertPh"
                            <?= $alertOn ? 'checked' : '' ?>
                            onchange="toggleActuatorControl('alert_extreme_enabled', this.checked)">
                    </div>
                </label>

                <label class="list-group-item control-row-tap" for="settingPumpCutoff">
                    <div class="control-item-body">
                        <span class="control-item-icon <?= $autoCutOn ? 'is-active' : '' ?>" id="iconPumpCutoff">
                            <i class="bi bi-droplet-half"></i>
                        </span>
                        <div class="min-w-0">
                            <div class="control-item-title">Pelindung Pompa Air</div>
                            <small class="text-muted d-block text-truncate" style="font-size: 0.72rem;">Matikan pompa otomatis saat air tangki habis</small>
                        </div>
                    </div>
                    <div class="control-item-action form-check form-switch m-0">
                        <input class="form-check-input touch-switch" type="checkbox" role="switch" id="settingPumpCutoff"
                            <?= $autoCutOn ? 'checked' : '' ?>
                            onchange="toggleActuatorControl('auto_cutoff_pump', this.checked)">
                    </div>
                </label>

                <div class="list-group-item">
                    <div class="control-item-body">
                        <span class="control-item-icon is-active">
                            <i class="bi bi-arrow-repeat"></i>
                        </span>
                        <div class="min-w-0">
                            <div class="control-item-title">Pembaruan Data</div>
                        </div>
                    </div>
                    <div class="control-item-action">
                        <select id="selectPollInterval"
                            class="form-select form-select-sm poll-select-pill"
                            onchange="changePollingInterval(this.value, true)">
                            <option value="3000" <?= $pollMs === 3000 ? 'selected' : '' ?>>Tiap 3 dtk</option>
                            <option value="5000" <?= $pollMs === 5000 ? 'selected' : '' ?>>Tiap 5 dtk</option>
                            <option value="10000" <?= $pollMs === 10000 ? 'selected' : '' ?>>Tiap 10 dtk</option>
                            <option value="30000" <?= $pollMs === 30000 ? 'selected' : '' ?>>Tiap 30 dtk</option>
                        </select>
                    </div>
                </div>
            </div>

            <!-- TIPS PERAWATAN SENSOR YANG RAMAH PENGGUNA -->
            <div class="section-heading">
                <span class="text-truncate"><i class="bi bi-stars me-1 text-success"></i>TIPS PERAWATAN ALAT</span>
            </div>

            <div class="card chart-card border-0 mb-3">
                <ul class="list-unstyled mb-0" style="font-size: 0.76rem; color: var(--tp-muted); line-height: 1.6;">
                    <li class="mb-2"><i class="bi bi-check2-circle text-success me-1"></i><strong>Bersihkan Sensor:</strong> Bilas ujung sensor di dalam tangki dengan air bersih setiap 2 minggu agar pembacaan tetap akurat.</li>
                    <li><i class="bi bi-check2-circle text-success me-1"></i><strong>Cek Air Tangki:</strong> Pastikan air nutrisi selalu terisi cukup agar tanaman tidak kekeringan.</li>
                </ul>
            </div>
        </div>

        <!-- KOLOM KANAN / BAWAH: MODE DEMO / UJI COBA APLIKASI -->
        <div class="col-12 col-lg-6">
            <div class="section-heading">
                <span class="text-truncate"><i class="bi bi-play-circle me-1 text-success"></i>COBA SIMULASI KEBUN</span>
                <span class="section-pill-badge flex-shrink-0" id="simStatusLabel">Mode Demo</span>
            </div>

            <div class="card chart-card border-0">
                <p class="mb-3 text-muted" style="font-size: 0.75rem; line-height: 1.5;">
                    Ingin melihat cara aplikasi merespons perubahan kondisi kebun? Pilih salah satu simulasi di bawah ini:
                </p>

                <div class="sim-actions-grid">
                    <button type="button" onclick="simulateSensorReading('optimal')"
                        class="sim-btn sim-btn-outline-green sim-span-full">
                        <i class="bi bi-check-circle"></i>
                        <span>Kondisi Air Normal &amp; Subur</span>
                    </button>

                    <button type="button" onclick="simulateSensorReading('acid')"
                        class="sim-btn sim-btn-outline-amber">
                        <i class="bi bi-exclamation-triangle"></i>
                        <span>Air Terlalu Asam</span>
                    </button>

                    <button type="button" onclick="simulateSensorReading('empty')"
                        class="sim-btn sim-btn-outline-red">
                        <i class="bi bi-x-octagon"></i>
                        <span>Air Tangki Habis</span>
                    </button>

                    <button type="button" onclick="fetchLiveTelemetry(true)"
                        class="sim-btn sim-btn-primary sim-span-full">
                        <i class="bi bi-arrow-clockwise"></i>
                        <span>Segarkan Data Kebun</span>
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>
