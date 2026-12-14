<?php
// akun/profil.php - Pengaturan Akun & Ganti Kata Sandi
// Kasir: Nama & Email dikunci (hanya boleh ganti kata sandi) agar log & laporan shift tetap konsisten.
require_once __DIR__ . '/../config.php';
$currentUser = require_login();
$pdo = get_db();

$uid = (int)$currentUser['id'];
$isKasir = ($currentUser['role'] ?? '') === 'kasir';

$stmt = $pdo->prepare('SELECT * FROM users WHERE id = ?');
$stmt->execute([$uid]);
$me = $stmt->fetch();

if (!$me) {
    header('Location: ' . BASE_URL . '/logout.php');
    exit;
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $op = trim($_POST['op'] ?? '');
    if ($op === 'update_profile') {
        if ($isKasir) {
            $error = 'Perubahan nama dan email kasir hanya dapat dilakukan oleh Admin atau Pemilik Cafe.';
        } else {
            $name = trim($_POST['name'] ?? '');
            $email = strtolower(trim($_POST['email'] ?? ''));
            if ($name === '' || $email === '') {
                $error = 'Nama lengkap dan email tidak boleh kosong.';
            } else {
                try {
                    $pdo->prepare('UPDATE users SET name = ?, email = ? WHERE id = ?')->execute([$name, $email, $uid]);
                    $_SESSION['fimura_user']['name'] = $name;
                    $_SESSION['fimura_user']['email'] = $email;
                    $currentUser = $_SESSION['fimura_user'];
                    log_activity($pdo, $currentUser, 'EDIT_PROFIL', "{$name} memperbarui data profil akun ({$email}).", $email, 'info');
                    set_flash('Profil akun berhasil diperbarui.');
                    header('Location: ' . BASE_URL . '/akun/profil.php');
                    exit;
                } catch (PDOException $e) {
                    $error = 'Email tersebut sudah digunakan oleh akun lain.';
                }
            }
        }
    } elseif ($op === 'change_password') {
        $oldPass = (string)($_POST['old_password'] ?? '');
        $newPass = (string)($_POST['new_password'] ?? '');
        $confirm = (string)($_POST['confirm_password'] ?? '');

        if (!password_verify($oldPass, $me['password_hash'])) {
            $error = 'Kata sandi saat ini tidak sesuai.';
        } elseif (strlen($newPass) < 6) {
            $error = 'Kata sandi baru minimal 6 karakter.';
        } elseif ($newPass !== $confirm) {
            $error = 'Konfirmasi kata sandi baru tidak cocok.';
        } else {
            $pdo->prepare('UPDATE users SET password_hash = ?, pass_ref = ? WHERE id = ?')
                ->execute([password_hash($newPass, PASSWORD_DEFAULT), null, $uid]);
            log_activity($pdo, $currentUser, 'GANTI_SANDI', "{$me['name']} mengganti kata sandi akunnya sendiri.", $me['email'], 'warning');
            create_notification($pdo, 'owner', 'Perubahan Kata Sandi Akun', "{$me['name']} (" . role_label($me['role']) . ') baru saja mengganti kata sandinya.', '/log/index.php', 'info');
            set_flash('Kata sandi Anda berhasil diperbarui.');
            header('Location: ' . BASE_URL . '/akun/profil.php');
            exit;
        }
    }
}

$pageTitle = ($isKasir ? 'Ganti Kata Sandi' : 'Profil & Kata Sandi') . ' | Fimura Cafe';
$activeNav = 'profil';
require __DIR__ . '/../layout/header.php';
?>

<?php if ($error): ?>
  <div style="margin-bottom:16px; padding:12px 16px; border-radius:12px; background:var(--red-bg); color:var(--red-ink); font-size:13px; font-weight:600;">
    <?= e($error) ?>
  </div>
<?php endif; ?>

<div class="grid-2" style="margin-bottom:20px;">
  <div class="panel">
    <h1 class="serif" style="font-size:24px;"><?= $isKasir ? 'Informasi Akun Kasir' : 'Edit Data Akun Saya' ?></h1>
    <p style="font-size:13px; color:var(--ink-muted); margin-top:4px;">
      Peran: <strong><?= e(role_label($me['role'])) ?></strong> &bull; Shift: <strong><?= e($me['shift_type']) ?> (<?= e($me['shift_hours']) ?>)</strong>
    </p>

    <?php if ($isKasir): ?>
      <div class="form-grid">
        <div class="field full">
          <label>Nama Lengkap (Terkunci)</label>
          <input value="<?= e($me['name']) ?>" disabled />
        </div>
        <div class="field full">
          <label>Email Login (Terkunci)</label>
          <input value="<?= e($me['email']) ?>" disabled />
        </div>
      </div>
      <div style="margin-top:12px; padding:11px 13px; border-radius:10px; background:var(--surface-alt); border:1px solid var(--line); font-size:12.5px; color:var(--ink-muted);">
        Nama dan email kasir dikunci agar catatan shift serta riwayat transaksi tetap akurat. Hubungi Admin atau Pemilik Cafe jika ada perubahan identitas akun.
      </div>
    <?php else: ?>
      <form method="POST" class="form-grid">
        <input type="hidden" name="op" value="update_profile" />
        <div class="field full">
          <label>Nama Lengkap</label>
          <input name="name" required value="<?= e($me['name']) ?>" />
        </div>
        <div class="field full">
          <label>Email Login</label>
          <input name="email" type="email" required value="<?= e($me['email']) ?>" />
        </div>
        <div class="field full">
          <button type="submit" class="btn btn-solid">Simpan Perubahan Profil</button>
        </div>
      </form>
    <?php endif; ?>
  </div>

  <div class="panel">
    <h2 class="serif" style="font-size:24px;">Ganti Kata Sandi</h2>
    <p style="font-size:13px; color:var(--ink-muted); margin-top:4px;">
      Ganti kata sandi secara berkala untuk menjaga keamanan akun Anda.
    </p>
    <form method="POST" class="form-grid">
      <input type="hidden" name="op" value="change_password" />
      <div class="field full">
        <label>Kata Sandi Saat Ini</label>
        <input name="old_password" type="password" required />
      </div>
      <div class="field">
        <label>Kata Sandi Baru (min. 6)</label>
        <input name="new_password" type="password" minlength="6" required />
      </div>
      <div class="field">
        <label>Ulangi Kata Sandi Baru</label>
        <input name="confirm_password" type="password" minlength="6" required />
      </div>
      <div class="field full">
        <button type="submit" class="btn btn-accent">Perbarui Kata Sandi</button>
      </div>
    </form>
  </div>
</div>

<?php if ($isKasir): ?>
  <div class="panel" style="display:flex; flex-wrap:wrap; justify-content:space-between; align-items:center; gap:10px;">
    <div style="font-size:13px; color:var(--ink-muted);">
      Ingin mengecek riwayat transaksi atau login akun Anda sendiri?
    </div>
    <a href="<?= BASE_URL ?>/log/saya.php" class="btn btn-sm">Buka Riwayat Kerja Saya</a>
  </div>
<?php endif; ?>

<?php require __DIR__ . '/../layout/footer.php'; ?>
