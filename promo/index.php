<?php
// promo/index.php - Kelola Promo & Voucher Diskon (Owner & Admin)
require_once __DIR__ . '/../config.php';
$currentUser = require_login(['owner', 'admin']);
$pdo = get_db();

$error = '';

if (isset($_GET['hapus'])) {
    $delId = (int)$_GET['hapus'];
    $code = $pdo->prepare('SELECT code FROM vouchers WHERE id = ?');
    $code->execute([$delId]);
    $vCode = $code->fetchColumn();
    if ($vCode) {
        $pdo->prepare('DELETE FROM vouchers WHERE id = ?')->execute([$delId]);
        log_activity($pdo, $currentUser, 'HAPUS_PROMO', "Menghapus voucher promo {$vCode}.", $vCode, 'warning');
        set_flash("Voucher {$vCode} berhasil dihapus.");
    }
    header('Location: ' . BASE_URL . '/promo/index.php');
    exit;
}

if (isset($_GET['toggle'])) {
    $tId = (int)$_GET['toggle'];
    $pdo->prepare('UPDATE vouchers SET is_active = IF(is_active = 1, 0, 1) WHERE id = ?')->execute([$tId]);
    set_flash('Status voucher berhasil diperbarui.');
    header('Location: ' . BASE_URL . '/promo/index.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $editId = (int)($_POST['id'] ?? 0);
    $code = strtoupper(preg_replace('/[^A-Za-z0-9_-]/', '', trim($_POST['code'] ?? '')));
    $title = trim($_POST['title'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $discountType = ($_POST['discount_type'] ?? 'percent') === 'fixed' ? 'fixed' : 'percent';
    $discountValue = max(1, (int)($_POST['discount_value'] ?? 10));
    if ($discountType === 'percent' && $discountValue > 90) {
        $discountValue = 90;
    }
    $minOrder = max(0, (int)($_POST['min_order'] ?? 0));
    $validUntil = trim($_POST['valid_until'] ?? '') ?: null;
    $isActive = (int)($_POST['is_active'] ?? 1);

    if ($code === '' || $title === '') {
        $error = 'Kode voucher dan judul promo wajib diisi.';
    } else {
        try {
            if ($editId > 0) {
                $pdo->prepare('
                    UPDATE vouchers
                    SET code = ?, title = ?, description = ?, discount_type = ?, discount_value = ?, min_order = ?, valid_until = ?, is_active = ?
                    WHERE id = ?
                ')->execute([$code, $title, $description, $discountType, $discountValue, $minOrder, $validUntil, $isActive, $editId]);
                log_activity($pdo, $currentUser, 'UBAH_PROMO', "Memperbarui voucher {$code} ({$title}).", $code, 'info');
                set_flash("Voucher {$code} berhasil diperbarui.");
            } else {
                $pdo->prepare('
                    INSERT INTO vouchers (code, title, description, discount_type, discount_value, min_order, valid_until, is_active)
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?)
                ')->execute([$code, $title, $description, $discountType, $discountValue, $minOrder, $validUntil, $isActive]);
                log_activity($pdo, $currentUser, 'TAMBAH_PROMO', "Menambahkan voucher baru {$code} ({$title}).", $code, 'info');
                set_flash("Voucher {$code} berhasil ditambahkan dan langsung dapat digunakan pelanggan.");
            }
            header('Location: ' . BASE_URL . '/promo/index.php');
            exit;
        } catch (PDOException $e) {
            $error = 'Kode voucher tersebut sudah terdaftar. Gunakan kode lain.';
        }
    }
}

$editing = null;
if (isset($_GET['edit'])) {
    $st = $pdo->prepare('SELECT * FROM vouchers WHERE id = ?');
    $st->execute([(int)$_GET['edit']]);
    $editing = $st->fetch() ?: null;
}

$vouchers = $pdo->query('SELECT * FROM vouchers ORDER BY is_active DESC, id DESC')->fetchAll();

$pageTitle = 'Promo & Voucher - Fimura Cafe';
$activeNav = 'promo';
require __DIR__ . '/../layout/header.php';
?>

<div class="panel" style="margin-bottom:20px;">
  <h1 class="serif" style="font-size:25px;"><?= $editing ? 'Edit Promo / Voucher' : 'Buat Promo & Voucher Baru' ?></h1>
  <p style="font-size:13px; color:var(--ink-muted); margin-top:4px;">Promo aktif akan tampil di halaman utama dan kode vouchernya bisa dipakai langsung saat pelanggan checkout.</p>

  <?php if ($error): ?>
    <div style="margin-top:12px; padding:10px; border-radius:10px; background:var(--red-bg); color:var(--red-ink); font-size:13px;"><?= e($error) ?></div>
  <?php endif; ?>

  <form method="POST" class="form-grid">
    <input type="hidden" name="id" value="<?= (int)($editing['id'] ?? 0) ?>" />
    <div class="field">
      <label>Kode Voucher (Huruf Besar/Angka)</label>
      <input name="code" required value="<?= e($editing['code'] ?? '') ?>" placeholder="Contoh: NGOPIHEMAT" style="text-transform:uppercase;" />
    </div>
    <div class="field">
      <label>Judul Promo</label>
      <input name="title" required value="<?= e($editing['title'] ?? '') ?>" placeholder="Contoh: Diskon Kopi Pagi 15%" />
    </div>
    <div class="field">
      <label>Jenis Potongan</label>
      <select name="discount_type">
        <option value="percent" <?= ($editing['discount_type'] ?? 'percent') === 'percent' ? 'selected' : '' ?>>Persentase (%)</option>
        <option value="fixed" <?= ($editing['discount_type'] ?? '') === 'fixed' ? 'selected' : '' ?>>Nominal Tetap (Rp)</option>
      </select>
    </div>
    <div class="field">
      <label>Nilai Potongan (% atau Rp)</label>
      <input name="discount_value" type="number" min="1" required value="<?= (int)($editing['discount_value'] ?? 15) ?>" />
    </div>
    <div class="field">
      <label>Minimal Belanja (Rp)</label>
      <input name="min_order" type="number" min="0" step="1000" value="<?= (int)($editing['min_order'] ?? 40000) ?>" />
    </div>
    <div class="field">
      <label>Berlaku Sampai Tanggal</label>
      <input name="valid_until" type="date" value="<?= e($editing['valid_until'] ?? date('Y-m-d', strtotime('+30 days'))) ?>" />
    </div>
    <div class="field full">
      <label>Keterangan Promo</label>
      <input name="description" value="<?= e($editing['description'] ?? '') ?>" placeholder="Syarat singkat penggunaan voucher..." />
    </div>
    <div class="field">
      <label>Status</label>
      <select name="is_active">
        <option value="1" <?= (int)($editing['is_active'] ?? 1) === 1 ? 'selected' : '' ?>>Aktif</option>
        <option value="0" <?= isset($editing['is_active']) && (int)$editing['is_active'] === 0 ? 'selected' : '' ?>>Nonaktif</option>
      </select>
    </div>
    <div class="field full" style="flex-direction:row; gap:10px; margin-top:4px;">
      <button type="submit" class="btn btn-accent"><?= $editing ? 'Simpan Perubahan' : '+ Tambah Promo / Voucher' ?></button>
      <?php if ($editing): ?><a href="<?= BASE_URL ?>/promo/index.php" class="btn">Batal Edit</a><?php endif; ?>
    </div>
  </form>
</div>

<div class="panel">
  <h2 class="serif" style="font-size:23px;">Daftar Promo &amp; Voucher Fimura Cafe</h2>
  <div class="data-table-wrap">
    <table class="data-table">
      <thead><tr><th>Kode</th><th>Judul &amp; Keterangan</th><th>Diskon</th><th>Min. Belanja</th><th>Berlaku s.d.</th><th>Status</th><th>Aksi</th></tr></thead>
      <tbody>
        <?php if (!$vouchers): ?>
          <tr><td colspan="7" style="color:var(--ink-muted);">Belum ada voucher promo.</td></tr>
        <?php else: ?>
          <?php foreach ($vouchers as $v): ?>
            <tr>
              <td><strong style="letter-spacing:0.06em; color:var(--accent);"><?= e($v['code']) ?></strong></td>
              <td>
                <strong><?= e($v['title']) ?></strong>
                <div style="font-size:12px; color:var(--ink-muted);"><?= e($v['description']) ?></div>
              </td>
              <td><strong><?= $v['discount_type'] === 'percent' ? ((int)$v['discount_value'] . '%') : rp($v['discount_value']) ?></strong></td>
              <td><?= rp($v['min_order']) ?></td>
              <td style="white-space:nowrap; font-size:12.5px;"><?= $v['valid_until'] ? date('d/m/Y', strtotime($v['valid_until'])) : 'Tanpa batas' ?></td>
              <td><span class="badge <?= $v['is_active'] ? 'b-green' : 'b-muted' ?>"><?= $v['is_active'] ? 'Aktif' : 'Nonaktif' ?></span></td>
              <td style="white-space:nowrap;">
                <a href="?edit=<?= (int)$v['id'] ?>" class="btn btn-sm">Edit</a>
                <a href="?toggle=<?= (int)$v['id'] ?>" class="btn btn-sm"><?= $v['is_active'] ? 'Matikan' : 'Aktifkan' ?></a>
                <a href="?hapus=<?= (int)$v['id'] ?>" class="btn btn-danger btn-sm" onclick="return confirm('Hapus voucher ini?')">Hapus</a>
              </td>
            </tr>
          <?php endforeach; ?>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>

<?php require __DIR__ . '/../layout/footer.php'; ?>
