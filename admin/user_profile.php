<?php
$filepath = realpath(dirname(__FILE__));
include_once ($filepath.'/inc/header.php');
include_once ($filepath.'/../classes/Exam.php');
$exm = new Exam();

$userid = isset($_GET['userid']) ? (int)$_GET['userid'] : 0;
$msg = '';

// Handle Package/Category change by Admin
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_sub_category'])) {
    $sub_id  = (int)($_POST['sub_id'] ?? 0);
    $new_cat = (int)($_POST['category_id'] ?? 0);
    if ($sub_id > 0 && $new_cat > 0) {
        $catRes = $exm->getCategoryById($new_cat);
        if ($catRes && $catRes->num_rows > 0) {
            $catRow = $catRes->fetch_assoc();
            $catName = mysqli_real_escape_string($db->link, $catRow['category_name']);
            $upd = $db->update("UPDATE tbl_subscription SET category_id = '$new_cat', exam_type = '$catName' WHERE id = '$sub_id' AND user_id = '$userid'");
            if ($upd) {
                $msg = "<div class='p-3 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-700 text-xs font-bold'>ইউজারের প্যাকেজ সফলভাবে পরিবর্তন করা হয়েছে!</div>";
            }
        }
    }
}

$user = $exm->getUserProfileById($userid);
$cats = $exm->getAllCategories();
$catList = array();
if ($cats) {
    while ($c = $cats->fetch_assoc()) $catList[] = $c;
}
$subs = $exm->getSubscriptionByuserid($userid);
$history = $exm->getUserExamHistory($userid);
?>

