<?php
// Konfigurasi koneksi database XAMPP (MariaDB/MySQL)
define('DB_HOST', 'localhost');
define('DB_PORT', '3307');
define('DB_NAME', 'ppdb');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_CHARSET', 'utf8mb4');

function get_pdo(): PDO
{
    static $pdo = null;
    if ($pdo !== null) {
        return $pdo;
    }

    $dsn = 'mysql:host=' . DB_HOST . ';port=' . DB_PORT . ';dbname=' . DB_NAME . ';charset=' . DB_CHARSET;
    $options = [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
    ];

    try {
        $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
        return $pdo;
    } catch (PDOException $e) {
        http_response_code(500);
        echo '<!DOCTYPE html><html lang="id"><head><meta charset="UTF-8"><title>Kesalahan Database</title></head><body style="font-family:sans-serif;padding:24px;">';
        echo '<h2>Koneksi Database Gagal</h2>';
        echo '<p>Pastikan layanan <strong>MySQL</strong> di XAMPP sudah dijalankan dan database <code>ppdb</code> sudah diimpor dari <code>db_ppdb.sql</code>.</p>';
        echo '<p><small>Detail: ' . htmlspecialchars($e->getMessage(), ENT_QUOTES, 'UTF-8') . '</small></p>';
        echo '</body></html>';
        exit;
    }
}
