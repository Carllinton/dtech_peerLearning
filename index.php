<?php
declare(strict_types=1);
require __DIR__ . '/includes/auth.php';
$user = require_login();
redirect(home_for($user['user_type']));
