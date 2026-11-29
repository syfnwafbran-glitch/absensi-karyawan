<?php
/**
 * Bootstrap aplikasi: konfigurasi, koneksi DB, session, dan otorisasi berbasis role.
 * Semua halaman cukup memanggil: require __DIR__ . '/includes/auth.php';
 */
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/functions.php';

// Header keamanan dasar
header('X-Frame-Options: SAMEORIGIN');
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: same-origin');

if (session_status() === PHP_SESSION_NONE) {
    session_name('SIAKSESSID');
    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => '/',
        'httponly' => true,
        'samesite' => 'Lax',
        'secure'   => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
    ]);
    session_start();
}

// Timeout sesi karena tidak aktif
if (!empty($_SESSION['user']) && isset($_SESSION['last_activity'])
    && time() - $_SESSION['last_activity'] > SESSION_TIMEOUT) {
    $_SESSION = [];
    session_destroy();
    session_start();
    flash('warning', 'Sesi Anda berakhir karena tidak aktif. Silakan login kembali.');
}
$_SESSION['last_activity'] = time();

/** Data user yang sedang login */
function user(): ?array
{
    return $_SESSION['user'] ?? null;
}

function role(): string
{
    return $_SESSION['user']['role'] ?? '';
}

function is_admin(): bool { return role() === 'admin'; }
function is_kepala(): bool { return role() === 'kepala'; }
function is_karyawan(): bool { return role() === 'karyawan'; }

function require_login(): void
{
    if (!user()) {
        redirect('login.php');
    }
}

/** Batasi akses halaman hanya untuk role tertentu */
function require_role(array $roles): void
{
    require_login();
    if (!in_array(role(), $roles, true)) {
        http_response_code(403);
        flash('danger', 'Anda tidak memiliki akses ke halaman tersebut.');
        redirect('dashboard.php');
    }
}

/**
 * Departemen yang boleh dilihat:
 * admin = null (semua), kepala = departemennya sendiri.
 */
function scope_department_id(): ?int
{
    if (is_kepala()) return (int)$_SESSION['user']['department_id'];
    return null;
}

/** Muat ulang data user dari database ke session */
function load_user_session(int $userId): bool
{
    $u = fetch_one(
        'SELECT u.id, u.username, u.role, u.full_name, u.employee_id,
                e.name AS emp_name, e.nik, e.department_id, e.schedule_id, e.status AS emp_status,
                d.name AS department_name, d.code AS department_code, p.name AS position_name
         FROM users u
         LEFT JOIN employees e ON e.id = u.employee_id
         LEFT JOIN departments d ON d.id = e.department_id
         LEFT JOIN positions p ON p.id = e.position_id
         WHERE u.id = ?',
        [$userId]
    );
    if (!$u) return false;
    $_SESSION['user'] = [
        'id'              => (int)$u['id'],
        'username'        => $u['username'],
        'role'            => $u['role'],
        'name'            => $u['emp_name'] ?: ($u['full_name'] ?: $u['username']),
        'employee_id'     => $u['employee_id'] ? (int)$u['employee_id'] : null,
        'nik'             => $u['nik'],
        'department_id'   => $u['department_id'] ? (int)$u['department_id'] : null,
        'department_name' => $u['department_name'],
        'department_code' => $u['department_code'],
        'position_name'   => $u['position_name'],
        'schedule_id'     => $u['schedule_id'] ? (int)$u['schedule_id'] : null,
        'emp_status'      => $u['emp_status'],
    ];
    return true;
}
