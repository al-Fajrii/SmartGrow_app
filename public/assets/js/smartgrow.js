/**
 * SMARTGROW v2.5 — Script Modular Ramah Rumah Tangga (Web, PWA & Mobile APK)
 * Mendukung Otomasi Fase Umur Tanam (HST) & Hitung Mundur Panen, Preset Teruji Riset,
 * grafik riwayat 24 Jam & 1 Bulan, serta sakelar otomasi instan dengan fallback Cloud Supabase.
 */

const BUILTIN_PRESETS = {
    selada: {
        key: 'selada',
        tag: 'Selada',
        name: 'Selada Hidroponik',
        guide: 'Estimasi panen 30–35 hari • Nutrisi bertahap & suhu sejuk',
        min_ph: 5.50,
        max_ph: 6.50,
        min_tds: 500,
        max_tds: 800,
        min_temp: 18.00,
        max_temp: 28.00,
        min_moisture: 60,
        max_moisture: 80,
        harvest_days: 32,
        is_builtin: true,
        desc: 'Takaran nutrisi, keasaman pH, dan suhu air dijaga otomatis sesuai fase umur Selada.',
        stages: [
            { key: 'bibit', day_start: 1, day_end: 10, label: 'Fase Bibit', short_desc: 'Nutrisi lembut agar akar baru cepat beradaptasi', min_tds: 350, max_tds: 500 },
            { key: 'remaja', day_start: 11, day_end: 21, label: 'Fase Remaja', short_desc: 'Pertumbuhan helai daun hijau mulai pesat', min_tds: 500, max_tds: 650 },
            { key: 'dewasa', day_start: 22, day_end: 32, label: 'Fase Dewasa', short_desc: 'Pemadatan daun renyah menjelang panen', min_tds: 650, max_tds: 800 }
        ]
    },
    pakcoy: {
        key: 'pakcoy',
        tag: 'Pakcoy',
        name: 'Pakcoy Hidroponik',
        guide: 'Estimasi panen 25–30 hari • Pertumbuhan daun cepat & renyah',
        min_ph: 6.00,
        max_ph: 6.80,
        min_tds: 1000,
        max_tds: 1400,
        min_temp: 18.00,
        max_temp: 28.00,
        min_moisture: 60,
        max_moisture: 78,
        harvest_days: 28,
        is_builtin: true,
        desc: 'Takaran nutrisi, keasaman pH, dan suhu air dijaga otomatis sesuai fase umur Pakcoy.',
        stages: [
            { key: 'bibit', day_start: 1, day_end: 8, label: 'Fase Bibit', short_desc: 'Nutrisi awal agar akar bibit muda tidak stres', min_tds: 500, max_tds: 750 },
            { key: 'remaja', day_start: 9, day_end: 18, label: 'Fase Remaja', short_desc: 'Pembentukan batang & daun hijau segar', min_tds: 800, max_tds: 1100 },
            { key: 'dewasa', day_start: 19, day_end: 28, label: 'Fase Dewasa', short_desc: 'Penebalan bonggol renyah siap dipanen', min_tds: 1050, max_tds: 1400 }
        ]
    },
    stroberi: {
        key: 'stroberi',
        tag: 'Stroberi',
        name: 'Stroberi Hidroponik',
        guide: 'Estimasi panen 60–75 hari • Nutrisi bertahap hingga berbuah',
        min_ph: 5.50,
        max_ph: 6.20,
        min_tds: 1200,
        max_tds: 1500,
        min_temp: 16.00,
        max_temp: 25.00,
        min_moisture: 55,
        max_moisture: 75,
        harvest_days: 65,
        is_builtin: true,
        desc: 'Takaran nutrisi, keasaman pH, dan suhu air dijaga otomatis sesuai fase umur Stroberi.',
        stages: [
            { key: 'bibit', day_start: 1, day_end: 18, label: 'Fase Bibit', short_desc: 'Penguatan akar & tunas daun awal', min_tds: 600, max_tds: 900 },
            { key: 'remaja', day_start: 19, day_end: 42, label: 'Fase Berbunga', short_desc: 'Pertumbuhan tajuk rimbun & muncul bunga', min_tds: 900, max_tds: 1200 },
            { key: 'dewasa', day_start: 43, day_end: 65, label: 'Fase Berbuah', short_desc: 'Pembesaran & pemanisan buah stroberi', min_tds: 1200, max_tds: 1500 }
        ]
    }
};

let dynamicPresets = { ...BUILTIN_PRESETS };
let currentActivePresetKey = 'selada';
let currentPlantedAt = null;
let currentGrowthStageAuto = true;
let lastAutoSyncedStageSig = '';
let latestActiveThreshold = {
    min_ph: 5.50,
    max_ph: 6.50,
    min_tds: 350,
    max_tds: 500,
    min_temp: 18.0,
    max_temp: 28.0,
    min_moisture: 60,
    max_moisture: 80
};

const CACHE_STORAGE_KEY = 'smartgrow_telemetry_cache_v3';
const OFFLINE_FAILURE_THRESHOLD = 3;

let pollTimeoutId = null;
let isPollingInFlight = false;
let consecutiveFailures = 0;
let currentPollIntervalMs = 5000;
let telemetryChart = null;
let currentChartMode = 'env';   // 'env' (pH & Suhu) | 'tds' (Nutrisi)
let currentTimeRange = '24h';   // '24h' (24 Jam)    | '30d' (1 Bulan)
let latestChartLogs = [];
let latestDailyLogs = [];
let latestRecentLogs = [];
let hasRenderedRealData = false;

const INDO_SHORT_MONTHS = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];

function formatShortIndoDate(dateStr) {
    if (!dateStr) return '-';
    const parts = String(dateStr).slice(0, 10).split('-');
    if (parts.length !== 3) return String(dateStr);
    const monthIdx = parseInt(parts[1], 10) - 1;
    const monthName = INDO_SHORT_MONTHS[monthIdx] || parts[1];
    return `${parts[2]} ${monthName}`;
}

const controlMutationLocks = {};
let activeControlAbortController = null;
let lastAutoSyncedLightSig = '';

let latestControlsState = {
    pump_on: true,
    pump_auto: true,
    grow_light_on: false,
    grow_light_auto: true,
    light_on_hour: 6,
    light_off_hour: 20,
    nutrient_doser_auto: true,
    ph_adjuster_auto: true,
    alert_extreme_enabled: true,
    auto_cutoff_pump: true,
    poll_interval_ms: 5000,
    tank_flush_interval_days: 14,
    last_tank_flush_at: null
};

function getConfig() {
    return window.SMARTGROW_CONFIG || {
        mode: 'hybrid',
        deviceId: 'SG-LITE-001',
        telemetryUrl: '/api/telemetry',
        presetUrl: '/api/preset',
        presetSaveUrl: '/api/preset/save',
        presetDeleteUrl: '/api/preset/delete',
        plantingUrl: '/api/planting',
        controlUrl: '/api/control',
        swUrl: '/sw.js',
        supabaseUrl: '',
        supabaseKey: '',
        deviceToken: ''
    };
}

function getTodayWibDateStr() {
    const parts = new Intl.DateTimeFormat('sv-SE', {
        timeZone: 'Asia/Jakarta',
        year: 'numeric',
        month: '2-digit',
        day: '2-digit'
    }).formatToParts(new Date());
    const map = {};
    parts.forEach(p => { map[p.type] = p.value; });
    return `${map.year}-${map.month}-${map.day}`;
}

function getCurrentWibHour() {
    const parts = new Intl.DateTimeFormat('sv-SE', {
        timeZone: 'Asia/Jakarta',
        hour: '2-digit',
        hour12: false
    }).formatToParts(new Date());
    const hrPart = parts.find(p => p.type === 'hour');
    return hrPart ? (parseInt(hrPart.value, 10) % 24) : new Date().getHours();
}

function evaluatePhotoperiodJs(lightAuto, onHourRaw, offHourRaw, manualLightOn) {
    const curHour = getCurrentWibHour();
    const onH = Math.max(0, Math.min(23, parseInt(onHourRaw ?? 6, 10) || 0));
    const offH = Math.max(0, Math.min(23, parseInt(offHourRaw ?? 20, 10) || 0));

    let scheduledOn = true;
    let lightHours = 24;
    if (onH !== offH) {
        if (onH < offH) {
            scheduledOn = curHour >= onH && curHour < offH;
            lightHours = offH - onH;
        } else {
            scheduledOn = curHour >= onH || curHour < offH;
            lightHours = (24 - onH) + offH;
        }
    }

    const darkHours = Math.max(0, 24 - lightHours);
    const effectiveOn = Boolean(lightAuto) ? scheduledOn : false;
    const onStr = String(onH).padStart(2, '0') + ':00';
    const offStr = String(offH).padStart(2, '0') + ':00';

    const statusText = lightAuto
        ? (effectiveOn ? `Menyala Terjadwal (${onStr}–${offStr})` : `Istirahat Gelap (Nyala ${onStr})`)
        : 'Mode Manual (Jadwal Nonaktif)';

    return {
        grow_light_auto: Boolean(lightAuto),
        light_on_hour: onH,
        light_off_hour: offH,
        current_hour_wib: curHour,
        duration_light_hours: lightHours,
        duration_dark_hours: darkHours,
        schedule_label: `${onStr}–${offStr} WIB`,
        cycle_note: `${lightHours} jam terang • ${darkHours} jam istirahat gelap`,
        effective_light_on: effectiveOn,
        status_text: statusText
    };
}

function evaluateTankFlushJs(lastFlushRaw, intervalDaysRaw = 14) {
    const todayWib = getTodayWibDateStr();
    const todayMs = parseYmdUtcMs(todayWib);
    const parsedInt = parseInt(intervalDaysRaw || 14, 10);
    const interval = [10, 14, 21, 30].includes(parsedInt) ? parsedInt : 14;

    let flushYmd = todayWib;
    const candMs = parseYmdUtcMs(lastFlushRaw);
    if (candMs !== null) {
        flushYmd = candMs > todayMs ? todayWib : String(lastFlushRaw).slice(0, 10);
    }

    const flushMs = parseYmdUtcMs(flushYmd);
    const daysSince = Math.max(0, Math.round((todayMs - flushMs) / 86400000));
    const daysRemaining = Math.max(0, interval - daysSince);
    const isDue = daysSince >= interval;
    const isSoon = !isDue && daysRemaining <= 2;
    const freshnessPct = Math.max(0, Math.min(100, Math.round(((interval - Math.min(interval, daysSince)) / interval) * 100)));
    const nextFlushDate = addDaysToYmd(flushYmd, interval);

    let tone = 'success';
    let badgeLabel = 'Air Masih Segar';
    let heroText = `Kuras Tandon: ${daysRemaining} hari lagi`;
    let noteText = 'Kualitas larutan nutrisi masih seimbang. Ganti air tandon secara rutin agar akar selalu menyerap nutrisi secara maksimal.';

    if (isDue) {
        tone = 'danger';
        badgeLabel = 'Waktunya Kuras!';
        heroText = 'Waktunya Ganti Air Tandon!';
        noteText = `Air tandon sudah dipakai ${daysSince} hari. Yuk kuras & ganti air nutrisi baru agar sayur tetap segar dan tidak menguning.`;
    } else if (isSoon) {
        tone = 'warning';
        badgeLabel = 'Segera Kuras';
        heroText = `Kuras Tandon: ${daysRemaining} hari lagi`;
        noteText = `Jadwal ganti air tandon sebentar lagi (${daysRemaining} hari lagi) untuk mencegah penumpukan sisa garam nutrisi.`;
    }

    return {
        last_flush_at: flushYmd,
        today_wib: todayWib,
        last_flush_label: formatFullIndoDate(flushYmd),
        next_flush_date: nextFlushDate,
        next_flush_label: formatFullIndoDate(nextFlushDate),
        interval_days: interval,
        days_since: daysSince,
        days_remaining: daysRemaining,
        freshness_pct: freshnessPct,
        is_due: isDue,
        is_soon: isSoon,
        tone,
        badge_label: badgeLabel,
        hero_text: heroText,
        note_text: noteText
    };
}

function renderTankFlushUI(tf) {
    if (!tf) return;

    const warn = Boolean(tf.is_due || tf.is_soon);
    const tone = tf.tone || 'success';

    const heroChip = document.getElementById('heroFlushChip');
    const heroIcon = document.getElementById('heroFlushIcon');
    const heroText = document.getElementById('heroFlushText');
    if (heroChip && heroIcon && heroText) {
        heroChip.className = `hero-chip hero-chip-btn ${warn ? 'is-warn' : 'is-neutral'}`;
        heroIcon.className = `bi ${warn ? 'bi-exclamation-circle-fill' : 'bi-droplet-half'}`;
        heroText.textContent = tf.hero_text || `Kuras Tandon: ${tf.days_remaining} hari lagi`;
    }

    const badgePill = document.getElementById('flushBadgePill');
    if (badgePill) {
        badgePill.className = `section-pill-badge tone-pill-${tone} flex-shrink-0`;
        badgePill.textContent = tf.badge_label || 'Air Masih Segar';
    }

    const headlineEl = document.getElementById('flushHeadlineText');
    if (headlineEl) {
        headlineEl.innerHTML = `Pemakaian Hari ke-${escapeHtml(tf.days_since)} <span class="text-muted fw-semibold" style="font-size: 0.78rem;">dari ${escapeHtml(tf.interval_days)} hari</span>`;
    }

    const datesSubEl = document.getElementById('flushDatesSub');
    if (datesSubEl) {
        datesSubEl.innerHTML = `Terakhir kuras: ${escapeHtml(tf.last_flush_label)} &bull; Jadwal kuras: <strong>${escapeHtml(tf.next_flush_label)}</strong>`;
    }

    const etaBadge = document.getElementById('flushCountdownBadge');
    if (etaBadge) {
        const iconCls = tf.is_due ? 'bi-exclamation-circle-fill' : 'bi-droplet-half';
        const etaTxt = tf.is_due ? 'Waktunya Kuras!' : `${tf.days_remaining} hari lagi`;
        etaBadge.className = `flush-eta-badge tone-flush-${tone} flex-shrink-0`;
        etaBadge.innerHTML = `<i class="bi ${iconCls} me-1"></i><span>${escapeHtml(etaTxt)}</span>`;
    }

    const barEl = document.getElementById('flushFreshnessBar');
    if (barEl) {
        barEl.className = `flush-freshness-fill tone-bar-${tone}`;
        barEl.style.width = `${Math.max(5, parseInt(tf.freshness_pct || 0, 10))}%`;
    }

    const noteEl = document.getElementById('flushNoteText');
    if (noteEl) {
        noteEl.innerHTML = `<i class="bi bi-info-circle-fill text-success me-1"></i>${escapeHtml(tf.note_text || '')}`;
    }

    const selInt = document.getElementById('selectFlushInterval');
    if (selInt && Number(selInt.value) !== Number(tf.interval_days)) {
        selInt.value = String(tf.interval_days);
    }

    const dateIn = document.getElementById('inputLastFlushDate');
    if (dateIn && document.activeElement !== dateIn) {
        dateIn.value = tf.last_flush_at;
        if (tf.today_wib) dateIn.max = tf.today_wib;
    }
}

function formatFullIndoDate(dateStr) {
    if (!dateStr) return '-';
    const parts = String(dateStr).slice(0, 10).split('-');
    if (parts.length !== 3) return String(dateStr);
    const monthIdx = parseInt(parts[1], 10) - 1;
    const monthName = INDO_SHORT_MONTHS[monthIdx] || parts[1];
    return `${parts[2]} ${monthName} ${parts[0]}`;
}

