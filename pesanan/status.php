<?php
require_once __DIR__ . '/../config.php';
$currentUser = require_login();
$pdo = get_db();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = (int)($_POST['id'] ?? 0);
    $status = trim($_POST['status'] ?? '');
    $paymentStatus = trim($_POST['payment_status'] ?? '');

    $allowedStatus = ['Diterima', 'Diproses', 'Siap', 'Selesai'];
    $allowedPay = ['Belum Bayar', 'Menunggu Verifikasi', 'Lunas'];

    if ($id > 0 && in_array($status, $allowedStatus, true)) {
        $oldStmt = $pdo->prepare('SELECT order_code, status, payment_status, total_amount, table_id FROM orders WHERE id = ?');
        $oldStmt->execute([$id]);
        $old = $oldStmt->fetch();

        if ($old) {
            $activeShift = get_active_shift($pdo, (int)$currentUser['id']);
            $shiftId = $activeShift ? (int)$activeShift['id'] : null;

            $newPay = in_array($paymentStatus, $allowedPay, true) ? $paymentStatus : $old['payment_status'];

            $pdo->prepare('UPDATE orders SET status = ?, payment_status = ?, handled_by = ?, shift_session_id = COALESCE(shift_session_id, ?) WHERE id = ?')
                ->execute([$status, $newPay, (int)$currentUser['id'], $shiftId, $id]);

            // Jika Dine-in selesai, kembalikan status meja ke Kosong jika tidak ada pesanan aktif lain di meja tsb
            if ($status === 'Selesai' && !empty($old['table_id'])) {
                $chk = $pdo->prepare("SELECT COUNT(*) FROM orders WHERE table_id = ? AND status <> 'Selesai' AND id <> ?");
                $chk->execute([(int)$old['table_id'], $id]);
                if ((int)$chk->fetchColumn() === 0) {
                    $pdo->prepare("UPDATE cafe_tables SET status = 'Kosong' WHERE id = ? AND status = 'Terisi'")->execute([(int)$old['table_id']]);
                }
            }

            // Deteksi bila status Lunas dibatalkan kembali ke Belum Bayar (catat sebagai peringatan audit!)
            $severity = 'info';
            $actionType = 'UBAH_PESANAN';
            if ($old['payment_status'] === 'Lunas' && $newPay !== 'Lunas') {
                $severity = 'warning';
                $actionType = 'KOREKSI_PEMBAYARAN';
                create_notification(
                    $pdo,
                    'owner,admin',
                    'Perubahan Status Pembayaran Lunas',
                    "{$currentUser['name']} mengubah {$old['order_code']} dari Lunas menjadi {$newPay}.",
                    '/log/index.php?severity=masalah',
                    'alert'
                );
            } elseif ($old['payment_status'] !== 'Lunas' && $newPay === 'Lunas') {
                $actionType = 'VERIFIKASI_BAYAR';
            }

            log_activity(
                $pdo,
                $currentUser,
                $actionType,
                "Memperbarui {$old['order_code']}: Status {$old['status']} → {$status}, Pembayaran {$old['payment_status']} → {$newPay} (Total " . rp($old['total_amount']) . ').',
                $old['order_code'],
                $severity
            );

            set_flash("Pesanan {$old['order_code']} diperbarui (Status: {$status}, Pembayaran: {$newPay}).");
        }
    }
}
header('Location: ' . BASE_URL . '/pesanan/index.php');
exit;
