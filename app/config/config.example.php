<?php
/**
 * Example local configuration file.
 *
 * Copy this file to `app/config/config.local.php` and fill in your local or
 * Hostinger MySQL credentials. `config.local.php` is git-ignored so secrets
 * are never committed.
 */

declare(strict_types=1);

return [
    'app' => [
        'name'     => 'CampusPrint',
        'tagline'  => 'Upload. Pay. Get your print at the hostel gate.',
        'env'      => 'development', // 'development' or 'production'
        'debug'    => true,          // ALWAYS set false in production
        'url'      => '',            // Leave empty for auto-detection, or e.g. 'https://example.com'
        'base_path'=> '',            // Leave empty for auto-detection, or e.g. '/Print'
        'timezone' => 'Asia/Kolkata',
        // Generate a strong 64-char random hex string for production:
        // php -r "echo bin2hex(random_bytes(32));"
        'app_key'  => 'CHANGE_ME_TO_A_RANDOM_64_CHAR_HEX_SECRET',
    ],

    'db' => [
        'host'     => '127.0.0.1',
        'port'     => 3306,
        'database' => 'print_delivery',
        'username' => 'root',
        'password' => '',
        'charset'  => 'utf8mb4',
    ],

    'session' => [
        'name'     => 'cp_session',
        'lifetime' => 60 * 60 * 24 * 7, // 7 days in seconds
        'secure'   => null,             // null = auto-detect HTTPS; true in HTTPS production
        'samesite' => 'Lax',
    ],

    'uploads' => [
        'max_file_bytes'  => 20 * 1024 * 1024, // 20 MB per file
        'max_order_bytes' => 50 * 1024 * 1024, // 50 MB per order
        'retention_hours' => 48,               // Auto-delete after delivery
    ],
];
