<?php
function logRequestToDB($userId, $method, $endpoint, $requestBody, $responseCode, $responseTimeMs) {
    $pdo = getDB();
    $stmt = $pdo->prepare("
        INSERT INTO requests (user_id, method, endpoint, request_body, response_code, response_time_ms, ip_address, user_agent)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?)
    ");
    $stmt->execute([
        $userId,
        $method,
        $endpoint,
        json_encode($requestBody),
        $responseCode,
        $responseTimeMs,
        $_SERVER['REMOTE_ADDR'] ?? null,
        $_SERVER['HTTP_USER_AGENT'] ?? null
    ]);
}
