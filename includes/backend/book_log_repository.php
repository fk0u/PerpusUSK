<?php
// Repository log buku buat catat aktivitas

declare(strict_types=1);

// Simpan log aktivitas buku atau salinan
function record_book_log(PDO $pdo, int $bookId, ?int $copyId, string $action, ?string $description = null, ?int $userId = null): void
{
    $stmt = $pdo->prepare('INSERT INTO book_logs (book_id, copy_id, action, description, created_by) VALUES (:book_id, :copy_id, :action, :description, :created_by)');
    $stmt->execute([
        'book_id' => $bookId,
        'copy_id' => $copyId,
        'action' => $action,
        'description' => $description,
        'created_by' => $userId,
    ]);
}

// Ambil log terbaru untuk ditampilkan
function fetch_book_logs(PDO $pdo, int $limit = 20): array
{
    $stmt = $pdo->prepare('SELECT bl.id, bl.book_id, bl.copy_id, bl.action, bl.description, bl.created_at,
                                  b.title, bc.copy_code
                           FROM book_logs bl
                           INNER JOIN books b ON bl.book_id = b.id
                           LEFT JOIN book_copies bc ON bl.copy_id = bc.id
                           ORDER BY bl.created_at DESC
                           LIMIT :limit');
    $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
    $stmt->execute();
    return $stmt->fetchAll();
}
