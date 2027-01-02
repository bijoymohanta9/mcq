<?php 
include 'inc/header.php';
Session::checkSession();

// সেশন থেকে ইউজারের সিলেক্ট করা উত্তরসমূহ ও প্রশ্ন লোড করা (ব্যাকআপ সেশনসহ)
$userAnswers = Session::get("user_ans");
if (!is_array($userAnswers) || empty($userAnswers)) {
    $backupAns = Session::get("last_exam_user_ans");
    if (is_array($backupAns)) {
        $userAnswers = $backupAns;
    } else {
        $userAnswers = [];
    }
}

$examQuestions = Session::get("exam_questions");
if (!is_array($examQuestions) || empty($examQuestions)) {
    $backupQues = Session::get("last_exam_questions");
    if (is_array($backupQues)) {
        $examQuestions = $backupQues;
    }
}

// URL থেকে ট্র্যাকিং কোড রিড করা
$attemptCode = isset($_GET['code']) ? mysqli_real_escape_string($db->link, trim($_GET['code'])) : '';

$categoryId = null;
$subjectId  = null;
$total      = null;

// ১. হিস্ট্রি টেবিল থেকে অ্যাটেম্পটের বিবরণ ও ক্যাটাগরি/সাবজেক্ট ফিল্টার লোড করা
if (!empty($attemptCode)) {
    $historyQuery = "SELECT total_questions, category_id, subject_id FROM tbl_exam_history WHERE attempt_code = '$attemptCode' LIMIT 1";
    $historyData  = $db->select($historyQuery);
    if ($historyData && $historyData->num_rows > 0) {
        $hRow       = $historyData->fetch_assoc();
        $total      = (int)$hRow['total_questions'];
        $categoryId = (int)$hRow['category_id'];
        $subjectId  = (int)$hRow['subject_id'];
    }
}

// ২. সেশন বা ফলব্যাক থেকে মোট প্রশ্ন ও ক্যাটাগরি আইডি সেট করা
if (!$categoryId && Session::get("exam_category_id")) {
    $categoryId = (int)Session::get("exam_category_id");
} elseif (!$categoryId && Session::get("last_exam_category_id")) {
    $categoryId = (int)Session::get("last_exam_category_id");
}

if (!$total) {
    if (is_array($examQuestions) && count($examQuestions) > 0) {
        $total = count($examQuestions);
    } elseif (Session::get("exam_total_ques")) {
        $total = (int)Session::get("exam_total_ques");
    } elseif (Session::get("last_exam_total_ques")) {
        $total = (int)Session::get("last_exam_total_ques");
    } else {
        $total = 0;
    }
}

// Hints সংগ্রহ করার হেল্পার ফাংশন
function getQuestionHints($db, $question, $fallbackQuesNo = null) {
    if (is_array($question) && array_key_exists('hints', $question) && !empty(trim((string)$question['hints']))) {
        return trim($question['hints']);
    }

    if (is_array($question) && !empty($question['id'])) {
        $qId = (int)$question['id'];
        $res = $db->select("SELECT hints FROM tbl_ques WHERE id = '$qId' LIMIT 1");
        if ($res && $res->num_rows > 0) {
            $row = $res->fetch_assoc();
            if (!empty(trim((string)$row['hints']))) {
                return trim($row['hints']);
            }
        }
    }

    $qNo = (is_array($question) && !empty($question['quesNo'])) ? (int)$question['quesNo'] : (int)$fallbackQuesNo;
    if ($qNo > 0) {
        $res = $db->select("SELECT hints FROM tbl_ques WHERE quesNo = '$qNo' AND isDeleted = 0 LIMIT 1");
        if ($res && $res->num_rows > 0) {
            $row = $res->fetch_assoc();
            if (!empty(trim((string)$row['hints']))) {
                return trim($row['hints']);
            }
        }
    }

    return '';
}

