<?php
/**
 * Simple Library Web App
 * (c) Al-Ghani Desta Setyawan - 13 November 2025
 */

declare(strict_types=1);

if (!function_exists('frontend_escape')) {
	/**
	 * Membantu men-escape string agar aman saat dirender ke HTML.
	 */
	function frontend_escape(?string $value): string
	{
		return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
	}
}

if (!function_exists('frontend_render_nav_icon')) {
	/**
	 * Menghasilkan ikon navigasi menggunakan Lucide Icons.
	 */
	function frontend_render_nav_icon(string $name, string $class = 'h-5 w-5'): string
	{
		// Lucide icon mapping
		$icons = [
			'overview' => 'globe',
			'dashboard' => 'layout-dashboard',
			'books' => 'book',
			'loans' => 'handshake',
			'categories' => 'layers',
			'racks' => 'package',
			'inventory' => 'warehouse',
			'users' => 'users',
			'settings' => 'settings',
			'home' => 'home',
			'catalog' => 'library',
			'clock' => 'clock',
			'team' => 'users',
			'library' => 'library',
			'layers' => 'layers',
			'info' => 'info',
			'plus-circle' => 'circle-plus',
			'save' => 'save',
			'search' => 'search',
			'edit' => 'pencil',
			'trash' => 'trash-2',
			'check' => 'check',
			'times' => 'x',
			'chevron-left' => 'chevron-left',
			'alert-circle' => 'alert-triangle',
			'coins' => 'coins',
			'bookmark' => 'bookmark',
			'book-open' => 'book-open',
		];

		$iconName = $icons[$name] ?? 'circle';
		return '<i data-lucide="' . frontend_escape($iconName) . '" class="' . frontend_escape($class) . '"></i>';
	}
}

if (!function_exists('frontend_render_icon')) {
	/**
	 * General icon helper: menggunakan FontAwesome icons.
	 */
	function frontend_render_icon(string $name, string $class = 'h-5 w-5'): string
	{
		return frontend_render_nav_icon($name, $class);
	}
}

if (!function_exists('frontend_render_action_button')) {
	/**
	 * Menghasilkan tombol tindakan singkat dengan kelas DaisyUI.
	 */
	function frontend_render_action_button(array $action, string $size = 'sm'): string
	{
		$label = frontend_escape($action['label'] ?? '');
		$href = frontend_escape($action['href'] ?? '#');
		$variant = $action['variant'] ?? 'primary';
		$icon = $action['icon'] ?? null;

		$variantClass = [
			'primary' => 'btn-primary',
			'outline' => 'btn-outline btn-primary',
			'ghost' => 'btn-ghost',
			'soft' => 'bg-white/10 text-white hover:bg-white/20',
		];
		$baseClass = 'btn ' . ($size === 'sm' ? 'btn-sm ' : 'btn-md ') . ($variantClass[$variant] ?? 'btn-primary');

		$iconHtml = '';
		if ($icon !== null) {
			$iconHtml = '<span class="mr-2">' . frontend_render_nav_icon((string)$icon, 'h-4 w-4') . '</span>';
		}

		return '<a href="' . $href . '" class="' . trim($baseClass) . '">' . $iconHtml . $label . '</a>';
	}
}

