<?php
// Layanan buku untuk halaman backend

declare(strict_types=1);

require_once __DIR__ . '/../helpers.php';
require_once __DIR__ . '/book_repository.php';
require_once __DIR__ . '/category_repository.php';
require_once __DIR__ . '/rack_repository.php';
require_once __DIR__ . '/book_copy_repository.php';
require_once __DIR__ . '/book_log_repository.php';

/**
 * Menangani semua aksi CRUD buku dan mengembalikan data untuk tampilan halaman
 * 
 * Fungsi ini adalah controller utama untuk manajemen buku yang:
 * - Memproses request POST untuk create, update, delete, toggle buku
 * - Validasi CSRF token untuk keamanan
 * - Mengambil data buku yang sedang di-edit jika ada parameter ?edit=ID
 * - Mengembalikan data buku, kategori, rak, dan log untuk ditampilkan
 * 
 * @param PDO $pdo Koneksi database
 * @return array Array berisi books, message, errors, editBook, categories, racks, logs
 */
function handle_book_actions(PDO $pdo): array
{
    $errors = [];
    $message = '';
    $editBook = null;

    // Cek apakah ada request POST untuk aksi CRUD
    if (is_post() && isset($_POST['book_action'])) {
        // Validasi CSRF token dulu sebelum proses apapun
        if (!validate_csrf_token($_POST['csrf_token'] ?? null)) {
            $errors[] = 'Token tidak valid.';
        } else {
            $action = $_POST['book_action'];
            // Route ke fungsi yang sesuai berdasarkan aksi
            if ($action === 'create') {
                [$errors, $message] = create_book_flow($pdo, $errors);
            } elseif ($action === 'update') {
                [$errors, $message] = update_book_flow($pdo, $errors);
            } elseif ($action === 'delete') {
                [$errors, $message] = delete_book_flow($pdo, $errors);
            } elseif ($action === 'toggle') {
                [$errors, $message] = toggle_book_flow($pdo, $errors);
            }
        }
    }

    // Cek apakah ada request GET untuk edit buku
    if (isset($_GET['edit'])) {
        $editId = (int)$_GET['edit'];
        $editBook = find_book($pdo, $editId);
        if (!$editBook) {
            $errors[] = 'Data buku tidak ditemukan.';
        }
    }

    // Ambil semua data yang diperlukan untuk ditampilkan di halaman
    $books = fetch_books($pdo);
    $categories = fetch_categories($pdo);
    $racks = fetch_racks($pdo);
    $logs = fetch_book_logs($pdo, 10); // Ambil 10 log terbaru

    return [
        'books' => $books,
        'message' => $message,
        'errors' => $errors,
        'editBook' => $editBook,
        'categories' => $categories,
        'racks' => $racks,
        'logs' => $logs,
    ];
}

/**
 * Validasi input data buku sebelum disimpan ke database
 * 
 * Validasi yang dilakukan:
 * - Judul minimal 3 karakter
 * - Penulis minimal 3 karakter
 * - Stok harus angka positif
 * - ISBN minimal 10 karakter (jika diisi)
 * - Category ID harus exist di database (jika diisi)
 * - Rack ID harus exist di database (jika diisi)
 * 
 * @param PDO $pdo Koneksi database untuk validasi foreign key
 * @param array $input Data input yang akan divalidasi
 * @return array Array berisi pesan error (kosong jika valid)
 */
function validate_book_input(PDO $pdo, array $input): array
{
    $errors = [];

    // Validasi judul buku
    if (empty($input['title']) || strlen($input['title']) < 3) {
        $errors[] = 'Judul minimal 3 karakter.';
    }

    // Validasi nama penulis
    if (empty($input['author']) || strlen($input['author']) < 3) {
        $errors[] = 'Penulis minimal 3 karakter.';
    }

    // Validasi stok buku
    $stock = isset($input['stock']) ? (int)$input['stock'] : -1;
    if ($stock < 0) {
        $errors[] = 'Stok harus berupa angka positif.';
    }

    // Validasi ISBN (opsional tapi kalau diisi harus valid)
    if (!empty($input['isbn']) && strlen($input['isbn']) < 10) {
        $errors[] = 'ISBN minimal 10 karakter atau kosongkan saja.';
    }

    // Validasi kategori (cek apakah ID kategori exist)
    if ($input['category_id'] !== null && !find_category($pdo, $input['category_id'])) {
        $errors[] = 'Kategori tidak ditemukan.';
    }

    // Validasi rak (cek apakah ID rak exist)
    if ($input['rack_id'] !== null && !find_rack($pdo, $input['rack_id'])) {
        $errors[] = 'Rak buku tidak ditemukan.';
    }

    return $errors;
}

