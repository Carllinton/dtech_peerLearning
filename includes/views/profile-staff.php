<?php
// Staff profile template.
?>
    <article class="learner-profile">
        <div class="profile-banner" aria-hidden="true"></div>
        <header class="profile-intro profile-identity">
            <span class="profile-avatar" aria-hidden="true"><?= icon('user') ?></span>
            <div><h1><?= e($user['full_name']) ?></h1><p class="profile-rank"><?= e($role) ?></p></div>
        </header>
        <section class="profile-about"><h2>Account details</h2>
            <p><?= icon('user') ?> Username: <?= e($user['username']) ?></p>
            <p><?= icon('calendar') ?> Joined <?= e(date('j M Y', strtotime($account['created_at']))) ?></p>
        </section>
    </article>
    