<?php

namespace App\Libraries;

use CurlHandle;
use DateTimeImmutable;
use DateTimeZone;
use RuntimeException;

/**
 * Klien cepat Supabase Data API (PostgREST HTTPS) dengan IPv4 Keep-Alive & dukungan RPC tunggal.
 */
class SupabaseClient
{
    private static ?CurlHandle $sharedCurl = null;

    private string $baseUrl;
    private string $apiKey;
    private string $deviceToken;
    private int $timeoutSeconds;

    public function __construct(?string $customToken = null)
    {
        $this->baseUrl = rtrim((string) env('SUPABASE_URL', ''), '/');
        $secretKey     = trim((string) env('SUPABASE_SECRET_KEY', ''));
        $pubKey        = trim((string) env('SUPABASE_PUBLISHABLE_KEY', ''));
        $this->apiKey  = $secretKey !== '' ? $secretKey : $pubKey;

        $envToken             = trim((string) env('SMARTGROW_DEVICE_TOKEN', ''));
        $this->deviceToken    = ($customToken !== null && trim($customToken) !== '') ? trim($customToken) : $envToken;
        $this->timeoutSeconds = 12;
    }

    /**
     * Cek apakah koneksi TCP PostgreSQL langsung (CI4 Postgre driver) siap dipakai.
     */
    public static function canUseDirectDatabase(): bool
    {
        if (defined('ENVIRONMENT') && ENVIRONMENT === 'testing') {
            return true;
        }

        $driver   = strtolower((string) env('database.default.DBDriver', 'Postgre'));
        $password = trim((string) env('database.default.password', ''));

        if ($driver === 'postgre') {
            return $password !== '' && extension_loaded('pgsql');
        }

        return $driver !== '';
    }

    public function isConfigured(): bool
    {
        return $this->baseUrl !== '' && $this->apiKey !== '';
    }

    /**
     * Format timestamp ISO-8601 / PostgreSQL menjadi Y-m-d H:i:s zona Asia/Jakarta (WIB).
     */
    public static function formatLocalTimestamp(?string $raw): ?string
    {
        if ($raw === null || trim($raw) === '') {
            return null;
        }

        try {
            $dt = new DateTimeImmutable($raw);

            return $dt->setTimezone(new DateTimeZone('Asia/Jakarta'))->format('Y-m-d H:i:s');
        } catch (\Throwable $e) {
            return $raw;
        }
    }

    /**
     * Panggil fungsi RPC PostgreSQL (misal: get_dashboard_state) dalam 1 HTTP roundtrip.
     *
     * @param array<string, scalar> $params
     * @return array<string, mixed>|null
     */
    public function rpc(string $functionName, array $params = [], string $method = 'GET'): ?array
    {
        $upperMethod = strtoupper($method);
        if ($upperMethod === 'GET') {
            $qs       = http_build_query($params);
            $endpoint = '/rest/v1/rpc/' . rawurlencode($functionName) . ($qs !== '' ? '?' . $qs : '');
            $decoded  = $this->request('GET', $endpoint);
        } else {
            $endpoint = '/rest/v1/rpc/' . rawurlencode($functionName);
            $decoded  = $this->request('POST', $endpoint, $params);
        }

        return is_array($decoded) ? $decoded : null;
    }

    /**
     * SELECT rows dari tabel PostgREST.
     *
     * @param array<string, string|int> $queryParams
     * @return list<object>
     */
    public function select(string $table, array $queryParams = []): array
    {
        $queryString = http_build_query($queryParams);
        $endpoint    = '/rest/v1/' . rawurlencode($table) . ($queryString !== '' ? '?' . $queryString : '');

        $decoded = $this->request('GET', $endpoint);
        if (! is_array($decoded)) {
            return [];
        }

        $objects = [];
        foreach ($decoded as $row) {
            if (is_array($row)) {
                $objects[] = (object) $row;
            }
        }

        return $objects;
    }

    /**
     * INSERT baris baru ke tabel PostgREST.
     *
     * @param array<string, mixed> $payload
     */
    public function insert(string $table, array $payload): ?object
    {
        $endpoint = '/rest/v1/' . rawurlencode($table);
        $decoded  = $this->request('POST', $endpoint, $payload, [
            'Prefer: return=representation',
        ]);

        if (is_array($decoded) && isset($decoded[0]) && is_array($decoded[0])) {
            return (object) $decoded[0];
        }

        return null;
    }

