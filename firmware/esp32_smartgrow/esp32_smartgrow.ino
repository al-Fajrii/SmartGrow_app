#include <WiFi.h>
#include <WiFiClientSecure.h>
#include <HTTPClient.h>
#include <ArduinoJson.h>
#include <OneWire.h>
#include <DallasTemperature.h>
#include <time.h>

// ============================================================================
// SMARTGROW IoT — Firmware Prototype Fisik ESP32 <-> Mobile APK (Supabase)
// Library wajib di Arduino IDE / PlatformIO:
//   1. ArduinoJson (by Benoit Blanchon, v7.x)
//   2. OneWire (by Paul Stoffregen)
//   3. DallasTemperature (by Miles Burton)
// ============================================================================

#if __has_include("secrets.h")
  #include "secrets.h"
#endif

#ifndef WIFI_SSID
  #define WIFI_SSID     "NAMA_WIFI_ANDA"
#endif
#ifndef WIFI_PASSWORD
  #define WIFI_PASSWORD "PASSWORD_WIFI_ANDA"
#endif
#ifndef SUPABASE_URL
  #define SUPABASE_URL  "https://your_project_ref.supabase.co"
#endif
#ifndef SUPABASE_KEY
  #define SUPABASE_KEY  "your_supabase_publishable_anon_key"
#endif
#ifndef DEVICE_ID
  #define DEVICE_ID     "SG-LITE-001"
#endif
#ifndef DEVICE_TOKEN
  #define DEVICE_TOKEN  "your_device_secret_token"
#endif

// ============================================================================
// KONFIGURASI PIN SENSOR & AKTUATOR FISIK ESP32
// Catatan: Gunakan pin ADC1 (GPIO 32-39) untuk sensor analog agar tidak bentrok
// dengan modul Wi-Fi ESP32 (ADC2 tidak aktif saat Wi-Fi menyala).
// ============================================================================
constexpr int PIN_SOIL_MOISTURE   = 32; // Modul Capacitive Soil Moisture v1.2 (0-100%) -> ADC1
constexpr int PIN_PH_SENSOR       = 34; // Modul pH Analog (PH-4502C / Gravity pH) -> ADC1
constexpr int PIN_TDS_SENSOR      = 35; // Modul Gravity Analog TDS Meter -> ADC1
constexpr int PIN_DS18B20         = 4;  // Sensor Suhu Air DS18B20 (+ resistor pull-up 4.7k ke 3.3V)
constexpr int PIN_FLOAT_LOW       = 18; // Float Switch Atas (Air Menipis) -> GND (INPUT_PULLUP)
constexpr int PIN_FLOAT_EMPTY     = 19; // Float Switch Dasar (Air Habis)  -> GND (INPUT_PULLUP)

constexpr int PIN_RELAY_PUMP      = 26; // Ch 1: Pompa Sirkulasi Air Tandon
constexpr int PIN_RELAY_LIGHT     = 27; // Ch 2: Lampu Tanam (Grow Light)
constexpr int PIN_RELAY_DOSER_TDS = 14; // Ch 3: Pompa Peristaltik Nutrisi AB Mix
constexpr int PIN_RELAY_DOSER_PH  = 13; // Ch 4: Pompa Peristaltik Penstabil pH

// Modul Relay Optocoupler 4-Channel fisik umumnya Active-LOW (LOW = Nyala, HIGH = Mati).
// Ubah ke false jika menggunakan modul SSR / MOSFET Active-HIGH.
constexpr bool RELAY_ACTIVE_LOW = true;
constexpr int  RELAY_ON         = RELAY_ACTIVE_LOW ? LOW : HIGH;
constexpr int  RELAY_OFF        = RELAY_ACTIVE_LOW ? HIGH : LOW;

