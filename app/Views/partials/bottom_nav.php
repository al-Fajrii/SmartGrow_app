<!-- ==========================================================================
     PARTIAL: BOTTOM NAVIGATION BAR (MOBILE) & SIDEBAR NAVIGATION (DESKTOP)
     ========================================================================== -->
<nav class="pwa-bottom-nav" aria-label="Navigasi Utama">
    <div class="sidebar-brand d-none d-lg-flex align-items-center gap-3">
        <span class="brand-logo-box">
            <img src="<?= base_url('assets/icons/icon-192x192.png') ?>" alt="Logo SmartGrow" class="brand-logo-img">
        </span>
        <div>
            <div class="brand-title">Smart<span class="text-success">Grow</span></div>
            <small class="text-muted" style="font-size: 0.7rem; font-weight: 600;">Kebun Hidroponik Pintar</small>
        </div>
    </div>

    <div class="sidebar-menu-label d-none d-lg-block">MENU UTAMA</div>

    <div class="bottom-nav-grid">
        <button type="button" class="bottom-nav-item active" id="nav-beranda" onclick="handleBottomNav('beranda')">
            <i class="bi bi-house-door-fill"></i>
            <span>Beranda</span>
        </button>

        <button type="button" class="bottom-nav-item" id="nav-riwayat" onclick="handleBottomNav('riwayat')">
            <i class="bi bi-clock-history"></i>
            <span>Riwayat</span>
        </button>

        <button type="button" class="bottom-nav-item" id="nav-kontrol" onclick="handleBottomNav('kontrol')">
            <i class="bi bi-sliders"></i>
            <span>Kontrol</span>
        </button>

        <button type="button" class="bottom-nav-item" id="nav-pengaturan" onclick="handleBottomNav('pengaturan')">
            <i class="bi bi-gear"></i>
            <span>Pengaturan</span>
        </button>
    </div>

    <div class="sidebar-footer d-none d-lg-block mt-auto">
        <div class="sidebar-status-card">
            <div class="d-flex align-items-center justify-content-between mb-1">
                <span class="fw-bold" style="font-size: 0.74rem; color: var(--tp-ink);">Status Kebun</span>
                <span class="online-dot"></span>
            </div>
            <div style="font-size: 0.7rem; color: var(--tp-muted); line-height: 1.45;">
                Pemantauan otomatis aktif 24 jam
            </div>
        </div>
    </div>
</nav>
