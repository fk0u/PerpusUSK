<?php
/**
 * Halaman Kelola Peminjaman - Manajemen Permintaan Peminjaman Petugas
 * Aplikasi Web Perpustakaan Sederhana
 * (c) Al-Ghani Desta Setyawan - 13 November 2025
 * 
 * Fitur:
 * - Tampilkan semua permintaan peminjaman (approved, returned)
 * - Proses pengembalian buku dengan perhitungan denda otomatis
 * - Filter berdasarkan status
 * - Modal detail dengan informasi lengkap
 * - Statistik peminjaman real-time
 */

declare(strict_types=1);

require_once __DIR__ . '/../includes/init.php';
require_once __DIR__ . '/../includes/layout.php';
require_once __DIR__ . '/../includes/frontend/components.php';

// Pastikan user adalah petugas
require_login('petugas');
$user = current_user();

// Handler untuk proses pengembalian buku
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'process_return') {
    if (!validate_csrf_token($_POST['csrf_token'] ?? '')) {
        set_flash('error', 'Token keamanan tidak valid.');
        redirect('kelola_peminjaman.php');
    }
    
    $requestId = (int)($_POST['request_id'] ?? 0);
    $fine = (float)($_POST['fine'] ?? 0);
    $condition = trim($_POST['condition'] ?? 'good');
    
    if ($requestId > 0) {
        // Cek apakah peminjaman masih aktif
        $stmt = $pdo->prepare("
            SELECT id, copy_id 
            FROM borrow_requests 
            WHERE id = ? AND status = 'approved' AND returned_at IS NULL
        ");
        $stmt->execute([$requestId]);
        $request = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($request) {
            // Update status menjadi returned
            $returnDate = date('Y-m-d H:i:s');
            $note = "Dikembalikan pada " . date('d-m-Y H:i') . " oleh petugas " . $user['name'];
            $note .= "\nKondisi buku: " . $condition;
            
            $stmt = $pdo->prepare("
                UPDATE borrow_requests 
                SET status = 'returned',
                    returned_at = ?,
                    fine_amount = ?,
                    notes = CONCAT(COALESCE(notes, ''), '\n', ?)
                WHERE id = ?
            ");
            $stmt->execute([$returnDate, $fine, $note, $requestId]);
            
            // Update status book_copy menjadi available atau maintenance
            $newStatus = ($condition === 'good' || $condition === 'worn') ? 'available' : 'maintenance';
            $stmt = $pdo->prepare("UPDATE book_copies SET status = ? WHERE id = ?");
            $stmt->execute([$newStatus, $request['copy_id']]);
            
            set_flash('success', 'Pengembalian buku berhasil diproses.');
        } else {
            set_flash('error', 'Peminjaman tidak ditemukan atau sudah dikembalikan.');
        }
    }
    
    redirect('kelola_peminjaman.php');
}

// Handler: mark penalty as paid (petugas)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'mark_penalty_paid') {
    if (!validate_csrf_token($_POST['csrf_token'] ?? '')) {
        set_flash('error', 'Token keamanan tidak valid.');
        redirect('kelola_peminjaman.php');
    }

    $requestId = (int)($_POST['request_id'] ?? 0);
    if ($requestId <= 0) {
        set_flash('error', 'ID peminjaman tidak valid.');
        redirect('kelola_peminjaman.php');
    }

    try {
        $pdo->beginTransaction();

        // Mark penalty row as paid if exists
            $ps = $pdo->prepare('SELECT id, amount FROM penalties WHERE borrow_request_id = ? FOR UPDATE');
            $ps->execute([$requestId]);
            $pen = $ps->fetch(PDO::FETCH_ASSOC);

            if ($pen) {
                $penaltyId = (int)$pen['id'];
                $amount = (float)$pen['amount'];

                // record payment
                $ok = record_penalty_payment($pdo, $requestId, $amount, $_SESSION['user']['id'] ?? null, 'cash');

                // mark penalty paid and clear fine on borrow
                $upd = $pdo->prepare('UPDATE penalties SET status = "paid", updated_at = NOW() WHERE id = ?');
                $upd->execute([$penaltyId]);
            }

        // Optionally clear stored fine amount on borrow_requests
        $u2 = $pdo->prepare('UPDATE borrow_requests SET fine_amount = 0 WHERE id = ?');
        $u2->execute([$requestId]);

        // Record a simple log in book_log if function exists
        if (function_exists('record_book_log')) {
            // find book id and copy id for the loan
            $s = $pdo->prepare('SELECT book_id, copy_id, user_id FROM borrow_requests WHERE id = ?');
            $s->execute([$requestId]);
            $row = $s->fetch(PDO::FETCH_ASSOC);
            if ($row) {
                record_book_log($pdo, (int)$row['book_id'], !empty($row['copy_id']) ? (int)$row['copy_id'] : null, 'penalty_paid', 'Denda ditandai lunas oleh petugas.', (int)$row['user_id']);
            }
        }

        $pdo->commit();
        set_flash('success', 'Denda berhasil ditandai sebagai lunas.');
    } catch (Exception $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        error_log('mark_penalty_paid error: ' . $e->getMessage());
        set_flash('error', 'Gagal menandai denda sebagai lunas.');
    }

    redirect('kelola_peminjaman.php');
}

// Handler AJAX: mark penalty as paid (returns JSON)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'mark_penalty_paid_ajax') {
    header('Content-Type: application/json');
    $resp = ['success' => false, 'message' => 'Unknown error'];

    if (!validate_csrf_token($_POST['csrf_token'] ?? '')) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Token keamanan tidak valid.']);
        exit;
    }

    $requestId = (int)($_POST['request_id'] ?? 0);
    if ($requestId <= 0) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'ID peminjaman tidak valid.']);
        exit;
    }

    try {
        $pdo->beginTransaction();

        $upd = $pdo->prepare('UPDATE penalties SET status = ?, updated_at = NOW() WHERE borrow_request_id = ?');
        $upd->execute(['paid', $requestId]);

        $u2 = $pdo->prepare('UPDATE borrow_requests SET fine_amount = 0 WHERE id = ?');
        $u2->execute([$requestId]);

        if (function_exists('record_book_log')) {
            $s = $pdo->prepare('SELECT book_id, copy_id, user_id FROM borrow_requests WHERE id = ?');
            $s->execute([$requestId]);
            $row = $s->fetch(PDO::FETCH_ASSOC);
            if ($row) {
                record_book_log($pdo, (int)$row['book_id'], !empty($row['copy_id']) ? (int)$row['copy_id'] : null, 'penalty_paid', 'Denda ditandai lunas oleh petugas (AJAX).', (int)$row['user_id']);
            }
        }

        $pdo->commit();
        echo json_encode(['success' => true, 'message' => 'Denda berhasil ditandai sebagai lunas.']);
        exit;
    } catch (Exception $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        error_log('mark_penalty_paid_ajax error: ' . $e->getMessage());
        http_response_code(500);
        echo json_encode(['success' => false, 'message' => 'Gagal menandai denda sebagai lunas.']);
        exit;
    }
}

