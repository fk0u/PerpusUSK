<?php
/**
 * Simple Library Web App
 * (c) Al-Ghani Desta Setyawan - 13 November 2025
 */

declare(strict_types=1);

require_once __DIR__ . '/../includes/init.php';
require_once __DIR__ . '/../includes/layout.php';
require_once __DIR__ . '/../includes/frontend/components.php';
require_once __DIR__ . '/../includes/category_service.php';

require_login('petugas');

// semua operasi kategori ditangani service supaya validasi & pesan error konsisten
$categoryData = handle_category_actions($pdo);
$flash = get_flash();
$csrfToken = sanitize(ensure_csrf_token());
$user = current_user();
$notifications = [];
if (!empty($categoryData['message'])) {
    $type = stripos($categoryData['message'], 'gagal') !== false ? 'error' : 'success';
    $notifications[] = ['type' => $type, 'text' => $categoryData['message']];
}

render_header('Kelola Kategori', true);

$navConfig = build_staff_nav_config('categories', $user, [
    'brand' => 'Kelola Kategori',
    'brand_url' => 'categories.php',
    'menu_id' => 'staff-nav-categories',
]);

    render_app_shell_open($navConfig, [
    'title' => 'Manajemen Kategori',
    'subtitle' => 'Atur struktur klasifikasi koleksi agar pencarian buku lebih efisien.',
    'hero_actions' => [
        ['label' => 'Kelola Rak', 'href' => 'racks.php', 'variant' => 'soft', 'icon' => 'racks'],
    ],
    'meta' => [
        ['icon' => 'overview', 'text' => 'Total kategori: ' . count($categoryData['categories'])],
    ],
]);
?>
<div class="absolute inset-0 bg-gradient-to-br from-slate-50 via-purple-50/30 to-pink-50/20 -z-10"></div>

