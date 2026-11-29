<?php
/**
 * Fungsi bantu umum: keamanan (XSS, CSRF), flash message, format tanggal,
 * logika status absensi, pagination, dan sorting.
 */

// ============ KEAMANAN ============

/** Escape output HTML (anti XSS) */
function e($value): string
{
    return htmlspecialchars((string)($value ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function csrf_token(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf_token" value="' . e(csrf_token()) . '">';
}

function verify_csrf(): void
{
    $token = $_POST['csrf_token'] ?? '';
    if (!is_string($token) || !hash_equals(csrf_token(), $token)) {
        flash('danger', 'Sesi formulir sudah kedaluwarsa. Silakan ulangi.');
        redirect($_SERVER['HTTP_REFERER'] ?? 'dashboard.php');
    }
}

function is_post(): bool
{
    return ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST';
}

/** Ambil input POST yang sudah di-trim */
function post(string $key, $default = ''): string
{
    $v = $_POST[$key] ?? $default;
    return is_string($v) ? trim($v) : (string)$default;
}

/** Ambil input GET yang sudah di-trim */
function get(string $key, $default = ''): string
{
    $v = $_GET[$key] ?? $default;
    return is_string($v) ? trim($v) : (string)$default;
}

function redirect(string $url): void
{
    // Hanya izinkan redirect relatif ke aplikasi sendiri
    if (preg_match('#^https?://#i', $url)) {
        $host = parse_url($url, PHP_URL_HOST);
        if ($host !== ($_SERVER['HTTP_HOST'] ?? '')) {
            $url = 'dashboard.php';
        }
    }
    header('Location: ' . $url);
    exit;
}

// ============ VALIDASI ============

function valid_date(string $d): bool
{
    $dt = DateTime::createFromFormat('Y-m-d', $d);
    return $dt && $dt->format('Y-m-d') === $d;
}

function valid_time(string $t): bool
{
    return (bool)preg_match('/^([01]\d|2[0-3]):[0-5]\d(:[0-5]\d)?$/', $t);
}

function norm_time(string $t): ?string
{
    if ($t === '') return null;
    return strlen($t) === 5 ? $t . ':00' : $t;
}

// ============ FLASH / NOTIFIKASI ============

function flash(string $type, string $message): void
{
    $_SESSION['flash'][] = ['type' => $type, 'message' => $message];
}

function get_flashes(): array
{
    $f = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);
    return $f;
}

// ============ FORMAT ============

const HARI = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];
const BULAN = [1 => 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];

function tgl_indo(?string $date, bool $withDay = false): string
{
    if (!$date) return '-';
    $ts = strtotime($date);
    $s = date('j', $ts) . ' ' . BULAN[(int)date('n', $ts)] . ' ' . date('Y', $ts);
    return $withDay ? HARI[(int)date('w', $ts)] . ', ' . $s : $s;
}

function tgl_short(?string $date): string
{
    if (!$date) return '-';
    $ts = strtotime($date);
    return date('d', $ts) . ' ' . substr(BULAN[(int)date('n', $ts)], 0, 3) . ' ' . date('Y', $ts);
}

function jam(?string $time): string
{
    return $time ? substr($time, 0, 5) : '-';
}

function menit_label(int $m): string
{
    if ($m <= 0) return '-';
    $h = intdiv($m, 60);
    $r = $m % 60;
    return ($h ? $h . ' j ' : '') . $r . ' mnt';
}

const STATUSES = ['Hadir', 'Terlambat', 'Izin', 'Sakit', 'Alpha'];

function status_badge(string $status): string
{
    $map = [
        'Hadir'     => 'st-hadir',
        'Terlambat' => 'st-terlambat',
        'Izin'      => 'st-izin',
        'Sakit'     => 'st-sakit',
        'Alpha'     => 'st-alpha',
    ];
    $cls = $map[$status] ?? 'st-alpha';
    return '<span class="badge-status ' . $cls . '">' . e($status) . '</span>';
}

function initials(string $name): string
{
    $parts = preg_split('/\s+/', trim($name));
    $i = mb_substr($parts[0] ?? '', 0, 1);
    if (count($parts) > 1) $i .= mb_substr(end($parts), 0, 1);
    return mb_strtoupper($i);
}

function role_label(string $role): string
{
    return ['admin' => 'Administrator', 'kepala' => 'Kepala Departemen', 'karyawan' => 'Karyawan'][$role] ?? $role;
}

// ============ JADWAL & STATUS ABSENSI ============

function get_schedule(?int $scheduleId): array
{
    $row = null;
    if ($scheduleId) {
        $row = fetch_one('SELECT * FROM work_schedules WHERE id = ?', [$scheduleId]);
    }
    if (!$row) {
        $row = fetch_one('SELECT * FROM work_schedules ORDER BY id LIMIT 1');
    }
    return $row ?: ['id' => null, 'name' => 'Default', 'start_time' => '08:00:00', 'end_time' => '17:00:00',
                    'late_tolerance' => 15, 'work_days' => '1,2,3,4,5'];
}

/** Apakah tanggal termasuk hari kerja menurut jadwal (1=Senin ... 7=Minggu) */
function is_workday(array $schedule, string $date): bool
{
    $days = array_map('intval', explode(',', (string)$schedule['work_days']));
    return in_array((int)date('N', strtotime($date)), $days, true);
}

/**
 * Tentukan status otomatis dari jam masuk.
 * - Masuk <= jam mulai + toleransi  => Hadir
 * - Lebih dari itu                  => Terlambat (keterlambatan dihitung dari jam mulai)
 */
function calc_status(string $checkIn, array $schedule): array
{
    $start = strtotime('2000-01-01 ' . $schedule['start_time']);
    $in    = strtotime('2000-01-01 ' . $checkIn);
    $late  = max(0, intdiv($in - $start, 60));
    if ($late > (int)$schedule['late_tolerance']) {
        return ['Terlambat', $late];
    }
    return ['Hadir', 0];
}

/**
 * Tandai Alpha untuk karyawan aktif yang tidak memiliki catatan absensi
 * pada tanggal tertentu (hanya untuk hari kerja sesuai jadwalnya).
 * Mengembalikan jumlah baris yang ditambahkan.
 */
function mark_alpha(string $date): int
{
    $dow = (int)date('N', strtotime($date));
    $ids = [];
    foreach (fetch_all('SELECT id, work_days FROM work_schedules') as $s) {
        if (in_array($dow, array_map('intval', explode(',', $s['work_days'])), true)) {
            $ids[] = (int)$s['id'];
        }
    }
    if (!$ids) return 0;
    $in = implode(',', $ids); // aman: semua integer hasil casting
    $now = date('Y-m-d H:i:s');
    $stmt = q(
        "INSERT INTO attendance (employee_id, date, check_in, check_out, status, late_minutes, note, created_at, updated_at)
         SELECT e.id, ?, NULL, NULL, 'Alpha', 0, 'Tidak hadir tanpa keterangan (otomatis)', ?, ?
         FROM employees e
         WHERE e.status = 'Aktif' AND e.join_date <= ? AND e.schedule_id IN ($in)
           AND NOT EXISTS (SELECT 1 FROM attendance a WHERE a.employee_id = e.id AND a.date = ?)",
        [$date, $now, $now, $date, $date]
    );
    return $stmt->rowCount();
}

/** Jalankan penandaan Alpha otomatis untuk 7 hari ke belakang (sekali per sesi per hari). */
function auto_mark_alpha(): void
{
    $today = date('Y-m-d');
    if (($_SESSION['alpha_checked'] ?? '') === $today) return;
    for ($i = 1; $i <= 7; $i++) {
        mark_alpha(date('Y-m-d', strtotime("-$i day")));
    }
    $_SESSION['alpha_checked'] = $today;
}

// ============ PAGINATION & SORTING ============

function per_page_value(): int
{
    $pp = (int)get('per_page', '10');
    return in_array($pp, [10, 25, 50, 100], true) ? $pp : 10;
}

function paginate(int $total, int $perPage): array
{
    $pages = max(1, (int)ceil($total / $perPage));
    $page = min(max(1, (int)get('page', '1')), $pages);
    return ['page' => $page, 'pages' => $pages, 'per_page' => $perPage,
            'offset' => ($page - 1) * $perPage, 'total' => $total];
}

/** Bangun URL dengan query string saat ini + perubahan */
function url_with(array $changes): string
{
    $q = array_merge($_GET, $changes);
    foreach ($q as $k => $v) {
        if ($v === null || $v === '') unset($q[$k]);
    }
    $script = basename($_SERVER['SCRIPT_NAME']);
    return $script . ($q ? '?' . http_build_query($q) : '');
}

/** Ambil kolom sort yang aman berdasarkan whitelist */
function sort_params(array $allowed, string $defaultKey, string $defaultDir = 'asc'): array
{
    $key = get('sort', $defaultKey);
    if (!array_key_exists($key, $allowed)) $key = $defaultKey;
    $dir = strtolower(get('dir', $defaultDir)) === 'desc' ? 'desc' : 'asc';
    return [$key, $dir, $allowed[$key] . ' ' . strtoupper($dir)];
}

function sort_th(string $key, string $label, string $currentKey, string $currentDir, string $class = ''): string
{
    $active = $key === $currentKey;
    $nextDir = ($active && $currentDir === 'asc') ? 'desc' : 'asc';
    $icon = $active ? ($currentDir === 'asc' ? 'bi-sort-up' : 'bi-sort-down') : 'bi-arrow-down-up';
    return '<th class="' . e($class) . '"><a class="sort-link' . ($active ? ' active' : '') . '" href="'
        . e(url_with(['sort' => $key, 'dir' => $nextDir, 'page' => null])) . '">' . e($label)
        . ' <i class="bi ' . $icon . '"></i></a></th>';
}

function render_pagination(array $p): string
{
    $from = $p['total'] ? $p['offset'] + 1 : 0;
    $to = min($p['offset'] + $p['per_page'], $p['total']);
    $html = '<div class="table-footer"><div class="text-muted small">Menampilkan <b>' . $from . '–' . $to
        . '</b> dari <b>' . $p['total'] . '</b> data</div>';
    if ($p['pages'] > 1) {
        $html .= '<nav><ul class="pagination pagination-sm mb-0">';
        $cur = $p['page'];
        $html .= '<li class="page-item' . ($cur <= 1 ? ' disabled' : '') . '"><a class="page-link" href="'
            . e(url_with(['page' => $cur - 1])) . '" aria-label="Sebelumnya"><i class="bi bi-chevron-left"></i></a></li>';
        $start = max(1, $cur - 2);
        $end = min($p['pages'], $cur + 2);
        if ($start > 1) {
            $html .= '<li class="page-item"><a class="page-link" href="' . e(url_with(['page' => 1])) . '">1</a></li>';
            if ($start > 2) $html .= '<li class="page-item disabled"><span class="page-link">…</span></li>';
        }
        for ($i = $start; $i <= $end; $i++) {
            $html .= '<li class="page-item' . ($i === $cur ? ' active' : '') . '"><a class="page-link" href="'
                . e(url_with(['page' => $i])) . '">' . $i . '</a></li>';
        }
        if ($end < $p['pages']) {
            if ($end < $p['pages'] - 1) $html .= '<li class="page-item disabled"><span class="page-link">…</span></li>';
            $html .= '<li class="page-item"><a class="page-link" href="' . e(url_with(['page' => $p['pages']])) . '">' . $p['pages'] . '</a></li>';
        }
        $html .= '<li class="page-item' . ($cur >= $p['pages'] ? ' disabled' : '') . '"><a class="page-link" href="'
            . e(url_with(['page' => $cur + 1])) . '" aria-label="Berikutnya"><i class="bi bi-chevron-right"></i></a></li>';
        $html .= '</ul></nav>';
    }
    return $html . '</div>';
}

function per_page_select(): string
{
    $pp = per_page_value();
    $html = '<select name="per_page" class="form-select form-select-sm w-auto" onchange="this.form.submit()" aria-label="Data per halaman">';
    foreach ([10, 25, 50, 100] as $n) {
        $html .= '<option value="' . $n . '"' . ($n === $pp ? ' selected' : '') . '>' . $n . ' / hal</option>';
    }
    return $html . '</select>';
}

/** Pertahankan parameter sort saat form filter disubmit */
function keep_sort_fields(): string
{
    $h = '';
    foreach (['sort', 'dir'] as $k) {
        if (get($k) !== '') $h .= '<input type="hidden" name="' . $k . '" value="' . e(get($k)) . '">';
    }
    return $h;
}
