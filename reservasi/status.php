<?php
require_once __DIR__ . '/../config.php';
$currentUser = require_login();
$pdo = get_db();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = (int)($_POST['id'] ?? 0);
    $op = trim($_POST['op'] ?? '');
    $tableId = (int)($_POST['table_id'] ?? 0);

    $pdo->beginTransaction();
    try {
        $stmt = $pdo->prepare('SELECT * FROM reservations WHERE id = ? FOR UPDATE');
        $stmt->execute([$id]);
        $res = $stmt->fetch();

        if (!$res) {
            throw new RuntimeException('Data reservasi tidak ditemukan.');
        }

        if ($op === 'verify_dp') {
            $pdo->prepare("UPDATE reservations SET payment_status = 'DP Lunas' WHERE id = ?")->execute([$id]);
            log_activity($pdo, $currentUser, 'VERIFIKASI_DP_RESERVASI', "Memverifikasi DP 50% (" . rp($res['dp_amount']) . ") untuk {$res['reservation_code']} ({$res['customer_name']}).", $res['reservation_code'], 'info');
            set_flash("DP 50% untuk {$res['reservation_code']} (" . rp($res['dp_amount']) . ') telah diverifikasi Lunas.');
        } elseif ($op === 'settle_payment') {
            $pdo->prepare("UPDATE reservations SET payment_status = 'Lunas', settled_at = NOW() WHERE id = ?")->execute([$id]);
            log_activity($pdo, $currentUser, 'PELUNASAN_RESERVASI', "Menerima pelunasan sisa reservasi (" . rp($res['remaining_amount']) . ") sehingga {$res['reservation_code']} berstatus Lunas (Total " . rp($res['reservation_fee']) . ').', $res['reservation_code'], 'info');
            set_flash("Pelunasan {$res['reservation_code']} berhasil dicatat. Status pembayaran kini LUNAS.");
        } elseif ($op === 'approve') {
            $tStmt = $pdo->prepare('SELECT id, table_name, status FROM cafe_tables WHERE id = ? FOR UPDATE');
            $tStmt->execute([$tableId]);
            $tbl = $tStmt->fetch();
            if (!$tbl || $tbl['status'] !== 'Kosong') {
                throw new RuntimeException('Pilih meja yang berstatus Kosong.');
            }
            $newPayStatus = ($res['payment_status'] === 'Menunggu Verifikasi DP') ? 'DP Lunas' : $res['payment_status'];
            $pdo->prepare("UPDATE reservations SET status = 'Disetujui', table_id = ?, payment_status = ? WHERE id = ?")->execute([$tableId, $newPayStatus, $id]);
            $pdo->prepare("UPDATE cafe_tables SET status = 'Dipesan' WHERE id = ?")->execute([$tableId]);
            log_activity($pdo, $currentUser, 'SETUJUI_RESERVASI', "Menyetujui {$res['reservation_code']} ({$res['customer_name']}) pada {$tbl['table_name']} (Pembayaran: {$newPayStatus}).", $res['reservation_code'], 'info');
            set_flash("Reservasi {$res['reservation_code']} disetujui & meja terkunci.");
        } elseif ($op === 'reject') {
            $pdo->prepare("UPDATE reservations SET status = 'Ditolak', cancel_reason = 'Ditolak oleh staf' WHERE id = ?")->execute([$id]);
            log_activity($pdo, $currentUser, 'TOLAK_RESERVASI', "Menolak reservasi {$res['reservation_code']} ({$res['customer_name']}).", $res['reservation_code'], 'warning');
            set_flash("Reservasi {$res['reservation_code']} ditolak.");
        } elseif ($op === 'checkin') {
            $pdo->prepare("UPDATE reservations SET status = 'Check-in' WHERE id = ?")->execute([$id]);
            if ($res['table_id']) {
                $pdo->prepare("UPDATE cafe_tables SET status = 'Terisi' WHERE id = ?")->execute([$res['table_id']]);
            }
            log_activity($pdo, $currentUser, 'CHECKIN_RESERVASI', "Check-in pelanggan {$res['reservation_code']} ({$res['customer_name']}).", $res['reservation_code'], 'info');
            set_flash("Pelanggan {$res['reservation_code']} berhasil Check-in. Meja kini Terisi.");
        } elseif ($op === 'complete') {
            $pdo->prepare("UPDATE reservations SET status = 'Selesai' WHERE id = ?")->execute([$id]);
            if ($res['table_id']) {
                $pdo->prepare("UPDATE cafe_tables SET status = 'Kosong' WHERE id = ?")->execute([$res['table_id']]);
            }
            log_activity($pdo, $currentUser, 'SELESAI_RESERVASI', "Menyelesaikan reservasi {$res['reservation_code']}; meja kembali kosong.", $res['reservation_code'], 'info');
            set_flash("Reservasi {$res['reservation_code']} selesai. Meja kembali Kosong.");
        } elseif ($op === 'noshow') {
            $pdo->prepare("UPDATE reservations SET status = 'Batal (Tidak Hadir)', cancel_reason = 'Lewat batas waktu 15-30 menit' WHERE id = ?")->execute([$id]);
            if ($res['table_id']) {
                $pdo->prepare("UPDATE cafe_tables SET status = 'Kosong' WHERE id = ?")->execute([$res['table_id']]);
            }
            log_activity($pdo, $currentUser, 'TIDAK_HADIR_RESERVASI', "Menandai {$res['reservation_code']} sebagai Tidak Hadir; meja dikembalikan kosong.", $res['reservation_code'], 'warning');
            set_flash("Reservasi {$res['reservation_code']} ditandai Tidak Hadir. Meja kembali Kosong.");
        }
        $pdo->commit();
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        set_flash($e->getMessage(), 'error');
    }
}

header('Location: ' . BASE_URL . '/reservasi/index.php');
exit;