if (!function_exists('render_app_shell_open')) {
	/**
	 * Memulai layout aplikasi dengan sidebar bergaya dashboard.
	 *
	 * @param array{
	 *     brand?: string,
	 *     brand_url?: string,
	 *     links?: array<int, array<string, mixed>>,
	 *     user?: array<string, string>,
	 *     logout_url?: string,
	 *     menu_id?: string,
	 *     actions?: array<int, array<string, string>>
	 * } $config
	 * @param array{
	 *     title?: string,
	 *     subtitle?: string,
	 *     breadcrumbs?: array<int, array<string, string>>,
	 *     header_actions?: array<int, array<string, string>>,
	 *     hero_actions?: array<int, array<string, string>>,
	 *     tags?: array<int, array<string, string>|string>,
	 *     meta?: array<int, array<string, string>|string>,
	 *     hero?: bool
	 * } $page
	 */
	function render_app_shell_open(array $config = [], array $page = []): void
	{
		$brand = frontend_escape($config['brand'] ?? 'Aplikasi');
		$brandUrl = frontend_escape($config['brand_url'] ?? '#');
		$menuId = $config['menu_id'] ?? 'primary-navigation';
		$drawerId = frontend_escape($menuId . '-drawer');
		$links = $config['links'] ?? [];
		$user = $config['user'] ?? null;
		$logoutUrl = $config['logout_url'] ?? null;
		$headerActions = $page['header_actions'] ?? [];
		$heroActions = $page['hero_actions'] ?? [];
		$heroEnabled = (bool)($page['hero'] ?? true);

		$navItems = [];
		foreach ($links as $link) {
			$label = frontend_escape($link['label'] ?? '');
			$href = frontend_escape($link['href'] ?? '#');
			$isActive = !empty($link['active']);
			$badge = isset($link['badge']) ? frontend_escape((string)$link['badge']) : null;
			$key = $link['icon'] ?? ($link['key'] ?? 'overview');
			$icon = '<span class="flex h-9 w-9 items-center justify-center rounded-xl transition-all ' . ($isActive ? 'bg-white/20 text-white' : 'bg-white/5 text-white/70 group-hover:bg-white/15 group-hover:text-white') . '">' . frontend_render_nav_icon((string)$key, 'h-5 w-5') . '</span>';

			$classes = 'group flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm font-medium transition-all';
			$classes .= $isActive ? ' bg-white/10 text-white' : ' text-white/70 hover:bg-white/5 hover:text-white';

			$badgeHtml = $badge !== null
				? '<span class="badge badge-xs border-none bg-white/20 text-white ml-auto">' . $badge . '</span>'
				: '';

			$navItems[] = '<li>'
				. '<a href="' . $href . '" class="' . $classes . '">' . $icon . '<span>' . $label . '</span>' . $badgeHtml . '</a>'
				. '</li>';
		}

		$userCard = '';
		if (is_array($user)) {
			$nameRaw = $user['name'] ?? 'Pengguna';
			$captionRaw = $user['caption'] ?? null;
			$initial = function_exists('mb_substr')
				? mb_substr($nameRaw, 0, 1, 'UTF-8')
				: substr((string)$nameRaw, 0, 1);
			$uppercaseInitial = function_exists('mb_strtoupper')
				? mb_strtoupper((string)$initial, 'UTF-8')
				: strtoupper((string)$initial);

			$userCard = '<div class="mt-8 rounded-3xl bg-white/10 p-4 text-white/80">'
				. '<div class="flex items-center gap-3">'
				. '<div class="avatar placeholder">'
				. '<div class="w-12 rounded-full bg-white text-primary-600 font-semibold">'
				. '<span>' . frontend_escape($uppercaseInitial) . '</span>'
				. '</div>'
				. '</div>'
				. '<div>'
				. '<p class="text-sm font-semibold text-white">' . frontend_escape($nameRaw) . '</p>';

			if ($captionRaw !== null) {
				$userCard .= '<p class="text-xs">' . frontend_escape((string)$captionRaw) . '</p>';
			}

			if ($logoutUrl !== null) {
				$userCard .= '<a href="' . frontend_escape($logoutUrl) . '" class="btn btn-xs btn-outline btn-primary mt-3 w-full border-white/40 text-white hover:bg-white hover:text-primary-600">Keluar</a>';
			}

			$userCard .= '</div></div></div>';
		}

		$sidebarActions = $config['actions'] ?? [];
		$sidebarActionsHtml = '';
		if ($sidebarActions !== []) {
			$sidebarButtons = array_map(static fn($action) => str_replace('btn ', 'btn btn-block ', frontend_render_action_button($action)), $sidebarActions);
			$sidebarActionsHtml = '<div class="mt-6 flex flex-col gap-3">' . implode('', $sidebarButtons) . '</div>';
		}

		$sidebarHtml = '<div class="drawer-side z-40">'
			. '<label for="' . $drawerId . '" class="drawer-overlay"></label>'
			. '<aside class="flex min-h-full w-72 flex-col bg-gradient-to-br from-[#111C44] via-[#162054] to-[#1F3063] px-6 pb-8 pt-8 text-white lg:w-80">'
			. '<div class="flex items-center gap-3">'
			. '<span class="inline-flex h-11 w-11 items-center justify-center rounded-2xl bg-white/10 text-xl font-semibold">' . frontend_render_nav_icon('dashboard', 'h-6 w-6') . '</span>'
			. '<a href="' . $brandUrl . '" class="text-lg font-semibold tracking-tight text-white">' . $brand . '</a>'
			. '</div>'
			. '<nav class="mt-8 flex-1 overflow-y-auto pr-1">'
			. '<ul class="menu gap-1">' . implode('', $navItems) . '</ul>'
			. '</nav>'
			. $sidebarActionsHtml
			. $userCard
			. '</aside>'
			. '</div>';

		$title = frontend_escape($page['title'] ?? $brand);
		$subtitle = isset($page['subtitle']) ? frontend_escape($page['subtitle']) : '';
		$breadcrumbs = $page['breadcrumbs'] ?? [];
		$heroTags = $page['tags'] ?? [];
		$heroMeta = $page['meta'] ?? [];

		$breadcrumbHtml = '';
		if ($breadcrumbs !== []) {
			$parts = [];
			foreach ($breadcrumbs as $crumb) {
				$label = frontend_escape($crumb['label'] ?? '');
				if (!empty($crumb['href'])) {
					$parts[] = '<a href="' . frontend_escape($crumb['href']) . '" class="text-xs text-slate-500 hover:text-primary-600">' . $label . '</a>';
				} else {
					$parts[] = '<span class="text-xs font-medium text-slate-700">' . $label . '</span>';
				}
			}
			$breadcrumbHtml = '<nav class="hidden items-center gap-2 lg:flex">' . implode('<span class="text-slate-400">/</span>', $parts) . '</nav>';
		}

		$headerActionHtml = $headerActions !== []
			? '<div class="flex items-center gap-2">' . implode('', array_map(static fn($action) => frontend_render_action_button($action), $headerActions)) . '</div>'
			: '';

		$heroActionHtml = $heroActions !== []
			? '<div class="flex flex-wrap items-center gap-3">' . implode('', array_map(static fn($action) => frontend_render_action_button($action, 'md'), $heroActions)) . '</div>'
			: '';

		$tagHtml = '';
		if ($heroTags !== []) {
			$chips = [];
			foreach ($heroTags as $tag) {
				if (is_array($tag)) {
					$chips[] = '<span class="badge badge-outline border-white/40 text-xs text-white/90">' . frontend_escape($tag['label'] ?? '') . '</span>';
				} else {
					$chips[] = '<span class="badge badge-outline border-white/40 text-xs text-white/90">' . frontend_escape((string)$tag) . '</span>';
				}
			}
			$tagHtml = '<div class="mt-4 flex flex-wrap gap-2">' . implode('', $chips) . '</div>';
		}

		$metaHtml = '';
		if ($heroMeta !== []) {
			$metaItems = [];
			foreach ($heroMeta as $meta) {
				if (is_array($meta)) {
					$metaLabel = frontend_escape($meta['text'] ?? '');
					$metaIcon = frontend_render_nav_icon($meta['icon'] ?? 'clock', 'h-4 w-4');
					$metaItems[] = '<span class="inline-flex items-center gap-2 text-sm text-white/95 font-medium">' . $metaIcon . $metaLabel . '</span>';
				} else {
					$metaItems[] = '<span class="inline-flex items-center gap-2 text-sm text-white/95">' . frontend_escape((string)$meta) . '</span>';
				}
			}
			$metaHtml = '<div class="mt-4 flex flex-wrap gap-4">' . implode('', $metaItems) . '</div>';
		}

		$GLOBALS['frontend_app_shell_stack'][] = [
			'drawer_id' => $drawerId,
			'sidebar_html' => $sidebarHtml,
		];

		echo '<div class="drawer lg:drawer-open min-h-screen bg-white">'
			. '<input id="' . $drawerId . '" type="checkbox" class="drawer-toggle" />'
			. '<div class="drawer-content flex min-h-screen flex-col bg-white">'
			. '<div class="sticky top-0 z-30 border-b border-slate-200 bg-white/90 backdrop-blur">'
			. '<div class="flex items-center justify-between gap-3 px-4 py-3 sm:px-6 lg:px-8">'
			. '<div class="flex items-center gap-3">'
			. '<label for="' . $drawerId . '" class="btn btn-ghost btn-square lg:hidden">'
			. '<i class="fa-solid fa-bars text-xl"></i>'
			. '</label>'
			. '<button type="button" id="sidebarToggleBtn" class="btn btn-ghost btn-square hidden lg:inline-flex" aria-label="Toggle sidebar">'
			. '<i class="fa-solid fa-chevron-left text-lg"></i>'
			. '</button>'
			. '<div class="flex flex-col">'
			. '<span class="text-xs uppercase tracking-[0.2em] text-slate-500 font-medium">Menu</span>'
			. '<span class="text-sm font-semibold text-slate-800">' . $title . '</span>'
			. '</div>'
			. '</div>'
			. $breadcrumbHtml
			. $headerActionHtml
			. '</div>'
			. '</div>';

		if ($heroEnabled) {
			echo '<section class="px-4 pt-4 pb-6 sm:px-6 lg:px-8">'
				. '<div class="rounded-3xl bg-gradient-to-r from-indigo-600 via-indigo-500 to-primary-500 px-6 py-6 text-white shadow-lg">'
				. '<div class="flex flex-col gap-6 md:flex-row md:items-start md:justify-between">'
				. '<div>'
				. '<p class="text-sm uppercase tracking-[0.3em] text-white/90 font-medium">' . $brand . '</p>'
				. '<h1 class="mt-2 text-3xl font-semibold tracking-tight text-white">' . $title . '</h1>';

			if ($subtitle !== '') {
				echo '<p class="mt-2 max-w-2xl text-sm text-white/95">' . $subtitle . '</p>';
			}

			echo $tagHtml . $metaHtml . '</div>'
				. '<div class="flex flex-col items-start gap-4 md:items-end">' . $heroActionHtml . '</div>'
				. '</div>'
				. '</div>'
				. '</section>';
		}

		echo '<section class="flex-1 px-4 pb-10 pt-2 sm:px-6 lg:px-8" data-app-shell-main>';
	}
}

