<?php
require __DIR__ . '/includes/auth.php';
require_role(['kepala', 'karyawan', 'admin']);

$u = user();
$pageTitle = 'Absensi Saya';
$activeMenu = 'attendance';

if (!$u['employee_id']) {
    flash('info', 'Akun admin tidak terhubung dengan data karyawan. Gunakan menu Riwayat Absensi untuk mengelola absensi.');
    redirect('history.php');
}

$empId = $u['employee_id'];
$schedule = get_schedule($u['schedule_id']);
$today = date('Y-m-d');
$workday = is_workday($schedule, $today);

if (is_post()) {
    verify_csrf();
    $action = post('action');
    $now = date('H:i:s');
    $stamp = date('Y-m-d H:i:s');
    $rec = fetch_one('SELECT * FROM attendance WHERE employee_id = ? AND date = ?', [$empId, $today]);

    if (!$workday && !ALLOW_NON_WORKDAY && in_array($action, ['checkin', 'checkout'], true)) {
        flash('warning', 'Hari ini bukan hari kerja sesuai jadwal Anda.');
    } elseif ($action === 'checkin') {
        if ($rec) {
            flash('warning', 'Anda sudah memiliki catatan absensi hari ini (' . $rec['status'] . ').');
        } else {
            [$status, $late] = calc_status($now, $schedule);
            q('INSERT INTO attendance (employee_id, date, check_in, status, late_minutes, note, created_at, updated_at)
               VALUES (?, ?, ?, ?, ?, ?, ?, ?)',
              [$empId, $today, $now, $status, $late, null, $stamp, $stamp]);
            flash($status === 'Hadir' ? 'success' : 'warning',
                'Absen masuk tercatat pukul ' . substr($now, 0, 5) . ' — status: ' . $status
                . ($late ? ' (' . $late . ' menit)' : '') . '.');
        }
    } elseif ($action === 'checkout') {
        if (!$rec || !$rec['check_in']) {
            flash('danger', 'Anda belum melakukan absen masuk hari ini.');
        } elseif ($rec['check_out']) {
            flash('warning', 'Anda sudah absen pulang pukul ' . jam($rec['check_out']) . '.');
        } else {
            $note = $rec['note'];
            if ($now < $schedule['end_time']) {
                $note = trim(($note ? $note . '; ' : '') . 'Pulang sebelum jam kerja berakhir');
            }
            q('UPDATE attendance SET check_out = ?, note = ?, updated_at = ? WHERE id = ?', [$now, $note, $stamp, $rec['id']]);
            flash('success', 'Absen pulang tercatat pukul ' . substr($now, 0, 5) . '. Terima kasih!');
        }
    } elseif ($action === 'leave') {
        $type = post('type');
        $date = post('date');
        $note = post('note');
        $maxDate = date('Y-m-d', strtotime('+14 day'));
        if (!in_array($type, ['Izin', 'Sakit'], true)) {
            flash('danger', 'Jenis pengajuan tidak valid.');
        } elseif (!valid_date($date) || $date < $today || $date > $maxDate) {
            flash('danger', 'Tanggal harus antara hari ini dan 14 hari ke depan.');
        } elseif (mb_strlen($note) < 5 || mb_strlen($note) > 255) {
            flash('danger', 'Keterangan wajib diisi (5–255 karakter).');
        } elseif (fetch_value('SELECT COUNT(*) FROM attendance WHERE employee_id = ? AND date = ?', [$empId, $date])) {
            flash('warning', 'Sudah ada catatan absensi pada ' . tgl_indo($date) . '.');
        } else {
            q('INSERT INTO attendance (employee_id, date, status, late_minutes, note, created_at, updated_at) VALUES (?, ?, ?, 0, ?, ?, ?)',
              [$empId, $date, $type, $note, $stamp, $stamp]);
            flash('success', 'Pengajuan ' . $type . ' untuk ' . tgl_indo($date) . ' berhasil disimpan.');
        }
    }
    redirect('attendance.php');
}

$rec = fetch_one('SELECT * FROM attendance WHERE employee_id = ? AND date = ?', [$empId, $today]);
$recent = fetch_all('SELECT * FROM attendance WHERE employee_id = ? AND date <= ? ORDER BY date DESC LIMIT 7', [$empId, $today]);
$upcoming = fetch_all('SELECT * FROM attendance WHERE employee_id = ? AND date > ? ORDER BY date', [$empId, $today]);
$deadline = date('H:i', strtotime('2000-01-01 ' . $schedule['start_time']) + (int)$schedule['late_tolerance'] * 60);

