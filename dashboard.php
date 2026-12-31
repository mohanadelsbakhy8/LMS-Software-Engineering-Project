<?php
session_start();
require_once __DIR__ . '/config/Database.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit();
}

if ($_SESSION['role'] === 'Member') {
    header("Location: member_portal.php");
    exit();
}

$db = Database::getInstance();
$stats = [
    'books' => (int)$db->query("SELECT COUNT(*) FROM books")->fetchColumn(),
    'members' => (int)$db->query("SELECT COUNT(*) FROM users WHERE role='Member'")->fetchColumn(),
    'active_loans' => (int)$db->query("SELECT COUNT(*) FROM loan_records WHERE loan_status='Active'")->fetchColumn(),
    'unpaid_fines' => (float)$db->query("SELECT COALESCE(SUM(amount),0) FROM fines WHERE status='Unpaid'")->fetchColumn(),
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>LMS - Staff Dashboard</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <div class="container">
        <h2>Staff Control Center</h2>
        <p>Welcome, <b><?= htmlspecialchars($_SESSION['name']) ?></b> | Role: <b>Staff</b></p>
        <div class="nav-bar">
            <a href="dashboard.php" class="btn secondary">Dashboard</a>
            <a href="borrow.php" class="btn">Borrowing & Returns</a>
            <a href="borrow.php#catalog" class="btn">Manage Catalog</a>
            <a href="borrow.php#members" class="btn">Manage Members</a>
            <a href="borrow.php#fines" class="btn">Fines & Billing</a>
            <a href="reports.php" class="btn success">Reports</a>
            <a href="actions/logout_action.php" class="btn danger">Logout</a>
        </div>

        <div class="grid-2">
            <div class="stat-box"><strong>Total Books</strong><br><?= $stats['books'] ?></div>
            <div class="stat-box"><strong>Members</strong><br><?= $stats['members'] ?></div>
            <div class="stat-box"><strong>Active Loans</strong><br><?= $stats['active_loans'] ?></div>
            <div class="stat-box"><strong>Unpaid Fines</strong><br>$<?= number_format($stats['unpaid_fines'], 2) ?></div>
        </div>
    </div>
</body>
</html>