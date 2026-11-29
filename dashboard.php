<?php
require __DIR__ . '/includes/auth.php';
require_login();
auto_mark_alpha();

$u = user();
$today = date('Y-m-d');
$dep = scope_department_id();
$depWhere = $dep ? ' AND e.department_id = ' . (int)$dep : '';

$pageTitle = 'Dashboard';
$activeMenu = 'dashboard';

$colors = ['Hadir' => '#12925F', 'Terlambat' => '#D69E2E', 'Izin' => '#2563A8', 'Sakit' => '#7C4DBE', 'Alpha' => '#C2413A'];

if (!is_karyawan()) {
    // ---------- Statistik admin / kepala departemen ----------
    $totalEmp = (int)fetch_value("SELECT COUNT(*) FROM employees e WHERE e.status = 'Aktif' $depWhere");
    $totalDept = (int)fetch_value('SELECT COUNT(*) FROM departments');
    $counts = array_fill_keys(STATUSES, 0);
    foreach (fetch_all("SELECT a.status, COUNT(*) AS c FROM attendance a JOIN employees e ON e.id = a.employee_id
                        WHERE a.date = ? $depWhere GROUP BY a.status", [$today]) as $r) {
        $counts[$r['status']] = (int)$r['c'];
    }
    $sudahAbsen = array_sum($counts);
    $belumAbsen = max(0, $totalEmp - $sudahAbsen);

    // ---------- Grafik per departemen ----------
    $range = get('range') === 'today' ? 'today' : '30d';
    $from = $range === 'today' ? $today : date('Y-m-d', strtotime('-29 day'));
    $deptRows = fetch_all(
        "SELECT d.id, d.code, d.name,
            SUM(CASE WHEN a.status='Hadir' THEN 1 ELSE 0 END) AS hadir,
            SUM(CASE WHEN a.status='Terlambat' THEN 1 ELSE 0 END) AS terlambat,
            SUM(CASE WHEN a.status='Izin' THEN 1 ELSE 0 END) AS izin,
            SUM(CASE WHEN a.status='Sakit' THEN 1 ELSE 0 END) AS sakit,
            SUM(CASE WHEN a.status='Alpha' THEN 1 ELSE 0 END) AS alpha
         FROM departments d
         LEFT JOIN employees e ON e.department_id = d.id AND e.status = 'Aktif'
         LEFT JOIN attendance a ON a.employee_id = e.id AND a.date BETWEEN ? AND ?
         " . ($dep ? 'WHERE d.id = ' . (int)$dep : '') . "
         GROUP BY d.id, d.code, d.name ORDER BY d.id",
        [$from, $today]
    );
    $deptChart = ['labels' => array_column($deptRows, 'code'), 'names' => array_column($deptRows, 'name'), 'datasets' => []];
    foreach (STATUSES as $s) {
        $deptChart['datasets'][] = ['label' => $s, 'data' => array_map('intval', array_column($deptRows, strtolower($s))), 'backgroundColor' => $colors[$s]];
    }

    // ---------- Grafik 7 hari terakhir ----------
    $days = [];
    for ($i = 6; $i >= 0; $i--) $days[] = date('Y-m-d', strtotime("-$i day"));
    $matrix = [];
    foreach (fetch_all("SELECT a.date, a.status, COUNT(*) AS c FROM attendance a JOIN employees e ON e.id = a.employee_id
                        WHERE a.date BETWEEN ? AND ? $depWhere GROUP BY a.date, a.status", [$days[0], $today]) as $r) {
        $matrix[$r['status']][$r['date']] = (int)$r['c'];
    }
    $weekChart = ['labels' => array_map(fn($d) => substr(HARI[(int)date('w', strtotime($d))], 0, 3) . ' ' . date('d/m', strtotime($d)), $days), 'datasets' => []];
    foreach (STATUSES as $s) {
        $weekChart['datasets'][] = ['label' => $s, 'data' => array_map(fn($d) => $matrix[$s][$d] ?? 0, $days),
            'borderColor' => $colors[$s], 'backgroundColor' => $colors[$s], 'tension' => .35, 'pointRadius' => 3, 'borderWidth' => 2];
    }

    // ---------- Absensi terbaru hari ini ----------
    $latest = fetch_all(
        "SELECT a.*, e.nik, e.name, d.code AS dept FROM attendance a
         JOIN employees e ON e.id = a.employee_id JOIN departments d ON d.id = e.department_id
         WHERE a.date = ? $depWhere
         ORDER BY CASE WHEN a.check_in IS NULL THEN 1 ELSE 0 END, a.check_in DESC, e.name LIMIT 8",
        [$today]
    );
} else {
    // ---------- Dashboard karyawan ----------
    $monthStart = date('Y-m-01');
    $counts = array_fill_keys(STATUSES, 0);
    foreach (fetch_all('SELECT status, COUNT(*) AS c FROM attendance WHERE employee_id = ? AND date BETWEEN ? AND ? GROUP BY status',
                       [$u['employee_id'], $monthStart, $today]) as $r) {
        $counts[$r['status']] = (int)$r['c'];
    }
    $lateTotal = (int)fetch_value('SELECT COALESCE(SUM(late_minutes),0) FROM attendance WHERE employee_id = ? AND date BETWEEN ? AND ?',
                                  [$u['employee_id'], $monthStart, $today]);
    $todayRec = fetch_one('SELECT * FROM attendance WHERE employee_id = ? AND date = ?', [$u['employee_id'], $today]);
    $recent = fetch_all('SELECT * FROM attendance WHERE employee_id = ? ORDER BY date DESC LIMIT 7', [$u['employee_id']]);
    $totalRec = array_sum($counts);
    $rate = $totalRec ? round(($counts['Hadir'] + $counts['Terlambat']) / $totalRec * 100) : 0;
    $schedule = get_schedule($u['schedule_id']);
}

$extraScripts = '<script src="https://cdnjs.cloudflare.com/ajax/libs/Chart.js/4.4.1/chart.umd.min.js"></script>';
require __DIR__ . '/includes/header.php';
?>

<?php if (!is_karyawan()): ?>
  <div class="d-flex flex-wrap align-items-end justify-content-between gap-2 mb-3">
    <div>
      <h2 class="h5 fw-bold mb-1">Halo, <?= e($u['name']) ?> 👋</h2>
      <div class="text-muted">
        <?= $dep ? 'Ringkasan kehadiran Departemen <b>' . e($u['department_name']) . '</b>' : 'Ringkasan kehadiran seluruh departemen' ?> hari ini.
        <?php if ($belumAbsen): ?><span class="chip ms-1"><?= $belumAbsen ?> belum absen</span><?php endif; ?>
      </div>
    </div>
    <a href="reports.php" class="btn btn-light"><i class="bi bi-file-earmark-arrow-down me-1"></i> Laporan</a>
  </div>

  <div class="stat-grid mb-4">
    <div class="stat"><div class="stat-top"><span class="stat-label">Total Karyawan</span><span class="stat-ic ic-neutral"><i class="bi bi-people"></i></span></div>
      <div class="stat-value"><?= $totalEmp ?></div><div class="stat-note">Karyawan aktif<?= $dep ? ' di ' . e($u['department_code']) : '' ?></div></div>
    <div class="stat"><div class="stat-top"><span class="stat-label">Total Departemen</span><span class="stat-ic ic-accent"><i class="bi bi-diagram-3"></i></span></div>
      <div class="stat-value"><?= $totalDept ?></div><div class="stat-note">QA · Produksi · PPIC · GA · MTE · HR</div></div>
    <div class="stat"><div class="stat-top"><span class="stat-label">Hadir Hari Ini</span><span class="stat-ic ic-hadir"><i class="bi bi-check2-circle"></i></span></div>
      <div class="stat-value"><?= $counts['Hadir'] ?></div><div class="stat-note">Tepat waktu</div></div>
    <div class="stat"><div class="stat-top"><span class="stat-label">Terlambat</span><span class="stat-ic ic-telat"><i class="bi bi-alarm"></i></span></div>
      <div class="stat-value"><?= $counts['Terlambat'] ?></div><div class="stat-note">Masuk &gt; 08:15</div></div>
    <div class="stat"><div class="stat-top"><span class="stat-label">Izin</span><span class="stat-ic ic-izin"><i class="bi bi-envelope-paper"></i></span></div>
      <div class="stat-value"><?= $counts['Izin'] ?></div><div class="stat-note">Dengan keterangan</div></div>
    <div class="stat"><div class="stat-top"><span class="stat-label">Sakit</span><span class="stat-ic ic-sakit"><i class="bi bi-bandaid"></i></span></div>
      <div class="stat-value"><?= $counts['Sakit'] ?></div><div class="stat-note">Dengan keterangan</div></div>
    <div class="stat"><div class="stat-top"><span class="stat-label">Alpha</span><span class="stat-ic ic-alpha"><i class="bi bi-x-circle"></i></span></div>
      <div class="stat-value"><?= $counts['Alpha'] ?></div><div class="stat-note">Tanpa keterangan</div></div>
  </div>

  <div class="row g-3 mb-4">
    <div class="col-xl-7">
      <div class="panel h-100">
        <div class="panel-head">
          <div><h2>Kehadiran per Departemen</h2><div class="sub"><?= $range === 'today' ? 'Hari ini' : '30 hari terakhir' ?></div></div>
          <div class="btn-group btn-group-sm ms-auto" role="group" aria-label="Rentang grafik">
            <a class="btn btn-<?= $range === 'today' ? 'primary' : 'light' ?>" href="dashboard.php?range=today">Hari ini</a>
            <a class="btn btn-<?= $range === '30d' ? 'primary' : 'light' ?>" href="dashboard.php">30 hari</a>
          </div>
        </div>
        <div class="panel-body"><div class="chart-box"><canvas id="deptChart" aria-label="Grafik kehadiran per departemen"></canvas></div></div>
      </div>
    </div>
    <div class="col-xl-5">
      <div class="panel h-100">
        <div class="panel-head"><div><h2>Absensi 7 Hari Terakhir</h2><div class="sub">Jumlah karyawan per status</div></div></div>
        <div class="panel-body"><div class="chart-box"><canvas id="weekChart" aria-label="Grafik absensi 7 hari terakhir"></canvas></div></div>
      </div>
    </div>
  </div>

  <div class="panel">
    <div class="panel-head">
      <div><h2>Absensi Hari Ini</h2><div class="sub"><?= e(tgl_indo($today, true)) ?></div></div>
      <a href="history.php?date_from=<?= e($today) ?>&date_to=<?= e($today) ?>" class="btn btn-sm btn-light ms-auto">Lihat semua <i class="bi bi-arrow-right"></i></a>
    </div>
    <div class="table-wrap">
      <table class="table">
        <thead><tr><th>Karyawan</th><th>Departemen</th><th>Masuk</th><th>Pulang</th><th>Status</th><th>Terlambat</th></tr></thead>
        <tbody>
        <?php if (!$latest): ?>
          <tr><td colspan="6"><div class="empty-state"><i class="bi bi-inbox"></i>Belum ada absensi hari ini.</div></td></tr>
        <?php else: foreach ($latest as $r): ?>
          <tr>
            <td><div class="emp-cell"><span class="avatar"><?= e(initials($r['name'])) ?></span><div><div class="emp-name"><?= e($r['name']) ?></div><div class="emp-sub"><?= e($r['nik']) ?></div></div></div></td>
            <td><span class="chip"><?= e($r['dept']) ?></span></td>
            <td class="tabular"><?= e(jam($r['check_in'])) ?></td>
            <td class="tabular"><?= e(jam($r['check_out'])) ?></td>
            <td><?= status_badge($r['status']) ?></td>
            <td class="tabular"><?= e(menit_label((int)$r['late_minutes'])) ?></td>
          </tr>
        <?php endforeach; endif; ?>
        </tbody>
      </table>
    </div>
  </div>

  <script>
  window.addEventListener('load', function () {
    Chart.defaults.font.family = 'Inter, system-ui, sans-serif';
    Chart.defaults.color = '#6B7787';
    const dept = <?= json_encode($deptChart, JSON_HEX_TAG | JSON_HEX_AMP) ?>;
    new Chart(document.getElementById('deptChart'), {
      type: 'bar',
      data: { labels: dept.labels, datasets: dept.datasets.map(d => Object.assign(d, { borderRadius: 4, maxBarThickness: 46 })) },
      options: {
        maintainAspectRatio: false,
        plugins: { legend: { position: 'bottom', labels: { usePointStyle: true, boxWidth: 8 } },
                   tooltip: { callbacks: { title: items => dept.names[items[0].dataIndex] } } },
        scales: { x: { stacked: true, grid: { display: false } }, y: { stacked: true, beginAtZero: true, ticks: { precision: 0 }, grid: { color: '#EEF1F5' } } }
      }
    });
    const week = <?= json_encode($weekChart, JSON_HEX_TAG | JSON_HEX_AMP) ?>;
    new Chart(document.getElementById('weekChart'), {
      type: 'line',
      data: week,
      options: {
        maintainAspectRatio: false, interaction: { mode: 'index', intersect: false },
        plugins: { legend: { position: 'bottom', labels: { usePointStyle: true, boxWidth: 8 } } },
        scales: { x: { grid: { display: false } }, y: { beginAtZero: true, ticks: { precision: 0 }, grid: { color: '#EEF1F5' } } }
      }
    });
  });
  </script>

<?php else: ?>
  <div class="row g-3 mb-4">
    <div class="col-lg-5">
      <div class="clock-card h-100">
        <div class="clock-date"><?= e(tgl_indo($today, true)) ?></div>
        <div class="clock-time my-2" data-live-clock><?= date('H:i:s') ?></div>
        <div class="small opacity-75">Jadwal <?= e(jam($schedule['start_time'])) ?>–<?= e(jam($schedule['end_time'])) ?> · toleransi <?= (int)$schedule['late_tolerance'] ?> menit</div>
        <div class="att-steps">
          <div class="att-step"><div class="lbl">Jam Masuk</div><div class="val"><?= e(jam($todayRec['check_in'] ?? null)) ?></div></div>
          <div class="att-step"><div class="lbl">Jam Pulang</div><div class="val"><?= e(jam($todayRec['check_out'] ?? null)) ?></div></div>
        </div>
        <div class="d-flex align-items-center justify-content-between mt-3">
          <div><?= $todayRec ? status_badge($todayRec['status']) : '<span class="small opacity-75">Belum absen hari ini</span>' ?></div>
          <a href="attendance.php" class="btn btn-absen-in btn-sm px-3">Buka Absensi <i class="bi bi-arrow-right"></i></a>
        </div>
      </div>
    </div>
    <div class="col-lg-7">
      <div class="stat-grid h-100" style="grid-template-columns:repeat(auto-fill,minmax(150px,1fr))">
        <div class="stat"><div class="stat-top"><span class="stat-label">Kehadiran Bulan Ini</span><span class="stat-ic ic-accent"><i class="bi bi-graph-up"></i></span></div><div class="stat-value"><?= $rate ?>%</div><div class="stat-note"><?= BULAN[(int)date('n')] ?> <?= date('Y') ?></div></div>
        <div class="stat"><div class="stat-top"><span class="stat-label">Hadir</span><span class="stat-ic ic-hadir"><i class="bi bi-check2-circle"></i></span></div><div class="stat-value"><?= $counts['Hadir'] ?></div><div class="stat-note">hari tepat waktu</div></div>
        <div class="stat"><div class="stat-top"><span class="stat-label">Terlambat</span><span class="stat-ic ic-telat"><i class="bi bi-alarm"></i></span></div><div class="stat-value"><?= $counts['Terlambat'] ?></div><div class="stat-note">total <?= e(menit_label($lateTotal)) ?></div></div>
        <div class="stat"><div class="stat-top"><span class="stat-label">Izin</span><span class="stat-ic ic-izin"><i class="bi bi-envelope-paper"></i></span></div><div class="stat-value"><?= $counts['Izin'] ?></div><div class="stat-note">hari</div></div>
        <div class="stat"><div class="stat-top"><span class="stat-label">Sakit</span><span class="stat-ic ic-sakit"><i class="bi bi-bandaid"></i></span></div><div class="stat-value"><?= $counts['Sakit'] ?></div><div class="stat-note">hari</div></div>
        <div class="stat"><div class="stat-top"><span class="stat-label">Alpha</span><span class="stat-ic ic-alpha"><i class="bi bi-x-circle"></i></span></div><div class="stat-value"><?= $counts['Alpha'] ?></div><div class="stat-note">hari</div></div>
      </div>
    </div>
  </div>

  <div class="row g-3">
    <div class="col-lg-5">
      <div class="panel h-100">
        <div class="panel-head"><div><h2>Komposisi Status</h2><div class="sub">Bulan <?= BULAN[(int)date('n')] ?></div></div></div>
        <div class="panel-body"><div class="chart-box"><canvas id="myChart" aria-label="Grafik komposisi status absensi"></canvas></div></div>
      </div>
    </div>
    <div class="col-lg-7">
      <div class="panel h-100">
        <div class="panel-head"><div><h2>7 Absensi Terakhir</h2></div><a class="btn btn-sm btn-light ms-auto" href="history.php">Riwayat lengkap <i class="bi bi-arrow-right"></i></a></div>
        <div class="table-wrap">
          <table class="table">
            <thead><tr><th>Tanggal</th><th>Masuk</th><th>Pulang</th><th>Status</th><th>Terlambat</th></tr></thead>
            <tbody>
            <?php if (!$recent): ?><tr><td colspan="5"><div class="empty-state"><i class="bi bi-inbox"></i>Belum ada data.</div></td></tr><?php endif; ?>
            <?php foreach ($recent as $r): ?>
              <tr><td><?= e(tgl_indo($r['date'], true)) ?></td><td class="tabular"><?= e(jam($r['check_in'])) ?></td><td class="tabular"><?= e(jam($r['check_out'])) ?></td><td><?= status_badge($r['status']) ?></td><td class="tabular"><?= e(menit_label((int)$r['late_minutes'])) ?></td></tr>
            <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      </div>
    </div>
  </div>
  <script>
  window.addEventListener('load', function () {
    Chart.defaults.font.family = 'Inter, system-ui, sans-serif';
    const c = <?= json_encode(array_values($counts)) ?>;
    new Chart(document.getElementById('myChart'), {
      type: 'doughnut',
      data: { labels: <?= json_encode(STATUSES) ?>, datasets: [{ data: c, backgroundColor: <?= json_encode(array_values($colors)) ?>, borderWidth: 2, borderColor: '#fff' }] },
      options: { maintainAspectRatio: false, cutout: '64%', plugins: { legend: { position: 'right', labels: { usePointStyle: true, boxWidth: 8 } } } }
    });
  });
  </script>
<?php endif; ?>

<?php require __DIR__ . '/includes/footer.php'; ?>
