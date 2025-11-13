<?php
/**
 * Seed data demo untuk Simple Library Web App.
 * Jalankan setelah migrate.php supaya ada data sample saat presentasi.
 */

declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';

$pdo = getPDO();

// isi akun pengunjung contoh biar login demo punya data realistis
seed_demo_visitors($pdo);
// bikin peminjaman dummy supaya dashboard petugas langsung rame
seed_demo_loans($pdo);
// tambah antrian reservasi biar kolom kedua dashboard gak kosong
seed_demo_reservations($pdo);

echo "Seed demo selesai.\n";

/**
 * Tambah akun pengunjung contoh kalau belum ada.
 */
function seed_demo_visitors(PDO $pdo): void
{
    $visitors = [
        ['Ayu Lestari', 'ayu@demo.local', 'password123'],
        ['Dimas Saputra', 'dimas@demo.local', 'password123'],
    ];

    $stmt = $pdo->prepare('SELECT id FROM users WHERE email = :email LIMIT 1');
    $insert = $pdo->prepare('INSERT INTO users (name, email, password, role) VALUES (:name, :email, :password, :role)');

    foreach ($visitors as $visitor) {
        [$name, $email, $plain] = $visitor;
        $stmt->execute(['email' => $email]);
        if ($stmt->fetch()) {
            continue;
        }

        $insert->execute([
            'name' => $name,
            'email' => $email,
            'password' => password_hash($plain, PASSWORD_DEFAULT),
            'role' => 'pengunjung',
        ]);
    }
}

/**
 * Buat beberapa peminjaman contoh supaya dashboard ada data.
 */
function seed_demo_loans(PDO $pdo): void
{
    $loanCount = (int)$pdo->query('SELECT COUNT(*) FROM borrow_requests')->fetchColumn();
    if ($loanCount > 0) {
        return;
    }

    $staffId = (int)$pdo->query("SELECT id FROM users WHERE role = 'petugas' ORDER BY id ASC LIMIT 1")->fetchColumn();
    if ($staffId <= 0) {
        return;
    }

    $visitorIds = $pdo->query("SELECT id FROM users WHERE role = 'pengunjung' ORDER BY id ASC LIMIT 2")->fetchAll(PDO::FETCH_COLUMN);
    if (!$visitorIds) {
        return;
    }

    $copies = $pdo->query('SELECT id, book_id FROM book_copies ORDER BY id ASC LIMIT 2')->fetchAll();
    if (count($copies) < 2) {
        return;
    }

    $now = new DateTimeImmutable();

    $insert = $pdo->prepare('INSERT INTO borrow_requests (user_id, book_id, copy_id, handled_by, status, due_date, returned_at, fine_amount, notes, created_at, updated_at)
        VALUES (:user_id, :book_id, :copy_id, :handled_by, :status, :due_date, :returned_at, :fine_amount, :notes, :created_at, :updated_at)');

    // Pinjaman yang baru disetujui.
    $due = $now->modify('+7 days')->format('Y-m-d H:i:s');
    $insert->execute([
        'user_id' => (int)$visitorIds[0],
        'book_id' => (int)$copies[0]['book_id'],
        'copy_id' => (int)$copies[0]['id'],
        'handled_by' => $staffId,
        'status' => 'approved',
        'due_date' => $due,
        'returned_at' => null,
        'fine_amount' => 0,
        'notes' => 'Pinjaman demo disetujui.',
        'created_at' => $now->format('Y-m-d H:i:s'),
        'updated_at' => $now->format('Y-m-d H:i:s'),
    ]);

    $pdo->prepare('UPDATE book_copies SET status = :status WHERE id = :id')
        ->execute(['status' => 'borrowed', 'id' => (int)$copies[0]['id']]);

    // Pinjaman yang sudah dikembalikan dan sempat kena denda.
    $past = $now->modify('-14 days')->format('Y-m-d H:i:s');
    $returned = $now->modify('-5 days')->format('Y-m-d H:i:s');
    $insert->execute([
        'user_id' => (int)($visitorIds[1] ?? $visitorIds[0]),
        'book_id' => (int)$copies[1]['book_id'],
        'copy_id' => (int)$copies[1]['id'],
        'handled_by' => $staffId,
        'status' => 'returned',
        'due_date' => $past,
        'returned_at' => $returned,
        'fine_amount' => 10000,
        'notes' => 'Contoh pinjaman terlambat.',
        'created_at' => $past,
        'updated_at' => $returned,
    ]);

    $pdo->prepare('UPDATE book_copies SET status = :status WHERE id = :id')
        ->execute(['status' => 'available', 'id' => (int)$copies[1]['id']]);
}

/**
 * Tambahkan reservasi dummy untuk contoh antrian.
 */
function seed_demo_reservations(PDO $pdo): void
{
    $reservationCount = (int)$pdo->query('SELECT COUNT(*) FROM reservations')->fetchColumn();
    if ($reservationCount > 0) {
        return;
    }

    $visitorIds = $pdo->query("SELECT id FROM users WHERE role = 'pengunjung' ORDER BY id ASC LIMIT 2")->fetchAll(PDO::FETCH_COLUMN);
    $bookIds = $pdo->query('SELECT id FROM books ORDER BY id ASC LIMIT 2')->fetchAll(PDO::FETCH_COLUMN);
    if (!$visitorIds || !$bookIds) {
        return;
    }

    $insert = $pdo->prepare('INSERT INTO reservations (user_id, book_id, status, created_at, ready_at) VALUES (:user_id, :book_id, :status, :created_at, :ready_at)');

    $now = new DateTimeImmutable();

    $insert->execute([
        'user_id' => (int)$visitorIds[0],
        'book_id' => (int)$bookIds[0],
        'status' => 'pending',
        'created_at' => $now->format('Y-m-d H:i:s'),
        'ready_at' => null,
    ]);

    $insert->execute([
        'user_id' => (int)($visitorIds[1] ?? $visitorIds[0]),
        'book_id' => (int)($bookIds[1] ?? $bookIds[0]),
        'status' => 'ready',
        'created_at' => $now->modify('-2 days')->format('Y-m-d H:i:s'),
        'ready_at' => $now->format('Y-m-d H:i:s'),
    ]);
}
