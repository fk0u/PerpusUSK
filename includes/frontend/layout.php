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
    <script src="https://cdn.tailwindcss.com"></script>
    <!-- FontAwesome for icons -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css" integrity="sha512-DTOQO9RWCH3ppGqcWaEA1BIZOC6xxalwEsw9c2QQeAIftl+Vegovlnee1c9QX4TctnWMn13TZye+giMm8e2LwA==" crossorigin="anonymous" referrerpolicy="no-referrer" />
    {$dataTablesCss}
</head>
<body class="min-h-screen bg-slate-100 text-slate-900">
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
        document.addEventListener('DOMContentLoaded', function () {
            const ids = {$idsJson};
            ids.forEach(function (tableId) {
                const selector = '#' + tableId;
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
        (function () {
            const flash = {$flashJson};
            const errors = {$errorsJson};
            const messages = {$notificationsJson};

            if (typeof Swal === 'undefined') {
                return;
            }

            const escapeHtml = (value) => String(value)
                .replace(/&/g, '&amp;')
                .replace(/</g, '&lt;')
                .replace(/>/g, '&gt;')
                .replace(/"/g, '&quot;')
                .replace(/'/g, '&#039;');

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

            if (flash && flash.message) {
                const icon = ['success', 'error', 'warning', 'info', 'question'].includes(flash.type)
                    ? flash.type
                    : 'info';
                toast.fire({
                    icon: icon,
                    title: escapeHtml(flash.message)
                });
            }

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

            if (Array.isArray(errors) && errors.length > 0) {
                const listItems = errors.map((text) => '<li>' + escapeHtml(text) + '</li>').join('');
                Swal.fire({
                    icon: 'error',
                    title: 'Terjadi Kesalahan',
                    html: '<ul class="list-disc text-left pl-6">' + listItems + '</ul>'
                });
            }
        })();
    </script>
HTML;

    $iconAndDrawerScripts = <<<HTML
    <script>
        // FontAwesome loaded via CSS, no JS init needed
        
        // Persist sidebar state (open/close) using localStorage. Works with the drawer pattern.
        (function () {
            try {
                const drawers = document.querySelectorAll('.drawer');
                if (!drawers.length) return;

                drawers.forEach((root) => {
                    const input = root.querySelector('.drawer-toggle');
                    if (!input) return;

                    const key = 'app.sidebar.open.' + (input.id || 'default');

                    // Apply saved state
                    try {
                        const saved = localStorage.getItem(key);
                        if (saved !== null) {
                            input.checked = saved === '1';
                        }
                    } catch (e) {
                        // ignore localStorage errors
                    }

                    // Update saved state when toggled
                    input.addEventListener('change', function () {
                        try {
                            localStorage.setItem(key, input.checked ? '1' : '0');
                        } catch (e) {
                            // ignore
                        }
                    });

                    // If a desktop toggle button exists, wire it to the checkbox
                    try {
                        const btn = document.getElementById('sidebarToggleBtn');
                        if (btn) {
                            btn.addEventListener('click', function () {
                                input.checked = !input.checked;
                                // trigger change so persistence handler runs
                                input.dispatchEvent(new Event('change'));
                            });
                        }
                    } catch (e) {
                        // ignore
                    }
                });
            } catch (e) {
                // ignore
            }
        })();
    </script>
HTML;

    echo <<<HTML
    {$dataTablesScripts}
    {$alertScripts}
    {$iconAndDrawerScripts}
</body>
</html>
HTML;
}
