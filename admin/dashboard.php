<?php
declare(strict_types=1);
require dirname(__DIR__).'/includes/auth.php';
$user = require_role('admin');
$counts = db_one("SELECT (SELECT COUNT(*) FROM users WHERE user_type='teacher' AND is_active=1) teachers,
    (SELECT COUNT(*) FROM questions WHERE is_hidden=0) questions,
    (SELECT COUNT(*) FROM answers a JOIN questions q ON q.q_id=a.q_id WHERE a.is_hidden=0 AND q.is_hidden=0) answers,
    (SELECT COUNT(*) FROM post_flags WHERE resolved=0) flags");
$title = 'School overview';
$activePage = 'admin/dashboard.php';
$stylesheet = 'staff';
require dirname(__DIR__).'/includes/header.php';
require dirname(__DIR__) . '/includes/views/admin-dashboard.php';
require dirname(__DIR__) . '/includes/footer.php';
