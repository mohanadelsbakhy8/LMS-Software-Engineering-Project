<?php
session_start();
require_once __DIR__ . '/../config/Database.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || ($_SESSION['role'] ?? '') !== 'Staff') {
    header("Location: ../dashboard.php");
    exit();
}

$loanId = (int)($_POST['loan_id'] ?? 0);
$db = Database::getInstance();

try {
    $db->beginTransaction();
    $stmt = $db->prepare("SELECT * FROM loan_records WHERE loan_id = ? AND loan_status = 'Active'");
    $stmt->execute([$loanId]);
    $loan = $stmt->fetch();
    if (!$loan) {
        throw new Exception("Active loan not found.");
    }

    $now = date('Y-m-d H:i:s');
    $db->prepare("UPDATE loan_records SET loan_status='Returned', return_date=? WHERE loan_id=?")->execute([$now, $loanId]);

    $daysLate = max(0, (int)floor((strtotime($now) - strtotime($loan['due_date'])) / 86400));
    if ($daysLate > 0) {
        $fineAmount = $daysLate * 1.5;
        $db->prepare("INSERT INTO fines (member_id, loan_id, amount, reason, status, created_at) VALUES (?, ?, ?, ?, 'Unpaid', ?)")
           ->execute([$loan['member_id'], $loanId, $fineAmount, "Overdue return ({$daysLate} days)", $now]);
    }

    $resStmt = $db->prepare("SELECT * FROM reservations WHERE book_id = ? AND status = 'Waiting' ORDER BY reservation_id ASC LIMIT 1");
    $resStmt->execute([$loan['book_id']]);
    $nextRes = $resStmt->fetch();

    if ($nextRes) {
        $db->prepare("UPDATE books SET status='Reserved' WHERE book_id=?")->execute([$loan['book_id']]);
    } else {
        $db->prepare("UPDATE books SET status='Available' WHERE book_id=?")->execute([$loan['book_id']]);
    }

    $db->commit();
    $_SESSION['success'] = $daysLate > 0 ? "Returned with overdue fine: $" . number_format($daysLate * 1.5, 2) : "Returned successfully.";
} catch (Exception $e) {
    $db->rollBack();
    $_SESSION['error'] = $e->getMessage();
}

header("Location: ../borrow.php");
exit();