// যে প্রশ্নগুলোতে পরীক্ষা দেওয়া হয়েছে শুধু সেই প্রশ্নগুলোর তালিকা তৈরি করা
$attemptedQuestionIds = [];
if (is_array($examQuestions) && count($examQuestions) > 0) {
    foreach ($examQuestions as $qItem) {
        $qVal = (int)$qItem;
        if ($qVal > 0 && !in_array($qVal, $attemptedQuestionIds, true)) {
            $attemptedQuestionIds[] = $qVal;
        }
    }
} elseif (!empty($userAnswers) && is_array($userAnswers)) {
    foreach ($userAnswers as $qKey => $ansVal) {
        $qVal = (int)$qKey;
        if ($qVal > 0 && !in_array($qVal, $attemptedQuestionIds, true)) {
            $attemptedQuestionIds[] = $qVal;
        }
    }
}

$displayCount = count($attemptedQuestionIds) > 0 ? count($attemptedQuestionIds) : (int)$total;
?>

<style>
    .viewans-option-wrong {
        background-color: #ffe4e6 !important;
        border-color: #f43f5e !important;
        color: #9f1239 !important;
        box-shadow: inset 3px 0 0 #e11d48;
    }
    html[data-theme="dark"] .viewans-option-default {
        background-color: #18263a !important;
        border-color: #2f425c !important;
        color: #e2e8f0 !important;
    }
    html[data-theme="dark"] .viewans-option-right {
        background-color: #0f362c !important;
        border-color: #10b981 !important;
        color: #ecfdf5 !important;
    }
    html[data-theme="dark"] .viewans-option-wrong {
        background-color: #4c1122 !important;
        border-color: #fb7185 !important;
        color: #ffe4e6 !important;
        box-shadow: inset 3px 0 0 #fb7185;
    }
    html[data-theme="dark"] .viewans-radio-default {
        background-color: #0f172a !important;
        border-color: #64748b !important;
        color: #e2e8f0 !important;
    }
    html[data-theme="dark"] .viewans-badge-right {
        background-color: #059669 !important;
        color: #ffffff !important;
    }
    html[data-theme="dark"] .viewans-badge-wrong {
        background-color: #e11d48 !important;
        color: #ffffff !important;
    }
    html[data-theme="dark"] .viewans-explanation-box {
        background-color: #2b2212 !important;
        border-color: #b45309 !important;
        color: #fef3c7 !important;
    }
    html[data-theme="dark"] .viewans-explanation-title {
        color: #fcd34d !important;
    }
    html[data-theme="dark"] .viewans-explanation-text {
        color: #fef3c7 !important;
    }
    html[data-theme="dark"] .viewans-history-btn {
        background-color: #1e293b !important;
        color: #f1f5f9 !important;
        border: 1px solid #334155 !important;
    }
    html[data-theme="dark"] .viewans-history-btn:hover {
        background-color: #334155 !important;
        color: #ffffff !important;
    }
</style>

