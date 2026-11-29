<?php
/**
 * Koneksi database menggunakan PDO + prepared statement.
 */
function db(): PDO
{
    static $pdo = null;
    if ($pdo !== null) {
        return $pdo;
    }

    $options = [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,   // prepared statement asli (anti SQL Injection)
    ];

    try {
        if (defined('DB_DSN_OVERRIDE')) {
            $pdo = new PDO(DB_DSN_OVERRIDE, null, null, $options);
        } else {
            $dsn = 'mysql:host=' . DB_HOST . ';port=' . DB_PORT . ';dbname=' . DB_NAME . ';charset=utf8mb4';
            $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
            $pdo->exec("SET time_zone = '+07:00'");
        }
    } catch (PDOException $ex) {
        http_response_code(500);
        echo '<div style="font-family:Inter,Arial,sans-serif;max-width:640px;margin:60px auto;padding:24px;border:1px solid #f1c0c0;border-radius:12px;background:#fff6f6;color:#7a1f1f">'
            . '<h3 style="margin-top:0">Koneksi database gagal</h3>'
            . '<p>Pastikan MySQL di Laragon sudah berjalan dan database <b>' . htmlspecialchars(DB_NAME) . '</b> sudah diimpor dari file <code>database/db_absensi_karyawan.sql</code>.</p>'
            . '<p style="font-size:13px;color:#555">Periksa pengaturan di <code>config/config.php</code>.</p></div>';
        exit;
    }
    return $pdo;
}

/** Jalankan query dengan parameter, kembalikan statement */
function q(string $sql, array $params = []): PDOStatement
{
    $stmt = db()->prepare($sql);
    $stmt->execute($params);
    return $stmt;
}

function fetch_one(string $sql, array $params = []): ?array
{
    $row = q($sql, $params)->fetch();
    return $row === false ? null : $row;
}

function fetch_all(string $sql, array $params = []): array
{
    return q($sql, $params)->fetchAll();
}

function fetch_value(string $sql, array $params = [])
{
    $v = q($sql, $params)->fetchColumn();
    return $v === false ? null : $v;
}
