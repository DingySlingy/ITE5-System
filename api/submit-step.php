<?php
/**
 * API: Submit a Form Step via AJAX
 * ----------------------------------
 * POST /api/submit-step.php
 * Body: step, csrf_token, + step-specific fields
 * Returns JSON with xp, level, achievements, next_step info.
 */

if (session_status() === PHP_SESSION_NONE) session_start();

require_once __DIR__ . '/../includes/functions.php';

// Only accept POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    jsonResponse(false, 'Method not allowed.');
}

// CSRF check
validateCsrf();

$step = (int)($_POST['step'] ?? 0);
if ($step < 1 || $step > TOTAL_STEPS) {
    jsonResponse(false, 'Invalid step.');
}

// ── Step 1: Create user ───────────────────────────────────────
if ($step === 1) {
    $username = postStr('username', 60);
    $email    = postStr('email', 120);

    // Validate
    if (strlen($username) < 3 || !preg_match('/^[a-zA-Z0-9_]+$/', $username)) {
        jsonResponse(false, 'Username must be 3+ chars (letters, numbers, underscores).');
    }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        jsonResponse(false, 'Please enter a valid email address.');
    }

    $db = getDB();

    // Uniqueness checks
    $stmt = $db->prepare('SELECT 1 FROM users WHERE username = ?');
    $stmt->execute([$username]);
    if ($stmt->fetchColumn()) jsonResponse(false, 'Username already taken.');

    $stmt = $db->prepare('SELECT 1 FROM users WHERE email = ?');
    $stmt->execute([$email]);
    if ($stmt->fetchColumn()) jsonResponse(false, 'Email already registered.');

    // Insert user
    $stmt = $db->prepare(
        'INSERT INTO users (username, email, avatar_seed, start_time) VALUES (?, ?, ?, ?)'
    );
    $avatarSeed = bin2hex(random_bytes(8));
    $stmt->execute([$username, $email, $avatarSeed, time()]);
    $userId = (int)$db->lastInsertId();

    // Store in session
    $_SESSION['user_id']  = $userId;
    $_SESSION['username'] = $username;

    // Award XP + achievement
    $xpData      = addXp($userId, XP_PER_STEP);
    $achievement = unlockAchievement($userId, 'first_step');

    jsonResponse(true, 'Step 1 complete!', [
        'user_id'     => $userId,
        'xp'          => $xpData['xp'],
        'level'       => $xpData['level'],
        'xp_gained'   => XP_PER_STEP,
        'achievement' => $achievement,
        'next_step'   => 2,
    ]);
}

// ── Steps 2-4: Require existing session ──────────────────────
$userId = (int)($_SESSION['user_id'] ?? 0);
if (!$userId) {
    jsonResponse(false, 'Session expired. Please restart the form.');
}

$db = getDB();

// ── Step 2: Personal details ──────────────────────────────────
if ($step === 2) {
    $age      = (int)postStr('age', 3);
    $location = postStr('location', 100);
    $persona  = postStr('persona', 80);

    if ($age < 1 || $age > 120) {
        jsonResponse(false, 'Please enter a valid age.');
    }

    // Update user record
    $db->prepare('UPDATE users SET age = ?, location = ? WHERE id = ?')
       ->execute([$age, $location, $userId]);

    // Save responses
    $responses = [
        ['user_id' => $userId, 'key' => 'age',      'val' => $age],
        ['user_id' => $userId, 'key' => 'location',  'val' => $location],
        ['user_id' => $userId, 'key' => 'persona',   'val' => $persona],
    ];
    $insStmt = $db->prepare(
        'INSERT INTO form_responses (user_id, question_key, answer_value) VALUES (?, ?, ?)'
    );
    foreach ($responses as $r) {
        if ($r['val'] !== '') $insStmt->execute([$r['user_id'], $r['key'], $r['val']]);
    }

    $xpData      = addXp($userId, XP_PER_STEP);
    $achievement = unlockAchievement($userId, 'halfway_there');

    jsonResponse(true, 'Step 2 complete!', [
        'xp'          => $xpData['xp'],
        'level'       => $xpData['level'],
        'xp_gained'   => XP_PER_STEP,
        'leveled_up'  => $xpData['leveled_up'],
        'achievement' => $achievement,
        'next_step'   => 3,
    ]);
}

// ── Step 3: Interests ─────────────────────────────────────────
if ($step === 3) {
    $interests = $_POST['interests'] ?? [];
    if (!is_array($interests) || count($interests) === 0) {
        jsonResponse(false, 'Please select at least one interest.');
    }

    // Sanitize & limit
    $allowed   = ['technology','gaming','music','art','sports','cooking','travel','reading','science','film'];
    $interests = array_intersect($interests, $allowed);
    $value     = implode(',', $interests);

    $db->prepare('INSERT INTO form_responses (user_id, question_key, answer_value) VALUES (?, ?, ?)')
       ->execute([$userId, 'interests', $value]);

    $xpData      = addXp($userId, XP_PER_STEP);
    $achievement = unlockAchievement($userId, 'almost_done');

    jsonResponse(true, 'Step 3 complete!', [
        'xp'          => $xpData['xp'],
        'level'       => $xpData['level'],
        'xp_gained'   => XP_PER_STEP,
        'leveled_up'  => $xpData['leveled_up'],
        'achievement' => $achievement,
        'next_step'   => 4,
    ]);
}

// ── Step 4: Goals (final step) ────────────────────────────────
if ($step === 4) {
    $goal       = postStr('goal', 1000);
    $motivation = postStr('motivation', 80);

    if (strlen($goal) < 10) {
        jsonResponse(false, 'Please describe your goal in at least 10 characters.');
    }

    $insStmt = $db->prepare(
        'INSERT INTO form_responses (user_id, question_key, answer_value) VALUES (?, ?, ?)'
    );
    $insStmt->execute([$userId, 'goal',       $goal]);
    $insStmt->execute([$userId, 'motivation', $motivation]);

    $xpData       = addXp($userId, XP_PER_STEP);
    $achievement  = unlockAchievement($userId, 'champion');

    // Speed Runner check
    $user         = getUser($userId);
    $speedBadge   = null;
    if ($user && $user['start_time']) {
        $elapsed  = time() - (int)$user['start_time'];
        if ($elapsed <= SPEED_RUNNER_SECONDS) {
            $speedBadge = unlockAchievement($userId, 'speed_runner');
        }
    }

    // Refresh XP after potential speed badge
    $user = getUser($userId);

    jsonResponse(true, 'Quest complete!', [
        'xp'           => (int)$user['xp_points'],
        'level'        => (int)$user['level'],
        'xp_gained'    => XP_PER_STEP,
        'leveled_up'   => $xpData['leveled_up'],
        'achievement'  => $achievement,
        'speed_badge'  => $speedBadge,
        'complete'     => true,
        'redirect'     => '/gamified-form/success.php',
    ]);
}
