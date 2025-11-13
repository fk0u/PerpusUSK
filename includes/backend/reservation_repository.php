<?php
// Repository reservasi buat query database

declare(strict_types=1);

// Bikin reservasi baru
function create_reservation(PDO $pdo, int $userId, int $bookId): bool
{
    $stmt = $pdo->prepare('INSERT INTO reservations (user_id, book_id) VALUES (:user_id, :book_id)');
    return $stmt->execute([
        'user_id' => $userId,
        'book_id' => $bookId,
    ]);
}

// Ambil reservasi milik satu user
function fetch_reservations_by_user(PDO $pdo, int $userId): array
{
    $stmt = $pdo->prepare(
        'SELECT r.id, r.book_id, r.status, r.created_at, r.ready_at, b.title
         FROM reservations r
         INNER JOIN books b ON r.book_id = b.id
         WHERE r.user_id = :user_id
         ORDER BY r.created_at ASC'
    );
    $stmt->execute(['user_id' => $userId]);
    return $stmt->fetchAll();
}

// Ambil semua reservasi untuk petugas
function fetch_all_reservations(PDO $pdo): array
{
    $stmt = $pdo->query(
        'SELECT r.id, r.book_id, r.user_id, r.status, r.created_at, r.ready_at,
                b.title, u.name AS user_name, u.email
         FROM reservations r
         INNER JOIN books b ON r.book_id = b.id
         INNER JOIN users u ON r.user_id = u.id
         ORDER BY r.status ASC, r.created_at ASC'
    );
    return $stmt->fetchAll();
}

// Update status reservasi
function update_reservation_status(PDO $pdo, int $reservationId, string $status): bool
{
    $stmt = $pdo->prepare(
        "UPDATE reservations SET status = :status,
            ready_at = CASE WHEN :status = 'ready' THEN NOW() ELSE ready_at END
         WHERE id = :id"
    );
    return $stmt->execute([
        'status' => $status,
        'id' => $reservationId,
    ]);
}

// Hapus data reservasi
function delete_reservation(PDO $pdo, int $reservationId): bool
{
    $stmt = $pdo->prepare('DELETE FROM reservations WHERE id = :id');
    return $stmt->execute(['id' => $reservationId]);
}

// Cari reservasi berikut yang masih pending
function find_next_pending_reservation(PDO $pdo, int $bookId): ?array
{
    $stmt = $pdo->prepare(
        "SELECT id, user_id FROM reservations
         WHERE book_id = :book_id AND status = 'pending'
         ORDER BY created_at ASC LIMIT 1"
    );
    $stmt->execute(['book_id' => $bookId]);
    $reservation = $stmt->fetch();
    return $reservation ?: null;
}

// Hitung reservasi aktif per user
function count_active_reservations_by_user(PDO $pdo, int $userId): int
{
    $stmt = $pdo->prepare(
        "SELECT COUNT(*) FROM reservations
         WHERE user_id = :user_id AND status IN ('pending', 'ready')"
    );
    $stmt->execute(['user_id' => $userId]);
    return (int)$stmt->fetchColumn();
}

// Hitung total reservasi yang belum selesai
function count_pending_reservations(PDO $pdo): int
{
    $stmt = $pdo->query("SELECT COUNT(*) FROM reservations WHERE status IN ('pending', 'ready')");
    return (int)$stmt->fetchColumn();
}
