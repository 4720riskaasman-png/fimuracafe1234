<?php
require_once __DIR__ . '/../config.php';
$currentUser = require_login();
$pdo = get_db();

$filter = $_GET['status'] ?? 'Semua';
$filters = ['Semua', 'Diterima', 'Diproses', 'Siap', 'Selesai'];

$lockedShift = user_shift_scope($currentUser);
$shiftFilter = $lockedShift ?? (in_array($_GET['shift'] ?? '', ['Pagi', 'Malam'], true) ? $_GET['shift'] : 'Semua');
$shiftCond = sql_order_shift_cond($shiftFilter === 'Semua' ? null : $shiftFilter, 'o', 'r');

$baseSql = '
    SELECT o.*, r.reservation_code, r.reservation_time,
           COALESCE(t1.table_code, t2.table_code) AS table_code,
           COALESCE(t1.table_name, t2.table_name) AS table_name,
           COALESCE(t1.area, t2.area) AS table_area,
           u.name AS handler_name
    FROM orders o
    LEFT JOIN reservations r ON r.id = o.reservation_id
    LEFT JOIN cafe_tables t1 ON t1.id = o.table_id
    LEFT JOIN cafe_tables t2 ON t2.id = r.table_id
    LEFT JOIN users u ON u.id = o.handled_by
    WHERE 1=1' . $shiftCond;

if ($filter !== 'Semua' && in_array($filter, $filters, true)) {
    $stmt = $pdo->prepare($baseSql . ' AND o.status = ? ORDER BY o.created_at DESC, o.id DESC');
    $stmt->execute([$filter]);
    $orders = $stmt->fetchAll();
} else {
    $orders = $pdo->query($baseSql . ' ORDER BY o.created_at DESC, o.id DESC')->fetchAll();
}

$pageTitle = 'Pesanan & Pembayaran - Fimura Cafe';
$activeNav = 'pesanan';
require __DIR__ . '/../layout/header.php';
?>

