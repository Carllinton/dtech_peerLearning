<?php
// Page template: variables are prepared by login.php.
?>
<section class="login-page-panel">
<div class="login-brand-panel">
<div class="login-brand-name"><?= school_brand() ?><span>Peer Learning</span></div>
<div class="login-brand-intro"><div class="login-book-mark" aria-hidden="true"><i></i><i></i><i></i><?= icon('award') ?></div>
<h1>Learn together.</h1><p>Ask a subject question, share a solution, and earn experience as you help your classmates.</p></div>
<p><?= e(SCHOOL_NAME) ?></p></div>
<form class="login-account-form" method="post">
<?= csrf_field() ?><h2>Sign in</h2><p>Learners use their 12-digit LRN. Teachers and administrators use their school username.</p>
<?php if ($error !== ''): ?><p role="alert" class="global-status-message is-error"><?= e($error) ?></p><?php endif; ?>
<label>LRN or username<input name="username" autocomplete="username" required maxlength="64" value="<?= e($username) ?>"></label>
<label>Password<input type="password" name="password" required autocomplete="current-password"></label>
<button class="global-action-button">Sign in <?= icon('chevron-right') ?></button>
</form></section>
