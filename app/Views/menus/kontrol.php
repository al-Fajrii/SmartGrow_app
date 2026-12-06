<?php
    $curPresetKey = $active_preset_key ?? 'selada';
    $curPreset = $active_preset ?? [
        'tag'          => 'Selada',
        'name'         => 'Selada Hidroponik',
        'harvest_days' => 32,
        'guide'        => 'Estimasi panen 30–35 hari • Nutrisi bertahap & suhu sejuk',
        'desc'         => 'Takaran nutrisi, keasaman pH, dan suhu air dijaga otomatis sesuai fase umur Selada.',
    ];
    $presetList = (! empty($presets) && is_array($presets)) ? $presets : [
        'selada' => [
            'key'          => 'selada',
            'tag'          => 'Selada',
            'name'         => 'Selada Hidroponik',
            'guide'        => 'Estimasi panen 30–35 hari • Nutrisi bertahap & suhu sejuk',
            'min_ph'       => 5.5,
            'max_ph'       => 6.5,
            'min_tds'      => 500,
            'max_tds'      => 800,
            'harvest_days' => 32,
            'stages'       => [
                ['key' => 'bibit', 'day_start' => 1, 'day_end' => 10, 'label' => 'Fase Bibit', 'min_tds' => 350, 'max_tds' => 500],
                ['key' => 'remaja', 'day_start' => 11, 'day_end' => 21, 'label' => 'Fase Remaja', 'min_tds' => 500, 'max_tds' => 650],
                ['key' => 'dewasa', 'day_start' => 22, 'day_end' => 32, 'label' => 'Fase Dewasa', 'min_tds' => 650, 'max_tds' => 800],
            ],
        ],
        'pakcoy' => [
            'key'          => 'pakcoy',
            'tag'          => 'Pakcoy',
            'name'         => 'Pakcoy Hidroponik',
            'guide'        => 'Estimasi panen 25–30 hari • Pertumbuhan daun cepat & renyah',
            'min_ph'       => 6.0,
            'max_ph'       => 6.8,
            'min_tds'      => 1000,
            'max_tds'      => 1400,
            'harvest_days' => 28,
            'stages'       => [
                ['key' => 'bibit', 'day_start' => 1, 'day_end' => 8, 'label' => 'Fase Bibit', 'min_tds' => 500, 'max_tds' => 750],
                ['key' => 'remaja', 'day_start' => 9, 'day_end' => 18, 'label' => 'Fase Remaja', 'min_tds' => 800, 'max_tds' => 1100],
                ['key' => 'dewasa', 'day_start' => 19, 'day_end' => 28, 'label' => 'Fase Dewasa', 'min_tds' => 1050, 'max_tds' => 1400],
            ],
        ],
        'stroberi' => [
            'key'          => 'stroberi',
            'tag'          => 'Stroberi',
            'name'         => 'Stroberi Hidroponik',
            'guide'        => 'Estimasi panen 60–75 hari • Nutrisi bertahap hingga berbuah',
            'min_ph'       => 5.5,
            'max_ph'       => 6.2,
            'min_tds'      => 1200,
            'max_tds'      => 1500,
            'harvest_days' => 65,
            'stages'       => [
                ['key' => 'bibit', 'day_start' => 1, 'day_end' => 18, 'label' => 'Fase Bibit', 'min_tds' => 600, 'max_tds' => 900],
                ['key' => 'remaja', 'day_start' => 19, 'day_end' => 42, 'label' => 'Fase Berbunga', 'min_tds' => 900, 'max_tds' => 1200],
                ['key' => 'dewasa', 'day_start' => 43, 'day_end' => 65, 'label' => 'Fase Berbuah', 'min_tds' => 1200, 'max_tds' => 1500],
            ],
        ],
    ];
    $th = $threshold ?? [
        'min_ph'   => '5.50',
        'max_ph'   => '6.50',
        'min_tds'  => 350,
        'max_tds'  => 500,
        'min_temp' => '18.0',
        'max_temp' => '28.0',
    ];
    $gr = $growth ?? [
        'planted_at'       => date('Y-m-d'),
        'today_wib'        => date('Y-m-d'),
        'planted_label'    => date('d M Y'),
        'harvest_label'    => date('d M Y', strtotime('+31 days')),
        'hst'              => 1,
        'harvest_days'     => 32,
        'days_remaining'   => 31,
        'is_harvest_ready' => false,
        'progress_pct'     => 4,
        'stage_index'      => 0,
        'stage_key'        => 'bibit',
        'stage_base_label' => 'Fase Bibit',
        'stage_label'      => 'Fase Bibit',
        'stage_desc'       => 'Nutrisi lembut agar akar baru cepat beradaptasi',
        'stages'           => $presetList['selada']['stages'],
    ];
    $ctrl = $controls ?? [
        'pump_on'             => true,
        'grow_light_on'       => false,
        'grow_light_auto'     => true,
        'light_on_hour'       => 6,
        'light_off_hour'      => 20,
        'nutrient_doser_auto' => true,
        'ph_adjuster_auto'    => true,
    ];
    $pumpOn       = ! empty($ctrl['pump_on']);
    $growLightOn  = ! empty($ctrl['grow_light_on']);
    $lightAuto    = ! array_key_exists('grow_light_auto', $ctrl) || ! empty($ctrl['grow_light_auto']);
    $lightOnHour  = isset($ctrl['light_on_hour']) ? (int) $ctrl['light_on_hour'] : 6;
    $lightOffHour = isset($ctrl['light_off_hour']) ? (int) $ctrl['light_off_hour'] : 20;
    $doserAuto    = ! empty($ctrl['nutrient_doser_auto']);
    $phAuto       = ! empty($ctrl['ph_adjuster_auto']);

    $photo = $photoperiod ?? [
        'cycle_note'  => '14 jam terang • 10 jam istirahat gelap',
        'status_text' => $lightAuto
            ? ($growLightOn
                ? sprintf('Menyala Terjadwal (%02d:00–%02d:00)', $lightOnHour, $lightOffHour)
                : sprintf('Istirahat Gelap (Nyala %02d:00)', $lightOnHour))
            : 'Mode Manual (Jadwal Nonaktif)',
    ];

    $etaChipText = ! empty($gr['is_harvest_ready'])
        ? 'Siap Panen!'
        : (int) ($gr['days_remaining'] ?? 31) . ' hari lagi';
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
        <!-- KOLOM KIRI / ATAS: PERALATAN KEBUN & KALENDER FASE UMUR TANAM (HST) -->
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

                <!-- 2. TAKARAN NUTRISI -->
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

                <!-- 3. PENSTABIL pH AIR -->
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

                <!-- 4. LAMPU TANAM (AUTO / MANUAL + JADWAL MULAI NYALA & ISTIRAHAT DI PALING BAWAH) -->
                <div class="list-group-item light-schedule-item">
                    <div class="d-flex align-items-center justify-content-between gap-2 w-100 control-row-tap"
                        onclick="handleAutomationRowTap(event, 'grow_light_auto')">
                        <div class="control-item-body">
                            <span class="control-item-icon <?= $lightAuto ? 'is-active' : '' ?>" id="iconGrowLights">
                                <i class="bi bi-brightness-high"></i>
                            </span>
                            <div class="min-w-0">
                                <div class="control-item-title">Lampu Tanam</div>
                                <small class="<?= ($lightAuto && $growLightOn) ? 'text-success' : 'text-muted' ?> fw-semibold d-block text-truncate"
                                    id="statusGrowLights" style="font-size: 0.72rem;">
                                    <?= esc($photo['status_text']) ?>
                                </small>
                            </div>
                        </div>
                        <div class="control-item-action">
                            <button type="button" class="btn-auto-mode <?= $lightAuto ? 'active' : '' ?>"
                                id="btnAutoLight"
                                onclick="toggleAutoModeButton(event, 'grow_light_auto')">
                                <i class="bi bi-magic me-1"></i><span><?= $lightAuto ? 'AUTO' : 'MANUAL' ?></span>
                            </button>
                        </div>
                    </div>

                    <div class="light-hours-wrap <?= $lightAuto ? '' : 'is-manual-dim' ?>" id="lightHoursWrap">
                        <div class="light-hours-grid">
                            <div class="light-hour-box">
                                <label for="selectLightOnHour" class="light-hour-label">Mulai Menyala</label>
                                <select id="selectLightOnHour" class="form-select form-select-sm light-hour-select"
                                    onchange="updateLightScheduleHours()">
                                    <?php for ($h = 0; $h < 24; $h++): ?>
                                        <option value="<?= $h ?>" <?= $lightOnHour === $h ? 'selected' : '' ?>>
                                            <?= sprintf('%02d:00 WIB', $h) ?>
                                        </option>
                                    <?php endfor; ?>
                                </select>
                            </div>
                            <div class="light-hour-box">
                                <label for="selectLightOffHour" class="light-hour-label">Mulai Istirahat Gelap</label>
                                <select id="selectLightOffHour" class="form-select form-select-sm light-hour-select"
                                    onchange="updateLightScheduleHours()">
                                    <?php for ($h = 0; $h < 24; $h++): ?>
                                        <option value="<?= $h ?>" <?= $lightOffHour === $h ? 'selected' : '' ?>>
                                            <?= sprintf('%02d:00 WIB', $h) ?>
                                        </option>
                                    <?php endfor; ?>
                                </select>
                            </div>
                        </div>
                        <small class="light-cycle-caption d-block text-truncate" id="lightCycleNote">
                            <i class="bi bi-sun-fill text-warning me-1"></i><span><?= esc($photo['cycle_note']) ?></span>
                        </small>
                    </div>
                </div>
            </div>

            <!-- FITUR 1A: OTOMASI FASE UMUR TANAM (HST) & HITUNG MUNDUR PANEN -->
            <div class="section-heading">
                <span class="text-truncate"><i class="bi bi-calendar2-heart me-1 text-success"></i>UMUR TANAM &amp; JADWAL PANEN</span>
                <span class="section-pill-badge flex-shrink-0" id="ctrlStagePillBadge"><?= esc($gr['stage_label']) ?></span>
            </div>

            <div class="card chart-card border-0 growth-stage-card">
                <div class="d-flex align-items-start justify-content-between gap-2 mb-2">
                    <div class="min-w-0">
                        <div class="growth-hst-headline" id="ctrlHstTitle">
                            Hari ke-<?= esc($gr['hst']) ?> <span class="text-muted fw-semibold" style="font-size: 0.78rem;">dari <?= esc($gr['harvest_days']) ?> hari</span>
                        </div>
                        <div class="growth-date-sub" id="ctrlHarvestDateInfo">
                            Tanam: <?= esc($gr['planted_label']) ?> &bull; Estimasi Panen: <strong><?= esc($gr['harvest_label']) ?></strong>
                        </div>
                    </div>
                    <span class="growth-eta-badge <?= ! empty($gr['is_harvest_ready']) ? 'is-ready' : '' ?> flex-shrink-0"
                        id="ctrlCountdownChip">
                        <i class="bi <?= ! empty($gr['is_harvest_ready']) ? 'bi-basket2-fill' : 'bi-hourglass-split' ?> me-1"></i>
                        <span><?= esc($etaChipText) ?></span>
                    </span>
                </div>

                <!-- Progress Bar Pertumbuhan -->
                <div class="growth-card-track mb-2">
                    <div class="growth-card-fill" id="ctrlGrowthFill" style="width: <?= esc($gr['progress_pct']) ?>%;"></div>
                </div>

                <p class="growth-stage-note mb-3" id="ctrlStageDesc">
                    <i class="bi bi-info-circle-fill text-success me-1"></i><?= esc($gr['stage_desc']) ?>
                </p>

                <!-- Pilihan Cepat 3 Fase Pertumbuhan -->
                <div class="growth-subcaption mb-2">Sesuaikan tahap pertumbuhan tanaman saat ini:</div>
                <div class="growth-stages-grid mb-3" id="ctrlStagesGrid">
                    <?php foreach (($gr['stages'] ?? []) as $idx => $st):
                        $isStAct = ((int) ($gr['stage_index'] ?? 0) === $idx);
                        $stKey   = $st['key'] ?? 'bibit';
                        $shortLb = str_replace('Fase ', '', (string) ($st['label'] ?? 'Fase'));
                    ?>
                    <button type="button"
                        class="growth-stage-step <?= $isStAct ? 'active' : '' ?>"
                        onclick="selectGrowthStage('<?= esc($stKey) ?>')">
                        <span class="stage-step-num"><?= ($idx + 1) ?>. <?= esc($shortLb) ?></span>
                        <span class="stage-step-days">Hari <?= esc($st['day_start']) ?>–<?= esc($st['day_end']) ?></span>
                        <span class="stage-step-ppm"><?= esc($st['min_tds']) ?>–<?= esc($st['max_tds']) ?> ppm</span>
                    </button>
                    <?php endforeach; ?>
                </div>

                <!-- Baris Tanggal Mulai Tanam & Tombol Mulai Tanam Baru -->
                <div class="growth-date-actions">
                    <div class="growth-date-field">
                        <label for="inputPlantedDate" class="growth-date-label">Tanggal Mulai Tanam</label>
                        <input type="date" id="inputPlantedDate"
                            class="form-control growth-date-input"
                            value="<?= esc($gr['planted_at']) ?>"
                            max="<?= esc($gr['today_wib']) ?>"
                            onchange="updatePlantedDateInput(this.value)">
                    </div>
                    <button type="button" class="btn-reset-planting" onclick="resetPlantingToday()"
                        title="Atur ulang ke Hari ke-1 untuk bibit yang baru ditanam hari ini">
                        <i class="bi bi-calendar-plus"></i>
                        <span>Mulai Tanam Baru</span>
                    </button>
                </div>
            </div>
        </div>

        <!-- KOLOM KANAN / BAWAH: KATALOG PRESET TANAMAN TERUJI RISET & TARGET FASE AKTIF -->
        <div class="col-12 col-lg-6">
            <div class="section-heading">
                <span class="text-truncate"><i class="bi bi-patch-check-fill me-1 text-success"></i>PILIH TANAMAN KEBUN</span>
                <span class="section-pill-badge flex-shrink-0"><i class="bi bi-award-fill me-1"></i>Teruji Riset</span>
            </div>

            <div class="preset-catalog-list mb-4" id="presetCardsContainer">
                <?php foreach ($presetList as $pKey => $pItem):
                    $isAct     = ($curPresetKey === $pKey);
                    $iconCls   = $pKey === 'stroberi' ? 'bi-flower2' : ($pKey === 'pakcoy' ? 'bi-tree' : 'bi-flower3');
                    $pName     = $pItem['name'] ?? $pItem['tag'] ?? ucfirst((string) $pKey);
                    $pGuide    = $pItem['guide'] ?? 'Takaran nutrisi & pH otomatis teruji riset';
                    $pPhMin    = number_format((float) ($pItem['min_ph'] ?? 5.5), 1, '.', '');
                    $pPhMax    = number_format((float) ($pItem['max_ph'] ?? 6.5), 1, '.', '');
                    $pStages   = (! empty($pItem['stages']) && is_array($pItem['stages'])) ? array_values($pItem['stages']) : [];
                    $pTdsStart = ! empty($pStages) ? (int) $pStages[0]['min_tds'] : (int) ($pItem['min_tds'] ?? 500);
                    $pTdsPeak  = (int) ($pItem['max_tds'] ?? 800);
                    $pHarvest  = (int) ($pItem['harvest_days'] ?? 32);
                ?>
                <button type="button"
                    class="preset-choice-card <?= $isAct ? 'active' : '' ?>"
                    data-preset-key="<?= esc($pKey) ?>"
                    onclick="selectPreset('<?= esc($pKey) ?>')">
                    <span class="preset-choice-icon">
                        <i class="bi <?= esc($iconCls) ?>"></i>
                    </span>
                    <span class="preset-choice-body">
                        <span class="preset-choice-title"><?= esc($pName) ?></span>
                        <span class="preset-choice-guide"><?= esc($pGuide) ?></span>
                        <span class="preset-choice-meta">
                            Panen ±<?= esc($pHarvest) ?> hari &bull;
                            pH <?= esc($pPhMin) ?>–<?= esc($pPhMax) ?> &bull;
                            <?= esc($pTdsStart) ?>–<?= esc($pTdsPeak) ?> ppm
                        </span>
                    </span>
                    <span class="preset-choice-status <?= $isAct ? 'is-active' : '' ?>">
                        <?php if ($isAct): ?>
                            <i class="bi bi-check-circle-fill"></i>
                            <span>Dipakai</span>
                        <?php else: ?>
                            <span>Pilih</span>
                        <?php endif; ?>
                    </span>
                </button>
                <?php endforeach; ?>
            </div>

            <!-- Ringkasan Target Tanaman yang Sedang Aktif Sesuai Fase -->
            <div class="forest-summary-bar mb-3">
                <div class="d-flex align-items-center justify-content-between gap-2 mb-1">
                    <div class="fw-bold text-truncate" style="font-size: 0.88rem;" id="presetDetailTitle">
                        Target <?= esc($curPreset['name']) ?>
                    </div>
                    <span class="code-chip-dark flex-shrink-0" id="summaryStageChip"><?= esc($gr['stage_base_label']) ?></span>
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
                        <small>Nutrisi Fase Ini</small>
                        <strong id="dbCellTds"><?= esc($th['min_tds']) ?>–<?= esc($th['max_tds']) ?></strong>
                    </div>
                    <div class="threshold-db-cell">
                        <small>Suhu Air</small>
                        <strong id="dbCellTemp"><?= esc($th['min_temp']) ?>–<?= esc($th['max_temp']) ?>°C</strong>
                    </div>
                </div>
            </div>

            <!-- Catatan Ramah Rumah Tangga -->
            <div class="preset-research-note">
                <i class="bi bi-shield-check text-success fs-5 flex-shrink-0 mt-1"></i>
                <div>
                    <div class="fw-bold mb-1" style="font-size: 0.78rem; color: var(--tp-ink);">
                        Nutrisi Naik Bertahap Sesuai Usia Tanaman
                    </div>
                    <p class="mb-0" style="font-size: 0.73rem; color: var(--tp-muted); line-height: 1.5;">
                        Bibit muda diberi nutrisi lebih ringan agar akar tidak stres, lalu otomatis dinaikkan saat tanaman bertambah besar hingga siap dipanen.
                    </p>
                </div>
            </div>
        </div>
    </div>
</div>
