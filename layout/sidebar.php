<?php
// layout/sidebar.php - Navigasi Sidebar Terpisah Per Peran (Owner, Admin, Kasir)
$sbRole = $currentUser['role'] ?? 'kasir';
$sbUserName = $currentUser['name'] ?? '';
$sbIsOwner = $sbRole === 'owner';
$sbIsAdmin = $sbRole === 'admin';
$sbActiveNav = $activeNav ?? '';

$sbShiftType = !empty($activeShiftNow['shift_type'])
    ? $activeShiftNow['shift_type']
    : ($currentUser['shift_type'] ?? 'Pagi');
if ($sbShiftType === 'Pagi') {
    $sbShiftHours = '08:00 - 15:00';
} elseif ($sbShiftType === 'Malam') {
    $sbShiftHours = '15:00 - 22:00';
} else {
    $sbShiftHours = $currentUser['shift_hours'] ?? '08:00 - 22:00';
}

$sbNavGroups = [];

if ($sbIsOwner) {
    $sbNavGroups = [
        'Pengawasan Pemilik' => [
            'dashboard' => ['Dashboard Eksekutif', BASE_URL . '/dashboard/index.php'],
            'laporan'   => ['Laporan & Keuangan', BASE_URL . '/laporan/index.php'],
            'log'       => ['Log & Audit Kasir', BASE_URL . '/log/index.php'],
            'shift'     => ['Shift Pagi/Malam & Kas', BASE_URL . '/shift/index.php'],
            'kasir'     => ['Semua Akun & Sandi', BASE_URL . '/kasir/index.php'],
        ],
        'Operasional & Konten' => [
            'pesanan'   => ['Pesanan & Bayar', BASE_URL . '/pesanan/index.php'],
            'reservasi' => ['Reservasi & Check-in', BASE_URL . '/reservasi/index.php'],
            'meja'      => ['Data Meja', BASE_URL . '/meja/index.php'],
            'menu'      => ['Menu & Kategori', BASE_URL . '/menu/index.php'],
            'event'     => ['Jadwal Event', BASE_URL . '/event/index.php'],
            'promo'     => ['Promo & Voucher', BASE_URL . '/promo/index.php'],
            'galeri'    => ['Galeri Foto Cafe', BASE_URL . '/galeri/index.php'],
        ],
        'Pengaturan' => [
            'profil'    => ['Profil & Kata Sandi', BASE_URL . '/akun/profil.php'],
        ],
    ];
} elseif ($sbIsAdmin) {
    $sbNavGroups = [
        'Utama' => [
            'dashboard' => ['Dashboard Admin', BASE_URL . '/dashboard/index.php'],
            'pesanan'   => ['Pesanan & Bayar', BASE_URL . '/pesanan/index.php'],
            'reservasi' => ['Reservasi & Check-in', BASE_URL . '/reservasi/index.php'],
            'meja'      => ['Data Meja', BASE_URL . '/meja/index.php'],
        ],
        'Konten & Promosi' => [
            'menu'      => ['Menu & Kategori', BASE_URL . '/menu/index.php'],
            'event'     => ['Jadwal Event', BASE_URL . '/event/index.php'],
            'promo'     => ['Promo & Voucher', BASE_URL . '/promo/index.php'],
            'galeri'    => ['Galeri Foto Cafe', BASE_URL . '/galeri/index.php'],
        ],
        'Tim & Pengawasan' => [
            'shift'     => ['Rekap Shift Kasir', BASE_URL . '/shift/index.php'],
            'log'       => ['Log Aktivitas', BASE_URL . '/log/index.php'],
            'kasir'     => ['Kelola Akun Kasir', BASE_URL . '/kasir/index.php'],
            'laporan'   => ['Laporan Penjualan', BASE_URL . '/laporan/index.php'],
            'profil'    => ['Profil & Kata Sandi', BASE_URL . '/akun/profil.php'],
        ],
    ];
} else {
    // Kasir: operasional harian + Riwayat Saya (read-only) + Ganti Kata Sandi (nama & email dikunci)
    $sbNavGroups = [
        'Operasional Kasir' => [
            'dashboard'    => ['Dashboard Kasir', BASE_URL . '/dashboard/index.php'],
            'shift'        => ['Shift & Setor Kas', BASE_URL . '/shift/index.php'],
            'pesanan'      => ['Pesanan & Bayar', BASE_URL . '/pesanan/index.php'],
            'reservasi'    => ['Reservasi & Check-in', BASE_URL . '/reservasi/index.php'],
            'meja'         => ['Status Meja', BASE_URL . '/meja/index.php'],
            'riwayat_saya' => ['Riwayat Kerja Saya', BASE_URL . '/log/saya.php'],
        ],
        'Keamanan Akun' => [
            'profil'       => ['Ganti Kata Sandi', BASE_URL . '/akun/profil.php'],
        ],
    ];
}
?>
<aside class="admin-sidebar no-print">
  <div style="padding:4px 8px 14px; border-bottom:1px solid rgba(255,255,255,0.12); margin-bottom:8px; display:flex; align-items:center; gap:10px;">
    <img src="<?= BASE_URL ?>/assets/img/logo-fimura-light.svg" alt="Logo Fimura" style="width:36px; height:36px; flex-shrink:0;" />
    <div style="min-width:0;">
      <div class="serif" style="font-size:17px; font-weight:700; color:#FAF6F0; line-height:1.15; white-space:nowrap; overflow:hidden; text-overflow:ellipsis;">
        <?= e($sbUserName) ?>
      </div>
      <div style="font-size:11px; color:#C7B9AA; margin-top:3px; display:flex; flex-wrap:wrap; gap:4px; align-items:center;">
        <span class="badge <?= role_badge_class($sbRole) ?>"><?= e(role_label($sbRole)) ?></span>
        <?php if (!empty($sbShiftType) && $sbShiftType !== 'Fleksibel'): ?>
          <span style="color:#E7D8C5;">Shift <?= e($sbShiftType) ?></span>
        <?php endif; ?>
      </div>
    </div>
  </div>

  <?php foreach ($sbNavGroups as $sbGroupTitle => $sbItems): ?>
    <div class="sidebar-group-label"><?= e($sbGroupTitle) ?></div>
    <?php foreach ($sbItems as $sbKey => $sbItem):
      $sbLabel = $sbItem[0];
      $sbHref = $sbItem[1];
    ?>
      <a href="<?= $sbHref ?>" class="admin-tab <?= $sbActiveNav === $sbKey ? 'active' : '' ?>" style="text-decoration:none; display:block;">
        <?= e($sbLabel) ?>
      </a>
    <?php endforeach; ?>
  <?php endforeach; ?>

  <div style="margin-top:14px; padding:10px 12px; border-radius:10px; background:rgba(255,255,255,0.06); font-size:11.5px; color:#C7B9AA; line-height:1.5;">
    <?php if ($sbIsOwner): ?>
      <strong>Akses Pemilik Cafe:</strong> Pengawasan penuh keuangan, audit selisih kasir, seluruh log, akun dan sandi staf.
    <?php elseif ($sbIsAdmin): ?>
      <strong>Akses Admin:</strong> Kelola menu, event, promo, galeri, data meja, operasional harian, dan pantau shift kasir.
    <?php else: ?>
      <strong>Akses Kasir (Shift <?= e($sbShiftType) ?>):</strong> <?= e($sbShiftHours) ?>. Hanya memegang menu operasional harian dan ganti kata sandi.
    <?php endif; ?>
  </div>
</aside>