// ============================================================================
// PARAMETER KALIBRASI SENSOR FISIK & INTERVAL SINKRONISASI
// ============================================================================
constexpr float ADC_REF_VOLTAGE         = 3.30f;
constexpr float ADC_MAX_COUNTS          = 4095.0f;
constexpr int   ADC_SAMPLE_COUNT        = 15;

// Kalibrasi pH: sesuaikan tegangan saat probe dicelup ke larutan buffer pH 7.00 & pH 4.01
constexpr float PH7_VOLTAGE             = 2.50f;  // Tegangan output modul pada pH 7.0
constexpr float PH_VOLT_PER_UNIT        = -0.18f; // Perubahan tegangan per kenaikan 1 unit pH

// Kalibrasi TDS: sesuaikan faktor pengali dengan larutan kalibrasi TDS (misal 500 / 1000 ppm)
constexpr float TDS_CALIBRATION_FACTOR  = 1.00f;

// Kalibrasi Capacitive Soil Moisture v1.2 (ADC 12-bit: nilai kering di udara > nilai basah di air)
constexpr int   SOIL_ADC_AIR_DRY        = 3100;  // Nilai ADC saat probe kering di udara
constexpr int   SOIL_ADC_WATER_WET      = 1350;  // Nilai ADC saat probe dicelup air (100% basah)

// Interval operasional sistem fisik (ms)
constexpr unsigned long DEFAULT_SYNC_MS = 5000;   // Sinkronisasi sakelar & preset APK default
constexpr unsigned long TELEMETRY_MS    = 15000;  // Pengiriman rutin data sensor ke Supabase
constexpr unsigned long DOSING_PULSE_MS = 1500;   // Durasi suntikan pompa peristaltik (1.5 detik)
constexpr unsigned long DOSING_WAIT_MS  = 180000; // Jeda aduk tandon 3 menit antar suntikan otomatis

OneWire oneWire(PIN_DS18B20);
DallasTemperature tempSensor(&oneWire);

struct SmartGrowState {
  bool          pumpOn            = true;
  bool          pumpAuto          = true;
  bool          growLightOn       = false;
  bool          growLightAuto     = true;
  int           lightOnHour       = 6;
  int           lightOffHour      = 20;
  bool          nutrientDoserAuto = true;
  bool          phAdjusterAuto    = true;
  bool          autoCutoffPump    = true;
  unsigned long pollIntervalMs    = DEFAULT_SYNC_MS;

  String        activePreset      = "selada";
  float         minPh             = 5.50f;
  float         maxPh             = 6.50f;
  int           minTds            = 500;
  int           maxTds            = 800;
  float         minTemp           = 18.0f;
  float         maxTemp           = 28.0f;
  float         minMoisture       = 60.0f;
  float         maxMoisture       = 80.0f;
} state;

bool autoIrrigationActive = false;

unsigned long lastSyncMs      = 0;
unsigned long lastTelemetryMs = 0;
unsigned long lastTdsDoseMs   = 0;
unsigned long lastPhDoseMs    = 0;

float  prevPh       = -99.0f;
int    prevTds      = -999;
float  prevTemp     = -99.0f;
float  prevMoisture = -99.0f;
String prevWl       = "";

// ============================================================================
// FILTER MEDIAN ADC & PEMBACAAN SENSOR FISIK
// ============================================================================
float readFilteredVoltage(int pin) {
  int samples[ADC_SAMPLE_COUNT];
  for (int i = 0; i < ADC_SAMPLE_COUNT; i++) {
    samples[i] = analogRead(pin);
    delay(8);
  }
  for (int i = 0; i < ADC_SAMPLE_COUNT - 1; i++) {
    for (int j = i + 1; j < ADC_SAMPLE_COUNT; j++) {
      if (samples[j] < samples[i]) {
        int tmp    = samples[i];
        samples[i] = samples[j];
        samples[j] = tmp;
      }
    }
  }
  int medianAdc = samples[ADC_SAMPLE_COUNT / 2];
  return (medianAdc / ADC_MAX_COUNTS) * ADC_REF_VOLTAGE;
}

