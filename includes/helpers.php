<?php
declare(strict_types=1);

/**
 * Simple Library Web App
 * (c) Al-Ghani Desta Setyawan - 13 November 2025
 */

require_once __DIR__ . '/session.php';
require_once __DIR__ . '/setting_repository.php';

/**
 * Sanitasi output agar aman dari XSS.
 */
function sanitize(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
}

/**
 * Redirect sederhana untuk alur aplikasi.
 */
function redirect(string $path): void
{
    header('Location: ' . $path);
    exit;
}

/**
 * Simpan pesan flash singkat di session.
 */
function set_flash(string $type, string $message): void
{
    $_SESSION['flash'] = ['type' => $type, 'message' => $message];
}

/**
 * Ambil dan hapus pesan flash dari session.
 */
function get_flash(): ?array
{
    if (!isset($_SESSION['flash'])) {
        return null;
    }

    $flash = $_SESSION['flash'];
    unset($_SESSION['flash']);

    return $flash;
}

/**
 * Ambil data user aktif dari session.
 */
function current_user(): ?array
{
    return $_SESSION['user'] ?? null;
}

/**
 * Pastikan user sudah login dan sesuai role bila diminta.
 */
function require_login(?string $mustRole = null): void
{
    $user = current_user();
    if (!$user) {
        set_flash('error', 'Silakan login terlebih dahulu.');
        redirect('login.php');
    }

    if ($mustRole !== null && $user['role'] !== $mustRole) {
        set_flash('error', 'Akses tidak diizinkan untuk role ini.');
        redirect('login.php');
    }
}

/**
 * Pastikan token CSRF selalu tersedia.
 */
function ensure_csrf_token(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }

    return $_SESSION['csrf_token'];
}

/**
 * Validasi token CSRF sederhana.
 */
function validate_csrf_token(?string $token): bool
{
    if (!$token || empty($_SESSION['csrf_token'])) {
        return false;
    }

    return hash_equals($_SESSION['csrf_token'], $token);
}

/**
 * Cek apakah request adalah POST.
 */
function is_post(): bool
{
    return strtoupper($_SERVER['REQUEST_METHOD']) === 'POST';
}

/**
 * Cek prefix string dengan fallback PHP < 8.
 */
function string_starts_with(string $haystack, string $needle): bool
{
    if (function_exists('str_starts_with')) {
        return str_starts_with($haystack, $needle);
    }

    if ($needle === '') {
        return true;
    }

    return substr($haystack, 0, strlen($needle)) === $needle;
}

/**
 * Ambil nilai pengaturan aplikasi.
 */
function app_setting(string $key, string $default = ''): string
{
    global $pdo;

    if (!$pdo instanceof PDO) {
        return $default;
    }

    $value = get_setting($pdo, $key, $default);
    return $value ?? $default;
}

/**
 * Ambil pengaturan dalam bentuk bilangan bulat.
 */
function app_setting_int(string $key, int $default = 0): int
{
    $raw = app_setting($key, (string)$default);
    if (is_numeric($raw)) {
        return (int)$raw;
    }

    return $default;
}
