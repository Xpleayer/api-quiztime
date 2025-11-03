<?php

use App\Http\Controllers\QuizController;
use App\Http\Controllers\QuestionController;
use App\Http\Controllers\AnswerController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API Routes - Quiz API
|--------------------------------------------------------------------------
|
| Here is where you can register API routes for your application. These
| routes are loaded by the RouteServiceProvider and all of them will
| be assigned to the "api" middleware group. Make something great!
|
*/

// Public health check route
Route::get('/health', function () {
    return response()->json([
        'status' => 'ok',
        'message' => 'Quiz API is working correctly',
        'timestamp' => now()->toIso8601String()
    ]);
});

// Quiz routes - all public for now
Route::prefix('quizzes')->group(function () {
    Route::get('/', [QuizController::class, 'index']);
    Route::get('/{id}', [QuizController::class, 'show']);
    Route::post('/', [QuizController::class, 'store']);
    Route::put('/{id}', [QuizController::class, 'update']);
    Route::delete('/{id}', [QuizController::class, 'destroy']);
    Route::get('/{id}/questions', [QuizController::class, 'getQuestions']);
    Route::post('/{id}/toggle', [QuizController::class, 'toggleStatus']);
});

// Question routes
Route::prefix('questions')->group(function () {
    Route::get('/', [QuestionController::class, 'index']);
    Route::get('/{id}', [QuestionController::class, 'show']);
    Route::post('/', [QuestionController::class, 'store']);
    Route::put('/{id}', [QuestionController::class, 'update']);
    Route::delete('/{id}', [QuestionController::class, 'destroy']);
    Route::get('/{id}/answers', [QuestionController::class, 'getAnswers']);
    Route::post('/{id}/image', [QuestionController::class, 'uploadImage']);
});

// Answer routes
Route::prefix('answers')->group(function () {
    Route::get('/', [AnswerController::class, 'index']);
    Route::get('/{id}', [AnswerController::class, 'show']);
    Route::post('/', [AnswerController::class, 'store']);
    Route::put('/{id}', [AnswerController::class, 'update']);
    Route::delete('/{id}', [AnswerController::class, 'destroy']);
    Route::post('/bulk', [AnswerController::class, 'bulkCreate']);
});

