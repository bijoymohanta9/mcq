<?php
header('Content-Type: application/json; charset=utf-8');
$filepath = realpath(dirname(__FILE__));
include_once ($filepath . '/lib/Session.php');
Session::init();
include_once ($filepath . '/lib/Database.php');
$db = new Database();

$action = isset($_POST['action']) ? trim($_POST['action']) : '';

if ($action === 'send_otp') {
    $email = isset($_POST['email']) ? trim($_POST['email']) : '';
    if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        echo json_encode(['status' => 'error', 'message' => 'সঠিক ইমেইল ঠিকানা দিন।']);
        exit();
    }

    $safeEmail = mysqli_real_escape_string($db->link, $email);
    $chk = $db->select("SELECT userid, name FROM tbl_user WHERE email = '$safeEmail' LIMIT 1");
    if (!$chk || $chk->num_rows === 0) {
        echo json_encode(['status' => 'error', 'message' => 'এই ইমেইল দিয়ে কোনো অ্যাকাউন্ট পাওয়া যায়নি।']);
        exit();
    }

    $otpCode = (string)random_int(100000, 999999);
    Session::set("pwd_reset_email", strtolower($email));
    Session::set("pwd_reset_otp", $otpCode);
    Session::set("pwd_reset_otp_exp", time() + 600); // 10 minutes
    Session::set("pwd_reset_verified", false);

    $subject = "JobSheba Password Reset OTP";
    $body = "আপনার পাসওয়ার্ড রিসেটের OTP কোড হলো: " . $otpCode . "\nএই কোডটি ১০ মিনিট পর্যন্ত কার্যকর থাকবে।";
    $headers = "From: no-reply@jobsheba.com\r\nContent-Type: text/plain; charset=UTF-8";
    $mailSent = @mail($email, $subject, $body, $headers);

    if ($mailSent) {
        echo json_encode(['status' => 'ok', 'message' => 'আপনার ইমেইলে ৬-সংখ্যার OTP পাঠানো হয়েছে।']);
    } else {
        // Localhost / XAMPP fallback when SMTP mail is not configured
        echo json_encode([
            'status' => 'ok',
            'message' => 'লোকাল সার্ভার মোড: আপনার OTP কোড হলো <strong>' . $otpCode . '</strong> (লাইভ সার্ভারে মেইল সরাসরি ইমেইলে যাবে)।'
        ]);
    }
    exit();
}

if ($action === 'verify_otp') {
    $email = strtolower(trim($_POST['email'] ?? ''));
    $otp   = trim($_POST['otp'] ?? '');

    $sessEmail = strtolower((string)Session::get("pwd_reset_email"));
    $sessOtp   = (string)Session::get("pwd_reset_otp");
    $exp       = (int)Session::get("pwd_reset_otp_exp");

    if ($sessEmail === '' || $sessOtp === '' || time() > $exp) {
        echo json_encode(['status' => 'error', 'message' => 'OTP মেয়াদোত্তীর্ণ হয়েছে বা পাঠানো হয়নি। আবার OTP পাঠান।']);
        exit();
    }

    if ($email !== $sessEmail || $otp !== $sessOtp) {
        echo json_encode(['status' => 'error', 'message' => 'ভুল OTP কোড! সঠিক ৬-সংখ্যার কোড দিন।']);
        exit();
    }

    Session::set("pwd_reset_verified", true);
    echo json_encode(['status' => 'ok', 'message' => 'OTP সফলভাবে ভেরিফাই হয়েছে! এখন নতুন পাসওয়ার্ড দিন।']);
    exit();
}

if ($action === 'reset_password') {
    $email   = strtolower(trim($_POST['email'] ?? ''));
    $newPass = trim($_POST['new_password'] ?? '');

    $sessEmail = strtolower((string)Session::get("pwd_reset_email"));
    $verified  = (bool)Session::get("pwd_reset_verified");

    if (!$verified || $email === '' || $email !== $sessEmail) {
        echo json_encode(['status' => 'error', 'message' => 'পাসওয়ার্ড পরিবর্তনের আগে অবশ্যই ইমেইল OTP ভেরিফাই করতে হবে!']);
        exit();
    }

    if (strlen($newPass) < 4) {
        echo json_encode(['status' => 'error', 'message' => 'পাসওয়ার্ড অন্তত ৪ অক্ষরের হতে হবে।']);
        exit();
    }

    $safeEmail = mysqli_real_escape_string($db->link, $email);
    $newHash   = md5($newPass);
    $upd       = $db->update("UPDATE tbl_user SET password = '$newHash' WHERE email = '$safeEmail'");

    if ($upd) {
        Session::set("pwd_reset_email", null);
        Session::set("pwd_reset_otp", null);
        Session::set("pwd_reset_otp_exp", null);
        Session::set("pwd_reset_verified", false);
        echo json_encode(['status' => 'ok', 'message' => 'পাসওয়ার্ড সফলভাবে পরিবর্তন হয়েছে! এখন লগইন করুন।']);
    } else {
        echo json_encode(['status' => 'error', 'message' => 'পাসওয়ার্ড আপডেট করা যায়নি।']);
    }
    exit();
}

echo json_encode(['status' => 'error', 'message' => 'Invalid request.']);
