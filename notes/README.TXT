MUNICIPAL LIBRARY - PART B
Student: Ioannis Dimitrios Al Ouanli Kalathas (AM 3233735)
Repository: https://github.com/IoannisFullCourt/municipal-library

Part B continues Part A: the Part A code was kept and the new functions were
added on top of it.

WHAT IS NEW IN PART B
Member
  - Reserve an available book and cancel his own reservation.
  - "My Loans & Reservations": own reservations (with a reservation number),
    own loans with the return date, own loan history.
Librarian
  - Catalog Management: add, edit and delete books; the cover photo is chosen
    from the computer and saved in assets/images; duplicate ISBN or title is
    refused; search box for the book list. A book with loan or reservation
    history is hidden (not erased), so the history is not lost.
  - Reservations & Loans: see the member reservations, register a loan
    (7, 14, 21 or 28 days), register a return.
Both roles
  - Shared dashboard, role-based access (RBAC): the pages of the other role
    show "Forbidden Action" (HTTP 403).
  - Data synchronisation: both roles use the same database, so a returned book
    is "Available" again for the members. assets/js/sync.js also refreshes the
    marked parts of the page every 10 seconds, without pressing F5.
  - Mobile-first design: assets/css/mobile.css. On a phone the menu is a bar at
    the bottom, buttons are at least 44 px high, and there is no sideways scroll.

HOW TO RUN (XAMPP or MAMP)
1. Copy the folder "prototype" into the web root (htdocs/prototype).
2. Start Apache and MySQL/MariaDB.
3. Database: the first time a page needs the database (for example when the
   first account is registered), the application creates the database
   "library_db" automatically (tables, the two roles and 20 books) from
   prototype/database/library_db.sql, as long as MySQL/MariaDB is running.
   Manual alternative: open phpMyAdmin, select the server (no database
   selected) and import prototype/database/library_db.sql (Import tab).
4. Open http://localhost/prototype/ (XAMPP) or http://localhost:8888/prototype/ (MAMP).

DATABASE CONNECTION
The class includes/classes/Database.php tries these settings automatically:
   MAMP:  127.0.0.1 port 8889, user root, password root
   XAMPP: 127.0.0.1 port 3306, user root, empty password
   Other: 127.0.0.1 port 3306, user root, password root
Database name: library_db.
Tables: roles, users, books, reservations, loans.

REGISTRATION CODES (from the assignment)
   Member:    MEMB2026
   Librarian: LIBR2026
There are no pre-created user accounts. Register one account per role on the
Register page; after registration the user is signed in automatically.

HOW TO TEST
See notes/TEST_PLAN.TXT (20 tests with the expected results).
Quick check: log in as a Member in one browser window and as a Librarian in a
private window. Reserve a book as the Member, register the loan and the return
as the Librarian, and watch the Member's pages update.
To try it on a phone (same Wi-Fi): http://<computer IP>:8888/prototype/

STRUCTURE
   index.php, register.php, login.php, logout.php, dashboard.php,
   member_loans.php, librarian_catalog.php, librarian_loans.php
   includes/            bootstrap.php (autoloader, helpers), header/navbar/footer
   includes/classes/    Auth, Database, Validator, UserRepository, BookRepository,
                        ReservationRepository, LoanRepository, ImageUploader
   assets/css           Part A styles + mobile.css (Part B)
   assets/js            Part A scripts + sync.js (Part B)
   assets/images        backgrounds and book covers (bookN.png)
   database/            library_db.sql
   notes/               README.TXT, TEST_PLAN.TXT
