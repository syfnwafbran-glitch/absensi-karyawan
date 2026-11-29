<?php
require __DIR__ . '/includes/auth.php';
require_role(['admin', 'kepala']);

$pageTitle = 'Data Karyawan';
$activeMenu = 'employees';

// ================= AKSI (ADMIN) =================
if (is_post()) {
    verify_csrf();
    if (!is_admin()) {
        flash('danger', 'Hanya admin yang dapat mengubah data karyawan.');
        redirect('employees.php');
    }
    $action = post('action');
    $back = post('back');
    if (!preg_match('/^employees\.php(\?[^\s]*)?$/', $back)) $back = 'employees.php';

    if ($action === 'save') {
        $id = (int)post('id');
        $d = [
            'nik' => strtoupper(post('nik')), 'name' => post('name'), 'gender' => post('gender'),
            'email' => post('email'), 'phone' => post('phone'), 'address' => mb_substr(post('address'), 0, 255),
            'department_id' => (int)post('department_id'), 'position_id' => (int)post('position_id'),
            'schedule_id' => (int)post('schedule_id'), 'join_date' => post('join_date'), 'status' => post('status'),
        ];
        $username = strtolower(post('username'));
        $password = (string)($_POST['password'] ?? '');
        $role = post('role');

        $err = [];
        if (!preg_match('/^[A-Z0-9\-]{3,20}$/', $d['nik'])) $err[] = 'NIK 3–20 karakter (huruf besar, angka, tanda -).';
        if (mb_strlen($d['name']) < 3 || mb_strlen($d['name']) > 100) $err[] = 'Nama 3–100 karakter.';
        if (!in_array($d['gender'], ['L', 'P'], true)) $err[] = 'Jenis kelamin tidak valid.';
        if ($d['email'] !== '' && !filter_var($d['email'], FILTER_VALIDATE_EMAIL)) $err[] = 'Format email tidak valid.';
        if ($d['phone'] !== '' && !preg_match('/^[0-9+\-\s]{8,20}$/', $d['phone'])) $err[] = 'Nomor telepon tidak valid.';
        if (!fetch_value('SELECT COUNT(*) FROM departments WHERE id = ?', [$d['department_id']])) $err[] = 'Pilih departemen.';
        if (!fetch_value('SELECT COUNT(*) FROM positions WHERE id = ?', [$d['position_id']])) $err[] = 'Pilih jabatan.';
        if (!fetch_value('SELECT COUNT(*) FROM work_schedules WHERE id = ?', [$d['schedule_id']])) $err[] = 'Pilih jadwal kerja.';
        if (!valid_date($d['join_date'])) $err[] = 'Tanggal bergabung tidak valid.';
        if (!in_array($d['status'], ['Aktif', 'Nonaktif'], true)) $err[] = 'Status tidak valid.';
        if (fetch_value('SELECT COUNT(*) FROM employees WHERE nik = ? AND id <> ?', [$d['nik'], $id])) $err[] = 'NIK sudah digunakan.';
        if ($d['email'] !== '' && fetch_value('SELECT COUNT(*) FROM employees WHERE email = ? AND id <> ?', [$d['email'], $id])) $err[] = 'Email sudah digunakan.';

        $existingUser = $id ? fetch_one('SELECT id FROM users WHERE employee_id = ?', [$id]) : null;
        if ($username !== '' || !$id) {
            if (!preg_match('/^[a-z0-9._]{3,50}$/', $username)) $err[] = 'Username 3–50 karakter (huruf kecil, angka, titik, garis bawah).';
            if (!in_array($role, ['karyawan', 'kepala', 'admin'], true)) $err[] = 'Role tidak valid.';
            if (fetch_value('SELECT COUNT(*) FROM users WHERE username = ? AND id <> ?', [$username, $existingUser['id'] ?? 0])) $err[] = 'Username sudah digunakan.';
            if ((!$existingUser && strlen($password) < 6) || ($password !== '' && strlen($password) < 6)) $err[] = 'Password minimal 6 karakter.';
        }

        if ($err) {
            flash('danger', implode(' ', $err));
            redirect($back);
        }

        $pdo = db();
        $pdo->beginTransaction();
        try {
            $now = date('Y-m-d H:i:s');
            $vals = [$d['nik'], $d['name'], $d['gender'], $d['email'] ?: null, $d['phone'] ?: null, $d['address'] ?: null,
                     $d['department_id'], $d['position_id'], $d['schedule_id'], $d['join_date'], $d['status']];
            if ($id) {
                q('UPDATE employees SET nik=?, name=?, gender=?, email=?, phone=?, address=?, department_id=?, position_id=?, schedule_id=?, join_date=?, status=?, updated_at=? WHERE id=?',
                  array_merge($vals, [$now, $id]));
            } else {
                q('INSERT INTO employees (nik, name, gender, email, phone, address, department_id, position_id, schedule_id, join_date, status, created_at, updated_at) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?)',
                  array_merge($vals, [$now, $now]));
                $id = (int)$pdo->lastInsertId();
            }
            if ($username !== '') {
                if ($existingUser) {
                    q('UPDATE users SET username=?, role=? WHERE id=?', [$username, $role, $existingUser['id']]);
                    if ($password !== '') q('UPDATE users SET password=? WHERE id=?', [password_hash($password, PASSWORD_DEFAULT), $existingUser['id']]);
                } else {
                    q('INSERT INTO users (employee_id, username, password, role, created_at) VALUES (?,?,?,?,?)',
                      [$id, $username, password_hash($password, PASSWORD_DEFAULT), $role, $now]);
                }
            }
            $pdo->commit();
            flash('success', 'Data karyawan ' . $d['name'] . ' berhasil disimpan.');
        } catch (Throwable $ex) {
            $pdo->rollBack();
            flash('danger', 'Gagal menyimpan data karyawan.');
        }
    } elseif ($action === 'delete') {
        $id = (int)post('id');
        if ($id && $id === (user()['employee_id'] ?? 0)) {
            flash('danger', 'Anda tidak dapat menghapus data diri sendiri.');
        } else {
            $name = fetch_value('SELECT name FROM employees WHERE id = ?', [$id]);
            q('DELETE FROM employees WHERE id = ?', [$id]); // users & attendance ikut terhapus (ON DELETE CASCADE)
            flash($name ? 'success' : 'warning', $name ? "Karyawan $name beserta akun & riwayat absensinya dihapus." : 'Data tidak ditemukan.');
        }
    }
    redirect($back);
}

