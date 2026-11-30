<?php
// Page template: variables are prepared by ask.php.
?>
<a href="<?= e(url('forum.php')) ?>">Back to forum</a><h1>Ask a question</h1>
<form method="post" class="global-editor-form"><?= csrf_field() ?><input type="hidden" name="ticket" value="<?= e(post_ticket('ask')) ?>">
<?php if ($error): ?><p role="alert"><?= e($error) ?></p><?php endif; ?>
<label>Subject<select name="subject" required><option value="">Choose a subject</option><?php foreach (SUBJECT_TAGS as $tag): ?><option <?= $subject===$tag?'selected':'' ?>><?= e($tag) ?></option><?php endforeach; ?></select></label>
<label>Grade<select name="grade" required><option value="">Choose a grade</option><?php foreach (GRADE_LEVELS as $g): ?><option value="<?= e($g) ?>" <?= $g===$grade?'selected':'' ?>>Grade <?= e($g) ?></option><?php endforeach; ?></select></label>
<label>Question title<input name="title" maxlength="180" required value="<?= e($headline) ?>"></label>
<label>Question details<textarea name="body" rows="6" maxlength="10000" required><?= e($body) ?></textarea></label>
<button class="global-action-button">Post question</button></form>
