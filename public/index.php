<?php
/**
 * Public front controller.
 *
 * Every non-static HTTP request is routed through this single entry point.
 */

declare(strict_types=1);

require dirname(__DIR__) . '/app/bootstrap.php';

/** @var Router $router */
$router = require dirname(__DIR__) . '/config/routes.php';

/** @var Request $request */
$request = $GLOBALS['__APP_REQUEST__'];

$router->dispatch($request);
