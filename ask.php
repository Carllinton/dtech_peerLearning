<?php
declare(strict_types=1);
require __DIR__ . '/includes/forum-data.php';
$user = require_role('learner');
$title = 'Ask a question';
$activePage = 'forum.php';
$stylesheet = 'ask';
$headline = text_input('title', 180);
$body = text_input('body', 10000);
$subject = post_str('subject', 65);
$grade = post_int('grade');
$error = '';
if (is_post()) {
    csrf_check();
    if (!check_ticket('ask')) {
        flash('This form has already been submitted.');
        redirect(url('forum.php'));
    }
    if (!valid_text($headline, 180) || !valid_text($body, 10000) || !in_array($subject, SUBJECT_TAGS, true) || !in_array($grade, GRADE_LEVELS, true)) {
        $error = 'Choose a subject and grade, then enter a title and question within the limits.';
    } else {
        $id = transaction(function () use ($user, $headline, $body, $subject, $grade) {
            db_exec('INSERT INTO questions (learner_id,subject_tag,grade_level,title,body) VALUES (?,?,?,?,?)',
                'isiss', [$user['id'], $subject, $grade, $headline, $body]);
            $id = db()->insert_id;
            log_xp($user['id'], 'question_posted', XP_AWARDS['question_posted']);
            return $id;
        });
        unset($_SESSION['post_tickets']['ask']);
        redirect(url('question.php?id='.$id));
    }
}
require __DIR__.'/includes/header.php';
require __DIR__ . '/includes/views/ask.php';
require __DIR__ . '/includes/footer.php';
