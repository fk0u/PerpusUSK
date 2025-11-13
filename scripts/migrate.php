<?php
/**
 * Simple Library Web App
 * (c) Al-Ghani Desta Setyawan - 13 November 2025
 */

declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';

/**
 * Pastikan database utama tersedia sebagaimana konfigurasi.
 */
function ensure_database_exists(): void
{
    $host = getenv('LIB_DB_HOST') ?: '127.0.0.1';
    $port = getenv('LIB_DB_PORT') ?: '3306';
    $database = getenv('LIB_DB_NAME') ?: 'perpus_usk';
    $username = getenv('LIB_DB_USER') ?: 'root';
    $password = getenv('LIB_DB_PASS') ?: '';

    $dsn = sprintf('mysql:host=%s;port=%s;charset=utf8mb4', $host, $port);

    $serverPdo = new PDO($dsn, $username, $password, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ]);

    $quotedDb = sprintf('`%s`', str_replace('`', '``', $database));
    $serverPdo->exec("CREATE DATABASE IF NOT EXISTS {$quotedDb} CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
}

/**
 * Jalankan migrasi database sederhana.
 */
function run_migration(PDO $pdo, string $schemaPath): void
{
    if (!is_file($schemaPath)) {
        fwrite(STDERR, "File schema tidak ditemukan.\n");
        exit(1);
    }

    $sql = file_get_contents($schemaPath);
    if ($sql === false) {
        fwrite(STDERR, "Gagal membaca file schema.\n");
        exit(1);
    }

    $statements = array_filter(array_map('trim', preg_split('/;\s*(?:\r?\n|$)/', $sql)));
    foreach ($statements as $statement) {
        if ($statement === '') {
            continue;
        }
        try {
            $pdo->exec($statement);
        } catch (PDOException $exception) {
            fwrite(STDERR, "Gagal menjalankan perintah: {$statement}\n");
            throw $exception;
        }
    }
}

/**
 * Pastikan ada petugas default untuk login awal.
 */
function ensure_default_staff(PDO $pdo): void
{
    $email = getenv('LIB_DEFAULT_STAFF_EMAIL') ?: 'petugas@perpustakaan.local';
    $password = getenv('LIB_DEFAULT_STAFF_PASS') ?: 'password123';

    $check = $pdo->prepare('SELECT id FROM users WHERE email = :email LIMIT 1');
    $check->execute(['email' => $email]);
    if ($check->fetch()) {
        fwrite(STDOUT, "Petugas default sudah ada.\n");
        return;
    }

    $hash = password_hash($password, PASSWORD_DEFAULT);
    $stmt = $pdo->prepare('INSERT INTO users (name, email, password, role) VALUES (:name, :email, :password, :role)');
    $stmt->execute([
        'name' => 'Petugas Utama',
        'email' => $email,
        'password' => $hash,
        'role' => 'petugas',
    ]);

    fwrite(STDOUT, "Petugas default dibuat: {$email} / {$password}\n");
}

/**
 * Isi contoh buku awal bila tabel kosong.
 */
function seed_sample_books(PDO $pdo): void
{
    $count = (int)$pdo->query('SELECT COUNT(*) FROM books')->fetchColumn();
    if ($count > 0) {
        fwrite(STDOUT, "Tabel buku sudah terisi. Lewati seed.\n");
        return;
    }

    $categories = seed_default_categories($pdo);
    $racks = seed_default_racks($pdo);

    $books = [
        ['Mengenal PHP Modern', 'Andi Prasetyo', 'Pengantar praktis PHP.', '978-602-1234-11-1', 5, 1, 1],
        ['Desain Basis Data', 'Siti Wijaya', 'Panduan ringkas merancang database.', '978-602-1234-22-3', 3, 2, 2],
        ['Tailwind CSS Cepat', 'Budi Rahman', 'Tips styling cepat dengan Tailwind.', '978-602-1234-33-4', 4, 3, 3],
    ];

    $stmt = $pdo->prepare('INSERT INTO books (title, author, description, isbn, stock, category_id, rack_id, is_available) VALUES (:title, :author, :description, :isbn, :stock, :category_id, :rack_id, :is_available)');
    foreach ($books as $book) {
        $stmt->execute([
            'title' => $book[0],
            'author' => $book[1],
            'description' => $book[2],
            'isbn' => $book[3],
            'stock' => $book[4],
            'category_id' => $categories[$book[5]] ?? null,
            'rack_id' => $racks[$book[6]] ?? null,
            'is_available' => 1,
        ]);

        $bookId = (int)$pdo->lastInsertId();
        if ($bookId > 0) {
            seed_copies_for_book($pdo, $bookId, (int)$book[4], $racks[$book[6]] ?? null);
        }
    }

    fwrite(STDOUT, "Contoh buku berhasil ditambahkan.\n");
}

/**
 * Seed data kategori dasar dan kembalikan mapping sementara.
 */
