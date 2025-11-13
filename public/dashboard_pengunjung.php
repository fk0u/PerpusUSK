<?php
/**
 * Dashboard Pengunjung - Halaman Utama Anggota Perpustakaan
 * Aplikasi Web Perpustakaan Sederhana
 * (c) Al-Ghani Desta Setyawan - 13 November 2025
 * 
 * Fitur:
 * - Tampilan grid/table untuk daftar buku
 * - Modal detail buku dengan informasi lengkap
 * - Peminjaman buku langsung dari dashboard (AJAX request)
 * - Statistik peminjaman aktif
 * - Pengumuman dari petugas
 */

declare(strict_types=1);

require_once __DIR__ . '/../includes/init.php';
require_once __DIR__ . '/../includes/layout.php';
require_once __DIR__ . '/../includes/frontend/components.php';
require_once __DIR__ . '/../includes/loan_service.php';
require_once __DIR__ . '/../includes/announcement_service.php';

// Pastikan user sudah login dan bukan petugas
require_login();
$user = current_user();
if ($user['role'] === 'petugas') {
    redirect('dashboard_petugas.php');
}

// Sync overdue loans and compute fines so the dashboard shows up-to-date data
try {
    $syncResult = sync_overdue_and_fines($pdo);
    // If needed we can surface a lightweight notice to the user
    if (!empty($syncResult['created']) || !empty($syncResult['updated'])) {
        // small notification stored to flash (optional)
        set_flash('info', 'Status peminjaman diperbarui. Denda otomatis dihitung.');
    }
} catch (Exception $e) {
    // Do not break the UI on sync failures; just log
    error_log('sync_overdue_and_fines failed on dashboard: ' . $e->getMessage());
}

// Handler untuk permintaan peminjaman buku (AJAX)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'borrow_book') {
    // Validasi CSRF token untuk keamanan
    if (!validate_csrf_token($_POST['csrf_token'] ?? '')) {
        echo json_encode(['success' => false, 'message' => 'Token keamanan tidak valid.']);
        exit;
    }
    
    $bookId = (int)($_POST['book_id'] ?? 0);
    $loanDays = (int)($_POST['loan_days'] ?? 7);
    
    // Validasi ID buku
    if ($bookId <= 0) {
        echo json_encode(['success' => false, 'message' => 'ID buku tidak valid.']);
        exit;
    }
    
    // Validasi durasi pinjam (1-7 hari)
    if ($loanDays < 1 || $loanDays > 7) {
        echo json_encode(['success' => false, 'message' => 'Durasi pinjam harus antara 1-7 hari.']);
        exit;
    }
    
    // Cek ketersediaan buku - Ambil salinan buku yang tersedia
    $stmt = $pdo->prepare("
        SELECT bc.id, bc.copy_code 
        FROM book_copies bc 
        WHERE bc.book_id = ? AND bc.status = 'available' 
        LIMIT 1
    ");
    $stmt->execute([$bookId]);
    $availableCopy = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$availableCopy) {
        echo json_encode(['success' => false, 'message' => 'Buku tidak tersedia untuk dipinjam.']);
        exit;
    }
    
    // Cek apakah user sudah meminjam buku ini
    $stmt = $pdo->prepare("
        SELECT id FROM borrow_requests 
        WHERE user_id = ? AND book_id = ? AND status = 'approved' AND returned_at IS NULL
    ");
    $stmt->execute([$user['id'], $bookId]);
    if ($stmt->fetch()) {
        echo json_encode(['success' => false, 'message' => 'Anda sudah meminjam buku ini.']);
        exit;
    }
    
    // Delegate to centralized loan creation
    $res = create_approved_loan($pdo, (int)$user['id'], $bookId, $loanDays, (int)$user['id']);
    if (!empty($res['success'])) {
        $due = isset($res['due_date']) ? (new DateTimeImmutable($res['due_date']))->format('d/m/Y') : 'N/A';
        echo json_encode(['success' => true, 'message' => 'Buku berhasil dipinjam untuk ' . $loanDays . ' hari! Harap dikembalikan sebelum tanggal ' . $due . '.']);
    } else {
        echo json_encode(['success' => false, 'message' => $res['error'] ?? 'Terjadi kesalahan saat meminjam buku. Silakan coba lagi.']);
    }
    exit;
}

// Ambil data peminjaman dan pengumuman
$loanData = handle_user_loan_request($pdo, (int)$user['id']);
$announcements = get_announcements_for_role($pdo, $user['role']);
$flash = get_flash();
$csrfToken = sanitize(ensure_csrf_token());

// Fetch penalties for current user (unpaid/paid)
$penaltiesStmt = $pdo->prepare('SELECT p.*, br.book_id, br.due_date FROM penalties p LEFT JOIN borrow_requests br ON br.id = p.borrow_request_id WHERE p.user_id = ? ORDER BY p.updated_at DESC');
$penaltiesStmt->execute([(int)$user['id']]);
$penalties = $penaltiesStmt->fetchAll(PDO::FETCH_ASSOC);

$totalUnpaidPenalties = 0.0;
foreach ($penalties as $p) {
    if (($p['status'] ?? 'unpaid') === 'unpaid') {
        $totalUnpaidPenalties += (float)$p['amount'];
    }
}

$books = $loanData['books'] ?? [];
$history = $loanData['history'] ?? [];
$reservations = $loanData['reservations'] ?? [];
$activeLoans = $loanData['active_loans'] ?? [];
$activeReservations = array_filter($reservations, static fn (array $reservation): bool => in_array($reservation['status'], ['pending', 'ready'], true));

$notifications = [];
foreach ($loanData['messages'] ?? [] as $messageText) {
    if ($messageText !== '') {
        $notifications[] = ['type' => 'success', 'text' => $messageText];
    }
}
if (!empty($loanData['message'])) {
    $notifications[] = ['type' => 'success', 'text' => $loanData['message']];
}
if (!empty($loanData['limit_reached'])) {
    $notifications[] = ['type' => 'warning', 'text' => 'Batas peminjaman aktif tercapai. Kembalikan buku aktif sebelum mengajukan pinjaman baru.'];
}

$errors = array_values($loanData['errors'] ?? []);

$categoryOptions = [];
$rackOptions = [];
foreach ($books as $book) {
    if (!empty($book['category_name'])) {
        $categoryOptions[$book['category_name']] = $book['category_name'];
    }
    $rackLabel = trim((string)($book['rack_name'] ?? '') . (!empty($book['rack_code']) ? ' (' . $book['rack_code'] . ')' : ''));
    if ($rackLabel !== '') {
        $rackOptions[$rackLabel] = $rackLabel;
    }
}
ksort($categoryOptions);
ksort($rackOptions);

render_header('Dashboard Pengunjung', true);

$navConfig = build_user_nav_config('dashboard', $user, [
    'brand' => 'Dashboard Pengunjung',
    'brand_url' => 'dashboard_pengunjung.php',
    'user_caption' => 'Anggota Perpustakaan',
    'menu_id' => 'visitor-navigation',
]);

render_app_shell_open($navConfig, [
    'title' => 'Beranda Pengunjung',
    'subtitle' => 'Temukan buku favorit, ajukan peminjaman, dan pantau status koleksi Anda.',
    'meta' => [
        ['icon' => 'book-open', 'text' => 'Koleksi: ' . count($books) . ' judul'],
        ['icon' => 'bookmark', 'text' => 'Pinjaman aktif: ' . count($activeLoans)],
    ],
]);
?>

<!-- Modern Gradient Background -->
<div class="absolute inset-0 bg-gradient-to-br from-blue-50 via-cyan-50 to-teal-50 -z-10"></div>

