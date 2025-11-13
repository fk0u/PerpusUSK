<?php
// Repository salinan buku buat CRUD copy

declare(strict_types=1);

// Ambil daftar copy buku, bisa filter per buku
function fetch_book_copies(PDO $pdo, ?int $bookId = null): array
{
    $sql = 'SELECT bc.id, bc.book_id, bc.copy_code, bc.status, bc.book_condition, bc.rack_id, bc.created_at,
                   b.title, b.author, r.name AS rack_name, r.code AS rack_code
            FROM book_copies bc
            INNER JOIN books b ON bc.book_id = b.id
            LEFT JOIN racks r ON bc.rack_id = r.id';
    $params = [];
    if ($bookId !== null) {
        $sql .= ' WHERE bc.book_id = :book_id';
        $params['book_id'] = $bookId;
    }
    $sql .= ' ORDER BY b.title ASC, bc.copy_code ASC';

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    return $stmt->fetchAll();
}

// Cari satu copy buku
function find_book_copy(PDO $pdo, int $copyId): ?array
{
    $stmt = $pdo->prepare('SELECT id, book_id, copy_code, status, book_condition FROM book_copies WHERE id = :id LIMIT 1');
    $stmt->execute(['id' => $copyId]);
    $copy = $stmt->fetch();
    return $copy ?: null;
}

// Hitung copy yang siap dipinjam
function count_available_copies(PDO $pdo, int $bookId): int
{
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM book_copies WHERE book_id = :book_id AND status = 'available'");
    $stmt->execute(['book_id' => $bookId]);
    return (int)$stmt->fetchColumn();
}

// Hitung total copy
function count_total_copies(PDO $pdo, int $bookId): int
{
    $stmt = $pdo->prepare('SELECT COUNT(*) FROM book_copies WHERE book_id = :book_id');
    $stmt->execute(['book_id' => $bookId]);
    return (int)$stmt->fetchColumn();
}

// Cari copy yang available paling awal
function find_available_copy(PDO $pdo, int $bookId): ?array
{
    $stmt = $pdo->prepare("SELECT id, copy_code FROM book_copies WHERE book_id = :book_id AND status = 'available' ORDER BY created_at ASC LIMIT 1");
    $stmt->execute(['book_id' => $bookId]);
    $copy = $stmt->fetch();
    return $copy ?: null;
}

// Tambah copy baru
function create_book_copy(PDO $pdo, array $data): bool
{
    $stmt = $pdo->prepare('INSERT INTO book_copies (book_id, copy_code, status, book_condition, rack_id) VALUES (:book_id, :copy_code, :status, :condition, :rack_id)');
    return $stmt->execute([
        'book_id' => $data['book_id'],
        'copy_code' => $data['copy_code'],
        'status' => $data['status'] ?? 'available',
        'condition' => $data['book_condition'] ?? 'good',
        'rack_id' => $data['rack_id'] ?? null,
    ]);
}

// Update status/kondisi copy
function update_book_copy(PDO $pdo, int $copyId, string $status, ?string $condition = null): bool
{
    $stmt = $pdo->prepare('UPDATE book_copies SET status = :status, book_condition = COALESCE(:condition, book_condition) WHERE id = :id');
    return $stmt->execute([
        'status' => $status,
        'condition' => $condition,
        'id' => $copyId,
    ]);
}

// Hapus copy bila masih available
function delete_book_copy(PDO $pdo, int $copyId): bool
{
    $stmt = $pdo->prepare('DELETE FROM book_copies WHERE id = :id AND status = "available"');
    return $stmt->execute(['id' => $copyId]);
}

// Sesuaikan jumlah copy supaya sesuai stok target
function sync_copies_with_stock(PDO $pdo, int $bookId, int $targetQuantity, ?int $rackId = null, ?callable $logCallback = null): void
{
    $currentTotal = count_total_copies($pdo, $bookId);

    if ($currentTotal < $targetQuantity) {
        $diff = $targetQuantity - $currentTotal;
        $stmt = $pdo->prepare('INSERT INTO book_copies (book_id, copy_code, rack_id) VALUES (:book_id, :copy_code, :rack_id)');
        for ($i = 1; $i <= $diff; $i++) {
            $code = sprintf('B%03d-C%02d', $bookId, $currentTotal + $i);
            $stmt->execute([
                'book_id' => $bookId,
                'copy_code' => $code,
                'rack_id' => $rackId,
            ]);
            if ($logCallback) {
                $logCallback($bookId, (int)$pdo->lastInsertId(), 'copy_created', 'Salinan baru ditambahkan.');
            }
        }
    } elseif ($currentTotal > $targetQuantity) {
        $diff = $currentTotal - $targetQuantity;
        $stmt = $pdo->prepare("SELECT id FROM book_copies WHERE book_id = :book_id AND status = 'available' ORDER BY created_at DESC LIMIT :limit");
        $stmt->bindValue(':book_id', $bookId, PDO::PARAM_INT);
        $stmt->bindValue(':limit', $diff, PDO::PARAM_INT);
        $stmt->execute();
        $ids = array_map('intval', $stmt->fetchAll(PDO::FETCH_COLUMN));
        if (count($ids) === $diff && $diff > 0) {
            $deleteStmt = $pdo->prepare('DELETE FROM book_copies WHERE id = :id');
            foreach ($ids as $id) {
                $deleteStmt->execute(['id' => $id]);
                if ($logCallback) {
                    $logCallback($bookId, $id, 'copy_removed', 'Salinan dihapus agar stok sesuai.');
                }
            }
        }
    }

    refresh_book_stock($pdo, $bookId);
}

// Update stok buku berdasar data copy
function refresh_book_stock(PDO $pdo, int $bookId): void
{
    $total = count_total_copies($pdo, $bookId);
    $available = count_available_copies($pdo, $bookId);
    $stmt = $pdo->prepare('UPDATE books SET stock = :stock, is_available = :available WHERE id = :id');
    $stmt->execute([
        'stock' => $total,
        'available' => $available > 0 ? 1 : 0,
        'id' => $bookId,
    ]);
}
