<?php
// Layanan rak buku backend

declare(strict_types=1);

require_once __DIR__ . '/../helpers.php';
require_once __DIR__ . '/rack_repository.php';

// Tangani aksi rak buku
function handle_rack_actions(PDO $pdo): array
{
    $errors = [];
    $message = '';
    $editRack = null;

    if (is_post() && isset($_POST['rack_action'])) {
        if (!validate_csrf_token($_POST['csrf_token'] ?? null)) {
            $errors[] = 'Token tidak valid.';
        } else {
            $action = $_POST['rack_action'];
            if ($action === 'create') {
                [$errors, $message] = create_rack_flow($pdo, $errors);
            } elseif ($action === 'update') {
                [$errors, $message] = update_rack_flow($pdo, $errors);
            } elseif ($action === 'delete') {
                [$errors, $message] = delete_rack_flow($pdo, $errors);
            }
        }
    }

    if (isset($_GET['edit'])) {
        $editId = (int)$_GET['edit'];
        $editRack = find_rack($pdo, $editId);
        if (!$editRack) {
            $errors[] = 'Rak tidak ditemukan.';
        }
    }

    $racks = fetch_racks($pdo);

    return [
        'racks' => $racks,
        'errors' => $errors,
        'message' => $message,
        'edit' => $editRack,
    ];
}

// Validasi rak sederhana
function validate_rack(array $input): array
{
    $errors = [];
    if (strlen($input['name']) < 3) {
        $errors[] = 'Nama rak minimal 3 karakter.';
    }
    if (strlen($input['code']) < 2) {
        $errors[] = 'Kode rak minimal 2 karakter.';
    }
    return $errors;
}

// Proses tambah rak
function create_rack_flow(PDO $pdo, array $errors): array
{
    $data = [
        'name' => trim($_POST['name'] ?? ''),
        'code' => strtoupper(trim($_POST['code'] ?? '')),
    ];

    $errors = array_merge($errors, validate_rack($data));
    if ($errors) {
        return [$errors, ''];
    }

    $success = create_rack($pdo, $data);
    $message = $success ? 'Rak buku ditambahkan.' : 'Gagal menambahkan rak.';

    return [$errors, $message];
}

// Proses update rak
function update_rack_flow(PDO $pdo, array $errors): array
{
    $id = (int)($_POST['rack_id'] ?? 0);
    if ($id <= 0) {
        $errors[] = 'ID rak tidak valid.';
        return [$errors, ''];
    }

    if (!find_rack($pdo, $id)) {
        $errors[] = 'Rak tidak ditemukan.';
        return [$errors, ''];
    }

    $data = [
        'name' => trim($_POST['name'] ?? ''),
        'code' => strtoupper(trim($_POST['code'] ?? '')),
    ];

    $errors = array_merge($errors, validate_rack($data));
    if ($errors) {
        return [$errors, ''];
    }

    $success = update_rack($pdo, $id, $data);
    $message = $success ? 'Rak diperbarui.' : 'Gagal memperbarui rak.';

    return [$errors, $message];
}

// Proses hapus rak
function delete_rack_flow(PDO $pdo, array $errors): array
{
    $id = (int)($_POST['rack_id'] ?? 0);
    if ($id <= 0) {
        $errors[] = 'ID rak tidak valid.';
        return [$errors, ''];
    }

    $success = delete_rack($pdo, $id);
    $message = $success ? 'Rak dihapus.' : 'Gagal menghapus rak.';

    return [$errors, $message];
}
