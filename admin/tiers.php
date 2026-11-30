<?php
declare(strict_types=1);
require dirname(__DIR__).'/includes/forum-data.php';
$user = require_role('admin');
$error = '';
if (is_post()) {
    csrf_check();
    try {
        transaction(function () {
            $rows = db_all('SELECT tier_key,min_xp FROM evolution_tiers ORDER BY min_xp FOR UPDATE');
            $edits = []; $previous = -1;
            foreach ($rows as $i => $r) {
                $key = $r['tier_key']; $entry = $_POST['tier'][$key] ?? [];
                $xp = filter_var($entry['xp'] ?? null, FILTER_VALIDATE_INT);
                $name = is_string($entry['name'] ?? null)?trim($entry['name']):'';
                $theme = $entry['theme'] ?? '';
                if (!valid_text($name, 64) || !in_array($theme, TIER_THEMES, true) || $xp === false || $xp > 2147483647
                    || ($i === 0 && $xp !== 0) || $xp <= $previous) {
                    throw new DomainException('Enter a title and theme for every tier. Thresholds must start at zero and increase strictly.');
                }
                $previous = $xp;
                $edits[] = ['key' => $key, 'old' => (int)$r['min_xp'], 'xp' => $xp, 'name' => $name, 'theme' => $theme,
                    'flag' => (int)isset($entry['flag']), 'hide' => (int)isset($entry['hide'])];
            }
            // Move decreases from the bottom up and increases from the top down to preserve unique thresholds.
            $ordered = array_merge(array_filter($edits, fn($r) => $r['xp'] <= $r['old']),
                array_reverse(array_filter($edits, fn($r) => $r['xp'] > $r['old'])));
            foreach ($ordered as $r) {
                db_exec('UPDATE evolution_tiers SET title=?,min_xp=?,css_theme=?,can_flag_posts=?,can_hide_posts=? WHERE tier_key=?',
                    'sisiis', [$r['name'], $r['xp'], $r['theme'], $r['flag'], $r['hide'], $r['key']]);
            }
        });
        flash('Evolution tiers saved.');
        redirect(url('admin/tiers.php'));
    } catch (DomainException $failure) {
        $error = $failure->getMessage();
    }
}
$rows = db_all('SELECT * FROM evolution_tiers ORDER BY min_xp');
$title = 'Evolution tiers';
$activePage = 'admin/tiers.php';
$stylesheet = 'staff';
require dirname(__DIR__).'/includes/header.php';
require dirname(__DIR__) . '/includes/views/admin-tiers.php';
require dirname(__DIR__) . '/includes/footer.php';
