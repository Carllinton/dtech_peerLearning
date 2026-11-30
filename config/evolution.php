<?php
declare(strict_types=1);

// Reversals mirror the original event. The verification award is fixed.
const XP_AWARDS = [
    'question_posted' => 5,
    'answer_posted' => 10,
    'answer_upvoted' => 5,
    'teacher_verified' => 50,
];
const XP_REVERSALS = [
    'upvote_removed' => 'answer_upvoted',
    'verification_removed' => 'teacher_verified',
];
// Thresholds, display titles and privileges are read from evolution_tiers.
const TIER_THEMES = ['tier-novice', 'tier-buddy', 'tier-tutor', 'tier-scholar'];