function parseYmdUtcMs(ymd) {
    const m = /^(\d{4})-(\d{2})-(\d{2})$/.exec(String(ymd || '').slice(0, 10));
    if (!m) return null;
    return Date.UTC(parseInt(m[1], 10), parseInt(m[2], 10) - 1, parseInt(m[3], 10));
}

function addDaysToYmd(ymd, deltaDays) {
    const baseMs = parseYmdUtcMs(ymd);
    if (baseMs === null) return getTodayWibDateStr();
    const d = new Date(baseMs + deltaDays * 86400000);
    const yyyy = d.getUTCFullYear();
    const mm = String(d.getUTCMonth() + 1).padStart(2, '0');
    const dd = String(d.getUTCDate()).padStart(2, '0');
    return `${yyyy}-${mm}-${dd}`;
}

function buildDefaultStagesJs(harvestDays, minTds, maxTds) {
    const days = Math.max(14, parseInt(harvestDays || 32, 10));
    const d1 = Math.max(3, Math.round(days * 0.30));
    const d2 = Math.max(d1 + 3, Math.round(days * 0.65));
    const s1Min = Math.max(250, Math.round((minTds * 0.65) / 10) * 10);
    const s1Max = Math.max(s1Min + 100, Math.round((maxTds * 0.65) / 10) * 10);
    const s2Min = Math.max(s1Min + 50, Math.round((minTds * 0.85) / 10) * 10);
    const s2Max = Math.max(s2Min + 100, Math.round((maxTds * 0.85) / 10) * 10);

    return [
        { key: 'bibit', day_start: 1, day_end: d1, label: 'Fase Bibit', short_desc: 'Nutrisi lembut untuk adaptasi akar muda', min_tds: s1Min, max_tds: s1Max },
        { key: 'remaja', day_start: d1 + 1, day_end: d2, label: 'Fase Remaja', short_desc: 'Pertumbuhan daun dan batang mulai aktif', min_tds: s2Min, max_tds: s2Max },
        { key: 'dewasa', day_start: d2 + 1, day_end: days, label: 'Fase Dewasa', short_desc: 'Pematangan optimal menjelang waktu panen', min_tds: minTds, max_tds: maxTds }
    ];
}

function evaluateGrowthStateJs(preset, plantedAtRaw, stageAuto = true) {
    const todayWib = getTodayWibDateStr();
    const todayMs = parseYmdUtcMs(todayWib);

    let plantedYmd = todayWib;
    const candidateMs = parseYmdUtcMs(plantedAtRaw);
    if (candidateMs !== null) {
        plantedYmd = candidateMs > todayMs ? todayWib : String(plantedAtRaw).slice(0, 10);
    }

    const plantedMs = parseYmdUtcMs(plantedYmd);
    const diffDays = Math.max(0, Math.round((todayMs - plantedMs) / 86400000));
    const hst = Math.max(1, diffDays + 1);
    const harvestDays = Math.max(7, parseInt(preset.harvest_days || 32, 10));
    const daysRemaining = Math.max(0, harvestDays - hst);
    const isHarvestReady = hst >= harvestDays;
    const progressPct = Math.min(100, Math.max(4, Math.round((hst / harvestDays) * 100)));
    const harvestDate = addDaysToYmd(plantedYmd, Math.max(0, harvestDays - 1));

    const stages = Array.isArray(preset.stages) && preset.stages.length >= 3
        ? preset.stages
        : buildDefaultStagesJs(harvestDays, preset.min_tds || 500, preset.max_tds || 800);

    let stageIndex = 2;
    if (hst <= Number(stages[0].day_end || 10)) {
        stageIndex = 0;
    } else if (hst <= Number(stages[1].day_end || 20)) {
        stageIndex = 1;
    }

    const activeStage = stages[stageIndex] || stages[stages.length - 1];
    const targetMin = stageAuto ? parseInt(activeStage.min_tds, 10) : parseInt(preset.min_tds || 500, 10);
    const targetMax = stageAuto ? parseInt(activeStage.max_tds, 10) : parseInt(preset.max_tds || 800, 10);

    return {
        planted_at: plantedYmd,
        today_wib: todayWib,
        planted_label: formatFullIndoDate(plantedYmd),
        harvest_date: harvestDate,
        harvest_label: formatFullIndoDate(harvestDate),
        hst,
        harvest_days: harvestDays,
        days_remaining: daysRemaining,
        is_harvest_ready: isHarvestReady,
        progress_pct: progressPct,
        growth_stage_auto: Boolean(stageAuto),
        stage_index: stageIndex,
        stage_key: activeStage.key || 'bibit',
        stage_base_label: activeStage.label || 'Fase Bibit',
        stage_label: isHarvestReady ? 'Siap Dipanen!' : (activeStage.label || 'Fase Bibit'),
        stage_desc: isHarvestReady
            ? 'Tanaman sudah mencapai usia panen optimal dan siap dipetik segar.'
            : (activeStage.short_desc || ''),
        target_min_tds: targetMin,
        target_max_tds: targetMax,
        stages
    };
}

function resolvePlantedDateForStageJs(preset, stageKey) {
    const todayWib = getTodayWibDateStr();
    const stages = Array.isArray(preset.stages) && preset.stages.length >= 3
        ? preset.stages
        : buildDefaultStagesJs(preset.harvest_days || 32, preset.min_tds || 500, preset.max_tds || 800);

    const found = stages.find(s => s.key === stageKey);
    const dayStart = found ? Math.max(1, parseInt(found.day_start || 1, 10)) : 1;
    return dayStart <= 1 ? todayWib : addDaysToYmd(todayWib, -(dayStart - 1));
}