// Ambil semua data peminjaman (hanya approved dan returned)
$stmt = $pdo->query("
    SELECT 
        br.id, 
        br.created_at AS request_date, 
        br.loan_date,
        br.due_date, 
        br.returned_at AS returned_date,
        br.status, br.fine_amount, br.notes,
        u.id AS user_id, u.name AS user_name, u.email AS user_email,
        b.id AS book_id, b.title AS book_title, b.author, b.isbn, b.cover_path,
        bc.copy_code, bc.status AS copy_status,
        c.name AS category_name,
        -- Hitung overdue_days berdasarkan kondisi:
        -- Jika sudah dikembalikan: hitung dari due_date ke returned_at
        -- Jika belum dikembalikan: hitung dari due_date ke hari ini
        CASE 
            WHEN br.returned_at IS NOT NULL THEN DATEDIFF(br.returned_at, br.due_date)
            ELSE DATEDIFF(CURDATE(), br.due_date)
        END AS overdue_days
           , COALESCE(p.days_overdue, 0) AS penalty_days
           , COALESCE(p.amount, 0) AS penalty_amount
           , COALESCE(p.status, '') AS penalty_status
    FROM borrow_requests br
    INNER JOIN users u ON br.user_id = u.id
    INNER JOIN books b ON br.book_id = b.id
    INNER JOIN book_copies bc ON br.copy_id = bc.id
        LEFT JOIN categories c ON b.category_id = c.id
        LEFT JOIN penalties p ON p.borrow_request_id = br.id
    WHERE br.status IN ('approved', 'returned')
    ORDER BY 
        CASE br.status
            WHEN 'approved' THEN 1
            WHEN 'returned' THEN 2
        END,
        COALESCE(br.loan_date, br.created_at) DESC
");
$requests = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Hitung statistik
$totalRequests = count($requests);
$activeLoans = count(array_filter($requests, fn($r) => $r['status'] === 'approved' && empty($r['returned_date'])));
$completedLoans = count(array_filter($requests, fn($r) => $r['status'] === 'returned'));
$overdueLoans = count(array_filter($requests, fn($r) => $r['status'] === 'approved' && empty($r['returned_date']) && (int)$r['overdue_days'] > 0));

// Hitung total denda dengan benar:
// 1. Denda dari buku yang sudah dikembalikan (ambil dari fine_amount database)
// 2. Denda dari buku yang masih dipinjam dan terlambat (hitung real-time)
$finePerDay = app_setting_int('fine_per_day', 2000);
$totalFines = 0;

foreach ($requests as $r) {
    if (!empty($r['returned_date'])) {
        // Buku sudah dikembalikan, gunakan denda yang tersimpan
        $totalFines += (float)$r['fine_amount'];
    } elseif ($r['status'] === 'approved' && empty($r['returned_date']) && (int)$r['overdue_days'] > 0) {
        // Buku belum dikembalikan dan terlambat, hitung real-time
        $totalFines += max(0, (int)$r['overdue_days']) * $finePerDay;
    }
}

$flash = get_flash();
$csrfToken = sanitize(ensure_csrf_token());

// Render header dengan sidebar
render_header('Kelola Peminjaman', true);

$navConfig = build_staff_nav_config('loans', $user, [
    'brand' => 'Kelola Peminjaman',
    'brand_url' => 'kelola_peminjaman.php',
    'user_caption' => 'Petugas Perpustakaan',
    'menu_id' => 'loans-navigation',
]);

render_app_shell_open($navConfig, [
    'title' => 'Kelola Peminjaman',
    'subtitle' => 'Kelola peminjaman dan pengembalian buku',
    'meta' => [
        ['icon' => 'book-open', 'text' => 'Aktif: ' . $activeLoans],
        ['icon' => 'exclamation-triangle', 'text' => 'Terlambat: ' . $overdueLoans],
        ['icon' => 'circle-check', 'text' => 'Selesai: ' . $completedLoans],
    ],
]);
?>

<div class="absolute inset-0 bg-gradient-to-br from-indigo-50 via-purple-50 to-pink-50 -z-10"></div>

<div class="mx-auto max-w-7xl space-y-6 px-4 sm:px-6 lg:px-8 py-6">
    
    <?php if ($flash): ?>
        <div class="rounded-2xl p-5 shadow-lg border-2 <?php echo $flash['type'] === 'success' ? 'bg-emerald-50 border-emerald-200 text-emerald-800' : 'bg-rose-50 border-rose-200 text-rose-800'; ?>">
            <div class="flex items-center gap-3">
                <i data-lucide="<?php echo $flash['type'] === 'success' ? 'circle-check' : 'circle-alert'; ?>" class="w-5 h-5"></i>
                <p class="font-semibold"><?php echo sanitize($flash['message']); ?></p>
            </div>
        </div>
    <?php endif; ?>
    
    <!-- Statistics Cards - Kartu statistik peminjaman -->
    <section class="grid gap-5 sm:grid-cols-2 lg:grid-cols-4">
        <!-- Total Peminjaman -->
        <div class="relative overflow-hidden rounded-2xl bg-white p-6 shadow-lg shadow-blue-100/50 border border-blue-100/50 transition-all hover:shadow-xl hover:-translate-y-1">
            <div class="absolute top-0 right-0 w-32 h-32 bg-gradient-to-br from-blue-400/10 to-blue-600/10 rounded-full -mr-16 -mt-16"></div>
            <div class="relative">
                <div class="flex items-center justify-between mb-3">
                    <div class="flex items-center justify-center w-12 h-12 rounded-xl bg-gradient-to-br from-blue-500 to-blue-600 shadow-lg shadow-blue-500/30">
                        <i data-lucide="list" class="text-white w-5 h-5"></i>
                    </div>
                </div>
                <div class="space-y-1">
                    <p class="text-sm font-medium text-slate-500 uppercase tracking-wider">Total Peminjaman</p>
                    <p class="text-3xl font-bold text-slate-800"><?php echo $totalRequests; ?></p>
                </div>
            </div>
        </div>
        
        <!-- Sedang Dipinjam -->
        <div class="relative overflow-hidden rounded-2xl bg-white p-6 shadow-lg shadow-emerald-100/50 border border-emerald-100/50 transition-all hover:shadow-xl hover:-translate-y-1">
            <div class="absolute top-0 right-0 w-32 h-32 bg-gradient-to-br from-emerald-400/10 to-emerald-600/10 rounded-full -mr-16 -mt-16"></div>
            <div class="relative">
                <div class="flex items-center justify-between mb-3">
                    <div class="flex items-center justify-center w-12 h-12 rounded-xl bg-gradient-to-br from-emerald-500 to-emerald-600 shadow-lg shadow-emerald-500/30">
                        <i data-lucide="book-open" class="text-white w-5 h-5"></i>
                    </div>
                </div>
                <div class="space-y-1">
                    <p class="text-sm font-medium text-slate-500 uppercase tracking-wider">Sedang Dipinjam</p>
                    <p class="text-3xl font-bold text-slate-800"><?php echo $activeLoans; ?></p>
                </div>
            </div>
        </div>
        
        <!-- Terlambat -->
        <div class="relative overflow-hidden rounded-2xl bg-white p-6 shadow-lg shadow-rose-100/50 border border-rose-100/50 transition-all hover:shadow-xl hover:-translate-y-1">
            <div class="absolute top-0 right-0 w-32 h-32 bg-gradient-to-br from-rose-400/10 to-rose-600/10 rounded-full -mr-16 -mt-16"></div>
            <div class="relative">
                <div class="flex items-center justify-between mb-3">
                    <div class="flex items-center justify-center w-12 h-12 rounded-xl bg-gradient-to-br from-rose-500 to-rose-600 shadow-lg shadow-rose-500/30">
                        <i data-lucide="alert-triangle" class="text-white w-5 h-5"></i>
                    </div>
                </div>
                <div class="space-y-1">
                    <p class="text-sm font-medium text-slate-500 uppercase tracking-wider">Terlambat</p>
                    <p class="text-3xl font-bold text-slate-800"><?php echo $overdueLoans; ?></p>
                </div>
            </div>
        </div>
        
        <!-- Selesai -->
        <div class="relative overflow-hidden rounded-2xl bg-white p-6 shadow-lg shadow-purple-100/50 border border-purple-100/50 transition-all hover:shadow-xl hover:-translate-y-1">
            <div class="absolute top-0 right-0 w-32 h-32 bg-gradient-to-br from-purple-400/10 to-purple-600/10 rounded-full -mr-16 -mt-16"></div>
            <div class="relative">
                <div class="flex items-center justify-between mb-3">
                    <div class="flex items-center justify-center w-12 h-12 rounded-xl bg-gradient-to-br from-purple-500 to-purple-600 shadow-lg shadow-purple-500/30">
                        <i data-lucide="circle-check" class="text-white w-5 h-5"></i>
                    </div>
                </div>
                <div class="space-y-1">
                    <p class="text-sm font-medium text-slate-500 uppercase tracking-wider">Selesai</p>
                    <p class="text-3xl font-bold text-slate-800"><?php echo $completedLoans; ?></p>
                </div>
            </div>
        </div>
    </section>
    
    <!-- Filter & Actions - Tombol filter -->
    <section class="rounded-2xl bg-white p-6 shadow-xl shadow-indigo-500/10 border-2 border-indigo-100">
        <div class="flex flex-col lg:flex-row items-start lg:items-center justify-between gap-4">
            <div class="flex-1 flex flex-wrap gap-3">
                <!-- Tombol Filter Semua -->
                <button class="filter-btn active px-4 py-2.5 rounded-xl text-sm font-bold transition-all border-2" data-filter="all">
                    <i data-lucide="list" class="inline-block mr-1.5 w-4 h-4"></i>
                    Semua (<?php echo $totalRequests; ?>)
                </button>
                <!-- Tombol Filter Aktif -->
                <button class="filter-btn px-4 py-2.5 rounded-xl text-sm font-bold transition-all border-2" data-filter="approved">
                    <i data-lucide="book-open" class="inline-block mr-1.5 w-4 h-4"></i>
                    Aktif (<?php echo $activeLoans; ?>)
                </button>
                <!-- Tombol Filter Terlambat -->
                <button class="filter-btn px-4 py-2.5 rounded-xl text-sm font-bold transition-all border-2" data-filter="overdue">
                    <i data-lucide="alert-triangle" class="inline-block mr-1.5 w-4 h-4"></i>
                    Terlambat (<?php echo $overdueLoans; ?>)
                </button>
                <!-- Tombol Filter Selesai -->
                <button class="filter-btn px-4 py-2.5 rounded-xl text-sm font-bold transition-all border-2" data-filter="returned">
                    <i data-lucide="circle-check" class="inline-block mr-1.5 w-4 h-4"></i>
                    Selesai (<?php echo $completedLoans; ?>)
                </button>
            </div>
        </div>
    </section>
    
    <!-- Requests Table - Tabel daftar permintaan -->
    <section class="rounded-2xl bg-white shadow-xl shadow-indigo-500/10 border-2 border-indigo-100 overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full">
                <thead>
                    <tr class="bg-gradient-to-r from-indigo-600 to-purple-600">
                        <th class="px-6 py-4 text-left text-xs font-bold text-white uppercase tracking-wider">Peminjam</th>
                        <th class="px-6 py-4 text-left text-xs font-bold text-white uppercase tracking-wider">Buku</th>
                        <th class="px-6 py-4 text-left text-xs font-bold text-white uppercase tracking-wider">Tanggal Ajukan</th>
                        <th class="px-6 py-4 text-left text-xs font-bold text-white uppercase tracking-wider">Jatuh Tempo</th>
                        <th class="px-6 py-4 text-left text-xs font-bold text-white uppercase tracking-wider">Status</th>
                        <th class="px-6 py-4 text-center text-xs font-bold text-white uppercase tracking-wider">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y-2 divide-indigo-100">
                    <?php if (empty($requests)): ?>
                        <tr>
                            <td colspan="6" class="px-6 py-12 text-center">
                                <div class="flex flex-col items-center gap-4">
                                    <div class="flex items-center justify-center w-20 h-20 rounded-full bg-indigo-100">
                                        <i data-lucide="inbox" class="text-indigo-400 w-12 h-12"></i>
                                    </div>
                                    <div>
                                        <p class="text-lg font-bold text-slate-700">Belum ada permintaan peminjaman</p>
                                        <p class="text-sm text-slate-500 mt-1">Data akan muncul ketika ada permintaan baru</p>
                                    </div>
                                </div>
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($requests as $request): ?>
                            <?php
                                // Tentukan status dan kondisi
                                $status = $request['status'];
                                $overdueDays = (int)$request['overdue_days'];
                                $isPending = $status === 'requested';
                                $isActive = $status === 'approved' && empty($request['returned_date']);
                                $isReturned = $status === 'returned' || !empty($request['returned_date']);
                                $isRejected = $status === 'rejected';
                                $isOverdue = $isActive && $overdueDays > 0;
                                
                                // Hitung denda dengan benar:
                                // - Jika sudah dikembalikan: gunakan fine_amount dari database (fixed amount)
                                // - Jika belum dikembalikan dan terlambat: hitung real-time dari overdue_days
                                // - Jika belum terlambat: denda = 0
                                if ($isReturned) {
                                    // Buku sudah dikembalikan, gunakan denda yang tersimpan di database
                                    $fineAmount = (float)$request['fine_amount'];
                                } elseif ($isActive && $overdueDays > 0) {
                                    // Buku belum dikembalikan dan terlambat, hitung real-time
                                    // Ambil tarif denda per hari dari settings (default: Rp 2000)
                                    $finePerDay = app_setting_int('fine_per_day', 2000);
                                    $fineAmount = max(0, $overdueDays) * $finePerDay;
                                } else {
                                    // Tidak ada denda
                                    $fineAmount = 0;
                                }
                                
                                // Data status untuk filter
                                $dataStatus = $status;
                            ?>
                            <tr class="request-row hover:bg-indigo-50/50 transition-colors" 
                                data-status="<?php echo $dataStatus; ?>"
                                data-overdue="<?php echo $isOverdue ? 'true' : 'false'; ?>">
                                
                                <!-- Peminjam Info -->
                                <td class="px-6 py-4">
                                    <div class="flex items-center gap-3">
                                        <div class="flex items-center justify-center w-10 h-10 rounded-full bg-gradient-to-br from-indigo-500 to-purple-600 text-white font-bold">
                                            <?php echo strtoupper(substr($request['user_name'], 0, 1)); ?>
                                        </div>
                                        <div>
                                            <p class="font-bold text-slate-800 text-sm"><?php echo sanitize($request['user_name']); ?></p>
                                            <p class="text-xs text-slate-500">
                                                <i data-lucide="mail" class="inline-block mr-1 w-3 h-3"></i>
                                                <?php echo sanitize($request['user_email']); ?>
                                            </p>
                                        </div>
                                    </div>
                                </td>
                                
                                <!-- Buku Info -->
                                <td class="px-6 py-4">
                                    <div class="flex items-center gap-3">
                                        <div class="relative w-10 h-14 bg-gradient-to-br from-slate-100 to-slate-200 rounded-lg overflow-hidden shrink-0">
                                            <?php if ($request['cover_path']): ?>
                                                <img src="<?php echo sanitize($request['cover_path']); ?>" alt="Cover" class="w-full h-full object-cover">
                                            <?php else: ?>
                                                <div class="flex items-center justify-center h-full">
                                                    <i data-lucide="book" class="text-slate-300 w-5 h-5"></i>
                                                </div>
                                            <?php endif; ?>
                                        </div>
                                        <div>
                                            <p class="font-bold text-slate-800 text-sm"><?php echo sanitize($request['book_title']); ?></p>
                                            <p class="text-xs text-slate-500">
                                                <i data-lucide="user" class="inline-block mr-1 w-3 h-3"></i>
                                                <?php echo sanitize($request['author']); ?>
                                            </p>
                                            <span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-bold bg-indigo-100 text-indigo-700 mt-1">
                                                <?php echo sanitize($request['copy_code']); ?>
                                            </span>
                                        </div>
                                    </div>
                                </td>
                                
                                <!-- Tanggal Ajukan -->
                                <td class="px-6 py-4">
                                    <?php if ($request['request_date']): ?>
                                        <div class="text-sm">
                                            <i data-lucide="calendar" class="inline-block text-blue-500 mr-1 w-4 h-4"></i>
                                            <span class="font-medium text-slate-700"><?php echo date('d/m/Y', strtotime($request['request_date'])); ?></span>
                                            <p class="text-xs text-slate-500 mt-0.5"><?php echo date('H:i', strtotime($request['request_date'])); ?></p>
                                        </div>
                                    <?php else: ?>
                                        <span class="text-sm text-slate-400">-</span>
                                    <?php endif; ?>
                                </td>
                                
                                <!-- Jatuh Tempo -->
                                <td class="px-6 py-4">
                                    <?php if ($request['due_date']): ?>
                                        <div class="text-sm">
                                            <i data-lucide="calendar-check" class="inline-block text-amber-500 mr-1 w-4 h-4"></i>
                                            <span class="font-medium text-slate-700"><?php echo date('d/m/Y', strtotime($request['due_date'])); ?></span>
                                        </div>
                                        <?php if ($isOverdue): ?>
                                            <p class="text-xs font-bold text-rose-600 mt-1">
                                                <i data-lucide="alert-circle" class="inline-block mr-1 w-3 h-3"></i>
                                                Terlambat <?php echo $overdueDays; ?> hari
                                            </p>
                                        <?php endif; ?>
                                    <?php else: ?>
                                        <span class="text-sm text-slate-400">Menunggu</span>
                                    <?php endif; ?>
                                </td>
                                
                                <!-- Status Badge -->
                                <td class="px-6 py-4">
                                    <?php if ($isActive): ?>
                                        <?php if ($isOverdue): ?>
                                            <span class="inline-flex items-center gap-1 px-3 py-1.5 rounded-full text-xs font-bold bg-rose-100 text-rose-700 border-2 border-rose-200">
                                                <i data-lucide="alert-triangle" class="w-3 h-3"></i>
                                                Terlambat
                                            </span>
                                        <?php else: ?>
                                            <span class="inline-flex items-center gap-1 px-3 py-1.5 rounded-full text-xs font-bold bg-blue-100 text-blue-700 border-2 border-blue-200">
                                                <i data-lucide="book-open" class="w-3 h-3"></i>
                                                Dipinjam
                                            </span>
                                        <?php endif; ?>
                                    <?php elseif ($isReturned): ?>
                                        <span class="inline-flex items-center gap-1 px-3 py-1.5 rounded-full text-xs font-bold bg-emerald-100 text-emerald-700 border-2 border-emerald-200">
                                            <i data-lucide="circle-check" class="w-3 h-3"></i>
                                            Dikembalikan
                                        </span>
                                    <?php endif; ?>
                                </td>
                                
                                <!-- Actions -->
                                <td class="px-6 py-4">
                                    <div class="flex items-center justify-center gap-2">
                                        <!-- Tombol Lihat Detail (selalu tampil) -->
                                        <button type="button" 
                                            class="detail-btn inline-flex items-center gap-1.5 px-3 py-2 text-xs font-bold text-white bg-gradient-to-r from-blue-500 to-blue-600 hover:from-blue-600 hover:to-blue-700 rounded-lg shadow-md hover:shadow-lg transition-all"
                                            data-request-id="<?php echo (int)$request['id']; ?>"
                                            data-user-name="<?php echo sanitize($request['user_name'] ?? '-'); ?>"
                                            data-book-title="<?php echo sanitize($request['book_title'] ?? '-'); ?>"
                                            data-copy-code="<?php echo sanitize($request['copy_code'] ?? '-'); ?>"
                                            data-request-date="<?php echo isset($request['request_date']) ? date('d/m/Y H:i', strtotime($request['request_date'])) : '-'; ?>"
                                            data-loan-date="<?php echo !empty($request['loan_date']) ? date('d/m/Y H:i', strtotime($request['loan_date'])) : '-'; ?>"
                                            data-due-date="<?php echo !empty($request['due_date']) ? date('d/m/Y H:i', strtotime($request['due_date'])) : '-'; ?>"
                                            data-returned-date="<?php echo !empty($request['returned_date']) ? date('d/m/Y H:i', strtotime($request['returned_date'])) : '-'; ?>"
                                            data-status="<?php echo sanitize($request['status'] ?? 'unknown'); ?>"
                                            data-notes="<?php echo sanitize($request['notes'] ?? '-'); ?>"
                                            data-fine-amount="<?php echo $fineAmount > 0 ? 'Rp ' . number_format($fineAmount, 0, ',', '.') : 'Rp 0'; ?>"
                                            data-overdue-days="<?php echo max(0, $overdueDays); ?>"
                                            data-penalty-amount="<?php echo number_format((float)($request['penalty_amount'] ?? 0), 0, ',', '.'); ?>"
                                            data-penalty-status="<?php echo sanitize($request['penalty_status'] ?? ''); ?>">
                                            <i data-lucide="eye" class="w-4 h-4"></i>
                                            Detail
                                        </button>
                                        
                                        <?php if ($isActive): ?>
                                            <!-- Tombol Proses Pengembalian -->
                                            <button type="button" 
                                                class="return-btn inline-flex items-center gap-1.5 px-3 py-2 text-xs font-bold text-white bg-gradient-to-r from-purple-500 to-purple-600 hover:from-purple-600 hover:to-purple-700 rounded-lg shadow-md hover:shadow-lg transition-all"
                                                data-request-id="<?php echo $request['id']; ?>"
                                                data-book-title="<?php echo sanitize($request['book_title']); ?>"
                                                data-user-name="<?php echo sanitize($request['user_name']); ?>"
                                                data-overdue-days="<?php echo $overdueDays; ?>">
                                                <i data-lucide="hand" class="w-4 h-4"></i>
                                                Kembalikan
                                            </button>
                                        <?php endif; ?>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </section>
</div>

<?php
render_app_shell_close();
?>

<!-- Modal Process Return -->
<div id="returnModal" class="fixed inset-0 z-50 hidden">
    <div class="absolute inset-0 bg-gradient-to-br from-slate-900/80 to-purple-900/80 backdrop-blur-sm" data-modal-dismiss-return></div>
    
    <div class="relative h-full flex items-center justify-center p-4">
        <div class="relative max-w-md w-full bg-white rounded-3xl shadow-2xl overflow-hidden">
            
            <div class="bg-gradient-to-r from-purple-500 to-purple-600 px-6 py-5">
                <div class="flex items-center gap-3">
                    <div class="flex items-center justify-center w-12 h-12 rounded-xl bg-white/20 backdrop-blur-sm">
                        <i data-lucide="hand" class="text-white w-6 h-6"></i>
                    </div>
                    <div>
                        <h3 class="text-xl font-bold text-white">Proses Pengembalian</h3>
                        <p class="text-sm text-purple-100">Konfirmasi pengembalian buku</p>
                    </div>
                </div>
            </div>
            
            <form method="POST" action="" class="p-6 space-y-6 confirm-form-modal" data-confirm-message="Apakah Anda yakin ingin memproses pengembalian ini? Periksa kondisi buku dan pastikan denda sudah sesuai sebelum melanjutkan.">
                <input type="hidden" name="csrf_token" value="<?php echo $csrfToken; ?>">
                <input type="hidden" name="action" value="process_return">
                <input type="hidden" name="request_id" id="returnRequestId" value="">
                
                <div class="p-5 rounded-xl bg-gradient-to-br from-slate-50 to-purple-50 border-2 border-purple-100">
                    <p class="text-sm text-slate-600 mb-2">Peminjam:</p>
                    <p class="text-lg font-bold text-slate-800" id="returnUserName">-</p>
                    <p class="text-sm text-slate-600 mt-3 mb-2">Buku:</p>
                    <p class="text-lg font-bold text-slate-800" id="returnBookTitle">-</p>
                </div>
                
                <div>
                    <label class="block text-sm font-bold text-slate-700 mb-2">
                        <i data-lucide="tag" class="inline-block w-4 h-4 mr-1"></i>
                        Kondisi Buku
                    </label>
                    <select name="condition" required
                        class="w-full px-4 py-3 rounded-xl border-2 border-slate-200 focus:border-purple-500 focus:ring-4 focus:ring-purple-500/20 transition-all">
                        <option value="good">Baik (Good)</option>
                        <option value="worn">Cukup (Worn)</option>
                        <option value="damaged">Rusak (Damaged)</option>
                    </select>
                </div>
                
                <div id="fineSection">
                    <label class="block text-sm font-bold text-slate-700 mb-2">
                        <i data-lucide="coins" class="inline-block w-4 h-4 mr-1"></i>
                        Denda (Rp)
                    </label>
                    <input type="number" name="fine" id="fineAmount" value="0" min="0" step="1000"
                        class="w-full px-4 py-3 rounded-xl border-2 border-slate-200 focus:border-purple-500 focus:ring-4 focus:ring-purple-500/20 transition-all">
                    <p class="text-xs text-slate-500 mt-1">
                        <span id="fineInfo">Tidak ada keterlambatan</span>
                    </p>
                </div>
                
                <div class="flex gap-3">
                    <button type="button" class="flex-1 px-6 py-3 rounded-xl text-sm font-bold text-slate-600 bg-slate-100 hover:bg-slate-200 transition-all" data-modal-dismiss-return>
                        <i data-lucide="x" class="inline-block w-4 h-4 mr-2"></i>
                        Batal
                    </button>
                    <button type="submit" class="flex-1 px-6 py-3 rounded-xl text-sm font-bold text-white bg-gradient-to-r from-purple-500 to-purple-600 hover:from-purple-600 hover:to-purple-700 shadow-lg transition-all">
                        <i data-lucide="check" class="inline-block w-4 h-4 mr-2"></i>
                        Proses
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modal Detail - Lihat Detail Peminjaman -->
<div id="detailModal" class="fixed inset-0 z-50 hidden">
    <div class="absolute inset-0 bg-gradient-to-br from-slate-900/80 to-blue-900/80 backdrop-blur-sm" data-modal-dismiss-detail></div>
    
    <div class="relative h-full flex items-center justify-center p-4">
        <div class="relative max-w-2xl w-full bg-white rounded-3xl shadow-2xl overflow-hidden max-h-[90vh] overflow-y-auto">
            
            <!-- Header -->
            <div class="bg-gradient-to-r from-blue-500 to-blue-600 px-6 py-5 sticky top-0 z-10">
                <div class="flex items-center justify-between">
                    <div class="flex items-center gap-3">
                        <div class="flex items-center justify-center w-12 h-12 rounded-xl bg-white/20 backdrop-blur-sm">
                            <i data-lucide="eye" class="text-white w-6 h-6"></i>
                        </div>
                        <div>
                            <h3 class="text-xl font-bold text-white">Detail Peminjaman</h3>
                            <p class="text-sm text-blue-100">Informasi lengkap peminjaman buku</p>
                        </div>
                    </div>
                    <button type="button" class="text-white hover:bg-white/20 w-8 h-8 rounded-lg transition-all" data-modal-dismiss-detail>
                        <i data-lucide="x" class="w-5 h-5"></i>
                    </button>
                </div>
            </div>
            
            <!-- Content -->
            <div class="p-6 space-y-6">
                
                <!-- Status Badge -->
                <div class="flex justify-center">
                    <span id="detailStatusBadge" class="inline-flex items-center gap-1.5 px-4 py-2 rounded-full text-sm font-bold border-2">
                        <i data-lucide="circle" class="w-3 h-3"></i>
                        Status
                    </span>
                </div>
                
                <!-- Informasi Peminjam -->
                <div class="p-5 rounded-xl bg-gradient-to-br from-slate-50 to-blue-50 border-2 border-blue-100">
                    <div class="flex items-center gap-2 mb-3">
                        <i data-lucide="user" class="text-blue-600 w-4 h-4"></i>
                        <h4 class="text-sm font-bold text-slate-700 uppercase tracking-wide">Informasi Peminjam</h4>
                    </div>
                    <p class="text-lg font-bold text-slate-800" id="detailUserName">-</p>
                </div>
                
                <!-- Informasi Buku -->
                <div class="p-5 rounded-xl bg-gradient-to-br from-slate-50 to-emerald-50 border-2 border-emerald-100">
                    <div class="flex items-center gap-2 mb-3">
                        <i data-lucide="book" class="text-emerald-600 w-4 h-4"></i>
                        <h4 class="text-sm font-bold text-slate-700 uppercase tracking-wide">Informasi Buku</h4>
                    </div>
                    <p class="text-lg font-bold text-slate-800 mb-2" id="detailBookTitle">-</p>
                    <div class="flex items-center gap-2">
                        <span class="text-xs text-slate-600 font-semibold">Kode Eksemplar:</span>
                        <span class="inline-flex items-center gap-1 px-2 py-1 rounded-md text-xs font-bold bg-emerald-100 text-emerald-700" id="detailCopyCode">-</span>
                    </div>
                </div>
                
                <!-- Timeline Peminjaman -->
                <div class="p-5 rounded-xl bg-gradient-to-br from-slate-50 to-purple-50 border-2 border-purple-100">
                    <div class="flex items-center gap-2 mb-4">
                        <i data-lucide="calendar" class="text-purple-600 w-4 h-4"></i>
                        <h4 class="text-sm font-bold text-slate-700 uppercase tracking-wide">Timeline Peminjaman</h4>
                    </div>
                    
                    <div class="space-y-3">
                        <div class="flex items-center justify-between py-2 border-b border-purple-100">
                            <div class="flex items-center gap-2">
                                <i data-lucide="calendar-plus" class="text-sm text-purple-600 w-4 h-4"></i>
                                <span class="text-sm text-slate-600">Tanggal Permintaan</span>
                            </div>
                            <span class="text-sm font-bold text-slate-800" id="detailRequestDate">-</span>
                        </div>
                        
                        <div class="flex items-center justify-between py-2 border-b border-purple-100">
                            <div class="flex items-center gap-2">
                                <i data-lucide="calendar-check" class="text-sm text-purple-600 w-4 h-4"></i>
                                <span class="text-sm text-slate-600">Tanggal Dipinjam</span>
                            </div>
                            <span class="text-sm font-bold text-slate-800" id="detailLoanDate">-</span>
                        </div>
                        
                        <div class="flex items-center justify-between py-2 border-b border-purple-100">
                            <div class="flex items-center gap-2">
                                <i data-lucide="calendar-x" class="text-sm text-purple-600 w-4 h-4"></i>
                                <span class="text-sm text-slate-600">Batas Pengembalian</span>
                            </div>
                            <span class="text-sm font-bold text-slate-800" id="detailDueDate">-</span>
                        </div>
                        
                        <div class="flex items-center justify-between py-2">
                            <div class="flex items-center gap-2">
                                <i data-lucide="calendar-days" class="text-sm text-purple-600 w-4 h-4"></i>
                                <span class="text-sm text-slate-600">Tanggal Dikembalikan</span>
                            </div>
                            <span class="text-sm font-bold text-slate-800" id="detailReturnedDate">-</span>
                        </div>
                    </div>
                </div>
                
                <!-- Informasi Denda & Keterlambatan -->
                <div class="grid grid-cols-2 gap-4">
                    <div class="p-4 rounded-xl bg-gradient-to-br from-amber-50 to-orange-50 border-2 border-amber-100">
                        <div class="flex items-center gap-2 mb-2">
                            <i data-lucide="clock" class="text-amber-600 w-4 h-4"></i>
                            <span class="text-xs font-bold text-slate-600 uppercase tracking-wide">Keterlambatan</span>
                        </div>
                        <p class="text-2xl font-bold text-amber-700">
                            <span id="detailOverdueDays">0</span> Hari
                        </p>
                    </div>
                    
                    <div class="p-4 rounded-xl bg-gradient-to-br from-rose-50 to-red-50 border-2 border-rose-100">
                        <div class="flex items-center gap-2 mb-2">
                            <i data-lucide="coins" class="text-rose-600 w-4 h-4"></i>
                            <span class="text-xs font-bold text-slate-600 uppercase tracking-wide">Denda</span>
                        </div>
                        <p class="text-2xl font-bold text-rose-700" id="detailFineAmount">Rp 0</p>
                    </div>
                </div>
                
                <!-- Penalty / Payment by Staff -->
                <div class="p-5 rounded-xl bg-gradient-to-br from-slate-50 to-rose-50 border-2 border-rose-100">
                    <div class="flex items-center gap-2 mb-3">
                        <i data-lucide="credit-card" class="text-rose-600 w-4 h-4"></i>
                        <h4 class="text-sm font-bold text-slate-700 uppercase tracking-wide">Denda & Pembayaran</h4>
                    </div>
                    <p class="text-sm text-slate-600 mb-2">Jumlah Denda:</p>
                    <p class="text-lg font-bold text-rose-700" id="detailPenaltyAmount">Rp 0</p>
                    <p class="text-xs text-slate-500 mt-2" id="detailPenaltyStatus">Status: -</p>

                    <form method="POST" action="" id="markPenaltyForm" class="mt-4">
                        <input type="hidden" name="csrf_token" value="<?php echo $csrfToken; ?>">
                        <input type="hidden" name="action" value="mark_penalty_paid">
                        <input type="hidden" name="request_id" id="markPenaltyRequestId" value="">
                        <button type="submit" id="markPenaltyBtn" class="mt-2 px-4 py-2 rounded-lg bg-emerald-500 text-white font-bold hover:bg-emerald-600 transition-all" style="display:none;">
                            <i data-lucide="check" class="inline-block w-4 h-4 mr-1"></i>
                            Selesaikan Denda
                        </button>
                    </form>
                </div>
                
                <!-- Catatan -->
                <div class="p-5 rounded-xl bg-gradient-to-br from-slate-50 to-slate-100 border-2 border-slate-200">
                    <div class="flex items-center gap-2 mb-3">
                        <i data-lucide="sticky-note" class="text-slate-600 w-4 h-4"></i>
                        <h4 class="text-sm font-bold text-slate-700 uppercase tracking-wide">Catatan</h4>
                    </div>
                    <p class="text-sm text-slate-700 leading-relaxed" id="detailNotes">-</p>
                </div>
                
                <!-- Button Close -->
                <div class="flex justify-center pt-2">
                    <button type="button" class="px-8 py-3 rounded-xl text-sm font-bold text-white bg-gradient-to-r from-blue-500 to-blue-600 hover:from-blue-600 hover:to-blue-700 shadow-lg transition-all" data-modal-dismiss-detail>
                        <i data-lucide="x" class="inline-block w-4 h-4 mr-2"></i>
                        Tutup
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
// JavaScript untuk halaman kelola peminjaman
window.addEventListener('DOMContentLoaded', function () {
    // Confirmation handler for modal forms
    document.querySelectorAll('.confirm-form-modal').forEach(form => {
        form.addEventListener('submit', function(e) {
            const confirmMsg = this.getAttribute('data-confirm-message');
            if (confirmMsg && !confirm(confirmMsg)) {
                e.preventDefault();
            }
        });
    });

    const filterButtons = document.querySelectorAll('.filter-btn');
    const requestRows = Array.from(document.querySelectorAll('.request-row'));
    
    // Fungsi filter berdasarkan status
    filterButtons.forEach(button => {
        button.addEventListener('click', function() {
            const filter = this.getAttribute('data-filter');
            
            // Update tombol aktif
            filterButtons.forEach(btn => {
                btn.classList.remove('active', 'bg-indigo-600', 'text-white', 'border-indigo-600', 'shadow-lg');
                btn.classList.add('bg-white', 'text-slate-600', 'border-slate-200');
            });
            this.classList.add('active', 'bg-indigo-600', 'text-white', 'border-indigo-600', 'shadow-lg');
            this.classList.remove('bg-white', 'text-slate-600', 'border-slate-200');
            
            // Filter baris
            requestRows.forEach(row => {
                const status = row.getAttribute('data-status');
                const isOverdue = row.getAttribute('data-overdue') === 'true';
                
                let show = false;
                if (filter === 'all') {
                    show = true;
                } else if (filter === 'overdue') {
                    show = isOverdue;
                } else {
                    show = status === filter;
                }
                
                row.style.display = show ? '' : 'none';
            });
        });
    });
    
    // Modal Return - Proses pengembalian
    const returnModal = document.getElementById('returnModal');
    const returnRequestId = document.getElementById('returnRequestId');
    const returnUserName = document.getElementById('returnUserName');
    const returnBookTitle = document.getElementById('returnBookTitle');
    const fineAmount = document.getElementById('fineAmount');
    const fineInfo = document.getElementById('fineInfo');
    
    document.querySelectorAll('.return-btn').forEach(button => {
        button.addEventListener('click', function() {
            const overdueDays = parseInt(this.getAttribute('data-overdue-days')) || 0;
            
            returnRequestId.value = this.getAttribute('data-request-id');
            returnUserName.textContent = this.getAttribute('data-user-name');
            returnBookTitle.textContent = this.getAttribute('data-book-title');
            
            // Hitung denda otomatis (Rp 1000/hari)
            if (overdueDays > 0) {
                const fine = overdueDays * 1000;
                fineAmount.value = fine;
                fineInfo.textContent = `Terlambat ${overdueDays} hari × Rp 1.000 = Rp ${fine.toLocaleString('id-ID')}`;
                fineInfo.classList.add('text-rose-600', 'font-bold');
            } else {
                fineAmount.value = 0;
                fineInfo.textContent = 'Tidak ada keterlambatan';
                fineInfo.classList.remove('text-rose-600', 'font-bold');
            }
            
            returnModal.classList.remove('hidden');
            document.body.classList.add('overflow-hidden');
        });
    });
    
    document.querySelectorAll('[data-modal-dismiss-return]').forEach(element => {
        element.addEventListener('click', function() {
            returnModal.classList.add('hidden');
            document.body.classList.remove('overflow-hidden');
        });
    });
    
    // Modal Detail - Lihat detail peminjaman (gunakan event delegation)
    const detailModal = document.getElementById('detailModal');
    
    // Event delegation - attach to document body untuk handle tombol yang mungkin ter-filter
    document.body.addEventListener('click', function(e) {
        const button = e.target.closest('.detail-btn');
        if (!button) return;
        
        e.preventDefault();
        console.log('Detail button clicked!');
        
        // Populate modal dengan data dari button
        document.getElementById('detailUserName').textContent = button.getAttribute('data-user-name') || '-';
        document.getElementById('detailBookTitle').textContent = button.getAttribute('data-book-title') || '-';
        document.getElementById('detailCopyCode').textContent = button.getAttribute('data-copy-code') || '-';
        document.getElementById('detailRequestDate').textContent = button.getAttribute('data-request-date') || '-';
        document.getElementById('detailLoanDate').textContent = button.getAttribute('data-loan-date') || '-';
        document.getElementById('detailDueDate').textContent = button.getAttribute('data-due-date') || '-';
        document.getElementById('detailReturnedDate').textContent = button.getAttribute('data-returned-date') || '-';
        document.getElementById('detailNotes').textContent = button.getAttribute('data-notes') || '-';
        document.getElementById('detailFineAmount').textContent = button.getAttribute('data-fine-amount') || 'Rp 0';
        document.getElementById('detailOverdueDays').textContent = button.getAttribute('data-overdue-days') || '0';
        // Penalty fields
        const penaltyAmountRaw = button.getAttribute('data-penalty-amount') || '0';
        const penaltyStatusRaw = button.getAttribute('data-penalty-status') || '';
        document.getElementById('detailPenaltyAmount').textContent = 'Rp ' + penaltyAmountRaw;
        document.getElementById('detailPenaltyStatus').textContent = 'Status: ' + (penaltyStatusRaw ? penaltyStatusRaw : '-');
        // Setup mark-as-paid form
        const markForm = document.getElementById('markPenaltyForm');
        const markBtn = document.getElementById('markPenaltyBtn');
        const markRequestId = document.getElementById('markPenaltyRequestId');
        markRequestId.value = button.getAttribute('data-request-id') || '';
        if (penaltyStatusRaw && penaltyStatusRaw.toLowerCase() !== 'paid' && parseFloat(penaltyAmountRaw.replace(/\./g, '')) > 0) {
            markBtn.style.display = '';
        } else {
            markBtn.style.display = 'none';
        }
        
        // Update status badge
        const status = button.getAttribute('data-status');
        const statusBadge = document.getElementById('detailStatusBadge');
        statusBadge.className = 'inline-flex items-center gap-1.5 px-4 py-2 rounded-full text-sm font-bold border-2';
        
        if (status === 'approved') {
            const overdueDays = parseInt(button.getAttribute('data-overdue-days')) || 0;
            if (overdueDays > 0) {
                statusBadge.className += ' bg-rose-100 text-rose-700 border-rose-200';
                statusBadge.innerHTML = '<i data-lucide="alert-triangle" class="w-3 h-3"></i> Terlambat';
            } else {
                statusBadge.className += ' bg-blue-100 text-blue-700 border-blue-200';
                statusBadge.innerHTML = '<i data-lucide="book-open" class="w-3 h-3"></i> Dipinjam';
            }
        } else if (status === 'returned') {
            statusBadge.className += ' bg-emerald-100 text-emerald-700 border-emerald-200';
            statusBadge.innerHTML = '<i data-lucide="circle-check" class="w-3 h-3"></i> Dikembalikan';
        }
        
        // Reinitialize Lucide icons after dynamic content update
        lucide.createIcons();
        
        // Show modal
        console.log('Opening modal...');
        detailModal.classList.remove('hidden');
        document.body.classList.add('overflow-hidden');
    });
    
    document.querySelectorAll('[data-modal-dismiss-detail]').forEach(element => {
        element.addEventListener('click', function() {
            detailModal.classList.add('hidden');
            document.body.classList.remove('overflow-hidden');
        });
    });

    // AJAX handler for marking penalty as paid
    const markPenaltyForm = document.getElementById('markPenaltyForm');
    if (markPenaltyForm) {
        // Remove inline onclick on the submit button to avoid double-confirm behavior
        const markBtn = document.getElementById('markPenaltyBtn');
        if (markBtn) markBtn.onclick = null;

        markPenaltyForm.addEventListener('submit', function(e) {
            e.preventDefault();
            if (!confirm('Tandai denda sebagai lunas?')) return;

            const submitBtn = document.getElementById('markPenaltyBtn');
            submitBtn.disabled = true;
            const formData = new FormData(markPenaltyForm);
            // Use AJAX action
            formData.set('action', 'mark_penalty_paid_ajax');

            fetch(window.location.href, {
                method: 'POST',
                body: formData,
                credentials: 'same-origin'
            })
            .then(resp => resp.json())
            .then(data => {
                if (data && data.success) {
                    showToast('success', data.message || 'Denda telah ditandai lunas.');
                    // Update modal UI
                    document.getElementById('detailPenaltyStatus').textContent = 'Status: paid';
                    submitBtn.style.display = 'none';

                    // Update the corresponding detail button's data attributes in the table
                    const reqId = document.getElementById('markPenaltyRequestId').value;
                    const detailBtn = document.querySelector('.detail-btn[data-request-id="' + reqId + '"]');
                    if (detailBtn) {
                        detailBtn.setAttribute('data-penalty-status', 'paid');
                        detailBtn.setAttribute('data-penalty-amount', '0');

                        // Also update the table row status cell to show a 'Lunas' badge
                        const tr = detailBtn.closest('tr');
                        if (tr) {
                            const tds = tr.querySelectorAll('td');
                            if (tds && tds.length > 4) {
                                const statusCell = tds[4];
                                const badge = document.createElement('span');
                                badge.className = 'inline-flex items-center gap-1 px-3 py-1.5 rounded-full text-xs font-bold bg-emerald-100 text-emerald-700 border-2 border-emerald-200 ml-2';
                                badge.innerHTML = '<i data-lucide="circle-check" class="w-3 h-3"></i> Lunas';
                                statusCell.appendChild(badge);
                                lucide.createIcons();
                            }
                        }
                    }
                } else {
                    showToast('error', data.message || 'Gagal menandai denda.');
                    submitBtn.disabled = false;
                }
            })
            .catch(err => {
                console.error(err);
                showToast('error', 'Terjadi kesalahan saat menandai denda.');
                submitBtn.disabled = false;
            });
        });
    }
});

// Simple toast helper
function showToast(type, message) {
    let container = document.getElementById('toastContainer');
    if (!container) {
        container = document.createElement('div');
        container.id = 'toastContainer';
        container.style.position = 'fixed';
        container.style.top = '1rem';
        container.style.right = '1rem';
        container.style.zIndex = '9999';
        container.style.display = 'flex';
        container.style.flexDirection = 'column';
        container.style.gap = '0.5rem';
        document.body.appendChild(container);
    }

    const toast = document.createElement('div');
    toast.style.minWidth = '220px';
    toast.style.padding = '0.75rem 1rem';
    toast.style.borderRadius = '0.5rem';
    toast.style.boxShadow = '0 6px 18px rgba(0,0,0,0.08)';
    toast.style.pointerEvents = 'auto';
    toast.style.color = type === 'success' ? '#065f46' : '#b91c1c';
    toast.style.background = type === 'success' ? '#ecfdf5' : '#fee2e2';
    toast.textContent = message;

    container.appendChild(toast);
    setTimeout(() => {
        toast.style.transition = 'opacity 300ms, transform 300ms';
        toast.style.opacity = '0';
        toast.style.transform = 'translateY(-8px)';
        setTimeout(() => toast.remove(), 350);
    }, 3000);
}
</script>

<!-- Toast container (for JS toasts) -->
<div id="toastContainer" style="position:fixed;top:1rem;right:1rem;z-index:9999;pointer-events:none;display:flex;flex-direction:column;gap:0.5rem;"></div>

<?php
render_footer(false, [], $flash, [], []);
?>
