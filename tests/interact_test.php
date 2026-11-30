<?php
declare(strict_types=1);
// All fixtures are inserted inside one transaction and rolled back on success or failure.
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}
require dirname(__DIR__).'/includes/interactions.php';

final class TestComplete extends RuntimeException {
}

function expect(bool $condition, string $message): void
{
    if (!$condition) {
        throw new RuntimeException($message);
    }
    echo 'PASS '.$message.PHP_EOL;
}
function rejected(callable $call, int $status): bool
{
    try {
        $call();
    } catch (InteractionError $error) {
        return $error->getCode() === $status;
    }
    return false;
}
function test_user(string $role): array
{
    $lrn = (string)random_int(100000000000, 999999999999);
    $username = $role === 'learner'?$lrn:'test_'.$lrn;
    db_exec('INSERT INTO users (username,full_name,password_hash,user_type,lrn,grade_level) VALUES (?,?,?,?,?,?)',
        'sssssi', [$username, 'Interaction fixture', 'disabled', $role, $role === 'learner'?$lrn:null, $role === 'learner'?7:null]);
    return ['id' => (int)db()->insert_id, 'user_type' => $role];
}
try {
    transaction(function () {
        $asker = test_user('learner'); $author = test_user('learner'); $voter = test_user('learner'); $teacher = test_user('teacher');
        $subject = SUBJECT_TAGS[0];
        db_exec('INSERT INTO questions (learner_id,subject_tag,grade_level,title,body) VALUES (?,?,7,?,?)', 'isss', [$asker['id'], $subject, 'Fixture question', 'Question body']);
        db_exec('INSERT INTO answers (q_id,learner_id,body) VALUES (?,?,?)', 'iis', [db()->insert_id, $author['id'], 'Fixture solution']);
        $answer = (int)db()->insert_id;
        expect(rejected(fn() => change_answer($author, $answer, 'upvote'), 403), 'Self-upvote rejected');
        expect(rejected(fn() => change_answer($asker, $answer, 'upvote'), 403), 'Question author vote rejected');
        expect(rejected(fn() => change_answer($teacher, $answer, 'verify'), 403), 'Out-of-subject verification rejected');
        expect(rejected(fn() => interaction_csrf('incorrect'), 403), 'CSRF failure rejected');
        interaction_csrf(csrf_token());
        $threshold = (int)db_one("SELECT min_xp FROM evolution_tiers WHERE tier_key='Study_Buddy'")['min_xp'];
        log_xp($author['id'], 'fixture', $threshold-1);
        $vote = change_answer($voter, $answer, 'upvote');
        expect($vote['upvotes'] === 1 && $vote['leveled_up'], 'Upvote promotes author');
        expect(rejected(fn() => change_answer($voter, $answer, 'upvote'), 409), 'Double vote rejected');
        $reversal = change_answer($voter, $answer, 'remove-upvote');
        expect($reversal['upvotes'] === 0 && $reversal['author_xp'] === $threshold-1, 'Removing an upvote reverses the original XP');
        expect($reversal['author_tier'] === $vote['author_tier'], 'Tier never demotes');
        db_exec('INSERT INTO teacher_subjects (teacher_id,subject_tag) VALUES (?,?)', 'is', [$teacher['id'], $subject]);
        $verified = change_answer($teacher, $answer, 'verify');
        expect($verified['author_xp'] === $threshold-1+50 && $verified['is_teacher_verified'], 'Assigned teacher awards verification XP');
        expect(rejected(fn() => change_answer($teacher, $answer, 'verify'), 409), 'Duplicate verification rejected');
        $removed = change_answer($teacher, $answer, 'unverify');
        expect($removed['author_xp'] === $threshold-1 && !(int)author_stats($author['id'])['verified_answers_count'], 'Unverification reverses XP and verified count');
        db_exec('UPDATE answers SET is_hidden=1 WHERE ans_id=?', 'i', [$answer]);
        expect(rejected(fn() => change_answer($voter, $answer, 'upvote'), 409), 'Hidden answer cannot earn vote XP');
        throw new TestComplete();
    });
} catch (TestComplete) {
    echo 'Fixture rolled back.'.PHP_EOL;
}
