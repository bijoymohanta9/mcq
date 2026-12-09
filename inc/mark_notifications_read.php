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
if (!$db || !$db->link) {
    echo json_encode(['ok' => false, 'reason' => 'db_error']);
    exit();
}

@$db->link->set_charset('utf8mb4');
@$db->link->query("SET time_zone = '+06:00'");

$userId = (int)(Session::get("userId") ?? Session::get("user_id") ?? Session::get("userid") ?? Session::get("id") ?? $_SESSION['userId'] ?? $_SESSION['user_id'] ?? 0);

if ($userId <= 0 && !empty(Session::get('email'))) {
    $safeEmail = mysqli_real_escape_string($db->link, (string)Session::get('email'));
    $uRes = $db->select("SELECT userid FROM tbl_user WHERE email = '$safeEmail' LIMIT 1");
    if ($uRes && $uRes->num_rows > 0) {
        $userId = (int)$uRes->fetch_assoc()['userid'];
    }
}

$notifKey = isset($_POST['notif_key']) ? trim((string)$_POST['notif_key']) : '';
$notifKey = preg_replace('/[^a-zA-Z0-9_\-]/', '', $notifKey);

if ($userId > 0 && $notifKey !== '') {
    $createSql = "CREATE TABLE IF NOT EXISTS `tbl_notification_read` (
        `id` int(11) NOT NULL AUTO_INCREMENT,
        `user_id` int(11) NOT NULL,
        `notif_key` varchar(120) NOT NULL,
        `read_at` datetime NOT NULL DEFAULT current_timestamp(),
        PRIMARY KEY (`id`),
        UNIQUE KEY `uniq_user_notif` (`user_id`, `notif_key`),
        KEY `idx_user_id` (`user_id`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";
    $db->link->query($createSql);

    $safeKey = mysqli_real_escape_string($db->link, $notifKey);
    $nowDhaka = date('Y-m-d H:i:s');

    $sql = "INSERT INTO `tbl_notification_read` (`user_id`, `notif_key`, `read_at`)
            VALUES ($userId, '$safeKey', '$nowDhaka')
            ON DUPLICATE KEY UPDATE `read_at` = '$nowDhaka'";
    $ok = $db->link->query($sql);

    // অবশিষ্ট unread সংখ্যা গণনা
    $remRes = $db->select("SELECT COUNT(*) AS cnt FROM `tbl_notification_read` WHERE `user_id` = $userId");
    $readTotal = ($remRes && $remRes->num_rows > 0) ? (int)$remRes->fetch_assoc()['cnt'] : 0;

    echo json_encode([
        'ok' => (bool)$ok,
        'notif_key' => $notifKey,
        'read_count' => $readTotal
    ]);
} else {
    echo json_encode(['ok' => false, 'reason' => 'invalid_request']);
}