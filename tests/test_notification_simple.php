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
        
        // Count records
        $stmt = $pdo->query("SELECT COUNT(*) FROM notifications");
        $count = $stmt->fetchColumn();
        echo "Records count: $count\n";
        
        // Show sample data
        $stmt = $pdo->query("SELECT id, type, title FROM notifications LIMIT 3");
        $notifications = $stmt->fetchAll(PDO::FETCH_ASSOC);
        echo "Sample data:\n";
        foreach ($notifications as $notification) {
            echo "- ID: {$notification['id']}, Type: {$notification['type']}, Title: {$notification['title']}\n";
        }
        
    } else {
        echo "✗ notifications table does not exist\n";
    }
    
} catch (Exception $e) {
    echo "Error: " . $e->getMessage() . "\n";
}

echo "Test completed.\n";
?>
