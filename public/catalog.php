<?php
/**
 * Halaman Katalog - Katalog Buku Perpustakaan
 * Aplikasi Web Perpustakaan Sederhana
 * (c) Al-Ghani Desta Setyawan - 13 November 2025
 * 
 * Fitur:
 * - Menampilkan semua buku dalam katalog dengan 2 mode tampilan (grid/list)
 * - Fitur pencarian dan filter berdasarkan kategori dan ketersediaan
 * - Modal detail buku dengan informasi lengkap
 * - Peminjaman buku langsung dari katalog (AJAX request)
 * - Validasi ketersediaan stok sebelum peminjaman
 */

declare(strict_types=1);

require_once __DIR__ . '/../includes/init.php';
require_once __DIR__ . '/../includes/layout.php';
require_once __DIR__ . '/../includes/frontend/components.php';
require_once __DIR__ . '/../includes/book_service.php';
require_once __DIR__ . '/../includes/backend/loan_service.php';

// Pastikan user sudah login dan bukan petugas
require_login();
$user = current_user();
if ($user['role'] === 'petugas') {
    redirect('dashboard_petugas.php');
}

// Handler untuk permintaan peminjaman buku (AJAX)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'borrow_book') {
    $loanDays = (int)($_POST['loan_days'] ?? app_setting_int('default_loan_days', 7));
    if ($loanDays < 1 || $loanDays > 7) $loanDays = app_setting_int('default_loan_days', 7);

    // Validasi CSRF token untuk keamanan
    if (!validate_csrf_token($_POST['csrf_token'] ?? '')) {
        echo json_encode(['success' => false, 'message' => 'Token keamanan tidak valid.']);
        exit;
    }

    $bookId = (int)($_POST['book_id'] ?? 0);

    // Validasi ID buku
    if ($bookId <= 0) {
        echo json_encode(['success' => false, 'message' => 'ID buku tidak valid.']);
        exit;
    }

    // Delegate to centralized loan creation
    $res = create_approved_loan($pdo, (int)$user['id'], $bookId, $loanDays, (int)$user['id']);
    if (!empty($res['success'])) {
        $due = isset($res['due_date']) ? (new DateTimeImmutable($res['due_date']))->format('d/m/Y') : 'N/A';
        echo json_encode(['success' => true, 'message' => 'Buku berhasil dipinjam untuk ' . $loanDays . ' hari. Silakan kembalikan sebelum ' . $due . '.']);
        exit;
    }

    echo json_encode(['success' => false, 'message' => $res['error'] ?? 'Terjadi kesalahan saat memproses peminjaman.']);
    exit;
}