if (!function_exists('render_app_shell_close')) {
	/**
	 * Menutup layout aplikasi dengan sidebar.
	 */
	function render_app_shell_close(): void
	{
		$stack = $GLOBALS['frontend_app_shell_stack'] ?? [];
		if ($stack === []) {
			return;
		}

		$state = array_pop($GLOBALS['frontend_app_shell_stack']);

		echo '</section>'
			. '</div>'
			. $state['sidebar_html']
			. '</div>';
	}
}

if (!function_exists('render_app_nav')) {
	function render_app_nav(array $config = [], array $page = []): void
	{
		render_app_shell_open($config, $page);
	}
}

if (!function_exists('render_stat_card')) {
	/**
	 * Menampilkan kartu ringkasan statistik dengan gaya DaisyUI.
	 */
	function render_stat_card(string $label, string $value, array $options = []): void
	{
		$accent = (bool)($options['accent'] ?? false);
		$description = $options['description'] ?? '';
		$footer = $options['footer'] ?? '';
		$valueClasses = $options['value_classes'] ?? '';
		$icon = $options['icon'] ?? null;

		$containerClass = $accent
			? 'bg-gradient-to-br from-primary-600 via-primary-500 to-indigo-500 text-white'
			: 'bg-white text-slate-900 border border-slate-100';

		$labelClass = $accent
			? 'text-xs uppercase tracking-[0.3em] text-white/70'
			: 'text-xs uppercase tracking-[0.3em] text-slate-400';

		$valueClass = trim('mt-3 text-3xl font-semibold tracking-tight ' . ($accent ? 'text-white' : 'text-slate-900') . ' ' . $valueClasses);

		$iconHtml = '';
		if ($icon !== null) {
			$wrapper = '<span class="inline-flex h-12 w-12 items-center justify-center rounded-2xl bg-primary-50 text-primary-600">%s</span>';
			if ($accent) {
				$wrapper = '<span class="inline-flex h-12 w-12 items-center justify-center rounded-2xl bg-white/15 text-white">%s</span>';
			}
			$iconHtml = sprintf($wrapper, frontend_render_nav_icon((string)$icon, 'h-6 w-6'));
		}

		echo '<div class="card rounded-3xl shadow-sm ' . $containerClass . '">'
			. '<div class="card-body space-y-2 p-6">'
			. ($iconHtml !== '' ? '<div>' . $iconHtml . '</div>' : '')
			. '<p class="' . $labelClass . '">' . frontend_escape($label) . '</p>'
			. '<p class="' . $valueClass . '">' . frontend_escape($value) . '</p>';

		if ($description !== '') {
			echo '<p class="text-xs text-white/80 ' . ($accent ? '' : 'text-slate-500') . '">' . frontend_escape($description) . '</p>';
		}

		if ($footer !== '') {
			$footerClass = $accent ? 'text-xs text-white/80' : 'text-xs text-slate-400';
			echo '<p class="' . $footerClass . ' mt-2">' . frontend_escape($footer) . '</p>';
		}

		echo '</div></div>';
	}
}

