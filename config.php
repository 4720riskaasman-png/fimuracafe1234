<?php
// ==========================================================
// config.php - Konfigurasi MySQL, Session, RBAC 3-Peran,
// Audit Log, Shift Kasir & Notifikasi Lonceng
// ==========================================================

date_default_timezone_set('Asia/Makassar');

define('DB_HOST', getenv('DB_HOST') ?: '127.0.0.1');
define('DB_PORT', getenv('DB_PORT') ?: '3306');
define('DB_NAME', getenv('DB_NAME') ?: 'fimura_cafe');
define('DB_USER', getenv('DB_USER') ?: 'root');
define('DB_PASS', getenv('DB_PASS') !== false ? getenv('DB_PASS') : '');
// Detect the application URL from the web document root.
$root = realpath($_SERVER['DOCUMENT_ROOT'] ?? '') ?: __DIR__;
$root = rtrim(str_replace('\\', '/', $root), '/');
$app = str_replace('\\', '/', __DIR__);
$base = ($app === $root || strpos($app, $root . '/') === 0) ? substr($app, strlen($root)) : '';
define('BASE_URL', getenv('VERCEL') ? '' : (getenv('BASE_URL') !== false ? rtrim(getenv('BASE_URL'), '/') : $base));
define('UPLOAD_DIR', __DIR__ . '/uploads');

function get_db(bool $jsonOnError = false): PDO
{
    static $pdo = null;
    if ($pdo !== null) {
        return $pdo;
    }

    $dsn = 'mysql:host=' . DB_HOST . ';port=' . DB_PORT . ';dbname=' . DB_NAME . ';charset=utf8mb4';
    try {
        $options = [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ];
        if (getenv("DB_SSL") === "1") { $options[PDO::MYSQL_ATTR_SSL_CA] = getenv("DB_SSL_CA") ?: "/etc/ssl/certs/ca-certificates.crt"; $options[PDO::MYSQL_ATTR_SSL_VERIFY_SERVER_CERT] = true; }
        $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
    } catch (PDOException $e) {
        if ($jsonOnError) {
            json_response([
                'ok' => false,
                'message' => 'Koneksi MySQL gagal. Pastikan XAMPP MySQL menyala dan database fimura_cafe sudah di-import.',
                'detail' => 'Periksa konfigurasi database.',
            ], 500);
        }
        die('<h3>Koneksi MySQL gagal</h3><p>Pastikan XAMPP MySQL berjalan dan database <b>fimura_cafe</b> sudah di-import dari <code>Database/fimura_cafe.sql</code>.</p><small>' . 'Periksa konfigurasi database server.' . '</small>');
    }

    ensure_schema_upgrades($pdo);
    ensure_default_users($pdo);
    ensure_default_content($pdo);
    return $pdo;
}

