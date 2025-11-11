<?php
/**
 * Database Setup Helper
 * Automatically creates tables if they don't exist
 */

/**
 * Check if the database tables exist and create them if needed
 *
 * @param PDO $pdo Database connection
 * @return bool True if tables exist or were created successfully
 */
function ensureTablesExist($pdo) {
    try {
        // Check if Quizzes table exists
        $stmt = $pdo->query("SHOW TABLES LIKE 'Quizzes'");
        $quizzesExists = ($stmt->rowCount() > 0);

        if (!$quizzesExists) {
            error_log('Quiz tables not found. Creating tables...');
            createTables($pdo);
            return true;
        }

        return true;
    } catch (Exception $e) {
        error_log('Error checking/creating tables: ' . $e->getMessage());
        return false;
    }
}

/**
 * Create all required tables
 *
 * @param PDO $pdo Database connection
 * @return void
 */
function createTables($pdo) {
    // Create Quizzes table
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS Quizzes (
            QuizId      INT AUTO_INCREMENT PRIMARY KEY,
            Name        VARCHAR(255) NOT NULL,
            Description TEXT NULL,
            CreatedDate DATETIME DEFAULT CURRENT_TIMESTAMP NULL,
            IsActive    TINYINT(1) DEFAULT 1 NULL,
            INDEX idx_active (IsActive),
            INDEX idx_created (CreatedDate)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    ");

    // Create Questions table
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS Questions (
            QuestionId    INT AUTO_INCREMENT PRIMARY KEY,
            QuizId        INT NOT NULL,
            QuestionText  TEXT NOT NULL,
            ImagePath     VARCHAR(500) NULL,
            OrderIndex    INT DEFAULT 0 NOT NULL,
            TimerDuration INT DEFAULT 30 NULL,
            CONSTRAINT Questions_ibfk_1
                FOREIGN KEY (QuizId) REFERENCES Quizzes (QuizId)
                ON DELETE CASCADE,
            INDEX idx_quiz (QuizId),
            INDEX idx_order (QuizId, OrderIndex)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    ");

    // Create Answers table
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS Answers (
            AnswerId     INT AUTO_INCREMENT PRIMARY KEY,
            QuestionId   INT NOT NULL,
            AnswerText   TEXT NOT NULL,
            OptionLetter ENUM('A', 'B', 'C', 'D') NOT NULL,
            IsCorrect    TINYINT(1) DEFAULT 0 NULL,
            CONSTRAINT Answers_ibfk_1
                FOREIGN KEY (QuestionId) REFERENCES Questions (QuestionId)
                ON DELETE CASCADE,
            INDEX idx_question (QuestionId)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    ");

    error_log('Quiz tables created successfully');

    // Note: Triggers need to be created separately via SQL as they require DELIMITER
    // They should be created using the database/setup.sql script
}

/**
 * Verify tables exist
 *
 * @param PDO $pdo Database connection
 * @return array Status of each table
 */
function verifyTables($pdo) {
    $tables = ['Quizzes', 'Questions', 'Answers'];
    $status = [];

    foreach ($tables as $table) {
        try {
            $stmt = $pdo->query("SHOW TABLES LIKE '$table'");
            $status[$table] = ($stmt->rowCount() > 0);
        } catch (Exception $e) {
            $status[$table] = false;
        }
    }

    return $status;
}

