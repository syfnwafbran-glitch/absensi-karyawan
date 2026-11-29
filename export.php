<?php
/**
 * Endpoint export data absensi.
 *   report = detail (default) | recap
 *   format = json (dipakai export.js untuk membuat Excel .xlsx & PDF) | csv (unduhan langsung)
 * Hak akses mengikuti role (karyawan hanya datanya sendiri, kepala hanya departemennya).
 */
require __DIR__ . '/includes/auth.php';
require __DIR__ . '/includes/attendance_filter.php';
require_login();

$report = get('report') === 'recap' ? 'recap' : 'detail';
$format = get('format') === 'csv' ? 'csv' : 'json';

if ($report === 'recap') {
    if (is_karyawan()) {
        http_response_code(403);
        exit('Akses ditolak');
    }
    [$f, $where, $params] = recap_filters();
    $rows = recap_rows($f, $where, $params, 'd.code ASC, e.name ASC');
    [$y, $m] = explode('-', $f['month']);
    $title = 'Rekap Kehadiran Karyawan';
    $subtitle = 'Periode ' . BULAN[(int)$m] . ' ' . $y;
    $columns = ['No', 'NIK', 'Nama', 'Departemen', 'Jabatan', 'Hadir', 'Terlambat', 'Izin', 'Sakit', 'Alpha', 'Total Telat (mnt)', 'Hari Kerja', 'Kehadiran (%)'];
    $data = [];
    foreach ($rows as $i => $r) {
        $data[] = [$i + 1, $r['nik'], $r['name'], $r['dept_name'], $r['position'] ?? '-', (int)$r['hadir'], (int)$r['terlambat'],
                   (int)$r['izin'], (int)$r['sakit'], (int)$r['alpha'], (int)$r['late_total'], (int)$r['workdays'], (float)$r['rate']];
    }
    $filename = 'rekap-kehadiran-' . $f['month'];
} else {
    [$f, $where, $params] = attendance_filters();
    $rows = fetch_all('SELECT a.*, e.nik, e.name, d.name AS dept_name ' . ATT_FROM . ' ' . $where . ' ORDER BY a.date ASC, d.code ASC, e.name ASC', $params);
    $title = 'Laporan Absensi Karyawan';
    $subtitle = 'Periode ' . tgl_indo($f['date_from']) . ' s.d. ' . tgl_indo($f['date_to']);
    $columns = ['No', 'NIK', 'Nama', 'Departemen', 'Tanggal', 'Jam Masuk', 'Jam Pulang', 'Status', 'Keterlambatan (mnt)', 'Keterangan'];
    $data = [];
    foreach ($rows as $i => $r) {
        $data[] = [$i + 1, $r['nik'], $r['name'], $r['dept_name'], $r['date'], jam($r['check_in']), jam($r['check_out']),
                   $r['status'], (int)$r['late_minutes'], $r['note'] ?: '-'];
    }
    $filename = 'laporan-absensi-' . $f['date_from'] . '_' . $f['date_to'];
}

$scope = is_kepala() ? 'Departemen ' . user()['department_name'] : (is_karyawan() ? user()['name'] . ' (' . user()['nik'] . ')' : 'Semua departemen');
if (is_admin() && !empty($f['department_id'])) {
    $scope = 'Departemen ' . (fetch_value('SELECT name FROM departments WHERE id = ?', [$f['department_id']]) ?? '-');
}

if ($format === 'csv') {
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="' . $filename . '.csv"');
    $out = fopen('php://output', 'w');
    fwrite($out, "\xEF\xBB\xBF"); // BOM agar Excel membaca UTF-8
    fputcsv($out, [$title], ';');
    fputcsv($out, [$subtitle . ' — ' . $scope], ';');
    fputcsv($out, [], ';');
    fputcsv($out, $columns, ';');
    foreach ($data as $row) {
        // Cegah CSV/formula injection
        $row = array_map(fn($v) => is_string($v) && preg_match('/^[=+\-@]/', $v) ? "'" . $v : $v, $row);
        fputcsv($out, $row, ';');
    }
    fclose($out);
    exit;
}

header('Content-Type: application/json; charset=utf-8');
echo json_encode([
    'title'     => $title,
    'subtitle'  => $subtitle,
    'scope'     => $scope,
    'company'   => COMPANY_NAME,
    'generated' => tgl_indo(date('Y-m-d')) . ' ' . date('H:i') . ' oleh ' . user()['name'],
    'filename'  => $filename,
    'columns'   => $columns,
    'rows'      => $data,
], JSON_UNESCAPED_UNICODE);
