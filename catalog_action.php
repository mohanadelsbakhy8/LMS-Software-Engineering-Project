<?php
session_start();
require_once __DIR__ . '/../config/Database.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || ($_SESSION['role'] ?? '') !== 'Staff') {
    header("Location: ../dashboard.php");
    exit();
}

$db = Database::getInstance();
$mode = $_POST['mode'] ?? '';

if ($mode === 'add') {
    try {
        $stmt = $db->prepare("INSERT INTO books (title, author, isbn, category, status) VALUES (?, ?, ?, ?, 'Available')");
        $stmt->execute([trim($_POST['title']), trim($_POST['author']), trim($_POST['isbn']), trim($_POST['category'])]);
        $_SESSION['success'] = "Book added to catalog.";
    } catch (Exception $e) {
        $_SESSION['error'] = "Failed to add book: " . $e->getMessage();
    }
} elseif ($mode === 'status') {
    $stmt = $db->prepare("UPDATE books SET status=? WHERE book_id=?");
    $stmt->execute([$_POST['status'], (int)$_POST['book_id']]);
    $_SESSION['success'] = "Book status updated.";
}

header("Location: ../borrow.php#catalog");
exit();