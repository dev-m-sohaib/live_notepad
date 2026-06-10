<?php
$startTime = microtime(true);

require __DIR__ . '/helpers.php';
require __DIR__ . '/middleware/logger.php';

header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

$requestUri = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
$basePath = '/live_notepad/api';
$path = str_replace($basePath, '', $requestUri);
 
if (empty($path) || $path === '/') {
    $path = isset($_GET['path']) ? $_GET['path'] : '/v1/auth';
}

$requestData = getRequestData();
$userId = null;

try {
    if (strpos($path, '/v1/auth') === 0) {
        require __DIR__ . '/v1/auth.php';
    } elseif (strpos($path, '/v1/notes') === 0) {
        $_SERVER['PATH_INFO'] = substr($path, strlen('/v1/notes'));
        require __DIR__ . '/v1/notes.php';
    } else {
        sendResponse(404, ['error' => 'Endpoint not found', 'version' => 'v1', 'path' => $path]);
    }
} catch (Exception $e) {
    sendResponse(500, ['error' => 'Internal server error', 'message' => $e->getMessage()]);
} finally {
    $endTime = microtime(true);
    $responseTime = round(($endTime - $startTime) * 1000, 2);
    $responseCode = http_response_code();
    
    if (isset($userId) || function_exists('authenticate')) {
        try {
            if (isset($user) && isset($user['sub'])) {
                $userId = $user['sub'];
            }
        } catch (Exception $e) {}
    }
    
    logRequestToDB($userId, $_SERVER['REQUEST_METHOD'], $requestUri, $requestData, $responseCode, $responseTime);
}
