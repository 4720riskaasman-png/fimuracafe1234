<?php
// Skrip bantu untuk memastikan akun default Admin & Kasir tersedia di MySQL
require_once __DIR__ . '/config.php';
$pdo = get_db();

$defaults = [
    ['Nadia Putri', 'admin@fimuracafe.id', 'admin123', 'admin'],
    ['Fajar Nugroho', 'kasir@fimuracafe.id', 'kasir123', 'kasir'],
];

$created = [];
foreach ($defaults as [$name, $email, $pass, $role]) {
    $chk = $pdo->prepare('SELECT id FROM users WHERE email = ?');
    $chk->execute([$email]);
    if (!$chk->fetch()) {
        $ins = $pdo->prepare('INSERT INTO users (name, email, password_hash, role, is_active) VALUES (?, ?, ?, ?, 1)');
        $ins->execute([$name, $email, password_hash($pass, PASSWORD_DEFAULT), $role]);
        $created[] = $email;
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8" />
  <title>Setup Admin - Fimura Cafe</title>
  <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/style.css" />
</head>
<body style="padding:40px;">
  <div class="panel" style="max-width:520px; margin:0 auto;">
    <h2 class="serif">Setup Akun Admin &amp; Kasir Selesai</h2>
    <p style="font-size:13.5px; color:var(--ink-muted); margin:10px 0 18px;">
      <?= count($created) ? 'Akun baru dibuat: ' . e(implode(', ', $created)) : 'Semua akun demo sudah tersedia di database MySQL.' ?>
    </p>
    <a href="<?= BASE_URL ?>/login.php" class="btn btn-solid">Lanjut ke Halaman Login &rarr;</a>
  </div>
</body>
</html>
