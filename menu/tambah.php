<?php
require_once __DIR__ . '/../config.php';
$currentUser = require_login('admin');
$pdo = get_db();

$categories = $pdo->query('SELECT * FROM categories ORDER BY id ASC')->fetchAll();
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name'] ?? '');
    $categoryId = (int)($_POST['category_id'] ?? 0);
    $price = (int)($_POST['price'] ?? 0);
    $description = trim($_POST['description'] ?? '');
    $isAvailable = (int)($_POST['is_available'] ?? 1);

    if ($name === '' || $categoryId <= 0 || $price <= 0) {
        $error = 'Nama menu, kategori, dan harga wajib diisi.';
    } else {
        try {
            $image = upload_image_file($_FILES['image'] ?? null, 'menu');
            $stmt = $pdo->prepare('INSERT INTO menus (category_id, name, description, price, image, is_available) VALUES (?, ?, ?, ?, ?, ?)');
            $stmt->execute([$categoryId, $name, $description, $price, $image, $isAvailable]);
            set_flash("Menu \"{$name}\" berhasil ditambahkan.");
            header('Location: ' . BASE_URL . '/menu/index.php');
            exit;
        } catch (Throwable $e) {
            $error = $e->getMessage();
        }
    }
}

$pageTitle = 'Tambah Menu - Fimura Cafe';
$activeNav = 'menu';
require __DIR__ . '/../layout/header.php';
?>

<div class="panel" style="max-width:620px;">
  <h1 class="serif" style="font-size:26px;">Tambah Menu Baru</h1>
  <?php if ($error): ?>
    <div style="margin-top:12px; padding:10px; border-radius:10px; background:var(--red-bg); color:var(--red-ink); font-size:13px;"><?= e($error) ?></div>
  <?php endif; ?>

  <form method="POST" enctype="multipart/form-data" class="form-grid">
    <div class="field full">
      <label>Nama Menu</label>
      <input name="name" required placeholder="Contoh: Es Kopi Pandan" />
    </div>
    <div class="field">
      <label>Kategori</label>
      <select name="category_id" required>
        <?php foreach ($categories as $c): ?>
          <option value="<?= $c['id'] ?>"><?= e($c['name']) ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <div class="field">
      <label>Harga (Rp)</label>
      <input name="price" type="number" min="1000" step="500" required value="25000" />
    </div>
    <div class="field full">
      <label>Deskripsi Singkat</label>
      <textarea name="description" rows="3" placeholder="Keterangan rasa atau bahan..."></textarea>
    </div>
    <div class="field">
      <label>Foto Menu (Opsional, JPG/PNG maks 2 MB)</label>
      <input type="file" name="image" accept="image/jpeg,image/png,image/webp" />
    </div>
    <div class="field">
      <label>Ketersediaan</label>
      <select name="is_available">
        <option value="1">Tersedia</option>
        <option value="0">Habis</option>
      </select>
    </div>
    <div class="field full" style="flex-direction:row; gap:10px; margin-top:8px;">
      <button type="submit" class="btn btn-accent">Simpan Menu</button>
      <a href="<?= BASE_URL ?>/menu/index.php" class="btn">Batal</a>
    </div>
  </form>
</div>

<?php require __DIR__ . '/../layout/footer.php'; ?>
