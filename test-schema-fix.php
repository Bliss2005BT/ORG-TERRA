<?php
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit("This diagnostic script is CLI-only.\n");
}

// Test script to verify schema fixes
require_once __DIR__ . '/includes/bootstrap.php';

echo "=== Schema Fix Verification ===\n\n";

// Test 1: Check if database connection works
try {
    $conn = getDBConnection();
    echo "✓ Database connection successful\n";
    
    // Test 2: Check conversations table structure
    $result = $conn->query("DESCRIBE conversations");
    if ($result) {
        $columns = [];
        while ($row = $result->fetch_assoc()) {
            $columns[] = $row['Field'];
        }
        $result->free();
        echo "✓ Conversations table columns: " . implode(", ", $columns) . "\n";
        
        // Verify critical columns exist
        if (in_array('id', $columns) && in_array('listing_id', $columns)) {
            echo "  ✓ Has 'id' and 'listing_id' columns\n";
        } else {
            echo "  ✗ Missing 'id' or 'listing_id' columns\n";
        }
    }
    
    // Test 3: Check inquiries table structure
    $result = $conn->query("DESCRIBE inquiries");
    if ($result) {
        $columns = [];
        while ($row = $result->fetch_assoc()) {
            $columns[] = $row['Field'];
        }
        $result->free();
        echo "✓ Inquiries table columns: " . implode(", ", $columns) . "\n";
        
        // Verify critical columns exist
        if (in_array('listing_id', $columns)) {
            echo "  ✓ Has 'listing_id' column\n";
        } else {
            echo "  ✗ Missing 'listing_id' column\n";
        }
    }
    
    // Test 4: Verify key SQL queries parse correctly
    echo "\n=== Testing Critical Functions ===\n";
    
    // This will fail if there are syntax errors in the bootstrap file
    try {
        // Test if dashboard stats can be fetched
        $stats = fetchAdminDashboardStats();
        echo "✓ fetchAdminDashboardStats() executed successfully\n";
        echo "  Stats: " . json_encode($stats) . "\n";
    } catch (Throwable $e) {
        echo "✗ fetchAdminDashboardStats() failed: " . $e->getMessage() . "\n";
    }
    
    closeDBConnection($conn);
    echo "\n=== All Tests Completed ===\n";
} catch (Throwable $e) {
    echo "✗ Error: " . $e->getMessage() . "\n";
    echo "Trace: " . $e->getTraceAsString() . "\n";
}
