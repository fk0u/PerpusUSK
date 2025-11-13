<?php
/**
 * Dashboard Petugas - Modern UI
 * Halaman utama untuk staff perpustakaan
 * (c) 2025
 */

declare(strict_types=1);

require_once __DIR__ . '/../includes/init.php';
require_once __DIR__ . '/../includes/layout.php';
require_once __DIR__ . '/../includes/frontend/components.php';
require_once __DIR__ . '/../includes/book_service.php';
require_once __DIR__ . '/../includes/loan_service.php';
require_once __DIR__ . '/../includes/report_service.php';
require_once __DIR__ . '/../includes/announcement_service.php';

// Validasi login sebagai petugas
require_login('petugas');

$user = current_user();
$csrfToken = sanitize(ensure_csrf_token());
$flash = get_flash();

// Ambil data dari service functions
$bookData = handle_book_actions($pdo);
$loanData = handle_staff_loans($pdo);
$summary = get_library_summary($pdo);
$announcementData = handle_announcement_actions($pdo, (int)$user['id']);

// Extract statistics dari service
$summaryStats = array_merge([
    'total_books' => 0,
    'total_copies' => 0,
    'active_loans' => 0,
    'overdue_loans' => 0,
    'total_fines' => 0,
], $summary);

$loanStats = $loanData['stats'] ?? [
    'requested' => 0, 
    'overdue' => 0, 
    'total_fines' => 0
];

// Hitung statistik tambahan
$pendingRequests = $loanStats['requested'] ?? 0;
$activeLoans = $summaryStats['active_loans'] ?? 0;
$overdueLoans = $summaryStats['overdue_loans'] ?? 0;
$totalFines = $summaryStats['total_fines'] ?? 0;
$totalBooks = $summaryStats['total_books'] ?? 0;
$totalCopies = $summaryStats['total_copies'] ?? 0;

// Recent requests (5 terbaru dari loans)
$recentRequests = array_slice($loanData['loans'] ?? [], 0, 5);

// Recent books (5 terbaru)
$recentBooks = array_slice($bookData['books'] ?? [], 0, 5);

// Notifications
$notifications = [];
if (!empty($bookData['message'])) {
    $type = stripos($bookData['message'], 'gagal') !== false ? 'error' : 'success';
    $notifications[] = ['type' => $type, 'text' => $bookData['message']];
}
if (!empty($loanData['message'])) {
    $notifications[] = ['type' => 'success', 'text' => $loanData['message']];
}
if (!empty($announcementData['message'])) {
    $notifications[] = ['type' => 'success', 'text' => $announcementData['message']];
}

// Konfigurasi navigasi
$navConfig = build_staff_nav_config('dashboard', $user);

render_header('Dashboard Petugas', true);
render_app_shell_open($navConfig, [
    'title' => 'Dashboard Petugas',
    'subtitle' => 'Selamat datang, ' . sanitize($user['name']) . ' 👋 Pantau aktivitas perpustakaan secara real-time',
    'meta' => [
        ['icon' => 'clock', 'text' => 'Pending: ' . $pendingRequests],
        ['icon' => 'book-open', 'text' => 'Aktif: ' . $activeLoans],
        ['icon' => 'exclamation-triangle', 'text' => 'Terlambat: ' . $overdueLoans],
    ],
]);
?>

<div class="absolute inset-0 bg-gradient-to-br from-slate-50 via-blue-50/30 to-purple-50/20 -z-10"></div>

