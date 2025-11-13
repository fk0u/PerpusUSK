<?php
// Layanan reservasi backend

declare(strict_types=1);

require_once __DIR__ . '/../helpers.php';
require_once __DIR__ . '/reservation_repository.php';

// Ngurus aksi reservasi oleh petugas
function handle_staff_reservations(PDO $pdo): array
{
    $errors = [];
    $message = '';

    if (is_post() && isset($_POST['reservation_action'])) {
        if (!validate_csrf_token($_POST['csrf_token'] ?? null)) {
            $errors[] = 'Token tidak valid.';
        } else {
            $action = $_POST['reservation_action'];
            $reservationId = (int)($_POST['reservation_id'] ?? 0);
            if ($reservationId <= 0) {
                $errors[] = 'Reservasi tidak valid.';
            } else {
                if ($action === 'mark_ready') {
                    if (update_reservation_status($pdo, $reservationId, 'ready')) {
                        $message = 'Reservasi ditandai siap diambil.';
                    } else {
                        $errors[] = 'Gagal memperbarui reservasi.';
                    }
                } elseif ($action === 'fulfill') {
                    if (update_reservation_status($pdo, $reservationId, 'fulfilled')) {
                        $message = 'Reservasi ditandai terpenuhi.';
                    } else {
                        $errors[] = 'Gagal menandai reservasi.';
                    }
                } elseif ($action === 'cancel') {
                    if (update_reservation_status($pdo, $reservationId, 'cancelled')) {
                        $message = 'Reservasi dibatalkan.';
                    } else {
                        $errors[] = 'Gagal membatalkan reservasi.';
                    }
                } elseif ($action === 'delete') {
                    if (delete_reservation($pdo, $reservationId)) {
                        $message = 'Reservasi dihapus.';
                    } else {
                        $errors[] = 'Gagal menghapus reservasi.';
                    }
                }
            }
        }
    }

    $reservations = fetch_all_reservations($pdo);

    return [
        'reservations' => $reservations,
        'errors' => $errors,
        'message' => $message,
    ];
}

// Ngurus reservasi dari pengunjung
function handle_user_reservations(PDO $pdo, int $userId): array
{
    $errors = [];
    $message = '';

    if (is_post() && isset($_POST['reservation_request'])) {
        if (!validate_csrf_token($_POST['csrf_token'] ?? null)) {
            $errors[] = 'Token tidak valid.';
        } else {
            $action = $_POST['reservation_request'];
            if ($action === 'create') {
                $bookId = (int)($_POST['book_id'] ?? 0);
                if ($bookId <= 0) {
                    $errors[] = 'Buku tidak valid.';
                } else {
                    if (count_active_reservations_by_user($pdo, $userId) >= app_setting_int('max_reservations_per_user', 3)) {
                        $errors[] = 'Batas reservasi aktif tercapai.';
                    } else {
                        // cek dulu apakah user udah punya reservasi pending/ready biar gak dobel antrian
                        $existingStmt = $pdo->prepare("SELECT id FROM reservations WHERE user_id = :user_id AND book_id = :book_id AND status IN ('pending', 'ready') LIMIT 1");
                        $existingStmt->execute([
                            'user_id' => $userId,
                            'book_id' => $bookId,
                        ]);
                        if ($existingStmt->fetch()) {
                            $errors[] = 'Reservasi sudah tercatat untuk buku ini.';
                        } else {
                            // kalau lolos semua, barulah masuk antrian reservasi
                            if (create_reservation($pdo, $userId, $bookId)) {
                                $message = 'Reservasi dicatat. Tunggu hingga petugas menyiapkan buku.';
                            } else {
                                $errors[] = 'Gagal membuat reservasi.';
                            }
                        }
                    }
                }
            } elseif ($action === 'cancel') {
                $reservationId = (int)($_POST['reservation_id'] ?? 0);
                if ($reservationId <= 0) {
                    $errors[] = 'Reservasi tidak valid.';
                } else {
                    $stmt = $pdo->prepare("UPDATE reservations SET status = 'cancelled' WHERE id = :id AND user_id = :user_id");
                    $success = $stmt->execute([
                        'id' => $reservationId,
                        'user_id' => $userId,
                    ]);
                    if ($success) {
                        $message = 'Reservasi dibatalkan.';
                    } else {
                        $errors[] = 'Gagal membatalkan reservasi.';
                    }
                }
            }
        }
    }

    $reservations = fetch_reservations_by_user($pdo, $userId);

    return [
        'reservations' => $reservations,
        'errors' => $errors,
        'message' => $message,
    ];
}

// Naikin antrian reservasi ketika stok kembali
function promote_next_reservation(PDO $pdo, int $bookId): void
{
    $next = find_next_pending_reservation($pdo, $bookId);
    if ($next) {
        // langsung tandai ready supaya pengunjung dapat notifikasi giliran ambil
        update_reservation_status($pdo, (int)$next['id'], 'ready');
    }
}
