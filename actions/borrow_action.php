<?php
session_start();
require_once __DIR__ . '/../controls/BorrowControl.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !isset($_SESSION['user_id'])) {
    header("Location: ../index.php");
    exit();
}

$role = $_SESSION['role'] ?? '';
if (!in_array($role, ['Staff', 'Member'], true)) {
    header("Location: ../dashboard.php");
    exit();
}

$memberId = ($role === 'Member')
    ? (int)$_SESSION['user_id']
    : (int)($_POST['member_id'] ?? 0);
$bookId = (int)($_POST['book_id'] ?? 0);
$redirectTo = ($role === 'Member') ? '../member_portal.php' : '../borrow.php';

try {
    $control = new BorrowControl();
    $dueDate = $control->borrowBook($memberId, $bookId);
    $_SESSION['success'] = "Book borrowed successfully! Return Due Date: {$dueDate}";
} catch (Throwable $e) {
    $_SESSION['error'] = "Transaction Error: " . $e->getMessage();
}

header("Location: {$redirectTo}");
exit();