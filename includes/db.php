<?php
/**
 * includes/db.php — Cloud-Ready Database Connection
 * ---------------------------------------------------
 * Drop-in companion to config/database.php.
 * Use this file when you need a one-line DB include
 * anywhere in the project without repeating config logic.
 *
 * Usage:
 *   require_once __DIR__ . '/../includes/db.php';
 *   $db = db();   // Returns the singleton PDO instance
 *
 * Environment Variables (set in Vercel dashboard or .env locally):
 * ┌─────────────┬──────────────────┬──────────────────────────────┐
 * │ Variable    │ Local (XAMPP)    │ Cloud (Vercel + Supabase)    │
 * ├─────────────┼──────────────────┼──────────────────────────────┤
 * │ DB_HOST     │ localhost        │ db.xxx.supabase.co           │
 * │ DB_PORT     │ 3306             │ 5432 (PG) / 3306 (MySQL)    │
 * │ DB_NAME     │ gamified_form_db │ postgres (Supabase default)  │
 * │ DB_USER     │ root             │ postgres                     │
 * │ DB_PASS     │ (empty)          │ your-supabase-password       │
 * │ DB_DRIVER   │ mysql            │ pgsql (Supabase/PG)         │
 * │             │                  │ mysql (PlanetScale/Railway)  │
 * └─────────────┴──────────────────┴──────────────────────────────┘
 *
 * Security notes:
 *  - Credentials are NEVER hardcoded. getenv() reads from the server
 *    environment; they are invisible in source code and Git history.
 *  - PDO::ATTR_EMULATE_PREPARES = false enforces real prepared
 *    statements, preventing SQL injection at the driver level.
 *  - Errors are logged server-side only; clients never see raw messages.
 */

// ── Load core config if not already done ──────────────────────
if (!defined('DB_HOST')) {
    require_once __DIR__ . '/../config/database.php';
}

/**
 * db() — Returns the singleton PDO instance.
 * Alias of getDB() from config/database.php.
 * Provided as a shorter convenience function.
 */
function db(): PDO {
    return getDB();
}

// ── Production session hardening ───────────────────────────────
// Activate HTTPS-only, SameSite-strict cookies when running in
// a cloud environment (APP_ENV=production).
if (getenv('APP_ENV') === 'production') {
    // Must be called BEFORE session_start()
    if (session_status() === PHP_SESSION_NONE) {
        session_set_cookie_params([
            'lifetime' => 0,
            'path'     => '/',
            'domain'   => '',         // Let PHP detect the domain
            'secure'   => true,       // HTTPS only
            'httponly' => true,       // No JS access to session cookie
            'samesite' => 'Strict',   // No cross-site requests
        ]);
    }
}

// ── Simple rate-limiter (session-based) ────────────────────────
// Prevents brute-force on API endpoints.
// Usage: rateLimit('submit_step', 10, 60); // max 10 calls per 60s
function rateLimit(string $key, int $maxHits, int $windowSeconds): void {
    if (session_status() === PHP_SESSION_NONE) session_start();

    $now       = time();
    $storeKey  = 'rl_' . $key;
    $data      = $_SESSION[$storeKey] ?? ['hits' => 0, 'window_start' => $now];

    // Reset window if expired
    if ($now - $data['window_start'] > $windowSeconds) {
        $data = ['hits' => 0, 'window_start' => $now];
    }

    $data['hits']++;
    $_SESSION[$storeKey] = $data;

    if ($data['hits'] > $maxHits) {
        http_response_code(429);
        header('Content-Type: application/json');
        $retryAfter = $windowSeconds - ($now - $data['window_start']);
        header("Retry-After: {$retryAfter}");
        echo json_encode([
            'success' => false,
            'message' => 'Too many requests. Please wait and try again.',
        ]);
        exit;
    }
}
