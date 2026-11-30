<?php
declare(strict_types=1);
require dirname(__DIR__).'/includes/forum-data.php';
$user = require_role('teacher');
$rows = db_all('SELECT a.*,q.title,q.subject_tag,q.learner_id question_author,u.full_name,t.title title_rank,t.css_theme
    FROM answers a JOIN questions q ON q.q_id=a.q_id JOIN teacher_subjects ts ON ts.subject_tag=q.subject_tag
    JOIN users u ON u.id=a.learner_id JOIN learner_stats s ON s.learner_id=u.id JOIN evolution_tiers t ON t.tier_key=s.evolution_tier
    WHERE ts.teacher_id=? AND a.is_teacher_verified=0 AND a.is_hidden=0 AND q.is_hidden=0 ORDER BY a.created_at,a.ans_id', 'i', [$user['id']]);
$title = 'Answer review queue';
$activePage = 'teacher/queue.php';
$stylesheet = 'staff';
$canVerify = true;
require dirname(__DIR__).'/includes/header.php';
require dirname(__DIR__) . '/includes/views/teacher-queue.php';
require dirname(__DIR__) . '/includes/footer.php';