<div class="panel">
  <div style="display:flex; flex-wrap:wrap; justify-content:space-between; align-items:center; gap:12px; margin-bottom:14px;">
    <div>
      <div style="display:flex; flex-wrap:wrap; align-items:center; gap:8px;">
        <h1 class="serif" style="font-size:26px;">Kelola Pesanan &amp; Pembayaran</h1>
        <?php if ($lockedShift): ?>
          <span class="badge <?= badge_class($lockedShift) ?>">Khusus Shift <?= e($lockedShift) ?> (<?= e(shift_hours_label($lockedShift)) ?>)</span>
        <?php elseif ($shiftFilter !== 'Semua'): ?>
          <span class="badge <?= badge_class($shiftFilter) ?>">Filter Shift <?= e($shiftFilter) ?></span>
        <?php else: ?>
          <span class="badge b-owner">Semua Shift (Pagi &amp; Malam)</span>
        <?php endif; ?>
      </div>
      <p style="font-size:13px; color:var(--ink-muted); margin-top:4px;">
        <?= $lockedShift
          ? "Menampilkan pesanan khusus Shift {$lockedShift} (" . shift_hours_label($lockedShift) . " WITA). Proses pesanan, cek nomor meja, dan verifikasi pembayaran."
          : 'Proses pesanan, cek nomor meja Dine-in, periksa bukti bayar (Transfer/QRIS), dan verifikasi Lunas. Setiap perubahan tercatat atas nama kasir/staf aktif.' ?>
      </p>
    </div>
    <div class="cat-bar">
      <?php foreach ($filters as $f): ?>
        <a href="?status=<?= urlencode($f) ?><?= !$lockedShift ? '&shift=' . urlencode($shiftFilter) : '' ?>" class="cat-pill <?= $filter === $f ? 'active' : '' ?>" style="text-decoration:none;"><?= e($f) ?></a>
      <?php endforeach; ?>
    </div>
  </div>

  <?php if (!$lockedShift): ?>
    <div class="cat-bar" style="margin-bottom:14px;">
      <?php foreach (['Semua' => 'Semua Shift', 'Pagi' => 'Shift Pagi (08:00 - 15:00)', 'Malam' => 'Shift Malam (15:00 - 22:00)'] as $sk => $slbl): ?>
        <a href="?shift=<?= urlencode($sk) ?>&status=<?= urlencode($filter) ?>" class="cat-pill <?= $shiftFilter === $sk ? 'active' : '' ?>" style="text-decoration:none;"><?= e($slbl) ?></a>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>

  <?php if (!$orders): ?>
    <p style="font-size:13px; color:var(--ink-muted);">Belum ada pesanan pada kategori ini<?= $lockedShift ? ' untuk Shift ' . e($lockedShift) : '' ?>.</p>
  <?php else: ?>
    <?php foreach ($orders as $o):
      $ordShift = shift_label_from_time(!empty($o['reservation_time']) ? $o['reservation_time'] : ($o['created_at'] ?? ''));
    ?>
      <div class="list-card">
        <div>
          <div style="display:flex; flex-wrap:wrap; align-items:center; gap:7px;">
            <strong><?= e($o['order_code']) ?></strong>
            <span class="badge <?= badge_class($ordShift) ?>">Shift <?= e($ordShift) ?></span>
            <span class="badge <?= badge_class($o['status']) ?>"><?= e($o['status']) ?></span>
            <span class="badge <?= badge_class($o['payment_status']) ?>"><?= e($o['payment_status']) ?></span>
            <span class="badge b-muted"><?= e($o['payment_method']) ?></span>
            <?php if (!empty($o['table_name'])): ?>
              <span class="badge b-green"><?= e($o['table_name']) ?> (<?= e($o['table_code']) ?>)</span>
            <?php endif; ?>
            <?php if (!empty($o['reservation_code'])): ?>
              <span class="badge b-blue">Pre-Order <?= e($o['reservation_code']) ?></span>
            <?php endif; ?>
            <?php if (!empty($o['voucher_code'])): ?>
              <span class="badge b-amber">Voucher <?= e($o['voucher_code']) ?> (-<?= rp($o['discount_amount']) ?>)</span>
            <?php endif; ?>
          </div>
          <div style="font-size:12.5px; color:var(--ink-muted); margin-top:4px;">
            <strong><?= e($o['customer_name']) ?></strong> (<?= e($o['customer_phone']) ?>) &bull; <?= e($o['order_type']) ?> &bull;
            Total: <strong style="color:var(--accent);"><?= rp($o['total_amount']) ?></strong>
            <?php if (!empty($o['handler_name'])): ?>
              &bull; Diproses oleh: <strong><?= e($o['handler_name']) ?></strong>
            <?php endif; ?>
            <?php if (!empty($o['payment_proof'])): ?>
              &bull; <a href="<?= BASE_URL ?>/uploads/<?= e($o['payment_proof']) ?>" target="_blank" style="color:var(--accent); font-weight:700;">Lihat Bukti Bayar</a>
            <?php endif; ?>
          </div>
        </div>

        <form method="POST" action="<?= BASE_URL ?>/pesanan/status.php" style="display:flex; flex-wrap:wrap; gap:6px; align-items:center;">
          <input type="hidden" name="id" value="<?= (int)$o['id'] ?>" />
          <select name="status" style="padding:6px 10px; border-radius:8px; border:1px solid var(--line); background:var(--surface); font-size:12px;">
            <?php foreach (['Diterima', 'Diproses', 'Siap', 'Selesai'] as $st): ?>
              <option value="<?= $st ?>" <?= $o['status'] === $st ? 'selected' : '' ?>>Pesanan: <?= $st ?></option>
            <?php endforeach; ?>
          </select>
          <select name="payment_status" style="padding:6px 10px; border-radius:8px; border:1px solid var(--line); background:var(--surface); font-size:12px;">
            <?php foreach (['Belum Bayar', 'Menunggu Verifikasi', 'Lunas'] as $ps): ?>
              <option value="<?= $ps ?>" <?= $o['payment_status'] === $ps ? 'selected' : '' ?>>Bayar: <?= $ps ?></option>
            <?php endforeach; ?>
          </select>
          <button type="submit" class="btn btn-solid btn-sm">Simpan</button>
          <a href="<?= BASE_URL ?>/pesanan/detail.php?id=<?= (int)$o['id'] ?>" class="btn btn-sm">Rincian</a>
          <a href="<?= BASE_URL ?>/pesanan/struk.php?id=<?= (int)$o['id'] ?>" target="_blank" class="btn btn-accent btn-sm">Cetak Bill</a>
        </form>
      </div>
    <?php endforeach; ?>
  <?php endif; ?>
</div>

<?php require __DIR__ . '/../layout/footer.php'; ?>