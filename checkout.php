<?php 
    $filepath = realpath(dirname(__FILE__));
    include_once ($filepath.'/inc/header.php');
    include_once ($filepath.'/../classes/Exam.php');

    // ইউজার সেশন চেক
    Session::checkSession();
    $userId = Session::get("userid") ? Session::get("userid") : Session::get("userId");

    $exm = new Exam();
    $msg = "";

    // ১. পেমেন্ট সাবমিট প্রসেস করা
    if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['submit_payment'])) {
        $msg = $exm->createSubscriptionRequest($_POST, $userId);

        if (stripos((string)$msg, 'success') !== false || mb_strpos((string)$msg, 'সফল', 0, 'UTF-8') !== false) {
            include_once ($filepath . '/../lib/Database.php');
            $tmpDb = new Database();
            $nLink = $tmpDb->link;

            if ($nLink instanceof mysqli) {
                $nLink->set_charset("utf8mb4");
                $nLink->query("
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

                $subMethod = trim((string)($_POST['payment_method'] ?? ''));
                $subTrx    = trim((string)($_POST['trx_id'] ?? ''));
                $subAmt    = (int)($_POST['amount'] ?? 0);
                $subPlan   = trim((string)($_POST['duration'] ?? ''));

                $subTitle = mysqli_real_escape_string($nLink, 'নতুন সাবস্ক্রিপশন');
                $subMsg   = mysqli_real_escape_string($nLink, "ইউজার #{$userId} ({$subPlan}) — ৳{$subAmt} ({$subMethod}, TrxID: {$subTrx}) সাবস্ক্রিপশন রিকোয়েস্ট পাঠিয়েছেন।");
                $subUrl   = mysqli_real_escape_string($nLink, 'subscriptions.php');
                $nLink->query("INSERT INTO `admin_notifications` (`type`, `title`, `message`, `target_url`, `is_read`) VALUES ('subscription', '{$subTitle}', '{$subMsg}', '{$subUrl}', 0)");
            }
        }
    }

    // ২. GET Parameter থেকে ডাটা গ্রহণ করা
    $categoryId = isset($_GET['category_id']) ? (int)$_GET['category_id'] : 1;
    $rawPlan    = isset($_GET['plan']) ? trim($_GET['plan']) : '6_months';
    $amount     = isset($_GET['amount']) ? (int)$_GET['amount'] : 900;

    // ৩. ক্যাটাগরির নাম ফেচ করা (getCategoryById মেথড না থাকলেও safe fallback কাজ করবে)
    $categoryName = "Selected Exam";
    if (method_exists($exm, 'getCategoryById')) {
        $getCat = $exm->getCategoryById($categoryId);
        if ($getCat && $catRow = $getCat->fetch_assoc()) {
            $categoryName = $catRow['category_name'];
        }
    } else {
        $getCats = $exm->getCategories();
        if ($getCats) {
            while ($catRow = $getCats->fetch_assoc()) {
                if ($catRow['id'] == $categoryId) {
                    $categoryName = $catRow['category_name'];
                    break;
                }
            }
        }
    }

    // ৪. মেয়াদের নাম সুন্দরভাবে দেখানোর জন্য ম্যাপিং
    $planMap = [
        '3_months' => '৩ মাস (90 Days)',
        '6_months' => '৬ মাস (180 Days)',
        '1_year'   => '১ বছর (365 Days)',
        '30 Days'  => '৩০ দিন',
        '90 Days'  => '৯০ দিন',
        '365 Days' => '৩৬৫ দিন'
    ];

    $displayDuration = isset($planMap[$rawPlan]) ? $planMap[$rawPlan] : $rawPlan;
?>

<style>
    html[data-theme="dark"] .text-pink-600 {
        color: #f472b6 !important;
    }
    html[data-theme="dark"] .text-orange-600 {
        color: #fb923c !important;
    }
</style>

<div class="w-full max-w-lg mx-auto my-10 px-4">
    <div class="bg-white border border-slate-200 rounded-2xl shadow-sm p-6">
        <h2 class="text-xl font-bold text-slate-800 mb-1">সাবস্ক্রিপশন পেমেন্ট</h2>
        <p class="text-xs text-slate-500 mb-6">নিচের নম্বরে সেন্ড মানি করে ট্রানজেকশন আইডি দিন</p>

        <?php if(!empty($msg)) echo $msg; ?>

        <!-- Merchant/Personal Numbers -->
        <div class="bg-slate-50 rounded-xl p-4 mb-6 border border-slate-100 text-xs space-y-2">
            <div class="flex justify-between items-center">
                <span class="font-bold text-pink-600">bKash (Personal):</span>
                <span class="font-mono font-bold text-slate-700">01717644512</span>
            </div>
            <div class="flex justify-between items-center">
                <span class="font-bold text-orange-600">Nagad (Personal):</span>
                <span class="font-mono font-bold text-slate-700">01302650999</span>
            </div>
        </div>

        <form action="" method="POST" class="space-y-4 text-xs">
            
            <!-- Dynamic Exam Category -->
            <div>
                <label class="block font-bold text-slate-700 mb-1">পরীক্ষার ধরন / প্যাকেজ</label>
                <input type="text" value="<?php echo htmlspecialchars($categoryName); ?>" class="w-full p-2.5 border rounded-lg bg-slate-50 font-semibold" readonly>
                <input type="hidden" name="exam_type" value="<?php echo htmlspecialchars($categoryName); ?>">
                <input type="hidden" name="category_id" value="<?php echo $categoryId; ?>">
            </div>

            <div class="grid grid-cols-2 gap-14">
                <!-- Duration -->
                <div>
                    <label class="block font-bold text-slate-700 mb-1">মেয়াদ</label>
                    <input type="text" value="<?php echo htmlspecialchars($displayDuration); ?>" class="w-full p-2.5 border rounded-lg bg-slate-50 font-semibold" readonly>
                    <input type="hidden" name="duration" value="<?php echo htmlspecialchars($displayDuration); ?>">
                </div>
                <!-- Amount -->
                <div>
                    <label class="block font-bold text-slate-700 mb-1">পরিমাণ (BDT)</label>
                    <input type="number" name="amount" value="<?php echo $amount; ?>" style="padding:5px;" class="w-full p-2.5 border rounded-lg bg-slate-50 font-bold" readonly>
                </div>
            </div>

            <!-- Payment Method -->
            <div>
                <label class="block font-bold text-slate-700 mb-1">পেমেন্ট মেথড</label>
                <select name="payment_method" class="w-full p-1.5 border rounded-lg focus:ring-1 focus:ring-indigo-500" required>
                    <option value="bKash">bKash</option>
                    <option value="Nagad">Nagad</option>
                    <option value="Rocket">Rocket</option>
                </select>
            </div>

            <!-- Sender Number -->
            <div>
                <label class="block font-bold text-slate-700 mb-1">যে নম্বর থেকে পাঠিয়েছেন</label>
                <input type="text" name="sender_number" placeholder="017XXXXXXXX" class="w-full p-2.5 border rounded-lg" required>
            </div>

            <!-- Transaction ID -->
            <div>
                <label class="block font-bold text-slate-700 mb-1">Transaction ID (TrxID)</label>
                <input type="text" name="trx_id" placeholder="e.g. 9J87AKL0P" class="w-full p-2.5 border rounded-lg uppercase font-mono" required>
            </div>

            <button type="submit" name="submit_payment" class="w-full bg-indigo-600 hover:bg-indigo-700 text-white font-bold py-3 rounded-xl transition">
                পেমেন্ট নিশ্চিত করুন
            </button>
        </form>
    </div>
</div>

<?php include 'inc/footer.php'; ?>
