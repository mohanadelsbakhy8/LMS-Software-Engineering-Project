<?php
session_start();
require_once __DIR__ . '/config/Database.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'Member') {
    header("Location: dashboard.php");
    exit();
}

$db = Database::getInstance();
$userId = (int)$_SESSION['user_id'];

$profileStmt = $db->prepare("SELECT user_id, name, email, role, account_status, max_loan_limit FROM users WHERE user_id = ?");
$profileStmt->execute([$userId]);
$profile = $profileStmt->fetch();

$activeLoansCountStmt = $db->prepare("SELECT COUNT(*) FROM loan_records WHERE member_id = ? AND loan_status = 'Active'");
$activeLoansCountStmt->execute([$userId]);
$activeLoansCount = (int)$activeLoansCountStmt->fetchColumn();

$q = trim($_GET['q'] ?? '');
$category = trim($_GET['category'] ?? '');

$sql = "SELECT * FROM books WHERE 1=1";
$params = [];
if ($q !== '') {
    $sql .= " AND (title LIKE ? OR author LIKE ? OR isbn LIKE ?)";
    $like = "%{$q}%";
    array_push($params, $like, $like, $like);
}
if ($category !== '' && $category !== 'All') {
    $sql .= " AND category = ?";
    $params[] = $category;
}
$booksStmt = $db->prepare($sql);
$booksStmt->execute($params);
$books = $booksStmt->fetchAll();

$categories = $db->query("SELECT DISTINCT category FROM books")->fetchAll(PDO::FETCH_COLUMN);

$loansStmt = $db->prepare("SELECT lr.*, b.title FROM loan_records lr JOIN books b ON lr.book_id = b.book_id WHERE lr.member_id = ? ORDER BY lr.loan_id DESC");
$loansStmt->execute([$userId]);
$loans = $loansStmt->fetchAll();

$finesStmt = $db->prepare("SELECT * FROM fines WHERE member_id = ? ORDER BY fine_id DESC");
$finesStmt->execute([$userId]);
$fines = $finesStmt->fetchAll();