function escapeHtml(str) {
    return String(str ?? '')
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;')
        .replace(/'/g, '&#39;');
}

function toBoolJs(val, defaultVal = false) {
    if (typeof val === 'boolean') return val;
    if (val === null || val === undefined) return defaultVal;
    if (typeof val === 'number') return val === 1;
    const s = String(val).trim().toLowerCase();
    if (['1', 'true', 't', 'yes', 'on'].includes(s)) return true;
    if (['0', 'false', 'f', 'no', 'off'].includes(s)) return false;
    return defaultVal;
}

function normalizePresetItem(raw) {
    if (!raw || typeof raw !== 'object') return null;
    const key = String(raw.preset_key || raw.key || '').trim().toLowerCase();
    if (!key || key === 'custom') return null;
    if (toBoolJs(raw.is_deleted, false)) return null;

    const isBuiltin = ['selada', 'stroberi', 'pakcoy'].includes(key) || toBoolJs(raw.is_builtin, false);
    const fallback = isBuiltin ? (BUILTIN_PRESETS[key] || null) : null;
    const name = String(raw.name || raw.tag || (fallback ? fallback.name : key)).trim();
    const tag = String(raw.tag || name).trim();
    const minPh = Number(raw.min_ph ?? (fallback ? fallback.min_ph : 5.50));
    const maxPh = Number(raw.max_ph ?? (fallback ? fallback.max_ph : 6.50));
    const minTds = parseInt(raw.min_tds ?? (fallback ? fallback.min_tds : 500), 10);
    const maxTds = parseInt(raw.max_tds ?? (fallback ? fallback.max_tds : 800), 10);
    const minTemp = Number(raw.min_temp ?? (fallback ? fallback.min_temp : 18.0));
    const maxTemp = Number(raw.max_temp ?? (fallback ? fallback.max_temp : 28.0));
    const minMoisture = Number(raw.min_moisture ?? (fallback ? fallback.min_moisture : 60));
    const maxMoisture = Number(raw.max_moisture ?? (fallback ? fallback.max_moisture : 80));
    const harvestDays = Math.max(7, parseInt(raw.harvest_days ?? (fallback ? fallback.harvest_days : 30), 10));

    let rawStages = raw.stages || raw.stages_json || null;
    if (typeof rawStages === 'string' && rawStages.trim() !== '') {
        try { rawStages = JSON.parse(rawStages); } catch (e) { rawStages = null; }
    }
    const stages = Array.isArray(rawStages) && rawStages.length >= 3
        ? rawStages
        : (fallback ? fallback.stages : buildDefaultStagesJs(harvestDays, minTds, maxTds));

    const guide = String(raw.guide || '').trim()
        || (isBuiltin
            ? `Estimasi panen ±${harvestDays} hari • pH ${minPh.toFixed(1)}–${maxPh.toFixed(1)}`
            : `Estimasi panen ±${harvestDays} hari • Racikan kustom pengguna`);
    const desc = String(raw.desc || raw.desc_text || '').trim()
        || (isBuiltin
            ? `Takaran nutrisi, keasaman pH ${minPh.toFixed(2)}–${maxPh.toFixed(2)}, suhu ${minTemp.toFixed(1)}–${maxTemp.toFixed(1)}°C, dan kelembaban tanah ${Math.round(minMoisture)}–${Math.round(maxMoisture)}% dijaga otomatis.`
            : `Racikan kustom ${name}: pH ${minPh.toFixed(1)}–${maxPh.toFixed(1)}, nutrisi puncak ${minTds}–${maxTds} ppm, suhu ${minTemp.toFixed(1)}–${maxTemp.toFixed(1)}°C, dan kelembaban tanah ${Math.round(minMoisture)}–${Math.round(maxMoisture)}%.`);

    return {
        key,
        tag,
        name,
        guide,
        min_ph: minPh,
        max_ph: maxPh,
        min_tds: minTds,
        max_tds: maxTds,
        min_temp: minTemp,
        max_temp: maxTemp,
        min_moisture: minMoisture,
        max_moisture: maxMoisture,
        harvest_days: harvestDays,
        stages,
        is_builtin: isBuiltin,
        desc
    };
}

function syncPresetsCatalog(rawPresets) {
    const nextMap = {
        selada: { ...BUILTIN_PRESETS.selada },
        pakcoy: { ...BUILTIN_PRESETS.pakcoy },
        stroberi: { ...BUILTIN_PRESETS.stroberi }
    };

    if (Array.isArray(rawPresets)) {
        rawPresets.forEach(item => {
            const norm = normalizePresetItem(item);
            if (norm) nextMap[norm.key] = norm;
        });
    } else if (rawPresets && typeof rawPresets === 'object') {
        Object.keys(rawPresets).forEach(k => {
            const norm = normalizePresetItem({ ...rawPresets[k], key: rawPresets[k]?.key || k });
            if (norm) nextMap[norm.key] = norm;
        });
    }

    dynamicPresets = nextMap;
}

function renderPresetCards(activeKey = currentActivePresetKey) {
    const researchContainer = document.getElementById('researchPresetCardsContainer') || document.getElementById('presetCardsContainer');
    const customContainer = document.getElementById('customPresetCardsContainer');
    const countBadge = document.getElementById('customPresetCountBadge');
    const originChip = document.getElementById('summaryOriginChip');

    const allKeys = Object.keys(dynamicPresets);
    const researchKeys = allKeys.filter(k => Boolean(dynamicPresets[k]?.is_builtin));
    const customKeys = allKeys.filter(k => !dynamicPresets[k]?.is_builtin);

    if (countBadge) {
        countBadge.textContent = String(customKeys.length);
    }

    if (originChip) {
        const curItem = dynamicPresets[activeKey];
        originChip.textContent = (curItem && !curItem.is_builtin) ? 'Preset Kustom' : 'Riset Mendalam';
    }

    if (researchContainer) {
        researchContainer.innerHTML = researchKeys.map(pKey => {
            const item = dynamicPresets[pKey];
            const isAct = (pKey === activeKey);
            const safeKey = escapeHtml(pKey);
            const safeName = escapeHtml(item.name || item.tag || pKey);
            const safeGuide = escapeHtml(item.guide || 'Takaran nutrisi & pH otomatis teruji riset');
            const phRange = `${Number(item.min_ph).toFixed(1)}–${Number(item.max_ph).toFixed(1)}`;
            const startTds = Array.isArray(item.stages) && item.stages.length > 0 ? item.stages[0].min_tds : item.min_tds;
            const tdsRange = `${startTds}–${item.max_tds}`;
            const moistRange = `${Math.round(item.min_moisture ?? 60)}–${Math.round(item.max_moisture ?? 80)}`;
            const harvestDays = parseInt(item.harvest_days || 32, 10);
            const iconCls = pKey === 'stroberi'
                ? 'bi-flower2'
                : (pKey === 'pakcoy' ? 'bi-tree' : 'bi-flower3');

            const statusHtml = isAct
                ? '<i class="bi bi-check-circle-fill"></i><span>Dipakai</span>'
                : '<span>Pilih</span>';

            return `
                <button type="button"
                    class="preset-choice-card is-research-card ${isAct ? 'active' : ''}"
                    data-preset-key="${safeKey}"
                    onclick="selectPreset('${safeKey}')">
                    <span class="preset-choice-icon">
                        <i class="bi ${iconCls}"></i>
                    </span>
                    <span class="preset-choice-body">
                        <span class="preset-title-row">
                            <span class="preset-choice-title">${safeName}</span>
                            <span class="preset-origin-tag is-research"><i class="bi bi-shield-fill-check"></i>Riset</span>
                        </span>
                        <span class="preset-choice-guide">${safeGuide}</span>
                        <span class="preset-choice-meta">Panen ±${harvestDays} hari &bull; pH ${phRange} &bull; ${tdsRange} ppm &bull; Tanah ${moistRange}%</span>
                    </span>
                    <span class="preset-choice-status ${isAct ? 'is-active' : ''}">
                        ${statusHtml}
                    </span>
                </button>
            `;
        }).join('');
    }

    if (customContainer) {
        if (customKeys.length === 0) {
            customContainer.innerHTML = `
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
            `;
        } else {
            customContainer.innerHTML = customKeys.map(pKey => {
                const item = dynamicPresets[pKey];
                const isAct = (pKey === activeKey);
                const safeKey = escapeHtml(pKey);
                const safeName = escapeHtml(item.name || item.tag || pKey);
                const safeGuide = escapeHtml(item.guide || 'Racikan nutrisi & pH kustom pengguna');
                const phRange = `${Number(item.min_ph).toFixed(1)}–${Number(item.max_ph).toFixed(1)}`;
                const startTds = Array.isArray(item.stages) && item.stages.length > 0 ? item.stages[0].min_tds : item.min_tds;
                const tdsRange = `${startTds}–${item.max_tds}`;
                const moistRange = `${Math.round(item.min_moisture ?? 60)}–${Math.round(item.max_moisture ?? 80)}`;
                const harvestDays = parseInt(item.harvest_days || 30, 10);

                const statusHtml = isAct
                    ? '<i class="bi bi-check-circle-fill"></i><span>Dipakai</span>'
                    : '<span>Pilih</span>';

                return `
                    <div class="preset-choice-card is-custom-card ${isAct ? 'active' : ''}"
                        data-preset-key="${safeKey}"
                        role="button"
                        tabindex="0"
                        onclick="selectPreset('${safeKey}')">
                        <span class="preset-choice-icon is-custom-icon">
                            <i class="bi bi-sliders"></i>
                        </span>
                        <span class="preset-choice-body">
                            <span class="preset-title-row">
                                <span class="preset-choice-title">${safeName}</span>
                                <span class="preset-origin-tag is-custom">Kustom</span>
                            </span>
                            <span class="preset-choice-guide">${safeGuide}</span>
                            <span class="preset-choice-meta">Panen ±${harvestDays} hari &bull; pH ${phRange} &bull; ${tdsRange} ppm &bull; Tanah ${moistRange}%</span>
                        </span>
                        <span class="preset-card-right">
                            <span class="preset-choice-status ${isAct ? 'is-active' : ''}">
                                ${statusHtml}
                            </span>
                            <span class="preset-crud-actions">
                                <button type="button" class="btn-preset-action"
                                    title="Edit Preset ${safeName}"
                                    aria-label="Edit Preset"
                                    onclick="openPresetModal('${safeKey}', event)">
                                    <i class="bi bi-pencil-square"></i>
                                </button>
                                <button type="button" class="btn-preset-action is-delete"
                                    title="Hapus Preset ${safeName}"
                                    aria-label="Hapus Preset"
                                    onclick="confirmDeletePreset('${safeKey}', event)">
                                    <i class="bi bi-trash3"></i>
                                </button>
                            </span>
                        </span>
                    </div>
                `;
            }).join('');
        }
    }
}

function renderGrowthUI(growth) {
    if (!growth) return;

    currentPlantedAt = growth.planted_at || getTodayWibDateStr();
    currentGrowthStageAuto = growth.growth_stage_auto !== false;

    const isReady = Boolean(growth.is_harvest_ready);
    const pct = Math.min(100, Math.max(4, parseInt(growth.progress_pct || 4, 10)));

    // 1. Update Strip Progres di Hero Beranda
    const heroHstEl = document.getElementById('heroHstText');
    if (heroHstEl) {
        heroHstEl.textContent = `Hari ke-${growth.hst} dari ${growth.harvest_days}`;
    }

    const heroStageEl = document.getElementById('heroStageBadge');
    if (heroStageEl) {
        heroStageEl.textContent = growth.stage_label || 'Fase Bibit';
    }

    const heroEtaEl = document.getElementById('heroHarvestCountdown');
    if (heroEtaEl) {
        heroEtaEl.textContent = isReady
            ? 'Siap Dipetik Hari Ini!'
            : `Panen ±${growth.days_remaining} hari lagi`;
        heroEtaEl.classList.toggle('is-ready', isReady);
    }

    const heroFillEl = document.getElementById('heroGrowthFill');
    if (heroFillEl) {
        heroFillEl.style.width = `${pct}%`;
    }

    // 2. Update Kartu Umur Tanam & Jadwal Panen di Halaman Kontrol Kebun
    const ctrlPillEl = document.getElementById('ctrlStagePillBadge');
    if (ctrlPillEl) {
        ctrlPillEl.textContent = growth.stage_label || 'Fase Bibit';
    }

    const ctrlHstEl = document.getElementById('ctrlHstTitle');
    if (ctrlHstEl) {
        ctrlHstEl.innerHTML = `Hari ke-${escapeHtml(growth.hst)} <span class="text-muted fw-semibold" style="font-size: 0.78rem;">dari ${escapeHtml(growth.harvest_days)} hari</span>`;
    }

    const ctrlDateInfoEl = document.getElementById('ctrlHarvestDateInfo');
    if (ctrlDateInfoEl) {
        ctrlDateInfoEl.innerHTML = `Tanam: ${escapeHtml(growth.planted_label)} &bull; Estimasi Panen: <strong>${escapeHtml(growth.harvest_label)}</strong>`;
    }

    const ctrlEtaChip = document.getElementById('ctrlCountdownChip');
    if (ctrlEtaChip) {
        const iconCls = isReady ? 'bi-basket2-fill' : 'bi-hourglass-split';
        const chipText = isReady ? 'Siap Panen!' : `${growth.days_remaining} hari lagi`;
        ctrlEtaChip.className = `growth-eta-badge ${isReady ? 'is-ready' : ''} flex-shrink-0`;
        ctrlEtaChip.innerHTML = `<i class="bi ${iconCls} me-1"></i><span>${escapeHtml(chipText)}</span>`;
    }

    const ctrlFillEl = document.getElementById('ctrlGrowthFill');
    if (ctrlFillEl) {
        ctrlFillEl.style.width = `${pct}%`;
    }

    const ctrlDescEl = document.getElementById('ctrlStageDesc');
    if (ctrlDescEl) {
        ctrlDescEl.innerHTML = `<i class="bi bi-info-circle-fill text-success me-1"></i>${escapeHtml(growth.stage_desc || '')}`;
    }

    const summaryChipEl = document.getElementById('summaryStageChip');
    if (summaryChipEl) {
        summaryChipEl.textContent = growth.stage_base_label || growth.stage_label || 'Standar Riset';
    }

    const stagesGrid = document.getElementById('ctrlStagesGrid');
    if (stagesGrid && Array.isArray(growth.stages)) {
        stagesGrid.innerHTML = growth.stages.map((st, idx) => {
            const isStAct = Number(growth.stage_index) === idx;
            const shortLb = String(st.label || 'Fase').replace(/^Fase\s+/i, '');
            const safeKey = escapeHtml(st.key || 'bibit');
            return `
                <button type="button"
                    class="growth-stage-step ${isStAct ? 'active' : ''}"
                    onclick="selectGrowthStage('${safeKey}')">
                    <span class="stage-step-num">${idx + 1}. ${escapeHtml(shortLb)}</span>
                    <span class="stage-step-days">Hari ${escapeHtml(st.day_start)}–${escapeHtml(st.day_end)}</span>
                    <span class="stage-step-ppm">${escapeHtml(st.min_tds)}–${escapeHtml(st.max_tds)} ppm</span>
                </button>
            `;
        }).join('');
    }

    const dateInput = document.getElementById('inputPlantedDate');
    if (dateInput && document.activeElement !== dateInput) {
        dateInput.value = growth.planted_at || getTodayWibDateStr();
        if (growth.today_wib) {
            dateInput.max = growth.today_wib;
        }
    }
}

function translateWaterLevel(rawLevel) {
    const wl = String(rawLevel || '').trim().toLowerCase();
    if (wl === 'safe') return 'Penuh';
    if (wl === 'low') return 'Menipis';
    if (wl === 'empty') return 'Habis';
    return rawLevel || '-';
}

function saveTelemetryCache(data) {
    if (!data || !data.has_data) return;
    try {
        localStorage.setItem(CACHE_STORAGE_KEY, JSON.stringify(data));
    } catch (e) {}
}

function loadTelemetryCache() {
    try {
        const raw = localStorage.getItem(CACHE_STORAGE_KEY);
        return raw ? JSON.parse(raw) : null;
    } catch (e) {
        return null;
    }
}

function formatWibTimestamp(isoStr) {
    if (!isoStr) return null;
    if (/^\d{4}-\d{2}-\d{2} \d{2}:\d{2}:\d{2}$/.test(isoStr)) {
        return isoStr;
    }
    const parsed = new Date(isoStr);
    if (Number.isNaN(parsed.getTime())) return String(isoStr);

    const parts = new Intl.DateTimeFormat('sv-SE', {
        timeZone: 'Asia/Jakarta',
        year: 'numeric',
        month: '2-digit',
        day: '2-digit',
        hour: '2-digit',
        minute: '2-digit',
        second: '2-digit',
        hour12: false
    }).formatToParts(parsed);

    const map = {};
    parts.forEach(p => { map[p.type] = p.value; });
    return `${map.year}-${map.month}-${map.day} ${map.hour}:${map.minute}:${map.second}`;
}

const ALLOWED_CONTROL_KEYS = [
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
    'last_tank_flush_at'
];

function buildCleanControlsPayload(deviceId) {
    const onH = Math.max(0, Math.min(23, parseInt(latestControlsState.light_on_hour ?? 6, 10) || 0));
    const offH = Math.max(0, Math.min(23, parseInt(latestControlsState.light_off_hour ?? 20, 10) || 0));
    const lightAuto = Boolean(latestControlsState.grow_light_auto);
    const photo = evaluatePhotoperiodJs(lightAuto, onH, offH, latestControlsState.grow_light_on);

    const parsedInt = parseInt(latestControlsState.tank_flush_interval_days || 14, 10);
    const flushInt = [10, 14, 21, 30].includes(parsedInt) ? parsedInt : 14;
    const flushAt = latestControlsState.last_tank_flush_at
        ? String(latestControlsState.last_tank_flush_at).slice(0, 10)
        : getTodayWibDateStr();

    return {
        device_id: deviceId || 'SG-LITE-001',
        pump_on: Boolean(latestControlsState.pump_on),
        pump_auto: latestControlsState.pump_auto !== undefined ? Boolean(latestControlsState.pump_auto) : true,
        grow_light_on: Boolean(photo.effective_light_on),
        grow_light_auto: lightAuto,
        light_on_hour: onH,
        light_off_hour: offH,
        nutrient_doser_auto: Boolean(latestControlsState.nutrient_doser_auto),
        ph_adjuster_auto: Boolean(latestControlsState.ph_adjuster_auto),
        alert_extreme_enabled: Boolean(latestControlsState.alert_extreme_enabled),
        auto_cutoff_pump: Boolean(latestControlsState.auto_cutoff_pump),
        poll_interval_ms: parseInt(latestControlsState.poll_interval_ms || 5000, 10),
        tank_flush_interval_days: flushInt,
        last_tank_flush_at: flushAt
    };
}

function hasSupabaseDirectConfig() {
    const cfg = getConfig();
    return Boolean(cfg.supabaseUrl && cfg.supabaseKey);
}

async function fetchWithTimeout(url, options = {}, timeoutMs = 10000) {
    const controller = new AbortController();
    const extSignal = options.signal || null;
    if (extSignal) {
        if (extSignal.aborted) {
            controller.abort();
        } else {
            extSignal.addEventListener('abort', () => controller.abort(), { once: true });
        }
    }
    const timer = setTimeout(() => controller.abort(), timeoutMs);
    try {
        return await fetch(url, { ...options, signal: controller.signal });
    } finally {
        clearTimeout(timer);
    }
}

async function supabaseRestFetch(pathWithQuery, method = 'GET', bodyObj = null, extraHeaders = {}, externalSignal = null) {
    const cfg = getConfig();
    const upperMethod = method.toUpperCase();
    const headers = {
        'Accept': 'application/json',
        'apikey': cfg.supabaseKey,
        'Authorization': 'Bearer ' + cfg.supabaseKey,
        ...extraHeaders
    };

    if (upperMethod !== 'GET' && cfg.deviceToken) {
        headers['x-smartgrow-token'] = cfg.deviceToken;
    }
    if (bodyObj !== null) {
        headers['Content-Type'] = 'application/json';
    }

    const url = cfg.supabaseUrl.replace(/\/+$/, '') + '/rest/v1/' + pathWithQuery;
    const fetchOpts = {
        method: upperMethod,
        headers,
        body: bodyObj !== null ? JSON.stringify(bodyObj) : undefined,
        cache: 'no-store',
        signal: externalSignal || undefined
    };

    let lastErr = null;
    for (let attempt = 0; attempt < 2; attempt++) {
        try {
            const res = await fetchWithTimeout(url, fetchOpts, 11000);
            if (!res.ok) {
                const errText = await res.text();
                throw new Error(`Supabase HTTP ${res.status}: ${errText}`);
            }
            const text = await res.text();
            return text ? JSON.parse(text) : null;
        } catch (err) {
            if (externalSignal && externalSignal.aborted) {
                const abortErr = new Error('Aborted');
                abortErr.name = 'AbortError';
                throw abortErr;
            }
            lastErr = err;
            if (attempt === 0) {
                await new Promise(r => setTimeout(r, 350));
            }
        }
    }
    throw lastErr;
}

function buildPayloadFromSupabaseRows(deviceId, rawLogsDesc, thresholdRow, controlRow, rawDailyLogsDesc = [], rawPresets = null) {
    if (rawPresets) {
        syncPresetsCatalog(rawPresets);
    }

    const minPh = thresholdRow ? Number(thresholdRow.min_ph) : 5.50;
    const maxPh = thresholdRow ? Number(thresholdRow.max_ph) : 6.50;
    let minTds = thresholdRow ? parseInt(thresholdRow.min_tds, 10) : 500;
    let maxTds = thresholdRow ? parseInt(thresholdRow.max_tds, 10) : 800;
    const minTemp = thresholdRow ? Number(thresholdRow.min_temp) : 18.0;
    const maxTemp = thresholdRow ? Number(thresholdRow.max_temp) : 28.0;
    const minMoisture = thresholdRow && thresholdRow.min_moisture !== undefined ? Number(thresholdRow.min_moisture) : 60;
    const maxMoisture = thresholdRow && thresholdRow.max_moisture !== undefined ? Number(thresholdRow.max_moisture) : 80;

    const rawSlug = thresholdRow
        ? String(thresholdRow.active_preset_slug || thresholdRow.preset_key || '').trim().toLowerCase()
        : '';

    let presetKey = '';
    if (rawSlug && dynamicPresets[rawSlug]) {
        presetKey = rawSlug;
    } else {
        presetKey = 'selada';
        Object.keys(dynamicPresets).forEach(k => {
            const p = dynamicPresets[k];
            if (Math.abs(minPh - p.min_ph) < 0.05 && Math.abs(maxPh - p.max_ph) < 0.05 && minTds === p.min_tds && maxTds === p.max_tds) {
                presetKey = k;
            }
        });
    }

    const activePreset = dynamicPresets[presetKey] || dynamicPresets.selada;
    const plantedAtRaw = thresholdRow && thresholdRow.planted_at ? String(thresholdRow.planted_at) : getTodayWibDateStr();
    const stageAuto = thresholdRow && thresholdRow.growth_stage_auto !== undefined
        ? Boolean(thresholdRow.growth_stage_auto)
        : true;

    const growth = evaluateGrowthStateJs(activePreset, plantedAtRaw, stageAuto);
    if (stageAuto) {
        const expectedSig = `${deviceId}:${presetKey}:${growth.planted_at}:${growth.target_min_tds}:${growth.target_max_tds}`;
        if (thresholdRow && (minTds !== growth.target_min_tds || maxTds !== growth.target_max_tds) && lastAutoSyncedStageSig !== expectedSig) {
            lastAutoSyncedStageSig = expectedSig;
            const dbPresetKey = ['selada', 'stroberi', 'pakcoy'].includes(presetKey) ? presetKey : 'custom';
            supabaseRestFetch('device_thresholds?on_conflict=device_id', 'POST', {
                device_id: deviceId,
                preset_key: dbPresetKey,
                active_preset_slug: presetKey,
                min_ph: minPh,
                max_ph: maxPh,
                min_tds: growth.target_min_tds,
                max_tds: growth.target_max_tds,
                min_temp: minTemp,
                max_temp: maxTemp,
                min_moisture: minMoisture,
                max_moisture: maxMoisture,
                planted_at: growth.planted_at,
                growth_stage_auto: true,
                updated_at: new Date().toISOString()
            }, { 'Prefer': 'resolution=merge-duplicates,return=minimal' }).catch(() => {});
        }
        minTds = growth.target_min_tds;
        maxTds = growth.target_max_tds;
    }

    const chartLogs = (rawLogsDesc || []).slice().reverse().map(r => ({
        log_id: Number(r.log_id || 0),
        device_id: r.device_id || deviceId,
        ph_value: Number(r.ph_value || 0),
        tds_value: parseInt(r.tds_value || 0, 10),
        temperature: Number(r.temperature || 0),
        soil_moisture: Number(r.soil_moisture ?? 68),
        water_level: String(r.water_level || 'Safe').trim(),
        created_at: formatWibTimestamp(r.created_at)
    }));

    const latest = chartLogs.length > 0 ? chartLogs[chartLogs.length - 1] : null;
    const hasData = Boolean(latest);
    const phVal = hasData ? latest.ph_value : 0;
    const tdsVal = hasData ? latest.tds_value : 0;
    const tempVal = hasData ? latest.temperature : 0;
    const moistureVal = hasData ? latest.soil_moisture : 0;
    const wlVal = hasData ? latest.water_level : '-';
    const alerts = [];

    let phStatus = 'Menunggu Data', phTone = 'secondary', phIcon = 'bi-hourglass-split';
    if (hasData && phVal > 0) {
        if (phVal < minPh) {
            phStatus = 'Terlalu Asam';
            phTone = 'danger';
            phIcon = 'bi-exclamation-triangle-fill';
            alerts.push(`Air terlalu asam (pH ${phVal.toFixed(2)})`);
        } else if (phVal > maxPh) {
            phStatus = 'Terlalu Basa';
            phTone = 'danger';
            phIcon = 'bi-exclamation-triangle-fill';
            alerts.push(`Air terlalu basa (pH ${phVal.toFixed(2)})`);
        } else {
            phStatus = 'Ideal';
            phTone = 'success';
            phIcon = 'bi-check-circle-fill';
        }
    }

    let tdsStatus = 'Menunggu Data', tdsTone = 'secondary', tdsIcon = 'bi-hourglass-split';
    if (hasData && tdsVal > 0) {
        if (tdsVal < minTds) {
            tdsStatus = 'Kurang Nutrisi';
            tdsTone = 'warning';
            tdsIcon = 'bi-arrow-down-circle-fill';
            alerts.push(`Takaran nutrisi kurang (${tdsVal} ppm)`);
        } else if (tdsVal > maxTds) {
            tdsStatus = 'Terlalu Pekat';
            tdsTone = 'danger';
            tdsIcon = 'bi-exclamation-circle-fill';
            alerts.push(`Air nutrisi terlalu pekat (${tdsVal} ppm)`);
        } else {
            tdsStatus = 'Ideal';
            tdsTone = 'success';
            tdsIcon = 'bi-check-circle-fill';
        }
    }

    let tempStatus = 'Menunggu Data', tempTone = 'secondary', tempIcon = 'bi-hourglass-split';
    if (hasData && tempVal > 0) {
        if (tempVal < minTemp) {
            tempStatus = 'Terlalu Dingin';
            tempTone = 'warning';
            tempIcon = 'bi-snow';
        } else if (tempVal > maxTemp) {
            tempStatus = 'Terlalu Panas';
            tempTone = 'danger';
            tempIcon = 'bi-thermometer-high';
            alerts.push(`Suhu air terlalu panas (${tempVal.toFixed(1)}°C)`);
        } else {
            tempStatus = 'Sejuk Normal';
            tempTone = 'success';
            tempIcon = 'bi-shield-check';
        }
    }

    let moistureStatus = 'Menunggu Data', moistureTone = 'secondary', moistureIcon = 'bi-hourglass-split';
    if (hasData) {
        if (moistureVal < minMoisture) {
            const veryDry = moistureVal < Math.max(20, minMoisture - 18);
            moistureStatus = veryDry ? 'Sangat Kering!' : 'Tanah Kering';
            moistureTone = veryDry ? 'danger' : 'warning';
            moistureIcon = 'bi-exclamation-triangle-fill';
            alerts.push(`Kelembaban tanah kurang (${Math.round(moistureVal)}%)`);
        } else if (moistureVal > maxMoisture) {
            moistureStatus = 'Terlalu Basah';
            moistureTone = 'warning';
            moistureIcon = 'bi-moisture';
            alerts.push(`Media tanah terlalu basah (${Math.round(moistureVal)}%)`);
        } else {
            moistureStatus = 'Lembab Ideal';
            moistureTone = 'success';
            moistureIcon = 'bi-check-circle-fill';
        }
    }

    const wlLow = wlVal.toLowerCase();
    let waterStatus = 'Menunggu Data', waterTone = 'secondary', waterIcon = 'bi-hourglass-split';
    if (hasData && wlVal !== '' && wlVal !== '-') {
        if (wlLow === 'safe') {
            waterStatus = 'Aman';
            waterTone = 'success';
            waterIcon = 'bi-droplet-fill';
        } else if (wlLow === 'low') {
            waterStatus = 'Segera Isi Air';
            waterTone = 'warning';
            waterIcon = 'bi-exclamation-triangle-fill';
            alerts.push('Air di dalam tangki mulai menipis');
        } else if (wlLow === 'empty') {
            waterStatus = 'Tangki Kosong!';
            waterTone = 'danger';
            waterIcon = 'bi-x-octagon-fill';
            alerts.push('Air tangki habis! Pompa dimatikan otomatis demi keamanan.');
        } else {
            waterStatus = 'Aman';
            waterTone = 'success';
            waterIcon = 'bi-droplet-fill';
        }
    }

    const ctrl = controlRow ? {
        pump_on: Boolean(controlRow.pump_on),
        pump_auto: controlRow.pump_auto !== undefined ? Boolean(controlRow.pump_auto) : true,
        grow_light_on: Boolean(controlRow.grow_light_on),
        grow_light_auto: controlRow.grow_light_auto !== undefined ? Boolean(controlRow.grow_light_auto) : true,
        light_on_hour: controlRow.light_on_hour !== undefined ? parseInt(controlRow.light_on_hour, 10) : 6,
        light_off_hour: controlRow.light_off_hour !== undefined ? parseInt(controlRow.light_off_hour, 10) : 20,
        nutrient_doser_auto: Boolean(controlRow.nutrient_doser_auto),
        ph_adjuster_auto: Boolean(controlRow.ph_adjuster_auto),
        alert_extreme_enabled: Boolean(controlRow.alert_extreme_enabled),
        auto_cutoff_pump: Boolean(controlRow.auto_cutoff_pump),
        poll_interval_ms: parseInt(controlRow.poll_interval_ms || 5000, 10),
        tank_flush_interval_days: parseInt(controlRow.tank_flush_interval_days || 14, 10),
        last_tank_flush_at: controlRow.last_tank_flush_at ? String(controlRow.last_tank_flush_at).slice(0, 10) : getTodayWibDateStr()
    } : { ...latestControlsState, last_tank_flush_at: latestControlsState.last_tank_flush_at || getTodayWibDateStr() };

    const photoperiod = evaluatePhotoperiodJs(ctrl.grow_light_auto, ctrl.light_on_hour, ctrl.light_off_hour, ctrl.grow_light_on);
    if (ctrl.grow_light_auto) {
        const lightSig = `${deviceId}:${photoperiod.current_hour_wib}:${photoperiod.effective_light_on}`;
        if (controlRow && Boolean(controlRow.grow_light_on) !== photoperiod.effective_light_on && lastAutoSyncedLightSig !== lightSig) {
            lastAutoSyncedLightSig = lightSig;
            supabaseRestFetch('device_controls?on_conflict=device_id', 'POST', {
                device_id: deviceId,
                ...ctrl,
                grow_light_on: photoperiod.effective_light_on,
                updated_at: new Date().toISOString()
            }, { 'Prefer': 'resolution=merge-duplicates,return=minimal' }).catch(() => {});
        }
        ctrl.grow_light_on = photoperiod.effective_light_on;
    }

    const tank_flush = evaluateTankFlushJs(ctrl.last_tank_flush_at, ctrl.tank_flush_interval_days);
    if (tank_flush.is_due) {
        alerts.push(`Waktunya ganti air tandon (sudah ${tank_flush.days_since} hari) agar sayur tetap segar`);
    }

    return {
        db_online: true,
        has_data: hasData,
        log_id: hasData ? latest.log_id : 0,
        device_id: hasData ? latest.device_id : deviceId,
        created_at: hasData ? latest.created_at : null,
        presets: { ...dynamicPresets },
        active_preset_key: presetKey,
        active_preset: activePreset,
        growth,
        photoperiod,
        tank_flush,
        threshold: {
            min_ph: minPh.toFixed(2),
            max_ph: maxPh.toFixed(2),
            min_tds: minTds,
            max_tds: maxTds,
            min_temp: minTemp.toFixed(1),
            max_temp: maxTemp.toFixed(1),
            min_moisture: Math.round(minMoisture),
            max_moisture: Math.round(maxMoisture),
            planted_at: growth.planted_at,
            growth_stage_auto: stageAuto
        },
        controls: ctrl,
        alerts,
        ph_value: phVal,
        ph_formatted: hasData ? phVal.toFixed(2) : '0.00',
        ph_status: phStatus,
        ph_tone: phTone,
        ph_icon: phIcon,
        tds_value: tdsVal,
        tds_status: tdsStatus,
        tds_tone: tdsTone,
        tds_icon: tdsIcon,
        temperature: tempVal,
        temp_formatted: hasData ? tempVal.toFixed(2) : '0.00',
        temp_status: tempStatus,
        temp_tone: tempTone,
        temp_icon: tempIcon,
        soil_moisture: moistureVal,
        moisture_formatted: hasData ? String(Math.round(moistureVal)) : '0',
        moisture_status: moistureStatus,
        moisture_tone: moistureTone,
        moisture_icon: moistureIcon,
        water_level: wlVal,
        water_status: waterStatus,
        water_tone: waterTone,
        water_icon: waterIcon,
        chart_logs: chartLogs,
        daily_logs: (rawDailyLogsDesc || []).slice().reverse().map(d => ({
            log_date: String(d.log_date || ''),
            avg_ph: Number(d.avg_ph || 0),
            min_ph: Number(d.min_ph || d.avg_ph || 0),
            max_ph: Number(d.max_ph || d.avg_ph || 0),
            avg_tds: parseInt(d.avg_tds || 0, 10),
            avg_temp: Number(d.avg_temp || 0),
            avg_moisture: Number(d.avg_moisture ?? 68),
            water_level: String(d.water_level || 'Safe').trim(),
            sample_count: parseInt(d.sample_count || 1, 10)
        })),
        recent_logs: chartLogs.slice(-10)
    };
}

async function fetchDirectFromSupabase() {
    const cfg = getConfig();
    const devId = cfg.deviceId || 'SG-LITE-001';
    const bundle = await supabaseRestFetch(`rpc/get_dashboard_state?p_device_id=${encodeURIComponent(devId)}`, 'GET');

    if (!bundle || typeof bundle !== 'object') {
        throw new Error('Empty RPC response');
    }

    return buildPayloadFromSupabaseRows(
        devId,
        Array.isArray(bundle.logs) ? bundle.logs : [],
        bundle.threshold || null,
        bundle.controls || null,
        Array.isArray(bundle.daily_logs) ? bundle.daily_logs : [],
        Array.isArray(bundle.presets) ? bundle.presets : null
    );
}

function markConnectionSuccess() {
    consecutiveFailures = 0;
    const badge = document.getElementById('onlineBadge');
    const text = document.getElementById('onlineBadgeText');
    if (!badge || !text) return;

    badge.classList.remove('is-offline', 'is-syncing');
    text.textContent = 'Terhubung';
}

function markConnectionFailure() {
    consecutiveFailures += 1;
    const badge = document.getElementById('onlineBadge');
    const text = document.getElementById('onlineBadgeText');
    if (!badge || !text) return;

    if (!navigator.onLine || consecutiveFailures >= OFFLINE_FAILURE_THRESHOLD) {
        badge.classList.remove('is-syncing');
        badge.classList.add('is-offline');
        text.textContent = 'Terputus';
    } else {
        badge.classList.remove('is-offline');
        badge.classList.add('is-syncing');
        text.textContent = 'Menyambung...';
    }
}

function renderHistoryChart(logs24h, forceRebuild = false) {
    if (Array.isArray(logs24h) && logs24h.length > 0) {
        latestChartLogs = logs24h;
    }
    const canvas = document.getElementById('telemetryHistoryChart');
    if (!canvas || typeof Chart === 'undefined') return;

    const isMonthly = (currentTimeRange === '30d');
    const sourceRows = isMonthly ? latestDailyLogs : latestChartLogs;
    if (!Array.isArray(sourceRows) || sourceRows.length === 0) return;

    const labels = isMonthly
        ? sourceRows.map(d => formatShortIndoDate(d.log_date))
        : sourceRows.map(r => {
            const ts = String(r.created_at || '');
            return ts.length >= 16 ? ts.slice(11, 16) : '';
        });

    const phSeries = isMonthly
        ? sourceRows.map(d => Number(d.avg_ph || 0))
        : sourceRows.map(r => Number(r.ph_value || 0));

    const tempSeries = isMonthly
        ? sourceRows.map(d => Number(d.avg_temp || 0))
        : sourceRows.map(r => Number(r.temperature || 0));

    const tdsSeries = isMonthly
        ? sourceRows.map(d => Number(d.avg_tds || 0))
        : sourceRows.map(r => Number(r.tds_value || 0));

    const moistureSeries = isMonthly
        ? sourceRows.map(d => Number(d.avg_moisture ?? 68))
        : sourceRows.map(r => Number(r.soil_moisture ?? 68));

    const chartSignature = `${currentTimeRange}:${currentChartMode}`;
    if (telemetryChart && !forceRebuild && telemetryChart.$sig === chartSignature) {
        telemetryChart.data.labels = labels;
        if (currentChartMode === 'tds') {
            telemetryChart.data.datasets[0].data = tdsSeries;
        } else if (currentChartMode === 'moisture') {
            telemetryChart.data.datasets[0].data = moistureSeries;
        } else {
            telemetryChart.data.datasets[0].data = phSeries;
            telemetryChart.data.datasets[1].data = tempSeries;
        }
        telemetryChart.update('none');
        return;
    }

    if (telemetryChart) {
        telemetryChart.destroy();
    }

    const ptRadius = isMonthly ? 2.0 : 2.3;
    const datasets = currentChartMode === 'tds'
        ? [
            {
                label: isMonthly ? 'Rata-rata Nutrisi (ppm)' : 'Nutrisi (ppm)',
                data: tdsSeries,
                borderColor: '#0e6240',
                backgroundColor: 'rgba(24, 134, 85, 0.16)',
                borderWidth: 2.5,
                pointRadius: ptRadius,
                pointHoverRadius: 4.5,
                fill: true,
                tension: 0.32,
                yAxisID: 'y'
            }
        ]
        : (currentChartMode === 'moisture'
            ? [
                {
                    label: isMonthly ? 'Rata-rata Kelembaban Tanah (%)' : 'Kelembaban Tanah (%)',
                    data: moistureSeries,
                    borderColor: '#0d9488',
                    backgroundColor: 'rgba(13, 148, 136, 0.15)',
                    borderWidth: 2.5,
                    pointRadius: ptRadius,
                    pointHoverRadius: 4.5,
                    fill: true,
                    tension: 0.32,
                    yAxisID: 'y'
                }
            ]
            : [
                {
                    label: isMonthly ? 'Rata-rata pH' : 'Keasaman pH',
                    data: phSeries,
                    borderColor: '#188655',
                    backgroundColor: 'rgba(24, 134, 85, 0.14)',
                    borderWidth: 2.5,
                    pointRadius: ptRadius,
                    pointHoverRadius: 4.5,
                    fill: true,
                    tension: 0.32,
                    yAxisID: 'y'
                },
                {
                    label: isMonthly ? 'Rata-rata Suhu (°C)' : 'Suhu Air (°C)',
                    data: tempSeries,
                    borderColor: '#d97706',
                    backgroundColor: 'rgba(217, 119, 6, 0.08)',
                    borderWidth: 2,
                    borderDash: [4, 3],
                    pointRadius: 1.8,
                    pointHoverRadius: 4,
                    fill: false,
                    tension: 0.32,
                    yAxisID: 'y1'
                }
            ]);

    const maxXTicks = isMonthly ? 6 : 5;
    const scales = currentChartMode === 'tds'
        ? {
            x: {
                grid: { display: false },
                ticks: { maxTicksLimit: maxXTicks, font: { size: 10, weight: '600' }, color: '#607168' }
            },
            y: {
                position: 'left',
                suggestedMin: 300,
                suggestedMax: 1500,
                grid: { color: 'rgba(96, 113, 104, 0.12)' },
                ticks: { font: { size: 10, weight: '600' }, color: '#0e6240' }
            }
        }
        : (currentChartMode === 'moisture'
            ? {
                x: {
                    grid: { display: false },
                    ticks: { maxTicksLimit: maxXTicks, font: { size: 10, weight: '600' }, color: '#607168' }
                },
                y: {
                    position: 'left',
                    suggestedMin: 20,
                    suggestedMax: 100,
                    grid: { color: 'rgba(96, 113, 104, 0.12)' },
                    ticks: { font: { size: 10, weight: '600' }, color: '#0f766e' }
                }
            }
            : {
            x: {
                grid: { display: false },
                ticks: { maxTicksLimit: maxXTicks, font: { size: 10, weight: '600' }, color: '#607168' }
            },
            y: {
                type: 'linear',
                display: true,
                position: 'left',
                suggestedMin: 4.5,
                suggestedMax: 7.5,
                grid: { color: 'rgba(96, 113, 104, 0.12)' },
                ticks: { font: { size: 10, weight: '700' }, color: '#188655' }
            },
            y1: {
                type: 'linear',
                display: true,
                position: 'right',
                suggestedMin: 16,
                suggestedMax: 32,
                grid: { drawOnChartArea: false },
                ticks: { font: { size: 10, weight: '600' }, color: '#b7791f' }
            }
        });

    telemetryChart = new Chart(canvas.getContext('2d'), {
        type: 'line',
        data: { labels, datasets },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            animation: { duration: 220 },
            interaction: { mode: 'index', intersect: false },
            plugins: {
                legend: {
                    display: true,
                    position: 'top',
                    labels: { boxWidth: 10, usePointStyle: true, font: { size: 11, weight: '600' } }
                }
            },
            scales
        }
    });
    telemetryChart.$sig = chartSignature;
}

