<?php
/**
 * Kelola Inventaris - Modern UI
 * Management book copies (salinan fisik buku)
 * (c) 2025
 */

declare(strict_types=1);

require_once __DIR__ . '/../includes/init.php';
require_once __DIR__ . '/../includes/layout.php';
require_once __DIR__ . '/../includes/frontend/components.php';
require_once __DIR__ . '/../includes/inventory_service.php';

require_login('petugas');

$user = current_user();
$inventoryData = handle_inventory_actions($pdo, (int)$user['id']);
$flash = get_flash();
$csrfToken = sanitize(ensure_csrf_token());

// Hitung statistik
$totalCopies = count($inventoryData['copies']);
$availableCopies = count(array_filter($inventoryData['copies'], fn($c) => ($c['status'] ?? '') === 'available'));
$borrowedCopies = count(array_filter($inventoryData['copies'], fn($c) => ($c['status'] ?? '') === 'borrowed'));
$maintenanceCopies = count(array_filter($inventoryData['copies'], fn($c) => ($c['status'] ?? '') === 'maintenance'));
$lostCopies = count(array_filter($inventoryData['copies'], fn($c) => ($c['status'] ?? '') === 'lost'));

$navConfig = build_staff_nav_config('inventory', $user);

render_header('Inventaris Salinan Buku', true);
render_app_shell_open($navConfig, [
    'title' => 'Inventaris Salinan Buku',
    'subtitle' => 'Kelola salinan fisik buku dan lacak status setiap unit',
    'meta' => [
        ['icon' => 'inventory', 'text' => 'Total: ' . $totalCopies],
        ['icon' => 'check-circle', 'text' => 'Tersedia: ' . $availableCopies],
    ],
]);
?>

<div class="absolute inset-0 bg-gradient-to-br from-cyan-50 via-blue-50 to-indigo-50 -z-10"></div>

