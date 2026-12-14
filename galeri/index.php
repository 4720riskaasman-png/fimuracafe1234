<?php
// galeri/index.php - Kelola Galeri Foto Suasana & Sajian Cafe (Owner & Admin)
require_once __DIR__ . '/../config.php';
$currentUser = require_login(['owner', 'admin']);
$pdo = get_db();

$error = '';

if (isset($_GET['hapus'])) {
    $delId = (int)$_GET['hapus'];
    $pdo->prepare('DELETE FROM gallery_photos WHERE id = ?')->execute([$delId]);
    log_activity($pdo, $currentUser, 'HAPUS_GALERI', "Menghapus foto galeri ID #{$delId}.", 'GAL-' . $delId, 'info');
    set_flash('Foto berhasil dihapus dari galeri.');
    header('Location: ' . BASE_URL . '/galeri/index.php');
    exit;
}

if (isset($_GET['toggle'])) {
    $tId = (int)$_GET['toggle'];
    $pdo->prepare('UPDATE gallery_photos SET is_active = IF(is_active = 1, 0, 1) WHERE id = ?')->execute([$tId]);
    set_flash('Status tampil foto galeri diperbarui.');
    header('Location: ' . BASE_URL . '/galeri/index.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title = trim($_POST['title'] ?? '');
    $caption = trim($_POST['caption'] ?? '');
    $sortOrder = (int)($_POST['sort_order'] ?? 0);

    if ($title === '') {
        $error = 'Judul foto wajib diisi.';
    } else {
        try {
            $img = upload_image_file($_FILES['image'] ?? null, 'galeri');
            if (!$img) {
                throw new RuntimeException('Pilih file foto JPG, PNG, atau WEBP terlebih dahulu.');
            }
            $pdo->prepare('INSERT INTO gallery_photos (title, caption, image, sort_order, is_active) VALUES (?, ?, ?, ?, 1)')
                ->execute([$title, $caption, $img, $sortOrder]);
            log_activity($pdo, $currentUser, 'TAMBAH_GALERI', "Menambahkan foto galeri \"{$title}\".", $img, 'info');
            set_flash("Foto \"{$title}\" berhasil ditambahkan ke galeri halaman utama.");
            header('Location: ' . BASE_URL . '/galeri/index.php');
            exit;
        } catch (Throwable $e) {
            $error = $e->getMessage();
        }
    }
}

$photos = $pdo->query('SELECT * FROM gallery_photos ORDER BY sort_order ASC, id DESC')->fetchAll();

$pageTitle = 'Galeri Foto Cafe - Fimura Cafe';
$activeNav = 'galeri';
require __DIR__ . '/../layout/header.php';
?>

<div class="panel" style="margin-bottom:20px;">
  <h1 class="serif" style="font-size:25px;">Unggah Foto Galeri Cafe</h1>
  <p style="font-size:13px; color:var(--ink-muted); margin-top:4px;">Foto yang diunggah tampil di bagian Galeri Foto pada bagian bawah halaman utama.</p>

  <?php if ($error): ?>
    <div style="margin-top:12px; padding:10px; border-radius:10px; background:var(--red-bg); color:var(--red-ink); font-size:13px;"><?= e($error) ?></div>
  <?php endif; ?>

  <form method="POST" enctype="multipart/form-data" class="form-grid">
    <div class="field">
      <label>Judul Foto</label>
      <input name="title" required placeholder="Contoh: Sudut Bar & Mesin Espresso" />
    </div>
    <div class="field">
      <label>Urutan Tampil</label>
      <input name="sort_order" type="number" value="<?= count($photos) + 1 ?>" />
    </div>
    <div class="field full">
      <label>Keterangan Singkat</label>
      <input name="caption" placeholder="Cerita singkat di balik foto ini..." />
    </div>
    <div class="field full">
      <label>Pilih File Foto (JPG/PNG/WEBP, maks 3 MB)</label>
      <input type="file" name="image" accept="image/jpeg,image/png,image/webp" required />
    </div>
    <div class="field full">
      <button type="submit" class="btn btn-accent">+ Tambahkan ke Galeri</button>
    </div>
  </form>
</div>

<div class="panel">
  <h2 class="serif" style="font-size:23px;">Koleksi Foto Galeri</h2>
  <div style="display:grid; grid-template-columns:repeat(auto-fill, minmax(220px, 1fr)); gap:14px; margin-top:14px;">
    <?php foreach ($photos as $p): ?>
      <div class="table-tile" style="padding:10px; gap:8px;">
        <img src="<?= BASE_URL ?>/uploads/<?= e($p['image']) ?>" alt="<?= e($p['title']) ?>" style="width:100%; height:145px; object-fit:cover; border-radius:10px; border:1px solid var(--line);" />
        <div>
          <strong style="font-size:13.5px;"><?= e($p['title']) ?></strong>
          <div style="font-size:12px; color:var(--ink-muted); margin-top:2px;"><?= e($p['caption']) ?></div>
        </div>
        <div style="display:flex; justify-content:space-between; align-items:center; gap:6px; margin-top:auto;">
          <span class="badge <?= $p['is_active'] ? 'b-green' : 'b-muted' ?>"><?= $p['is_active'] ? 'Tampil' : 'Arsip' ?></span>
          <div style="display:flex; gap:5px;">
            <a href="?toggle=<?= (int)$p['id'] ?>" class="btn btn-sm" style="padding:4px 8px;"><?= $p['is_active'] ? 'Tutup' : 'Tampil' ?></a>
            <a href="?hapus=<?= (int)$p['id'] ?>" class="btn btn-danger btn-sm" style="padding:4px 8px;" onclick="return confirm('Hapus foto ini dari galeri?')">Hapus</a>
          </div>
        </div>
      </div>
    <?php endforeach; ?>
  </div>
</div>

<?php require __DIR__ . '/../layout/footer.php'; ?>
