<?php 
    $filepath = realpath(dirname(__FILE__));
    include_once ($filepath.'/../lib/Session.php');
    Session::init();
    include_once ($filepath.'/../lib/Database.php');
    include_once ($filepath.'/../classes/Admin.php');

    $db = new Database();
    $ad = new Admin();

    if (isset($db->link) && $db->link instanceof mysqli) {
        $db->link->set_charset("utf8mb4");
    }

    // Load adminUser options directly from tbl_admin
    $adminUserOptions = array();
    if (isset($db->link) && $db->link instanceof mysqli) {
        $uRes = $db->link->query("SELECT `adminId`, `adminUser`, `name` FROM `tbl_admin` ORDER BY `adminId` ASC");
        if ($uRes && $uRes->num_rows > 0) {
            while ($uRow = $uRes->fetch_assoc()) {
                $uVal = trim((string)($uRow['adminUser'] ?? ''));
                if ($uVal !== '') {
                    $adminUserOptions[] = array(
                        'adminUser' => $uVal,
                        'name'      => trim((string)($uRow['name'] ?? ''))
                    );
                }
            }
        }
    }

    if (empty($adminUserOptions)) {
        $adminUserOptions = array(
            array('adminUser' => 'admin', 'name' => ''),
            array('adminUser' => 'co-admin', 'name' => '')
        );
    }

    if ($_SERVER['REQUEST_METHOD'] == 'POST') {
        $postedUser = isset($_POST['adminUser']) ? trim((string)$_POST['adminUser']) : 'admin';
        $lowerUser  = strtolower($postedUser);
        $resolvedRole = (strpos($lowerUser, 'co-admin') !== false || strpos($lowerUser, 'coadmin') !== false) ? 'co-admin' : 'admin';

        $_SESSION['pending_admin_role'] = $resolvedRole;

        $adminData = $ad->getAdminData($_POST);

        if (Session::get("adminLogin") == true || Session::get("login") == true || isset($_SESSION['adminId']) || isset($_SESSION['adminUser'])) {
            Session::set("adminRole", $resolvedRole);
            $_SESSION['adminRole'] = $resolvedRole;
            if (!isset($_SESSION['adminUser'])) {
                $_SESSION['adminUser'] = $postedUser;
            }
            unset($_SESSION['pending_admin_role']);
        }
    }

    $selectedAdminUser = isset($_POST['adminUser']) ? trim((string)$_POST['adminUser']) : (string)$adminUserOptions[0]['adminUser'];
?>
<!DOCTYPE html>
<html lang="bn">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Portal - Online Exam System</title>
    <!-- Tailwind CSS CDN -->
    <script src="https://cdn.tailwindcss.com"></script>
    <!-- FontAwesome Icons CDN -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <!-- Google Font (Inter & Hind Siliguri) -->
    <link href="https://fonts.googleapis.com/css2?family=Hind+Siliguri:wght@400;500;600;700&family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Hind Siliguri', 'Inter', sans-serif; }
    </style>
