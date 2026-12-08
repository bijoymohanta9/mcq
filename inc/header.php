<?php
    ob_start();
    date_default_timezone_set('Asia/Dhaka');
    $filepath = realpath(dirname(__FILE__));
    include_once ($filepath.'/../lib/Session.php');
    Session::init();
    include_once ($filepath.'/../lib/Database.php');
    include_once ($filepath.'/../helpers/Format.php');
    
    spl_autoload_register(function($class){
        include_once "classes/".$class.".php";
    });
    
    $db = new Database();
    $fm = new Format();
    $usr = new User();
    $exm = new Exam();
    $pro = new Process();

    // Logout handling before HTML output
    if (isset($_GET['action']) && $_GET['action'] == 'logout') {
        Session::destroy();
        header("Location: index.php");
        exit();
    }

    // Active page helper
    $currentPage = basename($_SERVER['PHP_SELF']);

    // Header navbar user picture lookup & Notification data
    $navPicPath = '';
    $navInitial = strtoupper(substr(Session::get('name') ?? 'R', 0, 1));
    $hasApprovedSub = false;
    $hasAnySub = false;
    $notifications = [];
    $unreadCount = 0;

    if (Session::get("login") == true) {
        $navSessionUserId = (int)(Session::get("userId") ?? Session::get("user_id") ?? Session::get("id") ?? $_SESSION['userId'] ?? $_SESSION['user_id'] ?? 0);
        $navUserRow = false;
        if ($navSessionUserId > 0) {
            $navUserRow = $exm->getUserProfileById($navSessionUserId);
        } elseif (!empty(Session::get('email'))) {
            $safeNavEmail = mysqli_real_escape_string($db->link, Session::get('email'));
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
            // অন্তত একটি approved সাবস্ক্রিপশন আছে কি না (নতুন সার্কুলার ও ক্যাটাগরির জন্য)
            $subCheck = $db->select("SELECT id FROM tbl_subscription WHERE user_id = $navSessionUserId AND status = 'approved' LIMIT 1");
            if ($subCheck && $subCheck->num_rows > 0) {
                $hasApprovedSub = true;
            }

            // যেকোনো সাবস্ক্রিপশন রেকর্ড আছে কি না
            $anySubCheck = $db->select("SELECT id FROM tbl_subscription WHERE user_id = $navSessionUserId LIMIT 1");
            if ($anySubCheck && $anySubCheck->num_rows > 0) {
                $hasAnySub = true;
            }
        }

     
         if ($hasAnySub) {
            $lastSeenAt = '1970-01-01 00:00:00';
            $seenRes = $db->select("SELECT last_seen_at FROM tbl_notification_seen WHERE user_id = $navSessionUserId LIMIT 1");
            if ($seenRes && $seenRes->num_rows > 0) {
                $lastSeenAt = $seenRes->fetch_assoc()['last_seen_at'];
            }
            $safeLastSeen = mysqli_real_escape_string($db->link, $lastSeenAt);
            $nowStr = date('Y-m-d H:i:s');

            // ১. সাবস্ক্রিপশন স্ট্যাটাস পরিবর্তন (Approved / Rejected / Expired) — শুধু না দেখাগুলো
            $userSubRes = $db->select("SELECT * FROM tbl_subscription WHERE user_id = $navSessionUserId ORDER BY id DESC");
            if ($userSubRes && $userSubRes->num_rows > 0) {
                while ($sRow = $userSubRes->fetch_assoc()) {
                    $subId          = (int)$sRow['id'];
                    $subStatus      = strtolower(trim((string)($sRow['status'] ?? '')));
                    $examType       = !empty($sRow['exam_type']) ? $sRow['exam_type'] : 'Subscription';
                    $expireDate     = $sRow['expire_date'] ?? '';
                    $hasValidExpire = (!empty($expireDate) && $expireDate != '0000-00-00 00:00:00');
                    $isExpired      = ($subStatus === 'approved' && $hasValidExpire && ($nowStr > $expireDate));
                    $statusTimeStr  = !empty($sRow['updated_at']) ? $sRow['updated_at'] : $sRow['created_at'];

                    if ($subStatus === 'rejected') {
                        if ($statusTimeStr > $lastSeenAt) {
                            $unreadCount++;
                            $notifications[] = [
                                'type'       => 'sub_rejected',
                                'title'      => $examType . ' — সাবস্ক্রিপশন Rejected',
                                'subtitle'   => 'আপনার সাবস্ক্রিপশন আবেদনটি বাতিল করা হয়েছে। বিস্তারিত দেখুন।',
                                'time_label' => 'Rejected',
                                'sort_time'  => strtotime($statusTimeStr) ?: time(),
                                'url'        => 'my_subscriptions.php?highlight_sub=' . $subId
                            ];
                        }
                    } elseif ($isExpired) {
                        $expiredTimeStr = ($expireDate > $statusTimeStr) ? $expireDate : $statusTimeStr;
                        if ($expiredTimeStr > $lastSeenAt) {
                            $unreadCount++;
                            $notifications[] = [
                                'type'       => 'sub_expired',
                                'title'      => $examType . ' — মেয়াদ শেষ হয়েছে',
                                'subtitle'   => 'মেয়াদ শেষ: ' . date('d M, Y', strtotime($expireDate)) . '। রিনিউ করতে ক্লিক করুন।',
                                'time_label' => 'Expired',
                                'sort_time'  => strtotime($expiredTimeStr) ?: time(),
                                'url'        => 'my_subscriptions.php?highlight_sub=' . $subId
                            ];
                        }
                    } elseif ($subStatus === 'approved') {
                        if ($statusTimeStr > $lastSeenAt) {
                            $unreadCount++;
                            $notifications[] = [
                                'type'       => 'sub_approved',
                                'title'      => $examType . ' — সাবস্ক্রিপশন Approved',
                                'subtitle'   => 'আপনার সাবস্ক্রিপশন সক্রিয় হয়েছে। এখন পরীক্ষা দিতে পারবেন।',
                                'time_label' => 'Approved',
                                'sort_time'  => strtotime($statusTimeStr) ?: time(),
                                'url'        => 'my_subscriptions.php?highlight_sub=' . $subId
                            ];
                        }
                    }
                }
            }

            // ২. অন্তত একটি approved সাবস্ক্রিপশন থাকলে নতুন ও না দেখা সার্কুলার এবং ক্যাটাগরি
            if ($hasApprovedSub) {
                $cirRes = $db->select("SELECT id, title, organization, created_at FROM tbl_circular WHERE status = 1 AND created_at > '$safeLastSeen' ORDER BY created_at DESC, id DESC LIMIT 15");
                if ($cirRes && $cirRes->num_rows > 0) {
                    while ($row = $cirRes->fetch_assoc()) {
                        $unreadCount++;
                        $notifications[] = [
                            'type'       => 'circular',
                            'title'      => $row['title'],
                            'subtitle'   => !empty($row['organization']) ? $row['organization'] : 'নতুন সার্কুলার যুক্ত হয়েছে',
                            'time_label' => date('d M, Y', strtotime($row['created_at'])),
                            'sort_time'  => strtotime($row['created_at']),
                            'url'        => 'circulars.php'
                        ];
                    }
                }

                $catRes = $db->select("SELECT id, category_name, created_at FROM tbl_category WHERE created_at > '$safeLastSeen' ORDER BY created_at DESC, id DESC LIMIT 15");
                if ($catRes && $catRes->num_rows > 0) {
                    while ($cRow = $catRes->fetch_assoc()) {
                        $catId = (int)$cRow['id'];
                        $unreadCount++;
                        $notifications[] = [
                            'type'       => 'category',
                            'title'      => $cRow['category_name'],
                            'subtitle'   => 'নতুন ক্যাটাগরি যুক্ত হয়েছে',
                            'time_label' => 'নতুন ক্যাটাগরি',
                            'sort_time'  => strtotime($cRow['created_at']),
                            'url'        => 'subscription.php?highlight_cat=' . $catId
                        ];
                    }
                }
            }

            usort($notifications, function($a, $b) {
                return $b['sort_time'] <=> $a['sort_time'];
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
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Online Exam System</title>
    
    <!-- Tailwind CSS CDN -->
    <script src="https://cdn.tailwindcss.com"></script>
    <!-- Font Awesome Icons -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <!-- Google Font -->
    <link href="https://fonts.googleapis.com/css2?family=Hind+Siliguri:wght@400;500;600;700&display=swap" rel="stylesheet" />
    <link rel="stylesheet" href="css/main.css">
    
    <script src="js/jquery.js"></script>
    <script src="js/main.js"></script>
    <style>
        body { font-family: 'Hind Siliguri', sans-serif; }
        @keyframes blinkNew {
            0%, 100% { opacity: 1; transform: scale(1); }
            50% { opacity: 0.35; transform: scale(1.06); }
        }
        .new-blink-badge {
            animation: blinkNew 1.1s infinite;
        }
    </style>
</head>
<body class="bg-slate-50 min-h-screen flex flex-col justify-between text-slate-800">

    <!-- Main Navigation Header -->
    <header class="bg-white/95 backdrop-blur-md shadow-sm border-b border-slate-200/80 sticky top-0 z-50">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex justify-between items-center h-16">
                
                <!-- Logo / Brand -->
                <a href="index.php" class="flex items-center space-x-3 group">
                    <div class="bg-indigo-600 group-hover:bg-indigo-700 text-white p-2 rounded-xl shadow-md transition-all duration-200">
                        <i class="fa-solid fa-graduation-cap text-lg"></i>
                    </div>
                    <div>
                        <h1 class="text-base font-bold text-slate-900 tracking-tight leading-none group-hover:text-indigo-600 transition">ExamPrep</h1>
                        <span class="text-[10px] text-slate-500 font-medium tracking-wide uppercase">Job Assessment</span>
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
                    <?php } ?>
                </nav>

                <!-- Right Side Actions & User Menu -->
                <div class="flex items-center space-x-2 sm:space-x-3">
                    <?php if (Session::get("login") == true) { ?>
                        
                        <!-- Primary Action: Buy Subscription -->
                        <a href="subscription.php" class="px-3.5 py-2 text-xs font-bold text-white bg-indigo-600 hover:bg-indigo-700 active:scale-95 rounded-xl transition shadow-sm hover:shadow flex items-center gap-1.5">
                            <i class="fa-solid fa-gem text-amber-300"></i> Plan কিনুন
                        </a>

                        <?php if ($hasAnySub) { ?>
                        <!-- Notification Menu -->
                        <div class="relative" id="notifMenuWrapper">
                            <button type="button" id="notifMenuBtn" class="relative p-2.5 rounded-xl text-slate-600 hover:text-indigo-600 hover:bg-slate-100 border border-transparent hover:border-slate-200 transition focus:outline-none" title="নোটিফিকেশন">
                                <i class="fa-regular fa-bell text-base"></i>
                                <?php if ($unreadCount > 0) { ?>
                                    <span id="notifBadge" class="absolute -top-1 -right-1 min-w-[18px] h-[18px] px-1 rounded-full bg-rose-600 text-white text-[10px] font-bold flex items-center justify-center shadow">
                                        <?php echo (int)$unreadCount; ?>
                                    </span>
                                <?php } ?>
                            </button>

                            <!-- Notification Dropdown Box -->
                            <div id="notifDropdown" class="hidden absolute right-0 mt-2 w-80 sm:w-96 bg-white rounded-2xl shadow-xl border border-slate-100 overflow-hidden z-50">
                                <div class="px-4 py-3 border-b border-slate-100 flex items-center justify-between bg-slate-50/70">
                                    <span class="text-xs font-bold text-slate-800 flex items-center gap-1.5">
                                        <i class="fa-solid fa-bell text-indigo-600"></i> নোটিফিকেশন
                                    </span>
                                    <span id="notifCountText" class="text-[11px] font-semibold text-rose-600">
                                        <?php echo ($unreadCount > 0) ? (int)$unreadCount . 'টি নতুন' : '০টি নতুন'; ?>
                                    </span>
                                </div>

                                <div id="notifListBody" class="max-h-80 overflow-y-auto divide-y divide-slate-100">
                                    <?php if (!empty($notifications)) { ?>
                                        <?php foreach ($notifications as $n) { ?>
                                            <a href="<?php echo htmlspecialchars($n['url'], ENT_QUOTES, 'UTF-8'); ?>" class="flex items-start gap-3 px-4 py-3 hover:bg-indigo-50/50 transition <?php echo ($n['type'] === 'sub_rejected' || $n['type'] === 'sub_expired') ? 'bg-rose-50/40' : 'bg-indigo-50/20'; ?>">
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
                                                <?php } elseif ($n['type'] == 'sub_expired') { ?>
                                                    <div class="w-8 h-8 rounded-lg bg-amber-100 text-amber-600 flex items-center justify-center shrink-0 mt-0.5">
                                                        <i class="fa-solid fa-hourglass-end text-xs"></i>
                                                    </div>
                                                <?php } else { ?>
                                                    <div class="w-8 h-8 rounded-lg bg-emerald-100 text-emerald-600 flex items-center justify-center shrink-0 mt-0.5">
                                                        <i class="fa-solid fa-circle-check text-xs"></i>
                                                    </div>
                                                <?php } ?>

                                                <div class="flex-1 min-w-0">
                                                    <div class="flex items-center justify-between gap-2">
                                                        <?php
                                                            $labelText = 'নতুন সার্কুলার';
                                                            $labelColor = 'text-indigo-600';
                                                            if ($n['type'] == 'category') {
                                                                $labelText = 'নতুন ক্যাটাগরি';
                                                                $labelColor = 'text-emerald-600';
                                                            } elseif ($n['type'] == 'sub_rejected') {
                                                                $labelText = 'সাবস্ক্রিপশন বাতিল';
                                                                $labelColor = 'text-rose-600';
                                                            } elseif ($n['type'] == 'sub_expired') {
                                                                $labelText = 'সাবস্ক্রিপশন মেয়াদ শেষ';
                                                                $labelColor = 'text-amber-600';
                                                            } elseif ($n['type'] == 'sub_approved') {
                                                                $labelText = 'সাবস্ক্রিপশন অনুমোদিত';
                                                                $labelColor = 'text-emerald-600';
                                                            }
                                                        ?>
                                                        <span class="text-[10px] font-bold uppercase tracking-wide <?php echo $labelColor; ?>">
                                                            <?php echo $labelText; ?>
                                                        </span>
                                                        <span class="text-[10px] text-slate-400 shrink-0">
                                                            <?php echo htmlspecialchars($n['time_label'], ENT_QUOTES, 'UTF-8'); ?>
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
                                        <div class="px-4 py-8 text-center text-xs text-slate-400">
                                            কোনো নতুন নোটিফিকেশন নেই।
                                        </div>
                                    <?php } ?>
                                </div>
                            </div>
                        </div>
                        <?php } ?>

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

                            <!-- Dropdown Box -->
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
                        <a href="register.php" class="px-3 py-2 text-xs font-semibold text-slate-600 hover:text-indigo-600 transition">Register</a>
                        <a href="index.php" class="px-4 py-2 text-xs font-bold text-white bg-indigo-600 hover:bg-indigo-700 rounded-xl transition">Login</a>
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
            <?php } ?>
        </div>
    </header>

    <script>
        // Notification Dropdown Toggle & Mark as Read
        const notifMenuBtn = document.getElementById('notifMenuBtn');
        const notifDropdown = document.getElementById('notifDropdown');
        const notifBadge = document.getElementById('notifBadge');
        const notifCountText = document.getElementById('notifCountText');

        if (notifMenuBtn && notifDropdown) {
            notifMenuBtn.addEventListener('click', (e) => {
                e.stopPropagation();
                if (userDropdown) userDropdown.classList.add('hidden');
                const willOpen = notifDropdown.classList.contains('hidden');
                notifDropdown.classList.toggle('hidden');

                if (willOpen) {
                    if (notifBadge) notifBadge.remove();
                    if (notifCountText) notifCountText.textContent = '০টি নতুন';
                    fetch('inc/mark_notifications_read.php', { method: 'POST' }).catch(() => {});
                }
            });

            document.addEventListener('click', (e) => {
                if (!notifMenuBtn.contains(e.target) && !notifDropdown.contains(e.target)) {
                    notifDropdown.classList.add('hidden');
                }
            });
        }

        // User Profile Dropdown Toggle
        const userMenuBtn = document.getElementById('userMenuBtn');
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

        // Mobile Menu Toggle
        const mobileMenuBtn = document.getElementById('mobileMenuBtn');
        const mobileMenu = document.getElementById('mobileMenu');

        if (mobileMenuBtn && mobileMenu) {
            mobileMenuBtn.addEventListener('click', () => {
                mobileMenu.classList.toggle('hidden');
            });
        }
    </script>

    <!-- Main Content Wrapper -->
    <main class="flex-grow w-full max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-6">
