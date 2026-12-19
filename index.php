<?php
/**
 * Root fallback front controller.
 *
 * On shared hosting where mod_rewrite is disabled or the document root points
 * to the project root instead of /public, this safely delegates execution to
 * the real front controller in /public/index.php.
 */

declare(strict_types=1);

require __DIR__ . '/public/index.php';