function renderHistoryTable() {
    const tbody = document.getElementById('sensorLogTableBody');
    const titleEl = document.getElementById('historyTableTitle');
    const colHeaderEl = document.getElementById('historyColTimeHeader');
    const infoEl = document.getElementById('chartRangeInfoLabel');
    if (!tbody) return;

    const isMonthly = (currentTimeRange === '30d');

    if (titleEl) {
        titleEl.innerHTML = isMonthly
            ? '<i class="bi bi-calendar3 text-success me-1"></i>Ringkasan Harian (1 Bulan)'
            : '<i class="bi bi-clock-history text-success me-1"></i>Catatan 24 Jam Terakhir';
    }
    if (colHeaderEl) {
        colHeaderEl.textContent = isMonthly ? 'Tanggal' : 'Jam';
    }
    if (infoEl) {
        infoEl.textContent = isMonthly
            ? 'Rata-rata harian selama 30 hari terakhir'
            : 'Riwayat 24 jam terakhir (diringkas otomatis ke bulanan)';
    }

    if (isMonthly) {
        if (!Array.isArray(latestDailyLogs) || latestDailyLogs.length === 0) {
            tbody.innerHTML = '<tr><td colspan="6" class="text-center text-muted py-3">Belum ada ringkasan bulanan</td></tr>';
            return;
        }
        const rows = [...latestDailyLogs].slice(-10).reverse().map(day => {
            const wl = String(day.water_level || '').trim().toLowerCase();
            const badgeClass = wl === 'safe'
                ? 'bg-success-subtle text-success'
                : (wl === 'low' ? 'bg-warning-subtle text-warning-emphasis' : 'bg-danger-subtle text-danger');
            const wlLabel = wl === 'safe' ? 'Aman' : (wl === 'low' ? 'Menipis' : (wl === 'empty' ? 'Habis' : day.water_level));
            const moistAvg = Math.round(Number(day.avg_moisture ?? 68));
            return `
                <tr>
                    <td class="ps-2 text-muted fw-semibold">${formatShortIndoDate(day.log_date)}</td>
                    <td class="fw-bold">${Number(day.avg_ph).toFixed(2)}</td>
                    <td>${day.avg_tds} <small class="text-muted">ppm</small></td>
                    <td>${Number(day.avg_temp).toFixed(1)}°C</td>
                    <td>${moistAvg}%</td>
                    <td class="pe-2"><span class="badge rounded-pill ${badgeClass}">${wlLabel}</span></td>
                </tr>
            `;
        }).join('');
        tbody.innerHTML = rows;
        return;
    }

    if (!Array.isArray(latestRecentLogs) || latestRecentLogs.length === 0) {
        tbody.innerHTML = '<tr><td colspan="6" class="text-center text-muted py-3">Belum ada catatan sensor</td></tr>';
        return;
    }

    const rows = [...latestRecentLogs].reverse().map(row => {
        const wl = String(row.water_level || '').trim().toLowerCase();
        const badgeClass = wl === 'safe'
            ? 'bg-success-subtle text-success'
            : (wl === 'low' ? 'bg-warning-subtle text-warning-emphasis' : 'bg-danger-subtle text-danger');
        const wlLabel = wl === 'safe' ? 'Aman' : (wl === 'low' ? 'Menipis' : (wl === 'empty' ? 'Habis' : row.water_level));
        const timeStr = row.created_at ? String(row.created_at).slice(11, 16) || row.created_at : '-';
        const moistVal = Math.round(Number(row.soil_moisture ?? 68));
        return `
            <tr>
                <td class="ps-2 text-muted fw-semibold">${timeStr}</td>
                <td class="fw-bold">${Number(row.ph_value).toFixed(2)}</td>
                <td>${row.tds_value} <small class="text-muted">ppm</small></td>
                <td>${Number(row.temperature).toFixed(1)}°C</td>
                <td>${moistVal}%</td>
                <td class="pe-2"><span class="badge rounded-pill ${badgeClass}">${wlLabel}</span></td>
            </tr>
        `;
    }).join('');
    tbody.innerHTML = rows;
}

