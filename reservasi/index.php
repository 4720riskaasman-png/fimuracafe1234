<?php
require_once __DIR__ . '/../config.php';
$currentUser = require_login();
$pdo = get_db();

$q = trim($_GET['q'] ?? '');
$statusFilter = $_GET['status'] ?? 'Semua';
$filters = ['Semua', 'Menunggu', 'Disetujui', 'Check-in', 'Selesai', 'Batal / Ditolak'];

$lockedShift = user_shift_scope($currentUser);
$shiftFilter = $lockedShift ?? (in_array($_GET['shift'] ?? '', ['Pagi', 'Malam'], true) ? $_GET['shift'] : 'Semua');
$activeShiftCond = sql_res_shift_cond($shiftFilter === 'Semua' ? null : $shiftFilter, 'r');

$sql = 'SELECT r.*, t.table_name, t.area FROM reservations r LEFT JOIN cafe_tables t ON t.id = r.table_id WHERE 1=1' . $activeShiftCond;
$params = [];
if ($q !== '') {
    $sql .= ' AND (r.reservation_code LIKE ? OR r.customer_name LIKE ?)';
    $params[] = "%{$q}%";
    $params[] = "%{$q}%";
}
if ($statusFilter === 'Batal / Ditolak') {
    $sql .= " AND r.status IN ('Batal', 'Batal (Tidak Hadir)', 'Ditolak')";
} elseif ($statusFilter !== 'Semua' && in_array($statusFilter, $filters, true)) {
    $sql .= ' AND r.status = ?';
    $params[] = $statusFilter;
}
$sql .= ' ORDER BY r.created_at DESC, r.id DESC';

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$reservations = $stmt->fetchAll();

$freeTables = $pdo->query("SELECT * FROM cafe_tables WHERE status = 'Kosong' ORDER BY table_code ASC")->fetchAll();

$pageTitle = 'Kelola Reservasi, DP 50% & Pelunasan | Fimura Cafe';
$activeNav = 'reservasi';
require __DIR__ . '/../layout/header.php';
?>