function seed_default_categories(PDO $pdo): array
{
    $existing = $pdo->query('SELECT id, name FROM categories')->fetchAll();
    if ($existing) {
        $map = [];
        $i = 1;
        foreach ($existing as $row) {
            $map[$i++] = (int)$row['id'];
        }
        return $map;
    }

    $data = ['Pemrograman', 'Basis Data', 'Desain Web'];
    $stmt = $pdo->prepare('INSERT INTO categories (name) VALUES (:name)');
    $map = [];
    foreach ($data as $index => $name) {
        $stmt->execute(['name' => $name]);
        $map[$index + 1] = (int)$pdo->lastInsertId();
    }

    fwrite(STDOUT, "Kategori default ditambahkan.\n");
    return $map;
}

/**
 * Seed data rak dasar dan kembalikan mapping sementara.
 */
function seed_default_racks(PDO $pdo): array
{
    $existing = $pdo->query('SELECT id FROM racks')->fetchAll();
    if ($existing) {
        $map = [];
        $i = 1;
        foreach ($existing as $row) {
            $map[$i++] = (int)$row['id'];
        }
        return $map;
    }

    $data = [
        ['Rak A', 'A-01'],
        ['Rak B', 'B-02'],
        ['Rak C', 'C-03'],
    ];
    $stmt = $pdo->prepare('INSERT INTO racks (name, code) VALUES (:name, :code)');
    $map = [];
    foreach ($data as $index => $rack) {
        $stmt->execute([
            'name' => $rack[0],
            'code' => $rack[1],
        ]);
        $map[$index + 1] = (int)$pdo->lastInsertId();
    }

    fwrite(STDOUT, "Rak default ditambahkan.\n");
    return $map;
}

/**
 * Seed pengaturan dasar aplikasi.
 */
function seed_default_settings(PDO $pdo): void
{
    $settings = [
        'site_name' => 'Perpustakaan Digital',
        'site_description' => 'Platform sederhana untuk mengelola koleksi dan peminjaman buku.',
        'contact_email' => 'info@perpustakaan.local',
        'loan_period_days' => '7',
        'fine_per_day' => '2000',
        'max_active_loans' => '3',
        'max_reservations_per_user' => '3',
    ];

    $stmt = $pdo->prepare('INSERT INTO settings (setting_key, setting_value, updated_at) VALUES (:key, :value, NOW())
        ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value), updated_at = NOW()');

    foreach ($settings as $key => $value) {
        $stmt->execute([
            'key' => $key,
            'value' => $value,
        ]);
    }
}

/**
 * Buat salinan buku dasar agar stok sesuai.
 */
function seed_copies_for_book(PDO $pdo, int $bookId, int $quantity, ?int $rackId): void
{
    if ($quantity <= 0) {
        return;
    }

    $stmt = $pdo->prepare('INSERT INTO book_copies (book_id, copy_code, rack_id) VALUES (:book_id, :copy_code, :rack_id)');
    for ($i = 1; $i <= $quantity; $i++) {
        $code = sprintf('B%03d-C%02d', $bookId, $i);
        $stmt->execute([
            'book_id' => $bookId,
            'copy_code' => $code,
            'rack_id' => $rackId,
        ]);
    }
}

/**
 * Seed pengumuman awal untuk contoh data.
 */
function seed_sample_announcements(PDO $pdo): void
{
    $count = (int)$pdo->query('SELECT COUNT(*) FROM announcements')->fetchColumn();
    if ($count > 0) {
        return;
    }

    $authorId = (int)$pdo->query("SELECT id FROM users WHERE role = 'petugas' ORDER BY id ASC LIMIT 1")->fetchColumn();
    if ($authorId <= 0) {
        return;
    }

    $stmt = $pdo->prepare('INSERT INTO announcements (title, content, audience, created_by, expires_at) VALUES (:title, :content, :audience, :created_by, :expires_at)');
    $stmt->execute([
        'title' => 'Selamat Datang di Sistem Perpustakaan',
        'content' => 'Silakan eksplor fitur peminjaman, pengaturan stok, dan reservasi pada aplikasi baru ini.',
        'audience' => 'all',
        'created_by' => $authorId,
        'expires_at' => null,
    ]);

    $stmt->execute([
        'title' => 'Pengingat Pengembalian',
        'content' => 'Mohon kembalikan buku sebelum jatuh tempo untuk menghindari denda keterlambatan.',
        'audience' => 'pengunjung',
        'created_by' => $authorId,
        'expires_at' => null,
    ]);
}

$pdo = null;

ensure_database_exists();
$pdo = getPDO();
run_migration($pdo, __DIR__ . '/../config/schema.sql');
ensure_default_staff($pdo);
seed_sample_books($pdo);
seed_default_settings($pdo);
seed_sample_announcements($pdo);
fwrite(STDOUT, "Migrasi selesai.\n");
