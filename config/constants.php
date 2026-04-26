<?php
/**
 * Application Constants
 * ----------------------
 * XP thresholds, level definitions, form steps, app-wide settings.
 */

// ── XP awarded per completed step ────────────────────────────
define('XP_PER_STEP', 25);

// ── Level thresholds (minimum XP required) ───────────────────
define('LEVELS', [
    1 => 0,
    2 => 100,
    3 => 250,
    4 => 500,
    5 => 1000,
]);

// ── Form step metadata ────────────────────────────────────────
define('FORM_STEPS', [
    1 => ['title' => 'Your Identity',  'subtitle' => 'Let\'s start your adventure'],
    2 => ['title' => 'About You',      'subtitle' => 'Tell us a little more'],
    3 => ['title' => 'Your Interests', 'subtitle' => 'What makes you tick?'],
    4 => ['title' => 'Your Goals',     'subtitle' => 'What are you aiming for?'],
]);

define('TOTAL_STEPS', count(FORM_STEPS));

// ── Speed Runner threshold in seconds ─────────────────────────
define('SPEED_RUNNER_SECONDS', 120);

// ── App metadata ──────────────────────────────────────────────
define('APP_NAME', 'QuestForm');

/**
 * Calculate the level for a given XP amount.
 */
function calculateLevel(int $xp): int {
    $level = 1;
    foreach (LEVELS as $lvl => $threshold) {
        if ($xp >= $threshold) {
            $level = $lvl;
        }
    }
    return $level;
}

/**
 * Get XP needed to reach the next level.
 */
function xpToNextLevel(int $currentXp): int {
    foreach (LEVELS as $lvl => $threshold) {
        if ($currentXp < $threshold) {
            return $threshold - $currentXp;
        }
    }
    return 0; // Max level reached
}
