<?php
// Page template: variables are prepared by teacher/moderation.php.
?>
<header class="staff-page-heading">
<h1>Moderation</h1><p>Review flagged and hidden posts<?= $teacher?' in your assigned subjects':'' ?>.</p>
</header>

<?php foreach ($targets as $row): ?><article class="global-content-card">
<p class="global-post-meta"><?= e($row['subject_tag']) ?> · <?= e($row['kind']) ?> · <?= $row['is_hidden']?'Hidden':'Visible' ?></p>
<h2><?= e($row['preview']) ?></h2>
<?php foreach ($flagsByTarget[$row['kind']][$row['target']] as $flag): ?>
<p>Reported reason — <?= e($flag['reason']) ?></p><?php endforeach; ?>
<form method="post" class="global-action-row"><?= csrf_field() ?><input type="hidden" name="type" value="<?= e($row['kind']) ?>"><input type="hidden" name="id" value="<?= e($row['target']) ?>">
<?php foreach ([$row['is_hidden']?'unhide':'hide', 'resolve'] as $act): ?><button class="global-secondary-button" name="action" value="<?= e($act) ?>"><?= e(ucfirst($act)) ?></button><?php endforeach; ?>
<details><summary>Remove post</summary><p>Permanently remove this post<?= $row['kind']==='question'?' and its answers':'' ?>?</p><button class="global-secondary-button" name="action" value="remove">Confirm removal</button></details></form></article>
<?php endforeach;
if (!$targets): ?><p class="global-section-panel">No posts need review.</p><?php endif; ?>
