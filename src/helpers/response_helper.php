<?php
/**
 * Helper functions for sending standardized API responses
 */

/**
 * Send a JSON response with appropriate HTTP status code
 *
 * @param mixed $data The data to send
 * @param int $status HTTP status code
 * @return void
 */
function send_response($data, $status = 200) {
    // Clean any output buffers to ensure pure JSON response (no BOM, no whitespace)
    while (ob_get_level()) {
        ob_end_clean();
    }

    header('Content-Type: application/json; charset=utf-8');
    http_response_code($status);
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

/**
 * Send a successful response
 *
 * @param mixed $data The data to include
 * @param string $message Success message
 * @return void
 */
function send_success($data = null, $message = 'Success') {
    $response = [
        'status' => 'success',
        'message' => $message
    ];

    if ($data !== null) {
        $response['data'] = $data;
    }

    send_response($response);
}

/**
 * Send an error response
 *
 * @param string $message Error message
 * @param int $status HTTP status code
 * @param array $errors Additional error details
 * @return void
 */
function send_error($message = 'An error occurred', $status = 400, $errors = []) {
    $response = [
        'status' => 'error',
        'message' => $message
    ];

    if (!empty($errors)) {
        $response['errors'] = $errors;
    }

    send_response($response, $status);
}

/**
 * Send a validation error response
 *
 * @param array $errors Validation errors
 * @return void
 */
function send_validation_error($errors) {
    send_error('Validation failed', 422, $errors);
}

/**
 * Send a not found response
 *
 * @param string $message Not found message
 * @return void
 */
function send_not_found($message = 'Resource not found') {
    send_error($message, 404);
}

/**
 * Send an unauthorized response
 *
 * @param string $message Unauthorized message
 * @return void
 */
function send_unauthorized($message = 'Unauthorized') {
    send_error($message, 401);
}

/**
 * Send a forbidden response
 *
 * @param string $message Forbidden message
 * @return void
 */
function send_forbidden($message = 'Forbidden') {
    send_error($message, 403);
}
