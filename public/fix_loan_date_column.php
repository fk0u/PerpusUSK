<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/init.php';

try {
    // Check if loan_date column exists
    $stmt = $pdo->query("SHOW COLUMNS FROM borrow_requests LIKE 'loan_date'");
    $columnExists = $stmt->fetch();
    
    if (!$columnExists) {
        echo "Adding loan_date column...\n";
        
        // Add loan_date column (nullable initially)
        $pdo->exec("ALTER TABLE borrow_requests ADD COLUMN loan_date DATETIME NULL AFTER created_at");
        echo "✓ loan_date column added\n";
        
        // Update existing approved records to set loan_date = created_at
        $pdo->exec("UPDATE borrow_requests SET loan_date = created_at WHERE status = 'approved' AND loan_date IS NULL");
        echo "✓ Updated existing approved records\n";
        
    } else {
        echo "✓ loan_date column already exists\n";
    }
    
    // Check if due_date column exists
    $stmt = $pdo->query("SHOW COLUMNS FROM borrow_requests LIKE 'due_date'");
    $dueDateExists = $stmt->fetch();
    
    if (!$dueDateExists) {
        echo "Adding due_date column...\n";
        
        // Add due_date column
        $pdo->exec("ALTER TABLE borrow_requests ADD COLUMN due_date DATETIME NULL AFTER loan_date");
        echo "✓ due_date column added\n";
        
        // Update existing approved records to set due_date = created_at + 7 days
        $pdo->exec("UPDATE borrow_requests SET due_date = DATE_ADD(created_at, INTERVAL 7 DAY) WHERE status = 'approved' AND due_date IS NULL");
        echo "✓ Updated existing approved records with due dates\n";
        
    } else {
        echo "✓ due_date column already exists\n";
    }
    
    // Show current borrow_requests structure
    echo "\nCurrent borrow_requests columns:\n";
    $stmt = $pdo->query("SHOW COLUMNS FROM borrow_requests");
    $columns = $stmt->fetchAll(PDO::FETCH_ASSOC);
    foreach ($columns as $col) {
        echo "  - {$col['Field']} ({$col['Type']}) " . ($col['Null'] === 'YES' ? 'NULL' : 'NOT NULL') . "\n";
    }
    
    echo "\n✅ Database structure updated successfully!\n";
    
} catch (PDOException $e) {
    echo "❌ Error: " . $e->getMessage() . "\n";
}
