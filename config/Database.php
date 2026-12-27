<?php
/**
 * Database Connection Class (Singleton Pattern)
 * Vanilla PHP - No Frameworks Used
 */
class Database {
    private static ?PDO $instance = null;

    public static function getInstance(): PDO {
        if (self::$instance === null) {
            try {
                // استخدام SQLite كقاعدة بيانات مدمجة لسهولة التشغيل والرفع
                self::$instance = new PDO("sqlite:" . __DIR__ . "/../database.sqlite");
                self::$instance->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
                self::$instance->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
                
                // تهيئة الجداول تلقائياً عند التجميع الأول
                self::initializeDatabase();
            } catch (PDOException $e) {
                die("Database Connection Error: " . $e->getMessage());
            }
        }
        return self::$instance;
    }

    private static function initializeDatabase(): void {
        $db = self::$instance;
        
        // 1. جدول المستخدمين (Users)
        $db->exec("CREATE TABLE IF NOT EXISTS users (
            user_id INTEGER PRIMARY KEY AUTOINCREMENT,
            name TEXT NOT NULL,
            email TEXT UNIQUE NOT NULL,
            password TEXT NOT NULL,
            role TEXT CHECK(role IN ('Member', 'Staff')) NOT NULL,
            max_loan_limit INTEGER DEFAULT 5
        )");

        // 2. جدول الكتب (Books)
        $db->exec("CREATE TABLE IF NOT EXISTS books (
            book_id INTEGER PRIMARY KEY AUTOINCREMENT,
            title TEXT NOT NULL,
            author TEXT NOT NULL,
            isbn TEXT UNIQUE NOT NULL,
            status TEXT CHECK(status IN ('Available', 'Checked Out', 'Reserved')) DEFAULT 'Available'
        )");

        // 3. جدول سجلات الإعارة (Loan Records)
        $db->exec("CREATE TABLE IF NOT EXISTS loan_records (
            loan_id INTEGER PRIMARY KEY AUTOINCREMENT,
            member_id INTEGER NOT NULL,
            book_id INTEGER NOT NULL,
            borrow_date TEXT NOT NULL,
            due_date TEXT NOT NULL,
            loan_status TEXT CHECK(loan_status IN ('Active', 'Returned')) DEFAULT 'Active',
            FOREIGN KEY (member_id) REFERENCES users(user_id),
            FOREIGN KEY (book_id) REFERENCES books(book_id)
        )");

        // إضافة بيانات تجريبية (Seeding) في حال كانت الجداول فارغة
        $checkUsers = $db->query("SELECT COUNT(*) FROM users")->fetchColumn();
        if ($checkUsers == 0) {
            // كلمة المرور الافتراضية هي: password123
            $passHash = password_hash('password123', PASSWORD_DEFAULT);
            $db->exec("INSERT INTO users (name, email, password, role) VALUES 
                ('Librarian Staff', 'staff@lms.edu', '$passHash', 'Staff'),
                ('Mohanad Student', 'member@lms.edu', '$passHash', 'Member')");

            $db->exec("INSERT INTO books (title, author, isbn, status) VALUES 
                ('Software Engineering', 'Ian Sommerville', '978-0133943030', 'Available'),
                ('Design Patterns', 'Erich Gamma', '978-0201633610', 'Available'),
                ('Clean Code', 'Robert C. Martin', '978-0132350884', 'Checked Out')");
        }
    }
}
