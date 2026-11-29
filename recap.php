<?php
require __DIR__ . '/includes/auth.php';
require __DIR__ . '/includes/attendance_filter.php';
require_role(['admin', 'kepala']);

$pageTitle = 'Rekap Kehadiran';
$activeMenu = 'recap';

[$f, $where, $params] = recap_filters();
[$sortKey, $sortDir, $orderBy] = sort_params(RECAP_SORTS, 'name', 'asc');
$total = (int)fetch_value('SELECT COUNT(*) FROM employees e ' . $where, $params);
$p = paginate($total, per_page_value());
$rows = recap_rows($f, $where, $params, $orderBy, 'LIMIT ' . (int)$p['per_page'] . ' OFFSET ' . (int)$p['offset']);

// Ringkasan seluruh hasil filter (bukan hanya halaman ini)
$all = recap_rows($f, $where, $params, 'e.name ASC');
$sum = ['hadir' => 0, 'terlambat' => 0, 'izin' => 0, 'sakit' => 0, 'alpha' => 0, 'late_total' => 0];
$rateSum = 0;
foreach ($all as $r) {
    foreach ($sum as $k => $v) $sum[$k] += (int)$r[$k];
    $rateSum += $r['rate'];
}
$avgRate = $all ? round($rateSum / count($all), 1) : 0;

$departments = fetch_all('SELECT id, code, name FROM departments ORDER BY name');
[$y, $m] = explode('-', $f['month']);
$exportQs = http_build_query(array_filter(['report' => 'recap', 'month' => $f['month'], 'q' => $f['q'], 'department_id' => $f['department_id'] ?: '']));

require __DIR__ . '/includes/header.php';
?>
<div class="stat-grid mb-3">
  <div class="stat"><div class="stat-top"><span class="stat-label">Rata-rata Kehadiran</span><span class="stat-ic ic-accent"><i class="bi bi-percent"></i></span></div><div class="stat-value"><?= $avgRate ?>%</div><div class="stat-note"><?= count($all) ?> karyawan</div></div>
  <div class="stat"><div class="stat-top"><span class="stat-label">Hadir</span><span class="stat-ic ic-hadir"><i class="bi bi-check2-circle"></i></span></div><div class="stat-value"><?= $sum['hadir'] ?></div><div class="stat-note">hari-orang</div></div>
  <div class="stat"><div class="stat-top"><span class="stat-label">Terlambat</span><span class="stat-ic ic-telat"><i class="bi bi-alarm"></i></span></div><div class="stat-value"><?= $sum['terlambat'] ?></div><div class="stat-note">total <?= e(menit_label($sum['late_total'])) ?></div></div>
  <div class="stat"><div class="stat-top"><span class="stat-label">Izin</span><span class="stat-ic ic-izin"><i class="bi bi-envelope-paper"></i></span></div><div class="stat-value"><?= $sum['izin'] ?></div><div class="stat-note">hari-orang</div></div>
  <div class="stat"><div class="stat-top"><span class="stat-label">Sakit</span><span class="stat-ic ic-sakit"><i class="bi bi-bandaid"></i></span></div><div class="stat-value"><?= $sum['sakit'] ?></div><div class="stat-note">hari-orang</div></div>
  <div class="stat"><div class="stat-top"><span class="stat-label">Alpha</span><span class="stat-ic ic-alpha"><i class="bi bi-x-circle"></i></span></div><div class="stat-value"><?= $sum['alpha'] ?></div><div class="stat-note">hari-orang</div></div>
</div>

