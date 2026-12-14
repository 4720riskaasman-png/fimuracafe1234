<?php
// shift/index.php - Manajemen Shift Pagi/Malam, Jam Masuk/Keluar & Audit Selisih Kas
require_once __DIR__ . '/../config.php';
$currentUser = require_login();
$pdo = get_db();

$role = $currentUser['role'];
$isOwner = $role === 'owner';
$isManager = in_array($role, ['owner', 'admin'], true);
$uid = (int)$currentUser['id'];

// Helper menghitung penjualan Lunas selama sesi shift berlangsung
function compute_shift_sales(PDO $pdo, array $shift): array
{
    $endExpr = $shift['clock_out'] ?: date('Y-m-d H:i:s');
    // Hitung transaksi Lunas yang ditangani user ini atau tercatat pada shift_session_id ini selama rentang shift
    $stmt = $pdo->prepare("
        SELECT
            COALESCE(SUM(CASE WHEN payment_method = 'Tunai' THEN total_amount ELSE 0 END), 0) AS cash_sales,
            COALESCE(SUM(CASE WHEN payment_method <> 'Tunai' THEN total_amount ELSE 0 END), 0) AS noncash_sales,
            COUNT(*) AS order_count
        FROM orders
        WHERE payment_status = 'Lunas'
          AND (
              shift_session_id = ?
              OR (handled_by = ? AND updated_at BETWEEN ? AND ?)
          )
    ");
    $stmt->execute([(int)$shift['id'], (int)$shift['user_id'], $shift['clock_in'], $endExpr]);
    $row = $stmt->fetch() ?: [];
    return [
        'cash_sales' => (int)($row['cash_sales'] ?? 0),
        'noncash_sales' => (int)($row['noncash_sales'] ?? 0),
        'order_count' => (int)($row['order_count'] ?? 0),
    ];
}

// Proses Mulai Shift / Tutup Shift
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $op = trim($_POST['op'] ?? '');
    if ($op === 'clock_in') {
        $existing = get_active_shift($pdo, $uid);
        if ($existing) {
            set_flash('Anda masih memiliki shift aktif. Tutup shift terlebih dahulu sebelum membuka yang baru.', 'error');
        } else {
            // Hanya Pemilik Cafe yang dapat memilih shift bebas; Admin & Kasir otomatis mengikuti jadwal shift dari Pemilik Cafe
            if ($isOwner) {
                $shiftType = in_array($_POST['shift_type'] ?? '', ['Pagi', 'Malam', 'Fleksibel'], true)
                    ? $_POST['shift_type']
                    : ($currentUser['shift_type'] ?? 'Fleksibel');
            } else {
                $shiftType = $currentUser['shift_type'] ?: 'Pagi';
            }
            $openingCash = max(0, (int)($_POST['opening_cash'] ?? 200000));
            $notes = trim($_POST['notes'] ?? '');
            $pdo->prepare("
                INSERT INTO shift_sessions (user_id, shift_type, clock_in, opening_cash, notes, status)
                VALUES (?, ?, NOW(), ?, ?, 'Aktif')
            ")->execute([$uid, $shiftType, $openingCash, $notes]);
            $shiftId = (int)$pdo->lastInsertId();

            log_activity(
                $pdo,
                $currentUser,
                'MULAI_SHIFT',
                "{$currentUser['name']} memulai Shift {$shiftType} pada " . date('d/m/Y H:i') . " dengan modal kas awal " . rp($openingCash) . '.',
                'SHF-' . $shiftId,
                'info'
            );
            create_notification(
                $pdo,
                'owner,admin',
                "Shift {$shiftType} Dimulai",
                "{$currentUser['name']} masuk Shift {$shiftType} pukul " . date('H:i') . " (Modal kas " . rp($openingCash) . ').',
                '/shift/index.php',
                'shift'
            );
            set_flash("Shift {$shiftType} berhasil dimulai. Selamat bertugas!");
        }
        header('Location: ' . BASE_URL . '/shift/index.php');
        exit;
    }

    if ($op === 'clock_out') {
        $shiftId = (int)($_POST['shift_id'] ?? 0);
        $reportedCash = max(0, (int)($_POST['reported_cash'] ?? 0));
        $notes = trim($_POST['notes'] ?? '');

        $stmt = $pdo->prepare("SELECT * FROM shift_sessions WHERE id = ? AND status = 'Aktif'");
        $stmt->execute([$shiftId]);
        $shift = $stmt->fetch();

        if ($shift && ($isManager || (int)$shift['user_id'] === $uid)) {
            $sales = compute_shift_sales($pdo, $shift);
            $expectedDrawer = (int)$shift['opening_cash'] + $sales['cash_sales'];
            $discrepancy = $reportedCash - $expectedDrawer;
            $status = ($discrepancy === 0) ? 'Selesai' : 'Selisih';

            $pdo->prepare('
                UPDATE shift_sessions
                SET clock_out = NOW(),
                    system_cash_sales = ?,
                    system_noncash_sales = ?,
                    reported_cash = ?,
                    discrepancy = ?,
                    notes = ?,
                    status = ?
                WHERE id = ?
            ')->execute([
                $sales['cash_sales'],
                $sales['noncash_sales'],
                $reportedCash,
                $discrepancy,
                $notes,
                $status,
                $shiftId,
            ]);

            $severity = $discrepancy === 0 ? 'info' : 'danger';
            $actionType = $discrepancy === 0 ? 'TUTUP_SHIFT' : 'SELISIH_KAS_SHIFT';
            $desc = "Tutup Shift {$shift['shift_type']} (SHF-{$shiftId}): Penjualan Tunai " . rp($sales['cash_sales'])
                . ", Non-Tunai " . rp($sales['noncash_sales'])
                . ", Seharusnya di laci " . rp($expectedDrawer)
                . ", Disetor fisik " . rp($reportedCash)
                . ", Selisih " . rp($discrepancy)
                . ($notes !== '' ? " - Catatan: {$notes}" : '');

            log_activity($pdo, $currentUser, $actionType, $desc, 'SHF-' . $shiftId, $severity);

            if ($discrepancy !== 0) {
                create_notification(
                    $pdo,
                    'owner,admin',
                    'Selisih Kas Terdeteksi (Shift ' . $shift['shift_type'] . ')',
                    "{$currentUser['name']} menutup shift dengan selisih " . rp($discrepancy) . '. Perlu audit segera.',
                    '/shift/index.php?filter=Selisih',
                    'alert'
                );
                set_flash("Shift ditutup dengan catatan SELISIH kas " . rp($discrepancy) . ". Tercatat otomatis pada Log Audit & notifikasi Pemilik.", 'error');
            } else {
                set_flash("Shift {$shift['shift_type']} berhasil ditutup. Kas sesuai perhitungan sistem!");
            }
        }
        header('Location: ' . BASE_URL . '/shift/index.php');
        exit;
    }
}

