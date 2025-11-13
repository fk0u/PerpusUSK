<?php
/**
 * Kelola Buku - Modern UI
 * CRUD operations untuk manajemen buku perpustakaan
 * (c) 2025
 */

declare(strict_types=1);

require_once __DIR__ . '/../includes/init.php';
require_once __DIR__ . '/../includes/layout.php';
require_once __DIR__ . '/../includes/frontend/components.php';
require_once __DIR__ . '/../includes/book_service.php';

// Validasi login sebagai petugas
require_login('petugas');

// Handler CRUD buku dari service
$bookData = handle_book_actions($pdo);
$flash = get_flash();
$csrfToken = sanitize(ensure_csrf_token());
$user = current_user();

// Hitung statistik
$totalBooks = count($bookData['books']);
$availableBooks = count(array_filter($bookData['books'], fn($b) => (int)($b['is_available'] ?? 0) === 1));
$unavailableBooks = $totalBooks - $availableBooks;
$totalStock = array_sum(array_column($bookData['books'], 'stock'));

// Konfigurasi navigasi
$navConfig = build_staff_nav_config('books', $user);

render_header('Kelola Buku', true);
render_app_shell_open($navConfig, [
    'title' => 'Kelola Buku',
    'subtitle' => 'Manajemen katalog buku perpustakaan secara efisien',
    'meta' => [
        ['icon' => 'books', 'text' => 'Total: ' . $totalBooks],
        ['icon' => 'check-circle', 'text' => 'Tersedia: ' . $availableBooks],
    ],
]);
?>

