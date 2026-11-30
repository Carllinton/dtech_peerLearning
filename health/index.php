<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/db.php';
header('Content-Type: text/plain');
header('Cache-Control: no-store');
try {
    db()->query('SELECT 1 FROM evolution_tiers LIMIT 1');
    echo 'OK';
} catch (Throwable $e) {
    http_response_code(503);
    echo 'Unavailable';
}
