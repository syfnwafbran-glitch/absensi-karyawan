<?php
require __DIR__ . '/includes/auth.php';
require_role(['admin']);

$pageTitle = 'Jabatan';
$activeMenu = 'positions';

if (is_post()) {
    verify_csrf();
    $action = post('action');
    if ($action === 'save') {
        $id = (int)post('id');
        $name = post('name');
        $level = (int)post('level');
        $desc = mb_substr(post('description'), 0, 255);
        $err = [];
        if (mb_strlen($name) < 2 || mb_strlen($name) > 100) $err[] = 'Nama jabatan 2–100 karakter.';
        if ($level < 1 || $level > 10) $err[] = 'Level 1–10.';
        if (fetch_value('SELECT COUNT(*) FROM positions WHERE name = ? AND id <> ?', [$name, $id])) $err[] = 'Nama jabatan sudah ada.';
        if ($err) {
            flash('danger', implode(' ', $err));
        } elseif ($id) {
            q('UPDATE positions SET name=?, level=?, description=?, updated_at=? WHERE id=?', [$name, $level, $desc ?: null, date('Y-m-d H:i:s'), $id]);
            flash('success', "Jabatan $name diperbarui.");
        } else {
            $now = date('Y-m-d H:i:s');
            q('INSERT INTO positions (name, level, description, created_at, updated_at) VALUES (?,?,?,?,?)', [$name, $level, $desc ?: null, $now, $now]);
            flash('success', "Jabatan $name ditambahkan.");
        }
    } elseif ($action === 'delete') {
        $id = (int)post('id');
        $used = (int)fetch_value('SELECT COUNT(*) FROM employees WHERE position_id = ?', [$id]);
        if ($used) {
            flash('danger', "Jabatan tidak dapat dihapus karena dipakai oleh $used karyawan.");
        } else {
            q('DELETE FROM positions WHERE id = ?', [$id]);
            flash('success', 'Jabatan dihapus.');
        }
    }
    redirect('positions.php');
}

$search = mb_substr(get('q'), 0, 60);
$where = '';
$params = [];
if ($search !== '') {
    $where = 'WHERE p.name LIKE ? OR p.description LIKE ?';
    $params = ['%' . $search . '%', '%' . $search . '%'];
}
[$sortKey, $sortDir, $orderBy] = sort_params(['name' => 'p.name', 'level' => 'p.level', 'emp' => 'emp_count'], 'level');
$total = (int)fetch_value("SELECT COUNT(*) FROM positions p $where", $params);
$p = paginate($total, per_page_value());
$rows = fetch_all("SELECT p.*, (SELECT COUNT(*) FROM employees e WHERE e.position_id = p.id) AS emp_count
                   FROM positions p $where ORDER BY $orderBy, p.name LIMIT " . (int)$p['per_page'] . ' OFFSET ' . (int)$p['offset'], $params);

require __DIR__ . '/includes/header.php';
?>
<div class="panel">
  <div class="panel-head">
    <div><h2>Daftar Jabatan</h2><div class="sub"><?= $total ?> jabatan · level 1 = tertinggi</div></div>
    <button class="btn btn-sm btn-primary ms-auto" data-bs-toggle="modal" data-bs-target="#posModal" data-fill='{}' data-title="Tambah Jabatan"><i class="bi bi-plus-lg me-1"></i>Tambah</button>
  </div>
  <form class="toolbar" method="get">
    <?= keep_sort_fields() ?>
    <div class="search"><i class="bi bi-search"></i><input type="search" class="form-control form-control-sm" name="q" value="<?= e($search) ?>" placeholder="Cari jabatan…" aria-label="Cari"></div>
    <?= per_page_select() ?>
    <button class="btn btn-sm btn-primary">Cari</button>
  </form>
  <div class="table-wrap">
    <table class="table">
      <thead><tr><?= sort_th('level', 'Level', $sortKey, $sortDir) ?><?= sort_th('name', 'Nama Jabatan', $sortKey, $sortDir) ?><th>Deskripsi</th><?= sort_th('emp', 'Jumlah Karyawan', $sortKey, $sortDir, 'text-center') ?><th class="text-end">Aksi</th></tr></thead>
      <tbody>
      <?php if (!$rows): ?><tr><td colspan="5"><div class="empty-state"><i class="bi bi-briefcase"></i>Tidak ada jabatan.</div></td></tr><?php endif; ?>
      <?php foreach ($rows as $r): ?>
        <tr>
          <td><span class="chip">L<?= (int)$r['level'] ?></span></td>
          <td class="fw-semibold"><?= e($r['name']) ?></td>
          <td class="small text-muted"><?= e($r['description'] ?: '-') ?></td>
          <td class="text-center tabular"><a href="employees.php?position_id=<?= (int)$r['id'] ?>"><?= (int)$r['emp_count'] ?></a></td>
          <td class="text-end text-nowrap">
            <button class="btn btn-light btn-act" data-bs-toggle="modal" data-bs-target="#posModal" data-title="Edit Jabatan" aria-label="Edit"
              data-fill="<?= e(json_encode(['id' => $r['id'], 'name' => $r['name'], 'level' => $r['level'], 'description' => $r['description']])) ?>"><i class="bi bi-pencil"></i></button>
            <form method="post" class="d-inline"><?= csrf_field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= (int)$r['id'] ?>">
              <button class="btn btn-light btn-act text-danger" aria-label="Hapus" data-confirm="Hapus jabatan <?= e($r['name']) ?>?" data-confirm-icon="warning" data-confirm-btn="Hapus"><i class="bi bi-trash"></i></button></form>
          </td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
  <?= render_pagination($p) ?>
</div>

<div class="modal fade" id="posModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <form class="modal-content needs-validation" method="post" novalidate>
      <div class="modal-header"><h5 class="modal-title">Tambah Jabatan</h5><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button></div>
      <div class="modal-body">
        <?= csrf_field() ?><input type="hidden" name="action" value="save"><input type="hidden" name="id" value="">
        <div class="row g-3">
          <div class="col-8"><label class="form-label" for="p_name">Nama Jabatan</label><input class="form-control" id="p_name" name="name" required minlength="2" maxlength="100"></div>
          <div class="col-4"><label class="form-label" for="p_level">Level</label><input type="number" class="form-control" id="p_level" name="level" min="1" max="10" required data-default="5"></div>
          <div class="col-12"><label class="form-label" for="p_desc">Deskripsi</label><textarea class="form-control" id="p_desc" name="description" rows="3" maxlength="255"></textarea></div>
        </div>
      </div>
      <div class="modal-footer"><button type="button" class="btn btn-light" data-bs-dismiss="modal">Batal</button><button class="btn btn-primary">Simpan</button></div>
    </form>
  </div>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