<div class="mx-auto max-w-7xl space-y-8 px-4 sm:px-6 lg:px-8 py-8">
    
    <!-- Stats Grid with Modern Cards -->
    <section class="grid gap-5 sm:grid-cols-2 xl:grid-cols-4">
        <!-- Peminjaman Aktif -->
        <div class="relative overflow-hidden rounded-2xl bg-white p-6 shadow-lg shadow-blue-100/50 border border-blue-100/50 transition-all hover:shadow-xl hover:-translate-y-1">
            <div class="absolute top-0 right-0 w-32 h-32 bg-gradient-to-br from-blue-400/10 to-blue-600/10 rounded-full -mr-16 -mt-16"></div>
            <div class="relative">
                <div class="flex items-center justify-between mb-3">
                    <div class="flex items-center justify-center w-12 h-12 rounded-xl bg-gradient-to-br from-blue-500 to-blue-600 shadow-lg shadow-blue-500/30">
                        <i class="fa-solid fa-book-open text-white text-lg"></i>
                    </div>
                </div>
                <div class="space-y-1">
                    <p class="text-sm font-medium text-slate-500 uppercase tracking-wider">Peminjaman Aktif</p>
                    <p class="text-3xl font-bold text-slate-800"><?php echo count($activeLoans); ?></p>
                </div>
            </div>
        </div>

        <!-- Reservasi Aktif -->
        <div class="relative overflow-hidden rounded-2xl bg-white p-6 shadow-lg shadow-cyan-100/50 border border-cyan-100/50 transition-all hover:shadow-xl hover:-translate-y-1">
            <div class="absolute top-0 right-0 w-32 h-32 bg-gradient-to-br from-cyan-400/10 to-cyan-600/10 rounded-full -mr-16 -mt-16"></div>
            <div class="relative">
                <div class="flex items-center justify-between mb-3">
                    <div class="flex items-center justify-center w-12 h-12 rounded-xl bg-gradient-to-br from-cyan-500 to-cyan-600 shadow-lg shadow-cyan-500/30">
                        <i class="fa-solid fa-bookmark text-white text-lg"></i>
                    </div>
                </div>
                <div class="space-y-1">
                    <p class="text-sm font-medium text-slate-500 uppercase tracking-wider">Reservasi Aktif</p>
                    <p class="text-3xl font-bold text-slate-800"><?php echo count($activeReservations); ?></p>
                </div>
            </div>

            <!-- Denda Terutang -->
            <div class="relative overflow-hidden rounded-2xl bg-white p-6 shadow-lg shadow-rose-100/50 border border-rose-100/50 transition-all hover:shadow-xl hover:-translate-y-1">
                <div class="absolute top-0 right-0 w-32 h-32 bg-gradient-to-br from-rose-400/10 to-rose-600/10 rounded-full -mr-16 -mt-16"></div>
                <div class="relative">
                    <div class="flex items-center justify-between mb-3">
                        <div class="flex items-center justify-center w-12 h-12 rounded-xl bg-gradient-to-br from-rose-500 to-rose-600 shadow-lg shadow-rose-500/30">
                            <i class="fa-solid fa-money-bill-wave text-white text-lg"></i>
                        </div>
                    </div>
                    <div class="space-y-1">
                        <p class="text-sm font-medium text-slate-500 uppercase tracking-wider">Denda Terutang</p>
                        <p class="text-3xl font-bold text-slate-800">Rp <?php echo number_format($totalUnpaidPenalties, 0, ',', '.'); ?></p>
                    </div>
                </div>
            </div>
        </div>

        <!-- Total Denda -->
        <div class="relative overflow-hidden rounded-2xl bg-gradient-to-br from-rose-500 to-pink-600 p-6 shadow-lg shadow-rose-500/30 border border-rose-400/50 transition-all hover:shadow-xl hover:-translate-y-1">
            <div class="absolute top-0 right-0 w-32 h-32 bg-white/10 rounded-full -mr-16 -mt-16"></div>
            <div class="relative">
                <div class="flex items-center justify-between mb-3">
                    <div class="flex items-center justify-center w-12 h-12 rounded-xl bg-white/20 backdrop-blur-sm shadow-lg">
                        <i class="fa-solid fa-wallet text-white text-lg"></i>
                    </div>
                </div>
                <div class="space-y-1">
                    <p class="text-sm font-medium text-rose-100 uppercase tracking-wider">Total Denda</p>
                    <p class="text-3xl font-bold text-white">Rp <?php echo number_format((float)($loanData['outstanding_fine'] ?? 0), 0, ',', '.'); ?></p>
                </div>
            </div>
        </div>
    </section>

    <!-- Penalties Table -->
    <?php if (!empty($penalties)): ?>
        <section class="rounded-2xl bg-white p-6 shadow-xl shadow-rose-100 border-2 border-rose-100">
            <h3 class="text-lg font-bold text-slate-800 mb-4">Denda Anda</h3>
            <div class="overflow-x-auto">
                <table class="min-w-full text-sm text-left">
                    <thead>
                        <tr>
                            <th class="px-4 py-2">Tanggal</th>
                            <th class="px-4 py-2">Judul Buku (ID)</th>
                            <th class="px-4 py-2">Hari Terlambat</th>
                            <th class="px-4 py-2">Jumlah</th>
                            <th class="px-4 py-2">Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($penalties as $p): ?>
                            <tr class="border-t border-slate-100">
                                <td class="px-4 py-3"><?php echo sanitize($p['updated_at'] ?? $p['created_at']); ?></td>
                                <td class="px-4 py-3">#<?php echo (int)($p['book_id'] ?? 0); ?></td>
                                <td class="px-4 py-3"><?php echo (int)$p['days_overdue']; ?> hari</td>
                                <td class="px-4 py-3">Rp <?php echo number_format((float)$p['amount'], 0, ',', '.'); ?></td>
                                <td class="px-4 py-3"><?php echo sanitize(ucfirst($p['status'] ?? 'unpaid')); ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </section>
    <?php endif; ?>

    <!-- Kuota Peminjaman Section with Modern Design -->
    <section class="relative overflow-hidden rounded-2xl bg-gradient-to-br from-indigo-500 via-purple-500 to-pink-500 p-8 shadow-xl shadow-purple-500/30">
        <div class="absolute inset-0 bg-[url('data:image/svg+xml;base64,PHN2ZyB3aWR0aD0iNjAiIGhlaWdodD0iNjAiIHhtbG5zPSJodHRwOi8vd3d3LnczLm9yZy8yMDAwL3N2ZyI+PGRlZnM+PHBhdHRlcm4gaWQ9ImdyaWQiIHdpZHRoPSI2MCIgaGVpZ2h0PSI2MCIgcGF0dGVyblVuaXRzPSJ1c2VyU3BhY2VPblVzZSI+PHBhdGggZD0iTSAxMCAwIEwgMCAwIDAgMTAiIGZpbGw9Im5vbmUiIHN0cm9rZT0id2hpdGUiIHN0cm9rZS1vcGFjaXR5PSIwLjA1IiBzdHJva2Utd2lkdGg9IjEiLz48L3BhdHRlcm4+PC9kZWZzPjxyZWN0IHdpZHRoPSIxMDAlIiBoZWlnaHQ9IjEwMCUiIGZpbGw9InVybCgjZ3JpZCkiLz48L3N2Zz4=')] opacity-30"></div>
        <div class="relative flex flex-col md:flex-row md:items-center md:justify-between gap-6">
            <div class="flex-1">
                <div class="flex items-center gap-3 mb-3">
                    <div class="flex items-center justify-center w-14 h-14 rounded-2xl bg-white/20 backdrop-blur-sm">
                        <i class="fa-solid fa-chart-simple text-white text-2xl"></i>
                    </div>
                    <div>
                        <h2 class="text-xl font-bold text-white">Kuota Peminjaman</h2>
                        <p class="text-sm text-white/90 font-medium">Monitoring penggunaan kuota Anda</p>
                    </div>
                </div>
                <p class="text-white/95 font-medium mb-2">Sisa kuota pinjam: <span class="font-bold text-2xl"><?php echo max(0, (int)$loanData['remaining_quota']); ?></span> dari <?php echo (int)$loanData['max_loans']; ?> buku</p>
                <?php if (!empty($loanData['limit_reached'])): ?>
                    <div class="flex items-center gap-2 mt-3 p-3 rounded-xl bg-white/20 backdrop-blur-sm border border-white/30">
                        <i class="fa-solid fa-circle-exclamation text-amber-200"></i>
                        <p class="text-sm text-white font-medium">Kuota penuh. Kembalikan buku aktif terlebih dahulu.</p>
                    </div>
                <?php endif; ?>
            </div>
            <div class="w-full md:w-1/2 space-y-4">
                <?php
                $maxLoans = max(1, (int)$loanData['max_loans']);
                $progress = min(100, (int)round(($loanData['active_loan_count'] / $maxLoans) * 100));
                ?>
                <div class="relative h-4 w-full rounded-full bg-white/20 backdrop-blur-sm overflow-hidden border border-white/30">
                    <div class="h-full bg-gradient-to-r from-white/90 to-white/70 transition-all duration-500 shadow-lg" style="width: <?php echo $progress; ?>%;"></div>
                </div>
                <div class="flex justify-between">
                    <div class="text-center">
                        <p class="text-3xl font-bold text-white"><?php echo (int)$loanData['active_loan_count']; ?></p>
                        <p class="text-xs text-white/80 font-medium uppercase tracking-wider">Dipinjam</p>
                    </div>
                    <div class="text-center">
                        <p class="text-3xl font-bold text-white"><?php echo $progress; ?>%</p>
                        <p class="text-xs text-white/80 font-medium uppercase tracking-wider">Terpakai</p>
                    </div>
                    <div class="text-center">
                        <p class="text-3xl font-bold text-white"><?php echo max(0, (int)$loanData['remaining_quota']); ?></p>
                        <p class="text-xs text-white/80 font-medium uppercase tracking-wider">Tersisa</p>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Daftar Buku Section with Modern Card -->
    <section class="rounded-2xl bg-white p-6 shadow-lg shadow-slate-200/50 border border-slate-100">
        <div class="space-y-6">
            <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4 pb-4 border-b border-slate-200">
                <div>
                    <h2 class="text-2xl font-bold text-slate-800 mb-1">Daftar Buku</h2>
                    <p class="text-sm text-slate-500">Temukan koleksi dan ajukan peminjaman sesuai kuota</p>
                </div>
                <div class="flex flex-wrap items-center gap-3">
                    <!-- View Toggle -->
                    <div class="flex items-center gap-1 p-1 rounded-lg bg-slate-100 border border-slate-200">
                        <button id="viewGrid" class="view-toggle px-3 py-2 rounded-md text-sm font-medium transition-all duration-150">
                            <i class="fa-solid fa-grid-2 mr-1.5"></i>
                            Grid
                        </button>
                        <button id="viewTable" class="view-toggle px-3 py-2 rounded-md text-sm font-medium transition-all duration-150 bg-white text-blue-600 shadow-sm">
                            <i class="fa-solid fa-table-list mr-1.5"></i>
                            Table
                        </button>
                    </div>
                    
                    <div class="relative">
                        <i class="fa-solid fa-filter absolute left-3 top-1/2 -translate-y-1/2 text-slate-400 text-sm"></i>
                        <select id="filterCategory" class="pl-9 pr-4 py-2.5 rounded-xl border-2 border-slate-200 bg-slate-50 text-sm font-medium text-slate-700 focus:border-blue-500 focus:bg-white focus:outline-none transition-all">
                            <option value="">Semua Kategori</option>
                            <?php foreach ($categoryOptions as $category): ?>
                                <option value="<?php echo sanitize($category); ?>"><?php echo sanitize($category); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="relative">
                        <i class="fa-solid fa-layer-group absolute left-3 top-1/2 -translate-y-1/2 text-slate-400 text-sm"></i>
                        <select id="filterRack" class="pl-9 pr-4 py-2.5 rounded-xl border-2 border-slate-200 bg-slate-50 text-sm font-medium text-slate-700 focus:border-blue-500 focus:bg-white focus:outline-none transition-all">
                            <option value="">Semua Rak</option>
                            <?php foreach ($rackOptions as $rack): ?>
                                <option value="<?php echo sanitize($rack); ?>"><?php echo sanitize($rack); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
            </div>
        <?php if (count($books) === 0): ?>
            <div class="text-center py-12">
                <div class="inline-flex items-center justify-center w-20 h-20 rounded-full bg-slate-100 mb-4">
                    <i class="fa-solid fa-book text-slate-400 text-3xl"></i>
                </div>
                <p class="text-lg font-medium text-slate-600">Tidak ada buku yang tersedia saat ini</p>
                <p class="text-sm text-slate-400 mt-1">Silakan cek kembali nanti</p>
            </div>
        <?php else: ?>
        
        <!-- Grid View -->
        <div id="gridView" class="hidden grid gap-6 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4">
            <?php foreach ($books as $book): ?>
                <?php
                    $totalCopies = (int)($book['total_copies'] ?? $book['stock'] ?? 0);
                    $availableCopies = (int)($book['available_copies'] ?? 0);
                    $borrowedCopies = (int)($book['borrowed_copies'] ?? max(0, $totalCopies - $availableCopies));
                    $outOfStock = $availableCopies < 1;
                    $notAvailable = (int)($book['is_available'] ?? 1) !== 1;
                    $rackLabel = trim((string)($book['rack_name'] ?? '-') . (!empty($book['rack_code']) ? ' (' . $book['rack_code'] . ')' : ''));
                    $description = $book['description'] ?? 'Belum ada deskripsi.';
                    $coverPath = $book['cover_path'] ?? '';
                ?>
                <article class="book-card group relative overflow-hidden rounded-2xl bg-white border-2 border-slate-200 shadow-lg hover:shadow-2xl transition-all duration-300 hover:-translate-y-2" 
                    data-category="<?php echo sanitize($book['category_name'] ?? ''); ?>" 
                    data-rack="<?php echo sanitize($rackLabel); ?>">
                    
                    <!-- Cover Image -->
                    <div class="relative h-64 bg-gradient-to-br from-slate-100 to-slate-200 overflow-hidden">
                        <?php if ($coverPath): ?>
                            <img src="<?php echo sanitize($coverPath); ?>" alt="<?php echo sanitize($book['title']); ?>" class="w-full h-full object-cover">
                        <?php else: ?>
                            <div class="flex items-center justify-center h-full">
                                <i class="fa-solid fa-book text-6xl text-slate-300"></i>
                            </div>
                        <?php endif; ?>
                        
                        <!-- Status Badge -->
                        <div class="absolute top-3 right-3">
                            <?php if ($notAvailable || $outOfStock): ?>
                                <span class="inline-flex items-center gap-1 px-3 py-1.5 text-xs font-bold bg-rose-500 text-white rounded-full shadow-lg">
                                    <i class="fa-solid fa-circle-xmark"></i>
                                    Tidak Tersedia
                                </span>
                            <?php else: ?>
                                <span class="inline-flex items-center gap-1 px-3 py-1.5 text-xs font-bold bg-emerald-500 text-white rounded-full shadow-lg">
                                    <i class="fa-solid fa-circle-check"></i>
                                    Tersedia
                                </span>
                            <?php endif; ?>
                        </div>
                        
                        <!-- Stock Info -->
                        <div class="absolute bottom-3 left-3 right-3 flex gap-2">
                            <div class="flex-1 px-3 py-2 rounded-lg bg-white/90 backdrop-blur-sm text-center">
                                <p class="text-xs text-slate-500 font-medium">Tersedia</p>
                                <p class="text-lg font-bold text-emerald-600"><?php echo $availableCopies; ?></p>
                            </div>
                            <div class="flex-1 px-3 py-2 rounded-lg bg-white/90 backdrop-blur-sm text-center">
                                <p class="text-xs text-slate-500 font-medium">Total</p>
                                <p class="text-lg font-bold text-slate-700"><?php echo $totalCopies; ?></p>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Book Info -->
                    <div class="p-5 space-y-3">
                        <!-- Category -->
                        <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-bold bg-blue-100 text-blue-700 border border-blue-200">
                            <i class="fa-solid fa-tag mr-1.5"></i>
                            <?php echo sanitize($book['category_name'] ?? 'Umum'); ?>
                        </span>
                        
                        <!-- Title -->
                        <h3 class="text-lg font-bold text-slate-800 line-clamp-2 min-h-[3.5rem]">
                            <?php echo sanitize($book['title']); ?>
                        </h3>
                        
                        <!-- Author -->
                        <p class="flex items-center gap-2 text-sm text-slate-600">
                            <i class="fa-solid fa-user text-slate-400"></i>
                            <span class="font-medium"><?php echo sanitize($book['author']); ?></span>
                        </p>
                        
                        <!-- ISBN & Rack -->
                        <div class="flex items-center justify-between text-xs text-slate-500">
                            <span class="flex items-center gap-1">
                                <i class="fa-solid fa-barcode"></i>
                                <?php echo sanitize($book['isbn'] ?? '-'); ?>
                            </span>
                            <span class="flex items-center gap-1">
                                <i class="fa-solid fa-layer-group"></i>
                                <?php echo sanitize($rackLabel); ?>
                            </span>
                        </div>
                        
                        <!-- Actions -->
                        <div class="pt-3 border-t border-slate-200 flex gap-2">
                            <button type="button"
                                class="detail-btn flex-1 inline-flex items-center justify-center gap-2 px-4 py-2.5 text-sm font-bold text-blue-600 bg-blue-50 hover:bg-blue-100 rounded-xl border border-blue-200 transition-all"
                                data-book-id="<?php echo $book['id']; ?>"
                                data-title="<?php echo sanitize($book['title']); ?>"
                                data-author="<?php echo sanitize($book['author']); ?>"
                                data-isbn="<?php echo sanitize($book['isbn'] ?? '-'); ?>"
                                data-category="<?php echo sanitize($book['category_name'] ?? '-'); ?>"
                                data-rack="<?php echo sanitize($rackLabel); ?>"
                                data-description="<?php echo sanitize($description); ?>"
                                data-cover="<?php echo sanitize($coverPath); ?>"
                                data-total="<?php echo $totalCopies; ?>"
                                data-available="<?php echo $availableCopies; ?>"
                                data-borrowed="<?php echo $borrowedCopies; ?>">
                                <i class="fa-solid fa-circle-info"></i>
                                Detail
                            </button>
                            
                            <?php if ($notAvailable): ?>
                                <button disabled class="flex-1 inline-flex items-center justify-center gap-2 px-4 py-2.5 text-sm font-bold text-slate-400 bg-slate-100 rounded-xl cursor-not-allowed">
                                    <i class="fa-solid fa-ban"></i>
                                    Tidak Tersedia
                                </button>
                            <?php elseif ($outOfStock): ?>
                                <form method="post" class="flex-1 confirm-form" data-confirm-title="Konfirmasi Reservasi" data-confirm-message="Apakah Anda yakin ingin reservasi buku '<?php echo htmlspecialchars($book['title']); ?>'? Anda akan diberitahu ketika buku tersedia." data-confirm-type="reservation">
                                    <input type="hidden" name="csrf_token" value="<?php echo $csrfToken; ?>">
                                    <input type="hidden" name="reservation_request" value="create">
                                    <input type="hidden" name="book_id" value="<?php echo (int)$book['id']; ?>">
                                    <button type="submit" class="w-full inline-flex items-center justify-center gap-2 px-4 py-2.5 text-sm font-bold text-amber-700 bg-amber-50 hover:bg-amber-100 rounded-xl border border-amber-200 transition-all">
                                        <i class="fa-solid fa-bookmark"></i>
                                        Reservasi
                                    </button>
                                </form>
                            <?php elseif (!empty($loanData['limit_reached'])): ?>
                                <button disabled class="flex-1 inline-flex items-center justify-center gap-2 px-4 py-2.5 text-sm font-bold text-amber-600 bg-amber-50 rounded-xl cursor-not-allowed">
                                    <i class="fa-solid fa-exclamation-triangle"></i>
                                    Kuota Penuh
                                </button>
                            <?php else: ?>
                                <form method="post" class="flex-1 confirm-form" data-confirm-title="Konfirmasi Peminjaman" data-confirm-message="Apakah Anda yakin ingin meminjam buku '<?php echo htmlspecialchars($book['title']); ?>'?" data-confirm-type="borrow">
                                    <input type="hidden" name="csrf_token" value="<?php echo $csrfToken; ?>">
                                    <input type="hidden" name="loan_request" value="1">
                                    <input type="hidden" name="book_id" value="<?php echo (int)$book['id']; ?>">
                                    <button type="submit" class="w-full inline-flex items-center justify-center gap-2 px-4 py-2.5 text-sm font-bold text-white bg-gradient-to-r from-emerald-500 to-green-600 hover:from-emerald-600 hover:to-green-700 rounded-xl shadow-lg shadow-emerald-500/30 transition-all">
                                        <i class="fa-solid fa-plus-circle"></i>
                                        Pinjam
                                    </button>
                                </form>
                            <?php endif; ?>
                        </div>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
        
        <!-- Table View -->
        <div id="tableView" class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
            <div class="overflow-x-auto">
            <table id="booksTable" class="w-full">
                <thead>
                    <tr class="bg-gradient-to-r from-slate-50 to-slate-100 border-b-2 border-slate-200">
                        <th class="px-6 py-4 text-left text-xs font-bold text-slate-600 uppercase tracking-wider">Judul</th>
                        <th class="px-6 py-4 text-left text-xs font-bold text-slate-600 uppercase tracking-wider">Penulis</th>
                        <th class="px-6 py-4 text-left text-xs font-bold text-slate-600 uppercase tracking-wider">ISBN</th>
                        <th class="px-6 py-4 text-left text-xs font-bold text-slate-600 uppercase tracking-wider">Kategori</th>
                        <th class="px-6 py-4 text-left text-xs font-bold text-slate-600 uppercase tracking-wider">Rak</th>
                        <th class="px-6 py-4 text-center text-xs font-bold text-slate-600 uppercase tracking-wider">Total</th>
                        <th class="px-6 py-4 text-center text-xs font-bold text-slate-600 uppercase tracking-wider">Tersedia</th>
                        <th class="px-6 py-4 text-center text-xs font-bold text-slate-600 uppercase tracking-wider">Status</th>
                        <th class="px-6 py-4 text-right text-xs font-bold text-slate-600 uppercase tracking-wider">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                <?php foreach ($books as $book): ?>
                    <?php
                        $totalCopies = (int)($book['total_copies'] ?? $book['stock'] ?? 0);
                        $availableCopies = (int)($book['available_copies'] ?? 0);
                        $borrowedCopies = (int)($book['borrowed_copies'] ?? max(0, $totalCopies - $availableCopies));
                        $outOfStock = $availableCopies < 1;
                        $notAvailable = (int)($book['is_available'] ?? 1) !== 1;
                        $rackLabel = trim((string)($book['rack_name'] ?? '-') . (!empty($book['rack_code']) ? ' (' . $book['rack_code'] . ')' : ''));
                        $description = $book['description'] ?? 'Belum ada deskripsi.';
                    ?>
                    <tr class="hover:bg-slate-50/50 transition-colors duration-150" data-category="<?php echo sanitize($book['category_name'] ?? ''); ?>" data-rack="<?php echo sanitize($rackLabel); ?>">
                        <td class="px-6 py-4">
                            <div class="font-semibold text-slate-800"><?php echo sanitize($book['title']); ?></div>
                        </td>
                        <td class="px-6 py-4">
                            <div class="text-slate-600 font-medium"><?php echo sanitize($book['author']); ?></div>
                        </td>
                        <td class="px-6 py-4">
                            <div class="text-sm text-slate-500 font-mono"><?php echo sanitize($book['isbn'] ?? '-'); ?></div>
                        </td>
                        <td class="px-6 py-4">
                            <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-medium bg-blue-50 text-blue-700 border border-blue-100">
                                <?php echo sanitize($book['category_name'] ?? '-'); ?>
                            </span>
                        </td>
                        <td class="px-6 py-4">
                            <div class="text-sm text-slate-600 font-medium"><?php echo sanitize($rackLabel); ?></div>
                        </td>
                        <td class="px-6 py-4 text-center">
                            <span class="inline-flex items-center justify-center w-10 h-10 rounded-lg bg-slate-100 text-slate-700 font-bold text-sm">
                                <?php echo $totalCopies; ?>
                            </span>
                        </td>
                        <td class="px-6 py-4 text-center">
                            <span class="inline-flex items-center justify-center w-10 h-10 rounded-lg bg-emerald-100 text-emerald-700 font-bold text-sm">
                                <?php echo $availableCopies; ?>
                            </span>
                        </td>
                        <td class="px-6 py-4 text-center">
                            <?php if ($notAvailable || $outOfStock): ?>
                                <span class="inline-flex items-center gap-1.5 px-3 py-1.5 text-xs font-bold bg-gradient-to-r from-amber-100 to-orange-100 text-amber-700 rounded-full border border-amber-200">
                                    <i class="fa-solid fa-circle-xmark"></i>
                                    Tidak tersedia
                                </span>
                            <?php else: ?>
                                <span class="inline-flex items-center gap-1.5 px-3 py-1.5 text-xs font-bold bg-gradient-to-r from-emerald-100 to-green-100 text-emerald-700 rounded-full border border-emerald-200">
                                    <i class="fa-solid fa-circle-check"></i>
                                    Tersedia
                                </span>
                            <?php endif; ?>
                        </td>
                        <td class="px-6 py-4">
                            <div class="flex items-center justify-end gap-2">
                            <button type="button"
                                class="detail-btn inline-flex items-center gap-1.5 px-4 py-2 text-xs font-bold text-blue-600 bg-blue-50 hover:bg-blue-100 rounded-lg border border-blue-200 transition-all duration-150"
                                data-book-id="<?php echo $book['id']; ?>"
                                data-title="<?php echo sanitize($book['title']); ?>"
                                data-author="<?php echo sanitize($book['author']); ?>"
                                data-isbn="<?php echo sanitize($book['isbn'] ?? '-'); ?>"
                                data-category="<?php echo sanitize($book['category_name'] ?? '-'); ?>"
                                data-rack="<?php echo sanitize($rackLabel); ?>"
                                data-description="<?php echo sanitize($description); ?>"
                                data-cover="<?php echo sanitize($book['cover_path'] ?? ''); ?>"
                                data-total="<?php echo $totalCopies; ?>"
                                data-available="<?php echo $availableCopies; ?>"
                                data-borrowed="<?php echo $borrowedCopies; ?>">
                                <i class="fa-solid fa-circle-info"></i>
                                Detail
                            </button>
                            <?php if ($notAvailable): ?>
                                <span class="inline-flex items-center px-4 py-2 text-xs font-bold text-slate-400 bg-slate-100 rounded-lg">
                                    <i class="fa-solid fa-ban mr-1.5"></i>
                                    Tidak tersedia
                                </span>
                            <?php elseif ($outOfStock): ?>
                                <form method="post" class="inline confirm-form" data-confirm-title="Konfirmasi Reservasi" data-confirm-message="Apakah Anda yakin ingin reservasi buku '<?php echo htmlspecialchars($book['title']); ?>'? Anda akan diberitahu ketika buku tersedia." data-confirm-type="reservation">
                                    <input type="hidden" name="csrf_token" value="<?php echo $csrfToken; ?>">
                                    <input type="hidden" name="reservation_request" value="create">
                                    <input type="hidden" name="book_id" value="<?php echo (int)$book['id']; ?>">
                                    <button type="submit" class="inline-flex items-center gap-1.5 px-4 py-2 text-xs font-bold text-amber-700 bg-amber-50 hover:bg-amber-100 rounded-lg border border-amber-200 transition-all duration-150">
                                        <i class="fa-solid fa-bookmark"></i>
                                        Reservasi
                                    </button>
                                </form>
                            <?php elseif (!empty($loanData['limit_reached'])): ?>
                                <span class="inline-flex items-center px-4 py-2 text-xs font-bold text-amber-600 bg-amber-50 rounded-lg">
                                    <i class="fa-solid fa-exclamation-triangle mr-1.5"></i>
                                    Kuota penuh
                                </span>
                            <?php else: ?>
                                <form method="post" class="inline confirm-form" data-confirm-title="Konfirmasi Peminjaman" data-confirm-message="Apakah Anda yakin ingin meminjam buku '<?php echo htmlspecialchars($book['title']); ?>'?" data-confirm-type="borrow">
                                    <input type="hidden" name="csrf_token" value="<?php echo $csrfToken; ?>">
                                    <input type="hidden" name="loan_request" value="1">
                                    <input type="hidden" name="book_id" value="<?php echo (int)$book['id']; ?>">
                                    <button type="submit" class="inline-flex items-center gap-1.5 px-4 py-2 text-xs font-bold text-white bg-gradient-to-r from-emerald-500 to-green-600 hover:from-emerald-600 hover:to-green-700 rounded-lg shadow-lg shadow-emerald-500/30 transition-all duration-150">
                                        <i class="fa-solid fa-plus-circle"></i>
                                        Pinjam
                                    </button>
                                </form>
                            <?php endif; ?>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
            </div>
        </div>
        <?php endif; ?>
    </section>

    <!-- Aktivitas Peminjaman Section -->
    <section class="rounded-2xl bg-white p-6 shadow-lg shadow-slate-200/50 border border-slate-100">
        <div class="flex items-center justify-between pb-4 border-b border-slate-200 mb-6">
            <div>
                <h2 class="text-2xl font-bold text-slate-800 mb-1">Aktivitas Peminjaman</h2>
                <p class="text-sm text-slate-500">Pantau permintaan dan pinjaman aktif Anda</p>
            </div>
            <div class="flex items-center gap-2 px-4 py-2 rounded-xl bg-blue-50 border border-blue-100">
                <i class="fa-solid fa-clipboard-list text-blue-600"></i>
                <span class="text-sm font-bold text-blue-600"><?php echo count($activeLoans); ?> Peminjaman Aktif</span>
            </div>
        </div>
        <?php if (count($activeLoans) === 0): ?>
            <div class="text-center py-16">
                <div class="inline-flex items-center justify-center w-24 h-24 rounded-full bg-gradient-to-br from-slate-100 to-slate-200 mb-4">
                    <i class="fa-solid fa-inbox text-slate-400 text-4xl"></i>
                </div>
                <p class="text-lg font-semibold text-slate-600 mb-1">Belum ada aktivitas peminjaman</p>
                <p class="text-sm text-slate-400">Ajukan peminjaman buku dari daftar di atas</p>
            </div>
        <?php else: ?>
            <div class="grid md:grid-cols-2 gap-5">
                <?php foreach ($activeLoans as $loan): ?>
                    <article class="relative overflow-hidden rounded-xl bg-gradient-to-br from-blue-50 to-cyan-50 p-5 border-2 border-blue-200 shadow-lg shadow-blue-100/50 transition-all hover:shadow-xl hover:-translate-y-1">
                        <div class="absolute top-0 right-0 w-24 h-24 bg-blue-400/10 rounded-full -mr-12 -mt-12"></div>
                        <div class="relative space-y-3">
                            <div class="flex items-center gap-2">
                                <div class="flex items-center justify-center w-10 h-10 rounded-lg bg-blue-100">
                                    <i class="fa-solid fa-book-open text-blue-600 text-lg"></i>
                                </div>
                                <span class="inline-flex items-center px-3 py-1 text-xs font-bold bg-blue-200 text-blue-800 rounded-full uppercase tracking-wider">
                                    Dipinjam
                                </span>
                            </div>
                            <h3 class="text-lg font-bold text-slate-800 leading-tight">
                                <?php echo sanitize($loan['book_title']); ?>
                                <?php if (!empty($loan['copy_code'])): ?>
                                    <span class="text-sm font-mono text-blue-600"> - <?php echo sanitize($loan['copy_code']); ?></span>
                                <?php endif; ?>
                            </h3>
                            <div class="space-y-1.5">
                                <div class="flex items-center gap-2 text-sm text-slate-600">
                                    <i class="fa-solid fa-check-circle text-blue-500 w-4"></i>
                                    <span class="font-medium">Disetujui: <?php echo sanitize($loan['updated_at'] ?? $loan['created_at']); ?></span>
                                </div>
                                <div class="flex items-center gap-2 text-sm text-slate-600">
                                    <i class="fa-solid fa-calendar-xmark text-rose-500 w-4"></i>
                                    <span class="font-medium">Jatuh Tempo: <strong class="text-rose-600"><?php echo sanitize($loan['due_date'] ?? '-'); ?></strong></span>
                                </div>
                                <?php if (!empty($loan['notes']) && $loan['notes'] !== '-'): ?>
                                <div class="flex items-start gap-2 text-sm text-slate-600 mt-2 p-2 rounded-lg bg-white/50">
                                    <i class="fa-solid fa-note-sticky text-blue-500 w-4 mt-0.5"></i>
                                    <span class="font-medium"><?php echo sanitize($loan['notes']); ?></span>
                                </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </section>

    <!-- Riwayat Peminjaman Section -->
    <section class="rounded-2xl bg-white p-6 shadow-lg shadow-slate-200/50 border border-slate-100">
        <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4 pb-4 border-b border-slate-200 mb-6">
            <div>
                <h2 class="text-2xl font-bold text-slate-800 mb-1">Riwayat Peminjaman</h2>
                <p class="text-sm text-slate-500">Riwayat lengkap permintaan dan pengembalian buku</p>
            </div>
            <button type="button" id="downloadHistory" class="inline-flex items-center gap-2 px-5 py-2.5 text-sm font-bold text-emerald-600 bg-emerald-50 hover:bg-emerald-100 border-2 border-emerald-200 rounded-xl transition-all duration-150 shadow-sm hover:shadow-md">
                <i class="fa-solid fa-download"></i>
                Download CSV
            </button>
        </div>
        <div class="overflow-hidden rounded-xl border border-slate-200">
            <div class="overflow-x-auto">
            <table id="historyTable" class="w-full">
                <thead>
                    <tr class="bg-gradient-to-r from-slate-50 to-slate-100 border-b-2 border-slate-200">
                        <th class="px-5 py-4 text-left text-xs font-bold text-slate-600 uppercase tracking-wider">Buku</th>
                        <th class="px-5 py-4 text-center text-xs font-bold text-slate-600 uppercase tracking-wider">Status</th>
                        <th class="px-5 py-4 text-left text-xs font-bold text-slate-600 uppercase tracking-wider">Salinan</th>
                        <th class="px-5 py-4 text-left text-xs font-bold text-slate-600 uppercase tracking-wider">Diajukan</th>
                        <th class="px-5 py-4 text-left text-xs font-bold text-slate-600 uppercase tracking-wider">Jatuh Tempo</th>
                        <th class="px-5 py-4 text-left text-xs font-bold text-slate-600 uppercase tracking-wider">Dikembalikan</th>
                        <th class="px-5 py-4 text-right text-xs font-bold text-slate-600 uppercase tracking-wider">Denda</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                <?php foreach ($history as $item): ?>
                    <?php
                        $statusClass = 'bg-slate-100 text-slate-700';
                        $statusIcon = 'fa-circle';
                        if ($item['status'] === 'approved') {
                            $statusClass = 'bg-blue-100 text-blue-700 border-blue-200';
                            $statusIcon = 'fa-circle-check';
                        } elseif ($item['status'] === 'returned') {
                            $statusClass = 'bg-emerald-100 text-emerald-700 border-emerald-200';
                            $statusIcon = 'fa-circle-check';
                        } elseif ($item['status'] === 'rejected') {
                            $statusClass = 'bg-rose-100 text-rose-700 border-rose-200';
                            $statusIcon = 'fa-circle-xmark';
                        } elseif ($item['status'] === 'requested') {
                            $statusClass = 'bg-amber-100 text-amber-700 border-amber-200';
                            $statusIcon = 'fa-clock';
                        }
                    ?>
                    <tr class="hover:bg-slate-50/50 transition-colors">
                        <td class="px-5 py-4">
                            <div class="font-semibold text-slate-800"><?php echo sanitize($item['book_title']); ?></div>
                        </td>
                        <td class="px-5 py-4 text-center">
                            <span class="inline-flex items-center gap-1.5 px-3 py-1.5 text-xs font-bold rounded-full border <?php echo $statusClass; ?>">
                                <i class="fa-solid <?php echo $statusIcon; ?>"></i>
                                <?php echo sanitize($item['status']); ?>
                            </span>
                        </td>
                        <td class="px-5 py-4">
                            <div class="text-sm text-slate-600 font-mono"><?php echo sanitize($item['copy_code'] ?? '-'); ?></div>
                        </td>
                        <td class="px-5 py-4">
                            <div class="text-sm text-slate-600"><?php echo sanitize($item['created_at']); ?></div>
                        </td>
                        <td class="px-5 py-4">
                            <div class="text-sm text-slate-600"><?php echo sanitize($item['due_date'] ?? '-'); ?></div>
                        </td>
                        <td class="px-5 py-4">
                            <div class="text-sm text-slate-600"><?php echo sanitize($item['returned_at'] ?? '-'); ?></div>
                        </td>
                        <td class="px-5 py-4 text-right">
                            <div class="text-sm font-bold text-rose-600">Rp <?php echo number_format((float)($item['fine_amount'] ?? 0), 0, ',', '.'); ?></div>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
            </div>
        </div>
    </section>

    <!-- Reservasi Saya Section -->
    <section class="rounded-2xl bg-white p-6 shadow-lg shadow-slate-200/50 border border-slate-100">
        <div class="pb-4 border-b border-slate-200 mb-6">
            <h2 class="text-2xl font-bold text-slate-800 mb-1">Reservasi Saya</h2>
            <p class="text-sm text-slate-500">Daftar buku yang Anda reservasi</p>
        </div>
        <?php if (count($reservations) === 0): ?>
            <div class="text-center py-12">
                <div class="inline-flex items-center justify-center w-20 h-20 rounded-full bg-slate-100 mb-4">
                    <i class="fa-solid fa-bookmark text-slate-400 text-3xl"></i>
                </div>
                <p class="text-lg font-medium text-slate-600">Belum ada reservasi</p>
                <p class="text-sm text-slate-400 mt-1">Reservasi buku yang sedang dipinjam orang lain</p>
            </div>
        <?php else: ?>
            <div class="overflow-hidden rounded-xl border border-slate-200">
                <div class="overflow-x-auto">
                <table id="reservationTable" class="w-full">
                    <thead>
                        <tr class="bg-gradient-to-r from-slate-50 to-slate-100 border-b-2 border-slate-200">
                            <th class="px-5 py-4 text-left text-xs font-bold text-slate-600 uppercase tracking-wider">Buku</th>
                            <th class="px-5 py-4 text-center text-xs font-bold text-slate-600 uppercase tracking-wider">Status</th>
                            <th class="px-5 py-4 text-left text-xs font-bold text-slate-600 uppercase tracking-wider">Tanggal</th>
                            <th class="px-5 py-4 text-right text-xs font-bold text-slate-600 uppercase tracking-wider">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                    <?php foreach ($reservations as $reservation): ?>
                        <tr class="hover:bg-slate-50/50 transition-colors">
                            <td class="px-5 py-4">
                                <div class="font-semibold text-slate-800"><?php echo sanitize($reservation['title']); ?></div>
                            </td>
                            <td class="px-5 py-4 text-center">
                                <?php
                                $statusColor = 'bg-slate-100 text-slate-700 border-slate-200';
                                $statusIcon = 'fa-circle';
                                if ($reservation['status'] === 'ready') {
                                    $statusColor = 'bg-emerald-100 text-emerald-700 border-emerald-200';
                                    $statusIcon = 'fa-circle-check';
                                } elseif ($reservation['status'] === 'pending') {
                                    $statusColor = 'bg-amber-100 text-amber-700 border-amber-200';
                                    $statusIcon = 'fa-clock';
                                } elseif ($reservation['status'] === 'fulfilled') {
                                    $statusColor = 'bg-blue-100 text-blue-700 border-blue-200';
                                    $statusIcon = 'fa-circle-check';
                                } elseif ($reservation['status'] === 'cancelled') {
                                    $statusColor = 'bg-rose-100 text-rose-700 border-rose-200';
                                    $statusIcon = 'fa-circle-xmark';
                                }
                                ?>
                                <span class="inline-flex items-center gap-1.5 px-3 py-1.5 text-xs font-bold rounded-full border <?php echo $statusColor; ?>">
                                    <i class="fa-solid <?php echo $statusIcon; ?>"></i>
                                    <?php echo sanitize($reservation['status']); ?>
                                </span>
                            </td>
                            <td class="px-5 py-4">
                                <div class="text-sm text-slate-600"><?php echo sanitize($reservation['created_at']); ?></div>
                            </td>
                            <td class="px-5 py-4 text-right">
                                <?php if (in_array($reservation['status'], ['pending', 'ready'], true)): ?>
                                    <form method="post" class="inline confirm-form" data-confirm-title="Konfirmasi Pembatalan" data-confirm-message="Apakah Anda yakin ingin membatalkan reservasi buku '<?php echo htmlspecialchars($reservation['title']); ?>'?" data-confirm-type="cancel">
                                        <input type="hidden" name="csrf_token" value="<?php echo $csrfToken; ?>">
                                        <input type="hidden" name="reservation_request" value="cancel">
                                        <input type="hidden" name="reservation_id" value="<?php echo (int)$reservation['id']; ?>">
                                        <button type="submit" class="inline-flex items-center gap-1.5 px-4 py-2 text-xs font-bold text-rose-600 bg-rose-50 hover:bg-rose-100 rounded-lg border border-rose-200 transition-all duration-150">
                                            <i class="fa-solid fa-xmark"></i>
                                            Batalkan
                                        </button>
                                    </form>
                                <?php else: ?>
                                    <span class="inline-flex items-center px-4 py-2 text-xs font-medium text-slate-400 bg-slate-50 rounded-lg">
                                        Tidak ada aksi
                                    </span>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
                </div>
            </div>
        <?php endif; ?>
    </section>

    <!-- Pengumuman Perpustakaan Section -->
    <section class="rounded-2xl bg-white p-6 shadow-lg shadow-slate-200/50 border border-slate-100">
        <div class="pb-4 border-b border-slate-200 mb-6">
            <h2 class="text-2xl font-bold text-slate-800 mb-1">Pengumuman Perpustakaan</h2>
            <p class="text-sm text-slate-500">Informasi terbaru dari perpustakaan</p>
        </div>
        <?php if (count($announcements) === 0): ?>
            <div class="text-center py-12">
                <div class="inline-flex items-center justify-center w-20 h-20 rounded-full bg-slate-100 mb-4">
                    <i class="fa-solid fa-bullhorn text-slate-400 text-3xl"></i>
                </div>
                <p class="text-lg font-medium text-slate-600">Belum ada pengumuman terbaru</p>
                <p class="text-sm text-slate-400 mt-1">Pengumuman akan muncul di sini</p>
            </div>
        <?php else: ?>
            <ul class="space-y-4">
                <?php foreach ($announcements as $item): ?>
                    <li class="relative overflow-hidden rounded-xl border-2 border-blue-100 bg-gradient-to-r from-blue-50/50 to-cyan-50/50 p-5 transition-all hover:shadow-lg">
                        <div class="absolute top-0 right-0 w-32 h-32 bg-blue-400/5 rounded-full -mr-16 -mt-16"></div>
                        <div class="relative">
                            <div class="flex items-center gap-3 mb-3">
                                <div class="flex items-center justify-center w-10 h-10 rounded-lg bg-blue-100">
                                    <i class="fa-solid fa-bell text-blue-600"></i>
                                </div>
                                <p class="text-xs font-bold text-blue-600 uppercase tracking-wider">
                                    <?php echo sanitize(date('d M Y', strtotime($item['created_at']))); ?>
                                </p>
                            </div>
                            <h3 class="text-lg font-bold text-slate-800 mb-2"><?php echo sanitize($item['title']); ?></h3>
                            <p class="text-sm text-slate-600 leading-relaxed"><?php echo nl2br(sanitize($item['content'])); ?></p>
                        </div>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>
    </section>
