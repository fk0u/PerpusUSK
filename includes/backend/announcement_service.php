<?php
// Layanan pengumuman untuk bagian backend

declare(strict_types=1);

require_once __DIR__ . '/../helpers.php';
require_once __DIR__ . '/announcement_repository.php';

// Ngurus aksi pengumuman dari petugas
function handle_announcement_actions(PDO $pdo, int $authorId): array
{
    $errors = [];
    $message = '';

    if (is_post() && isset($_POST['announcement_action'])) {
        if (!validate_csrf_token($_POST['csrf_token'] ?? null)) {
            $errors[] = 'Token tidak valid.';
        } else {
            $action = $_POST['announcement_action'];
            if ($action === 'create') {
                $title = trim($_POST['title'] ?? '');
                $content = trim($_POST['content'] ?? '');
                $audience = $_POST['audience'] ?? 'all';
                $expires = trim($_POST['expires_at'] ?? '');

                if ($title === '' || strlen($title) < 5) {
                    $errors[] = 'Judul minimal 5 karakter.';
                }
                if ($content === '' || strlen($content) < 10) {
                    $errors[] = 'Konten pengumuman terlalu pendek.';
                }

                if (!$errors) {
                    $expiresAt = $expires !== '' ? $expires : null;
                    $success = create_announcement($pdo, [
                        'title' => $title,
                        'content' => $content,
                        'audience' => in_array($audience, ['all', 'petugas', 'pengunjung'], true) ? $audience : 'all',
                        'created_by' => $authorId,
                        'expires_at' => $expiresAt,
                    ]);
                    if ($success) {
                        $message = 'Pengumuman ditambahkan.';
                    } else {
                        $errors[] = 'Gagal menyimpan pengumuman.';
                    }
                }
            } elseif ($action === 'delete') {
                $id = (int)($_POST['announcement_id'] ?? 0);
                if ($id <= 0) {
                    $errors[] = 'Pengumuman tidak valid.';
                } else {
                    if (delete_announcement($pdo, $id)) {
                        $message = 'Pengumuman dihapus.';
                    } else {
                        $errors[] = 'Gagal menghapus pengumuman.';
                    }
                }
            }
        }
    }

    $announcements = fetch_all_announcements($pdo);
    return [
        'announcements' => $announcements,
        'errors' => $errors,
        'message' => $message,
    ];
}

// Ngambil pengumuman buat role tertentu
function get_announcements_for_role(PDO $pdo, string $role, int $limit = 5): array
{
    return fetch_announcements($pdo, $role === 'petugas' ? 'petugas' : 'pengunjung', $limit);
}
