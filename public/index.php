<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/src/bootstrap.php';

use AdachiDB\ApiController;
use AdachiDB\Config;
use AdachiDB\Database;
use AdachiDB\PageController;
use AdachiDB\Scheduler;
use AdachiDB\StatsTracker;

Config::all();
Scheduler::ensureRunning();

// Warm up DB connection once per worker to eliminate cold-start latency on first request.
try {
    Database::connection();
} catch (\Throwable $e) {
    error_log("[WARN] [bootstrap] DB warm-up skipped: {$e->getMessage()}");
}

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
        StatsTracker::flushIfNeeded();
        gc_collect_cycles();
    }
    StatsTracker::flushIfNeeded(true);
} else {
    $handler();
}
