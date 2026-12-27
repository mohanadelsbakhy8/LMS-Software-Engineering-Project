<?php
session_start();
require_once __DIR__ . '/../config/Database.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $password = trim($_POST['password'] ?? '');

    if (empty($email) || empty($password)) {
        $_SESSION['error'] = "Please provide both email and password.";
        header("Location: ../index.php");
        exit();
    }

    $db = Database::getInstance();
    $stmt = $db->prepare("SELECT * FROM users WHERE email = :email");
    $stmt->execute([':email' => $email]);
    $user = $stmt->fetch();

    // التحقق من صحة المستخدم وتطابق كلمة المرور المشفّرة
    if ($user && password_verify($password, $user['password'])) {
        $_SESSION['user_id'] = $user['user_id'];
        $_SESSION['name'] = $user['name'];
        $_SESSION['role'] = $user['role'];
        
        header("Location: ../dashboard.php");
        exit();
    } else {
        $_SESSION['error'] = "Invalid email or password credentials.";
        header("Location: ../index.php");
        exit();
    }
}
