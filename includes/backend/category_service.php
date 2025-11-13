<?php
// Layanan kategori buku di backend

declare(strict_types=1);

require_once __DIR__ . '/../helpers.php';
require_once __DIR__ . '/category_repository.php';

// Tangani aksi kategori buku
function handle_category_actions(PDO $pdo): array
{
    $errors = [];
    $message = '';
    $editCategory = null;

    if (is_post() && isset($_POST['category_action'])) {
        if (!validate_csrf_token($_POST['csrf_token'] ?? null)) {
            $errors[] = 'Token tidak valid.';
        } else {
            $action = $_POST['category_action'];
            if ($action === 'create') {
                [$errors, $message] = create_category_flow($pdo, $errors);
            } elseif ($action === 'update') {
                [$errors, $message] = update_category_flow($pdo, $errors);
            } elseif ($action === 'delete') {
                [$errors, $message] = delete_category_flow($pdo, $errors);
            }
        }
    }

    if (isset($_GET['edit'])) {
        $editId = (int)$_GET['edit'];
        $editCategory = find_category($pdo, $editId);
        if (!$editCategory) {
            $errors[] = 'Kategori tidak ditemukan.';
        }
    }

    $categories = fetch_categories($pdo);

    return [
        'categories' => $categories,
        'errors' => $errors,
        'message' => $message,
        'edit' => $editCategory,
    ];
}

// Validasi nama kategori minimal
function validate_category_name(string $name): array
{
    $errors = [];
    if (strlen($name) < 3) {
        $errors[] = 'Nama kategori minimal 3 karakter.';
    }
    return $errors;
}

// Proses tambah kategori
function create_category_flow(PDO $pdo, array $errors): array
{
    $name = trim($_POST['name'] ?? '');
    $errors = array_merge($errors, validate_category_name($name));

    if ($errors) {
        return [$errors, ''];
    }

    $success = create_category($pdo, $name);
    $message = $success ? 'Kategori baru ditambahkan.' : 'Gagal menambahkan kategori.';

    return [$errors, $message];
}

// Proses update kategori
function update_category_flow(PDO $pdo, array $errors): array
{
    $id = (int)($_POST['category_id'] ?? 0);
    $name = trim($_POST['name'] ?? '');

    if ($id <= 0) {
        $errors[] = 'ID kategori tidak valid.';
        return [$errors, ''];
    }

    if (!find_category($pdo, $id)) {
        $errors[] = 'Kategori tidak ditemukan.';
        return [$errors, ''];
    }

    $errors = array_merge($errors, validate_category_name($name));
    if ($errors) {
        return [$errors, ''];
    }

    $success = update_category($pdo, $id, $name);
    $message = $success ? 'Kategori diperbarui.' : 'Gagal memperbarui kategori.';

    return [$errors, $message];
}

// Proses hapus kategori
function delete_category_flow(PDO $pdo, array $errors): array
{
    $id = (int)($_POST['category_id'] ?? 0);
    if ($id <= 0) {
        $errors[] = 'ID kategori tidak valid.';
        return [$errors, ''];
    }

    $success = delete_category($pdo, $id);
    $message = $success ? 'Kategori dihapus.' : 'Gagal menghapus kategori.';

    return [$errors, $message];
}
