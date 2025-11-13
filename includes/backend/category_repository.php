<?php
// Repository kategori buku

declare(strict_types=1);

// Ambil semua kategori buku
function fetch_categories(PDO $pdo): array
{
    $stmt = $pdo->query('SELECT id, name, created_at FROM categories ORDER BY name ASC');
    return $stmt->fetchAll();
}

// Cari satu kategori
function find_category(PDO $pdo, int $categoryId): ?array
{
    $stmt = $pdo->prepare('SELECT id, name FROM categories WHERE id = :id LIMIT 1');
    $stmt->execute(['id' => $categoryId]);
    $category = $stmt->fetch();

    return $category ?: null;
}

// Buat kategori baru
function create_category(PDO $pdo, string $name): bool
{
    $stmt = $pdo->prepare('INSERT INTO categories (name) VALUES (:name)');
    return $stmt->execute(['name' => $name]);
}

// Perbarui data kategori
function update_category(PDO $pdo, int $categoryId, string $name): bool
{
    $stmt = $pdo->prepare('UPDATE categories SET name = :name WHERE id = :id');
    return $stmt->execute([
        'name' => $name,
        'id' => $categoryId,
    ]);
}

// Hapus kategori
function delete_category(PDO $pdo, int $categoryId): bool
{
    $stmt = $pdo->prepare('DELETE FROM categories WHERE id = :id');
    return $stmt->execute(['id' => $categoryId]);
}
