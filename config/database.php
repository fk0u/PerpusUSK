<?php
/**
 * Simple Library Web App
 * (c) Al-Ghani Desta Setyawan - 13 November 2025
 */

declare(strict_types=1);

/**
 * Buat atau gunakan kembali instance PDO untuk koneksi MySQL.
 * 
 * Fungsi ini menggunakan singleton pattern untuk memastikan hanya ada
 * satu koneksi database aktif sepanjang request. Konfigurasi database
 * diambil dari environment variables atau fallback ke default.
 * 
 * @return PDO Instance koneksi database yang sudah dikonfigurasi
 * @throws PDOException Jika koneksi gagal, akan exit dengan error 500
 */
function getPDO(): PDO
{
    static $pdo = null;

    // Return instance yang sudah ada jika sebelumnya sudah dibuat
    if ($pdo instanceof PDO) {
        return $pdo;
    }

    $host = getenv('LIB_DB_HOST') ?: '127.0.0.1';
    $port = getenv('LIB_DB_PORT') ?: '3306';
    $database = getenv('LIB_DB_NAME') ?: 'perpus_usk';
    $username = getenv('LIB_DB_USER') ?: 'root';
    $password = getenv('LIB_DB_PASS') ?: '';

    $dsn = sprintf('mysql:host=%s;port=%s;dbname=%s;charset=utf8mb4', $host, $port, $database);

    try {
        $pdo = new PDO($dsn, $username, $password, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]);
    } catch (PDOException $exception) {
        http_response_code(500);
        exit('Gagal terhubung ke database. Periksa konfigurasi.');
    }

    return $pdo;
}
