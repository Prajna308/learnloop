-- LearnLoop Database Schema
-- Import this in phpMyAdmin or run: mysql -u root -p < learnloop.sql

CREATE DATABASE IF NOT EXISTS learnloop;
USE learnloop;

-- Users table (both teachers and students)
CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    full_name VARCHAR(100) NOT NULL,
    email VARCHAR(150) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    role ENUM('teacher','student') NOT NULL,
    department ENUM('BBA','BCA','BCOM','BSC','BA') NOT NULL,
    semester TINYINT UNSIGNED NULL COMMENT 'Only for students (1-6)',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Notes table
CREATE TABLE IF NOT EXISTS notes (
    id INT AUTO_INCREMENT PRIMARY KEY,
    teacher_id INT NOT NULL,
    title VARCHAR(200) NOT NULL,
    description TEXT,
    department ENUM('BBA','BCA','BCOM','BSC','BA') NOT NULL,
    semester TINYINT UNSIGNED NOT NULL,
    subject VARCHAR(100) NOT NULL,
    filename VARCHAR(255) NOT NULL,
    original_name VARCHAR(255) NOT NULL,
    file_size INT NOT NULL,
    downloads INT DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (teacher_id) REFERENCES users(id) ON DELETE CASCADE
);

-- Bookmarks table
CREATE TABLE IF NOT EXISTS bookmarks (
    id INT AUTO_INCREMENT PRIMARY KEY,
    student_id INT NOT NULL,
    note_id INT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY unique_bookmark (student_id, note_id),
    FOREIGN KEY (student_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (note_id) REFERENCES notes(id) ON DELETE CASCADE
);

-- Sample subjects reference (not a strict FK, just guidance)
-- BBA: Business Communication, Financial Accounting, Marketing Management, HRM, Business Law, Entrepreneurship
-- BCA: Programming in C, Data Structures, DBMS, Computer Networks, Web Technologies, Software Engineering
-- BCOM: Accounting, Business Economics, Corporate Law, Taxation, Financial Management, Auditing
-- BSC: Mathematics, Physics, Chemistry, Biology, Statistics, Computer Science
-- BA:  English Literature, History, Political Science, Sociology, Psychology, Economics
