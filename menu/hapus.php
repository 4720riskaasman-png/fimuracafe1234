<?php
require_once __DIR__ . '/../config.php';
require_login('admin');
$pdo = get_db();

$id = (int)($_GET['id'] ?? 0);
if ($id > 0) {
    $stmt = $pdo->prepare('DELETE FROM menus WHERE id = ?');
    $stmt->execute([$id]);
    set_flash('Menu berhasil dihapus.');
}
header('Location: ' . BASE_URL . '/menu/index.php');
exit;