if (!function_exists('build_staff_nav_config')) {
	/**
	 * Membuat konfigurasi navigasi standar untuk area petugas.
	 */
	function build_staff_nav_config(string $activeKey, array $user = [], array $options = []): array
	{
		$links = [
			['key' => 'dashboard', 'label' => 'Ringkasan', 'href' => 'dashboard_petugas.php'],
			['key' => 'books', 'label' => 'Buku', 'href' => 'book_crud.php'],
			['key' => 'loans', 'label' => 'Peminjaman', 'href' => 'peminjaman.php'],
			['key' => 'categories', 'label' => 'Kategori', 'href' => 'categories.php'],
			['key' => 'racks', 'label' => 'Rak', 'href' => 'racks.php'],
			['key' => 'inventory', 'label' => 'Inventaris', 'href' => 'inventory.php'],
			['key' => 'users', 'label' => 'Pengguna', 'href' => 'users.php'],
			['key' => 'settings', 'label' => 'Pengaturan', 'href' => 'settings.php'],
		];

		$iconMap = [
			'dashboard' => 'dashboard',
			'books' => 'books',
			'loans' => 'loans',
			'categories' => 'categories',
			'racks' => 'racks',
			'inventory' => 'inventory',
			'users' => 'users',
			'settings' => 'settings',
		];

		$processedLinks = [];
		foreach ($links as $link) {
			$processedLinks[] = [
				'label' => $link['label'],
				'href' => $link['href'],
				'active' => $link['key'] === $activeKey,
				'key' => $link['key'],
				'icon' => $iconMap[$link['key']] ?? 'overview',
			];
		}

		$menuId = $options['menu_id'] ?? 'staff-navigation';

		return [
			'brand' => $options['brand'] ?? 'Dashboard Petugas',
			'brand_url' => $options['brand_url'] ?? 'dashboard_petugas.php',
			'links' => $processedLinks,
			'user' => [
				'name' => $user['name'] ?? 'Petugas',
				'caption' => $options['user_caption'] ?? 'Petugas Perpustakaan',
			],
			'logout_url' => $options['logout_url'] ?? 'logout.php',
			'menu_id' => $menuId,
		];
	}
}

