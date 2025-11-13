<?php
declare(strict_types=1);

/**
 * Simple Library Web App
 * (c) Al-Ghani Desta Setyawan - 13 November 2025
 */

require_once __DIR__ . '/helpers.php';
require_once __DIR__ . '/../config/database.php';

/**
 * Registrasi user baru dengan validasi dasar.
 */
function register_user(PDO $pdo, array $input): array
{
    $errors = [];

    $name = trim($input['name'] ?? '');
    $email = trim($input['email'] ?? '');
    $password = trim($input['password'] ?? '');
    $confirm = trim($input['confirm_password'] ?? '');
    $role = 'pengunjung';

    if ($name === '' || strlen($name) < 3) {
        $errors[] = 'Nama minimal 3 karakter.';
    }

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Email tidak valid.';
    }

    if (strlen($password) < 6) {
        $errors[] = 'Password minimal 6 karakter.';
    }

    if ($password !== $confirm) {
        $errors[] = 'Konfirmasi password tidak cocok.';
    }

    if ($errors) {
        return $errors;
    }

    try {
        $checkStmt = $pdo->prepare('SELECT id FROM users WHERE email = :email LIMIT 1');
        $checkStmt->execute(['email' => $email]);
        if ($checkStmt->fetch()) {
            $errors[] = 'Email sudah terdaftar.';
            return $errors;
        }

        $hash = password_hash($password, PASSWORD_DEFAULT);
        $stmt = $pdo->prepare('INSERT INTO users (name, email, password, role) VALUES (:name, :email, :password, :role)');
        $stmt->execute([
            'name' => $name,
            'email' => $email,
            'password' => $hash,
            'role' => $role,
        ]);
    } catch (PDOException $exception) {
        $errors[] = 'Terjadi kesalahan ketika menyimpan data.';
    }

    return $errors;
}

/**
 * Proses login user berdasarkan email dan password.
 */
function attempt_login(PDO $pdo, string $email, string $password): ?array
{
    $stmt = $pdo->prepare('SELECT id, name, email, password, role FROM users WHERE email = :email LIMIT 1');
    $stmt->execute(['email' => $email]);
    $user = $stmt->fetch();

    if (!$user) {
        return null;
    }

    if (!password_verify($password, $user['password'])) {
        return null;
    }

    return [
        'id' => (int)$user['id'],
        'name' => $user['name'],
        'email' => $user['email'],
        'role' => $user['role'],
    ];
}

/**
 * Hapus data session user untuk logout.
 */
function logout_user(): void
{
    unset($_SESSION['user']);
}
