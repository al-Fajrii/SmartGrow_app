<?php
    $ctrl = $controls ?? [
        'alert_extreme_enabled'    => true,
        'auto_cutoff_pump'         => true,
        'poll_interval_ms'         => 5000,
        'tank_flush_interval_days' => 14,
        'last_tank_flush_at'       => date('Y-m-d'),
    ];
    $pollMs      = (int) ($ctrl['poll_interval_ms'] ?? 5000);
    $alertOn     = ! empty($ctrl['alert_extreme_enabled']);
    $autoCutOn   = ! empty($ctrl['auto_cutoff_pump']);
    $flushIntDay = (int) ($ctrl['tank_flush_interval_days'] ?? 14);

    $tf = $tank_flush ?? [
        'last_flush_at'    => date('Y-m-d'),
        'today_wib'        => date('Y-m-d'),
        'last_flush_label' => date('d M Y'),
        'next_flush_label' => date('d M Y', strtotime('+14 days')),
        'interval_days'    => $flushIntDay,
        'days_since'       => 0,
        'days_remaining'   => $flushIntDay,
        'freshness_pct'    => 100,
        'is_due'           => false,
        'is_soon'          => false,
        'tone'             => 'success',
        'badge_label'      => 'Air Masih Segar',
        'note_text'        => 'Kualitas larutan nutrisi masih seimbang. Ganti air tandon secara rutin agar akar selalu menyerap nutrisi secara maksimal.',
    ];

    $flushTone    = $tf['tone'] ?? 'success';
    $flushEtaText = ! empty($tf['is_due'])
        ? 'Waktunya Kuras!'
        : (int) ($tf['days_remaining'] ?? 14) . ' hari lagi';
?>

<!-- ==========================================================================
     MENU PENGATURAN: RAMAH PELANGGAN + PENGINGAT KURAS AIR TANDON (FITUR 1C)
     ========================================================================== -->
<header class="pwa-header d-flex align-items-center justify-content-between gap-2">
    <div class="d-flex align-items-center gap-2 min-w-0">
        <button type="button" class="btn-back-header flex-shrink-0" onclick="switchScreen('screen-dashboard')"
            aria-label="Kembali ke Beranda" title="Kembali">
            <i class="bi bi-chevron-left fw-bold"></i>
        </button>
        <div class="min-w-0">
            <h2 class="brand-title text-truncate">Pengaturan &amp; Perawatan</h2>
        </div>
    </div>
</header>

