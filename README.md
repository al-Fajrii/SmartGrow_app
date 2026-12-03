# SmartGrow IoT 🌱

Aplikasi pemantauan dan kontrol sistem hidroponik berbasis IoT.
Dibangun dengan **CodeIgniter 4** + **Capacitor Android** + **Supabase PostgreSQL**.

---

## Prasyarat

| Tool | Versi | Download |
|------|-------|----------|
| PHP | ≥ 8.1 | [php.net](https://www.php.net) / XAMPP |
| Composer | ≥ 2 | [getcomposer.org](https://getcomposer.org) |
| Node.js | ≥ 18 | [nodejs.org](https://nodejs.org) |
| JDK | 17 | [adoptium.net](https://adoptium.net) |
| Android SDK | ≥ 34 | Via Android Studio |

---

## Setup Awal (Anggota Baru)

### 1. Clone repository
```bash
git clone https://github.com/username/SmartGrow_app.git
cd SmartGrow_app
```

### 2. Install dependency PHP
```bash
composer install
```

### 3. Install dependency Node (Capacitor)
```bash
npm install
```

### 4. Buat file `.env`
```bash
copy .env.example .env
```
Lalu buka `.env` dan isi nilai berikut:
- `SUPABASE_URL` — dari Supabase Dashboard → Project Settings → API
- `SUPABASE_PUBLISHABLE_KEY` — anon/public key
- `SMARTGROW_DEVICE_TOKEN` — token perangkat IoT

### 5. Jalankan aplikasi (web)
Pastikan XAMPP Apache aktif, lalu buka:
```
http://localhost/SmartGrow_app/public
```

---

## Build APK Android

```bash
npm run apk:build
```

Script otomatis akan:
1. Naikkan versi Service Worker
2. Naikkan `versionCode` Android
3. Resize & salin ikon ke semua folder `mipmap-*`
4. Build bundle `mobile/www` dari view CI4
5. Sync ke Capacitor → compile APK via Gradle

File APK output: `SmartGrow-IoT-Prototype.apk`

> **Syarat:** JDK 17 di `C:\Users\<nama>\\.jdks\temurin-17` dan Android SDK di `%LOCALAPPDATA%\Android\Sdk`

---

## Struktur Folder Penting

```
SmartGrow_app/
├── app/
│   ├── Controllers/        # Logic utama (Home, Api)
│   ├── Models/             # SensorModel, PresetModel
│   └── Views/
│       ├── layouts/        # Template utama (main.php)
│       ├── menus/          # Beranda, Riwayat, Kontrol, Pengaturan
│       └── partials/       # Header, Bottom Nav
├── public/
│   └── assets/
│       ├── css/smartgrow.css
│       ├── js/smartgrow.js
│       └── icons/          # ← Ganti ikon di sini (192 & 512px)
├── scripts/
│   ├── build-apk.ps1       # Script build APK lengkap
│   └── build-mobile-www.php
├── android/                # Project Capacitor Android (di-generate)
├── .env.example            # Template konfigurasi ← salin ke .env
└── capacitor.config.json
```

---

## Mengganti Logo Aplikasi

1. Ganti file `public/assets/icons/icon-512x512.png` dengan logo baru (512×512 px PNG)
2. Jalankan `npm run apk:build` — logo otomatis di-resize ke semua ukuran Android

---

## Alur Kolaborasi

```
main        → branch stabil, hanya merge via Pull Request
dev         → branch pengembangan utama
feature/xxx → branch fitur baru (dari dev)
fix/xxx     → branch perbaikan bug (dari dev)
```

```bash
# Mulai fitur baru
git checkout dev
git pull
git checkout -b feature/nama-fitur

# Selesai, push dan buat Pull Request ke dev
git push origin feature/nama-fitur
```
