<?php
require __DIR__ . '/includes/auth.php';
require __DIR__ . '/includes/attendance_filter.php';
require_login();

$pageTitle = is_karyawan() ? 'Riwayat Absensi Saya' : 'Riwayat Absensi';
$activeMenu = 'history';

// ================= AKSI ADMIN =================
if (is_post()) {
    verify_csrf();
    if (!is_admin()) {
        flash('danger', 'Hanya admin yang dapat mengubah data absensi.');
        redirect('history.php');
    }
    $action = post('action');
    $back = post('back') ?: 'history.php';
    if (!preg_match('/^history\.php(\?[^\s]*)?$/', $back)) $back = 'history.php';
    $stamp = date('Y-m-d H:i:s');

    if ($action === 'save') {
        $id = (int)post('id');
        $empId = (int)post('employee_id');
        $date = post('date');
        $status = post('status');
        $in = post('check_in');
        $out = post('check_out');
        $note = mb_substr(post('note'), 0, 255);
        $emp = fetch_one('SELECT id, schedule_id FROM employees WHERE id = ?', [$empId]);

        $errors = [];
        if (!$emp) $errors[] = 'Karyawan tidak ditemukan.';
        if (!valid_date($date)) $errors[] = 'Tanggal tidak valid.';
        if (!in_array($status, STATUSES, true)) $errors[] = 'Status tidak valid.';
        if ($in !== '' && !valid_time($in)) $errors[] = 'Format jam masuk tidak valid.';
        if ($out !== '' && !valid_time($out)) $errors[] = 'Format jam pulang tidak valid.';
        if (in_array($status, ['Hadir', 'Terlambat'], true) && $in === '') $errors[] = 'Jam masuk wajib diisi untuk status Hadir/Terlambat.';
        if ($in !== '' && $out !== '' && norm_time($out) <= norm_time($in)) $errors[] = 'Jam pulang harus setelah jam masuk.';
        if (in_array($status, ['Izin', 'Sakit'], true) && mb_strlen($note) < 3) $errors[] = 'Keterangan wajib diisi untuk Izin/Sakit.';
        if (!$errors && fetch_value('SELECT COUNT(*) FROM attendance WHERE employee_id = ? AND date = ? AND id <> ?', [$empId, $date, $id])) {
            $errors[] = 'Karyawan tersebut sudah memiliki catatan absensi pada tanggal ini.';
        }

        if ($errors) {
            flash('danger', implode(' ', $errors));
        } else {
            $late = 0;
            if (in_array($status, ['Hadir', 'Terlambat'], true)) {
                // Status dihitung ulang otomatis dari jam masuk
                [$status, $late] = calc_status(norm_time($in), get_schedule((int)$emp['schedule_id']));
                $inV = norm_time($in);
                $outV = norm_time($out);
            } else {
                $inV = $outV = null;
            }
            if ($id) {
                q('UPDATE attendance SET employee_id=?, date=?, check_in=?, check_out=?, status=?, late_minutes=?, note=?, updated_at=? WHERE id=?',
                  [$empId, $date, $inV, $outV, $status, $late, $note ?: null, $stamp, $id]);
                flash('success', 'Data absensi berhasil diperbarui (status: ' . $status . ').');
            } else {
                q('INSERT INTO attendance (employee_id, date, check_in, check_out, status, late_minutes, note, created_at, updated_at) VALUES (?,?,?,?,?,?,?,?,?)',
                  [$empId, $date, $inV, $outV, $status, $late, $note ?: null, $stamp, $stamp]);
                flash('success', 'Data absensi berhasil ditambahkan (status: ' . $status . ').');
            }
        }
    } elseif ($action === 'delete') {
        $n = q('DELETE FROM attendance WHERE id = ?', [(int)post('id')])->rowCount();
        flash($n ? 'success' : 'warning', $n ? 'Data absensi dihapus.' : 'Data tidak ditemukan.');
    } elseif ($action === 'alpha') {
        $date = post('date');
        if (!valid_date($date) || $date > date('Y-m-d')) {
            flash('danger', 'Pilih tanggal yang valid (tidak boleh di masa depan).');
        } else {
            $n = mark_alpha($date);
            flash('success', "$n karyawan ditandai Alpha untuk " . tgl_indo($date) . '.');
        }
    }
    redirect($back);
}