float readWaterTempC() {
  tempSensor.requestTemperatures();
  float t = tempSensor.getTempCByIndex(0);
  if (t == DEVICE_DISCONNECTED_C || t < -10.0f || t > 60.0f) {
    return 25.0f; // Suhu kompensasi default jika sensor belum terpasang
  }
  return roundf(t * 10.0f) / 10.0f;
}

float readPhSensor() {
  float voltage = readFilteredVoltage(PIN_PH_SENSOR);
  float ph      = 7.00f + ((voltage - PH7_VOLTAGE) / PH_VOLT_PER_UNIT);
  if (ph < 0.0f)  ph = 0.0f;
  if (ph > 14.0f) ph = 14.0f;
  return roundf(ph * 100.0f) / 100.0f;
}

int readTdsSensor(float tempC) {
  float voltage    = readFilteredVoltage(PIN_TDS_SENSOR);
  float tempCoeff  = 1.0f + 0.02f * (tempC - 25.0f);
  float compVolt   = voltage / tempCoeff;
  float tdsRaw     = (133.42f * compVolt * compVolt * compVolt
                    - 255.86f * compVolt * compVolt
                    + 857.39f * compVolt) * 0.5f * TDS_CALIBRATION_FACTOR;
  if (tdsRaw < 0.0f)    tdsRaw = 0.0f;
  if (tdsRaw > 5000.0f) tdsRaw = 5000.0f;
  return (int)roundf(tdsRaw);
}

float readSoilMoisturePct() {
  int samples[ADC_SAMPLE_COUNT];
  for (int i = 0; i < ADC_SAMPLE_COUNT; i++) {
    samples[i] = analogRead(PIN_SOIL_MOISTURE);
    delay(6);
  }
  for (int i = 0; i < ADC_SAMPLE_COUNT - 1; i++) {
    for (int j = i + 1; j < ADC_SAMPLE_COUNT; j++) {
      if (samples[j] < samples[i]) {
        int tmp    = samples[i];
        samples[i] = samples[j];
        samples[j] = tmp;
      }
    }
  }
  int medianAdc = samples[ADC_SAMPLE_COUNT / 2];
  float pct = ((float)(SOIL_ADC_AIR_DRY - medianAdc) / (float)(SOIL_ADC_AIR_DRY - SOIL_ADC_WATER_WET)) * 100.0f;
  if (pct < 0.0f)   pct = 0.0f;
  if (pct > 100.0f) pct = 100.0f;
  return roundf(pct * 10.0f) / 10.0f;
}

String readWaterLevel() {
  // Float switch terhubung ke GND (INPUT_PULLUP): LOW = sakelar tertutup (terpicu)
  bool isEmptyTriggered = (digitalRead(PIN_FLOAT_EMPTY) == LOW);
  bool isLowTriggered   = (digitalRead(PIN_FLOAT_LOW) == LOW);

  if (isEmptyTriggered) return "Empty";
  if (isLowTriggered)   return "Low";
  return "Safe";
}

// ============================================================================
// EVALUASI JADWAL FOTOPERIODE LAMPU TANAM (ZONA WAKTU WIB / UTC+7)
// ============================================================================
bool resolveEffectiveLightState() {
  if (!state.growLightAuto) {
    return state.growLightOn;
  }

  struct tm timeinfo;
  if (!getLocalTime(&timeinfo, 50)) {
    return state.growLightOn; // Fallback ke state terakhir di DB jika NTP belum sinkron
  }

  int curHour = timeinfo.tm_hour;
  int onH     = state.lightOnHour;
  int offH    = state.lightOffHour;

  if (onH == offH) return true;
  if (onH < offH)  return (curHour >= onH && curHour < offH);
  return (curHour >= onH || curHour < offH);
}

