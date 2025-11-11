<?php
/**
 * Question Controller
 * Handles question management operations
 */

/**
 * Get all questions (optionally filtered by quiz)
 *
 * @param array $data Request data
 * @return void
 */
function getQuestions($data = []) {
    $pdo = getDatabaseConnection();

    $quizId = isset($_GET['quiz_id']) ? (int)$_GET['quiz_id'] : null;

    $query = 'SELECT * FROM Questions';
    $params = [];

    if ($quizId !== null) {
        $query .= ' WHERE QuizId = :quiz_id';
        $params['quiz_id'] = $quizId;
    }

    $query .= ' ORDER BY QuizId, OrderIndex ASC';

    $stmt = $pdo->prepare($query);
    $stmt->execute($params);
    $questions = $stmt->fetchAll();

    // Get answers for each question
    foreach ($questions as &$question) {
        $stmt = $pdo->prepare('SELECT * FROM Answers WHERE QuestionId = :question_id ORDER BY OptionLetter ASC');
        $stmt->execute(['question_id' => $question['QuestionId']]);
        $question['answers'] = $stmt->fetchAll();
    }

    send_success(['questions' => $questions], 'Questions retrieved successfully');
}

/**
 * Get a single question by ID
 *
 * @param array $params Path parameters
 * @return void
 */
function getQuestion($params = []) {
    $questionId = $params['id'] ?? null;

    if (!$questionId) {
        send_error('Question ID is required', 400);
    }

    $pdo = getDatabaseConnection();
    $stmt = $pdo->prepare('SELECT * FROM Questions WHERE QuestionId = :id');
    $stmt->execute(['id' => $questionId]);
    $question = $stmt->fetch();

    if (!$question) {
        send_not_found('Question not found');
    }

    // Get answers for this question
    $stmt = $pdo->prepare('SELECT * FROM Answers WHERE QuestionId = :question_id ORDER BY OptionLetter ASC');
    $stmt->execute(['question_id' => $questionId]);
    $question['answers'] = $stmt->fetchAll();

    send_success(['question' => $question], 'Question retrieved successfully');
}

/**
 * Create a new question
 *
 * @param array $data Request data
 * @return void
 */
function createQuestion($data = []) {
    $quizId = $data['quiz_id'] ?? null;
    $questionText = $data['question_text'] ?? null;
    $imagePath = $data['image_path'] ?? null;
    $orderIndex = isset($data['order_index']) ? (int)$data['order_index'] : 0;
    $timerDuration = isset($data['timer_duration']) ? (int)$data['timer_duration'] : 30;

    // Validation
    $errors = [];
    if (!$quizId) {
        $errors['quiz_id'] = 'Quiz ID is required';
    }
    if (!$questionText) {
        $errors['question_text'] = 'Question text is required';
    }
    if ($timerDuration < 10 || $timerDuration > 300) {
        $errors['timer_duration'] = 'Timer duration must be between 10 and 300 seconds';
    }

    if (!empty($errors)) {
        send_validation_error($errors);
    }

    $pdo = getDatabaseConnection();

    // Check if quiz exists
    $stmt = $pdo->prepare('SELECT * FROM Quizzes WHERE QuizId = :id');
    $stmt->execute(['id' => $quizId]);
    if (!$stmt->fetch()) {
        send_not_found('Quiz not found');
    }

    // Insert question
    $stmt = $pdo->prepare('INSERT INTO Questions (QuizId, QuestionText, ImagePath, OrderIndex, TimerDuration) VALUES (:quiz_id, :question_text, :image_path, :order_index, :timer_duration)');
    $stmt->execute([
        'quiz_id' => $quizId,
        'question_text' => $questionText,
        'image_path' => $imagePath,
        'order_index' => $orderIndex,
        'timer_duration' => $timerDuration
    ]);

    $questionId = $pdo->lastInsertId();

    // Fetch the created question
    $stmt = $pdo->prepare('SELECT * FROM Questions WHERE QuestionId = :id');
    $stmt->execute(['id' => $questionId]);
    $question = $stmt->fetch();
    $question['answers'] = [];

    send_success(['question' => $question], 'Question created successfully');
}

/**
 * Update a question
 *
 * @param array $params Path parameters
 * @param array $data Request data
 * @return void
 */