// ================= DATA =================
[$f, $where, $params] = attendance_filters();
[$sortKey, $sortDir, $orderBy] = sort_params(ATT_SORTS, 'date', 'desc');
$total = (int)fetch_value('SELECT COUNT(*) ' . ATT_FROM . ' ' . $where, $params);
$p = paginate($total, per_page_value());
$rows = fetch_all(
    'SELECT a.*, e.nik, e.name, d.code AS dept_code, d.name AS dept_name ' . ATT_FROM . ' ' . $where
    . " ORDER BY $orderBy, e.name ASC LIMIT " . (int)$p['per_page'] . ' OFFSET ' . (int)$p['offset'],
    $params
);
$departments = fetch_all('SELECT id, code, name FROM departments ORDER BY name');
$employees = is_admin() ? fetch_all("SELECT e.id, e.nik, e.name, d.code FROM employees e JOIN departments d ON d.id=e.department_id ORDER BY e.name") : [];
$filterEmp = $f['employee_id'] && !is_karyawan() ? fetch_one('SELECT nik, name FROM employees WHERE id = ?', [$f['employee_id']]) : null;
$exportQs = http_build_query(array_filter(['q' => $f['q'], 'department_id' => $f['department_id'] ?: '', 'status' => $f['status'],
    'date_from' => $f['date_from'], 'date_to' => $f['date_to'], 'employee_id' => $f['employee_id'] ?: '']));

