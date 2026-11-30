<?php
declare(strict_types=1);
require_once __DIR__.'/forum-data.php';

class InteractionError extends RuntimeException {
}

function interaction_csrf(mixed $token): void
{
    if (!is_string($token) || !hash_equals(csrf_token(), $token)) {
        throw new InteractionError('Refresh and try again.', 403);
    }
}

function author_stats(int $id): array
{
    return db_one('SELECT s.xp_points,s.evolution_tier,s.verified_answers_count,t.title,t.css_theme
        FROM learner_stats s JOIN evolution_tiers t ON t.tier_key=s.evolution_tier WHERE s.learner_id=?', 'i', [$id]);
}

function change_answer(array $user, int $id, string $action): array
{
    if ($id < 1 || !in_array($action, ['upvote', 'remove-upvote', 'verify', 'unverify'], true)) {
        throw new InteractionError('Invalid interaction.', 422);
    }
    return transaction(function () use ($user, $id, $action) {
        $row = db_one('SELECT a.*,q.is_hidden question_hidden,q.learner_id question_author,q.subject_tag
            FROM answers a JOIN questions q ON q.q_id=a.q_id WHERE a.ans_id=? FOR UPDATE', 'i', [$id]);
        if (!$row) { throw new InteractionError('Answer unavailable.', 404); }
        $author = (int)$row['learner_id'];
        db_one('SELECT learner_id FROM learner_stats WHERE learner_id=? FOR UPDATE', 'i', [$author]);
        $before = author_stats($author);
        $adding = in_array($action, ['upvote', 'verify'], true);
        if ($adding && ($row['is_hidden'] || $row['question_hidden'])) {
            throw new InteractionError('This post is hidden.', 409);
        }
        $votes = (int)$row['upvotes']; $verified = (bool)$row['is_teacher_verified'];
        if ($action === 'upvote' || $action === 'remove-upvote') {
            if ($user['user_type'] !== 'learner' || $user['id'] === $author || $user['id'] === (int)$row['question_author']
                || ($adding && $author === (int)$row['question_author'])) {
                throw new InteractionError('Only another learner can upvote this peer solution.', 403);
            }
            $vote = db_one('SELECT awarded_xp FROM answer_votes WHERE ans_id=? AND voter_id=?', 'ii', [$id, $user['id']]);
            if ($adding === (bool)$vote) { throw new InteractionError('This vote has already been updated.', 409); }
            if ($adding) {
                $amount = XP_AWARDS['answer_upvoted'];
                db_exec('INSERT INTO answer_votes (ans_id,voter_id,awarded_xp) VALUES (?,?,?)', 'iii', [$id, $user['id'], $amount]);
                $votes++;
            } else {
                $amount = -(int)$vote['awarded_xp'];
                db_exec('DELETE FROM answer_votes WHERE ans_id=? AND voter_id=?', 'ii', [$id, $user['id']]);
                $votes--;
            }
            db_exec('UPDATE answers SET upvotes=? WHERE ans_id=?', 'ii', [$votes, $id]);
            log_xp($author, $adding?'answer_upvoted':'upvote_removed', $amount);
        } else {
            if ($user['user_type'] !== 'teacher' || !db_one('SELECT teacher_id FROM teacher_subjects WHERE teacher_id=? AND subject_tag=? FOR UPDATE', 'is', [$user['id'], $row['subject_tag']])) {
                throw new InteractionError('Only an assigned subject teacher can verify this solution.', 403);
            }
            if ($verified === $adding) { throw new InteractionError('Verification has already been updated.', 409); }
            $amount = $adding ? XP_AWARDS['teacher_verified'] : -(int)$row['verification_xp'];
            $verified = $adding;
            db_exec('UPDATE answers SET is_teacher_verified=?,verification_xp=? WHERE ans_id=?', 'iii', [(int)$verified, $adding?$amount:0, $id]);
            db_exec('UPDATE learner_stats SET verified_answers_count=verified_answers_count+? WHERE learner_id=?', 'ii', [$adding?1:-1, $author]);
            log_xp($author, $adding?'teacher_verified':'verification_removed', $amount);
        }
        $after = author_stats($author);
        return ['ok' => true, 'upvotes' => $votes, 'is_teacher_verified' => $verified, 'author_xp' => (int)$after['xp_points'],
            'author_tier' => $after['evolution_tier'], 'author_tier_title' => $after['title'], 'author_theme' => $after['css_theme'],
            'author_id' => $author, 'leveled_up' => $before['evolution_tier'] !== $after['evolution_tier'], 'q_id' => (int)$row['q_id']];
    });
}
