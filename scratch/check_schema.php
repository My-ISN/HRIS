<?php
$db = \Config\Database::connect();
$fields = $db->getFieldNames('ci_app_order_items');
foreach ($fields as $field) {
    echo $field . PHP_EOL;
}
