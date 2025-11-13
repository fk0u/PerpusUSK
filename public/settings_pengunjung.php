<?php
/**
 * Halaman Pengaturan - Profil & Preferensi Pengguna
 * Aplikasi Web Perpustakaan Sederhana
 * (c) Al-Ghani Desta Setyawan - 13 November 2025
 * 
 * Fitur:
 * - Update profil (nama, email)
 * - Ganti password dengan validasi password lama
 * - Tampilkan informasi akun (ID, role, tanggal registrasi)
 * - Validasi email dan password minimum 6 karakter
 */

declare(strict_types=1);

require_once __DIR__ . '/../includes/init.php';
require_once __DIR__ . '/../includes/layout.php';
require_once __DIR__ . '/../includes/frontend/components.php';

// Pastikan user sudah login dan bukan petugas
require_login();
$user = current_user();
if ($user['role'] === 'petugas') {
    redirect('dashboard_petugas.php');
}

// Ambil data lengkap user dari database
$stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
$stmt->execute([$user['id']]);
$userData = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$userData) {
    set_flash('error', 'Data pengguna tidak ditemukan.');
    redirect('dashboard_pengunjung.php');
}

// Gabungkan data dari session dan database
$user = array_merge($user, $userData);

// Handler untuk update profil
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'update_profile') {
    // Validasi CSRF token
    if (!validate_csrf_token($_POST['csrf_token'] ?? '')) {
        set_flash('error', 'Token keamanan tidak valid.');
        redirect('settings_pengunjung.php');
    }
    
    $name = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    
    // Validasi nama - Harus diisi
    if (empty($name)) {
        set_flash('error', 'Nama harus diisi.');
        redirect('settings_pengunjung.php');
    }
    
    // Validasi email - Format harus valid
    if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        set_flash('error', 'Email tidak valid.');
        redirect('settings_pengunjung.php');
    }
    
    // Cek apakah email sudah digunakan user lain
    $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ? AND id != ?");
    $stmt->execute([$email, $user['id']]);
    if ($stmt->fetch()) {
        set_flash('error', 'Email sudah digunakan oleh pengguna lain.');
        redirect('settings_pengunjung.php');
    }
    
    // Update profil ke database
    $stmt = $pdo->prepare("UPDATE users SET name = ?, email = ? WHERE id = ?");
    $stmt->execute([$name, $email, $user['id']]);
    
    // Update session agar tidak perlu login ulang
    $_SESSION['user']['name'] = $name;
    $_SESSION['user']['email'] = $email;
    
    set_flash('success', 'Profil berhasil diperbarui.');
    redirect('settings_pengunjung.php');
}

// Handler untuk ganti password
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'change_password') {
    // Validasi CSRF token
    if (!validate_csrf_token($_POST['csrf_token'] ?? '')) {
        set_flash('error', 'Token keamanan tidak valid.');
        redirect('settings_pengunjung.php');
    }
    
    $currentPassword = $_POST['current_password'] ?? '';
    $newPassword = $_POST['new_password'] ?? '';
    $confirmPassword = $_POST['confirm_password'] ?? '';
    
    // Validasi - Semua field harus diisi
    if (empty($currentPassword) || empty($newPassword) || empty($confirmPassword)) {
        set_flash('error', 'Semua field password harus diisi.');
        redirect('settings_pengunjung.php');
    }
    
    // Verifikasi password lama - Ambil dari database
    $stmt = $pdo->prepare("SELECT password FROM users WHERE id = ?");
    $stmt->execute([$user['id']]);
    $userData = $stmt->fetch(PDO::FETCH_ASSOC);
    
    // Cek apakah password lama benar
    if (!$userData || !password_verify($currentPassword, $userData['password'])) {
        set_flash('error', 'Password saat ini tidak sesuai.');
        redirect('settings_pengunjung.php');
    }
    
    // Validasi - Password baru dan konfirmasi harus sama
    if ($newPassword !== $confirmPassword) {
        set_flash('error', 'Password baru dan konfirmasi tidak cocok.');
        redirect('settings_pengunjung.php');
    }
    
    // Validasi - Password minimal 6 karakter
    if (strlen($newPassword) < 6) {
        set_flash('error', 'Password baru minimal 6 karakter.');
        redirect('settings_pengunjung.php');
    }
    
    // Hash password baru dan update ke database
    $hashedPassword = password_hash($newPassword, PASSWORD_DEFAULT);
    $stmt = $pdo->prepare("UPDATE users SET password = ? WHERE id = ?");
    $stmt->execute([$hashedPassword, $user['id']]);
    
    set_flash('success', 'Password berhasil diubah.');
    redirect('settings_pengunjung.php');
}

$flash = get_flash();
$csrfToken = sanitize(ensure_csrf_token());

