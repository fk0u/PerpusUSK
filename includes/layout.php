<?php
/**
 * Simple Library Web App
 * (c) Al-Ghani Desta Setyawan - 13 November 2025
 */

declare(strict_types=1);

/**
 * Cetak header HTML dengan Tailwind dan optional DataTables.
 */
function render_header(string $title, bool $withDataTables = false): void
{
    $escapedTitle = htmlspecialchars($title, ENT_QUOTES, 'UTF-8');
    $dataTablesCss = $withDataTables
        ? '<link rel="stylesheet" href="https://cdn.datatables.net/1.13.8/css/jquery.dataTables.min.css">'
        : '';

    echo <<<HTML
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{$escapedTitle}</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800;900&display=swap" rel="stylesheet">
    <script>
        tailwind = window.tailwind || {};
        tailwind.config = {
            theme: {
                extend: {
                    colors: {
                        primary: {
                            50: '#eff6ff',
                            100: '#dbeafe',
                            200: '#bfdbfe',
                            300: '#93c5fd',
                            400: '#60a5fa',
                            500: '#3b82f6',
                            600: '#2563eb',
                            700: '#1d4ed8',
                            800: '#1e40af',
                            900: '#1e3a8a',
                            950: '#172554'
                        },
                        accent: {
                            50: '#fef3c7',
                            100: '#fde68a',
                            200: '#fcd34d',
                            300: '#fbbf24',
                            400: '#f59e0b',
                            500: '#f97316',
                            600: '#ea580c',
                            700: '#c2410c',
                            800: '#9a3412',
                            900: '#7c2d12'
                        }
                    },
                    fontFamily: {
                        sans: ['Inter', 'ui-sans-serif', 'system-ui', '-apple-system', 'BlinkMacSystemFont', 'Segoe UI', 'sans-serif']
                    },
                    boxShadow: {
                        'soft': '0 2px 15px -3px rgba(0, 0, 0, 0.07), 0 10px 20px -2px rgba(0, 0, 0, 0.04)',
                        'soft-lg': '0 10px 30px -12px rgba(15, 23, 42, 0.25)',
                        'glow': '0 0 20px rgba(59, 130, 246, 0.5)',
                        'inner-soft': 'inset 0 2px 4px 0 rgba(0, 0, 0, 0.06)'
                    },
                    animation: {
                        'fade-in': 'fadeIn 0.5s ease-in-out',
                        'slide-up': 'slideUp 0.4s ease-out',
                        'slide-down': 'slideDown 0.4s ease-out',
                        'scale-in': 'scaleIn 0.3s ease-out',
                        'pulse-slow': 'pulse 3s cubic-bezier(0.4, 0, 0.6, 1) infinite',
                    },
                    keyframes: {
                        fadeIn: {
                            '0%': { opacity: '0' },
                            '100%': { opacity: '1' },
                        },
                        slideUp: {
                            '0%': { transform: 'translateY(10px)', opacity: '0' },
                            '100%': { transform: 'translateY(0)', opacity: '1' },
                        },
                        slideDown: {
                            '0%': { transform: 'translateY(-10px)', opacity: '0' },
                            '100%': { transform: 'translateY(0)', opacity: '1' },
                        },
                        scaleIn: {
                            '0%': { transform: 'scale(0.95)', opacity: '0' },
                            '100%': { transform: 'scale(1)', opacity: '1' },
                        },
                    },
                }
            }
        };
    </script>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/daisyui@4.10.5/dist/full.min.css">
    <script src="https://unpkg.com/lucide@latest"></script>
    {$dataTablesCss}
    <style>
        :root {
            color-scheme: light;
        }
        * {
            -webkit-font-smoothing: antialiased;
            -moz-osx-font-smoothing: grayscale;
        }
        body {
            font-feature-settings: 'kern' 1, 'liga' 1;
        }
        
        /* Scrollbar kustom untuk tampilan lebih menarik */
        ::-webkit-scrollbar {
            width: 10px;
            height: 10px;
        }
        ::-webkit-scrollbar-track {
            background: #f1f5f9;
        }
        ::-webkit-scrollbar-thumb {
            background: #cbd5e1;
            border-radius: 5px;
        }
        ::-webkit-scrollbar-thumb:hover {
            background: #94a3b8;
        }
        
        /* Hapus transisi default yang mungkin konflik */
        * {
            transition-property: color, background-color, border-color, text-decoration-color, fill, stroke, opacity, box-shadow, transform;
            transition-timing-function: cubic-bezier(0.4, 0, 0.2, 1);
            transition-duration: 150ms;
        }
        
        /* Style kartu dengan efek kaca (glassmorphism) */
        .card-glass {
            background: rgba(255, 255, 255, 0.8);
            backdrop-filter: blur(20px);
            -webkit-backdrop-filter: blur(20px);
            border: 1px solid rgba(226, 232, 240, 0.6);
        }
        
        /* Animasi hover halus untuk tombol */
        button, a.btn, .btn {
            transition: all 0.3s ease;
        }
        
        /* Styling kustom untuk DataTables */
        .dataTables_wrapper .dataTables_filter input {
            border: 2px solid #e2e8f0 !important;
            border-radius: 0.75rem !important;
            padding: 0.5rem 1rem !important;
            transition: all 0.3s ease !important;
        }
        
        .dataTables_wrapper .dataTables_filter input:focus {
            border-color: #3b82f6 !important;
            box-shadow: 0 0 0 3px rgba(59, 130, 246, 0.1) !important;
            outline: none !important;
        }
        
        /* Perbaiki layout shift pada gambar */
        img {
            max-width: 100%;
            height: auto;
        }
        
        /* Pastikan animasi berjalan mulus */
        @keyframes fadeIn {
            from { opacity: 0; }
            to { opacity: 1; }
        }
        
        .animate-fade-in {
            animation: fadeIn 0.5s ease-in-out;
        }
    </style>

</head>
<body class="min-h-screen bg-gradient-to-br from-slate-50 to-slate-100 text-slate-900 antialiased">
HTML;
}

