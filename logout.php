<?php
declare(strict_types=1);
require __DIR__ . '/includes/auth.php';
if (!is_post()) {
    header('Allow: POST');
    http_response_code(405);
    exit('Use the sign out button to end your session.');
}
csrf_check();
logout_user();
redirect(url('login.php'));
