<?php
declare(strict_types=1);
require __DIR__ . '/includes/auth.php';
if (current_user()) {
    redirect(home_for(current_user()['user_type']));
}
$username = '';
$error = '';
if (is_post()) {
    csrf_check();
    $username = post_str('username', 65);
    $password = $_POST['password'] ?? '';
    $account = is_string($password) && $password !== '' ? attempt_login($username, $password) : null;
    if ($account) {
        login_user($account);
        redirect(home_for($account['user_type']));
    }
    $error = 'Check your LRN or username and password, then try again.';
}
$title = 'Sign in';
$stylesheet = 'login';
require __DIR__ . '/includes/header.php';
require __DIR__ . '/includes/views/login.php';
require __DIR__ . '/includes/footer.php';