// Query untuk mendapatkan semua buku beserta informasi detail
$stmt = $pdo->query("
    SELECT 
        b.id, b.title, b.author, b.isbn, b.description, b.cover_path, b.is_available,
        c.name AS category_name,
        r.name AS rack_name, r.code AS rack_code,
        COUNT(bc.id) AS total_copies,
        SUM(CASE WHEN bc.status = 'available' THEN 1 ELSE 0 END) AS available_copies,
        SUM(CASE WHEN bc.status = 'borrowed' THEN 1 ELSE 0 END) AS borrowed_copies
    FROM books b
    LEFT JOIN categories c ON b.category_id = c.id
    LEFT JOIN racks r ON b.rack_id = r.id
    LEFT JOIN book_copies bc ON b.id = bc.book_id
    GROUP BY b.id, b.title, b.author, b.isbn, b.description, b.cover_path, b.is_available, c.name, r.name, r.code
    ORDER BY b.title ASC
");
$books = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get categories for filter
$categoryOptions = [];
foreach ($books as $book) {
    if (!empty($book['category_name'])) {
        $categoryOptions[$book['category_name']] = $book['category_name'];
    }
}
ksort($categoryOptions);

$flash = get_flash();
$csrfToken = sanitize(ensure_csrf_token());

render_header('Katalog Buku', false);

$navConfig = build_user_nav_config('catalog', $user, [
    'brand' => 'Katalog Perpustakaan',
    'brand_url' => 'catalog.php',
    'user_caption' => 'Anggota Perpustakaan',
    'menu_id' => 'catalog-navigation',
]);

render_app_shell_open($navConfig, [
    'title' => 'Katalog Buku',
    'subtitle' => 'Telusuri koleksi lengkap perpustakaan dan temukan buku favoritmu',
    'meta' => [
        ['icon' => 'books', 'text' => 'Total: ' . count($books) . ' judul'],
        ['icon' => 'bookmark', 'text' => 'Dipinjam: ' . array_sum(array_column($books, 'borrowed_copies'))],
    ],
]);
?>

<div class="absolute inset-0 bg-gradient-to-br from-blue-50 via-cyan-50 to-teal-50 -z-10"></div>

<div class="mx-auto max-w-7xl space-y-6 px-4 sm:px-6 lg:px-8 py-6">
    
    <!-- Search & Filter Bar -->
    <section class="rounded-2xl bg-white p-6 shadow-xl shadow-blue-500/10 border-2 border-blue-100">
        <div class="flex flex-col lg:flex-row gap-4">
            <!-- Search Box -->
            <div class="flex-1 relative">
                <i data-lucide="search" class="absolute left-4 top-1/2 -translate-y-1/2 text-slate-400 w-5 h-5"></i>
                <input type="text" id="searchInput" placeholder="Cari judul, penulis, ISBN..." class="w-full pl-12 pr-4 py-3.5 rounded-xl border-2 border-slate-200 bg-slate-50 text-slate-700 font-medium focus:border-blue-500 focus:bg-white focus:outline-none transition-all placeholder:text-slate-400">
            </div>
            
            <!-- Category Filter -->
            <div class="relative">
                <i data-lucide="filter" class="absolute left-3 top-1/2 -translate-y-1/2 text-slate-400 text-sm w-4 h-4"></i>
                <select id="filterCategory" class="pl-10 pr-8 py-3.5 rounded-xl border-2 border-slate-200 bg-slate-50 text-sm font-medium text-slate-700 focus:border-blue-500 focus:bg-white focus:outline-none transition-all min-w-[200px]">
                    <option value="">Semua Kategori</option>
                    <?php foreach ($categoryOptions as $category): ?>
                        <option value="<?php echo sanitize($category); ?>"><?php echo sanitize($category); ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            
            <!-- Availability Filter -->
            <div class="relative">
                <i data-lucide="circle-check" class="absolute left-3 top-1/2 -translate-y-1/2 text-slate-400 text-sm w-4 h-4"></i>
                <select id="filterAvailability" class="pl-10 pr-8 py-3.5 rounded-xl border-2 border-slate-200 bg-slate-50 text-sm font-medium text-slate-700 focus:border-blue-500 focus:bg-white focus:outline-none transition-all min-w-[180px]">
                    <option value="">Semua Status</option>
                    <option value="available">Tersedia</option>
                    <option value="unavailable">Tidak Tersedia</option>
                </select>
            </div>
            
            <!-- View Toggle -->
            <div class="flex items-center gap-1 p-1 rounded-lg bg-slate-100 border-2 border-slate-200 shrink-0">
                <button id="viewGrid" class="view-toggle px-4 py-3 rounded-md text-sm font-bold transition-all duration-150 bg-white text-blue-600 shadow-sm">
                    <i data-lucide="grid-3x3" class="inline-block w-4 h-4 mr-1.5"></i>
                    Grid
                </button>
                <button id="viewList" class="view-toggle px-4 py-3 rounded-md text-sm font-bold text-slate-600 transition-all duration-150">
                    <i data-lucide="list" class="inline-block w-4 h-4 mr-1.5"></i>
                    List
                </button>
            </div>
        </div>
        
        <!-- Results Info -->
        <div class="mt-4 pt-4 border-t border-slate-200 flex items-center justify-between">
            <p class="text-sm text-slate-600">
                Menampilkan <span id="resultCount" class="font-bold text-blue-600"><?php echo count($books); ?></span> dari <span class="font-bold"><?php echo count($books); ?></span> buku
            </p>
            <button id="resetFilters" class="inline-flex items-center gap-2 px-4 py-2 text-sm font-bold text-slate-600 hover:text-slate-800 transition-colors">
                <i data-lucide="rotate-ccw" class="w-4 h-4"></i>
                Reset Filter
            </button>
        </div>
    </section>

    <!-- Grid View -->
    <div id="gridView" class="grid gap-6 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4">
        <?php foreach ($books as $book): ?>
            <?php
                $totalCopies = (int)($book['total_copies'] ?? 0);
                $availableCopies = (int)($book['available_copies'] ?? 0);
                $borrowedCopies = (int)($book['borrowed_copies'] ?? 0);
                $outOfStock = $availableCopies < 1;
                $notAvailable = (int)($book['is_available'] ?? 1) !== 1;
                $rackLabel = trim((string)($book['rack_name'] ?? '-') . (!empty($book['rack_code']) ? ' (' . $book['rack_code'] . ')' : ''));
                $description = $book['description'] ?? 'Belum ada deskripsi.';
                $coverPath = $book['cover_path'] ?? '';
                $isAvailable = !$notAvailable && !$outOfStock;
            ?>
            <article class="book-card group relative overflow-hidden rounded-2xl bg-white border-2 border-slate-200 shadow-lg hover:shadow-2xl transition-all duration-300 hover:-translate-y-2" 
                data-category="<?php echo sanitize($book['category_name'] ?? ''); ?>"
                data-availability="<?php echo $isAvailable ? 'available' : 'unavailable'; ?>"
                data-title="<?php echo sanitize(strtolower($book['title'])); ?>"
                data-author="<?php echo sanitize(strtolower($book['author'])); ?>"
                data-isbn="<?php echo sanitize(strtolower($book['isbn'] ?? '')); ?>">
                
                <!-- Cover Image -->
                <div class="relative h-64 bg-gradient-to-br from-slate-100 to-slate-200 overflow-hidden">
                    <?php if ($coverPath): ?>
                        <img src="<?php echo sanitize($coverPath); ?>" alt="<?php echo sanitize($book['title']); ?>" class="w-full h-full object-cover">
                    <?php else: ?>
                        <div class="flex items-center justify-center h-full">
                            <i data-lucide="book" class="text-6xl text-slate-300 w-16 h-16"></i>
                        </div>
                    <?php endif; ?>
                    
                    <!-- Status Badge -->
                    <div class="absolute top-3 right-3">
                        <?php if ($isAvailable): ?>
                            <span class="inline-flex items-center gap-1 px-3 py-1.5 text-xs font-bold bg-emerald-500 text-white rounded-full shadow-lg">
                                <i data-lucide="circle-check" class="w-3 h-3"></i>
                                Tersedia
                            </span>
                        <?php else: ?>
                            <span class="inline-flex items-center gap-1 px-3 py-1.5 text-xs font-bold bg-rose-500 text-white rounded-full shadow-lg">
                                <i data-lucide="circle-x" class="w-3 h-3"></i>
                                Tidak Tersedia
                            </span>
                        <?php endif; ?>
                    </div>
                    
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
                        <i data-lucide="tag" class="inline-block w-3 h-3 mr-1.5"></i>
                        <?php echo sanitize($book['category_name'] ?? 'Umum'); ?>
                    </span>
                    
                    <!-- Title -->
                    <h3 class="text-lg font-bold text-slate-800 line-clamp-2 min-h-[3.5rem]">
                        <?php echo sanitize($book['title']); ?>
                    </h3>
                    
                    <!-- Author -->
                    <p class="flex items-center gap-2 text-sm text-slate-600">
                        <i data-lucide="user" class="text-slate-400 w-4 h-4"></i>
                        <span class="font-medium"><?php echo sanitize($book['author']); ?></span>
                    </p>
                    
                    <!-- ISBN & Rack -->
                    <div class="flex items-center justify-between text-xs text-slate-500">
                        <span class="flex items-center gap-1">
                            <i data-lucide="barcode" class="w-3 h-3"></i>
                            <?php echo sanitize($book['isbn'] ?? '-'); ?>
                        </span>
                        <span class="flex items-center gap-1">
                            <i data-lucide="layers" class="w-3 h-3"></i>
                            <?php echo sanitize($rackLabel); ?>
                        </span>
                    </div>
                    
                    <!-- Action -->
                    <button type="button"
                        class="detail-btn w-full inline-flex items-center justify-center gap-2 px-4 py-2.5 text-sm font-bold text-white bg-gradient-to-r from-blue-500 to-cyan-600 hover:from-blue-600 hover:to-cyan-700 rounded-xl shadow-lg shadow-blue-500/30 transition-all"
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
                        <i data-lucide="info" class="inline-block w-4 h-4"></i>
                        Lihat Detail
                    </button>
                </div>
            </article>
        <?php endforeach; ?>
    </div>
    
    <!-- List View -->
    <div id="listView" class="hidden space-y-4">
        <?php foreach ($books as $book): ?>
            <?php
                $totalCopies = (int)($book['total_copies'] ?? 0);
                $availableCopies = (int)($book['available_copies'] ?? 0);
                $borrowedCopies = (int)($book['borrowed_copies'] ?? 0);
                $outOfStock = $availableCopies < 1;
                $notAvailable = (int)($book['is_available'] ?? 1) !== 1;
                $rackLabel = trim((string)($book['rack_name'] ?? '-') . (!empty($book['rack_code']) ? ' (' . $book['rack_code'] . ')' : ''));
                $description = $book['description'] ?? 'Belum ada deskripsi.';
                $coverPath = $book['cover_path'] ?? '';
                $isAvailable = !$notAvailable && !$outOfStock;
            ?>
            <article class="book-card flex gap-6 p-6 rounded-2xl bg-white border-2 border-slate-200 shadow-lg hover:shadow-xl transition-all"
                data-category="<?php echo sanitize($book['category_name'] ?? ''); ?>"
                data-availability="<?php echo $isAvailable ? 'available' : 'unavailable'; ?>"
                data-title="<?php echo sanitize(strtolower($book['title'])); ?>"
                data-author="<?php echo sanitize(strtolower($book['author'])); ?>"
                data-isbn="<?php echo sanitize(strtolower($book['isbn'] ?? '')); ?>">
                
                <!-- Cover -->
                <div class="relative w-32 h-48 bg-gradient-to-br from-slate-100 to-slate-200 rounded-xl overflow-hidden shrink-0">
                    <?php if ($coverPath): ?>
                        <img src="<?php echo sanitize($coverPath); ?>" alt="<?php echo sanitize($book['title']); ?>" class="w-full h-full object-cover">
                    <?php else: ?>
                        <div class="flex items-center justify-center h-full">
                            <i data-lucide="book" class="text-4xl text-slate-300 w-10 h-10"></i>
                        </div>
                    <?php endif; ?>
                </div>
                
                <!-- Info -->
                <div class="flex-1 space-y-3">
                    <div class="flex items-start justify-between gap-4">
                        <div class="flex-1">
                            <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-bold bg-blue-100 text-blue-700 border border-blue-200 mb-2">
                                <i data-lucide="tag" class="inline-block w-3 h-3 mr-1.5"></i>
                                <?php echo sanitize($book['category_name'] ?? 'Umum'); ?>
                            </span>
                            <h3 class="text-2xl font-bold text-slate-800 mb-1">
                                <?php echo sanitize($book['title']); ?>
                            </h3>
                            <p class="flex items-center gap-2 text-sm text-slate-600">
                                <i data-lucide="user" class="text-slate-400 w-4 h-4"></i>
                                <span class="font-medium"><?php echo sanitize($book['author']); ?></span>
                            </p>
                        </div>
                        
                        <!-- Status Badge -->
                        <?php if ($isAvailable): ?>
                            <span class="inline-flex items-center gap-1 px-4 py-2 text-sm font-bold bg-emerald-100 text-emerald-700 rounded-full border-2 border-emerald-200">
                                <i data-lucide="circle-check" class="w-4 h-4"></i>
                                Tersedia
                            </span>
                        <?php else: ?>
                            <span class="inline-flex items-center gap-1 px-4 py-2 text-sm font-bold bg-rose-100 text-rose-700 rounded-full border-2 border-rose-200">
                                <i data-lucide="circle-x" class="w-4 h-4"></i>
                                Tidak Tersedia
                            </span>
                        <?php endif; ?>
                    </div>
                    
                    <p class="text-sm text-slate-600 leading-relaxed line-clamp-2">
                        <?php echo sanitize($description); ?>
                    </p>
                    
                    <div class="flex items-center gap-6 text-sm">
                        <span class="flex items-center gap-2 text-slate-600">
                            <i data-lucide="barcode" class="w-4 h-4"></i>
                            <span class="font-mono"><?php echo sanitize($book['isbn'] ?? '-'); ?></span>
                        </span>
                        <span class="flex items-center gap-2 text-slate-600">
                            <i data-lucide="layers" class="w-4 h-4"></i>
                            <?php echo sanitize($rackLabel); ?>
                        </span>
                    </div>
                    
                    <div class="flex items-center justify-between pt-3 border-t border-slate-200">
                        <div class="flex gap-6">
                            <div class="text-center">
                                <p class="text-2xl font-bold text-emerald-600"><?php echo $availableCopies; ?></p>
                                <p class="text-xs text-slate-500 font-medium uppercase">Tersedia</p>
                            </div>
                            <div class="text-center">
                                <p class="text-2xl font-bold text-slate-700"><?php echo $totalCopies; ?></p>
                                <p class="text-xs text-slate-500 font-medium uppercase">Total</p>
                            </div>
                            <div class="text-center">
                                <p class="text-2xl font-bold text-amber-600"><?php echo $borrowedCopies; ?></p>
                                <p class="text-xs text-slate-500 font-medium uppercase">Dipinjam</p>
                            </div>
                        </div>
                        
                        <button type="button"
                            class="detail-btn inline-flex items-center gap-2 px-6 py-3 text-sm font-bold text-white bg-gradient-to-r from-blue-500 to-cyan-600 hover:from-blue-600 hover:to-cyan-700 rounded-xl shadow-lg shadow-blue-500/30 transition-all"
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
                            <i data-lucide="info" class="inline-block w-4 h-4"></i>
                            Lihat Detail
                        </button>
                    </div>
                </div>
            </article>
        <?php endforeach; ?>
    </div>
    
    <!-- Empty State -->
    <div id="emptyState" class="hidden text-center py-20">
        <div class="inline-flex items-center justify-center w-24 h-24 rounded-full bg-slate-100 mb-6">
            <i data-lucide="search" class="text-slate-400 text-4xl w-12 h-12"></i>
        </div>
        <h3 class="text-2xl font-bold text-slate-700 mb-2">Tidak ada buku ditemukan</h3>
        <p class="text-slate-500 mb-6">Coba ubah kata kunci pencarian atau filter Anda</p>
        <button id="clearSearch" class="inline-flex items-center gap-2 px-6 py-3 text-sm font-bold text-white bg-blue-600 hover:bg-blue-700 rounded-xl shadow-lg transition-all">
            <i data-lucide="rotate-ccw" class="inline-block w-4 h-4"></i>
            Reset Pencarian
        </button>
    </div>
</div>

<?php
render_app_shell_close();
?>

<!-- Modern Book Detail Modal (same as dashboard) -->
<div id="bookModal" class="fixed inset-0 z-50 hidden">
    <div class="absolute inset-0 bg-gradient-to-br from-slate-900/80 to-blue-900/80 backdrop-blur-sm transition-opacity" data-modal-dismiss></div>
    
    <div class="relative h-full flex items-center justify-center p-4 overflow-y-auto">
        <div class="relative max-w-4xl w-full bg-white rounded-3xl shadow-2xl overflow-hidden transform transition-all">
            
            <div class="relative bg-gradient-to-r from-blue-600 to-cyan-600 px-8 py-6">
                <div class="flex items-center justify-between">
                    <div class="flex items-center gap-4">
                        <div class="flex items-center justify-center w-12 h-12 rounded-xl bg-white/20 backdrop-blur-sm">
                            <i data-lucide="book-open" class="text-white text-xl w-6 h-6"></i>
                        </div>
                        <div>
                            <h2 class="text-2xl font-bold text-white">Detail Buku</h2>
                            <p class="text-sm text-blue-100">Informasi lengkap buku</p>
                        </div>
                    </div>
                    <button type="button" class="flex items-center justify-center w-10 h-10 rounded-full bg-white/10 hover:bg-white/20 text-white transition-all" data-modal-dismiss>
                        <i data-lucide="x" class="text-xl w-5 h-5"></i>
                    </button>
                </div>
            </div>
            
            <div class="p-8">
                <div class="grid md:grid-cols-5 gap-8">
                    <div class="md:col-span-2">
                        <div id="modalCover" class="relative rounded-2xl overflow-hidden shadow-2xl bg-gradient-to-br from-slate-100 to-slate-200 aspect-[3/4]">
                            <div class="absolute inset-0 flex items-center justify-center">
                                <i data-lucide="book" class="text-slate-300 text-6xl w-16 h-16"></i>
                            </div>
                        </div>
                        
                        <div class="grid grid-cols-3 gap-3 mt-6">
                            <div class="text-center p-4 rounded-xl bg-gradient-to-br from-slate-50 to-slate-100 border-2 border-slate-200">
                                <i data-lucide="library" class="text-2xl text-slate-400 mb-2 w-6 h-6"></i>
                                <p class="text-2xl font-bold text-slate-800" id="modalTotal">0</p>
                                <p class="text-xs font-medium text-slate-500 uppercase tracking-wider">Total</p>
                            </div>
                            <div class="text-center p-4 rounded-xl bg-gradient-to-br from-emerald-50 to-green-100 border-2 border-emerald-200">
                                <i data-lucide="circle-check" class="text-2xl text-emerald-500 mb-2 w-6 h-6"></i>
                                <p class="text-2xl font-bold text-emerald-700" id="modalAvailable">0</p>
                                <p class="text-xs font-medium text-emerald-600 uppercase tracking-wider">Tersedia</p>
                            </div>
                            <div class="text-center p-4 rounded-xl bg-gradient-to-br from-amber-50 to-orange-100 border-2 border-amber-200">
                                <i data-lucide="hand" class="text-2xl text-amber-500 mb-2 w-6 h-6"></i>
                                <p class="text-2xl font-bold text-amber-700" id="modalBorrowed">0</p>
                                <p class="text-xs font-medium text-amber-600 uppercase tracking-wider">Dipinjam</p>
                            </div>
                        </div>
                    </div>
                    
                    <div class="md:col-span-3 space-y-6">
                        <div>
                            <h3 id="modalTitle" class="text-3xl font-bold text-slate-800 mb-2">Judul Buku</h3>
                            <span id="modalCategoryBadge" class="inline-flex items-center gap-2 px-4 py-2 rounded-full text-sm font-bold bg-blue-100 text-blue-700 border-2 border-blue-200">
                                <i data-lucide="tag" class="w-4 h-4"></i>
                                <span id="modalCategory">Kategori</span>
                            </span>
                        </div>
                        
                        <div class="grid sm:grid-cols-2 gap-4">
                            <div class="flex items-start gap-3 p-4 rounded-xl bg-slate-50 border border-slate-200">
                                <div class="flex items-center justify-center w-10 h-10 rounded-lg bg-blue-100 shrink-0">
                                    <i data-lucide="user" class="text-blue-600 w-5 h-5"></i>
                                </div>
                                <div>
                                    <p class="text-xs font-bold text-slate-500 uppercase tracking-wider mb-1">Penulis</p>
                                    <p id="modalAuthor" class="text-sm font-semibold text-slate-800">-</p>
                                </div>
                            </div>
                            
                            <div class="flex items-start gap-3 p-4 rounded-xl bg-slate-50 border border-slate-200">
                                <div class="flex items-center justify-center w-10 h-10 rounded-lg bg-purple-100 shrink-0">
                                    <i data-lucide="barcode" class="text-purple-600 w-5 h-5"></i>
                                </div>
                                <div>
                                    <p class="text-xs font-bold text-slate-500 uppercase tracking-wider mb-1">ISBN</p>
                                    <p id="modalIsbn" class="text-sm font-mono font-semibold text-slate-800">-</p>
                                </div>
                            </div>
                            
                            <div class="flex items-start gap-3 p-4 rounded-xl bg-slate-50 border border-slate-200">
                                <div class="flex items-center justify-center w-10 h-10 rounded-lg bg-emerald-100 shrink-0">
                                    <i data-lucide="layers" class="text-emerald-600 w-5 h-5"></i>
                                </div>
                                <div>
                                    <p class="text-xs font-bold text-slate-500 uppercase tracking-wider mb-1">Lokasi Rak</p>
                                    <p id="modalRack" class="text-sm font-semibold text-slate-800">-</p>
                                </div>
                            </div>
                            
                            <div class="flex items-start gap-3 p-4 rounded-xl bg-slate-50 border border-slate-200">
                                <div class="flex items-center justify-center w-10 h-10 rounded-lg bg-amber-100 shrink-0">
                                    <i data-lucide="info" class="text-amber-600 w-5 h-5"></i>
                                </div>
                                <div>
                                    <p class="text-xs font-bold text-slate-500 uppercase tracking-wider mb-1">Status</p>
                                    <p id="modalStatus" class="text-sm font-bold text-emerald-600">Tersedia</p>
                                </div>
                            </div>
                        </div>
                        
                        <div class="p-5 rounded-xl bg-gradient-to-br from-slate-50 to-blue-50 border-2 border-blue-100">
                            <div class="flex items-center gap-2 mb-3">
                                <i data-lucide="align-left" class="text-blue-600 w-4 h-4"></i>
                                <p class="text-sm font-bold text-slate-700 uppercase tracking-wider">Deskripsi</p>
                            </div>
                            <p id="modalDescription" class="text-sm text-slate-600 leading-relaxed">Deskripsi buku akan ditampilkan di sini...</p>
                        </div>
                    </div>
                </div>
            </div>
            
            <div class="px-8 py-6 bg-slate-50 border-t border-slate-200 flex items-center justify-between gap-3">
                <div class="flex items-center gap-2 text-sm text-slate-600">
                    <i data-lucide="info" class="w-4 h-4"></i>
                    <span>Pastikan stok tersedia sebelum meminjam</span>
                </div>
                <div class="flex items-center gap-3">
                    <div class="flex items-center gap-2">
                        <label for="modalLoanDays" class="text-sm font-medium text-slate-600">Durasi (hari)</label>
                        <select id="modalLoanDays" class="ml-2 px-3 py-2 rounded-lg border-2 border-slate-200 bg-white text-sm font-medium">
                            <?php for ($d = 1; $d <= 7; $d++): ?>
                                <option value="<?php echo $d; ?>" <?php echo $d === 7 ? 'selected' : ''; ?>><?php echo $d; ?> hari</option>
                            <?php endfor; ?>
                        </select>
                    </div>
                    <button type="button" class="px-6 py-3 rounded-xl text-sm font-bold text-slate-600 bg-white hover:bg-slate-100 border-2 border-slate-200 transition-all" data-modal-dismiss>
                        <i data-lucide="x" class="inline-block w-4 h-4 mr-2"></i>
                        Tutup
                    </button>
                    <button type="button" id="borrowBookBtn" class="px-6 py-3 rounded-xl text-sm font-bold text-white bg-gradient-to-r from-emerald-500 to-green-600 hover:from-emerald-600 hover:to-green-700 shadow-lg shadow-emerald-500/30 transition-all">
                        <i data-lucide="book-open" class="inline-block w-4 h-4 mr-2"></i>
                        Pinjam Buku
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
// JavaScript untuk halaman katalog
window.addEventListener('DOMContentLoaded', function () {
    // Ambil semua elemen DOM yang diperlukan
    const searchInput = document.getElementById('searchInput');
    const filterCategory = document.getElementById('filterCategory');
    const filterAvailability = document.getElementById('filterAvailability');
    const viewGrid = document.getElementById('viewGrid');
    const viewList = document.getElementById('viewList');
    const gridView = document.getElementById('gridView');
    const listView = document.getElementById('listView');
    const emptyState = document.getElementById('emptyState');
    const resultCount = document.getElementById('resultCount');
    const resetFilters = document.getElementById('resetFilters');
    const clearSearch = document.getElementById('clearSearch');
    const bookCards = Array.from(document.querySelectorAll('.book-card'));
    
    // Fungsi untuk toggle tampilan Grid/List - Simpan pilihan ke localStorage
    function setActiveView(view) {
        const toggles = document.querySelectorAll('.view-toggle');
        
        // Reset semua tombol toggle
        toggles.forEach(btn => {
            btn.classList.remove('bg-white', 'text-blue-600', 'shadow-sm');
            btn.classList.add('text-slate-600');
        });
        
        if (view === 'grid') {
            // Aktifkan tampilan grid
            viewGrid.classList.add('bg-white', 'text-blue-600', 'shadow-sm');
            viewGrid.classList.remove('text-slate-600');
            gridView.classList.remove('hidden');
            gridView.classList.add('grid');
            listView.classList.add('hidden');
            localStorage.setItem('catalogView', 'grid');
        } else {
            // Aktifkan tampilan list
            viewList.classList.add('bg-white', 'text-blue-600', 'shadow-sm');
            viewList.classList.remove('text-slate-600');
            listView.classList.remove('hidden');
            gridView.classList.add('hidden');
            gridView.classList.remove('grid');
            localStorage.setItem('catalogView', 'list');
        }
    }
    
    // Load tampilan yang tersimpan atau default grid
    const savedView = localStorage.getItem('catalogView') || 'grid';
    setActiveView(savedView);
    
    // Event listener untuk tombol toggle view
    viewGrid.addEventListener('click', () => setActiveView('grid'));
    viewList.addEventListener('click', () => setActiveView('list'));
    
    // Fungsi Filter & Pencarian - Filter buku berdasarkan kategori, ketersediaan, dan keyword
    function applyFilters() {
        const searchValue = searchInput.value.toLowerCase().trim();
        const categoryValue = filterCategory.value.toLowerCase();
        const availabilityValue = filterAvailability.value;
        
        let visibleCount = 0;
        
        bookCards.forEach(card => {
            const category = (card.getAttribute('data-category') || '').toLowerCase();
            const availability = card.getAttribute('data-availability') || '';
            const title = card.getAttribute('data-title') || '';
            const author = card.getAttribute('data-author') || '';
            const isbn = card.getAttribute('data-isbn') || '';
            
            const categoryMatch = !categoryValue || category === categoryValue;
            const availabilityMatch = !availabilityValue || availability === availabilityValue;
            const searchMatch = !searchValue || 
                title.includes(searchValue) || 
                author.includes(searchValue) || 
                isbn.includes(searchValue);
            
            const isVisible = categoryMatch && availabilityMatch && searchMatch;
            card.style.display = isVisible ? '' : 'none';
            if (isVisible) visibleCount++;
        });
        
        resultCount.textContent = visibleCount;
        
        if (visibleCount === 0) {
            gridView.classList.add('hidden');
            listView.classList.add('hidden');
            emptyState.classList.remove('hidden');
        } else {
            emptyState.classList.add('hidden');
            if (gridView.classList.contains('grid')) {
                gridView.classList.remove('hidden');
            } else {
                listView.classList.remove('hidden');
            }
        }
    }
    
    searchInput.addEventListener('input', applyFilters);
    filterCategory.addEventListener('change', applyFilters);
    filterAvailability.addEventListener('change', applyFilters);
    
    resetFilters.addEventListener('click', () => {
        searchInput.value = '';
        filterCategory.value = '';
        filterAvailability.value = '';
        applyFilters();
    });
    
    clearSearch.addEventListener('click', () => {
        searchInput.value = '';
        filterCategory.value = '';
        filterAvailability.value = '';
        applyFilters();
    });
    
    // Modal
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

    function openModal(button) {
        const coverPath = button.getAttribute('data-cover') || '';
        const available = parseInt(button.getAttribute('data-available') || '0');
        const bookId = button.closest('.book-card').querySelector('.detail-btn').getAttribute('data-book-id') || 
                       button.getAttribute('data-book-id');
        
        currentBookId = bookId;
        
        modalTitle.textContent = button.getAttribute('data-title') || 'Detail Buku';
        modalAuthor.textContent = button.getAttribute('data-author') || '-';
        modalIsbn.textContent = button.getAttribute('data-isbn') || '-';
        modalCategory.textContent = button.getAttribute('data-category') || '-';
        modalRack.textContent = button.getAttribute('data-rack') || '-';
        modalDescription.textContent = button.getAttribute('data-description') || 'Belum ada deskripsi.';
        modalTotal.textContent = button.getAttribute('data-total') || '0';
        modalAvailable.textContent = available;
        modalBorrowed.textContent = button.getAttribute('data-borrowed') || '0';
        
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

        if (coverPath) {
            modalCover.innerHTML = '<img src="' + coverPath + '" alt="Cover" class="absolute inset-0 w-full h-full object-cover">';
        } else {
            modalCover.innerHTML = '<div class="absolute inset-0 flex items-center justify-center"><i data-lucide="book" class="text-slate-300 text-6xl w-16 h-16"></i></div>';
        }
        
        // Reinitialize Lucide icons after dynamic content update
        lucide.createIcons();

        modal.classList.remove('hidden');
        document.body.classList.add('overflow-hidden');
    }

    function closeModal() {
        modal.classList.add('hidden');
        document.body.classList.remove('overflow-hidden');
    }

    document.querySelectorAll('.detail-btn').forEach(button => {
        button.addEventListener('click', () => openModal(button));
    });
    
    document.querySelectorAll('[data-modal-dismiss]').forEach(element => {
        element.addEventListener('click', closeModal);
    });
    
    // Handler untuk tombol Pinjam Buku - Kirim AJAX request untuk peminjaman
    borrowBookBtn.addEventListener('click', function() {
        if (!currentBookId) {
            alert('ID buku tidak ditemukan.');
            return;
        }
        
        // Konfirmasi peminjaman
        if (confirm('Apakah Anda yakin ingin meminjam buku ini?')) {
            const originalText = this.innerHTML;
            this.disabled = true;
            this.innerHTML = '<i data-lucide="loader-2" class="inline-block w-4 h-4 mr-2 animate-spin"></i>Memproses...';
            lucide.createIcons(); // Reinitialize for spinner icon
            
            // Siapkan data form untuk dikirim
            const formData = new FormData();
            formData.append('action', 'borrow_book');
            formData.append('book_id', currentBookId);
            formData.append('csrf_token', '<?php echo $csrfToken; ?>');
            // Ambil durasi peminjaman dari selector modal (1..7 hari)
            const loanDaysEl = document.getElementById('modalLoanDays');
            const loanDays = loanDaysEl ? loanDaysEl.value : '7';
            formData.append('loan_days', loanDays);
            
            // Kirim AJAX request ke server
            fetch('catalog.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    // Berhasil - Tutup modal dan reload halaman
                    alert(data.message);
                    closeModal();
                    location.reload(); // Reload untuk update ketersediaan buku
                } else {
                    // Gagal - Tampilkan pesan error
                    alert(data.message);
                    this.disabled = false;
                    this.innerHTML = originalText;
                }
            })
            .catch(error => {
                // Error network atau server
                console.error('Error:', error);
                alert('Terjadi kesalahan. Silakan coba lagi.');
                this.disabled = false;
                this.innerHTML = originalText;
            });
        }
    });
});
</script>

<?php
render_footer(false, [], $flash, [], []);
?>
