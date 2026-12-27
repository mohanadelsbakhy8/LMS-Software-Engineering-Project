<?php
session_start();
require_once __DIR__ . '/config/Database.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'Staff') {
    header("Location: dashboard.php");
    exit();
}

$db = Database::getInstance();
$totalLoans = (int)$db->query("SELECT COUNT(*) FROM loan_records")->fetchColumn();
$paidFines = (float)$db->query("SELECT COALESCE(SUM(amount),0) FROM fines WHERE status='Paid'")->fetchColumn();
$topBooks = $db->query("SELECT b.title, COUNT(lr.loan_id) AS borrow_count FROM books b LEFT JOIN loan_records lr ON b.book_id=lr.book_id GROUP BY b.book_id ORDER BY borrow_count DESC")->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>LMS - Reports</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <div class="container">
        <h2>Administrative Reports</h2>
        <div class="nav-bar">
            <a href="dashboard.php" class="btn secondary">← Dashboard</a>
            <a href="borrow.php" class="btn">Operations</a>
            <a href="actions/logout_action.php" class="btn danger">Logout</a>
        </div>
        <div class="grid-2">
            <div class="stat-box"><b>Total Circulation Loans:</b> <?= $totalLoans ?></div>
            <div class="stat-box"><b>Total Collected Fines:</b> $<?= number_format($paidFines, 2) ?></div>
        </div>
        <h3>Most Requested Books</h3>
        <table>
            <thead><tr><th>Book</th><th>Total Loans</th></tr></thead>
            <tbody>
                <?php foreach ($topBooks as $tb): ?>
                    <tr><td><?= htmlspecialchars($tb['title']) ?></td><td><?= (int)$tb['borrow_count'] ?></td></tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</body>
</html>