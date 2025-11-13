<?php
/**
 * History Page - Loan History & Return Requests
 * Simple Library Web App
 * (c) Al-Ghani Desta Setyawan - 13 November 2025
 */

declare(strict_types=1);

require_once __DIR__ . '/../includes/init.php';
require_once __DIR__ . '/../includes/layout.php';
require_once __DIR__ . '/../includes/frontend/components.php';
require_once __DIR__ . '/../includes/loan_service.php';

require_login();
$user = current_user();
if ($user['role'] === 'petugas') {
    redirect('dashboard_petugas.php');
}

// Ambil semua riwayat peminjaman termasuk yang sedang diajukan
$stmt = $pdo->prepare("
    SELECT 
        br.id, br.created_at AS loan_date, br.due_date, br.returned_at AS return_date, 
        br.status, br.fine_amount AS fine, br.notes,
        b.id AS book_id, b.title AS book_title, b.author, b.isbn, b.cover_path,
        c.name AS category_name,
        -- Hitung overdue_days berdasarkan kondisi:
        -- Jika sudah dikembalikan: hitung dari due_date ke returned_at
        -- Jika belum dikembalikan: hitung dari due_date ke hari ini
        CASE 
            WHEN br.returned_at IS NOT NULL THEN DATEDIFF(br.returned_at, br.due_date)
            ELSE DATEDIFF(CURDATE(), br.due_date)
        END AS overdue_days
    FROM borrow_requests br
    INNER JOIN books b ON br.book_id = b.id
    LEFT JOIN categories c ON b.category_id = c.id
    WHERE br.user_id = ? AND br.status IN ('approved', 'returned')
    ORDER BY br.created_at DESC, br.id DESC
");
$stmt->execute([$user['id']]);
$loans = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Hitung statistik
$totalLoans = count($loans);
$activeLoans = count(array_filter($loans, fn($l) => $l['status'] === 'approved' && empty($l['return_date'])));
$completedLoans = count(array_filter($loans, fn($l) => $l['status'] === 'returned' || !empty($l['return_date'])));
$overdueLoans = count(array_filter($loans, fn($l) => $l['status'] === 'approved' && empty($l['return_date']) && (int)$l['overdue_days'] > 0));

// Hitung total denda dengan benar:
// 1. Denda dari buku yang sudah dikembalikan (ambil dari fine database)
// 2. Denda dari buku yang masih dipinjam dan terlambat (hitung real-time)
$finePerDay = app_setting_int('fine_per_day', 2000);
$totalFines = 0;

foreach ($loans as $loan) {
    if (!empty($loan['return_date'])) {
        // Buku sudah dikembalikan, gunakan denda yang tersimpan
        $totalFines += (float)$loan['fine'];
    } elseif ($loan['status'] === 'approved' && empty($loan['return_date']) && (int)$loan['overdue_days'] > 0) {
        // Buku belum dikembalikan dan terlambat, hitung real-time
        $totalFines += max(0, (int)$loan['overdue_days']) * $finePerDay;
    }
}

$flash = get_flash();
$csrfToken = sanitize(ensure_csrf_token());

// Render header dengan sidebar
render_header('Riwayat Peminjaman', true);

$navConfig = build_user_nav_config('history', $user, [
    'brand' => 'Riwayat Peminjaman',
    'brand_url' => 'history_pengunjung.php',
    'user_caption' => 'Anggota Perpustakaan',
    'menu_id' => 'history-navigation',
]);

render_app_shell_open($navConfig, [
    'title' => 'Riwayat Peminjaman',
    'subtitle' => 'Kelola riwayat peminjaman buku dan ajukan pengembalian',
    'meta' => [
        ['icon' => 'clock', 'text' => 'Total: ' . $totalLoans . ' peminjaman'],
        ['icon' => 'book-open', 'text' => 'Aktif: ' . $activeLoans],
    ],
]);
?>

<div class="absolute inset-0 bg-gradient-to-br from-purple-50 via-pink-50 to-rose-50 -z-10"></div>

<div class="mx-auto max-w-7xl space-y-6 px-4 sm:px-6 lg:px-8 py-6">
    
    <?php if ($flash): ?>
        <div class="rounded-2xl p-5 shadow-lg border-2 <?php echo $flash['type'] === 'success' ? 'bg-emerald-50 border-emerald-200 text-emerald-800' : 'bg-rose-50 border-rose-200 text-rose-800'; ?>">
            <div class="flex items-center gap-3">
                <i data-lucide="<?php echo $flash['type'] === 'success' ? 'circle-check' : 'circle-alert'; ?>" class="text-xl w-5 h-5"></i>
                <p class="font-semibold"><?php echo sanitize($flash['message']); ?></p>
            </div>
        </div>
    <?php endif; ?>
    
    <!-- Statistics Cards - Kartu statistik peminjaman -->
    <div class="grid gap-6 sm:grid-cols-2 lg:grid-cols-4">
        <!-- Total Peminjaman -->
        <div class="group relative overflow-hidden rounded-2xl bg-gradient-to-br from-blue-500 to-blue-600 p-6 shadow-xl shadow-blue-500/20 transition-all hover:shadow-2xl hover:shadow-blue-500/30 hover:-translate-y-1">
            <div class="absolute -right-6 -top-6 h-24 w-24 rounded-full bg-white/10"></div>
            <div class="relative">
                <div class="mb-3 flex items-center justify-between">
                    <div class="flex items-center justify-center rounded-xl bg-white/20 p-3 backdrop-blur-sm">
                        <i data-lucide="bookmark" class="text-2xl text-white w-6 h-6"></i>
                    </div>
                    <i data-lucide="trending-up" class="text-white/40 text-xl w-5 h-5"></i>
                </div>
                <p class="text-3xl font-bold text-white"><?php echo $totalLoans; ?></p>
                <p class="mt-1 text-sm font-medium text-blue-100">Total Peminjaman</p>
            </div>
        </div>
        
        <!-- Sedang Dipinjam -->
        <div class="group relative overflow-hidden rounded-2xl bg-gradient-to-br from-emerald-500 to-green-600 p-6 shadow-xl shadow-emerald-500/20 transition-all hover:shadow-2xl hover:shadow-emerald-500/30 hover:-translate-y-1">
            <div class="absolute -right-6 -top-6 h-24 w-24 rounded-full bg-white/10"></div>
            <div class="relative">
                <div class="mb-3 flex items-center justify-between">
                    <div class="flex items-center justify-center rounded-xl bg-white/20 p-3 backdrop-blur-sm">
                        <i data-lucide="book-open" class="text-2xl text-white w-6 h-6"></i>
                    </div>
                    <i data-lucide="circle-check" class="text-white/40 text-xl w-5 h-5"></i>
                </div>
                <p class="text-3xl font-bold text-white"><?php echo $activeLoans; ?></p>
                <p class="mt-1 text-sm font-medium text-emerald-100">Sedang Dipinjam</p>
            </div>
        </div>
        
        <!-- Sudah Dikembalikan -->
        <div class="group relative overflow-hidden rounded-2xl bg-gradient-to-br from-purple-500 to-purple-600 p-6 shadow-xl shadow-purple-500/20 transition-all hover:shadow-2xl hover:shadow-purple-500/30 hover:-translate-y-1">
            <div class="absolute -right-6 -top-6 h-24 w-24 rounded-full bg-white/10"></div>
            <div class="relative">
                <div class="mb-3 flex items-center justify-between">
                    <div class="flex items-center justify-center rounded-xl bg-white/20 p-3 backdrop-blur-sm">
                        <i data-lucide="circle-check" class="text-2xl text-white w-6 h-6"></i>
                    </div>
                    <i data-lucide="check-check" class="text-white/40 text-xl w-5 h-5"></i>
                </div>
                <p class="text-3xl font-bold text-white"><?php echo $completedLoans; ?></p>
                <p class="mt-1 text-sm font-medium text-purple-100">Sudah Dikembalikan</p>
            </div>
        </div>
        
        <!-- Terlambat -->
        <div class="group relative overflow-hidden rounded-2xl bg-gradient-to-br from-rose-500 to-rose-600 p-6 shadow-xl shadow-rose-500/20 transition-all hover:shadow-2xl hover:shadow-rose-500/30 hover:-translate-y-1">
            <div class="absolute -right-6 -top-6 h-24 w-24 rounded-full bg-white/10"></div>
            <div class="relative">
                <div class="mb-3 flex items-center justify-between">
                    <div class="flex items-center justify-center rounded-xl bg-white/20 p-3 backdrop-blur-sm">
                        <i data-lucide="alert-triangle" class="text-2xl text-white w-6 h-6"></i>
                    </div>
                    <i data-lucide="calendar-x" class="text-white/40 text-xl w-5 h-5"></i>
                </div>
                <p class="text-3xl font-bold text-white"><?php echo $overdueLoans; ?></p>
                <p class="mt-1 text-sm font-medium text-rose-100">Terlambat</p>
            </div>
        </div>
    </div>
    
    <?php if ($totalFines > 0): ?>
    <div class="rounded-2xl bg-gradient-to-r from-amber-500 to-orange-600 p-6 shadow-xl shadow-amber-500/30 border-2 border-amber-300">
        <div class="flex items-center justify-between">
            <div class="flex items-center gap-4">
                <div class="flex items-center justify-center w-14 h-14 rounded-xl bg-white/20 backdrop-blur-sm">
                    <i data-lucide="coins" class="text-white text-2xl w-7 h-7"></i>
                </div>
                <div>
                    <p class="text-sm font-bold text-amber-100 uppercase tracking-wider">Total Denda</p>
                    <p class="text-3xl font-bold text-white">Rp <?php echo number_format($totalFines, 0, ',', '.'); ?></p>
                </div>
            </div>
            <div class="text-right">
                <p class="text-sm text-amber-100">Segera lunasi denda Anda</p>
                <p class="text-xs text-white/80 mt-1">Hubungi petugas perpustakaan</p>
            </div>
        </div>
    </div>
    <?php endif; ?>
    
    <!-- Filter & Actions - Tombol filter dan aksi -->
    <section class="rounded-2xl bg-white p-6 shadow-xl shadow-purple-500/10 border-2 border-purple-100">
        <div class="flex flex-col lg:flex-row items-start lg:items-center justify-between gap-4">
            <div class="flex-1 flex flex-wrap gap-3">
                <!-- Tombol Filter Semua -->
                <button class="filter-btn active px-4 py-2.5 rounded-xl text-sm font-bold transition-all border-2" data-filter="all">
                    <i data-lucide="list" class="inline-block w-4 h-4 mr-1.5"></i>
                    Semua (<?php echo $totalLoans; ?>)
                </button>
                <!-- Tombol Filter Dipinjam -->
                <button class="filter-btn px-4 py-2.5 rounded-xl text-sm font-bold transition-all border-2" data-filter="borrowed">
                    <i data-lucide="book-open" class="inline-block w-4 h-4 mr-1.5"></i>
                    Dipinjam (<?php echo $activeLoans; ?>)
                </button>
                <!-- Tombol Filter Dikembalikan -->
                <button class="filter-btn px-4 py-2.5 rounded-xl text-sm font-bold transition-all border-2" data-filter="returned">
                    <i data-lucide="circle-check" class="inline-block w-4 h-4 mr-1.5"></i>
                    Dikembalikan (<?php echo $completedLoans; ?>)
                </button>
                <!-- Tombol Filter Terlambat -->
                <button class="filter-btn px-4 py-2.5 rounded-xl text-sm font-bold transition-all border-2" data-filter="overdue">
                    <i data-lucide="alert-triangle" class="inline-block w-4 h-4 mr-1.5"></i>
                    Terlambat (<?php echo $overdueLoans; ?>)
                </button>
            </div>
            
            <div class="flex gap-3">
                <button id="downloadCSV" class="inline-flex items-center gap-2 px-5 py-2.5 text-sm font-bold text-emerald-700 bg-emerald-50 hover:bg-emerald-100 rounded-xl border-2 border-emerald-200 transition-all shadow-sm hover:shadow-md">
                    <i data-lucide="file-spreadsheet" class="w-4 h-4"></i>
                    Download CSV
                </button>
            </div>
        </div>
    </section>
    
    <!-- Loan History Table -->
    <section class="rounded-2xl bg-white shadow-xl shadow-purple-500/10 border-2 border-purple-100 overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full">
                <thead>
                    <tr class="bg-gradient-to-r from-purple-600 to-pink-600">
                        <th class="px-6 py-4 text-left text-xs font-bold text-white uppercase tracking-wider">Buku</th>
                        <th class="px-6 py-4 text-left text-xs font-bold text-white uppercase tracking-wider">Tanggal Pinjam</th>
                        <th class="px-6 py-4 text-left text-xs font-bold text-white uppercase tracking-wider">Jatuh Tempo</th>
                        <th class="px-6 py-4 text-left text-xs font-bold text-white uppercase tracking-wider">Pengembalian</th>
                        <th class="px-6 py-4 text-left text-xs font-bold text-white uppercase tracking-wider">Status</th>
                        <th class="px-6 py-4 text-left text-xs font-bold text-white uppercase tracking-wider">Denda</th>
                        <th class="px-6 py-4 text-center text-xs font-bold text-white uppercase tracking-wider">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y-2 divide-purple-100">
                    <?php if (empty($loans)): ?>
                        <tr>
                            <td colspan="7" class="px-6 py-12 text-center">
                                <div class="flex flex-col items-center gap-4">
                                    <div class="flex items-center justify-center w-20 h-20 rounded-full bg-purple-100">
                                        <i data-lucide="book-open" class="text-purple-400 text-3xl w-8 h-8"></i>
                                    </div>
                                    <div>
                                        <p class="text-lg font-bold text-slate-700">Belum ada riwayat peminjaman</p>
                                        <p class="text-sm text-slate-500 mt-1">Mulai pinjam buku dari katalog</p>
                                    </div>
                                    <a href="catalog.php" class="inline-flex items-center gap-2 px-6 py-3 text-sm font-bold text-white bg-gradient-to-r from-purple-500 to-pink-600 hover:from-purple-600 hover:to-pink-700 rounded-xl shadow-lg transition-all">
                                        <i data-lucide="library" class="w-4 h-4"></i>
                                        Lihat Katalog
                                    </a>
                                </div>
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($loans as $loan): ?>
                            <?php
                                // Tentukan status dan kondisi peminjaman
                                $status = $loan['status'];
                                $overdueDays = (int)$loan['overdue_days'];
                                $isReturned = $status === 'returned' || !empty($loan['return_date']);
                                $isActive = $status === 'approved' && empty($loan['return_date']);
                                $isOverdue = $isActive && $overdueDays > 0;
                                
                                // Hitung denda dengan benar:
                                // - Jika sudah dikembalikan: gunakan fine_amount dari database (fixed amount)
                                // - Jika belum dikembalikan dan terlambat: hitung real-time dari overdue_days
                                // - Jika belum terlambat: denda = 0
                                if ($isReturned) {
                                    // Buku sudah dikembalikan, gunakan denda yang tersimpan di database
                                    $currentFine = (float)$loan['fine'];
                                } elseif ($isActive && $overdueDays > 0) {
                                    // Buku belum dikembalikan dan terlambat, hitung real-time
                                    $currentFine = max(0, $overdueDays) * $finePerDay;
                                } else {
                                    // Tidak ada denda
                                    $currentFine = 0;
                                }
                                
                                // Tentukan data-status untuk filter JavaScript
                                $dataStatus = $isActive ? 'borrowed' : 'returned';
                            ?>
                            <tr class="loan-row hover:bg-purple-50/50 transition-colors" 
                                data-status="<?php echo $dataStatus; ?>"
                                data-overdue="<?php echo $isOverdue ? 'true' : 'false'; ?>">
                                
                                <!-- Book Info -->
                                <td class="px-6 py-4">
                                    <div class="flex items-center gap-4">
                                        <div class="relative w-12 h-16 bg-gradient-to-br from-slate-100 to-slate-200 rounded-lg overflow-hidden shrink-0">
                                            <?php if ($loan['cover_path']): ?>
                                                <img src="<?php echo sanitize($loan['cover_path']); ?>" alt="Cover" class="w-full h-full object-cover">
                                            <?php else: ?>
                                                <div class="flex items-center justify-center h-full">
                                                    <i data-lucide="book" class="text-slate-300 text-lg w-5 h-5"></i>
                                                </div>
                                            <?php endif; ?>
                                        </div>
                                        <div>
                                            <p class="font-bold text-slate-800 text-sm"><?php echo sanitize($loan['book_title']); ?></p>
                                            <p class="text-xs text-slate-500 mt-0.5">
                                                <i data-lucide="user" class="inline-block w-3 h-3 mr-1"></i>
                                                <?php echo sanitize($loan['author']); ?>
                                            </p>
                                            <?php if ($loan['category_name']): ?>
                                                <span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-bold bg-blue-100 text-blue-700 mt-1">
                                                    <?php echo sanitize($loan['category_name']); ?>
                                                </span>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                </td>
                                
                                <!-- Loan Date - Tanggal pengajuan peminjaman -->
                                <td class="px-6 py-4">
                                    <?php if ($loan['loan_date']): ?>
                                        <div class="flex items-center gap-2 text-sm">
                                            <i data-lucide="calendar" class="text-blue-500 w-4 h-4"></i>
                                            <span class="font-medium text-slate-700"><?php echo date('d/m/Y', strtotime($loan['loan_date'])); ?></span>
                                        </div>
                                    <?php else: ?>
                                        <span class="text-sm text-slate-400 font-medium">-</span>
                                    <?php endif; ?>
                                </td>
                                
                                <!-- Due Date - Tanggal jatuh tempo -->
                                <td class="px-6 py-4">
                                    <?php if ($loan['due_date']): ?>
                                        <div class="flex items-center gap-2 text-sm">
                                            <i data-lucide="calendar-check" class="text-amber-500 w-4 h-4"></i>
                                            <span class="font-medium text-slate-700"><?php echo date('d/m/Y', strtotime($loan['due_date'])); ?></span>
                                        </div>
                                        <?php if ($isOverdue): ?>
                                            <p class="text-xs font-bold text-rose-600 mt-1">
                                                <i data-lucide="alert-circle" class="inline-block w-3 h-3 mr-1"></i>
                                                Terlambat <?php echo $overdueDays; ?> hari
                                            </p>
                                        <?php endif; ?>
                                    <?php else: ?>
                                        <span class="text-sm text-slate-400 font-medium">Menunggu persetujuan</span>
                                    <?php endif; ?>
                                </td>
                                
                                <!-- Return Date -->
                                <td class="px-6 py-4">
                                    <?php if ($loan['return_date']): ?>
                                        <div class="flex items-center gap-2 text-sm">
                                            <i data-lucide="calendar-check" class="text-emerald-500 w-4 h-4"></i>
                                            <span class="font-medium text-slate-700"><?php echo date('d/m/Y', strtotime($loan['return_date'])); ?></span>
                                        </div>
                                    <?php else: ?>
                                        <span class="text-sm text-slate-400 font-medium">Belum dikembalikan</span>
                                    <?php endif; ?>
                                </td>
                                
                                <!-- Status - Badge status peminjaman -->
                                <td class="px-6 py-4">
                                    <?php if ($isActive): ?>
                                        <?php if ($isOverdue): ?>
                                            <!-- Status: Terlambat -->
                                            <span class="inline-flex items-center gap-1 px-3 py-1.5 rounded-full text-xs font-bold bg-rose-100 text-rose-700 border-2 border-rose-200">
                                                <i data-lucide="alert-triangle" class="w-3 h-3"></i>
                                                Terlambat
                                            </span>
                                        <?php else: ?>
                                            <!-- Status: Sedang Dipinjam -->
                                            <span class="inline-flex items-center gap-1 px-3 py-1.5 rounded-full text-xs font-bold bg-blue-100 text-blue-700 border-2 border-blue-200">
                                                <i data-lucide="book-open" class="w-3 h-3"></i>
                                                Dipinjam
                                            </span>
                                        <?php endif; ?>
                                    <?php elseif ($isReturned): ?>
                                        <!-- Status: Sudah Dikembalikan -->
                                        <span class="inline-flex items-center gap-1 px-3 py-1.5 rounded-full text-xs font-bold bg-emerald-100 text-emerald-700 border-2 border-emerald-200">
                                            <i data-lucide="circle-check" class="w-3 h-3"></i>
                                            Dikembalikan
                                        </span>
                                    <?php else: ?>
                                        <!-- Status: Lainnya -->
                                        <span class="inline-flex items-center gap-1 px-3 py-1.5 rounded-full text-xs font-bold bg-slate-100 text-slate-700 border-2 border-slate-200">
                                            <?php echo sanitize(ucfirst($status)); ?>
                                        </span>
                                    <?php endif; ?>
                                </td>                                <!-- Fine -->
                                <td class="px-6 py-4">
                                    <?php if ($currentFine > 0): ?>
                                        <span class="inline-flex items-center gap-1 px-3 py-1.5 rounded-full text-xs font-bold bg-amber-100 text-amber-700 border-2 border-amber-200">
                                            <i data-lucide="coins" class="w-3 h-3"></i>
                                            Rp <?php echo number_format($currentFine, 0, ',', '.'); ?>
                                        </span>
                                    <?php else: ?>
                                        <span class="text-sm text-slate-400 font-medium">-</span>
                                    <?php endif; ?>
                                </td>
                                
                                <!-- Actions - Tidak ada aksi untuk pengguna -->
                                <td class="px-6 py-4">
                                    <span class="text-sm text-slate-400">-</span>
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

<script>
// JavaScript untuk halaman riwayat peminjaman
window.addEventListener('DOMContentLoaded', function () {
    // Confirmation handler for modal forms
    document.querySelectorAll('.confirm-form-modal').forEach(function(form) {
        form.addEventListener('submit', function(e) {
            const confirmMsg = this.getAttribute('data-confirm-message');
            if (!confirm(confirmMsg)) {
                e.preventDefault();
            }
        });
    });
    
    const filterButtons = document.querySelectorAll('.filter-btn');
    const loanRows = Array.from(document.querySelectorAll('.loan-row'));
    
    // Fungsi filter untuk menyaring data berdasarkan status
    filterButtons.forEach(button => {
        button.addEventListener('click', function() {
            const filter = this.getAttribute('data-filter');
            
            // Update tombol aktif - Hapus class active dari semua tombol
            filterButtons.forEach(btn => {
                btn.classList.remove('active', 'bg-purple-600', 'text-white', 'border-purple-600', 'shadow-lg');
                btn.classList.add('bg-white', 'text-slate-600', 'border-slate-200');
            });
            // Tambahkan class active ke tombol yang diklik
            this.classList.add('active', 'bg-purple-600', 'text-white', 'border-purple-600', 'shadow-lg');
            this.classList.remove('bg-white', 'text-slate-600', 'border-slate-200');
            
            // Filter baris data berdasarkan status yang dipilih
            loanRows.forEach(row => {
                const status = row.getAttribute('data-status');
                const isOverdue = row.getAttribute('data-overdue') === 'true';
                
                // Logika filter berdasarkan status
                let show = false;
                if (filter === 'all') {
                    show = true;
                } else if (filter === 'requested') {
                    show = status === 'requested';
                } else if (filter === 'borrowed') {
                    show = status === 'borrowed';
                } else if (filter === 'returned') {
                    show = status === 'returned';
                } else if (filter === 'rejected') {
                    show = status === 'rejected';
                } else if (filter === 'overdue') {
                    show = isOverdue;
                }
                
                row.style.display = show ? '' : 'none';
            });
        });
    });
    
    // Fungsi download CSV - Export data riwayat peminjaman ke file CSV
    document.getElementById('downloadCSV').addEventListener('click', function() {
        // Header kolom CSV
        const csvRows = [
            ['ID', 'Buku', 'Penulis', 'Tanggal Pinjam', 'Jatuh Tempo', 'Tanggal Kembali', 'Status', 'Denda']
        ];
        
        // Loop setiap baris yang terlihat (tidak di-filter)
        loanRows.forEach(row => {
            if (row.style.display === 'none') return; // Skip baris yang di-hide oleh filter
            
            // Ambil data dari setiap kolom
            const cells = row.querySelectorAll('td');
            const bookTitle = cells[0].querySelector('.font-bold').textContent.trim();
            const author = cells[0].querySelector('.fa-user').parentElement.textContent.replace(/\s+/g, ' ').trim();
            const loanDate = cells[1].querySelector('span').textContent.trim();
            const dueDate = cells[2].querySelector('span').textContent.trim();
            const returnDate = cells[3].querySelector('span').textContent.trim();
            const status = cells[4].querySelector('span').textContent.trim();
            const fine = cells[5].querySelector('span').textContent.trim();
            
            // Tambahkan baris data ke CSV
            csvRows.push([
                '', bookTitle, author, loanDate, dueDate, returnDate, status, fine
            ]);
        });
        
        // Konversi array ke format CSV
        const csvContent = csvRows.map(row => row.map(cell => '"' + cell + '"').join(',')).join('\n');
        
        // Buat Blob dan download file
        const blob = new Blob([csvContent], { type: 'text/csv;charset=utf-8;' });
        const link = document.createElement('a');
        const url = URL.createObjectURL(blob);
        link.setAttribute('href', url);
        link.setAttribute('download', 'riwayat_peminjaman_' + new Date().toISOString().split('T')[0] + '.csv');
        link.style.visibility = 'hidden';
        document.body.appendChild(link);
        link.click();
        document.body.removeChild(link);
    });
    

});
</script>

<?php
render_footer(false, [], $flash, [], []);
?>
