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

function adminGetYoutubeEmbedUrl($url) {
    $url = trim((string)$url);
    if ($url === '') return '';
    if (strpos($url, 'youtube.com/embed/') !== false) return $url;
    if (preg_match('/(?:youtube\.com\/watch\?v=|youtu\.be\/)([A-Za-z0-9_\-]{6,})/', $url, $m)) {
        return 'https://www.youtube.com/embed/' . $m[1];
    }
    return '';
}

$msg = '';

// Delete article — ONLY for Super Admin ($isSuperAdmin)
if (isset($_GET['delete_id'])) {
    if (!$isSuperAdmin) {
        $msg = "<div class='p-3 rounded-xl bg-rose-50 border border-rose-200 text-rose-700 text-xs font-bold'>শুধুমাত্র Admin আর্টিকেল ডিলিট করতে পারবেন।</div>";
    } else {
        $delId = (int)$_GET['delete_id'];
        if ($delId > 0 && $db && $db->link) {
            $delRes = $db->delete("DELETE FROM `tbl_articles` WHERE `id` = {$delId} LIMIT 1");
            if ($delRes) {
                if (isset($audit) && is_object($audit)) {
                    $audit->log('article_delete', "আর্টিকেল ID #{$delId} ডিলিট করা হয়েছে।", array(
                        'adminId'   => $sessionAdminId ?? 0,
                        'adminUser' => $sessionAdminUser ?? $adminRole,
                        'adminRole' => $adminRole,
                        'page_name' => 'article_list.php'
                    ));
                }
                $msg = "<div class='p-3 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-700 text-xs font-bold'>আর্টিকেল সফলভাবে ডিলিট করা হয়েছে।</div>";
            }
        }
    }
}

// Update article — ONLY for Super Admin ($isSuperAdmin)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_article'])) {
    if (!$isSuperAdmin) {
        $msg = "<div class='p-3 rounded-xl bg-rose-50 border border-rose-200 text-rose-700 text-xs font-bold'>শুধুমাত্র Admin আর্টিকেল এডিট করতে পারবেন।</div>";
    } else {
        $editId      = (int)($_POST['edit_id'] ?? 0);
        $title       = trim((string)($_POST['title'] ?? ''));
        $youtubeUrl  = trim((string)($_POST['youtube_url'] ?? ''));
        $contentHtml = trim((string)($_POST['content_html'] ?? ''));
        $status      = isset($_POST['status']) && (int)$_POST['status'] === 0 ? 0 : 1;

        if ($editId > 0 && $title !== '' && $db && $db->link) {
            $safeTitle   = mysqli_real_escape_string($db->link, $title);
            $safeYoutube = mysqli_real_escape_string($db->link, $youtubeUrl);
            $safeContent = mysqli_real_escape_string($db->link, $contentHtml);

            $upd = $db->update("UPDATE `tbl_articles` SET `title` = '{$safeTitle}', `youtube_url` = '{$safeYoutube}', `content_html` = '{$safeContent}', `status` = {$status} WHERE `id` = {$editId} LIMIT 1");
            if ($upd) {
                if (isset($audit) && is_object($audit)) {
                    $audit->log('article_edit', "আর্টিকেল ID #{$editId} আপডেট করা হয়েছে: {$title}", array(
                        'adminId'   => $sessionAdminId ?? 0,
                        'adminUser' => $sessionAdminUser ?? $adminRole,
                        'adminRole' => $adminRole,
                        'page_name' => 'article_list.php'
                    ));
                }
                $msg = "<div class='p-3 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-700 text-xs font-bold'>আর্টিকেল সফলভাবে আপডেট করা হয়েছে।</div>";
            }
        }
    }
}

// Edit mode record (only for Super Admin)
$editArticle = null;
if ($isSuperAdmin && isset($_GET['edit_id'])) {
    $eId = (int)$_GET['edit_id'];
    if ($eId > 0 && $db && $db->link) {
        $eRes = $db->select("SELECT * FROM `tbl_articles` WHERE `id` = {$eId} LIMIT 1");
        if ($eRes && $eRes->num_rows > 0) {
            $editArticle = $eRes->fetch_assoc();
        }
    }
}

