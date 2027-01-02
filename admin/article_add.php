<?php
include_once 'inc/header.php';

if ($db && $db->link) {
    @$db->link->set_charset('utf8mb4');
    @$db->link->query("CREATE TABLE IF NOT EXISTS `tbl_articles` (
        `id` int(11) NOT NULL AUTO_INCREMENT,
        `title` varchar(255) NOT NULL,
        `youtube_url` varchar(500) DEFAULT NULL,
        `content_html` longtext DEFAULT NULL,
        `status` tinyint(1) NOT NULL DEFAULT 1,
        `created_at` datetime NOT NULL DEFAULT current_timestamp(),
        PRIMARY KEY (`id`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
}

$msg = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_article'])) {
    $title       = trim((string)($_POST['title'] ?? ''));
    $youtubeUrl  = trim((string)($_POST['youtube_url'] ?? ''));
    $contentHtml = trim((string)($_POST['content_html'] ?? ''));
    $status      = isset($_POST['status']) && (int)$_POST['status'] === 0 ? 0 : 1;

    if ($title === '') {
        $msg = "<div class='p-3 rounded-xl bg-rose-50 border border-rose-200 text-rose-700 text-xs font-bold'>আর্টিকেলের শিরোনাম (Title) দিন!</div>";
    } elseif ($db && $db->link) {
        $safeTitle   = mysqli_real_escape_string($db->link, $title);
        $safeYoutube = mysqli_real_escape_string($db->link, $youtubeUrl);
        $safeContent = mysqli_real_escape_string($db->link, $contentHtml);

        $ins = $db->insert("INSERT INTO `tbl_articles` (`title`, `youtube_url`, `content_html`, `status`) VALUES ('{$safeTitle}', '{$safeYoutube}', '{$safeContent}', {$status})");

        if ($ins) {
            if (isset($audit) && is_object($audit)) {
                $audit->log('article_add', "নতুন আর্টিকেল যুক্ত করা হয়েছে: {$title}", array(
                    'adminId'   => $sessionAdminId ?? 0,
                    'adminUser' => $sessionAdminUser ?? $adminRole,
                    'adminRole' => $adminRole,
                    'page_name' => 'article_add.php'
                ));
            }
            $msg = "<div class='p-3 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-700 text-xs font-bold'>আর্টিকেল সফলভাবে সংরক্ষণ করা হয়েছে! <a href='article_list.php' class='underline ml-2'>Article List দেখুন</a></div>";
        } else {
            $msg = "<div class='p-3 rounded-xl bg-rose-50 border border-rose-200 text-rose-700 text-xs font-bold'>আর্টিকেল সেভ করা যায়নি। আবার চেষ্টা করুন।</div>";
        }
    }
}
?>

<div class="max-w-4xl mx-auto space-y-6">
    <div class="flex items-center justify-between gap-3">
        <div>
            <h1 class="text-xl font-bold text-slate-800">Add Article</h1>
            <p class="text-xs text-slate-500">নতুন আর্টিকেল ও ইউটিউব ভিডিও গাইড যুক্ত করুন</p>
        </div>
        <a href="article_list.php" class="px-3.5 py-2 rounded-xl bg-slate-800 hover:bg-slate-900 text-white text-xs font-semibold transition">
            <i class="fa-solid fa-rectangle-list mr-1"></i> Article List
        </a>
    </div>

    <?php if ($msg !== '') echo $msg; ?>

    <form method="POST" action="" class="bg-white border border-slate-200 rounded-2xl shadow-sm p-6 space-y-4 text-xs">
        <div>
            <label class="block font-bold text-slate-700 mb-1">আর্টিকেলের শিরোনাম *</label>
            <input type="text" name="title" required placeholder="যেমন: ৪৬তম বিসিএস প্রস্তুতি গাইডলাইন" class="w-full px-3.5 py-2.5 border border-slate-300 rounded-xl focus:outline-none focus:ring-2 focus:ring-indigo-500">
        </div>

        <div>
            <label class="block font-bold text-slate-700 mb-1">YouTube Video URL (ঐচ্ছিক)</label>
            <input type="text" name="youtube_url" placeholder="https://www.youtube.com/watch?v=..." class="w-full px-3.5 py-2.5 border border-slate-300 rounded-xl focus:outline-none focus:ring-2 focus:ring-indigo-500">
        </div>

        <div>
            <label class="block font-bold text-slate-700 mb-1">আর্টিকেলের বিস্তারিত (HTML / Text)</label>
            <textarea name="content_html" rows="8" placeholder="এখানে আর্টিকেলের বিস্তারিত লিখুন..." class="w-full px-3.5 py-2.5 border border-slate-300 rounded-xl focus:outline-none focus:ring-2 focus:ring-indigo-500"></textarea>
        </div>

        <div>
            <label class="block font-bold text-slate-700 mb-1">স্ট্যাটাস</label>
            <select name="status" class="w-full sm:w-52 px-3.5 py-2.5 border border-slate-300 rounded-xl focus:outline-none focus:ring-2 focus:ring-indigo-500">
                <option value="1" selected>Published (Active)</option>
                <option value="0">Draft / Hidden</option>
            </select>
        </div>

        <div class="pt-2">
            <button type="submit" name="save_article" class="px-5 py-2.5 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white font-bold transition cursor-pointer">
                <i class="fa-solid fa-floppy-disk mr-1"></i> Save Article
            </button>
        </div>
    </form>
</div>

<?php include_once 'inc/footer.php'; ?>