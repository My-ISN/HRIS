<?php
require_once 'app/Config/Paths.php';
require_once 'system/bootstrap.php';

$db = \Config\Database::connect();

$q1 = $db->table('ci_projects')->countAllResults();
$q2 = $db->table('ci_projectss')->countAllResults();

echo "ci_projects count: $q1\n";
echo "ci_projectss count: $q2\n";
