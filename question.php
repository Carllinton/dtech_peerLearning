<?php
declare(strict_types=1);
require __DIR__.'/includes/moderation.php';
$user = require_login();
$id = get_int('id');
$q = db_one('SELECT q.*,u.full_name,t.title title_rank,t.css_theme FROM questions q
    JOIN users u ON u.id=q.learner_id JOIN learner_stats s ON s.learner_id=u.id
    JOIN evolution_tiers t ON t.tier_key=s.evolution_tier WHERE q.q_id=? AND q.is_hidden=0', 'i', [$id]);
if (!$q) {
    not_found();
}
$privileges = $user['user_type'] === 'learner' ? db_one('SELECT t.can_hide_posts,t.can_flag_posts FROM learner_stats s JOIN evolution_tiers t ON t.tier_key=s.evolution_tier WHERE s.learner_id=?', 'i', [$user['id']]) : [];
$scope = 'answer-'.$id;
$error = '';
$body = text_input('body', 10000);
if (is_post()) {
    csrf_check();
    require_role('learner');
    if (!check_ticket($scope)) {
        redirect(url('question.php?id='.$id));
    }
    if (!valid_text($body, 10000)) {
        $error = 'Enter an answer of up to 10,000 characters.';
    } else {
        transaction(function () use ($id, $user, $body) {
            if (!db_one('SELECT q_id FROM questions WHERE q_id=? AND is_hidden=0 FOR UPDATE', 'i', [$id])) { not_found(); }
            db_exec('INSERT INTO answers (q_id,learner_id,body) VALUES (?,?,?)', 'iis', [$id, $user['id'], $body]);
            log_xp($user['id'], 'answer_posted', XP_AWARDS['answer_posted']);
        });
        unset($_SESSION['post_tickets'][$scope]);
        redirect(url('question.php?id='.$id.'#answers'));
    }
}
$answers = db_all('SELECT a.*,u.full_name,t.title title_rank,t.css_theme,
    EXISTS(SELECT 1 FROM answer_votes v WHERE v.ans_id=a.ans_id AND voter_id=?) voted
    FROM answers a JOIN users u ON u.id=a.learner_id JOIN learner_stats s ON u.id=s.learner_id
    JOIN evolution_tiers t ON t.tier_key=s.evolution_tier WHERE a.q_id=? AND a.is_hidden=0
    ORDER BY a.is_teacher_verified DESC,a.upvotes DESC,a.created_at,a.ans_id', 'ii', [$user['id'], $id]);
$canVerify = $user['user_type'] === 'teacher' && db_one('SELECT teacher_id FROM teacher_subjects WHERE teacher_id=? AND subject_tag=?', 'is', [$user['id'], $q['subject_tag']]);
$title = $q['title'];
$activePage = 'forum.php';
$stylesheet = 'question';
require __DIR__.'/includes/header.php';
require __DIR__ . '/includes/views/question.php';
require __DIR__ . '/includes/footer.php';
