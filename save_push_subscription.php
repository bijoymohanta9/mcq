<?php
header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['ok' => false, 'message' => 'Method not allowed']);
    exit;
}

$filepath = realpath(dirname(__FILE__));
include_once($filepath . '/lib/Database.php');

$db = new Database();
if (!isset($db->link) || !($db->link instanceof mysqli)) {
    http_response_code(500);
    echo json_encode(['ok' => false, 'message' => 'Database connection failed']);
    exit;
}

$db->link->set_charset('utf8mb4');

$raw = file_get_contents('php://input');
$data = json_decode($raw, true);

$endpoint = trim((string)($data['endpoint'] ?? ''));
$p256dh   = trim((string)($data['keys']['p256dh'] ?? ''));
$auth     = trim((string)($data['keys']['auth'] ?? ''));
$ua       = substr((string)($_SERVER['HTTP_USER_AGENT'] ?? ''), 0, 250);

if ($endpoint === '' || $p256dh === '' || $auth === '') {
    http_response_code(400);
    echo json_encode(['ok' => false, 'message' => 'Invalid subscription payload']);
    exit;
}

$hash         = hash('sha256', $endpoint);
$safeEndpoint = mysqli_real_escape_string($db->link, $endpoint);
$safeHash     = mysqli_real_escape_string($db->link, $hash);
$safeP256dh   = mysqli_real_escape_string($db->link, $p256dh);
$safeAuth     = mysqli_real_escape_string($db->link, $auth);
$safeUa       = mysqli_real_escape_string($db->link, $ua);

$sql = "INSERT INTO `push_subscriptions` (`endpoint`, `endpoint_hash`, `p256dh`, `auth`, `user_agent`)
        VALUES ('{$safeEndpoint}', '{$safeHash}', '{$safeP256dh}', '{$safeAuth}', '{$safeUa}')
        ON DUPLICATE KEY UPDATE
          `p256dh` = VALUES(`p256dh`),
          `auth` = VALUES(`auth`),
          `user_agent` = VALUES(`user_agent`),
          `updated_at` = CURRENT_TIMESTAMP";

$ok = $db->link->query($sql);

echo json_encode([
    'ok' => (bool)$ok,
    'message' => $ok ? 'Push subscription saved' : 'Failed to save subscription'
]);