<div class="panel">
  <div class="panel-head">
    <div><h2>Rekap Kehadiran — <?= BULAN[(int)$m] ?> <?= e($y) ?></h2><div class="sub"><?= is_kepala() ? 'Departemen ' . e(user()['department_name']) : 'Per karyawan, seluruh departemen' ?></div></div>
    <div class="ms-auto d-flex gap-2">
      <button class="btn btn-sm btn-light" data-export="excel" data-src="export.php?<?= e($exportQs) ?>"><i class="bi bi-file-earmark-excel me-1 text-success"></i>Excel</button>
      <button class="btn btn-sm btn-light" data-export="pdf" data-src="export.php?<?= e($exportQs) ?>"><i class="bi bi-file-earmark-pdf me-1 text-danger"></i>PDF</button>
    </div>
  </div>
  <form class="toolbar" method="get">
    <?= keep_sort_fields() ?>
    <div class="search"><i class="bi bi-search"></i><input type="search" class="form-control form-control-sm" name="q" value="<?= e($f['q']) ?>" placeholder="Cari NIK atau nama…" aria-label="Cari"></div>
    <input type="month" class="form-control form-control-sm w-auto" name="month" value="<?= e($f['month']) ?>" aria-label="Bulan">
    <?php if (is_admin()): ?>
      <select name="department_id" class="form-select form-select-sm w-auto" aria-label="Departemen">
        <option value="">Semua departemen</option>
        <?php foreach ($departments as $d): ?><option value="<?= (int)$d['id'] ?>" <?= $f['department_id'] == $d['id'] ? 'selected' : '' ?>><?= e($d['code']) ?> — <?= e($d['name']) ?></option><?php endforeach; ?>
      </select>
    <?php endif; ?>
    <?= per_page_select() ?>
    <button class="btn btn-sm btn-primary"><i class="bi bi-funnel me-1"></i>Terapkan</button>
    <a class="btn btn-sm btn-light" href="recap.php">Reset</a>
  </form>
  <div class="table-wrap">
    <table class="table">
      <thead><tr>
        <?= sort_th('nik', 'NIK', $sortKey, $sortDir) ?>
        <?= sort_th('name', 'Nama', $sortKey, $sortDir) ?>
        <?= sort_th('dept', 'Dept', $sortKey, $sortDir) ?>
        <?= sort_th('hadir', 'Hadir', $sortKey, $sortDir, 'text-center') ?>
        <?= sort_th('terlambat', 'Terlambat', $sortKey, $sortDir, 'text-center') ?>
        <?= sort_th('izin', 'Izin', $sortKey, $sortDir, 'text-center') ?>
        <?= sort_th('sakit', 'Sakit', $sortKey, $sortDir, 'text-center') ?>
        <?= sort_th('alpha', 'Alpha', $sortKey, $sortDir, 'text-center') ?>
        <?= sort_th('late', 'Total Telat', $sortKey, $sortDir) ?>
        <?= sort_th('rate', 'Kehadiran', $sortKey, $sortDir) ?>
        <th></th>
      </tr></thead>
      <tbody>
      <?php if (!$rows): ?><tr><td colspan="11"><div class="empty-state"><i class="bi bi-search"></i>Tidak ada karyawan yang cocok.</div></td></tr><?php endif; ?>
      <?php foreach ($rows as $r):
          $rateCls = $r['rate'] >= 95 ? 'bg-success' : ($r['rate'] >= 85 ? 'bg-warning' : 'bg-danger'); ?>
        <tr>
          <td class="tabular"><?= e($r['nik']) ?></td>
          <td><div class="emp-name"><?= e($r['name']) ?></div><div class="emp-sub"><?= e($r['position'] ?? '-') ?></div></td>
          <td><span class="chip"><?= e($r['dept_code']) ?></span></td>
          <td class="text-center tabular"><?= (int)$r['hadir'] ?></td>
          <td class="text-center tabular"><?= (int)$r['terlambat'] ?></td>
          <td class="text-center tabular"><?= (int)$r['izin'] ?></td>
          <td class="text-center tabular"><?= (int)$r['sakit'] ?></td>
          <td class="text-center tabular"><?= (int)$r['alpha'] ?></td>
          <td class="tabular text-nowrap"><?= e(menit_label((int)$r['late_total'])) ?></td>
          <td style="min-width:140px">
            <div class="d-flex align-items-center gap-2">
              <div class="progress flex-grow-1" style="height:6px" role="progressbar" aria-valuenow="<?= e($r['rate']) ?>" aria-valuemin="0" aria-valuemax="100"><div class="progress-bar <?= $rateCls ?>" style="width:<?= e($r['rate']) ?>%"></div></div>
              <span class="small tabular fw-semibold"><?= e($r['rate']) ?>%</span>
            </div>
            <div class="emp-sub"><?= (int)$r['present'] ?>/<?= (int)$r['workdays'] ?> hari kerja</div>
          </td>
          <td><a class="btn btn-light btn-act" href="history.php?employee_id=<?= (int)$r['id'] ?>&date_from=<?= e($f['from']) ?>&date_to=<?= e($f['to']) ?>" aria-label="Detail" title="Lihat detail"><i class="bi bi-eye"></i></a></td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
  <?= render_pagination($p) ?>
</div>
<?php
$extraScripts = '<script src="https://cdnjs.cloudflare.com/ajax/libs/xlsx/0.18.5/xlsx.full.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf/2.5.1/jspdf.umd.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf-autotable/3.8.2/jspdf.plugin.autotable.min.js"></script>
<script src="assets/js/export.js?v=1"></script>';
require __DIR__ . '/includes/footer.php';
