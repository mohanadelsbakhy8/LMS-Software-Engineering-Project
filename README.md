# Library Management System (LMS) — Running Project

A pure PHP web application for managing library circulation, catalogs, member accounts, reservations, fines, and reports — built **from scratch with zero software frameworks** using PDO and SQLite.

## Architecture & Design Patterns

- **Zero Framework Constraint:** Implemented with native PHP, HTML/CSS, and PHP Data Objects (`PDO`) against SQLite.
- **Singleton Pattern (`config/Database.php`):** `Database::getInstance()` enforces a single shared `PDO` connection instance, enables foreign keys (`PRAGMA foreign_keys = ON`), and initializes the schema and demo seed records on first run.
- **BCE (Boundary – Control – Entity) Mapping:**
  - **Boundary:** `index.php`, `dashboard.php`, `borrow.php`, `member_portal.php`, `reports.php`, `style.css`, and HTTP request handlers in `actions/` (`login_action.php`, `logout_action.php`, `borrow_action.php`, `return_action.php`, `reserve_action.php`, `catalog_action.php`, `members_action.php`, `fines_action.php`).
  - **Control:** `controls/BorrowControl.php` (transactional borrowing workflow) and `controls/CatalogControl.php` (catalog addition and validated status updates).
  - **Entity:** `entities/Book.php` (`Book` model and availability check) and `entities/User.php` (`User` model and borrowing eligibility check).

## Project Structure

```text
lms-project/
├── actions/
│   ├── borrow_action.php
│   ├── catalog_action.php
│   ├── fines_action.php
│   ├── login_action.php
│   ├── logout_action.php
│   ├── members_action.php
│   ├── reserve_action.php
│   └── return_action.php
├── config/
│   └── Database.php
├── controls/
│   ├── BorrowControl.php
│   └── CatalogControl.php
├── entities/
│   ├── Book.php
│   └── User.php
├── borrow.php
├── dashboard.php
├── index.php
├── member_portal.php
├── reports.php
├── style.css
├── .gitignore
└── README.md