function setChartTimeRange(range) {
    currentTimeRange = range === '30d' ? '30d' : '24h';
    const btn24 = document.getElementById('btnRange24h');
    const btn30 = document.getElementById('btnRange30d');
    if (btn24) btn24.classList.toggle('active', currentTimeRange === '24h');
    if (btn30) btn30.classList.toggle('active', currentTimeRange === '30d');
    renderHistoryChart(null, true);
    renderHistoryTable();
}

function setChartMetricMode(mode) {
    currentChartMode = (mode === 'tds' || mode === 'moisture') ? mode : 'env';
    const btnEnv = document.getElementById('btnChartModeEnv');
    const btnTds = document.getElementById('btnChartModeTds');
    const btnMoist = document.getElementById('btnChartModeMoisture');
    if (btnEnv) btnEnv.classList.toggle('active', currentChartMode === 'env');
    if (btnTds) btnTds.classList.toggle('active', currentChartMode === 'tds');
    if (btnMoist) btnMoist.classList.toggle('active', currentChartMode === 'moisture');
    renderHistoryChart(null, true);
}

function renderTelemetryAndThresholds(data, options = { isCachedHydration: false }) {
    if (!data) return;

    if (!options.isCachedHydration && data.db_online === false) {
        markConnectionFailure();
        return;
    }

    if (!options.isCachedHydration && data.db_online !== false) {
        markConnectionSuccess();
    }

    // 1. Update Katalog Preset, Tanaman Aktif & Target Ideal
    if (data.presets) {
        syncPresetsCatalog(data.presets);
    }

    if (data.threshold && data.active_preset) {
        const th = data.threshold;
        const pr = data.active_preset;
        currentActivePresetKey = (data.active_preset_key && dynamicPresets[data.active_preset_key])
            ? data.active_preset_key
            : 'selada';
        const activeCatalogItem = dynamicPresets[currentActivePresetKey] || pr;
        const friendlyName = pr.name || activeCatalogItem.name;

        latestActiveThreshold = {
            min_ph: Number(th.min_ph || 5.5),
            max_ph: Number(th.max_ph || 6.5),
            min_tds: parseInt(th.min_tds || 350, 10),
            max_tds: parseInt(th.max_tds || 500, 10),
            min_temp: Number(th.min_temp || 18.0),
            max_temp: Number(th.max_temp || 28.0),
            min_moisture: Number(th.min_moisture ?? 60),
            max_moisture: Number(th.max_moisture ?? 80)
        };

        const computedGrowth = data.growth
            || evaluateGrowthStateJs(activeCatalogItem, th.planted_at || currentPlantedAt, th.growth_stage_auto !== false);
        renderGrowthUI(computedGrowth);

        const presetLabelEl = document.getElementById('activePresetLabel');
        if (presetLabelEl) presetLabelEl.textContent = friendlyName;

        const guideEl = document.getElementById('activePresetGuide');
        if (guideEl) {
            guideEl.textContent = pr.guide
                || (dynamicPresets[currentActivePresetKey] ? dynamicPresets[currentActivePresetKey].guide : 'Perawatan otomatis nutrisi, pH, dan suhu air hidroponik');
        }

        const heroPh = document.getElementById('heroCellPh');
        if (heroPh) heroPh.textContent = `${th.min_ph}–${th.max_ph}`;

        const heroTds = document.getElementById('heroCellTds');
        if (heroTds) heroTds.textContent = `${th.min_tds}–${th.max_tds} ppm`;

        const heroTemp = document.getElementById('heroCellTemp');
        if (heroTemp) heroTemp.textContent = `${th.min_temp}–${th.max_temp}°C`;

        const minMoistTxt = Math.round(th.min_moisture ?? 60);
        const maxMoistTxt = Math.round(th.max_moisture ?? 80);

        const heroMoist = document.getElementById('heroCellMoisture');
        if (heroMoist) heroMoist.textContent = `${minMoistTxt}–${maxMoistTxt}%`;

        const bannerSummaryEl = document.getElementById('bannerThresholdSummary');
        if (bannerSummaryEl) {
            bannerSummaryEl.innerHTML =
                `Target: pH ${th.min_ph}–${th.max_ph} &bull; ${th.min_tds}–${th.max_tds} ppm &bull; ${th.min_temp}–${th.max_temp}°C &bull; Tanah ${minMoistTxt}–${maxMoistTxt}%`;
        }

        const rPh = document.getElementById('rangePh');
        if (rPh) rPh.textContent = `${th.min_ph}–${th.max_ph}`;

        const rTds = document.getElementById('rangeTds');
        if (rTds) rTds.textContent = `${th.min_tds}–${th.max_tds}`;

        const rTemp = document.getElementById('rangeTemp');
        if (rTemp) rTemp.textContent = `${th.min_temp}–${th.max_temp}°C`;

        const rMoist = document.getElementById('rangeMoisture');
        if (rMoist) rMoist.textContent = `${minMoistTxt}–${maxMoistTxt}%`;

        const titleEl = document.getElementById('presetDetailTitle');
        if (titleEl) titleEl.textContent = `Target ${friendlyName}`;

        const descEl = document.getElementById('presetDetailDesc');
        if (descEl) descEl.textContent = pr.desc;

        const cellPh = document.getElementById('dbCellPh');
        if (cellPh) cellPh.textContent = `${th.min_ph}–${th.max_ph}`;

        const cellTds = document.getElementById('dbCellTds');
        if (cellTds) cellTds.textContent = `${th.min_tds}–${th.max_tds}`;

        const cellTemp = document.getElementById('dbCellTemp');
        if (cellTemp) cellTemp.textContent = `${th.min_temp}–${th.max_temp}°C`;

        const cellMoist = document.getElementById('dbCellMoisture');
        if (cellMoist) cellMoist.textContent = `${minMoistTxt}–${maxMoistTxt}%`;

        renderPresetCards(currentActivePresetKey);
    }

    // 2. Sinkronkan Peralatan Kebun, Jadwal Lampu (1B), & Pengingat Kuras Tandon (1C)
    if (data.controls) {
        const now = Date.now();
        ALLOWED_CONTROL_KEYS.forEach(k => {
            if (Object.prototype.hasOwnProperty.call(data.controls, k)) {
                if (!controlMutationLocks[k] || now > controlMutationLocks[k]) {
                    latestControlsState[k] = data.controls[k];
                }
            }
        });
        syncControlsUI(latestControlsState, data.photoperiod || null, data.tank_flush || null);
    }

    // 3. Pertahankan data sensor sebelumnya jika tidak ada data baru
    if (!data.has_data && hasRenderedRealData) {
        return;
    }

    if (data.has_data) {
        hasRenderedRealData = true;
        if (!options.isCachedHydration) {
            saveTelemetryCache(data);
        }
    }

    // 4. Waktu Pembaruan Terakhir
    const tsEl = document.getElementById('lastTimestampLabel');
    if (tsEl) {
        const hhmm = data.created_at && String(data.created_at).length >= 16
            ? String(data.created_at).slice(11, 16) + ' WIB'
            : '';
        tsEl.textContent = hhmm;
    }

    // 5. Banner Perhatian Kebun & Chip Ringkasan Kesehatan di Hero
    const alertCount = Array.isArray(data.alerts) ? data.alerts.length : 0;
    const heroHealthChip = document.getElementById('heroHealthChip');
    const heroHealthIcon = document.getElementById('heroHealthIcon');
    const heroHealthText = document.getElementById('heroHealthText');
    if (heroHealthChip && heroHealthIcon && heroHealthText) {
        const isGood = alertCount === 0;
        heroHealthChip.className = `hero-chip ${isGood ? 'is-good' : 'is-warn'}`;
        heroHealthIcon.className = `bi ${isGood ? 'bi-check-circle-fill' : 'bi-exclamation-triangle-fill'}`;
        heroHealthText.textContent = !data.has_data
            ? 'Menunggu pembacaan sensor'
            : (isGood ? 'Semua Kondisi Sudah Aman' : `${alertCount} Kondisi Perlu Dicek`);
    }

    const alertBanner = document.getElementById('extremeAlertBanner');
    const alertText = document.getElementById('extremeAlertText');
    if (alertBanner && alertText) {
        const showAlerts = Boolean(latestControlsState.alert_extreme_enabled) && Array.isArray(data.alerts) && data.alerts.length > 0;
        alertBanner.classList.toggle('d-none', !showAlerts);
        if (showAlerts) {
            alertText.textContent = data.alerts.join(' • ');
        }
    }

    // 6. Update Kelima Kartu Kondisi Air & Kelembaban Tanah
    updateCardUI('cardBoxPh', data.ph_tone, 'valPh', data.ph_formatted, 'iconPh', data.ph_icon, 'textPh', data.ph_status);
    updateCardUI('cardBoxTds', data.tds_tone, 'valTds', data.tds_value, 'iconTds', data.tds_icon, 'textTds', data.tds_status);
    updateCardUI('cardBoxTemp', data.temp_tone, 'valTemp', data.temp_formatted, 'iconTemp', data.temp_icon, 'textTemp', data.temp_status);
    updateCardUI('cardBoxMoisture', data.moisture_tone || 'success', 'valMoisture', data.moisture_formatted ?? Math.round(data.soil_moisture ?? 0), 'iconMoisture', data.moisture_icon || 'bi-check-circle-fill', 'textMoisture', data.moisture_status || 'Lembab Ideal');
    updateCardUI('cardBoxWater', data.water_tone, 'valWater', translateWaterLevel(data.water_level), 'iconWater', data.water_icon, 'textWater', data.water_status);

    // 7. Update Grafik (24 Jam / 1 Bulan) & Tabel Riwayat
    const chartData = Array.isArray(data.chart_logs) ? data.chart_logs : (Array.isArray(data.recent_logs) ? data.recent_logs : []);
    if (chartData.length > 0) {
        latestChartLogs = chartData;
    }
    if (Array.isArray(data.daily_logs) && data.daily_logs.length > 0) {
        latestDailyLogs = data.daily_logs;
    }
    if (Array.isArray(data.recent_logs) && data.recent_logs.length > 0) {
        latestRecentLogs = data.recent_logs;
    }

    renderHistoryChart(null, false);
    renderHistoryTable();
}

