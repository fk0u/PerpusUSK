<?php
/**
 * Simple Library Web App
 * (c) Al-Ghani Desta Setyawan - 13 November 2025
 */

declare(strict_types=1);

require_once __DIR__ . '/../includes/init.php';
require_once __DIR__ . '/../includes/auth.php';

logout_user();
set_flash('success', 'Anda sudah logout.');
redirect('login.php');
