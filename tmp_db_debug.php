<?php
$c = mysqli_connect('localhost', 'root', '', 'foxgeen_database');
if (!$c) die("Connect failed: " . mysqli_connect_error());
$q = mysqli_query($c, "SELECT user_id, username, user_type, user_role_id FROM ci_erp_users WHERE username = 'testakun' OR user_role_id = 21 LIMIT 10");
$rows = [];
while($r = mysqli_fetch_assoc($q)) $rows[] = $r;
echo json_encode($rows, JSON_PRETTY_PRINT);
?>
