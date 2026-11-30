<?php
header('Cache-Control: no-store');
?><!doctype html>
<html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title><?= e($title) ?> · DTech Peer Learning</title>
<link rel="icon" type="image/png" href="<?= e(asset(SCHOOL_LOGO)) ?>">
<link rel="stylesheet" href="<?= e(asset('css/base.css')) ?>">
<?php if (isset($stylesheet)): ?><link rel="stylesheet" href="<?= e(asset("css/$stylesheet.css")) ?>"><?php endif; ?>
<link rel="stylesheet" href="<?= e(asset('css/tiers.css')) ?>">
<script src="<?= e(asset('js/interact.js')) ?>" defer></script></head><body><a class="global-skip-link" href="#main">Skip to content</a>
<header class="global-print-header"><?= school_brand() ?> <?= e(SCHOOL_NAME) ?></header>
<?php if (isset($user)): require __DIR__ . '/nav.php';
endif; ?>
<main id="main" class="global-page-main">
<?php foreach (take_flashes() as $flash): ?><p role="status" class="global-status-message"><?= e($flash['message']) ?></p><?php endforeach; ?>
