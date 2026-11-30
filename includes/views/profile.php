<?php
// Page template: variables are prepared by profile.php.
?>
<article class="learner-profile">
    <div class="profile-banner" aria-hidden="true"></div>
    <aside class="profile-intro" aria-label="Learner summary">
        <header class="profile-identity">
            <span class="profile-avatar" aria-hidden="true"><?= icon('user') ?></span>
            <div><h1><?= e($viewerRank['full_name']) ?></h1>
                <h2 class="profile-xp"><?= icon('award') ?> <?= e($stats['xp_points']) ?> XP</h2>
            </div>
        </header>
        <p class="profile-rank"><?= e($stats['title']) ?></p>
        <dl class="profile-totals">
            <?php foreach (['Answers' => count($answers), 'Verified' => $stats['verified_answers_count'], 'Questions' => count($questions)] as $label => $count): ?>
                <div><dt><?= e($label) ?></dt><dd><?= e($count) ?></dd></div>
            <?php endforeach; ?>
        </dl>
        <section class="profile-about"><h2>About</h2>
            <p><?= icon('graduation') ?> Grade <?= e($account['grade_level']) ?></p>
            <p><?= icon('calendar') ?> Joined <?= e(date('j M Y', strtotime($account['created_at']))) ?></p>
            <?php if ($next): ?>
                <p><?= icon('award') ?> <?= e(max(0, $next['min_xp'] - $stats['xp_points'])) ?> XP to <?= e($next['title']) ?></p>
                <progress aria-label="Progress toward <?= e($next['title']) ?>" value="<?= e(min($stats['xp_points'], $next['min_xp'])) ?>" max="<?= e($next['min_xp']) ?>"></progress>
            <?php else: ?><p><?= icon('award') ?> Highest tier reached</p><?php endif; ?>
        </section>
    </aside>
    <div class="profile-activity">
        <nav class="profile-views" aria-label="Profile activity">
            <?php foreach ($tabs as $key => $label): ?>
                <a href="<?= e(url('profile.php?view='.$key)) ?>" <?= $view === $key ? 'aria-current="page"' : '' ?>>
                    <?= e($label) ?>
                </a>
            <?php endforeach; ?>
        </nav>
        <section class="profile-panel" aria-label="<?= e($tabs[$view]) ?>">
        <?php if ($view !== 'history'): ?>
        <?php if ($records): ?>
            <ul>
                <?php foreach ($records as $row): ?>
                    <li>
                        <?php if ($row['is_hidden']): ?>
                            <small>Hidden</small><strong><?= e($row['title']) ?></strong>
                        <?php else: ?>
                            <a href="<?= e(url('question.php?id='.$row['q_id'].($showAnswers ? '#answer-'.$row['ans_id'] : ''))) ?>"><?= e($row['title']) ?></a>
                        <?php endif; ?>
                        <?php if ($showAnswers): ?><p><?= e(mb_strimwidth($row['body'], 0, 160, '…')) ?></p><?php endif; ?>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php else: ?>
            <div class="profile-empty"><?= icon('clipboard') ?><p>You haven’t <?= $showAnswers ? 'answered' : 'asked' ?> a question yet.</p>
                <a href="<?= e(url($showAnswers ? 'forum.php' : 'ask.php')) ?>"><?= $showAnswers ? 'Browse questions' : 'Ask a question' ?></a>
            </div>
        <?php endif; ?>
    <?php else: ?>
        <?php if ($logs): ?>
            <ul>
                <?php foreach ($logs as $log): ?>
                    <li class="profile-log"><div><?= e(ucfirst(str_replace('_', ' ', $log['action_type']))) ?>
                        <small><?= e(date('M j, Y · g:i a', strtotime($log['created_at']))) ?></small>
                    </div><strong><?= e(sprintf('%+d', $log['xp_awarded'])) ?> XP</strong></li>
                <?php endforeach; ?>
            </ul>
        <?php else: ?><p>No XP activity yet.</p><?php endif; ?>
        <?php endif; ?>
        </section>
    </div>
</article>
