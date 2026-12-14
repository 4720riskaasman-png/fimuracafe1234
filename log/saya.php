<?php
// log/saya.php - Riwayat Aktivitas Pribadi Khusus Kasir (Read-Only, Maks 15 Catatan, Tanpa Detail Audit Pemilik)
require_once __DIR__ . '/../config.php';
$currentUser = require_login();
$pdo = get_db();

$uid = (int)$currentUser['id'];

// Hanya menampilkan 15 aktivitas milik akun ini sendiri, TANPA temuan kesalahan/selisih audit pemilik
$stmt = $pdo->prepare("
    SELECT created_at, action_type, target_code, description
    FROM activity_logs
    WHERE user_id = ?
      AND action_type NOT IN ('TEMUAN_KESALAHAN', 'SELISIH_KAS_SHIFT')
    ORDER BY created_at DESC, id DESC
    LIMIT 15
");
$stmt->execute([$uid]);
$myLogs = $stmt->fetchAll();

// Ringkasan serah terima shift: 6 pesanan terakhir hari ini (tanpa nominal audit kas)
$handoverOrders = $pdo->query("
    SELECT o.order_code, o.customer_name, o.order_type, o.status, o.payment_status, o.updated_at, u.name AS handler_name
    FROM orders o
    LEFT JOIN users u ON u.id = o.handled_by
    WHERE DATE(o.created_at) = CURDATE()
    ORDER BY o.updated_at DESC, o.id DESC
    LIMIT 6
")->fetchAll();

$pageTitle = 'Riwayat Kerja Saya | Fimura Cafe';
$activeNav = 'riwayat_saya';
require __DIR__ . '/../layout/header.php';
?>

<div class="panel" style="margin-bottom:20px;">
  <h1 class="serif" style="font-size:25px;">Riwayat Kerja Saya (15 Catatan Terakhir)</h1>
  <p style="font-size:13px; color:var(--ink-muted); margin-top:4px;">
    Menampilkan aktivitas akun <strong><?= e($currentUser['name']) ?></strong> saja (hanya baca, tidak dapat diubah atau dihapus). Gunakan halaman ini untuk mengecek proses pesanan Anda dan memastikan tidak ada akses login asing pada akun Anda.
  </p>

  <div class="data-table-wrap">
    <table class="data-table">
      <thead>
        <tr>
          <th>Waktu</th>
          <th>Aktivitas</th>
          <th>Kode Terkait</th>
          <th>Keterangan</th>
        </tr>
      </thead>
      <tbody>
        <?php if (!$myLogs): ?>
          <tr><td colspan="4" style="color:var(--ink-muted);">Belum ada riwayat aktivitas pada akun Anda.</td></tr>
        <?php else: ?>
          <?php foreach ($myLogs as $l): ?>
            <tr>
              <td style="white-space:nowrap; font-size:12px; color:var(--ink-muted);"><?= date('d/m/Y H:i', strtotime($l['created_at'])) ?></td>
              <td><span class="badge b-muted"><?= e($l['action_type']) ?></span></td>
              <td><strong><?= e($l['target_code'] ?: '-') ?></strong></td>
              <td style="font-size:12.5px;"><?= e($l['description']) ?></td>
            </tr>
          <?php endforeach; ?>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>

<div class="panel">
  <h2 class="serif" style="font-size:22px;">Ringkasan Serah Terima Shift Hari Ini</h2>
  <p style="font-size:13px; color:var(--ink-muted); margin-top:4px;">
    Pesanan terbaru hari ini untuk memudahkan koordinasi pergantian Shift Pagi ke Shift Malam.
  </p>
  <div class="data-table-wrap">
    <table class="data-table">
      <thead>
        <tr>
          <th>Kode</th>
          <th>Pelanggan</th>
          <th>Status Pesanan</th>
          <th>Pembayaran</th>
          <th>Terakhir Diproses</th>
        </tr>
      </thead>
      <tbody>
        <?php if (!$handoverOrders): ?>
          <tr><td colspan="5" style="color:var(--ink-muted);">Belum ada pesanan tercatat hari ini.</td></tr>
        <?php else: ?>
          <?php foreach ($handoverOrders as $ho): ?>
            <tr>
              <td><strong><?= e($ho['order_code']) ?></strong></td>
              <td><?= e($ho['customer_name']) ?> <span style="font-size:11.5px; color:var(--ink-muted);">(<?= e($ho['order_type']) ?>)</span></td>
              <td><span class="badge <?= badge_class($ho['status']) ?>"><?= e($ho['status']) ?></span></td>
              <td><span class="badge <?= badge_class($ho['payment_status']) ?>"><?= e($ho['payment_status']) ?></span></td>
              <td style="font-size:12px; color:var(--ink-muted);">
                <?= e($ho['handler_name'] ?: 'Belum diproses') ?> &bull; <?= date('H:i', strtotime($ho['updated_at'])) ?>
              </td>
            </tr>
          <?php endforeach; ?>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>

<?php require __DIR__ . '/../layout/footer.php'; ?>
