<?php
require_once __DIR__ . '/../includes/config.php';
header('Content-Type: application/json');

if (!isLoggedIn()) {
    echo json_encode(['ok' => false, 'msg' => 'Not logged in']);
    exit;
}

$userId = $_SESSION['user_id'];
$after  = sanitizeInput($_GET['after'] ?? '');
$chats  = readJson('chats');

foreach ($chats as &$chat) {
    if ($chat['user_id'] === $userId) {
        $msgs = $chat['messages'];

        // Return only messages newer than $after timestamp
        if ($after) {
            $msgs = array_values(array_filter(
                $msgs,
                fn($m) => $m['created_at'] > $after
            ));
        }

        // Count unread admin messages to clear badge
        $unreadUser = 0;
        foreach ($chat['messages'] as $m) {
            if ($m['sender'] === 'admin') $unreadUser++;
        }

        echo json_encode([
            'ok'       => true,
            'messages' => $msgs,
            'chat_id'  => $chat['id'],
            'status'   => $chat['status'],
            'total'    => count($chat['messages']),
        ]);
        return;
    }
}

echo json_encode(['ok' => true, 'messages' => [], 'chat_id' => null, 'status' => null, 'total' => 0]);
