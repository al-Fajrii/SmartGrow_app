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
            'min_moisture' => 60,
            'max_moisture' => 80,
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
            'min_moisture' => 60,
            'max_moisture' => 78,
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
            'min_moisture' => 55,
            'max_moisture' => 75,
            'harvest_days' => 65,
            'stages'       => [
                ['key' => 'bibit', 'day_start' => 1, 'day_end' => 18, 'label' => 'Fase Bibit', 'min_tds' => 600, 'max_tds' => 900],
                ['key' => 'remaja', 'day_start' => 19, 'day_end' => 42, 'label' => 'Fase Berbunga', 'min_tds' => 900, 'max_tds' => 1200],
                ['key' => 'dewasa', 'day_start' => 43, 'day_end' => 65, 'label' => 'Fase Berbuah', 'min_tds' => 1200, 'max_tds' => 1500],
            ],
        ],
    ];
    $th = $threshold ?? [
        'min_ph'       => '5.50',
        'max_ph'       => '6.50',
        'min_tds'      => 350,
        'max_tds'      => 500,
        'min_temp'     => '18.0',
        'max_temp'     => '28.0',
        'min_moisture' => 60,
        'max_moisture' => 80,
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
        'pump_auto'           => true,
        'grow_light_on'       => false,
        'grow_light_auto'     => true,
        'light_on_hour'       => 6,
        'light_off_hour'      => 20,
        'nutrient_doser_auto' => true,
        'ph_adjuster_auto'    => true,
    ];
    $pumpOn       = ! empty($ctrl['pump_on']);
    $pumpAuto     = ! array_key_exists('pump_auto', $ctrl) || ! empty($ctrl['pump_auto']);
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

    $builtinKeys     = ['selada', 'pakcoy', 'stroberi'];
    $researchPresets = [];
    $customPresets   = [];
    foreach ($presetList as $pKey => $pItem) {
        $isBuilt = ! empty($pItem['is_builtin']) || in_array((string) $pKey, $builtinKeys, true);
        if ($isBuilt) {
            $researchPresets[$pKey] = $pItem;
        } else {
            $customPresets[$pKey] = $pItem;
        }
    }
    $isCurBuiltin = ! empty($curPreset['is_builtin']) || in_array((string) $curPresetKey, $builtinKeys, true);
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
                <!-- 1. POMPA AIR & PENYIRAMAN OTOMATIS (BERDASARKAN KELEMBABAN TANAH) -->
                <div class="list-group-item">
                    <div class="control-item-body">
                        <span class="control-item-icon <?= ($pumpOn || $pumpAuto) ? 'is-active' : '' ?>" id="iconPompaAir">
                            <i class="bi bi-water"></i>
                        </span>
                        <div class="min-w-0">
                            <div class="control-item-title">Pompa Penyiraman &amp; Air</div>
                            <small class="<?= $pumpOn ? 'text-success' : 'text-muted' ?> fw-semibold d-block text-truncate"
                                id="statusPompaAir" style="font-size: 0.72rem;">
                                <?= $pumpAuto
                                    ? ($pumpOn ? 'Menyiram Otomatis (Tanah < ' . esc($th['min_moisture'] ?? 60) . '%)' : 'Siaga Otomatis (Aktif < ' . esc($th['min_moisture'] ?? 60) . '%)')
                                    : ($pumpOn ? 'Manual: Menyala' : 'Manual: Mati') ?>
                            </small>
                        </div>
                    </div>
                    <div class="control-item-action gap-2">
                        <button type="button" class="btn-auto-mode btn-auto-compact <?= $pumpAuto ? 'active' : '' ?>"
                            id="btnAutoPump"
                            title="Aktifkan/nonaktifkan penyiraman otomatis saat tanah kering"
                            onclick="toggleAutoModeButton(event, 'pump_auto')">
                            <i class="bi bi-magic me-1"></i><span><?= $pumpAuto ? 'AUTO' : 'MANUAL' ?></span>
                        </button>
                        <div class="form-check form-switch m-0" title="Sakelar nyala/mati pompa manual">
                            <input class="form-check-input touch-switch" type="checkbox" role="switch" id="togglePompaAir"
                                <?= $pumpOn ? 'checked' : '' ?>
                                onchange="handleManualPumpSwitch(this.checked)">
                        </div>
                    </div>
                </div>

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

        <!-- KOLOM KANAN / BAWAH: PEMISAHAN REKOMENDASI RISET MENDALAM & CRUD PRESET KUSTOM -->
        <div class="col-12 col-lg-6">
            <!-- 1. KATALOG REKOMENDASI RISET MENDALAM (TERKUNCI STANDAR ILMIAH) -->
            <div class="section-heading mb-1">
                <span class="text-truncate"><i class="bi bi-patch-check-fill me-1 text-success"></i>REKOMENDASI RISET MENDALAM</span>
                <span class="section-pill-badge flex-shrink-0"><i class="bi bi-award-fill me-1"></i>Teruji Riset</span>
            </div>
            <p class="preset-section-subnote mb-2">
                Parameter pH, suhu, dan kurva nutrisi 3 fase telah dikalibrasi melalui riset agronomi hidroponik.
            </p>

            <div class="preset-catalog-list mb-3" id="researchPresetCardsContainer">
                <?php foreach ($researchPresets as $pKey => $pItem):
                    $isAct     = ($curPresetKey === $pKey);
                    $iconCls   = $pKey === 'stroberi' ? 'bi-flower2' : ($pKey === 'pakcoy' ? 'bi-tree' : 'bi-flower3');
                    $pName     = $pItem['name'] ?? $pItem['tag'] ?? ucfirst((string) $pKey);
                    $pGuide    = $pItem['guide'] ?? 'Takaran nutrisi & pH otomatis teruji riset';
                    $pPhMin    = number_format((float) ($pItem['min_ph'] ?? 5.5), 1, '.', '');
                    $pPhMax    = number_format((float) ($pItem['max_ph'] ?? 6.5), 1, '.', '');
                    $pStages   = (! empty($pItem['stages']) && is_array($pItem['stages'])) ? array_values($pItem['stages']) : [];
                    $pTdsStart = ! empty($pStages) ? (int) $pStages[0]['min_tds'] : (int) ($pItem['min_tds'] ?? 500);
                    $pTdsPeak  = (int) ($pItem['max_tds'] ?? 800);
                    $pMoistMin = (int) round((float) ($pItem['min_moisture'] ?? 60));
                    $pMoistMax = (int) round((float) ($pItem['max_moisture'] ?? 80));
                    $pHarvest  = (int) ($pItem['harvest_days'] ?? 32);
                ?>
                <button type="button"
                    class="preset-choice-card is-research-card <?= $isAct ? 'active' : '' ?>"
                    data-preset-key="<?= esc($pKey) ?>"
                    onclick="selectPreset('<?= esc($pKey) ?>')">
                    <span class="preset-choice-icon">
                        <i class="bi <?= esc($iconCls) ?>"></i>
                    </span>
                    <span class="preset-choice-body">
                        <span class="preset-title-row">
                            <span class="preset-choice-title"><?= esc($pName) ?></span>
                            <span class="preset-origin-tag is-research"><i class="bi bi-shield-fill-check"></i>Riset</span>
                        </span>
                        <span class="preset-choice-guide"><?= esc($pGuide) ?></span>
                        <span class="preset-choice-meta">
                            Panen ±<?= esc($pHarvest) ?> hari &bull;
                            pH <?= esc($pPhMin) ?>–<?= esc($pPhMax) ?> &bull;
                            <?= esc($pTdsStart) ?>–<?= esc($pTdsPeak) ?> ppm &bull;
                            Tanah <?= esc($pMoistMin) ?>–<?= esc($pMoistMax) ?>%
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

            <div class="preset-section-divider"></div>

            <!-- 2. KATALOG PRESET KUSTOM PENGGUNA (CRUD: TAMBAH, PILIH, EDIT, HAPUS) -->
            <div class="section-heading mb-1">
                <div class="d-flex align-items-center gap-2 min-w-0">
                    <span class="text-truncate"><i class="bi bi-sliders2 me-1 text-success"></i>PRESET KUSTOM SAYA</span>
                    <span class="custom-count-pill" id="customPresetCountBadge"><?= count($customPresets) ?></span>
                </div>
                <button type="button" class="btn-add-preset flex-shrink-0" onclick="openPresetModal()">
                    <i class="bi bi-plus-lg"></i>
                    <span>Tambah Preset</span>
                </button>
            </div>
            <p class="preset-section-subnote mb-2">
                Racik dan kelola sendiri target pH, nutrisi, suhu, serta usia panen untuk jenis tanaman lainnya.
            </p>

            <div class="preset-catalog-list mb-4" id="customPresetCardsContainer">
                <?php if (empty($customPresets)): ?>
                    <div class="preset-empty-card">
                        <div class="preset-empty-icon">
                            <i class="bi bi-journal-plus"></i>
                        </div>
                        <div class="preset-empty-title">Belum Ada Preset Kustom</div>
                        <p class="preset-empty-desc">
                            Tambahkan preset racikan sendiri (misal Kangkung, Bayam, Cabai, atau Melon) sesuai kebutuhan kebun Anda.
                        </p>
                        <button type="button" class="sim-btn sim-btn-outline-green btn-sm px-3" onclick="openPresetModal()">
                            <i class="bi bi-plus-circle"></i>
                            <span>Buat Preset Kustom Pertama</span>
                        </button>
                    </div>
                <?php else: ?>
                    <?php foreach ($customPresets as $pKey => $pItem):
                        $isAct     = ($curPresetKey === $pKey);
                        $pName     = $pItem['name'] ?? $pItem['tag'] ?? ucfirst((string) $pKey);
                        $pGuide    = $pItem['guide'] ?? 'Racikan nutrisi & pH kustom pengguna';
                        $pPhMin    = number_format((float) ($pItem['min_ph'] ?? 5.5), 1, '.', '');
                        $pPhMax    = number_format((float) ($pItem['max_ph'] ?? 6.5), 1, '.', '');
                        $pStages   = (! empty($pItem['stages']) && is_array($pItem['stages'])) ? array_values($pItem['stages']) : [];
                        $pTdsStart = ! empty($pStages) ? (int) $pStages[0]['min_tds'] : (int) ($pItem['min_tds'] ?? 500);
                        $pTdsPeak  = (int) ($pItem['max_tds'] ?? 800);
                        $pMoistMin = (int) round((float) ($pItem['min_moisture'] ?? 60));
                        $pMoistMax = (int) round((float) ($pItem['max_moisture'] ?? 80));
                        $pHarvest  = (int) ($pItem['harvest_days'] ?? 30);
                    ?>
                    <div class="preset-choice-card is-custom-card <?= $isAct ? 'active' : '' ?>"
                        data-preset-key="<?= esc($pKey) ?>"
                        role="button"
                        tabindex="0"
                        onclick="selectPreset('<?= esc($pKey) ?>')">
                        <span class="preset-choice-icon is-custom-icon">
                            <i class="bi bi-sliders"></i>
                        </span>
                        <span class="preset-choice-body">
                            <span class="preset-title-row">
                                <span class="preset-choice-title"><?= esc($pName) ?></span>
                                <span class="preset-origin-tag is-custom">Kustom</span>
                            </span>
                            <span class="preset-choice-guide"><?= esc($pGuide) ?></span>
                            <span class="preset-choice-meta">
                                Panen ±<?= esc($pHarvest) ?> hari &bull;
                                pH <?= esc($pPhMin) ?>–<?= esc($pPhMax) ?> &bull;
                                <?= esc($pTdsStart) ?>–<?= esc($pTdsPeak) ?> ppm &bull;
                                Tanah <?= esc($pMoistMin) ?>–<?= esc($pMoistMax) ?>%
                            </span>
                        </span>
                        <span class="preset-card-right">
                            <span class="preset-choice-status <?= $isAct ? 'is-active' : '' ?>">
                                <?php if ($isAct): ?>
                                    <i class="bi bi-check-circle-fill"></i>
                                    <span>Dipakai</span>
                                <?php else: ?>
                                    <span>Pilih</span>
                                <?php endif; ?>
                            </span>
                            <span class="preset-crud-actions">
                                <button type="button" class="btn-preset-action"
                                    title="Edit Preset <?= esc($pName) ?>"
                                    aria-label="Edit Preset"
                                    onclick="openPresetModal('<?= esc($pKey) ?>', event)">
                                    <i class="bi bi-pencil-square"></i>
                                </button>
                                <button type="button" class="btn-preset-action is-delete"
                                    title="Hapus Preset <?= esc($pName) ?>"
                                    aria-label="Hapus Preset"
                                    onclick="confirmDeletePreset('<?= esc($pKey) ?>', event)">
                                    <i class="bi bi-trash3"></i>
                                </button>
                            </span>
                        </span>
                    </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>

            <!-- Ringkasan Target Tanaman yang Sedang Aktif Sesuai Fase -->
            <div class="forest-summary-bar mb-3">
                <div class="d-flex align-items-center justify-content-between gap-2 mb-1">
                    <div class="fw-bold text-truncate" style="font-size: 0.88rem;" id="presetDetailTitle">
                        Target <?= esc($curPreset['name']) ?>
                    </div>
                    <div class="d-flex align-items-center gap-1 flex-shrink-0">
                        <span class="code-chip-dark" id="summaryOriginChip"><?= $isCurBuiltin ? 'Riset Mendalam' : 'Preset Kustom' ?></span>
                        <span class="code-chip-dark" id="summaryStageChip"><?= esc($gr['stage_base_label']) ?></span>
                    </div>
                </div>
                <p class="mb-2" style="font-size: 0.74rem; color: rgba(246, 255, 249, 0.84); line-height: 1.45;"
                    id="presetDetailDesc">
                    <?= esc($curPreset['desc']) ?>
                </p>

                <div class="threshold-db-grid threshold-db-grid-4">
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
                    <div class="threshold-db-cell">
                        <small>Kelembaban Tanah</small>
                        <strong id="dbCellMoisture"><?= esc($th['min_moisture'] ?? 60) ?>–<?= esc($th['max_moisture'] ?? 80) ?>%</strong>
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
                        Baik preset rekomendasi riset maupun preset kustom Anda otomatis menyesuaikan nutrisi ringan saat bibit dan meningkat bertahap hingga siap dipanen.
                    </p>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- MODAL CRUD TAMBAH / EDIT PRESET KUSTOM -->
