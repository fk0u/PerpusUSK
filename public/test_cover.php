<?php
// Test file untuk memeriksa apakah cover bisa ditampilkan
require_once __DIR__ . '/../includes/init.php';

$stmt = $pdo->query('SELECT id, title, cover_path FROM books WHERE cover_path IS NOT NULL ORDER BY id DESC LIMIT 1');
$book = $stmt->fetch(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html>
<head>
    <title>Test Cover Display</title>
    <style>
        body { font-family: Arial; padding: 20px; }
        .test-section { margin: 20px 0; padding: 20px; border: 2px solid #ccc; }
        img { max-width: 300px; border: 1px solid #000; }
    </style>
</head>
<body>
    <h1>Test Cover Image Display</h1>
    
    <?php if ($book): ?>
        <div class="test-section">
            <h2>Book Info</h2>
            <p><strong>ID:</strong> <?php echo $book['id']; ?></p>
            <p><strong>Title:</strong> <?php echo htmlspecialchars($book['title']); ?></p>
            <p><strong>Cover Path (DB):</strong> <?php echo htmlspecialchars($book['cover_path']); ?></p>
        </div>
        
        <div class="test-section">
            <h2>Image Display Test</h2>
            <p><strong>Using path from DB:</strong></p>
            <img src="<?php echo htmlspecialchars($book['cover_path']); ?>" alt="Cover">
            <p><em>If you see image above, path is correct!</em></p>
        </div>
        
        <div class="test-section">
            <h2>File System Check</h2>
            <?php
            $fullPath = __DIR__ . '/' . $book['cover_path'];
            $fileExists = file_exists($fullPath);
            ?>
            <p><strong>Full Path:</strong> <?php echo htmlspecialchars($fullPath); ?></p>
            <p><strong>File Exists:</strong> <?php echo $fileExists ? '✓ YES' : '✗ NO'; ?></p>
            <?php if ($fileExists): ?>
                <p><strong>File Size:</strong> <?php echo filesize($fullPath); ?> bytes</p>
            <?php endif; ?>
        </div>
    <?php else: ?>
        <p>No books with cover found in database.</p>
    <?php endif; ?>
</body>
</html>
