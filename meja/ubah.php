<?php
require_once __DIR__ . '/../config.php';
$currentUser = require_login(['owner', 'admin']);
$pdo = get_db();

$id = (int)($_GET['id'] ?? 0);
$stmt = $pdo->prepare('SELECT * FROM cafe_tables WHERE id = ?');
$stmt->execute([$id]);
$table = $stmt->fetch();

if (!$table) {
    set_flash('Data meja tidak ditemukan.', 'error');
    header('Location: ' . BASE_URL . '/meja/index.php');
    exit;
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $code = strtoupper(trim($_POST['table_code'] ?? ''));
    $name = trim($_POST['table_name'] ?? '');
    $area = trim($_POST['area'] ?? 'Indoor');
    $cap = max(1, (int)($_POST['capacity'] ?? 4));
    $status = trim($_POST['status'] ?? $table['status']);

    if ($code === '' || $name === '') {
        $error = 'Kode meja dan nama meja wajib diisi.';
    } elseif (!in_array($status, ['Kosong', 'Dipesan', 'Terisi'], true)) {
        $error = 'Status meja tidak valid.';
    } else {
        try {
            $upd = $pdo->prepare('UPDATE cafe_tables SET table_code = ?, table_name = ?, area = ?, capacity = ?, status = ? WHERE id = ?');
            $upd->execute([$code, $name, $area, $cap, $status, $id]);
            set_flash("Data {$name} ({$code}) berhasil diperbarui.");
            header('Location: ' . BASE_URL . '/meja/index.php');
            exit;
        } catch (PDOException $e) {
            $error = 'Kode meja "' . $code . '" sudah digunakan oleh meja lain.';
        }
    }
}

$pageTitle = 'Ubah Data Meja - Fimura Cafe';
$activeNav = 'meja';
require __DIR__ . '/../layout/header.php';
?>

<div class="panel" style="max-width:540px;">
  <h1 class="serif" style="font-size:26px;">Ubah Data Meja</h1>
  <?php if ($error): ?>
    <div style="margin-top:12px; padding:10px; border-radius:10px; background:var(--red-bg); color:var(--red-ink); font-size:13px;"><?= e($error) ?></div>
  <?php endif; ?>

  <form method="POST" class="form-grid">
    <div class="field">
      <label>Kode Meja</label>
      <input name="table_code" required value="<?= e($_POST['table_code'] ?? $table['table_code']) ?>" placeholder="M-08" />
    </div>
    <div class="field">
      <label>Nama Meja</label>
      <input name="table_name" required value="<?= e($_POST['table_name'] ?? $table['table_name']) ?>" placeholder="Meja 08" />
    </div>
    <div class="field">
      <label>Area</label>
      <input name="area" required value="<?= e($_POST['area'] ?? $table['area']) ?>" placeholder="Indoor / Outdoor / Meeting" />
    </div>
    <div class="field">
      <label>Kapasitas (Orang)</label>
      <input name="capacity" type="number" min="1" max="30" required value="<?= (int)($_POST['capacity'] ?? $table['capacity']) ?>" />
    </div>
    <div class="field full">
      <label>Status</label>
      <select name="status">
        <?php foreach (['Kosong', 'Dipesan', 'Terisi'] as $st): ?>
          <option value="<?= $st ?>" <?= ($_POST['status'] ?? $table['status']) === $st ? 'selected' : '' ?>><?= $st ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <div class="field full" style="flex-direction:row; gap:10px; margin-top:8px;">
      <button type="submit" class="btn btn-accent">Simpan Perubahan</button>
      <a href="<?= BASE_URL ?>/meja/index.php" class="btn">Batal</a>
    </div>
  </form>
</div>

<?php require __DIR__ . '/../layout/footer.php'; ?>
