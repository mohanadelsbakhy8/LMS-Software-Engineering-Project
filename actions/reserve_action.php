<?php
session_start();
require_once __DIR__ . '/../config/Database.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || ($_SESSION['role'] ?? '') !== 'Member') {
    header("Location: ../dashboard.php");
    exit();
}

$bookId = (int)($_POST['book_id'] ?? 0);
$memberId = (int)$_SESSION['user_id'];
$db = Database::getInstance();

$dup = $db->prepare("SELECT COUNT(*) FROM reservations WHERE member_id=? AND book_id=? AND status='Waiting'");
$dup->execute([$memberId, $bookId]);
if ((int)$dup->fetchColumn() > 0) {
    $_SESSION['error'] = "You already have an active reservation for this book.";
} else {
    $db->prepare("INSERT INTO reservations (member_id, book_id, created_at, status) VALUES (?, ?, ?, 'Waiting')")
    ->execute([$memberId, $bookId, date('Y-m-d H:i:s')]);
    $_SESSION['success'] = "Reservation placed in queue.";
}

header("Location: ../member_portal.php");
exit();