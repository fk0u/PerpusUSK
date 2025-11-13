<?php
/**
 * Kelola Pengguna - Staff Portal
 * Manajemen user, role, dan akses sistem dengan UI modern
 * 
 * Fitur:
 * - Statistics cards (total users, petugas, pengunjung, active)
 * - Modern table dengan role badges
 * - Modal untuk edit role
 * - Modal detail user (history peminjaman)
 * - Delete user dengan konfirmasi
 * 
 * @author Al-Ghani Desta Setyawan
 * @date 12 November 2025
 */

declare(strict_types=1);

require_once __DIR__ . '/../includes/init.php';
require_once __DIR__ . '/../includes/layout.php';
require_once __DIR__ . '/../includes/frontend/components.php';
require_once __DIR__ . '/../includes/user_service.php';

require_login('petugas');

// Handler untuk aksi user (update role, delete)
$userData = handle_user_actions($pdo);
$flash = get_flash();
$csrfToken = sanitize(ensure_csrf_token());
$currentUser = current_user();

// Notifikasi
$notifications = [];
if (!empty($userData['message'])) {
    $type = stripos($userData['message'], 'gagal') !== false ? 'error' : 'success';
    $notifications[] = ['type' => $type, 'text' => $userData['message']];
}

// Hitung statistik
$totalUsers = count($userData['users']);
$totalPetugas = count(array_filter($userData['users'], fn($u) => $u['role'] === 'petugas'));
$totalPengunjung = count(array_filter($userData['users'], fn($u) => $u['role'] === 'pengunjung'));
$activeUsers = $totalUsers; // Semua user dianggap active (bisa ditambah logic berdasarkan last_login)

render_header('Kelola Pengguna', true);

$navConfig = build_staff_nav_config('users', $currentUser, [
    'brand' => 'Kelola Pengguna',
    'brand_url' => 'users.php',
    'menu_id' => 'staff-nav-users',
]);

render_app_shell_open($navConfig, [
    'title' => 'Manajemen Pengguna',
    'subtitle' => 'Kelola peran dan akun aktif agar akses aplikasi lebih aman dan terkontrol.',
    'meta' => [
        ['icon' => 'users', 'text' => 'Total: ' . $totalUsers . ' akun'],
    ],
]);
?>

