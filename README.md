# SmartGrow IoT 🌱

Aplikasi mobile pemantauan dan kontrol otomatis sistem hidroponik pintar berbasis **IoT Cloud**.  
Dibangun menggunakan **Capacitor Android (APK)** + **CodeIgniter 4 (UI & Hybrid Web)** + **Supabase PostgreSQL Cloud**, serta dilengkapi firmware siap pakai untuk **Prototype Fisik ESP32**.

---

## Arsitektur Sistem

```mermaid
flowchart LR
    ESP["Prototype Fisik ESP32<br/>(Sensor & Relay 4-Ch)"] <-->|"HTTPS REST + Token RLS"| SB[("Supabase Cloud<br/>PostgreSQL & RPC")]
    SB <-->|"Direct Cloud Sync"| APK["SmartGrow Android APK<br/>(Capacitor Mobile)"]
    SB <-->|"Hybrid Mode (Dev)"| WEB["Web / PWA Lokal<br/>(CodeIgniter 4)"]
```

- **Mandiri Tanpa Server Lokal:** File APK Android (`mobile/www`) berkomunikasi langsung ke **Supabase Cloud** menggunakan RPC 1-roundtrip (`get_dashboard_state`) dan PostgREST, sehingga aplikasi di ponsel tetap berjalan penuh tanpa perlu menyalakan XAMPP/server PHP.
- **Keamanan Perangkat (RLS + SHA-256 Token):** Pengiriman data sensor & perubahan kontrol dilindungi oleh *Row Level Security* dan verifikasi hash token perangkat melalui header `x-smartgrow-token`.

---

## Fitur Utama

1. **Pemantauan Real-Time 5 Parameter Air & Tanah**  
   Memantau keasaman **pH Air**, kepekatan nutrisi **TDS (ppm)**, **Suhu Air (°C)**, **Kelembaban Tanah (%)**, dan **Level Air Tandon** (`Safe`, `Low`, `Empty`) secara langsung.
2. **Grafik & Riwayat Dual-Rentang (24 Jam & 1 Bulan)**  
   Visualisasi grafik interaktif 3 mode (*pH & Suhu*, *Nutrisi*, *Kelembaban Tanah %*) untuk tren **24 Jam Terakhir** serta rekapitulasi rata-rata harian **1 Bulan (30 Hari)**.
3. **Katalog Preset Riset Mendalam & CRUD Preset Kustom + Fase HST**  
   Memisahkan rekomendasi preset teruji riset (**Selada**, **Pakcoy**, **Stroberi**) yang terkunci standar ilmiah dari **Preset Kustom Pengguna** (Tambah, Pilih, Edit, Hapus), lengkap dengan target kelembaban tanah, kalender *Hari Setelah Tanam (HST)*, hitung mundur panen, dan kurva TDS 3 fase otomatis (*Bibit → Remaja → Dewasa*).
4. **Kontrol Aktuator, Penyiraman Otomatis & Perawatan**
   - **Pompa Penyiraman & Air** dengan mode **AUTO** (menyiram otomatis saat kelembaban tanah turun di bawah batas minimum dengan histeresis aman), sakelar **MANUAL**, serta proteksi **Auto-Cutoff** saat air tandon habis (`Empty`).
   - **Jadwal Fotoperiode Lampu Tanam** otomatis sesuai jam WIB maupun kendali manual.
   - Mode otomatis **Pompa Dosing Nutrisi AB Mix** dan **Pompa Penstabil pH**.
   - **Pengingat Kuras Air Tandon** berkala (10/14/21/30 hari) untuk mencegah *nutrient lockout*.

---

## Prasyarat Pengembangan

| Kebutuhan | Versi | Kegunaan |
|-----------|-------|----------|
| PHP | ≥ 8.2 | Kompilasi bundle `mobile/www` & preview web lokal (XAMPP) |
| Composer | ≥ 2.x | Dependency CodeIgniter 4 |
| Node.js & npm | ≥ 18.x | CLI Capacitor Android |
| JDK (Temurin) | 17 | Kompilasi Gradle Android APK |
| Android SDK | ≥ 34 | Build APK via Android Studio / Command Line Tools |
| Arduino IDE / PlatformIO | Terbaru | Upload firmware ke mikrokontroler ESP32 fisik |

---

## Setup Awal Proyek

