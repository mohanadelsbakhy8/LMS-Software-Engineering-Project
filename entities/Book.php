<?php
class Book {
    public function __construct(
        public int $bookId,
        public string $title,
        public string $author,
        public string $isbn,
        public string $category,
        public string $status
    ) {}

    public function isAvailable(): bool {
        return $this->status === 'Available';
    }
}