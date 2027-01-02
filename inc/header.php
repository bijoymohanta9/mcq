<?php
    ob_start();
    date_default_timezone_set('Asia/Dhaka');
    $filepath = realpath(dirname(__FILE__));
    include_once ($filepath.'/../lib/Session.php');
    Session::init();
    include_once ($filepath.'/../lib/Database.php');
    include_once ($filepath.'/../helpers/Format.php');
    
    spl_autoload_register(function($class){
        $classFile = "classes/".$class.".php";
        if (file_exists($classFile)) {
            include_once $classFile;
        }
    });
    
    $db  = new Database();
    $fm  = new Format();
    $usr = new User();
    $exm = new Exam();
    $pro = new Process();

    if ($db && $db->link) {
        @$db->link->set_charset('utf8mb4');
        @$db->link->query("SET time_zone = '+06:00'");
    }

    // Logout handling before HTML output
    if (isset($_GET['action']) && $_GET['action'] == 'logout') {
        Session::destroy();
        header("Location: index.php");
        exit();
    }

    // Active page helper
    $currentPage = basename($_SERVER['PHP_SELF']);

    // Header navbar user picture lookup & Notification data
    $navPicPath    = '';
    $navInitial    = strtoupper(substr(Session::get('name') ?? 'R', 0, 1));
    $notifications = [];
    $unreadCount   = 0;

    if (Session::get("login") == true && $db && $db->link) {
        $navSessionUserId = (int)(Session::get("userId") ?? Session::get("user_id") ?? Session::get("userid") ?? Session::get("id") ?? $_SESSION['userId'] ?? $_SESSION['user_id'] ?? 0);
        $navUserRow = false;

        if ($navSessionUserId > 0) {
            $navUserRow = $exm->getUserProfileById($navSessionUserId);
        } elseif (!empty(Session::get('email'))) {
            $safeNavEmail = mysqli_real_escape_string($db->link, (string)Session::get('email'));
            $navRes = $db->select("SELECT * FROM tbl_user WHERE email = '$safeNavEmail' LIMIT 1");
            if ($navRes && $navRes->num_rows > 0) {
                $navUserRow = $navRes->fetch_assoc();
                $navSessionUserId = (int)$navUserRow['userid'];
            }
        }

        if ($navUserRow) {
            if (!empty($navUserRow['name'])) {
                $navInitial = strtoupper(substr($navUserRow['name'], 0, 1));
            }
            if (!empty($navUserRow['picture'])) {
                $navPicPath = 'uploads/users/' . htmlspecialchars(basename($navUserRow['picture']), ENT_QUOTES, 'UTF-8');
            }
        }

        if ($navSessionUserId > 0) {
            @$db->link->query("CREATE TABLE IF NOT EXISTS `tbl_notification_read` (
                `id` int(11) NOT NULL AUTO_INCREMENT,
                `user_id` int(11) NOT NULL,
                `notif_key` varchar(120) NOT NULL,
                `read_at` datetime NOT NULL DEFAULT current_timestamp(),
                PRIMARY KEY (`id`),
                UNIQUE KEY `uniq_user_notif` (`user_id`, `notif_key`),
                KEY `idx_user_id` (`user_id`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

            $readKeys = [];
            $readRes = $db->select("SELECT notif_key FROM `tbl_notification_read` WHERE `user_id` = $navSessionUserId");
            if ($readRes && $readRes->num_rows > 0) {
                while ($rRow = $readRes->fetch_assoc()) {
                    if (!empty($rRow['notif_key'])) {
                        $readKeys[$rRow['notif_key']] = true;
                    }
                }
            }

            // ১. tbl_category — নতুন ক্যাটাগরি (subscription.php পেজে যাবে)
            $catRes = $db->select("SELECT id, category_name, created_at FROM tbl_category ORDER BY id DESC LIMIT 20");
            if ($catRes && $catRes->num_rows > 0) {
                while ($cRow = $catRes->fetch_assoc()) {
                    $catId   = (int)$cRow['id'];
                    $catKey  = 'cat_' . $catId;
                    if (!isset($readKeys[$catKey])) {
                        $createdAt = !empty($cRow['created_at']) ? $cRow['created_at'] : date('Y-m-d H:i:s');
                        $sortTs    = strtotime($createdAt) ?: time();
                        $unreadCount++;
                        $notifications[] = [
                            'key'        => $catKey,
                            'type'       => 'category',
                            'title'      => $cRow['category_name'],
                            'subtitle'   => 'নতুন ক্যাটাগরি যুক্ত হয়েছে — ক্লিক করে দেখুন',
                            'time_label' => 'New',
                            'sort_time'  => $sortTs,
                            'url'        => 'subscription.php?highlight_cat=' . $catId . '&new_item=1'
                        ];
                    }
                }
            }

            // ২. tbl_circular — নতুন সার্কুলার (circulars.php পেজে যাবে)
            $cirRes = $db->select("SELECT id, title, organization, created_at FROM tbl_circular WHERE status = 1 ORDER BY id DESC LIMIT 20");
            if ($cirRes && $cirRes->num_rows > 0) {
                while ($row = $cirRes->fetch_assoc()) {
                    $cirId   = (int)$row['id'];
                    $cirKey  = 'cir_' . $cirId;
                    if (!isset($readKeys[$cirKey])) {
                        $createdAt = !empty($row['created_at']) ? $row['created_at'] : date('Y-m-d H:i:s');
                        $sortTs    = strtotime($createdAt) ?: time();
                        $unreadCount++;
                        $notifications[] = [
                            'key'        => $cirKey,
                            'type'       => 'circular',
                            'title'      => $row['title'],
                            'subtitle'   => !empty($row['organization']) ? $row['organization'] : 'নতুন সার্কুলার যুক্ত হয়েছে',
                            'time_label' => 'New',
                            'sort_time'  => $sortTs,
                            'url'        => 'circulars.php?highlight_cir=' . $cirId . '&new_item=1'
                        ];
                    }
                }
            }

            // ৩. tbl_subscription — approved / rejected / pending স্ট্যাটাস পরিবর্তন (my_subscriptions.php পেজে যাবে)
            $userSubRes = $db->select("SELECT * FROM tbl_subscription WHERE user_id = $navSessionUserId ORDER BY id DESC LIMIT 20");
            if ($userSubRes && $userSubRes->num_rows > 0) {
                while ($sRow = $userSubRes->fetch_assoc()) {
                    $subId        = (int)$sRow['id'];
                    $subStatus    = strtolower(trim((string)($sRow['status'] ?? 'pending')));
                    if (!in_array($subStatus, ['approved', 'rejected', 'pending'], true)) {
                        $subStatus = 'pending';
                    }
                    $examType     = !empty($sRow['exam_type']) ? $sRow['exam_type'] : 'Subscription';
                    $statusTime   = !empty($sRow['updated_at']) ? $sRow['updated_at'] : (!empty($sRow['created_at']) ? $sRow['created_at'] : date('Y-m-d H:i:s'));
                    $timeSlug     = preg_replace('/[^0-9]/', '', $statusTime);
                    $subKey       = 'sub_' . $subId . '_' . $subStatus . '_' . $timeSlug;

                    if (!isset($readKeys[$subKey])) {
                        $sortTs = strtotime($statusTime) ?: time();
                        $unreadCount++;

                        if ($subStatus === 'approved') {
                            $typeLabel  = 'সাবস্ক্রিপশন Approved';
                            $subtitle   = 'আপনার সাবস্ক্রিপশন অনুমোদিত (Approved) হয়েছে।';
                            $timeBadge  = 'Approved';
                            $notifType  = 'sub_approved';
                        } elseif ($subStatus === 'rejected') {
                            $typeLabel  = 'সাবস্ক্রিপশন Rejected';
                            $subtitle   = 'আপনার সাবস্ক্রিপশন বাতিল (Rejected) করা হয়েছে।';
                            $timeBadge  = 'Rejected';
                            $notifType  = 'sub_rejected';
                        } else {
                            $typeLabel  = 'সাবস্ক্রিপশন Pending';
                            $subtitle   = 'আপনার সাবস্ক্রিপশনটি Pending অবস্থায় রয়েছে।';
                            $timeBadge  = 'Pending';
                            $notifType  = 'sub_pending';
                        }

                        $notifications[] = [
                            'key'        => $subKey,
                            'type'       => $notifType,
                            'title'      => $examType . ' — ' . $typeLabel,
                            'subtitle'   => $subtitle,
                            'time_label' => $timeBadge,
                            'sort_time'  => $sortTs,
                            'url'        => 'my_subscriptions.php?highlight_sub=' . $subId . '&sub_status=' . urlencode($subStatus) . '&new_item=1'
                        ];
                    }
                }
            }

            usort($notifications, function($a, $b) {
                return ($b['sort_time'] ?? 0) <=> ($a['sort_time'] ?? 0);
            });
        }
    }

    header("Cache-Control: no-store, no-cache, must-revalidate"); 
    header("Cache-Control: pre-check=0, post-check=0, max-age=0"); 
    header("Pragma: no-cache"); 
    header("Expires: Mon, 6 Dec 1977 00:00:00 GMT"); 
    header("Last-Modified: " . gmdate("D, d M Y H:i:s") . " GMT");
?>
<!doctype html>
<html lang="bn">
<head>
<link rel="manifest" href="manifest.json">
    <link rel="icon" type="image/png" href="img/jobsheba_icon.png">
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Online Exam System</title>

    <!-- index.php-এর মতো Saved Theme (oes-theme) লোড করা -->
    <script>
        (function () {
            try {
                var saved = localStorage.getItem('oes-theme');
                var systemDark = window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches;
                document.documentElement.dataset.theme = saved || (systemDark ? 'dark' : 'light');
            } catch (e) {
                document.documentElement.dataset.theme = 'light';
            }
        })();
    </script>

    <!-- Tailwind CSS CDN -->
    <script src="https://cdn.tailwindcss.com"></script>
    <!-- Font Awesome Icons -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <!-- Google Font -->
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&family=Noto+Sans+Bengali:wght@400;500;600;700;800&family=Hind+Siliguri:wght@400;500;600;700&display=swap" rel="stylesheet" />
    <link rel="stylesheet" href="css/main.css">
    
    <script src="js/jquery.js"></script>
    <script src="js/main.js"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    fontFamily: {
                        sans: ['"Inter"', '"Noto Sans Bengali"', 'system-ui', 'sans-serif'],
                    }
                }
            }
        };
    </script>

    <style>
        :root {
            --page: #f4f7f8;
            --surface: #ffffff;
            --surface-soft: #f8fafc;
            --ink: #172b3a;
            --muted: #64748b;
            --line: #e2e8f0;
        }

        body {
            background: var(--page);
            color: var(--ink);
            font-family: "Inter", "Noto Sans Bengali", system-ui, sans-serif;
        }

        @keyframes blinkNew {
            0%, 100% { opacity: 1; transform: scale(1); }
            50% { opacity: 0.25; transform: scale(1.08); }
        }
        .new-blink-badge {
            animation: blinkNew 0.9s infinite;
        }

        /* index.php-এর মতো Theme Toggle Button */
        .theme-toggle {
            width: 38px;
            height: 38px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            border: 1px solid #dbe5e7;
            border-radius: 999px;
            background: #f8fafc;
            color: #334155;
            transition: all .2s;
            flex: none;
            cursor: pointer;
        }
        .theme-toggle:hover {
            background: #ecfdf5;
            border-color: #a7f3d0;
            color: #047857;
            transform: translateY(-1px);
        }

        /* Complete Dark Theme (index.php-এর মতো data-theme="dark") */
        html[data-theme="dark"] {
            color-scheme: dark;
            --page: #0b1220;
            --surface: #111c2d;
            --surface-soft: #172437;
            --ink: #e5edf5;
            --muted: #a5b4c5;
            --line: #29384b;
        }
        html[data-theme="dark"] body {
            background: var(--page) !important;
            color: var(--ink) !important;
        }
        html[data-theme="dark"] header {
            background-color: rgba(12, 22, 36, 0.94) !important;
            border-color: #26364a !important;
        }
        html[data-theme="dark"] #mobileMenu {
            background-color: #111c2d !important;
            border-color: #29384b !important;
        }

        /* Header & Dropdown Hover Colors in Dark Mode (অতিরিক্ত সাদা এড়াতে ডিপ ইন্ডিগো-স্লেট) */
        html[data-theme="dark"] header nav a:hover,
        html[data-theme="dark"] #mobileMenu a:hover {
            background-color: #1b2a47 !important;
            color: #c7d2fe !important;
        }
        html[data-theme="dark"] #notifMenuBtn:hover,
        html[data-theme="dark"] #userMenuBtn:hover {
            background-color: #1b2a47 !important;
            border-color: #33486b !important;
            color: #e2e8f0 !important;
        }
        html[data-theme="dark"] #userDropdown a:hover {
            background-color: #1b2a47 !important;
            color: #c7d2fe !important;
        }
        html[data-theme="dark"] #userDropdown a.text-rose-600:hover {
            background-color: #3a1824 !important;
            color: #fda4af !important;
        }
        html[data-theme="dark"] .notif-item-link:hover {
            background-color: #1d2e4d !important;
        }

        html[data-theme="dark"] .theme-toggle {
            background: #1b2a3d;
            border-color: #34465d;
            color: #fbbf24;
        }
        html[data-theme="dark"] .theme-toggle:hover {
            background: #24384e;
            border-color: #10b981;
            color: #6ee7b7;
        }
        html[data-theme="dark"] .bg-white,
        html[data-theme="dark"] .bg-white\/95 {
            background-color: #111c2d !important;
        }
        html[data-theme="dark"] .bg-slate-50,
        html[data-theme="dark"] .bg-slate-50\/70,
        html[data-theme="dark"] .bg-slate-100,
        html[data-theme="dark"] .bg-slate-100\/80,
        html[data-theme="dark"] .bg-slate-100\/90 {
            background-color: #172437 !important;
        }
        html[data-theme="dark"] .bg-indigo-50,
        html[data-theme="dark"] .bg-indigo-50\/20,
        html[data-theme="dark"] .bg-indigo-50\/40,
        html[data-theme="dark"] .bg-indigo-50\/50,
        html[data-theme="dark"] .bg-indigo-50\/70,
        html[data-theme="dark"] .bg-indigo-100 {
            background-color: #1b2940 !important;
        }
        html[data-theme="dark"] .bg-emerald-50,
        html[data-theme="dark"] .bg-emerald-100 {
            background-color: #12352f !important;
        }
        html[data-theme="dark"] .bg-amber-50,
        html[data-theme="dark"] .bg-amber-50\/30,
        html[data-theme="dark"] .bg-amber-100 {
            background-color: #3b3020 !important;
        }
        html[data-theme="dark"] .bg-rose-50,
        html[data-theme="dark"] .bg-rose-50\/20,
        html[data-theme="dark"] .bg-rose-50\/40,
        html[data-theme="dark"] .bg-rose-50\/70,
        html[data-theme="dark"] .bg-rose-100 {
            background-color: #3b222b !important;
        }
        html[data-theme="dark"] .text-slate-900,
        html[data-theme="dark"] .text-slate-800 {
            color: #edf4fb !important;
        }
        html[data-theme="dark"] .text-slate-700 {
            color: #d5e0eb !important;
        }
        html[data-theme="dark"] .text-slate-600 {
            color: #b7c5d4 !important;
        }
        html[data-theme="dark"] .text-slate-500 {
            color: #9aabbd !important;
        }
        html[data-theme="dark"] .text-slate-400 {
            color: #8396aa !important;
        }
        html[data-theme="dark"] .text-indigo-700,
        html[data-theme="dark"] .text-indigo-600 {
            color: #a5b4fc !important;
        }
        html[data-theme="dark"] .text-emerald-800,
        html[data-theme="dark"] .text-emerald-700,
        html[data-theme="dark"] .text-emerald-600 {
            color: #6ee7b7 !important;
        }
        html[data-theme="dark"] .text-amber-800,
        html[data-theme="dark"] .text-amber-700,
        html[data-theme="dark"] .text-amber-600 {
            color: #fcd34d !important;
        }
        html[data-theme="dark"] .text-rose-800,
        html[data-theme="dark"] .text-rose-700,
        html[data-theme="dark"] .text-rose-600 {
            color: #fda4af !important;
        }
        html[data-theme="dark"] .border-slate-100,
        html[data-theme="dark"] .border-slate-200,
        html[data-theme="dark"] .border-slate-200\/70,
        html[data-theme="dark"] .border-slate-200\/80,
        html[data-theme="dark"] .border-slate-300 {
            border-color: #2b3b50 !important;
        }
        html[data-theme="dark"] .border-indigo-100,
        html[data-theme="dark"] .border-indigo-200 {
            border-color: #34486a !important;
        }
        html[data-theme="dark"] .border-emerald-100,
        html[data-theme="dark"] .border-emerald-200 {
            border-color: #245c4b !important;
        }
        html[data-theme="dark"] .border-amber-200 {
            border-color: #66502b !important;
        }
        html[data-theme="dark"] .border-rose-100,
        html[data-theme="dark"] .border-rose-200 {
            border-color: #6b3545 !important;
        }
        html[data-theme="dark"] .divide-slate-100 > :not([hidden]) ~ :not([hidden]) {
            border-color: #26364a !important;
        }
        html[data-theme="dark"] input,
        html[data-theme="dark"] select,
        html[data-theme="dark"] textarea {
            color: #edf4fb !important;
            background-color: #172437 !important;
        }
        html[data-theme="dark"] input[readonly] {
            background-color: #111c2d !important;
            color: #9aabbd !important;
        }
        html[data-theme="dark"] input::placeholder,
        html[data-theme="dark"] textarea::placeholder {
            color: #8396aa !important;
        }
        html[data-theme="dark"] select option {
            background: #172437;
            color: #edf4fb;
        }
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
        @media (max-width: 639px) {
            .logo-icon {
                width: 30px !important;
                height: 30px !important;
            }
            .brand-name {
                font-size: 20px;
                letter-spacing: -0.8px;
            }
            .brand-tagline {
                font-size: 6.5px;
                letter-spacing: 0.5px;
                margin-top: 3px;
            }
        }
    </style>
