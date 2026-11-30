<?php
declare(strict_types=1);
require __DIR__.'/includes/interactions.php';
$user = require_login();
$id = $user['id'];
$title = 'My profile';
$activePage = 'profile.php';
$stylesheet = 'profile';
$account = db_one('SELECT grade_level,created_at FROM users WHERE id=?', 'i', [$id]);
if ($user['user_type'] !== 'learner') {
    $role = $user['user_type'] === 'teacher' ? 'Teacher' : 'Administrator';
    require __DIR__.'/includes/header.php';
    require __DIR__ . '/includes/views/profile-staff.php';
    require __DIR__.'/includes/footer.php';
    return;
}
$stats = author_stats($id);
$next = db_one('SELECT title,min_xp FROM evolution_tiers WHERE min_xp>(SELECT min_xp FROM evolution_tiers WHERE tier_key=?) ORDER BY min_xp LIMIT 1', 's', [$stats['evolution_tier']]);
$questions = db_all('SELECT q_id,title,is_hidden FROM questions WHERE learner_id=? ORDER BY q_id DESC', 'i', [$id]);
$answers = db_all('SELECT a.ans_id,a.q_id,a.body,q.title,(a.is_hidden OR q.is_hidden) is_hidden FROM answers a JOIN questions q ON q.q_id=a.q_id WHERE a.learner_id=? ORDER BY ans_id DESC', 'i', [$id]);
$logs = db_all('SELECT action_type,xp_awarded,created_at FROM xp_logs WHERE learner_id=? ORDER BY log_id DESC', 'i', [$id]);
$view = $_GET['view'] ?? 'answers';
$tabs = ['answers' => 'Answer', 'questions' => 'Questions', 'history' => 'XP History'];
if (!is_string($view) || !isset($tabs[$view])) {
    $view = 'answers';
}
$showAnswers = $view === 'answers';
$records = $showAnswers ? $answers : $questions;
require __DIR__.'/includes/header.php';
require __DIR__ . '/includes/views/profile.php';
require __DIR__ . '/includes/footer.php';