// ================= DATA =================
$f = ['q' => mb_substr(get('q'), 0, 60), 'department_id' => (int)get('department_id'), 'position_id' => (int)get('position_id'), 'status' => get('status')];
$where = ['1=1'];
$params = [];
if (is_kepala()) $f['department_id'] = scope_department_id();
if ($f['department_id']) { $where[] = 'e.department_id = ?'; $params[] = $f['department_id']; }
if ($f['position_id']) { $where[] = 'e.position_id = ?'; $params[] = $f['position_id']; }
if (in_array($f['status'], ['Aktif', 'Nonaktif'], true)) { $where[] = 'e.status = ?'; $params[] = $f['status']; } else { $f['status'] = ''; }
if ($f['q'] !== '') {
    $where[] = '(e.nik LIKE ? OR e.name LIKE ? OR e.email LIKE ? OR u.username LIKE ?)';
    $like = '%' . $f['q'] . '%';
    array_push($params, $like, $like, $like, $like);
}
$whereSql = 'WHERE ' . implode(' AND ', $where);
$from = 'FROM employees e JOIN departments d ON d.id = e.department_id JOIN positions p ON p.id = e.position_id
         LEFT JOIN users u ON u.employee_id = e.id';

[$sortKey, $sortDir, $orderBy] = sort_params(['nik' => 'e.nik', 'name' => 'e.name', 'dept' => 'd.code', 'position' => 'p.name',
    'join' => 'e.join_date', 'status' => 'e.status', 'role' => 'u.role'], 'nik');
