<?php
declare(strict_types=1);
require_once __DIR__.'/forum-data.php';

function moderation_target(string $type, int $id): ?array
{
    if ($type === 'question') {
        return db_one('SELECT q_id,subject_tag,learner_id,is_hidden,0 parent_hidden,title preview FROM questions WHERE q_id=? FOR UPDATE', 'i', [$id]);
    }
    if ($type === 'answer') {
        return db_one('SELECT q.q_id,q.subject_tag,a.learner_id,a.is_hidden,q.is_hidden parent_hidden,a.body preview
            FROM answers a JOIN questions q ON q.q_id=a.q_id WHERE a.ans_id=? FOR UPDATE', 'i', [$id]);
    }
    return null;
}

function moderate(array $user, string $type, int $id, string $action, string $reason): int
{
    return transaction(function () use ($user, $type, $id, $action, $reason) {
        $post = moderation_target($type, $id);
        if (!$post) { throw new DomainException('This post is unavailable.'); }
        $uid = $user['id'];
        $table = $type === 'question'?'questions':'answers';
        $key = $type === 'question'?'q_id':'ans_id';
        if ($user['user_type'] === 'learner') {
            $tier = db_one('SELECT t.can_flag_posts,t.can_hide_posts FROM learner_stats s JOIN evolution_tiers t
                ON t.tier_key=s.evolution_tier WHERE s.learner_id=? FOR UPDATE', 'i', [$uid]);
            if (($action !== 'flag' || !$tier['can_flag_posts']) && ($action !== 'hide' || !$tier['can_hide_posts'])) {
                throw new DomainException('Your tier does not grant this action.');
            }
            if ($post['is_hidden'] || $post['parent_hidden'] || $uid === (int)$post['learner_id'] || !valid_text($reason, 500)) {
                throw new DomainException('Choose a visible peer post and enter a reason of up to 500 characters.');
            }
            if (!db_one('SELECT flag_id FROM post_flags WHERE flagged_by=? AND target_type=? AND target_id=? AND resolved=0', 'isi', [$uid, $type, $id])) {
                db_exec('INSERT INTO post_flags (target_type,target_id,flagged_by,reason) VALUES (?,?,?,?)', 'siis', [$type, $id, $uid, $reason]);
            }
        } elseif ($user['user_type'] === 'teacher') {
            if (!db_one('SELECT teacher_id FROM teacher_subjects WHERE teacher_id=? AND subject_tag=? FOR UPDATE', 'is', [$uid, $post['subject_tag']])) {
                throw new DomainException('This post is outside your assigned subjects.');
            }
        } elseif ($user['user_type'] !== 'admin') { throw new DomainException('Access denied.'); }
        if ($action === 'hide') {
            db_exec("UPDATE $table SET is_hidden=1,hidden_by=? WHERE $key=?", 'ii', [$uid, $id]);
        } elseif ($action === 'unhide') {
            db_exec("UPDATE $table SET is_hidden=0,hidden_by=NULL WHERE $key=?", 'i', [$id]);
        } elseif ($action === 'remove') {
            $affected = $type === 'question'?'q_id':'ans_id';
            $counts = db_all("SELECT learner_id,COUNT(*) n FROM answers WHERE $affected=? AND is_teacher_verified=1 GROUP BY learner_id ORDER BY learner_id", 'i', [$id]);
            foreach ($counts as $r) {
                db_exec('UPDATE learner_stats SET verified_answers_count=verified_answers_count-? WHERE learner_id=?', 'ii', [$r['n'], $r['learner_id']]);
            }
            if ($type === 'question') {
                db_exec("UPDATE post_flags SET resolved=1 WHERE target_type='answer' AND target_id IN (SELECT ans_id FROM answers WHERE q_id=?)", 'i', [$id]);
            }
            db_exec("DELETE FROM $table WHERE $key=?", 'i', [$id]);
        } elseif (!in_array($action, ['flag', 'resolve'], true)) {
            throw new DomainException('Unknown moderation action.');
        }
        if (in_array($action, ['unhide', 'resolve', 'remove'], true)) {
            db_exec('UPDATE post_flags SET resolved=1 WHERE target_type=? AND target_id=?', 'si', [$type, $id]);
        }
        return (int)$post['q_id'];
    });
}

function moderation_controls(string $type, int $id, array $privileges): void
{
    if (!$privileges || (!$privileges['can_flag_posts'] && !$privileges['can_hide_posts'])) {
        return;
    }
    ?>
    <details><summary>Report this post</summary><form class="global-editor-form" action="<?= e(url('teacher/moderation.php')) ?>" method="post">
    <?= csrf_field() ?><input type="hidden" name="type" value="<?= e($type) ?>"><input type="hidden" name="id" value="<?= e($id) ?>">
    <label>Reason<textarea name="reason" maxlength="500" rows="2" required></textarea></label><div class="global-action-row">
    <?php if ($privileges['can_flag_posts']): ?><button class="global-secondary-button" name="action" value="flag">Flag for review</button><?php endif; ?>
    <?php if ($privileges['can_hide_posts']): ?><button class="global-secondary-button" name="action" value="hide">Hide pending review</button><?php endif; ?>
    </div></form></details>
    <?php

}

function staff_hide_control(string $type, int $id): void
{
    ?>
    <details><summary>Moderate post</summary>
    <form method="post" action="<?= e(url('teacher/moderation.php')) ?>" class="global-action-row">
    <?= csrf_field() ?><input type="hidden" name="type" value="<?= e($type) ?>"><input type="hidden" name="id" value="<?= e($id) ?>">
    <button class="global-secondary-button" name="action" value="hide">Hide post for review</button></form></details>
    <?php

}