<div class="absolute inset-0 bg-gradient-to-br from-purple-50 via-blue-50 to-pink-50 -z-10"></div>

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
    <section class="grid gap-5 sm:grid-cols-2 xl:grid-cols-4">
        <!-- Total Buku -->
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

        <!-- Tersedia -->
        <div class="relative overflow-hidden rounded-2xl bg-white p-6 shadow-lg shadow-emerald-100/50 border border-emerald-100/50 transition-all hover:shadow-xl hover:-translate-y-1">
            <div class="absolute top-0 right-0 w-32 h-32 bg-gradient-to-br from-emerald-400/10 to-emerald-600/10 rounded-full -mr-16 -mt-16"></div>
            <div class="relative">
                <div class="flex items-center justify-between mb-3">
                    <div class="flex items-center justify-center w-12 h-12 rounded-xl bg-gradient-to-br from-emerald-500 to-emerald-600 shadow-lg shadow-emerald-500/30">
                        <i data-lucide="circle-check" class="text-white w-5 h-5"></i>
                    </div>
                </div>
                <div class="space-y-1">
                    <p class="text-sm font-medium text-slate-500 uppercase tracking-wider">Tersedia</p>
                    <p class="text-3xl font-bold text-slate-800"><?php echo number_format($availableBooks); ?></p>
                    <p class="text-xs text-slate-500 mt-1">Siap dipinjam</p>
                </div>
            </div>
        </div>

        <!-- Tidak Tersedia -->
        <div class="relative overflow-hidden rounded-2xl bg-white p-6 shadow-lg shadow-amber-100/50 border border-amber-100/50 transition-all hover:shadow-xl hover:-translate-y-1">
            <div class="absolute top-0 right-0 w-32 h-32 bg-gradient-to-br from-amber-400/10 to-amber-600/10 rounded-full -mr-16 -mt-16"></div>
            <div class="relative">
                <div class="flex items-center justify-between mb-3">
                    <div class="flex items-center justify-center w-12 h-12 rounded-xl bg-gradient-to-br from-amber-500 to-amber-600 shadow-lg shadow-amber-500/30">
                        <i data-lucide="circle-x" class="text-white w-5 h-5"></i>
                    </div>
                </div>
                <div class="space-y-1">
                    <p class="text-sm font-medium text-slate-500 uppercase tracking-wider">Tidak Tersedia</p>
                    <p class="text-3xl font-bold text-slate-800"><?php echo number_format($unavailableBooks); ?></p>
                    <p class="text-xs text-slate-500 mt-1">Sedang dinonaktifkan</p>
                </div>
            </div>
        </div>

        <!-- Total Stock -->
        <div class="relative overflow-hidden rounded-2xl bg-white p-6 shadow-lg shadow-blue-100/50 border border-blue-100/50 transition-all hover:shadow-xl hover:-translate-y-1">
            <div class="absolute top-0 right-0 w-32 h-32 bg-gradient-to-br from-blue-400/10 to-blue-600/10 rounded-full -mr-16 -mt-16"></div>
            <div class="relative">
                <div class="flex items-center justify-between mb-3">
                    <div class="flex items-center justify-center w-12 h-12 rounded-xl bg-gradient-to-br from-blue-500 to-blue-600 shadow-lg shadow-blue-500/30">
                        <i data-lucide="layers" class="text-white w-5 h-5"></i>
                    </div>
                </div>
                <div class="space-y-1">
                    <p class="text-sm font-medium text-slate-500 uppercase tracking-wider">Total Stok</p>
                    <p class="text-3xl font-bold text-slate-800"><?php echo number_format($totalStock); ?></p>
                    <p class="text-xs text-slate-500 mt-1">Jumlah unit</p>
                </div>
            </div>
        </div>
    </section>

    <!-- Forms Section -->
    <div class="grid gap-6 lg:grid-cols-2">
        <!-- Form Tambah Buku -->
        <div class="bg-white rounded-2xl shadow-lg p-6">
            <h2 class="text-xl font-bold text-slate-800 mb-6 flex items-center gap-2">
                <i data-lucide="circle-plus" class="text-emerald-600 w-5 h-5"></i>
                Tambah Buku Baru
            </h2>
            
            <form method="post" enctype="multipart/form-data" class="space-y-4">
                <input type="hidden" name="csrf_token" value="<?php echo $csrfToken; ?>">
                <input type="hidden" name="book_action" value="create">
                
                <div>
                    <label class="block text-sm font-semibold text-slate-700 mb-2">Judul Buku *</label>
                    <input type="text" name="title" required
                           class="w-full px-4 py-2.5 border border-slate-300 rounded-xl focus:ring-2 focus:ring-emerald-500 focus:border-transparent transition-all">
                </div>
                
                <div>
                    <label class="block text-sm font-semibold text-slate-700 mb-2">Penulis *</label>
                    <input type="text" name="author" required
                           class="w-full px-4 py-2.5 border border-slate-300 rounded-xl focus:ring-2 focus:ring-emerald-500 focus:border-transparent transition-all">
                </div>
                
                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <label class="block text-sm font-semibold text-slate-700 mb-2">ISBN</label>
                        <input type="text" name="isbn" placeholder="Opsional"
                               class="w-full px-4 py-2.5 border border-slate-300 rounded-xl focus:ring-2 focus:ring-emerald-500 focus:border-transparent transition-all">
                    </div>
                    <div>
                        <label class="block text-sm font-semibold text-slate-700 mb-2">Stok *</label>
                        <input type="number" name="stock" min="0" value="0" required
                               class="w-full px-4 py-2.5 border border-slate-300 rounded-xl focus:ring-2 focus:ring-emerald-500 focus:border-transparent transition-all">
                    </div>
                </div>
                
                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <label class="block text-sm font-semibold text-slate-700 mb-2">Kategori</label>
                        <select name="category_id" class="w-full px-4 py-2.5 border border-slate-300 rounded-xl focus:ring-2 focus:ring-emerald-500 focus:border-transparent transition-all">
                            <option value="">Pilih Kategori</option>
                            <?php foreach ($bookData['categories'] as $category): ?>
                                <option value="<?php echo (int)$category['id']; ?>"><?php echo sanitize($category['name']); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div>
                        <label class="block text-sm font-semibold text-slate-700 mb-2">Rak</label>
                        <select name="rack_id" class="w-full px-4 py-2.5 border border-slate-300 rounded-xl focus:ring-2 focus:ring-emerald-500 focus:border-transparent transition-all">
                            <option value="">Pilih Rak</option>
                            <?php foreach ($bookData['racks'] as $rack): ?>
                                <option value="<?php echo (int)$rack['id']; ?>"><?php echo sanitize($rack['name'] . ' (' . $rack['code'] . ')'); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
                
                <div>
                    <label class="block text-sm font-semibold text-slate-700 mb-2">Deskripsi</label>
                    <textarea name="description" rows="3"
                              class="w-full px-4 py-2.5 border border-slate-300 rounded-xl focus:ring-2 focus:ring-emerald-500 focus:border-transparent transition-all resize-none"></textarea>
                </div>
                
                <div>
                    <label class="block text-sm font-semibold text-slate-700 mb-2">Cover Buku</label>
                    <input type="file" name="cover" accept="image/*"
                           class="w-full px-4 py-2.5 border border-slate-300 rounded-xl focus:ring-2 focus:ring-emerald-500 focus:border-transparent transition-all file:mr-4 file:py-2 file:px-4 file:rounded-lg file:border-0 file:bg-emerald-50 file:text-emerald-700 file:font-semibold hover:file:bg-emerald-100">
                </div>
                
                <div class="flex items-center gap-2">
                    <input type="checkbox" name="is_available" id="create_available" checked
                           class="w-4 h-4 text-emerald-600 border-slate-300 rounded focus:ring-emerald-500">
                    <label for="create_available" class="text-sm font-medium text-slate-700">
                        Tandai buku sebagai tersedia
                    </label>
                </div>
                
                <div class="flex gap-2 pt-2">
                    <button type="submit" class="flex-1 px-6 py-3 bg-gradient-to-r from-emerald-600 to-emerald-700 text-white rounded-xl hover:from-emerald-700 hover:to-emerald-800 transition-all shadow-lg shadow-emerald-600/30 font-semibold">
                        <i data-lucide="save" class="w-4 h-4 inline-block mr-2"></i>Simpan Buku
                    </button>
                    <button type="reset" class="px-6 py-3 bg-slate-100 text-slate-700 rounded-xl hover:bg-slate-200 transition-all font-semibold">
                        <i data-lucide="rotate-ccw" class="w-4 h-4 inline-block mr-2"></i>Reset
                    </button>
                </div>
            </form>
        </div>

        <!-- Form Edit Buku -->
        <div class="bg-white rounded-2xl shadow-lg p-6 <?php echo $bookData['editBook'] ? 'border-2 border-blue-500' : ''; ?>">
            <h2 class="text-xl font-bold text-slate-800 mb-6 flex items-center gap-2">
                <i data-lucide="pencil" class="text-blue-600 w-5 h-5"></i>
                Edit Buku
                <?php if ($bookData['editBook']): ?>
                    <span class="text-sm font-normal text-slate-500">#<?php echo (int)$bookData['editBook']['id']; ?></span>
                <?php endif; ?>
            </h2>
            
            <?php if ($bookData['editBook']): ?>
                <form method="post" enctype="multipart/form-data" class="space-y-4">
                    <input type="hidden" name="csrf_token" value="<?php echo $csrfToken; ?>">
                    <input type="hidden" name="book_action" value="update">
                    <input type="hidden" name="book_id" value="<?php echo (int)$bookData['editBook']['id']; ?>">
                    
                    <div>
                        <label class="block text-sm font-semibold text-slate-700 mb-2">Judul Buku *</label>
                        <input type="text" name="title" value="<?php echo sanitize($bookData['editBook']['title']); ?>" required
                               class="w-full px-4 py-2.5 border border-blue-300 rounded-xl focus:ring-2 focus:ring-blue-500 focus:border-transparent transition-all">
                    </div>
                    
                    <div>
                        <label class="block text-sm font-semibold text-slate-700 mb-2">Penulis *</label>
                        <input type="text" name="author" value="<?php echo sanitize($bookData['editBook']['author']); ?>" required
                               class="w-full px-4 py-2.5 border border-blue-300 rounded-xl focus:ring-2 focus:ring-blue-500 focus:border-transparent transition-all">
                    </div>
                    
                    <div class="grid grid-cols-2 gap-4">
                        <div>
                            <label class="block text-sm font-semibold text-slate-700 mb-2">ISBN</label>
                            <input type="text" name="isbn" value="<?php echo sanitize($bookData['editBook']['isbn'] ?? ''); ?>"
                                   class="w-full px-4 py-2.5 border border-blue-300 rounded-xl focus:ring-2 focus:ring-blue-500 focus:border-transparent transition-all">
                        </div>
                        <div>
                            <label class="block text-sm font-semibold text-slate-700 mb-2">Stok *</label>
                            <input type="number" name="stock" min="0" value="<?php echo (int)$bookData['editBook']['stock']; ?>" required
                                   class="w-full px-4 py-2.5 border border-blue-300 rounded-xl focus:ring-2 focus:ring-blue-500 focus:border-transparent transition-all">
                        </div>
                    </div>
                    
                    <div class="grid grid-cols-2 gap-4">
                        <div>
                            <label class="block text-sm font-semibold text-slate-700 mb-2">Kategori</label>
                            <select name="category_id" class="w-full px-4 py-2.5 border border-blue-300 rounded-xl focus:ring-2 focus:ring-blue-500 focus:border-transparent transition-all">
                                <option value="">Pilih Kategori</option>
                                <?php foreach ($bookData['categories'] as $category): ?>
                                    <option value="<?php echo (int)$category['id']; ?>" <?php echo (int)($bookData['editBook']['category_id'] ?? 0) === (int)$category['id'] ? 'selected' : ''; ?>>
                                        <?php echo sanitize($category['name']); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div>
                            <label class="block text-sm font-semibold text-slate-700 mb-2">Rak</label>
                            <select name="rack_id" class="w-full px-4 py-2.5 border border-blue-300 rounded-xl focus:ring-2 focus:ring-blue-500 focus:border-transparent transition-all">
                                <option value="">Pilih Rak</option>
                                <?php foreach ($bookData['racks'] as $rack): ?>
                                    <option value="<?php echo (int)$rack['id']; ?>" <?php echo (int)($bookData['editBook']['rack_id'] ?? 0) === (int)$rack['id'] ? 'selected' : ''; ?>>
                                        <?php echo sanitize($rack['name'] . ' (' . $rack['code'] . ')'); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>
                    
                    <div>
                        <label class="block text-sm font-semibold text-slate-700 mb-2">Deskripsi</label>
                        <textarea name="description" rows="3"
                                  class="w-full px-4 py-2.5 border border-blue-300 rounded-xl focus:ring-2 focus:ring-blue-500 focus:border-transparent transition-all resize-none"><?php echo sanitize($bookData['editBook']['description'] ?? ''); ?></textarea>
                    </div>
                    
                    <div>
                        <label class="block text-sm font-semibold text-slate-700 mb-2">Cover Baru</label>
                        <?php if (!empty($bookData['editBook']['cover_path'])): ?>
                            <div class="mb-3">
                                <img src="<?php echo sanitize('../' . $bookData['editBook']['cover_path']); ?>" 
                                     alt="Current Cover" 
                                     class="w-24 h-32 object-cover rounded-lg shadow-md">
                            </div>
                        <?php endif; ?>
                        <input type="file" name="cover" accept="image/*"
                               class="w-full px-4 py-2.5 border border-blue-300 rounded-xl focus:ring-2 focus:ring-blue-500 focus:border-transparent transition-all file:mr-4 file:py-2 file:px-4 file:rounded-lg file:border-0 file:bg-blue-50 file:text-blue-700 file:font-semibold hover:file:bg-blue-100">
                    </div>
                    
                    <div class="flex items-center gap-2">
                        <input type="checkbox" name="is_available" id="edit_available" <?php echo ((int)($bookData['editBook']['is_available'] ?? 1)) === 1 ? 'checked' : ''; ?>
                               class="w-4 h-4 text-blue-600 border-slate-300 rounded focus:ring-blue-500">
                        <label for="edit_available" class="text-sm font-medium text-slate-700">
                            Tersedia untuk dipinjam
                        </label>
                    </div>
                    
                    <div class="flex gap-2 pt-2">
                        <button type="submit" class="flex-1 px-6 py-3 bg-gradient-to-r from-blue-600 to-blue-700 text-white rounded-xl hover:from-blue-700 hover:to-blue-800 transition-all shadow-lg shadow-blue-600/30 font-semibold">
                            <i data-lucide="check" class="w-4 h-4 inline-block mr-2"></i>Perbarui
                        </button>
                        <a href="book_crud.php" class="px-6 py-3 bg-slate-100 text-slate-700 rounded-xl hover:bg-slate-200 transition-all font-semibold">
                            <i data-lucide="x" class="w-4 h-4 inline-block mr-2"></i>Batal
                        </a>
                    </div>
                </form>
            <?php else: ?>
                <div class="text-center py-12 text-slate-500">
                    <i data-lucide="mouse-pointer" class="w-20 h-20 mb-4 opacity-30 mx-auto"></i>
                    <p class="font-medium">Pilih buku dari tabel dibawah</p>
                    <p class="text-sm">Klik tombol <span class="text-blue-600 font-semibold">Edit</span> untuk memuat data</p>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- Table Daftar Buku -->
    <div class="bg-white rounded-2xl shadow-lg p-6">
        <div class="flex items-center justify-between mb-6">
            <h2 class="text-xl font-bold text-slate-800">
                <i data-lucide="list" class="inline-block mr-2 text-purple-600 w-5 h-5"></i>Daftar Buku
            </h2>
            <div class="flex items-center gap-3">
                <input type="text" id="searchInput" placeholder="Cari buku..." 
                       class="px-4 py-2 border border-slate-300 rounded-xl focus:ring-2 focus:ring-purple-500 focus:border-transparent transition-all">
                <span class="px-4 py-2 bg-purple-100 text-purple-700 rounded-xl font-semibold text-sm">
                    <?php echo $totalBooks; ?> Buku
                </span>
            </div>
        </div>
        
        <div class="overflow-x-auto rounded-xl border border-slate-200">
            <table id="booksTable" class="w-full">
                <thead class="bg-slate-50">
                    <tr class="text-xs font-semibold text-slate-600 uppercase tracking-wider">
                        <th class="px-4 py-3 text-left">Cover</th>
                        <th class="px-4 py-3 text-left">Judul</th>
                        <th class="px-4 py-3 text-left">Penulis</th>
                        <th class="px-4 py-3 text-left">ISBN</th>
                        <th class="px-4 py-3 text-left">Kategori</th>
                        <th class="px-4 py-3 text-left">Rak</th>
                        <th class="px-4 py-3 text-center">Stok</th>
                        <th class="px-4 py-3 text-center">Status</th>
                        <th class="px-4 py-3 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-200">
                    <?php foreach ($bookData['books'] as $book): ?>
                        <tr class="hover:bg-slate-50 transition-colors">
                            <td class="px-4 py-3">
                                <?php if (!empty($book['cover_path'])): ?>
                                    <img src="<?php echo sanitize($book['cover_path']); ?>" 
                                         alt="Cover" 
                                         class="w-12 h-16 object-cover rounded-lg shadow-sm">
                                <?php else: ?>
                                    <div class="w-12 h-16 bg-gradient-to-br from-slate-200 to-slate-300 rounded-lg flex items-center justify-center">
                                        <i data-lucide="book" class="text-slate-400 w-6 h-6"></i>
                                    </div>
                                <?php endif; ?>
                            </td>
                            <td class="px-4 py-3 font-semibold text-slate-800"><?php echo sanitize($book['title']); ?></td>
                            <td class="px-4 py-3 text-slate-600"><?php echo sanitize($book['author']); ?></td>
                            <td class="px-4 py-3 text-xs font-mono text-slate-500"><?php echo sanitize($book['isbn'] ?? '-'); ?></td>
                            <td class="px-4 py-3 text-sm text-slate-600"><?php echo sanitize($book['category_name'] ?? '-'); ?></td>
                            <td class="px-4 py-3 text-sm text-slate-600"><?php echo sanitize(($book['rack_name'] ?? '-') . (!empty($book['rack_code']) ? ' (' . $book['rack_code'] . ')' : '')); ?></td>
                            <td class="px-4 py-3 text-center font-semibold"><?php echo (int)$book['stock']; ?></td>
                            <td class="px-4 py-3 text-center">
                                <?php if ((int)$book['is_available'] === 1): ?>
                                    <span class="px-3 py-1 bg-emerald-100 text-emerald-700 rounded-full text-xs font-semibold">Tersedia</span>
                                <?php else: ?>
                                    <span class="px-3 py-1 bg-amber-100 text-amber-700 rounded-full text-xs font-semibold">Nonaktif</span>
                                <?php endif; ?>
                            </td>
                            <td class="px-4 py-3 text-right">
                                <div class="flex justify-end gap-2">
                                    <a href="book_crud.php?edit=<?php echo (int)$book['id']; ?>" 
                                       class="px-3 py-1.5 bg-blue-100 text-blue-700 rounded-lg hover:bg-blue-200 transition-colors text-sm font-medium">
                                        <i data-lucide="pencil" class="w-4 h-4"></i>
                                    </a>
                                    <form method="post" onsubmit="return confirm('Hapus buku <?php echo sanitize($book['title']); ?>?');" class="inline">
                                        <input type="hidden" name="csrf_token" value="<?php echo $csrfToken; ?>">
                                        <input type="hidden" name="book_action" value="delete">
                                        <input type="hidden" name="book_id" value="<?php echo (int)$book['id']; ?>">
                                        <button type="submit" class="px-3 py-1.5 bg-red-100 text-red-700 rounded-lg hover:bg-red-200 transition-colors text-sm font-medium">
                                            <i data-lucide="trash-2" class="w-4 h-4"></i>
                                        </button>
                                    </form>
                                    <form method="post" class="inline">
                                        <input type="hidden" name="csrf_token" value="<?php echo $csrfToken; ?>">
                                        <input type="hidden" name="book_action" value="toggle">
                                        <input type="hidden" name="book_id" value="<?php echo (int)$book['id']; ?>">
                                        <button type="submit" class="px-3 py-1.5 bg-slate-100 text-slate-700 rounded-lg hover:bg-slate-200 transition-colors text-sm font-medium" title="<?php echo (int)$book['is_available'] === 1 ? 'Nonaktifkan' : 'Aktifkan'; ?>">
                                            <i data-lucide="<?php echo (int)$book['is_available'] === 1 ? 'toggle-right' : 'toggle-left'; ?>" class="w-4 h-4"></i>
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
</div>

<?php 
render_app_shell_close();
render_footer(true, ['booksTable'], $flash, $bookData['errors'] ?? []);
?>
