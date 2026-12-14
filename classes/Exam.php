<?php 
$filepath = realpath(dirname(__FILE__));
include_once ($filepath.'/../lib/Database.php');
include_once ($filepath.'/../helpers/Format.php');
include_once ($filepath.'/../helpers/AuditLog.php');

class Exam{
	private $db;
	private $fm;
	private $audit;

	function __construct()
	{
		$this->db    = new Database();
		$this->fm    = new Format();
		$this->audit = new AuditLog($this->db);
	}

    public function getCategories() {
    $query = "SELECT * FROM tbl_category ORDER BY id ASC";
    return $this->db->select($query);
}
public function addQuestions($data) {
    $quesNo      = isset($data['quesNo']) ? mysqli_real_escape_string($this->db->link, trim($data['quesNo'])) : 0;
    $category_id = isset($data['category_id']) ? (int)$data['category_id'] : 0;
    $subject_id  = isset($data['subject_id']) ? (int)$data['subject_id'] : 0;
    $ques        = isset($data['ques']) ? mysqli_real_escape_string($this->db->link, trim($data['ques'])) : '';
    $hints       = isset($data['hints']) ? trim($data['hints']) : '';

    $ans = array();
    $ans[1] = isset($data['ans1']) ? mysqli_real_escape_string($this->db->link, trim($data['ans1'])) : '';
    $ans[2] = isset($data['ans2']) ? mysqli_real_escape_string($this->db->link, trim($data['ans2'])) : '';
    $ans[3] = isset($data['ans3']) ? mysqli_real_escape_string($this->db->link, trim($data['ans3'])) : '';
    $ans[4] = isset($data['ans4']) ? mysqli_real_escape_string($this->db->link, trim($data['ans4'])) : '';

    $rightAns = isset($data['rightAns']) ? (int)$data['rightAns'] : 0;

    if ($ques == "" || $ans[1] == "" || $ans[2] == "" || $ans[3] == "" || $ans[4] == "" || $rightAns < 1 || $rightAns > 4) {
        return "<div class='p-3 rounded-xl bg-rose-50 border border-rose-200 text-rose-700 text-xs font-semibold'>অনুগ্রহ করে সকল আবশ্যকীয় ঘর সঠিকভাবে পূরণ করুন।</div>";
    }

    $hintsSql = ($hints !== '')
        ? "'" . mysqli_real_escape_string($this->db->link, $hints) . "'"
        : "NULL";

    $qQuery = "INSERT INTO tbl_ques (quesNo, category_id, subject_id, ques, isDeleted, hints)
               VALUES ('$quesNo', '$category_id', '$subject_id', '$ques', 0, $hintsSql)";
    $inserted_row = $this->db->insert($qQuery);

    if ($inserted_row) {
        $lastQuesId = $this->db->link->insert_id;
        foreach ($ans as $key => $ansName) {
            if ($ansName != '') {
                $rQuery = ($rightAns == $key) ? '1' : '0';
                $aQuery = "INSERT INTO tbl_ans (quesNo, rightAns, ans) VALUES ('$lastQuesId', '$rQuery', '$ansName')";
                $this->db->insert($aQuery);
            }
        }
        return "<div class='p-3 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-700 text-xs font-semibold'>প্রশ্নটি সফলভাবে যুক্ত হয়েছে!</div>";
    }

    return "<div class='p-3 rounded-xl bg-rose-50 border border-rose-200 text-rose-700 text-xs font-semibold'>প্রশ্ন যুক্ত করতে সমস্যা হয়েছে।</div>";
}

public function importBulkQuestions($files) {
    if (!isset($files['csv_file']) || $files['csv_file']['error'] !== UPLOAD_ERR_OK) {
        return "<div class='p-3 rounded-xl bg-rose-50 border border-rose-200 text-rose-700 text-xs font-semibold'>সঠিক CSV ফাইল নির্বাচন করুন।</div>";
    }

    $tmpName = $files['csv_file']['tmp_name'];
    $handle  = fopen($tmpName, 'r');
    if ($handle === false) {
        return "<div class='p-3 rounded-xl bg-rose-50 border border-rose-200 text-rose-700 text-xs font-semibold'>CSV ফাইলটি ওপেন করা যাচ্ছে না।</div>";
    }

    $rowIndex      = 0;
    $importedCount = 0;
    $colMap        = array(
        'category_id' => 0,
        'subject_id'  => 1,
        'ques'        => 2,
        'ans1'        => 3,
        'ans2'        => 4,
        'ans3'        => 5,
        'ans4'        => 6,
        'rightAns'    => 7,
        'hints'       => 8
    );

    while (($row = fgetcsv($handle, 0, ",")) !== false) {
        if ($rowIndex === 0) {
            // UTF-8 BOM থাকলে রিমুভ করা
            if (isset($row[0])) {
                $row[0] = preg_replace('/^\xEF\xBB\xBF/', '', trim($row[0]));
            }
            $normalizedHeaders = array_map(function($h) {
                return strtolower(trim($h));
            }, $row);

            // প্রথম লাইন হেডার কি না তা যাচাই
            if (in_array('ques', $normalizedHeaders) || in_array('rightans', $normalizedHeaders)) {
                foreach ($normalizedHeaders as $idx => $colName) {
                    if ($colName === 'category_id') $colMap['category_id'] = $idx;
                    elseif ($colName === 'subject_id') $colMap['subject_id']  = $idx;
                    elseif ($colName === 'ques')        $colMap['ques']        = $idx;
                    elseif ($colName === 'ans1')        $colMap['ans1']        = $idx;
                    elseif ($colName === 'ans2')        $colMap['ans2']        = $idx;
                    elseif ($colName === 'ans3')        $colMap['ans3']        = $idx;
                    elseif ($colName === 'ans4')        $colMap['ans4']        = $idx;
                    elseif ($colName === 'rightans')    $colMap['rightAns']    = $idx;
                    elseif ($colName === 'hints' || $colName === 'explanation') $colMap['hints'] = $idx;
                }
                $rowIndex++;
                continue;
            }
        }
        $rowIndex++;

        // সম্পূর্ণ ফাঁকা লাইন স্কিপ করা
        if (count(array_filter($row, function($v) { return trim((string)$v) !== ''; })) === 0) {
            continue;
        }

        $category_id = isset($row[$colMap['category_id']]) ? (int)trim($row[$colMap['category_id']]) : 0;
        $subject_id  = isset($row[$colMap['subject_id']])  ? (int)trim($row[$colMap['subject_id']])  : 0;
        $ques        = isset($row[$colMap['ques']])        ? trim($row[$colMap['ques']])        : '';
        $ans1        = isset($row[$colMap['ans1']])        ? trim($row[$colMap['ans1']])        : '';
        $ans2        = isset($row[$colMap['ans2']])        ? trim($row[$colMap['ans2']])        : '';
        $ans3        = isset($row[$colMap['ans3']])        ? trim($row[$colMap['ans3']])        : '';
        $ans4        = isset($row[$colMap['ans4']])        ? trim($row[$colMap['ans4']])        : '';
        $rightAns    = isset($row[$colMap['rightAns']])    ? (int)trim($row[$colMap['rightAns']]) : 0;
        $hints       = isset($row[$colMap['hints']])       ? trim($row[$colMap['hints']])       : '';

        if ($ques === '' || $ans1 === '' || $ans2 === '' || $ans3 === '' || $ans4 === '' || $rightAns < 1 || $rightAns > 4) {
            continue;
        }

        $totalRows = $this->getTotalRows();
        $nextQuesNo = $totalRows ? ($totalRows + 1) : 1;

        $quesEsc    = mysqli_real_escape_string($this->db->link, $ques);
        $hintsSql   = ($hints !== '')
            ? "'" . mysqli_real_escape_string($this->db->link, $hints) . "'"
            : "NULL";

        $qQuery = "INSERT INTO tbl_ques (quesNo, category_id, subject_id, ques, isDeleted, hints)
                   VALUES ('$nextQuesNo', '$category_id', '$subject_id', '$quesEsc', 0, $hintsSql)";
        if ($this->db->insert($qQuery)) {
            $lastQuesId = $this->db->link->insert_id;
            $choices = array(
                1 => mysqli_real_escape_string($this->db->link, $ans1),
                2 => mysqli_real_escape_string($this->db->link, $ans2),
                3 => mysqli_real_escape_string($this->db->link, $ans3),
                4 => mysqli_real_escape_string($this->db->link, $ans4),
            );
            foreach ($choices as $k => $val) {
                $isR = ($rightAns === $k) ? '1' : '0';
                $this->db->insert("INSERT INTO tbl_ans (quesNo, rightAns, ans) VALUES ('$lastQuesId', '$isR', '$val')");
            }
            $importedCount++;
        }
    }

    fclose($handle);

    return "<div class='p-3 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-700 text-xs font-semibold'>মোট {$importedCount}টি প্রশ্ন সফলভাবে CSV থেকে ইম্পোর্ট হয়েছে!</div>";
}

public function addCircular($data) {
    $category_id  = $this->db->link->real_escape_string($data['category_id']);
    $title        = $this->db->link->real_escape_string($data['title']);
    $organization = $this->db->link->real_escape_string($data['organization']);
    $vacancy      = $this->db->link->real_escape_string($data['vacancy']);
    $deadline     = $this->db->link->real_escape_string($data['deadline']);
    $apply_url    = $this->db->link->real_escape_string($data['apply_url']);
    $pdf_url      = $this->db->link->real_escape_string($data['pdf_url']);

    if (empty($category_id) || empty($title) || empty($organization) || empty($deadline) || empty($apply_url)) {
        return "<div class='p-4 mb-4 text-xs text-rose-700 bg-rose-100 rounded-xl font-bold'>আবশ্যকীয় ফিল্ডগুলো পূরণ করুন!</div>";
    }

    $query = "INSERT INTO tbl_circular(category_id, title, organization, vacancy, deadline, apply_url, pdf_url) 
              VALUES('$category_id', '$title', '$organization', '$vacancy', '$deadline', '$apply_url', '$pdf_url')";
    
    $insert_row = $this->db->insert($query);
    if ($insert_row) {
        return "<div class='p-4 mb-4 text-xs text-emerald-700 bg-emerald-100 rounded-xl font-bold'>সার্কুলার সফলভাবে যুক্ত হয়েছে!</div>";
    } else {
        return "<div class='p-4 mb-4 text-xs text-rose-700 bg-rose-100 rounded-xl font-bold'>সার্কুলার যুক্ত করা সম্ভব হয়নি।</div>";
    }
}

public function getActiveCirculars($cat_id = null) {
    $where = "WHERE c.status = 1 AND c.deadline >= CURDATE()";
    if ($cat_id) {
        $cat_id = $this->db->link->real_escape_string($cat_id);
        $where .= " AND c.category_id = '$cat_id'";
    }

    $query = "SELECT c.*, cat.category_name 
              FROM tbl_circular c 
              JOIN tbl_category cat ON c.category_id = cat.id 
              $where 
              ORDER BY c.deadline ASC";
    return $this->db->select($query);
}

public function saveExamResult($userid, $categoryId, $subjectId, $total, $score, $wrong) {
    $userid      = (int)$this->fm->validation($userid);
    $categoryId  = (int)$this->fm->validation($categoryId);
    $subjectId   = (int)$this->fm->validation($subjectId);
    $total       = (int)$this->fm->validation($total);
    $score       = (int)$this->fm->validation($score);
    $wrong       = (int)$this->fm->validation($wrong);

    $marks       = $score;
    $percentage  = ($total > 0) ? round(($score / $total) * 100, 2) : 0;
    $status      = ($percentage >= 40) ? 'Passed' : 'Failed';
    $examDate    = date("Y-m-d H:i:s");

    $attemptCode = "EXM-" . date("Ymd") . "-" . strtoupper(substr(md5(uniqid(mt_rand(), true)), 0, 4));

    $query = "INSERT INTO tbl_exam_history 
              (attempt_code, user_id, category_id, subject_id, total_questions, correct_answers, wrong_answers, total_marks, percentage, status, exam_date) 
              VALUES 
              ('$attemptCode', '$userid', '$categoryId', '$subjectId', '$total', '$score', '$wrong', '$marks', '$percentage', '$status', '$examDate')";

    $inserted = $this->db->insert($query);

    if ($inserted) {
        return $attemptCode;
    } else {
        return false;
    }
}

public function createSubscriptionRequest($data, $userid) {
    $userid         = (int)$userid;
    $category_id    = (int)$this->fm->validation($data['category_id']);
    $exam_type      = mysqli_real_escape_string($this->db->link, $this->fm->validation($data['exam_type']));
    $duration       = mysqli_real_escape_string($this->db->link, $this->fm->validation($data['duration']));
    $amount         = (float)$this->fm->validation($data['amount']);
    $payment_method = mysqli_real_escape_string($this->db->link, $this->fm->validation($data['payment_method']));
    $sender_number  = mysqli_real_escape_string($this->db->link, $this->fm->validation($data['sender_number']));
    $trx_id         = mysqli_real_escape_string($this->db->link, $this->fm->validation($data['trx_id']));

    if (empty($trx_id) || empty($sender_number)) {
        return "<div class='p-3 bg-rose-50 text-rose-600 rounded-lg text-xs font-bold mb-4'>সকল ফিল্ড পূরণ করুন!</div>";
    }

    $query = "INSERT INTO tbl_subscription(user_id, category_id, exam_type, duration, amount, payment_method, trx_id, sender_number, status) 
              VALUES('$userid', '$category_id', '$exam_type', '$duration', '$amount', '$payment_method', '$trx_id', '$sender_number', 'pending')";

    $inserted = $this->db->insert($query);

    if ($inserted) {
        $subId = (int)$this->db->link->insert_id;
        $userInfo = $this->getUserProfileById($userid);

        $this->audit->logSubscriptionActivity(
            'request',
            "নতুন সাবস্ক্রিপশন রিকোয়েস্ট জমা দিয়েছেন (Sub ID: #{$subId}, স্ট্যাটাস: pending)।",
            array(
                'actor_role'     => 'subscriber',
                'user_id'        => $userid,
                'user_name'      => is_array($userInfo) ? ($userInfo['name'] ?? '') : '',
                'username'       => is_array($userInfo) ? ($userInfo['username'] ?? '') : '',
                'email'          => is_array($userInfo) ? ($userInfo['email'] ?? '') : '',
                'exam_type'      => $exam_type,
                'duration'       => $duration,
                'amount'         => $amount,
                'payment_method' => $payment_method,
                'trx_id'         => $trx_id,
                'sender_number'  => $sender_number,
                'page_name'      => 'subscription.php'
            )
        );

        return "<div class='p-3 bg-emerald-50 text-emerald-700 rounded-lg text-xs font-bold mb-4'>পেমেন্ট রিকোয়েস্ট জমা হয়েছে! অ্যাডমিন ভেরিফাই করে এক্টিভ করে দেবে।</div>";
    } else {
        return "<div class='p-3 bg-rose-50 text-rose-600 rounded-lg text-xs font-bold mb-4'>পেমেন্ট রিকোয়েস্ট পাঠাতে সমস্যা হয়েছে।</div>";
    }
}

public function getSubscriptionByuserid($userid) {
    $userid = (int)$userid;
    $query  = "SELECT * FROM tbl_subscription WHERE user_id = '$userid' ORDER BY id DESC";
    $result = $this->db->select($query);
    return $result;
}

public function getCategoryById($id) {
    $id = mysqli_real_escape_string($this->db->link, $id);
    $query = "SELECT * FROM tbl_category WHERE id = '$id'";
    $result = $this->db->select($query);
    return $result;
}

public function delQuestion($quesno) {
    $quesno = mysqli_real_escape_string($this->db->link, $quesno);
    
    $query = "UPDATE tbl_ques SET isDeleted = 1 WHERE quesNo = '$quesno'";
    $updated_row = $this->db->update($query);
    
    if ($updated_row) {
        $msg = "<div class='p-3 rounded-lg bg-emerald-50 text-emerald-700 text-xs font-bold mb-4'>প্রশ্নটি সফলভাবে রিমুভ করা হয়েছে!</div>";
        return $msg;
    } else {
        $msg = "<div class='p-3 rounded-lg bg-rose-50 text-rose-700 text-xs font-bold mb-4'>ত্রুটি! প্রশ্নটি রিমুভ করা যায়নি।</div>";
        return $msg;
    }
}

public function getQueByOrder() {
    $query = "SELECT tbl_ques.*, tbl_category.category_name, tbl_subject.subject_name 
              FROM tbl_ques 
              LEFT JOIN tbl_category ON tbl_ques.category_id = tbl_category.id 
              LEFT JOIN tbl_subject ON tbl_ques.subject_id = tbl_subject.id 
              WHERE tbl_ques.isDeleted = 0 
              ORDER BY tbl_ques.quesNo ASC";
    $result = $this->db->select($query);
    return $result;
}

public function getUserExamHistory($userid) {
    $userid = mysqli_real_escape_string($this->db->link, $userid);
    
    $query = "SELECT h.*, 
                     c.category_name, 
                     s.subject_name 
              FROM tbl_exam_history h 
              LEFT JOIN tbl_category c ON h.category_id = c.id 
              LEFT JOIN tbl_subject s ON h.subject_id = s.id 
              WHERE h.user_id = '$userid' 
              ORDER BY h.id DESC";
              
    $result = $this->db->select($query);
    return $result;
}

public function getLeaderboardByCategory($category_id = 0) {
    $category_id = (int)$category_id;

    $whereClause = "";
    if ($category_id > 0) {
        $whereClause = "WHERE h.category_id = '$category_id'";
    }

    $query = "SELECT u.userid AS user_id, u.name, u.email, 
                     SUM(h.total_marks) as total_score, 
                     COUNT(h.id) as total_attempt 
              FROM tbl_exam_history h 
              INNER JOIN tbl_user u ON h.user_id = u.userid 
              $whereClause
              GROUP BY h.user_id 
              ORDER BY total_score DESC, total_attempt ASC 
              LIMIT 10";

    $result = $this->db->select($query);
    return $result;
}

public function getFilteredLeaderboard($category_id, $subject_id = 0, $attempts_limit = 0) {
    $category_id    = (int)$category_id;
    $subject_id     = (int)$subject_id;
    $attempts_limit = (int)$attempts_limit;

    $conditions = ["h.category_id = '$category_id'"];
    
    if ($subject_id > 0) {
        $conditions[] = "h.subject_id = '$subject_id'";
    }

    $whereClause = "WHERE " . implode(" AND ", $conditions);

    $havingClause = "";
    if ($attempts_limit > 0) {
        $havingClause = "HAVING total_attempt = '$attempts_limit'";
    }

    $query = "SELECT u.userid, u.name, u.email, 
                     SUM(h.total_marks) as total_score, 
                     COUNT(h.id) as total_attempt,
                     AVG(h.percentage) as avg_percentage
              FROM tbl_exam_history h 
              INNER JOIN tbl_user u ON h.user_id = u.userid 
              $whereClause 
              GROUP BY h.user_id 
              $havingClause
              ORDER BY total_score DESC, avg_percentage DESC 
              LIMIT 20";

    return $this->db->select($query);
}

public function setupCustomExam($category_id, $num_questions, $time_limit, $subject_id = 0) {
    $whereClause = "WHERE isDeleted = 0";

    if ($category_id > 0) {
        $whereClause .= " AND category_id = '$category_id'";
    }

    if ($subject_id > 0) {
        $whereClause .= " AND subject_id = '$subject_id'";
    }

    $query = "SELECT id FROM tbl_ques {$whereClause} ORDER BY RAND() LIMIT $num_questions";
    $result = $this->db->select($query);

    $questionsArr = array();
    if ($result) {
        while ($row = $result->fetch_assoc()) {
            $questionsArr[] = $row['id'];
        }
    }

    Session::set("exam_questions", $questionsArr);
    Session::set("exam_total_ques", count($questionsArr));
    Session::set("exam_category_id", $category_id);
    Session::set("exam_subject_id", $subject_id);
    Session::set("exam_time_limit", $time_limit);
    Session::set("exam_start_time", time());
    
    Session::set("exam_score", 0);
    Session::set("user_answers", array());
}

public function getQuestionById($quesId) {
    $quesId = mysqli_real_escape_string($this->db->link, $quesId);
    
    $query  = "SELECT * FROM tbl_ques WHERE id = '$quesId'";
    $result = $this->db->select($query);

    if ($result && $result->num_rows > 0) {
        return $result->fetch_assoc();
    }
    return false;
}

public function getQuestionByNumber($quesNo) {
    $quesNo = (int)$quesNo;
    $query = "SELECT * FROM tbl_ques WHERE quesNo = '$quesNo' AND isDeleted = 0";
    $result = $this->db->select($query);
    if ($result) {
        return $result->fetch_assoc();
    }
    return false;
}

public function getAnswers($quesId) {
    $quesId = mysqli_real_escape_string($this->db->link, $quesId);
    $query = "SELECT * FROM tbl_ans WHERE quesNo = '$quesId'";
    return $this->db->select($query);
}

public function processAnswer($quesNo, $selectedAns) {
    $quesNo      = (int)$quesNo;
    $selectedAns = (int)$selectedAns;

    $query  = "SELECT id FROM tbl_ans WHERE quesNo = '$quesNo' AND rightAns = '1'";
    $result = $this->db->select($query);

    if ($result) {
        $row = $result->fetch_assoc();
        $correct_ans_id = (int)$row['id'];

        if ($correct_ans_id > 0 && $correct_ans_id === $selectedAns) {
            $score   = Session::get("score") ? Session::get("score") + 1 : 1;
            $correct = Session::get("correct_ans") ? Session::get("correct_ans") + 1 : 1;

            Session::set("score", $score);
            Session::set("correct_ans", $correct);
        } else {
            $wrong = Session::get("wrong_ans") ? Session::get("wrong_ans") + 1 : 1;
            Session::set("wrong_ans", $wrong);
        }
    }
}

public function getTotalRows() {
    $query = "SELECT * FROM tbl_ques";
    $getResult = $this->db->select($query);
    if ($getResult) {
        $total = $getResult->num_rows;
        return $total;
    } else {
        return 0;
    }
}

public function getQuestion(){
    $query = "SELECT * FROM tbl_ques";
    $getData = $this->db->select($query);
    $result = $getData->fetch_assoc();
    return $result;
}

public function getSubjectsWithQuestions($category_id = 0) {
    $category_id = (int)$category_id;
    
    $where = "WHERE q.isDeleted = 0";
    if ($category_id > 0) {
        $where .= " AND q.category_id = '$category_id'";
    }

    $query = "SELECT DISTINCT s.id, s.subject_name, COUNT(q.quesNo) as total_ques 
              FROM tbl_subject s 
              INNER JOIN tbl_ques q ON s.id = q.subject_id 
              $where 
              GROUP BY s.id, s.subject_name 
              ORDER BY s.subject_name ASC";

    $result = $this->db->select($query);
    return $result;
}

public function getQuesByNumber($number){
    $quesNum = (int)$number;
    if ($quesNum <= 0) {
        return false;
    }

    // ১. প্রথমে quesNo দিয়ে খোঁজা (isDeleted = 0)
    $query   = "SELECT * FROM tbl_ques WHERE quesNo = '$quesNum' AND isDeleted = 0 LIMIT 1";
    $getData = $this->db->select($query);
    if ($getData && is_object($getData) && $getData->num_rows > 0) {
        return $getData->fetch_assoc();
    }

    // ২. কাস্টম পরীক্ষায় $number অনেক সময় প্রশ্নের মূল id হয়, তাই id দিয়ে খোঁজা
    $queryById = "SELECT * FROM tbl_ques WHERE id = '$quesNum' AND isDeleted = 0 LIMIT 1";
    $getById   = $this->db->select($queryById);
    if ($getById && is_object($getById) && $getById->num_rows > 0) {
        return $getById->fetch_assoc();
    }

    // ৩. পুরনো বা soft-deleted রেকর্ডের ক্ষেত্রে id দিয়ে শেষ ফলব্যাক
    $queryFallback = "SELECT * FROM tbl_ques WHERE id = '$quesNum' LIMIT 1";
    $getFallback   = $this->db->select($queryFallback);
    if ($getFallback && is_object($getFallback) && $getFallback->num_rows > 0) {
        return $getFallback->fetch_assoc();
    }

    return false;
}

public function getAnswer($quesId) {
    $quesId = mysqli_real_escape_string($this->db->link, $quesId);
    $query  = "SELECT * FROM tbl_ans WHERE quesNo = '$quesId'";
    $result = $this->db->select($query);
    return $result;
}

public function addCategory($category_name) {
    $category_name = $this->fm->validation($category_name);
    $category_name = mysqli_real_escape_string($this->db->link, $category_name);

    if (empty($category_name)) {
        return "<div class='text-rose-500 font-bold mb-3'>ক্যাটাগরির নাম দিন!</div>";
    }

    $query = "INSERT INTO tbl_category(category_name) VALUES('$category_name')";
    $inserted = $this->db->insert($query);
    return $inserted ? "<div class='text-emerald-500 font-bold mb-3'>ক্যাটাগরি যুক্ত হয়েছে!</div>" : "<div class='text-rose-500 font-bold mb-3'>সমস্যা হয়েছে!</div>";
}

public function addSubject($subject_name) {
    $subject_name = $this->fm->validation($subject_name);
    $subject_name = mysqli_real_escape_string($this->db->link, $subject_name);

    if (empty($subject_name)) {
        return "<div class='text-rose-500 font-bold mb-3'>বিষয়ের নাম দিন!</div>";
    }

    $query = "INSERT INTO tbl_subject(subject_name) VALUES('$subject_name')";
    $inserted = $this->db->insert($query);
    return $inserted ? "<div class='text-emerald-500 font-bold mb-3'>বিষয় যুক্ত হয়েছে!</div>" : "<div class='text-rose-500 font-bold mb-3'>সমস্যা হয়েছে!</div>";
}

public function getAllCategories() {
    $query = "SELECT * FROM tbl_category ORDER BY id DESC";
    return $this->db->select($query);
}

public function getAllSubjects() {
    $query = "SELECT * FROM tbl_subject ORDER BY id DESC";
    return $this->db->select($query);
}

// Get all subscriptions for Admin
public function getAllSubscriptions() {
    $query = "SELECT s.*, u.name as user_name, u.username, u.email 
              FROM tbl_subscription s 
              JOIN tbl_user u ON s.user_id = u.userid 
              ORDER BY s.id DESC";
    return $this->db->select($query);
}

// Subscription Filter Helper
private function buildSubscriptionWhere($search = '', $status = '', $method = '', $package = '', $fromDate = '', $toDate = '') {
    $conditions = [];

    if (!empty($search)) {
        $safeSearch = mysqli_real_escape_string($this->db->link, trim($search));
        $conditions[] = "(
            u.name LIKE '%{$safeSearch}%' OR 
            u.username LIKE '%{$safeSearch}%' OR 
            u.email LIKE '%{$safeSearch}%' OR 
            s.trx_id LIKE '%{$safeSearch}%' OR 
            s.sender_number LIKE '%{$safeSearch}%' OR 
            s.exam_type LIKE '%{$safeSearch}%'
        )";
    }

