<?php
session_start();
require_once __DIR__ . '/../config/Database.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || ($_SESSION['role'] ?? '') !== 'Staff') {
    header("Location: ../dashboard.php");
    exit();
}

$fineId = (int)($_POST['fine_id'] ?? 0);
$db = Database::getInstance();
$db->prepare("UPDATE fines SET status='Paid', paid_at=? WHERE fine_id=?")->execute([date('Y-m-d H:i:s'), $fineId]);
$_SESSION['success'] = "Fine marked as paid.";

header("Location: ../borrow.php#fines");
exit();