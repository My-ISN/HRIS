<?php
define('FCPATH', __DIR__ . DIRECTORY_SEPARATOR);
chdir(__DIR__ . '/../');
require 'app/Config/Paths.php';
$paths = new Config\Paths();
$app = require rtrim($paths->systemDirectory, '/ ') . '/bootstrap.php';

$db = \Config\Database::connect();

echo "--- TABLES ---\n";
$tables = $db->listTables();
print_r($tables);

foreach (['ci_stock_offers', 'ci_stock_offer_items'] as $table) {
    if ($db->tableExists($table)) {
        echo "\n--- SCHEMA FOR $table ---\n";
        $fields = $db->getFieldData($table);
        foreach ($fields as $field) {
            echo "Field: {$field->name} | Type: {$field->type} | MaxLength: {$field->max_length}\n";
        }
    } else {
        echo "\nTable $table does not exist.\n";
    }
}
