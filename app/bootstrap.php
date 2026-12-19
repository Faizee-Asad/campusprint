<?php
/**
 * Application bootstrap.
 *
 * Loads configuration, sets timezone & error handling, registers a simple
 * class autoloader (no Composer required), initializes secure session,
 * configures PDO, and builds the incoming Request object.
 */

declare(strict_types=1);

// Load configuration
$config = require __DIR__ . '/config/config.php';
$GLOBALS['__APP_CONFIG__'] = $config;

// Set default timezone (India Standard Time)
date_default_timezone_set((string) ($config['app']['timezone'] ?? 'Asia/Kolkata'));

// Configure error reporting & logging
$isDebug = (bool) ($config['app']['debug'] ?? false);
error_reporting(E_ALL);
ini_set('display_errors', $isDebug ? '1' : '0');
ini_set('log_errors', '1');

$logDir = (string) ($config['paths']['logs'] ?? (__DIR__ . '/../storage/logs'));
if (is_dir($logDir) && is_writable($logDir)) {
    ini_set('error_log', $logDir . '/php-error.log');
}

// Simple zero-dependency autoloader for MVC folders
spl_autoload_register(static function (string $className): void {
    $baseDir = __DIR__;
    $folders = [
        '/core/',
        '/middleware/',
        '/controllers/',
        '/models/',
        '/services/',
    ];

    foreach ($folders as $folder) {
        $file = $baseDir . $folder . $className . '.php';
        if (is_file($file)) {
            require_once $file;
            return;
        }
    }
});

// Load global helpers
require_once __DIR__ . '/helpers/functions.php';

// Global exception handler — clean JSON or HTML error page, never leaks stack trace in prod
set_exception_handler(static function (Throwable $e) use ($isDebug): void {
    error_log(sprintf('[Uncaught %s] %s in %s:%d', $e::class, $e->getMessage(), $e->getFile(), $e->getLine()));

    $request = $GLOBALS['__APP_REQUEST__'] ?? null;
    $message = $isDebug
        ? $e::class . ': ' . $e->getMessage() . ' (' . basename($e->getFile()) . ':' . $e->getLine() . ')'
        : 'Something went wrong on our end. Please try again in a moment.';

    if ($request instanceof Request && $request->wantsJson()) {
        Response::json([
            'ok'    => false,
            'error' => $message,
        ], 500);
    }

    if (!headers_sent()) {
        http_response_code(500);
        header('Content-Type: text/html; charset=UTF-8');
    }

    echo '<!DOCTYPE html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">'
        . '<title>Server Error</title><style>body{font-family:system-ui,sans-serif;background:#f4f8fa;color:#12263a;padding:2rem;line-height:1.5}'
        . '.box{max-width:560px;margin:4rem auto;background:#fff;border:1px solid #dbe5ec;border-radius:14px;padding:2rem;box-shadow:0 8px 24px rgba(18,38,58,.06)}'
        . 'h1{margin:0 0 .5rem;font-size:1.5rem;color:#c0392b}p{margin:0;color:#4a6073}</style></head>'
        . '<body><div class="box"><h1>500 — Unexpected Error</h1><p>' . e($message) . '</p></div></body></html>';
    exit;
});

// Configure database (connection stays lazy until first query)
Database::configure($config['db']);

// Start secure PHP session (skip during CLI scripts unless explicitly requested)
if (PHP_SAPI !== 'cli') {
    Session::start($config['session']);
}

// Create and store the current HTTP request
$request = new Request($config['app']['base_path'] !== '' ? (string) $config['app']['base_path'] : null);
$GLOBALS['__APP_REQUEST__'] = $request;