$total = (int)fetch_value("SELECT COUNT(*) $from $whereSql", $params);
$p = paginate($total, per_page_value());
$rows = fetch_all("SELECT e.*, d.code AS dept_code, d.name AS dept_name, p.name AS position_name, u.username, u.role, u.last_login,
                   (SELECT a.status FROM attendance a WHERE a.employee_id = e.id AND a.date = ?) AS today_status
                   $from $whereSql ORDER BY $orderBy LIMIT " . (int)$p['per_page'] . ' OFFSET ' . (int)$p['offset'],
                  array_merge([date('Y-m-d')], $params));

$departments = fetch_all('SELECT id, code, name FROM departments ORDER BY name');
$positions = fetch_all('SELECT id, name FROM positions ORDER BY level, name');
$schedules = fetch_all('SELECT id, name, start_time, end_time FROM work_schedules ORDER BY id');

require __DIR__ . '/includes/header.php';
?>
<div class="panel">
  <div class="panel-head">
    <div><h2><?= is_kepala() ? 'Karyawan Departemen ' . e(user()['department_name']) : 'Daftar Karyawan' ?></h2><div class="sub"><?= $total ?> karyawan</div></div>
    <?php if (is_admin()): ?>
      <button class="btn btn-sm btn-primary ms-auto" data-bs-toggle="modal" data-bs-target="#empModal" data-fill='{}' data-title="Tambah Karyawan"><i class="bi bi-person-plus me-1"></i>Tambah Karyawan</button>
    <?php endif; ?>
  </div>
  <form class="toolbar" method="get">
    <?= keep_sort_fields() ?>
    <div class="search"><i class="bi bi-search"></i><input type="search" class="form-control form-control-sm" name="q" value="<?= e($f['q']) ?>" placeholder="Cari NIK, nama, email, username…" aria-label="Cari"></div>
    <?php if (is_admin()): ?>
      <select name="department_id" class="form-select form-select-sm w-auto" aria-label="Departemen">
        <option value="">Semua departemen</option>
        <?php foreach ($departments as $d): ?><option value="<?= (int)$d['id'] ?>" <?= $f['department_id'] == $d['id'] ? 'selected' : '' ?>><?= e($d['code']) ?> — <?= e($d['name']) ?></option><?php endforeach; ?>
      </select>
    <?php endif; ?>
    <select name="position_id" class="form-select form-select-sm w-auto" aria-label="Jabatan">
      <option value="">Semua jabatan</option>
      <?php foreach ($positions as $po): ?><option value="<?= (int)$po['id'] ?>" <?= $f['position_id'] == $po['id'] ? 'selected' : '' ?>><?= e($po['name']) ?></option><?php endforeach; ?>
    </select>
    <select name="status" class="form-select form-select-sm w-auto" aria-label="Status">
      <option value="">Semua status</option>
      <option <?= $f['status'] === 'Aktif' ? 'selected' : '' ?>>Aktif</option>
      <option <?= $f['status'] === 'Nonaktif' ? 'selected' : '' ?>>Nonaktif</option>
    </select>
    <?= per_page_select() ?>
    <button class="btn btn-sm btn-primary"><i class="bi bi-funnel me-1"></i>Terapkan</button>
    <a class="btn btn-sm btn-light" href="employees.php">Reset</a>
  </form>
  <div class="table-wrap">
    <table class="table">
      <thead><tr>
        <?= sort_th('nik', 'NIK', $sortKey, $sortDir) ?>
        <?= sort_th('name', 'Karyawan', $sortKey, $sortDir) ?>
        <?= sort_th('dept', 'Departemen', $sortKey, $sortDir) ?>
        <?= sort_th('position', 'Jabatan', $sortKey, $sortDir) ?>
        <?= sort_th('role', 'Akun', $sortKey, $sortDir) ?>
        <?= sort_th('join', 'Bergabung', $sortKey, $sortDir) ?>
        <?= sort_th('status', 'Status', $sortKey, $sortDir) ?>
        <th>Hari Ini</th>
        <th class="text-end">Aksi</th>
      </tr></thead>
      <tbody>
      <?php if (!$rows): ?><tr><td colspan="9"><div class="empty-state"><i class="bi bi-people"></i>Tidak ada karyawan yang cocok.</div></td></tr><?php endif; ?>
      <?php foreach ($rows as $r): ?>
        <tr>
          <td class="tabular"><?= e($r['nik']) ?></td>
          <td><div class="emp-cell"><span class="avatar"><?= e(initials($r['name'])) ?></span><div><div class="emp-name"><?= e($r['name']) ?></div><div class="emp-sub"><?= e($r['email'] ?: '-') ?></div></div></div></td>
          <td><span class="chip" title="<?= e($r['dept_name']) ?>"><?= e($r['dept_code']) ?></span></td>
          <td><?= e($r['position_name']) ?></td>
          <td><?php if ($r['username']): ?><div class="small fw-semibold"><?= e($r['username']) ?></div><span class="chip <?= $r['role'] !== 'karyawan' ? 'chip-accent' : '' ?>"><?= e(role_label($r['role'])) ?></span><?php else: ?><span class="text-muted small">Belum ada akun</span><?php endif; ?></td>
          <td class="text-nowrap"><?= e(tgl_short($r['join_date'])) ?></td>
          <td><span class="badge-status <?= $r['status'] === 'Aktif' ? 'st-hadir' : 'st-alpha' ?>"><?= e($r['status']) ?></span></td>
          <td><?= $r['today_status'] ? status_badge($r['today_status']) : '<span class="text-muted small">Belum absen</span>' ?></td>
          <td class="text-end text-nowrap">
            <a class="btn btn-light btn-act" href="history.php?employee_id=<?= (int)$r['id'] ?>" aria-label="Riwayat absensi" title="Riwayat absensi"><i class="bi bi-calendar2-week"></i></a>
            <?php if (is_admin()): ?>
              <button class="btn btn-light btn-act" data-bs-toggle="modal" data-bs-target="#empModal" data-title="Edit Karyawan" aria-label="Edit"
                data-fill="<?= e(json_encode(['id' => $r['id'], 'nik' => $r['nik'], 'name' => $r['name'], 'gender' => $r['gender'], 'email' => $r['email'], 'phone' => $r['phone'],
                    'address' => $r['address'], 'department_id' => $r['department_id'], 'position_id' => $r['position_id'], 'schedule_id' => $r['schedule_id'],
                    'join_date' => $r['join_date'], 'status' => $r['status'], 'username' => $r['username'], 'role' => $r['role'] ?: 'karyawan'])) ?>"><i class="bi bi-pencil"></i></button>
              <form method="post" class="d-inline">
                <?= csrf_field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= (int)$r['id'] ?>"><input type="hidden" name="back" value="<?= e(url_with([])) ?>">
                <button class="btn btn-light btn-act text-danger" aria-label="Hapus" data-confirm="Hapus <?= e($r['name']) ?>?" data-confirm-text="Akun login dan seluruh riwayat absensinya juga akan dihapus." data-confirm-icon="warning" data-confirm-btn="Hapus"><i class="bi bi-trash"></i></button>
              </form>
            <?php endif; ?>
          </td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
  <?= render_pagination($p) ?>
