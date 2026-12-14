<?php include 'inc/header.php'; ?>
<?php
    Session::checkSession();

    // বর্তমান ইউজারের আইডি বের করা
    $currentUserId = (int)(Session::get("userid") ?? Session::get("userId") ?? Session::get("user_id") ?? Session::get("id") ?? $_SESSION['userid'] ?? $_SESSION['userId'] ?? $_SESSION['user_id'] ?? 0);

    // ইউজারের অ্যাক্টিভ সাবস্ক্রিপশন ক্যাটাগরিগুলো সংগ্রহ করা
    $subscribedCats = [];
    if ($currentUserId > 0 && isset($db) && $db && $db->link) {
        $safeUid = mysqli_real_escape_string($db->link, (string)$currentUserId);
        $subCatQuery = "SELECT DISTINCT s.category_id, c.category_name 
                        FROM tbl_subscription s 
                        INNER JOIN tbl_category c ON s.category_id = c.id 
                        WHERE s.user_id = '$safeUid' 
                        AND LOWER(TRIM(s.status)) = 'approved' 
                        AND (s.expire_date IS NULL OR s.expire_date = '' OR s.expire_date = '0000-00-00 00:00:00' OR s.expire_date >= NOW()) 
                        ORDER BY c.category_name ASC, s.id DESC";
        $subCatRes = $db->select($subCatQuery);
        if ($subCatRes && $subCatRes->num_rows > 0) {
            while ($scRow = $subCatRes->fetch_assoc()) {
                $scId = (int)($scRow['category_id'] ?? 0);
                if ($scId > 0) {
                    $subscribedCats[$scId] = [
                        'id'   => $scId,
                        'name' => $scRow['category_name'] ?? ('Category #' . $scId)
                    ];
                }
            }
        }
    }

    // URL থেকে cat_id ও sub_id পাওয়া
    $selected_cat_id = isset($_GET['cat_id']) ? (int)$_GET['cat_id'] : 0;
    $selected_sub_id = isset($_GET['sub_id']) ? (int)$_GET['sub_id'] : 0;

    // URL-এ cat_id না থাকলে ইউজারের প্রথম সাবস্ক্রিপশন ক্যাটাগরি ডিফল্ট হিসেবে ধরা
    if ($selected_cat_id <= 0 && !empty($subscribedCats)) {
        $firstSubCat = reset($subscribedCats);
        $selected_cat_id = (int)$firstSubCat['id'];
    }

    // সিলেক্ট করা cat_id সাবস্ক্রিপশন লিস্টে না থাকলে ডাটাবেজ থেকে নাম এনে অপশনে দেখানো
    if ($selected_cat_id > 0 && !isset($subscribedCats[$selected_cat_id]) && isset($db) && $db && $db->link) {
        $safeCatId = (int)$selected_cat_id;
        $catLookup = $db->select("SELECT id, category_name FROM tbl_category WHERE id = '$safeCatId' LIMIT 1");
        if ($catLookup && $catLookup->num_rows > 0) {
            $cInfo = $catLookup->fetch_assoc();
            $subscribedCats[$selected_cat_id] = [
                'id'   => $selected_cat_id,
                'name' => $cInfo['category_name'] ?? ('Category #' . $selected_cat_id)
            ];
        }
    }

    // POST রেসপন্স প্রসেসিং
    if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['start_exam'])) {
        $category_id   = (int)$_POST['category_id'];
        $subject_id    = (int)($_POST['subject_id'] ?? 0);
        $num_questions = (int)$_POST['num_questions'];
        $time_limit    = (int)$_POST['time_limit']; // মিনিটে

        // Exam Class এর মাধ্যমে র‍্যান্ডম প্রশ্নগুলো সেশনে সেভ করা
        if (method_exists($exm, 'setupCustomExam')) {
            $exm->setupCustomExam($category_id, $num_questions, $time_limit, $subject_id);
        }

        header("Location: test.php?q=1");
        exit();
    }
?>

<style>
    html[data-theme="dark"] select:disabled {
        background-color: #111c2d !important;
        color: #9aabbd !important;
        border-color: #29384b !important;
    }
</style>