<div class="w-full max-w-6xl mx-auto my-8 px-4 space-y-6">
    <div class="flex items-center justify-between border-b border-slate-200 pb-4">
        <div>
            <h1 class="text-2xl font-black text-slate-800">ইউজার প্রোফাইল (বিস্তারিত)</h1>
            <p class="text-xs text-slate-500 mt-1">ব্যক্তিগত তথ্য, কেনা প্যাকেজ (পরিবর্তনসহ) এবং সকল পরীক্ষার রেকর্ড</p>
        </div>
        <a href="users.php" class="px-4 py-2 text-xs font-bold bg-white border border-slate-200 rounded-xl hover:bg-slate-50">← ইউজার তালিকায় ফিরুন</a>
    </div>

    <?php if ($msg) echo $msg; ?>

    <?php if (!$user): ?>
        <div class="p-8 bg-white border border-slate-200 rounded-2xl text-center text-slate-500 text-sm">ইউজার পাওয়া যায়নি।</div>
    <?php else: ?>
        <?php $pic = !empty($user['picture']) ? '../uploads/users/' . htmlspecialchars($user['picture'], ENT_QUOTES, 'UTF-8') : ''; ?>
        <!-- Profile Card -->
        <div class="bg-white border border-slate-200 rounded-2xl p-6 flex flex-col sm:flex-row items-center gap-6 shadow-sm">
            <?php if ($pic): ?>
                <img src="<?php echo $pic; ?>" class="w-24 h-24 rounded-full object-cover border-4 border-indigo-50 shadow">
            <?php else: ?>
                <div class="w-24 h-24 rounded-full bg-indigo-100 text-indigo-700 font-black text-3xl flex items-center justify-center">
                    <?php echo strtoupper(substr($user['name'], 0, 1)); ?>
                </div>
            <?php endif; ?>
            <div class="grid sm:grid-cols-2 gap-x-10 gap-y-2 text-xs flex-1">
                <div><span class="text-slate-400 font-bold">নাম:</span> <strong class="text-slate-800 text-sm"><?php echo htmlspecialchars($user['name']); ?></strong></div>
                <div><span class="text-slate-400 font-bold">ইউজারনেম:</span> <span class="font-mono">@<?php echo htmlspecialchars($user['username']); ?></span></div>
                <div><span class="text-slate-400 font-bold">ইমেইল:</span> <?php echo htmlspecialchars($user['email']); ?></div>
                <div><span class="text-slate-400 font-bold">ফোন নম্বর:</span> <span class="font-mono"><?php echo htmlspecialchars($user['mob_no'] ?? 'দেওয়া হয়নি'); ?></span></div>
                <div><span class="text-slate-400 font-bold">লিঙ্গ:</span> <?php echo htmlspecialchars($user['gender'] ?? '-'); ?></div>
                <div><span class="text-slate-400 font-bold">স্ট্যাটাস:</span> <?php echo $user['status'] == '0' ? '<span class="text-emerald-600 font-bold">সক্রিয়</span>' : '<span class="text-rose-600 font-bold">নিষ্ক্রিয়</span>'; ?></div>
            </div>
        </div>

        <!-- Subscriptions (with package change) -->
        <div class="bg-white border border-slate-200 rounded-2xl overflow-hidden shadow-sm">
            <div class="px-5 py-4 border-b border-slate-100 font-extrabold text-sm text-slate-800">কেনা প্যাকেজ / সাবস্ক্রিপশন (ভুল প্যাকেজ পরিবর্তন করুন)</div>
            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs">
                    <thead class="bg-slate-50 text-slate-600 font-bold border-b border-slate-200">
                        <tr>
                            <th class="px-4 py-3">প্যাকেজ</th>
                            <th class="px-4 py-3">মেয়াদ ও টাকা</th>
                            <th class="px-4 py-3">TrxID</th>
                            <th class="px-4 py-3">স্ট্যাটাস</th>
                            <th class="px-4 py-3">প্যাকেজ পরিবর্তন</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        <?php if ($subs && $subs->num_rows > 0): while ($s = $subs->fetch_assoc()): ?>
                            <tr>
                                <td class="px-4 py-3 font-bold text-slate-800"><?php echo htmlspecialchars($s['exam_type']); ?></td>
                                <td class="px-4 py-3"><?php echo htmlspecialchars($s['duration']); ?> — ৳<?php echo htmlspecialchars($s['amount']); ?></td>
                                <td class="px-4 py-3 font-mono"><?php echo htmlspecialchars($s['trx_id']); ?></td>
                                <td class="px-4 py-3"><span class="px-2 py-0.5 rounded-full bg-slate-100 font-bold"><?php echo htmlspecialchars($s['status']); ?></span></td>
                                <td class="px-4 py-3">
                                    <form method="POST" class="flex items-center gap-2">
                                        <input type="hidden" name="sub_id" value="<?php echo (int)$s['id']; ?>">
                                        <select name="category_id" class="border border-slate-200 rounded-lg px-2 py-1 text-xs bg-slate-50">
                                            <?php foreach ($catList as $c): ?>
                                                <option value="<?php echo (int)$c['id']; ?>" <?php echo ((int)$s['category_id'] === (int)$c['id']) ? 'selected' : ''; ?>>
                                                    <?php echo htmlspecialchars($c['category_name']); ?>
                                                </option>
                                            <?php endforeach; ?>
                                        </select>
                                        <button type="submit" name="update_sub_category" class="px-3 py-1 bg-indigo-600 text-white rounded-lg font-bold hover:bg-indigo-700">আপডেট</button>
                                    </form>
                                </td>
                            </tr>
                        <?php endwhile; else: ?>
                            <tr><td colspan="5" class="px-4 py-6 text-center text-slate-400">কোনো সাবস্ক্রিপশন পাওয়া যায়নি।</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Exam History -->
        <div class="bg-white border border-slate-200 rounded-2xl overflow-hidden shadow-sm">
            <div class="px-5 py-4 border-b border-slate-100 font-extrabold text-sm text-slate-800">প্রদত্ত পরীক্ষাসমূহ</div>
            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs">
                    <thead class="bg-slate-50 text-slate-600 font-bold border-b border-slate-200">
                        <tr>
                            <th class="px-4 py-3">কোড</th>
                            <th class="px-4 py-3">ক্যাটাগরি</th>
                            <th class="px-4 py-3">বিষয়</th>
                            <th class="px-4 py-3 text-center">স্কোর</th>
                            <th class="px-4 py-3 text-center">স্ট্যাটাস</th>
                            <th class="px-4 py-3">তারিখ</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        <?php if ($history && $history->num_rows > 0): while ($h = $history->fetch_assoc()): ?>
                            <tr>
                                <td class="px-4 py-3 font-mono font-bold"><?php echo htmlspecialchars($h['attempt_code']); ?></td>
                                <td class="px-4 py-3"><?php echo htmlspecialchars($h['category_name'] ?? '-'); ?></td>
                                <td class="px-4 py-3"><?php echo htmlspecialchars($h['subject_name'] ?? 'All Subjects'); ?></td>
                                <td class="px-4 py-3 text-center font-bold"><?php echo (int)$h['correct_answers']; ?> / <?php echo (int)$h['total_questions']; ?> (<?php echo $h['percentage']; ?>%)</td>
                                <td class="px-4 py-3 text-center font-bold <?php echo $h['status'] === 'Passed' ? 'text-emerald-600' : 'text-rose-600'; ?>"><?php echo htmlspecialchars($h['status']); ?></td>
                                <td class="px-4 py-3"><?php echo date("d M, Y h:i A", strtotime($h['exam_date'])); ?></td>
                            </tr>
                        <?php endwhile; else: ?>
                            <tr><td colspan="6" class="px-4 py-6 text-center text-slate-400">কোনো পরীক্ষার রেকর্ড পাওয়া যায়নি।</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    <?php endif; ?>
</div>

<?php include 'inc/footer.php'; ?>
