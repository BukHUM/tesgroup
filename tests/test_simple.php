<?php
// Simple test for notification system
echo "Testing notification system...\n";

try {
    // Test database connection
    $pdo = new PDO('mysql:host=localhost;dbname=tesgroup_db', 'root', '');
    echo "✓ Database connected\n";
    
    // Check if notifications table exists
    $stmt = $pdo->query("SHOW TABLES LIKE 'notifications'");
    if ($stmt->rowCount() > 0) {
        echo "✓ notifications table exists\n";
        
        // Check table structure
        $stmt = $pdo->query("DESCRIBE notifications");
        $columns = $stmt->fetchAll(PDO::FETCH_COLUMN);
        echo "Columns: " . implode(', ', $columns) . "\n";
        
        // Check if user_id column exists
        if (in_array('user_id', $columns)) {
            echo "✓ user_id column exists\n";
        } else {
            echo "✗ user_id column missing\n";
        }
        
        // Count records
        $stmt = $pdo->query("SELECT COUNT(*) FROM notifications");
        $count = $stmt->fetchColumn();
        echo "Records count: $count\n";
        
    } else {
        echo "✗ notifications table does not exist\n";
    }
    
} catch (Exception $e) {
    echo "Error: " . $e->getMessage() . "\n";
}

echo "Test completed.\n";
?>
