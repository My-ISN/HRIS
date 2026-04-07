<?php
// Set up CodeIgniter 4 environment
define('FCPATH', __DIR__ . DIRECTORY_SEPARATOR . 'public' . DIRECTORY_SEPARATOR);
define('ENVIRONMENT', 'development');

require __DIR__ . '/app/Config/Paths.php';
$paths = new Config\Paths();

require $paths->systemDirectory . '/bootstrap.php';

$db = \Config\Database::connect();
$query = $db->query("DESCRIBE ci_rentals");
$results = $query->getResultArray();

$output = "COLUMNS IN ci_rentals:\n";
foreach ($results as $row) {
    $output .= "- {$row['Field']} ({$row['Type']})\n";
}

file_put_contents('schema_check.txt', $output);
echo "Done. Check schema_check.txt\n";
