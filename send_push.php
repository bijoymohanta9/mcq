<?php
header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/vendor/autoload.php';
require_once __DIR__ . '/lib/Database.php';

use Minishlink\WebPush\WebPush;
use Minishlink\WebPush\Subscription;

$db = new Database();
if (!isset($db->link) || !($db->link instanceof mysqli)) {
    http_response_code(500);
    echo json_encode(['ok' => false, 'message' => 'Database connection failed']);
    exit;
}
$db->link->set_charset('utf8mb4');

// নোটিফিকেশনের তথ্য (POST বা ডিফল্ট)
$title = trim($_POST['title'] ?? 'JobSheba নতুন আপডেট');
$body  = trim($_POST['body'] ?? 'নতুন নিয়োগ বিজ্ঞপ্তি ও মডেল টেস্ট যুক্ত হয়েছে।');
$url   = trim($_POST['url'] ?? 'https://www.jobsheba.com/');

$auth = [
    'VAPID' => [
        'subject'    => 'mailto:support@jobsheba.com',
        'publicKey'  => 'BC9BTuvpISGFT24HFBQM0mtZTHb3K8igRm6-YlaESDDoGAYcEeyClbVgvhGX79UvxxnBroLhr3YL8UQo__k1L4A',
        'privateKey' => 'cZB0k6SKyDyBQ4JTVVDPF1rIZg4DpVJVU-a3mCX-rAI',
    ],
];

$webPush = new WebPush($auth);

$res = $db->link->query("SELECT `id`, `endpoint`, `p256dh`, `auth` FROM `push_subscriptions`");
if (!$res || $res->num_rows === 0) {
    echo json_encode(['ok' => false, 'message' => 'কোনো সাবস্ক্রাইবার পাওয়া যায়নি।']);
    exit;
}

$payload = json_encode([
    'title' => $title,
    'body'  => $body,
    'url'   => $url,
], JSON_UNESCAPED_UNICODE);

$count = 0;
while ($row = $res->fetch_assoc()) {
    $subscription = Subscription::create([
        'endpoint' => $row['endpoint'],
        'keys' => [
            'p256dh' => $row['p256dh'],
            'auth'   => $row['auth'],
        ],
    ]);
    $webPush->queueNotification($subscription, $payload);
    $count++;
}

$sent = 0;
$failed = 0;
foreach ($webPush->flush() as $report) {
    $endpoint = $report->getRequest()->getUri()->__toString();
    if ($report->isSuccess()) {
        $sent++;
    } else {
        $failed++;
        // যদি ইউজার ব্রাউজার থেকে পারমিশন বন্ধ করে দেয় বা সাবস্ক্রিপশন মেয়াদোত্তীর্ণ হয়, তবে ডাটাবেজ থেকে ডিলিট
        if ($report->isSubscriptionExpired()) {
            $hash = hash('sha256', $endpoint);
            $safeHash = mysqli_real_escape_string($db->link, $hash);
            $db->link->query("DELETE FROM `push_subscriptions` WHERE `endpoint_hash` = '{$safeHash}'");
        }
    }
}

echo json_encode([
    'ok'     => true,
    'total'  => $count,
    'sent'   => $sent,
    'failed' => $failed,
]);