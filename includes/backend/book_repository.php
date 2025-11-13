<?php
// Repository buku untuk operasi database

declare(strict_types=1);

// Ambil semua buku lengkap dengan relasi dan statistik stok
function fetch_books(PDO $pdo): array
{
    $query = "SELECT b.id, b.title, b.author, b.description, b.cover_path, b.stock, b.isbn, b.is_available,
                     b.created_at, b.category_id, b.rack_id,
                     c.name AS category_name, r.name AS rack_name, r.code AS rack_code,
                     (SELECT COUNT(*) FROM book_copies bc WHERE bc.book_id = b.id) AS total_copies,
                     (SELECT COUNT(*) FROM book_copies bc WHERE bc.book_id = b.id AND bc.status = 'available') AS available_copies,
                     (SELECT COUNT(*) FROM borrow_requests br WHERE br.book_id = b.id AND br.status = 'approved') AS borrowed_copies
              FROM books b
              LEFT JOIN categories c ON b.category_id = c.id
              LEFT JOIN racks r ON b.rack_id = r.id
              ORDER BY b.created_at DESC";
    $stmt = $pdo->query($query);
    return $stmt->fetchAll();
}

// Ambil data buku untuk pilihan dropdown sederhana
function fetch_books_for_select(PDO $pdo): array
{
    $stmt = $pdo->query('SELECT id, title FROM books ORDER BY title ASC');
    return $stmt->fetchAll();
}

// Cari buku tertentu lengkap dengan kolom penting
function find_book(PDO $pdo, int $bookId): ?array
{
    $stmt = $pdo->prepare('SELECT id, title, author, description, cover_path, stock, is_available, isbn, category_id, rack_id
                            FROM books WHERE id = :id LIMIT 1');
    $stmt->execute(['id' => $bookId]);
    $book = $stmt->fetch();
    return $book ?: null;
}

// Simpan buku baru
function create_book(PDO $pdo, array $data): bool
{
    $stmt = $pdo->prepare('INSERT INTO books (title, author, description, cover_path, stock, isbn, is_available, category_id, rack_id)
        VALUES (:title, :author, :description, :cover_path, :stock, :isbn, :is_available, :category_id, :rack_id)');
    return $stmt->execute([
        'title' => $data['title'],
        'author' => $data['author'],
        'description' => $data['description'],
        'cover_path' => $data['cover_path'],
        'stock' => $data['stock'],
        'isbn' => $data['isbn'],
        'is_available' => $data['is_available'],
        'category_id' => $data['category_id'],
        'rack_id' => $data['rack_id'],
    ]);
}

// Perbarui buku yang sudah ada
function update_book(PDO $pdo, int $bookId, array $data): bool
{
    $stmt = $pdo->prepare('UPDATE books SET title = :title, author = :author, description = :description, cover_path = :cover_path,
            stock = :stock, isbn = :isbn, is_available = :is_available, category_id = :category_id, rack_id = :rack_id WHERE id = :id');
    return $stmt->execute([
        'title' => $data['title'],
        'author' => $data['author'],
        'description' => $data['description'],
        'cover_path' => $data['cover_path'],
        'stock' => $data['stock'],
        'isbn' => $data['isbn'],
        'is_available' => $data['is_available'],
        'category_id' => $data['category_id'],
        'rack_id' => $data['rack_id'],
        'id' => $bookId,
    ]);
}

// Hapus buku beserta relasinya yang mengandalkan constraint database
function delete_book(PDO $pdo, int $bookId): bool
{
    $stmt = $pdo->prepare('DELETE FROM books WHERE id = :id');
    return $stmt->execute(['id' => $bookId]);
}

// Toggle kolom ketersediaan buku
function toggle_book_availability(PDO $pdo, int $bookId): bool
{
    $stmt = $pdo->prepare('UPDATE books SET is_available = CASE WHEN is_available = 1 THEN 0 ELSE 1 END WHERE id = :id');
    return $stmt->execute(['id' => $bookId]);
}