require __DIR__ . '/includes/header.php';
?>
<div class="row g-3">
  <div class="col-lg-7">
    <div class="clock-card mb-3">
      <div class="d-flex justify-content-between align-items-start">
        <div>
          <div class="clock-date"><?= e(tgl_indo($today, true)) ?></div>
          <div class="clock-time my-2" data-live-clock><?= date('H:i:s') ?></div>
          <div class="small opacity-75"><?= e($u['name']) ?> · <?= e($u['nik']) ?> · <?= e($u['department_name']) ?></div>
        </div>
        <div><?= $rec ? status_badge($rec['status']) : '' ?></div>
      </div>

      <div class="att-steps">
        <div class="att-step"><div class="lbl">Jam Masuk</div><div class="val"><?= e(jam($rec['check_in'] ?? null)) ?></div></div>
        <div class="att-step"><div class="lbl">Jam Pulang</div><div class="val"><?= e(jam($rec['check_out'] ?? null)) ?></div></div>
      </div>

      <?php if (!$workday): ?>
        <div class="alert alert-light py-2 mt-3 mb-0 small"><i class="bi bi-info-circle me-1"></i>Hari ini bukan hari kerja sesuai jadwal<?= ALLOW_NON_WORKDAY ? ' (absen tetap diizinkan dalam mode demo).' : '.' ?></div>
      <?php endif; ?>

      <form method="post" class="mt-3">
        <?= csrf_field() ?>
        <?php if (!$rec): ?>
          <button class="btn btn-absen btn-absen-in w-100" name="action" value="checkin" <?= (!$workday && !ALLOW_NON_WORKDAY) ? 'disabled' : '' ?>>
            <i class="bi bi-box-arrow-in-right me-1"></i> Absen Masuk
          </button>
        <?php elseif ($rec['check_in'] && !$rec['check_out']): ?>
          <button class="btn btn-absen btn-absen-out w-100" name="action" value="checkout"
            <?= date('H:i:s') < $schedule['end_time'] ? 'data-confirm="Pulang sebelum ' . e(jam($schedule['end_time'])) . '?" data-confirm-text="Jam kerja belum berakhir. Catatan pulang cepat akan ditambahkan." data-confirm-btn="Ya, absen pulang"' : '' ?>>
            <i class="bi bi-box-arrow-right me-1"></i> Absen Pulang
          </button>
        <?php else: ?>
          <div class="text-center py-2"><i class="bi bi-check2-circle me-1"></i>
            <?= $rec['check_out'] ? 'Absensi hari ini sudah lengkap.' : 'Hari ini tercatat ' . e($rec['status']) . '.' ?></div>
        <?php endif; ?>
      </form>
    </div>

    <div class="panel">
      <div class="panel-head"><div><h2>Riwayat 7 Hari</h2></div><a href="history.php" class="btn btn-sm btn-light ms-auto">Semua riwayat</a></div>
      <div class="table-wrap">
        <table class="table">
          <thead><tr><th>Tanggal</th><th>Masuk</th><th>Pulang</th><th>Status</th><th>Keterangan</th></tr></thead>
          <tbody>
          <?php if (!$recent): ?><tr><td colspan="5"><div class="empty-state"><i class="bi bi-inbox"></i>Belum ada riwayat.</div></td></tr><?php endif; ?>
          <?php foreach ($recent as $r): ?>
            <tr>
              <td class="text-nowrap"><?= e(tgl_short($r['date'])) ?></td>
              <td class="tabular"><?= e(jam($r['check_in'])) ?></td>
              <td class="tabular"><?= e(jam($r['check_out'])) ?></td>
              <td><?= status_badge($r['status']) ?></td>
              <td class="small text-muted"><?= e($r['note'] ?: '-') ?></td>
            </tr>
          <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>

  <div class="col-lg-5">
    <div class="panel mb-3">
      <div class="panel-head"><h2>Aturan Absensi</h2></div>
      <div class="panel-body">
        <ul class="rule-list">
          <li><i class="bi bi-clock"></i><div>Jam kerja <b><?= e(jam($schedule['start_time'])) ?> – <?= e(jam($schedule['end_time'])) ?></b> (<?= e($schedule['name']) ?>).</div></li>
          <li><i class="bi bi-check2-circle"></i><div>Masuk sampai pukul <b><?= e($deadline) ?></b> tercatat <?= status_badge('Hadir') ?></div></li>
          <li><i class="bi bi-alarm"></i><div>Masuk setelah <?= e($deadline) ?> tercatat <?= status_badge('Terlambat') ?>, keterlambatan dihitung dari <?= e(jam($schedule['start_time'])) ?>.</div></li>
          <li><i class="bi bi-x-circle"></i><div>Tidak absen dan tanpa pengajuan pada hari kerja otomatis menjadi <?= status_badge('Alpha') ?></div></li>
        </ul>
      </div>
    </div>

    <div class="panel">
      <div class="panel-head"><div><h2>Ajukan Izin / Sakit</h2><div class="sub">Untuk hari ini s.d. 14 hari ke depan</div></div></div>
      <div class="panel-body">
        <form method="post" class="needs-validation" novalidate>
          <?= csrf_field() ?>
          <input type="hidden" name="action" value="leave">
          <div class="row g-2">
            <div class="col-6">
              <label class="form-label" for="type">Jenis</label>
              <select class="form-select" id="type" name="type" required>
                <option value="Izin">Izin</option>
                <option value="Sakit">Sakit</option>
              </select>
            </div>
            <div class="col-6">
              <label class="form-label" for="date">Tanggal</label>
              <input type="date" class="form-control" id="date" name="date" required value="<?= e($today) ?>" min="<?= e($today) ?>" max="<?= e(date('Y-m-d', strtotime('+14 day'))) ?>">
            </div>
            <div class="col-12">
              <label class="form-label" for="note">Keterangan</label>
              <textarea class="form-control" id="note" name="note" rows="3" minlength="5" maxlength="255" required placeholder="mis. Kontrol ke dokter, surat menyusul"></textarea>
              <div class="invalid-feedback">Keterangan minimal 5 karakter.</div>
            </div>
          </div>
          <button class="btn btn-primary w-100 mt-3"><i class="bi bi-send me-1"></i> Kirim Pengajuan</button>
        </form>
        <?php if ($upcoming): ?>
          <hr>
          <div class="small fw-semibold mb-2">Pengajuan mendatang</div>
          <?php foreach ($upcoming as $r): ?>
            <div class="d-flex justify-content-between align-items-center small py-1"><span><?= e(tgl_indo($r['date'], true)) ?></span><?= status_badge($r['status']) ?></div>
          <?php endforeach; ?>
        <?php endif; ?>
      </div>
    </div>
  </div>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
