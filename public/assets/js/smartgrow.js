/**
 * SMARTGROW v2.2 — Script Modular Ramah Pelanggan (Web, PWA & Mobile APK)
 * Menggunakan bahasa yang mudah dipahami pengguna awam, koneksi cepat 1-RPC,
 * serta sakelar otomasi instan tanpa lag atau gangguan Offline sesaat.
 */

const PLANT_PRESETS = {
    selada: {
        key: 'selada',
        tag: 'Selada',
        name: 'Selada Hidroponik',
        guide: 'Estimasi panen 30–35 hari • Nutrisi ringan & suhu sejuk',
        min_ph: 5.50,
        max_ph: 6.50,
        min_tds: 500,
        max_tds: 800,
        min_temp: 18.00,
        max_temp: 28.00,
        desc: 'Sistem otomatis mengatur takaran nutrisi, keasaman air, dan suhu agar selalu pas untuk tanaman Selada Anda.'
    },
    stroberi: {
        key: 'stroberi',
        tag: 'Stroberi',
        name: 'Stroberi Hidroponik',
        guide: 'Estimasi panen 60–75 hari • Nutrisi tinggi & air sejuk',
        min_ph: 5.50,
        max_ph: 6.20,
        min_tds: 1200,
        max_tds: 1500,
        min_temp: 16.00,
        max_temp: 25.00,
        desc: 'Sistem otomatis mengatur takaran nutrisi, keasaman air, dan suhu agar selalu pas untuk tanaman Stroberi Anda.'
    },
    pakcoy: {
        key: 'pakcoy',
        tag: 'Pakcoy',
        name: 'Pakcoy Hidroponik',
        guide: 'Estimasi panen 25–30 hari • Pertumbuhan daun cepat',
        min_ph: 6.00,
        max_ph: 6.80,
        min_tds: 1000,
        max_tds: 1400,
        min_temp: 18.00,
        max_temp: 28.00,
        desc: 'Sistem otomatis mengatur takaran nutrisi, keasaman air, dan suhu agar selalu pas untuk tanaman Pakcoy Anda.'
    }
};

const CACHE_STORAGE_KEY = 'smartgrow_telemetry_cache_v3';
const OFFLINE_FAILURE_THRESHOLD = 3;

let pollTimeoutId = null;
let isPollingInFlight = false;
let consecutiveFailures = 0;
let currentPollIntervalMs = 5000;
let telemetryChart = null;
let currentChartMode = 'env';
let latestChartLogs = [];
let hasRenderedRealData = false;

const controlMutationLocks = {};
let activeControlAbortController = null;

let latestControlsState = {
    pump_on: true,
    grow_light_on: false,
    nutrient_doser_auto: true,
    ph_adjuster_auto: true,
    alert_extreme_enabled: true,
    auto_cutoff_pump: true,
    poll_interval_ms: 5000
};

function getConfig() {
    return window.SMARTGROW_CONFIG || {
        mode: 'hybrid',
        deviceId: 'SG-LITE-001',
        telemetryUrl: '/api/telemetry',
        presetUrl: '/api/preset',
        controlUrl: '/api/control',
        swUrl: '/sw.js',
        supabaseUrl: '',
        supabaseKey: '',
        deviceToken: ''
    };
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
    'grow_light_on',
    'nutrient_doser_auto',
    'ph_adjuster_auto',
    'alert_extreme_enabled',
    'auto_cutoff_pump',
    'poll_interval_ms'
];

