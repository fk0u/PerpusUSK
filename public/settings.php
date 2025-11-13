<?php
/**
 * Simple Library Web App
 * (c) Al-Ghani Desta Setyawan - 13 November 2025
 */

declare(strict_types=1);

require_once __DIR__ . '/../includes/init.php';
require_once __DIR__ . '/../includes/layout.php';
require_once __DIR__ . '/../includes/frontend/components.php';
require_once __DIR__ . '/../includes/setting_service.php';

require_login('petugas');

// ambil konfigurasi global lewat service supaya perubahan tetap konsisten di endpoint lain
$settingData = handle_setting_actions($pdo);
$flash = get_flash();
$csrfToken = sanitize(ensure_csrf_token());
$user = current_user();
$notifications = [];
if (!empty($settingData['message'])) {
    $type = stripos($settingData['message'], 'gagal') !== false ? 'error' : 'success';
    $notifications[] = ['type' => $type, 'text' => $settingData['message']];
}

$settings = $settingData['settings'];
$siteName = $settings['site_name'] ?? '';
$siteDescription = $settings['site_description'] ?? '';
$contactEmail = $settings['contact_email'] ?? '';

render_header('Pengaturan Sistem', true);

$navConfig = build_staff_nav_config('settings', $user, [
    'brand' => 'Pengaturan Sistem',
    'brand_url' => 'settings.php',
    'menu_id' => 'staff-nav-settings',
]);

