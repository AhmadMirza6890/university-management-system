-- ==========================================================
-- AM University Management System - Production MySQL Schema
-- Suitable for AWS RDS, AWS EC2 LAMP/LEMP, or XAMPP
-- ==========================================================

CREATE DATABASE IF NOT EXISTS `am_university_db` 
CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

USE `am_university_db`;

-- 1. Users Table (Admin, Students, Faculty)
CREATE TABLE IF NOT EXISTS `users` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `name` VARCHAR(100) NOT NULL,
    `email` VARCHAR(120) NOT NULL UNIQUE,
    `password_hash` VARCHAR(255) NOT NULL,
    `role` ENUM('admin', 'student', 'faculty') NOT NULL DEFAULT 'student',
    `roll_number` VARCHAR(50) DEFAULT NULL,
    `department` VARCHAR(100) DEFAULT NULL,
    `phone` VARCHAR(30) DEFAULT NULL,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 2. Admissions Table
CREATE TABLE IF NOT EXISTS `admissions` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `tracking_id` VARCHAR(50) NOT NULL UNIQUE,
    `full_name` VARCHAR(100) NOT NULL,
    `email` VARCHAR(120) NOT NULL,
    `phone` VARCHAR(30) NOT NULL,
    `cnic` VARCHAR(30) NOT NULL,
    `program` VARCHAR(100) NOT NULL,
    `matric_marks` VARCHAR(50) NOT NULL,
    `inter_marks` VARCHAR(50) NOT NULL,
    `address` TEXT DEFAULT NULL,
    `status` ENUM('Pending', 'Approved', 'Rejected') DEFAULT 'Pending',
    `notes` TEXT DEFAULT NULL,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 3. Contact & Reviews Table
CREATE TABLE IF NOT EXISTS `contact_reviews` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `name` VARCHAR(100) NOT NULL,
    `email` VARCHAR(120) NOT NULL,
    `age` INT DEFAULT NULL,
    `phone` VARCHAR(30) DEFAULT NULL,
    `education` VARCHAR(50) DEFAULT NULL,
    `profession` VARCHAR(100) DEFAULT NULL,
    `hear_source` VARCHAR(50) DEFAULT NULL,
    `visit_again` VARCHAR(20) DEFAULT NULL,
    `comments` TEXT NOT NULL,
    `email_updates` TINYINT(1) DEFAULT 0,
    `rating` INT DEFAULT 5,
    `is_published` TINYINT(1) DEFAULT 1,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 4. Announcements Table
CREATE TABLE IF NOT EXISTS `announcements` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `title` VARCHAR(200) NOT NULL,
    `category` VARCHAR(50) DEFAULT 'General',
    `date_text` VARCHAR(50) NOT NULL,
    `details` TEXT NOT NULL,
    `is_active` TINYINT(1) DEFAULT 1,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 5. Events Table
CREATE TABLE IF NOT EXISTS `events` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `title` VARCHAR(200) NOT NULL,
    `date_text` VARCHAR(50) NOT NULL,
    `event_status` ENUM('Upcoming', 'Completed') NOT NULL DEFAULT 'Upcoming',
    `image_url` VARCHAR(255) DEFAULT 'images/event1.jpg',
    `description` TEXT NOT NULL,
    `rsvp_count` INT DEFAULT 0,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 6. Event RSVPs Table
CREATE TABLE IF NOT EXISTS `event_rsvps` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `event_id` INT NOT NULL,
    `student_name` VARCHAR(100) NOT NULL,
    `student_email` VARCHAR(120) NOT NULL,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (`event_id`) REFERENCES `events`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 7. Student Courses & Academic Records Table
CREATE TABLE IF NOT EXISTS `student_courses` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `user_id` INT NOT NULL,
    `course_code` VARCHAR(30) NOT NULL,
    `course_title` VARCHAR(150) NOT NULL,
    `credit_hours` INT NOT NULL DEFAULT 3,
    `attendance_percentage` INT DEFAULT 85,
    `grade` VARCHAR(5) DEFAULT 'A',
    `semester` VARCHAR(20) DEFAULT 'Fall 2026',
    FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 8. Fee Vouchers Table
CREATE TABLE IF NOT EXISTS `fee_vouchers` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `user_id` INT NOT NULL,
    `challan_no` VARCHAR(50) NOT NULL UNIQUE,
    `semester` VARCHAR(50) NOT NULL,
    `amount` DECIMAL(10,2) NOT NULL,
    `due_date` VARCHAR(30) NOT NULL,
    `status` ENUM('Paid', 'Unpaid') NOT NULL DEFAULT 'Unpaid',
    FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