<div class="max-w-3xl mx-auto my-10 px-4">
    <div class="bg-white rounded-2xl border border-slate-200 shadow-md p-6 md:p-8">

        <!-- Header Section -->
        <div class="text-center border-b border-slate-100 pb-6 mb-6">
            <h1 class="text-2xl md:text-3xl font-black text-slate-800 tracking-tight flex items-center justify-center gap-2">
                <i class="fa-solid fa-sliders text-indigo-600"></i>
                <span>Customize Your Exam</span>
            </h1>
            <p class="text-slate-500 text-xs md:text-sm mt-1">আপনার পছন্দ অনুযায়ী বিষয়, ক্যাটাগরি, প্রশ্নের সংখ্যা ও সময় নির্ধারণ করুন</p>
        </div>

        <form action="" method="POST" class="space-y-6">

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <!-- Select Category (Always Fixed / Locked) -->
                <div>
                    <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-2">
                        <i class="fa-solid fa-folder text-indigo-500 mr-1"></i> সিলেক্ট ক্যাটাগরি
                    </label>

                    <input type="hidden" name="category_id" value="<?php echo (int)$selected_cat_id; ?>">

                    <select disabled style="background-color: #f1f5f9; cursor: not-allowed;" class="w-full bg-slate-50 border border-slate-300 text-slate-800 text-sm rounded-xl p-3 outline-none transition font-semibold">
                        <?php if (!empty($subscribedCats)): ?>
                            <?php foreach ($subscribedCats as $sc): ?>
                                <?php
                                    $catId      = (int)$sc['id'];
                                    $catName    = htmlspecialchars($sc['name'], ENT_QUOTES, 'UTF-8');
                                    $isSelected = ($selected_cat_id === $catId) ? 'selected' : '';
                                    echo "<option value='{$catId}' {$isSelected}>{$catName}</option>";
                                ?>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <option value="0" selected>কোনো সক্রিয় সাবস্ক্রিপশন ক্যাটাগরি নেই</option>
                        <?php endif; ?>
                    </select>
                </div>

                <!-- Select Subject -->
                <div>
                    <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-2">
                        <i class="fa-solid fa-book text-indigo-500 mr-1"></i> সিলেক্ট বিষয় (Subject)
                    </label>
                    <select name="subject_id" class="w-full bg-slate-50 border border-slate-300 text-slate-800 text-sm rounded-xl p-3 focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 outline-none transition font-semibold">
                        <option value="0" <?php echo ($selected_sub_id == 0) ? 'selected' : ''; ?>>সকল বিষয় (Random All)</option>
                        <?php 
                            if (method_exists($exm, 'getSubjectsWithQuestions')) {
                                $getSubs = $exm->getSubjectsWithQuestions($selected_cat_id);
                                if ($getSubs) {
                                    while ($sub = $getSubs->fetch_assoc()) {
                                        $subId   = $sub['id'] ?? $sub['subject_id'];
                                        $subName = $sub['subject_name'] ?? $sub['name'];
                                        $quesCnt = isset($sub['total_ques']) ? " (".$sub['total_ques']." টি প্রশ্ন)" : "";
                                        $isSelected = ($selected_sub_id == $subId) ? 'selected' : '';
                                        echo "<option value='".$subId."' ".$isSelected.">".$subName . $quesCnt . "</option>";
                                    }
                                }
                            }
                        ?>
                    </select>
                </div>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <!-- Select Number of Questions -->
                <div>
                    <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-2">
                        <i class="fa-solid fa-list-ol text-indigo-500 mr-1"></i> প্রশ্নের সংখ্যা
                    </label>
                    <select name="num_questions" class="w-full bg-slate-50 border border-slate-300 text-slate-800 text-sm rounded-xl p-3 focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 outline-none transition font-semibold">
                        <option value="5">৫টি প্রশ্ন</option>
                        <option value="10" selected>১০টি প্রশ্ন</option>
                        <option value="15">১৫টি প্রশ্ন</option>
                        <option value="20">২০টি প্রশ্ন</option>
                        <option value="25">২৫টি প্রশ্ন</option>
                    </select>
                </div>

                <!-- Select Time Limit -->
                <div>
                    <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-2">
                        <i class="fa-solid fa-clock text-indigo-500 mr-1"></i> সময়সীমা (মিনিট)
                    </label>
                    <select name="time_limit" class="w-full bg-slate-50 border border-slate-300 text-slate-800 text-sm rounded-xl p-3 focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 outline-none transition font-semibold">
                        <option value="5">৫ মিনিট</option>
                        <option value="10" selected>১০ মিনিট</option>
                        <option value="15">১৫ মিনিট</option>
                        <option value="20">২০ মিনিট</option>
                        <option value="30">৩০ মিনিট</option>
                    </select>
                </div>
            </div>

            <!-- Start Exam Button -->
            <button type="submit" name="start_exam" class="w-full bg-indigo-600 hover:bg-indigo-700 text-white font-bold py-3.5 px-6 rounded-xl transition shadow-lg shadow-indigo-600/30 flex items-center justify-center gap-2 text-sm">
                <i class="fa-solid fa-play"></i>
                <span>পরীক্ষা শুরু করুন</span>
            </button>
        </form>

    </div>
</div>

<?php include 'inc/footer.php'; ?>[cite: 12]