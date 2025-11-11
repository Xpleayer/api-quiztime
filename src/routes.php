<?php
/**
 * API Routes Definition - Quiz API
 */

// Controllers
require_once __DIR__ . '/controllers/QuizController.php';
require_once __DIR__ . '/controllers/QuestionController.php';
require_once __DIR__ . '/controllers/AnswerController.php';

// Define routes
$routes = [
    // Health check route
    'GET:health' => function() {
        send_response([
            'status' => 'ok',
            'message' => 'Quiz API is working correctly',
            'timestamp' => date('c')
        ]);
    },

    // Setup/Install route - Creates tables if they don't exist
    'GET:setup' => function() {
        require_once __DIR__ . '/helpers/database_helper.php';
        $pdo = getDatabaseConnection();

        try {
            // Check current table status
            $tableStatus = verifyTables($pdo);

            // Create tables if needed
            if (!$tableStatus['Quizzes'] || !$tableStatus['Questions'] || !$tableStatus['Answers']) {
                createTables($pdo);
                $tableStatus = verifyTables($pdo);
            }

            send_response([
                'status' => 'ok',
                'message' => 'Database setup complete',
                'tables' => $tableStatus,
                'note' => 'Tables created. Please run database/setup.sql manually to create triggers.'
            ]);
        } catch (Exception $e) {
            send_response([
                'status' => 'error',
                'message' => 'Setup failed: ' . $e->getMessage()
            ], 500);
        }
    },

    // Quiz routes
    'GET:quizzes' => 'getQuizzes',
    'GET:quizzes/{id}' => 'getQuiz',
    'POST:quizzes' => 'createQuiz',
    'PUT:quizzes/{id}' => 'updateQuiz',
    'DELETE:quizzes/{id}' => 'deleteQuiz',
    'GET:quizzes/{id}/questions' => 'getQuizQuestions',
    'POST:quizzes/{id}/toggle' => 'toggleQuizStatus',

    // Question routes
    'GET:questions' => 'getQuestions',
    'GET:questions/{id}' => 'getQuestion',
    'POST:questions' => 'createQuestion',
    'PUT:questions/{id}' => 'updateQuestion',
    'DELETE:questions/{id}' => 'deleteQuestion',
    'GET:questions/{id}/answers' => 'getQuestionAnswers',
    'POST:questions/{id}/image' => 'uploadQuestionImage',

    // Answer routes
    'GET:answers' => 'getAnswers',
    'GET:answers/{id}' => 'getAnswer',
    'POST:answers' => 'createAnswer',
    'PUT:answers/{id}' => 'updateAnswer',
    'DELETE:answers/{id}' => 'deleteAnswer',
    'POST:answers/bulk' => 'bulkCreateAnswers',
];

