<?php
require __DIR__ . '/includes/auth.php';
require_login();

$pageTitle = 'Profil Saya';
$activeMenu = 'profile';
$u = user();

if (is_post()) {
    verify_csrf();
    $action = post('action');
    if ($action === 'profile') {
        if ($u['employee_id']) {
            $email = post('email');
            $phone = post('phone');
            $address = mb_substr(post('address'), 0, 255);
            $err = [];
            if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) $err[] = 'Format email tidak valid.';
            if ($email !== '' && fetch_value('SELECT COUNT(*) FROM employees WHERE email = ? AND id <> ?', [$email, $u['employee_id']])) $err[] = 'Email sudah digunakan karyawan lain.';
            if ($phone !== '' && !preg_match('/^[0-9+\-\s]{8,20}$/', $phone)) $err[] = 'Nomor telepon tidak valid.';
            if ($err) {
                flash('danger', implode(' ', $err));
            } else {
                q('UPDATE employees SET email=?, phone=?, address=?, updated_at=? WHERE id=?', [$email ?: null, $phone ?: null, $address ?: null, date('Y-m-d H:i:s'), $u['employee_id']]);
                flash('success', 'Profil berhasil diperbarui.');
            }
        } else {
            $name = post('full_name');
            if (mb_strlen($name) < 3 || mb_strlen($name) > 100) {
                flash('danger', 'Nama 3–100 karakter.');
            } else {
                q('UPDATE users SET full_name=? WHERE id=?', [$name, $u['id']]);
                flash('success', 'Profil berhasil diperbarui.');
            }
        }
    } elseif ($action === 'password') {
        $current = (string)($_POST['current_password'] ?? '');
        $new = (string)($_POST['new_password'] ?? '');
        $confirm = (string)($_POST['confirm_password'] ?? '');
        $hash = fetch_value('SELECT password FROM users WHERE id = ?', [$u['id']]);
        if (!password_verify($current, (string)$hash)) {
            flash('danger', 'Password saat ini salah.');
        } elseif (strlen($new) < 6 || strlen($new) > 100) {
            flash('danger', 'Password baru minimal 6 karakter.');
        } elseif ($new !== $confirm) {
            flash('danger', 'Konfirmasi password tidak sama.');
        } elseif ($new === $current) {
            flash('warning', 'Password baru harus berbeda dari password lama.');
        } else {
            q('UPDATE users SET password = ? WHERE id = ?', [password_hash($new, PASSWORD_DEFAULT), $u['id']]);
            session_regenerate_id(true);
            flash('success', 'Password berhasil diganti.');
        }
    }
    load_user_session($u['id']);
    redirect('profile.php');
}