/**
 * Proses pembuatan buku baru termasuk upload gambar cover
 * 
 * Flow proses:
 * 1. Ambil semua input dari form POST
 * 2. Validasi semua input menggunakan validate_book_input()
 * 3. Upload dan validasi file cover jika ada
 * 4. Simpan data buku ke database
 * 5. Sinkronkan jumlah salinan fisik (book_copies) sesuai stok
 * 6. Catat log aktivitas pembuatan buku
 * 
 * @param PDO $pdo Koneksi database
 * @param array $errors Array error yang sudah ada (akan di-merge)
 * @return array [$errors, $message] Tuple berisi error dan pesan sukses/gagal
 */
function create_book_flow(PDO $pdo, array $errors): array
{
    // Ambil semua input dari form
    $title = trim($_POST['title'] ?? '');
    $author = trim($_POST['author'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $stock = (int)($_POST['stock'] ?? 0);
    $isbn = trim($_POST['isbn'] ?? '');
    $isAvailable = isset($_POST['is_available']) ? 1 : 0;
    $categoryId = $_POST['category_id'] !== '' ? (int)$_POST['category_id'] : null;
    $rackId = $_POST['rack_id'] !== '' ? (int)$_POST['rack_id'] : null;

    // Validasi semua input
    $errors = array_merge($errors, validate_book_input($pdo, [
        'title' => $title,
        'author' => $author,
        'stock' => $stock,
        'isbn' => $isbn,
        'category_id' => $categoryId,
        'rack_id' => $rackId,
    ]));

    // Upload cover jika ada file yang di-upload
    $coverPath = handle_cover_upload($errors);

    // Stop jika ada error
    if ($errors) {
        return [$errors, ''];
    }

    // Simpan data buku ke database
    $success = create_book($pdo, [
        'title' => $title,
        'author' => $author,
        'description' => $description,
        'cover_path' => $coverPath,
        'stock' => $stock,
        'isbn' => $isbn,
        'is_available' => $isAvailable,
        'category_id' => $categoryId,
        'rack_id' => $rackId,
    ]);

    if ($success) {
        $bookId = (int)$pdo->lastInsertId();
        $user = current_user();
        
        // Logger untuk mencatat aktivitas salinan buku
        $logger = static function (int $bookIdParam, int $copyId, string $action, string $description) use ($pdo, $user): void {
            record_book_log($pdo, $bookIdParam, $copyId, $action, $description, $user ? (int)$user['id'] : null);
        };
        
        if ($bookId > 0) {
            // Pastikan jumlah salinan fisik (book_copies) match dengan stok yang diinput petugas
            // Ini penting karena setiap buku punya multiple copies yang bisa dipinjam terpisah
            sync_copies_with_stock($pdo, $bookId, $stock, $rackId, $logger);
            
            // Log tambahan biar histori buku kebaca jelas di dashboard
            record_book_log($pdo, $bookId, null, 'book_created', 'Buku dibuat melalui form kelola buku.', $user ? (int)$user['id'] : null);
        }
        $message = 'Buku berhasil ditambahkan.';
    } else {
        $message = 'Gagal menambahkan buku.';
    }

    return [$errors, $message];
}

/**
 * Proses update buku termasuk pergantian gambar cover
 * 
 * Flow proses:
 * 1. Validasi ID buku exist di database
 * 2. Ambil data lama untuk fallback value
 * 3. Ambil input baru dari form POST
 * 4. Validasi input baru
 * 5. Upload cover baru jika ada (hapus cover lama)
 * 6. Update data buku di database
 * 7. Sinkronkan ulang jumlah salinan fisik
 * 8. Catat log aktivitas update
 * 
 * @param PDO $pdo Koneksi database
 * @param array $errors Array error yang sudah ada
 * @return array [$errors, $message] Tuple berisi error dan pesan
 */
function update_book_flow(PDO $pdo, array $errors): array
{
    // Validasi ID buku
    $id = (int)($_POST['book_id'] ?? 0);
    if ($id <= 0) {
        $errors[] = 'ID buku tidak valid.';
        return [$errors, ''];
    }

    // Cek apakah buku exist di database
    $existing = find_book($pdo, $id);
    if (!$existing) {
        $errors[] = 'Buku tidak ditemukan.';
        return [$errors, ''];
    }

    // Ambil input dari form (gunakan data lama sebagai fallback)
    $title = trim($_POST['title'] ?? '');
    $author = trim($_POST['author'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $stock = (int)($_POST['stock'] ?? $existing['stock']);
    $isbn = trim($_POST['isbn'] ?? $existing['isbn'] ?? '');
    $isAvailable = isset($_POST['is_available']) ? 1 : 0;
    $categoryIdInput = $_POST['category_id'] ?? '';
    $rackIdInput = $_POST['rack_id'] ?? '';
    $categoryId = $categoryIdInput === '' ? null : (int)$categoryIdInput;
    $rackId = $rackIdInput === '' ? null : (int)$rackIdInput;

    // Validasi input baru
    $errors = array_merge($errors, validate_book_input($pdo, [
        'title' => $title,
        'author' => $author,
        'stock' => $stock,
        'isbn' => $isbn,
        'category_id' => $categoryId,
        'rack_id' => $rackId,
    ]));

    // Cek apakah ada upload cover baru
    $coverPath = $existing['cover_path'];
    if (!empty($_FILES['cover']['name'])) {
        // Upload cover baru dan hapus yang lama
        $coverPath = handle_cover_upload($errors, $existing['cover_path']);
    }

    // Stop jika ada error
    if ($errors) {
        return [$errors, ''];
    }

    // Update data buku di database
    $success = update_book($pdo, $id, [
        'title' => $title,
        'author' => $author,
        'description' => $description,
        'cover_path' => $coverPath,
        'stock' => $stock,
        'isbn' => $isbn,
        'is_available' => $isAvailable,
        'category_id' => $categoryId,
        'rack_id' => $rackId,
    ]);

    if ($success) {
        $user = current_user();
        $logger = static function (int $bookIdParam, int $copyId, string $action, string $description) use ($pdo, $user): void {
            record_book_log($pdo, $bookIdParam, $copyId, $action, $description, $user ? (int)$user['id'] : null);
        };
        
        // Sinkron ulang salinan vs stok karena:
        // - Bisa jadi angka stok berubah (nambah/ngurang)
        // - Bisa jadi pindah rak (update rack_id semua copies)
        sync_copies_with_stock($pdo, $id, $stock, $rackId, $logger);
        
        // Catat log update
        record_book_log($pdo, $id, null, 'book_updated', 'Data buku diperbarui.', $user ? (int)$user['id'] : null);
    }

    $message = $success ? 'Buku berhasil diperbarui.' : 'Gagal memperbarui buku.';

    return [$errors, $message];
}

// Proses hapus buku dan file cover
function delete_book_flow(PDO $pdo, array $errors): array
{
    $id = (int)($_POST['book_id'] ?? 0);
    if ($id <= 0) {
        $errors[] = 'ID buku tidak valid.';
        return [$errors, ''];
    }

    $existing = find_book($pdo, $id);
    if (!$existing) {
        $errors[] = 'Buku tidak ditemukan.';
        return [$errors, ''];
    }

    $success = delete_book($pdo, $id);
    if ($success && !empty($existing['cover_path'])) {
        $fullPath = realpath(__DIR__ . '/../' . $existing['cover_path']);
        $uploadRoot = realpath(__DIR__ . '/../uploads') ?: '';
        if ($fullPath && string_starts_with($fullPath, $uploadRoot)) {
            @unlink($fullPath);
        }
    }

    $message = $success ? 'Buku berhasil dihapus.' : 'Gagal menghapus buku.';

    return [$errors, $message];
}

// Tangani toggle ketersediaan buku
function toggle_book_flow(PDO $pdo, array $errors): array
{
    $id = (int)($_POST['book_id'] ?? 0);
    if ($id <= 0) {
        $errors[] = 'ID buku tidak valid.';
        return [$errors, ''];
    }

    $book = find_book($pdo, $id);
    if (!$book) {
        $errors[] = 'Buku tidak ditemukan.';
        return [$errors, ''];
    }

    $success = toggle_book_availability($pdo, $id);
    if ($success) {
        $updated = find_book($pdo, $id);
        $statusText = ($updated && (int)($updated['is_available'] ?? 0) === 1) ? 'tersedia' : 'tidak tersedia';
        $user = current_user();
        // log disimpan buat tahu siapa yang matiin/nyalain buku (misal buku lagi rusak)
        record_book_log($pdo, $id, null, 'book_availability_toggle', 'Status buku diubah menjadi ' . $statusText . '.', $user ? (int)$user['id'] : null);
        $message = 'Buku sekarang ditandai ' . $statusText . '.';
    } else {
        $message = 'Gagal memperbarui status buku.';
    }

    return [$errors, $message];
}

/**
 * Tangani upload file cover dengan validasi format dan ukuran
 * 
 * Validasi yang dilakukan:
 * - Cek apakah upload sukses (no error)
 * - Cek tipe file (hanya JPG dan PNG)
 * - Generate nama file unik untuk menghindari collision
 * - Hapus cover lama jika ada (saat update)
 * 
 * @param array $errors Reference ke array error (akan diisi jika ada error)
 * @param string|null $previousPath Path cover lama yang akan dihapus
 * @return string Path relatif ke file cover yang berhasil di-upload
 */
function handle_cover_upload(array &$errors, ?string $previousPath = null): string
{
    // Jika tidak ada file yang di-upload, return path lama atau string kosong
    if (empty($_FILES['cover']['name'])) {
        return $previousPath ?? '';
    }

    // Cek apakah upload sukses
    if (!isset($_FILES['cover']) || $_FILES['cover']['error'] !== UPLOAD_ERR_OK) {
        $errors[] = 'Upload cover gagal.';
        return $previousPath ?? '';
    }

    // Validasi tipe file (hanya JPG dan PNG yang diperbolehkan)
    $allowed = ['image/jpeg', 'image/png'];
    $fileType = mime_content_type($_FILES['cover']['tmp_name']);
    if (!in_array($fileType, $allowed, true)) {
        $errors[] = 'Format cover harus JPG atau PNG.';
        return $previousPath ?? '';
    }

    // Generate nama file unik untuk menghindari collision
    $extension = strtolower(pathinfo($_FILES['cover']['name'], PATHINFO_EXTENSION));
    $fileName = bin2hex(random_bytes(8)) . '.' . $extension;
    
    // Pastikan folder upload exist - path ke public/uploads/covers
    $uploadDir = realpath(__DIR__ . '/../../public/uploads/covers');
    if ($uploadDir === false) {
        // Coba buat folder jika belum ada
        $uploadPath = __DIR__ . '/../../public/uploads/covers';
        if (!is_dir($uploadPath)) {
            mkdir($uploadPath, 0777, true);
        }
        $uploadDir = realpath($uploadPath);
        if ($uploadDir === false) {
            $errors[] = 'Folder upload tidak tersedia.';
            return $previousPath ?? '';
        }
    }

    // Path lengkap untuk menyimpan file
    $destination = $uploadDir . DIRECTORY_SEPARATOR . $fileName;
    
    // Pindahkan file dari temp ke destination
    if (!move_uploaded_file($_FILES['cover']['tmp_name'], $destination)) {
        $errors[] = 'Gagal menyimpan file cover.';
        return $previousPath ?? '';
    }

    // Hapus cover lama jika ada (saat update)
    if ($previousPath) {
        $fullPath = realpath(__DIR__ . '/../../public/' . $previousPath);
        // Pastikan path lama ada di dalam folder uploads (security check)
        if ($fullPath && string_starts_with($fullPath, $uploadDir)) {
            @unlink($fullPath);
        }
    }

    // Return path relatif untuk disimpan di database
    return 'uploads/covers/' . $fileName;
}
