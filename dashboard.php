<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>LMS - Dashboard</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <div class="container card">
        <h2>Welcome, <?= htmlspecialchars($_SESSION['name']) ?>!</h2>
        <p>Logged in as Role: <strong><?= htmlspecialchars($_SESSION['role']) ?></strong></p>
        <hr>
        
        <h3>Implemented System Features:</h3>
        <ul>
            <li><a href="borrow.php" class="btn">UC-3: Process Borrow Book</a></li>
        </ul>
        
        <br>
        <a href="actions/logout_action.php" class="btn danger">Logout</a>
    </div>
</body>
</html>
