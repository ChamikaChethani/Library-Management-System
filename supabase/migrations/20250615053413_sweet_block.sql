-- Library Management System Database Schema
-- Created for educational/practice purposes

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";

-- Database: library_management
CREATE DATABASE IF NOT EXISTS `library_management` DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci;
USE `library_management`;

-- Table structure for table `books`
CREATE TABLE `books` (
  `book_id` int(11) NOT NULL AUTO_INCREMENT,
  `title` varchar(255) NOT NULL,
  `author` varchar(255) NOT NULL,
  `isbn` varchar(20) NOT NULL,
  `category` varchar(100) NOT NULL,
  `quantity` int(11) NOT NULL DEFAULT 1,
  `available` int(11) NOT NULL DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`book_id`),
  UNIQUE KEY `isbn` (`isbn`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Sample data for table `books`
INSERT INTO `books` (`book_id`, `title`, `author`, `isbn`, `category`, `quantity`, `available`, `created_at`) VALUES
(1, 'The Great Gatsby', 'F. Scott Fitzgerald', '978-0-7432-7356-5', 'Fiction', 5, 4, NOW()),
(2, 'To Kill a Mockingbird', 'Harper Lee', '978-0-06-112008-4', 'Fiction', 3, 3, NOW()),
(3, 'Introduction to Algorithms', 'Thomas H. Cormen', '978-0-262-03384-8', 'Technology', 2, 2, NOW()),
(4, 'Clean Code', 'Robert C. Martin', '978-0-13-235088-4', 'Technology', 4, 3, NOW()),
(5, 'A Brief History of Time', 'Stephen Hawking', '978-0-553-38016-3', 'Science', 3, 3, NOW()),
(6, 'The Art of War', 'Sun Tzu', '978-1-59030-963-7', 'History', 2, 2, NOW()),
(7, 'Steve Jobs', 'Walter Isaacson', '978-1-4516-4853-9', 'Biography', 2, 2, NOW()),
(8, 'Educated', 'Tara Westover', '978-0-399-59050-4', 'Education', 3, 3, NOW());

-- Table structure for table `users`
CREATE TABLE `users` (
  `user_id` int(11) NOT NULL AUTO_INCREMENT,
  `name` varchar(100) NOT NULL,
  `email` varchar(100) NOT NULL,
  `password` varchar(255) NOT NULL,
  `role` enum('admin','member') NOT NULL DEFAULT 'member',
  `join_date` timestamp NOT NULL DEFAULT current_timestamp(),
  `phone` varchar(20) DEFAULT NULL,
  `address` text DEFAULT NULL,
  PRIMARY KEY (`user_id`),
  UNIQUE KEY `email` (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Sample data for table `users`
INSERT INTO `users` (`user_id`, `name`, `email`, `password`, `role`, `join_date`, `phone`, `address`) VALUES
(1, 'Library Admin', 'admin@library.com', 'admin123', 'admin', NOW(), '+1-555-0101', '123 Library St, Booktown'),
(2, 'John Doe', 'member@library.com', 'member123', 'member', NOW(), '+1-555-0102', '456 Reader Ave, Booktown'),
(3, 'Jane Smith', 'jane.smith@email.com', 'password123', 'member', NOW(), '+1-555-0103', '789 Scholar Rd, Booktown'),
(4, 'Bob Johnson', 'bob.johnson@email.com', 'password123', 'member', NOW(), '+1-555-0104', '321 Student St, Booktown');

-- Table structure for table `transactions`
CREATE TABLE `transactions` (
  `trans_id` int(11) NOT NULL AUTO_INCREMENT,
  `transaction_id` varchar(20) NOT NULL,
  `book_id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `borrow_date` timestamp NOT NULL DEFAULT current_timestamp(),
  `return_date` date NOT NULL,
  `actual_return_date` timestamp NULL DEFAULT NULL,
  `status` enum('borrowed','returned','overdue') NOT NULL DEFAULT 'borrowed',
  PRIMARY KEY (`trans_id`),
  UNIQUE KEY `transaction_id` (`transaction_id`),
  KEY `book_id` (`book_id`),
  KEY `user_id` (`user_id`),
  CONSTRAINT `transactions_ibfk_1` FOREIGN KEY (`book_id`) REFERENCES `books` (`book_id`) ON DELETE CASCADE,
  CONSTRAINT `transactions_ibfk_2` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Sample data for table `transactions`
INSERT INTO `transactions` (`trans_id`, `transaction_id`, `book_id`, `user_id`, `borrow_date`, `return_date`, `actual_return_date`, `status`) VALUES
(1, 'TXN20241201001', 1, 2, NOW(), DATE_ADD(CURDATE(), INTERVAL 14 DAY), NULL, 'borrowed'),
(2, 'TXN20241201002', 4, 3, DATE_SUB(NOW(), INTERVAL 5 DAY), DATE_ADD(DATE_SUB(CURDATE(), INTERVAL 5 DAY), INTERVAL 14 DAY), DATE_SUB(NOW(), INTERVAL 1 DAY), 'returned'),
(3, 'TXN20241201003', 2, 4, DATE_SUB(NOW(), INTERVAL 20 DAY), DATE_SUB(CURDATE(), INTERVAL 6 DAY), NULL, 'borrowed');

COMMIT;