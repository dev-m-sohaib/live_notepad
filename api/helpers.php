<?php
$requestStartTime = microtime(true);
$requestUserId = null;
$requestMethod = $_SERVER['REQUEST_METHOD'];
$requestUri = $_SERVER['REQUEST_URI'];
$requestBody = getRequestData();

function sendResponse($statusCode, $data)
{
    http_response_code($statusCode);
    header('Content-Type: application/json');
    echo json_encode($data, JSON_PRETTY_PRINT);

    $GLOBALS['responseCode'] = $statusCode;

    exit;
}

function getRequestData()
{
    $input = file_get_contents('php://input');
    return json_decode($input, true) ?? [];
}

function validateInput($data, $requiredFields)
{
    $errors = [];
    foreach ($requiredFields as $field) {
        if (!isset($data[$field]) || (is_string($data[$field]) && trim($data[$field]) === '')) {
            $errors[] = "$field is required";
        }
    }
    return $errors;
}

function getDB()
{
    $config = require __DIR__ . '/config/config.php';
    $dsn = "mysql:host={$config['db']['host']};dbname={$config['db']['dbname']};charset={$config['db']['charset']}";
    $options = [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false
    ];
    try {
        return new PDO($dsn, $config['db']['username'], $config['db']['password'], $options);
    } catch (PDOException $e) {
        sendResponse(500, ['error' => 'Database connection failed', 'message' => $e->getMessage()]);
    }
}

function analyzeNote($content, $config)
{
    if ($config['ai']['provider'] === 'gemini' && !empty($config['ai']['gemini_api_key'])) {
        return analyzeWithGemini($content, $config['ai']['gemini_api_key']);
    } elseif ($config['ai']['provider'] === 'openai' && !empty($config['ai']['openai_api_key'])) {
        return analyzeWithOpenAI($content, $config['ai']['openai_api_key']);
    } else {
        sendResponse(500, ['error' => 'AI provider not configured']);
    }
}

function analyzeWithGemini($content, $apiKey)
{
    $wordCount = str_word_count($content);

    $systemPrompt = "You are NoteIntel, a business intelligence assistant for solo entrepreneurs. Your task is to analyze the user's business note and return a JSON response in this exact format (NO MARKDOWN, NO CODE BLOCKS, NO EXTRA TEXT, NO ACKNOWLEDGMENTS, ONLY VALID JSON):
{
    \"sentiment\": \"positive|neutral|negative|cautiously_optimistic\",
    \"score\": 0.0 to 1.0,
    \"word_count\": $wordCount,
    \"insights\": [\"insight1\", \"insight2\", \"insight3\"],
    \"actions\": [\"action1\", \"action2\"],
    \"goal_alignment\": 0.0 to 1.0,
    \"confidence\": 0.9 to 1.0
}

The 'sentiment' should reflect the tone of the note. 'insights' should be 3 key business observations. 'actions' should be 2 specific next steps. 'goal_alignment' is how well the note aligns with typical business goals (0-1).";

    $userPrompt = "Analyze this business note:\n\n$content";

    $url = "https://generativelanguage.googleapis.com/v1beta/models/gemini-2.5-flash:generateContent?key=" . $apiKey;


    $requestBody = json_encode([
        'contents' => [
            [
                'parts' => [
                    ['text' => $systemPrompt],
                    ['text' => $userPrompt]
                ]
            ]
        ],
        'generationConfig' => [
            'temperature' => 0.7,
            'maxOutputTokens' => 2048
        ]
    ]);

    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, $url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);
    curl_setopt($ch, CURLOPT_POST, 1);
    curl_setopt($ch, CURLOPT_POSTFIELDS, $requestBody);
    curl_setopt($ch, CURLOPT_HTTPHEADER, [
        'Content-Type: application/json'
    ]);

    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $curlError = curl_error($ch);
    curl_close($ch);

    if ($httpCode !== 200) {
        sendResponse(500, ['error' => 'Gemini API failed', 'http_code' => $httpCode, 'details' => $response ?: $curlError]);
    }

    $result = json_decode($response, true);
    if (!$result || !isset($result['candidates'][0]['content']['parts'][0]['text'])) {
        sendResponse(500, ['error' => 'Invalid response from Gemini API', 'response' => $result]);
    }

    $analysisText = $result['candidates'][0]['content']['parts'][0]['text'];

    // Clean up markdown code blocks
    $analysisText = preg_replace('/```json\s?/', '', $analysisText);
    $analysisText = preg_replace('/```\s?$/', '', $analysisText);
    $analysisText = trim($analysisText);

    // Try to extract JSON from the response
    $jsonStart = strpos($analysisText, '{');
    $jsonEnd = strrpos($analysisText, '}');
    if ($jsonStart !== false && $jsonEnd !== false) {
        $jsonString = substr($analysisText, $jsonStart, $jsonEnd - $jsonStart + 1);
        $analysis = json_decode($jsonString, true);
        if ($analysis && isset($analysis['sentiment'], $analysis['score'], $analysis['insights'])) {
            // Ensure word count is correct
            $analysis['word_count'] = $wordCount;
            return $analysis;
        }
    }
 
    sendResponse(500, ['error' => 'Failed to parse AI response', 'ai_response' => $analysisText]);
}