<div class="mx-auto max-w-7xl space-y-6 px-4 sm:px-6 lg:px-8 py-6">

    <?php if ($flash): ?>
        <div class="rounded-2xl p-5 shadow-lg border-2 <?php echo $flash['type'] === 'success' ? 'bg-emerald-50 border-emerald-200 text-emerald-800' : 'bg-rose-50 border-rose-200 text-rose-800'; ?>">
            <div class="flex items-center gap-3">
                <i data-lucide="<?php echo $flash['type'] === 'success' ? 'circle-check' : 'circle-alert'; ?>" class="w-5 h-5"></i>
                <p class="font-semibold"><?php echo sanitize($flash['message']); ?></p>
            </div>
        </div>
    <?php endif; ?>

    <!-- Statistics Cards - Modern Design System yang sama dengan Dashboard Pengunjung -->
    <section class="grid gap-5 sm:grid-cols-2 xl:grid-cols-3 mb-8">
        <!-- Card 1: Permintaan Baru -->
        <div class="relative overflow-hidden rounded-2xl bg-white p-6 shadow-lg shadow-blue-100/50 border border-blue-100/50 transition-all hover:shadow-xl hover:-translate-y-1">
            <div class="absolute top-0 right-0 w-32 h-32 bg-gradient-to-br from-blue-400/10 to-blue-600/10 rounded-full -mr-16 -mt-16"></div>
            <div class="relative">
                <div class="flex items-center justify-between mb-3">
                    <div class="flex items-center justify-center w-12 h-12 rounded-xl bg-gradient-to-br from-blue-500 to-blue-600 shadow-lg shadow-blue-500/30">
                        <i data-lucide="inbox" class="text-white w-5 h-5"></i>
                    </div>
                </div>
                <div class="space-y-1">
                    <p class="text-sm font-medium text-slate-500 uppercase tracking-wider">Permintaan Baru</p>
                    <p class="text-3xl font-bold text-slate-800"><?php echo number_format($pendingRequests); ?></p>
                    <p class="text-xs text-slate-500 mt-1">Menunggu persetujuan</p>
                </div>
            </div>
        </div>

        <!-- Card 2: Peminjaman Aktif -->
        <div class="relative overflow-hidden rounded-2xl bg-white p-6 shadow-lg shadow-emerald-100/50 border border-emerald-100/50 transition-all hover:shadow-xl hover:-translate-y-1">
            <div class="absolute top-0 right-0 w-32 h-32 bg-gradient-to-br from-emerald-400/10 to-emerald-600/10 rounded-full -mr-16 -mt-16"></div>
            <div class="relative">
                <div class="flex items-center justify-between mb-3">
                    <div class="flex items-center justify-center w-12 h-12 rounded-xl bg-gradient-to-br from-emerald-500 to-emerald-600 shadow-lg shadow-emerald-500/30">
                        <i data-lucide="book-open" class="text-white w-5 h-5"></i>
                    </div>
                </div>
                <div class="space-y-1">
                    <p class="text-sm font-medium text-slate-500 uppercase tracking-wider">Peminjaman Aktif</p>
                    <p class="text-3xl font-bold text-slate-800"><?php echo number_format($activeLoans); ?></p>
                    <p class="text-xs text-slate-500 mt-1">Sedang dipinjam</p>
                </div>
            </div>
        </div>

        <!-- Card 3: Terlambat -->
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
                    <p class="text-3xl font-bold text-slate-800"><?php echo number_format($overdueLoans); ?></p>
                    <p class="text-xs text-slate-500 mt-1">Perlu tindak lanjut</p>
                </div>
            </div>
        </div>

        <!-- Card 4: Total Buku -->
        <div class="relative overflow-hidden rounded-2xl bg-white p-6 shadow-lg shadow-purple-100/50 border border-purple-100/50 transition-all hover:shadow-xl hover:-translate-y-1">
            <div class="absolute top-0 right-0 w-32 h-32 bg-gradient-to-br from-purple-400/10 to-purple-600/10 rounded-full -mr-16 -mt-16"></div>
            <div class="relative">
                <div class="flex items-center justify-between mb-3">
                    <div class="flex items-center justify-center w-12 h-12 rounded-xl bg-gradient-to-br from-purple-500 to-purple-600 shadow-lg shadow-purple-500/30">
                        <i data-lucide="library" class="text-white w-5 h-5"></i>
                    </div>
                </div>
                <div class="space-y-1">
                    <p class="text-sm font-medium text-slate-500 uppercase tracking-wider">Total Buku</p>
                    <p class="text-3xl font-bold text-slate-800"><?php echo number_format($totalBooks); ?></p>
                    <p class="text-xs text-slate-500 mt-1">Judul unik</p>
                </div>
            </div>
        </div>

        <!-- Card 5: Total Salinan -->
        <div class="relative overflow-hidden rounded-2xl bg-white p-6 shadow-lg shadow-amber-100/50 border border-amber-100/50 transition-all hover:shadow-xl hover:-translate-y-1">
            <div class="absolute top-0 right-0 w-32 h-32 bg-gradient-to-br from-amber-400/10 to-amber-600/10 rounded-full -mr-16 -mt-16"></div>
            <div class="relative">
                <div class="flex items-center justify-between mb-3">
                    <div class="flex items-center justify-center w-12 h-12 rounded-xl bg-gradient-to-br from-amber-500 to-amber-600 shadow-lg shadow-amber-500/30">
                        <i data-lucide="layers" class="text-white w-5 h-5"></i>
                    </div>
                </div>
                <div class="space-y-1">
                    <p class="text-sm font-medium text-slate-500 uppercase tracking-wider">Total Salinan</p>
                    <p class="text-3xl font-bold text-slate-800"><?php echo number_format($totalCopies); ?></p>
                    <p class="text-xs text-slate-500 mt-1">Unit fisik</p>
                </div>
            </div>
        </div>

        <!-- Card 6: Total Denda -->
        <div class="relative overflow-hidden rounded-2xl bg-gradient-to-br from-rose-500 to-pink-600 p-6 shadow-lg shadow-rose-500/30 border border-rose-400/50 transition-all hover:shadow-xl hover:-translate-y-1">
            <div class="absolute top-0 right-0 w-32 h-32 bg-white/10 rounded-full -mr-16 -mt-16"></div>
            <div class="relative">
                <div class="flex items-center justify-between mb-3">
                    <div class="flex items-center justify-center w-12 h-12 rounded-xl bg-white/20 backdrop-blur-sm shadow-lg">
                        <i data-lucide="banknote" class="text-white w-5 h-5"></i>
                    </div>
                </div>
                <div class="space-y-1">
                    <p class="text-sm font-medium text-rose-100 uppercase tracking-wider">Total Denda</p>
                    <p class="text-3xl font-bold text-white">Rp <?php echo number_format($totalFines, 0, ',', '.'); ?></p>
                    <p class="text-xs text-rose-100 mt-1">Denda terkumpul</p>
                </div>
            </div>
        </div>
    </section>

        <!-- Content Grid -->
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
            <!-- Recent Requests -->
            <div class="bg-white rounded-2xl shadow-lg p-6">
                <div class="flex items-center justify-between mb-6">
                    <h2 class="text-xl font-bold text-slate-800">
                        <i data-lucide="clock" class="inline-block mr-2 text-blue-600 w-5 h-5"></i>Permintaan Terbaru
                    </h2>
                    <a href="kelola_peminjaman.php" class="text-blue-600 hover:text-blue-700 font-medium text-sm">
                        Lihat Semua <i data-lucide="arrow-right" class="inline-block ml-1 w-4 h-4"></i>
                    </a>
                </div>
                
                <?php if (empty($recentRequests)): ?>
                    <div class="text-center py-12 text-slate-500">
                        <i data-lucide="inbox" class="w-20 h-20 mb-4 opacity-30 mx-auto"></i>
                        <p>Belum ada permintaan peminjaman</p>
                    </div>
                <?php else: ?>
                    <div class="space-y-3">
                        <?php foreach ($recentRequests as $req): ?>
                            <div class="border border-slate-200 rounded-xl p-4 hover:shadow-md transition-shadow">
                                <div class="flex items-start justify-between">
                                    <div class="flex-1">
                                        <h4 class="font-semibold text-slate-800 mb-1"><?php echo sanitize($req['book_title']); ?></h4>
                                        <p class="text-sm text-slate-600 mb-2">
                                            <i data-lucide="user" class="inline-block mr-1 w-4 h-4"></i><?php echo sanitize($req['user_name']); ?>
                                        </p>
                                        <?php
                                        $statusColors = [
                                            'requested' => 'bg-blue-100 text-blue-700',
                                            'approved' => 'bg-emerald-100 text-emerald-700',
                                            'returned' => 'bg-slate-100 text-slate-700',
                                            'rejected' => 'bg-red-100 text-red-700'
                                        ];
                                        $statusLabels = [
                                            'requested' => 'Menunggu',
                                            'approved' => 'Disetujui',
                                            'returned' => 'Dikembalikan',
                                            'rejected' => 'Ditolak'
                                        ];
                                        $statusClass = $statusColors[$req['status']] ?? 'bg-slate-100 text-slate-700';
                                        $statusLabel = $statusLabels[$req['status']] ?? $req['status'];
                                        ?>
                                        <span class="px-3 py-1 rounded-full text-xs font-medium <?php echo $statusClass; ?>">
                                            <?php echo $statusLabel; ?>
                                        </span>
                                    </div>
                                    <div class="text-right text-xs text-slate-500">
                                        <?php echo date('d/m/Y', strtotime($req['created_at'])); ?>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>

            <!-- Recent Books -->
            <div class="bg-white rounded-2xl shadow-lg p-6">
                <div class="flex items-center justify-between mb-6">
                    <h2 class="text-xl font-bold text-slate-800">
                        <i data-lucide="book" class="inline-block mr-2 text-purple-600 w-5 h-5"></i>Buku Terbaru
                    </h2>
                    <a href="book_crud.php" class="text-purple-600 hover:text-purple-700 font-medium text-sm">
                        Lihat Semua <i data-lucide="arrow-right" class="inline-block ml-1 w-4 h-4"></i>
                    </a>
                </div>
                
                <?php if (empty($recentBooks)): ?>
                    <div class="text-center py-12 text-slate-500">
                        <i data-lucide="book" class="w-20 h-20 mb-4 opacity-30 mx-auto"></i>
                        <p>Belum ada buku</p>
                    </div>
                <?php else: ?>
                    <div class="space-y-3">
                        <?php foreach ($recentBooks as $book): ?>
                            <div class="border border-slate-200 rounded-xl p-4 hover:shadow-md transition-shadow">
                                <div class="flex items-start gap-4">
                                    <?php if (!empty($book['cover_path'])): ?>
                                        <img src="<?php echo sanitize($book['cover_path']); ?>" 
                                             alt="Cover" 
                                             class="w-12 h-16 object-cover rounded-lg shadow-sm">
                                    <?php else: ?>
                                        <div class="w-12 h-16 bg-gradient-to-br from-slate-200 to-slate-300 rounded-lg flex items-center justify-center">
                                            <i data-lucide="book" class="text-slate-400 w-6 h-6"></i>
                                        </div>
                                    <?php endif; ?>
                                    
                                    <div class="flex-1">
                                        <h4 class="font-semibold text-slate-800 mb-1"><?php echo sanitize($book['title']); ?></h4>
                                        <p class="text-sm text-slate-600 mb-2">
                                            <i data-lucide="user" class="inline-block mr-1 w-4 h-4"></i><?php echo sanitize($book['author']); ?>
                                        </p>
                                        <div class="flex items-center gap-3 text-xs text-slate-500">
                                            <span>
                                                <i data-lucide="tag" class="inline-block mr-1 w-3 h-3"></i><?php echo sanitize($book['category_name'] ?? 'Tanpa Kategori'); ?>
                                            </span>
                                            <span>
                                                <i data-lucide="copy" class="inline-block mr-1 w-3 h-3"></i><?php echo $book['total_copies']; ?> salinan
                                            </span>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- Quick Actions -->
        <div class="mt-8 bg-white rounded-2xl shadow-lg p-6">
            <h2 class="text-xl font-bold text-slate-800 mb-6">
                <i data-lucide="zap" class="inline-block mr-2 text-amber-600 w-5 h-5"></i>Aksi Cepat
            </h2>
            <div class="grid grid-cols-2 md:grid-cols-4 gap-4">
                <a href="kelola_peminjaman.php" class="group p-4 border-2 border-slate-200 rounded-xl hover:border-blue-500 hover:bg-blue-50 transition-all text-center">
                    <div class="w-12 h-12 mx-auto mb-3 bg-blue-100 group-hover:bg-blue-200 rounded-xl flex items-center justify-center transition-colors">
                        <i data-lucide="list-checks" class="text-blue-600 w-6 h-6"></i>
                    </div>
                    <p class="font-medium text-slate-700 group-hover:text-blue-700">Kelola Peminjaman</p>
                </a>
                
                <a href="book_crud.php" class="group p-4 border-2 border-slate-200 rounded-xl hover:border-purple-500 hover:bg-purple-50 transition-all text-center">
                    <div class="w-12 h-12 mx-auto mb-3 bg-purple-100 group-hover:bg-purple-200 rounded-xl flex items-center justify-center transition-colors">
                        <i data-lucide="library" class="text-purple-600 w-6 h-6"></i>
                    </div>
                    <p class="font-medium text-slate-700 group-hover:text-purple-700">Kelola Buku</p>
                </a>
                
                <a href="inventory.php" class="group p-4 border-2 border-slate-200 rounded-xl hover:border-emerald-500 hover:bg-emerald-50 transition-all text-center">
                    <div class="w-12 h-12 mx-auto mb-3 bg-emerald-100 group-hover:bg-emerald-200 rounded-xl flex items-center justify-center transition-colors">
                        <i data-lucide="warehouse" class="text-emerald-600 w-6 h-6"></i>
                    </div>
                    <p class="font-medium text-slate-700 group-hover:text-emerald-700">Inventaris</p>
                </a>
                
                <a href="users.php" class="group p-4 border-2 border-slate-200 rounded-xl hover:border-amber-500 hover:bg-amber-50 transition-all text-center">
                    <div class="w-12 h-12 mx-auto mb-3 bg-amber-100 group-hover:bg-amber-200 rounded-xl flex items-center justify-center transition-colors">
                        <i data-lucide="users" class="text-amber-600 w-6 h-6"></i>
                    </div>
                    <p class="font-medium text-slate-700 group-hover:text-amber-700">Kelola Anggota</p>
                </a>
                
                <a href="categories.php" class="group p-4 border-2 border-slate-200 rounded-xl hover:border-rose-500 hover:bg-rose-50 transition-all text-center">
                    <div class="w-12 h-12 mx-auto mb-3 bg-rose-100 group-hover:bg-rose-200 rounded-xl flex items-center justify-center transition-colors">
                        <i data-lucide="tag" class="text-rose-600 w-6 h-6"></i>
                    </div>
                    <p class="font-medium text-slate-700 group-hover:text-rose-700">Kategori</p>
                </a>
                
                <a href="racks.php" class="group p-4 border-2 border-slate-200 rounded-xl hover:border-cyan-500 hover:bg-cyan-50 transition-all text-center">
                    <div class="w-12 h-12 mx-auto mb-3 bg-cyan-100 group-hover:bg-cyan-200 rounded-xl flex items-center justify-center transition-colors">
                        <i data-lucide="grid-3x3" class="text-cyan-600 w-6 h-6"></i>
                    </div>
                    <p class="font-medium text-slate-700 group-hover:text-cyan-700">Rak</p>
                </a>
                
                <a href="settings.php" class="group p-4 border-2 border-slate-200 rounded-xl hover:border-indigo-500 hover:bg-indigo-50 transition-all text-center">
                    <div class="w-12 h-12 mx-auto mb-3 bg-indigo-100 group-hover:bg-indigo-200 rounded-xl flex items-center justify-center transition-colors">
                        <i data-lucide="settings" class="text-indigo-600 w-6 h-6"></i>
                    </div>
                    <p class="font-medium text-slate-700 group-hover:text-indigo-700">Pengaturan</p>
                </a>
                
                <a href="laporan.php" class="group p-4 border-2 border-slate-200 rounded-xl hover:border-orange-500 hover:bg-orange-50 transition-all text-center">
                    <div class="w-12 h-12 mx-auto mb-3 bg-orange-100 group-hover:bg-orange-200 rounded-xl flex items-center justify-center transition-colors">
                        <i data-lucide="bar-chart-3" class="text-orange-600 w-6 h-6"></i>
                    </div>
                    <p class="font-medium text-slate-700 group-hover:text-orange-700">Laporan</p>
                </a>
            </div>
        </div>
</div>

<?php 
render_app_shell_close();
render_footer(false, [], $flash, array_merge($bookData['errors'] ?? [], $loanData['errors'] ?? []), $notifications);
?>
