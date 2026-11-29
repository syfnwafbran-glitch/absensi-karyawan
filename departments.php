<?php
require __DIR__ . '/includes/auth.php';
require_role(['admin']);

$pageTitle = 'Departemen';
$activeMenu = 'departments';

if (is_post()) {
    verify_csrf();
    $action = post('action');
    if ($action === 'save') {
        $id = (int)post('id');
        $code = strtoupper(post('code'));
        $name = post('name');
        $desc = mb_substr(post('description'), 0, 255);
        $err = [];
        if (!preg_match('/^[A-Z0-9]{2,10}$/', $code)) $err[] = 'Kode 2–10 karakter huruf/angka.';
        if (mb_strlen($name) < 2 || mb_strlen($name) > 100) $err[] = 'Nama departemen 2–100 karakter.';
        if (fetch_value('SELECT COUNT(*) FROM departments WHERE code = ? AND id <> ?', [$code, $id])) $err[] = 'Kode departemen sudah digunakan.';
        if ($err) {
            flash('danger', implode(' ', $err));
        } elseif ($id) {
            q('UPDATE departments SET code=?, name=?, description=?, updated_at=? WHERE id=?', [$code, $name, $desc ?: null, date('Y-m-d H:i:s'), $id]);
            flash('success', "Departemen $code diperbarui.");
        } else {
            $now = date('Y-m-d H:i:s');
            q('INSERT INTO departments (code, name, description, created_at, updated_at) VALUES (?,?,?,?,?)', [$code, $name, $desc ?: null, $now, $now]);
            flash('success', "Departemen $code ditambahkan.");
        }
    } elseif ($action === 'delete') {
        $id = (int)post('id');
        $used = (int)fetch_value('SELECT COUNT(*) FROM employees WHERE department_id = ?', [$id]);
        if ($used) {
            flash('danger', "Departemen tidak dapat dihapus karena masih memiliki $used karyawan. Pindahkan karyawan terlebih dahulu.");
        } else {
            q('DELETE FROM departments WHERE id = ?', [$id]);
            flash('success', 'Departemen dihapus.');
        }
    }
    redirect('departments.php');
}

$search = mb_substr(get('q'), 0, 60);
$where = '';
$params = [];
if ($search !== '') {
    $where = 'WHERE d.code LIKE ? OR d.name LIKE ? OR d.description LIKE ?';
    $params = array_fill(0, 3, '%' . $search . '%');
}
[$sortKey, $sortDir, $orderBy] = sort_params(['code' => 'd.code', 'name' => 'd.name', 'emp' => 'emp_count', 'head' => 'head_name'], 'code');
$total = (int)fetch_value("SELECT COUNT(*) FROM departments d $where", $params);
$p = paginate($total, per_page_value());
$rows = fetch_all(
    "SELECT d.*,
        (SELECT COUNT(*) FROM employees e WHERE e.department_id = d.id AND e.status = 'Aktif') AS emp_count,
        (SELECT e.name FROM employees e JOIN users u ON u.employee_id = e.id WHERE e.department_id = d.id AND u.role = 'kepala' ORDER BY e.id LIMIT 1) AS head_name
     FROM departments d $where ORDER BY $orderBy LIMIT " . (int)$p['per_page'] . ' OFFSET ' . (int)$p['offset'],
    $params
);

require __DIR__ . '/includes/header.php';
?>
<div class="panel">
  <div class="panel-head">
    <div><h2>Daftar Departemen</h2><div class="sub"><?= $total ?> departemen</div></div>
    <button class="btn btn-sm btn-primary ms-auto" data-bs-toggle="modal" data-bs-target="#deptModal" data-fill='{}' data-title="Tambah Departemen"><i class="bi bi-plus-lg me-1"></i>Tambah</button>
  </div>
  <form class="toolbar" method="get">
    <?= keep_sort_fields() ?>
    <div class="search"><i class="bi bi-search"></i><input type="search" class="form-control form-control-sm" name="q" value="<?= e($search) ?>" placeholder="Cari kode atau nama…" aria-label="Cari"></div>
    <?= per_page_select() ?>
    <button class="btn btn-sm btn-primary">Cari</button>
  </form>
  <div class="table-wrap">
    <table class="table">
      <thead><tr><?= sort_th('code', 'Kode', $sortKey, $sortDir) ?><?= sort_th('name', 'Nama Departemen', $sortKey, $sortDir) ?><th>Deskripsi</th><?= sort_th('head', 'Kepala', $sortKey, $sortDir) ?><?= sort_th('emp', 'Karyawan Aktif', $sortKey, $sortDir, 'text-center') ?><th class="text-end">Aksi</th></tr></thead>
      <tbody>
      <?php if (!$rows): ?><tr><td colspan="6"><div class="empty-state"><i class="bi bi-diagram-3"></i>Tidak ada departemen.</div></td></tr><?php endif; ?>
      <?php foreach ($rows as $r): ?>
        <tr>
          <td><span class="chip chip-accent"><?= e($r['code']) ?></span></td>
          <td class="fw-semibold"><?= e($r['name']) ?></td>
          <td class="small text-muted" style="max-width:320px"><?= e($r['description'] ?: '-') ?></td>
          <td><?= e($r['head_name'] ?: '-') ?></td>
          <td class="text-center tabular"><a href="employees.php?department_id=<?= (int)$r['id'] ?>"><?= (int)$r['emp_count'] ?></a></td>
          <td class="text-end text-nowrap">
            <button class="btn btn-light btn-act" data-bs-toggle="modal" data-bs-target="#deptModal" data-title="Edit Departemen" aria-label="Edit"
              data-fill="<?= e(json_encode(['id' => $r['id'], 'code' => $r['code'], 'name' => $r['name'], 'description' => $r['description']])) ?>"><i class="bi bi-pencil"></i></button>
            <form method="post" class="d-inline"><?= csrf_field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= (int)$r['id'] ?>">
              <button class="btn btn-light btn-act text-danger" aria-label="Hapus" data-confirm="Hapus departemen <?= e($r['code']) ?>?" data-confirm-icon="warning" data-confirm-btn="Hapus"><i class="bi bi-trash"></i></button></form>
          </td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
  <?= render_pagination($p) ?>
</div>

<div class="modal fade" id="deptModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <form class="modal-content needs-validation" method="post" novalidate>
      <div class="modal-header"><h5 class="modal-title">Tambah Departemen</h5><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button></div>
      <div class="modal-body">
        <?= csrf_field() ?><input type="hidden" name="action" value="save"><input type="hidden" name="id" value="">
        <div class="row g-3">
          <div class="col-4"><label class="form-label" for="d_code">Kode</label><input class="form-control text-uppercase" id="d_code" name="code" required pattern="[A-Za-z0-9]{2,10}" maxlength="10"></div>
          <div class="col-8"><label class="form-label" for="d_name">Nama</label><input class="form-control" id="d_name" name="name" required minlength="2" maxlength="100"></div>
          <div class="col-12"><label class="form-label" for="d_desc">Deskripsi</label><textarea class="form-control" id="d_desc" name="description" rows="3" maxlength="255"></textarea></div>
        </div>
      </div>
      <div class="modal-footer"><button type="button" class="btn btn-light" data-bs-dismiss="modal">Batal</button><button class="btn btn-primary">Simpan</button></div>
    </form>
  </div>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