function analyzeWithOpenAI($content, $apiKey)
{
    $wordCount = str_word_count($content);

    $systemPrompt = "You are NoteIntel, a business intelligence assistant for solo entrepreneurs. Your task is to analyze the user's business note and return a JSON response in this exact format (NO MARKDOWN, NO CODE BLOCKS, NO EXTRA TEXT, NO ACKNOWLEDGMENTS, ONLY VALID JSON):
{
    \"sentiment\": \"positive|neutral|negative|cautiously_optimistic\",
    \"score\": 0.0 to 1.0,
    \"word_count\": $wordCount,
    \"insights\": [\"insight1\", \"insight2\", \"insight3\"],
    \"actions\": [\"action1\", \"action2\"],
    \"goal_alignment\": 0.0 to 1.0,
    \"confidence\": 0.9 to 1.0
}

The 'sentiment' should reflect the tone of the note. 'insights' should be 3 key business observations. 'actions' should be 2 specific next steps. 'goal_alignment' is how well the note aligns with typical business goals (0-1).";

    $userPrompt = "Analyze this business note:\n\n$content";

    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, 'https://api.openai.com/v1/chat/completions');
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);
    curl_setopt($ch, CURLOPT_POST, 1);
    curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode([
        'model' => 'gpt-3.5-turbo',
        'messages' => [
            ['role' => 'system', 'content' => $systemPrompt],
            ['role' => 'user', 'content' => $userPrompt]
        ],
        'temperature' => 0.7,
        'max_tokens' => 2048
    ]));

    $headers = [
        'Content-Type: application/json',
        'Authorization: Bearer ' . $apiKey
    ];
    curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);

    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $curlError = curl_error($ch);
    curl_close($ch);

    if ($httpCode !== 200) {
        sendResponse(500, ['error' => 'OpenAI API failed', 'http_code' => $httpCode, 'details' => $response ?: $curlError]);
    }

    $result = json_decode($response, true);
    if (!$result || !isset($result['choices'][0]['message']['content'])) {
        sendResponse(500, ['error' => 'Invalid response from OpenAI API', 'response' => $result]);
    }

    $analysisText = $result['choices'][0]['message']['content'];

    // Clean up markdown code blocks
    $analysisText = preg_replace('/```json\s?/', '', $analysisText);
    $analysisText = preg_replace('/```\s?$/', '', $analysisText);
    $analysisText = trim($analysisText);

    // Try to extract JSON from the response
    $jsonStart = strpos($analysisText, '{');
    $jsonEnd = strrpos($analysisText, '}');
    if ($jsonStart !== false && $jsonEnd !== false) {
        $jsonString = substr($analysisText, $jsonStart, $jsonEnd - $jsonStart + 1);
        $analysis = json_decode($jsonString, true);
        if ($analysis && isset($analysis['sentiment'], $analysis['score'], $analysis['insights'])) {
            // Ensure word count is correct
            $analysis['word_count'] = $wordCount;
            return $analysis;
        }
    }
 
    sendResponse(500, ['error' => 'Failed to parse AI response', 'ai_response' => $analysisText]);
}
 
register_shutdown_function(function () {
    global $requestStartTime, $requestUserId, $requestMethod, $requestUri, $requestBody;
    $responseCode = http_response_code();
    $responseTime = round((microtime(true) - $requestStartTime) * 1000, 4);

    require_once __DIR__ . '/middleware/logger.php';
    logRequestToDB(
        $requestUserId,
        $requestMethod,
        $requestUri,
        $requestBody,
        $responseCode,
        (int)$responseTime
    );
});
