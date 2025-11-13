<?php
// Layanan pengaturan aplikasi

declare(strict_types=1);

require_once __DIR__ . '/../helpers.php';
require_once __DIR__ . '/setting_repository.php';

// Tangani update pengaturan
function handle_setting_actions(PDO $pdo): array
{
    $errors = [];
    $message = '';

    if (is_post() && isset($_POST['settings_action'])) {
        if (!validate_csrf_token($_POST['csrf_token'] ?? null)) {
            $errors[] = 'Token tidak valid.';
        } else {
            $siteName = trim($_POST['site_name'] ?? '');
            $siteDescription = trim($_POST['site_description'] ?? '');
            $contactEmail = trim($_POST['contact_email'] ?? '');

            if ($siteName === '') {
                $errors[] = 'Nama aplikasi wajib diisi.';
            }
            if ($contactEmail !== '' && !filter_var($contactEmail, FILTER_VALIDATE_EMAIL)) {
                $errors[] = 'Email kontak tidak valid.';
            }

            if (!$errors) {
                save_setting($pdo, 'site_name', $siteName);
                save_setting($pdo, 'site_description', $siteDescription);
                save_setting($pdo, 'contact_email', $contactEmail);
                $message = 'Pengaturan berhasil disimpan.';
            }
        }
    }

    $settings = fetch_settings($pdo);

    return [
        'settings' => $settings,
        'errors' => $errors,
        'message' => $message,
    ];
}
