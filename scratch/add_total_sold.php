<?php
// Simple script to add the column
error_reporting(E_ALL);
ini_set('display_errors', 1);

// We need to define some constants that CI4 expects if we were to use their classes, 
// but we can just use mysqli if we had the credentials from .env.
// Let's try to include the composer autoloader and bootstrap.

require_once 'vendor/autoload.php';

// Minimally bootstrap CI4
define('FCPATH', __DIR__ . DIRECTORY_SEPARATOR . 'public' . DIRECTORY_SEPARATOR);
require_once 'app/Config/Paths.php';
$paths = new Config\Paths();
require_once $paths->systemDirectory . '/bootstrap.php';

$db = \Config\Database::connect();
$sql = "ALTER TABLE ci_stock_products ADD COLUMN total_sold INT DEFAULT 0 AFTER product_rating";

try {
    if ($db->query($sql)) {
        echo "Column total_sold added successfully.\n";
    } else {
        echo "Error adding column.\n";
    }
} catch (\Exception $e) {
    echo "Exception: " . $e->getMessage() . "\n";
}
