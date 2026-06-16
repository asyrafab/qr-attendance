<?php
require __DIR__ . '/config/database.php';
try {
    $pdo = getDB();
    $stmt = $pdo->query('SHOW TABLES LIKE "admin_users"');
    if (!$stmt->fetch()) {
        echo "NO_TABLE";
        exit(0);
    }
    $stmt = $pdo->query('SELECT id, username, full_name, created_at FROM admin_users ORDER BY id ASC LIMIT 20');
    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
    if (!$rows) {
        echo "NO_ROWS";
        exit(0);
    }
    foreach ($rows as $row) {
        echo htmlspecialchars($row['id']) . ' | ' . htmlspecialchars($row['username']) . ' | ' . htmlspecialchars($row['full_name']) . ' | ' . htmlspecialchars($row['created_at']) . "\n";
    }
} catch (Exception $e) {
    echo 'ERROR: ' . htmlspecialchars($e->getMessage());
    exit(1);
}