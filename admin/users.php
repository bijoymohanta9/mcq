<?php
    $filepath = realpath(dirname(__FILE__));
    include_once ($filepath.'/inc/header.php');
    include_once ($filepath.'/../classes/User.php');
    $usr = new User();

    $currentRole = strtolower(trim($_SESSION['adminRole'] ?? $_SESSION['adminUser'] ?? 'admin'));
    $isCoAdmin = ($currentRole === 'co-admin');

    $tab = strtolower(trim((string)($_GET['tab'] ?? 'users')));
    if (!in_array($tab, array('users', 'staff'), true)) {
        $tab = 'users';
    }
?>

<?php
    if (isset($_GET['dis'])) {
        if ($isCoAdmin) {
            $dblUser = "Co-Admin এর ইউজার ডিসেবল করার অনুমতি নেই।";
        } else {
            $dblid = (int)$_GET['dis'];
            $dblUser = $usr->disableUser($dblid);
        }
    }

    if (isset($_GET['ena'])) {
        if ($isCoAdmin) {
            $eblUser = "Co-Admin এর ইউজার এনেবল করার অনুমতি নেই।";
        } else {
            $ebllid = (int)$_GET['ena'];
            $eblUser = $usr->enableUser($ebllid);
        }
    }

    if (isset($_GET['del'])) {
        if ($isCoAdmin) {
            $delUser = "Co-Admin এর ইউজার মুছে ফেলার অনুমতি নেই।";
        } else {
            $delid = (int)$_GET['del'];
            $delUser = $usr->deleteUser($delid);
        }
    }

    // Fetch Staff (Admin & Co-Admin from tbl_admin)
    $staffData = $db->select("SELECT * FROM tbl_admin ORDER BY adminId DESC");
    $staffCount = ($staffData && $staffData->num_rows > 0) ? (int)$staffData->num_rows : 0;

    // Fetch General Users
    $userData = $usr->getAllUser();
    $userCount = ($userData && $userData->num_rows > 0) ? (int)$userData->num_rows : 0;
?>

