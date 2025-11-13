<?php
/**
 * Test file untuk memeriksa data peminjaman
 */

require_once __DIR__ . '/../includes/init.php';

// Tidak perlu check login untuk test
// $user = check_user_access();

echo "<!DOCTYPE html><html><head><title>Test Borrow Data</title>";
echo "<style>body{font-family:Arial;padding:20px;}table{border-collapse:collapse;width:100%;}th,td{border:1px solid #ddd;padding:8px;text-align:left;}th{background:#4CAF50;color:white;}</style>";
echo "</head><body>";
echo "<h1>Data Peminjaman - Test</h1>";

// Query semua data borrow_requests
$stmt = $pdo->prepare("
    SELECT 
        br.id,
        br.user_id,
        br.book_id,
        br.copy_id,
        br.status,
        br.created_at,
        br.loan_date,
        br.due_date,
        br.returned_at,
        u.name as user_name,
        u.email as user_email,
        b.title as book_title,
        bc.copy_code
    FROM borrow_requests br
    LEFT JOIN users u ON br.user_id = u.id
    LEFT JOIN books b ON br.book_id = b.id
    LEFT JOIN book_copies bc ON br.copy_id = bc.id
    ORDER BY br.created_at DESC
    LIMIT 50
");
$stmt->execute();
$allRequests = $stmt->fetchAll(PDO::FETCH_ASSOC);

echo "<h2>Total Records: " . count($allRequests) . "</h2>";

if (count($allRequests) > 0) {
    echo "<table>";
    echo "<tr>
            <th>ID</th>
            <th>User</th>
            <th>Email</th>
            <th>Buku</th>
            <th>Copy Code</th>
            <th>Status</th>
            <th>Created At</th>
            <th>Loan Date</th>
            <th>Due Date</th>
          </tr>";
    
    foreach ($allRequests as $req) {
        $statusColor = match($req['status']) {
            'requested' => 'orange',
            'approved' => 'green',
            'rejected' => 'red',
            'returned' => 'blue',
            default => 'gray'
        };
        
        echo "<tr>";
        echo "<td>" . htmlspecialchars($req['id']) . "</td>";
        echo "<td>" . htmlspecialchars($req['user_name']) . "</td>";
        echo "<td>" . htmlspecialchars($req['user_email']) . "</td>";
        echo "<td>" . htmlspecialchars($req['book_title']) . "</td>";
        echo "<td>" . htmlspecialchars($req['copy_code']) . "</td>";
        echo "<td style='color:$statusColor;font-weight:bold;'>" . htmlspecialchars($req['status']) . "</td>";
        echo "<td>" . htmlspecialchars($req['created_at']) . "</td>";
        echo "<td>" . htmlspecialchars($req['loan_date'] ?? '-') . "</td>";
        echo "<td>" . htmlspecialchars($req['due_date'] ?? '-') . "</td>";
        echo "</tr>";
    }
    
    echo "</table>";
} else {
    echo "<p style='color:red;font-size:20px;'>TIDAK ADA DATA PEMINJAMAN!</p>";
}

// Cek status requested saja
$stmt = $pdo->prepare("SELECT COUNT(*) as total FROM borrow_requests WHERE status = 'requested'");
$stmt->execute();
$pendingCount = $stmt->fetch(PDO::FETCH_ASSOC);

echo "<h2>Status 'requested' (Menunggu Persetujuan): " . $pendingCount['total'] . "</h2>";

// Cek tabel book_copies
$stmt = $pdo->prepare("SELECT id, book_id, copy_code, status FROM book_copies LIMIT 10");
$stmt->execute();
$copies = $stmt->fetchAll(PDO::FETCH_ASSOC);

echo "<h2>Book Copies (Sample 10 records):</h2>";
echo "<table>";
echo "<tr><th>ID</th><th>Book ID</th><th>Copy Code</th><th>Status</th></tr>";
foreach ($copies as $copy) {
    echo "<tr>";
    echo "<td>" . htmlspecialchars($copy['id']) . "</td>";
    echo "<td>" . htmlspecialchars($copy['book_id']) . "</td>";
    echo "<td>" . htmlspecialchars($copy['copy_code']) . "</td>";
    echo "<td>" . htmlspecialchars($copy['status']) . "</td>";
    echo "</tr>";
}
echo "</table>";

echo "</body></html>";