</div>
<?php
render_app_shell_close();
?>

<!-- Modern Book Detail Modal -->
<div id="bookModal" class="fixed inset-0 z-50 hidden">
    <!-- Backdrop -->
    <div class="absolute inset-0 bg-gradient-to-br from-slate-900/80 to-blue-900/80 backdrop-blur-sm transition-opacity" data-modal-dismiss></div>
    
    <!-- Modal Container -->
    <div class="relative h-full flex items-center justify-center p-4 overflow-y-auto">
        <div class="relative max-w-4xl w-full bg-white rounded-3xl shadow-2xl overflow-hidden transform transition-all">
            
            <!-- Modal Header -->
            <div class="relative bg-gradient-to-r from-blue-600 to-cyan-600 px-8 py-6">
                <div class="flex items-center justify-between">
                    <div class="flex items-center gap-4">
                        <div class="flex items-center justify-center w-12 h-12 rounded-xl bg-white/20 backdrop-blur-sm">
                            <i class="fa-solid fa-book-open text-white text-xl"></i>
                        </div>
                        <div>
                            <h2 class="text-2xl font-bold text-white">Detail Buku</h2>
                            <p class="text-sm text-blue-100">Informasi lengkap buku</p>
                        </div>
                    </div>
                    <button type="button" class="flex items-center justify-center w-10 h-10 rounded-full bg-white/10 hover:bg-white/20 text-white transition-all" data-modal-dismiss>
                        <i class="fa-solid fa-xmark text-xl"></i>
                    </button>
                </div>
            </div>
            
            <!-- Modal Body -->
            <div class="p-8">
                <div class="grid md:grid-cols-5 gap-8">
                    
                    <!-- Book Cover -->
                    <div class="md:col-span-2">
                        <div id="modalCover" class="relative rounded-2xl overflow-hidden shadow-2xl bg-gradient-to-br from-slate-100 to-slate-200 aspect-[3/4]">
                            <div class="absolute inset-0 flex items-center justify-center">
                                <i class="fa-solid fa-book text-slate-300 text-6xl"></i>
                            </div>
                        </div>
                        
                        <!-- Stats Grid -->
                        <div class="grid grid-cols-3 gap-3 mt-6">
                            <div class="text-center p-4 rounded-xl bg-gradient-to-br from-slate-50 to-slate-100 border-2 border-slate-200">
                                <i class="fa-solid fa-books text-2xl text-slate-400 mb-2"></i>
                                <p class="text-2xl font-bold text-slate-800" id="modalTotal">0</p>
                                <p class="text-xs font-medium text-slate-500 uppercase tracking-wider">Total</p>
                            </div>
                            <div class="text-center p-4 rounded-xl bg-gradient-to-br from-emerald-50 to-green-100 border-2 border-emerald-200">
                                <i class="fa-solid fa-circle-check text-2xl text-emerald-500 mb-2"></i>
                                <p class="text-2xl font-bold text-emerald-700" id="modalAvailable">0</p>
                                <p class="text-xs font-medium text-emerald-600 uppercase tracking-wider">Tersedia</p>
                            </div>
                            <div class="text-center p-4 rounded-xl bg-gradient-to-br from-amber-50 to-orange-100 border-2 border-amber-200">
                                <i class="fa-solid fa-hand-holding text-2xl text-amber-500 mb-2"></i>
                                <p class="text-2xl font-bold text-amber-700" id="modalBorrowed">0</p>
                                <p class="text-xs font-medium text-amber-600 uppercase tracking-wider">Dipinjam</p>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Book Details -->
                    <div class="md:col-span-3 space-y-6">
                        <!-- Title -->
                        <div>
                            <h3 id="modalTitle" class="text-3xl font-bold text-slate-800 mb-2">Judul Buku</h3>
                            <span id="modalCategoryBadge" class="inline-flex items-center gap-2 px-4 py-2 rounded-full text-sm font-bold bg-blue-100 text-blue-700 border-2 border-blue-200">
                                <i class="fa-solid fa-tag"></i>
                                <span id="modalCategory">Kategori</span>
                            </span>
                        </div>
                        
                        <!-- Info Grid -->
                        <div class="grid sm:grid-cols-2 gap-4">
                            <div class="flex items-start gap-3 p-4 rounded-xl bg-slate-50 border border-slate-200">
                                <div class="flex items-center justify-center w-10 h-10 rounded-lg bg-blue-100 shrink-0">
                                    <i class="fa-solid fa-user text-blue-600"></i>
                                </div>
                                <div>
                                    <p class="text-xs font-bold text-slate-500 uppercase tracking-wider mb-1">Penulis</p>
                                    <p id="modalAuthor" class="text-sm font-semibold text-slate-800">-</p>
                                </div>
                            </div>
                            
                            <div class="flex items-start gap-3 p-4 rounded-xl bg-slate-50 border border-slate-200">
                                <div class="flex items-center justify-center w-10 h-10 rounded-lg bg-purple-100 shrink-0">
                                    <i class="fa-solid fa-barcode text-purple-600"></i>
                                </div>
                                <div>
                                    <p class="text-xs font-bold text-slate-500 uppercase tracking-wider mb-1">ISBN</p>
                                    <p id="modalIsbn" class="text-sm font-mono font-semibold text-slate-800">-</p>
                                </div>
                            </div>
                            
                            <div class="flex items-start gap-3 p-4 rounded-xl bg-slate-50 border border-slate-200">
                                <div class="flex items-center justify-center w-10 h-10 rounded-lg bg-emerald-100 shrink-0">
                                    <i class="fa-solid fa-layer-group text-emerald-600"></i>
                                </div>
                                <div>
                                    <p class="text-xs font-bold text-slate-500 uppercase tracking-wider mb-1">Lokasi Rak</p>
                                    <p id="modalRack" class="text-sm font-semibold text-slate-800">-</p>
                                </div>
                            </div>
                            
                            <div class="flex items-start gap-3 p-4 rounded-xl bg-slate-50 border border-slate-200">
                                <div class="flex items-center justify-center w-10 h-10 rounded-lg bg-amber-100 shrink-0">
                                    <i class="fa-solid fa-circle-info text-amber-600"></i>
                                </div>
                                <div>
                                    <p class="text-xs font-bold text-slate-500 uppercase tracking-wider mb-1">Status</p>
                                    <p id="modalStatus" class="text-sm font-bold text-emerald-600">Tersedia</p>
                                </div>
                            </div>
                        </div>
                        
                        <!-- Description -->
                        <div class="p-5 rounded-xl bg-gradient-to-br from-slate-50 to-blue-50 border-2 border-blue-100">
                            <div class="flex items-center gap-2 mb-3">
                                <i class="fa-solid fa-align-left text-blue-600"></i>
                                <p class="text-sm font-bold text-slate-700 uppercase tracking-wider">Deskripsi</p>
                            </div>
                            <p id="modalDescription" class="text-sm text-slate-600 leading-relaxed">Deskripsi buku akan ditampilkan di sini...</p>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Modal Footer -->
            <div class="px-8 py-6 bg-slate-50 border-t border-slate-200 flex items-center justify-between gap-3">
                <div class="flex items-center gap-2 text-sm text-slate-600">
                    <i class="fa-solid fa-info-circle"></i>
                    <span>Pastikan stok tersedia sebelum meminjam</span>
                </div>
                <div class="flex items-center gap-3">
                    <button type="button" class="px-6 py-3 rounded-xl text-sm font-bold text-slate-600 bg-white hover:bg-slate-100 border-2 border-slate-200 transition-all" data-modal-dismiss>
                        <i class="fa-solid fa-xmark mr-2"></i>
                        Tutup
                    </button>
                    <button type="button" id="borrowBookBtn" class="px-6 py-3 rounded-xl text-sm font-bold text-white bg-gradient-to-r from-emerald-500 to-green-600 hover:from-emerald-600 hover:to-green-700 shadow-lg shadow-emerald-500/30 transition-all">
                        <i class="fa-solid fa-book-open mr-2"></i>
                        Pinjam Buku
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Modern Confirmation Modal -->
<div id="confirmModal" class="fixed inset-0 z-[60] hidden">
    <!-- Backdrop -->
    <div class="absolute inset-0 bg-slate-900/60 backdrop-blur-sm transition-opacity"></div>
    
    <!-- Modal Container -->
    <div class="relative h-full flex items-center justify-center p-4">
        <div class="relative max-w-md w-full bg-white rounded-2xl shadow-2xl overflow-hidden transform transition-all">
            
            <!-- Modal Header -->
            <div id="confirmHeader" class="relative bg-gradient-to-r from-blue-600 to-cyan-600 px-6 py-5">
                <div class="flex items-center gap-3">
                    <div class="flex items-center justify-center w-12 h-12 rounded-xl bg-white/20 backdrop-blur-sm">
                        <i id="confirmIcon" data-lucide="alert-circle" class="text-white w-6 h-6"></i>
                    </div>
                    <div>
                        <h3 id="confirmTitle" class="text-xl font-bold text-white">Konfirmasi</h3>
                        <p class="text-sm text-blue-100">Pastikan tindakan Anda</p>
                    </div>
                </div>
            </div>
            
            <!-- Modal Body -->
            <div class="p-6 space-y-4">
                <p id="confirmMessage" class="text-slate-700 leading-relaxed">Apakah Anda yakin ingin melanjutkan?</p>
                
                <!-- Loan Duration Selection (only shown for borrow type) -->
                <div id="loanDurationSection" class="hidden">
                    <label class="block text-sm font-bold text-slate-700 mb-2">
                        <i data-lucide="calendar-days" class="inline-block w-4 h-4 mr-1.5"></i>
                        Durasi Peminjaman
                    </label>
                    <select id="loanDaysInput" class="w-full px-4 py-3 rounded-xl border-2 border-slate-200 bg-white text-slate-700 font-medium focus:border-emerald-500 focus:outline-none transition-all">
                        <option value="1">1 hari</option>
                        <option value="2">2 hari</option>
                        <option value="3">3 hari</option>
                        <option value="4">4 hari</option>
                        <option value="5">5 hari</option>
                        <option value="6">6 hari</option>
                        <option value="7" selected>7 hari (default)</option>
                    </select>
                    <p class="text-xs text-slate-500 mt-2">
                        <i data-lucide="info" class="inline-block w-3 h-3 mr-1"></i>
                        Pilih durasi peminjaman maksimal 7 hari
                    </p>
                </div>
            </div>
            
            <!-- Modal Footer -->
            <div class="px-6 py-4 bg-slate-50 border-t border-slate-200 flex items-center justify-end gap-3">
                <button type="button" id="confirmCancel" class="px-5 py-2.5 rounded-xl text-sm font-bold text-slate-600 bg-white hover:bg-slate-100 border-2 border-slate-200 transition-all">
                    <i data-lucide="x" class="inline-block w-4 h-4 mr-1.5"></i>
                    Batal
                </button>
                <button type="button" id="confirmOk" class="px-5 py-2.5 rounded-xl text-sm font-bold text-white bg-gradient-to-r from-blue-500 to-cyan-600 hover:from-blue-600 hover:to-cyan-700 shadow-lg shadow-blue-500/30 transition-all">
                    <i data-lucide="check" class="inline-block w-4 h-4 mr-1.5"></i>
                    Ya, Lanjutkan
                </button>
            </div>
        </div>
    </div>
