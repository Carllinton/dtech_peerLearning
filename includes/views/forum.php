<?php
// Page template: variables are prepared by forum.php.
?>
<div class="forum-board-layout"><div class="forum-feed-panel">
<form class="forum-search-form" method="get">
<?php if ($search !== ''): ?><input type="hidden" name="search" value="<?= e($search) ?>"><?php endif; ?>
<label>Subject<select name="subject"><option value="">All subjects</option><?php foreach (SUBJECT_TAGS as $tag): ?><option <?= $tag===$subject?'selected':'' ?>><?= e($tag) ?></option><?php endforeach; ?></select></label>
<label>Grade<select name="grade"><option value="">All grades</option><?php foreach (GRADE_LEVELS as $g): ?><option value="<?= e($g) ?>" <?= $g===$grade?'selected':'' ?>>Grade <?= e($g) ?></option><?php endforeach; ?></select></label>
<label>Answers<select name="status"><option value="">All questions</option>
<option value="unanswered" <?= $status==='unanswered'?'selected':'' ?>>Unanswered</option>
<option value="answered" <?= $status==='answered'?'selected':'' ?>>Answered</option></select></label>
<button class="global-secondary-button">Apply filters</button></form>
<header class="forum-question-intro"><div><h1>What are you<br>working on?</h1>
<?php if ($user['user_type'] === 'learner'): ?><a class="global-action-button" href="<?= e(url('ask.php')) ?>"><?= icon('plus') ?> Ask a question</a><?php endif; ?></div>
<span class="forum-prompt-art" aria-hidden="true"><i>?</i><b>✓</b></span></header>
<div class="forum-result-bar"><strong><?= e($count) ?> <?= $count===1?'question':'questions' ?><?= $search!==''?' matching “'.e($search).'”':'' ?></strong>
<?php if ($search !== '' || $subject !== '' || $grade || $status !== ''): ?><a href="<?= e(url('forum.php')) ?>">Clear filters</a><?php endif; ?></div>
<?php foreach ($rows as $row): $thread = url('question.php?id='.$row['q_id']); ?>
<article class="forum-question-row">
<p class="forum-question-meta"><?= e($row['subject_tag']) ?> · Grade <?= e($row['grade_level']) ?></p>
<h2><a href="<?= e($thread) ?>"><?= e($row['title']) ?></a></h2>
<div class="global-heading-row"><?= author_badge($row) ?><div class="forum-answer-tools"><small><?= e($row['answer_count']) ?> <?= (int)$row['answer_count']===1?'answer':'answers' ?></small>
<a class="forum-answer-link" href="<?= e($thread.($user['user_type']==='learner'?'#your-solution':'#answers')) ?>"><?= $user['user_type']==='learner'?'Answer':'View answers' ?></a></div></div></article>
<?php endforeach;
if (!$rows): ?><p class="global-section-panel">No questions match your filters.</p><?php endif; ?>
<nav aria-label="Forum pages" class="global-pagination-links">
<?php foreach (['Previous' => $page-1, 'Next' => $page+1] as $label => $n): if ($n >= 1 && $n <= $pages): ?><a href="<?= e(url('forum.php?'.http_build_query(['subject'=>$subject,'grade'=>$grade,'search'=>$search,'status'=>$status,'page'=>$n]))) ?>"><?= e($label) ?></a><?php endif;
endforeach; ?> <span>Page <?= e($page) ?> of <?= e($pages) ?></span></nav>
</div><aside class="forum-side-panel">
<?php if ($viewerRank): ?><section class="forum-rank-panel"><h2>Your progress</h2><?= author_badge($viewerRank) ?>
<strong><?= e(number_format((int)$viewerRank['xp_points'])) ?> XP</strong><a href="<?= e(url('profile.php')) ?>">View profile <?= icon('chevron-right') ?></a></section><?php endif; ?>
<?php if ($viewerRank): ?>
<section class="forum-goal-panel"><h2><?= icon('target') ?> Next milestone</h2>
<?php if ($nextTier): ?><strong><?= e($nextTier['title']) ?></strong><progress aria-label="XP toward next tier" value="<?= e(min($viewerRank['xp_points'],$nextTier['min_xp'])) ?>" max="<?= e($nextTier['min_xp']) ?>"></progress>
<p><?= e(max(0,$nextTier['min_xp']-$viewerRank['xp_points'])) ?> XP to go</p><?php else: ?><strong>Highest tier reached</strong><?php endif; ?>
<a href="<?= e(url('forum.php?status=unanswered')) ?>">Find an unanswered question <?= icon('chevron-right') ?></a></section><?php endif; ?>
<section class="forum-leaders-panel"><h2><?= icon('award') ?> School leaders</h2>
<?php foreach ($leaders as $leader): ?><p><span><?= e($leader['full_name']) ?></span><strong><?= e($leader['xp_points']) ?> XP</strong></p><?php endforeach;
if (!$leaders): ?><p>No active learners yet.</p><?php endif; ?>
<a href="<?= e(url('leaderboard.php')) ?>">Full leaderboard <?= icon('chevron-right') ?></a></section></aside></div>
