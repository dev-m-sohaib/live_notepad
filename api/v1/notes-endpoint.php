<?php
require __DIR__ . '/../helpers.php';
require __DIR__ . '/../middleware/auth.php';

$config = require __DIR__ . '/../config/config.php';

$method = $_SERVER['REQUEST_METHOD'];
$user = authenticate();
$userId = $user['sub'];
$GLOBALS['requestUserId'] = $userId;

$pdo = getDB();

if ($method === 'POST' && isset($_GET['action']) && $_GET['action'] === 'analyze') {
    $data = getRequestData();
    $errors = validateInput($data, ['content']);
    if (!empty($errors)) {
        sendResponse(400, ['error' => 'Validation failed', 'details' => $errors]);
    }
    
    $analysis = analyzeNote($data['content'], $config);
    sendResponse(200, [
        'success' => true,
        'data' => [
            'note_id' => 'nt_' . uniqid(),
            'created_at' => date('Y-m-d\TH:i:s\Z'),
            'analysis' => $analysis,
            'version' => 'v1'
        ]
    ]);
} elseif ($method === 'POST') {
    $data = getRequestData();
    $errors = validateInput($data, ['content']);
    if (!empty($errors)) {
        sendResponse(400, ['error' => 'Validation failed', 'details' => $errors]);
    }
    
    $noteId = 'nt_' . uniqid();
    $title = $data['title'] ?? substr($data['content'], 0, 50);
    
    $stmt = $pdo->prepare("INSERT INTO notes (id, user_id, title, content) VALUES (?, ?, ?, ?)");
    $stmt->execute([$noteId, $userId, $title, $data['content']]);
    
    $analysis = analyzeNote($data['content'], $config);
    
    $stmt = $pdo->prepare("INSERT INTO analyses (note_id, user_id, sentiment, score, word_count, insights, actions, goal_alignment, confidence) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
    $stmt->execute([
        $noteId,
        $userId,
        $analysis['sentiment'],
        $analysis['score'],
        $analysis['word_count'],
        json_encode($analysis['insights']),
        json_encode($analysis['actions']),
        $analysis['goal_alignment'],
        $analysis['confidence']
    ]);
    
    sendResponse(201, [
        'success' => true,
        'data' => [
            'note_id' => $noteId,
            'status' => 'created',
            'content' => $data['content'],
            'title' => $title,
            'created_at' => date('Y-m-d\TH:i:s\Z'),
            'analysis' => $analysis,
            'version' => 'v1'
        ]
    ]);
} elseif ($method === 'GET') {
    if (isset($_GET['action']) && $_GET['action'] === 'insights/daily') {
        $stmt = $pdo->prepare("
            SELECT 
                DATE(n.created_at) as date,
                AVG(a.score) as avg_score,
                AVG(a.goal_alignment) as avg_alignment,
                COUNT(n.id) as note_count
            FROM notes n
            LEFT JOIN analyses a ON n.id = a.note_id
            WHERE n.user_id = ?
            GROUP BY DATE(n.created_at)
            ORDER BY date DESC
            LIMIT 30
        ");
        $stmt->execute([$userId]);
        $dailyData = $stmt->fetchAll();
        
        $today = date('Y-m-d');
        sendResponse(200, [
            'success' => true,
            'data' => [
                'date' => $today,
                'summary' => "Business activity overview for $today",
                'highlights' => ["Strong sales activity", "Review metrics dashboard"],
                'mood_trend' => 'stable',
                'goal_alignment_avg' => count($dailyData) > 0 ? (float)$dailyData[0]['avg_alignment'] : null,
                'recommended_focus' => "Continue momentum from today's notes",
                'daily_data' => $dailyData
            ],
            'version' => 'v1'
        ]);
    } else {
        $stmt = $pdo->prepare("
            SELECT n.id, n.title, LEFT(n.content, 100) as preview, n.created_at, a.sentiment 
            FROM notes n 
            LEFT JOIN analyses a ON n.id = a.note_id 
            WHERE n.user_id = ? 
            ORDER BY n.created_at DESC
        ");
        $stmt->execute([$userId]);
        $notes = $stmt->fetchAll();
        
        sendResponse(200, [
            'success' => true,
            'data' => $notes,
            'total' => count($notes),
            'version' => 'v1'
        ]);
    }
} else {
    sendResponse(405, ['error' => 'Method not allowed']);
}
