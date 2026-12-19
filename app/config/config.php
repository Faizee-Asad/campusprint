<?php
/**
 * Base configuration loader.
 *
 * Returns safe defaults merged recursively with `config.local.php` (if present).
 * No external dependencies or .env parser required — ideal for shared hosting.
 */

declare(strict_types=1);

$defaults = [
    'app' => [
        'name'      => 'CampusPrint',
        'tagline'   => 'Upload. Pay. Get your print at the hostel gate.',
        'version'   => '1.0.0',
        'env'       => 'development',
        'debug'     => true,
        'url'       => '',
        'base_path' => '',
        'timezone'  => 'Asia/Kolkata',
        'app_key'   => 'dev-insecure-key-replace-in-config-local',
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
        'lifetime' => 60 * 60 * 24 * 7,
        'secure'   => null,
        'samesite' => 'Lax',
    ],

    'uploads' => [
        'private_dir'     => dirname(__DIR__, 2) . '/storage/uploads',
        'public_dir'      => dirname(__DIR__, 2) . '/public/uploads',
        'max_file_bytes'  => 20 * 1024 * 1024,
        'max_order_bytes' => 50 * 1024 * 1024,
        'retention_hours' => 48,
        'allowed_ext'     => ['pdf', 'jpg', 'jpeg', 'png', 'doc', 'docx', 'ppt', 'pptx'],
    ],

    'paths' => [
        'root'    => dirname(__DIR__, 2),
        'app'     => dirname(__DIR__),
        'public'  => dirname(__DIR__, 2) . '/public',
        'views'   => dirname(__DIR__) . '/views',
        'storage' => dirname(__DIR__, 2) . '/storage',
        'logs'    => dirname(__DIR__, 2) . '/storage/logs',
    ],
];

$localPath = __DIR__ . '/config.local.php';
if (is_file($localPath)) {
    $local = require $localPath;
    if (is_array($local)) {
        $defaults = array_replace_recursive($defaults, $local);
    }
}

return $defaults;
