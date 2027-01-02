<?php
include_once ("../lib/Session.php");
Session::checkAdminSession();
include_once ("../lib/Database.php");

header('Content-Type: application/json; charset=utf-8');

$db = new Database();
if (!isset($db->link) || !($db->link instanceof mysqli)) {
    echo json_encode(['ok' => false, 'message' => 'DB connection failed']);
    exit();
}
$db->link->set_charset("utf8mb4");

$action = $_REQUEST['action'] ?? 'fetch';

if ($action === 'mark_read' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = (int)($_POST['id'] ?? 0);
    if ($id > 0) {
        $stmt = $db->link->prepare("DELETE FROM `admin_notifications` WHERE `id` = ?");
        if ($stmt) {
            $stmt->bind_param("i", $id);
            $stmt->execute();
            $stmt->close();
        }
    }
    $cntRes = $db->link->query("SELECT COUNT(*) AS total_unread FROM `admin_notifications` WHERE `is_read` = 0");
    $unreadCount = ($cntRes && $r = $cntRes->fetch_assoc()) ? (int)$r['total_unread'] : 0;
    echo json_encode(['ok' => true, 'unread_count' => $unreadCount]);
    exit();
}

if ($action === 'clear_all' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $db->link->query("DELETE FROM `admin_notifications`");
    echo json_encode(['ok' => true, 'unread_count' => 0, 'items' => array()]);
    exit();
}

$cntRes = $db->link->query("SELECT COUNT(*) AS total_unread FROM `admin_notifications` WHERE `is_read` = 0");
$unreadCount = ($cntRes && $r = $cntRes->fetch_assoc()) ? (int)$r['total_unread'] : 0;

$items = array();
$listRes = $db->link->query("SELECT `id`, `type`, `title`, `message`, `target_url`, `is_read`, `created_at` FROM `admin_notifications` ORDER BY `id` DESC LIMIT 15");
if ($listRes && $listRes->num_rows > 0) {
    while ($row = $listRes->fetch_assoc()) {
        $items[] = $row;
    }
}

echo json_encode(['ok' => true, 'unread_count' => $unreadCount, 'items' => $items]);