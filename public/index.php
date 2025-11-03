<?php
/**
 * Main Entry Point
 * Redirects to API documentation for root and /api requests
 */

// Check if this is a request to the root or /api
$uri = $_SERVER['REQUEST_URI'];
$path = parse_url($uri, PHP_URL_PATH);

// Remove trailing slashes
$path = rtrim($path, '/');

// If accessing root or just /api (without specific endpoint), show documentation
if ($path === '' || $path === '/' || $path === '/api') {
    // Redirect to API documentation
    header('Location: /api-docs.html');
    exit;
}

// Otherwise, this should be handled by the web server or 404
http_response_code(404);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>404 - Page Not Found</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            display: flex;
            justify-content: center;
            align-items: center;
            height: 100vh;
            margin: 0;
        }
        .container {
            background: white;
            padding: 60px 40px;
            border-radius: 20px;
            box-shadow: 0 20px 60px rgba(0,0,0,0.3);
            text-align: center;
            max-width: 500px;
        }
        h1 {
            font-size: 4em;
            color: #667eea;
            margin: 0;
        }
        h2 {
            color: #333;
            margin: 20px 0;
        }
        p {
            color: #666;
            margin: 20px 0;
        }
        a {
            display: inline-block;
            padding: 15px 30px;
            background: #667eea;
            color: white;
            text-decoration: none;
            border-radius: 8px;
            font-weight: 600;
            margin-top: 20px;
            transition: all 0.3s;
        }
        a:hover {
            background: #764ba2;
            transform: translateY(-2px);
        }
    </style>
</head>
<body>
    <div class="container">
        <h1>404</h1>
        <h2>Page Not Found</h2>
        <p>The page you're looking for doesn't exist.</p>
        <a href="/api-docs.html">📚 View API Documentation</a>
    </div>
</body>
</html>

        $request_uri = strstr($request_uri, '?', true);
    }

    // Extract API endpoint - assuming a base path of /api
    $path = str_replace('/api/', '', $request_uri);
    $path = trim($path, '/');
    $segments = explode('/', $path);

    // Special case for health check
    if ($request_method === 'GET' && ($path === 'health' || $path === '')) {
        http_response_code(200);
        echo json_encode([
            'status' => 'ok',
            'message' => 'API is working correctly',
            'timestamp' => date('c'),
            'path' => $path,
            'original_uri' => $request_uri
        ]);
        exit;
    }

    // Extract request data
    $data = [];
    if ($request_method === 'POST' || $request_method === 'PUT') {
        $input = file_get_contents('php://input');
        $data = json_decode($input, true) ?? [];
    }

    // Add query string parameters to data for GET requests
    if ($request_method === 'GET') {
        $data = $_GET;
    }

    // Route the request
    try {
        require_once __DIR__ . '/../src/routes.php';
    } catch (Exception $e) {
        // Log the error
        error_log('API Routing Error: ' . $e->getMessage());
        // Return a JSON error response
        http_response_code(500);
        echo json_encode([
            'status' => 'error',
            'message' => 'Internal server error'
        ]);
    }
} else {
    // This is a documentation request - serve the API documentation
    if ($_SERVER['REQUEST_URI'] === '/' || $_SERVER['REQUEST_URI'] === '') {
        header('Content-Type: text/html; charset=UTF-8');
        include __DIR__ . '/api-docs.html';
    } else {
        // Handle 404 for non-API requests that don't match the root
        header('Content-Type: text/html; charset=UTF-8');
        http_response_code(404);
        echo '<h1>404 Not Found</h1>';
        echo '<p>The requested page could not be found.</p>';
    }
}