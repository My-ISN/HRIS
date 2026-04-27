<?php
require_once 'app/Config/Paths.php';
require_once 'system/bootstrap.php';

$db = \Config\Database::connect();
$fields = $db->getFieldData('ci_tasks');

foreach ($fields as $field) {
    echo $field->name . ' - ' . $field->type . "\n";
}
