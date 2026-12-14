<?php
require_once __DIR__ . '/../config.php';
$currentUser = require_login();
$pdo = get_db();

$id = (int)($_GET['id'] ?? 0);
$stmt = $pdo->prepare('
    SELECT o.*, r.reservation_code,
           COALESCE(t1.table_code, t2.table_code) AS table_code,
           COALESCE(t1.table_name, t2.table_name) AS table_name,
           COALESCE(t1.area, t2.area) AS table_area,
           u.name AS handler_name
    FROM orders o
    LEFT JOIN reservations r ON r.id = o.reservation_id
    LEFT JOIN cafe_tables t1 ON t1.id = o.table_id
    LEFT JOIN cafe_tables t2 ON t2.id = r.table_id
    LEFT JOIN users u ON u.id = o.handled_by
    WHERE o.id = ?
');
$stmt->execute([$id]);
$order = $stmt->fetch();

if (!$order) {
    set_flash('Pesanan tidak ditemukan.', 'error');
    header('Location: ' . BASE_URL . '/pesanan/index.php');
    exit;
}

$iStmt = $pdo->prepare('SELECT * FROM order_items WHERE order_id = ?');
$iStmt->execute([$id]);
$orderItems = $iStmt->fetchAll();

$pageTitle = 'Detail Pesanan ' . $order['order_code'];
$activeNav = 'pesanan';
require __DIR__ . '/../layout/header.php';
?>

<div class="panel" style="max-width:740px;">
  <div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:10px;">
    <div>
      <h1 class="serif" style="font-size:26px;">Pesanan <?= e($order['order_code']) ?></h1>
      <p style="font-size:13px; color:var(--ink-muted);">
        <?= e($order['customer_name']) ?> (<?= e($order['customer_phone']) ?>) &bull; <?= e($order['order_type']) ?>
        <?= !empty($order['table_name']) ? ' &bull; <strong>' . e($order['table_name']) . ' (' . e($order['table_code']) . ' - ' . e($order['table_area']) . ')</strong>' : '' ?>
        <?= $order['reservation_code'] ? ' &bull; Terkait ' . e($order['reservation_code']) : '' ?>
        &bull; Metode Bayar: <strong><?= e($order['payment_method']) ?></strong>
        <?= !empty($order['handler_name']) ? ' &bull; Diproses: <strong>' . e($order['handler_name']) . '</strong>' : '' ?>
      </p>
    </div>
    <div style="display:flex; gap:6px; align-items:center;">
      <span class="badge <?= badge_class($order['status']) ?>"><?= e($order['status']) ?></span>
      <span class="badge <?= badge_class($order['payment_status']) ?>"><?= e($order['payment_status']) ?></span>
    </div>
  </div>

  <?php if (!empty($order['payment_proof'])): ?>
    <div style="margin-top:14px; padding:12px; border-radius:12px; background:var(--surface-alt); border:1px solid var(--line);">
      <div style="font-size:12px; font-weight:700; margin-bottom:8px;">Bukti Pembayaran Pelanggan:</div>
      <a href="<?= BASE_URL ?>/uploads/<?= e($order['payment_proof']) ?>" target="_blank">
        <img src="<?= BASE_URL ?>/uploads/<?= e($order['payment_proof']) ?>" alt="Bukti Bayar" style="max-width:260px; border-radius:10px; border:1px solid var(--line);" />
      </a>
    </div>
  <?php endif; ?>

  <div class="data-table-wrap">
    <table class="data-table">
      <thead><tr><th>Menu</th><th>Harga</th><th>Qty</th><th>Subtotal</th></tr></thead>
      <tbody>
        <?php if (!$orderItems): ?>
          <tr><td colspan="4" style="text-align:center; color:var(--ink-muted);">Belum ada item menu pada pesanan ini.</td></tr>
        <?php else: ?>
          <?php foreach ($orderItems as $it): ?>
            <tr>
              <td><strong><?= e($it['menu_name'] ?? '-') ?></strong></td>
              <td><?= rp($it['unit_price'] ?? 0) ?></td>
              <td><?= (int)($it['quantity'] ?? 0) ?></td>
              <td><strong><?= rp($it['subtotal'] ?? 0) ?></strong></td>
            </tr>
          <?php endforeach; ?>
        <?php endif; ?>
      </tbody>
    </table>
  </div>

  <?php if (!empty($order['voucher_code']) && (int)$order['discount_amount'] > 0): ?>
    <div style="display:flex; justify-content:space-between; font-size:13px; color:var(--green-ink); margin-top:10px;">
      <span>Potongan Voucher (<strong><?= e($order['voucher_code']) ?></strong>)</span>
      <strong>-<?= rp($order['discount_amount']) ?></strong>
    </div>
  <?php endif; ?>

  <div style="display:flex; justify-content:space-between; align-items:center; margin-top:14px; padding-top:14px; border-top:1px solid var(--line);">
    <div style="font-size:13px; color:var(--ink-muted);">Catatan: <?= e($order['note'] ?: '-') ?></div>
    <div style="font-size:18px; font-weight:700; color:var(--accent);">Total: <?= rp($order['total_amount']) ?></div>
  </div>

  <div style="margin-top:18px; display:flex; gap:10px; flex-wrap:wrap;">
    <a href="<?= BASE_URL ?>/pesanan/struk.php?id=<?= (int)$order['id'] ?>" target="_blank" class="btn btn-accent btn-sm">Cetak Bill / Struk</a>
    <a href="<?= BASE_URL ?>/pesanan/index.php" class="btn btn-sm">&larr; Kembali ke Pesanan</a>
  </div>
</div>

<?php require __DIR__ . '/../layout/footer.php'; ?>