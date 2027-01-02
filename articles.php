<?php
include_once 'inc/header.php';

// Ensure table exists
if ($db && $db->link) {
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

function getYoutubeEmbedUrl($url) {
    $url = trim((string)$url);
    if ($url === '') return '';
    if (strpos($url, 'youtube.com/embed/') !== false) return $url;
    if (preg_match('/(?:youtube\.com\/watch\?v=|youtu\.be\/)([A-Za-z0-9_\-]{6,})/', $url, $m)) {
        return 'https://www.youtube.com/embed/' . $m[1];
    }
    return '';
}

$articles = ($db && $db->link) ? $db->select("SELECT * FROM tbl_articles WHERE status = 1 ORDER BY id DESC") : false;
?>

<div class="w-full max-w-5xl mx-auto my-8 px-4 space-y-6">
    <div class="text-center space-y-2">
        <span class="px-3 py-1 text-xs font-bold text-indigo-600 bg-indigo-50 rounded-full border border-indigo-100">ব্লগ ও ভিডিও গাইড</span>
        <h1 class="text-2xl md:text-3xl font-black text-slate-800 tracking-tight">আর্টিকেলসমূহ</h1>
        <p class="text-xs text-slate-500">চাকরির প্রস্তুতি ও গাইডলাইন বিষয়ক সর্বশেষ আর্টিকেল এবং ভিডিও</p>
    </div>

    <div class="space-y-6">
        <?php if ($articles && $articles->num_rows > 0): ?>
            <?php while ($row = $articles->fetch_assoc()): ?>
                <?php $embed = getYoutubeEmbedUrl($row['youtube_url'] ?? ''); ?>
                <article class="bg-white border border-slate-200 rounded-2xl p-6 shadow-sm space-y-4">
                    <div class="flex items-center justify-between gap-2 border-b border-slate-100 pb-3">
                        <h2 class="text-lg font-bold text-slate-800"><?php echo htmlspecialchars($row['title'], ENT_QUOTES, 'UTF-8'); ?></h2>
                        <span class="text-[11px] text-slate-400 shrink-0"><?php echo date('d M Y', strtotime($row['created_at'])); ?></span>
                    </div>

                    <?php if ($embed): ?>
                        <div class="w-full aspect-video rounded-xl overflow-hidden border border-slate-200">
                            <iframe class="w-full h-full" src="<?php echo htmlspecialchars($embed, ENT_QUOTES, 'UTF-8'); ?>" frameborder="0" allowfullscreen></iframe>
                        </div>
                    <?php endif; ?>

                    <?php if (!empty($row['content_html'])): ?>
                        <div class="prose max-w-none text-sm text-slate-700 leading-relaxed">
                            <?php echo $row['content_html']; ?>
                        </div>
                    <?php endif; ?>
                </article>
            <?php endwhile; ?>
        <?php else: ?>
            <div class="bg-white border border-slate-200 rounded-2xl p-10 text-center text-xs text-slate-400">
                এখনো কোনো আর্টিকেল প্রকাশ করা হয়নি।
            </div>
        <?php endif; ?>
    </div>
</div>

<?php include_once 'inc/footer.php'; ?>