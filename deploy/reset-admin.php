<?php
declare(strict_types=1);

// CLI-only recovery, enabled explicitly by a temporary Railway variable.
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}
$password = getenv('DTECH_ADMIN_RESET_PASSWORD');
if ($password === false || $password === '') {
    exit(0);
}
if (strlen($password) < 12 || strlen($password) > 72 || str_contains($password, "\0")) {
    fwrite(STDERR, "Recovery password must contain 12-72 bytes.\n");
    exit(1);
}
require_once __DIR__ . '/../includes/db.php';
$admin = db_one("SELECT id, is_active FROM users WHERE username=? AND user_type='admin' LIMIT 1", 's', ['admin']);
if (!$admin || !(int) $admin['is_active']) {
    fwrite(STDERR, "Active administrator account not found. No changes made.\n");
    exit(1);
}
db_exec("UPDATE users SET password_hash=? WHERE id=? AND user_type='admin'", 'si',
    [password_hash($password, PASSWORD_BCRYPT), (int) $admin['id']]);
$updated = db_one("SELECT password_hash FROM users WHERE id=?", 'i', [(int) $admin['id']]);
if (!$updated || !password_verify($password, $updated['password_hash'])) {
    fwrite(STDERR, "Administrator password verification failed.\n");
    exit(1);
}
echo "Administrator password reset and verified.\n";
