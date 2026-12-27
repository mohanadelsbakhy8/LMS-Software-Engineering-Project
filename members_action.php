<?php
session_start();
require_once __DIR__ . '/../config/Database.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || ($_SESSION['role'] ?? '') !== 'Staff') {
    header("Location: ../dashboard.php");
    exit();
}

$db = Database::getInstance();
$mode = $_POST['mode'] ?? '';

if ($mode === 'create') {
    try {
        $stmt = $db->prepare("INSERT INTO users (name, email, password, role, account_status, max_loan_limit) VALUES (?, ?, ?, ?, 'Active', 5)");
        $stmt->execute([
            trim($_POST['name']),
            trim($_POST['email']),
            password_hash($_POST['password'], PASSWORD_DEFAULT),
            $_POST['role'] === 'Staff' ? 'Staff' : 'Member',
        ]);
        $_SESSION['success'] = "Account registered.";
    } catch (Exception $e) {
        $_SESSION['error'] = "Registration failed: " . $e->getMessage();
    }
} elseif ($mode === 'status') {
    $stmt = $db->prepare("UPDATE users SET account_status=? WHERE user_id=?");
    $stmt->execute([$_POST['account_status'], (int)$_POST['user_id']]);
    $_SESSION['success'] = "Account status updated.";
}

header("Location: ../borrow.php#members");
exit();