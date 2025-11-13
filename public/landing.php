<?php
/**
 * Simple Library Web App
 * (c) Al-Ghani Desta Setyawan - 13 November 2025
 */

declare(strict_types=1);

require_once __DIR__ . '/../includes/init.php';
require_once __DIR__ . '/../includes/layout.php';

$siteName = app_setting('site_name', 'Perpustakaan Digital');
$siteDescription = app_setting('site_description', 'Kelola koleksi buku dengan mudah.');

render_header($siteName, false);
?>
<!-- Modern Landing Page -->
<div class="min-h-screen bg-gradient-to-br from-blue-50 via-white to-purple-50">
    <!-- Navigation -->
    <nav class="sticky top-0 z-50 backdrop-blur-lg bg-white/90 border-b border-slate-200/80 shadow-sm">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex items-center justify-between h-20">
                <div class="flex items-center gap-3">
                    <div class="w-12 h-12 bg-gradient-to-br from-blue-600 to-purple-600 rounded-xl flex items-center justify-center shadow-lg">
                        <svg class="w-7 h-7 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253"/>
                        </svg>
                    </div>
                    <span class="text-xl font-bold bg-gradient-to-r from-blue-600 to-purple-600 bg-clip-text text-transparent">
                        <?php echo sanitize($siteName); ?>
                    </span>
                </div>
                <div class="flex items-center gap-3">
                    <a href="login.php" class="px-6 py-2.5 text-blue-600 hover:text-blue-700 font-semibold transition-colors">
                        Masuk
                    </a>
                    <a href="register.php" class="px-6 py-2.5 bg-gradient-to-r from-blue-600 to-purple-600 text-white font-semibold rounded-lg shadow-lg hover:shadow-xl hover:scale-105 transition-all duration-300">
                        Daftar Sekarang
                    </a>
                </div>
            </div>
        </div>
    </nav>

    <!-- Hero Section -->
    <section class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-16 lg:py-24">
        <div class="grid lg:grid-cols-2 gap-12 items-center">
            <!-- Left Content -->
            <div class="space-y-8 animate-fade-in">
                <div class="inline-flex items-center gap-2 px-4 py-2 bg-blue-100 text-blue-700 rounded-full text-sm font-medium">
                    <svg class="w-4 h-4" fill="currentColor" viewBox="0 0 20 20">
                        <path d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.07 3.292a1 1 0 00.95.69h3.462c.969 0 1.371 1.24.588 1.81l-2.8 2.034a1 1 0 00-.364 1.118l1.07 3.292c.3.921-.755 1.688-1.54 1.118l-2.8-2.034a1 1 0 00-1.175 0l-2.8 2.034c-.784.57-1.838-.197-1.539-1.118l1.07-3.292a1 1 0 00-.364-1.118L2.98 8.72c-.783-.57-.38-1.81.588-1.81h3.461a1 1 0 00.951-.69l1.07-3.292z"/>
                    </svg>
                    Platform Perpustakaan Modern
                </div>
                
                <h1 class="text-5xl lg:text-6xl font-extrabold text-slate-900 leading-tight">
                    Kelola Perpustakaan dengan 
                    <span class="bg-gradient-to-r from-blue-600 to-purple-600 bg-clip-text text-transparent">
                        Lebih Mudah
                    </span>
                </h1>
                
                <p class="text-xl text-slate-600 leading-relaxed">
                    <?php echo sanitize($siteDescription); ?> Sistem perpustakaan digital yang dirancang untuk kemudahan dan efisiensi maksimal.
                </p>

                <div class="flex flex-wrap gap-4">
                    <a href="login.php" class="inline-flex items-center gap-2 px-8 py-4 bg-gradient-to-r from-blue-600 to-purple-600 text-white font-semibold rounded-lg shadow-lg hover:shadow-xl hover:scale-105 transition-all duration-300">
                        Mulai Sekarang
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 7l5 5m0 0l-5 5m5-5H6"/>
                        </svg>
                    </a>
                    <a href="register.php" class="px-8 py-4 bg-white text-slate-700 font-semibold rounded-lg border-2 border-slate-200 hover:border-blue-500 hover:text-blue-600 transition-all duration-300 shadow-sm hover:shadow-md">
                        Daftar Gratis
                    </a>
                </div>

                <!-- Stats -->
                <div class="grid grid-cols-3 gap-6 pt-8">
                    <div class="text-center">
                        <div class="text-3xl font-bold text-blue-600">1000+</div>
                        <div class="text-sm text-slate-500 mt-1">Koleksi Buku</div>
                    </div>
                    <div class="text-center">
                        <div class="text-3xl font-bold text-purple-600">500+</div>
                        <div class="text-sm text-slate-500 mt-1">Anggota Aktif</div>
                    </div>
                    <div class="text-center">
                        <div class="text-3xl font-bold text-pink-600">24/7</div>
                        <div class="text-sm text-slate-500 mt-1">Akses Online</div>
                    </div>
                </div>
            </div>

            <!-- Right Content - Feature Cards -->
            <div class="grid grid-cols-2 gap-6">
                <div class="col-span-2 p-8 bg-white/90 backdrop-blur-sm rounded-2xl shadow-xl border border-slate-200/50 hover:shadow-2xl transition-all duration-300 hover:-translate-y-1">
                    <div class="w-14 h-14 bg-gradient-to-br from-blue-500 to-cyan-500 rounded-xl flex items-center justify-center mb-4">
                        <svg class="w-7 h-7 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"/>
                        </svg>
                    </div>
                    <h3 class="text-xl font-bold text-slate-800 mb-2">Manajemen Katalog</h3>
                    <p class="text-slate-600">Kelola koleksi buku dengan mudah, lengkap dengan kategorisasi dan pencarian cepat.</p>
                </div>

                <div class="p-6 bg-white/90 backdrop-blur-sm rounded-2xl shadow-xl border border-slate-200/50 hover:shadow-2xl transition-all duration-300 hover:-translate-y-1">
                    <div class="w-12 h-12 bg-gradient-to-br from-purple-500 to-pink-500 rounded-xl flex items-center justify-center mb-3">
                        <svg class="w-6 h-6 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/>
                        </svg>
                    </div>
                    <h3 class="text-lg font-bold text-slate-800 mb-1">Peminjaman Real-time</h3>
                    <p class="text-sm text-slate-600">Proses peminjaman dan pengembalian yang cepat.</p>
                </div>

                <div class="p-6 bg-white/90 backdrop-blur-sm rounded-2xl shadow-xl border border-slate-200/50 hover:shadow-2xl transition-all duration-300 hover:-translate-y-1">
                    <div class="w-12 h-12 bg-gradient-to-br from-orange-500 to-red-500 rounded-xl flex items-center justify-center mb-3">
                        <svg class="w-6 h-6 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"/>
                        </svg>
                    </div>
                    <h3 class="text-lg font-bold text-slate-800 mb-1">Laporan Lengkap</h3>
                    <p class="text-sm text-slate-600">Dashboard analytics dan laporan detail.</p>
                </div>
            </div>
        </div>
    </section>

    <!-- Features Grid -->
    <section class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-20">
        <div class="text-center mb-16">
            <h2 class="text-4xl font-bold text-slate-900 mb-4">Fitur Unggulan</h2>
            <p class="text-xl text-slate-600">Semua yang Anda butuhkan untuk perpustakaan modern</p>
        </div>

        <div class="grid md:grid-cols-2 lg:grid-cols-4 gap-8">
            <div class="text-center space-y-3 p-6 rounded-2xl hover:bg-white/50 transition-all">
                <div class="w-16 h-16 bg-gradient-to-br from-blue-500 to-cyan-500 rounded-xl flex items-center justify-center mx-auto shadow-lg">
                    <svg class="w-8 h-8 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                    </svg>
                </div>
                <h3 class="font-bold text-slate-800">Pencarian Cepat</h3>
                <p class="text-sm text-slate-600">Temukan buku dengan DataTables yang powerful</p>
            </div>

            <div class="text-center space-y-3 p-6 rounded-2xl hover:bg-white/50 transition-all">
                <div class="w-16 h-16 bg-gradient-to-br from-purple-500 to-pink-500 rounded-xl flex items-center justify-center mx-auto shadow-lg">
                    <svg class="w-8 h-8 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/>
                    </svg>
                </div>
                <h3 class="font-bold text-slate-800">Keamanan Terjamin</h3>
                <p class="text-sm text-slate-600">Login aman dengan password hash &amp; CSRF protection</p>
            </div>

            <div class="text-center space-y-3 p-6 rounded-2xl hover:bg-white/50 transition-all">
                <div class="w-16 h-16 bg-gradient-to-br from-green-500 to-emerald-500 rounded-xl flex items-center justify-center mx-auto shadow-lg">
                    <svg class="w-8 h-8 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/>
                    </svg>
                </div>
                <h3 class="font-bold text-slate-800">Multi Role</h3>
                <p class="text-sm text-slate-600">Dashboard berbeda untuk petugas dan pengunjung</p>
            </div>

            <div class="text-center space-y-3 p-6 rounded-2xl hover:bg-white/50 transition-all">
                <div class="w-16 h-16 bg-gradient-to-br from-orange-500 to-red-500 rounded-xl flex items-center justify-center mx-auto shadow-lg">
                    <svg class="w-8 h-8 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 8h10M7 12h4m1 8l-4-4H5a2 2 0 01-2-2V6a2 2 0 012-2h14a2 2 0 012 2v8a2 2 0 01-2 2h-3l-4 4z"/>
                    </svg>
                </div>
                <h3 class="font-bold text-slate-800">Notifikasi Real-time</h3>
                <p class="text-sm text-slate-600">Update langsung dengan SweetAlert2</p>
            </div>
        </div>
    </section>

    <!-- Footer -->
    <footer class="bg-white/90 backdrop-blur-sm border-t border-slate-200/80 mt-20">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-12">
            <div class="grid md:grid-cols-3 gap-8 mb-8">
                <div>
                    <div class="flex items-center gap-3 mb-4">
                        <div class="w-10 h-10 bg-gradient-to-br from-blue-600 to-purple-600 rounded-lg flex items-center justify-center">
                            <svg class="w-6 h-6 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253"/>
                            </svg>
                        </div>
                        <span class="text-lg font-bold text-slate-800"><?php echo sanitize($siteName); ?></span>
                    </div>
                    <p class="text-slate-600 text-sm">Platform perpustakaan digital modern untuk pengelolaan koleksi yang lebih efisien.</p>
                </div>
                <div>
                    <h4 class="font-bold text-slate-800 mb-4">Quick Links</h4>
                    <ul class="space-y-2 text-sm">
                        <li><a href="login.php" class="text-slate-600 hover:text-blue-600 transition-colors">Login</a></li>
                        <li><a href="register.php" class="text-slate-600 hover:text-blue-600 transition-colors">Register</a></li>
                    </ul>
                </div>
                <div>
                    <h4 class="font-bold text-slate-800 mb-4">Developer</h4>
                    <p class="text-sm text-slate-600">
                        © 2025 Al-Ghani Desta Setyawan<br>
                        <span class="text-xs text-slate-500">Dibuat pada 13 November 2025</span>
                    </p>
                </div>
            </div>
            <div class="pt-8 border-t border-slate-200 text-center text-sm text-slate-500">
                Made with ❤️ for modern libraries
            </div>
        </div>
    </footer>
</div>
<?php
render_footer(false);
