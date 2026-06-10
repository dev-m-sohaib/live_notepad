<?php
function authenticate() {
    $config = require __DIR__ . '/../config/config.php';
    
    $headers = getallheaders();
    $authHeader = $headers['Authorization'] ?? '';
    
    if (empty($authHeader) || !preg_match('/Bearer\s+(.*)$/i', $authHeader, $matches)) {
        sendResponse(401, ['error' => 'Unauthorized', 'message' => 'Missing or invalid authorization header']);
    }
    
    $token = $matches[1];
    
    try {
        return decodeJWT($token, $config['jwt_secret']);
    } catch (Exception $e) {
        sendResponse(401, ['error' => 'Unauthorized', 'message' => 'Invalid or expired token']);
    }
}

function generateJWT($payload, $secret) {
    $header = json_encode(['typ' => 'JWT', 'alg' => 'HS256']);
    $headerEncoded = base64UrlEncode($header);
    
    $payloadEncoded = base64UrlEncode(json_encode($payload));
    
    $signature = hash_hmac('sha256', $headerEncoded . '.' . $payloadEncoded, $secret, true);
    $signatureEncoded = base64UrlEncode($signature);
    
    return $headerEncoded . '.' . $payloadEncoded . '.' . $signatureEncoded;
}

function decodeJWT($token, $secret) {
    $parts = explode('.', $token);
    if (count($parts) !== 3) {
        throw new Exception('Invalid token');
    }
    
    list($headerEncoded, $payloadEncoded, $signatureEncoded) = $parts;
    
    $signature = base64UrlDecode($signatureEncoded);
    $expectedSignature = hash_hmac('sha256', $headerEncoded . '.' . $payloadEncoded, $secret, true);
    
    if (!hash_equals($expectedSignature, $signature)) {
        throw new Exception('Invalid signature');
    }
    
    $payload = json_decode(base64UrlDecode($payloadEncoded), true);
    
    if (isset($payload['exp']) && $payload['exp'] < time()) {
        throw new Exception('Token expired');
    }
    
    return $payload;
}

function base64UrlEncode($data) {
    return rtrim(strtr(base64_encode($data), '+/', '-_'), '=');
}

function base64UrlDecode($data) {
    return base64_decode(strtr($data, '-_', '+/'));
}
