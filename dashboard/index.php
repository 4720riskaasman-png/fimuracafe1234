<?php
// dashboard/index.php - Dashboard Adaptif sesuai Peran (Owner, Admin, Kasir)
require_once __DIR__ . '/../config.php';
$currentUser = require_login();
$pdo = get_db();

$role = $currentUser['role'];
$isOwner = $role === 'owner';
$isAdmin = $role === 'admin';
$isManager = $isOwner || $isAdmin;

$lockedShift = user_shift_scope($currentUser);
$ordShiftCond = sql_order_shift_cond($lockedShift, 'o', 'r');
$resShiftCond = sql_res_shift_cond($lockedShift, 'r');

$totalRevenue = (int)$pdo->query("SELECT COALESCE(SUM(o.total_amount), 0) FROM orders o LEFT JOIN reservations r ON r.id = o.reservation_id WHERE o.payment_status = 'Lunas' {$ordShiftCond}")->fetchColumn();
$todayRevenue = (int)$pdo->query("SELECT COALESCE(SUM(o.total_amount), 0) FROM orders o LEFT JOIN reservations r ON r.id = o.reservation_id WHERE o.payment_status = 'Lunas' AND DATE(o.created_at) = CURDATE() {$ordShiftCond}")->fetchColumn();
$pendingVerify = (int)$pdo->query("SELECT COUNT(*) FROM orders o LEFT JOIN reservations r ON r.id = o.reservation_id WHERE o.payment_status = 'Menunggu Verifikasi' {$ordShiftCond}")->fetchColumn();
$totalOrders = (int)$pdo->query("SELECT COUNT(*) FROM orders o LEFT JOIN reservations r ON r.id = o.reservation_id WHERE 1=1 {$ordShiftCond}")->fetchColumn();
$activeOrders = (int)$pdo->query("SELECT COUNT(*) FROM orders o LEFT JOIN reservations r ON r.id = o.reservation_id WHERE o.status <> 'Selesai' {$ordShiftCond}")->fetchColumn();
$totalRes = (int)$pdo->query("SELECT COUNT(*) FROM reservations r WHERE 1=1 {$resShiftCond}")->fetchColumn();
$pendingRes = (int)$pdo->query("SELECT COUNT(*) FROM reservations r WHERE r.status = 'Menunggu' {$resShiftCond}")->fetchColumn();
$selisihCount = (int)$pdo->query("SELECT COUNT(*) FROM shift_sessions WHERE status = 'Selisih'")->fetchColumn();
$activeEvents = (int)$pdo->query("SELECT COUNT(*) FROM cafe_events WHERE is_active = 1 AND event_date >= CURDATE()")->fetchColumn();
$activeVouchers = (int)$pdo->query("SELECT COUNT(*) FROM vouchers WHERE is_active = 1")->fetchColumn();

$myShift = get_active_shift($pdo, (int)$currentUser['id']);

