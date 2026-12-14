<?php
require_once __DIR__ . '/../config.php';
$currentUser = require_login(['owner', 'admin']);
$pdo = get_db();

// Cari nomor kode meja terkecil yang belum dipakai (agar urut M-01, M-02, ..., M-08 walau ada yang sempat dihapus)
$existingCodes = $pdo->query('SELECT table_code FROM cafe_tables')->fetchAll(PDO::FETCH_COLUMN);
$nextNum = 1;
while (in_array('M-' . str_pad((string)$nextNum, 2, '0', STR_PAD_LEFT), $existingCodes, true)) {
    $nextNum++;
}
$suggestedCode = 'M-' . str_pad((string)$nextNum, 2, '0', STR_PAD_LEFT);
$suggestedName = 'Meja ' . str_pad((string)$nextNum, 2, '0', STR_PAD_LEFT);

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $code = strtoupper(trim($_POST['table_code'] ?? $suggestedCode));
    $name = trim($_POST['table_name'] ?? '');
    $area = trim($_POST['area'] ?? 'Indoor');
    $cap = max(1, (int)($_POST['capacity'] ?? 4));

    if ($code === '' || $name === '') {
        $error = 'Kode meja dan nama meja wajib diisi.';
    } else {
        try {
            $pdo->prepare('INSERT INTO cafe_tables (table_code, table_name, area, capacity, status) VALUES (?, ?, ?, ?, ?)')
                ->execute([$code, $name, $area, $cap, 'Kosong']);
            set_flash("{$name} ({$code}) berhasil ditambahkan.");
            header('Location: ' . BASE_URL . '/meja/index.php');
            exit;
        } catch (PDOException $e) {
            $error = 'Kode meja "' . $code . '" sudah digunakan.';
        }
    }
}

$pageTitle = 'Tambah Meja - Fimura Cafe';
$activeNav = 'meja';
require __DIR__ . '/../layout/header.php';
?>

<div class="panel" style="max-width:540px;">
  <h1 class="serif" style="font-size:26px;">Tambah Meja Baru</h1>
  <?php if ($error): ?>
    <div style="margin-top:12px; padding:10px; border-radius:10px; background:var(--red-bg); color:var(--red-ink); font-size:13px;"><?= e($error) ?></div>
  <?php endif; ?>

  <form method="POST" class="form-grid">
    <div class="field">
      <label>Kode Meja</label>
      <input name="table_code" required value="<?= e($_POST['table_code'] ?? $suggestedCode) ?>" placeholder="M-08" />
    </div>
    <div class="field">
      <label>Nama Meja</label>
      <input name="table_name" required value="<?= e($_POST['table_name'] ?? $suggestedName) ?>" placeholder="Meja 08" />
    </div>
    <div class="field">
      <label>Area</label>
      <input name="area" required value="<?= e($_POST['area'] ?? 'Indoor') ?>" placeholder="Indoor / Outdoor / Meeting" />
    </div>
    <div class="field">
      <label>Kapasitas (Orang)</label>
      <input name="capacity" type="number" min="1" max="30" required value="<?= (int)($_POST['capacity'] ?? 4) ?>" />
    </div>
    <div class="field full" style="flex-direction:row; gap:10px; margin-top:8px;">
      <button type="submit" class="btn btn-accent">Simpan Meja</button>
      <a href="<?= BASE_URL ?>/meja/index.php" class="btn">Batal</a>
    </div>
  </form>
</div>

<?php require __DIR__ . '/../layout/footer.php'; ?>
