<?php
require 'app/Config/Boot/development.php';
$db = \Config\Database::connect();

$tables = ['ci_stock_products2', 'mas_laptop', 'ci_stock_products'];

foreach ($tables as $table) {
    if ($db->tableExists($table)) {
        echo "\nTable: $table\n";
        $columns = $db->getFieldNames($table);
        foreach ($columns as $name) {
            echo "  - $name\n";
        }
    } else {
        echo "\nTable: $table (Does not exist)\n";
    }
}