render_app_shell_open($navConfig, [
    'title' => 'Pengaturan Sistem',
    'subtitle' => 'Lengkapi identitas sistem agar tampilan landing page dan email notifikasi tetap konsisten.',
    'meta' => [
        ['icon' => 'settings', 'text' => 'Konfigurasi Aplikasi'],
    ],
]);
?>
<div class="absolute inset-0 bg-gradient-to-br from-slate-50 via-blue-50/30 to-indigo-50/20 -z-10"></div>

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
        <!-- Pengaturan Sistem -->
        <div class="relative overflow-hidden rounded-2xl bg-white p-6 shadow-lg shadow-blue-100/50 border border-blue-100/50 transition-all hover:shadow-xl hover:-translate-y-1">
            <div class="absolute top-0 right-0 w-32 h-32 bg-gradient-to-br from-blue-400/10 to-blue-600/10 rounded-full -mr-16 -mt-16"></div>
            <div class="relative">
                <div class="flex items-center justify-between mb-3">
                    <div class="flex items-center justify-center w-12 h-12 rounded-xl bg-gradient-to-br from-blue-500 to-blue-600 shadow-lg shadow-blue-500/30">
                        <i data-lucide="settings" class="text-white w-5 h-5"></i>
                    </div>
                </div>
                <div class="space-y-1">
                    <p class="text-sm font-medium text-slate-500 uppercase tracking-wider">Konfigurasi</p>
                    <p class="text-3xl font-bold text-slate-800">Sistem</p>
                    <p class="text-xs text-slate-500 mt-1">Pengaturan aplikasi</p>
                </div>
            </div>
        </div>

        <!-- Status Sistem -->
        <div class="relative overflow-hidden rounded-2xl bg-white p-6 shadow-lg shadow-emerald-100/50 border border-emerald-100/50 transition-all hover:shadow-xl hover:-translate-y-1">
            <div class="absolute top-0 right-0 w-32 h-32 bg-gradient-to-br from-emerald-400/10 to-emerald-600/10 rounded-full -mr-16 -mt-16"></div>
            <div class="relative">
                <div class="flex items-center justify-between mb-3">
                    <div class="flex items-center justify-center w-12 h-12 rounded-xl bg-gradient-to-br from-emerald-500 to-emerald-600 shadow-lg shadow-emerald-500/30">
                        <i data-lucide="circle-check" class="text-white w-5 h-5"></i>
                    </div>
                </div>
                <div class="space-y-1">
                    <p class="text-sm font-medium text-slate-500 uppercase tracking-wider">Status</p>
                    <p class="text-3xl font-bold text-slate-800">Aktif</p>
                    <p class="text-xs text-slate-500 mt-1">Sistem berjalan normal</p>
                </div>
            </div>
        </div>

        <!-- Info Card -->
        <div class="relative overflow-hidden rounded-2xl bg-gradient-to-br from-indigo-500 to-blue-600 p-6 shadow-lg shadow-indigo-500/50 transition-all hover:shadow-xl hover:-translate-y-1">
            <div class="absolute top-0 right-0 w-32 h-32 bg-white/10 rounded-full -mr-16 -mt-16"></div>
            <div class="relative">
                <div class="flex items-center justify-between mb-3">
                    <div class="flex items-center justify-center w-12 h-12 rounded-xl bg-white/20 backdrop-blur-sm shadow-lg">
                        <i data-lucide="info" class="text-white w-5 h-5"></i>
                    </div>
                </div>
                <div class="space-y-1">
                    <p class="text-sm font-medium text-white/90 uppercase tracking-wider">Versi</p>
                    <p class="text-3xl font-bold text-white">v1.0</p>
                    <p class="text-xs text-white/80 mt-1">Library System</p>
                </div>
            </div>
        </div>
    </section>

    <section class="bg-white rounded-2xl shadow-lg p-6">
        <div class="mb-6">
            <h2 class="text-xl font-bold text-slate-800 flex items-center gap-2">
                <i data-lucide="sliders-horizontal" class="text-blue-600 w-5 h-5"></i>
                Informasi Aplikasi
            </h2>
            <p class="text-sm text-slate-500 mt-1">Atur identitas perpustakaan digital Anda.</p>
        </div>
        
        <form method="post" class="space-y-5">
            <input type="hidden" name="csrf_token" value="<?php echo $csrfToken; ?>">
            <input type="hidden" name="settings_action" value="save">
            
            <div>
                <label class="block text-sm font-semibold text-slate-700 mb-2">Nama Aplikasi *</label>
                <input type="text" name="site_name" value="<?php echo sanitize($siteName); ?>" required
                       class="w-full px-4 py-2.5 border border-slate-300 rounded-xl focus:ring-2 focus:ring-blue-500 focus:border-transparent transition-all">
            </div>
            
            <div>
                <label class="block text-sm font-semibold text-slate-700 mb-2">Deskripsi Singkat</label>
                <textarea name="site_description" rows="3" 
                          class="w-full px-4 py-2.5 border border-slate-300 rounded-xl focus:ring-2 focus:ring-blue-500 focus:border-transparent transition-all"><?php echo sanitize($siteDescription); ?></textarea>
            </div>
            
            <div>
                <label class="block text-sm font-semibold text-slate-700 mb-2">Email Kontak</label>
                <input type="email" name="contact_email" value="<?php echo sanitize($contactEmail); ?>" 
                       placeholder="contoh@domain.com"
                       class="w-full px-4 py-2.5 border border-slate-300 rounded-xl focus:ring-2 focus:ring-blue-500 focus:border-transparent transition-all">
            </div>
            
            <div class="flex justify-end pt-2">
                <button type="submit" class="px-6 py-2.5 bg-gradient-to-r from-blue-500 to-blue-600 text-white font-semibold rounded-xl shadow-lg shadow-blue-500/30 hover:shadow-xl hover:-translate-y-0.5 transition-all">
                    <i data-lucide="save" class="w-4 h-4 inline-block mr-2"></i>Simpan Pengaturan
                </button>
            </div>
        </form>
    </section>

    <section class="bg-slate-50 rounded-2xl shadow-sm p-6 border-2 border-dashed border-slate-300">
        <div class="space-y-3">
            <h2 class="text-base font-semibold text-slate-700 flex items-center gap-2">
                <i data-lucide="info" class="text-blue-600 w-4 h-4"></i>
                Ringkasan
            </h2>
            <p class="text-sm text-slate-600">Perubahan pengaturan akan langsung terlihat pada halaman landing.</p>
            <?php if (!empty($contactEmail)): ?>
                <div class="flex items-center gap-2 text-sm mt-3">
                    <i data-lucide="mail" class="text-blue-500 w-4 h-4"></i>
                    <span class="text-slate-600">Email kontak saat ini:</span>
                    <span class="font-semibold text-blue-600"><?php echo sanitize($contactEmail); ?></span>
                </div>
            <?php endif; ?>
        </div>
    </section>
</div>
<?php
render_app_shell_close();
render_footer(false, [], $flash, $settingData['errors'], $notifications);