function syncControlsUI(ctrl, photoperiodOpt = null, tankFlushOpt = null) {
    const isPumpOn = Boolean(ctrl.pump_on);
    const isPumpAuto = ctrl.pump_auto !== undefined ? Boolean(ctrl.pump_auto) : true;
    const minMoistTarget = Math.round(latestActiveThreshold.min_moisture ?? 60);

    const togglePump = document.getElementById('togglePompaAir');
    if (togglePump) togglePump.checked = isPumpOn;

    const btnAutoPump = document.getElementById('btnAutoPump');
    if (btnAutoPump) {
        btnAutoPump.classList.toggle('active', isPumpAuto);
        const sp = btnAutoPump.querySelector('span');
        if (sp) sp.textContent = isPumpAuto ? 'AUTO' : 'MANUAL';
    }

    const iconPump = document.getElementById('iconPompaAir');
    if (iconPump) iconPump.classList.toggle('is-active', isPumpOn || isPumpAuto);

    const statusPump = document.getElementById('statusPompaAir');
    if (statusPump) {
        statusPump.textContent = isPumpAuto
            ? (isPumpOn ? `Menyiram Otomatis (Tanah < ${minMoistTarget}%)` : `Siaga Otomatis (Aktif < ${minMoistTarget}%)`)
            : (isPumpOn ? 'Manual: Menyala' : 'Manual: Mati');
        statusPump.className = `${isPumpOn ? 'text-success' : 'text-muted'} fw-semibold d-block text-truncate`;
    }

    const photo = photoperiodOpt || evaluatePhotoperiodJs(
        ctrl.grow_light_auto !== false,
        ctrl.light_on_hour ?? 6,
        ctrl.light_off_hour ?? 20,
        ctrl.grow_light_on
    );
    const effectiveLight = Boolean(photo.effective_light_on);

    const statusLightEl = document.getElementById('statusGrowLights');
    if (statusLightEl) {
        statusLightEl.textContent = photo.status_text;
        statusLightEl.className = `${(photo.grow_light_auto && effectiveLight) ? 'text-success' : 'text-muted'} fw-semibold d-block text-truncate`;
    }

    applyAutoPillUI('btnAutoLight', 'iconGrowLights', Boolean(photo.grow_light_auto));

    const hoursWrap = document.getElementById('lightHoursWrap');
    if (hoursWrap) {
        hoursWrap.classList.toggle('is-manual-dim', !photo.grow_light_auto);
    }

    const cycleEl = document.getElementById('lightCycleNote');
    if (cycleEl) {
        const sp = cycleEl.querySelector('span');
        if (sp) {
            sp.textContent = photo.cycle_note;
        } else {
            cycleEl.textContent = photo.cycle_note;
        }
    }

    const selOnH = document.getElementById('selectLightOnHour');
    if (selOnH && document.activeElement !== selOnH && Number(selOnH.value) !== Number(photo.light_on_hour)) {
        selOnH.value = String(photo.light_on_hour);
    }
    const selOffH = document.getElementById('selectLightOffHour');
    if (selOffH && document.activeElement !== selOffH && Number(selOffH.value) !== Number(photo.light_off_hour)) {
        selOffH.value = String(photo.light_off_hour);
    }

    applyAutoPillUI('btnAutoDoser', 'iconNutrientDoser', Boolean(ctrl.nutrient_doser_auto));
    applyAutoPillUI('btnAutoPh', 'iconPhAdjuster', Boolean(ctrl.ph_adjuster_auto));

    const heroEquipText = document.getElementById('heroEquipText');
    if (heroEquipText) {
        const pumpPart = isPumpAuto
            ? (isPumpOn ? 'Siram Auto (ON)' : 'Siram Auto (Siaga)')
            : (isPumpOn ? 'Pompa Menyala' : 'Pompa Mati');
        const parts = [pumpPart];
        if (photo.grow_light_auto) {
            parts.push('Lampu Terjadwal');
        } else if (effectiveLight) {
            parts.push('Lampu ON');
        }
        parts.push((isPumpAuto || ctrl.nutrient_doser_auto || ctrl.ph_adjuster_auto) ? 'Otomasi Aktif' : 'Mode Manual');
        heroEquipText.textContent = parts.join(' • ');
    }

    const tf = tankFlushOpt || evaluateTankFlushJs(
        ctrl.last_tank_flush_at || getTodayWibDateStr(),
        ctrl.tank_flush_interval_days || 14
    );
    renderTankFlushUI(tf);

    const swAlert = document.getElementById('settingAlertPh');
    const iconAlert = document.getElementById('iconAlertPh');
    if (swAlert) swAlert.checked = Boolean(ctrl.alert_extreme_enabled);
    if (iconAlert) iconAlert.classList.toggle('is-active', Boolean(ctrl.alert_extreme_enabled));

    const swCutoff = document.getElementById('settingPumpCutoff');
    const iconCutoff = document.getElementById('iconPumpCutoff');
    if (swCutoff) swCutoff.checked = Boolean(ctrl.auto_cutoff_pump);
    if (iconCutoff) iconCutoff.classList.toggle('is-active', Boolean(ctrl.auto_cutoff_pump));

    const selPoll = document.getElementById('selectPollInterval');
    if (selPoll && ctrl.poll_interval_ms && Number(selPoll.value) !== Number(ctrl.poll_interval_ms)) {
        selPoll.value = String(ctrl.poll_interval_ms);
    }
    if (ctrl.poll_interval_ms && Number(ctrl.poll_interval_ms) !== currentPollIntervalMs) {
        currentPollIntervalMs = parseInt(ctrl.poll_interval_ms, 10) || 5000;
    }
}

function applyAutoPillUI(btnId, iconId, isAuto) {
    const btn = document.getElementById(btnId);
    if (btn) {
        btn.classList.toggle('active', isAuto);
        const sp = btn.querySelector('span');
        if (sp) sp.textContent = isAuto ? 'AUTO' : 'MANUAL';
    }

    const icon = document.getElementById(iconId);
    if (icon) icon.classList.toggle('is-active', isAuto);
}

function applyToggleVisual(name, isChecked) {
    const statusEl = document.getElementById('status' + name);
    const iconEl = document.getElementById('icon' + name);
    if (!statusEl || !iconEl) return;

    statusEl.textContent = isChecked ? 'Menyala' : 'Mati';
    statusEl.className = `${isChecked ? 'text-success' : 'text-muted'} fw-semibold d-block text-truncate`;
    iconEl.classList.toggle('is-active', isChecked);
}

function scheduleNextPoll(delayMs = currentPollIntervalMs) {
    if (pollTimeoutId) clearTimeout(pollTimeoutId);
    pollTimeoutId = setTimeout(async () => {
        if (!document.hidden) {
            await fetchLiveTelemetry(false);
        }
        scheduleNextPoll(currentPollIntervalMs);
    }, delayMs);
}

async function fetchLiveTelemetry(isManual = false) {
    if (isPollingInFlight && !isManual) return;
    isPollingInFlight = true;

    const cfg = getConfig();
    const simBadge = document.getElementById('simStatusLabel');
    if (isManual && simBadge) {
        simBadge.textContent = 'Memperbarui...';
    }

    try {
        if (cfg.mode === 'supabase') {
            const directData = await fetchDirectFromSupabase();
            renderTelemetryAndThresholds(directData);
            if (isManual && simBadge) simBadge.textContent = 'Data Terbaru!';
            return;
        }

        try {
            const response = await fetchWithTimeout(cfg.telemetryUrl, {
                headers: { 'Accept': 'application/json' },
                cache: 'no-store'
            }, 8500);
            if (!response.ok) throw new Error('Server HTTP ' + response.status);
            const data = await response.json();
            if (data.db_online === false) throw new Error('Backend DB busy');
            renderTelemetryAndThresholds(data);
            if (isManual && simBadge) simBadge.textContent = 'Data Terbaru!';
        } catch (err) {
            if (hasSupabaseDirectConfig()) {
                const fallbackData = await fetchDirectFromSupabase();
                renderTelemetryAndThresholds(fallbackData);
                if (isManual && simBadge) simBadge.textContent = 'Data Terbaru!';
                return;
            }
            throw err;
        }
    } catch (finalErr) {
        markConnectionFailure();
        if (isManual && simBadge) simBadge.textContent = 'Koneksi sibuk';
    } finally {
        isPollingInFlight = false;
    }
}

async function savePresetDirectToSupabase(deviceId, presetObj, customPlantedAt = null, customStageAuto = null) {
    const slug = String(presetObj.key || 'selada').trim().toLowerCase();
    const dbPresetKey = ['selada', 'stroberi', 'pakcoy'].includes(slug) ? slug : 'custom';
    const plantedYmd = customPlantedAt || currentPlantedAt || getTodayWibDateStr();
    const stageAuto = customStageAuto !== null ? Boolean(customStageAuto) : currentGrowthStageAuto;
    const growth = evaluateGrowthStateJs(presetObj, plantedYmd, stageAuto);

    await supabaseRestFetch('device_thresholds?on_conflict=device_id', 'POST', {
        device_id: deviceId,
        preset_key: dbPresetKey,
        active_preset_slug: slug || 'selada',
        min_ph: presetObj.min_ph,
        max_ph: presetObj.max_ph,
        min_tds: growth.target_min_tds,
        max_tds: growth.target_max_tds,
        min_temp: presetObj.min_temp,
        max_temp: presetObj.max_temp,
        min_moisture: presetObj.min_moisture ?? 60,
        max_moisture: presetObj.max_moisture ?? 80,
        planted_at: growth.planted_at,
        growth_stage_auto: stageAuto,
        updated_at: new Date().toISOString()
    }, { 'Prefer': 'resolution=merge-duplicates,return=representation' });
    await fetchLiveTelemetry(true);
}

async function selectPreset(plant) {
    const cfg = getConfig();
    const chosen = dynamicPresets[plant];
    if (!chosen) return;
    const devId = cfg.deviceId || 'SG-LITE-001';
    const prevKey = currentActivePresetKey;

    currentActivePresetKey = plant;
    renderPresetCards(plant);
    renderGrowthUI(evaluateGrowthStateJs(chosen, currentPlantedAt, currentGrowthStageAuto));

    const syncBadge = document.getElementById('presetSyncStatusBadge');
    if (syncBadge) {
        syncBadge.innerHTML = '<i class="bi bi-arrow-repeat me-1"></i>Menyimpan...';
    }

    try {
        if (cfg.mode === 'supabase') {
            await savePresetDirectToSupabase(devId, chosen, currentPlantedAt, currentGrowthStageAuto);
        } else {
            try {
                const formData = new URLSearchParams();
                formData.append('preset', plant);
                formData.append('device_id', devId);

                const response = await fetchWithTimeout(cfg.presetUrl, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/x-www-form-urlencoded',
                        'Accept': 'application/json'
                    },
                    body: formData.toString()
                }, 8000);
                if (!response.ok) throw new Error('Failed preset save');
                const data = await response.json();
                renderTelemetryAndThresholds(data);
            } catch (localErr) {
                if (!hasSupabaseDirectConfig()) throw localErr;
                await savePresetDirectToSupabase(devId, chosen, currentPlantedAt, currentGrowthStageAuto);
            }
        }

        if (syncBadge) {
            syncBadge.innerHTML = '<i class="bi bi-check2-circle me-1"></i>Tersimpan';
        }
    } catch (err) {
        currentActivePresetKey = prevKey;
        renderPresetCards(prevKey);
        if (syncBadge) {
            syncBadge.innerHTML = '<i class="bi bi-exclamation-circle me-1"></i>Gagal';
        }
    }
}

let pendingDeletePresetKey = '';

function buildCustomPresetSlugJs(name) {
    let slug = String(name || '')
        .trim()
        .toLowerCase()
        .replace(/[^a-z0-9]+/g, '-')
        .replace(/^-+|-+$/g, '');

    if (!slug) {
        slug = 'racikan-' + String(Date.now()).slice(-4);
    }
    if (['selada', 'pakcoy', 'stroberi', 'custom'].includes(slug)) {
        slug = 'kustom-' + slug;
    }
    return slug.slice(0, 48);
}

function showPresetModalError(msg) {
    const errBox = document.getElementById('presetModalError');
    if (!errBox) return;
    if (!msg) {
        errBox.textContent = '';
        errBox.classList.add('d-none');
    } else {
        errBox.textContent = msg;
        errBox.classList.remove('d-none');
    }
}

