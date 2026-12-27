<?php
session_start();
require_once __DIR__ . '/config/Database.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit();
}

$db = Database::getInstance();
$books = $db->query("SELECT * FROM books")->fetchAll();
$members = $db->query("SELECT * FROM users WHERE role = 'Member'")->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>LMS - Borrow Book</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <div class="container card">
        <h2>UC-3: Borrow Book Transaction</h2>
        <a href="dashboard.php">← Back to Dashboard</a>
        <br><br>

        <?php if (isset($_SESSION['success'])): ?>
            <div class="alert success"><?= $_SESSION['success']; unset($_SESSION['success']); ?></div>
        <?php endif; ?>
        <?php if (isset($_SESSION['error'])): ?>
            <div class="alert error"><?= $_SESSION['error']; unset($_SESSION['error']); ?></div>
        <?php endif; ?>

        <form action="actions/borrow_action.php" method="POST">
            <div class="form-group">
                <label>Select Library Member:</label>
                <select name="member_id" required>
                    <option value="">-- Choose Member --</option>
                    <?php foreach ($members as $m): ?>
                        <option value="<?= $m['user_id'] ?>"><?= htmlspecialchars($m['name']) ?> (ID: <?= $m['user_id'] ?>)</option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="form-group">
                <label>Select Book to Borrow:</label>
                <select name="book_id" required>
                    <option value="">-- Choose Book --</option>
                    <?php foreach ($books as $b): ?>
                        <option value="<?= $b['book_id'] ?>" <?= $b['status'] !== 'Available' ? 'disabled' : '' ?>>
                            <?= htmlspecialchars($b['title']) ?> [Status: <?= $b['status'] ?>]
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <button type="submit" class="btn">Execute Borrowing</button>
        </form>

        <h3>Book Catalog Availability:</h3>
        <table>
            <thead>
                <tr>
                    <th>ID</th><th>Title</th><th>Author</th><th>Status</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($books as $b): ?>
                    <tr>
                        <td><?= $b['book_id'] ?></td>
                        <td><?= htmlspecialchars($b['title']) ?></td>
                        <td><?= htmlspecialchars($b['author']) ?></td>
                        <td><span class="badge <?= strtolower(str_replace(' ', '-', $b['status'])) ?>"><?= $b['status'] ?></span></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</body>
</html>
