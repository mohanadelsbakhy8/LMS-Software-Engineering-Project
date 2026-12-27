<?php
session_start();
if (isset($_SESSION['user_id'])) {
    header("Location: dashboard.php");
    exit();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>LMS - Login</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <div class="container">
        <h2>Library Management System</h2>
        <h3>User Login (UC-0: Authenticate User)</h3>
        <?php if (!empty($_SESSION['error'])): ?>
            <div class="alert error"><?= htmlspecialchars($_SESSION['error']); unset($_SESSION['error']); ?></div>
        <?php endif; ?>
        <form action="actions/login_action.php" method="POST">
            <div class="form-group">
                <label>Email Address:</label>
                <input type="email" name="email" required placeholder="e.g. staff@lms.edu">
            </div>
            <div class="form-group">
                <label>Password:</label>
                <input type="password" name="password" required placeholder="Enter your password">
            </div>
            <button type="submit" class="btn">Login</button>
        </form>
        <p class="hint">
            Demo Users:<br>
            Staff: <b>staff@lms.edu</b> | Pass: <b>password123</b><br>
            Member: <b>member@lms.edu</b> | Pass: <b>password123</b>
        </p>
    </div>
</body>
</html>