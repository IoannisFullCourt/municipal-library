-- =====================================================
-- Municipal Library System - Database Schema & Seed
-- Compatible with MySQL 8.x / MariaDB (XAMPP & MAMP)
-- =====================================================

SET NAMES utf8mb4;
SET @OLD_UNIQUE_CHECKS=@@UNIQUE_CHECKS, UNIQUE_CHECKS=0;
SET @OLD_FOREIGN_KEY_CHECKS=@@FOREIGN_KEY_CHECKS, FOREIGN_KEY_CHECKS=0;
SET @OLD_SQL_MODE=@@SQL_MODE, SQL_MODE='STRICT_TRANS_TABLES,ERROR_FOR_DIVISION_BY_ZERO,NO_ENGINE_SUBSTITUTION';

CREATE DATABASE IF NOT EXISTS `library_db`
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;

USE `library_db`;

-- -----------------------------------------------------
-- 1. Roles Table (RBAC: member / librarian)
-- -----------------------------------------------------
CREATE TABLE IF NOT EXISTS `roles` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `name` VARCHAR(50) NOT NULL,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_roles_name` (`name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `roles` (`id`, `name`) VALUES
    (1, 'member'),
    (2, 'librarian')
ON DUPLICATE KEY UPDATE
    `name` = VALUES(`name`);

