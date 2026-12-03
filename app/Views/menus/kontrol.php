<?php
    $curPresetKey = $active_preset_key ?? 'selada';
    $curPreset = $active_preset ?? [
        'tag'  => 'Selada',
        'name' => 'Selada Hidroponik',
        'desc' => 'Sistem otomatis menjaga keasaman pH, takaran nutrisi, dan suhu air agar selalu pas untuk Selada.',
    ];
    $th = $threshold ?? [
        'min_ph'   => '5.50',
        'max_ph'   => '6.50',
        'min_tds'  => 500,
        'max_tds'  => 800,
        'min_temp' => '18.0',
        'max_temp' => '28.0',
    ];
    $ctrl = $controls ?? [
        'pump_on'             => true,
        'grow_light_on'       => false,
        'nutrient_doser_auto' => true,
        'ph_adjuster_auto'    => true,
    ];
    $pumpOn      = ! empty($ctrl['pump_on']);
    $growLightOn = ! empty($ctrl['grow_light_on']);
    $doserAuto   = ! empty($ctrl['nutrient_doser_auto']);
    $phAuto      = ! empty($ctrl['ph_adjuster_auto']);
?>

<!-- Header Screen Kontrol Kebun -->
<header class="pwa-header d-flex align-items-center justify-content-between gap-2">
    <div class="d-flex align-items-center gap-2 min-w-0">
        <button type="button" class="btn-back-header flex-shrink-0" onclick="switchScreen('screen-dashboard')"
            aria-label="Kembali ke Beranda" title="Kembali">
            <i class="bi bi-chevron-left fw-bold"></i>
        </button>
        <div class="min-w-0">
            <h2 class="brand-title text-truncate">Kontrol Kebun</h2>
        </div>
    </div>

    <span class="sync-pill-badge flex-shrink-0" id="presetSyncStatusBadge">
        <i class="bi bi-check2-circle me-1"></i>Tersimpan
    </span>
</header>

