<?php
// tmp/check_schema.php
require 'vendor/autoload.php';
define('FCPATH', __DIR__ . '/../public/');
require 'app/Config/Constants.php';

$db = \Config\Database::connect();

$tables = ['ci_estimates', 'ci_estimates_items', 'ci_erp_users_details', 'ci_erp_users'];

foreach ($tables as $table) {
    echo "--- Table: $table ---\n";
    if ($db->tableExists($table)) {
        $fields = $db->getFieldData($table);
        foreach ($fields as $field) {
            echo "Field: {$field->name} | Type: {$field->type}\n";
        }
    } else {
        echo "Table $table does not exist.\n";
    }
    echo "\n";
}
