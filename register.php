<?php
ob_start();
$filepath = realpath(dirname(__FILE__));
include_once ($filepath . '/lib/Session.php');
Session::init();
include_once ($filepath . '/lib/Database.php');
$db = new Database();

if (Session::get("login") == true) {
    header("Location: exam.php");
    exit();
}

$whatsapp_no = "8801954819285";
$regMsg = '';
$loginMsg = '';

// Mode: 'register' or 'login'
$mode = 'register';
if (isset($_GET['mode']) && in_array($_GET['mode'], array('register', 'login'), true)) {
    $mode = $_GET['mode'];
}

// Handle Registration -> On success, automatically show Login screen
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['register_submit'])) {
    $mode     = 'register';
    $name     = trim($_POST['name'] ?? '');
    $username = trim($_POST['username'] ?? '');
    $mob_no   = trim($_POST['mob_no'] ?? '');
    $email    = trim($_POST['email'] ?? '');
    $password = trim($_POST['password'] ?? '');

    if ($name === '' || $username === '' || $mob_no === '' || $email === '' || $password === '') {
        $regMsg = "<div class='p-3 rounded-xl bg-rose-50 border border-rose-200 text-rose-700 text-xs font-bold'>সবগুলো তথ্য (Full Name, Username, Mobile No, Email ও Password) পূরণ করুন!</div>";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $regMsg = "<div class='p-3 rounded-xl bg-rose-50 border border-rose-200 text-rose-700 text-xs font-bold'>সঠিক ইমেইল ঠিকানা দিন!</div>";
    } else {
        $safeName     = mysqli_real_escape_string($db->link, $name);
        $safeUsername = mysqli_real_escape_string($db->link, $username);
        $safeMob      = mysqli_real_escape_string($db->link, $mob_no);
        $safeEmail    = mysqli_real_escape_string($db->link, $email);

        $chk = $db->select("SELECT userid FROM tbl_user WHERE email = '$safeEmail' OR username = '$safeUsername' LIMIT 1");
        if ($chk && $chk->num_rows > 0) {
            $regMsg = "<div class='p-3 rounded-xl bg-rose-50 border border-rose-200 text-rose-700 text-xs font-bold'>এই ইমেইল বা ইউজারনেম দিয়ে ইতিমধ্যে অ্যাকাউন্ট রয়েছে!</div>";
        } else {
            $colCheck  = $db->select("SHOW COLUMNS FROM tbl_user LIKE 'mob_no'");
            $hasMobCol = ($colCheck && $colCheck->num_rows > 0);
            $passHash  = md5($password);

            if ($hasMobCol) {
                $ins = $db->insert("INSERT INTO tbl_user (name, username, mob_no, email, password, status) VALUES ('$safeName', '$safeUsername', '$safeMob', '$safeEmail', '$passHash', 0)");
            } else {
                $ins = $db->insert("INSERT INTO tbl_user (name, username, email, password, status) VALUES ('$safeName', '$safeUsername', '$safeEmail', '$passHash', 0)");
            }

            if ($ins) {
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

                $nTitle = mysqli_real_escape_string($db->link, 'নতুন ইউজার সাইনআপ');
                $nMsg   = mysqli_real_escape_string($db->link, "{$name} ({$username} / {$email}) নতুন অ্যাকাউন্ট তৈরি করেছেন।");
                $nUrl   = mysqli_real_escape_string($db->link, 'users.php');
                $db->link->query("INSERT INTO `admin_notifications` (`type`, `title`, `message`, `target_url`, `is_read`) VALUES ('signup', '{$nTitle}', '{$nMsg}', '{$nUrl}', 0)");

                $mode = 'login';
                $loginMsg = "<div class='p-3 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-700 text-xs font-bold'>সাইনআপ সফল হয়েছে! এখন আপনার ইমেইল/ইউজারনেম ও পাসওয়ার্ড দিয়ে লগইন করুন।</div>";
            } else {
                $regMsg = "<div class='p-3 rounded-xl bg-rose-50 border border-rose-200 text-rose-700 text-xs font-bold'>রেজিস্ট্রেশন সম্পন্ন করা যায়নি। আবার চেষ্টা করুন।</div>";
            }
        }
    }
}

