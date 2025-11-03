<?php
/**
 * Answer Controller
 * Handles answer management operations
 */

/**
 * Get all answers (optionally filtered by question)
 *
 * @param array $data Request data
 * @return void
 */
function getAnswers($data = []) {
    $pdo = getDatabaseConnection();

    $questionId = isset($_GET['question_id']) ? (int)$_GET['question_id'] : null;

    $query = 'SELECT * FROM Answers';
    $params = [];

    if ($questionId !== null) {
        $query .= ' WHERE QuestionId = :question_id';
        $params['question_id'] = $questionId;
    }

    $query .= ' ORDER BY QuestionId, OptionLetter ASC';

    $stmt = $pdo->prepare($query);
    $stmt->execute($params);
    $answers = $stmt->fetchAll();

    send_success(['answers' => $answers], 'Answers retrieved successfully');
}

/**
 * Get a single answer by ID
 *
 * @param array $params Path parameters
 * @return void
 */
function getAnswer($params = []) {
    $answerId = $params['id'] ?? null;

    if (!$answerId) {
        send_error('Answer ID is required', 400);
    }

    $pdo = getDatabaseConnection();
    $stmt = $pdo->prepare('SELECT * FROM Answers WHERE AnswerId = :id');
    $stmt->execute(['id' => $answerId]);
    $answer = $stmt->fetch();

    if (!$answer) {
        send_not_found('Answer not found');
    }

    send_success(['answer' => $answer], 'Answer retrieved successfully');
}

/**
 * Create a new answer
 *
 * @param array $data Request data
 * @return void
 */
function createAnswer($data = []) {
    $questionId = $data['question_id'] ?? null;
    $answerText = $data['answer_text'] ?? null;
    $optionLetter = $data['option_letter'] ?? null;
    $isCorrect = isset($data['is_correct']) ? (int)$data['is_correct'] : 0;

    // Validation
    $errors = [];
    if (!$questionId) {
        $errors['question_id'] = 'Question ID is required';
    }
    if (!$answerText) {
        $errors['answer_text'] = 'Answer text is required';
    }
    if (!$optionLetter) {
        $errors['option_letter'] = 'Option letter is required';
    } elseif (!in_array($optionLetter, ['A', 'B', 'C', 'D'])) {
        $errors['option_letter'] = 'Option letter must be A, B, C, or D';
    }

    if (!empty($errors)) {
        send_validation_error($errors);
    }

    $pdo = getDatabaseConnection();

    // Check if question exists
    $stmt = $pdo->prepare('SELECT * FROM Questions WHERE QuestionId = :id');
    $stmt->execute(['id' => $questionId]);
    if (!$stmt->fetch()) {
        send_not_found('Question not found');
    }

    // Check if this option letter already exists for this question
    $stmt = $pdo->prepare('SELECT * FROM Answers WHERE QuestionId = :question_id AND OptionLetter = :option_letter');
    $stmt->execute(['question_id' => $questionId, 'option_letter' => $optionLetter]);
    if ($stmt->fetch()) {
        send_error('An answer with this option letter already exists for this question', 400);
    }

    try {
        // Insert answer (triggers will validate constraints)
        $stmt = $pdo->prepare('INSERT INTO Answers (QuestionId, AnswerText, OptionLetter, IsCorrect) VALUES (:question_id, :answer_text, :option_letter, :is_correct)');
        $stmt->execute([
            'question_id' => $questionId,
            'answer_text' => $answerText,
            'option_letter' => $optionLetter,
            'is_correct' => $isCorrect
        ]);

        $answerId = $pdo->lastInsertId();

        // Fetch the created answer
        $stmt = $pdo->prepare('SELECT * FROM Answers WHERE AnswerId = :id');
        $stmt->execute(['id' => $answerId]);
        $answer = $stmt->fetch();

        send_success(['answer' => $answer], 'Answer created successfully');
    } catch (PDOException $e) {
        // Handle trigger constraint violations
        if (strpos($e->getMessage(), 'A question can only have 4 answers') !== false) {
            send_error('A question can only have 4 answers', 400);
        } elseif (strpos($e->getMessage(), 'A question can only have one correct answer') !== false) {
            send_error('A question can only have one correct answer', 400);
        } else {
            send_error('Failed to create answer: ' . $e->getMessage(), 500);
        }
    }
}

/**
 * Update an answer
 *
 * @param array $params Path parameters
 * @param array $data Request data
 * @return void
 */
function updateAnswer($params = [], $data = []) {
    $answerId = $params['id'] ?? null;

    if (!$answerId) {
        send_error('Answer ID is required', 400);
    }

    $pdo = getDatabaseConnection();

    // Check if answer exists
    $stmt = $pdo->prepare('SELECT * FROM Answers WHERE AnswerId = :id');
    $stmt->execute(['id' => $answerId]);
    $answer = $stmt->fetch();

    if (!$answer) {
        send_not_found('Answer not found');
    }

    // Build update query dynamically
    $updates = [];
    $params_array = ['id' => $answerId];

    if (isset($data['answer_text'])) {
        $updates[] = 'AnswerText = :answer_text';
        $params_array['answer_text'] = $data['answer_text'];
    }

    if (isset($data['option_letter'])) {
        if (!in_array($data['option_letter'], ['A', 'B', 'C', 'D'])) {
            send_validation_error(['option_letter' => 'Option letter must be A, B, C, or D']);
        }

        // Check if this option letter already exists for this question
        $stmt = $pdo->prepare('SELECT * FROM Answers WHERE QuestionId = :question_id AND OptionLetter = :option_letter AND AnswerId != :answer_id');
        $stmt->execute([
            'question_id' => $answer['QuestionId'],
            'option_letter' => $data['option_letter'],
            'answer_id' => $answerId
        ]);
        if ($stmt->fetch()) {
            send_error('An answer with this option letter already exists for this question', 400);
        }

        $updates[] = 'OptionLetter = :option_letter';
        $params_array['option_letter'] = $data['option_letter'];
    }

    if (isset($data['is_correct'])) {
        $updates[] = 'IsCorrect = :is_correct';
        $params_array['is_correct'] = (int)$data['is_correct'];
    }

    if (empty($updates)) {
        send_error('No fields to update', 400);
    }

    try {
        $query = 'UPDATE Answers SET ' . implode(', ', $updates) . ' WHERE AnswerId = :id';
        $stmt = $pdo->prepare($query);
        $stmt->execute($params_array);

        // Fetch updated answer
        $stmt = $pdo->prepare('SELECT * FROM Answers WHERE AnswerId = :id');
        $stmt->execute(['id' => $answerId]);
        $answer = $stmt->fetch();

        send_success(['answer' => $answer], 'Answer updated successfully');
    } catch (PDOException $e) {
        // Handle trigger constraint violations
        if (strpos($e->getMessage(), 'A question can only have one correct answer') !== false) {
            send_error('A question can only have one correct answer', 400);
        } else {
            send_error('Failed to update answer: ' . $e->getMessage(), 500);
        }
    }
}