    if (!empty($status)) {
        $safeStatus = mysqli_real_escape_string($this->db->link, strtolower(trim($status)));
        $conditions[] = "LOWER(TRIM(s.status)) = '{$safeStatus}'";
    }

    if (!empty($method)) {
        $safeMethod = mysqli_real_escape_string($this->db->link, strtolower(trim($method)));
        $conditions[] = "LOWER(TRIM(s.payment_method)) = '{$safeMethod}'";
    }

    if (!empty($package)) {
        $safePackage = mysqli_real_escape_string($this->db->link, trim($package));
        $conditions[] = "s.exam_type = '{$safePackage}'";
    }

    if (!empty($fromDate)) {
        $safeFrom = mysqli_real_escape_string($this->db->link, trim($fromDate));
        $conditions[] = "DATE(s.start_date) >= '{$safeFrom}'";
    }

    if (!empty($toDate)) {
        $safeTo = mysqli_real_escape_string($this->db->link, trim($toDate));
        $conditions[] = "DATE(s.start_date) <= '{$safeTo}'";
    }

    return !empty($conditions) ? (" WHERE " . implode(" AND ", $conditions)) : "";
}

// Filtered Subscription Total Count (Pagination-এর জন্য)
public function getFilteredSubscriptionsCount($search = '', $status = '', $method = '', $package = '', $fromDate = '', $toDate = '') {
    $whereSql = $this->buildSubscriptionWhere($search, $status, $method, $package, $fromDate, $toDate);
    $query = "SELECT COUNT(*) AS total 
              FROM tbl_subscription s 
              JOIN tbl_user u ON s.user_id = u.userid 
              {$whereSql}";
    $result = $this->db->select($query);
    if ($result) {
        $row = $result->fetch_assoc();
        return (int)($row['total'] ?? 0);
    }
    return 0;
}