function openPresetModal(presetKey = '', event = null) {
    if (event) {
        event.stopPropagation();
        event.preventDefault();
    }

    const modalEl = document.getElementById('presetCrudModal');
    if (!modalEl || typeof bootstrap === 'undefined') return;

    const cleanKey = String(presetKey || '').trim().toLowerCase();
    const existing = cleanKey ? dynamicPresets[cleanKey] : null;
    if (existing && existing.is_builtin) {
        return; // Rekomendasi riset mendalam terkunci dari edit
    }

    showPresetModalError('');

    const titleEl = document.getElementById('presetModalTitle');
    const subEl = document.getElementById('presetModalSubtitle');
    const keyIn = document.getElementById('inputPresetEditingKey');
    const nameIn = document.getElementById('inputPresetName');
    const harvestIn = document.getElementById('inputPresetHarvestDays');
    const guideIn = document.getElementById('inputPresetGuide');
    const minPhIn = document.getElementById('inputPresetMinPh');
    const maxPhIn = document.getElementById('inputPresetMaxPh');
    const minTdsIn = document.getElementById('inputPresetMinTds');
    const maxTdsIn = document.getElementById('inputPresetMaxTds');
    const minTempIn = document.getElementById('inputPresetMinTemp');
    const maxTempIn = document.getElementById('inputPresetMaxTemp');
    const minMoistIn = document.getElementById('inputPresetMinMoisture');
    const maxMoistIn = document.getElementById('inputPresetMaxMoisture');
    const applyIn = document.getElementById('inputPresetApplyNow');

    if (existing) {
        if (titleEl) titleEl.textContent = 'Edit Preset Kustom';
        if (subEl) subEl.textContent = `Perbarui parameter racikan ${existing.name}`;
        if (keyIn) keyIn.value = existing.key;
        if (nameIn) nameIn.value = existing.name || '';
        if (harvestIn) harvestIn.value = String(existing.harvest_days || 30);
        if (guideIn) guideIn.value = existing.guide || '';
        if (minPhIn) minPhIn.value = Number(existing.min_ph).toFixed(1);
        if (maxPhIn) maxPhIn.value = Number(existing.max_ph).toFixed(1);
        if (minTdsIn) minTdsIn.value = String(existing.min_tds);
        if (maxTdsIn) maxTdsIn.value = String(existing.max_tds);
        if (minTempIn) minTempIn.value = Number(existing.min_temp).toFixed(1);
        if (maxTempIn) maxTempIn.value = Number(existing.max_temp).toFixed(1);
        if (minMoistIn) minMoistIn.value = String(Math.round(existing.min_moisture ?? 60));
        if (maxMoistIn) maxMoistIn.value = String(Math.round(existing.max_moisture ?? 80));
        if (applyIn) applyIn.checked = (currentActivePresetKey === existing.key);
    } else {
        if (titleEl) titleEl.textContent = 'Tambah Preset Kustom';
        if (subEl) subEl.textContent = 'Simpan racikan target tanaman Anda ke Cloud';
        if (keyIn) keyIn.value = '';
        if (nameIn) nameIn.value = '';
        if (harvestIn) harvestIn.value = '30';
        if (guideIn) guideIn.value = '';
        if (minPhIn) minPhIn.value = '5.8';
        if (maxPhIn) maxPhIn.value = '6.5';
        if (minTdsIn) minTdsIn.value = '600';
        if (maxTdsIn) maxTdsIn.value = '950';
        if (minTempIn) minTempIn.value = '18.0';
        if (maxTempIn) maxTempIn.value = '28.0';
        if (minMoistIn) minMoistIn.value = '60';
        if (maxMoistIn) maxMoistIn.value = '80';
        if (applyIn) applyIn.checked = true;
    }

    bootstrap.Modal.getOrCreateInstance(modalEl).show();
    setTimeout(() => {
        if (nameIn) nameIn.focus();
    }, 180);
}

async function saveCustomPresetDirectToSupabase(deviceId, formPayload) {
    const editingKey = String(formPayload.editing_key || '').trim().toLowerCase();
    let slug = editingKey;
    if (!slug) {
        slug = buildCustomPresetSlugJs(formPayload.name);
        if (dynamicPresets[slug]) {
            slug = slug.slice(0, 42) + '-' + String(Date.now()).slice(-4);
        }
    }

    const words = String(formPayload.name).trim().split(/\s+/);
    const shortTag = (words[0] || formPayload.name).slice(0, 24);
    const cleanGuide = String(formPayload.guide || '').trim()
        || `Estimasi panen ±${formPayload.harvest_days} hari • Racikan kustom pengguna`;
    const cleanDesc = `Racikan kustom ${formPayload.name}: pH ${formPayload.min_ph.toFixed(1)}–${formPayload.max_ph.toFixed(1)}, nutrisi puncak ${formPayload.min_tds}–${formPayload.max_tds} ppm, suhu ${formPayload.min_temp.toFixed(1)}–${formPayload.max_temp.toFixed(1)}°C, dan kelembaban tanah ${Math.round(formPayload.min_moisture)}–${Math.round(formPayload.max_moisture)}%.`;
    const stages = buildDefaultStagesJs(formPayload.harvest_days, formPayload.min_tds, formPayload.max_tds);

    const dbPayload = {
        preset_key: slug,
        device_id: deviceId,
        name: formPayload.name,
        tag: shortTag,
        guide: cleanGuide,
        desc_text: cleanDesc,
        min_ph: formPayload.min_ph,
        max_ph: formPayload.max_ph,
        min_tds: formPayload.min_tds,
        max_tds: formPayload.max_tds,
        min_temp: formPayload.min_temp,
        max_temp: formPayload.max_temp,
        min_moisture: formPayload.min_moisture,
        max_moisture: formPayload.max_moisture,
        harvest_days: formPayload.harvest_days,
        stages_json: stages,
        is_builtin: false,
        is_deleted: false,
        updated_at: new Date().toISOString()
    };

    await supabaseRestFetch('plant_presets?on_conflict=preset_key', 'POST', dbPayload, {
        'Prefer': 'resolution=merge-duplicates,return=representation'
    });

    const normalized = normalizePresetItem(dbPayload);
    if (normalized) {
        dynamicPresets[slug] = normalized;
    }

    const isEditingActive = (currentActivePresetKey === slug);
    if (formPayload.apply_now || isEditingActive) {
        const plantedYmd = isEditingActive ? (currentPlantedAt || getTodayWibDateStr()) : getTodayWibDateStr();
        const stageAuto = isEditingActive ? currentGrowthStageAuto : true;
        currentActivePresetKey = slug;
        await savePresetDirectToSupabase(deviceId, normalized || dbPayload, plantedYmd, stageAuto);
    } else {
        await fetchLiveTelemetry(true);
    }
}

async function submitCustomPresetForm(event) {
    if (event) event.preventDefault();

    const cfg = getConfig();
    const devId = cfg.deviceId || 'SG-LITE-001';

    const editingKey = String(document.getElementById('inputPresetEditingKey')?.value || '').trim().toLowerCase();
    const name = String(document.getElementById('inputPresetName')?.value || '').trim();
    const harvestDays = parseInt(document.getElementById('inputPresetHarvestDays')?.value || '30', 10);
    const guide = String(document.getElementById('inputPresetGuide')?.value || '').trim();
    const minPh = Number(document.getElementById('inputPresetMinPh')?.value);
    const maxPh = Number(document.getElementById('inputPresetMaxPh')?.value);
    const minTds = parseInt(document.getElementById('inputPresetMinTds')?.value || '0', 10);
    const maxTds = parseInt(document.getElementById('inputPresetMaxTds')?.value || '0', 10);
    const minTemp = Number(document.getElementById('inputPresetMinTemp')?.value);
    const maxTemp = Number(document.getElementById('inputPresetMaxTemp')?.value);
    const minMoisture = Number(document.getElementById('inputPresetMinMoisture')?.value ?? 60);
    const maxMoisture = Number(document.getElementById('inputPresetMaxMoisture')?.value ?? 80);
    const applyNow = Boolean(document.getElementById('inputPresetApplyNow')?.checked);

    if (name.length < 2 || name.length > 60) {
        showPresetModalError('Nama tanaman wajib diisi (minimal 2 karakter).');
        return;
    }
    if (!Number.isFinite(harvestDays) || harvestDays < 7 || harvestDays > 365) {
        showPresetModalError('Estimasi hari panen harus di antara 7–365 hari.');
        return;
    }
    if (!Number.isFinite(minPh) || !Number.isFinite(maxPh) || minPh < 0 || maxPh > 14 || minPh >= maxPh) {
        showPresetModalError('Rentang pH tidak valid (0–14 dan pH Maksimum harus lebih besar dari pH Minimum).');
        return;
    }
    if (!Number.isFinite(minTds) || !Number.isFinite(maxTds) || minTds < 50 || maxTds > 5000 || minTds >= maxTds) {
        showPresetModalError('Rentang Nutrisi TDS tidak valid (50–5000 ppm dan Maksimum harus lebih besar dari Minimum).');
        return;
    }
    if (!Number.isFinite(minTemp) || !Number.isFinite(maxTemp) || minTemp < 5 || maxTemp > 50 || minTemp >= maxTemp) {
        showPresetModalError('Rentang Suhu Air tidak valid (5–50°C dan Maksimum harus lebih besar dari Minimum).');
        return;
    }
    if (!Number.isFinite(minMoisture) || !Number.isFinite(maxMoisture) || minMoisture < 0 || maxMoisture > 100 || minMoisture >= maxMoisture) {
        showPresetModalError('Rentang Kelembaban Tanah tidak valid (0–100% dan Maksimum harus lebih besar dari Minimum).');
        return;
    }

    showPresetModalError('');

    const btnSave = document.getElementById('btnSavePresetSubmit');
    const syncBadge = document.getElementById('presetSyncStatusBadge');
    if (btnSave) {
        btnSave.disabled = true;
        btnSave.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span><span>Menyimpan...</span>';
    }
    if (syncBadge) {
        syncBadge.innerHTML = '<i class="bi bi-arrow-repeat me-1"></i>Menyimpan...';
    }

    const formPayload = {
        device_id: devId,
        editing_key: editingKey,
        name,
        harvest_days: harvestDays,
        guide,
        min_ph: Number(minPh.toFixed(2)),
        max_ph: Number(maxPh.toFixed(2)),
        min_tds: minTds,
        max_tds: maxTds,
        min_temp: Number(minTemp.toFixed(2)),
        max_temp: Number(maxTemp.toFixed(2)),
        min_moisture: Number(minMoisture.toFixed(1)),
        max_moisture: Number(maxMoisture.toFixed(1)),
        apply_now: applyNow
    };

    try {
        if (cfg.mode === 'supabase' || !cfg.presetSaveUrl) {
            await saveCustomPresetDirectToSupabase(devId, formPayload);
        } else {
            try {
                const res = await fetchWithTimeout(cfg.presetSaveUrl, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json'
                    },
                    body: JSON.stringify(formPayload)
                }, 8500);
                const data = await res.json().catch(() => ({}));
                if (!res.ok) {
                    if (res.status === 422 && data.message) {
                        throw new Error(data.message);
                    }
                    throw new Error(data.message || 'Gagal menyimpan preset kustom');
                }
                renderTelemetryAndThresholds(data);
            } catch (localErr) {
                if (localErr && /wajib|tidak valid|harus di antara|tidak dapat/i.test(localErr.message)) {
                    throw localErr;
                }
                if (!hasSupabaseDirectConfig()) throw localErr;
                await saveCustomPresetDirectToSupabase(devId, formPayload);
            }
        }

        const modalEl = document.getElementById('presetCrudModal');
        if (modalEl && typeof bootstrap !== 'undefined') {
            bootstrap.Modal.getOrCreateInstance(modalEl).hide();
        }
        if (syncBadge) {
            syncBadge.innerHTML = '<i class="bi bi-check2-circle me-1"></i>Tersimpan';
        }
    } catch (err) {
        showPresetModalError(err && err.message ? err.message : 'Gagal menyimpan preset ke Cloud. Periksa koneksi Anda.');
        if (syncBadge) {
            syncBadge.innerHTML = '<i class="bi bi-exclamation-circle me-1"></i>Gagal';
        }
    } finally {
        if (btnSave) {
            btnSave.disabled = false;
            btnSave.innerHTML = '<i class="bi bi-check2-circle"></i><span>Simpan Preset</span>';
        }
    }
}

function confirmDeletePreset(presetKey, event = null) {
    if (event) {
        event.stopPropagation();
        event.preventDefault();
    }

    const cleanKey = String(presetKey || '').trim().toLowerCase();
    const target = dynamicPresets[cleanKey];
    if (!target || target.is_builtin) return;

    pendingDeletePresetKey = cleanKey;

    const descEl = document.getElementById('deletePresetModalDesc');
    if (descEl) {
        const activeNote = (currentActivePresetKey === cleanKey)
            ? ' Kebun akan otomatis dialihkan kembali ke preset Selada Hidroponik.'
            : '';
        descEl.textContent = `Hapus "${target.name}" dari daftar preset kustom Anda?${activeNote}`;
    }

    const modalEl = document.getElementById('deletePresetModal');
    if (modalEl && typeof bootstrap !== 'undefined') {
        bootstrap.Modal.getOrCreateInstance(modalEl).show();
    }
}

async function deleteCustomPresetDirectFromSupabase(deviceId, presetKey) {
    await supabaseRestFetch(
        `plant_presets?preset_key=eq.${encodeURIComponent(presetKey)}&is_builtin=eq.false`,
        'PATCH',
        {
            is_deleted: true,
            updated_at: new Date().toISOString()
        },
        { 'Prefer': 'return=representation' }
    );

    delete dynamicPresets[presetKey];

    if (currentActivePresetKey === presetKey) {
        currentActivePresetKey = 'selada';
        await savePresetDirectToSupabase(deviceId, BUILTIN_PRESETS.selada, getTodayWibDateStr(), true);
    } else {
        renderPresetCards(currentActivePresetKey);
        await fetchLiveTelemetry(true);
    }
}

async function executeDeletePreset() {
    const cleanKey = pendingDeletePresetKey;
    if (!cleanKey || !dynamicPresets[cleanKey] || dynamicPresets[cleanKey].is_builtin) return;

    const cfg = getConfig();
    const devId = cfg.deviceId || 'SG-LITE-001';
    const btnDel = document.getElementById('btnConfirmDeletePreset');
    const syncBadge = document.getElementById('presetSyncStatusBadge');

    if (btnDel) {
        btnDel.disabled = true;
        btnDel.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span><span>Menghapus...</span>';
    }
    if (syncBadge) {
        syncBadge.innerHTML = '<i class="bi bi-arrow-repeat me-1"></i>Menghapus...';
    }

    try {
        if (cfg.mode === 'supabase' || !cfg.presetDeleteUrl) {
            await deleteCustomPresetDirectFromSupabase(devId, cleanKey);
        } else {
            try {
                const res = await fetchWithTimeout(cfg.presetDeleteUrl, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json'
                    },
                    body: JSON.stringify({
                        device_id: devId,
                        preset_key: cleanKey
                    })
                }, 8500);
                if (!res.ok) throw new Error('Delete preset failed');
                const data = await res.json();
                renderTelemetryAndThresholds(data);
            } catch (localErr) {
                if (!hasSupabaseDirectConfig()) throw localErr;
                await deleteCustomPresetDirectFromSupabase(devId, cleanKey);
            }
        }

        pendingDeletePresetKey = '';
        const modalEl = document.getElementById('deletePresetModal');
        if (modalEl && typeof bootstrap !== 'undefined') {
            bootstrap.Modal.getOrCreateInstance(modalEl).hide();
        }
        if (syncBadge) {
            syncBadge.innerHTML = '<i class="bi bi-check2-circle me-1"></i>Tersimpan';
        }
    } catch (err) {
        if (syncBadge) {
            syncBadge.innerHTML = '<i class="bi bi-exclamation-circle me-1"></i>Gagal';
        }
    } finally {
        if (btnDel) {
            btnDel.disabled = false;
            btnDel.innerHTML = '<i class="bi bi-trash3"></i><span>Hapus</span>';
        }
    }
}

