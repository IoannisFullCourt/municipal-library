MUNICIPAL LIBRARY - PART A
Student: Ioannis Dimitrios Al Ouanli Kalathas (AM 3233735)
Repository: https://github.com/IoannisFullCourt/municipal-library

HOW TO RUN (XAMPP or MAMP)
1. Copy the folder "prototype" into the web root:
   - XAMPP: htdocs/prototype
   - MAMP:  htdocs/prototype
2. Start Apache and MySQL/MariaDB.
3. Database: the first time a page needs the database (for example when the
   first account is registered), the application creates the database
   "library_db" automatically (tables, the two roles and 20 books) from
   prototype/database/library_db.sql, as long as MySQL/MariaDB is running.
   Manual alternative: open phpMyAdmin, select the server (no database
   selected) and import prototype/database/library_db.sql (Import tab).
   If "library_db" already exists but is broken, drop it and reload the page.
4. Open http://localhost/prototype/ (XAMPP) or http://localhost:8888/prototype/ (MAMP).

DATABASE CONNECTION
The class includes/classes/Database.php tries these settings automatically:
   MAMP:  127.0.0.1 port 8889, user root, password root
   XAMPP: 127.0.0.1 port 3306, user root, empty password
   Other: 127.0.0.1 port 3306, user root, password root
Database name: library_db. No manual configuration is needed for the defaults.

IF THE APPLICATION DOES NOT OPEN OR DOES NOT CONNECT TO THE DATABASE
The full database export is included here: prototype/database/library_db.sql
It works on MySQL and on MariaDB (XAMPP, MAMP or any other server).
Import it manually:
1. Start Apache and MySQL/MariaDB.
2. Open phpMyAdmin, do not select any database, and go to the Import tab.
3. Choose database/library_db.sql and click Import.
   It creates the database library_db, the 5 tables, the 2 roles and 20 books.
4. If your MySQL uses a different port or root password than the defaults
   above, change the PRESETS list at the top of includes/classes/Database.php.

REGISTRATION CODES (from the assignment)
   Member:    MEMB2026
   Librarian: LIBR2026
There are no pre-created user accounts. Register one account per role on the
Register page; after registration the user is signed in automatically.

HOW TO TEST
- Register as Member (code MEMB2026) and as Librarian (code LIBR2026).
- Log out and sign in again with email and password.
- Dashboard (dashboard.php) is shared; the menu differs per role:
  Member: Dashboard, My Loans & Reservations.
  Librarian: Dashboard, Catalog Management.
- RBAC: a Member opening librarian_catalog.php, or a Librarian opening
  member_loans.php, sees "Forbidden Action" (HTTP 403).
- Without a session, dashboard.php redirects to login.php.
- Part B pages (loans, reservations, catalog management) are placeholders.

STRUCTURE
   index.php, register.php, login.php, logout.php, dashboard.php,
   member_loans.php, librarian_catalog.php
   includes/            bootstrap.php (autoloader), header/navbar/footer
   includes/classes/    Auth, Database, Validator, UserRepository, BookRepository
   assets/              css, js, images
   database/            library_db.sql