/**
 * Cetak footer HTML dan inisialisasi DataTables bila diminta.
 */
function render_footer(
    bool $withDataTables = false,
    array $tableIds = [],
    ?array $flash = null,
    array $errors = [],
    array $notifications = []
): void
{
    $dataTablesScripts = '';
    if ($withDataTables) {
        $idsJson = json_encode($tableIds, JSON_THROW_ON_ERROR);
        $dataTablesScripts = <<<HTML
    <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
    <script src="https://cdn.datatables.net/1.13.8/js/jquery.dataTables.min.js"></script>
    <script>
        // Inisialisasi DataTables setelah DOM ready
        document.addEventListener('DOMContentLoaded', function () {
            const ids = {$idsJson};
            // Loop semua ID tabel yang perlu di-enhance dengan DataTables
            ids.forEach(function (tableId) {
                const selector = '#' + tableId;
                // Cek apakah jQuery dan tabel ada
                if (window.jQuery && jQuery(selector).length) {
                    jQuery(selector).DataTable();
                }
            });
        });
    </script>
HTML;
    }

    $flashJson = json_encode($flash, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE);
    $errorsJson = json_encode(array_values($errors), JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE);
    $notificationsJson = json_encode(array_values($notifications), JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE);

    $alertScripts = <<<HTML
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script>
        // Inisialisasi semua notifikasi dan DataTables
        (function () {
            const flash = {$flashJson};
            const errors = {$errorsJson};
            const messages = {$notificationsJson};

            // Cek apakah SweetAlert2 sudah dimuat
            if (typeof Swal === 'undefined') {
                return;
            }

            // Fungsi untuk escape HTML agar aman dari XSS
            const escapeHtml = (value) => String(value)
                .replace(/&/g, '&amp;')
                .replace(/</g, '&lt;')
                .replace(/>/g, '&gt;')
                .replace(/"/g, '&quot;')
                .replace(/'/g, '&#039;');

            // Konfigurasi toast notification (pojok kanan atas)
            const toast = Swal.mixin({
                toast: true,
                position: 'top-end',
                showConfirmButton: false,
                timer: 3200,
                timerProgressBar: true,
                didOpen: (element) => {
                    element.addEventListener('mouseenter', Swal.stopTimer);
                    element.addEventListener('mouseleave', Swal.resumeTimer);
                }
            });

            // Tampilkan flash message jika ada
            if (flash && flash.message) {
                const icon = ['success', 'error', 'warning', 'info', 'question'].includes(flash.type)
                    ? flash.type
                    : 'info';
                toast.fire({
                    icon: icon,
                    title: escapeHtml(flash.message)
                });
            }

            // Tampilkan notifikasi array jika ada
            if (Array.isArray(messages)) {
                messages.filter(item => item && item.text)
                    .forEach((item) => {
                        const icon = ['success', 'error', 'warning', 'info', 'question'].includes(item.type)
                            ? item.type
                            : 'success';
                        toast.fire({
                            icon: icon,
                            title: escapeHtml(item.text)
                        });
                    });
            }

            // Tampilkan error dalam modal jika ada
            if (Array.isArray(errors) && errors.length > 0) {
                const listItems = errors.map((text) => '<li>' + escapeHtml(text) + '</li>').join('');
                Swal.fire({
                    icon: 'error',
                    title: 'Terjadi Kesalahan',
                    html: '<ul class="list-disc text-left pl-6">' + listItems + '</ul>'
                });
            }
        })();

        // Toggle navigasi mobile (hamburger menu)
        document.querySelectorAll('[data-nav-toggle]').forEach((button) => {
            button.addEventListener('click', () => {
                const targetId = button.getAttribute('aria-controls');
                if (!targetId) {
                    return;
                }

                const menu = document.getElementById(targetId);
                if (!menu) {
                    return;
                }

                // Toggle visibility menu
                menu.classList.toggle('hidden');
                const expanded = button.getAttribute('aria-expanded') === 'true';
                button.setAttribute('aria-expanded', expanded ? 'false' : 'true');
            });
        });

        // Initialize Lucide icons
        if (typeof lucide !== 'undefined') {
            lucide.createIcons();
        }
    </script>
HTML;

    echo <<<HTML
    {$dataTablesScripts}
    {$alertScripts}
</body>
</html>
HTML;
}
