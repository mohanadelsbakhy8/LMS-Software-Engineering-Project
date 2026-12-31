<?php
require_once __DIR__ . '/../config/Database.php';
require_once __DIR__ . '/../entities/Book.php';
require_once __DIR__ . '/../entities/User.php';

class BorrowControl {
    private PDO $db;

    public function __construct(?PDO $db = null) {
        $this->db = $db ?? Database::getInstance();
    }

    public function borrowBook(int $memberId, int $bookId): string {
        if ($memberId <= 0 || $bookId <= 0) {
            throw new InvalidArgumentException("Both Member and Book selection are required.");
        }

        $this->db->beginTransaction();
        try {
            $mStmt = $this->db->prepare("SELECT * FROM users WHERE user_id = ? AND role = 'Member'");
            $mStmt->execute([$memberId]);
            $mRow = $mStmt->fetch();
            if (!$mRow) {
                throw new RuntimeException("Member must exist.");
            }

            $member = new User(
                (int)$mRow['user_id'],
                (string)$mRow['name'],
                (string)$mRow['email'],
                (string)$mRow['role'],
                (string)$mRow['account_status'],
                (int)$mRow['max_loan_limit']
            );

            $activeLoansStmt = $this->db->prepare(
                "SELECT COUNT(*) FROM loan_records WHERE member_id = ? AND loan_status = 'Active'"
            );
            $activeLoansStmt->execute([$memberId]);
            $activeCount = (int)$activeLoansStmt->fetchColumn();

            if (!$member->canBorrow($activeCount)) {
                throw new RuntimeException("Member must be Active and below borrowing limit ({$member->maxLoanLimit}).");
            }

            $bStmt = $this->db->prepare("SELECT * FROM books WHERE book_id = ?");
            $bStmt->execute([$bookId]);
            $bRow = $bStmt->fetch();
            if (!$bRow) {
                throw new RuntimeException("Book not found.");
            }

            $book = new Book(
                (int)$bRow['book_id'],
                (string)$bRow['title'],
                (string)$bRow['author'],
                (string)$bRow['isbn'],
                (string)$bRow['category'],
                (string)$bRow['status']
            );

            if (!$book->isAvailable()) {
                throw new RuntimeException("Book is currently unavailable for borrowing.");
            }

            $now = date('Y-m-d H:i:s');
            $due = date('Y-m-d H:i:s', strtotime('+14 days'));

            $this->db->prepare(
                "INSERT INTO loan_records (member_id, book_id, borrow_date, due_date, loan_status) VALUES (?, ?, ?, ?, 'Active')"
            )->execute([$memberId, $bookId, $now, $due]);

            $this->db->prepare("UPDATE books SET status = 'Checked Out' WHERE book_id = ?")
                ->execute([$bookId]);

            $this->db->commit();
            return substr($due, 0, 10);
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }
}