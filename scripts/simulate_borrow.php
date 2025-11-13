<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/backend/loan_repository.php';
require_once __DIR__ . '/../includes/backend/book_copy_repository.php';

$pdo = getPDO();

// Change these IDs to match your test data
$userId = (int)($argv[1] ?? 2);
$bookId = (int)($argv[2] ?? 1);
$loanDays = (int)($argv[3] ?? 7);
if ($loanDays < 1 || $loanDays > 7) $loanDays = 7;

try {
    echo "Simulating borrow: user={$userId}, book={$bookId}, days={$loanDays}\n";

    // Check available copies
    $available = count_available_copies($pdo, $bookId);
    echo "Available copies before: {$available}\n";
    if ($available < 1) {
        echo "No copies available. Exiting.\n";
        exit(1);
    }

    $pdo->beginTransaction();
    $copy = find_available_copy($pdo, $bookId);
    if (!$copy) {
        echo "No available copy found.\n";
        $pdo->rollBack();
        exit(1);
    }

    $okUpdate = update_book_copy($pdo, (int)$copy['id'], 'borrowed');
    if (!$okUpdate) {
        echo "Failed to update copy status.\n";
        $pdo->rollBack();
        exit(1);
    }

    $loanDate = new DateTimeImmutable('now');
    $dueDate = $loanDate->add(new DateInterval('P' . $loanDays . 'D'));

    $stmt = $pdo->prepare('INSERT INTO borrow_requests (user_id, book_id, copy_id, status, created_at, loan_date, due_date, updated_at) VALUES (:user_id, :book_id, :copy_id, :status, :created_at, :loan_date, :due_date, :updated_at)');
    $res = $stmt->execute([
        'user_id' => $userId,
        'book_id' => $bookId,
        'copy_id' => (int)$copy['id'],
        'status' => 'approved',
        'created_at' => $loanDate->format('Y-m-d H:i:s'),
        'loan_date' => $loanDate->format('Y-m-d H:i:s'),
        'due_date' => $dueDate->format('Y-m-d H:i:s'),
        'updated_at' => $loanDate->format('Y-m-d H:i:s'),
    ]);

    if (!$res) {
        echo "Insert failed.\n";
        $pdo->rollBack();
        exit(1);
    }

    $loanId = (int)$pdo->lastInsertId();
    refresh_book_stock($pdo, $bookId);

    $pdo->commit();

    echo "Inserted loan id={$loanId}\n";

    // Output the created row
    $q = $pdo->prepare('SELECT id, user_id, book_id, copy_id, status, loan_date, due_date FROM borrow_requests WHERE id = :id');
    $q->execute(['id' => $loanId]);
    $row = $q->fetch(PDO::FETCH_ASSOC);
    print_r($row);

    // Show copy status
    $q2 = $pdo->prepare('SELECT id, book_id, copy_code, status FROM book_copies WHERE id = :id');
    $q2->execute(['id' => (int)$copy['id']]);
    print_r($q2->fetch(PDO::FETCH_ASSOC));

} catch (Exception $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    echo 'Error: ' . $e->getMessage() . "\n";
    exit(1);
}
