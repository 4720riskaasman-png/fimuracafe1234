<?php
// log/index.php - Log Aktivitas, Riwayat Lengkap & Catatan Kesalahan Kasir (Owner & Admin)
require_once __DIR__ . '/../config.php';
$currentUser = require_login(['owner', 'admin']);
$pdo = get_db();

// Form pencatatan temuan/kesalahan kasir oleh Owner / Admin
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['op'] ?? '') === 'add_audit') {
    $staffId = (int)($_POST['staff_id'] ?? 0);
    $targetCode = strtoupper(trim($_POST['target_code'] ?? ''));
    $severity = in_array($_POST['severity'] ?? '', ['warning', 'danger', 'info'], true) ? $_POST['severity'] : 'danger';
    $detail = trim($_POST['description'] ?? '');

    if ($detail !== '') {
        $staffName = 'Umum';
        $staffRole = 'kasir';
        $staffShift = '-';
        if ($staffId > 0) {
            $st = $pdo->prepare('SELECT id, name, role, shift_type FROM users WHERE id = ?');
            $st->execute([$staffId]);
            $uRow = $st->fetch();
            if ($uRow) {
                $staffName = $uRow['name'];
                $staffRole = $uRow['role'];
                $staffShift = 'Shift ' . $uRow['shift_type'];
            }
        }
        $desc = "[Catatan Audit oleh {$currentUser['name']}] {$detail}";
        $pdo->prepare('
            INSERT INTO activity_logs (user_id, user_name, user_role, shift_label, action_type, target_code, description, severity, ip_address)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)
        ')->execute([$staffId ?: null, $staffName, $staffRole, $staffShift, 'TEMUAN_KESALAHAN', $targetCode, $desc, $severity, $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1']);

        create_notification(
            $pdo,
            'owner,admin',
            'Catatan Audit Kasir: ' . $staffName,
            $detail . ($targetCode ? " ({$targetCode})" : ''),
            '/log/index.php?severity=danger',
            'alert'
        );
        set_flash('Catatan temuan / kesalahan kasir berhasil disimpan ke riwayat log.');
    }
    header('Location: ' . BASE_URL . '/log/index.php');
    exit;
}

$filterUser = (int)($_GET['user_id'] ?? 0);
$filterSev = trim($_GET['severity'] ?? 'semua');
$q = trim($_GET['q'] ?? '');

$where = [];
$params = [];

if ($filterUser > 0) {
    $where[] = 'user_id = ?';
    $params[] = $filterUser;
}
if ($filterSev === 'masalah') {
    $where[] = "severity IN ('warning', 'danger')";
} elseif (in_array($filterSev, ['info', 'warning', 'danger'], true)) {
    $where[] = 'severity = ?';
    $params[] = $filterSev;
}
if ($q !== '') {
    $where[] = '(user_name LIKE ? OR action_type LIKE ? OR target_code LIKE ? OR description LIKE ?)';
    $like = '%' . $q . '%';
    array_push($params, $like, $like, $like, $like);
}

$sql = 'SELECT * FROM activity_logs';
if ($where) {
    $sql .= ' WHERE ' . implode(' AND ', $where);
}
$sql .= ' ORDER BY created_at DESC, id DESC LIMIT 150';
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$logs = $stmt->fetchAll();

$allUsers = $pdo->query('SELECT id, name, role, shift_type FROM users ORDER BY FIELD(role, "owner","admin","kasir"), id ASC')->fetchAll();

$totalLogs = (int)$pdo->query('SELECT COUNT(*) FROM activity_logs')->fetchColumn();
$alertLogs = (int)$pdo->query("SELECT COUNT(*) FROM activity_logs WHERE severity IN ('warning','danger')")->fetchColumn();

$pageTitle = 'Log Aktivitas & Audit Kesalahan - Fimura Cafe';
$activeNav = 'log';
require __DIR__ . '/../layout/header.php';
?>

<div class="kpi-grid" style="grid-template-columns:repeat(3,1fr);">
  <div class="kpi-card">
    <div class="kpi-label">Total Riwayat Tercatat</div>
    <div class="kpi-val serif"><?= $totalLogs ?> Log</div>
    <div class="kpi-sub">Login, sandi, shift, pesanan &amp; perubahan data</div>
  </div>
  <div class="kpi-card">
    <div class="kpi-label">Temuan Kesalahan &amp; Selisih</div>
    <div class="kpi-val serif" style="color:<?= $alertLogs > 0 ? 'var(--red-ink)' : 'var(--green-ink)' ?>;"><?= $alertLogs ?> Catatan</div>
    <div class="kpi-sub">Selisih kas, login gagal &amp; koreksi transaksi</div>
  </div>
  <div class="kpi-card">
    <div class="kpi-label">Status Pengawasan</div>
    <div class="kpi-val serif"><?= e(role_label($currentUser['role'])) ?></div>
    <div class="kpi-sub">Akses penuh pelacakan staf &amp; kasir</div>
  </div>
</div>

