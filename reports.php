<?php
require __DIR__ . '/includes/auth.php';
require __DIR__ . '/includes/attendance_filter.php';
require_role(['admin', 'kepala']);

$pageTitle = 'Laporan Absensi';
$activeMenu = 'reports';

[$f, $where, $params] = attendance_filters();

// Ringkasan per departemen
$deptSummary = fetch_all(
    'SELECT d.code, d.name, COUNT(*) AS total,
        SUM(CASE WHEN a.status=\'Hadir\' THEN 1 ELSE 0 END) AS hadir,
        SUM(CASE WHEN a.status=\'Terlambat\' THEN 1 ELSE 0 END) AS terlambat,
        SUM(CASE WHEN a.status=\'Izin\' THEN 1 ELSE 0 END) AS izin,
        SUM(CASE WHEN a.status=\'Sakit\' THEN 1 ELSE 0 END) AS sakit,
        SUM(CASE WHEN a.status=\'Alpha\' THEN 1 ELSE 0 END) AS alpha,
        COALESCE(SUM(a.late_minutes),0) AS late_total
     ' . ATT_FROM . ' ' . $where . ' GROUP BY d.code, d.name ORDER BY d.code',
    $params
);
$tot = ['total' => 0, 'hadir' => 0, 'terlambat' => 0, 'izin' => 0, 'sakit' => 0, 'alpha' => 0, 'late_total' => 0];
foreach ($deptSummary as $r) foreach ($tot as $k => $v) $tot[$k] += (int)$r[$k];

// Detail (paginated)
[$sortKey, $sortDir, $orderBy] = sort_params(ATT_SORTS, 'date', 'desc');
$p = paginate($tot['total'], per_page_value());
$rows = fetch_all('SELECT a.*, e.nik, e.name, d.code AS dept_code ' . ATT_FROM . ' ' . $where
    . " ORDER BY $orderBy, e.name ASC LIMIT " . (int)$p['per_page'] . ' OFFSET ' . (int)$p['offset'], $params);

$departments = fetch_all('SELECT id, code, name FROM departments ORDER BY name');
$exportQs = http_build_query(array_filter(['report' => 'detail', 'q' => $f['q'], 'department_id' => $f['department_id'] ?: '',
    'status' => $f['status'], 'date_from' => $f['date_from'], 'date_to' => $f['date_to'], 'employee_id' => $f['employee_id'] ?: '']));
$recapQs = http_build_query(array_filter(['report' => 'recap', 'month' => substr($f['date_to'], 0, 7), 'department_id' => $f['department_id'] ?: '']));

require __DIR__ . '/includes/header.php';
?>
<div class="panel mb-3">
  <form class="toolbar border-0" method="get">
    <div class="search"><i class="bi bi-search"></i><input type="search" class="form-control form-control-sm" name="q" value="<?= e($f['q']) ?>" placeholder="Cari NIK, nama, keterangan…" aria-label="Cari"></div>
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
    <button class="btn btn-sm btn-primary"><i class="bi bi-funnel me-1"></i>Tampilkan</button>
    <a class="btn btn-sm btn-light" href="reports.php">Reset</a>
  </form>
</div>

<div class="row g-3 mb-3">
  <div class="col-xl-8">
    <div class="panel h-100">
      <div class="panel-head">
        <div><h2>Ringkasan per Departemen</h2><div class="sub"><?= e(tgl_indo($f['date_from'])) ?> – <?= e(tgl_indo($f['date_to'])) ?></div></div>
      </div>
      <div class="table-wrap">
        <table class="table">
          <thead><tr><th>Departemen</th><th class="text-center">Hadir</th><th class="text-center">Terlambat</th><th class="text-center">Izin</th><th class="text-center">Sakit</th><th class="text-center">Alpha</th><th class="text-center">Total</th><th>Tingkat Hadir</th></tr></thead>
          <tbody>
          <?php if (!$deptSummary): ?><tr><td colspan="8"><div class="empty-state"><i class="bi bi-inbox"></i>Tidak ada data pada periode ini.</div></td></tr><?php endif; ?>
          <?php foreach ($deptSummary as $r): $rate = $r['total'] ? round(($r['hadir'] + $r['terlambat']) / $r['total'] * 100, 1) : 0; ?>
            <tr>
              <td><span class="chip me-1"><?= e($r['code']) ?></span><span class="small"><?= e($r['name']) ?></span></td>
              <td class="text-center tabular"><?= (int)$r['hadir'] ?></td>
              <td class="text-center tabular"><?= (int)$r['terlambat'] ?></td>
              <td class="text-center tabular"><?= (int)$r['izin'] ?></td>
              <td class="text-center tabular"><?= (int)$r['sakit'] ?></td>
              <td class="text-center tabular"><?= (int)$r['alpha'] ?></td>
              <td class="text-center tabular fw-semibold"><?= (int)$r['total'] ?></td>
              <td class="tabular fw-semibold"><?= $rate ?>%</td>
            </tr>
          <?php endforeach; ?>
          <?php if ($deptSummary): $rate = $tot['total'] ? round(($tot['hadir'] + $tot['terlambat']) / $tot['total'] * 100, 1) : 0; ?>
            <tr class="table-light fw-semibold">
              <td>Total</td><td class="text-center"><?= $tot['hadir'] ?></td><td class="text-center"><?= $tot['terlambat'] ?></td><td class="text-center"><?= $tot['izin'] ?></td>
              <td class="text-center"><?= $tot['sakit'] ?></td><td class="text-center"><?= $tot['alpha'] ?></td><td class="text-center"><?= $tot['total'] ?></td><td><?= $rate ?>%</td>
            </tr>
          <?php endif; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
  <div class="col-xl-4">
    <div class="panel h-100">
      <div class="panel-head"><h2>Unduh Laporan</h2></div>
      <div class="panel-body d-grid gap-2">
        <div class="small text-muted mb-1">Detail absensi sesuai filter (<?= $tot['total'] ?> baris)</div>
        <button class="btn btn-light text-start" data-export="excel" data-src="export.php?<?= e($exportQs) ?>"><i class="bi bi-file-earmark-excel text-success me-2"></i>Detail — Excel (.xlsx)</button>
        <button class="btn btn-light text-start" data-export="pdf" data-src="export.php?<?= e($exportQs) ?>"><i class="bi bi-file-earmark-pdf text-danger me-2"></i>Detail — PDF</button>
        <a class="btn btn-light text-start" href="export.php?<?= e($exportQs) ?>&amp;format=csv"><i class="bi bi-filetype-csv me-2"></i>Detail — CSV</a>
        <hr class="my-2">
        <div class="small text-muted mb-1">Rekap per karyawan bulan <?= BULAN[(int)substr($f['date_to'], 5, 2)] ?> <?= substr($f['date_to'], 0, 4) ?></div>
        <button class="btn btn-light text-start" data-export="excel" data-src="export.php?<?= e($recapQs) ?>"><i class="bi bi-file-earmark-excel text-success me-2"></i>Rekap — Excel (.xlsx)</button>
        <button class="btn btn-light text-start" data-export="pdf" data-src="export.php?<?= e($recapQs) ?>"><i class="bi bi-file-earmark-pdf text-danger me-2"></i>Rekap — PDF</button>
      </div>
    </div>
  </div>
</div>

<div class="panel">
  <div class="panel-head"><div><h2>Detail Absensi</h2><div class="sub"><?= $tot['total'] ?> catatan</div></div>
    <form method="get" class="ms-auto">
      <?php foreach (['q', 'department_id', 'status', 'date_from', 'date_to', 'sort', 'dir'] as $k): if (get($k) !== ''): ?><input type="hidden" name="<?= $k ?>" value="<?= e(get($k)) ?>"><?php endif; endforeach; ?>
      <?= per_page_select() ?>
    </form>
  </div>
  <div class="table-wrap">
    <table class="table">
      <thead><tr>
        <?= sort_th('date', 'Tanggal', $sortKey, $sortDir) ?><?= sort_th('nik', 'NIK', $sortKey, $sortDir) ?><?= sort_th('name', 'Nama', $sortKey, $sortDir) ?>
        <?= sort_th('dept', 'Dept', $sortKey, $sortDir) ?><?= sort_th('in', 'Masuk', $sortKey, $sortDir) ?><?= sort_th('out', 'Pulang', $sortKey, $sortDir) ?>
        <?= sort_th('status', 'Status', $sortKey, $sortDir) ?><?= sort_th('late', 'Keterlambatan', $sortKey, $sortDir) ?><th>Keterangan</th>
      </tr></thead>
      <tbody>
      <?php if (!$rows): ?><tr><td colspan="9"><div class="empty-state"><i class="bi bi-inbox"></i>Tidak ada data.</div></td></tr><?php endif; ?>
      <?php foreach ($rows as $r): ?>
        <tr>
          <td class="text-nowrap"><?= e(tgl_short($r['date'])) ?></td><td class="tabular"><?= e($r['nik']) ?></td><td class="fw-semibold"><?= e($r['name']) ?></td>
          <td><span class="chip"><?= e($r['dept_code']) ?></span></td><td class="tabular"><?= e(jam($r['check_in'])) ?></td><td class="tabular"><?= e(jam($r['check_out'])) ?></td>
          <td><?= status_badge($r['status']) ?></td><td class="tabular"><?= e(menit_label((int)$r['late_minutes'])) ?></td><td class="small text-muted"><?= e($r['note'] ?: '-') ?></td>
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
