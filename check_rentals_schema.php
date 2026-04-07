<?php
require 'system/bootstrap.php';
$db = \Config\Database::connect();
$query = $db->query("DESCRIBE ci_rentals");
print_r($query->getResultArray());
