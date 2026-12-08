<?php 
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }

    // Class file include
    include_once '../classes/Exam.php';
    $exm = new Exam();

    // ১. AJAX এর মাধ্যমে সিঙ্গেল প্রশ্ন যুক্ত করার হ্যান্ডলার (No Page Reload)
    if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['ajax_single_add'])) {
        header('Content-Type: application/json');

        $cat_id = isset($_POST['category_id']) ? (int)$_POST['category_id'] : 0;
        $sub_id = isset($_POST['subject_id']) ? (int)$_POST['subject_id'] : 0;

        if ($cat_id > 0) $_SESSION['locked_category_id'] = $cat_id;
        if ($sub_id > 0) $_SESSION['locked_subject_id']  = $sub_id;

        $addQue = $exm->addQuestions($_POST);
        $isSuccess = (strpos($addQue, 'সফলভাবে') !== false);

        $total = $exm->getTotalRows();
        $next  = $total ? ($total + 1) : 1;

        echo json_encode([
            'status'      => $isSuccess ? 'success' : 'error',
            'message'     => $addQue,
            'nextQuesNo'  => $next,
            'category_id' => $_SESSION['locked_category_id'] ?? 0,
            'subject_id'  => $_SESSION['locked_subject_id'] ?? 0
        ]);
        exit();
    }

    // Fallback: যদি কোনো কারণে সাধারণ POST সাবমিট হয়
    if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['single_add'])) {
        if (!empty($_POST['category_id'])) {
            $_SESSION['locked_category_id'] = (int)$_POST['category_id'];
        }
        if (!empty($_POST['subject_id'])) {
            $_SESSION['locked_subject_id'] = (int)$_POST['subject_id'];
        }

        $addQue = $exm->addQuestions($_POST);
        $_SESSION['msg'] = $addQue;
        
        header("Location: quesadd.php");
        exit();
    }

    // নতুন করে ক্যাটাগরি ও বিষয় সিলেক্ট করার (রিসেট) হ্যান্ডলার
    if (isset($_GET['reset_selection'])) {
        unset($_SESSION['locked_category_id']);
        unset($_SESSION['locked_subject_id']);
        header("Location: quesadd.php");
        exit();
    }

    // ২. বাল্ক CSV/Excel ইম্পোর্ট করার হ্যান্ডলার
    if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['bulk_import'])) {
        $importStatus = $exm->importBulkQuestions($_FILES);
        $_SESSION['msg'] = $importStatus;
        
        header("Location: quesadd.php");
        exit();
    }

    // Header লোড
    include_once 'inc/header.php';

    // ডায়নামিক প্রশ্ন নম্বর নির্ধারণ
    $total = $exm->getTotalRows();
    $next  = $total ? ($total + 1) : 1;

    // সেশন মেসেজ রিড করা
    $msg = '';
    if (isset($_SESSION['msg'])) {
        $msg = $_SESSION['msg'];
        unset($_SESSION['msg']);
    }

    // সেশনে সেভ থাকা ক্যাটাগরি ও বিষয় চেক করা
    $saved_cat_id = isset($_SESSION['locked_category_id']) ? (int)$_SESSION['locked_category_id'] : 0;
    $saved_sub_id = isset($_SESSION['locked_subject_id']) ? (int)$_SESSION['locked_subject_id'] : 0;
    $is_locked    = ($saved_cat_id > 0 && $saved_sub_id > 0);
?>