<div class="app-content-pad pt-3 pb-3">
    <div class="row g-4 align-items-start">
        <!-- KOLOM KIRI / ATAS: PERALATAN KEBUN -->
        <div class="col-12 col-lg-6">
            <div class="section-heading">
                <span class="text-truncate"><i class="bi bi-toggles me-1 text-success"></i>PERALATAN KEBUN</span>
            </div>

            <div class="list-group control-list-group mb-4">
                <!-- 1. POMPA AIR -->
                <label class="list-group-item control-row-tap" for="togglePompaAir">
                    <div class="control-item-body">
                        <span class="control-item-icon <?= $pumpOn ? 'is-active' : '' ?>" id="iconPompaAir">
                            <i class="bi bi-water"></i>
                        </span>
                        <div class="min-w-0">
                            <div class="control-item-title">Pompa Sirkulasi Air</div>
                            <small class="<?= $pumpOn ? 'text-success' : 'text-muted' ?> fw-semibold d-block text-truncate"
                                id="statusPompaAir" style="font-size: 0.72rem;">
                                <?= $pumpOn ? 'Menyala' : 'Mati' ?>
                            </small>
                        </div>
                    </div>
                    <div class="control-item-action form-check form-switch m-0">
                        <input class="form-check-input touch-switch" type="checkbox" role="switch" id="togglePompaAir"
                            <?= $pumpOn ? 'checked' : '' ?>
                            onchange="toggleActuatorControl('pump_on', this.checked)">
                    </div>
                </label>

                <!-- 2. LAMPU TANAM -->
                <label class="list-group-item control-row-tap" for="toggleGrowLights">
                    <div class="control-item-body">
                        <span class="control-item-icon <?= $growLightOn ? 'is-active' : '' ?>" id="iconGrowLights">
                            <i class="bi bi-brightness-high"></i>
                        </span>
                        <div class="min-w-0">
                            <div class="control-item-title">Lampu Tanam</div>
                            <small class="<?= $growLightOn ? 'text-success' : 'text-muted' ?> fw-semibold d-block text-truncate"
                                id="statusGrowLights" style="font-size: 0.72rem;">
                                <?= $growLightOn ? 'Menyala' : 'Mati' ?>
                            </small>
                        </div>
                    </div>
                    <div class="control-item-action form-check form-switch m-0">
                        <input class="form-check-input touch-switch" type="checkbox" role="switch" id="toggleGrowLights"
                            <?= $growLightOn ? 'checked' : '' ?>
                            onchange="toggleActuatorControl('grow_light_on', this.checked)">
                    </div>
                </label>

                <!-- 3. TAKARAN NUTRISI (Tanpa keterangan bawah) -->
                <div class="list-group-item control-row-tap" onclick="handleAutomationRowTap(event, 'nutrient_doser_auto')">
                    <div class="control-item-body">
                        <span class="control-item-icon <?= $doserAuto ? 'is-active' : '' ?>" id="iconNutrientDoser">
                            <i class="bi bi-eyedropper"></i>
                        </span>
                        <div class="control-item-title">Takaran Nutrisi</div>
                    </div>
                    <div class="control-item-action">
                        <button type="button" class="btn-auto-mode <?= $doserAuto ? 'active' : '' ?>" id="btnAutoDoser"
                            onclick="toggleAutoModeButton(event, 'nutrient_doser_auto')">
                            <i class="bi bi-magic me-1"></i><span><?= $doserAuto ? 'AUTO' : 'MANUAL' ?></span>
                        </button>
                    </div>
                </div>

                <!-- 4. PENSTABIL pH AIR (Tanpa keterangan bawah) -->
                <div class="list-group-item control-row-tap" onclick="handleAutomationRowTap(event, 'ph_adjuster_auto')">
                    <div class="control-item-body">
                        <span class="control-item-icon <?= $phAuto ? 'is-active' : '' ?>" id="iconPhAdjuster">
                            <i class="bi bi-sliders2-vertical"></i>
                        </span>
                        <div class="control-item-title">Penstabil pH Air</div>
                    </div>
                    <div class="control-item-action">
                        <button type="button" class="btn-auto-mode <?= $phAuto ? 'active' : '' ?>" id="btnAutoPh"
                            onclick="toggleAutoModeButton(event, 'ph_adjuster_auto')">
                            <i class="bi bi-magic me-1"></i><span><?= $phAuto ? 'AUTO' : 'MANUAL' ?></span>
                        </button>
                    </div>
                </div>
            </div>

            <!-- Ringkasan Target Tanaman Saat Ini -->
            <div class="forest-summary-bar">
                <div class="fw-bold mb-1" style="font-size: 0.86rem;" id="presetDetailTitle">
                    Target <?= esc($curPreset['name']) ?>
                </div>
                <p class="mb-2" style="font-size: 0.74rem; color: rgba(246, 255, 249, 0.84); line-height: 1.45;"
                    id="presetDetailDesc">
                    <?= esc($curPreset['desc']) ?>
                </p>

                <div class="threshold-db-grid">
                    <div class="threshold-db-cell">
                        <small>Target pH</small>
                        <strong id="dbCellPh"><?= esc($th['min_ph']) ?>–<?= esc($th['max_ph']) ?></strong>
                    </div>
                    <div class="threshold-db-cell">
                        <small>Nutrisi (ppm)</small>
                        <strong id="dbCellTds"><?= esc($th['min_tds']) ?>–<?= esc($th['max_tds']) ?></strong>
                    </div>
                    <div class="threshold-db-cell">
                        <small>Suhu Air</small>
                        <strong id="dbCellTemp"><?= esc($th['min_temp']) ?>–<?= esc($th['max_temp']) ?>°C</strong>
                    </div>
                </div>
            </div>
        </div>

        <!-- KOLOM KANAN / BAWAH: PILIH JENIS TANAMAN & TARGET SENDIRI -->
        <div class="col-12 col-lg-6">
            <div class="section-heading">
                <span class="text-truncate"><i class="bi bi-flower1 me-1 text-success"></i>PILIH JENIS TANAMAN</span>
            </div>

            <div class="preset-scroll-container mb-4">
                <!-- Tanaman 1: Selada -->
                <button type="button" class="preset-badge-card <?= $curPresetKey === 'selada' ? 'active' : '' ?>"
                    id="presetSelada" onclick="selectPreset('selada')">
                    <div class="d-flex align-items-center justify-content-between w-100 mb-2">
                        <span
                            class="badge <?= $curPresetKey === 'selada' ? 'bg-success' : 'bg-secondary-subtle text-secondary' ?> rounded-pill px-2 py-1"
                            id="badgeStateSelada" style="font-size: 0.66rem;">
                            <?= $curPresetKey === 'selada' ? 'Dipakai' : 'Pilih' ?>
                        </span>
                        <i class="bi bi-check-circle-fill text-success fs-6"></i>
                    </div>
                    <div>
                        <span class="preset-tag">Selada</span>
                        <span class="preset-meta">pH 5.5–6.5 &bull; 500–800 ppm</span>
                    </div>
                </button>

                <!-- Tanaman 2: Stroberi -->
                <button type="button" class="preset-badge-card <?= $curPresetKey === 'stroberi' ? 'active' : '' ?>"
                    id="presetStroberi" onclick="selectPreset('stroberi')">
                    <div class="d-flex align-items-center justify-content-between w-100 mb-2">
                        <span
                            class="badge <?= $curPresetKey === 'stroberi' ? 'bg-success' : 'bg-secondary-subtle text-secondary' ?> rounded-pill px-2 py-1"
                            id="badgeStateStroberi" style="font-size: 0.66rem;">
                            <?= $curPresetKey === 'stroberi' ? 'Dipakai' : 'Pilih' ?>
                        </span>
                        <i class="bi bi-flower2 text-success fs-6"></i>
                    </div>
                    <div>
                        <span class="preset-tag">Stroberi</span>
                        <span class="preset-meta">pH 5.5–6.2 &bull; 1200–1500 ppm</span>
                    </div>
                </button>

                <!-- Tanaman 3: Pakcoy -->
                <button type="button" class="preset-badge-card <?= $curPresetKey === 'pakcoy' ? 'active' : '' ?>"
                    id="presetPakcoy" onclick="selectPreset('pakcoy')">
                    <div class="d-flex align-items-center justify-content-between w-100 mb-2">
                        <span
                            class="badge <?= $curPresetKey === 'pakcoy' ? 'bg-success' : 'bg-secondary-subtle text-secondary' ?> rounded-pill px-2 py-1"
                            id="badgeStatePakcoy" style="font-size: 0.66rem;">
                            <?= $curPresetKey === 'pakcoy' ? 'Dipakai' : 'Pilih' ?>
                        </span>
                        <i class="bi bi-tree text-success fs-6"></i>
                    </div>
                    <div>
                        <span class="preset-tag">Pakcoy</span>
                        <span class="preset-meta">pH 6.0–6.8 &bull; 1000–1400 ppm</span>
                    </div>
                </button>
            </div>

            <!-- ATUR TARGET SENDIRI (OPSIONAL) -->
            <div class="section-heading">
                <span class="text-truncate"><i class="bi bi-sliders2 me-1 text-success"></i>ATUR TARGET SENDIRI</span>
                <span class="badge <?= $curPresetKey === 'custom' ? 'bg-success' : 'bg-secondary-subtle text-secondary' ?> rounded-pill flex-shrink-0"
                    id="badgeStateCustom" style="font-size: 0.65rem;">
                    <?= $curPresetKey === 'custom' ? 'Aktif' : 'Opsional' ?>
                </span>
            </div>

            <div class="card chart-card border-0">
                <div class="custom-threshold-grid mb-3">
                    <div>
                        <label for="inputMinPh" class="form-label small fw-bold text-muted mb-1">pH Minimum</label>
                        <input type="number" step="0.1" min="0" max="14" inputmode="decimal"
                            class="form-control custom-th-input" id="inputMinPh" value="<?= esc($th['min_ph']) ?>">
                    </div>
                    <div>
                        <label for="inputMaxPh" class="form-label small fw-bold text-muted mb-1">pH Maksimum</label>
                        <input type="number" step="0.1" min="0" max="14" inputmode="decimal"
                            class="form-control custom-th-input" id="inputMaxPh" value="<?= esc($th['max_ph']) ?>">
                    </div>
                    <div>
                        <label for="inputMinTds" class="form-label small fw-bold text-muted mb-1">Nutrisi Min (ppm)</label>
                        <input type="number" step="10" min="0" max="5000" inputmode="numeric"
                            class="form-control custom-th-input" id="inputMinTds" value="<?= esc($th['min_tds']) ?>">
                    </div>
                    <div>
                        <label for="inputMaxTds" class="form-label small fw-bold text-muted mb-1">Nutrisi Maks (ppm)</label>
                        <input type="number" step="10" min="0" max="5000" inputmode="numeric"
                            class="form-control custom-th-input" id="inputMaxTds" value="<?= esc($th['max_tds']) ?>">
                    </div>
                    <div>
                        <label for="inputMinTemp" class="form-label small fw-bold text-muted mb-1">Suhu Min (°C)</label>
                        <input type="number" step="0.5" min="0" max="50" inputmode="decimal"
                            class="form-control custom-th-input" id="inputMinTemp" value="<?= esc($th['min_temp']) ?>">
                    </div>
                    <div>
                        <label for="inputMaxTemp" class="form-label small fw-bold text-muted mb-1">Suhu Maks (°C)</label>
                        <input type="number" step="0.5" min="0" max="50" inputmode="decimal"
                            class="form-control custom-th-input" id="inputMaxTemp" value="<?= esc($th['max_temp']) ?>">
                    </div>
                </div>
                <button type="button" onclick="saveCustomThreshold()" class="sim-btn sim-btn-primary w-100">
                    <i class="bi bi-check2-circle"></i>
                    <span>Terapkan Target Ini</span>
                </button>
            </div>
        </div>
    </div>
</div>