/**
 * Delete an answer
 *
 * @param array $params Path parameters
 * @return void
 */
function deleteAnswer($params = []) {
    $answerId = $params['id'] ?? null;

    if (!$answerId) {
        send_error('Answer ID is required', 400);
    }

    $pdo = getDatabaseConnection();

    // Check if answer exists
    $stmt = $pdo->prepare('SELECT * FROM Answers WHERE AnswerId = :id');
    $stmt->execute(['id' => $answerId]);
    $answer = $stmt->fetch();

    if (!$answer) {
        send_not_found('Answer not found');
    }

    try {
        // Delete answer (trigger will validate constraints)
        $stmt = $pdo->prepare('DELETE FROM Answers WHERE AnswerId = :id');
        $stmt->execute(['id' => $answerId]);

        send_success(null, 'Answer deleted successfully');
    } catch (PDOException $e) {
        // Handle trigger constraint violations
        if (strpos($e->getMessage(), 'Cannot delete answer: question must have at least 4 answers') !== false) {
            send_error('Cannot delete answer: question must have at least 4 answers', 400);
        } else {
            send_error('Failed to delete answer: ' . $e->getMessage(), 500);
        }
    }
}

/**
 * Bulk create answers for a question
 *
 * @param array $data Request data
 * @return void
 */
function bulkCreateAnswers($data = []) {
    $questionId = $data['question_id'] ?? null;
    $answers = $data['answers'] ?? [];

    // Validation
    if (!$questionId) {
        send_validation_error(['question_id' => 'Question ID is required']);
    }

    if (!is_array($answers) || count($answers) !== 4) {
        send_validation_error(['answers' => 'Exactly 4 answers are required']);
    }

    $pdo = getDatabaseConnection();

    // Check if question exists
    $stmt = $pdo->prepare('SELECT * FROM Questions WHERE QuestionId = :id');
    $stmt->execute(['id' => $questionId]);
    if (!$stmt->fetch()) {
        send_not_found('Question not found');
    }

    // Check if question already has answers
    $stmt = $pdo->prepare('SELECT COUNT(*) as count FROM Answers WHERE QuestionId = :question_id');
    $stmt->execute(['question_id' => $questionId]);
    $result = $stmt->fetch();
    if ($result['count'] > 0) {
        send_error('Question already has answers. Use update or delete endpoints to modify them.', 400);
    }

    // Validate all answers before inserting
    $optionLetters = [];
    $correctCount = 0;

    foreach ($answers as $answer) {
        if (!isset($answer['answer_text']) || !isset($answer['option_letter'])) {
            send_validation_error(['answers' => 'Each answer must have answer_text and option_letter']);
        }

        if (!in_array($answer['option_letter'], ['A', 'B', 'C', 'D'])) {
            send_validation_error(['answers' => 'Option letters must be A, B, C, or D']);
        }

        if (in_array($answer['option_letter'], $optionLetters)) {
            send_validation_error(['answers' => 'Duplicate option letters are not allowed']);
        }

        $optionLetters[] = $answer['option_letter'];

        if (isset($answer['is_correct']) && $answer['is_correct']) {
            $correctCount++;
        }
    }

    if ($correctCount !== 1) {
        send_validation_error(['answers' => 'Exactly one answer must be marked as correct']);
    }

    try {
        // Begin transaction
        $pdo->beginTransaction();

        $createdAnswers = [];
        foreach ($answers as $answer) {
            $stmt = $pdo->prepare('INSERT INTO Answers (QuestionId, AnswerText, OptionLetter, IsCorrect) VALUES (:question_id, :answer_text, :option_letter, :is_correct)');
            $stmt->execute([
                'question_id' => $questionId,
                'answer_text' => $answer['answer_text'],
                'option_letter' => $answer['option_letter'],
                'is_correct' => isset($answer['is_correct']) ? (int)$answer['is_correct'] : 0
            ]);

            $answerId = $pdo->lastInsertId();

            // Fetch the created answer
            $stmt = $pdo->prepare('SELECT * FROM Answers WHERE AnswerId = :id');
            $stmt->execute(['id' => $answerId]);
            $createdAnswers[] = $stmt->fetch();
        }

        // Commit transaction
        $pdo->commit();

        send_success(['answers' => $createdAnswers], 'Answers created successfully');
    } catch (PDOException $e) {
        // Rollback transaction on error
        $pdo->rollBack();
        send_error('Failed to create answers: ' . $e->getMessage(), 500);
    }
}
