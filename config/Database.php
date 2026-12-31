<?php
class Database {
    private static ?PDO $instance = null;

    public static function getInstance(): PDO {
        if (self::$instance === null) {
            try {
                $dbPath = __DIR__ . '/../database.sqlite';
                self::$instance = new PDO("sqlite:" . $dbPath);
                self::$instance->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
                self::$instance->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
                self::$instance->exec("PRAGMA foreign_keys = ON;");
                self::initializeDatabase();
            } catch (PDOException $e) {
                die("Database Connection Error: " . htmlspecialchars($e->getMessage()));
            }
        }
        return self::$instance;
    }

    private static function initializeDatabase(): void {
        $db = self::$instance;

        $db->exec("CREATE TABLE IF NOT EXISTS users (
            user_id INTEGER PRIMARY KEY AUTOINCREMENT,
            name TEXT NOT NULL,
            email TEXT UNIQUE NOT NULL,
            password TEXT NOT NULL,
            role TEXT CHECK(role IN ('Member', 'Staff')) NOT NULL DEFAULT 'Member',
            account_status TEXT CHECK(account_status IN ('Active', 'Suspended', 'Hold')) NOT NULL DEFAULT 'Active',
            max_loan_limit INTEGER NOT NULL DEFAULT 5
        )");

        $db->exec("CREATE TABLE IF NOT EXISTS books (
            book_id INTEGER PRIMARY KEY AUTOINCREMENT,
            title TEXT NOT NULL,
            author TEXT NOT NULL,
            isbn TEXT UNIQUE NOT NULL,
            category TEXT NOT NULL DEFAULT 'General',
            status TEXT CHECK(status IN ('Available', 'Checked Out', 'Reserved')) NOT NULL DEFAULT 'Available'
        )");

        $db->exec("CREATE TABLE IF NOT EXISTS loan_records (
            loan_id INTEGER PRIMARY KEY AUTOINCREMENT,
            member_id INTEGER NOT NULL,
            book_id INTEGER NOT NULL,
            borrow_date TEXT NOT NULL,
            due_date TEXT NOT NULL,
            return_date TEXT DEFAULT NULL,
            loan_status TEXT CHECK(loan_status IN ('Active', 'Returned')) NOT NULL DEFAULT 'Active',
            FOREIGN KEY (member_id) REFERENCES users(user_id),
            FOREIGN KEY (book_id) REFERENCES books(book_id)
        )");

        $db->exec("CREATE TABLE IF NOT EXISTS reservations (
            reservation_id INTEGER PRIMARY KEY AUTOINCREMENT,
            member_id INTEGER NOT NULL,
            book_id INTEGER NOT NULL,
            created_at TEXT NOT NULL,
            status TEXT CHECK(status IN ('Waiting', 'Fulfilled', 'Cancelled')) NOT NULL DEFAULT 'Waiting',
            FOREIGN KEY (member_id) REFERENCES users(user_id),
            FOREIGN KEY (book_id) REFERENCES books(book_id)
        )");

        $db->exec("CREATE TABLE IF NOT EXISTS fines (
            fine_id INTEGER PRIMARY KEY AUTOINCREMENT,
            member_id INTEGER NOT NULL,
            loan_id INTEGER DEFAULT NULL,
            amount REAL NOT NULL DEFAULT 0,
            reason TEXT NOT NULL,
            status TEXT CHECK(status IN ('Unpaid', 'Paid')) NOT NULL DEFAULT 'Unpaid',
            created_at TEXT NOT NULL,
            paid_at TEXT DEFAULT NULL,
            FOREIGN KEY (member_id) REFERENCES users(user_id),
            FOREIGN KEY (loan_id) REFERENCES loan_records(loan_id)
        )");

        $userCount = (int)$db->query("SELECT COUNT(*) FROM users")->fetchColumn();
        if ($userCount === 0) {
            $passHash = password_hash('password123', PASSWORD_DEFAULT);
            $stmt = $db->prepare("INSERT INTO users (name, email, password, role, account_status, max_loan_limit) VALUES (?, ?, ?, ?, ?, ?)");
            $stmt->execute(['Librarian Staff', 'staff@lms.edu', $passHash, 'Staff', 'Active', 5]);
            $stmt->execute(['Mohanad Student', 'member@lms.edu', $passHash, 'Member', 'Active', 5]);

            $bookStmt = $db->prepare("INSERT INTO books (title, author, isbn, category, status) VALUES (?, ?, ?, ?, ?)");
            $bookStmt->execute(['Software Engineering', 'Ian Sommerville', '978-0133943030', 'Software Engineering', 'Available']);
            $bookStmt->execute(['Design Patterns', 'Erich Gamma', '978-0201633610', 'Architecture', 'Available']);
            $bookStmt->execute(['Clean Code', 'Robert C. Martin', '978-0132350884', 'Programming', 'Checked Out']);

            $memberId = (int)$db->query("SELECT user_id FROM users WHERE email='member@lms.edu'")->fetchColumn();
            $cleanCodeId = (int)$db->query("SELECT book_id FROM books WHERE isbn='978-0132350884'")->fetchColumn();
            $loanStmt = $db->prepare("INSERT INTO loan_records (member_id, book_id, borrow_date, due_date, loan_status) VALUES (?, ?, ?, ?, 'Active')");
            $loanStmt->execute([
                $memberId,
                $cleanCodeId,
                date('Y-m-d H:i:s', strtotime('-20 days')),
                date('Y-m-d H:i:s', strtotime('-6 days'))
            ]);
        }
    }
}