function buildCleanControlsPayload(deviceId) {
    return {
        device_id: deviceId || 'SG-LITE-001',
        pump_on: Boolean(latestControlsState.pump_on),
        grow_light_on: Boolean(latestControlsState.grow_light_on),
        nutrient_doser_auto: Boolean(latestControlsState.nutrient_doser_auto),
        ph_adjuster_auto: Boolean(latestControlsState.ph_adjuster_auto),
        alert_extreme_enabled: Boolean(latestControlsState.alert_extreme_enabled),
        auto_cutoff_pump: Boolean(latestControlsState.auto_cutoff_pump),
        poll_interval_ms: parseInt(latestControlsState.poll_interval_ms || 5000, 10)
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

function buildPayloadFromSupabaseRows(deviceId, rawLogsDesc, thresholdRow, controlRow) {
    const minPh = thresholdRow ? Number(thresholdRow.min_ph) : 5.50;
    const maxPh = thresholdRow ? Number(thresholdRow.max_ph) : 6.50;
    const minTds = thresholdRow ? parseInt(thresholdRow.min_tds, 10) : 500;
    const maxTds = thresholdRow ? parseInt(thresholdRow.max_tds, 10) : 800;
    const minTemp = thresholdRow ? Number(thresholdRow.min_temp) : 18.0;
    const maxTemp = thresholdRow ? Number(thresholdRow.max_temp) : 28.0;

    let presetKey = thresholdRow && thresholdRow.preset_key ? String(thresholdRow.preset_key).toLowerCase() : '';
    if (!PLANT_PRESETS[presetKey] && presetKey !== 'custom') {
        presetKey = 'custom';
        Object.keys(PLANT_PRESETS).forEach(k => {
            const p = PLANT_PRESETS[k];
            if (Math.abs(minPh - p.min_ph) < 0.05 && Math.abs(maxPh - p.max_ph) < 0.05 && minTds === p.min_tds && maxTds === p.max_tds) {
                presetKey = k;
            }
        });
    }

    const activePreset = PLANT_PRESETS[presetKey] || {
        key: 'custom',
        tag: 'Pengaturan Sendiri',
        name: 'Pengaturan Target Sendiri',
        guide: 'Rentang keasaman, nutrisi, dan suhu disesuaikan manual',
        min_ph: minPh,
        max_ph: maxPh,
        min_tds: minTds,
        max_tds: maxTds,
        min_temp: minTemp,
        max_temp: maxTemp,
        desc: `Target khusus Anda: pH ${minPh.toFixed(2)}–${maxPh.toFixed(2)}, nutrisi ${minTds}–${maxTds} ppm, dan suhu ${minTemp.toFixed(1)}–${maxTemp.toFixed(1)}°C.`
    };

    const chartLogs = (rawLogsDesc || []).slice().reverse().map(r => ({
        log_id: Number(r.log_id || 0),
        device_id: r.device_id || deviceId,
        ph_value: Number(r.ph_value || 0),
        tds_value: parseInt(r.tds_value || 0, 10),
        temperature: Number(r.temperature || 0),
        water_level: String(r.water_level || 'Safe').trim(),
        created_at: formatWibTimestamp(r.created_at)
    }));

    const latest = chartLogs.length > 0 ? chartLogs[chartLogs.length - 1] : null;
    const hasData = Boolean(latest);
    const phVal = hasData ? latest.ph_value : 0;
    const tdsVal = hasData ? latest.tds_value : 0;
    const tempVal = hasData ? latest.temperature : 0;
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
        grow_light_on: Boolean(controlRow.grow_light_on),
        nutrient_doser_auto: Boolean(controlRow.nutrient_doser_auto),
        ph_adjuster_auto: Boolean(controlRow.ph_adjuster_auto),
        alert_extreme_enabled: Boolean(controlRow.alert_extreme_enabled),
        auto_cutoff_pump: Boolean(controlRow.auto_cutoff_pump),
        poll_interval_ms: parseInt(controlRow.poll_interval_ms || 5000, 10)
    } : { ...latestControlsState };

    return {
        db_online: true,
        has_data: hasData,
        log_id: hasData ? latest.log_id : 0,
        device_id: hasData ? latest.device_id : deviceId,
        created_at: hasData ? latest.created_at : null,
        active_preset_key: presetKey,
        active_preset: activePreset,
        threshold: {
            min_ph: minPh.toFixed(2),
            max_ph: maxPh.toFixed(2),
            min_tds: minTds,
            max_tds: maxTds,
            min_temp: minTemp.toFixed(1),
            max_temp: maxTemp.toFixed(1)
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
        water_level: wlVal,
        water_status: waterStatus,
        water_tone: waterTone,
        water_icon: waterIcon,
        chart_logs: chartLogs,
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
        bundle.controls || null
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

function renderHistoryChart(logs, forceRebuild = false) {
    if (Array.isArray(logs) && logs.length > 0) {
        latestChartLogs = logs;
    }
    const canvas = document.getElementById('telemetryHistoryChart');
    if (!canvas || typeof Chart === 'undefined' || latestChartLogs.length === 0) return;

    const labels = latestChartLogs.map(r => {
        const ts = String(r.created_at || '');
        return ts.length >= 16 ? ts.slice(11, 16) : '';
    });
    const phSeries = latestChartLogs.map(r => Number(r.ph_value || 0));
    const tempSeries = latestChartLogs.map(r => Number(r.temperature || 0));
    const tdsSeries = latestChartLogs.map(r => Number(r.tds_value || 0));

    if (telemetryChart && !forceRebuild && telemetryChart.$mode === currentChartMode) {
        telemetryChart.data.labels = labels;
        if (currentChartMode === 'tds') {
            telemetryChart.data.datasets[0].data = tdsSeries;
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

    const datasets = currentChartMode === 'tds'
        ? [
            {
                label: 'Nutrisi (ppm)',
                data: tdsSeries,
                borderColor: '#0e6240',
                backgroundColor: 'rgba(24, 134, 85, 0.16)',
                borderWidth: 2.5,
                pointRadius: 2.2,
                pointHoverRadius: 4.5,
                fill: true,
                tension: 0.35,
                yAxisID: 'y'
            }
        ]
        : [
            {
                label: 'Keasaman pH',
                data: phSeries,
                borderColor: '#188655',
                backgroundColor: 'rgba(24, 134, 85, 0.14)',
                borderWidth: 2.5,
                pointRadius: 2.2,
                pointHoverRadius: 4.5,
                fill: true,
                tension: 0.35,
                yAxisID: 'y'
            },
            {
                label: 'Suhu Air (°C)',
                data: tempSeries,
                borderColor: '#d97706',
                backgroundColor: 'rgba(217, 119, 6, 0.08)',
                borderWidth: 2,
                borderDash: [4, 3],
                pointRadius: 2,
                pointHoverRadius: 4,
                fill: false,
                tension: 0.35,
                yAxisID: 'y1'
            }
        ];

    const scales = currentChartMode === 'tds'
        ? {
            x: {
                grid: { display: false },
                ticks: { maxTicksLimit: 5, font: { size: 10, weight: '600' }, color: '#607168' }
            },
            y: {
                position: 'left',
                suggestedMin: 300,
                suggestedMax: 1500,
                grid: { color: 'rgba(96, 113, 104, 0.12)' },
                ticks: { font: { size: 10, weight: '600' }, color: '#0e6240' }
            }
        }
        : {
            x: {
                grid: { display: false },
                ticks: { maxTicksLimit: 5, font: { size: 10, weight: '600' }, color: '#607168' }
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
        };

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
    telemetryChart.$mode = currentChartMode;
}

function setChartMetricMode(mode) {
    currentChartMode = mode === 'tds' ? 'tds' : 'env';
    const btnEnv = document.getElementById('btnChartModeEnv');
    const btnTds = document.getElementById('btnChartModeTds');
    if (btnEnv) btnEnv.classList.toggle('active', currentChartMode === 'env');
    if (btnTds) btnTds.classList.toggle('active', currentChartMode === 'tds');
    renderHistoryChart(latestChartLogs, true);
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

    // 1. Update Tanaman & Target Ideal
    if (data.threshold && data.active_preset) {
        const th = data.threshold;
        const pr = data.active_preset;
        const friendlyName = data.active_preset_key === 'custom' ? 'Pengaturan Target Sendiri' : pr.name;

        const presetLabelEl = document.getElementById('activePresetLabel');
        if (presetLabelEl) presetLabelEl.textContent = friendlyName;

        const guideEl = document.getElementById('activePresetGuide');
        if (guideEl) {
            guideEl.textContent = pr.guide
                || (PLANT_PRESETS[data.active_preset_key] ? PLANT_PRESETS[data.active_preset_key].guide : 'Rentang keasaman, nutrisi, dan suhu disesuaikan manual');
        }

        const heroPh = document.getElementById('heroCellPh');
        if (heroPh) heroPh.textContent = `${th.min_ph}–${th.max_ph}`;

        const heroTds = document.getElementById('heroCellTds');
        if (heroTds) heroTds.textContent = `${th.min_tds}–${th.max_tds} ppm`;

        const heroTemp = document.getElementById('heroCellTemp');
        if (heroTemp) heroTemp.textContent = `${th.min_temp}–${th.max_temp}°C`;

        const bannerSummaryEl = document.getElementById('bannerThresholdSummary');
        if (bannerSummaryEl) {
            bannerSummaryEl.innerHTML =
                `Target: pH ${th.min_ph}–${th.max_ph} &bull; ${th.min_tds}–${th.max_tds} ppm &bull; ${th.min_temp}–${th.max_temp}°C`;
        }

        const rPh = document.getElementById('rangePh');
        if (rPh) rPh.textContent = `${th.min_ph}–${th.max_ph}`;

        const rTds = document.getElementById('rangeTds');
        if (rTds) rTds.textContent = `${th.min_tds}–${th.max_tds}`;

        const rTemp = document.getElementById('rangeTemp');
        if (rTemp) rTemp.textContent = `${th.min_temp}–${th.max_temp}°C`;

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

        const activeTag = document.activeElement ? document.activeElement.id : '';
        const inputsMap = {
            inputMinPh: th.min_ph,
            inputMaxPh: th.max_ph,
            inputMinTds: th.min_tds,
            inputMaxTds: th.max_tds,
            inputMinTemp: th.min_temp,
            inputMaxTemp: th.max_temp
        };
        Object.keys(inputsMap).forEach(id => {
            const el = document.getElementById(id);
            if (el && activeTag !== id) {
                el.value = inputsMap[id];
            }
        });

        const mapIds = {
            selada:   { card: 'presetSelada',   badge: 'badgeStateSelada' },
            stroberi: { card: 'presetStroberi', badge: 'badgeStateStroberi' },
            pakcoy:   { card: 'presetPakcoy',   badge: 'badgeStatePakcoy' }
        };
        Object.keys(mapIds).forEach(key => {
            const isAct = (key === data.active_preset_key);
            const cardEl = document.getElementById(mapIds[key].card);
            const badgeEl = document.getElementById(mapIds[key].badge);
            if (cardEl) cardEl.classList.toggle('active', isAct);
            if (badgeEl) {
                badgeEl.className = isAct
                    ? 'badge bg-success rounded-pill px-2 py-1'
                    : 'badge bg-secondary-subtle text-secondary rounded-pill px-2 py-1';
                badgeEl.textContent = isAct ? 'Dipakai' : 'Pilih';
            }
        });

        const badgeCustom = document.getElementById('badgeStateCustom');
        if (badgeCustom) {
            const isCustom = data.active_preset_key === 'custom';
            badgeCustom.className = isCustom
                ? 'badge bg-success rounded-pill flex-shrink-0'
                : 'badge bg-secondary-subtle text-secondary rounded-pill flex-shrink-0';
            badgeCustom.textContent = isCustom ? 'Aktif' : 'Opsional';
        }
    }

    // 2. Sinkronkan Peralatan Kebun (hanya 7 kolom kontrol yang valid)
    if (data.controls) {
        const now = Date.now();
        ALLOWED_CONTROL_KEYS.forEach(k => {
            if (Object.prototype.hasOwnProperty.call(data.controls, k)) {
                if (!controlMutationLocks[k] || now > controlMutationLocks[k]) {
                    latestControlsState[k] = data.controls[k];
                }
            }
        });
        syncControlsUI(latestControlsState);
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
            : (data.created_at || 'Menunggu data...');
        tsEl.textContent = 'Diperbarui: ' + hhmm;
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

    // 6. Update Keempat Kartu Kondisi Air
    updateCardUI('cardBoxPh', data.ph_tone, 'valPh', data.ph_formatted, 'iconPh', data.ph_icon, 'textPh', data.ph_status);
    updateCardUI('cardBoxTds', data.tds_tone, 'valTds', data.tds_value, 'iconTds', data.tds_icon, 'textTds', data.tds_status);
    updateCardUI('cardBoxTemp', data.temp_tone, 'valTemp', data.temp_formatted, 'iconTemp', data.temp_icon, 'textTemp', data.temp_status);
    updateCardUI('cardBoxWater', data.water_tone, 'valWater', translateWaterLevel(data.water_level), 'iconWater', data.water_icon, 'textWater', data.water_status);

    // 7. Update Grafik & Tabel Catatan Terakhir (5 Kolom Bersih)
    const chartData = Array.isArray(data.chart_logs) ? data.chart_logs : (Array.isArray(data.recent_logs) ? data.recent_logs : []);
    if (chartData.length > 0) {
        renderHistoryChart(chartData, false);
    }

    if (Array.isArray(data.recent_logs) && data.recent_logs.length > 0) {
        const tbody = document.getElementById('sensorLogTableBody');
        if (tbody) {
            const rows = [...data.recent_logs].reverse().map(row => {
                const wl = String(row.water_level || '').trim().toLowerCase();
                const badgeClass = wl === 'safe'
                    ? 'bg-success-subtle text-success'
                    : (wl === 'low' ? 'bg-warning-subtle text-warning-emphasis' : 'bg-danger-subtle text-danger');
                const wlLabel = wl === 'safe' ? 'Aman' : (wl === 'low' ? 'Menipis' : (wl === 'empty' ? 'Habis' : row.water_level));
                const timeStr = row.created_at ? String(row.created_at).slice(11, 16) || row.created_at : '-';
                return `
                    <tr>
                        <td class="ps-2 text-muted fw-semibold">${timeStr}</td>
                        <td class="fw-bold">${Number(row.ph_value).toFixed(2)}</td>
                        <td>${row.tds_value} <small class="text-muted">ppm</small></td>
                        <td>${Number(row.temperature).toFixed(1)}°C</td>
                        <td class="pe-2"><span class="badge rounded-pill ${badgeClass}">${wlLabel}</span></td>
                    </tr>
                `;
            }).join('');
            tbody.innerHTML = rows;
        }
    }
}

function syncControlsUI(ctrl) {
    const togglePump = document.getElementById('togglePompaAir');
    if (togglePump) togglePump.checked = Boolean(ctrl.pump_on);
    applyToggleVisual('PompaAir', Boolean(ctrl.pump_on));

    const toggleLight = document.getElementById('toggleGrowLights');
    if (toggleLight) toggleLight.checked = Boolean(ctrl.grow_light_on);
    applyToggleVisual('GrowLights', Boolean(ctrl.grow_light_on));

    applyAutoPillUI('btnAutoDoser', 'iconNutrientDoser', Boolean(ctrl.nutrient_doser_auto));
    applyAutoPillUI('btnAutoPh', 'iconPhAdjuster', Boolean(ctrl.ph_adjuster_auto));

    const heroEquipText = document.getElementById('heroEquipText');
    if (heroEquipText) {
        const parts = [ctrl.pump_on ? 'Pompa Menyala' : 'Pompa Mati'];
        if (ctrl.grow_light_on) parts.push('Lampu ON');
        parts.push((ctrl.nutrient_doser_auto || ctrl.ph_adjuster_auto) ? 'Otomasi Aktif' : 'Mode Manual');
        heroEquipText.textContent = parts.join(' • ');
    }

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

async function savePresetDirectToSupabase(deviceId, presetObj) {
    await supabaseRestFetch('device_thresholds?on_conflict=device_id', 'POST', {
        device_id: deviceId,
        preset_key: presetObj.key,
        min_ph: presetObj.min_ph,
        max_ph: presetObj.max_ph,
        min_tds: presetObj.min_tds,
        max_tds: presetObj.max_tds,
        min_temp: presetObj.min_temp,
        max_temp: presetObj.max_temp,
        updated_at: new Date().toISOString()
    }, { 'Prefer': 'resolution=merge-duplicates,return=representation' });
    await fetchLiveTelemetry(true);
}

async function selectPreset(plant) {
    const cfg = getConfig();
    const chosen = PLANT_PRESETS[plant];
    if (!chosen) return;
    const devId = cfg.deviceId || 'SG-LITE-001';

    const syncBadge = document.getElementById('presetSyncStatusBadge');
    if (syncBadge) {
        syncBadge.innerHTML = '<i class="bi bi-arrow-repeat me-1"></i>Menyimpan...';
    }

    try {
        if (cfg.mode === 'supabase') {
            await savePresetDirectToSupabase(devId, chosen);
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
                await savePresetDirectToSupabase(devId, chosen);
            }
        }

        if (syncBadge) {
            syncBadge.innerHTML = '<i class="bi bi-check2-circle me-1"></i>Tersimpan';
        }
    } catch (err) {
        if (syncBadge) {
            syncBadge.innerHTML = '<i class="bi bi-exclamation-circle me-1"></i>Gagal';
        }
    }
}

async function saveCustomThreshold() {
    const cfg = getConfig();
    const devId = cfg.deviceId || 'SG-LITE-001';
    const syncBadge = document.getElementById('presetSyncStatusBadge');
    const minPh = parseFloat(document.getElementById('inputMinPh').value);
    const maxPh = parseFloat(document.getElementById('inputMaxPh').value);
    const minTds = parseInt(document.getElementById('inputMinTds').value, 10);
    const maxTds = parseInt(document.getElementById('inputMaxTds').value, 10);
    const minTemp = parseFloat(document.getElementById('inputMinTemp').value);
    const maxTemp = parseFloat(document.getElementById('inputMaxTemp').value);

    if ([minPh, maxPh, minTds, maxTds, minTemp, maxTemp].some(v => Number.isNaN(v))) {
        if (syncBadge) syncBadge.innerHTML = '<i class="bi bi-exclamation-triangle me-1"></i>Isi semua angka';
        return;
    }

    if (minPh > maxPh || minTds > maxTds || minTemp > maxTemp) {
        if (syncBadge) syncBadge.innerHTML = '<i class="bi bi-exclamation-triangle me-1"></i>Min > Maks!';
        return;
    }

    if (syncBadge) {
        syncBadge.innerHTML = '<i class="bi bi-arrow-repeat me-1"></i>Menyimpan...';
    }

    const customObj = {
        key: 'custom',
        min_ph: minPh,
        max_ph: maxPh,
        min_tds: minTds,
        max_tds: maxTds,
        min_temp: minTemp,
        max_temp: maxTemp
    };

    try {
        if (cfg.mode === 'supabase') {
            await savePresetDirectToSupabase(devId, customObj);
        } else {
            try {
                const formData = new URLSearchParams();
                formData.append('preset', 'custom');
                formData.append('device_id', devId);
                formData.append('min_ph', String(minPh));
                formData.append('max_ph', String(maxPh));
                formData.append('min_tds', String(minTds));
                formData.append('max_tds', String(maxTds));
                formData.append('min_temp', String(minTemp));
                formData.append('max_temp', String(maxTemp));

                const response = await fetchWithTimeout(cfg.presetUrl, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/x-www-form-urlencoded',
                        'Accept': 'application/json'
                    },
                    body: formData.toString()
                }, 8000);
                if (!response.ok) throw new Error('Custom save error');
                const data = await response.json();
                renderTelemetryAndThresholds(data);
            } catch (localErr) {
                if (!hasSupabaseDirectConfig()) throw localErr;
                await savePresetDirectToSupabase(devId, customObj);
            }
        }

        if (syncBadge) {
            syncBadge.innerHTML = '<i class="bi bi-check2-circle me-1"></i>Tersimpan';
        }
    } catch (err) {
        if (syncBadge) {
            syncBadge.innerHTML = '<i class="bi bi-exclamation-circle me-1"></i>Gagal';
        }
    }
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

async function toggleActuatorControl(fieldKey, newVal) {
    const cfg = getConfig();
    const devId = cfg.deviceId || 'SG-LITE-001';
    const prevVal = latestControlsState[fieldKey];
    const normalizedVal = fieldKey === 'poll_interval_ms' ? (parseInt(newVal, 10) || 5000) : Boolean(newVal);

    latestControlsState[fieldKey] = normalizedVal;
    controlMutationLocks[fieldKey] = Date.now() + 5000;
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
        } else {
            try {
                const res = await fetchWithTimeout(cfg.controlUrl, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json'
                    },
                    body: JSON.stringify(cleanPayload),
                    signal: controller.signal
                }, 7000);
                if (!res.ok) throw new Error('Control update failed');
                const data = await res.json();
                controlMutationLocks[fieldKey] = 0;
                renderTelemetryAndThresholds(data);
            } catch (localErr) {
                if (controller.signal.aborted) throw localErr;
                if (!hasSupabaseDirectConfig()) throw localErr;
                await supabaseRestFetch('device_controls?on_conflict=device_id', 'POST', {
                    ...cleanPayload,
                    updated_at: new Date().toISOString()
                }, { 'Prefer': 'resolution=merge-duplicates,return=representation' }, controller.signal);
            }
        }

        controlMutationLocks[fieldKey] = Date.now() + 1000;
        markConnectionSuccess();
        if (badge) badge.innerHTML = '<i class="bi bi-check2-circle me-1"></i>Tersimpan';
    } catch (err) {
        if (err && err.name === 'AbortError') return;
        controlMutationLocks[fieldKey] = 0;
        latestControlsState[fieldKey] = prevVal;
        syncControlsUI(latestControlsState);
        if (badge) badge.innerHTML = '<i class="bi bi-exclamation-circle me-1"></i>Gagal';
    }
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

    let sample = {
        device_id: cfg.deviceId || 'SG-LITE-001',
        ph_value: Number((5.95 + Math.random() * 0.25).toFixed(2)),
        tds_value: Math.round(640 + Math.random() * 50),
        temperature: Number((24.1 + Math.random() * 1.2).toFixed(2)),
        water_level: 'Safe'
    };

    if (scenario === 'acid') {
        sample = {
            device_id: cfg.deviceId || 'SG-LITE-001',
            ph_value: 4.82,
            tds_value: 430,
            temperature: 26.4,
            water_level: 'Low'
        };
    } else if (scenario === 'empty') {
        sample = {
            device_id: cfg.deviceId || 'SG-LITE-001',
            ph_value: 6.05,
            tds_value: 650,
            temperature: 25.8,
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