<div class="w-full max-w-4xl mx-auto my-8 px-4 space-y-8">
    
    <!-- Page Header -->
    <div>
        <h1 class="text-2xl font-black text-slate-800 tracking-tight">নতুন প্রশ্ন যুক্ত করুন</h1>
        <p class="text-slate-500 text-xs mt-1">ম্যানুয়ালি ফরম পুরণ করে অথবা CSV ফাইল আপলোড করে একসাথে একাধিক প্রশ্ন এন্ট্রি দিন</p>
    </div>

    <!-- Alert Messages (AJAX & Session উভয়ের জন্য) -->
    <div id="alertBox">
        <?php if (!empty($msg)): ?>
            <?php echo $msg; ?>
        <?php endif; ?>
    </div>

    <!-- Bulk CSV/Excel Import Section -->
    <div class="bg-gradient-to-r from-emerald-50 via-teal-50 to-slate-50 border border-emerald-200/80 rounded-2xl p-6 shadow-sm space-y-6">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 border-b border-emerald-200/60 pb-4">
            <div class="flex items-center gap-3">
                <div class="w-10 h-10 rounded-xl bg-emerald-600/10 flex items-center justify-center text-emerald-600">
                    <i class="fa-solid fa-file-csv text-xl"></i>
                </div>
                <div>
                    <h2 class="text-sm font-bold text-slate-800">বাল্ক ইম্পোর্ট (Bulk CSV Import)</h2>
                    <p class="text-[11px] text-slate-500">Excel থেকে `.csv` ফরম্যাটে সেভ করে একসাথে একাধিক প্রশ্ন ইম্পোর্ট করুন</p>
                </div>
            </div>

            <!-- Sample CSV Download Button -->
            <a href="sample_questions.csv" download class="inline-flex items-center justify-center gap-2 px-3.5 py-2 text-xs font-bold text-emerald-700 bg-white border border-emerald-300 rounded-xl hover:bg-emerald-50 hover:border-emerald-400 transition shadow-sm whitespace-nowrap">
                <i class="fa-solid fa-download text-emerald-600"></i>
                <span>Sample CSV ডাউনলোড</span>
            </a>
        </div>

        <!-- Import Form -->
        <form action="quesadd.php" method="post" enctype="multipart/form-data" class="flex flex-col sm:flex-row items-center gap-3">
            <input type="file" name="csv_file" accept=".csv" required class="w-full text-xs text-slate-500 file:mr-4 file:py-2.5 file:px-4 file:rounded-xl file:border-0 file:text-xs file:font-bold file:bg-emerald-600 file:text-white hover:file:bg-emerald-700 transition cursor-pointer bg-white rounded-xl border border-slate-200 p-1">
            <button type="submit" name="bulk_import" class="w-full sm:w-auto px-6 py-3 bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold rounded-xl shadow-lg shadow-emerald-600/20 transition flex items-center justify-center gap-2 whitespace-nowrap">
                <i class="fa-solid fa-file-import"></i>
                <span>ইম্পোর্ট করুন</span>
            </button>
        </form>

        <!-- CSV Format Instructions & Preview Table -->
        <div class="pt-2">
            <div class="flex items-center gap-2 mb-2">
                <i class="fa-solid fa-circle-info text-emerald-600 text-xs"></i>
                <h3 class="text-xs font-bold text-slate-700">CSV ফাইল কলাম ফরম্যাট ডেমো:</h3>
            </div>
            
            <div class="overflow-x-auto rounded-xl border border-slate-200 bg-white shadow-inner">
                <table class="w-full text-xs text-left text-slate-600">
                    <thead class="bg-slate-100 text-slate-700 font-semibold border-b border-slate-200">
                        <tr>
                            <th class="px-3 py-2 border-r border-slate-200 font-mono">category_id</th>
                            <th class="px-3 py-2 border-r border-slate-200 font-mono">subject_id</th>
                            <th class="px-3 py-2 border-r border-slate-200 font-mono">ques</th>
                            <th class="px-3 py-2 border-r border-slate-200 font-mono">ans1</th>
                            <th class="px-3 py-2 border-r border-slate-200 font-mono">ans2</th>
                            <th class="px-3 py-2 border-r border-slate-200 font-mono">ans3</th>
                            <th class="px-3 py-2 border-r border-slate-200 font-mono">ans4</th>
                            <th class="px-3 py-2 border-r border-slate-200 font-mono">rightAns</th>
                            <th class="px-3 py-2 font-mono">hints</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 font-mono text-[11px]">
                        <tr>
                            <td class="px-3 py-2 border-r border-slate-100">5</td>
                            <td class="px-3 py-2 border-r border-slate-100">5</td>
                            <td class="px-3 py-2 border-r border-slate-100 font-sans min-w-[140px]">HTML এর পূর্ণরূপ কী?</td>
                            <td class="px-3 py-2 border-r border-slate-100 font-sans">Hyper Text Markup...</td>
                            <td class="px-3 py-2 border-r border-slate-100 font-sans">High Text Markup...</td>
                            <td class="px-3 py-2 border-r border-slate-100 font-sans">Hyper Text Makeup...</td>
                            <td class="px-3 py-2 border-r border-slate-100 font-sans">None</td>
                            <td class="px-3 py-2 border-r border-slate-100 font-bold text-emerald-600">1</td>
                            <td class="px-3 py-2 font-sans min-w-[150px]">HTML মানে Hyper Text Markup Language।</td>
                        </tr>
                        <tr>
                            <td class="px-3 py-2 border-r border-slate-100">5</td>
                            <td class="px-3 py-2 border-r border-slate-100">5</td>
                            <td class="px-3 py-2 border-r border-slate-100 font-sans min-w-[140px]">PHP কোন ধরনের ল্যাঙ্গুয়েজ?</td>
                            <td class="px-3 py-2 border-r border-slate-100 font-sans">Client-side</td>
                            <td class="px-3 py-2 border-r border-slate-100 font-sans">Server-side</td>
                            <td class="px-3 py-2 border-r border-slate-100 font-sans">Database</td>
                            <td class="px-3 py-2 border-r border-slate-100 font-sans">Markup</td>
                            <td class="px-3 py-2 border-r border-slate-100 font-bold text-emerald-600">2</td>
                            <td class="px-3 py-2 font-sans min-w-[150px]">PHP কোড সার্ভারে এক্সিকিউট হয়।</td>
                        </tr>
                    </tbody>
                </table>
            </div>
            <p class="text-[11px] text-slate-500 mt-2">
                <b>নোট:</b> <code class="bg-slate-200/60 px-1 py-0.5 rounded text-slate-700">rightAns</code> কলামে সঠিক উত্তরের ক্রমানুমিক নম্বর (১, ২, ৩ অথবা ৪) দিতে হবে এবং <code class="bg-slate-200/60 px-1 py-0.5 rounded text-slate-700">hints</code> কলামে প্রশ্নের ব্যাখ্যা দেওয়া যাবে (ঐচ্ছিক)।
            </p>
        </div>
    </div>

    <!-- Manual Form Card -->
    <div class="bg-white border border-slate-200 rounded-2xl shadow-sm p-6 md:p-8">

        <!-- Manual Form Card -->
    <div class="bg-white border border-slate-200 rounded-2xl shadow-sm p-6 md:p-8">
        <div class="mb-6 border-b border-slate-100 pb-4 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div>
                <h2 class="text-base font-bold text-slate-800">ম্যানুয়াল প্রশ্ন এন্ট্রি</h2>
                <?php if ($is_locked): ?>
                    <p class="text-[11px] text-emerald-600 font-semibold mt-0.5">
                        <i class="fa-solid fa-lock mr-1"></i> নির্বাচিত ক্যাটাগরি ও বিষয়ে প্রশ্ন যুক্ত হচ্ছে
                    </p>
                <?php endif; ?>
            </div>

            <?php if ($is_locked): ?>
                <a href="quesadd.php?reset_selection=1" class="inline-flex items-center justify-center gap-1.5 px-3.5 py-2 text-xs font-bold text-rose-600 bg-rose-50 border border-rose-200 rounded-xl hover:bg-rose-100 transition">
                    <i class="fa-solid fa-rotate-left"></i>
                    <span>ক্যাটাগরি ও বিষয় পরিবর্তন করুন</span>
                </a>
            <?php endif; ?>
        </div>

        <form action="quesadd.php" method="post" class="space-y-6">
            <input type="hidden" name="single_add" value="1">
            
            <?php if ($is_locked): ?>
                <input type="hidden" name="category_id" value="<?php echo $saved_cat_id; ?>">
                <input type="hidden" name="subject_id" value="<?php echo $saved_sub_id; ?>">
            <?php endif; ?>
            
            <div class="grid grid-cols-1 md:grid-cols-3 gap-5">
                
                <!-- Exam Category -->
                <div>
                    <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-2">
                        পরীক্ষার ধরন (Category) <span class="text-rose-500">*</span>
                    </label>
                    <div class="relative">
                        <select name="category_id" <?php echo $is_locked ? 'disabled' : 'required'; ?> class="w-full <?php echo $is_locked ? 'bg-slate-100 text-slate-500 cursor-not-allowed' : 'bg-slate-50 text-slate-800'; ?> border border-slate-300 text-xs rounded-xl px-3.5 py-3 focus:ring-2 focus:ring-indigo-500 outline-none transition appearance-none">
                            <option value="">-- ক্যাটাগরি সিলেক্ট করুন --</option>
                            <?php 
                                $query = "SELECT * FROM tbl_category ORDER BY category_name ASC";
                                $getCats = $db->select($query);
                                if ($getCats) {
                                    while ($cat = $getCats->fetch_assoc()) {
                                        $sel = ($cat['id'] == $saved_cat_id) ? 'selected' : '';
                                        echo "<option value='{$cat['id']}' {$sel}>{$cat['id']} - {$cat['category_name']}</option>";
                                    }
                                }
                            ?>
                        </select>
                        <i class="fa-solid fa-chevron-down absolute right-3.5 top-3.5 text-slate-400 text-xs pointer-events-none"></i>
                    </div>
                </div>

                <!-- Subject -->
                <div>
                    <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-2">
                        বিষয় (Subject) <span class="text-rose-500">*</span>
                    </label>
                    <div class="relative">
                        <select name="subject_id" <?php echo $is_locked ? 'disabled' : 'required'; ?> class="w-full <?php echo $is_locked ? 'bg-slate-100 text-slate-500 cursor-not-allowed' : 'bg-slate-50 text-slate-800'; ?> border border-slate-300 text-xs rounded-xl px-3.5 py-3 focus:ring-2 focus:ring-indigo-500 outline-none transition appearance-none">
                            <option value="">-- বিষয় সিলেক্ট করুন --</option>
                            <?php 
                                $query = "SELECT * FROM tbl_subject ORDER BY subject_name ASC";
                                $getSubs = $db->select($query);
                                if ($getSubs) {
                                    while ($sub = $getSubs->fetch_assoc()) {
                                        $sel = ($sub['id'] == $saved_sub_id) ? 'selected' : '';
                                        echo "<option value='{$sub['id']}' {$sel}>{$sub['id']} - {$sub['subject_name']}</option>";
                                    }
                                }
                            ?>
                        </select>
                        <i class="fa-solid fa-chevron-down absolute right-3.5 top-3.5 text-slate-400 text-xs pointer-events-none"></i>
                    </div>
                </div>

                <!-- Question No -->
                <div>
                    <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-2">
                        প্রশ্ন নম্বর (Question No)
                    </label>
                    <input type="number" name="quesNo" value="<?php echo $next; ?>" readonly class="w-full bg-slate-100 border border-slate-200 text-slate-500 text-xs font-bold rounded-xl px-3.5 py-3 cursor-not-allowed outline-none">
                </div>
            </div>

            <hr class="border-slate-100 my-2">

            <!-- Question Text -->
            <div>
                <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-2">
                    প্রশ্ন (Question Title) <span class="text-rose-500">*</span>
                </label>
                <textarea name="ques" rows="3" placeholder="প্রশ্নটি লিখুন..." required autofocus class="w-full bg-slate-50 border border-slate-300 text-slate-800 text-xs rounded-xl p-3.5 focus:ring-2 focus:ring-indigo-500 outline-none transition"></textarea>
            </div>

            <!-- Choices Grid -->
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                    <label class="block text-xs font-semibold text-slate-600 mb-1.5">অপশন ১ (Choice One)</label>
                    <input type="text" name="ans1" placeholder="প্রথম বিকল্প..." required class="w-full bg-slate-50 border border-slate-300 text-slate-800 text-xs rounded-xl px-3.5 py-2.5 focus:ring-2 focus:ring-indigo-500 outline-none transition">
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-600 mb-1.5">অপশন ২ (Choice Two)</label>
                    <input type="text" name="ans2" placeholder="দ্বিতীয় বিকল্প..." required class="w-full bg-slate-50 border border-slate-300 text-slate-800 text-xs rounded-xl px-3.5 py-2.5 focus:ring-2 focus:ring-indigo-500 outline-none transition">
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-600 mb-1.5">অপশন ৩ (Choice Three)</label>
                    <input type="text" name="ans3" placeholder="তৃতীয় বিকল্প..." required class="w-full bg-slate-50 border border-slate-300 text-slate-800 text-xs rounded-xl px-3.5 py-2.5 focus:ring-2 focus:ring-indigo-500 outline-none transition">
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-600 mb-1.5">অপশন ৪ (Choice Four)</label>
                    <input type="text" name="ans4" placeholder="চতুর্থ বিকল্প..." required class="w-full bg-slate-50 border border-slate-300 text-slate-800 text-xs rounded-xl px-3.5 py-2.5 focus:ring-2 focus:ring-indigo-500 outline-none transition">
                </div>
            </div>

            <!-- Right Answer Selection & Explanation (hints) Side-by-Side -->
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div class="bg-indigo-50/50 border border-indigo-100 rounded-xl p-4">
                    <label class="block text-xs font-bold text-indigo-900 uppercase tracking-wider mb-2">
                        সঠিক উত্তর নম্বর (Correct Answer Number) <span class="text-rose-500">*</span>
                    </label>
                    <select name="rightAns" required class="w-full bg-white border border-indigo-200 text-slate-800 text-xs rounded-xl px-3.5 py-2.5 focus:ring-2 focus:ring-indigo-500 outline-none transition">
                        <option value="">-- সঠিক অপশন নম্বর নির্বাচন করুন --</option>
                        <option value="1">অপশন ১ (Choice One)</option>
                        <option value="2">অপশন ২ (Choice Two)</option>
                        <option value="3">অপশন ৩ (Choice Three)</option>
                        <option value="4">অপশন ৪ (Choice Four)</option>
                    </select>
                </div>

                <div class="bg-amber-50/50 border border-amber-200/80 rounded-xl p-4">
                    <label for="hints" class="block text-xs font-bold text-amber-900 uppercase tracking-wider mb-2">
                        প্রশ্নের ব্যাখ্যা (Explanation / Hints)
                    </label>
                    <textarea id="hints" name="hints" rows="2" placeholder="সঠিক উত্তরের সংক্ষিপ্ত ব্যাখ্যা বা হিন্টস লিখুন..." class="w-full bg-white border border-amber-200 text-slate-800 text-xs rounded-xl px-3.5 py-2 focus:ring-2 focus:ring-amber-400 outline-none transition"></textarea>
                </div>
            </div>

            <!-- Submit Button -->
            <div class="pt-2">
                <button type="submit" class="w-full md:w-auto px-8 py-3 bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-bold rounded-xl shadow-lg shadow-indigo-600/30 hover:shadow-indigo-600/50 transition-all flex items-center justify-center gap-2">
                    <i class="fa-solid fa-plus-circle text-sm"></i>