<div class="mx-auto max-w-7xl space-y-6 px-4 sm:px-6 lg:px-8 py-6">
    
    <?php if ($flash): ?>
        <div class="rounded-2xl p-5 shadow-lg border-2 <?php echo $flash['type'] === 'success' ? 'bg-emerald-50 border-emerald-200 text-emerald-800' : 'bg-rose-50 border-rose-200 text-rose-800'; ?>">
            <div class="flex items-center gap-3">
                <i data-lucide="<?php echo $flash['type'] === 'success' ? 'circle-check' : 'circle-alert'; ?>" class="text-xl"></i>
                <p class="font-semibold"><?php echo sanitize($flash['message']); ?></p>
            </div>
        </div>
    <?php endif; ?>
    
    <!-- Statistics Cards -->
    <section class="grid gap-5 sm:grid-cols-2 xl:grid-cols-5">
        <!-- Total Salinan -->
        <div class="relative overflow-hidden rounded-2xl bg-white p-6 shadow-lg shadow-indigo-100/50 border border-indigo-100/50 transition-all hover:shadow-xl hover:-translate-y-1">
            <div class="absolute top-0 right-0 w-32 h-32 bg-gradient-to-br from-indigo-400/10 to-indigo-600/10 rounded-full -mr-16 -mt-16"></div>
            <div class="relative">
                <div class="flex items-center justify-between mb-3">
                    <div class="flex items-center justify-center w-12 h-12 rounded-xl bg-gradient-to-br from-indigo-500 to-indigo-600 shadow-lg shadow-indigo-500/30">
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
                    <p class="text-3xl font-bold text-slate-800"><?php echo number_format($availableCopies); ?></p>
                    <p class="text-xs text-slate-500 mt-1">Siap dipinjam</p>
                </div>
            </div>
        </div>

        <!-- Dipinjam -->
        <div class="relative overflow-hidden rounded-2xl bg-white p-6 shadow-lg shadow-blue-100/50 border border-blue-100/50 transition-all hover:shadow-xl hover:-translate-y-1">
            <div class="absolute top-0 right-0 w-32 h-32 bg-gradient-to-br from-blue-400/10 to-blue-600/10 rounded-full -mr-16 -mt-16"></div>
            <div class="relative">
                <div class="flex items-center justify-between mb-3">
                    <div class="flex items-center justify-center w-12 h-12 rounded-xl bg-gradient-to-br from-blue-500 to-blue-600 shadow-lg shadow-blue-500/30">
                        <i data-lucide="book-open" class="text-white w-5 h-5"></i>
                    </div>
                </div>
                <div class="space-y-1">
                    <p class="text-sm font-medium text-slate-500 uppercase tracking-wider">Dipinjam</p>
                    <p class="text-3xl font-bold text-slate-800"><?php echo number_format($borrowedCopies); ?></p>
                    <p class="text-xs text-slate-500 mt-1">Sedang dipinjam</p>
                </div>
            </div>
        </div>

        <!-- Maintenance -->
        <div class="relative overflow-hidden rounded-2xl bg-white p-6 shadow-lg shadow-amber-100/50 border border-amber-100/50 transition-all hover:shadow-xl hover:-translate-y-1">
            <div class="absolute top-0 right-0 w-32 h-32 bg-gradient-to-br from-amber-400/10 to-amber-600/10 rounded-full -mr-16 -mt-16"></div>
            <div class="relative">
                <div class="flex items-center justify-between mb-3">
                    <div class="flex items-center justify-center w-12 h-12 rounded-xl bg-gradient-to-br from-amber-500 to-amber-600 shadow-lg shadow-amber-500/30">
                        <i data-lucide="wrench" class="text-white w-5 h-5"></i>
                    </div>
                </div>
                <div class="space-y-1">
                    <p class="text-sm font-medium text-slate-500 uppercase tracking-wider">Maintenance</p>
                    <p class="text-3xl font-bold text-slate-800"><?php echo number_format($maintenanceCopies); ?></p>
                    <p class="text-xs text-slate-500 mt-1">Dalam perbaikan</p>
                </div>
            </div>
        </div>

        <!-- Hilang -->
        <div class="relative overflow-hidden rounded-2xl bg-gradient-to-br from-rose-500 to-pink-600 p-6 shadow-lg shadow-rose-500/30 border border-rose-400/50 transition-all hover:shadow-xl hover:-translate-y-1">
            <div class="absolute top-0 right-0 w-32 h-32 bg-white/10 rounded-full -mr-16 -mt-16"></div>
            <div class="relative">
                <div class="flex items-center justify-between mb-3">
                    <div class="flex items-center justify-center w-12 h-12 rounded-xl bg-white/20 backdrop-blur-sm shadow-lg">
                        <i data-lucide="alert-triangle" class="text-white w-5 h-5"></i>
                    </div>
                </div>
                <div class="space-y-1">
                    <p class="text-sm font-medium text-rose-100 uppercase tracking-wider">Hilang</p>
                    <p class="text-3xl font-bold text-white"><?php echo number_format($lostCopies); ?></p>
                    <p class="text-xs text-rose-100 mt-1">Tidak ditemukan</p>
                </div>
            </div>
        </div>
    </section>

    <!-- Add Copy Form -->
    <div class="bg-white rounded-2xl shadow-lg p-6">
        <h2 class="text-xl font-bold text-slate-800 mb-6 flex items-center gap-2">
            <i data-lucide="circle-plus" class="text-emerald-600 w-6 h-6"></i>
            Tambah Salinan Buku
        </h2>
        
        <form method="post" class="grid grid-cols-1 md:grid-cols-5 gap-4">
            <input type="hidden" name="csrf_token" value="<?php echo $csrfToken; ?>">
            <input type="hidden" name="inventory_action" value="create">
            
            <div>
                <label class="block text-sm font-semibold text-slate-700 mb-2">Pilih Buku *</label>
                <select name="book_id" required
                        class="w-full px-4 py-2.5 border border-slate-300 rounded-xl focus:ring-2 focus:ring-emerald-500 focus:border-transparent transition-all">
                    <option value="">-- Pilih Buku --</option>
                    <?php foreach ($inventoryData['books'] as $book): ?>
                        <option value="<?php echo (int)$book['id']; ?>"><?php echo sanitize($book['title']); ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            
            <div>
                <label class="block text-sm font-semibold text-slate-700 mb-2">Kode Salinan *</label>
                <input type="text" name="copy_code" required placeholder="Contoh: BK-001-01"
                       class="w-full px-4 py-2.5 border border-slate-300 rounded-xl focus:ring-2 focus:ring-emerald-500 focus:border-transparent transition-all">
            </div>
            
            <div>
                <label class="block text-sm font-semibold text-slate-700 mb-2">Rak</label>
                <select name="rack_id"
                        class="w-full px-4 py-2.5 border border-slate-300 rounded-xl focus:ring-2 focus:ring-emerald-500 focus:border-transparent transition-all">
                    <option value="">-- Pilih Rak --</option>
                    <?php foreach ($inventoryData['racks'] as $rack): ?>
                        <option value="<?php echo (int)$rack['id']; ?>"><?php echo sanitize($rack['name']); ?> (<?php echo sanitize($rack['code']); ?>)</option>
                    <?php endforeach; ?>
                </select>
            </div>
            
            <div>
                <label class="block text-sm font-semibold text-slate-700 mb-2">Kondisi *</label>
                <select name="book_condition" required
                        class="w-full px-4 py-2.5 border border-slate-300 rounded-xl focus:ring-2 focus:ring-emerald-500 focus:border-transparent transition-all">
                    <option value="good">Baik</option>
                    <option value="worn">Cukup</option>
                    <option value="damaged">Rusak</option>
                </select>
            </div>
            
            <div class="flex items-end">
                <button type="submit" class="w-full px-6 py-2.5 bg-gradient-to-r from-emerald-600 to-emerald-700 text-white rounded-xl hover:from-emerald-700 hover:to-emerald-800 transition-all shadow-lg shadow-emerald-600/30 font-semibold">
                    <i data-lucide="save" class="inline-block w-4 h-4 mr-2"></i>Simpan
                </button>
            </div>
        </form>
    </div>

    <!-- Tabel Inventaris -->
    <div class="bg-white rounded-2xl shadow-lg p-6">
        <div class="flex items-center justify-between mb-6">
            <h2 class="text-xl font-bold text-slate-800">
                <i data-lucide="list" class="inline-block w-5 h-5 mr-2 text-indigo-600"></i>Daftar Salinan Buku
            </h2>
            <span class="px-4 py-2 bg-indigo-100 text-indigo-700 rounded-xl font-semibold text-sm">
                <?php echo $totalCopies; ?> Salinan
            </span>
        </div>
        
        <div class="overflow-x-auto rounded-xl border border-slate-200">
            <table id="inventoryTable" class="w-full">
                <thead class="bg-slate-50">
                    <tr class="text-xs font-semibold text-slate-600 uppercase tracking-wider">
                        <th class="px-4 py-3 text-left">Kode</th>
                        <th class="px-4 py-3 text-left">Judul Buku</th>
                        <th class="px-4 py-3 text-left">Penulis</th>
                        <th class="px-4 py-3 text-center">Kondisi</th>
                        <th class="px-4 py-3 text-center">Status</th>
                        <th class="px-4 py-3 text-center">Lokasi</th>
                        <th class="px-4 py-3 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-200">
                    <?php foreach ($inventoryData['copies'] as $copy): ?>
                        <tr class="hover:bg-slate-50 transition-colors">
                            <td class="px-4 py-3 font-mono text-sm font-semibold text-slate-800">
                                <?php echo sanitize($copy['copy_code']); ?>
                            </td>
                            <td class="px-4 py-3 font-semibold text-slate-700">
                                <?php echo sanitize($copy['title'] ?? '-'); ?>
                            </td>
                            <td class="px-4 py-3 text-slate-600">
                                <?php echo sanitize($copy['author'] ?? '-'); ?>
                            </td>
                            <td class="px-4 py-3 text-center">
                                <?php
                                $conditionColors = [
                                    'good' => 'bg-emerald-100 text-emerald-700',
                                    'worn' => 'bg-amber-100 text-amber-700',
                                    'damaged' => 'bg-orange-100 text-orange-700',
                                    'lost' => 'bg-red-100 text-red-700'
                                ];
                                $conditionLabels = [
                                    'good' => 'Baik',
                                    'worn' => 'Cukup',
                                    'damaged' => 'Rusak',
                                    'lost' => 'Hilang'
                                ];
                                $condition = $copy['book_condition'] ?? 'good';
                                $conditionClass = $conditionColors[$condition] ?? 'bg-slate-100 text-slate-700';
                                $conditionLabel = $conditionLabels[$condition] ?? $condition;
                                ?>
                                <span class="px-3 py-1 rounded-full text-xs font-semibold <?php echo $conditionClass; ?>">
                                    <?php echo $conditionLabel; ?>
                                </span>
                            </td>
                            <td class="px-4 py-3 text-center">
                                <?php
                                $statusColors = [
                                    'available' => 'bg-emerald-100 text-emerald-700',
                                    'borrowed' => 'bg-blue-100 text-blue-700',
                                    'maintenance' => 'bg-amber-100 text-amber-700',
                                    'lost' => 'bg-red-100 text-red-700'
                                ];
                                $statusLabels = [
                                    'available' => 'Tersedia',
                                    'borrowed' => 'Dipinjam',
                                    'maintenance' => 'Maintenance',
                                    'lost' => 'Hilang'
                                ];
                                $statusClass = $statusColors[$copy['status']] ?? 'bg-slate-100 text-slate-700';
                                $statusLabel = $statusLabels[$copy['status']] ?? $copy['status'];
                                ?>
                                <span class="px-3 py-1 rounded-full text-xs font-semibold <?php echo $statusClass; ?>">
                                    <?php echo $statusLabel; ?>
                                </span>
                            </td>
                            <td class="px-4 py-3 text-center text-sm text-slate-600">
                                <?php echo sanitize($copy['rack_name'] ?? '-'); ?>
                                <?php if (!empty($copy['rack_code'])): ?>
                                    <span class="text-xs text-slate-400">(<?php echo sanitize($copy['rack_code']); ?>)</span>
                                <?php endif; ?>
                            </td>
                            <td class="px-4 py-3 text-right">
                                <div class="flex justify-end gap-2">
                                    <button onclick="openEditModal(<?php echo (int)$copy['id']; ?>, '<?php echo sanitize($copy['copy_code']); ?>', '<?php echo $copy['status']; ?>', '<?php echo $copy['book_condition'] ?? 'good'; ?>')" 
                                       class="px-3 py-1.5 bg-blue-100 text-blue-700 rounded-lg hover:bg-blue-200 transition-colors text-sm font-medium">
                                        <i data-lucide="pencil" class="w-4 h-4"></i>
                                    </button>
                                    <form method="post" onsubmit="return confirm('Hapus salinan <?php echo sanitize($copy['copy_code']); ?>?');" class="inline">
                                        <input type="hidden" name="csrf_token" value="<?php echo $csrfToken; ?>">
                                        <input type="hidden" name="inventory_action" value="delete">
                                        <input type="hidden" name="copy_id" value="<?php echo (int)$copy['id']; ?>">
                                        <button type="submit" class="px-3 py-1.5 bg-red-100 text-red-700 rounded-lg hover:bg-red-200 transition-colors text-sm font-medium">
                                            <i data-lucide="trash-2" class="w-4 h-4"></i>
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


    <!-- Edit Modal -->
    <div id="editModal" class="hidden fixed inset-0 bg-black/50 backdrop-blur-sm z-50 flex items-center justify-center p-4">
        <div class="bg-white rounded-2xl shadow-2xl max-w-md w-full p-6">
            <h3 class="text-xl font-bold text-slate-800 mb-4 flex items-center gap-2">
                <i data-lucide="pencil" class="text-blue-600 w-6 h-6"></i>
                <span id="modalTitle">Edit Salinan</span>
            </h3>
            
            <form method="post" class="space-y-4">
                <input type="hidden" name="csrf_token" value="<?php echo $csrfToken; ?>">
                <input type="hidden" name="inventory_action" value="update_status">
                <input type="hidden" name="copy_id" id="editCopyId" value="">
                
                <div>
                    <label class="block text-sm font-semibold text-slate-700 mb-2">Status *</label>
                    <select name="status" id="editStatus" required
                            class="w-full px-4 py-2.5 border border-blue-300 rounded-xl focus:ring-2 focus:ring-blue-500 focus:border-transparent transition-all">
                        <option value="available">Tersedia</option>
                        <option value="borrowed">Dipinjam</option>
                        <option value="maintenance">Maintenance</option>
                        <option value="lost">Hilang</option>
                    </select>
                </div>
                
                <div>
                    <label class="block text-sm font-semibold text-slate-700 mb-2">Kondisi *</label>
                    <select name="book_condition" id="editCondition" required
                            class="w-full px-4 py-2.5 border border-blue-300 rounded-xl focus:ring-2 focus:ring-blue-500 focus:border-transparent transition-all">
                        <option value="good">Baik</option>
                        <option value="worn">Cukup</option>
                        <option value="damaged">Rusak</option>
                    </select>
                </div>
                
                <div class="flex gap-2 pt-2">
                    <button type="submit" class="flex-1 px-6 py-2.5 bg-gradient-to-r from-blue-600 to-blue-700 text-white rounded-xl hover:from-blue-700 hover:to-blue-800 transition-all shadow-lg shadow-blue-600/30 font-semibold">
                        <i data-lucide="check" class="inline-block w-4 h-4 mr-2"></i>Perbarui
                    </button>
                    <button type="button" onclick="closeEditModal()" class="px-6 py-2.5 bg-slate-100 text-slate-700 rounded-xl hover:bg-slate-200 transition-all font-semibold">
                        <i data-lucide="x" class="inline-block w-4 h-4 mr-2"></i>Batal
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
function openEditModal(id, code, status, condition) {
    document.getElementById('editCopyId').value = id;
    document.getElementById('modalTitle').textContent = 'Edit Salinan: ' + code;
    document.getElementById('editStatus').value = status;
    document.getElementById('editCondition').value = condition;
    document.getElementById('editModal').classList.remove('hidden');
    
    // Re-initialize Lucide icons in modal
    if (typeof lucide !== 'undefined') {
        lucide.createIcons();
    }
}

function closeEditModal() {
    document.getElementById('editModal').classList.add('hidden');
}

// Close modal on outside click
document.getElementById('editModal').addEventListener('click', function(e) {
    if (e.target === this) {
        closeEditModal();
    }
});

// Close modal on ESC key
document.addEventListener('keydown', function(e) {
    if (e.key === 'Escape') {
        closeEditModal();
    }
});
</script>

<?php 
render_app_shell_close();
render_footer(true, ['inventoryTable'], $flash, $inventoryData['errors'] ?? []);
?>
