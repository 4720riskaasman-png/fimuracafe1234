<?php
require_once __DIR__ . '/../config.php';
$currentUser = require_login();
$pdo = get_db();

$canManageTables = in_array($currentUser['role'], ['owner', 'admin'], true);
$tables = $pdo->query('SELECT * FROM cafe_tables ORDER BY table_code ASC')->fetchAll();

$pageTitle = ($canManageTables ? 'Kelola Data Meja' : 'Status Meja') . ' | Fimura Cafe';
$activeNav = 'meja';
require __DIR__ . '/../layout/header.php';
?>

<div class="panel">
  <div style="display:flex; flex-wrap:wrap; justify-content:space-between; align-items:center; gap:10px;">
    <div>
      <h1 class="serif" style="font-size:26px;"><?= $canManageTables ? 'Kelola Data Meja' : 'Status Ketersediaan Meja' ?></h1>
      <p style="font-size:13px; color:var(--ink-muted);">
        <?= $canManageTables
          ? 'Tambah, ubah detail meja, dan atur status ketersediaan (Kosong, Dipesan, Terisi).'
          : 'Pantau dan perbarui status meja (Kosong, Dipesan, Terisi). Penambahan, edit detail, dan hapus meja hanya dapat dilakukan Admin atau Pemilik.' ?>
      </p>
    </div>
    <?php if ($canManageTables): ?>
      <a href="<?= BASE_URL ?>/meja/tambah.php" class="btn btn-accent btn-sm">+ Tambah Meja</a>
    <?php endif; ?>
  </div>

  <div class="table-grid" style="grid-template-columns:repeat(auto-fill, minmax(240px, 1fr)); margin-top:18px;">
    <?php foreach ($tables as $t): ?>
      <div class="table-tile">
        <div style="display:flex; justify-content:space-between; align-items:center;">
          <strong><?= e($t['table_name']) ?> (<?= e($t['table_code']) ?>)</strong>
          <span class="badge <?= badge_class($t['status']) ?>"><?= e($t['status']) ?></span>
        </div>
        <div style="font-size:12px; color:var(--ink-muted); margin:4px 0 10px;">Area: <?= e($t['area']) ?> &bull; Kapasitas <?= (int)$t['capacity'] ?> org</div>
        <div style="display:flex; flex-wrap:wrap; gap:6px; align-items:center;">
          <form method="POST" action="<?= BASE_URL ?>/meja/status.php" style="display:flex; gap:5px; align-items:center;">
            <input type="hidden" name="id" value="<?= (int)$t['id'] ?>" />
            <select name="status" style="padding:5px 8px; border-radius:8px; border:1px solid var(--line); background:var(--surface); font-size:12px;">
              <?php foreach (['Kosong', 'Dipesan', 'Terisi'] as $st): ?>
                <option value="<?= $st ?>" <?= $t['status'] === $st ? 'selected' : '' ?>><?= $st ?></option>
              <?php endforeach; ?>
            </select>
            <button type="submit" class="btn btn-solid btn-sm">Simpan</button>
          </form>
          <?php if ($canManageTables): ?>
            <a href="<?= BASE_URL ?>/meja/ubah.php?id=<?= (int)$t['id'] ?>" class="btn btn-sm">Edit</a>
            <a href="<?= BASE_URL ?>/meja/hapus.php?id=<?= (int)$t['id'] ?>" onclick="return confirm('Hapus data meja ini?')" class="btn btn-danger btn-sm">Hapus</a>
          <?php endif; ?>
        </div>
      </div>
    <?php endforeach; ?>
  </div>
</div>

<?php require __DIR__ . '/../layout/footer.php'; ?>