require __DIR__ . '/includes/header.php';
?>
<div class="panel">
  <div class="panel-head">
    <div>
      <h2><?= is_karyawan() ? 'Riwayat absensi Anda' : 'Data absensi karyawan' ?></h2>
      <div class="sub"><?= e(tgl_indo($f['date_from'])) ?> – <?= e(tgl_indo($f['date_to'])) ?><?= $filterEmp ? ' · ' . e($filterEmp['name']) . ' (' . e($filterEmp['nik']) . ')' : '' ?></div>
    </div>
    <div class="ms-auto d-flex gap-2 flex-wrap">
      <button class="btn btn-sm btn-light" data-export="excel" data-src="export.php?report=detail&amp;<?= e($exportQs) ?>"><i class="bi bi-file-earmark-excel text-success me-1"></i>Excel</button>
      <button class="btn btn-sm btn-light" data-export="pdf" data-src="export.php?report=detail&amp;<?= e($exportQs) ?>"><i class="bi bi-file-earmark-pdf text-danger me-1"></i>PDF</button>
      <?php if (is_admin()): ?>
        <button class="btn btn-sm btn-light" data-bs-toggle="modal" data-bs-target="#alphaModal"><i class="bi bi-person-x me-1"></i>Tandai Alpha</button>
        <button class="btn btn-sm btn-primary" data-bs-toggle="modal" data-bs-target="#attModal" data-fill='{}' data-title="Tambah Absensi"><i class="bi bi-plus-lg me-1"></i>Tambah</button>
      <?php endif; ?>
    </div>
  </div>

  <form class="toolbar" method="get">
    <?= keep_sort_fields() ?>
    <?php if ($f['employee_id'] && !is_karyawan()): ?><input type="hidden" name="employee_id" value="<?= (int)$f['employee_id'] ?>"><?php endif; ?>
    <?php if (!is_karyawan()): ?>
      <div class="search"><i class="bi bi-search"></i><input type="search" class="form-control form-control-sm" name="q" value="<?= e($f['q']) ?>" placeholder="Cari NIK, nama, keterangan…" aria-label="Cari"></div>
    <?php endif; ?>
    <?php if (is_admin()): ?>
      <select name="department_id" class="form-select form-select-sm w-auto" aria-label="Departemen">
        <option value="">Semua departemen</option>
        <?php foreach ($departments as $d): ?><option value="<?= (int)$d['id'] ?>" <?= $f['department_id'] == $d['id'] ? 'selected' : '' ?>><?= e($d['code']) ?> — <?= e($d['name']) ?></option><?php endforeach; ?>
      </select>
    <?php endif; ?>
    <select name="status" class="form-select form-select-sm w-auto" aria-label="Status">
      <option value="">Semua status</option>
      <?php foreach (STATUSES as $s): ?><option <?= $f['status'] === $s ? 'selected' : '' ?>><?= $s ?></option><?php endforeach; ?>
    </select>
    <input type="date" name="date_from" class="form-control form-control-sm w-auto" value="<?= e($f['date_from']) ?>" aria-label="Dari tanggal">
    <span class="text-muted small">s.d.</span>
    <input type="date" name="date_to" class="form-control form-control-sm w-auto" value="<?= e($f['date_to']) ?>" aria-label="Sampai tanggal">
    <?= per_page_select() ?>
    <button class="btn btn-sm btn-primary"><i class="bi bi-funnel me-1"></i>Terapkan</button>
    <a class="btn btn-sm btn-light" href="history.php">Reset</a>
  </form>

  <div class="table-wrap">
    <table class="table">
      <thead><tr>
        <?= sort_th('date', 'Tanggal', $sortKey, $sortDir) ?>
        <?php if (!is_karyawan()): ?>
          <?= sort_th('nik', 'NIK', $sortKey, $sortDir) ?>
          <?= sort_th('name', 'Nama', $sortKey, $sortDir) ?>
          <?= sort_th('dept', 'Departemen', $sortKey, $sortDir) ?>
        <?php endif; ?>
        <?= sort_th('in', 'Masuk', $sortKey, $sortDir) ?>
        <?= sort_th('out', 'Pulang', $sortKey, $sortDir) ?>
        <?= sort_th('status', 'Status', $sortKey, $sortDir) ?>
        <?= sort_th('late', 'Keterlambatan', $sortKey, $sortDir) ?>
        <th>Keterangan</th>
        <?php if (is_admin()): ?><th class="text-end">Aksi</th><?php endif; ?>
      </tr></thead>
      <tbody>
      <?php if (!$rows): ?>
        <tr><td colspan="11"><div class="empty-state"><i class="bi bi-search"></i>Tidak ada data absensi yang cocok dengan filter.</div></td></tr>
      <?php endif; ?>
      <?php foreach ($rows as $r): ?>
        <tr>
          <td class="text-nowrap"><?= e(tgl_short($r['date'])) ?><div class="emp-sub"><?= HARI[(int)date('w', strtotime($r['date']))] ?></div></td>
          <?php if (!is_karyawan()): ?>
            <td class="tabular"><?= e($r['nik']) ?></td>
            <td class="fw-semibold"><a class="text-reset text-decoration-none" href="history.php?employee_id=<?= (int)$r['employee_id'] ?>&date_from=<?= e($f['date_from']) ?>&date_to=<?= e($f['date_to']) ?>"><?= e($r['name']) ?></a></td>
            <td><span class="chip" title="<?= e($r['dept_name']) ?>"><?= e($r['dept_code']) ?></span></td>
          <?php endif; ?>
          <td class="tabular"><?= e(jam($r['check_in'])) ?></td>
          <td class="tabular"><?= e(jam($r['check_out'])) ?></td>
          <td><?= status_badge($r['status']) ?></td>
          <td class="tabular"><?= e(menit_label((int)$r['late_minutes'])) ?></td>
          <td class="small text-muted" style="max-width:240px"><?= e($r['note'] ?: '-') ?></td>
          <?php if (is_admin()): ?>
          <td class="text-end text-nowrap">
            <button class="btn btn-light btn-act" data-bs-toggle="modal" data-bs-target="#attModal" data-title="Edit Absensi" aria-label="Edit"
              data-fill="<?= e(json_encode(['id' => $r['id'], 'employee_id' => $r['employee_id'], 'date' => $r['date'], 'status' => $r['status'],
                  'check_in' => jam($r['check_in']) === '-' ? '' : jam($r['check_in']), 'check_out' => jam($r['check_out']) === '-' ? '' : jam($r['check_out']), 'note' => $r['note']])) ?>"><i class="bi bi-pencil"></i></button>
            <form method="post" class="d-inline">
              <?= csrf_field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= (int)$r['id'] ?>">
              <input type="hidden" name="back" value="<?= e(url_with([])) ?>">
              <button class="btn btn-light btn-act text-danger" aria-label="Hapus" data-confirm="Hapus data absensi ini?" data-confirm-text="<?= e($r['name'] . ' — ' . tgl_indo($r['date'])) ?>" data-confirm-icon="warning" data-confirm-btn="Hapus"><i class="bi bi-trash"></i></button>
            </form>
          </td>
          <?php endif; ?>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
  <?= render_pagination($p) ?>
