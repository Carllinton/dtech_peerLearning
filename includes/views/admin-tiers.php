<?php
// Page template: variables are prepared by admin/tiers.php.
?>
<header class="staff-page-heading">
<h1>Evolution tiers</h1><p>Set XP milestones, rank appearance and moderation privileges.</p>
</header>

<?php if ($error): ?><p role="alert" class="global-status-message is-error"><?= e($error) ?></p><?php endif; ?>
<form method="post"><?= csrf_field() ?><?php foreach ($rows as $r): $prefix = 'tier['.$r['tier_key'].']'; ?>
<fieldset class="global-content-card"><legend><?= icon('award') ?> <?= e(str_replace('_',' ',$r['tier_key'])) ?></legend>
<div class="global-field-grid"><label>Rank title<input required maxlength="64" name="<?= e($prefix.'[name]') ?>" value="<?= e($r['title']) ?>"></label>
<label>Minimum XP<input required type="number" min="0" max="2147483647" name="<?= e($prefix.'[xp]') ?>" value="<?= e($r['min_xp']) ?>" <?= (int)$r['min_xp']===0?'readonly':'' ?>></label>
<label>Frame theme<select name="<?= e($prefix.'[theme]') ?>"><?php foreach (TIER_THEMES as $theme): ?><option <?= $theme===$r['css_theme']?'selected':'' ?>><?= e($theme) ?></option><?php endforeach; ?></select></label></div>
<div class="global-action-row"><label class="global-check-label"><input type="checkbox" name="<?= e($prefix.'[flag]') ?>" <?= $r['can_flag_posts']?'checked':'' ?>>Can flag posts</label>
<label class="global-check-label"><input type="checkbox" name="<?= e($prefix.'[hide]') ?>" <?= $r['can_hide_posts']?'checked':'' ?>>Can hide posts</label></div></fieldset><?php endforeach; ?>
<button class="global-action-button">Save tiers</button></form>
