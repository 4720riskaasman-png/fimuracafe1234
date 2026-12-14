<?php
// event/index.php - Kelola Jadwal Live Music, Workshop & Event Spesial (Owner & Admin)
require_once __DIR__ . '/../config.php';
$currentUser = require_login(['owner', 'admin']);
$pdo = get_db();

$error = '';

// Hapus / Toggle status
if (isset($_GET['hapus'])) {
    $delId = (int)$_GET['hapus'];
    $row = $pdo->prepare('SELECT title FROM cafe_events WHERE id = ?');
    $row->execute([$delId]);
    $evTitle = $row->fetchColumn();
    if ($evTitle) {
        $pdo->prepare('DELETE FROM cafe_events WHERE id = ?')->execute([$delId]);
        log_activity($pdo, $currentUser, 'HAPUS_EVENT', "Menghapus jadwal event \"{$evTitle}\".", 'EVT-' . $delId, 'warning');
        set_flash("Jadwal event \"{$evTitle}\" berhasil dihapus.");
    }
    header('Location: ' . BASE_URL . '/event/index.php');
    exit;
}

if (isset($_GET['toggle'])) {
    $tId = (int)$_GET['toggle'];
    $pdo->prepare('UPDATE cafe_events SET is_active = IF(is_active = 1, 0, 1) WHERE id = ?')->execute([$tId]);
    set_flash('Status tampil event diperbarui.');
    header('Location: ' . BASE_URL . '/event/index.php');
    exit;
}