</div>

<script>
    window.addEventListener('DOMContentLoaded', function () {
        // Confirmation Modal System
        const confirmModal = document.getElementById('confirmModal');
        const confirmTitle = document.getElementById('confirmTitle');
        const confirmMessage = document.getElementById('confirmMessage');
        const confirmHeader = document.getElementById('confirmHeader');
        const confirmIcon = document.getElementById('confirmIcon');
        const confirmOk = document.getElementById('confirmOk');
        const confirmCancel = document.getElementById('confirmCancel');
        const loanDurationSection = document.getElementById('loanDurationSection');
        const loanDaysInput = document.getElementById('loanDaysInput');
        let confirmCallback = null;
        let currentForm = null;

        function showConfirmation(title, message, type = 'default', callback, form = null) {
            confirmTitle.textContent = title;
            confirmMessage.textContent = message;
            confirmCallback = callback;
            currentForm = form;

            // Show/hide loan duration selection based on type
            if (type === 'borrow') {
                loanDurationSection.classList.remove('hidden');
                loanDaysInput.value = '7'; // Reset to default
            } else {
                loanDurationSection.classList.add('hidden');
            }

            // Update modal styling based on type
            if (type === 'borrow') {
                confirmHeader.className = 'relative bg-gradient-to-r from-emerald-600 to-green-600 px-6 py-5';
                confirmIcon.setAttribute('data-lucide', 'book-plus');
                confirmOk.className = 'px-5 py-2.5 rounded-xl text-sm font-bold text-white bg-gradient-to-r from-emerald-500 to-green-600 hover:from-emerald-600 hover:to-green-700 shadow-lg shadow-emerald-500/30 transition-all';
            } else if (type === 'reservation') {
                confirmHeader.className = 'relative bg-gradient-to-r from-amber-600 to-orange-600 px-6 py-5';
                confirmIcon.setAttribute('data-lucide', 'bookmark');
                confirmOk.className = 'px-5 py-2.5 rounded-xl text-sm font-bold text-white bg-gradient-to-r from-amber-500 to-orange-600 hover:from-amber-600 hover:to-orange-700 shadow-lg shadow-amber-500/30 transition-all';
            } else if (type === 'cancel') {
                confirmHeader.className = 'relative bg-gradient-to-r from-rose-600 to-pink-600 px-6 py-5';
                confirmIcon.setAttribute('data-lucide', 'trash-2');
                confirmOk.className = 'px-5 py-2.5 rounded-xl text-sm font-bold text-white bg-gradient-to-r from-rose-500 to-pink-600 hover:from-rose-600 hover:to-pink-700 shadow-lg shadow-rose-500/30 transition-all';
            } else {
                confirmHeader.className = 'relative bg-gradient-to-r from-blue-600 to-cyan-600 px-6 py-5';
                confirmIcon.setAttribute('data-lucide', 'alert-circle');
                confirmOk.className = 'px-5 py-2.5 rounded-xl text-sm font-bold text-white bg-gradient-to-r from-blue-500 to-cyan-600 hover:from-blue-600 hover:to-cyan-700 shadow-lg shadow-blue-500/30 transition-all';
            }

            confirmModal.classList.remove('hidden');
            document.body.classList.add('overflow-hidden');
            
            // Reinitialize lucide icons for modal
            if (typeof lucide !== 'undefined') {
                lucide.createIcons();
            }
        }

        function hideConfirmation() {
            confirmModal.classList.add('hidden');
            document.body.classList.remove('overflow-hidden');
            confirmCallback = null;
            currentForm = null;
            loanDurationSection.classList.add('hidden');
        }

        confirmOk.addEventListener('click', function() {
            if (confirmCallback) {
                // If it's a borrow form, add loan_days input before submitting
                if (currentForm && currentForm.querySelector('input[name="loan_request"]')) {
                    // Remove existing loan_days input if any
                    const existingInput = currentForm.querySelector('input[name="loan_days"]');
                    if (existingInput) {
                        existingInput.remove();
                    }
                    
                    // Add new loan_days input with selected value
                    const loanDaysField = document.createElement('input');
                    loanDaysField.type = 'hidden';
                    loanDaysField.name = 'loan_days';
                    loanDaysField.value = loanDaysInput.value;
                    currentForm.appendChild(loanDaysField);
                }
                
                confirmCallback();
            }
            hideConfirmation();
        });

        confirmCancel.addEventListener('click', hideConfirmation);

        // Handle all forms with confirmation
        document.querySelectorAll('.confirm-form').forEach(function(form) {
            form.addEventListener('submit', function(e) {
                e.preventDefault();
                
                const title = this.getAttribute('data-confirm-title') || 'Konfirmasi';
                const message = this.getAttribute('data-confirm-message') || 'Apakah Anda yakin?';
                const type = this.getAttribute('data-confirm-type') || 'default';
                
                showConfirmation(title, message, type, () => {
                    form.submit();
                }, form);
            });
        });
        
        // View Toggle
        // View Toggle
        const viewGrid = document.getElementById('viewGrid');
        const viewTable = document.getElementById('viewTable');
        const gridView = document.getElementById('gridView');
        const tableView = document.getElementById('tableView');
        
        function setActiveView(view) {
            const toggles = document.querySelectorAll('.view-toggle');
            toggles.forEach(btn => {
                btn.classList.remove('bg-white', 'text-blue-600', 'shadow-sm');
                btn.classList.add('text-slate-600');
            });
            
            if (view === 'grid') {
                viewGrid.classList.add('bg-white', 'text-blue-600', 'shadow-sm');
                viewGrid.classList.remove('text-slate-600');
                gridView.classList.remove('hidden');
                gridView.classList.add('grid');
                tableView.classList.add('hidden');
                localStorage.setItem('bookView', 'grid');
            } else {
                viewTable.classList.add('bg-white', 'text-blue-600', 'shadow-sm');
                viewTable.classList.remove('text-slate-600');
                tableView.classList.remove('hidden');
                gridView.classList.add('hidden');
                gridView.classList.remove('grid');
                localStorage.setItem('bookView', 'table');
            }
        }
        
        // Load saved view preference
        const savedView = localStorage.getItem('bookView') || 'table';
        setActiveView(savedView);
        
        viewGrid.addEventListener('click', () => setActiveView('grid'));
        viewTable.addEventListener('click', () => setActiveView('table'));
        
        // Filters
        const filterCategory = document.getElementById('filterCategory');
        const filterRack = document.getElementById('filterRack');
        const booksTable = document.getElementById('booksTable');
        const bookRows = booksTable ? Array.from(booksTable.querySelectorAll('tbody tr')) : [];
        const bookCards = Array.from(document.querySelectorAll('.book-card'));

        const applyFilters = () => {
            const categoryValue = (filterCategory ? filterCategory.value : '').toLowerCase();
            const rackValue = (filterRack ? filterRack.value : '').toLowerCase();
            
            // Filter table rows
            bookRows.forEach((row) => {
                const category = (row.getAttribute('data-category') || '').toLowerCase();
                const rack = (row.getAttribute('data-rack') || '').toLowerCase();
                const categoryMatch = categoryValue === '' || category === categoryValue;
                const rackMatch = rackValue === '' || rack === rackValue;
                row.style.display = categoryMatch && rackMatch ? '' : 'none';
            });
            
            // Filter cards
            bookCards.forEach((card) => {
                const category = (card.getAttribute('data-category') || '').toLowerCase();
                const rack = (card.getAttribute('data-rack') || '').toLowerCase();
                const categoryMatch = categoryValue === '' || category === categoryValue;
                const rackMatch = rackValue === '' || rack === rackValue;
                card.style.display = categoryMatch && rackMatch ? '' : 'none';
            });
        };

        if (filterCategory) {
            filterCategory.addEventListener('change', applyFilters);
        }
        if (filterRack) {
            filterRack.addEventListener('change', applyFilters);
        }

        // Modal handling
        const modal = document.getElementById('bookModal');
        const modalTitle = document.getElementById('modalTitle');
        const modalAuthor = document.getElementById('modalAuthor');
        const modalIsbn = document.getElementById('modalIsbn');
        const modalCategory = document.getElementById('modalCategory');
        const modalRack = document.getElementById('modalRack');
        const modalDescription = document.getElementById('modalDescription');
        const modalTotal = document.getElementById('modalTotal');
        const modalAvailable = document.getElementById('modalAvailable');
        const modalBorrowed = document.getElementById('modalBorrowed');
        const modalCover = document.getElementById('modalCover');
        const modalStatus = document.getElementById('modalStatus');
        const borrowBookBtn = document.getElementById('borrowBookBtn');
        
        let currentBookId = null;

        const openModal = (button) => {
            if (!modal) return;
            
            const coverPath = button.getAttribute('data-cover') || '';
            const available = parseInt(button.getAttribute('data-available') || '0');
            const total = parseInt(button.getAttribute('data-total') || '0');
            const bookId = button.getAttribute('data-book-id');
            
            currentBookId = bookId;
            
            modalTitle.textContent = button.getAttribute('data-title') || 'Detail Buku';
            modalAuthor.textContent = button.getAttribute('data-author') || '-';
            modalIsbn.textContent = button.getAttribute('data-isbn') || '-';
            modalCategory.textContent = button.getAttribute('data-category') || '-';
            modalRack.textContent = button.getAttribute('data-rack') || '-';
            modalDescription.textContent = button.getAttribute('data-description') || 'Belum ada deskripsi.';
            modalTotal.textContent = total;
            modalAvailable.textContent = available;
            modalBorrowed.textContent = button.getAttribute('data-borrowed') || '0';
            
            // Update status and button
            if (available > 0) {
                modalStatus.textContent = 'Tersedia';
                modalStatus.className = 'text-sm font-bold text-emerald-600';
                borrowBookBtn.disabled = false;
                borrowBookBtn.classList.remove('opacity-50', 'cursor-not-allowed');
            } else {
                modalStatus.textContent = 'Tidak Tersedia';
                modalStatus.className = 'text-sm font-bold text-rose-600';
                borrowBookBtn.disabled = true;
                borrowBookBtn.classList.add('opacity-50', 'cursor-not-allowed');
            }

            // Update cover
            if (coverPath !== '') {
                modalCover.innerHTML = '<img src="' + coverPath + '" alt="Cover" class="absolute inset-0 w-full h-full object-cover">';
            } else {
                modalCover.innerHTML = '<div class="absolute inset-0 flex items-center justify-center"><i class="fa-solid fa-book text-slate-300 text-6xl"></i></div>';
            }

            modal.classList.remove('hidden');
            document.body.classList.add('overflow-hidden');
        };

        const closeModal = () => {
            if (!modal) return;
            modal.classList.add('hidden');
            document.body.classList.remove('overflow-hidden');
        };

        document.querySelectorAll('.detail-btn').forEach((button) => {
            button.addEventListener('click', () => openModal(button));
        });
        document.querySelectorAll('[data-modal-dismiss]').forEach((element) => {
            element.addEventListener('click', closeModal);
        });
        
        // Borrow Book Handler
        if (borrowBookBtn) {
            borrowBookBtn.addEventListener('click', function() {
                if (!currentBookId) {
                    showConfirmation('Error', 'ID buku tidak ditemukan.', 'default', null);
                    return;
                }
                
                const bookTitle = modalTitle.textContent || 'buku ini';
                showConfirmation(
                    'Konfirmasi Peminjaman',
                    `Apakah Anda yakin ingin meminjam "${bookTitle}"?`,
                    'borrow',
                    () => {
                        const originalText = borrowBookBtn.innerHTML;
                        borrowBookBtn.disabled = true;
                        borrowBookBtn.innerHTML = '<i data-lucide="loader-2" class="inline-block w-4 h-4 mr-2 animate-spin"></i>Memproses...';
                        
                        if (typeof lucide !== 'undefined') {
                            lucide.createIcons();
                        }
                        
                        const formData = new FormData();
                        formData.append('action', 'borrow_book');
                        formData.append('book_id', currentBookId);
                        formData.append('csrf_token', '<?php echo $csrfToken; ?>');
                        
                        fetch('dashboard_pengunjung.php', {
                            method: 'POST',
                            body: formData
                        })
                        .then(response => response.json())
                        .then(data => {
                            if (data.success) {
                                showConfirmation('Berhasil!', data.message, 'borrow', () => {
                                    closeModal();
                                    location.reload();
                                });
                            } else {
                                showConfirmation('Gagal', data.message, 'cancel', null);
                                borrowBookBtn.disabled = false;
                                borrowBookBtn.innerHTML = originalText;
                            }
                        })
                        .catch(error => {
                            console.error('Error:', error);
                            showConfirmation('Error', 'Terjadi kesalahan. Silakan coba lagi.', 'cancel', null);
                            borrowBookBtn.disabled = false;
                            borrowBookBtn.innerHTML = originalText;
                        });
                    }
                );
            });
        }

        // Download History CSV
        const downloadHistory = document.getElementById('downloadHistory');
        if (downloadHistory) {
            downloadHistory.addEventListener('click', () => {
                const table = document.getElementById('historyTable');
                if (!table) return;
                
                const rows = Array.from(table.querySelectorAll('tr'));
                const csv = rows.map((row) => {
                    return Array.from(row.querySelectorAll('th, td'))
                        .map((cell) => '"' + (cell.textContent || '').trim().replace(/"/g, '""') + '"')
                        .join(',');
                }).join('\n');

                const blob = new Blob([csv], { type: 'text/csv;charset=utf-8;' });
                const link = document.createElement('a');
                const url = URL.createObjectURL(blob);
                link.setAttribute('href', url);
                link.setAttribute('download', 'riwayat_peminjaman_' + new Date().toISOString().split('T')[0] + '.csv');
                link.style.display = 'none';
                document.body.appendChild(link);
                link.click();
                document.body.removeChild(link);
                URL.revokeObjectURL(url);
            });
        }
    });
</script>
<?php
render_footer(true, ['booksTable', 'historyTable', 'reservationTable'], $flash, $errors, $notifications);
