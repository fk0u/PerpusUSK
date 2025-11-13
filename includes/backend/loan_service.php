<?php
// Layanan peminjaman untuk backend

declare(strict_types=1);

require_once __DIR__ . '/../helpers.php';
require_once __DIR__ . '/book_repository.php';
require_once __DIR__ . '/loan_repository.php';
require_once __DIR__ . '/book_copy_repository.php';
require_once __DIR__ . '/book_log_repository.php';
require_once __DIR__ . '/reservation_service.php';

/**
 * Synchronize overdue loans and compute fines (penalties).
 *
 * This function is safe to call on page load — it will create a small
 * `penalties` table if missing and then insert/update penalty rows for
 * borrow_requests that are past their due_date and still active.
 * It also marks the loan status to 'overdue' so the dashboard reflects
 * real-time state.
 */
function sync_overdue_and_fines(PDO $pdo): array
{
    $created = 0;
    $updated = 0;
    $finePerDay = app_setting_int('fine_per_day', 2000);

    // Create penalties table if it doesn't exist (keeps data local and avoids schema migrations)
    $pdo->exec("CREATE TABLE IF NOT EXISTS penalties (
        id INT AUTO_INCREMENT PRIMARY KEY,
        borrow_request_id INT NOT NULL UNIQUE,
        user_id INT NOT NULL,
        days_overdue INT NOT NULL DEFAULT 0,
        amount DECIMAL(10,2) NOT NULL DEFAULT 0,
        status VARCHAR(32) NOT NULL DEFAULT 'unpaid',
        created_at DATETIME NOT NULL,
        updated_at DATETIME NOT NULL,
        INDEX (user_id)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;");

    // Find approved loans that are past due
    $stmt = $pdo->prepare("SELECT id, user_id, book_id, due_date, status FROM borrow_requests WHERE status = 'approved' AND due_date IS NOT NULL AND due_date < NOW()");
    $stmt->execute();
    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

    foreach ($rows as $row) {
        try {
            $pdo->beginTransaction();

            $due = new DateTimeImmutable($row['due_date']);
            $now = new DateTimeImmutable('now');
            $overdueDays = max(1, (int)$due->diff($now)->days);
            $amount = $overdueDays * $finePerDay;

            // Upsert into penalties table
            $sel = $pdo->prepare('SELECT id, days_overdue, amount FROM penalties WHERE borrow_request_id = ?');
            $sel->execute([(int)$row['id']]);
            $pen = $sel->fetch(PDO::FETCH_ASSOC);

            if ($pen) {
                // Update if values changed
                if ((int)$pen['days_overdue'] !== $overdueDays || (float)$pen['amount'] !== (float)$amount) {
                    $upd = $pdo->prepare('UPDATE penalties SET days_overdue = ?, amount = ?, updated_at = NOW(), status = ? WHERE borrow_request_id = ?');
                    $upd->execute([$overdueDays, $amount, 'unpaid', (int)$row['id']]);
                    $updated++;
                }
            } else {
                $ins = $pdo->prepare('INSERT INTO penalties (borrow_request_id, user_id, days_overdue, amount, status, created_at, updated_at) VALUES (?, ?, ?, ?, ?, NOW(), NOW())');
                $ins->execute([(int)$row['id'], (int)$row['user_id'], $overdueDays, $amount, 'unpaid']);
                $created++;
            }

            // mark loan as overdue so UI and stats pick it up
            if (function_exists('update_loan_status')) {
                update_loan_status($pdo, (int)$row['id'], 'overdue');
            } else {
                $u = $pdo->prepare("UPDATE borrow_requests SET status = 'overdue', updated_at = NOW() WHERE id = ?");
                $u->execute([(int)$row['id']]);
            }

            $pdo->commit();
        } catch (Exception $e) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            // Log, but continue with next row
            error_log('sync_overdue_and_fines error: ' . $e->getMessage());
        }
    }

    return ['created' => $created, 'updated' => $updated, 'checked' => count($rows)];
}


