<?php
require_once __DIR__ . '/config.php';
if (!empty($_SESSION['fimura_user'])) {
    $pdo = get_db();
    $u = $_SESSION['fimura_user'];
    log_activity($pdo, $u, 'LOGOUT', "{$u['name']} (" . role_label($u['role']) . ") keluar dari sistem.", $u['email'], 'info');
}
unset($_SESSION['fimura_user']);
set_flash('Anda berhasil keluar dari sistem.');
header('Location: ' . BASE_URL . '/login.php');
exit;