-- -----------------------------------------------------
-- 2. Users Table
-- Passwords must be stored via password_hash()
-- -----------------------------------------------------
CREATE TABLE IF NOT EXISTS `users` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `username` VARCHAR(50) NOT NULL,
    `email` VARCHAR(100) NOT NULL,
    `password` VARCHAR(255) NOT NULL,
    `role_id` INT UNSIGNED NOT NULL,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_users_username` (`username`),
    UNIQUE KEY `uq_users_email` (`email`),
    KEY `idx_users_role_id` (`role_id`),
    CONSTRAINT `fk_users_role`
        FOREIGN KEY (`role_id`) REFERENCES `roles` (`id`)
        ON UPDATE CASCADE
        ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------
-- 3. Books Table
-- Each row represents one physical copy of a book
-- -----------------------------------------------------
CREATE TABLE IF NOT EXISTS `books` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `title` VARCHAR(150) NOT NULL,
    `author` VARCHAR(100) NOT NULL,
    `isbn` VARCHAR(50) NOT NULL,
    `category` VARCHAR(80) NOT NULL DEFAULT 'General',
    `image_path` VARCHAR(255) NOT NULL DEFAULT 'assets/images/book1.png',
    `status` ENUM('available', 'reserved', 'borrowed') NOT NULL DEFAULT 'available',
    -- 1 = hidden by "Delete" (the book has history, so its row must stay)
    `is_deleted` TINYINT(1) NOT NULL DEFAULT 0,
    PRIMARY KEY (`id`),
    KEY `idx_books_isbn` (`isbn`),
    KEY `idx_books_category` (`category`),
    KEY `idx_books_status` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Physical copies (book1.png .. book20.png)
INSERT INTO `books` (`id`, `title`, `author`, `isbn`, `category`, `image_path`, `status`) VALUES
    (1,  'United States Coins', 'R. S. Yeoman', '9780794850147', 'Finance', 'assets/images/book1.png', 'available'),
    (2,  'The Laws of Human Nature', 'Robert Greene', '9780525428145', 'Personal Development', 'assets/images/book2.png', 'available'),
    (3,  'The Diary of a CEO', 'Steven Bartlett', '9781529146509', 'Personal Development', 'assets/images/book3.png', 'available'),
    (4,  'Americanah', 'Chimamanda Ngozi Adichie', '9780307455925', 'Literature', 'assets/images/book4.png', 'available'),
    (5,  'Clear Thinking', 'Shane Parrish', '9780593654453', 'Personal Development', 'assets/images/book5.png', 'available'),
    (6,  'The Psychology of Money', 'Morgan Housel', '9780857197689', 'Finance', 'assets/images/book6.png', 'available'),

    (7,  'Deep Finance', 'Glenn Hopper', '9781637350270', 'Finance', 'assets/images/book7.png', 'available'),
    (8,  'The Finance Book', 'Stuart Kirk', '9781789660521', 'Finance', 'assets/images/book8.png', 'available'),
    (9,  'The Intelligent Investor', 'Benjamin Graham', '9780060555665', 'Finance', 'assets/images/book9.png', 'available'),
    (10, 'Personal Finance', 'Eric Tyson', '9781394197524', 'Finance', 'assets/images/book10.png', 'available'),

    (11, 'The 48 Laws of Power', 'Robert Greene', '9780140280197', 'Personal Development', 'assets/images/book11.png', 'available'),
    (12, 'Atomic Habits', 'James Clear', '9780735211292', 'Personal Development', 'assets/images/book12.png', 'available'),
    (13, 'Thinking, Fast and Slow', 'Daniel Kahneman', '9780374533557', 'Personal Development', 'assets/images/book13.png', 'available'),
    (14, 'How to Win Friends and Influence People', 'Dale Carnegie', '9780671027032', 'Personal Development', 'assets/images/book14.png', 'available'),
    (15, 'Surrounded by Idiots', 'Thomas Erikson', '9781250179944', 'Personal Development', 'assets/images/book15.png', 'available'),

    (16, 'The Hidden Language of Computer Hardware and Software', 'Charles Petzold', '9780137129294', 'Computer Science', 'assets/images/book16.png', 'available'),
    (17, 'A Handbook of Agile Software Craftsmanship', 'Robert C. Martin', '9780132350884', 'Computer Science', 'assets/images/book17.png', 'available'),
    (18, 'The Pragmatic Programmer', 'Andrew Hunt & David Thomas', '9780135957059', 'Computer Science', 'assets/images/book18.png', 'available'),
    (19, 'Introduction to Algorithms', 'Thomas H. Cormen', '9780262046305', 'Computer Science', 'assets/images/book19.png', 'available'),
    (20, 'Computer Networking: A Top-Down Approach', 'James F. Kurose & Keith W. Ross', '9780136681557', 'Computer Science', 'assets/images/book20.png', 'available')
ON DUPLICATE KEY UPDATE
    `title`      = VALUES(`title`),
    `author`     = VALUES(`author`),
    `isbn`       = VALUES(`isbn`),
    `category`   = VALUES(`category`),
    `image_path` = VALUES(`image_path`),
    `status`     = VALUES(`status`);


-- -----------------------------------------------------
-- 4. Reservations Table
-- Tracks active, completed, or cancelled reservations
-- -----------------------------------------------------
CREATE TABLE IF NOT EXISTS `reservations` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `user_id` INT UNSIGNED NOT NULL,
    `book_id` INT UNSIGNED NOT NULL,
    `reservation_date` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `status` ENUM('active', 'completed', 'cancelled') NOT NULL DEFAULT 'active',
    PRIMARY KEY (`id`),
    KEY `idx_reservations_user_id` (`user_id`),
    KEY `idx_reservations_book_id` (`book_id`),
    KEY `idx_reservations_status` (`status`),
    CONSTRAINT `fk_reservations_user`
        FOREIGN KEY (`user_id`) REFERENCES `users` (`id`)
        ON UPDATE CASCADE
        ON DELETE RESTRICT,
    CONSTRAINT `fk_reservations_book`
        FOREIGN KEY (`book_id`) REFERENCES `books` (`id`)
        ON UPDATE CASCADE
        ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------
-- 5. Loans Table
-- Tracks book loans, due dates, and return dates
-- -----------------------------------------------------
CREATE TABLE IF NOT EXISTS `loans` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `user_id` INT UNSIGNED NOT NULL,
    `book_id` INT UNSIGNED NOT NULL,
    `borrow_date` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `due_date` DATE NOT NULL,
    `return_date` DATE DEFAULT NULL,
    PRIMARY KEY (`id`),
    KEY `idx_loans_user_id` (`user_id`),
    KEY `idx_loans_book_id` (`book_id`),
    KEY `idx_loans_return_date` (`return_date`),
    CONSTRAINT `fk_loans_user`
        FOREIGN KEY (`user_id`) REFERENCES `users` (`id`)
        ON UPDATE CASCADE
        ON DELETE RESTRICT,
    CONSTRAINT `fk_loans_book`
        FOREIGN KEY (`book_id`) REFERENCES `books` (`id`)
        ON UPDATE CASCADE
        ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

SET SQL_MODE=@OLD_SQL_MODE;
SET FOREIGN_KEY_CHECKS=@OLD_FOREIGN_KEY_CHECKS;
SET UNIQUE_CHECKS=@OLD_UNIQUE_CHECKS;