if (!function_exists('build_user_nav_config')) {
	/**
	 * Membuat konfigurasi navigasi standar untuk area pengunjung.
	 */
	function build_user_nav_config(string $activeKey, array $user = [], array $options = []): array
	{
		$links = [
			['key' => 'dashboard', 'label' => 'Beranda', 'href' => 'dashboard_pengunjung.php'],
			['key' => 'catalog', 'label' => 'Katalog', 'href' => 'catalog.php'],
			['key' => 'history', 'label' => 'Riwayat', 'href' => 'history_pengunjung.php'],
			['key' => 'settings', 'label' => 'Pengaturan', 'href' => 'settings_pengunjung.php'],
		];

		$iconMap = [
			'dashboard' => 'home',
			'catalog' => 'books',
			'history' => 'clock',
			'settings' => 'settings',
		];

		$processedLinks = [];
		foreach ($links as $link) {
			$processedLinks[] = [
				'label' => $link['label'],
				'href' => $link['href'],
				'active' => $link['key'] === $activeKey,
				'key' => $link['key'],
				'icon' => $iconMap[$link['key']] ?? 'overview',
			];
		}

		if (!empty($options['extra_links']) && is_array($options['extra_links'])) {
			foreach ($options['extra_links'] as $extraLink) {
				if (!isset($extraLink['label'], $extraLink['href'])) {
					continue;
				}

				$processedLinks[] = [
					'label' => (string)$extraLink['label'],
					'href' => (string)$extraLink['href'],
					'active' => ($extraLink['key'] ?? '') === $activeKey,
					'key' => $extraLink['key'] ?? 'overview',
					'icon' => $extraLink['icon'] ?? 'overview',
				];
			}
		}

		$menuId = $options['menu_id'] ?? 'user-navigation';

		return [
			'brand' => $options['brand'] ?? 'Perpustakaan Digital',
			'brand_url' => $options['brand_url'] ?? 'dashboard_pengunjung.php',
			'links' => $processedLinks,
			'user' => [
				'name' => $user['name'] ?? 'Pengunjung',
				'caption' => $options['user_caption'] ?? 'Pengunjung Terdaftar',
			],
			'logout_url' => $options['logout_url'] ?? 'logout.php',
			'menu_id' => $menuId,
			'actions' => $options['actions'] ?? [],
		];
	}
}

