<?php
require __DIR__ . '/../helpers.php';
require __DIR__ . '/../middleware/auth.php';

$config = require __DIR__ . '/../config/config.php';

$method = $_SERVER['REQUEST_METHOD'];

if ($method === 'POST') {
    $data = getRequestData();
    $errors = validateInput($data, ['email', 'password']);
    
    if (!empty($errors)) {
        sendResponse(400, ['error' => 'Validation failed', 'details' => $errors]);
    }
    
    $pdo = getDB();
    $email = $data['email'];
    $password = $data['password'];
    
    $stmt = $pdo->prepare("SELECT id, email, password_hash FROM users WHERE email = ?");
    $stmt->execute([$email]);
    $user = $stmt->fetch();
    
    if (!$user) {
        $passwordHash = password_hash($password, PASSWORD_DEFAULT);
        $stmt = $pdo->prepare("INSERT INTO users (email, password_hash) VALUES (?, ?)");
        $stmt->execute([$email, $passwordHash]);
        $userId = $pdo->lastInsertId();
    } else {
        if (!password_verify($password, $user['password_hash'])) {
            sendResponse(401, ['error' => 'Invalid credentials']);
        }
        $userId = $user['id'];
    }
    
    $GLOBALS['requestUserId'] = $userId;
    
    $payload = [
        'sub' => $userId,
        'email' => $email,
        'iat' => time(),
        'exp' => time() + (24 * 60 * 60)
    ];
    
    $token = generateJWT($payload, $config['jwt_secret']);
    
    sendResponse(200, [
        'success' => true,
        'data' => [
            'token' => $token,
            'expires_in' => 86400
        ],
        'message' => 'Authentication successful'
    ]);
} else {
    sendResponse(405, ['error' => 'Method not allowed', 'allowed_methods' => ['POST']]);
}
