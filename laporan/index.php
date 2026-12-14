<?php
require_once __DIR__ . '/../config.php';
$currentUser = require_login(['owner', 'admin']);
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

$sDisc = $pdo->prepare("
    SELECT COALESCE(SUM(o.discount_amount), 0)
    FROM orders o
    LEFT JOIN reservations r ON r.id = o.reservation_id
    WHERE o.payment_status = 'Lunas' AND DATE(o.created_at) BETWEEN ? AND ? {$ordShiftCond}
");
$sDisc->execute([$dari, $sampai]);
$totalDisc = (int)$sDisc->fetchColumn();

$sOrd = $pdo->prepare("
    SELECT COUNT(*)
    FROM orders o
    LEFT JOIN reservations r ON r.id = o.reservation_id
    WHERE DATE(o.created_at) BETWEEN ? AND ? {$ordShiftCond}
");
$sOrd->execute([$dari, $sampai]);
$totalOrders = (int)$sOrd->fetchColumn();

$sRes = $pdo->prepare("SELECT COUNT(*) FROM reservations r WHERE r.reservation_date BETWEEN ? AND ? {$resShiftCond}");
$sRes->execute([$dari, $sampai]);
$totalRes = (int)$sRes->fetchColumn();

$sResRev = $pdo->prepare("
    SELECT COALESCE(SUM(
        CASE
            WHEN r.payment_status = 'Lunas' THEN r.reservation_fee
            WHEN r.payment_status = 'DP Lunas' THEN r.dp_amount
            ELSE 0
        END
    ), 0)
    FROM reservations r
    WHERE r.reservation_date BETWEEN ? AND ? {$resShiftCond}
");
$sResRev->execute([$dari, $sampai]);
$totalResRev = (int)$sResRev->fetchColumn();

$sCan = $pdo->prepare("SELECT COUNT(*) FROM reservations r WHERE r.status IN ('Batal', 'Batal (Tidak Hadir)', 'Ditolak') AND r.reservation_date BETWEEN ? AND ? {$resShiftCond}");
$sCan->execute([$dari, $sampai]);
$cancelled = (int)$sCan->fetchColumn();
$cancelRate = $totalRes > 0 ? round(($cancelled / $totalRes) * 100, 1) : 0;

$sTop = $pdo->prepare("
    SELECT oi.menu_name, SUM(oi.quantity) AS total_qty, SUM(oi.subtotal) AS total_sales
    FROM order_items oi
    JOIN orders o ON o.id = oi.order_id
    LEFT JOIN reservations r ON r.id = o.reservation_id
    WHERE o.payment_status = 'Lunas' AND DATE(o.created_at) BETWEEN ? AND ? {$ordShiftCond}
    GROUP BY oi.menu_name
    ORDER BY total_qty DESC
    LIMIT 8
");
$sTop->execute([$dari, $sampai]);
$topMenus = $sTop->fetchAll();

$sBreak = $pdo->prepare("SELECT r.status, COUNT(*) AS cnt FROM reservations r WHERE r.reservation_date BETWEEN ? AND ? {$resShiftCond} GROUP BY r.status");
$sBreak->execute([$dari, $sampai]);
$resBreakdown = $sBreak->fetchAll();

// Rekap Shift & Audit Selisih per Kasir pada periode ini
$shiftSql = '
    SELECT s.*, u.name AS user_name, u.role AS user_role
    FROM shift_sessions s
    JOIN users u ON u.id = s.user_id
    WHERE DATE(s.clock_in) BETWEEN ? AND ?
';
$shiftParams = [$dari, $sampai];
if ($activeShift !== null) {
    $shiftSql .= ' AND s.shift_type = ?';
    $shiftParams[] = $activeShift;
}
$shiftSql .= ' ORDER BY s.clock_in DESC';
$sShift = $pdo->prepare($shiftSql);
$sShift->execute($shiftParams);
$shiftAudits = $sShift->fetchAll();

$salesRows = $pdo->query("
    SELECT DATE(o.created_at) AS d, COALESCE(SUM(o.total_amount), 0) AS revenue
    FROM orders o
    LEFT JOIN reservations r ON r.id = o.reservation_id
    WHERE o.payment_status = 'Lunas' AND o.created_at >= DATE_SUB(CURDATE(), INTERVAL 6 DAY) {$ordShiftCond}
    GROUP BY DATE(o.created_at) ORDER BY d ASC
")->fetchAll();
$byDate = [];
foreach ($salesRows as $sr) {
    $byDate[$sr['d']] = (int)$sr['revenue'];
}
$days = [];
for ($i = 6; $i >= 0; $i--) {
    $d = date('Y-m-d', strtotime("-{$i} days"));
    $days[] = ['label' => $i === 0 ? 'Hari Ini' : date('d/m', strtotime($d)), 'revenue' => $byDate[$d] ?? 0];
}
$maxRev = max(100000, ...array_column($days, 'revenue'));

$pageTitle = 'Laporan Penjualan & Audit Shift - Fimura Cafe';
$activeNav = 'laporan';
require __DIR__ . '/../layout/header.php';
?>

<div class="panel" style="margin-bottom:20px;">
  <div style="display:flex; flex-wrap:wrap; justify-content:space-between; align-items:flex-end; gap:12px;">
    <div>
      <div style="display:flex; flex-wrap:wrap; align-items:center; gap:8px;">
        <h1 class="serif" style="font-size:26px;">Laporan Penjualan, Reservasi &amp; Audit Shift</h1>
        <?php if ($lockedShift): ?>
          <span class="badge <?= badge_class($lockedShift) ?>">Khusus Shift <?= e($lockedShift) ?> (<?= e(shift_hours_label($lockedShift)) ?>)</span>
        <?php elseif ($activeShift): ?>
          <span class="badge <?= badge_class($activeShift) ?>">Filter Shift <?= e($activeShift) ?></span>
        <?php else: ?>
          <span class="badge b-owner">Semua Shift (Pagi &amp; Malam)</span>
        <?php endif; ?>
      </div>
      <p style="font-size:13px; color:var(--ink-muted); margin-top:4px;">
        Periode <strong><?= e($dari) ?></strong> s.d. <strong><?= e($sampai) ?></strong>
        <?= $activeShift ? (' &bull; Khusus <strong>Shift ' . e($activeShift) . ' (' . e(shift_hours_label($activeShift)) . ' WITA)</strong>') : ' &bull; Gabungan Shift Pagi &amp; Malam' ?> (hanya transaksi Lunas).
      </p>
    </div>
    <form method="GET" style="display:flex; flex-wrap:wrap; gap:8px; align-items:center;">
      <input type="date" name="dari" value="<?= e($dari) ?>" class="search-input" style="min-width:140px;" />
      <span style="font-size:12px; color:var(--ink-muted);">s.d.</span>
      <input type="date" name="sampai" value="<?= e($sampai) ?>" class="search-input" style="min-width:140px;" />
      <?php if (!$lockedShift): ?>
        <select name="shift" class="search-input" style="min-width:150px;">
          <option value="Semua" <?= $shiftFilter === 'Semua' ? 'selected' : '' ?>>Semua Shift</option>
          <option value="Pagi" <?= $shiftFilter === 'Pagi' ? 'selected' : '' ?>>Shift Pagi (08:00 - 15:00)</option>
          <option value="Malam" <?= $shiftFilter === 'Malam' ? 'selected' : '' ?>>Shift Malam (15:00 - 22:00)</option>
        </select>
      <?php endif; ?>
      <button type="submit" class="btn btn-solid btn-sm">Tampilkan</button>
      <a href="<?= BASE_URL ?>/laporan/cetak.php?dari=<?= urlencode($dari) ?>&sampai=<?= urlencode($sampai) ?>&shift=<?= urlencode($shiftFilter) ?>" target="_blank" class="btn btn-accent btn-sm">Cetak</a>
    </form>
  </div>

  <div class="kpi-grid" style="margin-top:16px;">
    <div class="kpi-card">
      <div class="kpi-label">Pendapatan Lunas</div>
      <div class="kpi-val serif" style="color:var(--accent);"><?= rp($totalRev) ?></div>
      <div class="kpi-sub">Total diskon voucher: <?= rp($totalDisc) ?></div>
    </div>
    <div class="kpi-card"><div class="kpi-label">Jumlah Transaksi</div><div class="kpi-val serif"><?= $totalOrders ?></div></div>
    <div class="kpi-card">
      <div class="kpi-label">Total Reservasi</div>
      <div class="kpi-val serif"><?= $totalRes ?></div>
      <div class="kpi-sub">Pemasukan DP/Lunas: <?= rp($totalResRev) ?></div>
    </div>
    <div class="kpi-card"><div class="kpi-label">Tingkat Pembatalan</div><div class="kpi-val serif"><?= $cancelRate ?>%</div></div>
  </div>

  <div style="width:100%; overflow-x:auto; margin-top:14px;">
    <svg viewBox="0 0 640 215" style="width:100%; min-width:440px; height:215px;">
      <?php foreach ($days as $i => $d):
        $h = max(8, (int)round(($d['revenue'] / $maxRev) * 135));
        $x = 34 + $i * 84;
        $y = 165 - $h;
        $isToday = ($i === count($days) - 1);
        $lblK = $d['revenue'] >= 1000 ? round($d['revenue'] / 1000) . 'k' : '0';
      ?>
        <g>
          <rect x="<?= $x ?>" y="<?= $y ?>" width="48" height="<?= $h ?>" rx="6" fill="<?= $isToday ? '#8F4A2B' : '#3B281E' ?>" opacity="<?= $isToday ? '1' : '0.78' ?>"/>
          <text x="<?= $x + 24 ?>" y="<?= $y - 8 ?>" text-anchor="middle" font-size="12" font-weight="700" fill="#1F1814"><?= $lblK ?></text>
          <text x="<?= $x + 24 ?>" y="188" text-anchor="middle" font-size="12" fill="#625349"><?= e($d['label']) ?></text>
        </g>
      <?php endforeach; ?>
    </svg>
  </div>
</div>

<!-- AUDIT PER SHIFT KASIR -->
<div class="panel" style="margin-bottom:20px;">
  <div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:8px;">
    <div>
      <h2 class="serif" style="font-size:22px;">Rekap &amp; Audit Penjualan per Shift Kasir</h2>
      <p style="font-size:12.5px; color:var(--ink-muted);">Melacak kasir yang bertugas (Shift Pagi / Malam), total penjualan, dan selisih kas pada periode ini.</p>
    </div>
    <a href="<?= BASE_URL ?>/shift/index.php" class="btn btn-sm">Buka Manajemen Shift</a>
  </div>
  <div class="data-table-wrap">
    <table class="data-table">
      <thead><tr><th>Staf</th><th>Shift</th><th>Masuk – Keluar</th><th>Tunai</th><th>Non-Tunai</th><th>Selisih</th><th>Status</th></tr></thead>
      <tbody>
        <?php if (!$shiftAudits): ?>
          <tr><td colspan="7" style="color:var(--ink-muted);">Belum ada sesi shift pada periode ini.</td></tr>
        <?php else: ?>
          <?php foreach ($shiftAudits as $sa): ?>
            <tr>
              <td><strong><?= e($sa['user_name']) ?></strong></td>
              <td><span class="badge <?= badge_class($sa['shift_type']) ?>">Shift <?= e($sa['shift_type']) ?></span></td>
              <td style="font-size:12px;"><?= date('d/m H:i', strtotime($sa['clock_in'])) ?> &rarr; <?= $sa['clock_out'] ? date('H:i', strtotime($sa['clock_out'])) : 'Aktif' ?></td>
              <td><?= rp($sa['system_cash_sales']) ?></td>
              <td><?= rp($sa['system_noncash_sales']) ?></td>
              <td><strong style="color:<?= (int)$sa['discrepancy'] === 0 ? 'var(--green-ink)' : 'var(--red-ink)' ?>;"><?= rp($sa['discrepancy']) ?></strong></td>
              <td><span class="badge <?= badge_class($sa['status']) ?>"><?= e($sa['status']) ?></span></td>
            </tr>
          <?php endforeach; ?>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>

<div class="grid-2">
  <div class="panel">
    <h2 class="serif" style="font-size:22px;">Menu Terlaris (Periode Ini)</h2>
    <div class="data-table-wrap">
      <table class="data-table">
        <thead><tr><th>Menu</th><th>Terjual</th><th>Omzet</th></tr></thead>
        <tbody>
          <?php if (!$topMenus): ?>
            <tr><td colspan="3" style="color:var(--ink-muted);">Belum ada transaksi lunas pada periode ini.</td></tr>
          <?php else: ?>
            <?php foreach ($topMenus as $m): ?>
              <tr>
                <td><strong><?= e($m['menu_name']) ?></strong></td>
                <td><?= (int)$m['total_qty'] ?> porsi</td>
                <td><strong><?= rp($m['total_sales']) ?></strong></td>
              </tr>
            <?php endforeach; ?>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>

  <div class="panel">
    <h2 class="serif" style="font-size:22px;">Rekap Status Reservasi</h2>
    <div class="data-table-wrap">
      <table class="data-table">
        <thead><tr><th>Status</th><th>Jumlah</th></tr></thead>
        <tbody>
          <?php if (!$resBreakdown): ?>
            <tr><td colspan="2" style="color:var(--ink-muted);">Belum ada reservasi pada periode ini.</td></tr>
          <?php else: ?>
            <?php foreach ($resBreakdown as $b): ?>
              <tr>
                <td><span class="badge <?= badge_class($b['status']) ?>"><?= e($b['status']) ?></span></td>
                <td><strong><?= (int)$b['cnt'] ?></strong></td>
              </tr>
            <?php endforeach; ?>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>

<?php require __DIR__ . '/../layout/footer.php'; ?>