# Quiz API - Developer Worksheet

## Table of Contents
1. [Overview](#overview)
2. [Database Schema](#database-schema)
3. [Authentication](#authentication)
4. [Request/Response Format](#requestresponse-format)
5. [Error Handling](#error-handling)
6. [API Endpoints](#api-endpoints)
7. [Code Examples](#code-examples)
8. [Best Practices](#best-practices)
9. [Testing](#testing)

---

## Overview

### What is this API?
A RESTful API for managing quizzes, questions, and answers. Designed for quiz applications where each quiz contains multiple questions, and each question has exactly 4 multiple-choice answers (A, B, C, D).

### Base URL
```
Production: https://api-pq.rouzbehsayadifar.com/api
Development: http://localhost/api
```

### Key Features
- ✅ Full CRUD operations for Quizzes, Questions, and Answers
- ✅ Database-enforced business rules (triggers)
- ✅ Image upload support for questions
- ✅ Bulk answer creation
- ✅ Quiz activation/deactivation
- ✅ No authentication required (public API)
- ✅ CORS enabled for cross-origin requests

---

## Database Schema

### Tables Overview

#### Quizzes
```sql
QuizId       INT (PK, Auto Increment)
Name         VARCHAR(255) NOT NULL
Description  TEXT
CreatedDate  DATETIME (Default: CURRENT_TIMESTAMP)
IsActive     TINYINT(1) (Default: 1)
```

#### Questions
```sql
QuestionId    INT (PK, Auto Increment)
QuizId        INT (FK → Quizzes.QuizId) ON DELETE CASCADE
QuestionText  TEXT NOT NULL
ImagePath     VARCHAR(500)
OrderIndex    INT (Default: 0)
TimerDuration INT (Default: 30, Range: 10-300)
```

#### Answers
```sql
AnswerId     INT (PK, Auto Increment)
QuestionId   INT (FK → Questions.QuestionId) ON DELETE CASCADE
AnswerText   TEXT NOT NULL
OptionLetter ENUM('A','B','C','D') NOT NULL
IsCorrect    TINYINT(1) (Default: 0)
```

### Database Constraints

**Enforced by Triggers:**
1. Each question must have **exactly 4 answers** (A, B, C, D)
2. Each question can have **only 1 correct answer**
3. Timer duration must be **between 10-300 seconds**
4. Cannot delete an answer if question would have < 4 answers

**Enforced by Foreign Keys:**
- Deleting a Quiz → Cascades to Questions → Cascades to Answers
- Deleting a Question → Cascades to Answers

---

## Authentication

### Current Status
**No authentication required** - All endpoints are public and open for development.

### Making Requests
Simply make HTTP requests to the endpoints without any authentication headers:
```http
GET /api/quizzes
Content-Type: application/json
```

### Future Implementation (Optional)
To enable authentication later:
1. Create user/token management system
2. Modify `public/api.php` to check authentication
3. Use bearer tokens in Authorization header:
```http
Authorization: Bearer your-token-here
```

---

## Request/Response Format

### Request Format

**Headers:**
```http
Content-Type: application/json
Accept: application/json
```

**Body (JSON):**
```json
{
  "field_name": "value",
  "another_field": 123
}
```

### Response Format

**Success Response:**
```json
{
  "status": "success",
  "message": "Operation completed successfully",
  "data": {
    "quiz": { ... }
  }
}
```

**Error Response:**
```json
{
  "status": "error",
  "message": "Error description",
  "errors": {
    "field_name": "Specific error message"
  }
}
```

### HTTP Status Codes
| Code | Meaning | Usage |
|------|---------|-------|
| 200 | OK | Successful GET, PUT, DELETE |
| 400 | Bad Request | Validation errors, constraint violations |
| 404 | Not Found | Resource doesn't exist |
| 422 | Unprocessable Entity | Validation failed |
| 500 | Internal Server Error | Server/database errors |

---

## Error Handling

### Common Errors

**Validation Errors (422):**
```json
{
  "status": "error",
  "message": "Validation failed",
  "errors": {
    "name": "Quiz name is required",
    "timer_duration": "Timer duration must be between 10 and 300 seconds"
  }
}
```

**Constraint Violations (400):**
```json
{
  "status": "error",
  "message": "A question can only have 4 answers"
}
```

**Not Found (404):**
```json
{
  "status": "error",
  "message": "Quiz not found"
}
```

---

## API Endpoints

### Quick Reference Table

| Method | Endpoint | Description | Auth |
|--------|----------|-------------|------|
| GET | `/health` | Health check | No |
| **Quizzes** | | | |
| GET | `/quizzes` | List all quizzes | No |
| GET | `/quizzes/{id}` | Get single quiz | No |
| POST | `/quizzes` | Create quiz | No |
| PUT | `/quizzes/{id}` | Update quiz | No |
| DELETE | `/quizzes/{id}` | Delete quiz | No |
| GET | `/quizzes/{id}/questions` | Get quiz with questions | No |
| POST | `/quizzes/{id}/toggle` | Toggle active status | No |
| **Questions** | | | |
| GET | `/questions` | List all questions | No |
| GET | `/questions/{id}` | Get single question | No |
| POST | `/questions` | Create question | No |
| PUT | `/questions/{id}` | Update question | No |
| DELETE | `/questions/{id}` | Delete question | No |
| GET | `/questions/{id}/answers` | Get question's answers | No |
| POST | `/questions/{id}/image` | Upload image | No |
| **Answers** | | | |
| GET | `/answers` | List all answers | No |
| GET | `/answers/{id}` | Get single answer | No |
| POST | `/answers` | Create answer | No |
| PUT | `/answers/{id}` | Update answer | No |
| DELETE | `/answers/{id}` | Delete answer | No |
| POST | `/answers/bulk` | Bulk create 4 answers | No |

---

## Code Examples

### JavaScript (Fetch API)

#### Create a Quiz
```javascript
async function createQuiz() {
  const response = await fetch('https://your-domain.com/api/quizzes', {
    method: 'POST',
    headers: {
      'Content-Type': 'application/json'
    },
    body: JSON.stringify({
      name: 'Geography Quiz',
      description: 'Test your geography knowledge',
      is_active: 1
    })
  });
  
  const result = await response.json();
  
  if (result.status === 'success') {
    console.log('Quiz created:', result.data.quiz);
    return result.data.quiz.QuizId;
  } else {
    console.error('Error:', result.message);
  }
}
```

#### Create Question with Answers
```javascript
async function createCompleteQuestion(quizId) {
  // Step 1: Create question
  const questionResponse = await fetch('https://your-domain.com/api/questions', {
    method: 'POST',
    headers: { 'Content-Type': 'application/json' },
    body: JSON.stringify({
      quiz_id: quizId,
      question_text: 'What is the capital of France?',
      timer_duration: 30,
      order_index: 0
    })
  });
  
  const questionResult = await questionResponse.json();
  const questionId = questionResult.data.question.QuestionId;
  
  // Step 2: Create answers in bulk
  const answersResponse = await fetch('https://your-domain.com/api/answers/bulk', {
    method: 'POST',
    headers: { 'Content-Type': 'application/json' },
    body: JSON.stringify({
      question_id: questionId,
      answers: [
        { answer_text: 'Paris', option_letter: 'A', is_correct: 1 },
        { answer_text: 'London', option_letter: 'B', is_correct: 0 },
        { answer_text: 'Berlin', option_letter: 'C', is_correct: 0 },
        { answer_text: 'Madrid', option_letter: 'D', is_correct: 0 }
      ]
    })
  });
  
  return await answersResponse.json();
}
```

#### Get Complete Quiz
```javascript
async function getQuizWithQuestions(quizId) {
  const response = await fetch(`https://your-domain.com/api/quizzes/${quizId}/questions`);
  const result = await response.json();
  
  if (result.status === 'success') {
    const quiz = result.data.questions;
    // quiz is an array of questions, each with an 'answers' array
    quiz.forEach(question => {
      console.log('Question:', question.QuestionText);
      question.answers.forEach(answer => {
        console.log(`  ${answer.OptionLetter}: ${answer.AnswerText}`);
      });
    });
  }
}
```

#### Upload Question Image
```javascript
async function uploadQuestionImage(questionId, imageFile) {
  const formData = new FormData();
  formData.append('image', imageFile);
  
  const response = await fetch(`https://your-domain.com/api/questions/${questionId}/image`, {
    method: 'POST',
    body: formData
    // Don't set Content-Type header - browser will set it with boundary
  });
  
  return await response.json();
}
```

### PHP (cURL)

#### Create Quiz
```php
<?php
function createQuiz($name, $description, $isActive = 1) {
    $url = 'https://your-domain.com/api/quizzes';
    $data = [
        'name' => $name,
        'description' => $description,
        'is_active' => $isActive
    ];
    
    $ch = curl_init($url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
    curl_setopt($ch, CURLOPT_HTTPHEADER, [
        'Content-Type: application/json'
    ]);
    
    $response = curl_exec($ch);
    curl_close($ch);
    
    return json_decode($response, true);
}

$result = createQuiz('My Quiz', 'Description here');
if ($result['status'] === 'success') {
    $quizId = $result['data']['quiz']['QuizId'];
    echo "Quiz created with ID: $quizId\n";
}
?>
```

### Python (requests)

#### Create Complete Quiz
```python
import requests

API_BASE = 'https://your-domain.com/api'

def create_complete_quiz():
    # Create quiz
    quiz_data = {
        'name': 'Science Quiz',
        'description': 'Basic science questions',
        'is_active': 1
    }
    response = requests.post(f'{API_BASE}/quizzes', json=quiz_data)
    quiz = response.json()['data']['quiz']
    quiz_id = quiz['QuizId']
    
    # Create question
    question_data = {
        'quiz_id': quiz_id,
        'question_text': 'What is H2O?',
        'timer_duration': 20,
        'order_index': 0
    }
    response = requests.post(f'{API_BASE}/questions', json=question_data)
    question = response.json()['data']['question']
    question_id = question['QuestionId']
    
    # Create answers
    answers_data = {
        'question_id': question_id,
        'answers': [
            {'answer_text': 'Water', 'option_letter': 'A', 'is_correct': 1},
            {'answer_text': 'Oxygen', 'option_letter': 'B', 'is_correct': 0},
            {'answer_text': 'Hydrogen', 'option_letter': 'C', 'is_correct': 0},
            {'answer_text': 'Carbon', 'option_letter': 'D', 'is_correct': 0}
        ]
    }
    response = requests.post(f'{API_BASE}/answers/bulk', json=answers_data)
    
    return response.json()

result = create_complete_quiz()
print(result)
```

### cURL (Command Line)

#### Complete Workflow
```bash
# 1. Create Quiz
curl -X POST https://your-domain.com/api/quizzes \
  -H "Content-Type: application/json" \
  -d '{"name":"History Quiz","description":"World history","is_active":1}'

# Response: {"status":"success","data":{"quiz":{"QuizId":1,...}}}

# 2. Create Question
curl -X POST https://your-domain.com/api/questions \
  -H "Content-Type: application/json" \
  -d '{"quiz_id":1,"question_text":"Who discovered America?","timer_duration":30}'

# Response: {"status":"success","data":{"question":{"QuestionId":1,...}}}

# 3. Create Answers (Bulk)
curl -X POST https://your-domain.com/api/answers/bulk \
  -H "Content-Type: application/json" \
  -d '{
    "question_id":1,
    "answers":[
      {"answer_text":"Christopher Columbus","option_letter":"A","is_correct":1},
      {"answer_text":"Ferdinand Magellan","option_letter":"B","is_correct":0},
      {"answer_text":"Vasco da Gama","option_letter":"C","is_correct":0},
      {"answer_text":"Marco Polo","option_letter":"D","is_correct":0}
    ]
  }'

# 4. Get Complete Quiz
curl https://your-domain.com/api/quizzes/1/questions

# 5. Upload Image
curl -X POST https://your-domain.com/api/questions/1/image \
  -F "image=@/path/to/image.jpg"
```

---

## Best Practices

### 1. Always Use Bulk Answer Creation
**❌ Bad - Individual Creation:**
```javascript
// DON'T: Create answers one by one
for (let answer of answers) {
  await fetch('/api/answers', {
    method: 'POST',
    body: JSON.stringify(answer)
  });
}
```

**✅ Good - Bulk Creation:**
```javascript
// DO: Create all 4 answers at once
await fetch('/api/answers/bulk', {
  method: 'POST',
  body: JSON.stringify({
    question_id: questionId,
    answers: allFourAnswers
  })
});
```

### 2. Handle Errors Properly
```javascript
async function apiCall(url, options) {
  try {
    const response = await fetch(url, options);
    const result = await response.json();
    
    if (result.status === 'error') {
      // Handle API-level errors
      if (result.errors) {
        // Validation errors
        Object.keys(result.errors).forEach(field => {
          console.error(`${field}: ${result.errors[field]}`);
        });
      } else {
        console.error(result.message);
      }
      return null;
    }
    
    return result.data;
  } catch (error) {
    // Handle network errors
    console.error('Network error:', error);
    return null;
  }
}
```

### 3. Validate Before Sending
```javascript
function validateQuizData(data) {
  const errors = {};
  
  if (!data.name || data.name.trim().length === 0) {
    errors.name = 'Quiz name is required';
  }
  
  if (data.timer_duration && (data.timer_duration < 10 || data.timer_duration > 300)) {
    errors.timer_duration = 'Timer must be between 10 and 300 seconds';
  }
  
  return Object.keys(errors).length === 0 ? null : errors;
}
```

### 4. Use Query Parameters for Filtering
```javascript
// Get only active quizzes
const response = await fetch('/api/quizzes?is_active=1');

// Get questions for a specific quiz
const response = await fetch('/api/questions?quiz_id=5');

// Get answers for a specific question
const response = await fetch('/api/answers?question_id=10');
```

### 5. Cache Quiz Data
```javascript
class QuizCache {
  constructor() {
    this.cache = new Map();
  }
  
  async getQuiz(quizId) {
    if (this.cache.has(quizId)) {
      return this.cache.get(quizId);
    }
    
    const response = await fetch(`/api/quizzes/${quizId}/questions`);
    const result = await response.json();
    
    if (result.status === 'success') {
      this.cache.set(quizId, result.data.questions);
      return result.data.questions;
    }
    
    return null;
  }
  
  invalidate(quizId) {
    this.cache.delete(quizId);
  }
}
```

---

## Testing

### Interactive Web Tester
Open in browser:
```
http://your-domain.com/test-api.html
```

### Health Check
```bash
curl http://your-domain.com/api/health
```

Expected response:
```json
{
  "status": "ok",
  "message": "Quiz API is working correctly",
  "timestamp": "2025-11-03T12:00:00+00:00"
}
```

### Testing Checklist

- [ ] Health endpoint responds
- [ ] Can create a quiz
- [ ] Can retrieve quiz by ID
- [ ] Can update quiz
- [ ] Can delete quiz
- [ ] Can create a question
- [ ] Can upload question image
- [ ] Can bulk create 4 answers
- [ ] Can retrieve complete quiz with questions & answers
- [ ] Trigger constraints work (try adding 5th answer - should fail)
- [ ] Cascade deletes work (delete quiz, verify questions deleted)

---

## Troubleshooting

### Common Issues

**Issue: "Database connection failed"**
- Check `.env` file has correct credentials
- Verify MySQL is running
- Verify database exists

**Issue: "A question can only have 4 answers"**
- You're trying to add a 5th answer
- Use bulk creation or delete existing answer first

**Issue: "Question already has answers"**
- Bulk creation only works on questions with 0 answers
- Use update endpoint to modify existing answers

**Issue: "Route not found"**
- Check URL is correct
- Verify `.htaccess` exists and `mod_rewrite` is enabled

---

## Support

For complete API documentation, see:
- `PROJECT_COMPLETE.md` - Full project overview
- `test-api.html` - Interactive tester

Database schema:
- `database/script.sql` - Complete schema with triggers

---

**API Version:** 1.0  
**Last Updated:** November 3, 2025  
**Status:** Production Ready

