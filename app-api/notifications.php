<?php
// api/notifications.php - Endpoint Lonceng Notifikasi Dashboard (Owner, Admin, Kasir)
require_once __DIR__ . '/../config.php';
if (empty($_SESSION['fimura_user'])) {
    json_response(['ok' => false, 'message' => 'Sesi login berakhir.'], 401);
}

$user = $_SESSION['fimura_user'];
$role = $user['role'];
$pdo = get_db(true);
$action = $_GET['action'] ?? 'list';

if ($action === 'list') {
    $stmt = $pdo->prepare('
        SELECT id, title, message, link, type, is_read, created_at
        FROM notifications
        WHERE FIND_IN_SET(?, target_roles) > 0
        ORDER BY is_read ASC, id DESC
        LIMIT 15
    ');
    $stmt->execute([$role]);
    $items = $stmt->fetchAll();

    $cntStmt = $pdo->prepare('
        SELECT COUNT(*)
        FROM notifications
        WHERE FIND_IN_SET(?, target_roles) > 0 AND is_read = 0
    ');
    $cntStmt->execute([$role]);
    $unread = (int)$cntStmt->fetchColumn();

    json_response([
        'ok' => true,
        'unread_count' => $unread,
        'items' => $items,
    ]);
}

if ($action === 'read' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $body = read_json_body();
    $id = (int)($body['id'] ?? 0);
    if ($id > 0) {
        $pdo->prepare('UPDATE notifications SET is_read = 1 WHERE id = ?')->execute([$id]);
    }
    json_response(['ok' => true]);
}

if ($action === 'read_all' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $pdo->prepare('UPDATE notifications SET is_read = 1 WHERE FIND_IN_SET(?, target_roles) > 0')->execute([$role]);
    json_response(['ok' => true]);
}

json_response(['ok' => false, 'message' => 'Aksi tidak dikenal.'], 404);
