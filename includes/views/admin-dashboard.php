<?php
// Page template: variables are prepared by admin/dashboard.php.
?>
<header class="staff-page-heading">
<div class="global-heading-row"><h1>School overview</h1><a class="global-secondary-button" href="<?= e(url('forum.php')) ?>">Open forum</a></div>
</header>
<div class="dashboard-metrics-grid">
<?php foreach (['teachers' => 'Active teachers', 'questions' => 'Visible questions', 'answers' => 'Visible answers', 'flags' => 'Open flags'] as $key => $label): ?>
<section class="global-content-card"><span class="dashboard-metric-icon" aria-hidden="true"><?= icon(['teachers'=>'school','questions'=>'book-open','answers'=>'check-circle','flags'=>'eye'][$key]) ?></span><h2><?= e($label) ?></h2><strong><?= e($counts[$key]) ?></strong></section>
<?php endforeach; ?></div>