function ensure_schema_upgrades(PDO $pdo): void
{
    // 1. Upgrade tabel users: tambah role owner, shift, last_login, pass_ref (hanya untuk akses Owner)
    $userColInfo = $pdo->query("SHOW COLUMNS FROM users LIKE 'role'")->fetch();
    if ($userColInfo && strpos((string)$userColInfo['Type'], "'owner'") === false) {
        $pdo->exec("ALTER TABLE users MODIFY COLUMN role ENUM('owner', 'admin', 'kasir') NOT NULL DEFAULT 'kasir'");
    }
    $userCols = $pdo->query('SHOW COLUMNS FROM users')->fetchAll(PDO::FETCH_COLUMN);
    if (!in_array('shift_type', $userCols, true)) {
        $pdo->exec("ALTER TABLE users ADD COLUMN shift_type ENUM('Pagi', 'Malam', 'Fleksibel') NOT NULL DEFAULT 'Fleksibel' AFTER role");
    }
    if (!in_array('shift_hours', $userCols, true)) {
        $pdo->exec("ALTER TABLE users ADD COLUMN shift_hours VARCHAR(40) NOT NULL DEFAULT '08:00 - 22:00' AFTER shift_type");
    }
    if (!in_array('last_login_at', $userCols, true)) {
        $pdo->exec("ALTER TABLE users ADD COLUMN last_login_at DATETIME NULL DEFAULT NULL AFTER is_active");
    }
    if (!in_array('pass_ref', $userCols, true)) {
        $pdo->exec("ALTER TABLE users ADD COLUMN pass_ref VARCHAR(120) NULL DEFAULT NULL AFTER password_hash");
    }

    // 2. Upgrade tabel orders: pembayaran, nomor meja dine-in, voucher, kasir penanggung jawab
    $orderCols = $pdo->query('SHOW COLUMNS FROM orders')->fetchAll(PDO::FETCH_COLUMN);
    if (!in_array('payment_method', $orderCols, true)) {
        $pdo->exec("ALTER TABLE orders ADD COLUMN payment_method ENUM('Tunai', 'Transfer', 'QRIS') NOT NULL DEFAULT 'Tunai' AFTER total_amount");
    }
    if (!in_array('payment_status', $orderCols, true)) {
        $pdo->exec("ALTER TABLE orders ADD COLUMN payment_status ENUM('Belum Bayar', 'Menunggu Verifikasi', 'Lunas') NOT NULL DEFAULT 'Belum Bayar' AFTER payment_method");
    }
    if (!in_array('payment_proof', $orderCols, true)) {
        $pdo->exec("ALTER TABLE orders ADD COLUMN payment_proof VARCHAR(255) DEFAULT NULL AFTER payment_status");
    }
    if (!in_array('table_id', $orderCols, true)) {
        $pdo->exec("ALTER TABLE orders ADD COLUMN table_id INT NULL DEFAULT NULL AFTER reservation_id");
    }
    if (!in_array('voucher_code', $orderCols, true)) {
        $pdo->exec("ALTER TABLE orders ADD COLUMN voucher_code VARCHAR(40) DEFAULT NULL AFTER total_amount");
    }
    if (!in_array('discount_amount', $orderCols, true)) {
        $pdo->exec("ALTER TABLE orders ADD COLUMN discount_amount INT NOT NULL DEFAULT 0 AFTER voucher_code");
    }
    if (!in_array('handled_by', $orderCols, true)) {
        $pdo->exec("ALTER TABLE orders ADD COLUMN handled_by INT NULL DEFAULT NULL AFTER note");
    }
    if (!in_array('shift_session_id', $orderCols, true)) {
        $pdo->exec("ALTER TABLE orders ADD COLUMN shift_session_id INT NULL DEFAULT NULL AFTER handled_by");
    }

    // 3. Upgrade tabel menus: image
    $menuCols = $pdo->query('SHOW COLUMNS FROM menus')->fetchAll(PDO::FETCH_COLUMN);
    if (!in_array('image', $menuCols, true)) {
        $pdo->exec("ALTER TABLE menus ADD COLUMN image VARCHAR(255) DEFAULT NULL AFTER price");
    }
    $updImg = $pdo->prepare('UPDATE menus SET image = ? WHERE id = ? AND (image IS NULL OR image = "")');
    for ($i = 1; $i <= 10; $i++) {
        $fname = "menu_{$i}.jpg";
        if (file_exists(UPLOAD_DIR . '/' . $fname)) {
            $updImg->execute([$fname, $i]);
        }
    }

    // 4. Tabel baru: shift_sessions (absensi shift pagi/malam & audit selisih kas)
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS shift_sessions (
            id INT AUTO_INCREMENT PRIMARY KEY,
            user_id INT NOT NULL,
            shift_type ENUM('Pagi', 'Malam', 'Fleksibel') NOT NULL DEFAULT 'Pagi',
            clock_in DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            clock_out DATETIME NULL DEFAULT NULL,
            opening_cash INT NOT NULL DEFAULT 200000,
            system_cash_sales INT NOT NULL DEFAULT 0,
            system_noncash_sales INT NOT NULL DEFAULT 0,
            reported_cash INT NULL DEFAULT NULL,
            discrepancy INT NOT NULL DEFAULT 0,
            notes VARCHAR(255) DEFAULT '',
            status ENUM('Aktif', 'Selesai', 'Selisih') NOT NULL DEFAULT 'Aktif',
            CONSTRAINT fk_shift_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
        ) ENGINE=InnoDB
    ");

    // 5. Tabel baru: activity_logs (log lengkap aktivitas, sandi, koreksi & kesalahan kasir)
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS activity_logs (
            id INT AUTO_INCREMENT PRIMARY KEY,
            user_id INT NULL,
            user_name VARCHAR(100) NOT NULL,
            user_role VARCHAR(30) NOT NULL,
            shift_label VARCHAR(40) DEFAULT '-',
            action_type VARCHAR(60) NOT NULL,
            target_code VARCHAR(60) DEFAULT '',
            description TEXT NOT NULL,
            severity ENUM('info', 'warning', 'danger') NOT NULL DEFAULT 'info',
            ip_address VARCHAR(45) DEFAULT '',
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        ) ENGINE=InnoDB
    ");

    // 6. Tabel baru: notifications (notifikasi lonceng di header dashboard)
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS notifications (
            id INT AUTO_INCREMENT PRIMARY KEY,
            target_roles VARCHAR(60) NOT NULL DEFAULT 'owner,admin,kasir',
            title VARCHAR(120) NOT NULL,
            message VARCHAR(255) NOT NULL,
            link VARCHAR(200) DEFAULT '/dashboard/index.php',
            type ENUM('order', 'reservation', 'shift', 'alert', 'info') NOT NULL DEFAULT 'info',
            is_read TINYINT(1) NOT NULL DEFAULT 0,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        ) ENGINE=InnoDB
    ");

    // 7. Tabel baru: cafe_events (jadwal live music, workshop & event)
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS cafe_events (
            id INT AUTO_INCREMENT PRIMARY KEY,
            title VARCHAR(150) NOT NULL,
            category ENUM('Live Music', 'Workshop', 'Event Spesial') NOT NULL DEFAULT 'Live Music',
            event_date DATE NOT NULL,
            start_time TIME NOT NULL,
            end_time TIME NULL,
            performer VARCHAR(120) DEFAULT '',
            location VARCHAR(100) DEFAULT 'Area Indoor & Teras Fimura',
            description TEXT,
            image VARCHAR(255) DEFAULT NULL,
            is_active TINYINT(1) NOT NULL DEFAULT 1,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        ) ENGINE=InnoDB
    ");

    // 8. Tabel baru: vouchers (promo & voucher diskon)
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS vouchers (
            id INT AUTO_INCREMENT PRIMARY KEY,
            code VARCHAR(40) NOT NULL UNIQUE,
            title VARCHAR(120) NOT NULL,
            description VARCHAR(255) DEFAULT '',
            discount_type ENUM('percent', 'fixed') NOT NULL DEFAULT 'percent',
            discount_value INT NOT NULL DEFAULT 10,
            min_order INT NOT NULL DEFAULT 0,
            valid_until DATE NULL,
            is_active TINYINT(1) NOT NULL DEFAULT 1,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        ) ENGINE=InnoDB
    ");

    // 9. Tabel baru: gallery_photos (galeri foto kafe di halaman utama)
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS gallery_photos (
            id INT AUTO_INCREMENT PRIMARY KEY,
            title VARCHAR(120) NOT NULL,
            caption VARCHAR(255) DEFAULT '',
            image VARCHAR(255) NOT NULL,
            sort_order INT NOT NULL DEFAULT 0,
            is_active TINYINT(1) NOT NULL DEFAULT 1,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        ) ENGINE=InnoDB
    ");

    // 10. Upgrade tabel reservations: biaya reservasi meja, DP 50%, sisa pelunasan, bukti DP & status bayar
    $resCols = $pdo->query('SHOW COLUMNS FROM reservations')->fetchAll(PDO::FETCH_COLUMN);
    if (!in_array('reservation_fee', $resCols, true)) {
        $pdo->exec("ALTER TABLE reservations ADD COLUMN reservation_fee INT NOT NULL DEFAULT 0 AFTER guest_count");
    }
    if (!in_array('dp_amount', $resCols, true)) {
        $pdo->exec("ALTER TABLE reservations ADD COLUMN dp_amount INT NOT NULL DEFAULT 0 AFTER reservation_fee");
    }
    if (!in_array('remaining_amount', $resCols, true)) {
        $pdo->exec("ALTER TABLE reservations ADD COLUMN remaining_amount INT NOT NULL DEFAULT 0 AFTER dp_amount");
    }
    if (!in_array('dp_payment_method', $resCols, true)) {
        $pdo->exec("ALTER TABLE reservations ADD COLUMN dp_payment_method ENUM('QRIS', 'Transfer', 'Tunai') NOT NULL DEFAULT 'QRIS' AFTER remaining_amount");
    }
    if (!in_array('dp_proof', $resCols, true)) {
        $pdo->exec("ALTER TABLE reservations ADD COLUMN dp_proof VARCHAR(255) DEFAULT NULL AFTER dp_payment_method");
    }
    if (!in_array('payment_status', $resCols, true)) {
        $pdo->exec("ALTER TABLE reservations ADD COLUMN payment_status ENUM('Belum DP', 'Menunggu Verifikasi DP', 'DP Lunas', 'Lunas') NOT NULL DEFAULT 'Belum DP' AFTER dp_proof");
    }
    if (!in_array('settled_at', $resCols, true)) {
        $pdo->exec("ALTER TABLE reservations ADD COLUMN settled_at DATETIME NULL DEFAULT NULL AFTER payment_status");
    }

    // Backfill biaya reservasi untuk data awal yang reservation_fee masih 0
    $pdo->exec("
        UPDATE reservations
        SET reservation_fee = GREATEST(30000, guest_count * 15000),
            dp_amount = FLOOR(GREATEST(30000, guest_count * 15000) / 2),
            remaining_amount = GREATEST(30000, guest_count * 15000) - FLOOR(GREATEST(30000, guest_count * 15000) / 2),
            payment_status = CASE
                WHEN status IN ('Check-in', 'Selesai') THEN 'Lunas'
                WHEN status = 'Disetujui' THEN 'DP Lunas'
                ELSE 'Menunggu Verifikasi DP'
            END
        WHERE reservation_fee = 0
    ");

    // 11. Tabel baru: cafe_reviews (rating bintang & komentar pengunjung)
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS cafe_reviews (
            id INT AUTO_INCREMENT PRIMARY KEY,
            reviewer_name VARCHAR(100) NOT NULL,
            rating TINYINT NOT NULL DEFAULT 5,
            comment TEXT NOT NULL,
            avatar VARCHAR(255) DEFAULT NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        ) ENGINE=InnoDB
    ");
}

function ensure_default_users(PDO $pdo): void
{
    $accounts = [
        ['Prof. Syahrir',          'syahrir@fimuracafe.id', 'owner123', 'owner', 'Fleksibel', '08:00 - 22:00'],
        ['Riska',                  'riska@fimuracafe.id',   'admin123', 'admin', 'Pagi',      '08:00 - 15:00'],
        ['Aulya Ramadhani',        'aulya@fimuracafe.id',   'admin123', 'admin', 'Malam',     '15:00 - 22:00'],
        ['Siti Nursyafika Bahar',  'siti@fimuracafe.id',    'kasir123', 'kasir', 'Pagi',      '08:00 - 15:00'],
        ['Meutia Ramadhani',       'meutia@fimuracafe.id',  'kasir123', 'kasir', 'Malam',     '15:00 - 22:00'],
    ];

    if (getenv('VERCEL')) {
        $accounts = [];
        $secret = getenv('OWNER_PASSWORD');
        if ($secret && strlen($secret) >= 12) { $accounts[] = ['Owner', getenv('OWNER_EMAIL') ?: 'owner@fimuracafe.id', $secret, 'owner', 'Fleksibel', '08:00 - 22:00']; }
    }
    $chk = $pdo->prepare('SELECT id FROM users WHERE email = ?');
    $ins = $pdo->prepare('
        INSERT INTO users (name, email, password_hash, pass_ref, role, shift_type, shift_hours, is_active)
        VALUES (?, ?, ?, ?, ?, ?, ?, 1)
    ');
    foreach ($accounts as [$name, $email, $plain, $role, $shiftType, $shiftHours]) {
        $chk->execute([$email]);
        if (!$chk->fetch()) {
            $ins->execute([$name, $email, password_hash($plain, PASSWORD_DEFAULT), null, $role, $shiftType, $shiftHours]);
        }
    }

    // Hapus akun lama bawaan template jika masih tersisa agar daftar akun bersih sesuai struktur tim Fimura Cafe
    $pdo->exec("DELETE FROM users WHERE email IN ('admin@fimuracafe.id', 'kasir@fimuracafe.id')");
}

function ensure_default_content(PDO $pdo): void
{
    // Seed & auto-upgrade Event beragam (bukan kopi saja) lengkap dengan foto asli sesuai tema
    $defaultEvents = [
        [
            'Akustik Malam Akhir Pekan',
            'Live Music',
            date('Y-m-d', strtotime('+2 days')),
            '19:00:00',
            '21:30:00',
            'Loka Akustik Makassar',
            'Teras Outdoor Fimura',
            'Sesi musik akustik santai menemani makan malam, camilan hangat, dan obrolan akhir pekan bersama sahabat.',
            'event_livemusic.jpg',
        ],
        [
            'Workshop Pastry & Menghias Camilan Rumahan',
            'Workshop',
            date('Y-m-d', strtotime('+5 days')),
            '14:00:00',
            '16:30:00',
            'Chef Dapur Fimura Cafe',
            'Ruang Dapur & Meja Kreasi',
            'Belajar langsung teknik memanggang pastry renyah dan menghias camilan manis. Sudah termasuk bahan dan hasil kreasi dibawa pulang.',
            'event_workshop.jpg',
        ],
        [
            'Malam Jazz & Santai Bersama',
            'Live Music',
            date('Y-m-d', strtotime('+8 days')),
            '19:30:00',
            '22:00:00',
            'Trio Nada Makassar',
            'Area Indoor Utama',
            'Alunan musik jazz hangat di ruang indoor Fimura untuk melepas penat sambil menikmati makan malam dan minuman segar.',
            'event_jazz.jpg',
        ],
        [
            'Diskusi Buku & Ngobrol Bisnis Kreatif',
            'Event Spesial',
            date('Y-m-d', strtotime('+10 days')),
            '16:00:00',
            '18:30:00',
            'Komunitas Kreatif Makassar',
            'Ruang Meeting Fimura',
            'Terbuka untuk mahasiswa dan umum. Berbagi gagasan seputar bisnis kreatif, desain, dan literasi di suasana santai.',
            'event_diskusi.jpg',
        ],
    ];

    if ((int)$pdo->query('SELECT COUNT(*) FROM cafe_events')->fetchColumn() === 0) {
        $stmt = $pdo->prepare('
            INSERT INTO cafe_events (title, category, event_date, start_time, end_time, performer, location, description, image, is_active)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, 1)
        ');
        foreach ($defaultEvents as $ev) {
            $stmt->execute($ev);
        }
    } else {
        // Otomatis perbarui 4 event bawaan lama yang masih memakai foto menu_*.jpg
        $oldEv = $pdo->query("SELECT id FROM cafe_events WHERE image LIKE 'menu_%' OR image IS NULL ORDER BY id ASC")->fetchAll();
        if ($oldEv) {
            $updEv = $pdo->prepare('
                UPDATE cafe_events
                SET title = ?, category = ?, performer = ?, location = ?, description = ?, image = ?
                WHERE id = ?
            ');
            foreach ($oldEv as $idx => $row) {
                if (isset($defaultEvents[$idx])) {
                    $d = $defaultEvents[$idx];
                    $updEv->execute([$d[0], $d[1], $d[5], $d[6], $d[7], $d[8], (int)$row['id']]);
                }
            }
        }
    }

    // Seed 5 Ulasan & Rating Bintang 4-5 menggunakan 5 foto pengunjung
    if ((int)$pdo->query('SELECT COUNT(*) FROM cafe_reviews')->fetchColumn() === 0) {
        $revStmt = $pdo->prepare('INSERT INTO cafe_reviews (reviewer_name, rating, comment, avatar, created_at) VALUES (?, ?, ?, ?, ?)');
        $seedReviews = [
            ['Meutia Ramadhani', 5, 'Tempatnya nyaman banget buat nugas dan kumpul bareng teman. Almond croissant dan matcha lattenya enak, pelayanannya juga ramah.', 'review_1.jpg', date('Y-m-d H:i:s', strtotime('-4 days'))],
            ['Raja', 5, 'Makanan beratnya porsinya pas dan disajikan hangat. Sistem pesan dari meja dan reservasi pakai DP 50% sangat memudahkan kalau datang ramai.', 'review_2.jpg', date('Y-m-d H:i:s', strtotime('-3 days'))],
            ['Rifqatul Nabila', 5, 'Suka sekali suasana sore di Fimura Cafe, apalagi pas ada live music akustik. Ruangannya bersih, estetik, dan musik latarnya bikin betah.', 'review_3.jpg', date('Y-m-d H:i:s', strtotime('-2 days'))],
            ['Iput Zikma', 4, 'Minuman non-kopinya segar dan pilihan menunya beragam, jadi yang tidak minum kopi tetap punya banyak pilihan favorit di sini.', 'review_4.png', date('Y-m-d H:i:s', strtotime('-1 days'))],
            ['Barbie Ken', 5, 'Cocok untuk rapat kecil maupun makan santai bersama keluarga. Kasirnya sigap, struk jelas, dan sering ada promo voucher menarik.', 'review_5.jpg', date('Y-m-d H:i:s', strtotime('-6 hours'))],
        ];
        foreach ($seedReviews as $sr) {
            $revStmt->execute($sr);
        }
    }

    // Seed Promo & Voucher jika masih kosong
    if ((int)$pdo->query('SELECT COUNT(*) FROM vouchers')->fetchColumn() === 0) {
        $stmt = $pdo->prepare('
            INSERT INTO vouchers (code, title, description, discount_type, discount_value, min_order, valid_until, is_active)
            VALUES (?, ?, ?, ?, ?, ?, ?, 1)
        ');
        $stmt->execute([
            'NGOPIPAGI',
            'Diskon Kopi Pagi 15%',
            'Berlaku untuk pemesanan menu kopi dan pastry minimal belanja Rp 40.000.',
            'percent', 15, 40000, date('Y-m-d', strtotime('+45 days')),
        ]);
        $stmt->execute([
            'FIMURA10K',
            'Potongan Langsung Rp 10.000',
            'Hemat Rp 10.000 untuk makan di tempat maupun pre-order dengan transaksi minimal Rp 60.000.',
            'fixed', 10000, 60000, date('Y-m-d', strtotime('+60 days')),
        ]);
        $stmt->execute([
            'LIVEMUSIC20',
            'Promo Malam Akustik 20%',
            'Nikmati potongan 20% saat menghadiri jadwal Live Music & Workshop, minimal belanja Rp 80.000.',
            'percent', 20, 80000, date('Y-m-d', strtotime('+30 days')),
        ]);
    }

    // Seed Galeri Foto Suasana Kafe (beda dari foto menu)
    $defaultGallery = [
        [1, 'Ruang Duduk Indoor Fimura', 'Meja kayu hangat dan pencahayaan tenang untuk bersantai maupun bekerja.', 'galeri_1.jpg'],
        [2, 'Meja Temu & Diskusi', 'Berbagi kopi seduh manual, camilan hangat, dan cerita panjang bersama teman.', 'galeri_2.jpg'],
        [3, 'Racikan Latte Art Harian', 'Microfoam lembut dituang langsung oleh barista dari meja bar Fimura.', 'galeri_3.jpg'],
        [4, 'Sudut Jendela Pagi', 'Cahaya alami di tepi jendela, favorit pengunjung di jam buka pagi.', 'galeri_4.jpg'],
        [5, 'Meja Bar & Mesin Espresso', 'Pusat racikan espresso dan minuman signature Fimura Cafe.', 'galeri_5.jpg'],
        [6, 'Area Terang & Biji Sangrai', 'Ruang terbuka bergaya minimalis dengan koleksi biji kopi Nusantara.', 'galeri_6.jpg'],
    ];

    if ((int)$pdo->query('SELECT COUNT(*) FROM gallery_photos')->fetchColumn() === 0) {
        $stmt = $pdo->prepare('INSERT INTO gallery_photos (title, caption, image, sort_order, is_active) VALUES (?, ?, ?, ?, 1)');
        foreach ($defaultGallery as [$ord, $title, $cap, $img]) {
            if (file_exists(UPLOAD_DIR . '/' . $img)) {
                $stmt->execute([$title, $cap, $img, $ord]);
            }
        }
    } else {
        // Otomatis upgrade foto galeri awal yang sebelumnya memakai menu_*.jpg menjadi foto suasana kafe galeri_1..6.jpg
        $oldRows = $pdo->query("SELECT id, sort_order FROM gallery_photos WHERE image LIKE 'menu_%' ORDER BY sort_order ASC, id ASC")->fetchAll();
        if ($oldRows) {
            $updGal = $pdo->prepare('UPDATE gallery_photos SET title = ?, caption = ?, image = ? WHERE id = ?');
            foreach ($oldRows as $idx => $r) {
                if (isset($defaultGallery[$idx]) && file_exists(UPLOAD_DIR . '/' . $defaultGallery[$idx][3])) {
                    $g = $defaultGallery[$idx];
                    $updGal->execute([$g[1], $g[2], $g[3], (int)$r['id']]);
                }
            }
        }
    }

    // Seed contoh awal shift & log aktivitas agar halaman riwayat langsung informatif saat pertama dibuka
    if ((int)$pdo->query('SELECT COUNT(*) FROM activity_logs')->fetchColumn() === 0) {
        $sitiId = $pdo->query("SELECT id FROM users WHERE email = 'siti@fimuracafe.id'")->fetchColumn() ?: null;
        $meutiaId = $pdo->query("SELECT id FROM users WHERE email = 'meutia@fimuracafe.id'")->fetchColumn() ?: null;
        $aulyaId = $pdo->query("SELECT id FROM users WHERE email = 'aulya@fimuracafe.id'")->fetchColumn() ?: null;

        if ($sitiId) {
            $pdo->prepare("
                INSERT INTO shift_sessions (user_id, shift_type, clock_in, clock_out, opening_cash, system_cash_sales, system_noncash_sales, reported_cash, discrepancy, notes, status)
                VALUES (?, 'Pagi', DATE_SUB(NOW(), INTERVAL 1 DAY), DATE_SUB(NOW(), INTERVAL 17 HOUR), 200000, 158000, 114000, 358000, 0, 'Setoran kas shift pagi sesuai perhitungan sistem.', 'Selesai')
            ")->execute([$sitiId]);
        }
        if ($meutiaId) {
            $pdo->prepare("
                INSERT INTO shift_sessions (user_id, shift_type, clock_in, clock_out, opening_cash, system_cash_sales, system_noncash_sales, reported_cash, discrepancy, notes, status)
                VALUES (?, 'Malam', DATE_SUB(NOW(), INTERVAL 17 HOUR), DATE_SUB(NOW(), INTERVAL 10 HOUR), 200000, 76000, 92000, 266000, -10000, 'Terdapat selisih kurang Rp 10.000 saat pengembalian uang tunai pelanggan.', 'Selisih')
            ")->execute([$meutiaId]);
        }

        $logStmt = $pdo->prepare('
            INSERT INTO activity_logs (user_id, user_name, user_role, shift_label, action_type, target_code, description, severity, ip_address, created_at)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
        ');
        $logStmt->execute([$sitiId, 'Siti Nursyafika Bahar', 'kasir', 'Shift Pagi', 'VERIFIKASI_BAYAR', 'ORD-003', 'Memverifikasi pembayaran Transfer ORD-003 menjadi Lunas.', 'info', '127.0.0.1', date('Y-m-d H:i:s', strtotime('-18 hours'))]);
        $logStmt->execute([$meutiaId, 'Meutia Ramadhani', 'kasir', 'Shift Malam', 'SELISIH_KAS_SHIFT', 'SHIFT-MALAM', 'Tutup Shift Malam tercatat selisih kas -Rp 10.000 (Kas sistem Rp 276.000, setor fisik Rp 266.000).', 'danger', '127.0.0.1', date('Y-m-d H:i:s', strtotime('-10 hours'))]);
        $logStmt->execute([$aulyaId, 'Aulya Ramadhani', 'admin', 'Shift Malam', 'SETUJUI_RESERVASI', 'RSV-003', 'Menyetujui reservasi RSV-003 dan menetapkan Meja 04 (Window).', 'info', '127.0.0.1', date('Y-m-d H:i:s', strtotime('-2 hours'))]);
    }

    if ((int)$pdo->query('SELECT COUNT(*) FROM notifications')->fetchColumn() === 0) {
        $nStmt = $pdo->prepare('INSERT INTO notifications (target_roles, title, message, link, type, is_read) VALUES (?, ?, ?, ?, ?, 0)');
        $nStmt->execute(['owner,admin', 'Deteksi Selisih Kas Shift Malam', 'Meutia Ramadhani mencatat selisih kas -Rp 10.000 pada penutupan Shift Malam.', '/shift/index.php', 'alert']);
        $nStmt->execute(['owner,admin,kasir', 'Bukti Bayar Menunggu Verifikasi', 'Pesanan ORD-005 (QRIS) membutuhkan pemeriksaan bukti pembayaran.', '/pesanan/index.php', 'order']);
        $nStmt->execute(['owner,admin,kasir', 'Reservasi Baru Menunggu', 'Reservasi RSV-004 (Raka Wijaya, 6 orang) menunggu persetujuan meja.', '/reservasi/index.php', 'reservation']);
    }
}

function log_activity(
    PDO $pdo,
    ?array $user,
    string $actionType,
    string $description,
    string $targetCode = '',
    string $severity = 'info'
): void {
    $uid = $user['id'] ?? null;
    $uname = $user['name'] ?? 'Sistem / Pelanggan';
    $urole = $user['role'] ?? 'publik';
    $shiftLabel = !empty($user['shift_type']) ? ('Shift ' . $user['shift_type']) : '-';
    $ip = $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1';
    try {
        $stmt = $pdo->prepare('
            INSERT INTO activity_logs (user_id, user_name, user_role, shift_label, action_type, target_code, description, severity, ip_address)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)
        ');
        $stmt->execute([$uid, $uname, $urole, $shiftLabel, $actionType, $targetCode, $description, $severity, $ip]);
    } catch (Throwable $e) {
        // Jangan menggagalkan transaksi utama jika logging gagal
    }
}

function create_notification(
    PDO $pdo,
    string $targetRoles,
    string $title,
    string $message,
    string $link = '/dashboard/index.php',
    string $type = 'info'
): void {
    try {
        $stmt = $pdo->prepare('
            INSERT INTO notifications (target_roles, title, message, link, type, is_read)
            VALUES (?, ?, ?, ?, ?, 0)
        ');
        $stmt->execute([$targetRoles, $title, $message, $link, $type]);
    } catch (Throwable $e) {
        // Abaikan error minor notifikasi
    }
}

function get_active_shift(PDO $pdo, int $userId): ?array
{
    $stmt = $pdo->prepare("SELECT * FROM shift_sessions WHERE user_id = ? AND status = 'Aktif' ORDER BY id DESC LIMIT 1");
    $stmt->execute([$userId]);
    $row = $stmt->fetch();
    return $row ?: null;
}

function role_label(string $role): string
{
    if ($role === 'owner') {
        return 'Pemilik Cafe';
    }
    if ($role === 'admin') {
        return 'Admin';
    }
    if ($role === 'kasir') {
        return 'Kasir';
    }
    return ucfirst($role);
}

function role_badge_class(string $role): string
{
    if ($role === 'owner') {
        return 'b-owner';
    }
    if ($role === 'admin') {
        return 'b-amber';
    }
    if ($role === 'kasir') {
        return 'b-blue';
    }
    return 'b-muted';
}

function e($str): string
{
    return htmlspecialchars((string)($str ?? ''), ENT_QUOTES, 'UTF-8');
}

function rp($num): string
{
    $n = (int)$num;
    $prefix = $n < 0 ? '-Rp ' : 'Rp ';
    return $prefix . number_format(abs($n), 0, ',', '.');
}

function calc_reservation_fee(int $guestCount): array
{
    $guests = max(1, $guestCount);
    $total = max(30000, $guests * 15000);
    $dp = (int)floor($total / 2);
    $remaining = $total - $dp;
    return ['total' => $total, 'dp' => $dp, 'remaining' => $remaining];
}

function default_event_image(string $category): string
{
    if ($category === 'Live Music') {
        return 'event_livemusic.jpg';
    }
    if ($category === 'Workshop') {
        return 'event_workshop.jpg';
    }
    return 'event_diskusi.jpg';
}

function user_shift_scope(array $user): ?string
{
    if (($user['role'] ?? '') === 'owner') {
        return null;
    }
    $st = $user['shift_type'] ?? '';
    return in_array($st, ['Pagi', 'Malam'], true) ? $st : null;
}

function shift_label_from_time(?string $timeOrDatetime): string
{
    if (!$timeOrDatetime) {
        return 'Pagi';
    }
    $t = trim($timeOrDatetime);
    if (strlen($t) > 8 && strpos($t, ' ') !== false) {
        $parts = explode(' ', $t);
        $t = end($parts);
    }
    return strcmp(substr($t, 0, 8), '15:00:00') < 0 ? 'Pagi' : 'Malam';
}

function shift_hours_label(?string $shift): string
{
    if ($shift === 'Pagi') {
        return '08:00 - 15:00';
    }
    if ($shift === 'Malam') {
        return '15:00 - 22:00';
    }
    return '08:00 - 22:00';
}

function sql_order_shift_cond(?string $shift, string $orderAlias = 'o', ?string $resAlias = null): string
{
    $expr = $resAlias
        ? "COALESCE({$resAlias}.reservation_time, TIME({$orderAlias}.created_at))"
        : "TIME({$orderAlias}.created_at)";
    if ($shift === 'Pagi') {
        return " AND {$expr} < '15:00:00'";
    }
    if ($shift === 'Malam') {
        return " AND {$expr} >= '15:00:00'";
    }
    return '';
}

function sql_res_shift_cond(?string $shift, string $resAlias = 'r'): string
{
    if ($shift === 'Pagi') {
        return " AND {$resAlias}.reservation_time < '15:00:00'";
    }
    if ($shift === 'Malam') {
        return " AND {$resAlias}.reservation_time >= '15:00:00'";
    }
    return '';
}

function badge_class(string $status): string
{
    $map = [
        'Kosong' => 'b-green', 'Check-in' => 'b-green', 'Siap' => 'b-green', 'Lunas' => 'b-green', 'Aktif' => 'b-green', 'Sesuai' => 'b-green',
        'Disetujui' => 'b-blue', 'Diproses' => 'b-blue', 'Live Music' => 'b-blue', 'Pagi' => 'b-blue', 'DP Lunas' => 'b-blue',
        'Menunggu' => 'b-amber', 'Dipesan' => 'b-amber', 'Diterima' => 'b-amber', 'Menunggu Verifikasi' => 'b-amber', 'Menunggu Verifikasi DP' => 'b-amber', 'Workshop' => 'b-amber', 'Malam' => 'b-amber', 'warning' => 'b-amber',
        'Terisi' => 'b-red', 'Batal' => 'b-red', 'Batal (Tidak Hadir)' => 'b-red', 'Ditolak' => 'b-red', 'Belum Bayar' => 'b-red', 'Belum DP' => 'b-red', 'Selisih' => 'b-red', 'danger' => 'b-red',
        'Selesai' => 'b-muted', 'Event Spesial' => 'b-owner', 'info' => 'b-muted',
    ];
    return $map[$status] ?? 'b-muted';
}

function json_response(array $payload, int $status = 200): void
{
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($payload, JSON_UNESCAPED_UNICODE);
    exit;
}

function read_json_body(): array
{
    $raw = file_get_contents('php://input');
    if (!$raw) {
        return $_POST ?: [];
    }
    $decoded = json_decode($raw, true);
    return is_array($decoded) ? $decoded : [];
}

function upload_image_file(?array $file, string $prefix = 'img'): ?string
{
    if (!$file || ($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
        return null;
    }
    if ($file['error'] !== UPLOAD_ERR_OK || $file['size'] > 3 * 1024 * 1024) {
        throw new RuntimeException('Ukuran gambar maksimal 3 MB.');
    }
    $info = @getimagesize($file['tmp_name']);
    $allowed = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
    if (!$info || !isset($allowed[$info['mime']])) {
        throw new RuntimeException('Format gambar harus JPG, PNG, atau WEBP.');
    }
    if (getenv('VERCEL')) {
        $name = $prefix . '_' . date('YmdHis') . '_' . bin2hex(random_bytes(8)) . '.' . $allowed[$info['mime']];
        $pdo = get_db();
        $pdo->exec('CREATE TABLE IF NOT EXISTS app_uploads (name VARCHAR(255) PRIMARY KEY, mime VARCHAR(80) NOT NULL, content MEDIUMBLOB NOT NULL)');
        $stmt = $pdo->prepare('INSERT INTO app_uploads (name,mime,content) VALUES (?,?,?)');
        $stmt->execute([$name, $info['mime'], file_get_contents($file['tmp_name'])]);
        return $name;
    }
    if (!is_dir(UPLOAD_DIR)) {
        mkdir(UPLOAD_DIR, 0755, true);
    }
    $name = $prefix . '_' . date('YmdHis') . '_' . bin2hex(random_bytes(4)) . '.' . $allowed[$info['mime']];
    if (!move_uploaded_file($file['tmp_name'], UPLOAD_DIR . '/' . $name)) {
        throw new RuntimeException('Gagal menyimpan file gambar.');
    }
    return $name;
}

function set_flash(string $msg, string $type = 'success'): void
{
    $_SESSION['flash'] = ['msg' => $msg, 'type' => $type];
}

function get_flash(): ?array
{
    if (empty($_SESSION['flash'])) {
        return null;
    }
    $f = $_SESSION['flash'];
    unset($_SESSION['flash']);
    return $f;
}

/**
 * $allowedRoles: null (semua yang login), string ('owner' / 'admin'), atau array (['owner', 'admin']).
 * Catatan: jika dipanggil require_login('admin'), otomatis owner juga diizinkan (hak penuh pemilik).
 */
function require_login($allowedRoles = null): array
{
    if (empty($_SESSION['fimura_user'])) {
        set_flash('Silakan masuk terlebih dahulu untuk mengakses dashboard.', 'error');
        header('Location: ' . BASE_URL . '/login.php');
        exit;
    }
    $user = $_SESSION['fimura_user'];

    // Sinkronkan profil & jadwal shift terbaru langsung dari database agar sidebar selalu up-to-date
    try {
        $pdoSync = get_db();
        $uStmt = $pdoSync->prepare('SELECT id, name, email, role, shift_type, shift_hours, is_active FROM users WHERE id = ? LIMIT 1');
        $uStmt->execute([(int)($user['id'] ?? 0)]);
        $freshUser = $uStmt->fetch();
        if (!$freshUser || (int)$freshUser['is_active'] !== 1) {
            unset($_SESSION['fimura_user']);
            set_flash('Sesi berakhir atau akun tidak aktif. Silakan masuk kembali.', 'error');
            header('Location: ' . BASE_URL . '/login.php');
            exit;
        }
        $user = [
            'id' => (int)$freshUser['id'],
            'name' => $freshUser['name'],
            'email' => $freshUser['email'],
            'role' => $freshUser['role'],
            'shift_type' => $freshUser['shift_type'] ?: 'Pagi',
            'shift_hours' => $freshUser['shift_hours'] ?: '08:00 - 15:00',
        ];
        $_SESSION['fimura_user'] = $user;
    } catch (Throwable $e) {
        // Gunakan data sesi jika sinkronisasi sementara tidak tersedia
    }

    if ($allowedRoles !== null) {
        if (is_string($allowedRoles)) {
            $roles = $allowedRoles === 'admin' ? ['owner', 'admin'] : [$allowedRoles];
        } else {
            $roles = (array)$allowedRoles;
        }
        if (!in_array($user['role'], $roles, true)) {
            set_flash('Akses ditolak. Peran Anda tidak memiliki izin membuka halaman tersebut.', 'error');
            header('Location: ' . BASE_URL . '/dashboard/index.php');
            exit;
        }
    }
    return $user;
}

function generate_next_code(PDO $pdo, string $table, string $column, string $prefix, int $pad = 3): string
{
    $sql = "SELECT COALESCE(MAX(CAST(SUBSTRING_INDEX({$column}, '-', -1) AS UNSIGNED)), 0) FROM {$table} WHERE {$column} LIKE ?";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$prefix . '-%']);
    $next = ((int)$stmt->fetchColumn()) + 1;

    while (true) {
        $candidate = $prefix . '-' . str_pad((string)$next, $pad, '0', STR_PAD_LEFT);
        $chk = $pdo->prepare("SELECT COUNT(*) FROM {$table} WHERE {$column} = ?");
        $chk->execute([$candidate]);
        if ((int)$chk->fetchColumn() === 0) {
            return $candidate;
        }
        $next++;
    }
}

function slugify(string $text): string
{
    $text = strtolower(trim($text));
    $text = preg_replace('/[^a-z0-9]+/', '-', $text);
    return trim($text, '-') ?: 'kategori';
}
if (session_status() === PHP_SESSION_NONE && !defined('FIMURA_MEDIA')) {
    if (getenv('VERCEL')) {
        require_once __DIR__ . '/session-db.php';
        session_set_save_handler(new FimuraSession(get_db()), true);
        session_set_cookie_params(['path'=>'/', 'secure'=>true, 'httponly'=>true, 'samesite'=>'Lax']);
        ini_set('session.use_strict_mode', '1');
    }
    session_start();
}
