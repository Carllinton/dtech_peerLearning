<?php
declare(strict_types=1);
require __DIR__ . '/includes/forum-data.php';
$user = require_login();
$grade = get_int('grade');
if (!in_array($grade, GRADE_LEVELS, true)) {
    $grade = 0;
}
$sql = 'SELECT s.learner_id, s.xp_points, u.full_name, u.grade_level,
               t.title AS title_rank, t.css_theme
        FROM learner_stats s JOIN users u ON u.id=s.learner_id
        JOIN evolution_tiers t ON t.tier_key=s.evolution_tier
        WHERE u.is_active=1';
if ($grade) {
    $sql .= ' AND u.grade_level=?';
}
$rows = db_all($sql . ' ORDER BY s.xp_points DESC, u.full_name, u.id', $grade ? 'i' : '', $grade ? [$grade] : []);
$previous = null;
$rank = 0;
foreach ($rows as $i => $row) {
    $points = (int)$row['xp_points'];
    if ($points !== $previous) {
        $rank = $i + 1;
    }
    $rows[$i]['place'] = $rank;
    $previous = $points;
}

function standing_row(array $row, int $viewer): void
{
    $own = (int)$row['learner_id'] === $viewer;
    ?>
    <li class="leaderboard-standing-row<?= $own ? ' is-selected' : '' ?>">
        <span class="leaderboard-place-number" aria-label="Place <?= e($row['place']) ?>">#<?= e($row['place']) ?></span>
        <div><?= author_badge($row) ?><?php if ($own): ?><small class="leaderboard-viewer-label">You</small><?php endif; ?></div>
        <strong class="leaderboard-score-value"><?= e(number_format((int)$row['xp_points'])) ?> XP</strong>
    </li>
    <?php

}

$title = 'Leaderboard';
$activePage = 'leaderboard.php';
$stylesheet = 'leaderboard';
require __DIR__ . '/includes/header.php';
require __DIR__ . '/includes/views/leaderboard.php';
require __DIR__ . '/includes/footer.php';