</div>

<?php if (is_admin()): ?>
<!-- Modal tambah/edit absensi -->
<div class="modal fade" id="attModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <form class="modal-content needs-validation" method="post" novalidate>
      <div class="modal-header"><h5 class="modal-title">Tambah Absensi</h5><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button></div>
      <div class="modal-body">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="save">
        <input type="hidden" name="id" value="">
        <input type="hidden" name="back" value="<?= e(url_with([])) ?>">
        <div class="row g-3">
          <div class="col-12">
            <label class="form-label" for="att_emp">Karyawan</label>
            <select class="form-select" id="att_emp" name="employee_id" required>
              <option value="">— Pilih karyawan —</option>
              <?php foreach ($employees as $em): ?><option value="<?= (int)$em['id'] ?>"><?= e($em['name']) ?> (<?= e($em['nik']) ?> · <?= e($em['code']) ?>)</option><?php endforeach; ?>
            </select>
          </div>
          <div class="col-6"><label class="form-label" for="att_date">Tanggal</label><input type="date" class="form-control" id="att_date" name="date" required data-default="<?= e(date('Y-m-d')) ?>"></div>
          <div class="col-6">
            <label class="form-label" for="att_status">Status</label>
            <select class="form-select" id="att_status" name="status" required data-default="Hadir">
              <?php foreach (STATUSES as $s): ?><option><?= $s ?></option><?php endforeach; ?>
            </select>
          </div>
          <div class="col-6 att-time"><label class="form-label" for="att_in">Jam Masuk</label><input type="time" class="form-control" id="att_in" name="check_in" data-default="08:00"></div>
          <div class="col-6 att-time"><label class="form-label" for="att_out">Jam Pulang</label><input type="time" class="form-control" id="att_out" name="check_out" data-default="17:00"></div>
          <div class="col-12"><label class="form-label" for="att_note">Keterangan</label><textarea class="form-control" id="att_note" name="note" rows="2" maxlength="255"></textarea></div>
        </div>
        <div class="small text-muted mt-2"><i class="bi bi-info-circle"></i> Untuk Hadir/Terlambat, status dan keterlambatan dihitung otomatis dari jam masuk.</div>
      </div>
      <div class="modal-footer"><button type="button" class="btn btn-light" data-bs-dismiss="modal">Batal</button><button class="btn btn-primary">Simpan</button></div>
    </form>
  </div>
</div>

<!-- Modal tandai alpha -->
<div class="modal fade" id="alphaModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered modal-sm">
    <form class="modal-content" method="post">
      <div class="modal-header"><h5 class="modal-title">Tandai Alpha</h5><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button></div>
      <div class="modal-body">
        <?= csrf_field() ?><input type="hidden" name="action" value="alpha"><input type="hidden" name="back" value="<?= e(url_with([])) ?>">
        <p class="small text-muted">Karyawan aktif yang belum memiliki catatan absensi pada hari kerja yang dipilih akan ditandai <b>Alpha</b>.</p>
        <label class="form-label" for="alpha_date">Tanggal</label>
        <input type="date" class="form-control" id="alpha_date" name="date" required value="<?= e(date('Y-m-d')) ?>" max="<?= e(date('Y-m-d')) ?>">
      </div>
      <div class="modal-footer"><button type="button" class="btn btn-light" data-bs-dismiss="modal">Batal</button><button class="btn btn-primary">Proses</button></div>
    </form>
  </div>
</div>
<script>
(function () {
  const st = document.getElementById('att_status');
  const sync = () => {
    const needTime = st.value === 'Hadir' || st.value === 'Terlambat';
    document.querySelectorAll('.att-time').forEach(el => el.hidden = !needTime);
    document.getElementById('att_in').required = needTime;
  };
  st.addEventListener('change', sync);
  document.getElementById('attModal').addEventListener('filled', sync);
  sync();
})();
</script>
<?php endif; ?>
<?php
$extraScripts = '<script src="https://cdnjs.cloudflare.com/ajax/libs/xlsx/0.18.5/xlsx.full.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf/2.5.1/jspdf.umd.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf-autotable/3.8.2/jspdf.plugin.autotable.min.js"></script>
<script src="assets/js/export.js?v=1"></script>';
require __DIR__ . '/includes/footer.php';
