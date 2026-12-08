<?php
date_default_timezone_set('Asia/Dhaka');
$filepath = realpath(dirname(__FILE__));
include_once ($filepath.'/../lib/Session.php');
Session::init();
include_once ($filepath.'/../lib/Database.php');

header('Content-Type: application/json; charset=utf-8');

if (Session::get("login") != true) {
    echo json_encode(['ok' => false, 'reason' => 'not_logged_in']);
    exit();
}

$db = new Database();
$userId = (int)(Session::get("userId") ?? Session::get("user_id") ?? Session::get("id") ?? $_SESSION['userId'] ?? $_SESSION['user_id'] ?? 0);

if ($userId <= 0 && !empty(Session::get('email'))) {
    $safeEmail = mysqli_real_escape_string($db->link, Session::get('email'));
    $uRes = $db->select("SELECT userid FROM tbl_user WHERE email = '$safeEmail' LIMIT 1");
    if ($uRes && $uRes->num_rows > 0) {
        $userId = (int)$uRes->fetch_assoc()['userid'];
    }
}

if ($userId > 0) {
    $db->link->query("CREATE TABLE IF NOT EXISTS `tbl_notification_seen` (
        `user_id` int(11) NOT NULL PRIMARY KEY,
        `last_seen_at` datetime NOT NULL DEFAULT current_timestamp()
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

    $ok = $db->link->query("INSERT INTO `tbl_notification_seen` (`user_id`, `last_seen_at`) VALUES ($userId, NOW())
                            ON DUPLICATE KEY UPDATE `last_seen_at` = NOW()");
    echo json_encode(['ok' => (bool)$ok, 'user_id' => $userId]);
} else {
    echo json_encode(['ok' => false, 'reason' => 'no_user_id']);
}