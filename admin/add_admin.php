<?php
$filepath = realpath(dirname(__FILE__));
include_once ($filepath . '/inc/header.php');
if (!$isSuperAdmin) {
    http_response_code(403);
    echo '<div class="max-w-3xl mx-auto my-10 p-6 rounded-2xl bg-rose-50 border border-rose-200 text-rose-700 text-sm font-bold">
        এই সুবিধাটি শুধুমাত্র অ্যাডমিনের জন্য সংরক্ষিত। কো-অ্যাডমিনের জন্য পাসওয়ার্ড ম্যানেজমেন্ট, নতুন অ্যাডমিন বা নতুন কো-অ্যাডমিন যোগ করার অনুমতি নেই।
    </div>';
    include 'inc/footer.php';
    exit();
}


$presetRole = strtolower(trim((string)($_GET['role'] ?? 'admin')));
if (!in_array($presetRole, array('admin', 'co-admin'), true)) {
    $presetRole = 'admin';
}

$feedback = '';
$feedbackType = 'success';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['create_staff_account'])) {
    $name     = trim((string)($_POST['name'] ?? ''));
    $username = trim((string)($_POST['admin_user'] ?? ''));
    $pass     = (string)($_POST['password'] ?? '');
    $role     = strtolower(trim((string)($_POST['role'] ?? $presetRole)));
    if (!in_array($role, array('admin', 'co-admin'), true)) {
        $role = 'admin';
    }
    $presetRole = $role;

    if ($name === '' || $username === '' || strlen($pass) < 4) {
        $feedback = 'নাম, ইউজারনেম এবং কমপক্ষে ৪ অক্ষরের পাসওয়ার্ড দিন।';
        $feedbackType = 'error';
    } else {
        $safeUser = mysqli_real_escape_string($db->link, $username);
        $dup = $db->select("SELECT `adminId` FROM `tbl_admin` WHERE `adminUser` = '$safeUser' LIMIT 1");
        if ($dup && $dup->num_rows > 0) {
            $feedback = 'এই ইউজারনেমটি আগে থেকেই ব্যবহৃত হচ্ছে।';
            $feedbackType = 'error';
        } else {
            $hashedPass = md5($pass);
            $stmt = $db->link->prepare("INSERT INTO `tbl_admin` (`name`, `adminUser`, `adminPass`) VALUES (?, ?, ?)");
            if ($stmt) {
                $stmt->bind_param("sss", $name, $username, $hashedPass);
                if ($stmt->execute()) {
                    $audit->log('create_staff', "অ্যাডমিন ({$adminDisplayName}) নতুন {$role} ({$username}) যুক্ত করেছেন।", array(
                        'adminId'   => $sessionAdminId,
                        'adminUser' => $sessionAdminUser,
                        'adminRole' => $adminRole,
                        'page_name' => 'add_admin.php'
                    ));
                    $feedback = ($role === 'co-admin' ? 'নতুন কো-অ্যাডমিন' : 'নতুন অ্যাডমিন') . ' সফলভাবে যুক্ত হয়েছে।';
                    $feedbackType = 'success';
                } else {
                    $feedback = 'অ্যাকাউন্ট যুক্ত করা যায়নি।';
                    $feedbackType = 'error';
                }
                $stmt->close();
            }
        }
    }
}
?>

<div class="max-w-2xl mx-auto py-6">
    <div class="bg-white border border-slate-200 rounded-2xl p-6 sm:p-8 shadow-sm">
        <div class="mb-6">
            <span class="inline-block px-3 py-1 rounded-full text-xs font-bold <?php echo ($presetRole === 'co-admin') ? 'bg-sky-50 text-sky-700 border border-sky-200' : 'bg-emerald-50 text-emerald-700 border border-emerald-200'; ?> mb-2">
                <?php echo ($presetRole === 'co-admin') ? 'অ্যাড নিউ কো এডমিন' : 'অ্যাড নিউ এডমিন'; ?>
            </span>
            <h1 class="text-2xl font-extrabold text-slate-900">
                <?php echo ($presetRole === 'co-admin') ? 'নতুন কো-অ্যাডমিন যুক্ত করুন' : 'নতুন অ্যাডমিন যুক্ত করুন'; ?>
            </h1>
        </div>

        <?php if ($feedback !== ''): ?>
            <div class="mb-5 px-4 py-3 rounded-xl text-xs sm:text-sm font-bold border <?php echo ($feedbackType === 'success') ? 'bg-emerald-50 text-emerald-700 border-emerald-200' : 'bg-rose-50 text-rose-700 border-rose-200'; ?>">
                <?php echo htmlspecialchars($feedback, ENT_QUOTES, 'UTF-8'); ?>
            </div>
        <?php endif; ?>

        <form method="post" action="" class="space-y-4">
            <div>
                <label class="block text-xs font-bold text-slate-700 mb-1.5">রোল নির্বাচন করুন</label>
                <select name="role" class="w-full px-4 py-2.5 rounded-xl border border-slate-300 bg-slate-50 text-sm font-semibold text-slate-800">
                    <option value="admin" <?php echo ($presetRole === 'admin') ? 'selected' : ''; ?>>Admin (অ্যাডমিন)</option>
                    <option value="co-admin" <?php echo ($presetRole === 'co-admin') ? 'selected' : ''; ?>>Co-Admin (কো-অ্যাডমিন)</option>
                </select>
            </div>

            <div>
                <label class="block text-xs font-bold text-slate-700 mb-1.5">পূর্ণ নাম</label>
                <input type="text" name="name" required placeholder="নাম লিখুন" class="w-full px-4 py-2.5 rounded-xl border border-slate-300 bg-slate-50 text-sm text-slate-800" />
            </div>

            <div>
                <label class="block text-xs font-bold text-slate-700 mb-1.5">ইউজারনেম (Login Username)</label>
                <input type="text" name="admin_user" required placeholder="যেমন: admin বা co-admin" class="w-full px-4 py-2.5 rounded-xl border border-slate-300 bg-slate-50 text-sm text-slate-800" />
            </div>

            <div>
                <label class="block text-xs font-bold text-slate-700 mb-1.5">পাসওয়ার্ড</label>
                <input type="password" name="password" required minlength="4" placeholder="পাসওয়ার্ড দিন" class="w-full px-4 py-2.5 rounded-xl border border-slate-300 bg-slate-50 text-sm text-slate-800" />
            </div>

            <div class="pt-2">
                <button type="submit" name="create_staff_account" class="px-6 py-3 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white text-sm font-bold shadow-md transition cursor-pointer">
                    অ্যাকাউন্ট তৈরি করুন
                </button>
            </div>
        </form>
    </div>
</div>

<?php include 'inc/footer.php'; ?>