function updateQuestion($params = [], $data = []) {
    // Router merges path params and body data into first parameter
    // So we need to check both $params and $data
    $allData = array_merge($params, $data);

    $questionId = $allData['id'] ?? null;

    if (!$questionId) {
        send_error('Question ID is required', 400);
    }

    $pdo = getDatabaseConnection();

    // Check if question exists
    $stmt = $pdo->prepare('SELECT * FROM Questions WHERE QuestionId = :id');
    $stmt->execute(['id' => $questionId]);
    $question = $stmt->fetch();

    if (!$question) {
        send_not_found('Question not found');
    }

    // Build update query dynamically
    $updates = [];
    $params_array = ['id' => $questionId];

    if (isset($allData['quiz_id'])) {
        // Validate that the quiz exists
        $stmt = $pdo->prepare('SELECT QuizId FROM Quizzes WHERE QuizId = :quiz_id');
        $stmt->execute(['quiz_id' => $allData['quiz_id']]);
        if (!$stmt->fetch()) {
            send_validation_error(['quiz_id' => 'Quiz not found']);
        }
        $updates[] = 'QuizId = :quiz_id';
        $params_array['quiz_id'] = (int)$allData['quiz_id'];
    }

    if (isset($allData['question_text'])) {
        $updates[] = 'QuestionText = :question_text';
        $params_array['question_text'] = $allData['question_text'];
    }

    if (isset($allData['image_path'])) {
        $updates[] = 'ImagePath = :image_path';
        $params_array['image_path'] = $allData['image_path'];
    }

    if (isset($allData['order_index'])) {
        $updates[] = 'OrderIndex = :order_index';
        $params_array['order_index'] = (int)$allData['order_index'];
    }

    if (isset($allData['timer_duration'])) {
        $timerDuration = (int)$allData['timer_duration'];
        if ($timerDuration < 10 || $timerDuration > 300) {
            send_validation_error(['timer_duration' => 'Timer duration must be between 10 and 300 seconds']);
        }
        $updates[] = 'TimerDuration = :timer_duration';
        $params_array['timer_duration'] = $timerDuration;
    }

    if (empty($updates)) {
        send_error('No fields to update', 400);
    }

    $query = 'UPDATE Questions SET ' . implode(', ', $updates) . ' WHERE QuestionId = :id';
    $stmt = $pdo->prepare($query);
    $stmt->execute($params_array);

    // Fetch updated question
    $stmt = $pdo->prepare('SELECT * FROM Questions WHERE QuestionId = :id');
    $stmt->execute(['id' => $questionId]);
    $question = $stmt->fetch();

    // Get answers
    $stmt = $pdo->prepare('SELECT * FROM Answers WHERE QuestionId = :question_id ORDER BY OptionLetter ASC');
    $stmt->execute(['question_id' => $questionId]);
    $question['answers'] = $stmt->fetchAll();

    send_success(['question' => $question], 'Question updated successfully');
}

/**
 * Delete a question
 *
 * @param array $params Path parameters
 * @return void
 */
function deleteQuestion($params = []) {
    $questionId = $params['id'] ?? null;

    if (!$questionId) {
        send_error('Question ID is required', 400);
    }

    $pdo = getDatabaseConnection();

    // Check if question exists
    $stmt = $pdo->prepare('SELECT * FROM Questions WHERE QuestionId = :id');
    $stmt->execute(['id' => $questionId]);
    $question = $stmt->fetch();

    if (!$question) {
        send_not_found('Question not found');
    }

    // Delete question (cascade will delete related answers)
    $stmt = $pdo->prepare('DELETE FROM Questions WHERE QuestionId = :id');
    $stmt->execute(['id' => $questionId]);

    send_success(null, 'Question deleted successfully');
}

/**
 * Get answers for a specific question
 *
 * @param array $params Path parameters
 * @return void
 */
function getQuestionAnswers($params = []) {
    $questionId = $params['id'] ?? null;

    if (!$questionId) {
        send_error('Question ID is required', 400);
    }

    $pdo = getDatabaseConnection();

    // Check if question exists
    $stmt = $pdo->prepare('SELECT * FROM Questions WHERE QuestionId = :id');
    $stmt->execute(['id' => $questionId]);
    if (!$stmt->fetch()) {
        send_not_found('Question not found');
    }

    // Get answers
    $stmt = $pdo->prepare('SELECT * FROM Answers WHERE QuestionId = :question_id ORDER BY OptionLetter ASC');
    $stmt->execute(['question_id' => $questionId]);
    $answers = $stmt->fetchAll();

    send_success(['answers' => $answers], 'Answers retrieved successfully');
}

/**
 * Upload an image for a question
 *
 * @param array $params Path parameters
 * @return void
 */
function uploadQuestionImage($params = []) {
    $questionId = $params['id'] ?? null;

    if (!$questionId) {
        send_error('Question ID is required', 400);
    }

    if (!isset($_FILES['image'])) {
        send_error('No image file provided', 400);
    }

    $pdo = getDatabaseConnection();

    // Check if question exists
    $stmt = $pdo->prepare('SELECT * FROM Questions WHERE QuestionId = :id');
    $stmt->execute(['id' => $questionId]);
    $question = $stmt->fetch();

    if (!$question) {
        send_not_found('Question not found');
    }

    $file = $_FILES['image'];

    // Validate file
    $allowedTypes = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
    if (!in_array($file['type'], $allowedTypes)) {
        send_error('Invalid file type. Only JPEG, PNG, GIF, and WebP are allowed', 400);
    }

    // Create upload directory if it doesn't exist
    $uploadDir = __DIR__ . '/../../uploads/questions/';
    if (!is_dir($uploadDir)) {
        mkdir($uploadDir, 0777, true);
    }

    // Generate unique filename
    $extension = pathinfo($file['name'], PATHINFO_EXTENSION);
    $filename = 'question_' . $questionId . '_' . time() . '_' . uniqid() . '.' . $extension;
    $filepath = $uploadDir . $filename;

    // Move uploaded file
    if (!move_uploaded_file($file['tmp_name'], $filepath)) {
        send_error('Failed to upload file', 500);
    }

    // Update question with image path
    $imagePath = '/uploads/questions/' . $filename;
    $stmt = $pdo->prepare('UPDATE Questions SET ImagePath = :image_path WHERE QuestionId = :id');
    $stmt->execute(['image_path' => $imagePath, 'id' => $questionId]);

    // Fetch updated question
    $stmt = $pdo->prepare('SELECT * FROM Questions WHERE QuestionId = :id');
    $stmt->execute(['id' => $questionId]);
    $question = $stmt->fetch();

    send_success(['question' => $question, 'image_path' => $imagePath], 'Image uploaded successfully');
}

