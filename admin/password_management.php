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

$feedback = '';
$feedbackType = 'success';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['reset_target_password'])) {
    $targetGroup = $_POST['target_group'] ?? 'user'; // user | admin | co-admin
    $targetId    = (int)($_POST['target_id'] ?? 0);
    $newPass     = (string)($_POST['new_password'] ?? '');

    if ($targetId <= 0 || strlen($newPass) < 4) {
        $feedback = 'সঠিক অ্যাকাউন্ট নির্বাচন করুন এবং কমপক্ষে ৪ অক্ষরের নতুন পাসওয়ার্ড দিন।';
        $feedbackType = 'error';
    } else {
        $updated = false;
        $passHash = md5($newPass);

        if ($targetGroup === 'user') {
            $idCol = 'userid';
            $colRes = $db->link->query("SHOW COLUMNS FROM `tbl_user` LIKE 'userid'");
            if (!$colRes || $colRes->num_rows === 0) {
                $idCol = 'userId';
            }
            $stmt = $db->link->prepare("UPDATE `tbl_user` SET `password` = ? WHERE `{$idCol}` = ?");
            if ($stmt) {
                $stmt->bind_param("si", $passHash, $targetId);
                $updated = $stmt->execute();
                $stmt->close();
            }
        } elseif ($targetGroup === 'admin' || $targetGroup === 'co-admin') {
            $stmt = $db->link->prepare("UPDATE `tbl_admin` SET `adminPass` = ? WHERE `adminId` = ?");
            if ($stmt) {
                $stmt->bind_param("si", $passHash, $targetId);
                $updated = $stmt->execute();
                $stmt->close();
            }
        }

        if ($updated) {
            $audit->log('password_reset', "অ্যাডমিন ({$adminDisplayName}) পুরাতন পাসওয়ার্ড ছাড়াই {$targetGroup} (ID: {$targetId})-এর পাসওয়ার্ড পরিবর্তন করেছেন।", array(
                'adminId'   => $sessionAdminId,
                'adminUser' => $sessionAdminUser,
                'adminRole' => $adminRole,
                'page_name' => 'password_management.php'
            ));
            $feedback = 'নতুন পাসওয়ার্ড সফলভাবে আপডেট করা হয়েছে।';
            $feedbackType = 'success';
        } else {
            $feedback = 'পাসওয়ার্ড আপডেট করা যায়নি। টেবিল বা আইডি যাচাই করুন।';
            $feedbackType = 'error';
        }
    }
}

$normalUsers = array();
$uRes = $db->link->query("SELECT * FROM `tbl_user` ORDER BY 1 DESC LIMIT 200");
if ($uRes && $uRes->num_rows > 0) {
    while ($uRow = $uRes->fetch_assoc()) {
        $normalUsers[] = $uRow;
    }
}

$staffAdmins = array();
$aRes = $db->link->query("SELECT `adminId`, `name`, `adminUser` FROM `tbl_admin` ORDER BY `adminId` DESC");
if ($aRes && $aRes->num_rows > 0) {
    while ($aRow = $aRes->fetch_assoc()) {
        $uLower = strtolower(trim((string)($aRow['adminUser'] ?? 'admin')));
        $aRow['role'] = (strpos($uLower, 'co-admin') !== false || strpos($uLower, 'coadmin') !== false) ? 'co-admin' : 'admin';
        $staffAdmins[] = $aRow;
    }
}
?>

