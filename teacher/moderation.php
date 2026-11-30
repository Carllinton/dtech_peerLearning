<?php
declare(strict_types=1);
require dirname(__DIR__).'/includes/moderation.php';
$user = require_login();
$uid = $user['id'];
if (is_post()) {
    csrf_check();
    try {
        $qId = moderate($user, post_str('type'), post_int('id'), post_str('action'), text_input('reason', 500));
        flash('Moderation action saved.');
    } catch (DomainException $error) {
        flash($error->getMessage(), 'error');
    }
    redirect($user['user_type'] === 'learner'?url('forum.php'):url('teacher/moderation.php'));
}
if ($user['user_type'] === 'learner') {
    redirect(home_for('learner'));
}
$teacher = $user['user_type'] === 'teacher';
$scope = $teacher?'AND EXISTS (SELECT 1 FROM teacher_subjects ts WHERE ts.teacher_id=? AND ts.subject_tag=q.subject_tag)':'';
$targets = db_all("SELECT 'question' kind,q.q_id target,q.title preview,q.subject_tag,q.is_hidden,q.q_id
    FROM questions q WHERE (q.is_hidden=1 OR EXISTS (SELECT 1 FROM post_flags f WHERE f.target_type='question' AND f.target_id=q.q_id AND f.resolved=0)) $scope
    UNION ALL SELECT 'answer',a.ans_id,a.body,q.subject_tag,a.is_hidden,q.q_id FROM answers a JOIN questions q ON q.q_id=a.q_id
    WHERE (a.is_hidden=1 OR EXISTS (SELECT 1 FROM post_flags f WHERE f.target_type='answer' AND f.target_id=a.ans_id AND f.resolved=0)) $scope
    ORDER BY q_id DESC", $teacher?'ii':'', $teacher?[$uid, $uid]:[]);
$title = 'Moderation';
$activePage = 'teacher/moderation.php';
$stylesheet = 'staff';
require dirname(__DIR__).'/includes/header.php';

// Load report reasons before rendering the moderation cards.
$flagsByTarget = [];
foreach ($targets as $row) {
    $flagsByTarget[$row['kind']][$row['target']] = db_all('SELECT reason FROM post_flags WHERE target_type=? AND target_id=? AND resolved=0 ORDER BY flag_id', 'si', [$row['kind'], $row['target']]);
}

require dirname(__DIR__) . '/includes/views/teacher-moderation.php';
require dirname(__DIR__) . '/includes/footer.php';