<div class="modal fade" id="presetCrudModal" tabindex="-1" aria-labelledby="presetModalTitle" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content preset-modal-content">
            <div class="modal-header preset-modal-header">
                <div class="d-flex align-items-center gap-2 min-w-0">
                    <span class="preset-modal-icon">
                        <i class="bi bi-sliders2"></i>
                    </span>
                    <div class="min-w-0">
                        <h5 class="modal-title fw-bold text-truncate mb-0" id="presetModalTitle" style="font-size: 0.96rem;">
                            Tambah Preset Kustom
                        </h5>
                        <small class="text-muted d-block" style="font-size: 0.7rem;" id="presetModalSubtitle">
                            Simpan racikan target tanaman Anda ke Cloud
                        </small>
                    </div>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
            </div>

            <form id="presetCrudForm" onsubmit="submitCustomPresetForm(event)">
                <div class="modal-body pt-3 pb-2">
                    <input type="hidden" id="inputPresetEditingKey" value="">

                    <div class="alert alert-danger py-2 px-3 mb-3 d-none" id="presetModalError"
                        style="font-size: 0.74rem; border-radius: 12px;"></div>

                    <div class="row g-2 mb-2">
                        <div class="col-8">
                            <label for="inputPresetName" class="preset-form-label">Nama Tanaman <span class="text-danger">*</span></label>
                            <input type="text" id="inputPresetName" class="form-control custom-th-input"
                                placeholder="Misal: Kangkung / Melon" maxlength="60" required>
                        </div>
                        <div class="col-4">
                            <label for="inputPresetHarvestDays" class="preset-form-label">Panen (Hari)</label>
                            <input type="number" id="inputPresetHarvestDays" class="form-control custom-th-input"
                                min="7" max="365" step="1" inputmode="numeric" value="30" required>
                        </div>
                    </div>

                    <div class="mb-3">
                        <label for="inputPresetGuide" class="preset-form-label">Catatan / Panduan Singkat (Opsional)</label>
                        <input type="text" id="inputPresetGuide" class="form-control custom-th-input"
                            placeholder="Misal: Daun renyah & tahan suhu hangat" maxlength="140">
                    </div>

                    <div class="preset-form-group-title mb-2">
                        <i class="bi bi-droplet-half text-success me-1"></i>Ambang Batas Ideal Tanaman
                    </div>

                    <div class="custom-threshold-grid mb-2">
                        <div>
                            <label for="inputPresetMinPh" class="preset-form-label">pH Minimum</label>
                            <input type="number" id="inputPresetMinPh" class="form-control custom-th-input"
                                step="0.1" min="0" max="14" inputmode="decimal" value="5.5" required>
                        </div>
                        <div>
                            <label for="inputPresetMaxPh" class="preset-form-label">pH Maksimum</label>
                            <input type="number" id="inputPresetMaxPh" class="form-control custom-th-input"
                                step="0.1" min="0" max="14" inputmode="decimal" value="6.5" required>
                        </div>
                        <div>
                            <label for="inputPresetMinTds" class="preset-form-label">Nutrisi Min (ppm)</label>
                            <input type="number" id="inputPresetMinTds" class="form-control custom-th-input"
                                step="10" min="50" max="5000" inputmode="numeric" value="600" required>
                        </div>
                        <div>
                            <label for="inputPresetMaxTds" class="preset-form-label">Nutrisi Maks (ppm)</label>
                            <input type="number" id="inputPresetMaxTds" class="form-control custom-th-input"
                                step="10" min="50" max="5000" inputmode="numeric" value="900" required>
                        </div>
                        <div>
                            <label for="inputPresetMinTemp" class="preset-form-label">Suhu Min (°C)</label>
                            <input type="number" id="inputPresetMinTemp" class="form-control custom-th-input"
                                step="0.5" min="5" max="50" inputmode="decimal" value="18.0" required>
                        </div>
                        <div>
                            <label for="inputPresetMaxTemp" class="preset-form-label">Suhu Maks (°C)</label>
                            <input type="number" id="inputPresetMaxTemp" class="form-control custom-th-input"
                                step="0.5" min="5" max="50" inputmode="decimal" value="28.0" required>
                        </div>
                        <div>
                            <label for="inputPresetMinMoisture" class="preset-form-label">Kelembaban Tanah Min (%)</label>
                            <input type="number" id="inputPresetMinMoisture" class="form-control custom-th-input"
                                step="1" min="0" max="100" inputmode="numeric" value="60" required>
                        </div>
                        <div>
                            <label for="inputPresetMaxMoisture" class="preset-form-label">Kelembaban Tanah Maks (%)</label>
                            <input type="number" id="inputPresetMaxMoisture" class="form-control custom-th-input"
                                step="1" min="0" max="100" inputmode="numeric" value="80" required>
                        </div>
                    </div>

                    <small class="text-muted d-block mb-3" style="font-size: 0.68rem; line-height: 1.4;">
                        <i class="bi bi-magic text-success me-1"></i>Kurva 3 fase pertumbuhan (Bibit &rarr; Remaja &rarr; Dewasa) dibentuk otomatis menuju target nutrisi di atas.
                    </small>

                    <label class="preset-apply-switch-box" for="inputPresetApplyNow">
                        <span class="min-w-0">
                            <span class="d-block fw-bold" style="font-size: 0.77rem; color: var(--tp-ink);">Terapkan langsung ke kebun</span>
                            <small class="text-muted d-block" style="font-size: 0.67rem;">Jadikan sebagai preset tanaman aktif saat ini</small>
                        </span>
                        <span class="form-check form-switch m-0">
                            <input class="form-check-input touch-switch" type="checkbox" role="switch" id="inputPresetApplyNow" checked>
                        </span>
                    </label>
                </div>

                <div class="modal-footer preset-modal-footer">
                    <button type="button" class="sim-btn sim-btn-outline-green flex-grow-1" data-bs-dismiss="modal">
                        Batal
                    </button>
                    <button type="submit" class="sim-btn sim-btn-primary flex-grow-1" id="btnSavePresetSubmit">
                        <i class="bi bi-check2-circle"></i>
                        <span>Simpan Preset</span>
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- MODAL KONFIRMASI HAPUS PRESET KUSTOM -->
<div class="modal fade" id="deletePresetModal" tabindex="-1" aria-labelledby="deletePresetModalTitle" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-sm">
        <div class="modal-content preset-modal-content">
            <div class="modal-body text-center p-4">
                <div class="delete-preset-icon mx-auto mb-3">
                    <i class="bi bi-trash3-fill"></i>
                </div>
                <h6 class="fw-bold mb-1" id="deletePresetModalTitle">Hapus Preset Kustom?</h6>
                <p class="text-muted mb-3" style="font-size: 0.75rem; line-height: 1.45;" id="deletePresetModalDesc">
                    Preset ini akan dihapus dari daftar racikan kustom Anda.
                </p>
                <div class="d-flex gap-2">
                    <button type="button" class="sim-btn sim-btn-outline-green flex-grow-1" data-bs-dismiss="modal">
                        Batal
                    </button>
                    <button type="button" class="sim-btn sim-btn-danger-solid flex-grow-1" id="btnConfirmDeletePreset"
                        onclick="executeDeletePreset()">
                        <i class="bi bi-trash3"></i>
                        <span>Hapus</span>
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>
