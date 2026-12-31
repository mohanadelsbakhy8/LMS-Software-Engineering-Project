<?php
require_once __DIR__ . '/../config/Database.php';

class CatalogControl {
    private const ALLOWED_STATUSES = ['Available', 'Checked Out', 'Reserved'];
    private PDO $db;

    public function __construct(?PDO $db = null) {
        $this->db = $db ?? Database::getInstance();
    }

    public function addBook(string $title, string $author, string $isbn, string $category): void {
        $title = trim($title);
        $author = trim($author);
        $isbn = trim($isbn);
        $category = trim($category);

        if ($title === '' || $author === '' || $isbn === '' || $category === '') {
            throw new InvalidArgumentException("All book fields are required.");
        }

        $stmt = $this->db->prepare(
            "INSERT INTO books (title, author, isbn, category, status) VALUES (?, ?, ?, ?, 'Available')"
        );
        $stmt->execute([$title, $author, $isbn, $category]);
    }

    public function updateStatus(int $bookId, string $status): void {
        if ($bookId <= 0 || !in_array($status, self::ALLOWED_STATUSES, true)) {
            throw new InvalidArgumentException("Invalid book ID or status.");
        }

        $stmt = $this->db->prepare("UPDATE books SET status = ? WHERE book_id = ?");
        $stmt->execute([$status, $bookId]);
    }
}