// Filtered + Paginated Subscriptions
public function getFilteredSubscriptionsPaginated($search = '', $status = '', $method = '', $package = '', $fromDate = '', $toDate = '', $limit = 10, $offset = 0) {
    $limit  = max(1, (int)$limit);
    $offset = max(0, (int)$offset);
    $whereSql = $this->buildSubscriptionWhere($search, $status, $method, $package, $fromDate, $toDate);

    $query = "SELECT s.*, u.name as user_name, u.username, u.email 
              FROM tbl_subscription s 
              JOIN tbl_user u ON s.user_id = u.userid 
              {$whereSql} 
              ORDER BY s.id DESC 
              LIMIT {$limit} OFFSET {$offset}";
    return $this->db->select($query);
}

// Package ড্রপডাউনের জন্য distinct exam_type তালিকা
public function getSubscriptionPackages() {
    $query = "SELECT DISTINCT exam_type FROM tbl_subscription WHERE exam_type != '' ORDER BY exam_type ASC";
    return $this->db->select($query);
}

// Update Subscription Status and set Start/Expire Date
public function updateSubscriptionStatus($sub_id, $status, $duration) {
    $sub_id   = mysqli_real_escape_string($this->db->link, $sub_id);
    $status   = mysqli_real_escape_string($this->db->link, $status);
    $duration = mysqli_real_escape_string($this->db->link, $duration);

    $subRow = null;
    $subLookup = $this->db->select("SELECT s.*, u.name AS user_name, u.username, u.email 
                                    FROM tbl_subscription s 
                                    LEFT JOIN tbl_user u ON s.user_id = u.userid 
                                    WHERE s.id = '$sub_id' LIMIT 1");
    if ($subLookup && $subLookup->num_rows > 0) {
        $subRow = $subLookup->fetch_assoc();
    }

    if (strtolower($status) == 'approved') {
        $start_date = date('Y-m-d H:i:s');
        
        if (strpos($duration, '365') !== false || strpos($duration, '12') !== false) {
            $expire_date = date('Y-m-d H:i:s', strtotime('+365 days'));
        } elseif (strpos($duration, '90') !== false || strpos($duration, '3') !== false) {
            $expire_date = date('Y-m-d H:i:s', strtotime('+90 days'));
        } else {
            $expire_date = date('Y-m-d H:i:s', strtotime('+180 days'));
        }

        $query = "UPDATE tbl_subscription 
                  SET status = '$status', start_date = '$start_date', expire_date = '$expire_date' 
                  WHERE id = '$sub_id'";
    } else {
        $query = "UPDATE tbl_subscription SET status = '$status' WHERE id = '$sub_id'";
    }

    $update_row = $this->db->link->query($query);

    if ($update_row) {
        if (session_status() === PHP_SESSION_NONE && !headers_sent()) {
            @session_start();
        }
        $actorRole = strtolower(trim((string)($_SESSION['adminRole'] ?? $_SESSION['adminUser'] ?? 'admin')));
        if (!in_array($actorRole, array('admin', 'co-admin'), true)) {
            $actorRole = 'admin';
        }
        $actorName = trim((string)($_SESSION['adminUser'] ?? $actorRole));

        $oldStatus = is_array($subRow) ? (string)($subRow['status'] ?? '') : '';
        $descExtra = "সাবস্ক্রিপশন #{$sub_id} এর স্ট্যাটাস '{$status}' করা হয়েছে";
        if ($oldStatus !== '') {
            $descExtra .= " (আগে ছিল: {$oldStatus})";
        }
        if (strtolower($status) === 'approved' && isset($start_date, $expire_date)) {
            $descExtra .= " | Start: {$start_date} | Expire: {$expire_date}";
        }

        $this->audit->logSubscriptionActivity(
            strtolower($status),
            $descExtra,
            array(
                'actor_role'     => $actorRole,
                'actor_name'     => $actorName,
                'adminId'        => (int)($_SESSION['adminId'] ?? 0),
                'user_id'        => is_array($subRow) ? (int)($subRow['user_id'] ?? 0) : 0,
                'user_name'      => is_array($subRow) ? ($subRow['user_name'] ?? '') : '',
                'username'       => is_array($subRow) ? ($subRow['username'] ?? '') : '',
                'email'          => is_array($subRow) ? ($subRow['email'] ?? '') : '',
                'exam_type'      => is_array($subRow) ? ($subRow['exam_type'] ?? '') : '',
                'duration'       => is_array($subRow) ? ($subRow['duration'] ?? $duration) : $duration,
                'amount'         => is_array($subRow) ? ($subRow['amount'] ?? '') : '',
                'payment_method' => is_array($subRow) ? ($subRow['payment_method'] ?? '') : '',
                'trx_id'         => is_array($subRow) ? ($subRow['trx_id'] ?? '') : '',
                'sender_number'  => is_array($subRow) ? ($subRow['sender_number'] ?? '') : '',
                'page_name'      => 'subscriptions.php'
            )
        );

        return "<div class='p-3 mb-4 text-sm text-green-800 rounded-lg bg-green-50 border border-green-200 font-bold'>Subscription status updated successfully!</div>";
    } else {
        return "<div class='p-3 mb-4 text-sm text-red-800 rounded-lg bg-red-50 border border-red-200 font-bold'>Failed to update: " . $this->db->link->error . "</div>";
    }
}

public function getAllCirculars() {
    $query = "SELECT c.*, cat.category_name 
              FROM tbl_circular c 
              JOIN tbl_category cat ON c.category_id = cat.id 
              ORDER BY c.id DESC";
    return $this->db->select($query);
}

public function getCircularListCount($category_id = 0, $status = 'all', $search = '') {
    $category_id = (int)$category_id;
    $status = in_array($status, array('all', 'active', 'expired'), true) ? $status : 'all';
    $search = $this->db->link->real_escape_string(trim($search));

    $where = "WHERE 1=1";
    if ($category_id > 0) {
        $where .= " AND c.category_id = '$category_id'";
    }
    if ($status === 'active') {
        $where .= " AND c.deadline >= CURDATE()";
    } elseif ($status === 'expired') {
        $where .= " AND c.deadline < CURDATE()";
    }
    if ($search !== '') {
        $where .= " AND (c.title LIKE '%$search%' OR c.organization LIKE '%$search%')";
    }

    $query = "SELECT COUNT(*) AS total FROM tbl_circular c $where";
    $result = $this->db->select($query);
    if ($result) {
        $row = $result->fetch_assoc();
        return (int)($row['total'] ?? 0);
    }
    return 0;
}

public function getCircularListPaginated($category_id = 0, $status = 'all', $search = '', $limit = 10, $offset = 0) {
    $category_id = (int)$category_id;
    $status = in_array($status, array('all', 'active', 'expired'), true) ? $status : 'all';
    $search = $this->db->link->real_escape_string(trim($search));
    $limit = max(1, (int)$limit);
    $offset = max(0, (int)$offset);

    $where = "WHERE 1=1";
    if ($category_id > 0) {
        $where .= " AND c.category_id = '$category_id'";
    }
    if ($status === 'active') {
        $where .= " AND c.deadline >= CURDATE()";
    } elseif ($status === 'expired') {
        $where .= " AND c.deadline < CURDATE()";
    }
    if ($search !== '') {
        $where .= " AND (c.title LIKE '%$search%' OR c.organization LIKE '%$search%')";
    }

    $query = "SELECT c.*, cat.category_name
              FROM tbl_circular c
              LEFT JOIN tbl_category cat ON c.category_id = cat.id
              $where
              ORDER BY c.id DESC
              LIMIT $limit OFFSET $offset";
    return $this->db->select($query);
}

public function getCircularById($id) {
    $id = (int)$id;
    if ($id <= 0) return false;

    $query = "SELECT * FROM tbl_circular WHERE id = '$id' LIMIT 1";
    return $this->db->select($query);
}

public function updateCircular($id, $data) {
    $id = (int)$id;
    if ($id <= 0) {
        return "<div class='p-4 mb-4 text-xs text-rose-700 bg-rose-100 rounded-xl font-bold'>সঠিক সার্কুলার নির্বাচন করা হয়নি।</div>";
    }

    $category_id  = (int)($data['category_id'] ?? 0);
    $title        = $this->db->link->real_escape_string(trim($data['title'] ?? ''));
    $organization = $this->db->link->real_escape_string(trim($data['organization'] ?? ''));
    $vacancy      = $this->db->link->real_escape_string(trim($data['vacancy'] ?? ''));
    $deadline     = $this->db->link->real_escape_string(trim($data['deadline'] ?? ''));
    $apply_url    = $this->db->link->real_escape_string(trim($data['apply_url'] ?? ''));
    $pdf_url      = $this->db->link->real_escape_string(trim($data['pdf_url'] ?? ''));

    if ($category_id <= 0 || $title === '' || $organization === '' || $deadline === '' || $apply_url === '') {
        return "<div class='p-4 mb-4 text-xs text-rose-700 bg-rose-100 rounded-xl font-bold'>আবশ্যকীয় ফিল্ডগুলো পূরণ করুন।</div>";
    }

    $query = "UPDATE tbl_circular SET
                category_id = '$category_id',
                title = '$title',
                organization = '$organization',
                vacancy = '$vacancy',
                deadline = '$deadline',
                apply_url = '$apply_url',
                pdf_url = '$pdf_url'
              WHERE id = '$id'";

    $updated = $this->db->update($query);
    if ($updated) {
        return "<div class='p-4 mb-4 text-xs text-emerald-700 bg-emerald-100 rounded-xl font-bold'>সার্কুলার সফলভাবে আপডেট হয়েছে!</div>";
    }
    return "<div class='p-4 mb-4 text-xs text-rose-700 bg-rose-100 rounded-xl font-bold'>সার্কুলার আপডেট করা যায়নি। ডাটাবেজ সংযোগ ও তথ্য যাচাই করুন।</div>";
}

public function deleteCircular($id) {
    $id = $this->db->link->real_escape_string($id);
    $query = "DELETE FROM tbl_circular WHERE id = '$id'";
    $delData = $this->db->delete($query);
    if ($delData) {
        return "<div class='p-4 mb-4 text-xs text-emerald-700 bg-emerald-100 rounded-xl font-bold'>সার্কুলার সফলভাবে মুছে ফেলা হয়েছে!</div>";
    } else {
        return "<div class='p-4 mb-4 text-xs text-rose-700 bg-rose-100 rounded-xl font-bold'>মুছে ফেলা সম্ভব হয়নি।</div>";
    }
}

public function getQuestionListCount($category_id = 0, $subject_id = 0, $search = '') {
    $category_id = (int)$category_id;
    $subject_id  = (int)$subject_id;
    $search      = $this->db->link->real_escape_string(trim($search));

    $where = "WHERE q.isDeleted = 0";
    if ($category_id > 0) $where .= " AND q.category_id = '$category_id'";
    if ($subject_id > 0)  $where .= " AND q.subject_id = '$subject_id'";
    if ($search !== '')   $where .= " AND q.ques LIKE '%$search%'";

    $query = "SELECT COUNT(*) AS total FROM tbl_ques q $where";
    $result = $this->db->select($query);

    if ($result) {
        $row = $result->fetch_assoc();
        return (int)($row['total'] ?? 0);
    }
    return 0;
}

public function getQuestionListPaginated($category_id = 0, $subject_id = 0, $search = '', $limit = 10, $offset = 0) {
    $category_id = (int)$category_id;
    $subject_id  = (int)$subject_id;
    $search      = $this->db->link->real_escape_string(trim($search));
    $limit       = max(1, (int)$limit);
    $offset      = max(0, (int)$offset);

    $where = "WHERE q.isDeleted = 0";
    if ($category_id > 0) $where .= " AND q.category_id = '$category_id'";
    if ($subject_id > 0)  $where .= " AND q.subject_id = '$subject_id'";
    if ($search !== '')   $where .= " AND q.ques LIKE '%$search%'";

    $query = "SELECT q.*, c.category_name, s.subject_name
              FROM tbl_ques q
              LEFT JOIN tbl_category c ON q.category_id = c.id
              LEFT JOIN tbl_subject s ON q.subject_id = s.id
              $where
              ORDER BY q.id DESC
              LIMIT $limit OFFSET $offset";
    return $this->db->select($query);
}

public function getEditableQuestionById($id) {
    $id = (int)$id;
    if ($id <= 0) return false;

    $query = "SELECT * FROM tbl_ques WHERE id = '$id' AND isDeleted = 0 LIMIT 1";
    $result = $this->db->select($query);
    if ($result && $result->num_rows > 0) {
        return $result->fetch_assoc();
    }
    return false;
}

public function getEditableAnswersByQuesId($quesId) {
    $quesId = (int)$quesId;
    if ($quesId <= 0) return false;

    $query = "SELECT * FROM tbl_ans WHERE quesNo = '$quesId' ORDER BY id ASC";
    return $this->db->select($query);
}

public function updateQuestionById($id, $data) {
    $id          = (int)$id;
    $category_id = (int)$this->fm->validation($data['category_id'] ?? 0);
    $subject_id  = (int)$this->fm->validation($data['subject_id'] ?? 0);
    $quesNo      = (int)$this->fm->validation($data['quesNo'] ?? 0);
    $ques        = mysqli_real_escape_string($this->db->link, trim($data['ques'] ?? ''));
    $hints       = isset($data['hints']) ? trim($data['hints']) : '';
    $rightAns    = (int)$this->fm->validation($data['rightAns'] ?? 0);

    $ans = array(
        1 => trim($data['ans1'] ?? ''),
        2 => trim($data['ans2'] ?? ''),
        3 => trim($data['ans3'] ?? ''),
        4 => trim($data['ans4'] ?? '')
    );

    if ($id <= 0 || $category_id <= 0 || $subject_id <= 0 || $ques === '') {
        return "<div class='p-4 mb-4 text-xs text-rose-700 bg-rose-100 rounded-xl font-bold'>ক্যাটাগরি, বিষয় এবং প্রশ্ন সঠিকভাবে পূরণ করুন!</div>";
    }

    $hintsSql = ($hints !== '')
        ? "'" . mysqli_real_escape_string($this->db->link, $hints) . "'"
        : "NULL";

    $updateQuesQuery = "UPDATE tbl_ques 
                        SET category_id = '$category_id', subject_id = '$subject_id', ques = '$ques', hints = $hintsSql 
                        WHERE id = '$id'";					
    $updatedQues = $this->db->update($updateQuesQuery);

    if ($updatedQues) {
        $this->db->delete("DELETE FROM tbl_ans WHERE quesNo = '$id'");

        foreach ($ans as $key => $ansName) {
            if ($ansName !== '') {
                $rAns = ($rightAns === $key) ? '1' : '0';
                $ansEscaped = mysqli_real_escape_string($this->db->link, $ansName);
                $ansQuery = "INSERT INTO tbl_ans(quesNo, rightAns, ans) VALUES('$id', '$rAns', '$ansEscaped')";
                $this->db->insert($ansQuery);
            }
        }

        return "<div class='p-4 mb-4 text-xs text-emerald-700 bg-emerald-100 rounded-xl font-bold'>প্রশ্ন ও অপশন সফলভাবে আপডেট হয়েছে!</div>";
    }

    return "<div class='p-4 mb-4 text-xs text-rose-700 bg-rose-100 rounded-xl font-bold'>প্রশ্ন আপডেট করা যায়নি!</div>";
}

// ইউজারের প্রোফাইল তথ্য আনা (tbl_user)
public function getUserProfileById($userid) {
    $userid = (int)$userid;
    if ($userid <= 0) return false;

    $query = "SELECT * FROM tbl_user WHERE userid = '$userid' LIMIT 1";
    $result = $this->db->select($query);
    if ($result && $result->num_rows > 0) {
        return $result->fetch_assoc();
    }
    return false;
}

// tbl_subscription থেকে Subscription Status ও Quantity আনা
public function getUserSubscriptionSummary($userid) {
    $userid = (int)$userid;
    $summary = array(
        'has_subscription' => false,
        'total_qty'        => 0,
        'active_qty'       => 0,
        'pending_qty'      => 0,
        'status_label'     => 'No Subscription'
    );

    if ($userid <= 0) {
        return $summary;
    }

    $query = "SELECT 
                COUNT(*) AS total_qty,
                SUM(CASE WHEN LOWER(TRIM(status)) = 'approved' AND (expire_date IS NULL OR expire_date >= NOW()) THEN 1 ELSE 0 END) AS active_qty,
                SUM(CASE WHEN LOWER(TRIM(status)) = 'pending' THEN 1 ELSE 0 END) AS pending_qty
              FROM tbl_subscription 
              WHERE user_id = '$userid'";

    $result = $this->db->select($query);
    if ($result && $result->num_rows > 0) {
        $row = $result->fetch_assoc();
        $totalQty   = (int)($row['total_qty'] ?? 0);
        $activeQty  = (int)($row['active_qty'] ?? 0);
        $pendingQty = (int)($row['pending_qty'] ?? 0);

        $summary['total_qty']   = $totalQty;
        $summary['active_qty']  = $activeQty;
        $summary['pending_qty'] = $pendingQty;

        if ($activeQty > 0) {
            $summary['has_subscription'] = true;
            $summary['status_label']     = 'Active Subscription';
        } elseif ($pendingQty > 0) {
            $summary['has_subscription'] = true;
            $summary['status_label']     = 'Pending Verification';
        } elseif ($totalQty > 0) {
            $summary['has_subscription'] = false;
            $summary['status_label']     = 'Expired / Inactive';
        } else {
            $summary['has_subscription'] = false;
            $summary['status_label']     = 'No Subscription';
        }
    }

    return $summary;
}

// প্রোফাইল আপডেট (name, email, mob_no, gender, picture)
public function updateUserProfileWithExtras($userid, $postData, $fileData) {
    $userid = (int)$userid;
    if ($userid <= 0) {
        return "<div class='p-3 mb-4 text-xs font-bold rounded-xl bg-rose-50 text-rose-700 border border-rose-200'>Invalid user!</div>";
    }

    $currentUser = $this->getUserProfileById($userid);
    if (!$currentUser) {
        return "<div class='p-3 mb-4 text-xs font-bold rounded-xl bg-rose-50 text-rose-700 border border-rose-200'>User not found!</div>";
    }

    $name   = mysqli_real_escape_string($this->db->link, trim($this->fm->validation($postData['name'] ?? ($currentUser['name'] ?? ''))));
    $email  = mysqli_real_escape_string($this->db->link, trim($this->fm->validation($postData['email'] ?? ($currentUser['email'] ?? ''))));
    $mob_no_raw = trim($this->fm->validation($postData['mob_no'] ?? ''));

    // খালি না হলে ১১ ডিজিটের বৈধ বাংলাদেশি মোবাইল নম্বর (013-019) যাচাই
    if ($mob_no_raw !== '' && !preg_match('/^01[3-9][0-9]{8}$/', $mob_no_raw)) {
        return "<div class='p-3 mb-4 text-xs font-bold rounded-xl bg-rose-50 text-rose-700 border border-rose-200'>সঠিক ১১ ডিজিটের মোবাইল নম্বর দিন (যেমন: 017XXXXXXXX)।</div>";
    }

    $mob_no = mysqli_real_escape_string($this->db->link, $mob_no_raw);
    $gender = mysqli_real_escape_string($this->db->link, trim($this->fm->validation($postData['gender'] ?? '')));

    $pictureName = $currentUser['picture'] ?? '';

    if (isset($fileData['picture']) && isset($fileData['picture']['error']) && $fileData['picture']['error'] === UPLOAD_ERR_OK) {
        $tmpName  = $fileData['picture']['tmp_name'];
        $origName = $fileData['picture']['name'];
        $ext      = strtolower(pathinfo($origName, PATHINFO_EXTENSION));
        $allowed  = array('jpg', 'jpeg', 'png', 'webp', 'gif');

        if (!in_array($ext, $allowed, true)) {
            return "<div class='p-3 mb-4 text-xs font-bold rounded-xl bg-rose-50 text-rose-700 border border-rose-200'>শুধুমাত্র JPG, JPEG, PNG, WEBP অথবা GIF ছবি আপলোড করুন।</div>";
        }

        $uploadDir = realpath(dirname(__FILE__) . '/../') . DIRECTORY_SEPARATOR . 'uploads' . DIRECTORY_SEPARATOR . 'users' . DIRECTORY_SEPARATOR;
        if (!is_dir($uploadDir)) {
            mkdir($uploadDir, 0777, true);
        }

        $newFileName = 'user_' . $userid . '_' . time() . '_' . mt_rand(1000, 9999) . '.' . $ext;
        $targetPath  = $uploadDir . $newFileName;

        if (move_uploaded_file($tmpName, $targetPath)) {
            if (!empty($pictureName)) {
                $oldPath = $uploadDir . basename($pictureName);
                if (is_file($oldPath)) {
                    @unlink($oldPath);
                }
            }
            $pictureName = $newFileName;
        } else {
            return "<div class='p-3 mb-4 text-xs font-bold rounded-xl bg-rose-50 text-rose-700 border border-rose-200'>ছবি আপলোড করতে সমস্যা হয়েছে।</div>";
        }
    }

    $picEscaped = mysqli_real_escape_string($this->db->link, $pictureName);

    $query = "UPDATE tbl_user 
              SET name = '$name', 
                  email = '$email', 
                  mob_no = '$mob_no', 
                  gender = '$gender', 
                  picture = '$picEscaped' 
              WHERE userid = '$userid'";

    $updated = $this->db->update($query);
    if ($updated) {
        return "<div class='p-3 mb-4 text-xs font-bold rounded-xl bg-emerald-50 text-emerald-700 border border-emerald-200'>প্রোফাইল সফলভাবে আপডেট হয়েছে!</div>";
    }

    return "<div class='p-3 mb-4 text-xs font-bold rounded-xl bg-rose-50 text-rose-700 border border-rose-200'>প্রোফাইল আপডেট করা যায়নি।</div>";
}

// ইউজারের পরীক্ষার রেকর্ড ফিল্টার ও পেজিনেশনসহ গণনা করার মেথড
public function getFilteredExamHistoryCount($userId, $category_id = 0, $subject_id = 0, $status = '', $search = '') {
    $userId      = (int)$userId;
    $category_id = (int)$category_id;
    $subject_id  = (int)$subject_id;
    $status      = trim($status);
    $search      = mysqli_real_escape_string($this->db->link, trim($search));

    $where = "WHERE h.user_id = '$userId'";
    if ($category_id > 0) {
        $where .= " AND h.category_id = '$category_id'";
    }
    if ($subject_id > 0) {
        $where .= " AND h.subject_id = '$subject_id'";
    }
    if ($status === 'Passed' || $status === 'Failed') {
        $safeStatus = mysqli_real_escape_string($this->db->link, $status);
        $where .= " AND h.status = '$safeStatus'";
    }
    if ($search !== '') {
        $where .= " AND (h.attempt_code LIKE '%$search%' OR c.category_name LIKE '%$search%' OR s.subject_name LIKE '%$search%')";
    }

    $query = "SELECT COUNT(*) AS total 
              FROM tbl_exam_history h 
              LEFT JOIN tbl_category c ON h.category_id = c.id 
              LEFT JOIN tbl_subject s ON h.subject_id = s.id 
              $where";

    $result = $this->db->select($query);
    if ($result) {
        $row = $result->fetch_assoc();
        return (int)($row['total'] ?? 0);
    }
    return 0;
}

// ইউজারের পরীক্ষার রেকর্ড ফিল্টার ও পেজিনেশনসহ আনার মেথড
public function getFilteredExamHistoryPaginated($userId, $category_id = 0, $subject_id = 0, $status = '', $search = '', $limit = 10, $offset = 0) {
    $userId      = (int)$userId;
    $category_id = (int)$category_id;
    $subject_id  = (int)$subject_id;
    $status      = trim($status);
    $search      = mysqli_real_escape_string($this->db->link, trim($search));
    $limit       = max(1, (int)$limit);
    $offset      = max(0, (int)$offset);

    $where = "WHERE h.user_id = '$userId'";
    if ($category_id > 0) {
        $where .= " AND h.category_id = '$category_id'";
    }
    if ($subject_id > 0) {
        $where .= " AND h.subject_id = '$subject_id'";
    }
    if ($status === 'Passed' || $status === 'Failed') {
        $safeStatus = mysqli_real_escape_string($this->db->link, $status);
        $where .= " AND h.status = '$safeStatus'";
    }
    if ($search !== '') {
        $where .= " AND (h.attempt_code LIKE '%$search%' OR c.category_name LIKE '%$search%' OR s.subject_name LIKE '%$search%')";
    }

    $query = "SELECT h.*, 
                     c.category_name, 
                     s.subject_name 
              FROM tbl_exam_history h 
              LEFT JOIN tbl_category c ON h.category_id = c.id 
              LEFT JOIN tbl_subject s ON h.subject_id = s.id 
              $where 
              ORDER BY h.id DESC 
              LIMIT $limit OFFSET $offset";

    return $this->db->select($query);
}

// ================= Category & Subject Management =================
public function updateCategory($id, $name) {
    $id = (int)$id;
    $name = trim($this->fm->validation($name));

    if ($id <= 0 || $name === '') {
        return array(false, "সঠিক ক্যাটাগরির নাম দিন!");
    }

    $safeName = mysqli_real_escape_string($this->db->link, $name);

    // ১. মূল ক্যাটাগরি টেবিল আপডেট
    $query = "UPDATE tbl_category SET category_name = '$safeName' WHERE id = '$id'";
    $updated = $this->db->update($query);

    if ($updated) {
        // ২. tbl_subscription টেবিলেও এই category_id অনুযায়ী exam_type আপডেট
        $subQuery = "UPDATE tbl_subscription SET exam_type = '$safeName' WHERE category_id = '$id'";
        $this->db->update($subQuery);

        return array(true, "ক্যাটাগরি এবং সাবস্ক্রিপশন টেবিল সফলভাবে আপডেট হয়েছে!");
    }

    return array(false, "ক্যাটাগরি আপডেট করা যায়নি!");
}

public function updateSubject($id, $name) {
    $id = (int)$id;
    $name = trim($this->db->link->real_escape_string($name));
    if ($id <= 0 || $name === '') return array(false, "সঠিক বিষয়ের নাম দিন।");

    $query = "UPDATE tbl_subject SET subject_name = '$name' WHERE id = '$id'";
    if ($this->db->update($query)) {
        return array(true, "বিষয় সফলভাবে আপডেট হয়েছে।");
    }
    return array(false, "বিষয় আপডেট করা যায়নি।");
}

private function getReferenceCount($table, $column, $id) {
    $id = (int)$id;
    $query = "SELECT COUNT(*) AS total FROM $table WHERE $column = '$id'";
    $result = $this->db->select($query);
    if (!$result) return false;
    $row = $result->fetch_assoc();
    return (int)($row['total'] ?? 0);
}

public function deleteCategorySafely($id) {
    $id = (int)$id;
    if ($id <= 0) return array(false, "সঠিক ক্যাটাগরি নির্বাচন করুন।");

    $references = array(
        array('tbl_ques', 'category_id'),
        array('tbl_circular', 'category_id'),
        array('tbl_exam_history', 'category_id'),
        array('tbl_subscription', 'category_id')
    );

    foreach ($references as $reference) {
        $count = $this->getReferenceCount($reference[0], $reference[1], $id);
        if ($count === false) {
            return array(false, "ব্যবহারের তথ্য যাচাই করা যায়নি। নিরাপত্তার জন্য ক্যাটাগরিটি মুছে ফেলা হয়নি।");
        }
        if ($count > 0) {
            return array(false, "এই ক্যাটাগরি {$count}টি রেকর্ডে ব্যবহৃত হচ্ছে। আগে সংশ্লিষ্ট রেকর্ডের Category পরিবর্তন করুন; তারপর Delete করতে পারবেন।");
        }
    }

    if ($this->db->delete("DELETE FROM tbl_category WHERE id = '$id'")) {
        return array(true, "ক্যাটাগরি সফলভাবে মুছে ফেলা হয়েছে।");
    }
    return array(false, "ক্যাটাগরি মুছে ফেলা যায়নি।");
}

public function deleteSubjectSafely($id) {
    $id = (int)$id;
    if ($id <= 0) return array(false, "সঠিক বিষয় নির্বাচন করুন।");

    $references = array(
        array('tbl_ques', 'subject_id'),
        array('tbl_exam_history', 'subject_id')
    );

    foreach ($references as $reference) {
        $count = $this->getReferenceCount($reference[0], $reference[1], $id);
        if ($count === false) {
            return array(false, "ব্যবহারের তথ্য যাচাই করা যায়নি। নিরাপত্তার জন্য বিষয়টি মুছে ফেলা হয়নি।");
        }
        if ($count > 0) {
            return array(false, "এই বিষয় {$count}টি রেকর্ডে ব্যবহৃত হচ্ছে। আগে সংশ্লিষ্ট রেকর্ডের Subject পরিবর্তন করুন; তারপর Delete করতে পারবেন।");
        }
    }

    if ($this->db->delete("DELETE FROM tbl_subject WHERE id = '$id'")) {
        return array(true, "বিষয় সফলভাবে মুছে ফেলা হয়েছে।");
    }
    return array(false, "বিষয় মুছে ফেলা যায়নি।");
}

}
?>
