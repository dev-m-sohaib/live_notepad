<?php
require __DIR__ . '/../helpers.php';
require __DIR__ . '/../middleware/auth.php';

$config = require __DIR__ . '/../config/config.php';

$method = $_SERVER['REQUEST_METHOD'];
$pathInfo = $_SERVER['PATH_INFO'] ?? '';
$user = authenticate();
$userId = $user['sub'];

$pdo = getDB();

switch ($method) {
    case 'GET':
        if (preg_match('#^/insights/daily$#', $pathInfo)) {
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
            $todayNotes = array_filter($dailyData, function($d) use ($today) { return $d['date'] === $today; });
            
            sendResponse(200, [
                'success' => true,
                'data' => [
                    'date' => $today,
                    'summary' => "Business activity overview for $today",
                    'highlights' => ["Strong sales activity", "Review metrics dashboard"],
                    'mood_trend' => count($todayNotes) > 0 ? ($todayNotes[0]['avg_score'] > 0.7 ? 'positive' : 'stable') : 'no_data',
                    'goal_alignment_avg' => count($todayNotes) > 0 ? (float)$todayNotes[0]['avg_alignment'] : null,
                    'recommended_focus' => "Continue momentum from today's notes",
                    'daily_data' => $dailyData
                ],
                'version' => 'v1'
            ]);
        } elseif (preg_match('#^/([a-zA-Z0-9_]+)$#', $pathInfo, $matches)) {
            $noteId = $matches[1];
            $stmt = $pdo->prepare("
                SELECT n.*, a.* 
                FROM notes n 
                LEFT JOIN analyses a ON n.id = a.note_id 
                WHERE n.id = ? AND n.user_id = ?
            ");
            $stmt->execute([$noteId, $userId]);
            $note = $stmt->fetch();
            
            if (!$note) {
                sendResponse(404, ['error' => 'Note not found']);
            }
            
            $note['insights'] = json_decode($note['insights'], true);
            $note['actions'] = json_decode($note['actions'], true);
            
            sendResponse(200, [
                'success' => true,
                'data' => $note,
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
        break;
    
    case 'POST':
        $data = getRequestData();
        
        if (strpos($pathInfo, '/analyze') === 0) {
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
        } else {
            $errors = validateInput($data, ['content']);
            if (!empty($errors)) {
                sendResponse(400, ['error' => 'Validation failed', 'details' => $errors]);
            }
            
            $noteId = 'nt_' . uniqid();
            $title = $data['title'] ?? substr($data['content'], 0, 50);
            
            $stmt = $pdo->prepare("INSERT INTO notes (id, user_id, title, content) VALUES (?, ?, ?, ?)");
            $stmt->execute([$noteId, $userId, $title, $data['content']]);
            
            $analysis = analyzeNote($data['content'], $config);
            
            $stmt = $pdo->prepare("
                INSERT INTO analyses (note_id, user_id, sentiment, score, word_count, insights, actions, goal_alignment, confidence)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)
            ");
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
        }
        break;
    
    case 'PUT':
        if (preg_match('#^/([a-zA-Z0-9_]+)$#', $pathInfo, $matches)) {
            $noteId = $matches[1];
            $data = getRequestData();
            
            $errors = validateInput($data, ['content']);
            if (!empty($errors)) {
                sendResponse(400, ['error' => 'Validation failed', 'details' => $errors]);
            }
            
            $stmt = $pdo->prepare("SELECT id FROM notes WHERE id = ? AND user_id = ?");
            $stmt->execute([$noteId, $userId]);
            if (!$stmt->fetch()) {
                sendResponse(404, ['error' => 'Note not found']);
            }
            
            $title = $data['title'] ?? substr($data['content'], 0, 50);
            $stmt = $pdo->prepare("UPDATE notes SET title = ?, content = ? WHERE id = ? AND user_id = ?");
            $stmt->execute([$title, $data['content'], $noteId, $userId]);
            
            $analysis = analyzeNote($data['content'], $config);
            
            $stmt = $pdo->prepare("
                INSERT INTO analyses (note_id, user_id, sentiment, score, word_count, insights, actions, goal_alignment, confidence)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)
                ON DUPLICATE KEY UPDATE
                    sentiment = VALUES(sentiment),
                    score = VALUES(score),
                    word_count = VALUES(word_count),
                    insights = VALUES(insights),
                    actions = VALUES(actions),
                    goal_alignment = VALUES(goal_alignment),
                    confidence = VALUES(confidence),
                    created_at = CURRENT_TIMESTAMP
            ");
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
            
            sendResponse(200, [
                'success' => true,
                'data' => [
                    'note_id' => $noteId,
                    'title' => $title,
                    'content' => $data['content'],
                    'analysis' => $analysis,
                    'version' => 'v1'
                ]
            ]);
        }
        break;
    
    case 'DELETE':
        if (preg_match('#^/([a-zA-Z0-9_]+)$#', $pathInfo, $matches)) {
            $noteId = $matches[1];
            $stmt = $pdo->prepare("DELETE FROM notes WHERE id = ? AND user_id = ?");
            $stmt->execute([$noteId, $userId]);
            
            if ($stmt->rowCount() === 0) {
                sendResponse(404, ['error' => 'Note not found']);
            }
            
            sendResponse(200, [
                'success' => true,
                'message' => 'Note deleted successfully',
                'version' => 'v1'
            ]);
        }
        break;
    
    default:
        sendResponse(405, ['error' => 'Method not allowed']);
}