render_header('Pengaturan', false);

$navConfig = build_user_nav_config('settings', $user, [
    'brand' => 'Pengaturan',
    'brand_url' => 'settings_pengunjung.php',
    'user_caption' => 'Anggota Perpustakaan',
    'menu_id' => 'settings-navigation',
]);

render_app_shell_open($navConfig, [
    'title' => 'Pengaturan',
    'subtitle' => 'Kelola profil dan preferensi akun Anda',
    'meta' => [
        ['icon' => 'user', 'text' => sanitize($user['name'] ?? 'User')],
        ['icon' => 'envelope', 'text' => sanitize($user['email'] ?? '')],
    ],
]);
?>

<div class="absolute inset-0 bg-gradient-to-br from-indigo-50 via-blue-50 to-cyan-50 -z-10"></div>

<div class="mx-auto max-w-5xl space-y-6 px-4 sm:px-6 lg:px-8 py-6">
    
    <?php if ($flash): ?>
        <div class="rounded-2xl p-5 shadow-lg border-2 <?php echo $flash['type'] === 'success' ? 'bg-emerald-50 border-emerald-200 text-emerald-800' : 'bg-rose-50 border-rose-200 text-rose-800'; ?>">
            <div class="flex items-center gap-3">
                <i class="fa-solid fa-<?php echo $flash['type'] === 'success' ? 'circle-check' : 'circle-exclamation'; ?> text-xl"></i>
                <p class="font-semibold"><?php echo sanitize($flash['message']); ?></p>
            </div>
        </div>
    <?php endif; ?>
    
    <!-- Profile Information -->
    <section class="rounded-2xl bg-white shadow-xl shadow-indigo-500/10 border-2 border-indigo-100 overflow-hidden">
        <div class="bg-gradient-to-r from-indigo-600 to-blue-600 px-8 py-6">
            <div class="flex items-center gap-4">
                <div class="flex items-center justify-center w-14 h-14 rounded-xl bg-white/20 backdrop-blur-sm">
                    <i class="fa-solid fa-user-circle text-white text-2xl"></i>
                </div>
                <div>
                    <h2 class="text-2xl font-bold text-white">Informasi Profil</h2>
                    <p class="text-sm text-indigo-100">Perbarui data profil Anda</p>
                </div>
            </div>
        </div>
        
        <form method="POST" action="" class="p-8 space-y-6">
            <input type="hidden" name="csrf_token" value="<?php echo $csrfToken; ?>">
            <input type="hidden" name="action" value="update_profile">
            
            <div class="grid md:grid-cols-2 gap-6">
                <!-- Name -->
                <div>
                    <label class="flex items-center gap-2 text-sm font-bold text-slate-700 mb-2">
                        <i class="fa-solid fa-user text-indigo-600"></i>
                        Nama
                        <span class="text-rose-600">*</span>
                    </label>
                    <input type="text" name="name" value="<?php echo sanitize($user['name'] ?? ''); ?>" required
                        class="w-full px-4 py-3 rounded-xl border-2 border-slate-200 bg-slate-50 text-slate-700 font-medium focus:border-indigo-500 focus:bg-white focus:outline-none transition-all">
                </div>
                
                <!-- Email -->
                <div>
                    <label class="flex items-center gap-2 text-sm font-bold text-slate-700 mb-2">
                        <i class="fa-solid fa-envelope text-indigo-600"></i>
                        Email
                        <span class="text-rose-600">*</span>
                    </label>
                    <input type="email" name="email" value="<?php echo sanitize($user['email'] ?? ''); ?>" required
                        class="w-full px-4 py-3 rounded-xl border-2 border-slate-200 bg-slate-50 text-slate-700 font-medium focus:border-indigo-500 focus:bg-white focus:outline-none transition-all">
                </div>
            </div>
            
            <div class="p-5 rounded-xl bg-blue-50 border-2 border-blue-200">
                <div class="flex gap-3">
                    <i class="fa-solid fa-info-circle text-blue-600 text-xl shrink-0 mt-0.5"></i>
                    <div>
                        <p class="font-bold text-blue-800 mb-1">Informasi:</p>
                        <p class="text-sm text-blue-700">Database hanya menyimpan nama dan email. Untuk update data lainnya, hubungi petugas perpustakaan.</p>
                    </div>
                </div>
            </div>
            
            <!-- Submit -->
            <div class="flex items-center justify-end gap-4 pt-4 border-t border-slate-200">
                <button type="submit" class="inline-flex items-center gap-2 px-8 py-3.5 text-sm font-bold text-white bg-gradient-to-r from-indigo-600 to-blue-600 hover:from-indigo-700 hover:to-blue-700 rounded-xl shadow-lg shadow-indigo-500/30 transition-all">
                    <i class="fa-solid fa-save"></i>
                    Simpan Perubahan
                </button>
            </div>
        </form>
    </section>
    
    <!-- Change Password -->
    <section class="rounded-2xl bg-white shadow-xl shadow-purple-500/10 border-2 border-purple-100 overflow-hidden">
        <div class="bg-gradient-to-r from-purple-600 to-pink-600 px-8 py-6">
            <div class="flex items-center gap-4">
                <div class="flex items-center justify-center w-14 h-14 rounded-xl bg-white/20 backdrop-blur-sm">
                    <i class="fa-solid fa-lock text-white text-2xl"></i>
                </div>
                <div>
                    <h2 class="text-2xl font-bold text-white">Ubah Password</h2>
                    <p class="text-sm text-purple-100">Perbarui password akun Anda</p>
                </div>
            </div>
        </div>
        
        <form method="POST" action="" class="p-8 space-y-6">
            <input type="hidden" name="csrf_token" value="<?php echo $csrfToken; ?>">
            <input type="hidden" name="action" value="change_password">
            
            <div class="p-5 rounded-xl bg-amber-50 border-2 border-amber-200">
                <div class="flex gap-3">
                    <i class="fa-solid fa-shield-halved text-amber-600 text-xl shrink-0 mt-0.5"></i>
                    <div>
                        <p class="font-bold text-amber-800 mb-1">Tips Keamanan Password:</p>
                        <ul class="text-sm text-amber-700 space-y-1 list-disc list-inside">
                            <li>Gunakan minimal 6 karakter</li>
                            <li>Kombinasikan huruf besar, kecil, dan angka</li>
                            <li>Jangan gunakan password yang mudah ditebak</li>
                        </ul>
                    </div>
                </div>
            </div>
            
            <div class="space-y-4">
                <!-- Current Password -->
                <div>
                    <label class="flex items-center gap-2 text-sm font-bold text-slate-700 mb-2">
                        <i class="fa-solid fa-key text-purple-600"></i>
                        Password Saat Ini
                        <span class="text-rose-600">*</span>
                    </label>
                    <input type="password" name="current_password" required
                        class="w-full px-4 py-3 rounded-xl border-2 border-slate-200 bg-slate-50 text-slate-700 font-medium focus:border-purple-500 focus:bg-white focus:outline-none transition-all">
                </div>
                
                <!-- New Password -->
                <div>
                    <label class="flex items-center gap-2 text-sm font-bold text-slate-700 mb-2">
                        <i class="fa-solid fa-lock text-purple-600"></i>
                        Password Baru
                        <span class="text-rose-600">*</span>
                    </label>
                    <input type="password" name="new_password" required minlength="6"
                        class="w-full px-4 py-3 rounded-xl border-2 border-slate-200 bg-slate-50 text-slate-700 font-medium focus:border-purple-500 focus:bg-white focus:outline-none transition-all">
                </div>
                
                <!-- Confirm Password -->
                <div>
                    <label class="flex items-center gap-2 text-sm font-bold text-slate-700 mb-2">
                        <i class="fa-solid fa-check-double text-purple-600"></i>
                        Konfirmasi Password Baru
                        <span class="text-rose-600">*</span>
                    </label>
                    <input type="password" name="confirm_password" required minlength="6"
                        class="w-full px-4 py-3 rounded-xl border-2 border-slate-200 bg-slate-50 text-slate-700 font-medium focus:border-purple-500 focus:bg-white focus:outline-none transition-all">
                </div>
            </div>
            
            <!-- Submit -->
            <div class="flex items-center justify-end gap-4 pt-4 border-t border-slate-200">
                <button type="submit" class="inline-flex items-center gap-2 px-8 py-3.5 text-sm font-bold text-white bg-gradient-to-r from-purple-600 to-pink-600 hover:from-purple-700 hover:to-pink-700 rounded-xl shadow-lg shadow-purple-500/30 transition-all">
                    <i class="fa-solid fa-key"></i>
                    Ubah Password
                </button>
            </div>
        </form>
    </section>
    
    <!-- Account Info -->
    <section class="rounded-2xl bg-white shadow-xl shadow-slate-500/10 border-2 border-slate-100 overflow-hidden">
        <div class="bg-gradient-to-r from-slate-600 to-slate-700 px-8 py-6">
            <div class="flex items-center gap-4">
                <div class="flex items-center justify-center w-14 h-14 rounded-xl bg-white/20 backdrop-blur-sm">
                    <i class="fa-solid fa-info-circle text-white text-2xl"></i>
                </div>
                <div>
                    <h2 class="text-2xl font-bold text-white">Informasi Akun</h2>
                    <p class="text-sm text-slate-100">Detail akun dan statistik</p>
                </div>
            </div>
        </div>
        
        <div class="p-8">
            <div class="grid md:grid-cols-2 gap-6">
                <div class="flex items-start gap-4 p-5 rounded-xl bg-gradient-to-br from-slate-50 to-blue-50 border-2 border-blue-100">
                    <div class="flex items-center justify-center w-12 h-12 rounded-lg bg-blue-100 shrink-0">
                        <i class="fa-solid fa-id-card text-blue-600 text-xl"></i>
                    </div>
                    <div>
                        <p class="text-xs font-bold text-slate-500 uppercase tracking-wider mb-1">ID Anggota</p>
                        <p class="text-lg font-bold text-slate-800">#<?php echo str_pad((string)$user['id'], 5, '0', STR_PAD_LEFT); ?></p>
                    </div>
                </div>
                
                <div class="flex items-start gap-4 p-5 rounded-xl bg-gradient-to-br from-slate-50 to-purple-50 border-2 border-purple-100">
                    <div class="flex items-center justify-center w-12 h-12 rounded-lg bg-purple-100 shrink-0">
                        <i class="fa-solid fa-shield-halved text-purple-600 text-xl"></i>
                    </div>
                    <div>
                        <p class="text-xs font-bold text-slate-500 uppercase tracking-wider mb-1">Role</p>
                        <p class="text-lg font-bold text-slate-800"><?php echo sanitize(ucfirst($user['role'] ?? 'Pengunjung')); ?></p>
                    </div>
                </div>
                
                <div class="flex items-start gap-4 p-5 rounded-xl bg-gradient-to-br from-slate-50 to-emerald-50 border-2 border-emerald-100">
                    <div class="flex items-center justify-center w-12 h-12 rounded-lg bg-emerald-100 shrink-0">
                        <i class="fa-solid fa-calendar-plus text-emerald-600 text-xl"></i>
                    </div>
                    <div>
                        <p class="text-xs font-bold text-slate-500 uppercase tracking-wider mb-1">Terdaftar Sejak</p>
                        <p class="text-lg font-bold text-slate-800"><?php echo date('d M Y', strtotime($user['created_at'])); ?></p>
                    </div>
                </div>
                
                <div class="flex items-start gap-4 p-5 rounded-xl bg-gradient-to-br from-slate-50 to-amber-50 border-2 border-amber-100">
                    <div class="flex items-center justify-center w-12 h-12 rounded-lg bg-amber-100 shrink-0">
                        <i class="fa-solid fa-envelope text-amber-600 text-xl"></i>
                    </div>
                    <div>
                        <p class="text-xs font-bold text-slate-500 uppercase tracking-wider mb-1">Email Terdaftar</p>
                        <p class="text-sm font-bold text-slate-800 break-all"><?php echo sanitize($user['email'] ?? '-'); ?></p>
                    </div>
                </div>
            </div>
        </div>
    </section>
    
    <!-- Danger Zone -->
    <section class="rounded-2xl bg-white shadow-xl shadow-rose-500/10 border-2 border-rose-200 overflow-hidden">
        <div class="bg-gradient-to-r from-rose-600 to-red-600 px-8 py-6">
            <div class="flex items-center gap-4">
                <div class="flex items-center justify-center w-14 h-14 rounded-xl bg-white/20 backdrop-blur-sm">
                    <i class="fa-solid fa-triangle-exclamation text-white text-2xl"></i>
                </div>
                <div>
                    <h2 class="text-2xl font-bold text-white">Zona Bahaya</h2>
                    <p class="text-sm text-rose-100">Tindakan yang memerlukan perhatian khusus</p>
                </div>
            </div>
        </div>
        
        <div class="p-8">
            <div class="p-6 rounded-xl bg-rose-50 border-2 border-rose-200">
                <div class="flex items-start justify-between gap-6">
                    <div>
                        <h3 class="text-lg font-bold text-rose-800 mb-2">Hapus Akun</h3>
                        <p class="text-sm text-rose-600">
                            Menghapus akun bersifat permanen dan tidak dapat dibatalkan. Semua data Anda akan hilang.
                        </p>
                    </div>
                    <button type="button" disabled class="shrink-0 inline-flex items-center gap-2 px-6 py-3 text-sm font-bold text-slate-400 bg-slate-100 rounded-xl border-2 border-slate-200 cursor-not-allowed">
                        <i class="fa-solid fa-trash"></i>
                        Hapus Akun
                    </button>
                </div>
                <p class="text-xs text-rose-600 mt-4">
                    <i class="fa-solid fa-info-circle mr-1"></i>
                    Hubungi petugas perpustakaan untuk menghapus akun Anda.
                </p>
            </div>
        </div>
    </section>
</div>

<?php
render_app_shell_close();
render_footer(false, [], $flash, [], []);
?>