<div class="max-w-3xl mx-auto py-6">
    <div class="bg-white border border-slate-200 rounded-2xl p-6 sm:p-8 shadow-sm">
        <div class="mb-6">
            <span class="inline-block px-3 py-1 rounded-full text-xs font-bold bg-amber-50 text-amber-700 border border-amber-200 mb-2">
                Super Admin Security
            </span>
            <h1 class="text-2xl font-extrabold text-slate-900">পাসওয়ার্ড ম্যানেজমেন্ট</h1>
            <p class="text-xs sm:text-sm text-slate-500 mt-1">
                পুরাতন পাসওয়ার্ড ছাড়াই যেকোনো সাধারণ ইউজার, অ্যাডমিন অথবা কো-অ্যাডমিনের পাসওয়ার্ড পরিবর্তন করুন।
            </p>
        </div>

        <?php if ($feedback !== ''): ?>
            <div class="mb-5 px-4 py-3 rounded-xl text-xs sm:text-sm font-bold border <?php echo ($feedbackType === 'success') ? 'bg-emerald-50 text-emerald-700 border-emerald-200' : 'bg-rose-50 text-rose-700 border-rose-200'; ?>">
                <?php echo htmlspecialchars($feedback, ENT_QUOTES, 'UTF-8'); ?>
            </div>
        <?php endif; ?>

        <form method="post" action="" class="space-y-4">
            <div>
                <label class="block text-xs font-bold text-slate-700 mb-1.5">অ্যাকাউন্টের ধরন</label>
                <select id="targetGroupSelect" name="target_group" class="w-full px-4 py-2.5 rounded-xl border border-slate-300 bg-slate-50 text-sm font-semibold text-slate-800">
                    <option value="user">সাধারণ ইউজার (Normal User)</option>
                    <option value="admin">অ্যাডমিন (Admin)</option>
                    <option value="co-admin">কো-অ্যাডমিন (Co-Admin)</option>
                </select>
            </div>

            <div>
                <label class="block text-xs font-bold text-slate-700 mb-1.5">অ্যাকাউন্ট নির্বাচন করুন</label>
                <select id="targetAccountSelect" name="target_id" required class="w-full px-4 py-2.5 rounded-xl border border-slate-300 bg-slate-50 text-sm font-semibold text-slate-800"></select>
            </div>

            <div>
                <label class="block text-xs font-bold text-slate-700 mb-1.5">নতুন পাসওয়ার্ড</label>
                <input type="text" name="new_password" required minlength="4" placeholder="নতুন পাসওয়ার্ড লিখুন" class="w-full px-4 py-2.5 rounded-xl border border-slate-300 bg-slate-50 text-sm text-slate-800" />
            </div>

            <div class="pt-2">
                <button type="submit" name="reset_target_password" class="px-6 py-3 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-sm font-bold shadow-md transition cursor-pointer">
                    পাসওয়ার্ড পরিবর্তন করুন
                </button>
            </div>
        </form>
    </div>
</div>

<script>
(function () {
    const usersData = <?php echo json_encode($normalUsers, JSON_UNESCAPED_UNICODE); ?>;
    const adminsData = <?php echo json_encode($staffAdmins, JSON_UNESCAPED_UNICODE); ?>;
    const groupSelect = document.getElementById('targetGroupSelect');
    const accountSelect = document.getElementById('targetAccountSelect');

    function populateAccounts() {
        const g = groupSelect.value;
        accountSelect.innerHTML = '';

        if (g === 'user') {
            usersData.forEach(u => {
                const id = u.userid || u.userId || u.id || '';
                const label = (u.name || u.username || u.email || ('User #' + id)) + (u.email ? ' (' + u.email + ')' : '');
                const opt = document.createElement('option');
                opt.value = id;
                opt.textContent = label;
                accountSelect.appendChild(opt);
            });
        } else {
            adminsData.forEach(a => {
                const role = (a.role || 'admin').toLowerCase();
                if (g === 'co-admin' && role !== 'co-admin') return;
                if (g === 'admin' && role === 'co-admin') return;
                const opt = document.createElement('option');
                opt.value = a.adminId;
                opt.textContent = (a.name || a.adminUser) + ' [' + a.adminUser + ']';
                accountSelect.appendChild(opt);
            });
        }

        if (accountSelect.options.length === 0) {
            const opt = document.createElement('option');
            opt.value = '';
            opt.textContent = 'কোনো অ্যাকাউন্ট পাওয়া যায়নি';
            accountSelect.appendChild(opt);
        }
    }

    groupSelect.addEventListener('change', populateAccounts);
    populateAccounts();
})();
</script>

<?php include 'inc/footer.php'; ?>