<div class="max-w-4xl mx-auto my-10 px-4">
    
    <!-- Header Section -->
    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-6 mb-8 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <h1 class="text-xl sm:text-2xl font-black text-slate-800 tracking-tight flex items-center gap-2">
                <i class="fa-solid fa-square-poll-vertical text-indigo-600"></i>
                <span>উত্তর পুনঃনিরীক্ষা ও সঠিক উত্তরসমূহ</span>
            </h1>
            <p class="text-slate-500 text-xs sm:text-sm mt-1">আপনি যে প্রশ্নগুলোতে পরীক্ষা দিয়েছেন সেগুলোর সঠিক উত্তর ও আপনার প্রদত্ত উত্তর (ভুল হলে লাল চিহ্নিত)</p>
        </div>
        <div class="flex items-center gap-3">
            <div class="bg-indigo-50 border border-indigo-100 px-4 py-2 rounded-xl text-center">
                <span class="text-xs text-indigo-500 font-bold block uppercase">মোট প্রশ্ন</span>
                <span class="text-xl font-black text-indigo-700"><?php echo (int)$displayCount; ?></span>
            </div>
            <a href="exam_history.php" class="bg-slate-100 hover:bg-slate-200 text-slate-700 px-4 py-3 rounded-xl text-xs font-bold transition flex items-center gap-2">
                <i class="fa-solid fa-arrow-left"></i> হিস্ট্রিতে ফিরুন
            </a>
        </div>
    </div>

    <!-- Questions Container -->
    <div class="space-y-6 mb-8">
        <?php 
            if (count($attemptedQuestionIds) > 0) {
                $count = 0;
                foreach ($attemptedQuestionIds as $quesId) {
                    $question = method_exists($exm, 'getQuestionById')
                        ? $exm->getQuestionById($quesId)
                        : $exm->getQuesByNumber($quesId);

                    if (!$question) {
                        $question = $exm->getQuesByNumber($quesId);
                    }

                    if ($question) {
                        $count++;
                        if (!$categoryId && !empty($question['category_id'])) {
                            $categoryId = (int)$question['category_id'];
                        }

                        $realQuesId    = isset($question['id']) ? (int)$question['id'] : (int)$quesId;
                        $selectedAnsId = null;
                        if (isset($userAnswers[$quesId])) {
                            $selectedAnsId = (int)$userAnswers[$quesId];
                        } elseif (isset($userAnswers[$realQuesId])) {
                            $selectedAnsId = (int)$userAnswers[$realQuesId];
                        }

                        $hintsText = getQuestionHints($db, $question, $quesId);
        ?>
            <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
                <!-- Question Title Header -->
                <div class="bg-slate-50 border-b border-slate-100 p-5 flex items-start justify-between gap-3">
                    <h3 class="text-base font-bold text-slate-800 leading-relaxed">
                        <span class="text-indigo-600 font-black mr-1">Q<?php echo $count; ?>.</span> 
                        <?php echo htmlspecialchars($question['ques']); ?>
                    </h3>
                    <?php if (empty($selectedAnsId)): ?>
                        <span class="shrink-0 text-[10px] font-bold px-2.5 py-1 rounded-full bg-amber-100 text-amber-800">উত্তর দেওয়া হয়নি</span>
                    <?php endif; ?>
                </div>

                <!-- Answer List -->
                <div class="p-5 space-y-2.5">
                    <?php 
                        $answer = method_exists($exm, 'getAnswers')
                            ? $exm->getAnswers($realQuesId)
                            : $exm->getAnswer($realQuesId);

                        if (!$answer || $answer->num_rows == 0) {
                            $answer = $exm->getAnswer($quesId);
                        }

                        if ($answer && $answer->num_rows > 0) {
                            while ($result = $answer->fetch_assoc()) {
                                $optId      = (int)$result['id'];
                                $isRight    = ((string)$result['rightAns'] === '1');
                                $isSelected = ($selectedAnsId !== null && $selectedAnsId > 0 && $selectedAnsId === $optId);
                                $isWrongPick = ($isSelected && !$isRight);

                                $cardStyle = "border-slate-100 text-slate-600 bg-slate-50/50 viewans-option-default";
                                if ($isRight) {
                                    $cardStyle = "border-emerald-300 bg-emerald-50/80 text-emerald-900 font-semibold viewans-option-right";
                                } elseif ($isWrongPick) {
                                    $cardStyle = "border-rose-400 bg-rose-50 text-rose-900 font-bold viewans-option-wrong";
                                }
                    ?>
                        <div class="flex items-center justify-between p-3.5 rounded-xl border transition <?php echo $cardStyle; ?>">
                            <div class="flex items-center gap-3">
                                <div class="w-5 h-5 rounded-full border flex items-center justify-center text-[10px] <?php echo $isRight ? 'border-emerald-600 bg-emerald-600 text-white' : ($isWrongPick ? 'border-rose-600 bg-rose-600 text-white' : 'border-slate-300 bg-white viewans-radio-default'); ?>">
                                    <?php if ($isRight): ?>
                                        <i class="fa-solid fa-check"></i>
                                    <?php elseif ($isWrongPick): ?>
                                        <i class="fa-solid fa-xmark"></i>
                                    <?php endif; ?>
                                </div>
                                <span class="text-xs sm:text-sm">
                                    <?php echo htmlspecialchars($result['ans']); ?>
                                </span>
                            </div>

                            <div class="flex items-center gap-2">
                                <?php if ($isSelected): ?>
                                    <span class="text-[10px] uppercase font-bold px-2.5 py-0.5 rounded-full <?php echo $isRight ? 'bg-emerald-200 text-emerald-900 viewans-badge-right' : 'bg-rose-600 text-white viewans-badge-wrong'; ?>">
                                        <?php echo $isRight ? 'আপনার উত্তর' : 'আপনার উত্তর (ভুল)'; ?>
                                    </span>
                                <?php endif; ?>

                                <?php if ($isRight): ?>
                                    <span class="text-[10px] uppercase font-bold px-2.5 py-0.5 rounded-full bg-emerald-600 text-white viewans-badge-right">
                                        সঠিক উত্তর
                                    </span>
                                <?php endif; ?>
                            </div>
                        </div>
                    <?php 
                            }
                        } else {
                            echo "<p class='text-xs text-rose-500 italic p-2'>কোনো উত্তর পাওয়া যায়নি!</p>";
                        }
                    ?>

                    <?php if ($hintsText !== ''): ?>
                        <div class="viewans-explanation-box mt-4 p-4 rounded-xl bg-amber-50/80 border border-amber-200/80 text-slate-700">
                            <div class="viewans-explanation-title flex items-center gap-1.5 text-xs font-bold text-amber-800 mb-1">
                                <i class="fa-solid fa-lightbulb text-amber-500"></i>
                                <span>ব্যাখ্যা (Explanation):</span>
                            </div>
                            <p class="viewans-explanation-text text-xs sm:text-sm leading-relaxed text-slate-700">
                                <?php echo nl2br(htmlspecialchars($hintsText, ENT_QUOTES, 'UTF-8')); ?>
                            </p>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        <?php 
                    }
                }

                if ($count === 0) {
                    echo "<div class='bg-white p-8 rounded-2xl text-center border border-slate-200 text-slate-500'>আপনি যে প্রশ্নগুলোতে পরীক্ষা দিয়েছিলেন সেগুলোর বিস্তারিত তথ্য পাওয়া যায়নি।</div>";
                }
            } else {
                echo "<div class='bg-white p-8 rounded-2xl text-center border border-slate-200 text-slate-500'>এই পরীক্ষার কোনো প্রশ্ন সেশনে পাওয়া যায়নি। নতুন কোনো পরীক্ষা দিলে সেখানে প্রদত্ত প্রশ্নগুলোর উত্তর পুনঃনিরীক্ষা করতে পারবেন।</div>";
            }

            // নতুন পরীক্ষা দিন বাটনের URL তৈরি (আগের ক্যাটাগরি সহ)
            $newTestUrl = ($categoryId && $categoryId > 0) ? "starttest.php?cat_id=" . (int)$categoryId : "starttest.php";
        ?>
    </div>

    <!-- Bottom Action Button -->
    <div class="flex justify-center gap-4 pb-8">
        <a href="exam_history.php" class="viewans-history-btn bg-slate-200 hover:bg-slate-300 text-slate-700 font-bold py-3.5 px-6 rounded-xl transition text-sm flex items-center gap-2">
            <i class="fa-solid fa-list-check"></i>
            <span>সব রেকর্ড দেখুন</span>
        </a>
        <a href="<?php echo $newTestUrl; ?>" class="bg-indigo-600 hover:bg-indigo-700 text-white font-bold py-3.5 px-8 rounded-xl transition shadow-lg shadow-indigo-600/30 flex items-center gap-2 text-sm">
            <i class="fa-solid fa-rotate-right"></i>
            <span>নতুন পরীক্ষা দিন</span>
        </a>
    </div>

</div>

<?php include 'inc/footer.php'; ?>