/**
 * Create an approved loan (centralized).
 *
 * Returns array: ['success' => bool, 'borrow_id' => int|null, 'due_date' => string|null, 'error' => string|null]
 */
function create_approved_loan(PDO $pdo, int $userId, int $bookId, int $loanDays, ?int $handledBy = null): array
{
    $loanDays = max(1, min(7, $loanDays));

    // Basic checks
    if ($bookId <= 0 || $userId <= 0) {
        return ['success' => false, 'borrow_id' => null, 'due_date' => null, 'error' => 'Parameter tidak valid.'];
    }

    // Limit checks
    $maxActiveLoans = app_setting_int('max_active_loans', 3);
    if (count_active_loans_by_user($pdo, $userId) >= $maxActiveLoans) {
        return ['success' => false, 'borrow_id' => null, 'due_date' => null, 'error' => 'Batas peminjaman aktif tercapai.'];
    }

    if (user_has_open_loan_for_book($pdo, $userId, $bookId)) {
        return ['success' => false, 'borrow_id' => null, 'due_date' => null, 'error' => 'Anda sudah memiliki peminjaman atau permintaan aktif untuk buku ini.'];
    }

    // Find available copy
    $copy = find_available_copy($pdo, $bookId);
    if (!$copy) {
        return ['success' => false, 'borrow_id' => null, 'due_date' => null, 'error' => 'Tidak ada salinan tersedia saat ini.'];
    }

    try {
        $pdo->beginTransaction();

        if (!update_book_copy($pdo, (int)$copy['id'], 'borrowed')) {
            $pdo->rollBack();
            return ['success' => false, 'borrow_id' => null, 'due_date' => null, 'error' => 'Gagal memperbarui status salinan.'];
        }

        $loanDate = new DateTimeImmutable('now');
        $dueDate = $loanDate->add(new DateInterval('P' . $loanDays . 'D'));

        $stmt = $pdo->prepare('INSERT INTO borrow_requests (user_id, book_id, copy_id, status, created_at, loan_date, due_date, updated_at) VALUES (:user_id, :book_id, :copy_id, :status, :created_at, :loan_date, :due_date, :updated_at)');
        $ok = $stmt->execute([
            'user_id' => $userId,
            'book_id' => $bookId,
            'copy_id' => (int)$copy['id'],
            'status' => 'approved',
            'created_at' => $loanDate->format('Y-m-d H:i:s'),
            'loan_date' => $loanDate->format('Y-m-d H:i:s'),
            'due_date' => $dueDate->format('Y-m-d H:i:s'),
            'updated_at' => $loanDate->format('Y-m-d H:i:s'),
        ]);

        if (!$ok) {
            $pdo->rollBack();
            return ['success' => false, 'borrow_id' => null, 'due_date' => null, 'error' => 'Gagal membuat data peminjaman.'];
        }

        $newLoanId = (int)$pdo->lastInsertId();
        refresh_book_stock($pdo, $bookId);
        record_book_log($pdo, $bookId, (int)$copy['id'], 'loan_created', 'Peminjaman langsung disetujui oleh sistem.', $handledBy ?: null);

        $pdo->commit();

        return ['success' => true, 'borrow_id' => $newLoanId, 'due_date' => $dueDate->format('Y-m-d H:i:s'), 'error' => null];
    } catch (Exception $ex) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        error_log('create_approved_loan error: ' . $ex->getMessage());
        return ['success' => false, 'borrow_id' => null, 'due_date' => null, 'error' => 'Terjadi kesalahan saat memproses peminjaman.'];
    }
}


/**
 * Record a penalty payment and create a payments audit row.
 * Creates `payments` table if missing.
 * Returns bool success.
 */
