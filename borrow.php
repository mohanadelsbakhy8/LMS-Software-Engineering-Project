<?php
session_start();
require_once __DIR__ . '/config/Database.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'Staff') {
    header("Location: dashboard.php");
    exit();
}

$db = Database::getInstance();
$books = $db->query("SELECT * FROM books ORDER BY book_id ASC")->fetchAll();
$members = $db->query("SELECT * FROM users WHERE role = 'Member' ORDER BY user_id ASC")->fetchAll();
$activeLoans = $db->query("SELECT lr.*, u.name AS member_name, b.title FROM loan_records lr JOIN users u ON lr.member_id=u.user_id JOIN books b ON lr.book_id=b.book_id WHERE lr.loan_status='Active'")->fetchAll();
$fines = $db->query("SELECT f.*, u.name AS member_name FROM fines f JOIN users u ON f.member_id=u.user_id ORDER BY f.fine_id DESC")->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>LMS - Staff Operations</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <div class="container">
        <h2>Staff Circulation & Management</h2>
        <div class="nav-bar">
            <a href="dashboard.php" class="btn secondary">← Dashboard</a>
            <a href="reports.php" class="btn success">Reports</a>
            <a href="actions/logout_action.php" class="btn danger">Logout</a>
        </div>

        <?php if (!empty($_SESSION['success'])): ?>
            <div class="alert success"><?= htmlspecialchars($_SESSION['success']); unset($_SESSION['success']); ?></div>
        <?php endif; ?>
        <?php if (!empty($_SESSION['error'])): ?>
            <div class="alert error"><?= htmlspecialchars($_SESSION['error']); unset($_SESSION['error']); ?></div>
        <?php endif; ?>

        <h3>UC-3: Borrow Book</h3>
        <form action="actions/borrow_action.php" method="POST" class="inline-form">
            <select name="member_id" required>
                <option value="">-- Member --</option>
                <?php foreach ($members as $m): ?>
                    <option value="<?= $m['user_id'] ?>"><?= htmlspecialchars($m['name']) ?> (<?= $m['account_status'] ?>)</option>
                <?php endforeach; ?>
            </select>
            <select name="book_id" required>
                <option value="">-- Available Book --</option>
                <?php foreach ($books as $b): ?>
                    <option value="<?= $b['book_id'] ?>" <?= $b['status'] !== 'Available' ? 'disabled' : '' ?>>
                        <?= htmlspecialchars($b['title']) ?> [<?= $b['status'] ?>]
                    </option>
                <?php endforeach; ?>
            </select>
            <button type="submit" class="btn">Execute Borrowing</button>
        </form>

        <h3>Active Loans & Returns</h3>
        <table>
            <thead><tr><th>Loan</th><th>Member</th><th>Book</th><th>Due Date</th><th>Action</th></tr></thead>
            <tbody>
                <?php foreach ($activeLoans as $l): ?>
                    <tr>
                        <td>#<?= $l['loan_id'] ?></td>
                        <td><?= htmlspecialchars($l['member_name']) ?></td>
                        <td><?= htmlspecialchars($l['title']) ?></td>
                        <td><?= htmlspecialchars(substr($l['due_date'], 0, 10)) ?></td>
                        <td>
                            <form action="actions/return_action.php" method="POST" class="inline-form">
                                <input type="hidden" name="loan_id" value="<?= $l['loan_id'] ?>">
                                <button type="submit" class="btn success">Return Book</button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>

        <h3 id="catalog">Manage Book Catalog</h3>
        <form action="actions/catalog_action.php" method="POST" class="inline-form">
            <input type="hidden" name="mode" value="add">
            <input type="text" name="title" placeholder="Title" required>
            <input type="text" name="author" placeholder="Author" required>
            <input type="text" name="isbn" placeholder="ISBN" required>
            <input type="text" name="category" placeholder="Category" required>
            <button type="submit" class="btn">Add Book</button>
        </form>
        <table>
            <thead><tr><th>ID</th><th>Title</th><th>Category</th><th>Status</th><th>Update Status</th></tr></thead>
            <tbody>
                <?php foreach ($books as $b): ?>
                    <tr>
                        <td><?= $b['book_id'] ?></td>
                        <td><?= htmlspecialchars($b['title']) ?></td>
                        <td><?= htmlspecialchars($b['category']) ?></td>
                        <td><span class="badge <?= strtolower(str_replace(' ', '-', $b['status'])) ?>"><?= $b['status'] ?></span></td>
                        <td>
                            <form action="actions/catalog_action.php" method="POST" class="inline-form">
                                <input type="hidden" name="mode" value="status">
                                <input type="hidden" name="book_id" value="<?= $b['book_id'] ?>">
                                <select name="status">
                                    <?php foreach (['Available', 'Checked Out', 'Reserved'] as $st): ?>
                                        <option value="<?= $st ?>" <?= $b['status'] === $st ? 'selected' : '' ?>><?= $st ?></option>
                                    <?php endforeach; ?>
                                </select>
                                <button type="submit" class="btn secondary">Save</button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>

        <h3 id="members">Manage Member Accounts</h3>
        <form action="actions/members_action.php" method="POST" class="inline-form">
            <input type="hidden" name="mode" value="create">
            <input type="text" name="name" placeholder="Full Name" required>
            <input type="email" name="email" placeholder="Email" required>
            <input type="password" name="password" placeholder="Password" required>
            <select name="role"><option value="Member">Member</option><option value="Staff">Staff</option></select>
            <button type="submit" class="btn">Register User</button>
        </form>
        <table>
            <thead><tr><th>Name</th><th>Email</th><th>Role</th><th>Status</th><th>Change Status</th></tr></thead>
            <tbody>
                <?php foreach ($members as $m): ?>
                    <tr>
                        <td><?= htmlspecialchars($m['name']) ?></td>
                        <td><?= htmlspecialchars($m['email']) ?></td>
                        <td><?= $m['role'] ?></td>
                        <td><span class="badge <?= strtolower($m['account_status']) ?>"><?= $m['account_status'] ?></span></td>
                        <td>
                            <form action="actions/members_action.php" method="POST" class="inline-form">
                                <input type="hidden" name="mode" value="status">
                                <input type="hidden" name="user_id" value="<?= $m['user_id'] ?>">
                                <select name="account_status">
                                    <?php foreach (['Active', 'Suspended', 'Hold'] as $as): ?>
                                        <option value="<?= $as ?>" <?= $m['account_status'] === $as ? 'selected' : '' ?>><?= $as ?></option>
                                    <?php endforeach; ?>
                                </select>
                                <button type="submit" class="btn secondary">Update</button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>

        <h3 id="fines">Fines & Billing Management</h3>
        <table>
            <thead><tr><th>Member</th><th>Reason</th><th>Amount</th><th>Status</th><th>Action</th></tr></thead>
            <tbody>
                <?php foreach ($fines as $f): ?>
                    <tr>
                        <td><?= htmlspecialchars($f['member_name']) ?></td>
                        <td><?= htmlspecialchars($f['reason']) ?></td>
                        <td>$<?= number_format((float)$f['amount'], 2) ?></td>
                        <td><span class="badge <?= strtolower($f['status']) ?>"><?= $f['status'] ?></span></td>
                        <td>
                            <?php if ($f['status'] === 'Unpaid'): ?>
                                <form action="actions/fines_action.php" method="POST" class="inline-form">
                                    <input type="hidden" name="fine_id" value="<?= $f['fine_id'] ?>">
                                    <button type="submit" class="btn success">Mark Paid</button>
                                </form>
                            <?php else: ?>
                                Paid
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</body>
</html>