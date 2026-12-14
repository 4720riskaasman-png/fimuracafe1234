<?php
// kasir/index.php - Kelola Akun Pemilik, Admin & Kasir (Shift Pagi/Malam, Edit Akun & Sandi)
require_once __DIR__ . '/../config.php';
$currentUser = require_login(['owner', 'admin']);
$pdo = get_db();

$isOwner = $currentUser['role'] === 'owner';
$users = $pdo->query("
    SELECT id, name, email, pass_ref, role, shift_type, shift_hours, is_active, last_login_at, created_at
    FROM users
    ORDER BY FIELD(role, 'owner', 'admin', 'kasir'), id ASC
")->fetchAll();

$pageTitle = ($isOwner ? 'Semua Akun & Sandi Staf' : 'Kelola Akun Kasir') . ' - Fimura Cafe';
$activeNav = 'kasir';
require __DIR__ . '/../layout/header.php';
?>

<div class="panel">
  <div style="display:flex; flex-wrap:wrap; justify-content:space-between; align-items:center; gap:10px;">
    <div>
      <h1 class="serif" style="font-size:26px;"><?= $isOwner ? 'Kelola Semua Akun, Shift &amp; Sandi' : 'Kelola Akun Kasir' ?></h1>
      <p style="font-size:13px; color:var(--ink-muted);">
        <?= $isOwner
          ? 'Sebagai Pemilik Cafe, Anda dapat melihat seluruh akun staf, mengatur jadwal Shift Pagi/Malam semua staf, mengubah data akun, serta melihat/mengatur ulang kata sandi.'
          : 'Kelola akun Kasir (tambah/ubah data akun atau atur ulang kata sandi). Pengaturan jadwal Shift Pagi/Malam seluruh staf hanya dapat diubah oleh Pemilik Cafe.' ?>
      </p>
    </div>
    <a href="<?= BASE_URL ?>/kasir/tambah.php" class="btn btn-accent btn-sm">+ Tambah Akun Baru</a>
  </div>

  <div class="data-table-wrap">
    <table class="data-table">
      <thead>
        <tr>
          <th>Nama &amp; Email</th>
          <th>Peran</th>
          <th>Shift &amp; Jam Kerja</th>
          <?php if ($isOwner): ?><th>Kata Sandi</th><?php endif; ?>
          <th>Login Terakhir</th>
          <th>Status</th>
          <th>Aksi</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($users as $u):
          $canEdit = $isOwner || ($u['role'] === 'kasir');
          $canToggle = ((int)$u['id'] !== (int)$currentUser['id']) && ($isOwner || $u['role'] === 'kasir');
        ?>
          <tr>
            <td>
              <strong><?= e($u['name']) ?></strong>
              <div style="font-size:12px; color:var(--ink-muted);"><?= e($u['email']) ?></div>
            </td>
            <td><span class="badge <?= role_badge_class($u['role']) ?>"><?= e(role_label($u['role'])) ?></span></td>
            <td>
              <span class="badge <?= badge_class($u['shift_type']) ?>">Shift <?= e($u['shift_type']) ?></span>
              <div style="font-size:11.5px; color:var(--ink-muted); margin-top:2px;"><?= e($u['shift_hours']) ?></div>
            </td>
            <?php if ($isOwner): ?>
              <td style="white-space:nowrap;">
                <code class="pw-mask" data-pw="<?= e('(kata sandi tidak dapat ditampilkan)') ?>" style="font-size:12px; padding:2px 6px; border-radius:6px; background:var(--bg);">••••••••</code>
                <button type="button" class="btn btn-sm" style="padding:3px 8px; margin-left:4px;" onclick="togglePw(this)">Lihat</button>
              </td>
            <?php endif; ?>
            <td style="font-size:12px; color:var(--ink-muted); white-space:nowrap;">
              <?= $u['last_login_at'] ? date('d/m/Y H:i', strtotime($u['last_login_at'])) : 'Belum pernah' ?>
            </td>
            <td>
              <span class="badge <?= $u['is_active'] ? 'b-green' : 'b-red' ?>"><?= $u['is_active'] ? 'Aktif' : 'Nonaktif' ?></span>
            </td>
            <td style="white-space:nowrap;">
              <?php if ($canEdit): ?>
                <a href="<?= BASE_URL ?>/kasir/ubah.php?id=<?= (int)$u['id'] ?>" class="btn btn-sm">Edit / Sandi</a>
              <?php endif; ?>
              <?php if ($canToggle): ?>
                <a href="<?= BASE_URL ?>/kasir/status.php?id=<?= (int)$u['id'] ?>" class="btn btn-sm <?= $u['is_active'] ? 'btn-danger' : '' ?>" onclick="return confirm('Ubah status aktif akun <?= e($u['name']) ?>?')">
                  <?= $u['is_active'] ? 'Nonaktifkan' : 'Aktifkan' ?>
                </a>
              <?php endif; ?>
              <a href="<?= BASE_URL ?>/log/index.php?user_id=<?= (int)$u['id'] ?>" class="btn btn-sm">Log</a>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>

<?php if ($isOwner): ?>
<script>
function togglePw(btn) {
  const code = btn.previousElementSibling;
  if (!code) return;
  if (btn.dataset.shown === '1') {
    code.textContent = '••••••••';
    btn.textContent = 'Lihat';
    btn.dataset.shown = '0';
  } else {
    code.textContent = code.dataset.pw || '-';
    btn.textContent = 'Tutup';
    btn.dataset.shown = '1';
  }
}
</script>
<?php endif; ?>

<?php require __DIR__ . '/../layout/footer.php'; ?>