// ============================================================================
// KOMUNIKASI DUA ARAH DENGAN SUPABASE CLOUD (REST API)
// ============================================================================
void addSupabaseHeaders(HTTPClient& http, bool includeWriteToken = false) {
  http.addHeader("apikey", SUPABASE_KEY);
  http.addHeader("Authorization", String("Bearer ") + SUPABASE_KEY);
  http.addHeader("Accept", "application/json");
  if (includeWriteToken) {
    http.addHeader("Content-Type", "application/json");
    http.addHeader("x-smartgrow-token", DEVICE_TOKEN);
  }
}

void syncFromMobileApk() {
  if (WiFi.status() != WL_CONNECTED) return;

  WiFiClientSecure client;
  client.setInsecure();
  HTTPClient http;

  // 1. Ambil status kontrol aktuator, mode siram otomatis, & jadwal lampu dari APK
  String ctrlUrl = String(SUPABASE_URL) + "/rest/v1/device_controls?device_id=eq." + DEVICE_ID
                 + "&select=pump_on,pump_auto,grow_light_on,grow_light_auto,light_on_hour,light_off_hour,"
                 + "nutrient_doser_auto,ph_adjuster_auto,auto_cutoff_pump,poll_interval_ms&limit=1";
  if (http.begin(client, ctrlUrl)) {
    addSupabaseHeaders(http, false);
    if (http.GET() == 200) {
      JsonDocument doc;
      if (!deserializeJson(doc, http.getString()) && doc.is<JsonArray>() && doc.size() > 0) {
        JsonObject c            = doc[0];
        state.pumpOn            = c["pump_on"] | true;
        state.pumpAuto          = c["pump_auto"].isNull() ? true : (bool)c["pump_auto"];
        state.growLightOn       = c["grow_light_on"] | false;
        state.growLightAuto     = c["grow_light_auto"] | true;
        state.lightOnHour       = c["light_on_hour"] | 6;
        state.lightOffHour      = c["light_off_hour"] | 20;
        state.nutrientDoserAuto = c["nutrient_doser_auto"] | true;
        state.phAdjusterAuto    = c["ph_adjuster_auto"] | true;
        state.autoCutoffPump    = c["auto_cutoff_pump"] | true;
        unsigned long dbPoll    = c["poll_interval_ms"] | DEFAULT_SYNC_MS;
        if (dbPoll >= 3000 && dbPoll <= 30000) {
          state.pollIntervalMs = dbPoll;
        }
      }
    }
    http.end();
  }

  // 2. Ambil target ambang batas tanaman (termasuk kelembaban tanah) & fase HST aktif dari APK
  String thUrl = String(SUPABASE_URL) + "/rest/v1/device_thresholds?device_id=eq." + DEVICE_ID
               + "&select=preset_key,active_preset_slug,min_ph,max_ph,min_tds,max_tds,min_temp,max_temp,min_moisture,max_moisture&limit=1";
  if (http.begin(client, thUrl)) {
    addSupabaseHeaders(http, false);
    if (http.GET() == 200) {
      JsonDocument doc;
      if (!deserializeJson(doc, http.getString()) && doc.is<JsonArray>() && doc.size() > 0) {
        JsonObject t       = doc[0];
        const char* slug   = t["active_preset_slug"] | t["preset_key"] | "selada";
        state.activePreset = String(slug);
        state.minPh        = t["min_ph"] | 5.50f;
        state.maxPh        = t["max_ph"] | 6.50f;
        state.minTds       = t["min_tds"] | 500;
        state.maxTds       = t["max_tds"] | 800;
        state.minTemp      = t["min_temp"] | 18.0f;
        state.maxTemp      = t["max_temp"] | 28.0f;
        state.minMoisture  = t["min_moisture"] | 60.0f;
        state.maxMoisture  = t["max_moisture"] | 80.0f;
      }
    }
    http.end();
  }

  Serial.printf("[SYNC APK] Preset=%s (pH %.1f-%.1f | %d-%d ppm | Tanah %.0f-%.0f%%) | ModePompa=%s | Lampu=%s\n",
                state.activePreset.c_str(), state.minPh, state.maxPh, state.minTds, state.maxTds,
                state.minMoisture, state.maxMoisture,
                state.pumpAuto ? "AUTO" : (state.pumpOn ? "MANUAL-ON" : "MANUAL-OFF"),
                resolveEffectiveLightState() ? "ON" : "OFF");
}

