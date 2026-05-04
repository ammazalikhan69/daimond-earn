<?php
require_once __DIR__ . '/../includes/config.php';
header('Content-Type: application/json');

if (!isAdminLoggedIn()) {
    echo json_encode(['ok' => false, 'msg' => 'Not authorized']);
    exit;
}

$chatId = sanitizeInput($_GET['chat_id'] ?? '');
$after  = sanitizeInput($_GET['after'] ?? '');
$chats  = readJson('chats');

if ($chatId) {
    foreach ($chats as $chat) {
        if ($chat['id'] === $chatId) {
            $msgs = $chat['messages'];
            if ($after) {
                $msgs = array_values(array_filter($msgs, fn($m) => $m['created_at'] > $after));
            }
            echo json_encode(['ok' => true, 'messages' => $msgs, 'status' => $chat['status']]);
            return;
        }
    }
    echo json_encode(['ok' => false, 'msg' => 'Chat not found']);
} else {
    // Return list summary
    $summary = array_map(fn($c) => [
        'id'           => $c['id'],
        'user_id'      => $c['user_id'],
        'username'     => $c['username'],
        'status'       => $c['status'],
        'unread_admin' => $c['unread_admin'] ?? 0,
        'last_message' => end($c['messages'])['text'] ?? '',
        'updated_at'   => $c['updated_at'],
    ], $chats);
    usort($summary, fn($a, $b) => $b['updated_at'] <=> $a['updated_at']);
    echo json_encode(['ok' => true, 'chats' => array_values($summary)]);
}
