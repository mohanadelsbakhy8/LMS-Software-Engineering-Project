<?php
session_start();
require_once __DIR__ . '/../controls/CatalogControl.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || ($_SESSION['role'] ?? '') !== 'Staff') {
    header("Location: ../dashboard.php");
    exit();
}

$control = new CatalogControl();
$mode = $_POST['mode'] ?? '';

try {
    if ($mode === 'add') {
        $control->addBook(
            (string)($_POST['title'] ?? ''),
            (string)($_POST['author'] ?? ''),
            (string)($_POST['isbn'] ?? ''),
            (string)($_POST['category'] ?? '')
        );
        $_SESSION['success'] = "Book added to catalog.";
    } elseif ($mode === 'status') {
        $control->updateStatus((int)($_POST['book_id'] ?? 0), (string)($_POST['status'] ?? ''));
        $_SESSION['success'] = "Book status updated.";
    } else {
        $_SESSION['error'] = "Invalid catalog operation.";
    }
} catch (Throwable $e) {
    $_SESSION['error'] = "Catalog Error: " . $e->getMessage();
}

header("Location: ../borrow.php#catalog");
exit();