$acc = fetch_one('SELECT username, role, full_name, last_login, created_at FROM users WHERE id = ?', [$u['id']]);
$emp = $u['employee_id'] ? fetch_one(
    'SELECT e.*, d.name AS dept_name, d.code AS dept_code, p.name AS position_name, s.name AS schedule_name, s.start_time, s.end_time
     FROM employees e JOIN departments d ON d.id = e.department_id JOIN positions p ON p.id = e.position_id
     JOIN work_schedules s ON s.id = e.schedule_id WHERE e.id = ?', [$u['employee_id']]) : null;

require __DIR__ . '/includes/header.php';
?>
<div class="row g-3">
  <div class="col-lg-4">
    <div class="panel">
      <div class="panel-body text-center">
        <span class="avatar lg mx-auto mb-3"><?= e(initials($u['name'])) ?></span>
        <h2 class="h5 fw-bold mb-1"><?= e($u['name']) ?></h2>
        <div class="text-muted mb-2"><?= e($emp['position_name'] ?? role_label($u['role'])) ?></div>
        <span class="chip chip-accent"><?= e(role_label($u['role'])) ?></span>
      </div>
      <div class="border-top">
        <dl class="row mb-0 p-3 small">
          <dt class="col-5 text-muted fw-normal">Username</dt><dd class="col-7 fw-semibold"><?= e($acc['username']) ?></dd>
          <?php if ($emp): ?>
            <dt class="col-5 text-muted fw-normal">NIK</dt><dd class="col-7 fw-semibold"><?= e($emp['nik']) ?></dd>
            <dt class="col-5 text-muted fw-normal">Departemen</dt><dd class="col-7"><?= e($emp['dept_name']) ?></dd>
            <dt class="col-5 text-muted fw-normal">Jadwal</dt><dd class="col-7"><?= e($emp['schedule_name']) ?> (<?= e(jam($emp['start_time'])) ?>–<?= e(jam($emp['end_time'])) ?>)</dd>
            <dt class="col-5 text-muted fw-normal">Bergabung</dt><dd class="col-7"><?= e(tgl_indo($emp['join_date'])) ?></dd>
            <dt class="col-5 text-muted fw-normal">Jenis Kelamin</dt><dd class="col-7"><?= $emp['gender'] === 'L' ? 'Laki-laki' : 'Perempuan' ?></dd>
          <?php endif; ?>
          <dt class="col-5 text-muted fw-normal">Login terakhir</dt><dd class="col-7 mb-0"><?= $acc['last_login'] ? e(tgl_short($acc['last_login']) . ' ' . substr($acc['last_login'], 11, 5)) : '-' ?></dd>
        </dl>
      </div>
    </div>
  </div>

  <div class="col-lg-8">
    <div class="panel mb-3">
      <div class="panel-head"><div><h2>Informasi Kontak</h2><div class="sub"><?= $emp ? 'Data kepegawaian hanya dapat diubah oleh admin.' : 'Akun administrator' ?></div></div></div>
      <div class="panel-body">
        <form method="post" class="needs-validation" novalidate>
          <?= csrf_field() ?><input type="hidden" name="action" value="profile">
          <div class="row g-3">
            <?php if ($emp): ?>
              <div class="col-md-6"><label class="form-label" for="email">Email</label><input type="email" class="form-control" id="email" name="email" maxlength="100" value="<?= e($emp['email']) ?>"></div>
              <div class="col-md-6"><label class="form-label" for="phone">Telepon</label><input class="form-control" id="phone" name="phone" maxlength="20" pattern="[0-9+\-\s]{8,20}" value="<?= e($emp['phone']) ?>"></div>
              <div class="col-12"><label class="form-label" for="address">Alamat</label><textarea class="form-control" id="address" name="address" rows="2" maxlength="255"><?= e($emp['address']) ?></textarea></div>
            <?php else: ?>
              <div class="col-md-8"><label class="form-label" for="full_name">Nama Lengkap</label><input class="form-control" id="full_name" name="full_name" required minlength="3" maxlength="100" value="<?= e($acc['full_name']) ?>"></div>
            <?php endif; ?>
          </div>
          <button class="btn btn-primary mt-3"><i class="bi bi-check2 me-1"></i>Simpan Profil</button>
        </form>
      </div>
    </div>

    <div class="panel">
      <div class="panel-head"><h2>Ganti Password</h2></div>
      <div class="panel-body">
        <form method="post" class="needs-validation" novalidate>
          <?= csrf_field() ?><input type="hidden" name="action" value="password">
          <div class="row g-3">
            <div class="col-md-4"><label class="form-label" for="cur">Password Saat Ini</label><input type="password" class="form-control" id="cur" name="current_password" required autocomplete="current-password"></div>
            <div class="col-md-4"><label class="form-label" for="new">Password Baru</label><input type="password" class="form-control" id="new" name="new_password" required minlength="6" maxlength="100" autocomplete="new-password"><div class="invalid-feedback">Minimal 6 karakter.</div></div>
            <div class="col-md-4"><label class="form-label" for="conf">Konfirmasi</label><input type="password" class="form-control" id="conf" name="confirm_password" required minlength="6" maxlength="100" autocomplete="new-password"></div>
          </div>
          <button class="btn btn-primary mt-3"><i class="bi bi-shield-lock me-1"></i>Ganti Password</button>
        </form>
      </div>
    </div>
  </div>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
