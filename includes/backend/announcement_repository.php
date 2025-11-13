<?php
// Repository pengumuman untuk query database

declare(strict_types=1);

// Ngambil pengumuman aktif sesuai audiens
function fetch_announcements(PDO $pdo, string $audience, int $limit = 5): array
{
    $stmt = $pdo->prepare(
        "SELECT a.id, a.title, a.content, a.audience, a.expires_at, a.created_at, u.name AS author_name
         FROM announcements a
         INNER JOIN users u ON a.created_by = u.id
         WHERE (a.audience = :audience OR a.audience = 'all')
           AND (a.expires_at IS NULL OR a.expires_at > NOW())
         ORDER BY a.created_at DESC
         LIMIT :limit"
    );
    $stmt->bindValue(':audience', $audience, PDO::PARAM_STR);
    $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
    $stmt->execute();
    return $stmt->fetchAll();
}

// Ngambil semua pengumuman buat petugas
function fetch_all_announcements(PDO $pdo): array
{
    $stmt = $pdo->query(
        'SELECT a.id, a.title, a.content, a.audience, a.expires_at, a.created_at, u.name AS author_name
         FROM announcements a
         INNER JOIN users u ON a.created_by = u.id
         ORDER BY a.created_at DESC'
    );
    return $stmt->fetchAll();
}

// Nyimpen pengumuman baru
function create_announcement(PDO $pdo, array $data): bool
{
    $stmt = $pdo->prepare(
        'INSERT INTO announcements (title, content, audience, created_by, expires_at)
         VALUES (:title, :content, :audience, :created_by, :expires_at)'
    );
    return $stmt->execute([
        'title' => $data['title'],
        'content' => $data['content'],
        'audience' => $data['audience'],
        'created_by' => $data['created_by'],
        'expires_at' => $data['expires_at'],
    ]);
}

// Hapus pengumuman tertentu
function delete_announcement(PDO $pdo, int $id): bool
{
    $stmt = $pdo->prepare('DELETE FROM announcements WHERE id = :id');
    return $stmt->execute(['id' => $id]);
}