<div class="mx-auto max-w-7xl space-y-8 px-4 py-6">
    
    <!-- Statistics Cards -->
    <section class="grid gap-5 sm:grid-cols-2 xl:grid-cols-4">
        
        <!-- Total Users -->
        <div class="relative overflow-hidden rounded-2xl bg-white p-6 shadow-lg shadow-indigo-100/50 border border-indigo-100/50 transition-all hover:shadow-xl hover:-translate-y-1">
            <div class="absolute top-0 right-0 w-32 h-32 bg-gradient-to-br from-indigo-400/10 to-indigo-600/10 rounded-full -mr-16 -mt-16"></div>
            <div class="relative">
                <div class="flex items-center justify-between mb-3">
                    <div class="flex items-center justify-center w-12 h-12 rounded-xl bg-gradient-to-br from-indigo-500 to-purple-600 shadow-lg shadow-indigo-500/30">
                        <i data-lucide="users" class="text-white w-5 h-5"></i>
                    </div>
                </div>
                <div class="space-y-1">
                    <p class="text-sm font-medium text-slate-500 uppercase tracking-wider">Total</p>
                    <p class="text-3xl font-bold text-slate-800"><?php echo $totalUsers; ?></p>
                    <p class="text-xs text-slate-500 mt-1">Pengguna Terdaftar</p>
                </div>
            </div>
        </div>
        
        <!-- Total Petugas -->
        <div class="relative overflow-hidden rounded-2xl bg-white p-6 shadow-lg shadow-blue-100/50 border border-blue-100/50 transition-all hover:shadow-xl hover:-translate-y-1">
            <div class="absolute top-0 right-0 w-32 h-32 bg-gradient-to-br from-blue-400/10 to-blue-600/10 rounded-full -mr-16 -mt-16"></div>
            <div class="relative">
                <div class="flex items-center justify-between mb-3">
                    <div class="flex items-center justify-center w-12 h-12 rounded-xl bg-gradient-to-br from-blue-500 to-cyan-600 shadow-lg shadow-blue-500/30">
                        <i data-lucide="briefcase" class="text-white w-5 h-5"></i>
                    </div>
                </div>
                <div class="space-y-1">
                    <p class="text-sm font-medium text-slate-500 uppercase tracking-wider">Staff</p>
                    <p class="text-3xl font-bold text-slate-800"><?php echo $totalPetugas; ?></p>
                    <p class="text-xs text-slate-500 mt-1">Petugas Aktif</p>
                </div>
            </div>
        </div>
        
        <!-- Total Pengunjung -->
        <div class="relative overflow-hidden rounded-2xl bg-white p-6 shadow-lg shadow-emerald-100/50 border border-emerald-100/50 transition-all hover:shadow-xl hover:-translate-y-1">
            <div class="absolute top-0 right-0 w-32 h-32 bg-gradient-to-br from-emerald-400/10 to-emerald-600/10 rounded-full -mr-16 -mt-16"></div>
            <div class="relative">
                <div class="flex items-center justify-between mb-3">
                    <div class="flex items-center justify-center w-12 h-12 rounded-xl bg-gradient-to-br from-emerald-500 to-green-600 shadow-lg shadow-emerald-500/30">
                        <i data-lucide="user" class="text-white w-5 h-5"></i>
                    </div>
                </div>
                <div class="space-y-1">
                    <p class="text-sm font-medium text-slate-500 uppercase tracking-wider">Member</p>
                    <p class="text-3xl font-bold text-slate-800"><?php echo $totalPengunjung; ?></p>
                    <p class="text-xs text-slate-500 mt-1">Pengunjung</p>
                </div>
            </div>
        </div>
        
        <!-- Active Users -->
        <div class="relative overflow-hidden rounded-2xl bg-white p-6 shadow-lg shadow-amber-100/50 border border-amber-100/50 transition-all hover:shadow-xl hover:-translate-y-1">
            <div class="absolute top-0 right-0 w-32 h-32 bg-gradient-to-br from-amber-400/10 to-amber-600/10 rounded-full -mr-16 -mt-16"></div>
            <div class="relative">
                <div class="flex items-center justify-between mb-3">
                    <div class="flex items-center justify-center w-12 h-12 rounded-xl bg-gradient-to-br from-amber-500 to-orange-600 shadow-lg shadow-amber-500/30">
                        <i data-lucide="circle-check" class="text-white w-5 h-5"></i>
                    </div>
                </div>
                <div class="space-y-1">
                    <p class="text-sm font-medium text-slate-500 uppercase tracking-wider">Active</p>
                    <p class="text-3xl font-bold text-slate-800"><?php echo $activeUsers; ?></p>
                    <p class="text-xs text-slate-500 mt-1">Akun Aktif</p>
                </div>
            </div>
        </div>
        
    </section>
    
    <!-- Users Table -->
    <section class="bg-white rounded-3xl shadow-xl border border-slate-100 overflow-hidden">
        <div class="p-6 border-b border-slate-100 bg-gradient-to-r from-slate-50 to-indigo-50">
            <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4">
                <div>
                    <h2 class="text-2xl font-black text-slate-800 flex items-center gap-2">
                        <i data-lucide="list" class="text-indigo-600 w-6 h-6"></i>
                        Daftar Pengguna
                    </h2>
                    <p class="text-sm text-slate-600 mt-1">Kelola role dan akses pengguna sistem perpustakaan</p>
                </div>
                <div class="flex items-center gap-2">
                    <span class="inline-flex items-center gap-2 px-4 py-2 rounded-xl bg-white border-2 border-indigo-100 text-sm font-bold text-indigo-700">
                        <i data-lucide="database" class="w-4 h-4"></i>
                        <?php echo $totalUsers; ?> Total
                    </span>
                </div>
            </div>
        </div>
        
        <div class="p-6">
            <div class="overflow-x-auto">
                <table id="userTable" class="w-full">
                    <thead>
                        <tr class="border-b-2 border-slate-200">
                            <th class="text-left py-4 px-4 text-xs font-bold text-slate-600 uppercase tracking-wider">Pengguna</th>
                            <th class="text-left py-4 px-4 text-xs font-bold text-slate-600 uppercase tracking-wider">Email</th>
                            <th class="text-left py-4 px-4 text-xs font-bold text-slate-600 uppercase tracking-wider">Role</th>
                            <th class="text-left py-4 px-4 text-xs font-bold text-slate-600 uppercase tracking-wider">Terdaftar</th>
                            <th class="text-center py-4 px-4 text-xs font-bold text-slate-600 uppercase tracking-wider">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($userData['users'])): ?>
                            <tr>
                                <td colspan="5" class="text-center py-12">
                                    <i data-lucide="users" class="text-slate-300 w-20 h-20 mb-3 mx-auto"></i>
                                    <p class="text-slate-500 font-medium">Tidak ada pengguna</p>
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($userData['users'] as $user): 
                                $isCurrentUser = (int)$user['id'] === (int)$currentUser['id'];
                                $isPetugas = $user['role'] === 'petugas';
                            ?>
                                <tr class="border-b border-slate-100 hover:bg-indigo-50/50 transition-colors">
                                    <!-- User Info -->
                                    <td class="py-4 px-4">
                                        <div class="flex items-center gap-3">
                                            <div class="flex items-center justify-center w-10 h-10 rounded-full bg-gradient-to-br from-indigo-500 to-purple-600 text-white font-bold shadow-md">
                                                <?php echo strtoupper(substr($user['name'], 0, 1)); ?>
                                            </div>
                                            <div>
                                                <p class="font-bold text-slate-800 text-sm flex items-center gap-2">
                                                    <?php echo sanitize($user['name']); ?>
                                                    <?php if ($isCurrentUser): ?>
                                                        <span class="text-xs px-2 py-0.5 rounded-full bg-blue-100 text-blue-700 font-bold">Anda</span>
                                                    <?php endif; ?>
                                                </p>
                                                <p class="text-xs text-slate-500">ID: <?php echo $user['id']; ?></p>
                                            </div>
                                        </div>
                                    </td>
                                    
                                    <!-- Email -->
                                    <td class="py-4 px-4">
                                        <div class="flex items-center gap-2">
                                            <i data-lucide="mail" class="text-slate-400 w-3 h-3"></i>
                                            <span class="text-sm text-slate-700"><?php echo sanitize($user['email']); ?></span>
                                        </div>
                                    </td>
                                    
                                    <!-- Role Badge -->
                                    <td class="py-4 px-4">
                                        <?php if ($isPetugas): ?>
                                            <span class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-full text-xs font-bold bg-blue-100 text-blue-700 border-2 border-blue-200">
                                                <i data-lucide="briefcase" class="w-3 h-3"></i>
                                                Petugas
                                            </span>
                                        <?php else: ?>
                                            <span class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-full text-xs font-bold bg-emerald-100 text-emerald-700 border-2 border-emerald-200">
                                                <i data-lucide="user" class="w-3 h-3"></i>
                                                Pengunjung
                                            </span>
                                        <?php endif; ?>
                                    </td>
                                    
                                    <!-- Created Date -->
                                    <td class="py-4 px-4">
                                        <div class="flex items-center gap-2">
                                            <i data-lucide="calendar" class="text-slate-400 w-3 h-3"></i>
                                            <span class="text-sm text-slate-600"><?php echo date('d/m/Y', strtotime($user['created_at'])); ?></span>
                                        </div>
                                    </td>
                                    
                                    <!-- Actions -->
                                    <td class="py-4 px-4">
                                        <div class="flex items-center justify-center gap-2">
                                            <!-- Tombol Edit Role -->
                                            <button type="button"
                                                class="edit-role-btn inline-flex items-center gap-1.5 px-3 py-2 text-xs font-bold text-white bg-gradient-to-r from-blue-500 to-blue-600 hover:from-blue-600 hover:to-blue-700 rounded-lg shadow-md hover:shadow-lg transition-all"
                                                data-user-id="<?php echo (int)$user['id']; ?>"
                                                data-user-name="<?php echo sanitize($user['name']); ?>"
                                                data-user-email="<?php echo sanitize($user['email']); ?>"
                                                data-user-role="<?php echo sanitize($user['role']); ?>">
                                                <i data-lucide="pencil" class="w-3 h-3"></i>
                                                Edit
                                            </button>
                                            
                                            <!-- Tombol Delete (tidak untuk diri sendiri) -->
                                            <?php if (!$isCurrentUser): ?>
                                                <button type="button"
                                                    class="delete-user-btn inline-flex items-center gap-1.5 px-3 py-2 text-xs font-bold text-white bg-gradient-to-r from-rose-500 to-red-600 hover:from-rose-600 hover:to-red-700 rounded-lg shadow-md hover:shadow-lg transition-all"
                                                    data-user-id="<?php echo (int)$user['id']; ?>"
                                                    data-user-name="<?php echo sanitize($user['name']); ?>">
                                                    <i data-lucide="trash-2" class="w-3 h-3"></i>
                                                    Hapus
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
        </div>
    </section>
