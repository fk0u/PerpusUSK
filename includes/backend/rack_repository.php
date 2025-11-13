<?php
// Repository rak buku

declare(strict_types=1);

// Ambil semua rak
function fetch_racks(PDO $pdo): array
{
    $stmt = $pdo->query('SELECT id, name, code, created_at FROM racks ORDER BY name ASC');
    return $stmt->fetchAll();
}

// Cari satu rak
function find_rack(PDO $pdo, int $rackId): ?array
{
    $stmt = $pdo->prepare('SELECT id, name, code FROM racks WHERE id = :id LIMIT 1');
    $stmt->execute(['id' => $rackId]);
    $rack = $stmt->fetch();

    return $rack ?: null;
}

// Buat rak baru
function create_rack(PDO $pdo, array $data): bool
{
    $stmt = $pdo->prepare('INSERT INTO racks (name, code) VALUES (:name, :code)');
    return $stmt->execute([
        'name' => $data['name'],
        'code' => $data['code'],
    ]);
}

// Perbarui rak
function update_rack(PDO $pdo, int $rackId, array $data): bool
{
    $stmt = $pdo->prepare('UPDATE racks SET name = :name, code = :code WHERE id = :id');
    return $stmt->execute([
        'name' => $data['name'],
        'code' => $data['code'],
        'id' => $rackId,
    ]);
}

// Hapus rak
function delete_rack(PDO $pdo, int $rackId): bool
{
    $stmt = $pdo->prepare('DELETE FROM racks WHERE id = :id');
    return $stmt->execute(['id' => $rackId]);
}
