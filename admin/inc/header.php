<?php 
    include_once ("../lib/Session.php");
    Session::checkAdminSession();
    include_once ("../lib/Database.php");
    include_once ("../helpers/Format.php");
    include_once ("../helpers/AuditLog.php");
    
    $db    = new Database();
    $fm    = new Format();
    $audit = new AuditLog($db);

    header("Cache-Control: no-store, no-cache, must-revalidate"); 
    header("Cache-Control: pre-check=0, post-check=0, max-age=0"); 
    header("Pragma: no-cache"); 
    header("Expires: Mon, 6 Dec 1977 00:00:00 GMT"); 
    header("Last-Modified: " . gmdate("D, d M Y H:i:s") . " GMT");

    if (isset($db->link) && $db->link instanceof mysqli) {
        $db->link->set_charset("utf8mb4");
        $db->link->query("
            CREATE TABLE IF NOT EXISTS `admin_notifications` (
                `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
                `type` VARCHAR(32) NOT NULL DEFAULT 'signup',
                `title` VARCHAR(255) NOT NULL,
                `message` TEXT NOT NULL,
                `target_url` VARCHAR(255) DEFAULT NULL,
                `is_read` TINYINT(1) NOT NULL DEFAULT 0,
                `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
                PRIMARY KEY (`id`),
                KEY `idx_is_read` (`is_read`),
                KEY `idx_created_at` (`created_at`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
        ");
    }

    if (isset($_GET['action']) && $_GET['action'] == 'logout') {
        $logoutUser = (string)($_SESSION['adminUser'] ?? Session::get('adminUser') ?? 'admin');
        $logoutRole = (string)($_SESSION['adminRole'] ?? Session::get('adminRole') ?? $logoutUser);
        $logoutId   = (int)($_SESSION['adminId'] ?? Session::get('adminId') ?? 0);
        $audit->log('logout', "ইউজার ({$logoutUser}) প্যানেল থেকে লগআউট করেছেন।", array(
            'adminId'   => $logoutId,
            'adminUser' => $logoutUser,
            'adminRole' => $logoutRole,
            'page_name' => basename($_SERVER['PHP_SELF'] ?? 'header.php')
        ));
        Session::destroy();
        header("Location:login.php");
        exit();
    }

    $currentPage = basename($_SERVER['PHP_SELF']);

    // Resolve admin role (admin / co-admin)
    $rawRole = $_SESSION['adminRole'] ?? Session::get('adminRole') ?? $_SESSION['adminUser'] ?? Session::get('adminUser') ?? 'admin';
    $adminRole = strtolower(trim((string)$rawRole));
    if (!in_array($adminRole, array('admin', 'co-admin'), true)) {
        $adminRole = 'admin';
    }
    $_SESSION['adminRole'] = $adminRole;
    if (method_exists('Session', 'set')) {
        Session::set('adminRole', $adminRole);
    }
    $isSuperAdmin = ($adminRole === 'admin');

    // Fetch logged-in admin / co-admin profile info from tbl_admin
    $adminDisplayName = ucfirst($adminRole);
    $adminPicPath     = '';
    $sessionAdminId   = (int)($_SESSION['adminId'] ?? Session::get('adminId') ?? 0);
    $sessionAdminUser = trim((string)($_SESSION['adminUser'] ?? Session::get('adminUser') ?? ''));

    $adminRow = false;
    if ($sessionAdminId > 0) {
        $adminRes = $db->select("SELECT * FROM tbl_admin WHERE adminId = '$sessionAdminId' LIMIT 1");
        if ($adminRes && $adminRes->num_rows > 0) {
            $adminRow = $adminRes->fetch_assoc();
        }
    }
    if (!$adminRow && $sessionAdminUser !== '') {
        $safeAdminUser = mysqli_real_escape_string($db->link, $sessionAdminUser);
        $adminRes = $db->select("SELECT * FROM tbl_admin WHERE adminUser = '$safeAdminUser' LIMIT 1");
        if ($adminRes && $adminRes->num_rows > 0) {
            $adminRow = $adminRes->fetch_assoc();
        }
    }
    if (!$adminRow) {
        $safeRoleUser = mysqli_real_escape_string($db->link, $adminRole);
        $adminRes = $db->select("SELECT * FROM tbl_admin WHERE adminUser = '$safeRoleUser' LIMIT 1");
        if ($adminRes && $adminRes->num_rows > 0) {
            $adminRow = $adminRes->fetch_assoc();
        }
    }

    if (is_array($adminRow)) {
        if (!empty($adminRow['adminId'])) {
            $sessionAdminId = (int)$adminRow['adminId'];
            $_SESSION['adminId'] = $sessionAdminId;
        }
        if (!empty($adminRow['name']) && trim((string)$adminRow['name']) !== '0') {
            $adminDisplayName = trim((string)$adminRow['name']);
        } elseif (!empty($adminRow['adminUser'])) {
            $adminDisplayName = trim((string)$adminRow['adminUser']);
        }

        $rawPic = trim((string)($adminRow['pic'] ?? ''));
        if ($rawPic !== '' && $rawPic !== '0') {
            $picName = basename(str_replace('\\', '/', $rawPic));
            if ($picName !== '') {
                $adminPicPath = '../uploads/admins/' . rawurlencode($picName);
            }
        }
    }

    // Fetch notifications for both admin and co-admin
    $unreadCount = 0;
    $notifications = array();
    if (isset($db->link) && $db->link instanceof mysqli) {
        $cntRes = $db->link->query("SELECT COUNT(*) AS total_unread FROM `admin_notifications` WHERE `is_read` = 0");
        if ($cntRes && $cntRow = $cntRes->fetch_assoc()) {
            $unreadCount = (int)$cntRow['total_unread'];
        }

        $listRes = $db->link->query("SELECT `id`, `type`, `title`, `message`, `target_url`, `is_read`, `created_at` FROM `admin_notifications` ORDER BY `id` DESC LIMIT 15");
        if ($listRes && $listRes->num_rows > 0) {
            while ($nRow = $listRes->fetch_assoc()) {
                $notifications[] = $nRow;
            }
        }
    }

    // Dropdown Active State Helpers
    $isQuestionActive = in_array($currentPage, ['quesadd.php', 'queslist.php', 'add_category_subject.php']);
    $isCircularActive = in_array($currentPage, ['circular_add.php', 'circular_list.php', 'circular_archive.php', 'article_add.php', 'article_list.php']);
    $isAccountActive  = in_array($currentPage, ['admin_profile.php', 'change_password.php', 'audit_log.php', 'password_management.php', 'add_admin.php']);
    $isPushActive     = ($currentPage == 'admin_send_push.php');
?>
<!doctype html>
<html lang="bn">
<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>Admin Dashboard - Online Exam System</title>

    <!-- Tailwind CSS CDN -->
    <script src="https://cdn.tailwindcss.com"></script>
    <!-- FontAwesome CDN -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" />
    <!-- Google Font -->
    <link href="https://fonts.googleapis.com/css2?family=Hind+Siliguri:wght@400;500;600;700&display=swap" rel="stylesheet" />
    <script>
        tailwind.config = {
            theme: {
            extend: {
                fontFamily: {
                sans: ['"Noto Sans Bengali"', 'system-ui', 'sans-serif'],
                }
            }
            }
        };
    </script>
    <style>
        .logo-icon {
            width: 40px;
            height: 40px;
            object-fit: contain;
        }
        .brand-text {
            display: inline-block;
            line-height: 1;
        }
        .brand-name {
            font-size: 36px;
            font-weight: 800;
            letter-spacing: -1.5px;
            font-family: Arial, sans-serif;
        }
        .brand-name .job {
            color: #f59e0b;
        }
        .brand-name .sheba {
            color: #08a982;
        }
        .brand-tagline {
            font-size: 10px;
            color: #044fc2;
            letter-spacing: 1.2px;
            margin-top: 6px;
            font-family: Arial, sans-serif;
        }
        .bg-emerald-60{
            --tw-bg-opacity: 1;
            background-color: #fbbf24;
        }
    </style>
</head>
<body class="bg-slate-50 text-slate-800 min-h-screen flex flex-col justify-between">

    <!-- Navbar Header -->
    <header class="bg-slate-900 border-b border-slate-800 shadow-md sticky top-0 z-50">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex items-center justify-between h-16">
                
                <!-- Brand Logo -->
                <a href="index.php" class="flex items-center space-x-3 group">
                    <div class="bg-emerald-60 text-white p-1.5 sm:p-2 rounded-xl sm:rounded-2xl shadow-md flex-none">
                        <img src="img/jobsheba_icon.png" style="width: 40px; height: 40px;" class="object-contain logo-icon" alt="JobSheba">
                    </div>
                    <div class="brand-text min-w-0">
                        <div class="brand-name">
                            <span class="job">Job</span><span class="sheba">Sheba</span>
                        </div>
                        <div class="brand-tagline truncate">
                            JOB PORTAL & CAREER PREPARATION
                        </div>
                    </div>
                </a>

                <!-- Desktop Clean Navigation Links -->
                <nav class="hidden lg:flex items-center space-x-1">
                    
                    <!-- Home -->
                    <a href="index.php" class="px-3 py-2 rounded-lg text-xs font-semibold transition flex items-center gap-1.5 <?php echo ($currentPage == 'index.php') ? 'text-white bg-slate-800' : 'text-slate-300 hover:text-white hover:bg-slate-800/60'; ?>">
                        <i class="fa-solid fa-house"></i> Home
                    </a>

                    <!-- Users -->
                    <a href="users.php" class="px-3 py-2 rounded-lg text-xs font-semibold transition flex items-center gap-1.5 <?php echo ($currentPage == 'users.php') ? 'text-white bg-slate-800' : 'text-slate-300 hover:text-white hover:bg-slate-800/60'; ?>">
                        <i class="fa-solid fa-users"></i> Users
                    </a>

                    <!-- Dropdown 1: Question Bank -->
                    <div class="relative group">
                        <button type="button" class="px-3 py-2 rounded-lg text-xs font-semibold transition flex items-center gap-1.5 <?php echo $isQuestionActive ? 'text-white bg-slate-800' : 'text-slate-300 hover:text-white hover:bg-slate-800/60'; ?>">
                            <i class="fa-solid fa-folder-tree"></i> 
                            <span>Question Bank</span>
                            <i class="fa-solid fa-chevron-down text-[10px] opacity-70 group-hover:rotate-180 transition-transform"></i>
                        </button>
                        <div class="absolute left-0 mt-1 w-52 bg-slate-800 border border-slate-700/80 rounded-xl shadow-xl py-2 hidden group-hover:block transition z-50">
                            <a href="quesadd.php" class="block px-4 py-2 text-xs font-medium <?php echo ($currentPage == 'quesadd.php') ? 'text-indigo-400 bg-slate-700/50' : 'text-slate-300 hover:bg-slate-700 hover:text-white'; ?> transition flex items-center gap-2">
                                <i class="fa-solid fa-circle-plus text-indigo-400"></i> Add Question
                            </a>
                            <a href="queslist.php" class="block px-4 py-2 text-xs font-medium <?php echo ($currentPage == 'queslist.php') ? 'text-indigo-400 bg-slate-700/50' : 'text-slate-300 hover:bg-slate-700 hover:text-white'; ?> transition flex items-center gap-2">
                                <i class="fa-solid fa-list-check text-emerald-400"></i> Question List
                            </a>
                            <div class="border-t border-slate-700/60 my-1"></div>
                            <a href="add_category_subject.php" class="block px-4 py-2 text-xs font-medium <?php echo ($currentPage == 'add_category_subject.php') ? 'text-indigo-400 bg-slate-700/50' : 'text-slate-300 hover:bg-slate-700 hover:text-white'; ?> transition flex items-center gap-2">
                                <i class="fa-solid fa-layer-group text-amber-400"></i> Category & Subject
                            </a>
                        </div>
                    </div>

                    <!-- Dropdown 2: Circulars -->
                    <div class="relative group">
                        <button type="button" class="px-3 py-2 rounded-lg text-xs font-semibold transition flex items-center gap-1.5 <?php echo $isCircularActive ? 'text-white bg-slate-800' : 'text-slate-300 hover:text-white hover:bg-slate-800/60'; ?>">
                            <i class="fa-solid fa-bullhorn"></i> 
                            <span>Circulars</span>
                            <i class="fa-solid fa-chevron-down text-[10px] opacity-70 group-hover:rotate-180 transition-transform"></i>
                        </button>
                        <div class="absolute left-0 mt-1 w-52 bg-slate-800 border border-slate-700/80 rounded-xl shadow-xl py-2 hidden group-hover:block transition z-50">
                            <a href="circular_add.php" class="block px-4 py-2 text-xs font-medium <?php echo ($currentPage == 'circular_add.php') ? 'text-indigo-400 bg-slate-700/50' : 'text-slate-300 hover:bg-slate-700 hover:text-white'; ?> transition flex items-center gap-2">
                                <i class="fa-solid fa-file-circle-plus text-indigo-400"></i> Add Circular
                            </a>
                            <a href="circular_list.php" class="block px-4 py-2 text-xs font-medium <?php echo ($currentPage == 'circular_list.php') ? 'text-indigo-400 bg-slate-700/50' : 'text-slate-300 hover:bg-slate-700 hover:text-white'; ?> transition flex items-center gap-2">
                                <i class="fa-solid fa-briefcase text-sky-400"></i> Circular List
                            </a>
                            <a href="circular_archive.php" class="block px-4 py-2 text-xs font-medium <?php echo ($currentPage == 'circular_archive.php') ? 'text-indigo-400 bg-slate-700/50' : 'text-slate-300 hover:bg-slate-700 hover:text-white'; ?> transition flex items-center gap-2">
                                <i class="fa-solid fa-box-archive text-amber-400"></i> Archive
                            </a>
                            <div class="border-t border-slate-700/60 my-1"></div>
                            <a href="article_add.php" class="block px-4 py-2 text-xs font-medium <?php echo ($currentPage == 'article_add.php') ? 'text-emerald-400 bg-slate-700/50' : 'text-slate-300 hover:bg-slate-700 hover:text-white'; ?> transition flex items-center gap-2">
                                <i class="fa-solid fa-newspaper text-emerald-400"></i> Add Article
                            </a>
                            <a href="article_list.php" class="block px-4 py-2 text-xs font-medium <?php echo ($currentPage == 'article_list.php') ? 'text-emerald-400 bg-slate-700/50' : 'text-slate-300 hover:bg-slate-700 hover:text-white'; ?> transition flex items-center gap-2">
                                <i class="fa-solid fa-rectangle-list text-cyan-400"></i> Article List
                            </a>
                        </div>
                    </div>

                    <!-- Subscriptions -->
                    <a href="subscriptions.php" class="px-3 py-2 rounded-lg text-xs font-semibold transition flex items-center gap-1.5 <?php echo ($currentPage == 'subscriptions.php') ? 'text-white bg-slate-800' : 'text-slate-300 hover:text-white hover:bg-slate-800/60'; ?>">
                        <i class="fa-solid fa-gem text-amber-400"></i> Subscriptions
                    </a>

                    <!-- Leaderboard -->
                    <a href="leaderboard.php" class="px-3 py-2 rounded-lg text-xs font-semibold transition flex items-center gap-1.5 <?php echo ($currentPage == 'leaderboard.php') ? 'text-white bg-slate-800' : 'text-slate-300 hover:text-white hover:bg-slate-800/60'; ?>">
                        <i class="fa-solid fa-trophy text-amber-400"></i> Leaderboard
                    </a>

                    <!-- Push Notification -->
                    <a href="admin_send_push.php" class="px-3 py-2 rounded-lg text-xs font-semibold transition flex items-center gap-1.5 <?php echo $isPushActive ? 'text-white bg-slate-800' : 'text-slate-300 hover:text-white hover:bg-slate-800/60'; ?>">
                        <i class="fa-solid fa-paper-plane text-emerald-400"></i> Push
                    </a>

                    <!-- Notification Bell & Dropdown (Admin & Co-Admin) -->
                    <div class="relative mx-1" id="adminNotifWrapper">
                        <button type="button" id="adminNotifBtn" aria-label="Notifications" class="relative w-9 h-9 rounded-lg bg-slate-800/80 hover:bg-slate-800 text-slate-200 hover:text-white border border-slate-700/70 flex items-center justify-center transition cursor-pointer">
                            <i class="fa-solid fa-bell text-sm text-amber-300"></i>
                            <span id="adminNotifBadge" class="<?php echo ($unreadCount > 0) ? 'inline-flex' : 'hidden'; ?> -top-1.5 -right-1.5 absolute min-w-[18px] h-[18px] px-1 rounded-full bg-rose-600 text-white text-[10px] font-extrabold items-center justify-center shadow">
                                <?php echo $unreadCount; ?>
                            </span>
                        </button>

                        <div id="adminNotifMenu" class="hidden absolute right-0 mt-2 w-80 bg-slate-800 border border-slate-700 rounded-xl shadow-2xl overflow-hidden z-50">
                            <div class="px-4 py-2.5 bg-slate-900/90 border-b border-slate-700 flex items-center justify-between">
                                <span class="text-xs font-bold text-white">নোটিফিকেশন (নতুন সাইনআপ ও সাবস্ক্রিপশন)</span>
                                <span id="adminNotifHeaderCount" class="text-[11px] font-bold px-2 py-0.5 rounded-full bg-rose-500/20 text-rose-300">
                                    <?php echo $unreadCount; ?> নতুন
                                </span>
                            </div>
                            <div id="adminNotifList" class="max-h-80 overflow-y-auto divide-y divide-slate-700/60">
                                <?php if (!empty($notifications)): ?>
                                    <?php foreach ($notifications as $notif): ?>
                                        <?php $isUnread = ((int)$notif['is_read'] === 0); ?>
                                        <div data-notif-id="<?php echo (int)$notif['id']; ?>" data-notif-read="<?php echo $isUnread ? '0' : '1'; ?>" data-target-url="<?php echo htmlspecialchars((string)($notif['target_url'] ?? ''), ENT_QUOTES, 'UTF-8'); ?>" class="admin-notif-item px-4 py-3 text-xs cursor-pointer transition <?php echo $isUnread ? 'bg-indigo-950/40 hover:bg-slate-700/80' : 'bg-slate-800/40 opacity-75 hover:bg-slate-700/50'; ?>">
                                            <div class="flex items-start justify-between gap-2">
                                                <div class="flex items-center gap-1.5 font-bold <?php echo ($notif['type'] === 'subscription') ? 'text-emerald-300' : 'text-sky-300'; ?>">
                                                    <i class="fa-solid <?php echo ($notif['type'] === 'subscription') ? 'fa-gem' : 'fa-user-plus'; ?>"></i>
                                                    <span><?php echo htmlspecialchars((string)$notif['title'], ENT_QUOTES, 'UTF-8'); ?></span>
                                                </div>
                                                <?php if ($isUnread): ?>
                                                    <span class="notif-dot w-2 h-2 rounded-full bg-rose-500 mt-1 shrink-0"></span>
                                                <?php endif; ?>
                                            </div>
                                            <p class="text-slate-300 mt-1 leading-relaxed"><?php echo htmlspecialchars((string)$notif['message'], ENT_QUOTES, 'UTF-8'); ?></p>
                                            <span class="block text-[10px] text-slate-400 mt-1"><?php echo htmlspecialchars((string)$notif['created_at'], ENT_QUOTES, 'UTF-8'); ?></span>
                                        </div>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <div id="adminNotifEmpty" class="px-4 py-6 text-center text-xs text-slate-400">
                                        কোনো নোটিফিকেশন পাওয়া যায়নি।
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>

                    <!-- Role Badge -->
                    <span class="ml-1 px-2.5 py-1 rounded-full text-[11px] font-bold uppercase tracking-wider <?php echo ($adminRole === 'co-admin') ? 'bg-amber-500/15 text-amber-300 border border-amber-400/30' : 'bg-indigo-500/15 text-indigo-300 border border-indigo-400/30'; ?>">
                        <?php echo htmlspecialchars($adminRole, ENT_QUOTES, 'UTF-8'); ?>
                    </span>

                    <!-- Admin / Co-Admin Name Dropdown Menu -->
                    <div class="relative group ml-1">
                        <button type="button" class="px-3 py-2 rounded-lg text-xs font-semibold transition flex items-center gap-2 <?php echo $isAccountActive ? 'text-white bg-slate-800' : 'text-slate-200 hover:text-white hover:bg-slate-800/80'; ?>">
                            <?php if ($adminPicPath !== ''): ?>
                                <img src="<?php echo htmlspecialchars($adminPicPath, ENT_QUOTES, 'UTF-8'); ?>" alt="Profile Picture" class="w-6 h-6 rounded-full object-cover border border-indigo-400/40" onerror="this.style.display='none'; if(this.nextElementSibling){this.nextElementSibling.style.display='inline-flex';}">
                                <span style="display:none;" class="w-6 h-6 rounded-full bg-indigo-600/20 border border-indigo-400/30 text-indigo-300 text-[11px] items-center justify-center">
                                    <i class="fa-solid fa-user-shield"></i>
                                </span>
                            <?php else: ?>
                                <span class="w-6 h-6 rounded-full bg-indigo-600/20 border border-indigo-400/30 text-indigo-300 text-[11px] inline-flex items-center justify-center">
                                    <i class="fa-solid fa-user-shield"></i>
                                </span>
                            <?php endif; ?>
                            <span><?php echo htmlspecialchars($adminDisplayName, ENT_QUOTES, 'UTF-8'); ?></span>
                            <i class="fa-solid fa-chevron-down text-[10px] opacity-70 group-hover:rotate-180 transition-transform"></i>
                        </button>
                        <div class="absolute right-0 mt-1 w-60 bg-slate-800 border border-slate-700/80 rounded-xl shadow-xl py-2 hidden group-hover:block transition z-50">
                            <a href="admin_profile.php" class="block px-4 py-2 text-xs font-medium <?php echo ($currentPage == 'admin_profile.php') ? 'text-indigo-400 bg-slate-700/50' : 'text-slate-300 hover:bg-slate-700 hover:text-white'; ?> transition flex items-center gap-2">
                                <i class="fa-solid fa-user-pen text-indigo-400"></i> Update Profile
                            </a>
                            <a href="change_password.php" class="block px-4 py-2 text-xs font-medium <?php echo ($currentPage == 'change_password.php') ? 'text-indigo-400 bg-slate-700/50' : 'text-slate-300 hover:bg-slate-700 hover:text-white'; ?> transition flex items-center gap-2">
                                <i class="fa-solid fa-key text-amber-400"></i> Change Password
                            </a>
                            <a href="audit_log.php" class="block px-4 py-2 text-xs font-medium <?php echo ($currentPage == 'audit_log.php') ? 'text-indigo-400 bg-slate-700/50' : 'text-slate-300 hover:bg-slate-700 hover:text-white'; ?> transition flex items-center gap-2">
                                <i class="fa-solid fa-clock-rotate-left text-emerald-400"></i> Audit Log
                            </a>

                            <?php if ($isSuperAdmin): ?>
                            <div class="border-t border-slate-700/60 my-1"></div>
                            <a href="password_management.php" class="block px-4 py-2 text-xs font-medium <?php echo ($currentPage == 'password_management.php') ? 'text-amber-300 bg-slate-700/50' : 'text-amber-200 hover:bg-slate-700 hover:text-white'; ?> transition flex items-center gap-2">
                                <i class="fa-solid fa-unlock-keyhole text-amber-400"></i> Any User password change
                            </a>
                            <a href="add_admin.php?role=admin" class="block px-4 py-2 text-xs font-medium <?php echo ($currentPage == 'add_admin.php' && (($_GET['role'] ?? '') === 'admin')) ? 'text-emerald-300 bg-slate-700/50' : 'text-emerald-200 hover:bg-slate-700 hover:text-white'; ?> transition flex items-center gap-2">
                                <i class="fa-solid fa-user-shield text-emerald-400"></i> Add new admin and co-admin
                            </a>
                            <?php endif; ?>

                            <div class="border-t border-slate-700/60 my-1"></div>
                            <a href="?action=logout" class="block px-4 py-2 text-xs font-medium text-rose-400 hover:bg-rose-600 hover:text-white transition flex items-center gap-2">
                                <i class="fa-solid fa-right-from-bracket"></i> Logout
                            </a>
                        </div>
                    </div>
                </nav>

                <!-- Mobile Menu Button -->
                <button id="adminMobileBtn" type="button" class="lg:hidden p-2 text-slate-300 hover:text-white focus:outline-none">
                    <i class="fa-solid fa-bars text-xl"></i>
                </button>

            </div>
        </div>

        <!-- Mobile Drawer Menu -->
        <div id="adminMobileMenu" class="hidden lg:hidden border-t border-slate-800 bg-slate-900 px-4 pt-3 pb-4 space-y-1">
            <div class="px-3 py-1.5 flex items-center justify-between">
                <span class="text-xs font-bold text-slate-200 flex items-center gap-2">
                    <?php if ($adminPicPath !== ''): ?>
                        <img src="<?php echo htmlspecialchars($adminPicPath, ENT_QUOTES, 'UTF-8'); ?>" alt="Profile Picture" class="w-6 h-6 rounded-full object-cover border border-indigo-400/40" onerror="this.style.display='none'; if(this.nextElementSibling){this.nextElementSibling.style.display='inline-flex';}">
                        <span style="display:none;" class="w-6 h-6 rounded-full bg-indigo-600/20 border border-indigo-400/30 text-indigo-300 text-[11px] items-center justify-center">
                            <i class="fa-solid fa-user-shield"></i>
                        </span>
                    <?php else: ?>
                        <span class="w-6 h-6 rounded-full bg-indigo-600/20 border border-indigo-400/30 text-indigo-300 text-[11px] inline-flex items-center justify-center">
                            <i class="fa-solid fa-user-shield"></i>
                        </span>
                    <?php endif; ?>
                    <span><?php echo htmlspecialchars($adminDisplayName, ENT_QUOTES, 'UTF-8'); ?></span>
                </span>
                <span class="inline-block px-2.5 py-0.5 rounded-full text-[10px] font-bold uppercase tracking-wider <?php echo ($adminRole === 'co-admin') ? 'bg-amber-500/15 text-amber-300 border border-amber-400/30' : 'bg-indigo-500/15 text-indigo-300 border border-indigo-400/30'; ?>">
                    <?php echo htmlspecialchars($adminRole, ENT_QUOTES, 'UTF-8'); ?>
                </span>
            </div>
            <a href="index.php" class="block px-3 py-2 text-xs font-semibold text-slate-300 hover:bg-slate-800 rounded-lg">
                <i class="fa-solid fa-house w-5"></i> Home
            </a>
            <a href="users.php" class="block px-3 py-2 text-xs font-semibold text-slate-300 hover:bg-slate-800 rounded-lg">
                <i class="fa-solid fa-users w-5"></i> Users
            </a>
            
            <div class="pt-2 pb-1 text-[11px] font-bold text-slate-500 tracking-wider uppercase px-3">Question Bank</div>
            <a href="quesadd.php" class="block px-3 py-2 text-xs font-semibold text-slate-300 hover:bg-slate-800 rounded-lg pl-6">
                <i class="fa-solid fa-plus-circle w-5"></i> Add Question
            </a>
            <a href="queslist.php" class="block px-3 py-2 text-xs font-semibold text-slate-300 hover:bg-slate-800 rounded-lg pl-6">
                <i class="fa-solid fa-list-check w-5"></i> Question List
            </a>
            <a href="add_category_subject.php" class="block px-3 py-2 text-xs font-semibold text-slate-300 hover:bg-slate-800 rounded-lg pl-6">
                <i class="fa-solid fa-layer-group w-5"></i> Category & Subject
            </a>

            <div class="pt-2 pb-1 text-[11px] font-bold text-slate-500 tracking-wider uppercase px-3">Circulars</div>
            <a href="circular_add.php" class="block px-3 py-2 text-xs font-semibold text-indigo-300 hover:bg-slate-800 rounded-lg pl-6">
                <i class="fa-solid fa-file-circle-plus w-5"></i> Add Circular
            </a>
            <a href="circular_list.php" class="block px-3 py-2 text-xs font-semibold text-indigo-300 hover:bg-slate-800 rounded-lg pl-6">
                <i class="fa-solid fa-briefcase w-5"></i> Circular List
            </a>
            <a href="circular_archive.php" class="block px-3 py-2 text-xs font-semibold text-amber-300 hover:bg-slate-800 rounded-lg pl-6">
                <i class="fa-solid fa-box-archive w-5"></i> Archive
            </a>
            <a href="article_add.php" class="block px-3 py-2 text-xs font-semibold text-emerald-300 hover:bg-slate-800 rounded-lg pl-6">
                <i class="fa-solid fa-newspaper w-5"></i> Add Article
            </a>
            <a href="article_list.php" class="block px-3 py-2 text-xs font-semibold text-cyan-300 hover:bg-slate-800 rounded-lg pl-6">
                <i class="fa-solid fa-rectangle-list w-5"></i> Article List
            </a>

            <div class="pt-2"></div>
            <a href="subscriptions.php" class="block px-3 py-2 text-xs font-semibold text-slate-300 hover:bg-slate-800 rounded-lg">
                <i class="fa-solid fa-gem text-amber-400 w-5"></i> Subscriptions
            </a>
            <a href="leaderboard.php" class="block px-3 py-2 text-xs font-semibold text-slate-300 hover:bg-slate-800 rounded-lg">
                <i class="fa-solid fa-trophy text-amber-400 w-5"></i> Leaderboard
            </a>
            <a href="admin_send_push.php" class="block px-3 py-2 text-xs font-semibold <?php echo $isPushActive ? 'text-white bg-slate-800' : 'text-emerald-300 hover:bg-slate-800'; ?> rounded-lg">
                <i class="fa-solid fa-paper-plane text-emerald-400 w-5"></i> Push
            </a>

            <div class="pt-2 pb-1 text-[11px] font-bold text-slate-500 tracking-wider uppercase px-3">Account</div>
            <a href="admin_profile.php" class="block px-3 py-2 text-xs font-semibold text-indigo-300 hover:bg-slate-800 rounded-lg pl-6">
                <i class="fa-solid fa-user-pen w-5"></i> Update Profile
            </a>
            <a href="change_password.php" class="block px-3 py-2 text-xs font-semibold text-amber-300 hover:bg-slate-800 rounded-lg pl-6">
                <i class="fa-solid fa-key w-5"></i> Change Password
            </a>
            <a href="audit_log.php" class="block px-3 py-2 text-xs font-semibold text-emerald-300 hover:bg-slate-800 rounded-lg pl-6">
                <i class="fa-solid fa-clock-rotate-left w-5"></i> Audit Log
            </a>

            <?php if ($isSuperAdmin): ?>
            <a href="password_management.php" class="block px-3 py-2 text-xs font-semibold text-amber-200 hover:bg-slate-800 rounded-lg pl-6">
                <i class="fa-solid fa-unlock-keyhole w-5"></i> Any User password change
            </a>
            <a href="add_admin.php?role=admin" class="block px-3 py-2 text-xs font-semibold text-emerald-200 hover:bg-slate-800 rounded-lg pl-6">
                <i class="fa-solid fa-user-shield w-5"></i> Add new admin and co-admin
            </a>
            <?php endif; ?>

            <a href="?action=logout" class="block px-3 py-2 text-xs font-semibold text-rose-400 hover:bg-rose-900/40 rounded-lg mt-1">
                <i class="fa-solid fa-right-from-bracket w-5"></i> Logout
            </a>
        </div>
    </header>

    <script>
        const adminMobileBtn = document.getElementById('adminMobileBtn');
        const adminMobileMenu = document.getElementById('adminMobileMenu');

        if (adminMobileBtn && adminMobileMenu) {
            adminMobileBtn.addEventListener('click', () => {
                adminMobileMenu.classList.toggle('hidden');
            });
        }

        (function () {
            const notifBtn = document.getElementById('adminNotifBtn');
            const notifMenu = document.getElementById('adminNotifMenu');
            const notifBadge = document.getElementById('adminNotifBadge');
            const notifHeaderCount = document.getElementById('adminNotifHeaderCount');
            const notifList = document.getElementById('adminNotifList');

            if (notifBtn && notifMenu) {
                notifBtn.addEventListener('click', function (e) {
                    e.stopPropagation();
                    notifMenu.classList.toggle('hidden');
                });

                document.addEventListener('click', function (e) {
                    if (!notifMenu.contains(e.target) && !notifBtn.contains(e.target)) {
                        notifMenu.classList.add('hidden');
                    }
                });
            }

            function setUnreadBadge(count) {
                const safeCount = Math.max(0, parseInt(count, 10) || 0);
                if (notifBadge) {
                    notifBadge.textContent = String(safeCount);
                    if (safeCount > 0) {
                        notifBadge.classList.remove('hidden');
                        notifBadge.classList.add('inline-flex');
                    } else {
                        notifBadge.classList.add('hidden');
                        notifBadge.classList.remove('inline-flex');
                    }
                }
                if (notifHeaderCount) {
                    notifHeaderCount.textContent = safeCount + ' নতুন';
                }
            }

            function escapeHtml(str) {
                return String(str || '')
                    .replace(/&/g, '&amp;')
                    .replace(/</g, '&lt;')
                    .replace(/>/g, '&gt;')
                    .replace(/"/g, '&quot;')
                    .replace(/'/g, '&#039;');
            }

            function renderNotifications(items, unreadTotal) {
                setUnreadBadge(unreadTotal);
                if (!notifList || !Array.isArray(items)) return;

                if (items.length === 0) {
                    notifList.innerHTML = '<div class="px-4 py-6 text-center text-xs text-slate-400">কোনো নোটিফিকেশন পাওয়া যায়নি।</div>';
                    return;
                }

                notifList.innerHTML = items.map(function (item) {
                    const isUnread = parseInt(item.is_read, 10) === 0;
                    const isSub = item.type === 'subscription';
                    return `
                        <div data-notif-id="${parseInt(item.id, 10)}" data-notif-read="${isUnread ? '0' : '1'}" data-target-url="${escapeHtml(item.target_url || '')}" class="admin-notif-item px-4 py-3 text-xs cursor-pointer transition ${isUnread ? 'bg-indigo-950/40 hover:bg-slate-700/80' : 'bg-slate-800/40 opacity-75 hover:bg-slate-700/50'}">
                            <div class="flex items-start justify-between gap-2">
                                <div class="flex items-center gap-1.5 font-bold ${isSub ? 'text-emerald-300' : 'text-sky-300'}">
                                    <i class="fa-solid ${isSub ? 'fa-gem' : 'fa-user-plus'}"></i>
                                    <span>${escapeHtml(item.title)}</span>
                                </div>
                                ${isUnread ? '<span class="notif-dot w-2 h-2 rounded-full bg-rose-500 mt-1 shrink-0"></span>' : ''}
                            </div>
                            <p class="text-slate-300 mt-1 leading-relaxed">${escapeHtml(item.message)}</p>
                            <span class="block text-[10px] text-slate-400 mt-1">${escapeHtml(item.created_at)}</span>
                        </div>
                    `;
                }).join('');
            }

            if (notifList) {
                notifList.addEventListener('click', function (e) {
                    const itemEl = e.target.closest('.admin-notif-item');
                    if (!itemEl) return;

                    const notifId = parseInt(itemEl.getAttribute('data-notif-id') || '0', 10);
                    const wasUnread = itemEl.getAttribute('data-notif-read') === '0';
                    const targetUrl = (itemEl.getAttribute('data-target-url') || '').trim();

                    itemEl.remove();

                    if (notifList.querySelectorAll('.admin-notif-item').length === 0) {
                        notifList.innerHTML = '<div class="px-4 py-6 text-center text-xs text-slate-400">কোনো নোটিফিকেশন পাওয়া যায়নি।</div>';
                    }

                    let nextBadgeCount = parseInt(notifBadge ? notifBadge.textContent : '0', 10) || 0;
                    if (wasUnread) {
                        nextBadgeCount = Math.max(0, nextBadgeCount - 1);
                        setUnreadBadge(nextBadgeCount);
                    }

                    if (notifId > 0) {
                        const body = new URLSearchParams();
                        body.append('action', 'mark_read');
                        body.append('id', String(notifId));

                        fetch('notifications_api.php', {
                            method: 'POST',
                            headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                            body: body.toString(),
                            keepalive: true
                        })
                        .then(r => r.json())
                        .then(data => {
                            if (data && typeof data.unread_count !== 'undefined') {
                                setUnreadBadge(data.unread_count);
                            }
                            if (targetUrl) {
                                window.location.href = targetUrl;
                            }
                        })
                        .catch(() => {
                            if (targetUrl) {
                                window.location.href = targetUrl;
                            }
                        });
                    } else if (targetUrl) {
                        window.location.href = targetUrl;
                    }
                });
            }

            function pollNotifications() {
                fetch('notifications_api.php?action=fetch', { cache: 'no-store' })
                    .then(r => r.json())
                    .then(data => {
                        if (data && data.ok) {
                            renderNotifications(data.items || [], data.unread_count || 0);
                        }
                    })
                    .catch(() => {});
            }

            setInterval(pollNotifications, 15000);
        })();
    </script>

    <!-- Main Content Wrapper -->
    <main class="flex-grow max-w-7xl w-full mx-auto px-4 py-6">