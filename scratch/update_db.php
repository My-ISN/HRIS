<?php
// Load CodeIgniter framework
require_once 'app/Config/Paths.php';
$paths = new Config\Paths();
require_once $paths->systemDirectory . '/bootstrap.php';

$db = \Config\Database::connect();

try {
    // Check if column exists
    $query = $db->query("SHOW COLUMNS FROM ci_rentals LIKE 'metode_pembayaran'");
    if ($query->getRow()) {
        echo "Column 'metode_pembayaran' already exists.\n";
    } else {
        $db->query("ALTER TABLE ci_rentals ADD COLUMN metode_pembayaran VARCHAR(50) DEFAULT NULL AFTER status_pembayaran");
        echo "Column 'metode_pembayaran' added successfully.\n";
    }
} catch (\Exception $e) {
    echo "Error: " . $e->getMessage() . "\n";
}
