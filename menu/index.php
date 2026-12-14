<?php
require_once __DIR__ . '/../config.php';
$currentUser = require_login('admin');
$pdo = get_db();

$menus = $pdo->query('
    SELECT m.*, c.name AS category_name
    FROM menus m
    JOIN categories c ON c.id = m.category_id
    ORDER BY m.category_id ASC, m.id ASC
')->fetchAll();
$categories = $pdo->query('SELECT * FROM categories ORDER BY id ASC')->fetchAll();

$pageTitle = 'Kelola Menu & Kategori - Fimura Cafe';
$activeNav = 'menu';
require __DIR__ . '/../layout/header.php';
?>

<div class="panel" style="margin-bottom:20px;">
  <div style="display:flex; flex-wrap:wrap; justify-content:space-between; align-items:center; gap:10px;">
    <div>
      <h1 class="serif" style="font-size:26px;">Kelola Data Menu</h1>
      <p style="font-size:13px; color:var(--ink-muted);">Tambah, lihat, ubah, dan hapus menu makanan &amp; minuman Fimura Cafe.</p>
    </div>
    <a href="<?= BASE_URL ?>/menu/tambah.php" class="btn btn-accent btn-sm">+ Tambah Menu</a>
  </div>

  <div class="data-table-wrap">
    <table class="data-table">
      <thead>
        <tr>
          <th>Nama Menu</th>
          <th>Kategori</th>
          <th>Harga</th>
          <th>Status</th>
          <th>Aksi</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($menus as $m): ?>
          <tr>
            <td>
              <div style="display:flex; align-items:center; gap:10px;">
                <?php if (!empty($m['image'])): ?>
                  <img src="<?= BASE_URL ?>/uploads/<?= e($m['image']) ?>" alt="<?= e($m['name']) ?>" style="width:44px; height:44px; object-fit:cover; border-radius:8px; border:1px solid var(--line);" />
                <?php endif; ?>
                <div>
                  <strong><?= e($m['name']) ?></strong>
                  <div style="font-size:12px; color:var(--ink-muted);"><?= e($m['description']) ?></div>
                </div>
              </div>
            </td>
            <td><?= e($m['category_name']) ?></td>
            <td><strong><?= rp($m['price']) ?></strong></td>
            <td>
              <span class="badge <?= $m['is_available'] ? 'b-green' : 'b-red' ?>">
                <?= $m['is_available'] ? 'Tersedia' : 'Habis' ?>
              </span>
            </td>
            <td style="white-space:nowrap;">
              <a href="<?= BASE_URL ?>/menu/ubah.php?id=<?= $m['id'] ?>" class="btn btn-sm">Ubah</a>
              <a href="<?= BASE_URL ?>/menu/hapus.php?id=<?= $m['id'] ?>" class="btn btn-danger btn-sm" onclick="return confirm('Yakin ingin menghapus menu ini?')">Hapus</a>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>

<div class="panel">
  <h2 class="serif" style="font-size:22px;">Kelola Kategori Menu</h2>
  <div style="display:flex; flex-wrap:wrap; gap:8px; margin:12px 0;">
    <?php foreach ($categories as $c): ?>
      <span class="badge b-muted" style="padding:6px 12px; gap:8px;">
        <?= e($c['name']) ?>
        <a href="<?= BASE_URL ?>/menu/kategori.php?hapus=<?= $c['id'] ?>" onclick="return confirm('Hapus kategori ini?')" style="color:var(--red-ink); text-decoration:none; font-weight:700;">&times;</a>
      </span>
    <?php endforeach; ?>
  </div>
  <form method="POST" action="<?= BASE_URL ?>/menu/kategori.php" style="display:flex; flex-wrap:wrap; gap:8px; margin-top:10px;">
    <input name="name" required class="search-input" placeholder="Nama kategori baru..." />
    <select name="video_key" class="search-input" style="min-width:150px;">
      <option value="kopi">Video: Kopi</option>
      <option value="makanan">Video: Makanan</option>
      <option value="spesial">Video: Minuman/Camilan</option>
    </select>
    <button type="submit" class="btn btn-solid btn-sm">+ Tambah Kategori</button>
  </form>
</div>

<?php require __DIR__ . '/../layout/footer.php'; ?>
