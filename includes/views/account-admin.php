<?php
// Page template: variables are prepared by includes/account-admin.php.
?>
<header class="staff-page-heading">
<h1><?= e($title) ?></h1>
</header>
<?php if ($error): ?><p role="alert" class="global-status-message is-error"><?= e($error) ?></p><?php endif; ?>
<?php foreach ($rows as $row):
    $selected = $row ? ($subjectsByAccount[$row['id']] ?? []) : []; ?>
<details class="global-content-card"><summary><?= icon($row ? ($isLearner?'user':'school') : 'plus') ?><?= $row?e($row['full_name'].' · '.$row['username'].' · '.($row['is_active']?'Active':'Inactive')):e('Add '.$accountRole) ?></summary>
<form class="global-editor-form" method="post"><?= csrf_field() ?><input type="hidden" name="id" value="<?= e($row['id']??0) ?>">
<label>Full name<input required maxlength="120" name="full_name" value="<?= e($row['full_name']??'') ?>"></label>
<label><?= $isLearner?'12-digit LRN':'Username' ?><input required name="username" <?= $isLearner?'pattern="[0-9]{12}" inputmode="numeric" maxlength="12"':'maxlength="64"' ?> value="<?= e($row['username']??'') ?>"></label>
<?php if ($isLearner): ?><label>Grade<select name="grade" required><?php foreach (GRADE_LEVELS as $g): ?><option value="<?= e($g) ?>" <?= $g===(int)($row['grade_level']??0)?'selected':'' ?>>Grade <?= e($g) ?></option><?php endforeach; ?></select></label>
<?php else: ?><fieldset><legend>Assigned subjects</legend><?php foreach (SUBJECT_TAGS as $tag): ?><label class="global-check-label"><input type="checkbox" name="subjects[]" value="<?= e($tag) ?>" <?= in_array($tag,$selected,true)?'checked':'' ?>><?= e($tag) ?></label><?php endforeach; ?></fieldset><?php endif; ?>
<?php if (!$row): ?><label>Initial password<input required name="password" type="password" minlength="8" maxlength="72" autocomplete="new-password"></label><?php endif; ?>
<button class="global-action-button" name="action" value="<?= $row?'edit':'create' ?>"><?= $row?'Save changes':'Create account' ?></button></form>
<?php if ($row): ?><form class="global-editor-form" method="post"><?= csrf_field() ?><input type="hidden" name="id" value="<?= e($row['id']) ?>">
<label>New password<input required name="password" type="password" minlength="8" maxlength="72" autocomplete="new-password"></label><button class="global-secondary-button" name="action" value="reset">Reset password</button></form>
<form method="post"><?= csrf_field() ?><input type="hidden" name="id" value="<?= e($row['id']) ?>"><button class="global-secondary-button" name="action" value="<?= $row['is_active']?'deactivate':'activate' ?>"><?= $row['is_active']?'Deactivate account':'Activate account' ?></button></form><?php endif; ?></details>
<?php endforeach; ?>