async function persistPlantingUpdate(options = {}) {
    const cfg = getConfig();
    const devId = cfg.deviceId || 'SG-LITE-001';
    const activePreset = dynamicPresets[currentActivePresetKey] || BUILTIN_PRESETS.selada;

    let nextPlantedAt = currentPlantedAt || getTodayWibDateStr();
    if (options.reset_today) {
        nextPlantedAt = getTodayWibDateStr();
    } else if (options.stage_key) {
        nextPlantedAt = resolvePlantedDateForStageJs(activePreset, options.stage_key);
    } else if (options.planted_at) {
        nextPlantedAt = String(options.planted_at).slice(0, 10);
    }

    const prevPlantedAt = currentPlantedAt;
    const optimisticGrowth = evaluateGrowthStateJs(activePreset, nextPlantedAt, true);
    renderGrowthUI(optimisticGrowth);

    if (navigator.vibrate) {
        try { navigator.vibrate(12); } catch (e) {}
    }

    const syncBadge = document.getElementById('presetSyncStatusBadge');
    if (syncBadge) {
        syncBadge.innerHTML = '<i class="bi bi-arrow-repeat me-1"></i>Menyimpan...';
    }

    try {
        if (cfg.mode === 'supabase' || !cfg.plantingUrl) {
            await savePresetDirectToSupabase(devId, activePreset, optimisticGrowth.planted_at, true);
        } else {
            try {
                const payload = {
                    device_id: devId,
                    growth_stage_auto: true,
                    ...options
                };
                const res = await fetchWithTimeout(cfg.plantingUrl, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json'
                    },
                    body: JSON.stringify(payload)
                }, 8000);
                if (!res.ok) throw new Error('Planting update failed');
                const data = await res.json();
                renderTelemetryAndThresholds(data);
            } catch (localErr) {
                if (!hasSupabaseDirectConfig()) throw localErr;
                await savePresetDirectToSupabase(devId, activePreset, optimisticGrowth.planted_at, true);
            }
        }

        if (syncBadge) {
            syncBadge.innerHTML = '<i class="bi bi-check2-circle me-1"></i>Tersimpan';
        }
    } catch (err) {
        renderGrowthUI(evaluateGrowthStateJs(activePreset, prevPlantedAt, true));
        if (syncBadge) {
            syncBadge.innerHTML = '<i class="bi bi-exclamation-circle me-1"></i>Gagal';
        }
    }
}

function selectGrowthStage(stageKey) {
    if (!['bibit', 'remaja', 'dewasa'].includes(stageKey)) return;
    persistPlantingUpdate({ stage_key: stageKey });
}

function updatePlantedDateInput(dateVal) {
    const clean = String(dateVal || '').trim().slice(0, 10);
    if (!/^\d{4}-\d{2}-\d{2}$/.test(clean)) return;
    persistPlantingUpdate({ planted_at: clean });
}

function resetPlantingToday() {
    persistPlantingUpdate({ reset_today: true });
}

function handleManualPumpSwitch(isChecked) {
    persistControlsPatch({
        pump_on: Boolean(isChecked),
        pump_auto: false
    });
}

function toggleAutoModeButton(event, fieldKey) {
    if (event) {
        event.stopPropagation();
    }
    const nextVal = !Boolean(latestControlsState[fieldKey]);
    toggleActuatorControl(fieldKey, nextVal);
}

function handleAutomationRowTap(event, fieldKey) {
    if (event && event.target && event.target.closest('.btn-auto-mode')) {
        return;
    }
    const nextVal = !Boolean(latestControlsState[fieldKey]);
    toggleActuatorControl(fieldKey, nextVal);
}

async function persistControlsPatch(patchObj) {
    const cfg = getConfig();
    const devId = cfg.deviceId || 'SG-LITE-001';
    const prevSnapshot = { ...latestControlsState };
    const patchKeys = Object.keys(patchObj || {});
    if (patchKeys.length === 0) return;

    const lockUntil = Date.now() + 5000;
    patchKeys.forEach(k => {
        if (ALLOWED_CONTROL_KEYS.includes(k)) {
            latestControlsState[k] = patchObj[k];
            controlMutationLocks[k] = lockUntil;
        }
    });

    if (patchObj.grow_light_auto === true) {
        const photo = evaluatePhotoperiodJs(true, latestControlsState.light_on_hour, latestControlsState.light_off_hour, latestControlsState.grow_light_on);
        latestControlsState.grow_light_on = photo.effective_light_on;
        controlMutationLocks.grow_light_on = lockUntil;
    }

    syncControlsUI(latestControlsState);

    if (navigator.vibrate) {
        try { navigator.vibrate(12); } catch (e) {}
    }

    if (activeControlAbortController) {
        activeControlAbortController.abort();
    }
    const controller = new AbortController();
    activeControlAbortController = controller;

    const badge = document.getElementById('presetSyncStatusBadge');
    if (badge) badge.innerHTML = '<i class="bi bi-arrow-repeat me-1"></i>Menyimpan...';

    const cleanPayload = buildCleanControlsPayload(devId);

    try {
        if (cfg.mode === 'supabase') {
            await supabaseRestFetch('device_controls?on_conflict=device_id', 'POST', {
                ...cleanPayload,
                updated_at: new Date().toISOString()
            }, { 'Prefer': 'resolution=merge-duplicates,return=representation' }, controller.signal);
            await fetchLiveTelemetry(true);
        } else {
            try {
                const res = await fetchWithTimeout(cfg.controlUrl, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json'
                    },
                    body: JSON.stringify({ ...cleanPayload, ...patchObj }),
                    signal: controller.signal
                }, 7000);
                if (!res.ok) throw new Error('Control update failed');
                const data = await res.json();
                patchKeys.forEach(k => { controlMutationLocks[k] = 0; });
                controlMutationLocks.grow_light_on = 0;
                renderTelemetryAndThresholds(data);
            } catch (localErr) {
                if (controller.signal.aborted) throw localErr;
                if (!hasSupabaseDirectConfig()) throw localErr;
                await supabaseRestFetch('device_controls?on_conflict=device_id', 'POST', {
                    ...cleanPayload,
                    updated_at: new Date().toISOString()
                }, { 'Prefer': 'resolution=merge-duplicates,return=representation' }, controller.signal);
                await fetchLiveTelemetry(true);
            }
        }

        const shortLock = Date.now() + 1000;
        patchKeys.forEach(k => { controlMutationLocks[k] = shortLock; });
        markConnectionSuccess();
        if (badge) badge.innerHTML = '<i class="bi bi-check2-circle me-1"></i>Tersimpan';
    } catch (err) {
        if (err && err.name === 'AbortError') return;
        patchKeys.forEach(k => { controlMutationLocks[k] = 0; });
        latestControlsState = prevSnapshot;
        syncControlsUI(latestControlsState);
        if (badge) badge.innerHTML = '<i class="bi bi-exclamation-circle me-1"></i>Gagal';
    }
}

async function toggleActuatorControl(fieldKey, newVal) {
    let normalizedVal = Boolean(newVal);
    if (fieldKey === 'poll_interval_ms') {
        normalizedVal = parseInt(newVal, 10) || 5000;
    } else if (fieldKey === 'tank_flush_interval_days') {
        normalizedVal = parseInt(newVal, 10) || 14;
    }
    return persistControlsPatch({ [fieldKey]: normalizedVal });
}

function updateLightScheduleHours() {
    const selOn = document.getElementById('selectLightOnHour');
    const selOff = document.getElementById('selectLightOffHour');
    const onH = selOn ? Math.max(0, Math.min(23, parseInt(selOn.value, 10) || 0)) : 6;
    const offH = selOff ? Math.max(0, Math.min(23, parseInt(selOff.value, 10) || 0)) : 20;

    persistControlsPatch({
        light_on_hour: onH,
        light_off_hour: offH,
        grow_light_auto: true
    });
}

function updateFlushIntervalDays(daysVal) {
    const parsed = parseInt(daysVal, 10) || 14;
    persistControlsPatch({ tank_flush_interval_days: parsed });
}

function updateLastFlushDateInput(dateVal) {
    const clean = String(dateVal || '').trim().slice(0, 10);
    if (!/^\d{4}-\d{2}-\d{2}$/.test(clean)) return;
    persistControlsPatch({ last_tank_flush_at: clean });
}

function markTankFlushedToday() {
    persistControlsPatch({
        last_tank_flush_at: getTodayWibDateStr(),
        reset_tank_flush: true
    });
}

function openTankFlushPanel() {
    switchScreen('screen-settings');
    setTimeout(() => {
        const flushCard = document.getElementById('cardTankFlush');
        if (flushCard) {
            flushCard.scrollIntoView({ behavior: 'smooth', block: 'center' });
        }
    }, 90);
}

function changePollingInterval(ms, persistToServer = false) {
    const parsed = parseInt(ms, 10) || 5000;
    currentPollIntervalMs = parsed;
    latestControlsState.poll_interval_ms = parsed;

    scheduleNextPoll(currentPollIntervalMs);

    if (persistToServer) {
        toggleActuatorControl('poll_interval_ms', parsed);
    }
}

async function simulateSensorReading(scenario) {
    const cfg = getConfig();
    const simLabel = document.getElementById('simStatusLabel');
    if (simLabel) simLabel.textContent = 'Menerapkan...';

    const midPh = (latestActiveThreshold.min_ph + latestActiveThreshold.max_ph) / 2;
    const midTds = Math.round((latestActiveThreshold.min_tds + latestActiveThreshold.max_tds) / 2);
    const midTemp = (latestActiveThreshold.min_temp + latestActiveThreshold.max_temp) / 2;
    const midMoisture = ((latestActiveThreshold.min_moisture ?? 60) + (latestActiveThreshold.max_moisture ?? 80)) / 2;

    let sample = {
        device_id: cfg.deviceId || 'SG-LITE-001',
        ph_value: Number((midPh + (Math.random() - 0.5) * 0.16).toFixed(2)),
        tds_value: Math.max(100, Math.round(midTds + (Math.random() - 0.5) * 30)),
        temperature: Number((midTemp + (Math.random() - 0.5) * 0.8).toFixed(2)),
        soil_moisture: Math.max(0, Math.min(100, Math.round(midMoisture + (Math.random() - 0.5) * 4))),
        water_level: 'Safe'
    };

    if (scenario === 'dry_soil') {
        sample = {
            device_id: cfg.deviceId || 'SG-LITE-001',
            ph_value: Number(midPh.toFixed(2)),
            tds_value: midTds,
            temperature: Number(midTemp.toFixed(1)),
            soil_moisture: Math.max(15, Math.round((latestActiveThreshold.min_moisture ?? 60) - 22)),
            water_level: 'Safe'
        };
    } else if (scenario === 'acid') {
        sample = {
            device_id: cfg.deviceId || 'SG-LITE-001',
            ph_value: 4.82,
            tds_value: 430,
            temperature: 26.4,
            soil_moisture: 66,
            water_level: 'Low'
        };
    } else if (scenario === 'empty') {
        sample = {
            device_id: cfg.deviceId || 'SG-LITE-001',
            ph_value: 6.05,
            tds_value: 650,
            temperature: 25.8,
            soil_moisture: 52,
            water_level: 'Empty'
        };
    }

    try {
        if (cfg.mode === 'supabase') {
            await supabaseRestFetch('sensor_logs', 'POST', sample, { 'Prefer': 'return=representation' });
            await fetchLiveTelemetry(true);
        } else {
            try {
                const res = await fetchWithTimeout(cfg.telemetryUrl, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json'
                    },
                    body: JSON.stringify(sample)
                }, 8000);
                if (!res.ok) throw new Error('Simulasi gagal');
                const data = await res.json();
                renderTelemetryAndThresholds(data);
            } catch (localErr) {
                if (!hasSupabaseDirectConfig()) throw localErr;
                await supabaseRestFetch('sensor_logs', 'POST', sample, { 'Prefer': 'return=representation' });
                await fetchLiveTelemetry(true);
            }
        }

        if (simLabel) simLabel.textContent = 'Mode Demo';
        switchScreen('screen-dashboard');
    } catch (err) {
        if (simLabel) simLabel.textContent = 'Gagal coba';
    }
}

function updateCardUI(cardId, tone, valId, valText, iconId, iconClass, textId, statusText) {
    const cardEl = document.getElementById(cardId);
    if (cardEl) {
        cardEl.className = `card telemetry-card border-0 tone-card-${tone || 'success'}`;
    }
    const valEl = document.getElementById(valId);
    if (valEl) valEl.textContent = valText;

    const iconEl = document.getElementById(iconId);
    if (iconEl) iconEl.className = `bi ${iconClass} flex-shrink-0`;

    const textEl = document.getElementById(textId);
    if (textEl) textEl.textContent = statusText;
}

function switchScreen(target) {
    const screen1 = document.getElementById('screen-dashboard');
    const screen2 = document.getElementById('screen-control');
    const screen3 = document.getElementById('screen-settings');

    if (target === 'screen-dashboard') {
        if (screen1) screen1.classList.remove('d-none');
        if (screen2) screen2.classList.add('d-none');
        if (screen3) screen3.classList.add('d-none');
        setActiveNav('nav-beranda');
        if (telemetryChart) {
            setTimeout(() => telemetryChart.resize(), 50);
        }
    } else if (target === 'screen-control') {
        if (screen1) screen1.classList.add('d-none');
        if (screen2) screen2.classList.remove('d-none');
        if (screen3) screen3.classList.add('d-none');
        setActiveNav('nav-kontrol');
    } else if (target === 'screen-settings') {
        if (screen1) screen1.classList.add('d-none');
        if (screen2) screen2.classList.add('d-none');
        if (screen3) screen3.classList.remove('d-none');
        setActiveNav('nav-pengaturan');
    }

    window.scrollTo({ top: 0, behavior: 'smooth' });
}

function setActiveNav(activeId) {
    ['nav-beranda', 'nav-riwayat', 'nav-kontrol', 'nav-pengaturan'].forEach(id => {
        const el = document.getElementById(id);
        if (el) el.classList.toggle('active', id === activeId);
    });
}

function handleBottomNav(menu) {
    if (menu === 'beranda') {
        switchScreen('screen-dashboard');
        setActiveNav('nav-beranda');
    } else if (menu === 'riwayat') {
        switchScreen('screen-dashboard');
        setActiveNav('nav-riwayat');
        setTimeout(() => {
            const chartEl = document.getElementById('section-riwayat');
            if (chartEl) chartEl.scrollIntoView({ behavior: 'smooth', block: 'center' });
        }, 80);
    } else if (menu === 'kontrol') {
        switchScreen('screen-control');
        setActiveNav('nav-kontrol');
    } else if (menu === 'pengaturan') {
        switchScreen('screen-settings');
        setActiveNav('nav-pengaturan');
    }
}

function registerSmartGrowServiceWorker() {
    const cfg = getConfig();
    if (!('serviceWorker' in navigator)) return;
    if (window.Capacitor && window.Capacitor.isNativePlatform && window.Capacitor.isNativePlatform()) return;
    if (location.protocol !== 'https:' && location.hostname !== 'localhost' && location.hostname !== '127.0.0.1') return;

    window.addEventListener('load', () => {
        navigator.serviceWorker.register(cfg.swUrl || '/sw.js').catch(() => {});
    });
}

document.addEventListener('DOMContentLoaded', () => {
    const cached = loadTelemetryCache();
    if (window.SMARTGROW_INITIAL_DATA && window.SMARTGROW_INITIAL_DATA.has_data) {
        renderTelemetryAndThresholds(window.SMARTGROW_INITIAL_DATA);
    } else if (cached) {
        renderTelemetryAndThresholds(cached, { isCachedHydration: true });
    } else if (window.SMARTGROW_INITIAL_DATA) {
        renderTelemetryAndThresholds(window.SMARTGROW_INITIAL_DATA);
    }

    fetchLiveTelemetry(false).finally(() => {
        scheduleNextPoll(currentPollIntervalMs);
    });

    window.addEventListener('online', () => {
        consecutiveFailures = 0;
        fetchLiveTelemetry(true);
    });
    window.addEventListener('offline', () => {
        consecutiveFailures = OFFLINE_FAILURE_THRESHOLD;
        markConnectionFailure();
    });
    document.addEventListener('visibilitychange', () => {
        if (!document.hidden) {
            fetchLiveTelemetry(false);
        }
    });

    registerSmartGrowServiceWorker();
});