<div class="w-full max-w-6xl mx-auto my-8 px-4 space-y-6">

    <!-- Header Section -->
    <div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
        <div>
            <h1 class="text-2xl font-black text-slate-800 tracking-tight">ইউজার ম্যানেজমেন্ট</h1>
            <p class="text-slate-500 text-xs mt-1">Admin/Co-Admin এবং সাধারণ ইউজারদের আলাদাভাবে পরিচালনা করুন এবং নামের ওপর ক্লিক করে সম্পূর্ণ প্রোফাইল দেখুন</p>
        </div>
    </div>

    <!-- Separate Tabs -->
    <div class="flex flex-wrap gap-2 bg-slate-100 p-1.5 rounded-2xl w-fit border border-slate-200">
        <a href="users.php?tab=users"
           class="px-5 py-2.5 rounded-xl text-xs font-bold transition flex items-center gap-2 <?php echo $tab === 'users' ? 'bg-emerald-600 text-white shadow-md' : 'text-slate-600 hover:bg-white'; ?>">
            <i class="fa-solid fa-users"></i>
            <span>সাধারণ ইউজার</span>
            <span class="px-2 py-0.5 rounded-full text-[10px] <?php echo $tab === 'users' ? 'bg-white/20 text-white' : 'bg-slate-200 text-slate-700'; ?>"><?php echo $userCount; ?></span>
        </a>
        <a href="users.php?tab=staff"
           class="px-5 py-2.5 rounded-xl text-xs font-bold transition flex items-center gap-2 <?php echo $tab === 'staff' ? 'bg-indigo-600 text-white shadow-md' : 'text-slate-600 hover:bg-white'; ?>">
            <i class="fa-solid fa-user-shield"></i>
            <span>Admin ও Co-Admin</span>
            <span class="px-2 py-0.5 rounded-full text-[10px] <?php echo $tab === 'staff' ? 'bg-white/20 text-white' : 'bg-slate-200 text-slate-700'; ?>"><?php echo $staffCount; ?></span>
        </a>
    </div>

    <!-- Alert Messages -->
    <?php if (isset($dblUser) || isset($eblUser) || isset($delUser)): ?>
        <div class="p-4 rounded-xl bg-indigo-50 border border-indigo-200 text-indigo-800 text-xs font-semibold flex items-center gap-2 shadow-sm">
            <i class="fa-solid fa-circle-info text-indigo-600 text-base"></i>
            <div>
                <?php
                    if (isset($dblUser)) echo $dblUser;
                    if (isset($eblUser)) echo $eblUser;
                    if (isset($delUser)) echo $delUser;
                ?>
            </div>
        </div>
    <?php endif; ?>

    <!-- Table Card -->
    <div class="bg-white border border-slate-200 rounded-2xl shadow-sm overflow-hidden">
        <div class="overflow-x-auto">
            <?php if ($tab === 'users'): ?>
                <table class="w-full text-left border-collapse">
                    <thead>
                        <tr class="bg-slate-50 border-b border-slate-200 text-slate-600 text-xs uppercase font-bold tracking-wider">
                            <th class="py-4 px-6">#</th>
                            <th class="py-4 px-6">নাম (প্রোফাইল দেখতে ক্লিক করুন)</th>
                            <th class="py-4 px-6">ইউজারনেম</th>
                            <th class="py-4 px-6">ইমেইল ও ফোন</th>
                            <th class="py-4 px-6 text-center">স্ট্যাটাস</th>
                            <?php if (!$isCoAdmin): ?>
                                <th class="py-4 px-6 text-right">অ্যাকশন</th>
                            <?php endif; ?>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 text-xs text-slate-700">
                        <?php
                        if ($userData && $userData->num_rows > 0) {
                            $i = 0;
                            while ($result = $userData->fetch_assoc()) {
                                $i++;
                                $pic = !empty($result['picture']) ? '../uploads/users/' . htmlspecialchars($result['picture'], ENT_QUOTES, 'UTF-8') : '';
                        ?>
                            <tr class="hover:bg-slate-50/80 transition-colors">
                                <td class="py-4 px-6 font-semibold text-slate-400"><?php echo sprintf('%02d', $i); ?></td>
                                <td class="py-4 px-6 font-bold text-slate-800">
                                    <a href="user_profile.php?userid=<?php echo (int)$result['userid']; ?>" class="flex items-center gap-3 hover:text-indigo-600 transition group">
                                        <?php if ($pic): ?>
                                            <img src="<?php echo $pic; ?>" alt="" class="w-9 h-9 rounded-full object-cover border border-slate-200">
                                        <?php else: ?>
                                            <div class="w-9 h-9 rounded-full bg-emerald-50 border border-emerald-200 text-emerald-700 font-bold flex items-center justify-center text-xs">
                                                <?php echo strtoupper(substr($result['name'], 0, 1)); ?>
                                            </div>
                                        <?php endif; ?>
                                        <div>
                                            <span class="group-hover:underline"><?php echo htmlspecialchars($result['name']); ?></span>
                                            <span class="block text-[10px] text-indigo-600 font-semibold">প্রোফাইল ও প্যাকেজ দেখুন →</span>
                                        </div>
                                    </a>
                                </td>
                                <td class="py-4 px-6 text-slate-600 font-medium">@<?php echo htmlspecialchars($result['username']); ?></td>
                                <td class="py-4 px-6 text-slate-600">
                                    <div><?php echo htmlspecialchars($result['email']); ?></div>
                                    <?php if (!empty($result['mob_no'])): ?>
                                        <div class="text-[11px] text-slate-400 font-mono"><?php echo htmlspecialchars($result['mob_no']); ?></div>
                                    <?php endif; ?>
                                </td>
                                <td class="py-4 px-6 text-center">
                                    <?php if ($result['status'] == '0'): ?>
                                        <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-[11px] font-semibold bg-emerald-50 text-emerald-700 border border-emerald-200">
                                            <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>সক্রিয়
                                        </span>
                                    <?php else: ?>
                                        <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-[11px] font-semibold bg-rose-50 text-rose-700 border border-rose-200">
                                            <span class="w-1.5 h-1.5 rounded-full bg-rose-500"></span>নিষ্ক্রিয়
                                        </span>
                                    <?php endif; ?>
                                </td>
                                <?php if (!$isCoAdmin): ?>
                                    <td class="py-4 px-6 text-right">
                                        <div class="flex items-center justify-end gap-2">
                                            <a href="user_profile.php?userid=<?php echo (int)$result['userid']; ?>" class="inline-flex items-center gap-1 px-2.5 py-1.5 bg-indigo-50 hover:bg-indigo-100 text-indigo-700 rounded-lg font-semibold border border-indigo-200" title="View Profile">
                                                <i class="fa-solid fa-eye text-[11px]"></i>
                                            </a>
                                            <?php if ($result['status'] == '0'): ?>
                                                <a onclick="return confirm('আপনি কি নিশ্চিত যে এই ইউজারকে ডিসেবল করবেন?')" href="?tab=users&dis=<?php echo (int)$result['userid'];?>" class="inline-flex items-center gap-1 px-3 py-1.5 bg-amber-50 hover:bg-amber-100 text-amber-700 rounded-lg font-semibold border border-amber-200">ডিসেবল</a>
                                            <?php else: ?>
                                                <a onclick="return confirm('আপনি কি নিশ্চিত যে এই ইউজারকে এনেবল করবেন?')" href="?tab=users&ena=<?php echo (int)$result['userid'];?>" class="inline-flex items-center gap-1 px-3 py-1.5 bg-emerald-50 hover:bg-emerald-100 text-emerald-700 rounded-lg font-semibold border border-emerald-200">এনেবল</a>
                                            <?php endif; ?>
                                            <a onclick="return confirm('আপনি কি নিশ্চিত যে এই ইউজারকে স্থায়ীভাবে মুছে ফেলবেন?')" href="?tab=users&del=<?php echo (int)$result['userid'];?>" class="inline-flex items-center gap-1 px-3 py-1.5 bg-rose-50 hover:bg-rose-100 text-rose-700 rounded-lg font-semibold border border-rose-200">মুছুন</a>
                                        </div>
                                    </td>
                                <?php endif; ?>
                            </tr>
                        <?php }} else { ?>
                            <tr>
                                <td colspan="<?php echo $isCoAdmin ? '5' : '6'; ?>" class="py-8 text-center text-slate-400">কোনো সাধারণ ব্যবহারকারী পাওয়া যায়নি।</td>
                            </tr>
                        <?php } ?>
                    </tbody>
                </table>
            <?php else: ?>
                <table class="w-full text-left border-collapse">
                    <thead>
                        <tr class="bg-slate-50 border-b border-slate-200 text-slate-600 text-xs uppercase font-bold tracking-wider">
                            <th class="py-4 px-6">#</th>
                            <th class="py-4 px-6">নাম ও ইউজারনেম</th>
                            <th class="py-4 px-6 text-center">রোল</th>
                            <th class="py-4 px-6 text-right">লগ</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 text-xs text-slate-700">
                        <?php
                        if ($staffData && $staffData->num_rows > 0) {
                            $j = 0;
                            while ($st = $staffData->fetch_assoc()) {
                                $j++;
                                $sName = $st['adminName'] ?? $st['name'] ?? $st['adminUser'] ?? 'Admin';
                                $sUser = $st['adminUser'] ?? '';
                                $sRole = strtolower(trim($st['adminRole'] ?? 'admin'));
                        ?>
                            <tr class="hover:bg-slate-50/80 transition-colors">
                                <td class="py-4 px-6 font-semibold text-slate-400"><?php echo sprintf('%02d', $j); ?></td>
                                <td class="py-4 px-6">
                                    <div class="font-bold text-slate-800"><?php echo htmlspecialchars($sName); ?></div>
                                    <div class="text-[11px] text-slate-500 font-mono">@<?php echo htmlspecialchars($sUser); ?></div>
                                </td>
                                <td class="py-4 px-6 text-center">
                                    <span class="inline-block px-3 py-1 rounded-full text-[10px] font-bold uppercase <?php echo $sRole === 'co-admin' ? 'bg-amber-100 text-amber-800' : 'bg-indigo-100 text-indigo-800'; ?>">
                                        <?php echo htmlspecialchars($sRole); ?>
                                    </span>
                                </td>
                                <td class="py-4 px-6 text-right">
                                    <a href="audit_log.php?tab=staff&search=<?php echo urlencode($sUser); ?>" class="inline-flex items-center gap-1.5 px-3 py-1.5 bg-indigo-50 hover:bg-indigo-100 text-indigo-700 rounded-lg font-semibold border border-indigo-200">
                                        <i class="fa-solid fa-clock-rotate-left text-[11px]"></i> অ্যাক্টিভিটি লগ
                                    </a>
                                </td>
                            </tr>
                        <?php }} else { ?>
                            <tr>
                                <td colspan="4" class="py-8 text-center text-slate-400">কোনো Admin বা Co-Admin পাওয়া যায়নি।</td>
                            </tr>
                        <?php } ?>
                    </tbody>
                </table>
            <?php endif; ?>
        </div>
    </div>

</div>

<?php include 'inc/footer.php'; ?>
