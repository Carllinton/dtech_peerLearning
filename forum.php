<?php
declare(strict_types=1);
require __DIR__ . '/includes/forum-data.php';
$user = require_login();
$title = 'Subject forum';
$activePage = 'forum.php';
$stylesheet = 'forum';
$subject = get_str('subject');
$grade = get_int('grade');
$search = get_str('search', 120);
$status = get_str('status');
if (!in_array($status, ['answered', 'unanswered'], true)) {
    $status = '';
}
$where = ['q.is_hidden=0'];
$types = '';
$args = [];
if (in_array($subject, SUBJECT_TAGS, true)) {
    $where[] = 'q.subject_tag=?';
    $types .= 's';
    $args[] = $subject;
}
if (in_array($grade, GRADE_LEVELS, true)) {
    $where[] = 'q.grade_level=?';
    $types .= 'i';
    $args[] = $grade;
}
if ($status !== '') {
    $hasAnswers = 'EXISTS (SELECT 1 FROM answers a WHERE a.q_id=q.q_id AND a.is_hidden=0)';
    $where[] = $status === 'answered' ? $hasAnswers : 'NOT '.$hasAnswers;
}
if ($search !== '') {
    $where[] = '(LOCATE(?,q.title)>0 OR LOCATE(?,q.body)>0)';
    $types .= 'ss';
    array_push($args, $search, $search);
}
$filter = implode(' AND ', $where);
$count = (int)db_one("SELECT COUNT(*) n FROM questions q WHERE $filter", $types, $args)['n'];
$pages = max(1, (int)ceil($count/8));
$page = min($pages, max(1, get_int('page', 1)));
$rows = db_all("SELECT q.*,u.full_name,t.title title_rank,t.css_theme,
    (SELECT COUNT(*) FROM answers a WHERE a.q_id=q.q_id AND a.is_hidden=0) answer_count
    FROM questions q JOIN users u ON u.id=q.learner_id JOIN learner_stats s ON s.learner_id=u.id
    JOIN evolution_tiers t ON t.tier_key=s.evolution_tier WHERE $filter
    ORDER BY q.created_at DESC,q.q_id DESC LIMIT 8 OFFSET ?", $types.'i', [...$args, ($page-1)*8]);
require __DIR__ . '/includes/header.php';

// The shared header loads the current learner's rank.
$nextTier = null;
if ($viewerRank) {
    $nextTier = db_one('SELECT title,min_xp FROM evolution_tiers WHERE min_xp>(SELECT min_xp FROM evolution_tiers WHERE tier_key=?) ORDER BY min_xp LIMIT 1', 's', [$viewerRank['evolution_tier']]);
}
$leaders = db_all('SELECT u.full_name,s.xp_points FROM learner_stats s JOIN users u ON u.id=s.learner_id WHERE u.is_active=1 ORDER BY s.xp_points DESC,u.full_name,u.id LIMIT 3');

require __DIR__ . '/includes/views/forum.php';
require __DIR__ . '/includes/footer.php';
