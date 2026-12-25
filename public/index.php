<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/src/bootstrap.php';

use AdachiDB\ApiController;
use AdachiDB\Config;
use AdachiDB\PageController;
use AdachiDB\Scheduler;

Config::all();
Scheduler::ensureRunning();

$handler = static function (): void {
    $rawUri = (string) ($_SERVER['REQUEST_URI'] ?? '/');
    $path = parse_url($rawUri, PHP_URL_PATH);
    $path = is_string($path) ? $path : '/';

    if ($path === '/api' || str_starts_with($path, '/api/')) {
        ApiController::handle();
        return;
    }

    PageController::handle();
};

if (function_exists('frankenphp_handle_request')) {
    ignore_user_abort(true);
    while (frankenphp_handle_request($handler)) {
        gc_collect_cycles();
    }
} else {
    $handler();
}
