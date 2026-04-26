<?php
/**
 * API: Check Username Availability
 * ----------------------------------
 * GET /api/check-username.php?username=foo
 * Returns JSON: { available: bool }
 */

require_once __DIR__ . '/../config/database.php';

header('Content-Type: application/json');

$username = mb_substr(trim($_GET['username'] ?? ''), 0, 60);

if (strlen($username) < 3) {
    echo json_encode(['available' => false, 'message' => 'Too short']);
    exit;
}

if (!preg_match('/^[a-zA-Z0-9_]+$/', $username)) {
    echo json_encode(['available' => false, 'message' => 'Only letters, numbers, underscores']);
    exit;
}

$db   = getDB();
$stmt = $db->prepare('SELECT 1 FROM users WHERE username = ?');
$stmt->execute([$username]);

echo json_encode(['available' => !$stmt->fetchColumn()]);