$recentOrders = $pdo->query("
    SELECT o.*, r.reservation_code, r.reservation_time,
           COALESCE(t1.table_code, t2.table_code) AS table_code,
           COALESCE(t1.table_name, t2.table_name) AS table_name,
           u.name AS handler_name
    FROM orders o
    LEFT JOIN reservations r ON r.id = o.reservation_id
    LEFT JOIN cafe_tables t1 ON t1.id = o.table_id
    LEFT JOIN cafe_tables t2 ON t2.id = r.table_id
    LEFT JOIN users u ON u.id = o.handled_by
    WHERE 1=1 {$ordShiftCond}
    ORDER BY o.created_at DESC, o.id DESC
    LIMIT 8
")->fetchAll();

$recentRes = $pdo->query("
    SELECT r.*, t.table_name, t.area
    FROM reservations r
    LEFT JOIN cafe_tables t ON t.id = r.table_id
    WHERE 1=1 {$resShiftCond}
    ORDER BY r.created_at DESC, r.id DESC
    LIMIT 6
")->fetchAll();

$recentLogs = $isManager ? $pdo->query('SELECT * FROM activity_logs ORDER BY created_at DESC, id DESC LIMIT 6')->fetchAll() : [];
$activeShifts = $pdo->query("
    SELECT s.shift_type, s.clock_in, u.name, u.role
    FROM shift_sessions s
    JOIN users u ON u.id = s.user_id
    WHERE s.status = 'Aktif'
    ORDER BY s.clock_in DESC
")->fetchAll();

$dashEvents = $pdo->query('
    SELECT id, title, category, event_date, start_time, performer, location
    FROM cafe_events
    WHERE is_active = 1
    ORDER BY event_date ASC, start_time ASC
    LIMIT 4
')->fetchAll();

$dashVouchers = $pdo->query('
    SELECT id, code, title, discount_type, discount_value, min_order, valid_until
    FROM vouchers
    WHERE is_active = 1 AND (valid_until IS NULL OR valid_until >= CURDATE())
    ORDER BY id DESC
    LIMIT 5
')->fetchAll();

$pageTitle = 'Dashboard ' . role_label($role) . ' | Fimura Cafe';
$activeNav = 'dashboard';
require __DIR__ . '/../layout/header.php';
?>

<!-- BANNER PROMO & VOUCHER AKTIF LANGSUNG DI ATAS DASHBOARD -->
<?php if ($dashVouchers): ?>
  <div class="dash-promo-banner">
    <div style="min-width:0;">
      <div class="dash-promo-kicker">PROMO &amp; VOUCHER BERLAKU HARI INI</div>
      <div class="dash-promo-chips">
        <?php foreach ($dashVouchers as $v): ?>
          <span class="dash-promo-pill">
            <strong><?= e($v['code']) ?></strong>
            <span><?= $v['discount_type'] === 'percent' ? ('Diskon ' . (int)$v['discount_value'] . '%') : ('Potongan ' . rp($v['discount_value'])) ?></span>
          </span>
        <?php endforeach; ?>
      </div>
    </div>
    <?php if ($isManager): ?>
      <a href="<?= BASE_URL ?>/promo/index.php" class="btn btn-accent btn-sm" style="flex-shrink:0;">Kelola Promo</a>
    <?php endif; ?>
  </div>
<?php endif; ?>

<!-- BANNER RINGKAS SESUAI PERAN -->
<?php if ($role === 'kasir'): ?>
  <div class="panel" style="margin-bottom:18px; display:flex; flex-wrap:wrap; justify-content:space-between; align-items:center; gap:12px;">
    <div>
      <div style="font-size:12px; color:var(--ink-muted); text-transform:uppercase; letter-spacing:0.1em;">Kasir Bertugas</div>
      <h1 class="serif" style="font-size:24px; margin-top:2px;"><?= e($currentUser['name']) ?> (Shift <?= e($currentUser['shift_type']) ?>)</h1>
      <div style="font-size:13px; color:var(--ink-muted);">
        Jam jadwal: <strong><?= e($currentUser['shift_hours']) ?></strong> &bull;
        Status saat ini:
        <?php if ($myShift): ?>
          <span class="badge b-green">Shift Aktif sejak <?= date('H:i', strtotime($myShift['clock_in'])) ?></span>
        <?php else: ?>
          <span class="badge b-amber">Belum Mulai Shift</span>
        <?php endif; ?>
      </div>
    </div>
    <div style="display:flex; flex-wrap:wrap; gap:8px;">
      <a href="<?= BASE_URL ?>/log/saya.php" class="btn btn-sm">Riwayat Saya</a>
      <a href="<?= BASE_URL ?>/shift/index.php" class="btn <?= $myShift ? 'btn-accent' : 'btn-solid' ?> btn-sm">
        <?= $myShift ? 'Tutup Shift & Setor Kas' : 'Mulai Shift Sekarang' ?>
      </a>
    </div>
  </div>
<?php elseif ($isOwner && $selisihCount > 0): ?>
  <div class="panel" style="margin-bottom:18px; background:var(--red-bg); border-color:rgba(166,43,43,0.25); display:flex; flex-wrap:wrap; justify-content:space-between; align-items:center; gap:12px;">
    <div style="color:var(--red-ink); font-size:13.5px;">
      <strong>Peringatan Audit Pemilik:</strong> Terdapat <strong><?= $selisihCount ?></strong> catatan selisih kas pada penutupan shift. Periksa detail kasir dan jam kejadian di halaman Shift atau Log Audit.
    </div>
    <a href="<?= BASE_URL ?>/shift/index.php?filter=Selisih" class="btn btn-danger btn-sm">Periksa Selisih Shift</a>
  </div>
<?php endif; ?>

<div class="kpi-grid">
  <?php if ($isManager): ?>
    <div class="kpi-card">
      <div class="kpi-label">Pendapatan (Lunas)</div>
      <div class="kpi-val serif" style="color:var(--accent);"><?= rp($totalRevenue) ?></div>
      <div class="kpi-sub">Hari ini: <?= rp($todayRevenue) ?></div>
    </div>
  <?php else: ?>
    <div class="kpi-card">
      <div class="kpi-label">Shift Aktif Anda</div>
      <div class="kpi-val serif" style="color:var(--accent);">Shift <?= e($currentUser['shift_type']) ?></div>
      <div class="kpi-sub"><?= $myShift ? 'Aktif sejak ' . date('H:i', strtotime($myShift['clock_in'])) : 'Klik Mulai Shift sebelum transaksi' ?></div>
    </div>
  <?php endif; ?>

  <div class="kpi-card">
    <div class="kpi-label">Pesanan &amp; Pembayaran</div>
    <div class="kpi-val serif"><?= $totalOrders ?> Transaksi</div>
    <div class="kpi-sub"><?= $activeOrders ?> aktif &bull; <?= $pendingVerify ?> perlu verifikasi</div>
  </div>

  <div class="kpi-card">
    <div class="kpi-label">Reservasi Meja</div>
    <div class="kpi-val serif"><?= $totalRes ?> Reservasi</div>
    <div class="kpi-sub"><?= $pendingRes ?> menunggu persetujuan</div>
  </div>

  <?php if ($isOwner): ?>
    <div class="kpi-card">
      <div class="kpi-label">Audit Shift &amp; Selisih Kas</div>
      <div class="kpi-val serif" style="color:<?= $selisihCount > 0 ? 'var(--red-ink)' : 'var(--green-ink)' ?>;"><?= $selisihCount ?> Selisih</div>
      <div class="kpi-sub"><?= count($activeShifts) ?> staf sedang bertugas sekarang</div>
    </div>
  <?php elseif ($isAdmin): ?>
    <div class="kpi-card">
      <div class="kpi-label">Promo &amp; Event Aktif</div>
      <div class="kpi-val serif"><?= $activeVouchers ?> Promo</div>
      <div class="kpi-sub"><?= $activeEvents ?> jadwal event mendatang</div>
    </div>
  <?php else: ?>
    <div class="kpi-card">
      <div class="kpi-label">Promo Aktif Hari Ini</div>
      <div class="kpi-val serif"><?= $activeVouchers ?> Voucher</div>
      <div class="kpi-sub">Cek banner promo di atas untuk verifikasi</div>
    </div>
  <?php endif; ?>
</div>

<div class="grid-2" style="margin-bottom:20px;">
  <div class="panel">
    <div style="display:flex; justify-content:space-between; align-items:center; gap:8px;">
      <div style="display:flex; align-items:center; gap:8px; flex-wrap:wrap;">
        <h2 class="serif" style="font-size:22px;">Pesanan Terbaru</h2>
        <?php if ($lockedShift): ?>
          <span class="badge <?= badge_class($lockedShift) ?>">Shift <?= e($lockedShift) ?></span>
        <?php endif; ?>
      </div>
      <a href="<?= BASE_URL ?>/pesanan/index.php" class="btn btn-sm">Lihat Semua</a>
    </div>
    <?php if (!$recentOrders): ?>
      <p style="font-size:13px; color:var(--ink-muted); margin-top:12px;">Belum ada pesanan<?= $lockedShift ? ' pada Shift ' . e($lockedShift) : '' ?>.</p>
    <?php else: ?>
      <?php foreach ($recentOrders as $o):
        $oShift = shift_label_from_time(!empty($o['reservation_time']) ? $o['reservation_time'] : ($o['created_at'] ?? ''));
      ?>
        <div class="list-card">
          <div>
            <strong><?= e($o['order_code']) ?></strong>
            <span class="badge <?= badge_class($oShift) ?>">Shift <?= e($oShift) ?></span>
            <span class="badge <?= badge_class($o['status']) ?>"><?= e($o['status']) ?></span>
            <span class="badge <?= badge_class($o['payment_status']) ?>"><?= e($o['payment_status']) ?></span>
            <?php if (!empty($o['table_code'])): ?>
              <span class="badge b-muted"><?= e($o['table_name']) ?></span>
            <?php endif; ?>
            <?php if (!empty($o['reservation_code'])): ?>
              <span class="badge b-blue"><?= e($o['reservation_code']) ?></span>
            <?php endif; ?>
            <div style="font-size:12px; color:var(--ink-muted); margin-top:3px;">
              <?= e($o['customer_name']) ?> &bull; <?= e($o['order_type']) ?> &bull; <?= rp($o['total_amount']) ?>
              <?= !empty($o['handler_name']) ? ' &bull; Kasir: ' . e($o['handler_name']) : '' ?>
            </div>
          </div>
          <a href="<?= BASE_URL ?>/pesanan/detail.php?id=<?= (int)$o['id'] ?>" class="btn btn-sm">Detail</a>
        </div>
      <?php endforeach; ?>
    <?php endif; ?>
  </div>

  <div class="panel">
    <div style="display:flex; justify-content:space-between; align-items:center; gap:8px;">
      <div style="display:flex; align-items:center; gap:8px; flex-wrap:wrap;">
        <h2 class="serif" style="font-size:22px;">Reservasi Terbaru</h2>
        <?php if ($lockedShift): ?>
          <span class="badge <?= badge_class($lockedShift) ?>">Shift <?= e($lockedShift) ?></span>
        <?php endif; ?>
      </div>
      <a href="<?= BASE_URL ?>/reservasi/index.php" class="btn btn-sm">Kelola</a>
    </div>
    <?php if (!$recentRes): ?>
      <p style="font-size:13px; color:var(--ink-muted); margin-top:12px;">Belum ada reservasi<?= $lockedShift ? ' pada Shift ' . e($lockedShift) : '' ?>.</p>
    <?php else: ?>
      <?php foreach ($recentRes as $r):
        $rPay = $r['payment_status'] ?? 'Belum DP';
        $rShift = shift_label_from_time($r['reservation_time'] ?? '');
      ?>
        <div class="list-card">
          <div>
            <strong><?= e($r['reservation_code']) ?></strong>
            <span class="badge <?= badge_class($rShift) ?>">Shift <?= e($rShift) ?></span>
            <span class="badge <?= badge_class($r['status']) ?>"><?= e($r['status']) ?></span>
            <span class="badge <?= badge_class($rPay) ?>"><?= e($rPay) ?></span>
            <div style="font-size:12px; color:var(--ink-muted); margin-top:3px;">
              <?= e($r['customer_name']) ?> &bull; <?= e($r['reservation_date']) ?> <?= substr($r['reservation_time'], 0, 5) ?>
              <?= $r['table_name'] ? ' &bull; ' . e($r['table_name']) : '' ?>
              &bull; Biaya <?= rp($r['reservation_fee']) ?> (DP <?= rp($r['dp_amount']) ?>)
            </div>
          </div>
          <a href="<?= BASE_URL ?>/reservasi/index.php?q=<?= urlencode($r['reservation_code']) ?>" class="btn btn-sm">Proses</a>
        </div>
      <?php endforeach; ?>
    <?php endif; ?>
  </div>
</div>

<!-- RINGKASAN PROMO & JADWAL EVENT DI DASHBOARD -->
<div class="grid-2" style="margin-bottom:20px;">
  <div class="panel">
    <div style="display:flex; justify-content:space-between; align-items:center; gap:8px;">
      <h2 class="serif" style="font-size:22px;">Promo &amp; Voucher Aktif</h2>
      <?php if ($isManager): ?>
        <a href="<?= BASE_URL ?>/promo/index.php" class="btn btn-accent btn-sm">Kelola Promo</a>
      <?php endif; ?>
    </div>
    <?php if (!$dashVouchers): ?>
      <p style="font-size:13px; color:var(--ink-muted); margin-top:10px;">Belum ada promo atau voucher aktif.</p>
    <?php else: ?>
      <?php foreach ($dashVouchers as $v): ?>
        <div class="list-card">
          <div>
            <strong style="color:var(--accent); letter-spacing:0.05em;"><?= e($v['code']) ?></strong>
            <span class="badge b-amber"><?= $v['discount_type'] === 'percent' ? ((int)$v['discount_value'] . '%') : rp($v['discount_value']) ?></span>
            <div style="font-size:12.5px; font-weight:600; margin-top:3px;"><?= e($v['title']) ?></div>
            <div style="font-size:11.5px; color:var(--ink-muted);">
              Min. belanja <?= rp($v['min_order']) ?><?= $v['valid_until'] ? ' &bull; Berlaku s.d. ' . date('d/m/Y', strtotime($v['valid_until'])) : '' ?>
            </div>
          </div>
          <span class="badge b-green">Aktif</span>
        </div>
      <?php endforeach; ?>
    <?php endif; ?>
  </div>

  <div class="panel">
    <div style="display:flex; justify-content:space-between; align-items:center; gap:8px;">
      <h2 class="serif" style="font-size:22px;">Jadwal Event</h2>
      <?php if ($isManager): ?>
        <a href="<?= BASE_URL ?>/event/index.php" class="btn btn-sm">Kelola Event</a>
      <?php endif; ?>
    </div>
    <?php if (!$dashEvents): ?>
      <p style="font-size:13px; color:var(--ink-muted); margin-top:10px;">Belum ada jadwal event mendatang.</p>
    <?php else: ?>
      <?php foreach ($dashEvents as $ev): ?>
        <div class="list-card">
          <div>
            <span class="badge <?= badge_class($ev['category']) ?>"><?= e($ev['category']) ?></span>
            <strong style="margin-left:4px;"><?= e($ev['title']) ?></strong>
            <div style="font-size:12px; color:var(--ink-muted); margin-top:3px;">
              <?= date('d/m/Y', strtotime($ev['event_date'])) ?> &bull; <?= substr($ev['start_time'], 0, 5) ?> WITA
              <?= !empty($ev['performer']) ? ' &bull; ' . e($ev['performer']) : '' ?>
            </div>
          </div>
        </div>
      <?php endforeach; ?>
    <?php endif; ?>
  </div>
</div>

<?php if ($isManager): ?>
  <div class="panel">
    <div style="display:flex; flex-wrap:wrap; justify-content:space-between; align-items:center; gap:8px;">
      <div>
        <h2 class="serif" style="font-size:22px;">Log Aktivitas &amp; Pengawasan Staf Terbaru</h2>
        <p style="font-size:12.5px; color:var(--ink-muted);">Pantau aktivitas login, pergantian sandi, verifikasi kasir, hingga temuan selisih kas.</p>
      </div>
      <div style="display:flex; gap:8px;">
        <a href="<?= BASE_URL ?>/event/index.php" class="btn btn-sm">Jadwal Event</a>
        <a href="<?= BASE_URL ?>/promo/index.php" class="btn btn-sm">Promo &amp; Voucher</a>
        <a href="<?= BASE_URL ?>/log/index.php" class="btn btn-solid btn-sm">Buka Semua Log</a>
      </div>
    </div>
    <div class="data-table-wrap">
      <table class="data-table">
        <thead><tr><th>Waktu</th><th>Pengguna</th><th>Aksi</th><th>Detail</th><th>Tingkat</th></tr></thead>
        <tbody>
          <?php foreach ($recentLogs as $l): ?>
            <tr>
              <td style="white-space:nowrap; font-size:12px; color:var(--ink-muted);"><?= date('d/m H:i', strtotime($l['created_at'])) ?></td>
              <td><strong><?= e($l['user_name']) ?></strong> <span style="font-size:11.5px; color:var(--ink-muted);">(<?= e($l['shift_label']) ?>)</span></td>
              <td><span class="badge b-muted"><?= e($l['action_type']) ?></span></td>
              <td style="font-size:12.5px;"><?= e($l['description']) ?></td>
              <td><span class="badge <?= badge_class($l['severity']) ?>"><?= $l['severity'] === 'danger' ? 'Kesalahan' : ($l['severity'] === 'warning' ? 'Peringatan' : 'Normal') ?></span></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
<?php endif; ?>

<?php require __DIR__ . '/../layout/footer.php'; ?>