    /**
     * Atomic UPSERT berdasarkan kolom unik (misal: on_conflict=device_id).
     *
     * @param array<string, mixed> $payload
     */
    public function upsert(string $table, array $payload, string $conflictColumn = 'device_id'): ?object
    {
        $endpoint = '/rest/v1/' . rawurlencode($table) . '?on_conflict=' . rawurlencode($conflictColumn);
        $decoded  = $this->request('POST', $endpoint, $payload, [
            'Prefer: resolution=merge-duplicates,return=representation',
        ]);

        if (is_array($decoded) && isset($decoded[0]) && is_array($decoded[0])) {
            return (object) $decoded[0];
        }

        return null;
    }

    /**
     * PATCH (Update) baris berdasarkan filter query PostgREST.
     *
     * @param array<string, string> $filters
     * @param array<string, mixed>  $payload
     */
    public function patch(string $table, array $filters, array $payload): ?object
    {
        $qs       = http_build_query($filters);
        $endpoint = '/rest/v1/' . rawurlencode($table) . ($qs !== '' ? '?' . $qs : '');
        $decoded  = $this->request('PATCH', $endpoint, $payload, [
            'Prefer: return=representation',
        ]);

        if (is_array($decoded) && isset($decoded[0]) && is_array($decoded[0])) {
            return (object) $decoded[0];
        }

        return null;
    }

    /**
     * Eksekusi HTTP cURL ke Supabase PostgREST dengan reuse koneksi TLS & paksa IPv4.
     *
     * @param array<string, mixed>|null $body
     * @param list<string>              $extraHeaders
     * @return mixed
     */
    private function request(string $method, string $endpoint, ?array $body = null, array $extraHeaders = [])
    {
        if (! $this->isConfigured()) {
            throw new RuntimeException('Konfigurasi SUPABASE_URL / SUPABASE_PUBLISHABLE_KEY belum diisi di .env');
        }

        if (self::$sharedCurl === null) {
            $handle = curl_init();
            if ($handle === false) {
                throw new RuntimeException('Gagal menginisialisasi koneksi cURL ke Supabase.');
            }
            self::$sharedCurl = $handle;
        } else {
            curl_reset(self::$sharedCurl);
        }

        $ch          = self::$sharedCurl;
        $upperMethod = strtoupper($method);
        $url         = $this->baseUrl . $endpoint;

        $headers = [
            'Accept: application/json',
            'apikey: ' . $this->apiKey,
            'Authorization: Bearer ' . $this->apiKey,
        ];

        // Header token hanya diperlukan untuk operasi tulis (POST/PUT/PATCH/DELETE)
        if ($upperMethod !== 'GET' && $this->deviceToken !== '') {
            $headers[] = 'x-smartgrow-token: ' . $this->deviceToken;
        }

        if ($body !== null) {
            $headers[] = 'Content-Type: application/json';
        }

        foreach ($extraHeaders as $header) {
            $headers[] = $header;
        }

        $options = [
            CURLOPT_URL            => $url,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CUSTOMREQUEST  => $upperMethod,
            CURLOPT_HTTPHEADER     => $headers,
            CURLOPT_TIMEOUT        => $this->timeoutSeconds,
            CURLOPT_CONNECTTIMEOUT => 5,
            CURLOPT_IPRESOLVE      => CURL_IPRESOLVE_V4, // Hindari delay fallback IPv6 2.6 detik di jaringan ISP
            CURLOPT_TCP_KEEPALIVE  => 1,
            CURLOPT_TCP_KEEPIDLE   => 30,
            CURLOPT_TCP_KEEPINTVL  => 15,
        ];

        if ($body !== null) {
            $options[CURLOPT_POSTFIELDS] = json_encode($body, JSON_UNESCAPED_UNICODE);
        }

        curl_setopt_array($ch, $options);
        $rawResponse = curl_exec($ch);
        $httpCode    = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $curlError   = curl_error($ch);

        if ($rawResponse === false) {
            throw new RuntimeException('Koneksi ke Supabase gagal: ' . $curlError);
        }

        $decoded = json_decode((string) $rawResponse, true);

        if ($httpCode >= 400) {
            $errMsg = is_array($decoded) && isset($decoded['message'])
                ? (string) $decoded['message']
                : 'HTTP ' . $httpCode;

            throw new RuntimeException('Supabase API Error: ' . $errMsg);
        }

        return $decoded;
    }
}
