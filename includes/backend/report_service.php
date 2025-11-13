<?php
// Layanan laporan dan ekspor data

declare(strict_types=1);

require_once __DIR__ . '/book_repository.php';
require_once __DIR__ . '/loan_repository.php';
require_once __DIR__ . '/reservation_repository.php';
require_once __DIR__ . '/book_copy_repository.php';

// Kumpulkan metrik ringkasan perpustakaan
function get_library_summary(PDO $pdo): array
{
    $totalBooks = (int)$pdo->query('SELECT COUNT(*) FROM books')->fetchColumn();
    $totalCopies = (int)$pdo->query('SELECT COUNT(*) FROM book_copies')->fetchColumn();
    $activeLoans = (int)$pdo->query("SELECT COUNT(*) FROM borrow_requests WHERE status = 'approved'")->fetchColumn();
    $overdueLoans = (int)$pdo->query("SELECT COUNT(*) FROM borrow_requests WHERE status = 'approved' AND due_date IS NOT NULL AND due_date < NOW()")
        ->fetchColumn();
    
    // Hitung total denda dengan benar:
    // 1. Denda dari buku yang sudah dikembalikan (fixed amount dari database)
    // 2. Denda dari buku yang masih dipinjam dan terlambat (calculated real-time)
    $finePerDay = app_setting_int('fine_per_day', 2000);
    
    // Total denda dari buku yang sudah dikembalikan
    $completedFines = (float)$pdo->query("
        SELECT COALESCE(SUM(fine_amount), 0) 
        FROM borrow_requests 
        WHERE returned_at IS NOT NULL AND fine_amount > 0
    ")->fetchColumn();
    
    // Total denda dari buku yang belum dikembalikan dan terlambat (real-time calculation)
    $activeOverdueFines = (float)$pdo->query("
        SELECT COALESCE(SUM(GREATEST(0, DATEDIFF(NOW(), due_date)) * {$finePerDay}), 0)
        FROM borrow_requests
        WHERE status = 'approved' 
        AND returned_at IS NULL 
        AND due_date IS NOT NULL 
        AND due_date < NOW()
    ")->fetchColumn();
    
    $totalFines = $completedFines + $activeOverdueFines;
    
    $pendingReservations = count_pending_reservations($pdo);

    return [
        'total_books' => $totalBooks,
        'total_copies' => $totalCopies,
        'active_loans' => $activeLoans,
        'overdue_loans' => $overdueLoans,
        'total_fines' => $totalFines,
        'pending_reservations' => $pendingReservations,
    ];
}

// Data buku untuk ekspor CSV
function get_books_for_export(PDO $pdo): array
{
    return $pdo->query("SELECT b.title, b.author, b.isbn, b.stock,
                    (SELECT COUNT(*) FROM book_copies bc WHERE bc.book_id = b.id AND bc.status = 'available') AS available_copies,
                    c.name AS category_name, r.name AS rack_name
                FROM books b
                LEFT JOIN categories c ON b.category_id = c.id
                LEFT JOIN racks r ON b.rack_id = r.id
                ORDER BY b.title ASC")->fetchAll();
}

// Data peminjaman untuk ekspor CSV
function get_loans_for_export(PDO $pdo): array
{
    return $pdo->query('SELECT br.id, br.status, br.due_date, br.returned_at, br.fine_amount,
                                b.title, u.name AS user_name
                         FROM borrow_requests br
                         INNER JOIN books b ON br.book_id = b.id
                         INNER JOIN users u ON br.user_id = u.id
                         ORDER BY br.created_at DESC')->fetchAll();
}

// Data reservasi untuk ekspor CSV
function get_reservations_for_export(PDO $pdo): array
{
    return $pdo->query('SELECT r.id, r.status, r.created_at, r.ready_at, b.title, u.name AS user_name
                         FROM reservations r
                         INNER JOIN books b ON r.book_id = b.id
                         INNER JOIN users u ON r.user_id = u.id
                         ORDER BY r.created_at DESC')->fetchAll();
}
