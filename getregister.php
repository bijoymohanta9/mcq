<?php
$filepath = realpath(dirname(__FILE__));
include_once ($filepath.'/classes/User.php');
$usr = new User();

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
	$name     = $_POST['name'] ?? '';
	$username = $_POST['username'] ?? '';
	$password = $_POST['password'] ?? '';
	$email    = $_POST['email'] ?? '';
	$phone    = $_POST['phone'] ?? ($_POST['mobile'] ?? '');

	$userregi = $usr->userRegistration($name, $username, $password, $email, $phone);
}
?>