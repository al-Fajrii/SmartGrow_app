<?php

namespace Config;

use CodeIgniter\Config\BaseConfig;

class App extends BaseConfig
{
    /**
     * Base Site URL (dinamis mengikuti host akses: localhost, IP Wi-Fi LAN, maupun domain HTTPS)
     */
    public string $baseURL = 'http://localhost:8080/';

    /**
     * @var list<string>
     */
    public array $allowedHostnames = [];

    /**
     * Gunakan index.php untuk route controller (site_url) agar berjalan mulus di subfolder Apache XAMPP maupun spark serve
     */
    public string $indexPage = 'index.php';

    public string $uriProtocol = 'REQUEST_URI';

    public string $permittedURIChars = 'a-z 0-9~%.:_\-';

    public string $defaultLocale = 'id';

    public bool $negotiateLocale = false;

    /**
     * @var list<string>
     */
    public array $supportedLocales = ['id', 'en'];

    public string $appTimezone = 'Asia/Jakarta';

    public string $charset = 'UTF-8';

    public bool $forceGlobalSecureRequests = false;

    /**
     * @var array<string, string>
     */
    public array $proxyIPs = [];

    public bool $CSPEnabled = false;

    public function __construct()
    {
        parent::__construct();

        $configuredBaseUrl = env('app.baseURL');
        if (is_string($configuredBaseUrl) && trim($configuredBaseUrl) !== '') {
            $this->baseURL = rtrim(trim($configuredBaseUrl), '/') . '/';

            return;
        }

        if (! empty($_SERVER['HTTP_HOST'])) {
            $isHttps = (
                (! empty($_SERVER['HTTPS']) && strtolower((string) $_SERVER['HTTPS']) !== 'off')
                || (isset($_SERVER['SERVER_PORT']) && (int) $_SERVER['SERVER_PORT'] === 443)
                || (! empty($_SERVER['HTTP_X_FORWARDED_PROTO']) && strtolower((string) $_SERVER['HTTP_X_FORWARDED_PROTO']) === 'https')
            );
            $scheme     = $isHttps ? 'https' : 'http';
            $host       = $_SERVER['HTTP_HOST'];
            $scriptName = str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? '');
            $baseDir    = rtrim(dirname($scriptName), '/.');

            $this->baseURL = $scheme . '://' . $host . ($baseDir !== '' ? $baseDir . '/' : '/');
        }
    }
}