// Tambah / Edit Event
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $editId = (int)($_POST['id'] ?? 0);
    $title = trim($_POST['title'] ?? '');
    $category = in_array($_POST['category'] ?? '', ['Live Music', 'Workshop', 'Event Spesial'], true) ? $_POST['category'] : 'Live Music';
    $eventDate = trim($_POST['event_date'] ?? '');
    $startTime = trim($_POST['start_time'] ?? '19:00');
    $endTime = trim($_POST['end_time'] ?? '') ?: null;
    $performer = trim($_POST['performer'] ?? '');
    $location = trim($_POST['location'] ?? 'Area Indoor & Teras Fimura');
    $description = trim($_POST['description'] ?? '');
    $isActive = (int)($_POST['is_active'] ?? 1);

    if ($title === '' || $eventDate === '') {
        $error = 'Judul acara dan tanggal wajib diisi.';
    } else {
        try {
            $newImg = upload_image_file($_FILES['image'] ?? null, 'event');
            if ($editId > 0) {
                $oldImg = $pdo->prepare('SELECT image FROM cafe_events WHERE id = ?');
                $oldImg->execute([$editId]);
                $imgFinal = $newImg ?: ($oldImg->fetchColumn() ?: null);
                $pdo->prepare('
                    UPDATE cafe_events
                    SET title = ?, category = ?, event_date = ?, start_time = ?, end_time = ?, performer = ?, location = ?, description = ?, image = ?, is_active = ?
                    WHERE id = ?
                ')->execute([$title, $category, $eventDate, $startTime, $endTime, $performer, $location, $description, $imgFinal, $isActive, $editId]);
                log_activity($pdo, $currentUser, 'UBAH_EVENT', "Memperbarui jadwal {$category}: \"{$title}\" ({$eventDate}).", 'EVT-' . $editId, 'info');
                set_flash("Jadwal \"{$title}\" berhasil diperbarui.");
            } else {
                $imgFinal = $newImg ?: default_event_image($category);
                $pdo->prepare('
                    INSERT INTO cafe_events (title, category, event_date, start_time, end_time, performer, location, description, image, is_active)
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
                ')->execute([$title, $category, $eventDate, $startTime, $endTime, $performer, $location, $description, $imgFinal, $isActive]);
                $newId = (int)$pdo->lastInsertId();
                log_activity($pdo, $currentUser, 'TAMBAH_EVENT', "Menambahkan jadwal {$category}: \"{$title}\" ({$eventDate}).", 'EVT-' . $newId, 'info');
                set_flash("Jadwal \"{$title}\" berhasil ditambahkan dan tampil di halaman utama.");
            }
            header('Location: ' . BASE_URL . '/event/index.php');
            exit;
        } catch (Throwable $e) {
            $error = $e->getMessage();
        }
    }
}

$editing = null;
if (isset($_GET['edit'])) {
    $st = $pdo->prepare('SELECT * FROM cafe_events WHERE id = ?');
    $st->execute([(int)$_GET['edit']]);
    $editing = $st->fetch() ?: null;
}

$events = $pdo->query('SELECT * FROM cafe_events ORDER BY event_date ASC, start_time ASC')->fetchAll();

$pageTitle = 'Jadwal Event | Fimura Cafe';
$activeNav = 'event';
require __DIR__ . '/../layout/header.php';
?>

<div class="panel" style="margin-bottom:20px;">
  <h1 class="serif" style="font-size:25px;"><?= $editing ? 'Edit Jadwal Event' : 'Tambah Jadwal Event' ?></h1>
  <p style="font-size:13px; color:var(--ink-muted); margin-top:4px;">Event yang berstatus Aktif akan langsung muncul di bagian Jadwal Event pada halaman utama.</p>

  <?php if ($error): ?>
    <div style="margin-top:12px; padding:10px; border-radius:10px; background:var(--red-bg); color:var(--red-ink); font-size:13px;"><?= e($error) ?></div>
  <?php endif; ?>

  <form method="POST" enctype="multipart/form-data" class="form-grid">
    <input type="hidden" name="id" value="<?= (int)($editing['id'] ?? 0) ?>" />
    <div class="field full">
      <label>Judul Acara</label>
      <input name="title" required value="<?= e($editing['title'] ?? '') ?>" placeholder="Contoh: Akustik Malam Akhir Pekan / Workshop Manual Brew" />
    </div>
    <div class="field">
      <label>Kategori Acara</label>
      <select name="category">
        <?php foreach (['Live Music', 'Workshop', 'Event Spesial'] as $cat): ?>
          <option value="<?= $cat ?>" <?= ($editing['category'] ?? '') === $cat ? 'selected' : '' ?>><?= $cat ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <div class="field">
      <label>Pengisi Acara / Pembicara</label>
      <input name="performer" value="<?= e($editing['performer'] ?? '') ?>" placeholder="Contoh: Loka Akustik / Head Barista Fimura" />
    </div>
    <div class="field">
      <label>Tanggal Acara</label>
      <input name="event_date" type="date" required value="<?= e($editing['event_date'] ?? date('Y-m-d', strtotime('+3 days'))) ?>" />
    </div>
    <div class="field">
      <label>Jam Mulai – Selesai</label>
      <div style="display:flex; gap:8px;">
        <input name="start_time" type="time" required value="<?= e(substr($editing['start_time'] ?? '19:00', 0, 5)) ?>" style="flex:1;" />
        <input name="end_time" type="time" value="<?= e(substr($editing['end_time'] ?? '21:30', 0, 5)) ?>" style="flex:1;" />
      </div>
    </div>
    <div class="field">
      <label>Lokasi / Area</label>
      <input name="location" value="<?= e($editing['location'] ?? 'Teras Outdoor Fimura') ?>" />
    </div>
    <div class="field">
      <label>Foto / Poster Acara (Opsional, maks 3 MB)</label>
      <input type="file" name="image" accept="image/jpeg,image/png,image/webp" />
    </div>
    <div class="field full">
      <label>Deskripsi Singkat</label>
      <textarea name="description" rows="2" placeholder="Ceritakan gambaran singkat acara, fasilitas, atau informasi reservasi..."><?= e($editing['description'] ?? '') ?></textarea>
    </div>
    <div class="field">
      <label>Status Tampil</label>
      <select name="is_active">
        <option value="1" <?= (int)($editing['is_active'] ?? 1) === 1 ? 'selected' : '' ?>>Aktif (Tampil di Beranda)</option>
        <option value="0" <?= isset($editing['is_active']) && (int)$editing['is_active'] === 0 ? 'selected' : '' ?>>Disembunyikan</option>
      </select>
    </div>
    <div class="field full" style="flex-direction:row; gap:10px; margin-top:4px;">
      <button type="submit" class="btn btn-accent"><?= $editing ? 'Simpan Perubahan' : '+ Tambah Jadwal Acara' ?></button>
      <?php if ($editing): ?><a href="<?= BASE_URL ?>/event/index.php" class="btn">Batal Edit</a><?php endif; ?>
    </div>
  </form>
</div>

<div class="panel">
  <h2 class="serif" style="font-size:23px;">Daftar Jadwal Event</h2>
  <div class="data-table-wrap">
    <table class="data-table">
      <thead><tr><th>Acara</th><th>Kategori</th><th>Jadwal</th><th>Lokasi &amp; Pengisi</th><th>Status</th><th>Aksi</th></tr></thead>
      <tbody>
        <?php if (!$events): ?>
          <tr><td colspan="6" style="color:var(--ink-muted);">Belum ada jadwal acara.</td></tr>
        <?php else: ?>
          <?php foreach ($events as $ev): ?>
            <tr>
              <td>
                <div style="display:flex; align-items:center; gap:10px;">
                  <?php if (!empty($ev['image'])): ?>
                    <img src="<?= BASE_URL ?>/uploads/<?= e($ev['image']) ?>" alt="" style="width:46px; height:46px; object-fit:cover; border-radius:8px; border:1px solid var(--line);" />
                  <?php endif; ?>
                  <div>
                    <strong><?= e($ev['title']) ?></strong>
                    <div style="font-size:12px; color:var(--ink-muted); max-width:280px;"><?= e($ev['description']) ?></div>
                  </div>
                </div>
              </td>
              <td><span class="badge <?= badge_class($ev['category']) ?>"><?= e($ev['category']) ?></span></td>
              <td style="white-space:nowrap; font-size:12.5px;">
                <strong><?= date('d/m/Y', strtotime($ev['event_date'])) ?></strong><br/>
                <?= substr($ev['start_time'], 0, 5) ?><?= $ev['end_time'] ? ' – ' . substr($ev['end_time'], 0, 5) : '' ?> WITA
              </td>
              <td style="font-size:12.5px;">
                <?= e($ev['performer'] ?: '-') ?><br/>
                <span style="color:var(--ink-muted);"><?= e($ev['location']) ?></span>
              </td>
              <td>
                <span class="badge <?= $ev['is_active'] ? 'b-green' : 'b-muted' ?>"><?= $ev['is_active'] ? 'Tampil' : 'Arsip' ?></span>
              </td>
              <td style="white-space:nowrap;">
                <a href="?edit=<?= (int)$ev['id'] ?>" class="btn btn-sm">Edit</a>
                <a href="?toggle=<?= (int)$ev['id'] ?>" class="btn btn-sm"><?= $ev['is_active'] ? 'Sembunyikan' : 'Tampilkan' ?></a>
                <a href="?hapus=<?= (int)$ev['id'] ?>" class="btn btn-danger btn-sm" onclick="return confirm('Hapus jadwal acara ini?')">Hapus</a>
              </td>
            </tr>
          <?php endforeach; ?>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>

<?php require __DIR__ . '/../layout/footer.php'; ?>
