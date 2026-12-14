<?php
// kasir/tambah.php - Tambah Akun Staf Baru (Shift Pagi / Shift Malam)
require_once __DIR__ . '/../config.php';
$currentUser = require_login(['owner', 'admin']);
$pdo = get_db();
$isOwner = $currentUser['role'] === 'owner';

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name'] ?? '');
    $email = strtolower(trim($_POST['email'] ?? ''));
    $pass = (string)($_POST['password'] ?? '');
    $roleInput = trim($_POST['role'] ?? 'kasir');
    $allowedRoles = $isOwner ? ['kasir', 'admin', 'owner'] : ['kasir'];
    $role = in_array($roleInput, $allowedRoles, true) ? $roleInput : 'kasir';

    if ($isOwner) {
        $shiftType = in_array($_POST['shift_type'] ?? '', ['Pagi', 'Malam', 'Fleksibel'], true) ? $_POST['shift_type'] : 'Pagi';
        $defaultHours = $shiftType === 'Pagi' ? '08:00 - 15:00' : ($shiftType === 'Malam' ? '15:00 - 22:00' : '08:00 - 22:00');
        $shiftHours = trim($_POST['shift_hours'] ?? '') ?: $defaultHours;
    } else {
        $shiftType = 'Pagi';
        $shiftHours = '08:00 - 15:00';
    }

    if ($name === '' || $email === '' || strlen($pass) < 6) {
        $error = 'Nama, email valid, dan kata sandi minimal 6 karakter wajib diisi.';
    } else {
        try {
            $pdo->prepare('
                INSERT INTO users (name, email, password_hash, pass_ref, role, shift_type, shift_hours, is_active)
                VALUES (?, ?, ?, ?, ?, ?, ?, 1)
            ')->execute([$name, $email, password_hash($pass, PASSWORD_DEFAULT), null, $role, $shiftType, $shiftHours]);

            log_activity($pdo, $currentUser, 'TAMBAH_AKUN', "Menambahkan akun {$name} (" . role_label($role) . ", Shift {$shiftType}).", $email, 'info');
            set_flash("Akun " . role_label($role) . " ({$name}) berhasil ditambahkan.");
            header('Location: ' . BASE_URL . '/kasir/index.php');
            exit;
        } catch (PDOException $e) {
            $error = 'Email sudah digunakan oleh akun lain.';
        }
    }
}

$pageTitle = 'Tambah Akun Staf - Fimura Cafe';
$activeNav = 'kasir';
require __DIR__ . '/../layout/header.php';
?>

<div class="panel" style="max-width:580px;">
  <h1 class="serif" style="font-size:26px;">Tambah Akun Staf Baru</h1>
  <?php if ($error): ?>
    <div style="margin-top:12px; padding:10px; border-radius:10px; background:var(--red-bg); color:var(--red-ink); font-size:13px;"><?= e($error) ?></div>
  <?php endif; ?>

  <form method="POST" class="form-grid">
    <div class="field full"><label>Nama Lengkap</label><input name="name" required placeholder="Contoh: Nama Staf" /></div>
    <div class="field full"><label>Email Login</label><input name="email" type="email" required placeholder="nama@fimuracafe.id" /></div>
    <div class="field"><label>Kata Sandi (min. 6 karakter)</label><input name="password" type="password" minlength="6" required /></div>
    <div class="field">
      <label>Peran</label>
      <select name="role">
        <option value="kasir">Kasir</option>
        <?php if ($isOwner): ?>
          <option value="admin">Admin</option>
          <option value="owner">Pemilik Cafe (Owner)</option>
        <?php endif; ?>
      </select>
    </div>
    <div class="field">
      <label>Jadwal Shift <?= $isOwner ? '' : '(Diatur Pemilik Cafe)' ?></label>
      <?php if ($isOwner): ?>
        <select name="shift_type" id="shift-type-sel" onchange="syncShiftHours()">
          <option value="Pagi">Shift Pagi (08:00 - 15:00)</option>
          <option value="Malam">Shift Malam (15:00 - 22:00)</option>
          <option value="Fleksibel">Fleksibel (08:00 - 22:00)</option>
        </select>
      <?php else: ?>
        <input value="Shift Pagi (Default)" disabled />
      <?php endif; ?>
    </div>
    <div class="field">
      <label>Jam Shift <?= $isOwner ? '' : '(Dapat diubah Pemilik Cafe)' ?></label>
      <?php if ($isOwner): ?>
        <input name="shift_hours" id="shift-hours-inp" value="08:00 - 15:00" />
      <?php else: ?>
        <input value="08:00 - 15:00" disabled />
      <?php endif; ?>
    </div>
    <div class="field full" style="flex-direction:row; gap:10px; margin-top:8px;">
      <button type="submit" class="btn btn-accent">Simpan Akun</button>
      <a href="<?= BASE_URL ?>/kasir/index.php" class="btn">Batal</a>
    </div>
  </form>
</div>

<script>
function syncShiftHours() {
  const v = document.getElementById('shift-type-sel').value;
  document.getElementById('shift-hours-inp').value =
    v === 'Pagi' ? '08:00 - 15:00' : (v === 'Malam' ? '15:00 - 22:00' : '08:00 - 22:00');
}
</script>

<?php require __DIR__ . '/../layout/footer.php'; ?>