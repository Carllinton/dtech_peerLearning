<?php
declare(strict_types=1);
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
require_once __DIR__ . '/../includes/db.php';
if (db_one("SELECT id FROM users WHERE user_type='admin' LIMIT 1")) {
    echo "Admin already exists; no changes made.\n";
    exit;
}
$password = getenv('DTECH_ADMIN_PASSWORD');
if (!is_string($password) || strlen($password) < 12 || strlen($password) > 72) {
    fwrite(STDERR, "Set DTECH_ADMIN_PASSWORD to a unique password of 12-72 bytes.\n");
    exit(1);
}
db_exec('INSERT INTO users (username,password_hash,full_name,user_type) VALUES (?,?,?,?)', 'ssss', ['admin', password_hash($password, PASSWORD_BCRYPT), 'DTech Administrator', 'admin']);
echo "Initial administrator created.\n";