$resStmt = $db->prepare("SELECT r.*, b.title FROM reservations r JOIN books b ON r.book_id = b.book_id WHERE r.member_id = ? AND r.status = 'Waiting'");
$resStmt->execute([$userId]);
$myReservations = $resStmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>LMS - Member Portal</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <div class="container">
        <h2>Member Self-Service Portal</h2>
        <div class="nav-bar">
            <a href="actions/logout_action.php" class="btn danger">Logout</a>
        </div>

        <?php if (!empty($_SESSION['success'])): ?>
            <div class="alert success"><?= htmlspecialchars($_SESSION['success']); unset($_SESSION['success']); ?></div>
        <?php endif; ?>
        <?php if (!empty($_SESSION['error'])): ?>
            <div class="alert error"><?= htmlspecialchars($_SESSION['error']); unset($_SESSION['error']); ?></div>
        <?php endif; ?>

        <h3>Member Profile</h3>
        <div class="grid-2">
            <div class="stat-box">
                <b>Name:</b> <?= htmlspecialchars($profile['name']) ?><br>
                <b>Email:</b> <?= htmlspecialchars($profile['email']) ?>
            </div>
            <div class="stat-box">
                <b>Status:</b> <span class="badge <?= strtolower($profile['account_status']) ?>"><?= htmlspecialchars($profile['account_status']) ?></span><br>
                <b>Loans:</b> <?= $activeLoansCount ?> / <?= (int)$profile['max_loan_limit'] ?>
            </div>
        </div>

        <h3>Catalog Search & Discovery</h3>
        <form method="GET" class="inline-form">
            <input type="text" name="q" value="<?= htmlspecialchars($q) ?>" placeholder="Search title, author, ISBN">
            <select name="category">
                <option value="All">All Categories</option>
                <?php foreach ($categories as $cat): ?>
                    <option value="<?= htmlspecialchars($cat) ?>" <?= $category === $cat ? 'selected' : '' ?>>
                        <?= htmlspecialchars($cat) ?>
                    </option>
                <?php endforeach; ?>
            </select>
            <button type="submit" class="btn">Search</button>
        </form>

        <table>
            <thead>
                <tr>
                    <th>Title</th>
                    <th>Author</th>
                    <th>ISBN</th>
                    <th>Category</th>
                    <th>Status</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($books as $b): ?>
                    <?php
                    $posStmt = $db->prepare("SELECT COUNT(*) FROM reservations WHERE book_id = ? AND status = 'Waiting'");
                    $posStmt->execute([$b['book_id']]);
                    $queueCount = (int)$posStmt->fetchColumn();
                    ?>
                    <tr>
                        <td><?= htmlspecialchars($b['title']) ?></td>
                        <td><?= htmlspecialchars($b['author']) ?></td>
                        <td><?= htmlspecialchars($b['isbn']) ?></td>
                        <td><?= htmlspecialchars($b['category']) ?></td>
                        <td>
                            <span class="badge <?= strtolower(str_replace(' ', '-', $b['status'])) ?>">
                                <?= htmlspecialchars($b['status']) ?>
                            </span>
                        </td>
                        <td>
                            <?php if ($b['status'] === 'Checked Out'): ?>
                                <form action="actions/reserve_action.php" method="POST" class="inline-form">
                                    <input type="hidden" name="book_id" value="<?= $b['book_id'] ?>">
                                    <button type="submit" class="btn warning">Reserve (Queue: <?= $queueCount ?>)</button>
                                </form>
                            <?php elseif ($b['status'] === 'Available'): ?>
                                <form action="actions/borrow_action.php" method="POST" class="inline-form">
                                    <input type="hidden" name="book_id" value="<?= $b['book_id'] ?>">
                                    <button type="submit" class="btn success">Borrow Book</button>
                                </form>
                            <?php else: ?>
                                —
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>

        <h3>Active Reservations & Queue Position</h3>
        <table>
            <thead>
                <tr>
                    <th>Book</th>
                    <th>Status</th>
                    <th>Queue Position</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($myReservations as $r): ?>
                    <?php
                    $ahead = $db->prepare("SELECT COUNT(*) FROM reservations WHERE book_id = ? AND status = 'Waiting' AND reservation_id <= ?");
                    $ahead->execute([$r['book_id'], $r['reservation_id']]);
                    ?>
                    <tr>
                        <td><?= htmlspecialchars($r['title']) ?></td>
                        <td><span class="badge waiting"><?= htmlspecialchars($r['status']) ?></span></td>
                        <td>#<?= (int)$ahead->fetchColumn() ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>

        <h3>Loan History</h3>
        <table>
            <thead>
                <tr>
                    <th>Book</th>
                    <th>Borrowed</th>
                    <th>Due Date</th>
                    <th>Returned</th>
                    <th>Status</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($loans as $l): ?>
                    <tr>
                        <td><?= htmlspecialchars($l['title']) ?></td>
                        <td><?= htmlspecialchars($l['borrow_date']) ?></td>
                        <td><?= htmlspecialchars(substr($l['due_date'], 0, 10)) ?></td>
                        <td><?= htmlspecialchars($l['return_date'] ?? '-') ?></td>
                        <td><span class="badge <?= strtolower($l['loan_status']) ?>"><?= htmlspecialchars($l['loan_status']) ?></span></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>

        <h3>Personal Fines</h3>
        <table>
            <thead>
                <tr>
                    <th>Reason</th>
                    <th>Amount</th>
                    <th>Status</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($fines as $f): ?>
                    <tr>
                        <td><?= htmlspecialchars($f['reason']) ?></td>
                        <td>$<?= number_format((float)$f['amount'], 2) ?></td>
                        <td><span class="badge <?= strtolower($f['status']) ?>"><?= htmlspecialchars($f['status']) ?></span></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</body>
</html>