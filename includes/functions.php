<?php
/**
 * Helper Functions
 * -----------------
 * Sanitization, CSRF, XP management, achievement unlocking.
 */

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/constants.php';

// ── Output ────────────────────────────────────────────────────

/** Send JSON response and exit. */
function jsonResponse(bool $success, string $message, array $data = []): void {
    header('Content-Type: application/json');
    echo json_encode(array_merge(['success' => $success, 'message' => $message], $data));
    exit;
}

/** Escape output for safe HTML display. */
function h(string $str): string {
    return htmlspecialchars($str, ENT_QUOTES | ENT_HTML5, 'UTF-8');
}

// ── CSRF ──────────────────────────────────────────────────────

/** Generate (or retrieve) a session-bound CSRF token. */
function csrfToken(): string {
    if (session_status() === PHP_SESSION_NONE) session_start();
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

/** Validate CSRF token from POST; exits with error if invalid. */
function validateCsrf(): void {
    if (session_status() === PHP_SESSION_NONE) session_start();
    $token = trim($_POST['csrf_token'] ?? '');
    if (!hash_equals($_SESSION['csrf_token'] ?? '', $token)) {
        jsonResponse(false, 'Invalid security token. Please refresh and try again.');
    }
}

// ── Input ─────────────────────────────────────────────────────

/** Return a trimmed POST string, limited to $maxLen chars. */
function postStr(string $key, int $maxLen = 255): string {
    return mb_substr(trim($_POST[$key] ?? ''), 0, $maxLen);
}

// ── XP & Levels ───────────────────────────────────────────────

/**
 * Add XP to a user and update their computed level.
 * Returns ['xp' => int, 'level' => int, 'leveled_up' => bool].
 */
function addXp(int $userId, int $amount): array {
    $db = getDB();

    // Fetch current XP & level
    $stmt = $db->prepare('SELECT xp_points, level FROM users WHERE id = ?');
    $stmt->execute([$userId]);
    $row = $stmt->fetch();

    $newXp    = (int)$row['xp_points'] + $amount;
    $oldLevel = (int)$row['level'];
    $newLevel = calculateLevel($newXp);
    $leveledUp = $newLevel > $oldLevel;

    $db->prepare('UPDATE users SET xp_points = ?, level = ? WHERE id = ?')
       ->execute([$newXp, $newLevel, $userId]);

    return ['xp' => $newXp, 'level' => $newLevel, 'leveled_up' => $leveledUp];
}

// ── Achievements ──────────────────────────────────────────────

/**
 * Unlock an achievement for a user if not already unlocked.
 * Awards XP automatically. Returns achievement data or null.
 */
function unlockAchievement(int $userId, string $slug): ?array {
    $db = getDB();

    $stmt = $db->prepare('SELECT * FROM achievements WHERE slug = ?');
    $stmt->execute([$slug]);
    $achievement = $stmt->fetch();
    if (!$achievement) return null;

    // Check for duplicate
    $stmt = $db->prepare(
        'SELECT 1 FROM user_achievements WHERE user_id = ? AND achievement_id = ?'
    );
    $stmt->execute([$userId, $achievement['id']]);
    if ($stmt->fetchColumn()) return null; // Already unlocked

    // Record unlock
    $db->prepare('INSERT INTO user_achievements (user_id, achievement_id) VALUES (?, ?)')
       ->execute([$userId, $achievement['id']]);

    // Award XP for the badge
    addXp($userId, (int)$achievement['xp_reward']);

    return $achievement;
}

/** Fetch all achievements a user has unlocked (ordered by time). */
function getUserAchievements(int $userId): array {
    $db   = getDB();
    $stmt = $db->prepare(
        'SELECT a.*, ua.unlocked_at
           FROM achievements a
           JOIN user_achievements ua ON a.id = ua.achievement_id
          WHERE ua.user_id = ?
          ORDER BY ua.unlocked_at ASC'
    );
    $stmt->execute([$userId]);
    return $stmt->fetchAll();
}

/** Fetch a single user by ID. */
function getUser(int $userId): ?array {
    $db   = getDB();
    $stmt = $db->prepare('SELECT * FROM users WHERE id = ?');
    $stmt->execute([$userId]);
    $row  = $stmt->fetch();
    return $row ?: null;
}
