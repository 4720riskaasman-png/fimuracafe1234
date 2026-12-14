<?php
require_once __DIR__ . '/../config.php';
require_login();
$pdo = get_db();

$id = (int)($_GET['id'] ?? 0);
$stmt = $pdo->prepare('
    SELECT r.*, t.table_name, t.area
    FROM reservations r
    LEFT JOIN cafe_tables t ON t.id = r.table_id
    WHERE r.id = ?
');
$stmt->execute([$id]);
$r = $stmt->fetch();
if (!$r) {
    die('Data reservasi tidak ditemukan.');
}
$paySt = $r['payment_status'] ?? 'Belum DP';
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8" />
  <title>Bukti Reservasi <?= e($r['reservation_code']) ?> | Fimura Cafe</title>
  <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/style.css" />
</head>
<body style="padding:36px; background:#FFFFFF;">
  <div class="panel" style="max-width:540px; margin:0 auto; background:#FFFFFF;">
    <div style="display:flex; justify-content:space-between; align-items:center; border-bottom:1px solid var(--line); padding-bottom:12px;">
      <div>
        <h1 class="serif" style="font-size:26px;">Fimura Cafe</h1>
        <div style="font-size:12px; color:var(--ink-muted);">Bukti Reservasi Meja &amp; Rincian DP</div>
      </div>
      <strong style="font-size:20px; color:var(--accent);"><?= e($r['reservation_code']) ?></strong>
    </div>

    <table class="data-table" style="margin-top:12px;">
      <tr><th>Nama Tamu</th><td><?= e($r['customer_name']) ?></td></tr>
      <tr><th>WhatsApp</th><td><?= e($r['customer_phone']) ?></td></tr>
      <tr><th>Jadwal</th><td><?= e($r['reservation_date']) ?> pukul <?= substr($r['reservation_time'], 0, 5) ?> WITA</td></tr>
      <tr><th>Jumlah Orang</th><td><?= (int)$r['guest_count'] ?> orang</td></tr>
      <tr><th>Nomor Meja</th><td><strong><?= $r['table_name'] ? e($r['table_name'] . ' (' . $r['area'] . ')') : 'Belum ditentukan' ?></strong></td></tr>
      <tr><th>Total Biaya Meja</th><td><strong><?= rp($r['reservation_fee']) ?></strong></td></tr>
      <tr><th>DP 50% (Awal)</th><td><?= rp($r['dp_amount']) ?> (<?= e($r['dp_payment_method'] ?? 'QRIS') ?>)</td></tr>
      <tr><th>Sisa Pelunasan</th><td><strong><?= $paySt === 'Lunas' ? 'Rp 0 (Sudah Lunas)' : rp($r['remaining_amount']) ?></strong></td></tr>
      <tr><th>Status Pembayaran</th><td><span class="badge <?= badge_class($paySt) ?>"><?= e($paySt) ?></span></td></tr>
      <tr><th>Status Reservasi</th><td><strong><?= e($r['status']) ?></strong></td></tr>
      <tr><th>Catatan</th><td><?= e($r['note'] ?: '-') ?></td></tr>
    </table>

    <div class="no-print" style="margin-top:18px; display:flex; gap:10px;">
      <button onclick="window.print()" class="btn btn-solid btn-sm">Cetak Bukti</button>
      <a href="<?= BASE_URL ?>/reservasi/index.php" class="btn btn-sm">Kembali</a>
    </div>
  </div>
</body>
</html>
