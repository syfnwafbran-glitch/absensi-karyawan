<?php
/**
 * Filter absensi bersama (dipakai Riwayat, Laporan, dan Export).
 * Membaca parameter GET dan membangun klausa WHERE + parameter prepared statement
 * dengan memperhatikan hak akses role.
 */
function attendance_filters(): array
{
    $f = [
        'q'             => mb_substr(get('q'), 0, 60),
        'department_id' => (int)get('department_id'),
        'status'        => get('status'),
        'date_from'     => get('date_from'),
        'date_to'       => get('date_to'),
        'employee_id'   => (int)get('employee_id'),
    ];
    if (!valid_date($f['date_from'])) $f['date_from'] = date('Y-m-d', strtotime('-29 day'));
    if (!valid_date($f['date_to']))   $f['date_to'] = date('Y-m-d');
    if ($f['date_from'] > $f['date_to']) [$f['date_from'], $f['date_to']] = [$f['date_to'], $f['date_from']];
    if (!in_array($f['status'], STATUSES, true)) $f['status'] = '';

    $where = ['a.date BETWEEN ? AND ?'];
    $params = [$f['date_from'], $f['date_to']];

    // Hak akses
    if (is_karyawan()) {
        $where[] = 'a.employee_id = ?';
        $params[] = user()['employee_id'];
        $f['department_id'] = 0;
    } elseif (is_kepala()) {
        $where[] = 'e.department_id = ?';
        $params[] = scope_department_id();
        $f['department_id'] = scope_department_id();
    } elseif ($f['department_id']) {
        $where[] = 'e.department_id = ?';
        $params[] = $f['department_id'];
    }

    if ($f['status'] !== '') {
        $where[] = 'a.status = ?';
        $params[] = $f['status'];
    }
    if ($f['employee_id'] && !is_karyawan()) {
        $where[] = 'a.employee_id = ?';
        $params[] = $f['employee_id'];
    }
    if ($f['q'] !== '') {
        $where[] = '(e.name LIKE ? OR e.nik LIKE ? OR a.note LIKE ?)';
        $like = '%' . $f['q'] . '%';
        array_push($params, $like, $like, $like);
    }
    return [$f, 'WHERE ' . implode(' AND ', $where), $params];
}

/**
 * Filter rekap bulanan per karyawan.
 */
function recap_filters(): array
{
    $month = get('month');
    if (!preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $month)) $month = date('Y-m');
    $from = $month . '-01';
    $to = date('Y-m-t', strtotime($from));
    $f = ['month' => $month, 'from' => $from, 'to' => $to,
          'q' => mb_substr(get('q'), 0, 60), 'department_id' => (int)get('department_id')];

    $where = ["e.status = 'Aktif'"];
    $params = [];
    if (is_kepala()) {
        $f['department_id'] = scope_department_id();
    }
    if ($f['department_id']) {
        $where[] = 'e.department_id = ?';
        $params[] = $f['department_id'];
    }
    if ($f['q'] !== '') {
        $where[] = '(e.name LIKE ? OR e.nik LIKE ?)';
        array_push($params, '%' . $f['q'] . '%', '%' . $f['q'] . '%');
    }
    return [$f, 'WHERE ' . implode(' AND ', $where), $params];
}

const RECAP_SORTS = [
    'nik' => 'e.nik', 'name' => 'e.name', 'dept' => 'd.code', 'hadir' => 'hadir', 'terlambat' => 'terlambat',
    'izin' => 'izin', 'sakit' => 'sakit', 'alpha' => 'alpha', 'late' => 'late_total', 'rate' => 'present',
];

/** Query rekap; $limitSql opsional untuk pagination */
function recap_rows(array $f, string $where, array $params, string $orderBy, string $limitSql = ''): array
{
    $sql = "SELECT e.id, e.nik, e.name, e.schedule_id, d.code AS dept_code, d.name AS dept_name, p.name AS position,
              SUM(CASE WHEN a.status='Hadir' THEN 1 ELSE 0 END) AS hadir,
              SUM(CASE WHEN a.status='Terlambat' THEN 1 ELSE 0 END) AS terlambat,
              SUM(CASE WHEN a.status='Izin' THEN 1 ELSE 0 END) AS izin,
              SUM(CASE WHEN a.status='Sakit' THEN 1 ELSE 0 END) AS sakit,
              SUM(CASE WHEN a.status='Alpha' THEN 1 ELSE 0 END) AS alpha,
              SUM(CASE WHEN a.status IN ('Hadir','Terlambat') THEN 1 ELSE 0 END) AS present,
              COALESCE(SUM(a.late_minutes), 0) AS late_total
            FROM employees e
            JOIN departments d ON d.id = e.department_id
            LEFT JOIN positions p ON p.id = e.position_id
            LEFT JOIN attendance a ON a.employee_id = e.id AND a.date BETWEEN ? AND ?
            $where
            GROUP BY e.id, e.nik, e.name, e.schedule_id, d.code, d.name, p.name
            ORDER BY $orderBy, e.name ASC $limitSql";
    $rows = fetch_all($sql, array_merge([$f['from'], $f['to']], $params));

    // Hari kerja dalam periode (sampai hari ini) per jadwal, untuk persentase kehadiran
    $end = min($f['to'], date('Y-m-d'));
    $workdays = [];
    foreach (fetch_all('SELECT * FROM work_schedules') as $s) {
        $n = 0;
        for ($d = $f['from']; $d <= $end; $d = date('Y-m-d', strtotime($d . ' +1 day'))) {
            if (is_workday($s, $d)) $n++;
        }
        $workdays[$s['id']] = $n;
    }
    foreach ($rows as &$r) {
        $wd = $workdays[$r['schedule_id']] ?? 0;
        $r['workdays'] = $wd;
        $r['rate'] = $wd ? min(100, round($r['present'] / $wd * 100, 1)) : 0;
    }
    return $rows;
}

const ATT_FROM ='FROM attendance a
    JOIN employees e ON e.id = a.employee_id
    JOIN departments d ON d.id = e.department_id
    LEFT JOIN positions p ON p.id = e.position_id';

const ATT_SORTS = [
    'date'   => 'a.date',
    'nik'    => 'e.nik',
    'name'   => 'e.name',
    'dept'   => 'd.code',
    'in'     => 'a.check_in',
    'out'    => 'a.check_out',
    'status' => 'a.status',
    'late'   => 'a.late_minutes',
];
