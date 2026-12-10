<?php
/*include_once 'functions.php'; //include functions
$check = new Login;
$check->SessionCheck();
$check->UserType();

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}*/
require_once __DIR__ . '/session_config.php';

require_once 'connect.php';
require_once 'functions.php';

$check = new Login();

if ($check->SessionCheck()) {
    $check->UserType();
} else {
    header("Location: ../index.php");
    exit;
}
?>
