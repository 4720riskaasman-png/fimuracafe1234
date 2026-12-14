<?php
require_once __DIR__ . '/../config.php';
$currentUser = require_login('admin');
$pdo = get_db();

$dari = $_GET['dari'] ?? date('Y-m-01');
$sampai = $_GET['sampai'] ?? date('Y-m-d');
if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $dari) || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $sampai)) {
    $dari = date('Y-m-01');
    $sampai = date('Y-m-d');
}

$lockedShift = user_shift_scope($currentUser);
$shiftFilter = $lockedShift ?? (in_array($_GET['shift'] ?? '', ['Pagi', 'Malam'], true) ? $_GET['shift'] : 'Semua');
$activeShift = $shiftFilter === 'Semua' ? null : $shiftFilter;
$ordShiftCond = sql_order_shift_cond($activeShift, 'o', 'r');
$resShiftCond = sql_res_shift_cond($activeShift, 'r');

$sRev = $pdo->prepare("
    SELECT COALESCE(SUM(o.total_amount), 0)
    FROM orders o
    LEFT JOIN reservations r ON r.id = o.reservation_id
    WHERE o.payment_status = 'Lunas' AND DATE(o.created_at) BETWEEN ? AND ? {$ordShiftCond}
");
$sRev->execute([$dari, $sampai]);
$totalRev = (int)$sRev->fetchColumn();

$sOrd = $pdo->prepare("
    SELECT o.*, r.reservation_time
    FROM orders o
    LEFT JOIN reservations r ON r.id = o.reservation_id
    WHERE DATE(o.created_at) BETWEEN ? AND ? {$ordShiftCond}
    ORDER BY o.id DESC
");
$sOrd->execute([$dari, $sampai]);
$orders = $sOrd->fetchAll();

$sRes = $pdo->prepare("SELECT COUNT(*) FROM reservations r WHERE r.reservation_date BETWEEN ? AND ? {$resShiftCond}");
$sRes->execute([$dari, $sampai]);
$totalRes = (int)$sRes->fetchColumn();

$sCan = $pdo->prepare("SELECT COUNT(*) FROM reservations r WHERE r.status IN ('Batal', 'Batal (Tidak Hadir)', 'Ditolak') AND r.reservation_date BETWEEN ? AND ? {$resShiftCond}");
$sCan->execute([$dari, $sampai]);
$cancelled = (int)$sCan->fetchColumn();
$cancelRate = $totalRes > 0 ? round(($cancelled / $totalRes) * 100, 1) : 0;
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8" />
  <title>Cetak Laporan - Fimura Cafe</title>
  <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/style.css" />
</head>
<body style="background:#FFFFFF; padding:32px;">
  <div style="max-width:860px; margin:0 auto;">
    <div style="display:flex; justify-content:space-between; align-items:flex-end; border-bottom:2px solid var(--ink); padding-bottom:12px;">
      <div>
        <h1 class="serif" style="font-size:28px;">Laporan Penjualan &amp; Reservasi - Fimura Cafe</h1>
        <div style="font-size:12.5px; color:var(--ink-muted);">
          Periode <?= e($dari) ?> s.d. <?= e($sampai) ?>
          &bull; <?= $activeShift ? ('Shift ' . e($activeShift) . ' (' . e(shift_hours_label($activeShift)) . ' WITA)') : 'Semua Shift (Pagi &amp; Malam)' ?>
          &bull; Dicetak <?= date('d/m/Y H:i') ?>
        </div>
      </div>
      <button onclick="window.print()" class="btn btn-solid btn-sm no-print">Cetak / Simpan PDF</button>
    </div>

    <div class="kpi-grid" style="margin:18px 0;">
      <div class="kpi-card"><div class="kpi-label">Pendapatan Lunas</div><div class="kpi-val serif"><?= rp($totalRev) ?></div></div>
      <div class="kpi-card"><div class="kpi-label">Transaksi</div><div class="kpi-val serif"><?= count($orders) ?></div></div>
      <div class="kpi-card"><div class="kpi-label">Reservasi</div><div class="kpi-val serif"><?= $totalRes ?></div></div>
      <div class="kpi-card"><div class="kpi-label">Pembatalan</div><div class="kpi-val serif"><?= $cancelRate ?>%</div></div>
    </div>

    <h2 class="serif" style="font-size:20px; margin-top:18px;">Daftar Transaksi Pesanan</h2>
    <table class="data-table">
      <thead><tr><th>Kode</th><th>Pelanggan</th><th>Tipe</th><th>Pembayaran</th><th>Status Pesanan</th><th>Total</th></tr></thead>
      <tbody>
        <?php foreach ($orders as $o): ?>
          <tr>
            <td><strong><?= e($o['order_code']) ?></strong></td>
            <td><?= e($o['customer_name']) ?></td>
            <td><?= e($o['order_type']) ?></td>
            <td><?= e($o['payment_method']) ?> (<?= e($o['payment_status']) ?>)</td>
            <td><?= e($o['status']) ?></td>
            <td><strong><?= rp($o['total_amount']) ?></strong></td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</body>
</html>