</head>
<body class="bg-slate-900 min-h-screen flex items-center justify-center p-4 relative overflow-hidden">

    <!-- Background Decorative Gradient Blurs -->
    <div class="absolute -top-32 -left-32 w-96 h-96 bg-indigo-600/30 rounded-full blur-3xl pointer-events-none"></div>
    <div class="absolute -bottom-32 -right-32 w-96 h-96 bg-blue-600/20 rounded-full blur-3xl pointer-events-none"></div>

    <div class="w-full max-w-md relative z-10">
        
        <!-- Brand Header -->
        <div class="text-center mb-8">
            <div class="inline-flex items-center justify-center w-16 h-16 bg-indigo-600/20 border border-indigo-500/30 rounded-2xl mb-4 shadow-xl backdrop-blur-md">
                <i class="fa-solid fa-shield-halved text-2xl text-indigo-400"></i>
            </div>
            <h1 class="text-2xl font-bold text-white tracking-wide">অ্যাডমিন কন্ট্রোল প্যানেল</h1>
            <p class="text-slate-400 text-xs mt-1">অনলাইন এক্সাম ম্যানেজমেন্ট সিস্টেম</p>
        </div>

        <!-- Login Card -->
        <div class="bg-slate-800/80 border border-slate-700/60 rounded-3xl p-8 shadow-2xl backdrop-blur-xl">
            
            <h2 class="text-lg font-semibold text-white mb-6 border-b border-slate-700/60 pb-3 flex items-center justify-between">
                <span>লগইন করুন</span>
                <span class="text-xs bg-indigo-500/10 text-indigo-400 px-2.5 py-1 rounded-full border border-indigo-500/20">Secure Portal</span>
            </h2>

            <!-- Error / Alert Message -->
            <?php if (isset($adminData)): ?>
                <div class="mb-5 p-3.5 bg-rose-500/10 border border-rose-500/30 text-rose-400 text-xs rounded-xl flex items-center gap-2">
                    <i class="fa-solid fa-circle-exclamation text-rose-400 text-sm"></i>
                    <span><?php echo $adminData; ?></span>
                </div>
            <?php endif; ?>

            <!-- Form Section -->
            <form action="" method="post" class="space-y-5">
                
                <!-- Username Dropdown loaded from tbl_admin.adminUser -->
                <div>
                    <label class="block text-xs font-medium text-slate-300 mb-2">ইউজারনেম</label>
                    <div class="relative">
                        <span class="absolute inset-y-0 left-0 flex items-center pl-4 text-slate-400">
                            <i class="fa-solid fa-user text-xs"></i>
                        </span>
                        <select name="adminUser" required 
                                class="w-full pl-11 pr-4 py-3 bg-slate-900/60 border border-slate-700 rounded-xl text-sm text-slate-100 focus:outline-none focus:border-indigo-500 focus:ring-1 focus:ring-indigo-500 transition-all">
                            <?php foreach ($adminUserOptions as $opt): ?>
                                <?php
                                    $uVal  = (string)$opt['adminUser'];
                                    $uName = (string)$opt['name'];
                                    $label = ($uName !== '' && $uName !== '0') ? ($uVal . ' (' . $uName . ')') : $uVal;
                                    $isSel = ($selectedAdminUser === $uVal);
                                ?>
                                <option value="<?php echo htmlspecialchars($uVal, ENT_QUOTES, 'UTF-8'); ?>" class="bg-slate-900 text-slate-100" <?php echo $isSel ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($label, ENT_QUOTES, 'UTF-8'); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>

                <!-- Password Input with Show/Hide Eye Button -->
                <div>
                    <label for="adminPassInput" class="block text-xs font-medium text-slate-300 mb-2">পাসওয়ার্ড</label>
                    <div class="relative">
                        <span class="absolute inset-y-0 left-0 flex items-center pl-4 text-slate-400">
                            <i class="fa-solid fa-lock text-xs"></i>
                        </span>
                        <input id="adminPassInput" type="password" name="adminPass" placeholder="••••••••" required 
                               class="w-full pl-11 pr-11 py-3 bg-slate-900/60 border border-slate-700 rounded-xl text-sm text-slate-100 placeholder-slate-500 focus:outline-none focus:border-indigo-500 focus:ring-1 focus:ring-indigo-500 transition-all">
                        <button type="button" id="toggleAdminPassBtn" aria-label="পাসওয়ার্ড দেখুন বা লুকান" title="পাসওয়ার্ড দেখুন বা লুকান" aria-pressed="false"
                                class="absolute inset-y-0 right-0 flex items-center pr-3.5 text-slate-400 hover:text-indigo-400 focus:outline-none cursor-pointer transition-colors">
                            <i id="toggleAdminPassIcon" class="fa-solid fa-eye text-sm"></i>
                        </button>
                    </div>
                </div>

                <!-- Submit Button -->
                <button type="submit" name="login" 
                        class="w-full mt-2 bg-indigo-600 hover:bg-indigo-500 text-white font-semibold py-3.5 px-4 rounded-xl shadow-lg shadow-indigo-600/30 hover:shadow-indigo-600/50 transition-all flex items-center justify-center space-x-2 text-sm">
                    <span>প্রবেশ করুন</span>
                    <i class="fa-solid fa-arrow-right text-xs"></i>
                </button>

            </form>

        </div>

        <!-- Footer Footer -->
        <div class="text-center mt-8">
            <p class="text-xs text-slate-500">© 2026 Online Exam System. All rights reserved.</p>
        </div>

    </div>

    <script>
        (function () {
            const toggleBtn = document.getElementById('toggleAdminPassBtn');
            const passInput = document.getElementById('adminPassInput');
            const passIcon  = document.getElementById('toggleAdminPassIcon');

            if (toggleBtn && passInput) {
                toggleBtn.addEventListener('click', function () {
                    const isHidden = passInput.type === 'password';
                    passInput.type = isHidden ? 'text' : 'password';
                    toggleBtn.setAttribute('aria-pressed', String(isHidden));
                    if (passIcon) {
                        passIcon.classList.toggle('fa-eye', !isHidden);
                        passIcon.classList.toggle('fa-eye-slash', isHidden);
                    }
                });
            }
        })();
    </script>

</body>
</html>