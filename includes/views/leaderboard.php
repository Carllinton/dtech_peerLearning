<?php
// Page template: variables are prepared by leaderboard.php.
?>
<div class="global-heading-row">
<div><h1>Leaderboard</h1><p>Learner standings by current XP. Equal scores share a place.</p></div>
<form method="get" class="leaderboard-filter-form">
<label for="grade">Ranking group</label>
<div><select id="grade" name="grade"><option value="">Whole school</option>
<?php foreach (GRADE_LEVELS as $g): ?><option value="<?= e($g) ?>" <?= $grade === $g ? 'selected' : '' ?>>Grade <?= e($g) ?></option><?php endforeach; ?>
</select><button class="global-secondary-button">View</button></div></form>
</div>
<?php if (!$rows): ?><p class="global-section-panel">No active learners in this group yet.</p>
<?php else: ?><div class="leaderboard-board-layout">
<section class="leaderboard-podium-panel" aria-labelledby="podium-heading">
<h2 id="podium-heading"><?= $grade ? e('Grade '.$grade) : 'School' ?> podium</h2>
<div class="leaderboard-podium-steps">
<?php foreach (array_slice($rows, 0, 3) as $row): ?>
<div class="leaderboard-podium-place">
<?= author_badge($row) ?>
<strong class="leaderboard-podium-score"><?= e(number_format((int)$row['xp_points'])) ?> XP</strong>
<div class="leaderboard-podium-block"><span>#<?= e($row['place']) ?></span></div>
</div><?php endforeach; ?></div>
</section>
<section class="leaderboard-ranking-panel" aria-labelledby="standings-heading">
<div class="global-heading-row"><h2 id="standings-heading">Standings</h2><small><?= e(count($rows)) ?> <?= count($rows) === 1 ? 'learner' : 'learners' ?></small></div>
<ol class="leaderboard-ranking-list"><?php foreach (array_slice($rows, 0, 7) as $row) {
    standing_row($row, $user['id']);
} ?></ol>
<?php if (count($rows) > 7): ?><details><summary>Show <?= e(count($rows)-7) ?> more</summary>
<ol start="8" class="leaderboard-ranking-list"><?php foreach (array_slice($rows, 7) as $row) {
    standing_row($row, $user['id']);
} ?></ol></details><?php endif; ?>
</section></div><?php endif; ?>
