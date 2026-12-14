<?php
require_once __DIR__ . '/../config.php';

$pdo = get_db(true);
$action = $_GET['action'] ?? '';
$method = $_SERVER['REQUEST_METHOD'];

try {
    if ($action === 'init' && $method === 'GET') {
        $categories = $pdo->query('SELECT id, name, slug, video_key FROM categories ORDER BY id ASC')->fetchAll();
        $menus = $pdo->query('
            SELECT m.id, m.category_id, c.name AS category_name, c.video_key, m.name, m.description, m.price, m.image, m.is_available
            FROM menus m
            JOIN categories c ON c.id = m.category_id
            ORDER BY m.category_id ASC, m.id ASC
        ')->fetchAll();
        $tables = $pdo->query('SELECT id, table_code, table_name, area, capacity, status FROM cafe_tables ORDER BY table_code ASC')->fetchAll();

        $activeReservations = $pdo->query("
            SELECT r.id, r.reservation_code, r.customer_name, r.status,
                   COALESCE(CONCAT(t.table_name, ' (', t.area, ')'), 'Belum ditentukan') AS table_label
            FROM reservations r
            LEFT JOIN cafe_tables t ON t.id = r.table_id
            WHERE r.status IN ('Disetujui', 'Check-in')
            ORDER BY r.id DESC
            LIMIT 15
        ")->fetchAll();

        $recentOrders = $pdo->query('SELECT order_code, status FROM orders ORDER BY created_at DESC, id DESC LIMIT 6')->fetchAll();
        $recentReservations = $pdo->query('SELECT reservation_code, status FROM reservations ORDER BY created_at DESC, id DESC LIMIT 6')->fetchAll();

        $events = $pdo->query('
            SELECT id, title, category, event_date, start_time, end_time, performer, location, description, image
            FROM cafe_events
            WHERE is_active = 1
            ORDER BY event_date ASC, start_time ASC
            LIMIT 12
        ')->fetchAll();

        $vouchers = $pdo->query('
            SELECT id, code, title, description, discount_type, discount_value, min_order, valid_until
            FROM vouchers
            WHERE is_active = 1 AND (valid_until IS NULL OR valid_until >= CURDATE())
            ORDER BY id DESC
        ')->fetchAll();

        $gallery = $pdo->query('
            SELECT id, title, caption, image
            FROM gallery_photos
            WHERE is_active = 1
            ORDER BY sort_order ASC, id DESC
            LIMIT 12
        ')->fetchAll();

        $reviews = $pdo->query('
            SELECT id, reviewer_name, rating, comment, avatar, created_at
            FROM cafe_reviews
            ORDER BY id DESC
            LIMIT 20
        ')->fetchAll();

        $avgRating = 0;
        if (count($reviews) > 0) {
            $avgRating = round(array_sum(array_column($reviews, 'rating')) / count($reviews), 1);
        }

        json_response([
            'ok' => true,
            'categories' => $categories,
            'menus' => $menus,
            'tables' => $tables,
            'active_reservations' => $activeReservations,
            'recent_orders' => $recentOrders,
            'recent_reservations' => $recentReservations,
            'events' => $events,
            'vouchers' => $vouchers,
            'gallery' => $gallery,
            'reviews' => $reviews,
            'avg_rating' => $avgRating,
        ]);
    }

    if ($action === 'create_order' && $method === 'POST') {
        $isMultipart = !empty($_POST) || !empty($_FILES);
        $body = $isMultipart ? $_POST : read_json_body();
        $customerName = trim($body['customer_name'] ?? '');
        $customerPhone = trim($body['customer_phone'] ?? '');
        $orderType = trim($body['order_type'] ?? 'Dine-in');
        $resCode = strtoupper(trim($body['reservation_code'] ?? ''));
        $tableIdInput = (int)($body['table_id'] ?? 0);
        $voucherCodeInput = strtoupper(trim($body['voucher_code'] ?? ''));
        $paymentMethod = trim($body['payment_method'] ?? 'Tunai');
        $note = trim($body['note'] ?? '');
        $itemsRaw = $body['items'] ?? [];
        $items = is_string($itemsRaw) ? (json_decode($itemsRaw, true) ?: []) : $itemsRaw;

        if ($customerName === '' || $customerPhone === '') {
            json_response(['ok' => false, 'message' => 'Nama pelanggan dan nomor WhatsApp wajib diisi.'], 422);
        }
        if (!is_array($items) || count($items) === 0) {
            json_response(['ok' => false, 'message' => 'Keranjang pesanan masih kosong.'], 422);
        }

        $allowedTypes = ['Dine-in', 'Takeaway', 'Pre-Order Reservasi'];
        if (!in_array($orderType, $allowedTypes, true)) {
            $orderType = 'Dine-in';
        }
        $allowedPayments = ['Tunai', 'Transfer', 'QRIS'];
        if (!in_array($paymentMethod, $allowedPayments, true)) {
            $paymentMethod = 'Tunai';
        }

        $tableId = null;
        $tableLabelForNotif = '';
        if ($orderType === 'Dine-in') {
            if ($tableIdInput <= 0) {
                json_response(['ok' => false, 'message' => 'Silakan pilih nomor meja terlebih dahulu untuk pesanan Makan di Tempat (Dine-in).'], 422);
            }
            $tChk = $pdo->prepare('SELECT id, table_code, table_name, status FROM cafe_tables WHERE id = ?');
            $tChk->execute([$tableIdInput]);
            $tblRow = $tChk->fetch();
            if (!$tblRow) {
                json_response(['ok' => false, 'message' => 'Nomor meja yang dipilih tidak ditemukan.'], 422);
            }
            $tableId = (int)$tblRow['id'];
            $tableLabelForNotif = ' (' . $tblRow['table_name'] . ')';
        }

        $paymentProof = null;
        if ($paymentMethod !== 'Tunai' && !empty($_FILES['payment_proof']) && $_FILES['payment_proof']['error'] !== UPLOAD_ERR_NO_FILE) {
            $paymentProof = upload_image_file($_FILES['payment_proof'], 'bukti');
        }
        $paymentStatus = $paymentProof ? 'Menunggu Verifikasi' : 'Belum Bayar';

        $reservationId = null;
        if ($resCode !== '') {
            $rStmt = $pdo->prepare('SELECT id, table_id, status FROM reservations WHERE reservation_code = ?');
            $rStmt->execute([$resCode]);
            $resRow = $rStmt->fetch();
            if (!$resRow) {
                json_response(['ok' => false, 'message' => "Kode reservasi {$resCode} tidak ditemukan."], 404);
            }
            if (!in_array($resRow['status'], ['Disetujui', 'Check-in'], true)) {
                json_response(['ok' => false, 'message' => "Reservasi {$resCode} belum berstatus Disetujui/Check-in."], 422);
            }
            $reservationId = (int)$resRow['id'];
            if (!empty($resRow['table_id'])) {
                $tableId = (int)$resRow['table_id'];
            }
            $orderType = 'Pre-Order Reservasi';
        }

        $pdo->beginTransaction();

        $validatedItems = [];
        $subtotalAmount = 0;
        $menuStmt = $pdo->prepare('SELECT id, name, price, is_available FROM menus WHERE id = ?');

        foreach ($items as $it) {
            $menuId = (int)($it['menu_id'] ?? 0);
            $qty = max(1, min(50, (int)($it['qty'] ?? 1)));
            $menuStmt->execute([$menuId]);
            $m = $menuStmt->fetch();
            if (!$m || !(int)$m['is_available']) {
                $pdo->rollBack();
                json_response(['ok' => false, 'message' => 'Salah satu menu sudah tidak tersedia. Silakan muat ulang halaman.'], 422);
            }
            $sub = ((int)$m['price']) * $qty;
            $subtotalAmount += $sub;
            $validatedItems[] = [
                'menu_id' => (int)$m['id'],
                'menu_name' => $m['name'],
                'unit_price' => (int)$m['price'],
                'quantity' => $qty,
                'subtotal' => $sub,
            ];
        }

        $appliedVoucher = null;
        $discountAmount = 0;
        if ($voucherCodeInput !== '') {
            $vStmt = $pdo->prepare('SELECT * FROM vouchers WHERE code = ? AND is_active = 1 AND (valid_until IS NULL OR valid_until >= CURDATE())');
            $vStmt->execute([$voucherCodeInput]);
            $v = $vStmt->fetch();
            if (!$v) {
                $pdo->rollBack();
                json_response(['ok' => false, 'message' => "Kode voucher {$voucherCodeInput} tidak valid atau sudah berakhir."], 422);
            }
            if ($subtotalAmount < (int)$v['min_order']) {
                $pdo->rollBack();
                json_response(['ok' => false, 'message' => "Voucher {$voucherCodeInput} membutuhkan minimal belanja " . rp($v['min_order']) . '.'], 422);
            }
            $appliedVoucher = $v['code'];
            if ($v['discount_type'] === 'percent') {
                $discountAmount = (int)round($subtotalAmount * ((int)$v['discount_value'] / 100));
            } else {
                $discountAmount = (int)$v['discount_value'];
            }
            $discountAmount = min($subtotalAmount, max(0, $discountAmount));
        }

        $totalAmount = max(0, $subtotalAmount - $discountAmount);
        $orderCode = generate_next_code($pdo, 'orders', 'order_code', 'ORD', 3);

        $insOrder = $pdo->prepare('
            INSERT INTO orders (order_code, customer_name, customer_phone, order_type, reservation_id, table_id, total_amount, voucher_code, discount_amount, payment_method, payment_status, payment_proof, status, note)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
        ');
        $insOrder->execute([
            $orderCode,
            $customerName,
            $customerPhone,
            $orderType,
            $reservationId,
            $tableId,
            $totalAmount,
            $appliedVoucher,
            $discountAmount,
            $paymentMethod,
            $paymentStatus,
            $paymentProof,
            'Diterima',
            $note,
        ]);
        $orderId = (int)$pdo->lastInsertId();

        $insItem = $pdo->prepare('
            INSERT INTO order_items (order_id, menu_id, menu_name, unit_price, quantity, subtotal)
            VALUES (?, ?, ?, ?, ?, ?)
        ');
        foreach ($validatedItems as $vi) {
            $insItem->execute([
                $orderId,
                $vi['menu_id'],
                $vi['menu_name'],
                $vi['unit_price'],
                $vi['quantity'],
                $vi['subtotal'],
            ]);
        }

        if ($orderType === 'Dine-in' && $tableId !== null) {
            $pdo->prepare("UPDATE cafe_tables SET status = 'Terisi' WHERE id = ? AND status = 'Kosong'")->execute([$tableId]);
        }

        $pdo->commit();

        $notifTitle = $paymentProof ? "Pesanan Baru + Bukti Bayar ({$orderCode})" : "Pesanan Baru Masuk ({$orderCode})";
        $notifMsg = "{$customerName} ({$orderType}{$tableLabelForNotif}), Total " . rp($totalAmount) . " ({$paymentMethod}).";
        create_notification($pdo, 'owner,admin,kasir', $notifTitle, $notifMsg, '/pesanan/detail.php?id=' . $orderId, 'order');

        json_response([
            'ok' => true,
            'message' => "Pesanan {$orderCode} berhasil dibuat!",
            'order_code' => $orderCode,
            'total_amount' => $totalAmount,
            'discount_amount' => $discountAmount,
        ], 201);
    }

    if ($action === 'create_reservation' && $method === 'POST') {
        $isMultipart = !empty($_POST) || !empty($_FILES);
        $body = $isMultipart ? $_POST : read_json_body();
        $customerName = trim($body['customer_name'] ?? '');
        $customerPhone = trim($body['customer_phone'] ?? '');
        $resDate = trim($body['reservation_date'] ?? '');
        $resTime = trim($body['reservation_time'] ?? '');
        $guestCount = (int)($body['guest_count'] ?? 0);
        $dpMethod = trim($body['dp_payment_method'] ?? 'QRIS');
        $note = trim($body['note'] ?? '');

        if ($customerName === '' || $customerPhone === '' || $resDate === '' || $resTime === '' || $guestCount < 1) {
            json_response(['ok' => false, 'message' => 'Lengkapi nama, WhatsApp, tanggal, jam, dan jumlah orang.'], 422);
        }
        if (!in_array($dpMethod, ['QRIS', 'Transfer', 'Tunai'], true)) {
            $dpMethod = 'QRIS';
        }

        $fee = calc_reservation_fee($guestCount);
        $dpProof = null;
        if (!empty($_FILES['dp_proof']) && $_FILES['dp_proof']['error'] !== UPLOAD_ERR_NO_FILE) {
            $dpProof = upload_image_file($_FILES['dp_proof'], 'dp');
        }
        $payStatus = $dpProof ? 'Menunggu Verifikasi DP' : 'Belum DP';

        $code = generate_next_code($pdo, 'reservations', 'reservation_code', 'RSV', 3);
        $stmt = $pdo->prepare('
            INSERT INTO reservations (reservation_code, customer_name, customer_phone, reservation_date, reservation_time, guest_count, reservation_fee, dp_amount, remaining_amount, dp_payment_method, dp_proof, payment_status, status, note)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
        ');
        $stmt->execute([
            $code,
            $customerName,
            $customerPhone,
            $resDate,
            $resTime,
            $guestCount,
            $fee['total'],
            $fee['dp'],
            $fee['remaining'],
            $dpMethod,
            $dpProof,
            $payStatus,
            'Menunggu',
            $note,
        ]);

        create_notification(
            $pdo,
            'owner,admin,kasir',
            "Reservasi Baru ({$code}) - DP " . rp($fee['dp']),
            "{$customerName} ({$guestCount} org) tgl {$resDate} " . substr($resTime, 0, 5) . ". Status DP: {$payStatus}.",
            '/reservasi/index.php?q=' . urlencode($code),
            'reservation'
        );

        json_response([
            'ok' => true,
            'message' => "Reservasi {$code} terkirim! Biaya meja " . rp($fee['total']) . ', DP 50% ' . rp($fee['dp']) . ', sisa ' . rp($fee['remaining']) . ' saat kedatangan.',
            'reservation_code' => $code,
            'reservation_fee' => $fee['total'],
            'dp_amount' => $fee['dp'],
            'remaining_amount' => $fee['remaining'],
        ], 201);
    }

    if ($action === 'create_review' && $method === 'POST') {
        $isMultipart = !empty($_POST) || !empty($_FILES);
        $body = $isMultipart ? $_POST : read_json_body();
        $name = trim($body['reviewer_name'] ?? '');
        $rating = max(1, min(5, (int)($body['rating'] ?? 5)));
        $comment = trim($body['comment'] ?? '');

        if ($name === '' || $comment === '') {
            json_response(['ok' => false, 'message' => 'Nama dan komentar ulasan wajib diisi.'], 422);
        }

        $avatar = null;
        if (!empty($_FILES['avatar']) && $_FILES['avatar']['error'] !== UPLOAD_ERR_NO_FILE) {
            $avatar = upload_image_file($_FILES['avatar'], 'rev');
        }

        $pdo->prepare('INSERT INTO cafe_reviews (reviewer_name, rating, comment, avatar) VALUES (?, ?, ?, ?)')
            ->execute([$name, $rating, $comment, $avatar]);

        create_notification(
            $pdo,
            'owner,admin',
            "Ulasan Baru ({$rating} Bintang)",
            "{$name}: " . mb_substr($comment, 0, 90),
            '/dashboard/index.php',
            'info'
        );

        json_response([
            'ok' => true,
            'message' => 'Terima kasih! Rating dan komentar Anda sudah tampil di halaman utama.',
        ], 201);
    }

    if ($action === 'track_order' && $method === 'GET') {
        $code = strtoupper(trim($_GET['code'] ?? ''));
        if ($code === '') {
            json_response(['ok' => false, 'message' => 'Masukkan kode pesanan.'], 422);
        }

        $stmt = $pdo->prepare("
            SELECT o.*, r.reservation_code,
                   COALESCE(t1.table_code, t2.table_code) AS table_code,
                   COALESCE(CONCAT(t1.table_name, ' (', t1.area, ')'), CONCAT(t2.table_name, ' (', t2.area, ')'), '-') AS table_label
            FROM orders o
            LEFT JOIN reservations r ON r.id = o.reservation_id
            LEFT JOIN cafe_tables t1 ON t1.id = o.table_id
            LEFT JOIN cafe_tables t2 ON t2.id = r.table_id
            WHERE o.order_code = ?
        ");
        $stmt->execute([$code]);
        $order = $stmt->fetch();
        if (!$order) {
            json_response(['ok' => false, 'message' => "Kode pesanan {$code} tidak ditemukan."], 404);
        }

        $iStmt = $pdo->prepare('SELECT menu_name, unit_price, quantity, subtotal FROM order_items WHERE order_id = ?');
        $iStmt->execute([(int)$order['id']]);
        $order['items'] = $iStmt->fetchAll();

        json_response(['ok' => true, 'order' => $order]);
    }

    if ($action === 'track_reservation' && $method === 'GET') {
        $code = strtoupper(trim($_GET['code'] ?? ''));
        if ($code === '') {
            json_response(['ok' => false, 'message' => 'Masukkan kode reservasi.'], 422);
        }

        $stmt = $pdo->prepare('
            SELECT r.*, t.table_code, t.table_name, t.area, t.capacity
            FROM reservations r
            LEFT JOIN cafe_tables t ON t.id = r.table_id
            WHERE r.reservation_code = ?
        ');
        $stmt->execute([$code]);
        $res = $stmt->fetch();
        if (!$res) {
            json_response(['ok' => false, 'message' => "Kode reservasi {$code} tidak ditemukan."], 404);
        }

        $oStmt = $pdo->prepare('SELECT order_code, total_amount, status, created_at FROM orders WHERE reservation_id = ? ORDER BY id DESC');
        $oStmt->execute([(int)$res['id']]);
        $res['linked_orders'] = $oStmt->fetchAll();

        json_response(['ok' => true, 'reservation' => $res]);
    }

    if ($action === 'cancel_reservation' && $method === 'POST') {
        $body = read_json_body();
        $code = strtoupper(trim($body['reservation_code'] ?? ''));
        if ($code === '') {
            json_response(['ok' => false, 'message' => 'Kode reservasi diperlukan.'], 422);
        }

        $pdo->beginTransaction();
        $stmt = $pdo->prepare('SELECT id, customer_name, table_id, status FROM reservations WHERE reservation_code = ? FOR UPDATE');
        $stmt->execute([$code]);
        $res = $stmt->fetch();
        if (!$res) {
            $pdo->rollBack();
            json_response(['ok' => false, 'message' => 'Reservasi tidak ditemukan.'], 404);
        }
        if (!in_array($res['status'], ['Menunggu', 'Disetujui'], true)) {
            $pdo->rollBack();
            json_response(['ok' => false, 'message' => 'Reservasi dengan status ini tidak dapat dibatalkan mandiri.'], 422);
        }

        $upd = $pdo->prepare("UPDATE reservations SET status = 'Batal', cancel_reason = 'Dibatalkan oleh pelanggan sebelum kedatangan' WHERE id = ?");
        $upd->execute([(int)$res['id']]);

        if (!empty($res['table_id'])) {
            $free = $pdo->prepare("UPDATE cafe_tables SET status = 'Kosong' WHERE id = ?");
            $free->execute([(int)$res['table_id']]);
        }

        $pdo->commit();
        create_notification($pdo, 'owner,admin,kasir', "Reservasi Dibatalkan ({$code})", "{$res['customer_name']} membatalkan reservasi {$code}. Meja telah kembali kosong.", '/reservasi/index.php', 'reservation');
        json_response(['ok' => true, 'message' => "Reservasi {$code} berhasil dibatalkan dan meja telah dikembalikan ke status kosong."]);
    }

    json_response(['ok' => false, 'message' => 'Endpoint tidak ditemukan.'], 404);
} catch (Throwable $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    json_response(['ok' => false, 'message' => $e->getMessage() ?: 'Terjadi kesalahan server.'], 500);
}
