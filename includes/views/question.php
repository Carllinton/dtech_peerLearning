<?php
// Page template: variables are prepared by question.php.
?>
<a href="<?= e(url('forum.php')) ?>">Back to forum</a>
<article class="global-content-card"><p class="global-post-meta"><?= e($q['subject_tag']) ?> · Grade <?= e($q['grade_level']) ?></p>
<h1><?= e($title) ?></h1><?= author_badge($q) ?><p class="global-post-body"><?= e($q['body']) ?></p>
<?php if ($user['id'] !== (int)$q['learner_id']) {
    moderation_controls('question', $id, $privileges);
} if ($canVerify || $user['user_type'] === 'admin') {
    staff_hide_control('question', $id);
} ?>
</article><h2 id="answers"><?= e(count($answers)) ?> answers</h2>
<div data-answer-list><?php foreach ($answers as $a): ?><article data-answer-key="<?= e($a['ans_id']) ?>" class="global-content-card" id="answer-<?= e($a['ans_id']) ?>">
<?= author_badge($a) ?><p class="global-post-body"><?= e($a['body']) ?></p>
<?php require dirname(__DIR__) . '/answer-controls.php';
if ($user['id'] !== (int)$a['learner_id']) {
    moderation_controls('answer', (int)$a['ans_id'], $privileges);
} if ($canVerify || $user['user_type'] === 'admin') {
    staff_hide_control('answer', (int)$a['ans_id']);
} ?>
</article><?php endforeach; ?></div><?php if (!$answers): ?><p>Be the first to share a solution.</p><?php endif; ?>
<?php if ($user['user_type'] === 'learner'): ?><form method="post" class="global-editor-form"><?= csrf_field() ?>
<input type="hidden" name="ticket" value="<?= e(post_ticket($scope)) ?>"><?php if ($error): ?><p role="alert"><?= e($error) ?></p><?php endif; ?>
<label>Your solution<textarea id="your-solution" name="body" rows="4" required maxlength="10000"><?= e($body) ?></textarea></label><button class="global-action-button">Post answer</button></form><?php endif; ?>
