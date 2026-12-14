<?php
require_once __DIR__ . '/../config.php';
$currentUser = require_login();
$pdo = get_db();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = (int)($_POST['id'] ?? 0);
    $status = trim($_POST['status'] ?? '');
    if ($id > 0 && in_array($status, ['Kosong', 'Dipesan', 'Terisi'], true)) {
        $old = $pdo->prepare('SELECT table_code, table_name, status FROM cafe_tables WHERE id = ?');
        $old->execute([$id]);
        $tbl = $old->fetch();
        if ($tbl) {
            $pdo->prepare('UPDATE cafe_tables SET status = ? WHERE id = ?')->execute([$status, $id]);
            log_activity($pdo, $currentUser, 'UBAH_STATUS_MEJA', "Mengubah status {$tbl['table_name']} ({$tbl['table_code']}) dari {$tbl['status']} menjadi {$status}.", $tbl['table_code'], 'info');
            set_flash("Status {$tbl['table_name']} berhasil diubah menjadi {$status}.");
        }
    }
}
header('Location: ' . BASE_URL . '/meja/index.php');
exit;