<div class="mx-auto max-w-7xl space-y-6 px-4 sm:px-6 lg:px-8 py-6">
    
    <?php if ($flash): ?>
        <div class="rounded-2xl p-5 shadow-lg border-2 <?php echo $flash['type'] === 'success' ? 'bg-emerald-50 border-emerald-200 text-emerald-800' : 'bg-rose-50 border-rose-200 text-rose-800'; ?>">
            <div class="flex items-center gap-3">
                <i data-lucide="<?php echo $flash['type'] === 'success' ? 'circle-check' : 'circle-alert'; ?>" class="w-5 h-5"></i>
                <p class="font-semibold"><?php echo sanitize($flash['message']); ?></p>
            </div>
        </div>
    <?php endif; ?>

    <!-- Statistics Cards -->
    <section class="grid gap-5 sm:grid-cols-2 xl:grid-cols-3">
        <!-- Total Kategori -->
        <div class="relative overflow-hidden rounded-2xl bg-white p-6 shadow-lg shadow-purple-100/50 border border-purple-100/50 transition-all hover:shadow-xl hover:-translate-y-1">
            <div class="absolute top-0 right-0 w-32 h-32 bg-gradient-to-br from-purple-400/10 to-purple-600/10 rounded-full -mr-16 -mt-16"></div>
            <div class="relative">
                <div class="flex items-center justify-between mb-3">
                    <div class="flex items-center justify-center w-12 h-12 rounded-xl bg-gradient-to-br from-purple-500 to-purple-600 shadow-lg shadow-purple-500/30">
                        <i data-lucide="tags" class="text-white w-5 h-5"></i>
                    </div>
                </div>
                <div class="space-y-1">
                    <p class="text-sm font-medium text-slate-500 uppercase tracking-wider">Total Kategori</p>
                    <p class="text-3xl font-bold text-slate-800"><?php echo count($categoryData['categories']); ?></p>
                    <p class="text-xs text-slate-500 mt-1">Klasifikasi buku</p>
                </div>
            </div>
        </div>

        <!-- Kategori Aktif -->
        <div class="relative overflow-hidden rounded-2xl bg-white p-6 shadow-lg shadow-pink-100/50 border border-pink-100/50 transition-all hover:shadow-xl hover:-translate-y-1">
            <div class="absolute top-0 right-0 w-32 h-32 bg-gradient-to-br from-pink-400/10 to-pink-600/10 rounded-full -mr-16 -mt-16"></div>
            <div class="relative">
                <div class="flex items-center justify-between mb-3">
                    <div class="flex items-center justify-center w-12 h-12 rounded-xl bg-gradient-to-br from-pink-500 to-pink-600 shadow-lg shadow-pink-500/30">
                        <i data-lucide="bookmark" class="text-white w-5 h-5"></i>
                    </div>
                </div>
                <div class="space-y-1">
                    <p class="text-sm font-medium text-slate-500 uppercase tracking-wider">Kategori Aktif</p>
                    <p class="text-3xl font-bold text-slate-800"><?php echo count($categoryData['categories']); ?></p>
                    <p class="text-xs text-slate-500 mt-1">Digunakan aktif</p>
                </div>
            </div>
        </div>

        <!-- Terorganisir -->
        <div class="relative overflow-hidden rounded-2xl bg-gradient-to-br from-emerald-500 to-teal-600 p-6 shadow-lg shadow-emerald-500/50 transition-all hover:shadow-xl hover:-translate-y-1">
            <div class="absolute top-0 right-0 w-32 h-32 bg-white/10 rounded-full -mr-16 -mt-16"></div>
            <div class="relative">
                <div class="flex items-center justify-between mb-3">
                    <div class="flex items-center justify-center w-12 h-12 rounded-xl bg-white/20 backdrop-blur-sm shadow-lg">
                        <i data-lucide="layers" class="text-white w-5 h-5"></i>
                    </div>
                </div>
                <div class="space-y-1">
                    <p class="text-sm font-medium text-white/90 uppercase tracking-wider">Sistem Kategori</p>
                    <p class="text-3xl font-bold text-white">100%</p>
                    <p class="text-xs text-white/80 mt-1">Terorganisir</p>
                </div>
            </div>
        </div>
    </section>

    <section class="grid gap-6 md:grid-cols-2">
        <div class="bg-white rounded-2xl shadow-lg p-6">
            <h2 class="text-xl font-bold text-slate-800 mb-6 flex items-center gap-2">
                <i data-lucide="circle-plus" class="text-purple-600 w-5 h-5"></i>
                Tambah Kategori Baru
            </h2>
            <p class="text-sm text-slate-500 mb-6">Buat kategori untuk mengklasifikasi koleksi buku.</p>
            
            <form method="post" class="space-y-4">
                <input type="hidden" name="csrf_token" value="<?php echo $csrfToken; ?>">
                <input type="hidden" name="category_action" value="create">
                
                <div>
                    <label class="block text-sm font-semibold text-slate-700 mb-2">Nama Kategori *</label>
                    <input type="text" name="name" required placeholder="Contoh: Fiksi"
                           class="w-full px-4 py-2.5 border border-slate-300 rounded-xl focus:ring-2 focus:ring-purple-500 focus:border-transparent transition-all">
                </div>
                
                <div class="flex justify-end pt-2">
                    <button type="submit" class="px-6 py-2.5 bg-gradient-to-r from-purple-500 to-purple-600 text-white font-semibold rounded-xl shadow-lg shadow-purple-500/30 hover:shadow-xl hover:-translate-y-0.5 transition-all">
                        <i data-lucide="save" class="w-4 h-4 inline-block mr-2"></i>Simpan
                    </button>
                </div>
            </form>
        </div>

        <?php if ($categoryData['edit']): ?>
            <div class="bg-white rounded-2xl shadow-lg p-6 border-2 border-blue-200">
                <div class="flex items-start justify-between mb-6">
                    <div>
                        <h2 class="text-xl font-bold text-slate-800 flex items-center gap-2">
                            <i data-lucide="pencil" class="text-blue-600 w-5 h-5"></i>
                            Edit Kategori
                        </h2>
                        <p class="text-sm text-slate-500 mt-1">Perbarui informasi kategori yang sudah ada.</p>
                    </div>
                    <span class="px-3 py-1 bg-blue-100 text-blue-700 text-xs font-semibold rounded-full">ID #<?php echo (int)$categoryData['edit']['id']; ?></span>
                </div>
                
                <form method="post" class="space-y-4">
                    <input type="hidden" name="csrf_token" value="<?php echo $csrfToken; ?>">
                    <input type="hidden" name="category_action" value="update">
                    <input type="hidden" name="category_id" value="<?php echo (int)$categoryData['edit']['id']; ?>">
                    
                    <div>
                        <label class="block text-sm font-semibold text-slate-700 mb-2">Nama Kategori *</label>
                        <input type="text" name="name" value="<?php echo sanitize($categoryData['edit']['name']); ?>" required
                               class="w-full px-4 py-2.5 border border-slate-300 rounded-xl focus:ring-2 focus:ring-blue-500 focus:border-transparent transition-all">
                    </div>
                    
                    <div class="flex gap-2 pt-2">
                        <button type="submit" class="flex-1 px-6 py-2.5 bg-gradient-to-r from-blue-500 to-blue-600 text-white font-semibold rounded-xl shadow-lg shadow-blue-500/30 hover:shadow-xl hover:-translate-y-0.5 transition-all">
                            <i data-lucide="save" class="w-4 h-4 inline-block mr-2"></i>Perbarui
                        </button>
                        <a href="categories.php" class="px-6 py-2.5 bg-slate-100 text-slate-700 font-semibold rounded-xl hover:bg-slate-200 transition-all">
                            Batal
                        </a>
                    </div>
                </form>
            </div>
        <?php else: ?>
            <div class="bg-white rounded-2xl shadow-lg p-6 border-2 border-dashed border-slate-300">
                <div class="text-center py-8">
                    <div class="mx-auto mb-4 flex h-16 w-16 items-center justify-center rounded-full bg-slate-100">
                        <i data-lucide="info" class="text-slate-400 w-8 h-8"></i>
                    </div>
                    <p class="text-sm text-slate-600">
                        Pilih kategori melalui tombol <span class="font-semibold text-blue-600">Edit</span> di tabel untuk memuat detail ke panel ini.
                    </p>
                </div>
            </div>
        <?php endif; ?>
    </section>

    <section class="bg-white rounded-2xl shadow-lg p-6">
        <div class="flex items-center justify-between mb-6">
            <div>
                <h2 class="text-xl font-bold text-slate-800 flex items-center gap-2">
                    <i data-lucide="list" class="text-purple-600 w-5 h-5"></i>
                    Daftar Kategori
                </h2>
                <p class="text-sm text-slate-500 mt-1">Klasifikasi untuk mengatur koleksi perpustakaan.</p>
            </div>
            <span class="px-4 py-2 bg-purple-50 text-purple-700 text-sm font-semibold rounded-xl">Total: <?php echo count($categoryData['categories']); ?></span>
        </div>
        <div class="overflow-hidden rounded-xl border border-slate-200">
            <div class="overflow-x-auto">
                <table id="categoryTable" class="w-full">
                    <thead class="bg-slate-50">
                        <tr class="text-xs uppercase tracking-wider text-slate-600">
                            <th class="px-6 py-4 text-left font-semibold">Nama Kategori</th>
                            <th class="px-6 py-4 text-left font-semibold">Dibuat</th>
                            <th class="px-6 py-4 text-right font-semibold">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                    <?php foreach ($categoryData['categories'] as $category): ?>
                        <tr class="hover:bg-slate-50 transition-colors">
                            <td class="px-6 py-4">
                                <div class="flex items-center gap-3">
                                    <div class="flex h-10 w-10 items-center justify-center rounded-lg bg-purple-100">
                                        <i data-lucide="tag" class="text-purple-600 w-5 h-5"></i>
                                    </div>
                                    <span class="font-semibold text-slate-800"><?php echo sanitize($category['name']); ?></span>
                                </div>
                            </td>
                            <td class="px-6 py-4 text-sm text-slate-500"><?php echo sanitize($category['created_at']); ?></td>
                            <td class="px-6 py-4 text-right">
                                <div class="flex justify-end gap-2">
                                    <a href="categories.php?edit=<?php echo (int)$category['id']; ?>" 
                                       class="px-4 py-2 bg-blue-50 text-blue-700 text-sm font-semibold rounded-lg hover:bg-blue-100 transition-colors">
                                        <i data-lucide="pencil" class="w-4 h-4 inline-block mr-1"></i>Edit
                                    </a>
                                    <form method="post" onsubmit="return confirm('Hapus kategori ini?');" class="inline">
                                        <input type="hidden" name="csrf_token" value="<?php echo $csrfToken; ?>">
                                        <input type="hidden" name="category_action" value="delete">
                                        <input type="hidden" name="category_id" value="<?php echo (int)$category['id']; ?>">
                                        <button type="submit" 
                                                class="px-4 py-2 bg-rose-50 text-rose-700 text-sm font-semibold rounded-lg hover:bg-rose-100 transition-colors">
                                            <i data-lucide="trash-2" class="w-4 h-4 inline-block mr-1"></i>Hapus
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </section>
</div>
<?php
render_app_shell_close();
render_footer(true, ['categoryTable'], $flash, $categoryData['errors'], $notifications);