void sendTelemetryToApk(float ph, int tds, float tempC, float soilMoisture, const String& waterLevel) {
  if (WiFi.status() != WL_CONNECTED) return;

  WiFiClientSecure client;
  client.setInsecure();
  HTTPClient http;

  String postUrl = String(SUPABASE_URL) + "/rest/v1/sensor_logs";
  if (http.begin(client, postUrl)) {
    addSupabaseHeaders(http, true);
    http.addHeader("Prefer", "return=minimal");

    JsonDocument body;
    body["device_id"]     = DEVICE_ID;
    body["ph_value"]      = serialized(String(ph, 2));
    body["tds_value"]     = tds;
    body["temperature"]   = serialized(String(tempC, 2));
    body["soil_moisture"] = serialized(String(soilMoisture, 1));
    body["water_level"]   = waterLevel;

    String payload;
    serializeJson(body, payload);
    int httpCode = http.POST(payload);

    Serial.printf("[TELEMETRI] pH=%.2f | TDS=%d ppm | Suhu=%.1fC | Tanah=%.0f%% | Air=%s -> HTTP %d\n",
                  ph, tds, tempC, soilMoisture, waterLevel.c_str(), httpCode);
    http.end();
  }
}

// ============================================================================
// KONTROL RELAY & OTOMASI POMPA DOSING
// ============================================================================
void pulseDosingPump(int relayPin, const char* pumpLabel) {
  Serial.printf(">>> [DOSING OTOMATIS] Mengaktifkan %s selama %.1f detik\n",
                pumpLabel, DOSING_PULSE_MS / 1000.0f);
  digitalWrite(relayPin, RELAY_ON);
  delay(DOSING_PULSE_MS);
  digitalWrite(relayPin, RELAY_OFF);
}

void runHardwareControl(float ph, int tds, float soilMoisture, const String& waterLevel) {
  bool allowPump = state.pumpOn;

  // Histeresis penyiraman otomatis berdasarkan sensor kelembaban tanah ketika mode AUTO aktif
  if (state.pumpAuto) {
    if (soilMoisture < state.minMoisture) {
      autoIrrigationActive = true;
    } else if (soilMoisture >= state.maxMoisture) {
      autoIrrigationActive = false;
    }
    allowPump = autoIrrigationActive || state.pumpOn;
  } else {
    autoIrrigationActive = false;
  }

  if (waterLevel == "Empty" && state.autoCutoffPump) {
    allowPump            = false;
    autoIrrigationActive = false;
    Serial.println("!!! [PROTEKSI] Tandon air kosong (Empty)! Pompa penyiraman dimatikan otomatis.");
  }

  bool lightShouldOn = resolveEffectiveLightState();

  digitalWrite(PIN_RELAY_PUMP,  allowPump ? RELAY_ON : RELAY_OFF);
  digitalWrite(PIN_RELAY_LIGHT, lightShouldOn ? RELAY_ON : RELAY_OFF);

  // Jangan jalankan pompa dosing bila sirkulasi air mati atau tandon kosong
  if (!allowPump || waterLevel == "Empty") return;

  unsigned long now = millis();

  if (state.nutrientDoserAuto && tds < state.minTds) {
    if (lastTdsDoseMs == 0 || (now - lastTdsDoseMs >= DOSING_WAIT_MS)) {
      pulseDosingPump(PIN_RELAY_DOSER_TDS, "Pompa Nutrisi AB Mix");
      lastTdsDoseMs = now;
    }
  }

  if (state.phAdjusterAuto && (ph > state.maxPh || ph < state.minPh)) {
    if (lastPhDoseMs == 0 || (now - lastPhDoseMs >= DOSING_WAIT_MS)) {
      pulseDosingPump(PIN_RELAY_DOSER_PH, "Pompa Penstabil pH");
      lastPhDoseMs = now;
    }
  }
}

