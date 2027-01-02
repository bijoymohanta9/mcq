<?php
$filepath = realpath(dirname(__FILE__));
include_once ($filepath.'/inc/header.php');

$msg = '';

// Add FAQ
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_faq'])) {
    $question    = mysqli_real_escape_string($db->link, trim($_POST['question'] ?? ''));
    $answer      = mysqli_real_escape_string($db->link, trim($_POST['answer'] ?? ''));
    $youtube_url = mysqli_real_escape_string($db->link, trim($_POST['youtube_url'] ?? ''));
    $sort_order  = (int)($_POST['sort_order'] ?? 0);

    if ($question === '' || $answer === '') {
        $msg = "<div class='p-3 rounded-xl bg-rose-50 border border-rose-200 text-rose-700 text-xs font-bold'>প্রশ্ন এবং উত্তর অবশ্যই লিখুন!</div>";
    } else {
        $ins = $db->insert("INSERT INTO tbl_faq (question, answer, youtube_url, sort_order, status) VALUES ('$question', '$answer', '$youtube_url', '$sort_order', 1)");
        $msg = $ins
            ? "<div class='p-3 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-700 text-xs font-bold'>FAQ প্রশ্ন সফলভাবে যুক্ত হয়েছে!</div>"
            : "<div class='p-3 rounded-xl bg-rose-50 border border-rose-200 text-rose-700 text-xs font-bold'>FAQ যুক্ত করতে সমস্যা হয়েছে। আগে SQL রান করা হয়েছে কি না যাচাই করুন।</div>";
    }
}

// Delete FAQ
if (isset($_GET['del'])) {
    $delId = (int)$_GET['del'];
    if ($delId > 0) {
        $db->delete("DELETE FROM tbl_faq WHERE id = '$delId'");
        $msg = "<div class='p-3 rounded-xl bg-amber-50 border border-amber-200 text-amber-800 text-xs font-bold'>FAQ প্রশ্ন মুছে ফেলা হয়েছে।</div>";
    }
}

$faqs = $db->select("SELECT * FROM tbl_faq ORDER BY sort_order ASC, id DESC");
?>

<div class="w-full max-w-5xl mx-auto my-8 px-4 space-y-6">
    <div class="flex items-center justify-between border-b border-slate-200 pb-4">
        <div>
            <h1 class="text-2xl font-black text-slate-800">FAQ ম্যানেজমেন্ট</h1>
            <p class="text-xs text-slate-500 mt-1">নতুন FAQ প্রশ্ন, উত্তর এবং YouTube Embedded ভিডিও যুক্ত করুন</p>
        </div>
        <a href="index.php" class="px-4 py-2 text-xs font-bold bg-white border border-slate-200 rounded-xl hover:bg-slate-50">← ড্যাশবোর্ডে ফিরুন</a>
    </div>

    <?php if ($msg) echo $msg; ?>

    <!-- Add FAQ Form -->
    <form method="POST" class="bg-white border border-slate-200 rounded-2xl p-6 shadow-sm space-y-4">
        <h2 class="text-sm font-extrabold text-slate-800">নতুন FAQ প্রশ্ন যোগ করুন</h2>
        <div>
            <label class="block text-xs font-bold text-slate-600 mb-1">প্রশ্ন *</label>
            <input type="text" name="question" required placeholder="যেমন: কীভাবে Free Account তৈরি করব?" class="w-full rounded-xl border border-slate-200 bg-slate-50 px-3.5 py-2.5 text-xs outline-none focus:ring-2 focus:ring-emerald-200">
        </div>
        <div>
            <label class="block text-xs font-bold text-slate-600 mb-1">উত্তর *</label>
            <textarea name="answer" rows="3" required placeholder="বিস্তারিত উত্তর লিখুন..." class="w-full rounded-xl border border-slate-200 bg-slate-50 px-3.5 py-2.5 text-xs outline-none focus:ring-2 focus:ring-emerald-200"></textarea>
        </div>
        <div class="grid sm:grid-cols-3 gap-4">
            <div class="sm:col-span-2">
                <label class="block text-xs font-bold text-slate-600 mb-1">YouTube Video URL / Embed URL (ঐচ্ছিক)</label>
                <input type="text" name="youtube_url" placeholder="https://www.youtube.com/watch?v=... বা https://www.youtube.com/embed/..." class="w-full rounded-xl border border-slate-200 bg-slate-50 px-3.5 py-2.5 text-xs outline-none focus:ring-2 focus:ring-emerald-200">
            </div>
            <div>
                <label class="block text-xs font-bold text-slate-600 mb-1">ক্রম (Sort Order)</label>
                <input type="number" name="sort_order" value="0" class="w-full rounded-xl border border-slate-200 bg-slate-50 px-3.5 py-2.5 text-xs outline-none focus:ring-2 focus:ring-emerald-200">
            </div>
        </div>
        <button type="submit" name="add_faq" class="px-5 py-2.5 bg-emerald-600 hover:bg-emerald-700 text-white rounded-xl text-xs font-bold shadow-sm">
            + FAQ যুক্ত করুন
        </button>
    </form>

    <!-- FAQ List -->
    <div class="bg-white border border-slate-200 rounded-2xl overflow-hidden shadow-sm">
        <div class="px-5 py-4 border-b border-slate-100 font-extrabold text-sm text-slate-800">সকল FAQ তালিকা</div>
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead class="bg-slate-50 text-slate-600 font-bold border-b border-slate-200">
                    <tr>
                        <th class="px-4 py-3">#</th>
                        <th class="px-4 py-3">প্রশ্ন ও উত্তর</th>
                        <th class="px-4 py-3">YouTube</th>
                        <th class="px-4 py-3 text-right">অ্যাকশন</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    <?php if ($faqs && $faqs->num_rows > 0): $i = 0; while ($f = $faqs->fetch_assoc()): $i++; ?>
                        <tr>
                            <td class="px-4 py-3 font-bold text-slate-400"><?php echo $i; ?></td>
                            <td class="px-4 py-3">
                                <div class="font-bold text-slate-800"><?php echo htmlspecialchars($f['question']); ?></div>
                                <div class="text-slate-500 mt-1"><?php echo nl2br(htmlspecialchars($f['answer'])); ?></div>
                            </td>
                            <td class="px-4 py-3">
                                <?php if (!empty($f['youtube_url'])): ?>
                                    <span class="px-2 py-0.5 rounded-full bg-rose-50 text-rose-600 font-bold text-[10px]">ভিডিও যুক্ত আছে</span>
                                <?php else: ?>
                                    <span class="text-slate-400">-</span>
                                <?php endif; ?>
                            </td>
                            <td class="px-4 py-3 text-right">
                                <a onclick="return confirm('আপনি কি এই FAQ মুছে ফেলতে চান?')" href="faq_manage.php?del=<?php echo (int)$f['id']; ?>" class="px-3 py-1.5 bg-rose-50 hover:bg-rose-100 text-rose-700 rounded-lg font-bold border border-rose-200">মুছুন</a>
                            </td>
                        </tr>
                    <?php endwhile; else: ?>
                        <tr><td colspan="4" class="px-4 py-8 text-center text-slate-400">এখনো কোনো FAQ যোগ করা হয়নি।</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php include 'inc/footer.php'; ?>
