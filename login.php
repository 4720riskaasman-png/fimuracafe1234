<?php
require_once __DIR__ . '/config.php';

if (!empty($_SESSION['fimura_user'])) {
    header('Location: ' . BASE_URL . '/dashboard/index.php');
    exit;
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = strtolower(trim($_POST['email'] ?? ''));
    $password = (string)($_POST['password'] ?? '');

    $pdo = get_db();
    $stmt = $pdo->prepare('SELECT id, name, email, password_hash, role, shift_type, shift_hours, is_active FROM users WHERE email = ?');
    $stmt->execute([$email]);
    $user = $stmt->fetch();

    if (!$user || !password_verify($password, $user['password_hash'])) {
        log_activity($pdo, ['id' => $user['id'] ?? null, 'name' => $email ?: 'Anonim', 'role' => $user['role'] ?? 'tamu', 'shift_type' => $user['shift_type'] ?? ''], 'LOGIN_GAGAL', "Percobaan masuk gagal menggunakan email {$email}.", $email, 'warning');
        $error = 'Email atau kata sandi tidak sesuai.';
    } elseif (!(int)$user['is_active']) {
        $error = 'Akun Anda sedang dinonaktifkan. Hubungi Pemilik Cafe atau Admin.';
    } else {
        $pdo->prepare('UPDATE users SET last_login_at = NOW() WHERE id = ?')->execute([(int)$user['id']]);
        $_SESSION['fimura_user'] = [
            'id' => (int)$user['id'],
            'name' => $user['name'],
            'email' => $user['email'],
            'role' => $user['role'],
            'shift_type' => $user['shift_type'] ?? 'Fleksibel',
            'shift_hours' => $user['shift_hours'] ?? '08:00 - 22:00',
        ];
        log_activity($pdo, $_SESSION['fimura_user'], 'LOGIN', "{$user['name']} (" . role_label($user['role']) . ") masuk ke sistem pada " . date('H:i') . ' WITA.', $user['email'], 'info');
        set_flash('Selamat datang kembali, ' . $user['name'] . '.');
        header('Location: ' . BASE_URL . '/dashboard/index.php');
        exit;
    }
}
$flash = get_flash();
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Log In | Fimura Cafe</title>
  <link rel="icon" type="image/svg+xml" href="<?= BASE_URL ?>/assets/img/logo-fimura.svg" />
  <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/style.css?v=20261205" />
</head>
<body>
  <header class="topbar">
    <div class="topbar-inner">
      <a href="<?= BASE_URL ?>/index.php" class="brand">
        <img src="<?= BASE_URL ?>/assets/img/logo-fimura.svg" alt="Logo Fimura Cafe" class="brand-logo" />
        <span class="brand-name serif">Fimura Cafe</span>
      </a>
      <a href="<?= BASE_URL ?>/index.php" class="btn btn-sm">&larr; Kembali ke Beranda</a>
    </div>
  </header>

  <main class="admin-wrap" style="max-width:440px; margin-top:52px;">
    <div class="panel">
      <span class="eyebrow">Portal Internal</span>
      <h1 class="serif" style="font-size:30px; margin-top:6px;">Log In</h1>
      <p style="font-size:13.5px; color:var(--ink-muted); margin-top:4px;">
        Masuk menggunakan akun Pemilik Cafe, Admin, atau Kasir Fimura Cafe.
      </p>

      <?php if ($error): ?>
        <div style="margin-top:14px; padding:10px 14px; border-radius:10px; background:var(--red-bg); color:var(--red-ink); font-size:13px;">
          <?= e($error) ?>
        </div>
      <?php endif; ?>

      <?php if ($flash): ?>
        <div style="margin-top:14px; padding:10px 14px; border-radius:10px; background:<?= $flash['type'] === 'error' ? 'var(--red-bg)' : 'var(--green-bg)' ?>; color:<?= $flash['type'] === 'error' ? 'var(--red-ink)' : 'var(--green-ink)' ?>; font-size:13px;">
          <?= e($flash['msg']) ?>
        </div>
      <?php endif; ?>

      <form method="POST" style="display:flex; flex-direction:column; gap:14px; margin-top:20px;">
        <div class="field">
          <label>Email</label>
          <input name="email" type="email" required value="<?= e($_POST['email'] ?? '') ?>" placeholder="nama@fimuracafe.id" autocomplete="username" />
        </div>
        <div class="field">
          <label>Kata Sandi</label>
          <input name="password" type="password" required placeholder="Masukkan kata sandi" autocomplete="current-password" />
        </div>
        <button type="submit" class="btn btn-solid" style="padding:12px;">Log In</button>
      </form>
    </div>
  </main>
</body>
</html>