<?php
require_once __DIR__ . '/../config.php';
$currentUser = require_login('admin');
$pdo = get_db();

$id = (int)($_GET['id'] ?? 0);
$stmt = $pdo->prepare('SELECT * FROM menus WHERE id = ?');
$stmt->execute([$id]);
$menu = $stmt->fetch();

if (!$menu) {
    set_flash('Data menu tidak ditemukan.', 'error');
    header('Location: ' . BASE_URL . '/menu/index.php');
    exit;
}

$categories = $pdo->query('SELECT * FROM categories ORDER BY id ASC')->fetchAll();
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name'] ?? '');
    $categoryId = (int)($_POST['category_id'] ?? 0);
    $price = (int)($_POST['price'] ?? 0);
    $description = trim($_POST['description'] ?? '');
    $isAvailable = (int)($_POST['is_available'] ?? 1);

    try {
        $newImage = upload_image_file($_FILES['image'] ?? null, 'menu');
        $imageToSave = $newImage ?: ($menu['image'] ?? null);

        $upd = $pdo->prepare('UPDATE menus SET category_id = ?, name = ?, description = ?, price = ?, image = ?, is_available = ? WHERE id = ?');
        $upd->execute([$categoryId, $name, $description, $price, $imageToSave, $isAvailable, $id]);
        set_flash("Menu \"{$name}\" berhasil diperbarui.");
        header('Location: ' . BASE_URL . '/menu/index.php');
        exit;
    } catch (Throwable $e) {
        $error = $e->getMessage();
    }
}

$pageTitle = 'Ubah Menu - Fimura Cafe';
$activeNav = 'menu';
require __DIR__ . '/../layout/header.php';
?>

<div class="panel" style="max-width:620px;">
  <h1 class="serif" style="font-size:26px;">Ubah Data Menu</h1>
  <?php if ($error): ?>
    <div style="margin-top:12px; padding:10px; border-radius:10px; background:var(--red-bg); color:var(--red-ink); font-size:13px;"><?= e($error) ?></div>
  <?php endif; ?>

  <form method="POST" enctype="multipart/form-data" class="form-grid">
    <div class="field full">
      <label>Nama Menu</label>
      <input name="name" required value="<?= e($menu['name']) ?>" />
    </div>
    <div class="field">
      <label>Kategori</label>
      <select name="category_id" required>
        <?php foreach ($categories as $c): ?>
          <option value="<?= $c['id'] ?>" <?= (int)$menu['category_id'] === (int)$c['id'] ? 'selected' : '' ?>><?= e($c['name']) ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <div class="field">
      <label>Harga (Rp)</label>
      <input name="price" type="number" min="1000" step="500" required value="<?= (int)$menu['price'] ?>" />
    </div>
    <div class="field full">
      <label>Deskripsi Singkat</label>
      <textarea name="description" rows="3"><?= e($menu['description']) ?></textarea>
    </div>
    <div class="field">
      <label>Ganti Foto Menu (Opsional, maks 2 MB)</label>
      <input type="file" name="image" accept="image/jpeg,image/png,image/webp" />
      <?php if (!empty($menu['image'])): ?>
        <img src="<?= BASE_URL ?>/uploads/<?= e($menu['image']) ?>" alt="" style="width:72px; height:72px; object-fit:cover; border-radius:8px; margin-top:6px; border:1px solid var(--line);" />
      <?php endif; ?>
    </div>
    <div class="field">
      <label>Ketersediaan</label>
      <select name="is_available">
        <option value="1" <?= (int)$menu['is_available'] === 1 ? 'selected' : '' ?>>Tersedia</option>
        <option value="0" <?= (int)$menu['is_available'] === 0 ? 'selected' : '' ?>>Habis</option>
      </select>
    </div>
    <div class="field full" style="flex-direction:row; gap:10px; margin-top:8px;">
      <button type="submit" class="btn btn-accent">Simpan Perubahan</button>
      <a href="<?= BASE_URL ?>/menu/index.php" class="btn">Batal</a>
    </div>
  </form>
</div>

<?php require __DIR__ . '/../layout/footer.php'; ?>
