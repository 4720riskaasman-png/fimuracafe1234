<?php
require_once __DIR__ . '/../config.php';
$currentUser = require_login(['owner', 'admin']);
$pdo = get_db();

$id = (int)($_GET['id'] ?? 0);
if ($id > 0) {
    $old = $pdo->prepare('SELECT table_code, table_name FROM cafe_tables WHERE id = ?');
    $old->execute([$id]);
    $tbl = $old->fetch();
    if ($tbl) {
        $pdo->prepare('DELETE FROM cafe_tables WHERE id = ?')->execute([$id]);
        log_activity($pdo, $currentUser, 'HAPUS_MEJA', "Menghapus data {$tbl['table_name']} ({$tbl['table_code']}).", $tbl['table_code'], 'warning');
        set_flash("Data {$tbl['table_name']} berhasil dihapus.");
    }
}
header('Location: ' . BASE_URL . '/meja/index.php');
exit;