// Handle Login
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['login_submit'])) {
    $mode     = 'login';
    $loginId  = trim($_POST['login_id'] ?? '');
    $password = trim($_POST['password'] ?? '');

    if ($loginId === '' || $password === '') {
        $loginMsg = "<div class='p-3 rounded-xl bg-rose-50 border border-rose-200 text-rose-700 text-xs font-bold'>ইমেইল/ইউজারনেম এবং পাসওয়ার্ড দিন!</div>";
    } else {
        $safeId   = mysqli_real_escape_string($db->link, $loginId);
        $passHash = md5($password);
        $res = $db->select("SELECT * FROM tbl_user WHERE (email = '$safeId' OR username = '$safeId') AND password = '$passHash' LIMIT 1");
        if ($res && $res->num_rows > 0) {
            $u = $res->fetch_assoc();
            if ((string)$u['status'] !== '0') {
                $loginMsg = "<div class='p-3 rounded-xl bg-rose-50 border border-rose-200 text-rose-700 text-xs font-bold'>আপনার অ্যাকাউন্টটি নিষ্ক্রিয় করা হয়েছে।</div>";
            } else {
                Session::set("login", true);
                Session::set("userid", $u['userid']);
                Session::set("userId", $u['userid']);
                Session::set("username", $u['username']);
                Session::set("name", $u['name']);
                header("Location: exam.php");
                exit();
            }
        } else {
            $loginMsg = "<div class='p-3 rounded-xl bg-rose-50 border border-rose-200 text-rose-700 text-xs font-bold'>ভুল ইমেইল/ইউজারনেম বা পাসওয়ার্ড!</div>";
        }
    }
}
?>
<!doctype html>
<html lang="bn">
<head>
  <link rel="icon" type="image/png" href="img/jobsheba_icon.png">
  <meta charset="utf8mb4">
  <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
  <title><?php echo $mode === 'login' ? 'User Login' : 'User Registration'; ?> | JobSheba</title>
  <script src="https://cdn.tailwindcss.com"></script>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&family=Noto+Sans+Bengali:wght@400;500;600;700;800&display=swap" rel="stylesheet">
  <script>
    tailwind.config = {
      theme: {
        extend: {
          fontFamily: { sans: ['"Inter"', '"Noto Sans Bengali"', 'system-ui', 'sans-serif'] }
        }
      }
    };
  </script>
  <script>
    (function () {
      try {
        const saved = localStorage.getItem('oes-theme');
        const systemDark = window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches;
        document.documentElement.dataset.theme = saved || (systemDark ? 'dark' : 'light');
      } catch (e) {
        document.documentElement.dataset.theme = 'light';
      }
    })();
  </script>
  <style>
    :root {
      --page:#f4f7f8; --surface:#ffffff; --ink:#172b3a; --muted:#64748b; --line:#e2e8f0;
    }
    html[data-theme="dark"] {
      color-scheme:dark;
      --page:#0b1220; --surface:#111c2d; --ink:#e5edf5; --muted:#a5b4c5; --line:#29384b;
    }
    body {
      background: var(--page);
      color: var(--ink);
      font-family: Inter, "Noto Sans Bengali", system-ui, sans-serif;
      overflow-x: hidden;
    }
    .ic {fill:none;stroke:currentColor;stroke-width:2;stroke-linecap:round;stroke-linejoin:round;flex:none;}
    .dots {background-image:radial-gradient(#fff 1px,transparent 1px);background-size:16px 16px;}

    /* Header matching index.php */
    #header {background:rgba(255,255,255,.94);backdrop-filter:blur(18px);}
    html[data-theme="dark"] #header {background:rgba(12,22,36,.95)!important;border-color:#26364a!important;}
    .brand-name {font-size:32px;font-weight:800;letter-spacing:-1.2px;font-family:Arial,sans-serif;line-height:1;}
    .brand-name .job {color:#f59e0b;}
    .brand-name .sheba {color:#08a982;}
    .brand-tagline {font-size:9.5px;color:#044fc2;letter-spacing:1.1px;margin-top:4px;font-family:Arial,sans-serif;}
    html[data-theme="dark"] .brand-tagline {color:#93c5fd;}
    .bg-emerald-60 {background-color:#fbbf24;}
    .theme-toggle {width:40px;height:40px;display:inline-flex;align-items:center;justify-content:center;border:1px solid #dbe5e7;border-radius:999px;background:#f8fafc;color:#334155;}
    html[data-theme="dark"] .theme-toggle {background:#1b2a3d;border-color:#34465d;color:#fbbf24;}

    /* Single clean input box without inner box or autofill box artifacts */
    .single-box-input {
      width: 100%;
      background: transparent !important;
      border: 0 !important;
      outline: none !important;
      box-shadow: none !important;
      padding: 11px 14px 11px 0;
      font-size: 14px;
      line-height: 1.4;
      appearance: none;
      -webkit-appearance: none;
    }
    .single-box-input:-webkit-autofill,
    .single-box-input:-webkit-autofill:hover,
    .single-box-input:-webkit-autofill:focus {
      -webkit-box-shadow: 0 0 0 1000px #1e293b inset !important;
      -webkit-text-fill-color: #f8fafc !important;
      caret-color: #f8fafc;
    }
    html:not([data-theme="dark"]) .single-box-input:-webkit-autofill,
    html:not([data-theme="dark"]) .single-box-input:-webkit-autofill:hover,
    html:not([data-theme="dark"]) .single-box-input:-webkit-autofill:focus {
      -webkit-box-shadow: 0 0 0 1000px #f8fafc inset !important;
      -webkit-text-fill-color: #0f172a !important;
      caret-color: #0f172a;
    }
  </style>
</head>
<body>

<svg width="0" height="0" style="position:absolute" aria-hidden="true">
  <symbol id="i-user" viewBox="0 0 24 24"><circle cx="12" cy="8" r="4"/><path d="M4 21v-1a6 6 0 0 1 6-6h4a6 6 0 0 1 6 6v1"/></symbol>
  <symbol id="i-phone" viewBox="0 0 24 24"><path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6 19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72c.12.96.36 1.9.7 2.81a2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45c.91.34 1.85.58 2.81.7A2 2 0 0 1 22 16.92z"/></symbol>
  <symbol id="i-mail" viewBox="0 0 24 24"><rect x="2" y="4" width="20" height="16" rx="2"/><path d="m22 7-10 7L2 7"/></symbol>
  <symbol id="i-lock" viewBox="0 0 24 24"><rect x="3" y="11" width="18" height="11" rx="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></symbol>
  <symbol id="i-eye" viewBox="0 0 24 24"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></symbol>
  <symbol id="i-eye-off" viewBox="0 0 24 24"><path d="M17.94 17.94A10.94 10.94 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94"/><path d="M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19"/><path d="m1 1 22 22"/></symbol>
  <symbol id="i-info" viewBox="0 0 24 24"><circle cx="12" cy="12" r="10"/><path d="M12 16v-4"/><path d="M12 8h.01"/></symbol>
  <symbol id="i-laptop" viewBox="0 0 24 24"><path d="M20 16V7a2 2 0 0 0-2-2H6a2 2 0 0 0-2 2v9m16 0H4m16 0 1.3 2.5a1 1 0 0 1-.9 1.5H3.6a1 1 0 0 1-.9-1.5L4 16"/></symbol>
  <symbol id="i-sun" viewBox="0 0 24 24"><circle cx="12" cy="12" r="4"/><path d="M12 2v2m0 16v2M4.93 4.93l1.42 1.42m11.3 11.3 1.42 1.42M2 12h2m16 0h2M4.93 19.07l1.42-1.42m11.3-11.3 1.42-1.42"/></symbol>
  <symbol id="i-moon" viewBox="0 0 24 24"><path d="M20.5 14.2A8.5 8.5 0 0 1 9.8 3.5 8.5 8.5 0 1 0 20.5 14.2Z"/></symbol>
</svg>

<!-- Header matching index.php -->
<header id="header" class="bg-white/95 border-b border-slate-200 sticky top-0 z-50">
  <div class="max-w-7xl mx-auto px-4 py-3 flex items-center justify-between gap-3">
    <a href="index.php" class="flex items-center gap-3 min-w-0">
      <div class="bg-emerald-60 text-white p-2 rounded-2xl shadow-md flex-none">
        <img src="img/jobsheba_icon.png" style="width: 40px; height: 40px;" class="object-contain" alt="JobSheba">
      </div>
      <div class="min-w-0">
        <div class="brand-name"><span class="job">Job</span><span class="sheba">Sheba</span></div>
        <div class="brand-tagline">JOB PORTAL & CAREER PREPARATION</div>
      </div>
    </a>

    <div class="flex items-center gap-2">
      <button type="button" id="themeBtn" class="theme-toggle" aria-label="Switch theme" title="Switch theme">
        <svg class="ic w-4 h-4" id="themeIcon"><use href="#i-moon"/></svg>
      </button>
      <a href="index.php" class="px-4 py-2 rounded-full text-xs font-bold border border-slate-300 dark:border-slate-700 hover:bg-slate-100 dark:hover:bg-slate-800 transition">Home</a>
      <?php if ($mode === 'login'): ?>
        <a href="register.php?mode=register" class="px-4 py-2 rounded-full text-xs font-bold bg-emerald-600 hover:bg-emerald-700 text-white transition">Free Signup</a>
      <?php else: ?>
        <a href="register.php?mode=login" class="px-4 py-2 rounded-full text-xs font-bold bg-emerald-600 hover:bg-emerald-700 text-white transition">Login</a>
      <?php endif; ?>
    </div>
  </div>
</header>

<main class="max-w-4xl mx-auto my-10 px-4">
  <?php if ($mode === 'login'): ?>
    <!-- Login View styled like index.php User Login card -->
    <div class="w-full bg-white dark:bg-[#111c2d] rounded-2xl shadow-xl border border-slate-200/80 dark:border-slate-800 overflow-hidden grid md:grid-cols-2">
      <div class="hidden md:flex flex-col justify-center items-center bg-gradient-to-br from-slate-900 to-emerald-900 p-8 text-white relative">
        <div class="absolute inset-0 dots opacity-10"></div>
        <div class="relative z-10 text-center">
          <div class="w-24 h-24 bg-white/10 rounded-full flex items-center justify-center mx-auto mb-6 backdrop-blur-sm border border-white/20">
            <svg class="ic w-10 h-10 text-indigo-100"><use href="#i-laptop"/></svg>
          </div>
          <h2 class="text-2xl font-bold mb-2">Examination Portal</h2>
          <p class="text-indigo-200 text-sm max-w-xs leading-relaxed">Log in to access your dashboard, complete assessments, and review results.</p>
        </div>
      </div>

      <div class="p-6 sm:p-10 flex flex-col justify-center">
        <div class="mb-6">
          <h1 class="text-2xl font-bold text-slate-900 dark:text-white tracking-tight">User Login</h1>
          <p class="text-slate-500 dark:text-slate-400 text-sm mt-1">Please enter your credentials to continue</p>
        </div>

        <?php if ($loginMsg) echo "<div class='mb-4'>$loginMsg</div>"; ?>

        <form method="POST" action="register.php?mode=login" class="space-y-4">
          <div>
            <label for="login_id" class="block text-xs font-semibold text-slate-600 dark:text-slate-300 uppercase tracking-wider mb-1.5">Email or Username</label>
            <div class="flex items-center border border-slate-300 dark:border-slate-700 rounded-lg overflow-hidden focus-within:ring-2 focus-within:ring-emerald-500 focus-within:border-emerald-500 bg-slate-50 dark:bg-slate-800/80">
              <span class="px-3.5 text-slate-400"><svg class="ic w-4 h-4"><use href="#i-mail"/></svg></span>
              <input type="text" id="login_id" name="login_id" required placeholder="example@domain.com" class="single-box-input text-slate-800 dark:text-slate-100 placeholder-slate-400">
            </div>
          </div>

          <div>
            <div class="flex items-center justify-between mb-1.5">
              <label for="login_pass" class="block text-xs font-semibold text-slate-600 dark:text-slate-300 uppercase tracking-wider">Password</label>
              <div class="inline-flex items-center gap-1.5">
                <a href="index.php?login=1" class="text-xs font-bold text-amber-600 dark:text-amber-400 hover:underline">Forgot Password?</a>
                <button type="button" id="regForgotInfoBtn" title="পাসওয়ার্ড রিসেট তথ্য" aria-label="পাসওয়ার্ড রিসেট তথ্য" class="w-5 h-5 rounded-full bg-slate-100 dark:bg-slate-800 hover:bg-emerald-100 text-slate-600 dark:text-slate-300 inline-flex items-center justify-center transition">
                  <svg class="ic w-3.5 h-3.5"><use href="#i-info"/></svg>
                </button>
              </div>
            </div>
            <div id="regForgotInfo" class="hidden mb-2 p-2.5 rounded-lg bg-emerald-50 dark:bg-emerald-950/50 border border-emerald-200 dark:border-emerald-800 text-[11px] text-emerald-800 dark:text-emerald-200 leading-relaxed">
              <strong>Forgot Password নিয়ম:</strong> ইমেইলে পাঠানো ৬-সংখ্যার <strong>OTP</strong> ভেরিফাই করে নতুন পাসওয়ার্ড সেট করতে পারবেন।
            </div>
            <div class="flex items-center border border-slate-300 dark:border-slate-700 rounded-lg overflow-hidden focus-within:ring-2 focus-within:ring-emerald-500 focus-within:border-emerald-500 bg-slate-50 dark:bg-slate-800/80">
              <span class="px-3.5 text-slate-400"><svg class="ic w-4 h-4"><use href="#i-lock"/></svg></span>
              <input type="password" id="login_pass" name="password" required placeholder="••••••••" class="single-box-input pr-2 text-slate-800 dark:text-slate-100 placeholder-slate-400">
              <button type="button" data-toggle-pass="login_pass" aria-label="পাসওয়ার্ড দেখুন বা লুকান" title="পাসওয়ার্ড দেখুন বা লুকান" class="px-3 py-2 text-slate-400 hover:text-emerald-600 focus:outline-none cursor-pointer">
                <svg class="ic w-4 h-4"><use href="#i-eye"/></svg>
              </button>
            </div>
          </div>

          <div class="pt-2">
            <button type="submit" name="login_submit" class="w-full bg-emerald-600 hover:bg-emerald-700 text-white font-semibold py-2.5 rounded-lg transition shadow-md text-sm cursor-pointer">
              Login
            </button>
          </div>
        </form>

        <p class="text-center text-sm text-slate-500 dark:text-slate-400 mt-6">
          New User? <a href="register.php?mode=register" class="font-semibold text-indigo-600 dark:text-indigo-400 hover:underline">Signup Free</a>
        </p>
      </div>
    </div>

  <?php else: ?>
    <!-- Registration View with clean single input boxes & Mobile No -->
    <div class="w-full bg-white dark:bg-[#111c2d] rounded-2xl shadow-xl border border-slate-200/80 dark:border-slate-800 overflow-hidden grid md:grid-cols-5">
      <div class="md:col-span-2 bg-gradient-to-br from-slate-900 to-emerald-900 p-8 text-white flex flex-col justify-center items-center text-center relative">
        <div class="absolute inset-0 dots opacity-10"></div>
        <div class="relative z-10">
          <div class="w-20 h-20 rounded-full bg-white/10 border border-white/20 flex items-center justify-center mx-auto mb-4">
            <svg class="ic w-9 h-9 text-emerald-200"><use href="#i-user"/></svg>
          </div>
          <h2 class="text-xl font-bold mb-2">Create an Account</h2>
          <p class="text-xs text-emerald-100/90 leading-relaxed">
            ফ্রি অ্যাকাউন্ট তৈরি করে BCS, NTRCA, Primary, Bank ও Engineering মডেল টেস্ট দিন। রেজিস্ট্রেশন শেষ হলেই সরাসরি Login স্ক্রিন পাবেন।
          </p>
        </div>
      </div>

      <div class="md:col-span-3 p-6 sm:p-8">
        <h1 class="text-2xl font-bold text-slate-900 dark:text-white tracking-tight">User Registration</h1>
        <p class="text-xs text-slate-500 dark:text-slate-400 mt-1 mb-5">Fill in your details to create a free account</p>

        <?php if ($regMsg) echo "<div class='mb-4'>$regMsg</div>"; ?>

        <form method="POST" action="register.php?mode=register" class="space-y-4">
          <div>
            <label for="reg_name" class="block text-xs font-semibold text-slate-600 dark:text-slate-300 uppercase tracking-wider mb-1.5">Full Name</label>
            <div class="flex items-center border border-slate-300 dark:border-slate-700 rounded-lg overflow-hidden focus-within:ring-2 focus-within:ring-emerald-500 focus-within:border-emerald-500 bg-slate-50 dark:bg-slate-800/80">
              <span class="px-3.5 text-slate-400"><svg class="ic w-4 h-4"><use href="#i-user"/></svg></span>
              <input type="text" id="reg_name" name="name" required placeholder="John Doe" class="single-box-input text-slate-800 dark:text-slate-100 placeholder-slate-400">
            </div>
          </div>

          <div>
            <label for="reg_username" class="block text-xs font-semibold text-slate-600 dark:text-slate-300 uppercase tracking-wider mb-1.5">Username</label>
            <div class="flex items-center border border-slate-300 dark:border-slate-700 rounded-lg overflow-hidden focus-within:ring-2 focus-within:ring-emerald-500 focus-within:border-emerald-500 bg-slate-50 dark:bg-slate-800/80">
              <span class="px-3.5 text-slate-400 text-sm font-bold">@</span>
              <input type="text" id="reg_username" name="username" required placeholder="johndoe" class="single-box-input text-slate-800 dark:text-slate-100 placeholder-slate-400">
            </div>
          </div>

          <div>
            <label for="reg_mob" class="block text-xs font-semibold text-slate-600 dark:text-slate-300 uppercase tracking-wider mb-1.5">Mobile Number</label>
            <div class="flex items-center border border-slate-300 dark:border-slate-700 rounded-lg overflow-hidden focus-within:ring-2 focus-within:ring-emerald-500 focus-within:border-emerald-500 bg-slate-50 dark:bg-slate-800/80">
              <span class="px-3.5 text-slate-400"><svg class="ic w-4 h-4"><use href="#i-phone"/></svg></span>
              <input type="tel" id="reg_mob" name="mob_no" required placeholder="01XXXXXXXXX" class="single-box-input text-slate-800 dark:text-slate-100 placeholder-slate-400">
            </div>
          </div>

          <div>
            <label for="reg_email" class="block text-xs font-semibold text-slate-600 dark:text-slate-300 uppercase tracking-wider mb-1.5">Email Address</label>
            <div class="flex items-center border border-slate-300 dark:border-slate-700 rounded-lg overflow-hidden focus-within:ring-2 focus-within:ring-emerald-500 focus-within:border-emerald-500 bg-slate-50 dark:bg-slate-800/80">
              <span class="px-3.5 text-slate-400"><svg class="ic w-4 h-4"><use href="#i-mail"/></svg></span>
              <input type="email" id="reg_email" name="email" required placeholder="example@domain.com" class="single-box-input text-slate-800 dark:text-slate-100 placeholder-slate-400">
            </div>
          </div>

          <div>
            <label for="reg_pass" class="block text-xs font-semibold text-slate-600 dark:text-slate-300 uppercase tracking-wider mb-1.5">Password</label>
            <div class="flex items-center border border-slate-300 dark:border-slate-700 rounded-lg overflow-hidden focus-within:ring-2 focus-within:ring-emerald-500 focus-within:border-emerald-500 bg-slate-50 dark:bg-slate-800/80">
              <span class="px-3.5 text-slate-400"><svg class="ic w-4 h-4"><use href="#i-lock"/></svg></span>
              <input type="password" id="reg_pass" name="password" required placeholder="••••••••" class="single-box-input pr-2 text-slate-800 dark:text-slate-100 placeholder-slate-400">
              <button type="button" data-toggle-pass="reg_pass" aria-label="পাসওয়ার্ড দেখুন বা লুকান" title="পাসওয়ার্ড দেখুন বা লুকান" class="px-3 py-2 text-slate-400 hover:text-emerald-600 focus:outline-none cursor-pointer">
                <svg class="ic w-4 h-4"><use href="#i-eye"/></svg>
              </button>
            </div>
          </div>

          <button type="submit" name="register_submit" class="w-full py-2.5 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white font-semibold text-sm transition shadow-md cursor-pointer">
            Sign Up
          </button>
        </form>

        <p class="text-center text-sm text-slate-500 dark:text-slate-400 mt-5">
          Already Registered? <a href="register.php?mode=login" class="font-semibold text-indigo-600 dark:text-indigo-400 hover:underline">Login Here</a>
        </p>
      </div>
    </div>
  <?php endif; ?>
</main>

<!-- Footer matching index.php -->
<footer class="bg-slate-900 text-slate-300 mt-12">
  <div class="max-w-7xl mx-auto px-4 py-8 flex flex-col sm:flex-row justify-between items-center gap-3 text-xs text-slate-400">
    <p>&copy; 2026 Online Exam System. All rights reserved.</p>
    <p><a href="https://vfctechbd.com" target="_blank" class="hover:text-white transition">Developed by VFC Technologies</a></p>
  </div>
</footer>

<script>
const THEME_KEY = 'oes-theme';
function applyTheme(t) {
  const next = t === 'dark' ? 'dark' : 'light';
  document.documentElement.dataset.theme = next;
  const iconEl = document.getElementById('themeIcon');
  if (iconEl) iconEl.innerHTML = `<use href="#i-${next === 'dark' ? 'sun' : 'moon'}"></use>`;
  try { localStorage.setItem(THEME_KEY, next); } catch (e) {}
}
applyTheme(document.documentElement.dataset.theme || 'light');
const themeBtn = document.getElementById('themeBtn');
if (themeBtn) {
  themeBtn.addEventListener('click', () => {
    applyTheme(document.documentElement.dataset.theme === 'dark' ? 'light' : 'dark');
  });
}
const regInfoBtn = document.getElementById('regForgotInfoBtn');
if (regInfoBtn) {
  regInfoBtn.addEventListener('click', () => {
    document.getElementById('regForgotInfo').classList.toggle('hidden');
  });
}
document.addEventListener('click', e => {
  const btn = e.target.closest('[data-toggle-pass]');
  if (!btn) return;
  const input = document.getElementById(btn.getAttribute('data-toggle-pass'));
  if (!input) return;
  const show = input.type === 'password';
  input.type = show ? 'text' : 'password';
  const useEl = btn.querySelector('use');
  if (useEl) useEl.setAttribute('href', show ? '#i-eye-off' : '#i-eye');
  btn.setAttribute('aria-pressed', String(show));
});
</script>
</body>
</html>
