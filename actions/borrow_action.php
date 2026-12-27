<?php
session_start();
require_once __DIR__ . '/../config/Database.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $memberId = (int)($_POST['member_id'] ?? 0);
    $bookId = (int)($_POST['book_id'] ?? 0);

    if (!$memberId || !$bookId) {
        $_SESSION['error'] = "Both Member and Book selection are required.";
        header("Location: ../borrow.php");
        exit();
    }

    $db = Database::getInstance();

    try {
        $db->beginTransaction();

        // 1. التحقق من صلاحية الحساب والحد الأقصى للإعارة (Max 5 Books)
        $memberStmt = $db->prepare("SELECT * FROM users WHERE user_id = :id AND role = 'Member'");
        $memberStmt->execute([':id' => $memberId]);
        $member = $memberStmt->fetch();

        if (!$member) {
            throw new Exception("Selected member record not found.");
        }

        $activeLoansStmt = $db->prepare("SELECT COUNT(*) FROM loan_records WHERE member_id = :id AND loan_status = 'Active'");
        $activeLoansStmt->execute([':id' => $memberId]);
        $activeCount = $activeLoansStmt->fetchColumn();

        if ($activeCount >= $member['max_loan_limit']) {
            throw new Exception("Member has reached maximum borrowing limit (5 books).");
        }

        // 2. التحقق من إتاحة الكتاب
        $bookStmt = $db->prepare("SELECT * FROM books WHERE book_id = :id");
        $bookStmt->execute([':id' => $bookId]);
        $book = $bookStmt->fetch();

        if (!$book || $book['status'] !== 'Available') {
            throw new Exception("Book is currently unavailable for borrowing.");
        }

        // 3. إنشاء سجل الإعارة وتحديد تاريخ الإرجاع (14 يوماً)
        $borrowDate = date('Y-m-d H:i:s');
        $dueDate = date('Y-m-d H:i:s', strtotime('+14 days'));

        $insertLoan = $db->prepare("INSERT INTO loan_records (member_id, book_id, borrow_date, due_date, loan_status) VALUES (:mid, :bid, :bdate, :ddate, 'Active')");
        $insertLoan->execute([
            ':mid' => $memberId,
            ':bid' => $bookId,
            ':bdate' => $borrowDate,
            ':ddate' => $dueDate
        ]);

        // 4. تحديث حالة الكتاب في الفهرس إلى Checked Out
        $updateBook = $db->prepare("UPDATE books SET status = 'Checked Out' WHERE book_id = :bid");
        $updateBook->execute([':bid' => $bookId]);

        $db->commit();
        $_SESSION['success'] = "Book borrowed successfully! Return Due Date: " . date('Y-m-d', strtotime($dueDate));
    } catch (Exception $e) {
        $db->rollBack();
        $_SESSION['error'] = "Transaction Error: " . $e->getMessage();
    }

    header("Location: ../borrow.php");
    exit();
}