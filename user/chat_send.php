<?php
require_once __DIR__ . '/../includes/config.php';
header('Content-Type: application/json');

if (!isLoggedIn()) {
    echo json_encode(['ok' => false, 'msg' => 'Not logged in']);
    exit;
}
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['ok' => false, 'msg' => 'Method not allowed']);
    exit;
}

$input = json_decode(file_get_contents('php://input'), true);
$text  = trim(sanitizeInput($input['text'] ?? ''));

if (!$text || strlen($text) > 1000) {
    echo json_encode(['ok' => false, 'msg' => 'Invalid message']);
    exit;
}

$userId   = $_SESSION['user_id'];
$username = $_SESSION['username'] ?? 'User';
$chats    = readJson('chats');
$now      = date('Y-m-d H:i:s');

$msg = [
    'id'         => generateId(),
    'sender'     => 'user',
    'text'       => $text,
    'created_at' => $now,
];

// Find existing open chat for this user
$found = false;
foreach ($chats as &$chat) {
    if ($chat['user_id'] === $userId) {
        $chat['messages'][]   = $msg;
        $chat['updated_at']   = $now;
        $chat['status']       = 'open';
        $chat['unread_admin'] = ($chat['unread_admin'] ?? 0) + 1;
        $found = true;
        break;
    }
}
unset($chat);

if (!$found) {
    $chats[] = [
        'id'          => generateId(),
        'user_id'     => $userId,
        'username'    => $username,
        'messages'    => [$msg],
        'status'      => 'open',
        'unread_admin'=> 1,
        'unread_user' => 0,
        'created_at'  => $now,
        'updated_at'  => $now,
    ];
}

writeJson('chats', $chats);
echo json_encode(['ok' => true, 'message' => $msg]);
