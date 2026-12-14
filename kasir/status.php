<?php
require_once __DIR__ . '/../config.php';
$currentUser = require_login(['owner', 'admin']);
$pdo = get_db();
$isOwner = $currentUser['role'] === 'owner';

$id = (int)($_GET['id'] ?? 0);
if ($id > 0 && $id !== (int)$currentUser['id']) {
    $stmt = $pdo->prepare('SELECT id, name, email, role, is_active FROM users WHERE id = ?');
    $stmt->execute([$id]);
    $u = $stmt->fetch();
    if ($u && ($isOwner || $u['role'] === 'kasir')) {
        $newState = $u['is_active'] ? 0 : 1;
        $pdo->prepare('UPDATE users SET is_active = ? WHERE id = ?')->execute([$newState, $id]);
        $lbl = $newState ? 'mengaktifkan' : 'menonaktifkan';
        log_activity($pdo, $currentUser, 'STATUS_AKUN', "{$currentUser['name']} {$lbl} akun {$u['name']} ({$u['email']}).", $u['email'], 'warning');
        set_flash("Status akun {$u['name']} berhasil diperbarui.");
    } else {
        set_flash('Anda tidak memiliki izin mengubah status akun ini.', 'error');
    }
}
header('Location: ' . BASE_URL . '/kasir/index.php');
exit;
