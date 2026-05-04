<?php
require_once __DIR__ . '/../includes/config.php';
header('Content-Type: application/json');

if (!isAdminLoggedIn()) {
    echo json_encode(['ok' => false, 'msg' => 'Not authorized']);
    exit;
}
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['ok' => false, 'msg' => 'Method not allowed']);
    exit;
}

$input   = json_decode(file_get_contents('php://input'), true);
$chatId  = sanitizeInput($input['chat_id'] ?? '');
$text    = trim(sanitizeInput($input['text'] ?? ''));
$action  = sanitizeInput($input['action'] ?? 'reply');

if (!$chatId) {
    echo json_encode(['ok' => false, 'msg' => 'Chat ID required']);
    exit;
}

$chats = readJson('chats');
$found = false;

foreach ($chats as &$chat) {
    if ($chat['id'] === $chatId) {
        $found = true;
        $now   = date('Y-m-d H:i:s');

        if ($action === 'resolve') {
            $chat['status']     = 'resolved';
            $chat['updated_at'] = $now;
            echo json_encode(['ok' => true, 'msg' => 'Chat marked as resolved']);
        } elseif ($action === 'reopen') {
            $chat['status']     = 'open';
            $chat['updated_at'] = $now;
            echo json_encode(['ok' => true, 'msg' => 'Chat reopened']);
        } else {
            if (!$text || strlen($text) > 2000) {
                echo json_encode(['ok' => false, 'msg' => 'Invalid message']);
                exit;
            }
            $msg = [
                'id'         => generateId(),
                'sender'     => 'admin',
                'text'       => $text,
                'created_at' => $now,
            ];
            $chat['messages'][]   = $msg;
            $chat['updated_at']   = $now;
            $chat['unread_admin'] = 0;
            $chat['status']       = 'open';
            echo json_encode(['ok' => true, 'msg' => 'Sent', 'message' => $msg]);
        }
        break;
    }
}
unset($chat);

if (!$found) {
    echo json_encode(['ok' => false, 'msg' => 'Chat not found']);
    exit;
}

writeJson('chats', $chats);