</div>

<?php
render_app_shell_close();
?>

<!-- Modal Edit Role -->
<div id="editRoleModal" class="fixed inset-0 z-50 hidden">
    <div class="absolute inset-0 bg-gradient-to-br from-slate-900/80 to-blue-900/80 backdrop-blur-sm" data-modal-dismiss-edit></div>
    
    <div class="relative h-full flex items-center justify-center p-4">
        <div class="relative max-w-md w-full bg-white rounded-3xl shadow-2xl overflow-hidden">
            
            <div class="bg-gradient-to-r from-blue-500 to-blue-600 px-6 py-5">
                <div class="flex items-center gap-3">
                    <div class="flex items-center justify-center w-12 h-12 rounded-xl bg-white/20 backdrop-blur-sm">
                        <i data-lucide="pencil" class="text-white w-6 h-6"></i>
                    </div>
                    <div>
                        <h3 class="text-xl font-bold text-white">Edit Role Pengguna</h3>
                        <p class="text-sm text-blue-100">Ubah hak akses pengguna</p>
                    </div>
                </div>
            </div>
            
            <form method="POST" action="" class="p-6 space-y-6">
                <input type="hidden" name="csrf_token" value="<?php echo $csrfToken; ?>">
                <input type="hidden" name="user_action" value="update_role">
                <input type="hidden" name="user_id" id="editUserId" value="">
                
                <div class="p-5 rounded-xl bg-gradient-to-br from-slate-50 to-blue-50 border-2 border-blue-100">
                    <p class="text-sm text-slate-600 mb-2">Nama Pengguna:</p>
                    <p class="text-lg font-bold text-slate-800" id="editUserName">-</p>
                    <div class="flex items-center gap-2 mt-2">
                        <i data-lucide="mail" class="text-slate-400 w-3 h-3"></i>
                        <p class="text-sm text-slate-600" id="editUserEmail">-</p>
                    </div>
                </div>
                
                <div>
                    <label class="block text-sm font-bold text-slate-700 mb-3">
                        <i data-lucide="user-cog" class="inline-block mr-2 w-4 h-4"></i>
                        Role / Hak Akses
                    </label>
                    <select name="role" id="editUserRole" required
                        class="w-full px-4 py-3 rounded-xl border-2 border-slate-200 focus:border-blue-500 focus:ring-4 focus:ring-blue-500/20 transition-all text-sm font-medium">
                        <option value="petugas">Petugas (Staff)</option>
                        <option value="pengunjung">Pengunjung (Member)</option>
                    </select>
                    <p class="text-xs text-slate-500 mt-2">
                        <i data-lucide="info" class="inline-block mr-1 w-3 h-3"></i>
                        Petugas memiliki akses penuh untuk mengelola sistem
                    </p>
                </div>
                
                <div class="flex gap-3">
                    <button type="button" class="flex-1 px-6 py-3 rounded-xl text-sm font-bold text-slate-600 bg-slate-100 hover:bg-slate-200 transition-all" data-modal-dismiss-edit>
                        <i data-lucide="x" class="inline-block mr-2 w-4 h-4"></i>
                        Batal
                    </button>
                    <button type="submit" class="flex-1 px-6 py-3 rounded-xl text-sm font-bold text-white bg-gradient-to-r from-blue-500 to-blue-600 hover:from-blue-600 hover:to-blue-700 shadow-lg transition-all">
                        <i data-lucide="check" class="inline-block mr-2 w-4 h-4"></i>
                        Simpan
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modal Delete Confirmation -->
<div id="deleteModal" class="fixed inset-0 z-50 hidden">
    <div class="absolute inset-0 bg-gradient-to-br from-slate-900/80 to-red-900/80 backdrop-blur-sm" data-modal-dismiss-delete></div>
    
    <div class="relative h-full flex items-center justify-center p-4">
        <div class="relative max-w-md w-full bg-white rounded-3xl shadow-2xl overflow-hidden">
            
            <div class="bg-gradient-to-r from-rose-500 to-red-600 px-6 py-5">
                <div class="flex items-center gap-3">
                    <div class="flex items-center justify-center w-12 h-12 rounded-xl bg-white/20 backdrop-blur-sm">
                        <i data-lucide="trash-2" class="text-white w-6 h-6"></i>
                    </div>
                    <div>
                        <h3 class="text-xl font-bold text-white">Hapus Pengguna</h3>
                        <p class="text-sm text-rose-100">Konfirmasi penghapusan akun</p>
                    </div>
                </div>
            </div>
            
            <form method="POST" action="" class="p-6 space-y-6 confirm-form-modal" data-confirm-message="Apakah Anda benar-benar yakin ingin menghapus pengguna ini? Data tidak dapat dikembalikan.">
                <input type="hidden" name="csrf_token" value="<?php echo $csrfToken; ?>">
                <input type="hidden" name="user_action" value="delete">
                <input type="hidden" name="user_id" id="deleteUserId" value="">
                
                <div class="p-5 rounded-xl bg-gradient-to-br from-rose-50 to-red-50 border-2 border-rose-200">
                    <div class="flex items-center gap-3 mb-3">
                        <i data-lucide="alert-triangle" class="text-rose-600 w-8 h-8"></i>
                        <div>
                            <p class="text-sm font-bold text-rose-800">Peringatan!</p>
                            <p class="text-xs text-rose-600">Tindakan ini tidak dapat dibatalkan</p>
                        </div>
                    </div>
                    <p class="text-sm text-slate-700">
                        Apakah Anda yakin ingin menghapus akun pengguna:
                    </p>
                    <p class="text-lg font-bold text-slate-800 mt-2" id="deleteUserName">-</p>
                </div>
                
                <div class="p-4 rounded-xl bg-amber-50 border-2 border-amber-200">
                    <p class="text-xs text-amber-800">
                        <i data-lucide="info" class="inline-block mr-1 w-3 h-3"></i>
                        <strong>Catatan:</strong> Data peminjaman yang terkait dengan pengguna ini akan tetap ada dalam sistem untuk keperluan arsip.
                    </p>
                </div>
                
                <div class="flex gap-3">
                    <button type="button" class="flex-1 px-6 py-3 rounded-xl text-sm font-bold text-slate-600 bg-slate-100 hover:bg-slate-200 transition-all" data-modal-dismiss-delete>
                        <i data-lucide="x" class="inline-block mr-2 w-4 h-4"></i>
                        Batal
                    </button>
                    <button type="submit" class="flex-1 px-6 py-3 rounded-xl text-sm font-bold text-white bg-gradient-to-r from-rose-500 to-red-600 hover:from-rose-600 hover:to-red-700 shadow-lg transition-all">
                        <i data-lucide="trash-2" class="inline-block mr-2 w-4 h-4"></i>
                        Hapus
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
// JavaScript untuk halaman kelola pengguna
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

    // Modal Edit Role
    const editModal = document.getElementById('editRoleModal');
    
    document.body.addEventListener('click', function(e) {
        const button = e.target.closest('.edit-role-btn');
        if (!button) return;
        
        e.preventDefault();
        
        document.getElementById('editUserId').value = button.getAttribute('data-user-id');
        document.getElementById('editUserName').textContent = button.getAttribute('data-user-name');
        document.getElementById('editUserEmail').textContent = button.getAttribute('data-user-email');
        document.getElementById('editUserRole').value = button.getAttribute('data-user-role');
        
        editModal.classList.remove('hidden');
        document.body.classList.add('overflow-hidden');
    });
    
    document.querySelectorAll('[data-modal-dismiss-edit]').forEach(element => {
        element.addEventListener('click', function() {
            editModal.classList.add('hidden');
            document.body.classList.remove('overflow-hidden');
        });
    });
    
    // Modal Delete
    const deleteModal = document.getElementById('deleteModal');
    
    document.body.addEventListener('click', function(e) {
        const button = e.target.closest('.delete-user-btn');
        if (!button) return;
        
        e.preventDefault();
        
        document.getElementById('deleteUserId').value = button.getAttribute('data-user-id');
        document.getElementById('deleteUserName').textContent = button.getAttribute('data-user-name');
        
        deleteModal.classList.remove('hidden');
        document.body.classList.add('overflow-hidden');
    });
    
    document.querySelectorAll('[data-modal-dismiss-delete]').forEach(element => {
        element.addEventListener('click', function() {
            deleteModal.classList.add('hidden');
            document.body.classList.remove('overflow-hidden');
        });
    });
    
    // ESC key to close modals
    document.addEventListener('keydown', function(e) {
        if (e.key === 'Escape') {
            editModal.classList.add('hidden');
            deleteModal.classList.add('hidden');
            document.body.classList.remove('overflow-hidden');
        }
    });
});
</script>

<?php
