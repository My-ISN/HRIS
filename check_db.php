<?php
require 'app/Config/Database.php';
$db = \Config\Database::connect();
$fields = $db->getFieldNames('ci_rentals');
print_r($fields);

$fieldsItems = $db->getFieldNames('ci_rental_items');
print_r($fieldsItems);
