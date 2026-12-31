<?php
session_start();
require_once __DIR__ . '/../config/Database.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: ../index.php");
    exit();
}

$email = trim($_POST['email'] ?? '');
$password = trim($_POST['password'] ?? '');

$db = Database::getInstance();
$stmt = $db->prepare("SELECT * FROM users WHERE email = ?");
$stmt->execute([$email]);
$user = $stmt->fetch();

if ($user && password_verify($password, $user['password'])) {
    if ($user['account_status'] === 'Suspended') {
        $_SESSION['error'] = "This account is suspended.";
        header("Location: ../index.php");
        exit();
    }
    $_SESSION['user_id'] = $user['user_id'];
    $_SESSION['name'] = $user['name'];
    $_SESSION['role'] = $user['role'];
    header("Location: ../dashboard.php");
    exit();
}

$_SESSION['error'] = "Invalid email or password credentials.";
header("Location: ../index.php");
exit();