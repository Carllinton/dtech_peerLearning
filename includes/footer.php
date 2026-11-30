<?php if (!empty($viewerRank['pending_level_up']) && db_exec('UPDATE learner_stats SET pending_level_up=0 WHERE learner_id=? AND pending_level_up=1 AND evolution_tier=?', 'is', [$user['id'], $viewerRank['evolution_tier']])): ?>
<dialog data-promotion class="global-promotion-dialog" aria-labelledby="promotion-title"><span class="global-achievement-icon" aria-hidden="true"><?= icon('award') ?></span><h2 id="promotion-title">You leveled up!</h2>
<p>You reached <?= e($viewerRank['title_rank']) ?>.</p><?= author_badge($viewerRank) ?>
<form method="dialog"><button class="global-action-button">Continue</button></form></dialog>
<noscript><p>You leveled up to <?= e($viewerRank['title_rank']) ?>.</p></noscript>
<?php endif; ?></main><footer class="global-site-footer"><?= e(SCHOOL_NAME) ?> · <?= e(SCHOOL_ADDRESS) ?></footer></body></html>
