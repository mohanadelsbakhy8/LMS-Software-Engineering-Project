<?php
class User {
    public function __construct(
        public int $userId,
        public string $name,
        public string $email,
        public string $role,
        public string $accountStatus,
        public int $maxLoanLimit
    ) {}

    public function canBorrow(int $activeLoansCount): bool {
        return $this->role === 'Member'
            && $this->accountStatus === 'Active'
            && $activeLoansCount < $this->maxLoanLimit;
    }
}