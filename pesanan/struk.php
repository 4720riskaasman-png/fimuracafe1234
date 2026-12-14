<?php
// pesanan/struk.php - Cetak Bill / Struk Pembayaran (Kasir, Admin, Owner)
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
    die('Data pesanan tidak ditemukan.');
}

$iStmt = $pdo->prepare('SELECT * FROM order_items WHERE order_id = ?');
$iStmt->execute([$id]);
$items = $iStmt->fetchAll();
$subtotalAll = array_sum(array_column($items, 'subtotal'));
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Struk <?= e($order['order_code']) ?> - Fimura Cafe</title>
  <style>
    * { box-sizing: border-box; margin: 0; padding: 0; }
    body {
      font-family: "Courier New", Courier, monospace;
      background: #EFE9DF;
      color: #1F1814;
      padding: 28px 14px;
      display: flex;
      flex-direction: column;
      align-items: center;
      gap: 16px;
    }
    .receipt {
      width: 100%;
      max-width: 340px;
      background: #FFFFFF;
      padding: 22px 18px;
      border-radius: 6px;
      box-shadow: 0 12px 30px rgba(31, 24, 20, 0.12);
      font-size: 12.5px;
      line-height: 1.5;
    }
    .center { text-align: center; }
    .brand { font-size: 20px; font-weight: 700; letter-spacing: 0.08em; }
    .dash { border: none; border-top: 1px dashed #8B7D72; margin: 10px 0; }
    .row { display: flex; justify-content: space-between; gap: 8px; }
    .bold { font-weight: 700; }
    .item-name { font-weight: 700; margin-top: 6px; }
    .status-stamp {
      display: inline-block;
      margin-top: 8px;
      padding: 3px 10px;
      border: 1.5px solid #1F1814;
      font-weight: 700;
      letter-spacing: 0.1em;
      font-size: 11px;
    }
    .actions { display: flex; gap: 10px; font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", sans-serif; }
    .btn {
      padding: 9px 18px; border-radius: 999px; border: 1px solid #1F1814;
      background: #1F1814; color: #FAF6F0; font-size: 12px; font-weight: 600;
      text-decoration: none; cursor: pointer;
    }
    .btn.outline { background: transparent; color: #1F1814; }
    @media print {
      body { background: #FFFFFF; padding: 0; }
      .receipt { box-shadow: none; max-width: 80mm; padding: 8px; }
      .actions { display: none; }
    }
  </style>
</head>
<body>
  <div class="receipt">
    <div class="center">
      <div class="brand">FIMURA CAFE</div>
      <div>Specialty Coffee &amp; Kitchen</div>
      <div>Buka Setiap Hari 08.00 - 22.00</div>
    </div>

    <hr class="dash" />

    <div class="row"><span>No. Bill</span><span class="bold"><?= e($order['order_code']) ?></span></div>
    <div class="row"><span>Tanggal</span><span><?= date('d/m/Y H:i', strtotime($order['created_at'])) ?></span></div>
    <div class="row"><span>Kasir</span><span><?= e($order['handler_name'] ?: $currentUser['name']) ?></span></div>
    <div class="row"><span>Pelanggan</span><span><?= e($order['customer_name']) ?></span></div>
    <div class="row"><span>Layanan</span><span><?= e($order['order_type']) ?></span></div>
    <?php if (!empty($order['table_name'])): ?>
      <div class="row"><span>No. Meja</span><span class="bold"><?= e($order['table_name']) ?> (<?= e($order['table_code']) ?>)</span></div>
    <?php endif; ?>
    <?php if (!empty($order['reservation_code'])): ?>
      <div class="row"><span>Reservasi</span><span><?= e($order['reservation_code']) ?></span></div>
    <?php endif; ?>

    <hr class="dash" />

    <?php foreach ($items as $it): ?>
      <div class="item-name"><?= e($it['menu_name']) ?></div>
      <div class="row">
        <span><?= (int)$it['quantity'] ?> x <?= number_format((int)$it['unit_price'], 0, ',', '.') ?></span>
        <span><?= number_format((int)$it['subtotal'], 0, ',', '.') ?></span>
      </div>
    <?php endforeach; ?>

    <hr class="dash" />

    <?php if (!empty($order['voucher_code']) && (int)$order['discount_amount'] > 0): ?>
      <div class="row"><span>Subtotal</span><span><?= rp($subtotalAll) ?></span></div>
      <div class="row"><span>Voucher (<?= e($order['voucher_code']) ?>)</span><span>-<?= rp($order['discount_amount']) ?></span></div>
    <?php endif; ?>
    <div class="row bold" style="font-size:15px;">
      <span>TOTAL</span>
      <span><?= rp($order['total_amount']) ?></span>
    </div>
    <div class="row" style="margin-top:4px;">
      <span>Pembayaran</span>
      <span><?= e($order['payment_method']) ?></span>
    </div>
    <div class="row">
      <span>Status Bayar</span>
      <span class="bold"><?= strtoupper(e($order['payment_status'])) ?></span>
    </div>

    <?php if (!empty($order['note'])): ?>
      <hr class="dash" />
      <div>Catatan: <?= e($order['note']) ?></div>
    <?php endif; ?>

    <hr class="dash" />
    <div class="center">
      <div class="status-stamp"><?= strtoupper(e($order['payment_status'])) ?></div>
      <div style="margin-top:10px;">Terima kasih telah berkunjung</div>
      <div>Selamat menikmati sajian Anda!</div>
    </div>
  </div>

  <div class="actions">
    <button onclick="window.print()" class="btn">Cetak Bill / Simpan PDF</button>
    <a href="<?= BASE_URL ?>/pesanan/index.php" class="btn outline">Kembali</a>
  </div>
</body>
</html>