<div class="app-content-pad pt-3 pb-3">
    <div class="row g-4 align-items-start">
        <!-- KOLOM KIRI / ATAS: PERLINDUNGAN OTOMATIS & TIPS PERAWATAN ALAT -->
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
                            <small class="text-muted d-block text-truncate" style="font-size: 0.72rem;">Beri tahu jika pH, nutrisi, atau jadwal kuras tiba</small>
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
                    <li class="mb-2"><i class="bi bi-check2-circle text-success me-1"></i><strong>Bersihkan Sensor Air:</strong> Bilas ujung sensor pH, TDS, dan suhu dengan air bersih setiap kali menguras tandon agar pembacaan tetap akurat.</li>
                    <li class="mb-2"><i class="bi bi-check2-circle text-success me-1"></i><strong>Sensor Kelembaban Tanah:</strong> Tancapkan probe kapasitif di area perakaran (hindari bagian elektronik atas terkena siraman langsung).</li>
                    <li><i class="bi bi-check2-circle text-success me-1"></i><strong>Cek Air Tangki:</strong> Pastikan air nutrisi selalu terisi cukup untuk penyiraman otomatis.</li>
                </ul>
            </div>
        </div>

        <!-- KOLOM KANAN / BAWAH: PENGINGAT KURAS TANDON (1C) & MODE DEMO -->
        <div class="col-12 col-lg-6">
            <!-- FITUR 1C: PENGINGAT KURAS AIR TANDON (ANTI-NUTRIENT LOCKOUT) -->
            <div class="section-heading">
                <span class="text-truncate"><i class="bi bi-bucket-fill me-1 text-success"></i>PENGINGAT KURAS AIR TANDON</span>
                <span class="section-pill-badge tone-pill-<?= esc($flushTone) ?> flex-shrink-0" id="flushBadgePill">
                    <?= esc($tf['badge_label']) ?>
                </span>
            </div>

            <div class="card chart-card border-0 mb-4" id="cardTankFlush">
                <div class="d-flex align-items-start justify-content-between gap-2 mb-2">
                    <div class="min-w-0">
                        <div class="growth-hst-headline" id="flushHeadlineText">
                            Pemakaian Hari ke-<?= esc($tf['days_since']) ?>
                            <span class="text-muted fw-semibold" style="font-size: 0.78rem;">dari <?= esc($tf['interval_days']) ?> hari</span>
                        </div>
                        <div class="growth-date-sub" id="flushDatesSub">
                            Terakhir kuras: <?= esc($tf['last_flush_label']) ?> &bull; Jadwal kuras: <strong><?= esc($tf['next_flush_label']) ?></strong>
                        </div>
                    </div>
                    <span class="flush-eta-badge tone-flush-<?= esc($flushTone) ?> flex-shrink-0" id="flushCountdownBadge">
                        <i class="bi <?= ! empty($tf['is_due']) ? 'bi-exclamation-circle-fill' : 'bi-droplet-half' ?> me-1"></i>
                        <span><?= esc($flushEtaText) ?></span>
                    </span>
                </div>

                <!-- Bar Kesegaran Air Tandon -->
                <div class="flush-freshness-track mb-2" title="Indikator kesegaran larutan nutrisi di dalam tandon">
                    <div class="flush-freshness-fill tone-bar-<?= esc($flushTone) ?>"
                        id="flushFreshnessBar"
                        style="width: <?= esc(max(5, (int) $tf['freshness_pct'])) ?>%;"></div>
                </div>

                <p class="growth-stage-note mb-3" id="flushNoteText">
                    <i class="bi bi-info-circle-fill text-success me-1"></i><?= esc($tf['note_text']) ?>
                </p>

                <!-- Pilihan Siklus Pengingat Kuras -->
                <div class="d-flex align-items-center justify-content-between gap-2 pb-2 mb-2 border-bottom">
                    <label for="selectFlushInterval" class="fw-bold mb-0" style="font-size: 0.76rem; color: var(--tp-ink);">
                        Siklus Ganti Air Tandon
                    </label>
                    <select id="selectFlushInterval" class="form-select form-select-sm flush-interval-select"
                        onchange="updateFlushIntervalDays(this.value)">
                        <option value="10" <?= $flushIntDay === 10 ? 'selected' : '' ?>>Tiap 10 Hari</option>
                        <option value="14" <?= $flushIntDay === 14 ? 'selected' : '' ?>>Tiap 14 Hari (Ideal)</option>
                        <option value="21" <?= $flushIntDay === 21 ? 'selected' : '' ?>>Tiap 21 Hari</option>
                        <option value="30" <?= $flushIntDay === 30 ? 'selected' : '' ?>>Tiap 30 Hari</option>
                    </select>
                </div>

                <!-- Tanggal Terakhir Kuras & Tombol 1-Ketuk Sudah Kuras Hari Ini -->
                <div class="growth-date-actions pt-1 border-0">
                    <div class="growth-date-field">
                        <label for="inputLastFlushDate" class="growth-date-label">Terakhir Kuras Tandon</label>
                        <input type="date" id="inputLastFlushDate"
                            class="form-control growth-date-input"
                            value="<?= esc($tf['last_flush_at']) ?>"
                            max="<?= esc($tf['today_wib']) ?>"
                            onchange="updateLastFlushDateInput(this.value)">
                    </div>
                    <button type="button" class="sim-btn sim-btn-primary flex-shrink-0"
                        style="height: 38px; min-height: 38px; border-radius: 11px; padding: 0 0.85rem; font-size: 0.73rem;"
                        onclick="markTankFlushedToday()">
                        <i class="bi bi-check2-circle"></i>
                        <span>Sudah Kuras Hari Ini</span>
                    </button>
                </div>
            </div>

            <!-- MODE DEMO / SIMULASI KEBUN -->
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
                        class="sim-btn sim-btn-outline-green">
                        <i class="bi bi-check-circle"></i>
                        <span>Kondisi Normal &amp; Subur</span>
                    </button>

                    <button type="button" onclick="simulateSensorReading('dry_soil')"
                        class="sim-btn sim-btn-outline-amber">
                        <i class="bi bi-moisture"></i>
                        <span>Tanah Kering (Siram Auto)</span>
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