### 1. Clone & Install Dependency
```bash
git clone https://github.com/USERNAME/SmartGrow_app.git
cd SmartGrow_app
composer install
npm install
```

### 2. Setup Database Supabase Cloud
1. Buat project baru di [Supabase Dashboard](https://supabase.com/dashboard).
2. Buka menu **SQL Editor**, salin seluruh isi file [`database/supabase_schema.sql`](database/supabase_schema.sql), lalu klik **Run**.
3. Daftarkan ID perangkat dan token rahasia perangkat (ganti `YOUR_SECRET_TOKEN` sesuai keinginan) melalui **SQL Editor**:
   ```sql
   insert into public.devices (device_id, device_name, location)
   values ('SG-LITE-001', 'SmartGrow Hydroponic Node 01', 'Kebun Hidroponik Utama')
   on conflict (device_id) do nothing;

   insert into private.device_tokens (device_id, token_sha256)
   values (
     'SG-LITE-001',
     encode(pg_catalog.sha256(pg_catalog.convert_to('YOUR_SECRET_TOKEN', 'UTF8')), 'hex')
   )
   on conflict (device_id) do update set token_sha256 = excluded.token_sha256;
   ```

### 3. Konfigurasi File `.env`
```bash
copy .env.example .env
```
Isi variabel utama di dalam `.env`:
- `SUPABASE_URL` — Project URL dari *Supabase Dashboard → Project Settings → API*
- `SUPABASE_PUBLISHABLE_KEY` — Anon / Publishable Key Supabase
- `SMARTGROW_DEVICE_ID` — ID perangkat (default: `SG-LITE-001`)
- `SMARTGROW_DEVICE_TOKEN` — Token rahasia perangkat yang didaftarkan pada langkah 2

### 4. Menjalankan Preview Web Lokal (Opsional)
Aktifkan Apache pada XAMPP lalu akses `http://localhost/SmartGrow_app/public`, atau jalankan:
```bash
php spark serve
```

---

## Build APK Android

### Build Lokal (1 Perintah)
```bash
npm run apk:build
```
Script [`scripts/build-apk.ps1`](scripts/build-apk.ps1) secara otomatis akan:
1. Merender ulang seluruh ukuran ikon PWA & `mipmap-*` Android dari master [`public/assets/icons/logo-apk.png`](public/assets/icons/logo-apk.png).
2. Menaikkan versi cache Service Worker (`public/sw.js`) & `versionCode` Gradle.
3. Mengompilasi View ke bundle mandiri `mobile/www` dan menjalankan `npx cap sync android`.
4. Mengompilasi APK debug ke root proyek: `SmartGrow-IoT-Prototype.apk`.

> **Mengganti Logo Aplikasi:** Cukup ganti file `public/assets/icons/logo-apk.png` (disarankan PNG persegi minimal 512×512 px), lalu jalankan `npm run apk:build`.

### Build Otomatis via GitHub Actions (CI)
Workflow [`.github/workflows/build-android-apk.yml`](.github/workflows/build-android-apk.yml) akan mem-build artifact APK setiap kali ada *push* ke branch `main`. Pastikan **Repository Secrets** berikut sudah ditambahkan di *GitHub Settings → Secrets and variables → Actions*:
- `SUPABASE_URL`
- `SUPABASE_PUBLISHABLE_KEY`
- `SMARTGROW_DEVICE_ID`
- `SMARTGROW_DEVICE_TOKEN`

---

## Integrasi Prototype Fisik (ESP32)

Template kode mikrokontroler tersedia pada [`firmware/esp32_smartgrow/esp32_smartgrow.ino`](firmware/esp32_smartgrow/esp32_smartgrow.ino).

### Pemetaan Pin (Pinout) ESP32

| Komponen Perangkat Keras | Pin ESP32 | Catatan Rangkaian Fisik |
|--------------------------|-----------|-------------------------|
| Sensor Kelembaban Tanah Kapasitif (v1.2 / v2.0) | `GPIO 32` | Wajib jalur **ADC1** (aman Wi-Fi & tahan korosi) |
| Sensor pH Analog (PH-4502C / Gravity pH) | `GPIO 34` | Wajib jalur **ADC1** (aman saat Wi-Fi aktif) |
| Sensor Nutrisi Analog (Gravity TDS v1.0) | `GPIO 35` | Wajib jalur **ADC1** + kompensasi suhu otomatis |
| Sensor Suhu Air Waterproof (DS18B20) | `GPIO 4` | Pasang resistor *pull-up* `4.7 kΩ` antara DATA & `3.3V` |
| Float Switch Atas (*Water Low*) | `GPIO 18` | Hubungkan ke `GND` (menggunakan `INPUT_PULLUP` internal) |
| Float Switch Dasar (*Water Empty*) | `GPIO 19` | Hubungkan ke `GND` (memicu *auto-cutoff* pompa saat habis) |
| Relay Ch 1 — Pompa Penyiraman & Sirkulasi Air | `GPIO 26` | Mode AUTO (histeresis kelembaban tanah) & sakelar MANUAL |
| Relay Ch 2 — Lampu Tanam (*Grow Light*) | `GPIO 27` | Mendukung jadwal jam WIB (NTP) & sakelar manual APK |
| Relay Ch 3 — Pompa Peristaltik Nutrisi AB Mix | `GPIO 14` | Menyuntik bertahap otomatis bila `TDS < min_tds` |
| Relay Ch 4 — Pompa Peristaltik Penstabil pH | `GPIO 13` | Menyuntik bertahap otomatis bila pH di luar rentang ideal |

### Langkah Upload ke ESP32
1. Buka Arduino IDE, pastikan board **ESP32 by Espressif Systems** sudah terpasang.
2. Install library berikut melalui *Library Manager*:
   - `ArduinoJson` (v7.x oleh Benoit Blanchon)
   - `OneWire` (oleh Paul Stoffregen)
   - `DallasTemperature` (oleh Miles Burton)
3. Salin file [`firmware/esp32_smartgrow/secrets.example.h`](firmware/esp32_smartgrow/secrets.example.h) menjadi `firmware/esp32_smartgrow/secrets.h`, lalu isi SSID Wi-Fi, URL/Key Supabase, dan `DEVICE_TOKEN` (file `secrets.h` otomatis di-ignore oleh Git).
4. Sesuaikan konstanta kalibrasi `PH7_VOLTAGE`, `PH_VOLT_PER_UNIT`, `TDS_CALIBRATION_FACTOR`, dan tipe modul relay `RELAY_ACTIVE_LOW` sesuai komponen fisik yang dirakit, lalu unggah ke ESP32.

---

## Struktur Direktori Proyek

```text
SmartGrow_app/
├── .github/workflows/          # CI otomatis build APK Android di GitHub Actions
├── android/                    # Project native Capacitor Android
├── app/
│   ├── Config/                 # Konfigurasi aplikasi & routing API
│   ├── Controllers/            # Controller hybrid web & endpoint telemetri
│   ├── Libraries/              # Klien REST/RPC Supabase (SupabaseClient.php)
│   ├── Models/                 # Model Sensor, Preset & HST, Kontrol, Threshold
│   └── Views/                  # Sumber komponen UI (Beranda, Riwayat, Kontrol, Pengaturan)
├── database/
│   └── supabase_schema.sql     # Skema lengkap PostgreSQL, RLS, Trigger & RPC Supabase
├── firmware/
│   └── esp32_smartgrow/        # Firmware Arduino ESP32 untuk prototype fisik + template secrets
├── public/
│   ├── assets/                 # CSS modular, JS utama (smartgrow.js), & master ikon
│   ├── manifest.json           # Konfigurasi PWA
│   └── sw.js                   # Service Worker
├── scripts/
│   ├── build-apk.ps1           # Script otomatisasi penuh build APK Android
│   └── build-mobile-www.php    # Generator bundle statis mandiri (mobile/www)
├── .env.example                # Template variabel environment
├── capacitor.config.json       # Konfigurasi wrapper Capacitor
└── package.json                # Daftar script npm & dependency Capacitor
```

---

## Alur Kolaborasi Git

- `main` — Branch rilis stabil (hanya menerima *merge* melalui Pull Request).
- `dev` — Branch integrasi pengembangan tim.
- `feature/<nama-fitur>` / `fix/<nama-perbaikan>` — Branch pengerjaan fitur atau perbaikan bug.

```bash
git checkout -b feature/nama-fitur
git add .
git commit -m "feat: deskripsi perubahan"
git push origin feature/nama-fitur
```
