<?php
// Pengaturan zona waktu Indonesia (WIB)
date_default_timezone_set('Asia/Jakarta');

// Di Vercel nilai diambil dari Environment Variables, di lokal (Docker) pakai nilai bawaan.
$dbDriver = getenv('DB_DRIVER') ?: 'mysql';
$dbHost   = getenv('DB_HOST') ?: 'db';
$dbPort   = getenv('DB_PORT') ?: ($dbDriver === 'pgsql' ? '6543' : '3306');
$dbName   = getenv('DB_NAME') ?: ($dbDriver === 'pgsql' ? 'postgres' : 'hubble');
$dbUser   = getenv('DB_USER') ?: 'root';
$dbPass   = getenv('DB_PASS') ?: 'root';

$dsn = $dbDriver === 'pgsql'
    ? "pgsql:host={$dbHost};port={$dbPort};dbname={$dbName};sslmode=" . (getenv('DB_SSLMODE') ?: 'require')
    : "mysql:host={$dbHost};port={$dbPort};dbname={$dbName};charset=utf8mb4";

try {
    $pdo = new PDO($dsn, $dbUser, $dbPass, [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        // Transaction pooler Supabase tidak mendukung server-side prepared statement
        PDO::ATTR_EMULATE_PREPARES   => $dbDriver === 'pgsql',
    ]);
} catch (PDOException $e) {
    error_log($e->getMessage());
    die('Koneksi ke database gagal. Cek pengaturan database.');
}
