<?php

namespace Config;

use CodeIgniter\Config\BaseConfig;

/**
 * Cross-Origin Resource Sharing (CORS) Configuration
 * Mengizinkan aplikasi Mobile (Capacitor / PWA) dan mikrokontroler IoT (ESP32) mengakses endpoint API.
 */
class Cors extends BaseConfig
{
    /**
     * @var array{
     *      allowedOrigins: list<string>,
     *      allowedOriginsPatterns: list<string>,
     *      supportsCredentials: bool,
     *      allowedHeaders: list<string>,
     *      exposedHeaders: list<string>,
     *      allowedMethods: list<string>,
     *      maxAge: int,
     *  }
     */
    public array $default = [
        'allowedOrigins'         => ['*'],
        'allowedOriginsPatterns' => [],
        'supportsCredentials'    => false,
        'allowedHeaders'         => [
            'Accept',
            'Authorization',
            'Content-Type',
            'Origin',
            'X-Requested-With',
            'X-SmartGrow-Token',
        ],
        'exposedHeaders'         => [],
        'allowedMethods'         => ['GET', 'POST', 'PUT', 'PATCH', 'OPTIONS'],
        'maxAge'                 => 7200,
    ];
}
