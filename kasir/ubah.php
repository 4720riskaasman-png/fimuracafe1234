<?php
// kasir/ubah.php - Edit Akun Staf, Atur Shift & Ubah / Reset Kata Sandi
require_once __DIR__ . '/../config.php';
$currentUser = require_login(['owner', 'admin']);
$pdo = get_db();
$isOwner = $currentUser['role'] === 'owner';

$id = (int)($_GET['id'] ?? 0);
$stmt = $pdo->prepare('SELECT * FROM users WHERE id = ?');
$stmt->execute([$id]);
$target = $stmt->fetch();

if (!$target) {
    set_flash('Akun tidak ditemukan.', 'error');
    header('Location: ' . BASE_URL . '/kasir/index.php');
    exit;
}

// Admin tidak boleh mengedit akun Owner atau Admin (termasuk jadwal shift dirinya sendiri)
if (!$isOwner && $target['role'] !== 'kasir') {
    set_flash('Admin hanya diperbolehkan mengedit akun Kasir. Untuk profil pribadi, gunakan menu Profil & Kata Sandi.', 'error');
    header('Location: ' . BASE_URL . '/kasir/index.php');
    exit;
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name'] ?? '');
    $email = strtolower(trim($_POST['email'] ?? ''));
    $newPass = (string)($_POST['new_password'] ?? '');

    // Hanya Pemilik Cafe (Owner) yang dapat mengubah jadwal shift & jam shift seluruh staf
    if ($isOwner) {
        $shiftType = in_array($_POST['shift_type'] ?? '', ['Pagi', 'Malam', 'Fleksibel'], true) ? $_POST['shift_type'] : $target['shift_type'];
        $shiftHours = trim($_POST['shift_hours'] ?? '') ?: $target['shift_hours'];
    } else {
        $shiftType = $target['shift_type'];
        $shiftHours = $target['shift_hours'];
    }

    $role = $target['role'];
    if ($isOwner && (int)$target['id'] !== (int)$currentUser['id']) {
        $rIn = trim($_POST['role'] ?? $target['role']);
        if (in_array($rIn, ['owner', 'admin', 'kasir'], true)) {
            $role = $rIn;
        }
    }

    if ($name === '' || $email === '') {
        $error = 'Nama dan email wajib diisi.';
    } elseif ($newPass !== '' && strlen($newPass) < 6) {
        $error = 'Kata sandi baru minimal 6 karakter (atau kosongkan jika tidak diubah).';
    } else {
        try {
            if ($newPass !== '') {
                $pdo->prepare('
                    UPDATE users SET name = ?, email = ?, role = ?, shift_type = ?, shift_hours = ?, password_hash = ?, pass_ref = ?
                    WHERE id = ?
                ')->execute([$name, $email, $role, $shiftType, $shiftHours, password_hash($newPass, PASSWORD_DEFAULT), null, $id]);

                log_activity($pdo, $currentUser, 'EDIT_AKUN_SANDI', "Mengubah data akun & kata sandi {$name} (Peran: " . role_label($role) . ", Shift: {$shiftType}).", $email, 'warning');
                create_notification($pdo, 'owner', 'Kata Sandi Akun Diubah', "{$currentUser['name']} mengubah data & kata sandi akun {$name}.", '/log/index.php', 'info');
            } else {
                $pdo->prepare('
                    UPDATE users SET name = ?, email = ?, role = ?, shift_type = ?, shift_hours = ?
                    WHERE id = ?
                ')->execute([$name, $email, $role, $shiftType, $shiftHours, $id]);

                log_activity($pdo, $currentUser, 'EDIT_AKUN', "Memperbarui profil/shift akun {$name} (Peran: " . role_label($role) . ", Shift: {$shiftType} {$shiftHours}).", $email, 'info');
            }

            if ((int)$target['id'] === (int)$currentUser['id']) {
                $_SESSION['fimura_user']['name'] = $name;
                $_SESSION['fimura_user']['email'] = $email;
                $_SESSION['fimura_user']['shift_type'] = $shiftType;
                $_SESSION['fimura_user']['shift_hours'] = $shiftHours;
            }

            set_flash("Data akun {$name} berhasil diperbarui.");
            header('Location: ' . BASE_URL . '/kasir/index.php');
            exit;
        } catch (PDOException $e) {
            $error = 'Email sudah digunakan oleh akun lain.';
        }
    }
}

$pageTitle = 'Edit Akun ' . $target['name'] . ' - Fimura Cafe';
$activeNav = 'kasir';
require __DIR__ . '/../layout/header.php';
?>

<div class="panel" style="max-width:580px;">
  <h1 class="serif" style="font-size:26px;">Edit Akun &amp; Kata Sandi</h1>
  <p style="font-size:13px; color:var(--ink-muted); margin-top:4px;">
    Perbarui nama, email, jadwal Shift Pagi/Malam, atau atur kata sandi baru.
  </p>

  <?php if ($error): ?>
    <div style="margin-top:12px; padding:10px; border-radius:10px; background:var(--red-bg); color:var(--red-ink); font-size:13px;"><?= e($error) ?></div>
  <?php endif; ?>

  <form method="POST" class="form-grid">
    <div class="field full">
      <label>Nama Lengkap</label>
      <input name="name" required value="<?= e($target['name']) ?>" />
    </div>
    <div class="field full">
      <label>Email Login</label>
      <input name="email" type="email" required value="<?= e($target['email']) ?>" />
    </div>
    <div class="field">
      <label>Peran</label>
      <?php if ($isOwner && (int)$target['id'] !== (int)$currentUser['id']): ?>
        <select name="role">
          <option value="kasir" <?= $target['role'] === 'kasir' ? 'selected' : '' ?>>Kasir</option>
          <option value="admin" <?= $target['role'] === 'admin' ? 'selected' : '' ?>>Admin</option>
          <option value="owner" <?= $target['role'] === 'owner' ? 'selected' : '' ?>>Pemilik Cafe (Owner)</option>
        </select>
      <?php else: ?>
        <input value="<?= e(role_label($target['role'])) ?>" disabled />
      <?php endif; ?>
    </div>
    <div class="field">
      <label>Jadwal Shift <?= $isOwner ? '' : '(Diatur Pemilik Cafe)' ?></label>
      <?php if ($isOwner): ?>
        <select name="shift_type" id="edit-shift-type" onchange="syncEditShift()">
          <option value="Pagi" <?= $target['shift_type'] === 'Pagi' ? 'selected' : '' ?>>Shift Pagi</option>
          <option value="Malam" <?= $target['shift_type'] === 'Malam' ? 'selected' : '' ?>>Shift Malam</option>
          <option value="Fleksibel" <?= $target['shift_type'] === 'Fleksibel' ? 'selected' : '' ?>>Fleksibel</option>
        </select>
      <?php else: ?>
        <input value="Shift <?= e($target['shift_type']) ?>" disabled />
      <?php endif; ?>
    </div>
    <div class="field full">
      <label>Jam Shift <?= $isOwner ? '' : '(Hanya Pemilik Cafe yang dapat mengubah shift)' ?></label>
      <?php if ($isOwner): ?>
        <input name="shift_hours" id="edit-shift-hours" value="<?= e($target['shift_hours']) ?>" placeholder="08:00 - 15:00" />
      <?php else: ?>
        <input value="<?= e($target['shift_hours']) ?>" disabled />
      <?php endif; ?>
    </div>
    <div class="field full">
      <label>Kata Sandi Baru (Kosongkan jika tidak ingin mengganti sandi)</label>
      <input name="new_password" type="password" minlength="6" placeholder="Masukkan kata sandi baru minimal 6 karakter" />
    </div>
    <div class="field full" style="flex-direction:row; gap:10px; margin-top:8px;">
      <button type="submit" class="btn btn-accent">Simpan Perubahan</button>
      <a href="<?= BASE_URL ?>/kasir/index.php" class="btn">Batal</a>
    </div>
  </form>
</div>

<script>
function syncEditShift() {
  const v = document.getElementById('edit-shift-type').value;
  document.getElementById('edit-shift-hours').value =
    v === 'Pagi' ? '08:00 - 15:00' : (v === 'Malam' ? '15:00 - 22:00' : '08:00 - 22:00');
}
</script>

<?php require __DIR__ . '/../layout/footer.php'; ?>