<!-- FORM CATAT KESALAHAN / KOREKSI KASIR -->
<div class="panel" style="margin-bottom:20px;">
  <h2 class="serif" style="font-size:22px;">Catat Temuan Kesalahan / Koreksi Transaksi</h2>
  <p style="font-size:13px; color:var(--ink-muted); margin-top:4px;">
    Jika ditemukan salah hitung, salah verifikasi pembayaran, atau kesalahan operasional kasir, catat di sini agar tersimpan di riwayat audit.
  </p>
  <form method="POST" class="form-grid" style="margin-top:12px;">
    <input type="hidden" name="op" value="add_audit" />
    <div class="field">
      <label>Staf / Kasir Terkait</label>
      <select name="staff_id" required>
        <?php foreach ($allUsers as $u): ?>
          <option value="<?= (int)$u['id'] ?>"><?= e($u['name']) ?> (<?= e(role_label($u['role'])) ?> - Shift <?= e($u['shift_type']) ?>)</option>
        <?php endforeach; ?>
      </select>
    </div>
    <div class="field">
      <label>Kode Pesanan / Shift (Opsional)</label>
      <input name="target_code" placeholder="Contoh: ORD-005 atau SHF-2" />
    </div>
    <div class="field">
      <label>Tingkat Temuan</label>
      <select name="severity">
        <option value="danger">Kesalahan / Selisih Kas</option>
        <option value="warning">Peringatan Operasional</option>
        <option value="info">Catatan Koreksi Biasa</option>
      </select>
    </div>
    <div class="field">
      <label>Keterangan Detail Kesalahan</label>
      <input name="description" required placeholder="Contoh: Salah memberi kembalian Rp 10.000 pada transaksi ORD-004" />
    </div>
    <div class="field full">
      <button type="submit" class="btn btn-solid btn-sm">Simpan ke Log Audit</button>
    </div>
  </form>
</div>

<!-- TABEL LOG LENGKAP -->
<div class="panel">
  <div style="display:flex; flex-wrap:wrap; justify-content:space-between; align-items:flex-end; gap:12px; margin-bottom:14px;">
    <div>
      <h1 class="serif" style="font-size:25px;">Riwayat &amp; Log Aktivitas Sistem</h1>
      <p style="font-size:13px; color:var(--ink-muted);">Menampilkan seluruh aktivitas akun, perubahan kata sandi, shift, dan transaksi.</p>
    </div>
    <form method="GET" style="display:flex; flex-wrap:wrap; gap:8px; align-items:center;">
      <select name="user_id" class="search-input" style="min-width:160px;">
        <option value="0">Semua Staf</option>
        <?php foreach ($allUsers as $u): ?>
          <option value="<?= (int)$u['id'] ?>" <?= $filterUser === (int)$u['id'] ? 'selected' : '' ?>><?= e($u['name']) ?></option>
        <?php endforeach; ?>
      </select>
      <select name="severity" class="search-input" style="min-width:150px;">
        <option value="semua" <?= $filterSev === 'semua' ? 'selected' : '' ?>>Semua Tingkat</option>
        <option value="masalah" <?= $filterSev === 'masalah' ? 'selected' : '' ?>>Kesalahan &amp; Peringatan</option>
        <option value="danger" <?= $filterSev === 'danger' ? 'selected' : '' ?>>Kesalahan / Selisih</option>
        <option value="warning" <?= $filterSev === 'warning' ? 'selected' : '' ?>>Peringatan</option>
        <option value="info" <?= $filterSev === 'info' ? 'selected' : '' ?>>Aktivitas Normal</option>
      </select>
      <input type="text" name="q" value="<?= e($q) ?>" class="search-input" style="min-width:160px;" placeholder="Cari kode / detail..." />
      <button type="submit" class="btn btn-solid btn-sm">Filter</button>
    </form>
  </div>

  <div class="data-table-wrap">
    <table class="data-table">
      <thead>
        <tr>
          <th>Waktu</th>
          <th>Pengguna &amp; Shift</th>
          <th>Aksi</th>
          <th>Target</th>
          <th>Detail Riwayat</th>
          <th>Tingkat</th>
        </tr>
      </thead>
      <tbody>
        <?php if (!$logs): ?>
          <tr><td colspan="6" style="color:var(--ink-muted);">Tidak ada log yang cocok dengan filter.</td></tr>
        <?php else: ?>
          <?php foreach ($logs as $l): ?>
            <tr>
              <td style="white-space:nowrap; font-size:12px; color:var(--ink-muted);"><?= date('d/m/Y H:i', strtotime($l['created_at'])) ?></td>
              <td>
                <strong><?= e($l['user_name']) ?></strong>
                <div style="font-size:11.5px; color:var(--ink-muted);"><?= e(role_label($l['user_role'])) ?> &bull; <?= e($l['shift_label']) ?></div>
              </td>
              <td><span class="badge b-muted"><?= e($l['action_type']) ?></span></td>
              <td><strong><?= e($l['target_code'] ?: '-') ?></strong></td>
              <td style="font-size:12.5px; max-width:360px;"><?= e($l['description']) ?></td>
              <td>
                <?php
                  $sevLabel = $l['severity'] === 'danger' ? 'Kesalahan' : ($l['severity'] === 'warning' ? 'Peringatan' : 'Normal');
                ?>
                <span class="badge <?= badge_class($l['severity']) ?>"><?= $sevLabel ?></span>
              </td>
            </tr>
          <?php endforeach; ?>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>

<?php require __DIR__ . '/../layout/footer.php'; ?>
