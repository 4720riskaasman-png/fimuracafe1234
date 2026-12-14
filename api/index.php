<?php
$path = parse_url($_SERVER["REQUEST_URI"] ?? "/", PHP_URL_PATH);
$routes = array(
    '' => 'index.php',
    '/' => 'index.php',
    '/admin.php' => 'admin.php',
    '/akun/profil.php' => 'akun/profil.php',
    '/api/notifications.php' => 'app-api/notifications.php',
    '/api/public.php' => 'app-api/public.php',
    '/dashboard' => 'dashboard/index.php',
    '/dashboard/' => 'dashboard/index.php',
    '/dashboard/index.php' => 'dashboard/index.php',
    '/event' => 'event/index.php',
    '/event/' => 'event/index.php',
    '/event/index.php' => 'event/index.php',
    '/galeri' => 'galeri/index.php',
    '/galeri/' => 'galeri/index.php',
    '/galeri/index.php' => 'galeri/index.php',
    '/index.php' => 'index.php',
    '/kasir' => 'kasir/index.php',
    '/kasir/' => 'kasir/index.php',
    '/kasir/index.php' => 'kasir/index.php',
    '/kasir/status.php' => 'kasir/status.php',
    '/kasir/tambah.php' => 'kasir/tambah.php',
    '/kasir/ubah.php' => 'kasir/ubah.php',
    '/laporan' => 'laporan/index.php',
    '/laporan/' => 'laporan/index.php',
    '/laporan/cetak.php' => 'laporan/cetak.php',
    '/laporan/index.php' => 'laporan/index.php',
    '/log' => 'log/index.php',
    '/log/' => 'log/index.php',
    '/log/index.php' => 'log/index.php',
    '/log/saya.php' => 'log/saya.php',
    '/login.php' => 'login.php',
    '/logout.php' => 'logout.php',
    '/meja' => 'meja/index.php',
    '/meja/' => 'meja/index.php',
    '/meja/hapus.php' => 'meja/hapus.php',
    '/meja/index.php' => 'meja/index.php',
    '/meja/status.php' => 'meja/status.php',
    '/meja/tambah.php' => 'meja/tambah.php',
    '/meja/ubah.php' => 'meja/ubah.php',
    '/menu' => 'menu/index.php',
    '/menu/' => 'menu/index.php',
    '/menu/hapus.php' => 'menu/hapus.php',
    '/menu/index.php' => 'menu/index.php',
    '/menu/kategori.php' => 'menu/kategori.php',
    '/menu/tambah.php' => 'menu/tambah.php',
    '/menu/ubah.php' => 'menu/ubah.php',
    '/pesanan' => 'pesanan/index.php',
    '/pesanan/' => 'pesanan/index.php',
    '/pesanan/detail.php' => 'pesanan/detail.php',
    '/pesanan/index.php' => 'pesanan/index.php',
    '/pesanan/status.php' => 'pesanan/status.php',
    '/pesanan/struk.php' => 'pesanan/struk.php',
    '/promo' => 'promo/index.php',
    '/promo/' => 'promo/index.php',
    '/promo/index.php' => 'promo/index.php',
    '/reservasi' => 'reservasi/index.php',
    '/reservasi/' => 'reservasi/index.php',
    '/reservasi/cetak.php' => 'reservasi/cetak.php',
    '/reservasi/index.php' => 'reservasi/index.php',
    '/reservasi/status.php' => 'reservasi/status.php',
    '/shift' => 'shift/index.php',
    '/shift/' => 'shift/index.php',
    '/shift/index.php' => 'shift/index.php',
    '/struk.php' => 'struk.php',
);
$root = dirname(__DIR__);
if (preg_match('~^/uploads/([a-zA-Z0-9_.-]+)$~D', $path, $m)) {
    if (preg_match('/^(bukti|dp)_/', $m[1])) {
        require $root . '/config.php'; require_login();
    } else { define('FIMURA_MEDIA', true); }
    require_once $root . '/config.php';
    $pdo = get_db();
    $pdo->exec('CREATE TABLE IF NOT EXISTS app_uploads (name VARCHAR(255) PRIMARY KEY, mime VARCHAR(80) NOT NULL, content MEDIUMBLOB NOT NULL)');
    $q = $pdo->prepare('SELECT mime,content FROM app_uploads WHERE name=?'); $q->execute([$m[1]]); $row=$q->fetch();
    if (!$row) { http_response_code(404); exit; }
    header('Content-Type: '.$row['mime']); header('X-Content-Type-Options: nosniff'); header('Cache-Control: private, no-store'); echo $row['content']; exit;
}
if (!isset($routes[$path])) { http_response_code(404); exit('Not found'); }
$file=$root.'/'.$routes[$path]; chdir(dirname($file)); require $file;