$activeShift = get_active_shift($pdo, $uid);
$activeSales = $activeShift ? compute_shift_sales($pdo, $activeShift) : null;

$filter = trim($_GET['filter'] ?? 'Semua');
$where = [];
$params = [];

if (!$isManager) {
    $where[] = 's.user_id = ?';
    $params[] = $uid;
}
if ($filter === 'Pagi' || $filter === 'Malam') {
    $where[] = 's.shift_type = ?';
    $params[] = $filter;
} elseif ($filter === 'Selisih') {
    $where[] = "s.status = 'Selisih'";
} elseif ($filter === 'Aktif') {
    $where[] = "s.status = 'Aktif'";
}

$sql = '
    SELECT s.*, u.name AS user_name, u.role AS user_role, u.shift_hours
    FROM shift_sessions s
    JOIN users u ON u.id = s.user_id
';
if ($where) {
    $sql .= ' WHERE ' . implode(' AND ', $where);
}
$sql .= ' ORDER BY s.clock_in DESC LIMIT 60';
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$sessions = $stmt->fetchAll();

// Ringkasan kasir aktif sekarang
$currentlyActive = $pdo->query("
    SELECT s.shift_type, s.clock_in, u.name, u.role
    FROM shift_sessions s
    JOIN users u ON u.id = s.user_id
    WHERE s.status = 'Aktif'
    ORDER BY s.clock_in DESC
")->fetchAll();

$selisihCount = (int)$pdo->query("SELECT COUNT(*) FROM shift_sessions WHERE status = 'Selisih'")->fetchColumn();

$pageTitle = 'Shift Pagi / Malam & Audit Kas - Fimura Cafe';
$activeNav = 'shift';
require __DIR__ . '/../layout/header.php';
?>

<div class="grid-2" style="margin-bottom:20px;">
  <!-- KARTU KONTROL SHIFT SAYA -->
  <div class="panel">
    <div style="display:flex; flex-wrap:wrap; justify-content:space-between; align-items:flex-start; gap:10px;">
      <div>
        <h1 class="serif" style="font-size:24px;">Kontrol Shift Tugas</h1>
        <p style="font-size:13px; color:var(--ink-muted); margin-top:4px;">
          Jadwal Anda: <strong>Shift <?= e($currentUser['shift_type'] ?? 'Pagi') ?></strong> (<?= e($currentUser['shift_hours'] ?? '08:00 - 15:00') ?>)
        </p>
      </div>
      <?php if ($isOwner): ?>
        <a href="<?= BASE_URL ?>/kasir/index.php" class="btn btn-sm">Atur Jadwal Shift Staf &rarr;</a>
      <?php endif; ?>
    </div>

    <?php if (!$activeShift): ?>
      <form method="POST" class="form-grid" style="margin-top:14px;">
        <input type="hidden" name="op" value="clock_in" />
        <div class="field">
          <label><?= $isOwner ? 'Pilih Shift' : 'Shift Tugas (Ditetapkan Pemilik Cafe)' ?></label>
          <?php if ($isOwner): ?>
            <select name="shift_type">
              <option value="Pagi" <?= ($currentUser['shift_type'] ?? '') === 'Pagi' ? 'selected' : '' ?>>Shift Pagi (08:00 - 15:00)</option>
              <option value="Malam" <?= ($currentUser['shift_type'] ?? '') === 'Malam' ? 'selected' : '' ?>>Shift Malam (15:00 - 22:00)</option>
              <option value="Fleksibel" <?= ($currentUser['shift_type'] ?? '') === 'Fleksibel' ? 'selected' : '' ?>>Fleksibel / Pengawasan</option>
            </select>
          <?php else: ?>
            <input value="Shift <?= e($currentUser['shift_type'] ?? 'Pagi') ?> (<?= e($currentUser['shift_hours'] ?? '08:00 - 15:00') ?>)" disabled />
          <?php endif; ?>
        </div>
        <div class="field">
          <label>Modal Kas Laci Awal (Rp)</label>
          <input type="number" name="opening_cash" min="0" step="1000" value="200000" required />
        </div>
        <div class="field full">
          <label>Catatan Masuk Shift (Opsional)</label>
          <input name="notes" placeholder="Contoh: Laci kas awal sudah dihitung bersama shift sebelumnya" />
        </div>
        <div class="field full">
          <button type="submit" class="btn btn-solid">Mulai Shift Sekarang (Clock-In)</button>
        </div>
      </form>
    <?php else:
      $expectedNow = (int)$activeShift['opening_cash'] + $activeSales['cash_sales'];
    ?>
      <div style="margin-top:14px; padding:14px; border-radius:12px; background:var(--green-bg); color:var(--green-ink); font-size:13px;">
        <strong>Shift <?= e($activeShift['shift_type']) ?> Sedang Aktif</strong><br/>
        Masuk pukul: <strong><?= date('d/m/Y H:i', strtotime($activeShift['clock_in'])) ?> WITA</strong> &bull;
        Transaksi ditangani: <strong><?= $activeSales['order_count'] ?> pesanan</strong>
      </div>

      <div style="display:grid; grid-template-columns:repeat(3,1fr); gap:10px; margin-top:12px;">
        <div class="table-tile">
          <span style="font-size:11px; color:var(--ink-muted);">MODAL AWAL</span>
          <strong><?= rp($activeShift['opening_cash']) ?></strong>
        </div>
        <div class="table-tile">
          <span style="font-size:11px; color:var(--ink-muted);">TUNAI LUNAS</span>
          <strong><?= rp($activeSales['cash_sales']) ?></strong>
        </div>
        <div class="table-tile">
          <span style="font-size:11px; color:var(--ink-muted);">QRIS / TRANSFER</span>
          <strong><?= rp($activeSales['noncash_sales']) ?></strong>
        </div>
      </div>

      <div style="margin-top:10px; font-size:13px; color:var(--ink-muted);">
        Total kas fisik seharusnya di laci: <strong style="color:var(--ink);"><?= rp($expectedNow) ?></strong>
      </div>

      <form method="POST" class="form-grid" style="margin-top:12px;" onsubmit="return confirm('Tutup shift sekarang dan catat setoran kas fisik?')">
        <input type="hidden" name="op" value="clock_out" />
        <input type="hidden" name="shift_id" value="<?= (int)$activeShift['id'] ?>" />
        <div class="field">
          <label>Jumlah Uang Fisik di Laci (Rp)</label>
          <input type="number" name="reported_cash" min="0" step="500" value="<?= $expectedNow ?>" required />
        </div>
        <div class="field">
          <label>Catatan Penutupan / Penjelasan Selisih</label>
          <input name="notes" placeholder="Wajib diisi jika ada selisih kas" />
        </div>
        <div class="field full">
          <button type="submit" class="btn btn-accent">Tutup Shift &amp; Setor Kas (Clock-Out)</button>
        </div>
      </form>
    <?php endif; ?>
  </div>

  <!-- STATUS BERTUGAS SAAT INI -->
  <div class="panel">
    <h2 class="serif" style="font-size:22px;">Staf Sedang Bertugas</h2>
    <p style="font-size:13px; color:var(--ink-muted); margin-top:4px;">
      Memantau langsung siapa yang sedang bertugas pada Shift Pagi (08:00–15:00) atau Shift Malam (15:00–22:00).
    </p>

    <?php if (!$currentlyActive): ?>
      <div class="list-card" style="margin-top:14px;">
        <span style="font-size:13px; color:var(--ink-muted);">Belum ada staf yang menekan Mulai Shift saat ini.</span>
      </div>
    <?php else: ?>
      <?php foreach ($currentlyActive as $ca): ?>
        <div class="list-card">
          <div>
            <strong><?= e($ca['name']) ?></strong>
            <span class="badge <?= role_badge_class($ca['role']) ?>"><?= e(role_label($ca['role'])) ?></span>
            <div style="font-size:12px; color:var(--ink-muted); margin-top:3px;">
              Masuk pukul <?= date('d/m/Y H:i', strtotime($ca['clock_in'])) ?> WITA
            </div>
          </div>
          <span class="badge b-green">Shift <?= e($ca['shift_type']) ?> Aktif</span>
        </div>
      <?php endforeach; ?>
    <?php endif; ?>

    <?php if ($isManager): ?>
      <div style="margin-top:16px; padding:12px 14px; border-radius:12px; background:<?= $selisihCount > 0 ? 'var(--red-bg)' : 'var(--surface-alt)' ?>; color:<?= $selisihCount > 0 ? 'var(--red-ink)' : 'var(--ink-muted)' ?>; font-size:12.5px;">
        <?php if ($selisihCount > 0): ?>
          <strong>Perhatian Audit:</strong> Ditemukan <strong><?= $selisihCount ?></strong> sesi shift dengan selisih perhitungan kas. Gunakan filter <em>Ada Selisih</em> di bawah untuk melacak kasir dan jam kejadiannya.
        <?php else: ?>
          Seluruh penutupan shift sejauh ini sesuai tanpa selisih kas.
        <?php endif; ?>
      </div>
    <?php endif; ?>
  </div>
</div>

<!-- TABEL RIWAYAT SHIFT -->
<div class="panel">
  <div style="display:flex; flex-wrap:wrap; justify-content:space-between; align-items:center; gap:10px;">
    <div>
      <h2 class="serif" style="font-size:24px;">Riwayat Shift &amp; Rekap Penjualan Kasir</h2>
      <p style="font-size:13px; color:var(--ink-muted);">Setiap jam masuk, jam keluar, total penjualan, dan selisih kas tercatat permanen untuk audit.</p>
    </div>
    <div class="cat-bar">
      <?php foreach (['Semua', 'Pagi', 'Malam', 'Aktif', 'Selisih'] as $f): ?>
        <a href="?filter=<?= urlencode($f) ?>" class="cat-pill <?= $filter === $f ? 'active' : '' ?>" style="text-decoration:none;"><?= e($f === 'Selisih' ? 'Ada Selisih' : $f) ?></a>
      <?php endforeach; ?>
    </div>
  </div>

  <div class="data-table-wrap">
    <table class="data-table">
      <thead>
        <tr>
          <th>Kode</th>
          <th>Staf / Kasir</th>
          <th>Shift</th>
          <th>Jam Masuk – Keluar</th>
          <th>Tunai Sistem</th>
          <th>Non-Tunai</th>
          <th>Setor Fisik</th>
          <th>Selisih</th>
          <th>Status</th>
        </tr>
      </thead>
      <tbody>
        <?php if (!$sessions): ?>
          <tr><td colspan="9" style="color:var(--ink-muted);">Belum ada riwayat shift untuk filter ini.</td></tr>
        <?php else: ?>
          <?php foreach ($sessions as $s): ?>
            <tr>
              <td><strong>SHF-<?= (int)$s['id'] ?></strong></td>
              <td>
                <strong><?= e($s['user_name']) ?></strong>
                <div style="font-size:11.5px; color:var(--ink-muted);"><?= e(role_label($s['user_role'])) ?></div>
              </td>
              <td><span class="badge <?= badge_class($s['shift_type']) ?>">Shift <?= e($s['shift_type']) ?></span></td>
              <td style="font-size:12px;">
                <?= date('d/m/Y H:i', strtotime($s['clock_in'])) ?>
                &rarr; <?= $s['clock_out'] ? date('H:i', strtotime($s['clock_out'])) : '<em>Aktif</em>' ?>
                <?php if (!empty($s['notes'])): ?>
                  <div style="color:var(--ink-muted); margin-top:2px;"><?= e($s['notes']) ?></div>
                <?php endif; ?>
              </td>
              <td><?= rp($s['system_cash_sales']) ?></td>
              <td><?= rp($s['system_noncash_sales']) ?></td>
              <td><?= $s['reported_cash'] !== null ? rp($s['reported_cash']) : '-' ?></td>
              <td>
                <strong style="color:<?= (int)$s['discrepancy'] === 0 ? 'var(--green-ink)' : 'var(--red-ink)' ?>;">
                  <?= $s['reported_cash'] !== null ? rp($s['discrepancy']) : '-' ?>
                </strong>
              </td>
              <td><span class="badge <?= badge_class($s['status']) ?>"><?= e($s['status']) ?></span></td>
            </tr>
          <?php endforeach; ?>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>

<?php require __DIR__ . '/../layout/footer.php'; ?>`