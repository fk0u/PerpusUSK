<?php
// Repository peminjaman buat akses tabel borrow_requests

declare(strict_types=1);

// Simpan permintaan peminjaman baru
function create_loan_request(PDO $pdo, int $userId, int $bookId): bool
{
    $stmt = $pdo->prepare('INSERT INTO borrow_requests (user_id, book_id, status) VALUES (:user_id, :book_id, :status)');
    return $stmt->execute([
        'user_id' => $userId,
        'book_id' => $bookId,
        'status' => 'requested',
    ]);
}

// Ambil semua peminjaman untuk petugas
function fetch_all_loans(PDO $pdo): array
{
    $query = "SELECT br.id, br.status, br.created_at, br.updated_at, br.due_date, br.returned_at, br.fine_amount, br.notes,
                     br.copy_id, br.handled_by,
                     u.name AS user_name, u.email,
                     handler.name AS handler_name,
                     b.title AS book_title,
                     bc.copy_code
              FROM borrow_requests br
              INNER JOIN users u ON br.user_id = u.id
              INNER JOIN books b ON br.book_id = b.id
              LEFT JOIN users handler ON br.handled_by = handler.id
              LEFT JOIN book_copies bc ON br.copy_id = bc.id
              ORDER BY br.created_at DESC";
    $stmt = $pdo->query($query);
    return $stmt->fetchAll();
}

// Ambil peminjaman per pengguna
function fetch_loans_by_user(PDO $pdo, int $userId): array
{
    $query = "SELECT br.id, br.status, br.created_at, br.updated_at, br.due_date, br.returned_at, br.fine_amount, br.notes,
                     b.title AS book_title, bc.copy_code
              FROM borrow_requests br
              INNER JOIN books b ON br.book_id = b.id
              LEFT JOIN book_copies bc ON br.copy_id = bc.id
              WHERE br.user_id = :user_id
              ORDER BY br.created_at DESC";
    $stmt = $pdo->prepare($query);
    $stmt->execute(['user_id' => $userId]);
    return $stmt->fetchAll();
}

// Ubah status peminjaman
function update_loan_status(PDO $pdo, int $loanId, string $status): bool
{
    $stmt = $pdo->prepare('UPDATE borrow_requests SET status = :status, updated_at = NOW() WHERE id = :id');
    return $stmt->execute([
        'status' => $status,
        'id' => $loanId,
    ]);
}

// Setujui peminjaman
function approve_loan(PDO $pdo, int $loanId, int $copyId, int $handledBy, DateTimeInterface $dueDate): bool
{
    $stmt = $pdo->prepare('UPDATE borrow_requests SET status = :status, copy_id = :copy_id, handled_by = :handled_by, due_date = :due_date, updated_at = NOW() WHERE id = :id');
    return $stmt->execute([
        'status' => 'approved',
        'copy_id' => $copyId,
        'handled_by' => $handledBy,
        'due_date' => $dueDate->format('Y-m-d H:i:s'),
        'id' => $loanId,
    ]);
}

// Tandai peminjaman selesai
function complete_loan(PDO $pdo, int $loanId, DateTimeInterface $returnedAt, float $fineAmount): bool
{
    $stmt = $pdo->prepare('UPDATE borrow_requests SET status = :status, returned_at = :returned_at, fine_amount = :fine_amount, updated_at = NOW() WHERE id = :id');
    return $stmt->execute([
        'status' => 'returned',
        'returned_at' => $returnedAt->format('Y-m-d H:i:s'),
        'fine_amount' => $fineAmount,
        'id' => $loanId,
    ]);
}

// Simpan catatan tambahan
function update_loan_notes(PDO $pdo, int $loanId, ?string $notes): bool
{
    $stmt = $pdo->prepare('UPDATE borrow_requests SET notes = :notes WHERE id = :id');
    return $stmt->execute([
        'notes' => $notes,
        'id' => $loanId,
    ]);
}

// Perbarui denda
function update_loan_fine(PDO $pdo, int $loanId, float $fineAmount): bool
{
    $stmt = $pdo->prepare('UPDATE borrow_requests SET fine_amount = :fine_amount WHERE id = :id');
    return $stmt->execute([
        'fine_amount' => $fineAmount,
        'id' => $loanId,
    ]);
}

// Cari peminjaman dengan informasi buku
function find_loan_with_book(PDO $pdo, int $loanId): ?array
{
    $query = "SELECT br.id, br.status, br.book_id, br.copy_id, br.due_date, br.fine_amount, br.handled_by, br.notes,
                     b.title, b.stock
              FROM borrow_requests br
              INNER JOIN books b ON br.book_id = b.id
              WHERE br.id = :id";
    $stmt = $pdo->prepare($query);
    $stmt->execute(['id' => $loanId]);
    $loan = $stmt->fetch();

    return $loan ?: null;
}

// Hitung peminjaman aktif pengguna
function count_active_loans_by_user(PDO $pdo, int $userId): int
{
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM borrow_requests WHERE user_id = :user_id AND status IN ('requested', 'approved')");
    $stmt->execute(['user_id' => $userId]);
    return (int)$stmt->fetchColumn();
}

// Cek apakah user punya peminjaman aktif untuk buku tertentu
function user_has_open_loan_for_book(PDO $pdo, int $userId, int $bookId): bool
{
    $stmt = $pdo->prepare("SELECT 1 FROM borrow_requests WHERE user_id = :user_id AND book_id = :book_id AND status IN ('requested', 'approved') LIMIT 1");
    $stmt->execute([
        'user_id' => $userId,
        'book_id' => $bookId,
    ]);

    return (bool)$stmt->fetchColumn();
}
