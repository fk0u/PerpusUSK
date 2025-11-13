<?php
/**
 * Simple Library Web App
 * (c) Al-Ghani Desta Setyawan - 13 November 2025
 */

declare(strict_types=1);

require_once __DIR__ . '/../includes/init.php';
require_once __DIR__ . '/../includes/layout.php';
require_once __DIR__ . '/../includes/frontend/components.php';
require_once __DIR__ . '/../includes/rack_service.php';

require_login('petugas');

// service ini ngurus create/update/delete rak supaya form tetap rapi dan reuse logic backend
$rackData = handle_rack_actions($pdo);
$flash = get_flash();
$csrfToken = sanitize(ensure_csrf_token());
$user = current_user();
$notifications = [];
if (!empty($rackData['message'])) {
    $type = stripos($rackData['message'], 'gagal') !== false ? 'error' : 'success';
    $notifications[] = ['type' => $type, 'text' => $rackData['message']];
}

render_header('Kelola Rak', true);

$navConfig = build_staff_nav_config('racks', $user, [
    'brand' => 'Kelola Rak',
    'brand_url' => 'racks.php',
    'menu_id' => 'staff-nav-racks',
]);

render_app_shell_open($navConfig, [
    'title' => 'Manajemen Rak',
    'subtitle' => 'Kelola lokasi fisik koleksi agar pelacakan inventaris lebih efisien.',
    'hero_actions' => [
        ['label' => 'Lihat Inventaris', 'href' => 'inventory.php', 'variant' => 'soft', 'icon' => 'inventory'],
    ],
    'meta' => [
        ['icon' => 'overview', 'text' => 'Total rak: ' . count($rackData['racks'])],
    ],
]);
?>
<div class="absolute inset-0 bg-gradient-to-br from-slate-50 via-indigo-50/30 to-purple-50/20 -z-10"></div>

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
        <!-- Total Rak -->
        <div class="relative overflow-hidden rounded-2xl bg-white p-6 shadow-lg shadow-indigo-100/50 border border-indigo-100/50 transition-all hover:shadow-xl hover:-translate-y-1">
            <div class="absolute top-0 right-0 w-32 h-32 bg-gradient-to-br from-indigo-400/10 to-indigo-600/10 rounded-full -mr-16 -mt-16"></div>
            <div class="relative">
                <div class="flex items-center justify-between mb-3">
                    <div class="flex items-center justify-center w-12 h-12 rounded-xl bg-gradient-to-br from-indigo-500 to-indigo-600 shadow-lg shadow-indigo-500/30">
                        <i data-lucide="grid-3x3" class="text-white w-5 h-5"></i>
                    </div>
                </div>
                <div class="space-y-1">
                    <p class="text-sm font-medium text-slate-500 uppercase tracking-wider">Total Rak</p>
                    <p class="text-3xl font-bold text-slate-800"><?php echo count($rackData['racks']); ?></p>
                    <p class="text-xs text-slate-500 mt-1">Lokasi penyimpanan</p>
                </div>
            </div>
        </div>

        <!-- Info Card 1 -->
        <div class="relative overflow-hidden rounded-2xl bg-white p-6 shadow-lg shadow-blue-100/50 border border-blue-100/50 transition-all hover:shadow-xl hover:-translate-y-1">
            <div class="absolute top-0 right-0 w-32 h-32 bg-gradient-to-br from-blue-400/10 to-blue-600/10 rounded-full -mr-16 -mt-16"></div>
            <div class="relative">
                <div class="flex items-center justify-between mb-3">
                    <div class="flex items-center justify-center w-12 h-12 rounded-xl bg-gradient-to-br from-blue-500 to-blue-600 shadow-lg shadow-blue-500/30">
                        <i data-lucide="map-pin" class="text-white w-5 h-5"></i>
                    </div>
                </div>
                <div class="space-y-1">
                    <p class="text-sm font-medium text-slate-500 uppercase tracking-wider">Lokasi Aktif</p>
                    <p class="text-3xl font-bold text-slate-800"><?php echo count($rackData['racks']); ?></p>
                    <p class="text-xs text-slate-500 mt-1">Siap digunakan</p>
                </div>
            </div>
        </div>

        <!-- Info Card 2 -->
        <div class="relative overflow-hidden rounded-2xl bg-white p-6 shadow-lg shadow-emerald-100/50 border border-emerald-100/50 transition-all hover:shadow-xl hover:-translate-y-1">
            <div class="absolute top-0 right-0 w-32 h-32 bg-gradient-to-br from-emerald-400/10 to-emerald-600/10 rounded-full -mr-16 -mt-16"></div>
            <div class="relative">
                <div class="flex items-center justify-between mb-3">
                    <div class="flex items-center justify-center w-12 h-12 rounded-xl bg-gradient-to-br from-emerald-500 to-emerald-600 shadow-lg shadow-emerald-500/30">
                        <i data-lucide="circle-check" class="text-white w-5 h-5"></i>
                    </div>
                </div>
                <div class="space-y-1">
                    <p class="text-sm font-medium text-slate-500 uppercase tracking-wider">Terorganisir</p>
                    <p class="text-3xl font-bold text-slate-800">100%</p>
                    <p class="text-xs text-slate-500 mt-1">Sistem rak</p>
                </div>
            </div>
        </div>
    </section>

    <section class="grid gap-6 md:grid-cols-2">
        <div class="bg-white rounded-2xl shadow-lg p-6">
            <h2 class="text-xl font-bold text-slate-800 mb-6 flex items-center gap-2">
                <i data-lucide="circle-plus" class="text-emerald-600 w-5 h-5"></i>
                Tambah Rak Baru
            </h2>
            <p class="text-sm text-slate-500 mb-6">Atur rak fisik agar pelacakan koleksi tetap rapi.</p>
            
            <form method="post" class="space-y-4">
                <input type="hidden" name="csrf_token" value="<?php echo $csrfToken; ?>">
                <input type="hidden" name="rack_action" value="create">
                
                <div>
                    <label class="block text-sm font-semibold text-slate-700 mb-2">Nama Rak *</label>
                    <input type="text" name="name" required placeholder="Contoh: Rak A"
                           class="w-full px-4 py-2.5 border border-slate-300 rounded-xl focus:ring-2 focus:ring-emerald-500 focus:border-transparent transition-all">
                </div>
                
                <div>
                    <label class="block text-sm font-semibold text-slate-700 mb-2">Kode Rak *</label>
                    <input type="text" name="code" required placeholder="Contoh: A-01"
                           class="w-full px-4 py-2.5 border border-slate-300 rounded-xl focus:ring-2 focus:ring-emerald-500 focus:border-transparent transition-all">
                </div>
                
                <div class="flex justify-end pt-2">
                    <button type="submit" class="px-6 py-2.5 bg-gradient-to-r from-emerald-500 to-emerald-600 text-white font-semibold rounded-xl shadow-lg shadow-emerald-500/30 hover:shadow-xl hover:-translate-y-0.5 transition-all">
                        <i data-lucide="save" class="w-4 h-4 inline-block mr-2"></i>Simpan
                    </button>
                </div>
            </form>
        </div>

        <?php if ($rackData['edit']): ?>
            <div class="bg-white rounded-2xl shadow-lg p-6 border-2 border-blue-200">
                <div class="flex items-start justify-between mb-6">
                    <div>
                        <h2 class="text-xl font-bold text-slate-800 flex items-center gap-2">
                            <i data-lucide="pencil" class="text-blue-600 w-5 h-5"></i>
                            Edit Rak
                        </h2>
                        <p class="text-sm text-slate-500 mt-1">Perbarui informasi rak yang sudah ada.</p>
                    </div>
                    <span class="px-3 py-1 bg-blue-100 text-blue-700 text-xs font-semibold rounded-full">ID #<?php echo (int)$rackData['edit']['id']; ?></span>
                </div>
                
                <form method="post" class="space-y-4">
                    <input type="hidden" name="csrf_token" value="<?php echo $csrfToken; ?>">
                    <input type="hidden" name="rack_action" value="update">
                    <input type="hidden" name="rack_id" value="<?php echo (int)$rackData['edit']['id']; ?>">
                    
                    <div>
                        <label class="block text-sm font-semibold text-slate-700 mb-2">Nama Rak *</label>
                        <input type="text" name="name" value="<?php echo sanitize($rackData['edit']['name']); ?>" required
                               class="w-full px-4 py-2.5 border border-slate-300 rounded-xl focus:ring-2 focus:ring-blue-500 focus:border-transparent transition-all">
                    </div>
                    
                    <div>
                        <label class="block text-sm font-semibold text-slate-700 mb-2">Kode Rak *</label>
                        <input type="text" name="code" value="<?php echo sanitize($rackData['edit']['code']); ?>" required
                               class="w-full px-4 py-2.5 border border-slate-300 rounded-xl focus:ring-2 focus:ring-blue-500 focus:border-transparent transition-all">
                    </div>
                    
                    <div class="flex gap-2 pt-2">
                        <button type="submit" class="flex-1 px-6 py-2.5 bg-gradient-to-r from-blue-500 to-blue-600 text-white font-semibold rounded-xl shadow-lg shadow-blue-500/30 hover:shadow-xl hover:-translate-y-0.5 transition-all">
                            <i data-lucide="save" class="w-4 h-4 inline-block mr-2"></i>Perbarui
                        </button>
                        <a href="racks.php" class="px-6 py-2.5 bg-slate-100 text-slate-700 font-semibold rounded-xl hover:bg-slate-200 transition-all">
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
                        Pilih rak melalui tombol <span class="font-semibold text-blue-600">Edit</span> di tabel untuk memuat detail ke panel ini.
                    </p>
                </div>
            </div>
        <?php endif; ?>
    </section>

    <section class="bg-white rounded-2xl shadow-lg p-6">
        <div class="flex items-center justify-between mb-6">
            <div>
                <h2 class="text-xl font-bold text-slate-800 flex items-center gap-2">
                    <i data-lucide="list" class="text-indigo-600 w-5 h-5"></i>
                    Daftar Rak
                </h2>
                <p class="text-sm text-slate-500 mt-1">Pantau persebaran koleksi dan kapasitas rak.</p>
            </div>
            <span class="px-4 py-2 bg-indigo-50 text-indigo-700 text-sm font-semibold rounded-xl">Total: <?php echo count($rackData['racks']); ?></span>
        </div>
        <div class="overflow-hidden rounded-xl border border-slate-200">
            <div class="overflow-x-auto">
                <table id="rackTable" class="w-full">
                    <thead class="bg-slate-50">
                        <tr class="text-xs uppercase tracking-wider text-slate-600">
                            <th class="px-6 py-4 text-left font-semibold">Nama</th>
                            <th class="px-6 py-4 text-left font-semibold">Kode</th>
                            <th class="px-6 py-4 text-left font-semibold">Dibuat</th>
                            <th class="px-6 py-4 text-right font-semibold">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                    <?php foreach ($rackData['racks'] as $rack): ?>
                        <tr class="hover:bg-slate-50 transition-colors">
                            <td class="px-6 py-4 font-medium text-slate-800"><?php echo sanitize($rack['name']); ?></td>
                            <td class="px-6 py-4 font-mono text-sm text-indigo-600"><?php echo sanitize($rack['code']); ?></td>
                            <td class="px-6 py-4 text-sm text-slate-500"><?php echo sanitize($rack['created_at']); ?></td>
                            <td class="px-6 py-4 text-right">
                                <div class="flex justify-end gap-2">
                                    <a href="racks.php?edit=<?php echo (int)$rack['id']; ?>" 
                                       class="px-4 py-2 bg-blue-50 text-blue-700 text-sm font-semibold rounded-lg hover:bg-blue-100 transition-colors">
                                        <i data-lucide="pencil" class="w-4 h-4 inline-block mr-1"></i>Edit
                                    </a>
                                    <form method="post" onsubmit="return confirm('Hapus rak ini?');" class="inline">
                                        <input type="hidden" name="csrf_token" value="<?php echo $csrfToken; ?>">
                                        <input type="hidden" name="rack_action" value="delete">
                                        <input type="hidden" name="rack_id" value="<?php echo (int)$rack['id']; ?>">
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
render_footer(true, ['rackTable'], $flash, $rackData['errors'], $notifications);
