<?php
// layout/header.php - Header Dashboard + Lonceng Notifikasi Real-Time
$currentUser = $currentUser ?? require_login();
$pageTitle = $pageTitle ?? 'Dashboard | Fimura Cafe';
$activeNav = $activeNav ?? 'dashboard';
$flash = get_flash();
$headerPdo = get_db();

$notifRole = $currentUser['role'];
$unreadNotifStmt = $headerPdo->prepare('SELECT COUNT(*) FROM notifications WHERE FIND_IN_SET(?, target_roles) > 0 AND is_read = 0');
$unreadNotifStmt->execute([$notifRole]);
$unreadNotifCount = (int)$unreadNotifStmt->fetchColumn();

$recentNotifStmt = $headerPdo->prepare('SELECT id, title, message, link, type, is_read, created_at FROM notifications WHERE FIND_IN_SET(?, target_roles) > 0 ORDER BY is_read ASC, id DESC LIMIT 12');
$recentNotifStmt->execute([$notifRole]);
$recentNotifs = $recentNotifStmt->fetchAll();

$activeShiftNow = get_active_shift($headerPdo, (int)$currentUser['id']);
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title><?= e($pageTitle) ?></title>
  <link rel="icon" type="image/svg+xml" href="<?= BASE_URL ?>/assets/img/logo-fimura.svg" />
  <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/style.css?v=20261205" />
</head>
<body>
  <header class="topbar no-print">
    <div class="topbar-inner">
      <a href="<?= BASE_URL ?>/dashboard/index.php" class="brand">
        <img src="<?= BASE_URL ?>/assets/img/logo-fimura.svg" alt="Logo Fimura Cafe" class="brand-logo" />
        <span class="brand-name serif">Fimura Cafe</span>
        <span class="badge <?= role_badge_class($currentUser['role']) ?>" style="margin-left:4px;"><?= e(role_label($currentUser['role'])) ?></span>
      </a>

      <div class="nav-actions">
        <?php if ($activeShiftNow): ?>
          <a href="<?= BASE_URL ?>/shift/index.php" class="badge b-green" style="text-decoration:none; padding:6px 11px;">
            Shift <?= e($activeShiftNow['shift_type']) ?> Aktif
          </a>
        <?php endif; ?>

        <!-- LONCENG NOTIFIKASI -->
        <div class="notif-wrap" id="notif-wrap">
          <button type="button" class="bell-btn" id="btn-bell" aria-label="Notifikasi" title="Notifikasi">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
              <path d="M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9"></path>
              <path d="M13.73 21a2 2 0 0 1-3.46 0"></path>
            </svg>
            <span class="bell-badge <?= $unreadNotifCount > 0 ? '' : 'hidden' ?>" id="bell-count"><?= $unreadNotifCount > 99 ? '99+' : $unreadNotifCount ?></span>
          </button>

          <div class="notif-dropdown" id="notif-dropdown">
            <div class="notif-head">
              <strong>Notifikasi</strong>
              <button type="button" class="notif-mark-all" id="btn-notif-read-all">Tandai semua dibaca</button>
            </div>
            <div class="notif-list" id="notif-list">
              <?php if (!$recentNotifs): ?>
                <div class="notif-empty">Belum ada notifikasi baru.</div>
              <?php else: ?>
                <?php foreach ($recentNotifs as $n): ?>
                  <a href="<?= BASE_URL . e($n['link']) ?>" class="notif-item <?= $n['is_read'] ? '' : 'unread' ?>" data-nid="<?= (int)$n['id'] ?>">
                    <div class="notif-item-title">
                      <span><?= e($n['title']) ?></span>
                      <?php if (!$n['is_read']): ?><span class="notif-dot"></span><?php endif; ?>
                    </div>
                    <div class="notif-item-msg"><?= e($n['message']) ?></div>
                    <div class="notif-item-time"><?= date('d/m H:i', strtotime($n['created_at'])) ?></div>
                  </a>
                <?php endforeach; ?>
              <?php endif; ?>
            </div>
          </div>
        </div>

        <a href="<?= BASE_URL ?>/akun/profil.php" class="btn btn-sm"><?= $currentUser['role'] === 'kasir' ? 'Ganti Sandi' : 'Profil & Sandi' ?></a>
        <a href="<?= BASE_URL ?>/index.php" class="btn btn-sm">Beranda</a>
        <a href="<?= BASE_URL ?>/logout.php" class="btn btn-danger btn-sm">Keluar</a>
      </div>
    </div>
  </header>

  <main class="admin-wrap">
    <?php if ($flash): ?>
      <div class="no-print" style="margin-bottom:16px; padding:12px 16px; border-radius:12px; background:<?= $flash['type'] === 'error' ? 'var(--red-bg)' : 'var(--green-bg)' ?>; color:<?= $flash['type'] === 'error' ? 'var(--red-ink)' : 'var(--green-ink)' ?>; font-size:13px; font-weight:600;">
        <?= e($flash['msg']) ?>
      </div>
    <?php endif; ?>

    <div class="admin-layout">
      <?php require __DIR__ . '/sidebar.php'; ?>
      <div>