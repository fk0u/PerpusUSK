<?php
// Layanan inventaris salinan buku

declare(strict_types=1);

require_once __DIR__ . '/../helpers.php';
require_once __DIR__ . '/book_repository.php';
require_once __DIR__ . '/rack_repository.php';
require_once __DIR__ . '/book_copy_repository.php';
require_once __DIR__ . '/book_log_repository.php';

// Tangani aksi inventaris salinan buku
function handle_inventory_actions(PDO $pdo, int $staffId): array
{
    $errors = [];
    $message = '';

    if (is_post() && isset($_POST['inventory_action'])) {
        if (!validate_csrf_token($_POST['csrf_token'] ?? null)) {
            $errors[] = 'Token tidak valid.';
        } else {
            $action = $_POST['inventory_action'];
            if ($action === 'create') {
                $bookId = (int)($_POST['book_id'] ?? 0);
                $rackId = !empty($_POST['rack_id']) ? (int)$_POST['rack_id'] : null;
                $code = trim($_POST['copy_code'] ?? '');
                if ($bookId <= 0) {
                    $errors[] = 'Buku wajib dipilih.';
                }
                if ($code === '') {
                    $errors[] = 'Kode salinan wajib diisi.';
                }
                if (!$errors) {
                    // simpan salinan baru manual dari petugas, default statusnya tersedia dan kondisi bagus
                    $success = create_book_copy($pdo, [
                        'book_id' => $bookId,
                        'copy_code' => $code,
                        'rack_id' => $rackId,
                        'status' => 'available',
                        'book_condition' => 'good',
                    ]);
                    if ($success) {
                        // catat ke log biar histori pergerakan salinan kebaca
                        record_book_log($pdo, $bookId, (int)$pdo->lastInsertId(), 'copy_created_manual', 'Salinan baru dibuat lewat halaman inventaris.', $staffId);
                        // refresh stok supaya angka di modul buku langsung update
                        refresh_book_stock($pdo, $bookId);
                        $message = 'Salinan buku berhasil ditambahkan.';
                    } else {
                        $errors[] = 'Gagal menambahkan salinan.';
                    }
                }
            } elseif ($action === 'update_status') {
                $copyId = (int)($_POST['copy_id'] ?? 0);
                $status = $_POST['status'] ?? 'available';
                $condition = $_POST['book_condition'] ?? null;
                $copy = $copyId > 0 ? find_book_copy($pdo, $copyId) : null;
                if (!$copy) {
                    $errors[] = 'Salinan tidak ditemukan.';
                } else {
                    // update status (tersedia/dipinjam/dll) plus kondisi fisik, penting buat kontrol stok nyata
                    if (update_book_copy($pdo, $copyId, $status, $condition)) {
                        record_book_log($pdo, (int)$copy['book_id'], $copyId, 'copy_status_changed', 'Status salinan diperbarui menjadi ' . $status . '.', $staffId);
                        refresh_book_stock($pdo, (int)$copy['book_id']);
                        $message = 'Status salinan diperbarui.';
                    } else {
                        $errors[] = 'Gagal memperbarui salinan.';
                    }
                }
            } elseif ($action === 'delete') {
                $copyId = (int)($_POST['copy_id'] ?? 0);
                $copy = $copyId > 0 ? find_book_copy($pdo, $copyId) : null;
                if (!$copy) {
                    $errors[] = 'Salinan tidak ditemukan.';
                } else {
                    // Catat log SEBELUM menghapus copy agar copy_id masih valid
                    record_book_log($pdo, (int)$copy['book_id'], $copyId, 'copy_removed_manual', 'Salinan dihapus oleh petugas.', $staffId);
                    
                    if (delete_book_copy($pdo, $copyId)) {
                        refresh_book_stock($pdo, (int)$copy['book_id']);
                        $message = 'Salinan dihapus.';
                    } else {
                        // backend cuma kasih izin hapus kalau salinan lagi available supaya pencatatan pinjam gak bolong
                        $errors[] = 'Hanya salinan tersedia yang bisa dihapus.';
                    }
                }
            }
        }
    }

    $copies = fetch_book_copies($pdo);
    $books = fetch_books_for_select($pdo);
    $racks = fetch_racks($pdo);

    return [
        'copies' => $copies,
        'books' => $books,
        'racks' => $racks,
        'errors' => $errors,
        'message' => $message,
    ];
}
