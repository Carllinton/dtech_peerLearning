<?php
$action = null;
$label = '';
if ($user['user_type'] === 'learner' && $user['id'] !== (int)$a['learner_id'] && $user['id'] !== (int)$q['learner_id'] && (int)$q['learner_id'] !== (int)$a['learner_id']) {
    $action = $a['voted']?'remove-upvote':'upvote';
    $label = $a['voted']?'Remove upvote':'Upvote';
} elseif ($user['user_type'] === 'teacher' && $canVerify) {
    $action = $a['is_teacher_verified']?'unverify':'verify';
    $label = $a['is_teacher_verified']?'Remove verification':'Verify answer';
}
?>
<div class="global-action-row" data-interaction>
<span data-votes data-count="<?= e($a['upvotes']) ?>"><?= e($a['upvotes']) ?> <?= (int)$a['upvotes']===1?'upvote':'upvotes' ?></span>
<strong class="global-verification-badge" data-verified <?= $a['is_teacher_verified']?'':'hidden' ?>>Teacher Verified</strong>
<?php if ($action): ?><form method="post" action="<?= e(url('api/interact.php')) ?>" data-event><?= csrf_field() ?>
<input type="hidden" name="action" value="<?= e($action) ?>"><input type="hidden" name="id" value="<?= e($a['ans_id']) ?>">
<?php if ($activePage === 'teacher/queue.php'): ?><input type="hidden" name="return" value="queue"><?php endif; ?>
<button class="global-secondary-button"><?= e($label) ?></button></form><?php endif; ?><span role="status" data-feedback></span></div>