// ============================================================================
// SETUP & LOOP UTAMA
// ============================================================================
void setup() {
  Serial.begin(115200);
  analogReadResolution(12);
  analogSetAttenuation(ADC_11db); // Rentang baca ADC penuh hingga ~3.3V

  pinMode(PIN_FLOAT_LOW, INPUT_PULLUP);
  pinMode(PIN_FLOAT_EMPTY, INPUT_PULLUP);

  pinMode(PIN_RELAY_PUMP, OUTPUT);
  pinMode(PIN_RELAY_LIGHT, OUTPUT);
  pinMode(PIN_RELAY_DOSER_TDS, OUTPUT);
  pinMode(PIN_RELAY_DOSER_PH, OUTPUT);

  // Pastikan seluruh relay dalam keadaan aman (OFF) saat booting
  digitalWrite(PIN_RELAY_PUMP, RELAY_OFF);
  digitalWrite(PIN_RELAY_LIGHT, RELAY_OFF);
  digitalWrite(PIN_RELAY_DOSER_TDS, RELAY_OFF);
  digitalWrite(PIN_RELAY_DOSER_PH, RELAY_OFF);

  tempSensor.begin();

  Serial.println("====================================================");
  Serial.println("  SMARTGROW IoT — NODE PROTOTYPE FISIK ESP32");
  Serial.println("====================================================");
  Serial.printf("Menghubungkan ke Wi-Fi %s", WIFI_SSID);

  WiFi.mode(WIFI_STA);
  WiFi.begin(WIFI_SSID, WIFI_PASSWORD);
  while (WiFi.status() != WL_CONNECTED) {
    delay(400);
    Serial.print(".");
  }
  Serial.println("\nWi-Fi Terhubung! IP: " + WiFi.localIP().toString());

  // Sinkronisasi jam WIB (UTC+7) via NTP untuk jadwal otomatis lampu tanam
  configTime(7 * 3600, 0, "pool.ntp.org", "time.nist.gov");

  syncFromMobileApk();
}

void loop() {
  if (WiFi.status() != WL_CONNECTED) {
    WiFi.reconnect();
    delay(2000);
    return;
  }

  unsigned long now = millis();

  float  tempC    = readWaterTempC();
  float  ph       = readPhSensor();
  int    tds      = readTdsSensor(tempC);
  float  moisture = readSoilMoisturePct();
  String wl       = readWaterLevel();

  bool significantChange = (fabs(ph - prevPh) >= 0.15f)
                        || (abs(tds - prevTds) >= 35)
                        || (fabs(tempC - prevTemp) >= 0.5f)
                        || (fabs(moisture - prevMoisture) >= 3.0f)
                        || (wl != prevWl);

  if (now - lastSyncMs >= state.pollIntervalMs) {
    lastSyncMs = now;
    syncFromMobileApk();
    runHardwareControl(ph, tds, moisture, wl);
  }

  if ((significantChange && (now - lastTelemetryMs >= 4000)) || (now - lastTelemetryMs >= TELEMETRY_MS)) {
    lastTelemetryMs = now;
    prevPh          = ph;
    prevTds         = tds;
    prevTemp        = tempC;
    prevMoisture    = moisture;
    prevWl          = wl;
    sendTelemetryToApk(ph, tds, tempC, moisture, wl);
    runHardwareControl(ph, tds, moisture, wl);
  }

  delay(500);
}
