<?php
/**
 * Simplified API Router
 */

// Enable error logging
error_reporting(E_ALL);
ini_set('display_errors', '0'); // Don't display errors to output
ini_set('log_errors', '1');
ini_set('error_log', __DIR__ . '/../logs/api_errors.log');

// Set up exception handler
set_exception_handler(function($e) {
    while (ob_get_level()) {
        ob_end_clean();
    }

    error_log('API Exception: ' . $e->getMessage() . ' in ' . $e->getFile() . ':' . $e->getLine());
    error_log('Stack trace: ' . $e->getTraceAsString());

    header('Content-Type: application/json; charset=utf-8');
    http_response_code(500);
    echo json_encode([
        'status' => 'error',
        'message' => 'Internal server error',
        'debug' => [
            'error' => $e->getMessage(),
            'file' => $e->getFile(),
            'line' => $e->getLine()
        ]
    ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
});

// Clear any output buffer and start fresh
if (ob_get_level()) {
    ob_end_clean();
}
ob_start();

// Enable CORS - allow both origins by checking the request origin
$allowedOrigins = [
    'https://ntl-mobile.rouzbehsayadifar.com',
    'https://ntl.rouzbehsayadifar.com',
    'http://api-pq.rouzbehsayadifar.com',
    'https://api-pq.rouzbehsayadifar.com'
];

$origin = isset($_SERVER['HTTP_ORIGIN']) ? $_SERVER['HTTP_ORIGIN'] : '';
if (in_array($origin, $allowedOrigins)) {
    header('Access-Control-Allow-Origin: ' . $origin);
} else {
    // Default fallback
    header('Access-Control-Allow-Origin: *');
}

header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');
header('Access-Control-Allow-Credentials: true');

// Handle preflight OPTIONS requests
if ($_SERVER['REQUEST_METHOD'] == 'OPTIONS') {
    http_response_code(200);
    exit(0);
}

// Include core files
require_once __DIR__ . '/../src/config/database.php';
require_once __DIR__ . '/../src/helpers/response_helper.php';
require_once __DIR__ . '/../src/helpers/auth_helper.php';

// Include the routes file which loads all controllers and defines routes
require_once __DIR__ . '/../src/routes.php';

// Parse request
$method = $_SERVER['REQUEST_METHOD'];
$uri = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
$uri = preg_replace('#^/api/?#', '', $uri);
$uri = trim($uri, '/');

// Parse JSON body for POST, PUT requests
$data = [];
if (in_array($method, ['POST', 'PUT'])) {
    $input = file_get_contents('php://input');
    if (!empty($input)) {
        $data = json_decode($input, true) ?? [];
    }
}

// Extract path parameters from URI
$path_params = [];
$request_method = $_SERVER['REQUEST_METHOD'];
$path = $uri;

// Handle requests
header('Content-Type: application/json');

// Check if route exists in the main routes array
$route_key = $request_method . ':' . $path;
$route_found = false;

// Check for exact match
if (isset($routes[$route_key])) {
    $route_found = true;
    $handler = $routes[$route_key];

    // All endpoints are public for the Quiz API
    // No authentication required

    // Execute the handler
    if (is_callable($handler)) {
        $handler($data);
    } else if (is_string($handler) && function_exists($handler)) {
        $handler($data);
    }
    exit;
}

// Check for parameterized routes if no exact match
if (!$route_found) {
    foreach ($routes as $route_pattern => $handler) {
        list($method, $pattern) = explode(':', $route_pattern, 2);

        // Skip if the method doesn't match
        if ($method !== $request_method) {
            continue;
        }

        // Convert the route pattern to a regex pattern
        $regex_pattern = preg_replace('#{([^}]+)}#', '(?P<$1>[^/]+)', $pattern);
        $regex_pattern = '#^' . $regex_pattern . '$#';

        if (preg_match($regex_pattern, $path, $matches)) {
            $route_found = true;

            // Extract named parameters
            foreach ($matches as $key => $value) {
                if (is_string($key)) {
                    $data[$key] = $value;
                }
            }

            // All quiz endpoints are public - no authentication required for this Quiz API

            // Execute the handler
            if (is_callable($handler)) {
                $handler($data);
            } else if (is_string($handler) && function_exists($handler)) {
                $handler($data);
            }
            exit;
        }
    }
}

// If we get here, no route matched

// If accessing just /api or /api/ without endpoint, redirect to documentation
if ($path === '' || $path === '/') {
    header('Location: /api-docs.html');
    exit;
}

// Otherwise, return 404
header('HTTP/1.1 404 Not Found');
echo json_encode([
    'status' => 'error',
    'message' => 'Endpoint not found: ' . $path,
    'available_endpoints' => [
        'documentation' => '/api-docs.html',
        'health_check' => '/api/health',
        'interactive_tester' => '/test-api.html',
        'developer_guide' => '/database/api_worksheet.md'
    ]
]);


