<?php
session_start();
require_once __DIR__ . '/../config/Database.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !isset($_SESSION['user_id'])) {
    header("Location: ../index.php");
    exit();
}

$role = $_SESSION['role'] ?? '';
if (!in_array($role, ['Staff', 'Member'], true)) {
    header("Location: ../dashboard.php");
    exit();
}

// إذا كان المستخدم Member يستعير لنفسه فقط، وإلا يُؤخذ member_id من النموذج للموظف
$memberId = ($role === 'Member')
    ? (int)$_SESSION['user_id']
    : (int)($_POST['member_id'] ?? 0);

$bookId = (int)($_POST['book_id'] ?? 0);
$redirectTo = ($role === 'Member') ? '../member_portal.php' : '../borrow.php';

if (!$memberId || !$bookId) {
    $_SESSION['error'] = "Both Member and Book selection are required.";
    header("Location: {$redirectTo}");
    exit();
}

$db = Database::getInstance();

try {
    $db->beginTransaction();

    // 1. التحقق من وجود العضو وأن حسابه Active
    $mStmt = $db->prepare("SELECT * FROM users WHERE user_id = ? AND role = 'Member'");
    $mStmt->execute([$memberId]);
    $member = $mStmt->fetch();
    if (!$member || $member['account_status'] !== 'Active') {
        throw new Exception("Member must exist and have Active status.");
    }

    // 2. التحقق من الحد الأقصى للإعارة
    $activeLoansStmt = $db->prepare("SELECT COUNT(*) FROM loan_records WHERE member_id = ? AND loan_status = 'Active'");
    $activeLoansStmt->execute([$memberId]);
    $activeCount = (int)$activeLoansStmt->fetchColumn();
    if ($activeCount >= (int)$member['max_loan_limit']) {
        throw new Exception("Member has reached maximum borrowing limit ({$member['max_loan_limit']} books).");
    }

    // 3. التحقق من توفر الكتاب
    $bStmt = $db->prepare("SELECT * FROM books WHERE book_id = ?");
    $bStmt->execute([$bookId]);
    $book = $bStmt->fetch();
    if (!$book || $book['status'] !== 'Available') {
        throw new Exception("Book is currently unavailable for borrowing.");
    }

    // 4. إنشاء سجل الإعارة وتحديث حالة الكتاب
    $now = date('Y-m-d H:i:s');
    $due = date('Y-m-d H:i:s', strtotime('+14 days'));

    $db->prepare("INSERT INTO loan_records (member_id, book_id, borrow_date, due_date, loan_status) VALUES (?, ?, ?, ?, 'Active')")
        ->execute([$memberId, $bookId, $now, $due]);

    $db->prepare("UPDATE books SET status = 'Checked Out' WHERE book_id = ?")
        ->execute([$bookId]);

    $db->commit();
    $_SESSION['success'] = "Book borrowed successfully! Return Due Date: " . substr($due, 0, 10);
} catch (Exception $e) {
    if ($db->inTransaction()) {
        $db->rollBack();
    }
    $_SESSION['error'] = "Transaction Error: " . $e->getMessage();
}

header("Location: {$redirectTo}");
exit();