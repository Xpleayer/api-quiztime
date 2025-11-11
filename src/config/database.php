<?php
/**
 * Database configuration and connection handling
 */

// Load environment variables from .env file if it exists
$envFile = __DIR__ . '/../../.env';
if (file_exists($envFile)) {
    $lines = file($envFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    foreach ($lines as $line) {
        if (strpos(trim($line), '#') === 0) {
            continue;
        }

        if (strpos($line, '=') !== false) {
            list($name, $value) = explode('=', $line, 2);
            $name = trim($name);
            $value = trim($value);
            putenv("$name=$value");
            $_ENV[$name] = $value;
        }
    }
}

// Database connection settings
$dbHost = getenv('DB_HOST') ?: 'localhost';
$dbName = getenv('DB_DATABASE') ?: 'formbuilder';
$dbUser = getenv('DB_USERNAME') ?: 'root';
$dbPass = getenv('DB_PASSWORD') ?: '';
$dbPort = getenv('DB_PORT') ?: '3306';

// Only define the function if it hasn't been defined already
if (!function_exists('getDatabaseConnection')) {
    /**
     * Get database connection
     *
     * @return PDO
     */
    function getDatabaseConnection() {
        global $dbHost, $dbName, $dbUser, $dbPass, $dbPort;

        static $pdo = null;

        if ($pdo === null) {
            try {
                $dsn = "mysql:host={$dbHost};dbname={$dbName};port={$dbPort};charset=utf8mb4";
                $options = [
                    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                    PDO::ATTR_EMULATE_PREPARES => false,
                ];

                $pdo = new PDO($dsn, $dbUser, $dbPass, $options);

                // Auto-setup: Check and create tables if they don't exist
                if (file_exists(__DIR__ . '/../helpers/database_helper.php')) {
                    require_once __DIR__ . '/../helpers/database_helper.php';
                    ensureTablesExist($pdo);
                }
            } catch (PDOException $e) {
                http_response_code(500);
                $error_message = 'Database connection failed: ' . $e->getMessage();

                // Additional debugging info (only in development)
                if (getenv('APP_DEBUG') == 'true') {
                    $error_message .= "\nAttempted to connect to: Host: {$dbHost}, DB: {$dbName}, User: {$dbUser}, Port: {$dbPort}";
                }

                die(json_encode([
                    'error' => $error_message,
                    'status' => 'error'
                ]));
            }
        }

        return $pdo;
    }
}

// Return the database configuration
return [
    'host' => $dbHost,
    'database' => $dbName,
    'username' => $dbUser,
    'password' => $dbPass,
    'charset' => 'utf8mb4',
    'port' => $dbPort
];
