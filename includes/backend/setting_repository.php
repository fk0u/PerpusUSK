<?php
// Repository pengaturan aplikasi

declare(strict_types=1);

// Ambil pengaturan tertentu
function get_setting(PDO $pdo, string $key, ?string $default = null): ?string
{
    $stmt = $pdo->prepare('SELECT setting_value FROM settings WHERE setting_key = :key LIMIT 1');
    $stmt->execute(['key' => $key]);
    $value = $stmt->fetchColumn();

    if ($value === false) {
        return $default;
    }

    return (string)$value;
}

// Ambil semua pengaturan key => value
function fetch_settings(PDO $pdo): array
{
    $stmt = $pdo->query('SELECT setting_key, setting_value FROM settings ORDER BY setting_key ASC');
    $settings = [];
    foreach ($stmt->fetchAll() as $row) {
        $settings[$row['setting_key']] = $row['setting_value'];
    }

    return $settings;
}

// Simpan atau perbarui pengaturan
function save_setting(PDO $pdo, string $key, ?string $value): bool
{
    $stmt = $pdo->prepare('INSERT INTO settings (setting_key, setting_value, updated_at) VALUES (:key, :value, NOW())
        ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value), updated_at = NOW()');
    return $stmt->execute([
        'key' => $key,
        'value' => $value,
    ]);
}
