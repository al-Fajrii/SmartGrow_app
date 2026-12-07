<!-- ==========================================================================
     MENU RIWAYAT: PILIHAN GRAFIK 24 JAM & 1 BULAN + TABEL RINGKASAN DINAMIS
     ========================================================================== -->
<div class="app-content-pad pb-3">
    <div id="section-riwayat" class="card chart-card border-0 mb-3">
        <div class="row g-4 align-items-stretch">
            <!-- Grafik Perkembangan Air (24 Jam & 1 Bulan) -->
            <div class="col-12 col-lg-7 d-flex flex-column">
                <div class="d-flex align-items-start justify-content-between gap-2 mb-2">
                    <div class="min-w-0">
                        <h2 class="h6 fw-extrabold mb-0" style="font-size: 0.85rem; font-weight: 800; letter-spacing: 0.02em;">
                            GRAFIK PERKEMBANGAN AIR &amp; TANAH
                        </h2>
                        <small class="text-muted d-block" style="font-size: 0.7rem; line-height: 1.35;" id="chartRangeInfoLabel">
                            Riwayat 24 jam terakhir (diringkas otomatis ke bulanan)
                        </small>
                    </div>
                    <small class="text-muted flex-shrink-0 fw-semibold" style="font-size: 0.68rem;" id="lastTimestampLabel">
                        <?= esc($created_at ? substr((string) $created_at, 11, 5) . ' WIB' : '') ?>
                    </small>
                </div>

                <!-- Baris Filter Ganda yang Rapi: Rentang Waktu (24 Jam | 1 Bulan) & Parameter (pH & Suhu | Nutrisi) -->
                <div class="chart-toolbar-row mb-2">
                    <div class="chart-mode-seg" role="group" aria-label="Rentang Waktu Grafik">
                        <button type="button" class="chart-seg-btn active" id="btnRange24h"
                            onclick="setChartTimeRange('24h')">
                            24 Jam
                        </button>
                        <button type="button" class="chart-seg-btn" id="btnRange30d"
                            onclick="setChartTimeRange('30d')">
                            1 Bulan
                        </button>
                    </div>

                    <div class="chart-mode-seg chart-mode-seg-3" role="group" aria-label="Parameter Grafik">
                        <button type="button" class="chart-seg-btn active" id="btnChartModeEnv"
                            onclick="setChartMetricMode('env')">
                            pH &amp; Suhu
                        </button>
                        <button type="button" class="chart-seg-btn" id="btnChartModeTds"
                            onclick="setChartMetricMode('tds')">
                            Nutrisi
                        </button>
                        <button type="button" class="chart-seg-btn" id="btnChartModeMoisture"
                            onclick="setChartMetricMode('moisture')">
                            Tanah (%)
                        </button>
                    </div>
                </div>

                <div class="chart-live-box flex-grow-1">
                    <canvas id="telemetryHistoryChart" aria-label="Grafik Perkembangan Air Hidroponik"></canvas>
                </div>
            </div>

            <!-- Tabel Catatan Dinamis (Mengikuti Pilihan 24 Jam atau 1 Bulan) -->
            <div class="col-12 col-lg-5">
                <div class="history-log-column h-100 d-flex flex-column">
                    <div class="d-flex align-items-center justify-content-between gap-2 mb-2">
                        <span class="fw-bold text-truncate" style="font-size: 0.75rem; color: var(--tp-ink);" id="historyTableTitle">
                            <i class="bi bi-clock-history text-success me-1"></i>Catatan 24 Jam Terakhir
                        </span>
                    </div>
                    <div class="table-responsive rounded-3 border flex-grow-1">
                        <table class="table table-sm table-hover align-middle sensor-log-table">
                            <thead>
                                <tr>
                                    <th class="ps-2" id="historyColTimeHeader">Jam</th>
                                    <th>pH</th>
                                    <th>Nutrisi</th>
                                    <th>Suhu</th>
                                    <th>Tanah</th>
                                    <th class="pe-2">Tangki</th>
                                </tr>
                            </thead>
                            <tbody id="sensorLogTableBody">
                                <?php if (! empty($recent_logs)): ?>
                                <?php foreach (array_reverse($recent_logs) as $row): ?>
                                <?php
                                    $wl = strtolower(trim((string) $row->water_level));
                                    $wlText = $wl === 'safe' ? 'Aman' : ($wl === 'low' ? 'Menipis' : ($wl === 'empty' ? 'Habis' : $row->water_level));
                                    $moistVal = isset($row->soil_moisture) ? (int) round((float) $row->soil_moisture) : 68;
                                ?>
                                <tr>
                                    <td class="ps-2 text-muted fw-semibold">
                                        <?= esc(substr((string) $row->created_at, 11, 5) ?: $row->created_at) ?>
                                    </td>
                                    <td class="fw-bold"><?= esc(number_format((float) $row->ph_value, 2)) ?></td>
                                    <td><?= esc($row->tds_value) ?> <small class="text-muted">ppm</small></td>
                                    <td><?= esc(number_format((float) $row->temperature, 1)) ?>°C</td>
                                    <td><?= esc($moistVal) ?>%</td>
                                    <td class="pe-2">
                                        <span
                                            class="badge rounded-pill <?= $wl === 'safe' ? 'bg-success-subtle text-success' : ($wl === 'low' ? 'bg-warning-subtle text-warning-emphasis' : 'bg-danger-subtle text-danger') ?>">
                                            <?= esc($wlText) ?>
                                        </span>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                                <?php else: ?>
                                <tr>
                                    <td colspan="6" class="text-center text-muted py-3">Belum ada catatan sensor</td>
                                </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <button type="button" onclick="switchScreen('screen-control')" class="btn-cta-control w-100">
        <span><i class="bi bi-sliders me-2"></i>Atur Tanaman &amp; Peralatan Kebun</span>
        <i class="bi bi-chevron-right"></i>
    </button>
</div>
