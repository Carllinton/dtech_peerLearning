<?php
// Page template: variables are prepared by teacher/queue.php.
?>
<header class="staff-page-heading">
<div class="global-heading-row"><h1>Answer review queue</h1><a class="global-secondary-button" href="<?= e(url('forum.php')) ?>">Open forum</a></div><p>Unverified solutions in your assigned subjects.</p>
</header>

<div data-queue-list><?php foreach ($rows as $a): $q = ['learner_id' => $a['question_author']]; ?>
<article class="global-content-card"><p class="global-post-meta"><?= e($a['subject_tag']) ?></p>
<h2><a href="<?= e(url('question.php?id='.$a['q_id'].'#answer-'.$a['ans_id'])) ?>"><?= e($a['title']) ?></a></h2>
<?= author_badge($a) ?><p class="global-post-body"><?= e($a['body']) ?></p><?php require dirname(__DIR__) . '/answer-controls.php'; ?></article>
<?php endforeach; ?></div><p data-queue-empty role="status" class="global-section-panel" <?= $rows?'hidden':'' ?>>All caught up. No answers are waiting for verification.</p>
