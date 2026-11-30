<?php
require_once __DIR__.'/forum-data.php';
$viewerRank = null;
if ($user['user_type'] === 'learner') {
    $viewerRank = db_one('SELECT s.learner_id,s.xp_points,s.pending_level_up,s.evolution_tier,t.title title_rank,t.css_theme,u.full_name
        FROM learner_stats s JOIN evolution_tiers t ON t.tier_key=s.evolution_tier JOIN users u ON u.id=s.learner_id
        WHERE s.learner_id=?', 'i', [$user['id']]);
}
$links = match ($user['user_type']) {
    'admin' => ['admin/dashboard.php' => ['Overview', 'layout'], 'admin/tiers.php' => ['Tiers', 'award'],
                'admin/teachers.php' => ['Teachers', 'school'],
                'teacher/moderation.php' => ['Moderation', 'eye']],
    'teacher' => ['teacher/learners.php' => ['Learners', 'users'], 'teacher/queue.php' => ['Review queue', 'clipboard'], 'teacher/moderation.php' => ['Moderation', 'eye']],
    default => ['forum.php' => ['Forum', 'book-open'], 'profile.php' => ['Profile', 'user']],
};
$links['leaderboard.php'] = ['Leaderboard', 'award'];
?>
<header class="global-site-header"><div class="global-site-inner">
<a class="global-site-brand" href="<?= e(home_for($user['user_type'])) ?>"><?= school_brand() ?><span>Peer Learning</span></a>
<form class="global-question-search" method="get" action="<?= e(url('forum.php')) ?>" role="search">
<label for="global-question-query" class="global-sr-only">Search questions</label>
<input id="global-question-query" type="search" name="search" maxlength="120" placeholder="Search school questions" value="<?= e($search ?? '') ?>">
<?php if (isset($subject, $grade, $status)): foreach (['subject' => $subject, 'grade' => $grade, 'status' => $status] as $key => $value): ?><input type="hidden" name="<?= e($key) ?>" value="<?= e($value) ?>"><?php endforeach;
endif; ?>
<button aria-label="Search questions"><?= icon('search') ?></button></form>
<div class="global-account-tools">
<a class="global-profile-link" href="<?= e(url('profile.php')) ?>" aria-label="View profile for <?= e($user['full_name']) ?>">
<?php if ($viewerRank): ?><?= author_badge($viewerRank) ?>
<?php else: ?><span class="global-staff-identity"><strong><?= e($user['full_name']) ?></strong><small><?= $user['user_type'] === 'admin' ? 'Administrator' : 'Teacher' ?></small></span><?php endif; ?>
</a>
<form method="post" action="<?= e(url('logout.php')) ?>"><?= csrf_field() ?><button class="global-signout-button">Sign out</button></form></div>
</div></header>
<nav class="global-site-nav" aria-label="Main navigation"><div class="global-nav-links">
<?php foreach ($links as $path => [$label, $symbol]): $active = $path === ($activePage ?? ''); ?>
<a href="<?= e(url($path)) ?>" <?= $active ? 'aria-current="page" class="is-active"' : '' ?>><?= icon($symbol) ?><span><?= e($label) ?></span></a>
<?php endforeach; ?></div></nav>
