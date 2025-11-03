<?php
/**
 * Quiz Controller
 * Handles quiz management operations
 */

/**
 * Get all quizzes
 *
 * @param array $data Request data
 * @return void
 */
function getQuizzes($data = []) {
    $pdo = getDatabaseConnection();

    // Check for filters
    $isActive = isset($_GET['is_active']) ? (int)$_GET['is_active'] : null;

    $query = 'SELECT * FROM Quizzes';
    $params = [];

    if ($isActive !== null) {
        $query .= ' WHERE IsActive = :is_active';
        $params['is_active'] = $isActive;
    }

    $query .= ' ORDER BY CreatedDate DESC';

    $stmt = $pdo->prepare($query);
    $stmt->execute($params);
    $quizzes = $stmt->fetchAll();

    send_success(['quizzes' => $quizzes], 'Quizzes retrieved successfully');
}

/**
 * Get a single quiz by ID
 *
 * @param array $params Path parameters
 * @return void
 */
function getQuiz($params = []) {
    $quizId = $params['id'] ?? null;

    if (!$quizId) {
        send_error('Quiz ID is required', 400);
    }

    $pdo = getDatabaseConnection();
    $stmt = $pdo->prepare('SELECT * FROM Quizzes WHERE QuizId = :id');
    $stmt->execute(['id' => $quizId]);
    $quiz = $stmt->fetch();

    if (!$quiz) {
        send_not_found('Quiz not found');
    }

    send_success(['quiz' => $quiz], 'Quiz retrieved successfully');
}

/**
 * Create a new quiz
 *
 * @param array $data Request data
 * @return void
 */
function createQuiz($data = []) {
    $name = $data['name'] ?? null;
    $description = $data['description'] ?? null;
    $isActive = isset($data['is_active']) ? (int)$data['is_active'] : 1;

    // Validation
    if (!$name) {
        send_validation_error(['name' => 'Quiz name is required']);
    }

    $pdo = getDatabaseConnection();
    $stmt = $pdo->prepare('INSERT INTO Quizzes (Name, Description, IsActive) VALUES (:name, :description, :is_active)');
    $stmt->execute([
        'name' => $name,
        'description' => $description,
        'is_active' => $isActive
    ]);

    $quizId = $pdo->lastInsertId();

    // Fetch the created quiz
    $stmt = $pdo->prepare('SELECT * FROM Quizzes WHERE QuizId = :id');
    $stmt->execute(['id' => $quizId]);
    $quiz = $stmt->fetch();

    send_success(['quiz' => $quiz], 'Quiz created successfully');
}

/**
 * Update a quiz
 *
 * @param array $params Path parameters
 * @param array $data Request data
 * @return void
 */
function updateQuiz($params = [], $data = []) {
    $quizId = $params['id'] ?? null;

    if (!$quizId) {
        send_error('Quiz ID is required', 400);
    }

    $pdo = getDatabaseConnection();

    // Check if quiz exists
    $stmt = $pdo->prepare('SELECT * FROM Quizzes WHERE QuizId = :id');
    $stmt->execute(['id' => $quizId]);
    $quiz = $stmt->fetch();

    if (!$quiz) {
        send_not_found('Quiz not found');
    }

    // Build update query dynamically
    $updates = [];
    $params_array = ['id' => $quizId];

    if (isset($data['name'])) {
        $updates[] = 'Name = :name';
        $params_array['name'] = $data['name'];
    }

    if (isset($data['description'])) {
        $updates[] = 'Description = :description';
        $params_array['description'] = $data['description'];
    }

    if (isset($data['is_active'])) {
        $updates[] = 'IsActive = :is_active';
        $params_array['is_active'] = (int)$data['is_active'];
    }

    if (empty($updates)) {
        send_error('No fields to update', 400);
    }

    $query = 'UPDATE Quizzes SET ' . implode(', ', $updates) . ' WHERE QuizId = :id';
    $stmt = $pdo->prepare($query);
    $stmt->execute($params_array);

    // Fetch updated quiz
    $stmt = $pdo->prepare('SELECT * FROM Quizzes WHERE QuizId = :id');
    $stmt->execute(['id' => $quizId]);
    $quiz = $stmt->fetch();

    send_success(['quiz' => $quiz], 'Quiz updated successfully');
}

/**
 * Delete a quiz
 *
 * @param array $params Path parameters
 * @return void
 */
function deleteQuiz($params = []) {
    $quizId = $params['id'] ?? null;

    if (!$quizId) {
        send_error('Quiz ID is required', 400);
    }

    $pdo = getDatabaseConnection();

    // Check if quiz exists
    $stmt = $pdo->prepare('SELECT * FROM Quizzes WHERE QuizId = :id');
    $stmt->execute(['id' => $quizId]);
    $quiz = $stmt->fetch();

    if (!$quiz) {
        send_not_found('Quiz not found');
    }

    // Delete quiz (cascade will delete related questions and answers)
    $stmt = $pdo->prepare('DELETE FROM Quizzes WHERE QuizId = :id');
    $stmt->execute(['id' => $quizId]);

    send_success(null, 'Quiz deleted successfully');
}

/**
 * Get all questions for a quiz
 *
 * @param array $params Path parameters
 * @return void
 */
function getQuizQuestions($params = []) {
    $quizId = $params['id'] ?? null;

    if (!$quizId) {
        send_error('Quiz ID is required', 400);
    }

    $pdo = getDatabaseConnection();

    // Check if quiz exists
    $stmt = $pdo->prepare('SELECT * FROM Quizzes WHERE QuizId = :id');
    $stmt->execute(['id' => $quizId]);
    $quiz = $stmt->fetch();

    if (!$quiz) {
        send_not_found('Quiz not found');
    }

    // Get questions with their answers
    $stmt = $pdo->prepare('SELECT * FROM Questions WHERE QuizId = :quiz_id ORDER BY OrderIndex ASC');
    $stmt->execute(['quiz_id' => $quizId]);
    $questions = $stmt->fetchAll();

    // Get answers for each question
    foreach ($questions as &$question) {
        $stmt = $pdo->prepare('SELECT * FROM Answers WHERE QuestionId = :question_id ORDER BY OptionLetter ASC');
        $stmt->execute(['question_id' => $question['QuestionId']]);
        $question['answers'] = $stmt->fetchAll();
    }

    send_success(['questions' => $questions], 'Quiz questions retrieved successfully');
}

/**
 * Activate or deactivate a quiz
 *
 * @param array $params Path parameters
 * @param array $data Request data
 * @return void
 */
function toggleQuizStatus($params = [], $data = []) {
    $quizId = $params['id'] ?? null;

    if (!$quizId) {
        send_error('Quiz ID is required', 400);
    }

    $pdo = getDatabaseConnection();

    // Check if quiz exists
    $stmt = $pdo->prepare('SELECT * FROM Quizzes WHERE QuizId = :id');
    $stmt->execute(['id' => $quizId]);
    $quiz = $stmt->fetch();

    if (!$quiz) {
        send_not_found('Quiz not found');
    }

    // Toggle the status
    $newStatus = $quiz['IsActive'] ? 0 : 1;

    $stmt = $pdo->prepare('UPDATE Quizzes SET IsActive = :is_active WHERE QuizId = :id');
    $stmt->execute(['is_active' => $newStatus, 'id' => $quizId]);

    // Fetch updated quiz
    $stmt = $pdo->prepare('SELECT * FROM Quizzes WHERE QuizId = :id');
    $stmt->execute(['id' => $quizId]);
    $quiz = $stmt->fetch();

    send_success(['quiz' => $quiz], 'Quiz status updated successfully');
}