// View mode record (both Admin & Co-Admin)
$viewArticle = null;
if (isset($_GET['view_id'])) {
    $vId = (int)$_GET['view_id'];
    if ($vId > 0 && $db && $db->link) {
        $vRes = $db->select("SELECT * FROM `tbl_articles` WHERE `id` = {$vId} LIMIT 1");
        if ($vRes && $vRes->num_rows > 0) {
            $viewArticle = $vRes->fetch_assoc();
        }
    }
}

$articles = ($db && $db->link) ? $db->select("SELECT * FROM `tbl_articles` ORDER BY `id` DESC") : false;
?>

<div class="max-w-6xl mx-auto space-y-6">
    <div class="flex items-center justify-between gap-3">
        <div>
            <h1 class="text-xl font-bold text-slate-800">Article List</h1>
            <p class="text-xs text-slate-500">
                <?php echo $isSuperAdmin ? 'Admin: View, Edit ও Delete করার অনুমতি রয়েছে' : 'Co-Admin: শুধুমাত্র View করার অনুমতি রয়েছে'; ?>
            </p>
        </div>
        <a href="article_add.php" class="px-3.5 py-2 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-semibold transition">
            <i class="fa-solid fa-plus mr-1"></i> Add Article
        </a>
    </div>

    <?php if ($msg !== '') echo $msg; ?>

    <?php if ($isSuperAdmin && is_array($editArticle)): ?>
        <div class="bg-white border border-indigo-200 rounded-2xl shadow-sm p-6 space-y-4 text-xs">
            <div class="flex items-center justify-between border-b border-slate-100 pb-3">
                <h2 class="text-sm font-bold text-indigo-700">Edit Article #<?php echo (int)$editArticle['id']; ?></h2>
                <a href="article_list.php" class="text-slate-500 hover:text-slate-800 font-semibold">বাতিল</a>
            </div>
            <form method="POST" action="article_list.php" class="space-y-4">
                <input type="hidden" name="edit_id" value="<?php echo (int)$editArticle['id']; ?>">
                <div>
                    <label class="block font-bold text-slate-700 mb-1">শিরোনাম *</label>
                    <input type="text" name="title" required value="<?php echo htmlspecialchars((string)$editArticle['title'], ENT_QUOTES, 'UTF-8'); ?>" class="w-full px-3.5 py-2.5 border border-slate-300 rounded-xl">
                </div>
                <div>
                    <label class="block font-bold text-slate-700 mb-1">YouTube Video URL</label>
                    <input type="text" name="youtube_url" value="<?php echo htmlspecialchars((string)($editArticle['youtube_url'] ?? ''), ENT_QUOTES, 'UTF-8'); ?>" class="w-full px-3.5 py-2.5 border border-slate-300 rounded-xl">
                </div>
                <div>
                    <label class="block font-bold text-slate-700 mb-1">বিস্তারিত</label>
                    <textarea name="content_html" rows="6" class="w-full px-3.5 py-2.5 border border-slate-300 rounded-xl"><?php echo htmlspecialchars((string)($editArticle['content_html'] ?? ''), ENT_QUOTES, 'UTF-8'); ?></textarea>
                </div>
                <div>
                    <label class="block font-bold text-slate-700 mb-1">স্ট্যাটাস</label>
                    <select name="status" class="w-full sm:w-52 px-3.5 py-2.5 border border-slate-300 rounded-xl">
                        <option value="1" <?php echo ((int)$editArticle['status'] === 1) ? 'selected' : ''; ?>>Published (Active)</option>
                        <option value="0" <?php echo ((int)$editArticle['status'] === 0) ? 'selected' : ''; ?>>Draft / Hidden</option>
                    </select>
                </div>
                <button type="submit" name="update_article" class="px-5 py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white font-bold transition cursor-pointer">
                    Update Article
                </button>
            </form>
        </div>
    <?php endif; ?>

    <?php if (is_array($viewArticle)): ?>
        <?php $vEmbed = adminGetYoutubeEmbedUrl($viewArticle['youtube_url'] ?? ''); ?>
        <div class="bg-white border border-slate-200 rounded-2xl shadow-sm p-6 space-y-4">
            <div class="flex items-center justify-between gap-2 border-b border-slate-100 pb-3">
                <div>
                    <span class="text-[11px] font-bold text-indigo-600 uppercase">Article Preview (#<?php echo (int)$viewArticle['id']; ?>)</span>
                    <h2 class="text-lg font-bold text-slate-800"><?php echo htmlspecialchars((string)$viewArticle['title'], ENT_QUOTES, 'UTF-8'); ?></h2>
                </div>
                <a href="article_list.php" class="px-3 py-1.5 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-semibold">বন্ধ করুন</a>
            </div>
            <?php if ($vEmbed !== ''): ?>
                <div class="w-full max-w-2xl aspect-video rounded-xl overflow-hidden border border-slate-200">
                    <iframe class="w-full h-full" src="<?php echo htmlspecialchars($vEmbed, ENT_QUOTES, 'UTF-8'); ?>" frameborder="0" allowfullscreen></iframe>
                </div>
            <?php endif; ?>
            <?php if (!empty($viewArticle['content_html'])): ?>
                <div class="text-sm text-slate-700 leading-relaxed">
                    <?php echo $viewArticle['content_html']; ?>
                </div>
            <?php endif; ?>
        </div>
    <?php endif; ?>

    <div class="bg-white border border-slate-200 rounded-2xl shadow-sm overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse text-xs">
                <thead class="bg-slate-900 text-slate-200">
                    <tr>
                        <th class="py-3 px-4">#</th>
                        <th class="py-3 px-4">Title</th>
                        <th class="py-3 px-4">YouTube</th>
                        <th class="py-3 px-4">Status</th>
                        <th class="py-3 px-4">Created</th>
                        <th class="py-3 px-4 text-right">Action</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    <?php if ($articles && $articles->num_rows > 0): ?>
                        <?php $i = 1; while ($row = $articles->fetch_assoc()): ?>
                            <tr class="hover:bg-slate-50">
                                <td class="py-3 px-4 font-semibold text-slate-600"><?php echo $i++; ?></td>
                                <td class="py-3 px-4 font-bold text-slate-800"><?php echo htmlspecialchars((string)$row['title'], ENT_QUOTES, 'UTF-8'); ?></td>
                                <td class="py-3 px-4 text-slate-500">
                                    <?php echo !empty($row['youtube_url']) ? '<span class="text-rose-600 font-semibold"><i class="fa-brands fa-youtube"></i> Yes</span>' : '<span class="text-slate-400">No</span>'; ?>
                                </td>
                                <td class="py-3 px-4">
                                    <?php if ((int)$row['status'] === 1): ?>
                                        <span class="px-2 py-0.5 rounded-full bg-emerald-100 text-emerald-700 font-bold text-[11px]">Active</span>
                                    <?php else: ?>
                                        <span class="px-2 py-0.5 rounded-full bg-slate-200 text-slate-600 font-bold text-[11px]">Hidden</span>
                                    <?php endif; ?>
                                </td>
                                <td class="py-3 px-4 text-slate-500"><?php echo htmlspecialchars((string)$row['created_at'], ENT_QUOTES, 'UTF-8'); ?></td>
                                <td class="py-3 px-4 text-right whitespace-nowrap space-x-1">
                                    <a href="article_list.php?view_id=<?php echo (int)$row['id']; ?>" class="inline-flex items-center gap-1 px-2.5 py-1.5 rounded-lg bg-sky-50 text-sky-700 hover:bg-sky-100 font-semibold">
                                        <i class="fa-solid fa-eye"></i> View
                                    </a>
                                    <?php if ($isSuperAdmin): ?>
                                        <a href="article_list.php?edit_id=<?php echo (int)$row['id']; ?>" class="inline-flex items-center gap-1 px-2.5 py-1.5 rounded-lg bg-amber-50 text-amber-700 hover:bg-amber-100 font-semibold">
                                            <i class="fa-solid fa-pen-to-square"></i> Edit
                                        </a>
                                        <a href="article_list.php?delete_id=<?php echo (int)$row['id']; ?>" onclick="return confirm('আপনি কি এই আর্টিকেলটি ডিলিট করতে চান?');" class="inline-flex items-center gap-1 px-2.5 py-1.5 rounded-lg bg-rose-50 text-rose-700 hover:bg-rose-100 font-semibold">
                                            <i class="fa-solid fa-trash"></i> Delete
                                        </a>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="6" class="py-8 px-4 text-center text-slate-400">কোনো আর্টিকেল পাওয়া যায়নি।</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php include_once 'inc/footer.php'; ?>