</div>

<?php if (is_admin()): ?>
<div class="modal fade" id="empModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered modal-lg modal-dialog-scrollable">
    <form class="modal-content needs-validation" method="post" novalidate>
      <div class="modal-header"><h5 class="modal-title">Tambah Karyawan</h5><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button></div>
      <div class="modal-body">
        <?= csrf_field() ?><input type="hidden" name="action" value="save"><input type="hidden" name="id" value=""><input type="hidden" name="back" value="<?= e(url_with([])) ?>">
        <div class="small fw-semibold text-muted text-uppercase mb-2">Data Pribadi</div>
        <div class="row g-3 mb-4">
          <div class="col-md-4"><label class="form-label" for="f_nik">NIK</label><input class="form-control" id="f_nik" name="nik" required pattern="[A-Za-z0-9\-]{3,20}" maxlength="20" placeholder="mis. NMP-QA-005"><div class="invalid-feedback">3–20 karakter: huruf, angka, tanda -.</div></div>
          <div class="col-md-8"><label class="form-label" for="f_name">Nama Lengkap</label><input class="form-control" id="f_name" name="name" required minlength="3" maxlength="100"></div>
          <div class="col-md-4"><label class="form-label" for="f_gender">Jenis Kelamin</label><select class="form-select" id="f_gender" name="gender" required data-default="L"><option value="L">Laki-laki</option><option value="P">Perempuan</option></select></div>
          <div class="col-md-4"><label class="form-label" for="f_email">Email</label><input type="email" class="form-control" id="f_email" name="email" maxlength="100"></div>
          <div class="col-md-4"><label class="form-label" for="f_phone">Telepon</label><input class="form-control" id="f_phone" name="phone" maxlength="20" pattern="[0-9+\-\s]{8,20}"></div>
          <div class="col-12"><label class="form-label" for="f_address">Alamat</label><input class="form-control" id="f_address" name="address" maxlength="255"></div>
        </div>
        <div class="small fw-semibold text-muted text-uppercase mb-2">Kepegawaian</div>
        <div class="row g-3 mb-4">
          <div class="col-md-4"><label class="form-label" for="f_dept">Departemen</label><select class="form-select" id="f_dept" name="department_id" required><option value="">— Pilih —</option><?php foreach ($departments as $d): ?><option value="<?= (int)$d['id'] ?>"><?= e($d['code']) ?> — <?= e($d['name']) ?></option><?php endforeach; ?></select></div>
          <div class="col-md-4"><label class="form-label" for="f_pos">Jabatan</label><select class="form-select" id="f_pos" name="position_id" required><option value="">— Pilih —</option><?php foreach ($positions as $po): ?><option value="<?= (int)$po['id'] ?>"><?= e($po['name']) ?></option><?php endforeach; ?></select></div>
          <div class="col-md-4"><label class="form-label" for="f_sch">Jadwal Kerja</label><select class="form-select" id="f_sch" name="schedule_id" required data-default="<?= (int)($schedules[0]['id'] ?? 0) ?>"><?php foreach ($schedules as $s): ?><option value="<?= (int)$s['id'] ?>"><?= e($s['name']) ?> (<?= e(jam($s['start_time'])) ?>–<?= e(jam($s['end_time'])) ?>)</option><?php endforeach; ?></select></div>
          <div class="col-md-4"><label class="form-label" for="f_join">Tanggal Bergabung</label><input type="date" class="form-control" id="f_join" name="join_date" required data-default="<?= e(date('Y-m-d')) ?>"></div>
          <div class="col-md-4"><label class="form-label" for="f_status">Status</label><select class="form-select" id="f_status" name="status" data-default="Aktif"><option>Aktif</option><option>Nonaktif</option></select></div>
        </div>
        <div class="small fw-semibold text-muted text-uppercase mb-2">Akun Login</div>
        <div class="row g-3">
          <div class="col-md-4"><label class="form-label" for="f_user">Username</label><input class="form-control" id="f_user" name="username" maxlength="50" pattern="[a-z0-9._]{3,50}" data-required-on-add placeholder="mis. budi.santoso"><div class="invalid-feedback">Huruf kecil, angka, titik, garis bawah.</div></div>
          <div class="col-md-4"><label class="form-label" for="f_pass">Password</label><input type="password" class="form-control" id="f_pass" name="password" minlength="6" maxlength="100" data-required-on-add autocomplete="new-password"><div class="form-text" data-show-on="edit">Kosongkan jika tidak diubah.</div></div>
          <div class="col-md-4"><label class="form-label" for="f_role">Role</label><select class="form-select" id="f_role" name="role" data-default="karyawan"><option value="karyawan">Karyawan</option><option value="kepala">Kepala Departemen</option><option value="admin">Administrator</option></select></div>
        </div>
      </div>
      <div class="modal-footer"><button type="button" class="btn btn-light" data-bs-dismiss="modal">Batal</button><button class="btn btn-primary">Simpan</button></div>
    </form>
  </div>
</div>
<?php endif; ?>
<?php require __DIR__ . '/includes/footer.php'; ?>