<div class="panel">
  <div style="display:flex; flex-wrap:wrap; justify-content:space-between; align-items:center; gap:12px; margin-bottom:14px;">
    <div>
      <div style="display:flex; flex-wrap:wrap; align-items:center; gap:8px;">
        <h1 class="serif" style="font-size:26px;">Kelola Reservasi, DP 50% &amp; Pelunasan</h1>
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
          ? "Menampilkan reservasi sesuai jadwal Shift {$lockedShift} Anda (" . shift_hours_label($lockedShift) . " WITA). Verifikasi bukti DP 50%, tetapkan meja, dan terima pelunasan saat tamu tiba."
          : 'Verifikasi bukti DP 50% di awal, tetapkan meja, terima pelunasan sisa 50% saat tamu datang (Check-in), atau kosongkan meja saat selesai.' ?>
      </p>
    </div>
    <form method="GET" style="display:flex; gap:8px;">
      <?php if (!$lockedShift && $shiftFilter !== 'Semua'): ?>
        <input type="hidden" name="shift" value="<?= e($shiftFilter) ?>" />
      <?php endif; ?>
      <input name="q" value="<?= e($q) ?>" class="search-input" placeholder="Cari kode RSV-001 / nama..." />
      <button type="submit" class="btn btn-solid btn-sm">Cari</button>
    </form>
  </div>

  <?php if (!$lockedShift): ?>
    <div class="cat-bar" style="margin-bottom:10px;">
      <?php foreach (['Semua' => 'Semua Shift', 'Pagi' => 'Shift Pagi (08:00 - 15:00)', 'Malam' => 'Shift Malam (15:00 - 22:00)'] as $sk => $slbl): ?>
        <a href="?shift=<?= urlencode($sk) ?>&status=<?= urlencode($statusFilter) ?>&q=<?= urlencode($q) ?>" class="cat-pill <?= $shiftFilter === $sk ? 'active' : '' ?>" style="text-decoration:none;"><?= e($slbl) ?></a>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>

  <div class="cat-bar" style="margin-bottom:14px;">
    <?php foreach ($filters as $f): ?>
      <a href="?status=<?= urlencode($f) ?>&q=<?= urlencode($q) ?><?= !$lockedShift ? '&shift=' . urlencode($shiftFilter) : '' ?>" class="cat-pill <?= $statusFilter === $f ? 'active' : '' ?>" style="text-decoration:none;"><?= e($f) ?></a>
    <?php endforeach; ?>
  </div>

  <?php if (!$reservations): ?>
    <p style="font-size:13px; color:var(--ink-muted);">Belum ada data reservasi<?= $lockedShift ? ' pada Shift ' . e($lockedShift) : '' ?>.</p>
  <?php else: ?>
    <?php foreach ($reservations as $r):
      $paySt = $r['payment_status'] ?? 'Belum DP';
      $isCancelled = str_starts_with($r['status'], 'Batal') || $r['status'] === 'Ditolak';
      $resShift = shift_label_from_time($r['reservation_time'] ?? '');
    ?>
      <div class="list-card">
        <div style="flex:1; min-width:260px;">
          <div style="display:flex; flex-wrap:wrap; align-items:center; gap:7px;">
            <strong><?= e($r['reservation_code']) ?></strong>
            <span class="badge <?= badge_class($resShift) ?>">Shift <?= e($resShift) ?></span>
            <span class="badge <?= badge_class($r['status']) ?>"><?= e($r['status']) ?></span>
            <span class="badge <?= badge_class($paySt) ?>"><?= e($paySt) ?></span>
            <strong style="color:var(--accent); font-size:12.5px;">
              <?= $r['table_name'] ? e($r['table_name'] . ' (' . $r['area'] . ')') : 'Meja belum ditetapkan' ?>
            </strong>
          </div>

          <div style="font-size:12.5px; color:var(--ink-muted); margin-top:4px;">
            <strong><?= e($r['customer_name']) ?></strong> (<?= e($r['customer_phone']) ?>) &bull;
            <?= e($r['reservation_date']) ?>, <?= substr($r['reservation_time'], 0, 5) ?> WITA &bull; <?= (int)$r['guest_count'] ?> orang
          </div>

          <div style="font-size:12.5px; margin-top:5px; padding:7px 10px; border-radius:8px; background:var(--surface); border:1px solid var(--line); display:flex; flex-wrap:wrap; gap:12px;">
            <span>Biaya Meja: <strong><?= rp($r['reservation_fee']) ?></strong></span>
            <span>DP 50%: <strong style="color:var(--blue-ink);"><?= rp($r['dp_amount']) ?></strong> (<?= e($r['dp_payment_method'] ?? 'QRIS') ?>)</span>
            <span>Sisa Saat Datang: <strong style="color:<?= $paySt === 'Lunas' ? 'var(--green-ink)' : 'var(--accent)' ?>;"><?= $paySt === 'Lunas' ? 'Rp 0 (Lunas)' : rp($r['remaining_amount']) ?></strong></span>
            <?php if (!empty($r['dp_proof'])): ?>
              <a href="<?= BASE_URL ?>/uploads/<?= e($r['dp_proof']) ?>" target="_blank" style="color:var(--accent); font-weight:700;">Lihat Bukti DP</a>
            <?php endif; ?>
          </div>

          <div style="font-size:12px; color:var(--ink-muted); margin-top:4px;">
            Catatan: <?= e($r['note'] ?: '-') ?><?= $r['cancel_reason'] ? ' &bull; ' . e($r['cancel_reason']) : '' ?>
          </div>
        </div>

        <div style="display:flex; flex-wrap:wrap; gap:6px; align-items:center;">
          <?php if (!$isCancelled && in_array($paySt, ['Belum DP', 'Menunggu Verifikasi DP'], true)): ?>
            <form method="POST" action="<?= BASE_URL ?>/reservasi/status.php" style="display:inline;">
              <input type="hidden" name="id" value="<?= (int)$r['id'] ?>" />
              <input type="hidden" name="op" value="verify_dp" />
              <button type="submit" class="btn btn-sm" style="border-color:var(--blue-ink); color:var(--blue-ink);">Verifikasi DP 50%</button>
            </form>
          <?php endif; ?>

          <?php if (!$isCancelled && $paySt !== 'Lunas'): ?>
            <form method="POST" action="<?= BASE_URL ?>/reservasi/status.php" style="display:inline;" onsubmit="return confirm('Konfirmasi pelunasan sisa <?= rp($r['remaining_amount']) ?> untuk <?= e($r['reservation_code']) ?>?')">
              <input type="hidden" name="id" value="<?= (int)$r['id'] ?>" />
              <input type="hidden" name="op" value="settle_payment" />
              <button type="submit" class="btn btn-sm" style="border-color:var(--green-ink); color:var(--green-ink);">Lunasi Sisa (<?= rp($r['remaining_amount']) ?>)</button>
            </form>
          <?php endif; ?>

          <?php if ($r['status'] === 'Menunggu'): ?>
            <form method="POST" action="<?= BASE_URL ?>/reservasi/status.php" style="display:flex; gap:6px; align-items:center;">
              <input type="hidden" name="id" value="<?= (int)$r['id'] ?>" />
              <input type="hidden" name="op" value="approve" />
              <select name="table_id" required style="padding:6px 10px; border-radius:8px; border:1px solid var(--line); background:var(--surface); font-size:12px;">
                <?php if (!$freeTables): ?>
                  <option value="">Tidak ada meja kosong</option>
                <?php else: ?>
                  <?php foreach ($freeTables as $t): ?>
                    <option value="<?= (int)$t['id'] ?>"><?= e($t['table_name']) ?> (<?= e($t['area']) ?>, <?= (int)$t['capacity'] ?> org)</option>
                  <?php endforeach; ?>
                <?php endif; ?>
              </select>
              <button type="submit" class="btn btn-accent btn-sm">Setujui</button>
            </form>
            <form method="POST" action="<?= BASE_URL ?>/reservasi/status.php" style="display:inline;">
              <input type="hidden" name="id" value="<?= (int)$r['id'] ?>" />
              <input type="hidden" name="op" value="reject" />
              <button type="submit" class="btn btn-danger btn-sm">Tolak</button>
            </form>
          <?php elseif ($r['status'] === 'Disetujui'): ?>
            <form method="POST" action="<?= BASE_URL ?>/reservasi/status.php" style="display:inline;">
              <input type="hidden" name="id" value="<?= (int)$r['id'] ?>" />
              <input type="hidden" name="op" value="checkin" />
              <button type="submit" class="btn btn-solid btn-sm">Check-in</button>
            </form>
            <form method="POST" action="<?= BASE_URL ?>/reservasi/status.php" style="display:inline;">
              <input type="hidden" name="id" value="<?= (int)$r['id'] ?>" />
              <input type="hidden" name="op" value="noshow" />
              <button type="submit" class="btn btn-danger btn-sm">Tidak Hadir</button>
            </form>
            <a href="<?= BASE_URL ?>/reservasi/cetak.php?id=<?= (int)$r['id'] ?>" target="_blank" class="btn btn-sm">Cetak</a>
          <?php elseif ($r['status'] === 'Check-in'): ?>
            <form method="POST" action="<?= BASE_URL ?>/reservasi/status.php" style="display:inline;">
              <input type="hidden" name="id" value="<?= (int)$r['id'] ?>" />
              <input type="hidden" name="op" value="complete" />
              <button type="submit" class="btn btn-accent btn-sm">Selesai (Kosongkan Meja)</button>
            </form>
            <a href="<?= BASE_URL ?>/reservasi/cetak.php?id=<?= (int)$r['id'] ?>" target="_blank" class="btn btn-sm">Cetak</a>
          <?php else: ?>
            <a href="<?= BASE_URL ?>/reservasi/cetak.php?id=<?= (int)$r['id'] ?>" target="_blank" class="btn btn-sm">Bukti</a>
          <?php endif; ?>
        </div>
      </div>
    <?php endforeach; ?>
  <?php endif; ?>
</div>

<?php require __DIR__ . '/../layout/footer.php'; ?>