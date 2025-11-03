<?php
/**
 * Helper functions for authentication and authorization
 */

// Include database configuration and connection
require_once __DIR__ . '/../config/database.php';

/**
 * Get the bearer token from the Authorization header
 *
 * @return string|null
 */
function get_bearer_token() {
    $headers = getallheaders();
    $auth_header = isset($headers['Authorization']) ? $headers['Authorization'] : '';

    if (preg_match('/Bearer\s+(.*)$/i', $auth_header, $matches)) {
        return $matches[1];
    }

    return null;
}

/**
 * Verify if the provided token is valid
 *
 * @param string $token The bearer token
 * @return array|false User data if token is valid, false otherwise
 */
function verify_token($token) {
    if (empty($token)) {
        return false;
    }

    $pdo = getDatabaseConnection();

    // First, check if auth_tokens table exists
    $stmt = $pdo->query("SHOW TABLES LIKE 'auth_tokens'");
    $tableExists = ($stmt->rowCount() > 0);

    if (!$tableExists) {
        // Create auth_tokens table if it doesn't exist
        $pdo->exec("CREATE TABLE auth_tokens (
            id INT AUTO_INCREMENT PRIMARY KEY,
            user_id BIGINT NOT NULL,
            token VARCHAR(255) NOT NULL,
            expires_at DATETIME NOT NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (user_id) REFERENCES User(user_id) ON DELETE CASCADE,
            UNIQUE(token)
        )");
    }

    $stmt = $pdo->prepare('SELECT user_id FROM auth_tokens WHERE token = :token AND expires_at > NOW()');
    $stmt->execute(['token' => $token]);

    $result = $stmt->fetch();

    if (!$result) {
        return false;
    }

    // Get user data - select all columns and adjust for the new schema
    $stmt = $pdo->prepare('SELECT * FROM User WHERE user_id = :id');
    $stmt->execute(['id' => $result['user_id']]);
    $user = $stmt->fetch();

    return $user ?: false;
}

/**
 * Create a new authentication token for a user
 *
 * @param int $userId The user ID
 * @return string The generated token
 */
function create_auth_token($userId) {
    $token = bin2hex(random_bytes(32));
    $expires = date('Y-m-d H:i:s', strtotime('+30 days'));

    $pdo = getDatabaseConnection();

    // First, check if auth_tokens table exists
    $stmt = $pdo->query("SHOW TABLES LIKE 'auth_tokens'");
    $tableExists = ($stmt->rowCount() > 0);

    if (!$tableExists) {
        // Create auth_tokens table if it doesn't exist
        $pdo->exec("CREATE TABLE auth_tokens (
            id INT AUTO_INCREMENT PRIMARY KEY,
            user_id BIGINT NOT NULL,
            token VARCHAR(255) NOT NULL,
            expires_at DATETIME NOT NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (user_id) REFERENCES User(user_id) ON DELETE CASCADE,
            UNIQUE(token)
        )");
    }

    $stmt = $pdo->prepare('INSERT INTO auth_tokens (user_id, token, expires_at) VALUES (:user_id, :token, :expires_at)');
    $stmt->execute([
        'user_id' => $userId,
        'token' => $token,
        'expires_at' => $expires
    ]);

    return $token;
}

/**
 * Authenticate the current request and get user data
 *
 * @return array|false User data or false if authentication fails
 */
function authenticate() {
    $token = get_bearer_token();
    return verify_token($token);
}

/**
 * Check if the current user has a specific role
 *
 * @param array $user The user data
 * @param string|array $roles Role or roles to check
 * @return bool True if user has the required role
 */
function has_role($user, $roles) {
    if (!$user || !isset($user['role'])) {
        return false;
    }

    if (is_string($roles)) {
        return $user['role'] === $roles;
    }

    return in_array($user['role'], (array) $roles);
}

/**
 * Require authentication for the current request
 *
 * @return array The authenticated user's data
 */
function require_auth() {
    $user = authenticate();

    if (!$user) {
        send_unauthorized('Authentication required');
    }

    return $user;
}

/**
 * Require specific role for the current request
 *
 * @param string|array $roles Role or roles required
 * @return array The authenticated user's data
 */
function require_role($roles) {
    $user = require_auth();

    if (!has_role($user, $roles)) {
        send_forbidden('Insufficient permissions');
    }

    return $user;
}

/**
 * Revoke a user's authentication token
 *
 * @param string $token The token to revoke
 * @return bool True if token was revoked
 */
function revoke_token($token) {
    $pdo = getDatabaseConnection();
    $stmt = $pdo->prepare('DELETE FROM auth_tokens WHERE token = :token');
    $stmt->execute(['token' => $token]);

    return $stmt->rowCount() > 0;
}