</head>
<body class="min-h-screen flex flex-col justify-between overflow-x-hidden">

    <!-- Main Navigation Header -->
    <header class="bg-white/95 backdrop-blur-md shadow-sm border-b border-slate-200/80 sticky top-0 z-50 transition-shadow">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex justify-between items-center h-20">
                
                <!-- Logo / Brand -->
                <a href="index.php" class="flex items-center gap-2 sm:gap-3 group min-w-0 shrink">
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

                <!-- Desktop Navigation Links -->
                <nav class="hidden md:flex items-center space-x-1 lg:space-x-2">
                    <a href="circulars.php" class="px-3 py-2 text-xs font-semibold rounded-lg transition-all flex items-center gap-1.5 <?php echo ($currentPage == 'circulars.php') ? 'text-indigo-600 bg-indigo-50' : 'text-slate-600 hover:text-indigo-600 hover:bg-slate-50'; ?>">
                        <i class="fa-solid fa-briefcase text-indigo-500"></i> সার্কুলার
                    </a>

                    <?php if (Session::get("login") == true) { ?>
                        <a href="exam.php" class="px-3 py-2 text-xs font-semibold rounded-lg transition-all flex items-center gap-1.5 <?php echo ($currentPage == 'exam.php') ? 'text-indigo-600 bg-indigo-50' : 'text-slate-600 hover:text-indigo-600 hover:bg-slate-50'; ?>">
                            <i class="fa-solid fa-file-pen"></i> পরীক্ষা দিন
                        </a>

                        <a href="exam_history.php" class="px-3 py-2 text-xs font-semibold rounded-lg transition-all flex items-center gap-1.5 <?php echo ($currentPage == 'exam_history.php') ? 'text-indigo-600 bg-indigo-50' : 'text-slate-600 hover:text-indigo-600 hover:bg-slate-50'; ?>">
                            <i class="fa-solid fa-clock-rotate-left"></i> রেকর্ডস
                        </a>

                        <a href="leaderboard.php" class="px-3 py-2 text-xs font-semibold rounded-lg transition-all flex items-center gap-1.5 <?php echo ($currentPage == 'leaderboard.php') ? 'text-amber-600 bg-amber-50' : 'text-slate-600 hover:text-amber-600 hover:bg-amber-50'; ?>">
                            <i class="fa-solid fa-trophy text-amber-500"></i> লিডারবোর্ড
                        </a>
						<a href="articles.php" class="px-3 py-2 text-xs font-semibold rounded-lg transition-all flex items-center gap-1.5 <?php echo ($currentPage == 'articles.php') ? 'text-emerald-600 bg-emerald-50' : 'text-slate-600 hover:text-emerald-600 hover:bg-emerald-50'; ?>">
    <i class="fa-solid fa-newspaper text-emerald-500"></i> আর্টিকেল
</a>
                    <?php } ?>
                </nav>

                <!-- Right Side Actions & User Menu -->
                <div class="flex items-center space-x-1.5 sm:space-x-3 shrink-0">

                    <!-- Day / Night Mode Toggle Button (Mobile ও Desktop সব জায়গায় উপরে থাকবে) -->
                    <button type="button" class="theme-toggle hidden sm:inline-flex w-8 h-8 sm:w-[38px] sm:h-[38px]" data-theme-toggle aria-label="Switch to dark mode" title="Dark mode">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24" data-theme-icon>
                            <path d="M20.5 14.2A8.5 8.5 0 0 1 9.8 3.5 8.5 8.5 0 1 0 20.5 14.2Z"></path>
                        </svg>
                    </button>

                    <?php if (Session::get("login") == true) { ?>
                        
                        <!-- Primary Action: Buy Subscription (Mobile-এ drawer menu-তে থাকবে) -->
                        <a href="subscription.php" class="hidden sm:inline-flex px-3.5 py-2 text-xs font-bold text-white bg-indigo-600 hover:bg-indigo-700 active:scale-95 rounded-xl transition shadow-sm hover:shadow items-center gap-1.5">
                            <i class="fa-solid fa-gem text-amber-300"></i> Plan কিনুন
                        </a>

                        <!-- Notification Menu -->
                        <div class="relative hidden sm:block" id="notifMenuWrapper">
                            <button type="button" id="notifMenuBtn" class="relative p-2.5 rounded-xl text-slate-600 hover:text-indigo-600 hover:bg-slate-100 border border-transparent hover:border-slate-200 transition focus:outline-none" title="নোটিফিকেশন">
                                <i class="fa-regular fa-bell text-base"></i>
                                <span id="notifBadge" class="<?php echo ($unreadCount > 0) ? 'flex' : 'hidden'; ?> absolute -top-1 -right-1 min-w-[18px] h-[18px] px-1 rounded-full bg-rose-600 text-white text-[10px] font-bold items-center justify-center shadow">
                                    <?php echo (int)$unreadCount; ?>
                                </span>
                            </button>

                            <div id="notifDropdown" class="hidden absolute right-0 mt-2 w-80 sm:w-96 bg-white rounded-2xl shadow-xl border border-slate-100 overflow-hidden z-50">
                                <div class="px-4 py-3 border-b border-slate-100 flex items-center justify-between bg-slate-50/70">
                                    <span class="text-xs font-bold text-slate-800 flex items-center gap-1.5">
                                        <i class="fa-solid fa-bell text-indigo-600"></i> নোটিফিকেশন
                                    </span>
                                    <span id="notifCountText" class="text-[11px] font-semibold <?php echo ($unreadCount > 0) ? 'text-rose-600' : 'text-slate-400'; ?>">
                                        <?php echo ($unreadCount > 0) ? (int)$unreadCount . 'টি নতুন' : '০টি নতুন'; ?>
                                    </span>
                                </div>

                                <div id="notifListBody" class="max-h-80 overflow-y-auto divide-y divide-slate-100">
                                    <?php if (!empty($notifications)) { ?>
                                        <?php foreach ($notifications as $n) { ?>
                                            <a href="<?php echo htmlspecialchars($n['url'], ENT_QUOTES, 'UTF-8'); ?>"
                                               data-notif-key="<?php echo htmlspecialchars($n['key'], ENT_QUOTES, 'UTF-8'); ?>"
                                               class="notif-item-link flex items-start gap-3 px-4 py-3 hover:bg-indigo-50/50 transition <?php echo ($n['type'] === 'sub_rejected') ? 'bg-rose-50/40' : (($n['type'] === 'sub_pending') ? 'bg-amber-50/30' : 'bg-indigo-50/20'); ?>">
                                                <?php if ($n['type'] == 'circular') { ?>
                                                    <div class="w-8 h-8 rounded-lg bg-indigo-100 text-indigo-600 flex items-center justify-center shrink-0 mt-0.5">
                                                        <i class="fa-solid fa-briefcase text-xs"></i>
                                                    </div>
                                                <?php } elseif ($n['type'] == 'category') { ?>
                                                    <div class="w-8 h-8 rounded-lg bg-emerald-100 text-emerald-600 flex items-center justify-center shrink-0 mt-0.5">
                                                        <i class="fa-solid fa-layer-group text-xs"></i>
                                                    </div>
                                                <?php } elseif ($n['type'] == 'sub_rejected') { ?>
                                                    <div class="w-8 h-8 rounded-lg bg-rose-100 text-rose-600 flex items-center justify-center shrink-0 mt-0.5">
                                                        <i class="fa-solid fa-circle-xmark text-xs"></i>
                                                    </div>
                                                <?php } elseif ($n['type'] == 'sub_pending') { ?>
                                                    <div class="w-8 h-8 rounded-lg bg-amber-100 text-amber-600 flex items-center justify-center shrink-0 mt-0.5">
                                                        <i class="fa-solid fa-clock text-xs"></i>
                                                    </div>
                                                <?php } else { ?>
                                                    <div class="w-8 h-8 rounded-lg bg-emerald-100 text-emerald-600 flex items-center justify-center shrink-0 mt-0.5">
                                                        <i class="fa-solid fa-circle-check text-xs"></i>
                                                    </div>
                                                <?php } ?>

                                                <div class="flex-1 min-w-0">
                                                    <div class="flex items-center justify-between gap-2">
                                                        <?php
                                                            $labelText  = 'নতুন সার্কুলার';
                                                            $labelColor = 'text-indigo-600';
                                                            if ($n['type'] == 'category') {
                                                                $labelText  = 'নতুন ক্যাটাগরি';
                                                                $labelColor = 'text-emerald-600';
                                                            } elseif ($n['type'] == 'sub_rejected') {
                                                                $labelText  = 'সাবস্ক্রিপশন Rejected';
                                                                $labelColor = 'text-rose-600';
                                                            } elseif ($n['type'] == 'sub_pending') {
                                                                $labelText  = 'সাবস্ক্রিপশন Pending';
                                                                $labelColor = 'text-amber-600';
                                                            } elseif ($n['type'] == 'sub_approved') {
                                                                $labelText  = 'সাবস্ক্রিপশন Approved';
                                                                $labelColor = 'text-emerald-600';
                                                            }
                                                        ?>
                                                        <span class="text-[10px] font-bold uppercase tracking-wide <?php echo $labelColor; ?>">
                                                            <?php echo $labelText; ?>
                                                        </span>
                                                        <span class="new-blink-badge px-1.5 py-0.5 rounded bg-rose-600 text-white text-[9px] font-bold shrink-0">
                                                            new
                                                        </span>
                                                    </div>
                                                    <p class="text-xs font-bold text-slate-800 truncate mt-0.5">
                                                        <?php echo htmlspecialchars($n['title'], ENT_QUOTES, 'UTF-8'); ?>
                                                    </p>
                                                    <p class="text-[11px] text-slate-500 truncate">
                                                        <?php echo htmlspecialchars($n['subtitle'], ENT_QUOTES, 'UTF-8'); ?>
                                                    </p>
                                                </div>
                                            </a>
                                        <?php } ?>
                                    <?php } else { ?>
                                        <div id="notifEmptyMsg" class="px-4 py-8 text-center text-xs text-slate-400">
                                            কোনো নতুন নোটিফিকেশন নেই।
                                        </div>
                                    <?php } ?>
                                </div>
                            </div>
                        </div>

                        <!-- User Profile Dropdown Menu -->
                        <div class="relative" id="userMenuWrapper">
                            <button id="userMenuBtn" class="flex items-center space-x-2 p-1.5 rounded-xl hover:bg-slate-100 border border-transparent hover:border-slate-200 transition focus:outline-none">
                                <?php if (!empty($navPicPath)) { ?>
                                    <img src="<?php echo $navPicPath; ?>" alt="Profile" class="w-8 h-8 rounded-lg object-cover border border-indigo-200">
                                <?php } else { ?>
                                    <div class="w-8 h-8 rounded-lg bg-indigo-100 text-indigo-700 font-bold text-xs flex items-center justify-center border border-indigo-200">
                                        <?php echo htmlspecialchars($navInitial, ENT_QUOTES, 'UTF-8'); ?>
                                    </div>
                                <?php } ?>
                                <span class="hidden lg:inline-block text-xs font-semibold text-slate-700 max-w-[100px] truncate">
                                    <?php echo Session::get('name'); ?>
                                </span>
                                <i class="fa-solid fa-chevron-down text-[10px] text-slate-400"></i>
                            </button>

                            <div id="userDropdown" class="hidden absolute right-0 mt-2 w-48 bg-white rounded-2xl shadow-xl border border-slate-100 py-2 z-50 animate-fadeIn">
                                <div class="px-4 py-2 border-b border-slate-100">
                                    <p class="text-[11px] text-slate-400 font-medium">Logged in as</p>
                                    <p class="text-xs font-bold text-slate-800 truncate"><?php echo Session::get('name'); ?></p>
                                </div>
                                
                                <a href="profile.php" class="flex items-center gap-2 px-4 py-2 text-xs text-slate-600 hover:bg-slate-50 hover:text-indigo-600 transition">
                                    <i class="fa-regular fa-user w-4 text-slate-400"></i> Profile
                                </a>
                                
                                <a href="my_subscriptions.php" class="flex items-center gap-2 px-4 py-2 text-xs text-slate-600 hover:bg-slate-50 hover:text-indigo-600 transition">
                                    <i class="fa-solid fa-receipt w-4 text-slate-400"></i> Subscriptions
                                </a>

                                <div class="border-t border-slate-100 my-1"></div>

                                <a href="?action=logout" class="flex items-center gap-2 px-4 py-2 text-xs font-semibold text-rose-600 hover:bg-rose-50 transition">
                                    <i class="fa-solid fa-right-from-bracket w-4"></i> Logout
                                </a>
                            </div>
                        </div>

                    <?php } else { ?>
                        <a href="register.php" class="hidden sm:inline-flex px-3 py-2 text-xs font-semibold text-slate-600 hover:text-indigo-600 transition">Register</a>
                        <a href="register.php?mode=login" class="hidden sm:inline-flex px-4 py-2 text-xs font-bold text-white bg-indigo-600 hover:bg-indigo-700 rounded-xl transition">Login</a>
                    <?php } ?>

                    <!-- Mobile Menu Button -->
                    <button id="mobileMenuBtn" class="md:hidden p-2 text-slate-600 hover:text-indigo-600 focus:outline-none">
                        <i class="fa-solid fa-bars text-xl"></i>
                    </button>
                </div>

            </div>
        </div>

        <!-- Mobile Drawer Navigation -->
        <div id="mobileMenu" class="hidden md:hidden border-t border-slate-200 bg-white px-4 pt-3 pb-4 space-y-2">
            <a href="circulars.php" class="block px-3 py-2 text-xs font-semibold text-slate-700 hover:bg-slate-50 rounded-lg">
                <i class="fa-solid fa-briefcase text-indigo-500 mr-2"></i> সরকারি সার্কুলার
            </a>
            <?php if (Session::get("login") == true) { ?>
                <a href="exam.php" class="block px-3 py-2 text-xs font-semibold text-slate-700 hover:bg-slate-50 rounded-lg">
                    <i class="fa-solid fa-file-pen text-slate-400 mr-2"></i> পরীক্ষা দিন
                </a>
                <a href="exam_history.php" class="block px-3 py-2 text-xs font-semibold text-slate-700 hover:bg-slate-50 rounded-lg">
                    <i class="fa-solid fa-clock-rotate-left text-slate-400 mr-2"></i> রেকর্ডস
                </a>
                <a href="leaderboard.php" class="block px-3 py-2 text-xs font-semibold text-slate-700 hover:bg-slate-50 rounded-lg">
                    <i class="fa-solid fa-trophy text-amber-500 mr-2"></i> লিডারবোর্ড
                </a>

                <!-- Mobile Menu Notifications -->
                <div class="pt-2 border-t border-slate-100">
                    <div class="px-3 py-1.5 flex items-center justify-between">
                        <span class="text-xs font-bold text-slate-700 flex items-center gap-1.5">
                            <i class="fa-solid fa-bell text-indigo-600"></i> নোটিফিকেশন
                        </span>
                        <span id="mobileNotifCountText" class="text-[11px] font-semibold <?php echo ($unreadCount > 0) ? 'text-rose-600' : 'text-slate-400'; ?>">
                            <?php echo ($unreadCount > 0) ? (int)$unreadCount . 'টি নতুন' : '০টি নতুন'; ?>
                        </span>
                    </div>
                    <div id="mobileNotifListBody" class="max-h-56 overflow-y-auto divide-y divide-slate-100 rounded-xl border border-slate-100 bg-slate-50/50">
                        <?php if (!empty($notifications)) { ?>
                            <?php foreach ($notifications as $n) { ?>
                                <a href="<?php echo htmlspecialchars($n['url'], ENT_QUOTES, 'UTF-8'); ?>"
                                   data-notif-key="<?php echo htmlspecialchars($n['key'], ENT_QUOTES, 'UTF-8'); ?>"
                                   class="notif-item-link flex items-start gap-2.5 px-3 py-2.5 hover:bg-indigo-50/50 transition">
                                    <div class="flex-1 min-w-0">
                                        <div class="flex items-center justify-between gap-2">
                                            <span class="text-[10px] font-bold uppercase tracking-wide text-indigo-600">
                                                <?php echo htmlspecialchars($n['time_label'], ENT_QUOTES, 'UTF-8'); ?>
                                            </span>
                                            <span class="new-blink-badge px-1.5 py-0.5 rounded bg-rose-600 text-white text-[9px] font-bold shrink-0">
                                                new
                                            </span>
                                        </div>
                                        <p class="text-xs font-bold text-slate-800 truncate mt-0.5">
                                            <?php echo htmlspecialchars($n['title'], ENT_QUOTES, 'UTF-8'); ?>
                                        </p>
                                        <p class="text-[11px] text-slate-500 truncate">
                                            <?php echo htmlspecialchars($n['subtitle'], ENT_QUOTES, 'UTF-8'); ?>
                                        </p>
                                    </div>
                                </a>
                            <?php } ?>
                        <?php } else { ?>
                            <div id="mobileNotifEmptyMsg" class="px-3 py-4 text-center text-xs text-slate-400">
                                কোনো নতুন নোটিফিকেশন নেই।
                            </div>
                        <?php } ?>
                    </div>
                </div>

                <div class="flex items-center gap-2 pt-2 border-t border-slate-100">
                    <button type="button" class="theme-toggle w-9 h-9" data-theme-toggle aria-label="Switch theme" title="Switch theme">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24" data-theme-icon>
                            <path d="M20.5 14.2A8.5 8.5 0 0 1 9.8 3.5 8.5 8.5 0 1 0 20.5 14.2Z"></path>
                        </svg>
                    </button>
                    <a href="subscription.php" class="flex-1 py-2.5 text-center text-xs font-bold text-white bg-indigo-600 hover:bg-indigo-700 rounded-xl transition">
                        <i class="fa-solid fa-gem text-amber-300 mr-1"></i> Plan কিনুন
                    </a>
                    <a href="?action=logout" class="px-3.5 py-2.5 text-xs font-semibold text-rose-600 bg-rose-50 rounded-xl">
                        Logout
                    </a>
                </div>
            <?php } else { ?>
                <div class="flex items-center gap-2 pt-2 border-t border-slate-100">
                    <button type="button" class="theme-toggle w-9 h-9" data-theme-toggle aria-label="Switch theme" title="Switch theme">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24" data-theme-icon>
                            <path d="M20.5 14.2A8.5 8.5 0 0 1 9.8 3.5 8.5 8.5 0 1 0 20.5 14.2Z"></path>
                        </svg>
                    </button>
                    <a href="register.php" class="flex-1 py-2.5 text-center text-xs font-bold text-indigo-600 bg-indigo-50 rounded-full transition">Register</a>
                   <a href="register.php?mode=login" class="flex-1 py-2.5 text-center text-xs font-bold text-white bg-indigo-600 hover:bg-indigo-700 rounded-full transition">Login</a>
                </div>
            <?php } ?>
        </div>
    </header>

    <script>
        // index.php-এর মতো Persistent Theme (oes-theme) Logic
        (function () {
            const THEME_KEY = 'oes-theme';
            const sunPath = '<circle cx="12" cy="12" r="4"/><path d="M12 2v2m0 16v2M4.93 4.93l1.42 1.42m11.3 11.3 1.42 1.42M2 12h2m16 0h2M4.93 19.07l1.42-1.42m11.3-11.3 1.42-1.42"/>';
            const moonPath = '<path d="M20.5 14.2A8.5 8.5 0 0 1 9.8 3.5 8.5 8.5 0 1 0 20.5 14.2Z"/>';

            function applyTheme(theme, persist) {
                const next = theme === 'dark' ? 'dark' : 'light';
                document.documentElement.dataset.theme = next;
                document.querySelectorAll('[data-theme-toggle]').forEach(function (button) {
                    const isDark = next === 'dark';
                    const label = isDark ? 'Switch to light mode' : 'Switch to dark mode';
                    const iconNode = button.querySelector('[data-theme-icon]');
                    if (iconNode) {
                        iconNode.innerHTML = isDark ? sunPath : moonPath;
                    }
                    button.setAttribute('aria-label', label);
                    button.setAttribute('title', label);
                    button.setAttribute('aria-pressed', String(isDark));
                });
                if (persist) {
                    try {
                        localStorage.setItem(THEME_KEY, next);
                    } catch (e) {}
                }
            }

            applyTheme(document.documentElement.dataset.theme || 'light', false);

            document.querySelectorAll('[data-theme-toggle]').forEach(function (button) {
                button.addEventListener('click', function () {
                    const next = document.documentElement.dataset.theme === 'dark' ? 'light' : 'dark';
                    applyTheme(next, true);
                });
            });
        })();

        const notifMenuBtn   = document.getElementById('notifMenuBtn');
        const notifDropdown  = document.getElementById('notifDropdown');
        const notifBadge     = document.getElementById('notifBadge');
        const notifCountText = document.getElementById('notifCountText');
        const notifListBody  = document.getElementById('notifListBody');

        const mobileNotifCountText = document.getElementById('mobileNotifCountText');
        const mobileNotifListBody  = document.getElementById('mobileNotifListBody');

        function updateBadgeCount(newCount) {
            const count = Math.max(0, parseInt(newCount, 10) || 0);
            if (notifBadge) {
                notifBadge.textContent = count;
                if (count > 0) {
                    notifBadge.classList.remove('hidden');
                    notifBadge.classList.add('flex');
                } else {
                    notifBadge.classList.add('hidden');
                    notifBadge.classList.remove('flex');
                }
            }
            const label = count > 0 ? (count + 'টি নতুন') : '০টি নতুন';
            if (notifCountText) {
                notifCountText.textContent = label;
            }
            if (mobileNotifCountText) {
                mobileNotifCountText.textContent = label;
            }
            if (count === 0 && notifListBody && !document.getElementById('notifEmptyMsg')) {
                notifListBody.innerHTML = '<div id="notifEmptyMsg" class="px-4 py-8 text-center text-xs text-slate-400">কোনো নতুন নোটিফিকেশন নেই।</div>';
            }
            if (count === 0 && mobileNotifListBody && !document.getElementById('mobileNotifEmptyMsg')) {
                mobileNotifListBody.innerHTML = '<div id="mobileNotifEmptyMsg" class="px-3 py-4 text-center text-xs text-slate-400">কোনো নতুন নোটিফিকেশন নেই।</div>';
            }
        }

        if (notifMenuBtn && notifDropdown) {
            notifMenuBtn.addEventListener('click', (e) => {
                e.stopPropagation();
                if (userDropdown) userDropdown.classList.add('hidden');
                notifDropdown.classList.toggle('hidden');
            });

            document.addEventListener('click', (e) => {
                if (!notifMenuBtn.contains(e.target) && !notifDropdown.contains(e.target)) {
                    notifDropdown.classList.add('hidden');
                }
            });
        }

        document.querySelectorAll('.notif-item-link').forEach((link) => {
            link.addEventListener('click', (e) => {
                const targetUrl = link.getAttribute('href');
                const notifKey  = link.getAttribute('data-notif-key') || '';
                if (!targetUrl) return;

                e.preventDefault();

                const currentCount = notifBadge ? parseInt(notifBadge.textContent, 10) || 0 : 0;
                updateBadgeCount(Math.max(0, currentCount - 1));
                document.querySelectorAll('.notif-item-link[data-notif-key="' + notifKey.replace(/"/g, '') + '"]').forEach((el) => el.remove());

                const bodyData = new URLSearchParams();
                bodyData.append('notif_key', notifKey);

                if (navigator.sendBeacon) {
                    const blob = new Blob([bodyData.toString()], { type: 'application/x-www-form-urlencoded; charset=UTF-8' });
                    navigator.sendBeacon('inc/mark_notifications_read.php', blob);
                }

                fetch('inc/mark_notifications_read.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8' },
                    body: bodyData.toString(),
                    keepalive: true
                }).finally(() => {
                    window.location.href = targetUrl;
                });
            });
        });

        const userMenuBtn  = document.getElementById('userMenuBtn');
        const userDropdown = document.getElementById('userDropdown');

        if (userMenuBtn && userDropdown) {
            userMenuBtn.addEventListener('click', (e) => {
                e.stopPropagation();
                if (notifDropdown) notifDropdown.classList.add('hidden');
                userDropdown.classList.toggle('hidden');
            });

            document.addEventListener('click', (e) => {
                if (!userMenuBtn.contains(e.target) && !userDropdown.contains(e.target)) {
                    userDropdown.classList.add('hidden');
                }
            });
        }

        const mobileMenuBtn = document.getElementById('mobileMenuBtn');
        const mobileMenu    = document.getElementById('mobileMenu');

        if (mobileMenuBtn && mobileMenu) {
            mobileMenuBtn.addEventListener('click', () => {
                mobileMenu.classList.toggle('hidden');
            });
        }
    </script>

    <!-- Main Content Wrapper -->
    <main class="flex-grow w-full max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-6">