function record_penalty_payment(PDO $pdo, int $borrowRequestId, float $amount, ?int $processedBy = null, string $method = 'cash'): bool
{
    if ($borrowRequestId <= 0 || $amount <= 0) return false;

    // Ensure payments table exists
    $pdo->exec("CREATE TABLE IF NOT EXISTS payments (
        id INT AUTO_INCREMENT PRIMARY KEY,
        borrow_request_id INT NOT NULL,
        user_id INT NOT NULL,
        amount DECIMAL(10,2) NOT NULL,
        processed_by INT NULL,
        method VARCHAR(32) DEFAULT 'cash',
        created_at DATETIME NOT NULL,
        INDEX (borrow_request_id),
        INDEX (user_id)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;");

    try {
        // Fetch user_id for the borrow request
        $s = $pdo->prepare('SELECT user_id FROM borrow_requests WHERE id = ?');
        $s->execute([$borrowRequestId]);
        $row = $s->fetch(PDO::FETCH_ASSOC);
        if (!$row) return false;

        $userId = (int)$row['user_id'];

        $stmt = $pdo->prepare('INSERT INTO payments (borrow_request_id, user_id, amount, processed_by, method, created_at) VALUES (?, ?, ?, ?, ?, NOW())');
        $ok = $stmt->execute([$borrowRequestId, $userId, $amount, $processedBy, $method]);
        return (bool)$ok;
    } catch (Exception $e) {
        error_log('record_penalty_payment error: ' . $e->getMessage());
        return false;
    }
}


// Ngatur aksi peminjaman buat petugas
function handle_staff_loans(PDO $pdo): array
{
    $errors = [];
    $message = '';
    $currentUser = current_user();
    $handledBy = $currentUser ? (int)$currentUser['id'] : 0;

    $loanPeriod = app_setting_int('loan_period_days', 7);
    $finePerDay = app_setting_int('fine_per_day', 2000);

    if (is_post() && isset($_POST['loan_action'])) {
        if (!validate_csrf_token($_POST['csrf_token'] ?? null)) {
            $errors[] = 'Token tidak valid.';
        } else {
            $loanId = (int)($_POST['loan_id'] ?? 0);
            $action = $_POST['loan_action'] ?? '';
            $loan = find_loan_with_book($pdo, $loanId);

            if (!$loan) {
                $errors[] = 'Data peminjaman tidak ditemukan.';
            } else {
                if ($action === 'approve') {
                    if ($loan['status'] !== 'requested') {
                        $errors[] = 'Hanya permintaan yang bisa disetujui.';
                    } else {
                        // cari dulu salinan fisik yang lagi free, kalau gak ada langsung stop
                        $copy = find_available_copy($pdo, (int)$loan['book_id']);
                        if (!$copy) {
                            $errors[] = 'Tidak ada salinan tersedia. Gunakan daftar reservasi.';
                        } else {
                            // tandai salinan dipinjam biar gak kedobel sama peminjam lain
                            update_book_copy($pdo, (int)$copy['id'], 'borrowed');
                            // hitung due date pakai setting hari pinjam, minimal 1 hari biar aman
                            $dueDate = (new DateTimeImmutable('now'))->add(new DateInterval('P' . max(1, $loanPeriod) . 'D'));
                            if (approve_loan($pdo, $loanId, (int)$copy['id'], $handledBy, $dueDate)) {
                                // refresh stok buku biar angka di dashboard langsung kebaca
                                refresh_book_stock($pdo, (int)$loan['book_id']);
                                record_book_log($pdo, (int)$loan['book_id'], (int)$copy['id'], 'loan_approved', 'Peminjaman disetujui petugas.', $handledBy ?: null);
                                $message = 'Peminjaman disetujui. Jatuh tempo: ' . $dueDate->format('d-m-Y');
                            } else {
                                $errors[] = 'Gagal memperbarui data peminjaman.';
                            }
                        }
                    }
                } elseif ($action === 'return') {
                    if ($loan['status'] !== 'approved') {
                        $errors[] = 'Hanya peminjaman aktif yang bisa dikembalikan.';
                    } else {
                        $returnedAt = new DateTimeImmutable('now');
                        $dueDate = !empty($loan['due_date']) ? new DateTimeImmutable($loan['due_date']) : null;
                        $overdueDays = 0;
                        if ($dueDate && $returnedAt > $dueDate) {
                            // beda hari jatuh tempo vs pengembalian buat nentuin denda berapa hari
                            $interval = $dueDate->diff($returnedAt);
                            $overdueDays = max(0, (int)$interval->days);
                        }
                        $fine = $overdueDays * $finePerDay;

                        if (!empty($loan['copy_id'])) {
                            update_book_copy($pdo, (int)$loan['copy_id'], 'available');
                        }

                        if (complete_loan($pdo, $loanId, $returnedAt, (float)$fine)) {
                            refresh_book_stock($pdo, (int)$loan['book_id']);
                            $copyIdForLog = !empty($loan['copy_id']) ? (int)$loan['copy_id'] : null;
                            record_book_log($pdo, (int)$loan['book_id'], $copyIdForLog, 'loan_returned', 'Pengembalian dicatat. Denda: ' . number_format($fine, 0, ',', '.'), $handledBy ?: null);
                            // begitu buku balik, kita coba naikkan antrian reservasi biar otomatis dapet giliran
                            promote_next_reservation($pdo, (int)$loan['book_id']);
                            $message = $fine > 0
                                ? 'Pengembalian selesai dengan denda Rp ' . number_format($fine, 0, ',', '.')
                                : 'Pengembalian selesai tanpa denda.';
                        } else {
                            $errors[] = 'Gagal menandai pengembalian.';
                        }
                    }
                } elseif ($action === 'reject') {
                    if ($loan['status'] !== 'requested') {
                        $errors[] = 'Permintaan sudah diproses.';
                    } else {
                        update_loan_status($pdo, $loanId, 'rejected');
                        $message = 'Permintaan ditolak.';
                    }
                } elseif ($action === 'waive_fine') {
                    if ((float)$loan['fine_amount'] <= 0) {
                        $errors[] = 'Tidak ada denda yang perlu dihapus.';
                    } else {
                        if (update_loan_fine($pdo, $loanId, 0.0)) {
                            $message = 'Denda berhasil dihapus.';
                        } else {
                            $errors[] = 'Gagal menghapus denda.';
                        }
                    }
                } elseif ($action === 'note') {
                    $noteText = trim($_POST['note_text'] ?? '');
                    if (update_loan_notes($pdo, $loanId, $noteText !== '' ? $noteText : null)) {
                        $message = 'Catatan peminjaman disimpan.';
                    } else {
                        $errors[] = 'Gagal menyimpan catatan.';
                    }
                }
            }
        }
    }

    $loans = fetch_all_loans($pdo);
    $stats = [
        'requested' => 0,
        'overdue' => 0,
        'total_fines' => 0.0,
    ];
    $now = new DateTimeImmutable('now');
    foreach ($loans as $loan) {
        if ($loan['status'] === 'requested') {
            $stats['requested']++;
        }
        if ($loan['status'] === 'approved' && !empty($loan['due_date']) && $now > new DateTimeImmutable($loan['due_date'])) {
            // kalau sudah lewat due date dan belum balik, masuk hitungan telat
            $stats['overdue']++;
        }
        if ((float)$loan['fine_amount'] > 0) {
            $stats['total_fines'] += (float)$loan['fine_amount'];
        }
    }

    return [
        'errors' => $errors,
        'message' => $message,
        'loans' => $loans,
        'stats' => $stats,
        'pending_reservations' => count_pending_reservations($pdo),
    ];
}

/**
 * Tangani permintaan peminjaman dari pengunjung.
 */
function handle_user_loan_request(PDO $pdo, int $userId): array
{
    $errors = [];
    $messages = [];
    $maxActiveLoans = app_setting_int('max_active_loans', 3);

    if (is_post() && isset($_POST['loan_request'])) {
        if (!validate_csrf_token($_POST['csrf_token'] ?? null)) {
            $errors[] = 'Token tidak valid.';
        } else {
            $bookId = (int)($_POST['book_id'] ?? 0);
            $book = find_book($pdo, $bookId);
            if (!$book) {
                $errors[] = 'Buku tidak ditemukan.';
            } else {
                $activeLoanCount = count_active_loans_by_user($pdo, $userId);
                if ($activeLoanCount >= $maxActiveLoans) {
                    $errors[] = 'Batas peminjaman aktif tercapai.';
                } elseif (user_has_open_loan_for_book($pdo, $userId, $bookId)) {
                    $errors[] = 'Anda masih memiliki peminjaman atau permintaan aktif untuk buku ini.';
                } else {
                    $availableCopies = count_available_copies($pdo, $bookId);
                    if ($availableCopies < 1) {
                        $errors[] = 'Buku sedang dipinjam semua. Gunakan fitur reservasi.';
                    } else {
                        // Immediate approval via centralized function
                        $loanDays = (int)($_POST['loan_days'] ?? app_setting_int('default_loan_days', 7));
                        if ($loanDays < 1 || $loanDays > 7) {
                            $loanDays = app_setting_int('default_loan_days', 7);
                        }

                        $result = create_approved_loan($pdo, $userId, $bookId, $loanDays, $user['id'] ?? null);
                        if ($result['success']) {
                            $dueReadable = $result['due_date'] ? (new DateTimeImmutable($result['due_date']))->format('d-m-Y') : 'N/A';
                            $messages[] = 'Buku berhasil dipinjam untuk ' . $loanDays . ' hari. Jatuh tempo: ' . $dueReadable;
                        } else {
                            $errors[] = $result['error'] ?? 'Gagal memproses peminjaman.';
                        }
                    }
                }
            }
        }
    }

    $books = fetch_books($pdo);
    $history = fetch_loans_by_user($pdo, $userId);
    $reservationData = handle_user_reservations($pdo, $userId);

    $finePerDay = app_setting_int('fine_per_day', 2000);
    $outstandingFine = 0.0;
    $activeLoans = [];
    
    foreach ($history as $loan) {
        $isActive = $loan['status'] === 'approved' && empty($loan['returned_at']);
        
        if ($isActive) {
            $activeLoans[] = $loan;
            
            // Hitung denda real-time untuk buku yang masih dipinjam dan terlambat
            if (!empty($loan['due_date'])) {
                $dueDate = new DateTimeImmutable($loan['due_date']);
                $now = new DateTimeImmutable('now');
                
                if ($now > $dueDate) {
                    // Buku terlambat, hitung denda real-time
                    $interval = $dueDate->diff($now);
                    $overdueDays = max(0, (int)$interval->days);
                    $currentFine = $overdueDays * $finePerDay;
                    $outstandingFine += $currentFine;
                }
            }
        }
    }

    $activeLoanCount = count_active_loans_by_user($pdo, $userId);
    $combinedErrors = array_merge($errors, $reservationData['errors']);
    if ($reservationData['message']) {
        $messages[] = $reservationData['message'];
    }

    return [
        'errors' => $combinedErrors,
        'message' => $messages[0] ?? '',
        'messages' => $messages,
        'books' => $books,
        'history' => $history,
        'reservations' => $reservationData['reservations'],
        'active_loans' => $activeLoans,
        'outstanding_fine' => $outstandingFine,
        'max_loans' => $maxActiveLoans,
        'active_loan_count' => $activeLoanCount,
        'remaining_quota' => max(0, $maxActiveLoans - $activeLoanCount),
        'limit_reached' => $activeLoanCount >= $maxActiveLoans,
    ];
}
