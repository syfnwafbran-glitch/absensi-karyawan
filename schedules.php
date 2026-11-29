<?php
require __DIR__ . '/includes/auth.php';
require_role(['admin']);

$pageTitle = 'Jadwal Kerja';
$activeMenu = 'schedules';
$dayNames = [1 => 'Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab', 'Min'];

if (is_post()) {
    verify_csrf();
    $action = post('action');
    if ($action === 'save') {
        $id = (int)post('id');
        $name = post('name');
        $start = post('start_time');
        $end = post('end_time');
        $tol = (int)post('late_tolerance');
        $days = array_values(array_unique(array_filter(array_map('intval', (array)($_POST['work_days'] ?? [])), fn($d) => $d >= 1 && $d <= 7)));
        sort($days);
        $err = [];
        if (mb_strlen($name) < 2 || mb_strlen($name) > 50) $err[] = 'Nama jadwal 2–50 karakter.';
        if (!valid_time($start) || !valid_time($end)) $err[] = 'Format jam tidak valid.';
        elseif (norm_time($end) <= norm_time($start)) $err[] = 'Jam pulang harus setelah jam masuk.';
        if ($tol < 0 || $tol > 120) $err[] = 'Toleransi 0–120 menit.';
        if (!$days) $err[] = 'Pilih minimal satu hari kerja.';
        if ($err) {
            flash('danger', implode(' ', $err));
        } else {
            $now = date('Y-m-d H:i:s');
            $vals = [$name, norm_time($start), norm_time($end), $tol, implode(',', $days)];
            if ($id) {
                q('UPDATE work_schedules SET name=?, start_time=?, end_time=?, late_tolerance=?, work_days=?, updated_at=? WHERE id=?', array_merge($vals, [$now, $id]));
                flash('success', "Jadwal $name diperbarui.");
            } else {
                q('INSERT INTO work_schedules (name, start_time, end_time, late_tolerance, work_days, created_at, updated_at) VALUES (?,?,?,?,?,?,?)', array_merge($vals, [$now, $now]));
                flash('success', "Jadwal $name ditambahkan.");
            }
        }
    } elseif ($action === 'delete') {
        $id = (int)post('id');
        $used = (int)fetch_value('SELECT COUNT(*) FROM employees WHERE schedule_id = ?', [$id]);
        if ($used) {
            flash('danger', "Jadwal tidak dapat dihapus karena dipakai oleh $used karyawan.");
        } else {
            q('DELETE FROM work_schedules WHERE id = ?', [$id]);
            flash('success', 'Jadwal dihapus.');
        }
    }
    redirect('schedules.php');
}

$rows = fetch_all('SELECT s.*, (SELECT COUNT(*) FROM employees e WHERE e.schedule_id = s.id) AS emp_count FROM work_schedules s ORDER BY s.id');

require __DIR__ . '/includes/header.php';
?>
<div class="panel">
  <div class="panel-head">
    <div><h2>Jadwal Kerja</h2><div class="sub">Dipakai untuk menentukan status Hadir / Terlambat dan hari kerja (Alpha otomatis)</div></div>
    <button class="btn btn-sm btn-primary ms-auto" data-bs-toggle="modal" data-bs-target="#schModal" data-fill='{}' data-title="Tambah Jadwal"><i class="bi bi-plus-lg me-1"></i>Tambah</button>
  </div>
  <div class="table-wrap">
    <table class="table">
      <thead><tr><th>Nama</th><th>Jam Masuk</th><th>Jam Pulang</th><th>Toleransi</th><th>Batas Hadir</th><th>Hari Kerja</th><th class="text-center">Karyawan</th><th class="text-end">Aksi</th></tr></thead>
      <tbody>
      <?php foreach ($rows as $r):
          $days = array_map('intval', explode(',', $r['work_days']));
          $limit = date('H:i', strtotime('2000-01-01 ' . $r['start_time']) + $r['late_tolerance'] * 60); ?>
        <tr>
          <td class="fw-semibold"><?= e($r['name']) ?></td>
          <td class="tabular"><?= e(jam($r['start_time'])) ?></td>
          <td class="tabular"><?= e(jam($r['end_time'])) ?></td>
          <td><?= (int)$r['late_tolerance'] ?> menit</td>
          <td class="tabular"><?= e($limit) ?></td>
          <td><?php foreach ($dayNames as $n => $lbl): ?><span class="chip me-1 <?= in_array($n, $days, true) ? 'chip-accent' : 'opacity-50' ?>"><?= $lbl ?></span><?php endforeach; ?></td>
          <td class="text-center tabular"><?= (int)$r['emp_count'] ?></td>
          <td class="text-end text-nowrap">
            <button class="btn btn-light btn-act" data-bs-toggle="modal" data-bs-target="#schModal" data-title="Edit Jadwal" aria-label="Edit"
              data-fill="<?= e(json_encode(['id' => $r['id'], 'name' => $r['name'], 'start_time' => jam($r['start_time']), 'end_time' => jam($r['end_time']),
                  'late_tolerance' => $r['late_tolerance'], 'work_days' => $r['work_days']])) ?>"><i class="bi bi-pencil"></i></button>
            <form method="post" class="d-inline"><?= csrf_field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= (int)$r['id'] ?>">
              <button class="btn btn-light btn-act text-danger" aria-label="Hapus" data-confirm="Hapus jadwal <?= e($r['name']) ?>?" data-confirm-icon="warning" data-confirm-btn="Hapus"><i class="bi bi-trash"></i></button></form>
          </td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>

<div class="modal fade" id="schModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <form class="modal-content needs-validation" method="post" novalidate>
      <div class="modal-header"><h5 class="modal-title">Tambah Jadwal</h5><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button></div>
      <div class="modal-body">
        <?= csrf_field() ?><input type="hidden" name="action" value="save"><input type="hidden" name="id" value="">
        <div class="row g-3">
          <div class="col-12"><label class="form-label" for="s_name">Nama Jadwal</label><input class="form-control" id="s_name" name="name" required minlength="2" maxlength="50" placeholder="mis. Shift Normal"></div>
          <div class="col-4"><label class="form-label" for="s_start">Jam Masuk</label><input type="time" class="form-control" id="s_start" name="start_time" required data-default="08:00"></div>
          <div class="col-4"><label class="form-label" for="s_end">Jam Pulang</label><input type="time" class="form-control" id="s_end" name="end_time" required data-default="17:00"></div>
          <div class="col-4"><label class="form-label" for="s_tol">Toleransi (mnt)</label><input type="number" class="form-control" id="s_tol" name="late_tolerance" min="0" max="120" required data-default="15"></div>
          <div class="col-12">
            <div class="form-label">Hari Kerja</div>
            <div class="d-flex flex-wrap gap-3">
              <?php foreach ($dayNames as $n => $lbl): ?>
                <div class="form-check"><input class="form-check-input" type="checkbox" name="work_days[]" value="<?= $n ?>" id="wd<?= $n ?>" <?= $n <= 5 ? 'checked' : '' ?>><label class="form-check-label" for="wd<?= $n ?>"><?= $lbl ?></label></div>
              <?php endforeach; ?>
            </div>
          </div>
        </div>
      </div>
      <div class="modal-footer"><button type="button" class="btn btn-light" data-bs-dismiss="modal">Batal</button><button class="btn btn-primary">Simpan</button></div>
    </form>
  </div>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
